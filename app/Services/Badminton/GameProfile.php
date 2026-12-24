<?php

namespace App\Services\Badminton;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** A member's badminton row: friend code and XP. Created the first time it is needed. */
class GameProfile
{
    /** No 0/O/1/I, like the room codes of the game. */
    private const LETTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** @return object{user_id: int, friend_code: string, xp: int} */
    public function of(int $user): object
    {
        for ($try = 0; ; $try++) {
            if ($row = DB::table('badminton_profiles')->where('user_id', $user)->first()) {
                return $row;
            }
            try {
                DB::table('badminton_profiles')->insert(['user_id' => $user, 'friend_code' => $this->code(), 'created_at' => now(), 'updated_at' => now()]);
            } catch (UniqueConstraintViolationException $taken) {
                // Another request made the row, or the code is in use: look again, then try another code.
                if ($try >= 5) {
                    throw $taken;
                }
            }
        }
    }

    public function level(int $xp): int
    {
        return 1 + intdiv($xp, max(1, (int) config('badminton.xp_per_level')));
    }

    private function code(): string
    {
        return implode('', array_map(fn () => self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)], range(1, 8)));
    }
}
