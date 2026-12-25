<?php

namespace App\Services\Badminton;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Everything that gives coins: finished matches, quests and letters. Also the event calendar. Times follow the server clock in UTC. */
class Rewards
{
    private const TIME = 'Y-m-d H:i:s.v';

    private const MAILS = 50;

    public function __construct(private readonly Wallet $wallet, private readonly GameProfile $profiles) {}

    /**
     * Pay the players of a finished match. Told again, it pays nobody twice.
     *
     * @param  array{match: string, end: string, winner: ?int, gone: ?int, seconds: int, endedAt: string, players: list<array{id: int}>}  $match
     * @return list<int> Accounts paid now.
     */
    public function match(array $match): array
    {
        ['xp' => $xp, 'coins' => $coins, 'min_seconds' => $least] = config('badminton_economy.match');
        if ($match['end'] === 'service' || ($match['end'] !== 'score' && $match['seconds'] < $least)) {
            return [];
        }
        $players = array_diff(array_column($match['players'], 'id'), [$match['gone']]);
        $paid = [];
        foreach (User::whereIn('id', $players)->orderBy('id')->pluck('id') as $user) {
            $this->profiles->of($user);
            $new = $this->wallet->change($user, function (object $wallet) use ($user, $match, $xp, $coins) {
                $row = ['match_id' => strtolower($match['match']), 'user_id' => $user];
                if (DB::table('badminton_match_rewards')->where($row)->exists()) {
                    return false;
                }
                DB::table('badminton_match_rewards')->insert($row + ['won' => $match['winner'] === $user, 'xp' => $xp, 'coins' => $coins,
                    'ended_at' => CarbonImmutable::parse($match['endedAt'])->utc()->format(self::TIME), 'created_at' => now()]);
                DB::table('badminton_profiles')->where('user_id', $user)->increment('xp', $xp, ['updated_at' => now()]);
                $this->wallet->add($wallet, 'match:'.$row['match_id'], $coins);

                return true;
            });
            if ($new) {
                $paid[] = $user;
            }
        }

        return $paid;
    }

    /** @return list<array{id: string, wins: int, goal: int, coins: int, resetsAt: string, claimed: bool}> */
    public function quests(int $user): array
    {
        $now = $this->now();

        return array_map(fn (string $id) => $this->quest($user, $id, $now), array_keys(config('badminton_economy.quests')));
    }

    /** Claim the running day's or week's reward. Claiming again changes nothing. */
    public function claimQuest(int $user, string $id): void
    {
        $this->wallet->change($user, function (object $wallet) use ($user, $id) {
            $now = $this->now();
            $quest = $this->quest($user, $id, $now);
            if ($quest['claimed']) {
                return;
            }
            if ($quest['wins'] < $quest['goal']) {
                throw new Refusal('quest_unfinished');
            }
            $this->wallet->add($wallet, $this->questSource($id, $now), $quest['coins']);
        });
    }

    /** Send a letter. False when the member already has the one with this key. */
    public function send(int $user, string $key, string $title, string $body, int $coins): bool
    {
        return DB::table('badminton_mails')->insertOrIgnore(['user_id' => $user, 'key' => $key, 'title' => $title, 'body' => $body, 'coins' => $coins, 'created_at' => now()]) === 1;
    }

    /** @return list<array{id: int, title: string, body: string, coins: int, sentAt: string, claimed: bool}> Newest first. */
    public function mails(int $user): array
    {
        $mails = DB::table('badminton_mails')->where('user_id', $user)->orderByDesc('id')->limit(self::MAILS)->get();
        $claimed = DB::table('badminton_ledger')->where('user_id', $user)->whereIn('source', $mails->map(fn ($mail) => 'mail:'.$mail->id))->pluck('source')->flip();

        return $mails->map(fn ($mail) => ['id' => $mail->id, 'title' => $mail->title, 'body' => $mail->body, 'coins' => $mail->coins,
            'sentAt' => $this->iso(CarbonImmutable::parse($mail->created_at, config('app.timezone'))), 'claimed' => isset($claimed['mail:'.$mail->id])])->all();
    }

    /** Claim the coins in a letter. Claiming again changes nothing. */
    public function claimMail(int $user, int $id): void
    {
        $mail = DB::table('badminton_mails')->where(['id' => $id, 'user_id' => $user])->first();
        abort_unless($mail && $mail->coins > 0, 404);
        $this->wallet->change($user, function (object $wallet) use ($user, $mail) {
            if (! $this->wallet->entry($user, 'mail:'.$mail->id)) {
                $this->wallet->add($wallet, 'mail:'.$mail->id, $mail->coins);
            }
        });
    }

    /** @return list<array{id: string, title: string, text: string, opensAt: string, closesAt: string, joined: bool}> */
    public function events(int $user): array
    {
        $joined = DB::table('badminton_event_entries')->where('user_id', $user)->pluck('event')->flip();

        return array_map(fn (array $event) => ['id' => $event['id'], 'title' => $event['title'], 'text' => $event['text'],
            'opensAt' => $this->iso(CarbonImmutable::parse($event['opens_at'])), 'closesAt' => $this->iso(CarbonImmutable::parse($event['closes_at'])),
            'joined' => isset($joined[$event['id']])], array_values(config('badminton_economy.events')));
    }

    /** Join a running event: from its opening until just before its close. Joining again changes nothing. */
    public function join(int $user, string $id): void
    {
        $event = collect(config('badminton_economy.events'))->firstWhere('id', $id);
        abort_unless($event !== null, 404);
        $entry = ['event' => $id, 'user_id' => $user];
        if (DB::table('badminton_event_entries')->where($entry)->exists()) {
            return;
        }
        $now = $this->now();
        if ($now < CarbonImmutable::parse($event['opens_at'])) {
            throw new Refusal('event_not_open');
        }
        if ($now >= CarbonImmutable::parse($event['closes_at'])) {
            throw new Refusal('event_over');
        }
        DB::table('badminton_event_entries')->insertOrIgnore($entry + ['created_at' => now()]);
    }

    /** The server clock, which tests set with Laravel's own `travelTo`. */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }

    public function iso(CarbonImmutable $time): string
    {
        return $time->utc()->format('Y-m-d\TH:i:s.v\Z');
    }

    /** @return array{id: string, wins: int, goal: int, coins: int, resetsAt: string, claimed: bool} */
    private function quest(int $user, string $id, CarbonImmutable $now): array
    {
        ['wins' => $goal, 'coins' => $coins] = config('badminton_economy.quests.'.$id);
        $from = $this->since($id, $now);
        $until = $id === 'weekly' ? $from->addWeek() : $from->addDay();
        $wins = DB::table('badminton_match_rewards')->where(['user_id' => $user, 'won' => true])
            ->where('ended_at', '>=', $from->format(self::TIME))->where('ended_at', '<', $until->format(self::TIME))->count();

        return ['id' => $id, 'wins' => min($wins, $goal), 'goal' => $goal, 'coins' => $coins, 'resetsAt' => $this->iso($until),
            'claimed' => $this->wallet->entry($user, $this->questSource($id, $now)) !== null];
    }

    private function since(string $id, CarbonImmutable $now): CarbonImmutable
    {
        return $id === 'weekly' ? $now->startOfWeek(CarbonImmutable::MONDAY) : $now->startOfDay();
    }

    private function questSource(string $id, CarbonImmutable $now): string
    {
        return 'quest:'.$id.':'.$this->since($id, $now)->toDateString();
    }
}
