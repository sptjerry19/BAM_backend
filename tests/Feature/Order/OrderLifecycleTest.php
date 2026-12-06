<?php

namespace Tests\Feature\Order;

use App\Jobs\Order\SendOrderNotification;
use App\Models\Member;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Services\Order\OrderService;
use App\Services\Product\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\UsesSecurityDatabase;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use UsesSecurityDatabase;

    private Product $product;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->product = Product::create(['name' => 'G2 Racket', 'brand' => 'G2', 'category' => 'racket', 'price' => 200000, 'stock' => 5]);
        foreach (['owner' => 'user', 'admin' => 'admin'] as $name => $role) {
            $member = Member::create(['name' => $name, 'email' => $name.'@g2.test', 'join_date' => '2026-12-06']);
            $this->$name = User::create(['name' => $name, 'email' => $member->email, 'member_id' => $member->id, 'role' => $role, 'password' => 'password-test']);
        }
    }

    private function as(?User $user): void
    {
        $this->withHeaders(['Authorization' => $user ? 'Bearer '.auth('api')->login($user->fresh()) : '']);
    }

    private function body(array $extra = []): array
    {
        return array_merge(['customer_name' => 'G2', 'customer_phone' => '0900000000', 'customer_email' => 'fixture@g2.test', 'shipping_address' => 'Synthetic address', 'payment_method' => 'cod', 'idempotency_key' => (string) Str::uuid(), 'items' => [['product_id' => (string) $this->product->id, 'qty' => 1]]], $extra);
    }

    private function quoted(array $extra = []): array
    {
        $body = $this->body($extra);
        $quote = $this->postJson('/api/orders/quote', $body)->assertOk()->json('data');

        return $body + array_intersect_key($quote, array_flip(['quote_hash', 'quote_expires_at']));
    }

    private function place(array $extra = []): array
    {
        return $this->postJson('/api/orders', $this->quoted($extra))->assertCreated()->json('data');
    }

    private function promotion(array $data = []): Promotion
    {
        return Promotion::create(array_merge(['code' => 'G2TEST', 'type' => 'fixed', 'value' => 20000, 'min_subtotal' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'active' => true, 'allow_points' => false], $data));
    }

    public function test_catalog_quote_shipping_and_snapshot_are_authoritative(): void
    {
        $body = $this->quoted();
        $order = $this->postJson('/api/orders', $body)->assertCreated()->json('data');
        $this->assertSame(230000, $order['total']);
        $this->assertSame(200000, $order['items'][0]['price']);
        $this->assertSame('pending', $order['fulfillment_status']);
        $this->assertSame('cod_due', $order['payment_status']);
        $this->product->update(['price' => 900000]);
        $this->withHeaders(['X-Order-Access' => $order['guest_access']])->getJson('/api/orders/'.$order['public_id'])->assertOk()->assertJsonPath('data.total', 230000)->assertJsonPath('data.items.0.price', 200000);
    }

    public function test_spoofed_prices_status_and_member_are_rejected(): void
    {
        $body = $this->quoted();
        foreach (['status' => 'paid', 'member_id' => $this->admin->member_id, 'total' => 1, 'payment_status' => 'paid'] as $key => $value) {
            $this->postJson('/api/orders', $body + [$key => $value])->assertUnprocessable();
        }
        $body['items'][0]['price'] = 1;
        $this->postJson('/api/orders', $body)->assertUnprocessable();
        $this->assertSame(0, Order::count());
    }

    public function test_idempotency_replays_even_after_price_changes_but_rejects_changed_payload(): void
    {
        $body = $this->quoted();
        $order = $this->postJson('/api/orders', $body)->assertCreated()->json('data');
        $this->product->update(['price' => 300000]);
        $this->postJson('/api/orders', $body)->assertCreated()->assertJsonPath('data.id', $order['id'])->assertJsonPath('data.guest_access', $order['guest_access']);
        $body['customer_name'] = 'Different';
        $this->postJson('/api/orders', $body)->assertConflict();
        $this->assertSame(1, Order::count());
        $this->assertSame(1, DB::table('inventory_ledger')->count());
    }

    public function test_price_changes_require_a_new_quote_and_expired_quotes_fail(): void
    {
        $body = $this->quoted();
        $this->product->update(['price' => 210000]);
        $this->postJson('/api/orders', $body)->assertConflict();
        $body = $this->quoted();
        $this->travel(6)->minutes();
        $this->postJson('/api/orders', $body)->assertConflict();
        $this->assertSame(0, Order::count());
    }

    public function test_last_unit_cannot_be_reserved_twice_and_cancel_releases_once(): void
    {
        $this->product->update(['stock' => 1]);
        $a = $this->quoted();
        $b = $this->quoted();
        $order = $this->postJson('/api/orders', $a)->assertCreated()->json('data');
        $this->postJson('/api/orders', $b)->assertUnprocessable();
        $this->withHeaders(['X-Order-Access' => $order['guest_access']]);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/orders/'.$order['public_id'].'/cancel', ['reason' => 'Changed mind'])->assertOk();
        }
        $this->assertSame(0, (int) $this->product->fresh()->reserved_stock);
        $this->assertSame(1, $this->product->fresh()->stock);
        $this->assertSame(1, DB::table('inventory_ledger')->where('kind', 'release')->count());
    }

    public function test_expiry_releases_stock_voucher_and_points_only_once(): void
    {
        $this->as($this->owner);
        $this->promotion(['allow_points' => true]);
        DB::table('point_wallets')->insert(['member_id' => $this->owner->member_id, 'balance' => 1000, 'reserved' => 0]);
        $this->place(['voucher_code' => 'G2TEST', 'points_to_use' => 100]);
        $this->travel(25)->hours();
        $service = app(OrderService::class);
        $this->assertSame(1, $service->expire());
        $this->assertSame(0, $service->expire());
        $this->assertSame('released', DB::table('promotion_redemptions')->value('state'));
        $this->assertSame(0, (int) DB::table('point_wallets')->value('reserved'));
        $this->assertSame(1000, (int) DB::table('point_wallets')->value('balance'));
    }

    public function test_cod_lifecycle_records_payment_sale_and_points_exactly_once(): void
    {
        $this->as($this->owner);
        $order = $this->place();
        $this->as($this->admin);
        foreach (['confirmed', 'packing', 'shipped', 'delivered', 'delivered'] as $status) {
            $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => $status, 'reason' => 'Verified fixture', 'tracking_number' => 'G2-TRACK', 'cod_collected' => true])->assertOk();
            if ($status === 'shipped') {
                $this->getJson('/api/stats')->assertOk()->assertJsonPath('data.totalRevenue', 0);
            }
        }
        $this->assertSame(4, $this->product->fresh()->stock);
        $this->assertSame(1, $this->product->fresh()->sold_count);
        $this->assertSame(23, (int) DB::table('point_wallets')->where('member_id', $this->owner->member_id)->value('balance'));
        $this->assertSame(5, DB::table('order_events')->count());
        $this->assertSame(5, DB::table('order_notifications')->count());
        $this->getJson('/api/orders/'.$order['public_id'])->assertOk()->assertJsonPath('data.payment_status', 'paid');
        $this->getJson('/api/stats')->assertOk()->assertJsonPath('data.totalRevenue', 230000);
        $detail = $this->getJson('/api/orders/'.$order['public_id'])->assertOk()->json('data');
        $this->assertMatchesRegularExpression('/T.*(?:Z|[+-]\d{2}:\d{2})$/', $detail['events'][0]['created_at']);
    }

    public function test_illegal_transitions_and_shipping_without_tracking_are_rejected(): void
    {
        $order = $this->place();
        $this->as($this->admin);
        $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => 'delivered', 'reason' => 'No'])->assertConflict();
        foreach (['confirmed', 'packing'] as $status) {
            $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => $status, 'reason' => 'Yes'])->assertOk();
        }
        $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => 'shipped', 'reason' => 'No tracking'])->assertUnprocessable();
        $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => 'shipped', 'reason' => 'Yes', 'tracking_number' => 'G2'])->assertOk();
        $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => 'delivered', 'reason' => 'No payment'])->assertUnprocessable();
    }

    public function test_guests_need_an_unguessable_access_header_and_accounts_cannot_read_others(): void
    {
        $guest = $this->place();
        $this->getJson('/api/orders/'.$guest['id'])->assertNotFound();
        $this->withHeaders(['X-Order-Access' => str_repeat('a', 64)])->getJson('/api/orders/'.$guest['public_id'])->assertNotFound();
        $this->withHeaders(['X-Order-Access' => $guest['guest_access']])->getJson('/api/orders/'.$guest['public_id'])->assertOk()->assertJsonMissingPath('data.guest_token_hash');
        $this->as($this->owner);
        $member = $this->place();
        $other = User::create(['name' => 'Other', 'email' => 'other@g2.test', 'password' => 'test-password', 'role' => 'user']);
        $this->as($other);
        $this->getJson('/api/orders/'.$member['public_id'])->assertNotFound();
        $this->postJson('/api/orders/'.$member['public_id'].'/cancel', ['reason' => 'Forbidden'])->assertNotFound();
        $this->getJson('/api/admin/orders')->assertForbidden();
    }

    public function test_voucher_limits_expiry_stacking_and_point_double_spend(): void
    {
        $this->as($this->owner);
        $promo = $this->promotion(['max_uses' => 1]);
        $this->place(['voucher_code' => 'G2TEST']);
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST']))->assertUnprocessable();
        $promo->update(['max_uses' => 10, 'ends_at' => now()->subSecond()]);
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST']))->assertUnprocessable();
        $promo->update(['ends_at' => now()->addDay()]);
        DB::table('point_wallets')->where('member_id', $this->owner->member_id)->update(['balance' => 100]);
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST', 'points_to_use' => 100]))->assertUnprocessable();
        $this->place(['points_to_use' => 100]);
        $this->postJson('/api/orders/quote', $this->body(['points_to_use' => 1]))->assertUnprocessable();
    }

    public function test_wallet_does_not_import_competition_points(): void
    {
        $this->owner->member->update(['points' => 9999]);
        $this->as($this->owner);
        $this->getJson('/api/points/wallet')->assertOk()->assertJsonPath('data.available', 0);
    }

    public function test_admin_can_create_and_disable_promotions_but_users_cannot(): void
    {
        $data = ['code' => 'test-code', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 0, 'max_uses' => 2, 'per_user_limit' => 1, 'allow_points' => false, 'active' => true, 'starts_at' => now()->subDay()->toIso8601String(), 'ends_at' => now()->addDay()->toIso8601String()];
        $this->as($this->owner);
        $this->postJson('/api/admin/promotions', $data)->assertForbidden();
        $this->as($this->admin);
        $id = $this->postJson('/api/admin/promotions', $data)->assertOk()->assertJsonPath('data.code', 'TEST-CODE')->json('data.id');
        $data['active'] = false;
        $this->putJson('/api/admin/promotions/'.$id, $data)->assertOk();
        $this->as(null);
        $this->getJson('/api/promotions')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_fractional_percentage_is_floored_to_integer_vnd_and_shipping_voucher_is_real(): void
    {
        $this->product->update(['price' => 199999]);
        $this->promotion(['type' => 'percent', 'value' => 10]);
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST']))->assertOk()->assertJsonPath('data.voucher_discount', 19999)->assertJsonPath('data.total', 210000);
        Promotion::where('code', 'G2TEST')->update(['type' => 'shipping', 'value' => 0]);
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST']))->assertOk()->assertJsonPath('data.voucher_discount', 30000)->assertJsonPath('data.total', 199999);
    }

    public function test_duplicate_lines_invalid_quantities_and_unsupported_payments_fail(): void
    {
        $body = $this->body();
        $body['items'][] = $body['items'][0];
        $this->postJson('/api/orders/quote', $body)->assertUnprocessable();
        foreach ([0, -1, 100] as $qty) {
            $this->postJson('/api/orders/quote', $this->body(['items' => [['product_id' => $this->product->id, 'qty' => $qty]]]))->assertUnprocessable();
        }
        $body = $this->quoted();
        $body['payment_method'] = 'momo';
        $this->postJson('/api/orders', $body)->assertUnprocessable();
        $body['payment_method'] = 'bank';
        $this->postJson('/api/orders', $body)->assertUnprocessable();
    }

    public function test_per_account_voucher_limit_and_cancelled_redemption_release(): void
    {
        $this->promotion(['per_user_limit' => 1]);
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST']))->assertUnprocessable();
        $this->as($this->owner);
        $order = $this->place(['voucher_code' => 'G2TEST']);
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST']))->assertUnprocessable();
        $this->postJson('/api/orders/'.$order['public_id'].'/cancel', ['reason' => 'Release'])->assertOk();
        $this->postJson('/api/orders/quote', $this->body(['voucher_code' => 'G2TEST']))->assertOk();
    }

    public function test_member_history_is_paginated_and_scoped_to_owner(): void
    {
        $this->as($this->owner);
        $this->place();
        $this->place();
        $this->getJson('/api/orders?per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.pagination.total', 2);
        $this->as($this->admin);
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/orders')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/orders?to='.now()->toDateString())->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/orders?from=2027-01-02&to=2027-01-01')->assertUnprocessable();
        $this->deleteJson('/api/members/'.$this->owner->member_id)->assertUnprocessable()->assertJsonValidationErrors('member_id');
        $this->assertNotNull($this->owner->fresh());
    }

    public function test_packing_cancellation_is_a_request_until_admin_releases_reservation(): void
    {
        $this->as($this->owner);
        $order = $this->place();
        $this->as($this->admin);
        foreach (['confirmed', 'packing'] as $s) {
            $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => $s, 'reason' => 'Fixture'])->assertOk();
        }
        $this->as($this->owner);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/orders/'.$order['public_id'].'/cancel', ['reason' => 'Please cancel'])->assertOk()->assertJsonPath('data.fulfillment_status', 'packing');
        }
        $this->assertSame(1, DB::table('order_events')->where('action', 'cancel_requested')->count());
        $this->assertSame(1, (int) $this->product->fresh()->reserved_stock);
        $this->as($this->admin);
        $this->patchJson('/api/admin/orders/'.$order['public_id'], ['status' => 'cancelled', 'reason' => 'Approved'])->assertOk();
        $this->assertSame(0, (int) $this->product->fresh()->reserved_stock);
    }

    public function test_admin_cannot_erase_held_stock_and_reconciliation_detects_drift(): void
    {
        $this->place();
        $this->as($this->admin);
        $service = app(ProductService::class);
        foreach (['update', 'delete'] as $action) {
            try {
                if ($action === 'update') {
                    $service->update($this->product->fresh(), ['stock' => 0], Request::create('/'));
                } else {
                    $service->delete($this->product->fresh());
                } $this->fail('Reserved stock must be protected');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('order', $e->errors());
            }
        }
        $service->update($this->product->fresh(), ['stock' => 10], Request::create('/'));
        $this->assertSame(1, DB::table('inventory_adjustments')->count());
        $this->artisan('orders:inventory-audit')->assertExitCode(0);
        DB::table('products')->where('id', $this->product->id)->update(['reserved_stock' => 0]);
        $this->artisan('orders:inventory-audit')->assertExitCode(1);
    }

    public function test_public_reads_do_not_use_the_order_creation_rate_limit(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->getJson('/api/orders/nonexistent')->assertNotFound();
        }
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/orders', [])->assertUnprocessable();
        }
        $this->postJson('/api/orders', [])->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_mail_transport_cannot_log_a_private_guest_link(): void
    {
        $this->place();
        config(['mail.default' => 'log']);
        try {
            (new SendOrderNotification(DB::table('order_notifications')->value('id')))->handle();
            $this->fail('Log mailer must be refused');
        } catch (\RuntimeException $e) {
            $this->assertSame('Real order mail transport required', $e->getMessage());
        }
        $this->assertSame('pending', DB::table('order_notifications')->value('status'));
    }

    public function test_notification_retry_never_recreates_orders_and_sent_notice_is_idempotent(): void
    {
        $this->place();
        $id = DB::table('order_notifications')->value('id');
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        try {
            (new SendOrderNotification($id))->handle();
            $this->fail('Expected SMTP failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Order mail delivery failed', $e->getMessage());
        }
        $this->assertSame('pending', DB::table('order_notifications')->value('status'));
        Mail::shouldReceive('raw')->once()->andReturnNull();
        (new SendOrderNotification($id))->handle();
        (new SendOrderNotification($id))->handle();
        $this->assertSame(1, Order::count());
        $this->assertSame('sent', DB::table('order_notifications')->value('status'));
    }
}
