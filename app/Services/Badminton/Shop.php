<?php

namespace App\Services\Badminton;

/** Buying and wearing. */
class Shop
{
    public function __construct(private readonly Catalogue $catalogue, private readonly Wallet $wallet) {}

    /**
     * Buy once per request id: sent again, it returns the transaction it made the first time.
     *
     * @param  int  $seen  The price the player agreed to.
     */
    public function buy(int $user, string $request, string $item, int $seen): object
    {
        return $this->wallet->change($user, function (object $wallet) use ($user, $request, $item, $seen) {
            $source = 'buy:'.strtolower($request);
            if ($made = $this->wallet->entry($user, $source)) {
                return $made->item === $item ? $made : throw new Refusal('request_used');
            }
            if (in_array($item, $this->wallet->items($user), true)) {
                throw new Refusal('owned');
            }
            $price = $this->catalogue->prices()[$item] ?? throw new Refusal('unavailable');
            if ($price !== $seen) {
                throw new Refusal('price_changed');
            }

            return $this->wallet->purchase($wallet, $source, $item, $price);
        });
    }

    /**
     * Save what the member wears, without anything unknown, retired or not owned.
     *
     * @param  array<mixed>  $outfit
     * @param  bool  $guest  From a guest profile: only taken by an account that has not chosen an outfit yet.
     * @return list<string> Slots that could not be kept.
     */
    public function wear(int $user, array $outfit, bool $guest): array
    {
        return $this->wallet->change($user, function (object $wallet) use ($user, $outfit, $guest) {
            if ($guest && $wallet->outfit !== null) {
                return [];
            }
            [$kept, $repaired] = $this->catalogue->repair($outfit, $this->wallet->items($user));
            $this->wallet->save($wallet, ['outfit' => json_encode($kept)]);

            return $repaired;
        });
    }
}
