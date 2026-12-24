<?php

namespace App\Services\Badminton;

use App\Models\User;
use App\Services\Social\VisibilityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Members as the badminton game shows them: name, picture, level, friendship and presence. */
class PlayerService
{
    /** Lists a member can read about themselves; `sent` and `received` are waiting friend requests. */
    public const LISTS = ['friends', 'received', 'sent', 'blocked', 'search'];

    public function __construct(
        private readonly GameProfile $profiles,
        private readonly Presence $presence,
        private readonly VisibilityService $visibility,
    ) {}

    /** What the signed-in member may see of a player. Friend code, XP and privacy are for the player alone. */
    public function show(int $id): array
    {
        $viewer = $this->visibility->viewer()->id;
        if ($id !== $viewer) {
            return $this->cards([$this->others($viewer)->findOrFail($id)], $viewer)[0];
        }
        $row = $this->profiles->of($id);

        return $this->cards([User::with('member')->findOrFail($id)], $viewer)[0]
            + ['friend_code' => $row->friend_code, 'xp' => (int) $row->xp, 'hide_presence' => (bool) $row->hide_presence];
    }

    /**
     * Change the signed-in member's own game profile.
     *
     * @param  array{username?: string, avatar?: string, hide_presence?: bool}  $data
     *
     * @throws UniqueConstraintViolationException when another member has the name; nothing is changed then
     */
    public function update(int $id, array $data): array
    {
        $this->profiles->of($id);
        if (isset($data['username'])) {
            // The row first: after it, only a taken name can break the unique index, also for two requests at once.
            DB::table('user_profiles')->insertOrIgnore(['user_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_profiles')->where('user_id', $id)->update(['username' => $data['username'], 'updated_at' => now()]);
        }
        if ($own = array_intersect_key($data, ['avatar' => true, 'hide_presence' => true])) {
            DB::table('badminton_profiles')->where('user_id', $id)->update($own + ['updated_at' => now()]);
        }

        return $this->show($id);
    }

    /**
     * One page of a list in LISTS. `search` matches a part of the name or username, or a whole friend code.
     *
     * @param  array{search?: ?string, page?: int, per_page?: int}  $filters
     */
    public function people(string $list, array $filters): array
    {
        $viewer = $this->visibility->viewer()->id;
        $search = trim($filters['search'] ?? '');
        if ($list === 'search' && $search === '') {
            return ['data' => [], 'has_more' => false];
        }
        $query = $list === 'blocked'
            ? User::with('member')->whereIn('users.id', DB::table('user_blocks')->where('user_id', $viewer)->select('target_id'))
            : $this->others($viewer);
        if (in_array($list, ['friends', 'received', 'sent'])) {
            $query->whereIn('users.id', DB::table('friendships')->where('status', $list === 'friends' ? 'accepted' : 'pending')
                ->when($list !== 'friends', fn ($q) => $q->where('requested_by', $list === 'sent' ? '=' : '!=', $viewer))
                ->where(fn ($q) => $q->where('user_low', $viewer)->orWhere('user_high', $viewer))
                ->selectRaw('CASE WHEN user_low = ? THEN user_high ELSE user_low END', [$viewer]));
        }
        if ($search !== '') {
            $this->match($query, $search);
        }
        if ($list === 'friends') {
            $query->orderByDesc(DB::table('badminton_profiles')->whereColumn('user_id', 'users.id')
                ->where('hide_presence', false)->where('last_seen_at', '>=', $this->presence->since())->selectRaw('1'));
        }
        $page = $query->orderBy('users.id')->simplePaginate($filters['per_page'] ?? 20, ['users.*'], 'page', $filters['page'] ?? 1);

        return ['data' => $this->cards($page->items(), $viewer), 'has_more' => $page->hasMorePages()];
    }

    /** Active members other than the viewer, without anyone who blocked the viewer or is blocked by them. */
    private function others(int $viewer): Builder
    {
        $query = User::with('member')->where('users.id', '!=', $viewer)->where('role', '!=', 'admin')
            ->whereDoesntHave('member', fn ($q) => $q->where('status', '!=', 'active'));
        $this->visibility->scopePeople($query->getQuery(), $viewer, 'users.id');

        return $query;
    }

    private function match(Builder $query, string $search): void
    {
        $part = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $code = strtoupper(preg_replace('/[\s-]+/', '', $search));
        $query->where(fn ($q) => $q->whereRaw("users.name like ? escape '!'", [$part])
            ->orWhereIn('users.id', DB::table('user_profiles')->whereRaw("username like ? escape '!'", [$part])->select('user_id'))
            ->orWhereIn('users.id', DB::table('badminton_profiles')->where('friend_code', $code)->select('user_id')))
            ->orderByDesc(DB::table('user_profiles')->whereColumn('user_id', 'users.id')->where('username', $search)->selectRaw('1'));
    }

    /**
     * @param  iterable<User>  $users
     * @return list<array<string, mixed>>
     */
    private function cards(iterable $users, int $viewer): array
    {
        $users = collect($users);
        $ids = $users->pluck('id');
        $rows = DB::table('badminton_profiles')->whereIn('user_id', $ids)->get()->keyBy('user_id');
        $names = DB::table('user_profiles')->whereIn('user_id', $ids)->pluck('username', 'user_id');
        // The username belongs to the part of a Jbam profile a member can hide.
        $about = DB::table('profile_privacy_settings')->whereIn('user_id', $ids)->where('field', 'about')->pluck('audience', 'user_id');
        $blocked = DB::table('user_blocks')->where('user_id', $viewer)->whereIn('target_id', $ids)->pluck('target_id', 'target_id');
        $friendships = DB::table('friendships')->where(fn ($q) => $q->where('user_low', $viewer)->whereIn('user_high', $ids))
            ->orWhere(fn ($q) => $q->where('user_high', $viewer)->whereIn('user_low', $ids))->get()
            ->keyBy(fn ($f) => (int) $f->user_low === $viewer ? $f->user_high : $f->user_low);

        return $users->map(function (User $user) use ($viewer, $rows, $names, $about, $blocked, $friendships) {
            $id = $user->id;
            $row = $rows->get($id);
            $friendship = $friendships->get($id);
            $friends = $friendship?->status === 'accepted';
            $audience = $about->get($id, 'public');

            return [
                'id' => $id,
                'name' => $user->name,
                'username' => $id === $viewer || $audience === 'public' || ($audience === 'friends' && $friends) ? $names->get($id) : null,
                'avatar' => $user->member?->avatar,
                'character' => $row?->avatar,
                'level' => $this->profiles->level((int) $row?->xp),
                'relation' => match (true) {
                    $blocked->has($id) => 'blocked',
                    ! $friendship => 'none',
                    $friends => 'friends',
                    (int) $friendship->requested_by === $viewer => 'sent',
                    default => 'received',
                },
                // Null: not a friend, so not told.
                'online' => $friends ? $this->presence->shown($row) : null,
            ];
        })->all();
    }
}
