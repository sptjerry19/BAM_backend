<?php

namespace App\Services\Badminton;

use Closure;
use Illuminate\Support\Facades\DB;

/** Coins and items of a member. Every change happens in one transaction, with the member's wallet row locked. */
class Wallet
{
    public function __construct(private readonly Catalogue $catalogue) {}

    /** The wallet as it is, opened on the first visit. */
    public function of(int $user): object
    {
        $wallet = DB::table('badminton_wallets')->where('user_id', $user)->first();

        return $wallet?->opened_at ? $wallet : $this->change($user, fn (object $wallet) => $wallet);
    }

    /**
     * Run `$work` with the locked wallet; changes of one member wait for each other. An exception undoes all of it.
     *
     * @template T
     *
     * @param  Closure(object): T  $work
     * @return T
     */
    public function change(int $user, Closure $work): mixed
    {
        // Before the main transaction: inside it, two first visits would share a lock on the row and then block each other.
        // In one of its own, because MySQL can still pick this insert as the victim of a deadlock, and only a transaction is tried again.
        DB::transaction(fn () => DB::table('badminton_wallets')->insertOrIgnore(['user_id' => $user, 'created_at' => now(), 'updated_at' => now()]), 3);

        return DB::transaction(function () use ($user, $work) {
            $wallet = DB::table('badminton_wallets')->where('user_id', $user)->lockForUpdate()->first();
            if (! $wallet->opened_at) {
                $this->open($wallet);
            }

            return $work($wallet);
        }, 3);
    }

    /** The ledger line with this source, if it was written. */
    public function entry(int $user, string $source): ?object
    {
        return DB::table('badminton_ledger')->where(['user_id' => $user, 'source' => $source])->first();
    }

    /** Add a ledger line and move the balance of a locked wallet with it. A source can be used once per member. */
    public function add(object $wallet, string $source, int $amount, ?string $item = null): object
    {
        $balance = $wallet->balance + $amount;
        if ($balance < 0) {
            throw new Refusal('insufficient');
        }
        $line = ['user_id' => $wallet->user_id, 'source' => $source, 'amount' => $amount, 'balance' => $balance,
            'item' => $item, 'catalogue' => $item === null ? null : $this->catalogue->version(), 'created_at' => now()];
        $id = DB::table('badminton_ledger')->insertGetId($line);
        $this->save($wallet, ['balance' => $balance]);

        return (object) (['id' => $id] + $line);
    }

    /** Charge a locked wallet for an item and hand it over. */
    public function purchase(object $wallet, string $source, string $item, int $price): object
    {
        $line = $this->add($wallet, $source, -$price, $item);
        DB::table('badminton_items')->insert(['user_id' => $wallet->user_id, 'item' => $item, 'created_at' => now()]);

        return $line;
    }

    /** @return list<string> Items the member bought. */
    public function items(int $user): array
    {
        return DB::table('badminton_items')->where('user_id', $user)->orderBy('item')->pluck('item')->all();
    }

    /** @param  array<string, mixed>  $values */
    public function save(object $wallet, array $values): void
    {
        DB::table('badminton_wallets')->where('user_id', $wallet->user_id)->update($values + ['updated_at' => now()]);
        foreach ($values as $name => $value) {
            $wallet->$name = $value;
        }
    }

    /**
     * First wallet: the starting coins, less what the account had already bought while the shop lived in the browser.
     * That list was written by the browser, so each item is charged at its price and left out when the coins run short.
     */
    private function open(object $wallet): void
    {
        $this->add($wallet, 'opening', (int) config('badminton_economy.opening_coins'));
        $old = json_decode(DB::table('game_progress')->where('user_id', $wallet->user_id)->value('data') ?? '', true);
        $bought = is_array($old['purchased'] ?? null) ? $old['purchased'] : [];
        foreach ($this->catalogue->prices() as $item => $price) {
            if (in_array($item, $bought, true) && $price <= $wallet->balance) {
                $this->purchase($wallet, 'opening:'.$item, $item, $price);
            }
        }
        $worn = $old['equipped'] ?? null;
        $this->save($wallet, ['opened_at' => now(),
            'outfit' => is_array($worn) ? json_encode($this->catalogue->repair($worn, $this->items($wallet->user_id))[0]) : null]);
    }
}
