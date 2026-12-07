<?php

namespace App\Services\Storefront;

use App\Models\Court;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountStorefront
{
    public function read(int $user): array
    {
        $row = DB::table('account_storefronts')->where('user_id', $user)->first();

        return [
            'revision' => (int) ($row->revision ?? 0),
            'cart' => $row ? json_decode($row->cart, true) : [],
            'favorites' => $row ? json_decode($row->favorites, true) : [],
        ];
    }

    public function write(int $user, array $draft): array
    {
        return DB::transaction(function () use ($user, $draft) {
            User::whereKey($user)->lockForUpdate()->firstOrFail();
            $state = $this->read($user);
            $cart = $draft['cart'] ?? $state['cart'];
            $favorites = $draft['favorites'] ?? $state['favorites'];
            if (isset($draft['request_id'])) {
                $added = DB::table('storefront_imports')->insertOrIgnore(['user_id' => $user, 'request_id' => $draft['request_id']]);
                if (! $added) {
                    return $state;
                }
                $cart = array_values(array_slice(array_column($state['cart'], null, 'productId') + array_column($cart, null, 'productId'), 0, 100, true));
                $favorites = array_slice(array_values(array_unique(array_merge($state['favorites'], $favorites))), 0, 200);
            } else {
                abort_if((int) $draft['revision'] !== $state['revision'], 409, __('messages.storefront_conflict'));
            }

            $products = Product::whereKey(array_column($cart, 'productId'))->pluck('id')->flip();
            $cart = array_values(array_filter($cart, fn ($line) => $products->has($line['productId'])));
            $wanted = collect($favorites)->groupBy(fn ($key) => explode(':', $key, 2)[0]);
            $existing = [];
            foreach (['product' => Product::class, 'court' => Court::class] as $kind => $model) {
                $ids = $wanted->get($kind, collect())->map(fn ($key) => explode(':', $key, 2)[1])->all();
                foreach ($model::whereKey($ids)->pluck('id') as $id) {
                    $existing[$kind.':'.$id] = true;
                }
            }
            $favorites = array_values(array_intersect($favorites, array_keys($existing)));
            $revision = $state['revision'] + 1;
            DB::table('account_storefronts')->updateOrInsert(['user_id' => $user], [
                'revision' => $revision, 'cart' => json_encode($cart, JSON_THROW_ON_ERROR),
                'favorites' => json_encode($favorites, JSON_THROW_ON_ERROR),
            ]);

            return compact('revision', 'cart', 'favorites');
        });
    }
}
