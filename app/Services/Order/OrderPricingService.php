<?php

namespace App\Services\Order;

use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderPricingService
{
    public function fail(string $key): never
    {
        throw ValidationException::withMessages(['order' => [__('messages.order_'.$key)]]);
    }

    public function wallet(?int $member): array
    {
        if (! $member) {
            return ['balance' => 0, 'reserved' => 0, 'available' => 0];
        }
        DB::table('point_wallets')->insertOrIgnore(['member_id' => $member, 'balance' => 0, 'reserved' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $wallet = (array) DB::table('point_wallets')->where('member_id', $member)->lockForUpdate()->first();
        $wallet['available'] = $wallet['balance'] - $wallet['reserved'];

        return $wallet;
    }

    public function walletSummary(?int $member): array
    {
        return DB::transaction(fn () => $this->wallet($member));
    }

    public function calculate(array $data): array
    {
        $member = auth('api')->user()?->member_id;
        $lines = collect($data['items'])->sortBy('product_id', SORT_NUMERIC)->values();
        $products = Product::whereIn('id', $lines->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $items = [];
        $subtotal = 0;
        foreach ($lines as $line) {
            $p = $products->get($line['product_id']);
            $qty = (int) $line['qty'];
            if (! $p || $p->stock - $p->reserved_stock < $qty) {
                $this->fail('stock');
            }
            if ($p->price < 0 || $p->price > 1000000000) {
                $this->fail('price');
            }
            $items[] = ['product_id' => (string) $p->id, 'name' => $p->name, 'qty' => $qty, 'price' => $p->price, 'line_total' => $p->price * $qty];
            $subtotal += $p->price * $qty;
        }
        $shipping = $subtotal >= config('orders.free_shipping_subtotal') ? 0 : (int) config('orders.shipping_fee');
        $promotion = null;
        $discount = 0;
        if (! empty($data['voucher_code'])) {
            $promotion = Promotion::where('code', strtoupper(trim($data['voucher_code'])))->lockForUpdate()->first();
            if (! $promotion || ! $promotion->active || now()->lt($promotion->starts_at) || now()->gte($promotion->ends_at) || $subtotal < $promotion->min_subtotal) {
                $this->fail('voucher');
            }
            $used = DB::table('promotion_redemptions')->where('promotion_id', $promotion->id)->where('state', '!=', 'released');
            if ($promotion->max_uses !== null && (clone $used)->count() >= $promotion->max_uses) {
                $this->fail('voucher');
            }
            if ($promotion->per_user_limit !== null && (! $member || (clone $used)->where('member_id', $member)->count() >= $promotion->per_user_limit)) {
                $this->fail('voucher');
            }
            $discount = match ($promotion->type) {
                'percent' => intdiv($subtotal * (int) $promotion->value, 100), 'shipping' => $shipping, default => (int) $promotion->value
            };
            if ($promotion->max_discount !== null) {
                $discount = min($discount, (int) $promotion->max_discount);
            }
            $discount = min($discount, $promotion->type === 'shipping' ? $shipping : $subtotal);
        }
        $points = (int) ($data['points_to_use'] ?? 0);
        $wallet = $this->wallet($member);
        if ($points && (! $member || $points > $wallet['available'] || ($promotion && ! $promotion->allow_points))) {
            $this->fail('points');
        }
        $pointsDiscount = $points * (int) config('orders.point_value');
        if ($pointsDiscount > $subtotal + $shipping - $discount) {
            $this->fail('points');
        }

        return ['items' => $items, 'subtotal' => $subtotal, 'shipping_fee' => $shipping, 'voucher_discount' => $discount, 'points_discount' => $pointsDiscount, 'points_used' => $points, 'promotion_id' => $promotion?->id, 'voucher_code' => $promotion?->code, 'total' => $subtotal + $shipping - $discount - $pointsDiscount];
    }

    public function signature(array $pricing, int $expires): string
    {
        return hash_hmac('sha256', json_encode([$pricing, $expires, auth('api')->id()], JSON_THROW_ON_ERROR), config('app.key'));
    }

    public function quote(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $pricing = $this->calculate($data);
            $expires = now()->addMinutes(config('orders.quote_minutes'))->timestamp;

            return $pricing + ['currency' => 'VND', 'quote_expires_at' => $expires, 'quote_hash' => $this->signature($pricing, $expires)];
        });
    }
}
