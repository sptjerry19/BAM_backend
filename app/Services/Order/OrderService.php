<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /** Prices, total and status are decided here; whatever the client sends for them is not used. */
    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $quantities = $this->quantities($data['items']);
            if ($quantities !== [] && max($quantities) > config('orders.max_quantity')) {
                throw ValidationException::withMessages([
                    'items' => [__('messages.order_quantity_limit', ['max' => config('orders.max_quantity')])],
                ]);
            }

            $products = $this->takeStock($quantities);
            $items = [];
            $total = 0;
            foreach ($quantities as $id => $qty) {
                $product = $products[$id];
                $price = (int) $product->price;
                $items[] = ['product_id' => $product->id, 'name' => $product->name, 'qty' => $qty, 'price' => $price];
                $total += $price * $qty;
            }

            return Order::create([
                'member_id' => auth('api')->user()?->member_id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'],
                'shipping_address' => $data['shipping_address'],
                'note' => $data['note'] ?? null,
                'payment_method' => $data['payment_method'] ?? 'cod',
                'total' => $total,
                // Real Apple Pay / MoMo gateways are not wired yet — keep pending until paid offline.
                'status' => 'pending',
                'items' => $items,
                'holds_stock' => true,
                'hold_until' => now()->addHours(config('orders.hold_hours')),
            ])->load('member');
        });
    }

    /** For the admin: newest first. */
    public function list(array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $orders = Order::query()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $id = ltrim($search, '#');
                // instr and not LIKE: a % or _ in the search is only a character.
                $query->where(fn ($match) => $match
                    ->whereRaw('instr(customer_name, ?) > 0', [$search])
                    ->orWhereRaw('instr(customer_phone, ?) > 0', [$search])
                    ->orWhereRaw('instr(customer_email, ?) > 0', [$search])
                    ->when(ctype_digit($id), fn ($q) => $q->orWhere('id', $id)));
            })
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20);

        $this->nameItems($orders->getCollection());

        return $orders;
    }

    /** The order is locked, so two admins, or an admin and the clock, cannot both return the same goods. */
    public function changeStatus(string $id, string $status, ?string $note, ?int $userId): Order
    {
        return DB::transaction(function () use ($id, $status, $note, $userId) {
            $order = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if (! in_array($status, Order::TRANSITIONS[$order->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => [__('messages.order_status_refused')]]);
            }

            $this->apply($order, $status, $note, $userId);
            $this->nameItems(collect([$order]));

            return $order;
        });
    }

    /** Cancels the orders nobody confirmed in time. Returns how many. */
    public function cancelExpired(): int
    {
        $due = fn () => Order::query()->where('status', 'pending')->where('holds_stock', true)->where('hold_until', '<=', now());
        $cancelled = 0;

        foreach ($due()->orderBy('id')->pluck('id') as $id) {
            $cancelled += DB::transaction(function () use ($due, $id) {
                // Read again under the lock: an admin may have confirmed it since.
                $order = $due()->whereKey($id)->lockForUpdate()->first();
                if (! $order) {
                    return 0;
                }
                $this->apply($order, 'cancelled', __('messages.order_expired', ['hours' => config('orders.hold_hours')], 'vi'), null);

                return 1;
            });
        }

        return $cancelled;
    }

    private function apply(Order $order, string $status, ?string $note, ?int $userId): void
    {
        $quantities = $this->quantities($order->items ?? []);
        if ($status === 'cancelled' && $order->holds_stock) {
            // One order of ids here too; a product that was deleted meanwhile has nothing to return to.
            foreach ($this->lockProducts($quantities) as $productId => $product) {
                $product->increment('stock', $quantities[$productId]);
            }
            $order->holds_stock = false;
        } elseif ($order->status === 'cancelled') {
            $this->takeStock($quantities);
            $order->holds_stock = true;
        }

        $order->fill([
            'status' => $status,
            'hold_until' => null,
            'status_note' => $note,
            'status_changed_at' => now(),
            'status_changed_by' => $userId,
        ])->save();
    }

    /** @return array<int, int> pieces by product id */
    private function quantities(array $items): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $id = (int) $item['product_id'];
            $quantities[$id] = ($quantities[$id] ?? 0) + (int) $item['qty'];
        }

        return $quantities;
    }

    /**
     * Locked in one order of ids, so two orders for the same products wait for each other instead of deadlocking.
     *
     * @return array<int, Product> by id
     */
    private function lockProducts(array $quantities): array
    {
        return Product::query()->whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get()->keyBy('id')->all();
    }

    /** @return array<int, Product> by id */
    private function takeStock(array $quantities): array
    {
        $products = $this->lockProducts($quantities);
        foreach ($quantities as $id => $qty) {
            if (($products[$id] ?? null)?->stock < $qty) {
                throw ValidationException::withMessages(['items' => [__('messages.out_of_stock')]]);
            }
            $products[$id]->decrement('stock', $qty);
        }

        return $products;
    }

    /** Orders from before the name was stored with the item get the product's present name. */
    private function nameItems(iterable $orders): void
    {
        $missing = collect($orders)->flatMap(fn (Order $order) => collect($order->items)->whereNull('name')->pluck('product_id'))->unique();
        $names = $missing->isEmpty() ? collect() : Product::query()->whereIn('id', $missing)->pluck('name', 'id');
        foreach ($orders as $order) {
            $order->items = array_map(fn ($item) => $item + ['name' => $names[$item['product_id']] ?? null], $order->items ?? []);
        }
    }
}
