<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Tests\Concerns\UsesSecurityDatabase;
use Tests\TestCase;

class OrderHandlingTest extends TestCase
{
    use UsesSecurityDatabase;

    private const STOCK = 20;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1 => 'Racket', 2 => 'Shoes'] as $id => $name) {
            Product::create(['id' => $id, 'name' => $name, 'brand' => 'Test', 'category' => 'racket', 'price' => 100, 'stock' => self::STOCK, 'rating' => 0, 'reviews' => 0]);
        }
    }

    private function buy(array $items = [1 => 3], array $changes = [])
    {
        return $this->postJson('/api/orders', $changes + [
            'customer_name' => 'Test Buyer', 'customer_phone' => '0900000000', 'customer_email' => 'buyer@example.test',
            'shipping_address' => '123 Test Street', 'payment_method' => 'cod',
            'items' => collect($items)->map(fn ($qty, $id) => ['product_id' => (string) $id, 'qty' => $qty])->values()->all(),
        ]);
    }

    private function order(array $items = [1 => 3], array $changes = []): int
    {
        return $this->buy($items, $changes)->assertCreated()->json('data.id');
    }

    private function signIn(string $role): User
    {
        $user = User::create(['name' => $role, 'email' => $role.'@example.test', 'password' => 'test-password', 'role' => $role]);
        $this->withToken(auth('api')->login($user));

        return $user;
    }

    private function change(int $id, string $status, ?string $note = null)
    {
        return $this->patchJson("/api/orders/$id/status", ['status' => $status, 'note' => $note]);
    }

    private function stock(int $product = 1): int
    {
        return Product::findOrFail($product)->stock;
    }

    /** An order as it was stored before stock was counted. */
    private function oldOrder(): Order
    {
        return Order::create(['customer_name' => 'Old', 'total' => 100, 'status' => 'pending', 'items' => [['product_id' => 1, 'qty' => 1, 'price' => 100]]]);
    }

    public function test_only_an_admin_can_see_and_change_orders(): void
    {
        $id = $this->order();
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->change($id, 'cancelled')->assertUnauthorized();

        $this->signIn('user');
        $this->getJson('/api/orders')->assertForbidden();
        $this->change($id, 'cancelled')->assertForbidden();
        $this->assertSame('pending', Order::findOrFail($id)->status);
    }

    public function test_the_product_id_may_be_a_number_as_the_web_sends_it(): void
    {
        $this->buy([], ['items' => [['product_id' => 1, 'qty' => 1]]])->assertCreated();
        $this->buy([], ['items' => [['product_id' => '1', 'qty' => 1]]])->assertCreated();
        foreach (['1abc', 1.5, 999, null] as $id) {
            $this->buy([], ['items' => [['product_id' => $id, 'qty' => 1]]])->assertUnprocessable();
        }
    }

    public function test_an_order_has_limits_that_cannot_be_split_over_lines(): void
    {
        config(['orders.max_quantity' => 5, 'orders.max_products' => 2]);
        $this->buy([1 => 6])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->buy([], ['items' => [['product_id' => '1', 'qty' => 3], ['product_id' => '1', 'qty' => 3]]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->buy([], ['items' => array_fill(0, 3, ['product_id' => '1', 'qty' => 1])])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(self::STOCK, $this->stock());

        $this->buy([1 => 5, 2 => 5])->assertCreated();
        $this->assertSame(self::STOCK - 5, $this->stock());
    }

    public function test_an_admin_takes_an_order_from_confirmed_to_shipped(): void
    {
        $id = $this->order();
        $admin = $this->signIn('admin');
        $this->assertNotNull(Order::findOrFail($id)->hold_until);

        $this->change($id, 'shipped')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->change($id, 'confirmed', 'Called the customer')->assertOk()->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.hold_until', null)->assertJsonPath('data.status_note', 'Called the customer')
            ->assertJsonPath('data.status_changed_by', $admin->id);
        $this->change($id, 'paid')->assertOk();
        $this->change($id, 'shipped')->assertOk();
        $this->change($id, 'nonsense')->assertUnprocessable();
        $this->change(999, 'confirmed')->assertNotFound();
        $this->assertSame(self::STOCK - 3, $this->stock());
    }

    public function test_cancelling_returns_the_goods_once_and_restoring_takes_them_again(): void
    {
        $id = $this->order([1 => 3, 2 => 2]);
        $this->signIn('admin');

        $this->change($id, 'cancelled')->assertOk();
        $this->change($id, 'cancelled')->assertUnprocessable();
        $this->assertSame([self::STOCK, self::STOCK], [$this->stock(1), $this->stock(2)]);

        $this->change($id, 'confirmed')->assertOk();
        $this->assertSame([self::STOCK - 3, self::STOCK - 2], [$this->stock(1), $this->stock(2)]);

        $this->change($id, 'cancelled')->assertOk();
        Product::whereKey(2)->update(['stock' => 1]);
        $this->change($id, 'confirmed')->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame([self::STOCK, 1, 'cancelled'], [$this->stock(1), $this->stock(2), Order::findOrFail($id)->status]);
    }

    public function test_goods_of_a_refused_delivery_come_back_and_a_deleted_product_is_no_obstacle(): void
    {
        $id = $this->order([1 => 3, 2 => 2]);
        $this->signIn('admin');
        foreach (['confirmed', 'shipped'] as $status) {
            $this->change($id, $status)->assertOk();
        }
        Product::whereKey(2)->delete();
        $this->change($id, 'cancelled')->assertOk();
        $this->assertSame(self::STOCK, $this->stock());
    }

    public function test_only_unconfirmed_orders_past_their_time_are_cancelled(): void
    {
        config(['orders.hold_hours' => 24]);
        $old = $this->oldOrder();
        $waiting = $this->order();
        $confirmed = $this->order();
        $this->signIn('admin');
        $this->change($confirmed, 'confirmed')->assertOk();

        $this->travel(23)->hours();
        $this->artisan('orders:cancel-expired')->assertSuccessful();
        $this->assertSame('pending', Order::findOrFail($waiting)->status);
        $this->flushHeaders(); // The admin's session has run out by now; this is a new visitor.
        $late = $this->order();

        $this->travel(2)->hours();
        $this->artisan('orders:cancel-expired')->assertSuccessful();
        $this->artisan('orders:cancel-expired')->assertSuccessful();
        $this->assertSame(
            ['pending', 'cancelled', 'confirmed', 'pending'],
            array_map(fn ($id) => Order::findOrFail($id)->status, [$old->id, $waiting, $confirmed, $late])
        );
        $this->assertNull(Order::findOrFail($waiting)->status_changed_by);
        $this->assertNotNull(Order::findOrFail($waiting)->status_note);
        $this->assertSame(self::STOCK - 6, $this->stock());
    }

    public function test_the_clock_runs_the_cancellation(): void
    {
        $commands = collect(app(Schedule::class)->events())->map->command->filter(fn ($command) => str_contains((string) $command, 'orders:cancel-expired'));
        $this->assertCount(1, $commands);
    }

    public function test_an_order_from_before_stock_was_counted_adds_no_stock(): void
    {
        $old = $this->oldOrder();
        $this->signIn('admin');
        $this->change($old->id, 'cancelled')->assertOk()->assertJsonPath('data.items.0.name', 'Racket');
        $this->assertSame(self::STOCK, $this->stock());
    }

    public function test_the_list_can_be_filtered_and_searched(): void
    {
        $first = $this->order([1 => 1], ['customer_name' => 'Linh 100%', 'customer_phone' => '0911111111']);
        $second = $this->order([2 => 1], ['customer_name' => 'Mai', 'customer_email' => 'mai@example.test']);
        $this->signIn('admin');
        $this->change($second, 'confirmed')->assertOk();
        $found = fn (array $query) => $this->getJson('/api/orders?'.http_build_query($query))->assertOk()->json('data.*.id');

        $this->assertSame([$second, $first], $found([]));
        $this->assertSame([$first], $found(['status' => 'pending']));
        $this->assertSame([$first], $found(['search' => '100%']));
        $this->assertSame([$first], $found(['search' => '0911']));
        $this->assertSame([$second], $found(['search' => 'mai@']));
        $this->assertSame([$second], $found(['search' => '#'.$second]));
        $this->assertSame([], $found(['search' => '%%']));
        $this->getJson('/api/orders?status=nonsense')->assertUnprocessable();
        $this->getJson('/api/orders?per_page=1')->assertJsonPath('meta.pagination.total', 2)->assertJsonPath('data.0.items.0.name', 'Shoes');
    }
}
