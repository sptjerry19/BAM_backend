<?php

namespace App\Services\Ranking;

use App\Models\Booking;
use App\Models\Member;
use App\Services\Social\PostService;
use App\Services\Social\ProfileService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RankingService
{
    /**
     * @return array{athletes: list<array<string, mixed>>, members: list<array<string, mixed>>}
     */
    public function boards(int $limit = 20): array
    {
        $limit = max(1, min($limit, 50));
        $members = $this->rankedMembers();

        $monthStats = $this->monthBookingStats();

        return [
            'athletes' => $this->athletes($members, $limit),
            'members' => $this->members($members, $monthStats, $limit),
        ];
    }

    /**
     * @param  Collection<int, Member>  $members
     * @return list<array<string, mixed>>
     */
    private function athletes(Collection $members, int $limit): array
    {
        $previous = DB::table('ranking_snapshots')->where('period_start', '<', $this->period())->max('period_start');
        $ranks = $previous ? DB::table('ranking_snapshots')->where('period_start', $previous)->pluck('rank', 'member_id') : collect();
        return $members
            ->sort(function (Member $a, Member $b) {
                return [(int) $b->points, (int) $b->wins, (string) $a->id]
                    <=> [(int) $a->points, (int) $a->wins, (string) $b->id];
            })
            ->take($limit)
            ->values()
            ->map(function (Member $member, int $index) use ($ranks) {
                $matches = (int) $member->matches;
                $wins = (int) $member->wins;

                return [
                    'id' => (string) $member->id,
                    'rank' => $index + 1,
                    'name' => $member->name,
                    'handle' => 'member-'.$member->id,
                    'club' => 'JBadminton',
                    'level' => $member->level,
                    'points' => (int) $member->points,
                    'win' => $wins,
                    'loss' => max(0, $matches - $wins),
                    'trend' => $ranks->has($member->id) ? match ($ranks[$member->id] <=> ($index + 1)) {
                        1 => 'up', -1 => 'down', default => 'same',
                    } : null,
                    'avatar' => $member->avatar,
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, Member>  $members
     * @param  Collection<string|int, object>  $monthStats
     * @return list<array<string, mixed>>
     */
    private function members(Collection $members, Collection $monthStats, int $limit): array
    {
        return $members
            ->map(function (Member $member) use ($monthStats) {
                $stat = $monthStats->get($member->id) ?? $monthStats->get((string) $member->id);

                return [
                    'member' => $member,
                    'hours' => round((float) ($stat->hours ?? 0), 1),
                    'bookings' => (int) ($stat->bookings ?? 0),
                ];
            })
            ->sort(function (array $a, array $b) {
                return [
                    $b['hours'],
                    $b['bookings'],
                    (int) $b['member']->total_cost,
                    (string) $a['member']->id,
                ] <=> [
                    $a['hours'],
                    $a['bookings'],
                    (int) $a['member']->total_cost,
                    (string) $b['member']->id,
                ];
            })
            ->take($limit)
            ->values()
            ->map(function (array $row, int $index) {
                /** @var Member $member */
                $member = $row['member'];

                return [
                    'id' => (string) $member->id,
                    'rank' => $index + 1,
                    'name' => $member->name,
                    'level' => $member->level,
                    'hours' => $row['hours'],
                    'bookings' => $row['bookings'],
                    'spend' => (int) $member->total_cost,
                    'trend' => null,
                    'avatar' => $member->avatar,
                ];
            })
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function athlete(string $id): array
    {
        $member = Member::query()->where('status', 'active')->findOrFail($id);
        $board = $this->athletes($this->rankedMembers(), PHP_INT_MAX);
        $card = collect($board)->firstWhere('id', (string) $member->id);

        $photos = array_values(array_filter([(string) $member->avatar]));
        $profile = app(ProfileService::class)->member((int) $member->id);
        $posts = $profile['id'] ? app(PostService::class)->list($profile['id'], ['per_page' => 3])['data'] : [];

        return [
            'id' => (string) $member->id,
            'profile_user_id' => $profile['id'],
            'rank' => $card['rank'] ?? null,
            'name' => $member->name,
            'handle' => 'member-'.$member->id,
            'club' => $profile['club'] ?? 'JBadminton',
            'level' => $member->level,
            'points' => $card['points'] ?? 0,
            'win' => $card['win'] ?? 0,
            'loss' => $card['loss'] ?? 0,
            'trend' => $card['trend'] ?? null,
            'avatar' => $member->avatar,
            'cover' => $profile['cover'] ?? null,
            'bio' => $profile['bio'] ?? null,
            'since' => $member->join_date?->format('Y'),
            'friends' => $profile['friend_count'] ?? null,
            'followers' => $profile['follower_count'] ?? null,
            'following' => $profile['following_count'] ?? null,
            'photos' => $photos,
            'posts' => $posts,
            'achievements' => [],
        ];
    }

    /**
     * @return Collection<string|int, object>
     */
    private function rankedMembers(): Collection
    {
        $totals = DB::table('competitive_points')
            ->selectRaw('member_id, SUM(points) as points, COUNT(*) as matches, SUM(CASE WHEN won THEN 1 ELSE 0 END) as wins')
            ->groupBy('member_id');
        return Member::query()->where('members.status', 'active')->leftJoinSub($totals, 'verified', 'members.id', '=', 'verified.member_id')
            ->select('members.*')
            ->selectRaw('COALESCE(verified.points, 0) as points, COALESCE(verified.matches, 0) as matches, COALESCE(verified.wins, 0) as wins')
            ->get();
    }

    public function snapshot(): void
    {
        $period = $this->period();
        DB::transaction(function () use ($period) {
            if (DB::table('ranking_snapshots')->where('period_start', $period)->exists()) {
                return;
            }
            foreach (array_chunk($this->athletes($this->rankedMembers(), PHP_INT_MAX), 300) as $rows) {
                DB::table('ranking_snapshots')->insertOrIgnore(array_map(fn ($row) => [
                    'period_start' => $period, 'member_id' => $row['id'], 'rank' => $row['rank'],
                ], $rows));
            }
        });
    }

    private function period(): string
    {
        return now('Asia/Ho_Chi_Minh')->startOfWeek()->toDateString();
    }

    private function monthBookingStats(): Collection
    {
        return Booking::query()
            ->selectRaw('member_id, SUM(hours) as hours, COUNT(*) as bookings')
            ->whereNotNull('member_id')
            ->whereHas('group', fn ($query) => $query->where('status', 'confirmed'))
            ->whereDate('booking_date', '>=', now('Asia/Ho_Chi_Minh')->startOfMonth()->toDateString())
            ->whereDate('booking_date', '<=', now('Asia/Ho_Chi_Minh')->toDateString())
            ->groupBy('member_id')
            ->get()
            ->keyBy('member_id');
    }
}
