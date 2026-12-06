<?php

namespace App\Services\Order;

use App\Http\Responses\ApiResponse;
use App\Jobs\Order\SendOrderNotification;
use App\Models\Order;
use App\Models\Product;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(private readonly OrderPricingService $pricing) {}

    public function create(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $key = hash_hmac('sha256', (auth('api')->id() ?? 'guest').':'.$data['idempotency_key'], config('app.key'));
            $body = $data;
            unset($body['quote_hash'], $body['quote_expires_at']);
            ksort($body);
            $fingerprint = hash('sha256', json_encode($body, JSON_THROW_ON_ERROR));
            DB::table('order_idempotencies')->insertOrIgnore(['key_hash' => $key, 'fingerprint' => $fingerprint, 'created_at' => now(), 'updated_at' => now()]);
            $idem = DB::table('order_idempotencies')->where('key_hash', $key)->lockForUpdate()->first();
            if (! hash_equals($idem->fingerprint, $fingerprint)) {
                $this->conflict('idempotency');
            }
            if ($idem->order_id) {
                return $this->resource(Order::findOrFail($idem->order_id), true);
            }
            $pricing = $this->pricing->calculate($data);
            if ($data['quote_expires_at'] <= now()->timestamp || ! hash_equals($this->pricing->signature($pricing, $data['quote_expires_at']), $data['quote_hash'])) {
                $this->conflict('quote_changed');
            }
            $order = new Order;
            $method = $data['payment_method'];
            if ($method !== 'cod' && ($pricing['total'] <= 0 || ($method === 'momo' && ($pricing['total'] < 1000 || $pricing['total'] > 50000000)))) {
                $this->pricing->fail('payment_amount');
            }
            $order->forceFill(array_merge($pricing, collect($data)->only(['customer_name', 'customer_phone', 'customer_email', 'shipping_address', 'note'])->all(), [
                'member_id' => auth('api')->user()?->member_id, 'public_id' => (string) Str::uuid(), 'lifecycle_version' => 1,
                'status' => 'pending', 'fulfillment_status' => 'pending', 'payment_status' => $method === 'cod' ? 'cod_due' : 'awaiting_payment', 'payment_method' => $method, 'expires_at' => now()->addHours(config('orders.hold_hours')),
            ]));
            $order->save();
            if ($method !== 'cod') {
                app(PaymentService::class)->open($order);
            }
            if (! $order->member_id) {
                $order->guest_token_hash = hash('sha256', $this->guestToken($order));
                $order->save();
            }
            foreach ($order->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                DB::table('inventory_baselines')->insertOrIgnore(['product_id' => $product->id, 'stock' => $product->stock, 'sold_count' => $product->sold_count ?? 0, 'created_at' => now()]);
                DB::table('products')->where('id', $item['product_id'])->increment('reserved_stock', $item['qty']);
                $this->inventoryEntry($order, $item, 'reserve', 0, $item['qty']);
            }
            if ($order->promotion_id) {
                DB::table('promotion_redemptions')->insert(['promotion_id' => $order->promotion_id, 'order_id' => $order->id, 'member_id' => $order->member_id, 'state' => 'reserved', 'created_at' => now(), 'updated_at' => now()]);
            }
            if ($order->points_used) {
                $this->points($order, 'reserve', 0, $order->points_used);
            }
            DB::table('order_idempotencies')->where('key_hash', $key)->update(['order_id' => $order->id]);
            $this->event($order, 'created', null, null);

            return $this->resource($order, true);
        }, 3);
    }

    public function conflict(string $key): never
    {
        throw new HttpResponseException(ApiResponse::error(__('messages.order_'.$key), 409));
    }

    private function guestToken(Order $order): string
    {
        return hash_hmac('sha256', 'guest-order:'.$order->public_id, config('app.key'));
    }

    public function visible(string $id, ?string $access = null, bool $lock = false): Order
    {
        $query = ctype_digit($id) ? Order::where('id', $id) : Order::where('public_id', $id);
        $order = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        $user = auth('api')->user();
        $owner = $user && $order->member_id && $user->member_id === $order->member_id;
        $guest = ! $order->member_id && $order->guest_token_hash && $access && hash_equals($order->guest_token_hash, hash('sha256', $access));
        abort_unless($owner || $user?->isAdmin() || $guest, 404);

        return $order;
    }

    public function resource(Order $order, bool $creation = false): array
    {
        $data = $order->toArray();
        $data['events'] = DB::table('order_events')->where('order_id', $order->id)->orderBy('id')->get();
        foreach ($data['events'] as $event) {
            $event->created_at = \Carbon\Carbon::parse($event->created_at, config('app.timezone'))->toIso8601String();
            $event->updated_at = \Carbon\Carbon::parse($event->updated_at, config('app.timezone'))->toIso8601String();
        }
        if (auth('api')->user()?->isAdmin()) {
            $data['notifications'] = DB::table('order_notifications')->whereIn('event_id', $data['events']->pluck('id'))->get(['id', 'event_id', 'status', 'attempts', 'sent_at']);
        }
        if ($creation && ! $order->member_id) {
            $data['guest_access'] = $this->guestToken($order);
        }
        $data['payment_instructions'] = $order->payment_method === 'cod' ? __('messages.order_cod_instructions') : __('payments.instructions');
        $data['payment'] = app(PaymentService::class)->detail($order);

        return $data;
    }

    public function listing(array $filters, bool $admin = false)
    {
        $query = Order::query();
        if (! $admin) {
            abort_unless(auth('api')->user()?->member_id, 403);
            $query->where('member_id', auth('api')->user()->member_id);
        }
        foreach (['fulfillment_status', 'payment_status'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        if (! empty($filters['search'])) {
            $query->where(fn ($q) => $q->where('customer_name', 'like', '%'.$filters['search'].'%')->orWhere('customer_email', 'like', '%'.$filters['search'].'%'));
        }

        return $query->orderByDesc('id')->paginate($filters['per_page'] ?? 15);
    }

    public function cancel(string $id, array $data, ?string $access): array
    {
        return DB::transaction(function () use ($id, $data, $access) {
            $order = $this->visible($id, $access, true);
            if ($order->fulfillment_status === 'packing' && ! auth('api')->user()?->isAdmin()) {
                if (! $order->cancellation_requested_at) {
                    $order->cancellation_requested_at = now();
                    $order->save();
                    $this->event($order, 'cancel_requested', 'packing', $data['reason']);
                }

                return $this->resource($order);
            }

            return $this->change($order, 'cancelled', $data);
        }, 3);
    }

    public function transition(string $id, array $data): array
    {
        return DB::transaction(fn () => $this->change($this->visible($id, null, true), $data['status'], $data), 3);
    }

    private function change(Order $order, string $target, array $data, bool $refunding = false): array
    {
        $from = $order->fulfillment_status;
        if ($order->lifecycle_version !== 1) {
            $this->conflict('legacy');
        }
        if ($from === $target) {
            return $this->resource($order);
        }
        if (! $refunding && $order->payment_status === 'paid' && $target === 'cancelled') {
            $this->conflict('refund_required');
        }
        if ($order->payment_method !== 'cod' && $order->payment_status !== 'paid' && in_array($target, ['confirmed', 'packing', 'shipped', 'delivered'], true)) {
            $this->conflict('payment_required');
        }
        $allowed = ['pending' => ['confirmed', 'cancelled', 'expired'], 'confirmed' => ['packing', 'cancelled'], 'packing' => ['shipped', 'cancelled'], 'shipped' => ['delivered']];
        if (! in_array($target, $allowed[$from] ?? [], true)) {
            $this->conflict('transition');
        }
        if ($from === 'pending' && ! in_array($target, ['expired', 'cancelled'], true) && $order->expires_at?->lte(now())) {
            $this->conflict('expired');
        }
        if ($target === 'delivered' && $order->payment_method === 'cod' && empty($data['cod_collected'])) {
            $this->pricing->fail('cod');
        }
        if ($target === 'shipped' && empty($data['tracking_number'])) {
            $this->pricing->fail('tracking');
        }
        Product::whereIn('id', array_column($order->items, 'product_id'))->orderBy('id')->lockForUpdate()->get();
        if ($order->promotion_id) {
            DB::table('promotions')->where('id', $order->promotion_id)->lockForUpdate()->first();
        }
        if ($order->member_id) {
            $this->pricing->wallet($order->member_id);
        }
        if (in_array($target, ['cancelled', 'expired', 'delivered'], true)) {
            $sale = $target === 'delivered';
            foreach ($order->items as $item) {
                $p = DB::table('products')->where('id', $item['product_id']);
                if ($p->value('reserved_stock') < $item['qty'] || ($sale && $p->value('stock') < $item['qty'])) {
                    $this->conflict('inventory');
                }
                $p->decrement('reserved_stock', $item['qty']);
                if ($sale) {
                    $p->decrement('stock', $item['qty']);
                    $p->increment('sold_count', $item['qty']);
                }
                $this->inventoryEntry($order, $item, $sale ? 'sale' : 'release', $sale ? -$item['qty'] : 0, -$item['qty']);
            }
            if ($order->promotion_id) {
                DB::table('promotion_redemptions')->where('order_id', $order->id)->update(['state' => $sale ? 'consumed' : 'released', 'updated_at' => now()]);
            }
            if ($order->points_used) {
                $this->points($order, $sale ? 'spend' : 'release', $sale ? -$order->points_used : 0, -$order->points_used);
            }
            if ($sale && $order->member_id) {
                $this->points($order, 'earn', intdiv($order->total, config('orders.earn_per_vnd')), 0);
            }
            $order->payment_status = $sale ? 'paid' : 'void';
        }
        $order->fulfillment_status = $target;
        if ($target !== 'pending') {
            $order->expires_at = null;
        }
        if ($target === 'shipped') {
            $order->tracking_number = $data['tracking_number'];
            $order->status = 'shipped';
        }
        if ($target === 'delivered') {
            $order->status = 'paid';
        }
        $order->save();
        if ($target === 'delivered' && $order->payment_method === 'cod') {
            app(PaymentService::class)->codDelivered($order, $data['reason'] ?? '');
        }
        if (! $refunding && in_array($target, ['cancelled', 'expired'], true)) {
            app(PaymentService::class)->cancelPending($order);
        }
        $this->event($order, $target, $from, $data['reason'] ?? null);

        return $this->resource($order);
    }

    public function confirmPayment(Order $order): void
    {
        $order->forceFill(['payment_status' => 'paid', 'fulfillment_status' => 'confirmed', 'expires_at' => null])->save();
        $this->event($order, 'payment_confirmed', 'pending', null);
    }

    public function finalizeRefund(Order $order, string $reason, bool $returned): void
    {
        $from = $order->fulfillment_status;
        if (in_array($from, ['pending', 'confirmed', 'packing'], true)) {
            $this->change($order, 'cancelled', ['reason' => $reason], true);
        } else {
            if ($from !== 'delivered' || ! $returned) {
                $this->conflict('return_required');
            }
            $products = Product::whereIn('id', array_column($order->items, 'product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($order->promotion_id) {
                DB::table('promotions')->where('id', $order->promotion_id)->lockForUpdate()->first();
            }
            if ($order->member_id) {
                $wallet = $this->pricing->wallet($order->member_id);
                $earned = (int) DB::table('point_ledger')->where('order_id', $order->id)->where('kind', 'earn')->value('balance_delta');
                $delta = $order->points_used - $earned;
                if ($wallet['available'] + $delta < 0) {
                    $this->conflict('points_refund');
                }
                $this->points($order, 'refund', $delta, 0);
            }
            foreach ($order->items as $item) {
                if (($products->get($item['product_id'])?->sold_count ?? 0) < $item['qty']) {
                    $this->conflict('inventory');
                }
                DB::table('products')->where('id', $item['product_id'])->increment('stock', $item['qty']);
                DB::table('products')->where('id', $item['product_id'])->decrement('sold_count', $item['qty']);
                $this->inventoryEntry($order, $item, 'refund', $item['qty'], 0);
            }
            DB::table('promotion_redemptions')->where('order_id', $order->id)->update(['state' => 'released', 'updated_at' => now()]);
        }
        $order->forceFill(['payment_status' => 'refunded'])->save();
        $this->event($order, 'refunded', $from, $reason);
    }

    public function expire(): int
    {
        $count = 0;
        Order::where('lifecycle_version', 1)->where('fulfillment_status', 'pending')->where('expires_at', '<=', now())->chunkById(100, function ($orders) use (&$count) {
            foreach ($orders as $order) {
                DB::transaction(function () use ($order, &$count) {
                    $current = Order::whereKey($order->id)->lockForUpdate()->first();
                    if ($current->fulfillment_status === 'pending' && $current->expires_at?->lte(now())) {
                        $this->change($current, 'expired', ['reason' => __('messages.order_expired')]);
                        $count++;
                    }
                }, 3);
            }
        });

        return $count;
    }

    private function inventoryEntry(Order $order, array $item, string $kind, int $stock, int $reserved): void
    {
        DB::table('inventory_ledger')->insert(['order_id' => $order->id, 'product_id' => $item['product_id'], 'kind' => $kind, 'stock_delta' => $stock, 'reserved_delta' => $reserved, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function points(Order $order, string $kind, int $balance, int $reserved): void
    {
        DB::table('point_wallets')->where('member_id', $order->member_id)->update(['balance' => DB::raw('balance + '.(int) $balance), 'reserved' => DB::raw('reserved + '.(int) $reserved), 'updated_at' => now()]);
        DB::table('point_ledger')->insert(['order_id' => $order->id, 'member_id' => $order->member_id, 'kind' => $kind, 'balance_delta' => $balance, 'reserved_delta' => $reserved, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function event(Order $order, string $action, ?string $from, ?string $reason): void
    {
        $event = DB::table('order_events')->insertGetId(['order_id' => $order->id, 'actor_id' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : auth('api')->id(), 'action' => $action, 'from_status' => $from, 'to_status' => $order->fulfillment_status, 'reason' => $reason, 'created_at' => now(), 'updated_at' => now()]);
        $notification = DB::table('order_notifications')->insertGetId(['event_id' => $event, 'recipient' => $order->customer_email, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        DB::afterCommit(function () use ($notification) {
            try {
                SendOrderNotification::dispatch($notification);
            } catch (\Throwable $e) {
                Log::warning('Order notification queued for recovery', ['notification_id' => $notification]);
            }
        });
    }
}
