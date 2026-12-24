<?php

namespace App\Services\Badminton;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Social\VisibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The game's shared text channel: who may use it, its messages, and the reports reviewers handle. */
class Channel
{
    /** `reports.subject_type` of its messages. */
    private const SUBJECT = 'badminton_message';

    public function __construct(private readonly VisibilityService $visibility) {}

    /** What this member may do here. `pending` counts open reports, for reviewers only. */
    public function status(User $user): array
    {
        $reviewer = $user->role === 'admin';

        return ['access' => $this->allows($user), 'reviewer' => $reviewer, 'pending' => $reviewer ? $this->open()->count() : 0,
            'max_length' => (int) config('badminton.channel.max_length')];
    }

    /** The newest messages this member may see, oldest first. */
    public function messages(User $user): array
    {
        $this->enter($user);
        $query = DB::table('badminton_messages')->whereNull('hidden_at')->orderByDesc('id')->limit((int) config('badminton.channel.page'));
        if ($user->role !== 'admin') {
            $this->visibility->scopePeople($query, $user->id);
        }
        $rows = $query->get()->reverse()->values();
        $reported = DB::table('reports')->where('user_id', $user->id)->where('subject_type', self::SUBJECT)
            ->whereIn('subject_id', $rows->pluck('id'))->pluck('subject_id')->flip();

        return $this->resources($rows)->map(fn (array $message) => $message + ['reported' => $reported->has($message['id'])])->all();
    }

    /** Post a message; repeating a call with the same `$uuid` never posts it twice. */
    public function send(User $user, string $body, string $uuid): array
    {
        $this->enter($user);
        $body = Str::squish(preg_replace('/[\p{Cc}\x{200B}\x{2028}-\x{202E}\x{2060}-\x{2069}\x{FEFF}]+/u', ' ', $body) ?? '');
        if ($body === '') {
            throw ValidationException::withMessages(['body' => [__('messages.validation.required', ['attribute' => __('messages.attributes.body')])]]);
        }
        $id = DB::transaction(function () use ($user, $body, $uuid) {
            // One at a time per sender, or two requests at once would both find room under the limit.
            User::whereKey($user->id)->lockForUpdate()->first();
            if ($known = DB::table('badminton_messages')->where(['user_id' => $user->id, 'client_message_id' => $uuid])->value('id')) {
                return $known;
            }
            $this->limit($user);

            return DB::table('badminton_messages')->insertGetId(['user_id' => $user->id, 'client_message_id' => $uuid, 'body' => $body, 'created_at' => now(), 'updated_at' => now()]);
        });

        return $this->resources(DB::table('badminton_messages')->where('id', $id)->get())[0];
    }

    /** Report somebody else's message. A second report of it by the same member changes nothing. */
    public function report(User $user, int $message, string $reason): void
    {
        $this->enter($user);
        DB::transaction(function () use ($user, $message, $reason) {
            $row = DB::table('badminton_messages')->whereNull('hidden_at')->where('id', $message)->lockForUpdate()->first();
            abort_unless($row && ! $this->visibility->blocked($user->id, $row->user_id), 404);
            abort_if($row->user_id === $user->id, 422);
            $key = ['user_id' => $user->id, 'subject_type' => self::SUBJECT, 'subject_id' => $message];
            if (DB::table('reports')->where($key)->doesntExist()) {
                DB::table('reports')->insert($key + ['reason' => $reason, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }

    /** Open reports, oldest first, each with its message, the author and who reported it. */
    public function reports(): array
    {
        $rows = $this->open()->orderBy('id')->limit((int) config('badminton.channel.page'))->get();
        $messages = $this->resources(DB::table('badminton_messages')->whereIn('id', $rows->pluck('subject_id'))->get())->keyBy('id');
        $names = User::whereIn('id', $rows->pluck('user_id'))->pluck('name', 'id');

        return $rows->map(fn (object $report) => ['id' => $report->id, 'reason' => $report->reason, 'status' => $report->status, 'created_at' => $this->time($report->created_at),
            'reporter' => ['id' => $report->user_id, 'name' => $names[$report->user_id]], 'message' => $messages[$report->subject_id]])->all();
    }

    /** Close one report, and take its message out of the channel when `$hide` is set. Other reports of the message stay open. */
    public function review(User $reviewer, int $report, string $status, bool $hide): void
    {
        DB::transaction(function () use ($reviewer, $report, $status, $hide) {
            $row = DB::table('reports')->where('id', $report)->where('subject_type', self::SUBJECT)->lockForUpdate()->first();
            abort_unless($row !== null, 404);
            DB::table('reports')->where('id', $report)->update(['status' => $status, 'updated_at' => now()]);
            if ($hide) {
                DB::table('badminton_messages')->where('id', $row->subject_id)->whereNull('hidden_at')
                    ->update(['hidden_by' => $reviewer->id, 'hidden_at' => now(), 'updated_at' => now()]);
            }
        });
    }

    private function allows(User $user): bool
    {
        return match (config('badminton.channel.mode')) {
            'open' => true,
            'group' => $user->role === 'admin' || in_array($user->id, config('badminton.channel.members'), true),
            default => false,
        };
    }

    private function enter(User $user): void
    {
        abort_unless($this->allows($user), 403);
    }

    private function limit(User $user): void
    {
        $window = (int) config('badminton.channel.window_seconds');
        // Rows know whole seconds only, so the one at the edge of the window still counts.
        $recent = DB::table('badminton_messages')->where('user_id', $user->id)->where('created_at', '>=', now()->subSeconds($window)->startOfSecond())
            ->orderByDesc('id')->limit((int) config('badminton.channel.count'))->pluck('created_at');
        if ($recent->count() >= (int) config('badminton.channel.count')) {
            $free = CarbonImmutable::parse($recent->last(), config('app.timezone'))->addSeconds($window + 1)->getTimestamp();
            $wait = max(1, $free - now()->getTimestamp());
            throw new HttpResponseException(ApiResponse::error(__('messages.badminton_chat_too_fast', ['seconds' => $wait]), 429, data: ['retry_after' => $wait])->header('Retry-After', (string) $wait));
        }
    }

    /** Open reports whose message still exists; a deleted account takes its messages with it. */
    private function open(): Builder
    {
        return DB::table('reports')->where('subject_type', self::SUBJECT)->where('status', 'pending')
            ->whereIn('subject_id', DB::table('badminton_messages')->select('id'));
    }

    /** @return Collection<int, array> */
    private function resources(Collection $rows): Collection
    {
        $authors = User::with('member')->whereIn('id', $rows->pluck('user_id')->unique())->get()->keyBy('id');

        return $rows->map(fn (object $row) => ['id' => $row->id, 'body' => $row->body, 'created_at' => $this->time($row->created_at), 'hidden' => $row->hidden_at !== null,
            'user' => ['id' => $row->user_id, 'name' => $authors[$row->user_id]->name, 'avatar' => $authors[$row->user_id]->member?->avatar]])->values();
    }

    private function time(?string $stored): ?string
    {
        return $stored === null ? null : CarbonImmutable::parse($stored, config('app.timezone'))->toISOString();
    }
}
