<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Badminton\GameProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\OutputInterface;

/** Makes the accounts that the match server of the badminton game plays, and lists them for it. Safe to run again: only missing ones are added. */
class SeedBadmintonBots extends Command
{
    protected $signature = 'badminton:bots {--count=60 : How many accounts there should be} {--out= : File for the list; printed when left out}';

    protected $description = 'Create the accounts that play the badminton game when nobody else is there';

    public function handle(GameProfile $profiles): int
    {
        $levels = (int) config('badminton_bots.levels');
        $count = $this->option('count');
        if (! ctype_digit((string) $count) || (int) $count < 1) {
            $this->error('Count: a whole number from 1.');

            return self::INVALID;
        }
        $wanted = array_count_values(array_map(fn ($n) => $n % $levels + 1, range(0, (int) $count - 1)));
        // All or none, so that running out of names leaves nothing half done.
        $made = DB::transaction(function () use ($profiles, $wanted) {
            $have = DB::table('badminton_bots')->lockForUpdate()->pluck('level')->countBy();
            $missing = collect($wanted)->flatMap(fn ($number, $level) => array_fill(0, max(0, $number - $have->get($level, 0)), $level))->shuffle();
            $names = $this->names();
            if ($names->count() < $missing->count()) {
                return null;
            }
            $avatars = config('badminton.avatars');
            foreach ($missing->values() as $n => $level) {
                // Nobody learns the password, and `.invalid` can never receive a letter to change it. No shop member, so customer lists stay as they are.
                $user = User::create(['name' => $names[$n], 'email' => Str::lower(Str::random(20)).'@players.invalid', 'password' => Str::random(64), 'role' => 'user']);
                $profiles->of($user->id);
                DB::table('badminton_profiles')->where('user_id', $user->id)->update(['xp' => random_int(...config('badminton_bots.xp')), 'avatar' => $avatars[array_rand($avatars)]]);
                DB::table('badminton_bots')->insert(['user_id' => $user->id, 'level' => $level, 'created_at' => now(), 'updated_at' => now()]);
            }

            return $missing->count();
        });
        if ($made === null) {
            $this->error('Not enough free names in config/badminton_bots.php. Nothing was changed.');

            return self::FAILURE;
        }
        $json = json_encode($this->accounts(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if (! $out = $this->option('out')) {
            // The list alone, so that it can be sent into a file.
            $this->output->writeln($json, OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        }
        if (@file_put_contents($out, $json."\n") === false) {
            $this->error("The accounts are there, but $out cannot be written.");

            return self::FAILURE;
        }
        $this->info("Made $made. The list is in $out.");

        return self::SUCCESS;
    }

    /** Names nobody has, in any order. MySQL compares them without case and accents, so this does too. */
    private function names(): Collection
    {
        $plain = fn (?string $name) => Str::lower(Str::ascii(trim((string) $name)));
        $names = collect(config('badminton_bots.names'))->unique($plain);
        $taken = User::pluck('name')->merge(DB::table('user_profiles')->whereNotNull('username')->pluck('username'))->map($plain)->flip();

        return $names->reject(fn ($name) => $taken->has($plain($name)))->shuffle()->values();
    }

    /** @return list<array{id: int, name: string, character: string, level: int}> */
    private function accounts(): array
    {
        return DB::table('badminton_bots as b')->join('users as u', 'u.id', '=', 'b.user_id')->join('badminton_profiles as p', 'p.user_id', '=', 'b.user_id')
            ->orderBy('b.user_id')->get(['u.id', 'u.name', 'p.avatar', 'b.level'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'name' => $row->name, 'character' => $row->avatar, 'level' => (int) $row->level])->all();
    }
}
