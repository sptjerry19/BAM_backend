<?php

namespace App\Services\Badminton;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Who has the game open now. Only friends may be told, and never about a member who hides it. */
class Presence
{
    public function __construct(private readonly GameProfile $profiles) {}

    /** A signed-in game page of this member is open. */
    public function beat(int $user): void
    {
        $this->profiles->of($user);
        DB::table('badminton_profiles')->where('user_id', $user)->update(['last_seen_at' => now()]);
    }

    /** The member signed out. Another device that is still open brings them back with its next report. */
    public function leave(int $user): void
    {
        DB::table('badminton_profiles')->where('user_id', $user)->update(['last_seen_at' => null]);
    }

    /** Whether friends see the owner of this `badminton_profiles` row online; hidden looks the same as offline. */
    public function shown(?object $row): bool
    {
        return $row && ! $row->hide_presence && $row->last_seen_at !== null && Carbon::parse($row->last_seen_at)->gte($this->since());
    }

    /** Members last seen before this moment are offline. */
    public function since(): CarbonInterface
    {
        return now()->subSeconds((int) config('badminton.presence.online_seconds'));
    }
}
