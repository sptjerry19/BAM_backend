<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Badminton\Rewards;
use Illuminate\Console\Command;

/** Puts a letter, such as a season reward, into the game's mailbox. Safe to run again: nobody gets the same key twice. */
class SendBadmintonMail extends Command
{
    protected $signature = 'badminton:mail {key : Names the letter, such as season-1} {title} {body} {coins=0} {--user=* : Account ids; everybody when left out}';

    protected $description = 'Send a letter, with coins or without, to members of the badminton game';

    public function handle(Rewards $rewards): int
    {
        ['key' => $key, 'title' => $title, 'body' => $body, 'coins' => $coins] = $this->arguments();
        if (! preg_match('/^[a-z0-9-]{1,60}$/', $key) || ! ctype_digit((string) $coins) || $title === '' || mb_strlen($title) > 120) {
            $this->error('Key: a-z, 0-9 and -, at most 60. Coins: a whole number. Title: 1 to 120 characters.');

            return self::INVALID;
        }
        $sent = 0;
        User::when($this->option('user'), fn ($users, $ids) => $users->whereIn('id', $ids))->select('id')->chunkById(500, function ($users) use ($rewards, $key, $title, $body, $coins, &$sent) {
            foreach ($users as $user) {
                $sent += (int) $rewards->send($user->id, $key, $title, $body, (int) $coins);
            }
        });
        $this->info("Sent to $sent.");

        return self::SUCCESS;
    }
}
