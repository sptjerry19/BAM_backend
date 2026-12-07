<?php

namespace App\Services\Ranking;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CompetitiveResults
{
    private const FIELDS = ['first_id', 'second_id', 'winner_id', 'played_on', 'note'];

    public function list()
    {
        return DB::table('competitive_matches as m')->join('members as a', 'm.first_id', '=', 'a.id')
            ->join('members as b', 'm.second_id', '=', 'b.id')
            ->select('m.*', 'a.name as first_name', 'b.name as second_name')->orderByDesc('m.id')->paginate(25);
    }

    public function create(array $result, int $actor): object
    {
        return DB::transaction(function () use ($result, $actor) {
            $id = DB::table('competitive_matches')->insertGetId(Arr::only($result, self::FIELDS) + [
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $this->record($id, $actor);
        });
    }

    public function update(int $id, array $data, int $actor): object
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $row = DB::table('competitive_matches')->lockForUpdate()->find($id);
            abort_unless($row, 404);
            abort_if((int) $row->revision !== (int) $data['revision'] || $row->status === 'cancelled', 409, __('messages.match_conflict'));
            abort_if($data['action'] === 'approve' && $row->status !== 'draft', 409, __('messages.match_conflict'));

            $changes = match ($data['action']) {
                'edit' => Arr::only($data, self::FIELDS) + ['status' => 'draft'],
                'approve' => ['status' => 'approved'],
                'cancel' => ['status' => 'cancelled'],
            };
            DB::table('competitive_matches')->where('id', $id)->update($changes + ['revision' => $row->revision + 1, 'updated_at' => now()]);
            DB::table('competitive_points')->where('match_id', $id)->delete();
            if ($data['action'] === 'approve') {
                DB::table('competitive_points')->insert(array_map(fn ($member) => [
                    'match_id' => $id, 'member_id' => $member,
                    'points' => (int) $member === (int) $row->winner_id ? 3 : 1, 'won' => (int) $member === (int) $row->winner_id,
                ], [$row->first_id, $row->second_id]));
            }

            return $this->record($id, $actor, $data['action'], $data['note'] ?? null);
        });
    }

    private function record(int $id, int $actor, string $action = 'create', ?string $note = null): object
    {
        $row = DB::table('competitive_matches')->find($id);
        DB::table('competitive_match_events')->insert([
            'match_id' => $id, 'revision' => $row->revision, 'actor_id' => $actor,
            'result' => json_encode(['action' => $action, 'note' => $note, 'match' => $row], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
        return $row;
    }
}
