<?php

namespace Tests\Feature\Order;

use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use App\Services\Order\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Concerns\UsesSecurityDatabase;
use Tests\TestCase;

class PaymentLifecycleTest extends TestCase
{
    use UsesSecurityDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Http::preventStrayRequests();
        $member = Member::create(['name' => 'Admin', 'email' => 'admin@g3.test', 'join_date' => now()->toDateString()]);
        $this->admin = User::create(['name' => 'Admin', 'email' => $member->email, 'role' => 'admin', 'member_id' => $member->id, 'password' => 'fixture-password']);
        $this->product = Product::create(['name' => 'G3', 'brand' => 'G3', 'category' => 'racket', 'price' => 500000, 'stock' => 10]);
        config(['payments.bank' => ['enabled' => true, 'name' => 'Synthetic bank', 'account' => '000000', 'beneficiary' => 'G3 fixture']]);
    }

    private function order(string $method = 'bank'): array
    {
        $this->withHeaders(['Authorization' => '', 'X-Order-Access' => '']);
        $items = [['product_id' => $this->product->id, 'qty' => 1]];
        $quote = $this->postJson('/api/orders/quote', ['items' => $items])->assertOk()->json('data');

        return $this->postJson('/api/orders', [
            'items' => $items, 'customer_name' => 'Guest', 'customer_email' => 'guest@g3.test', 'customer_phone' => '0900000000',
            'shipping_address' => 'Fixture', 'payment_method' => $method, 'idempotency_key' => (string) Str::uuid(),
            'quote_hash' => $quote['quote_hash'], 'quote_expires_at' => $quote['quote_expires_at'],
        ])->assertCreated()->json('data');
    }

    private function admin(): void
    {
        $this->withToken(auth('api')->login($this->admin));
    }

    private function bank(array $order, string $receipt, int $amount = 500000)
    {
        return $this->postJson('/api/admin/orders/'.$order['public_id'].'/payment/bank', ['receipt' => $receipt, 'amount' => $amount, 'reason' => 'Verified statement']);
    }

    private function momo(): void
    {
        config(['payments.momo' => ['enabled' => true, 'partner' => 'FIXTURE', 'access' => 'fixture-access', 'secret' => 'fixture-secret', 'ipn' => 'https://api.example.test/api/payments/momo/ipn', 'return' => 'https://shop.example.test/payment/result']]);
    }

    private function signedIpn(array $order, array $changes = []): array
    {
        $reference = $order['payment']['reference'];
        $data = array_replace(['amount' => 500000, 'extraData' => '', 'message' => 'Successful', 'orderId' => $reference, 'orderInfo' => 'JBAM '.$reference, 'orderType' => 'momo_wallet', 'partnerCode' => 'FIXTURE', 'payType' => 'web', 'requestId' => $reference, 'responseTime' => 1000, 'resultCode' => 0, 'transId' => 12345], $changes);
        $signed = $data + ['accessKey' => 'fixture-access'];
        ksort($signed);

        return $data + ['signature' => hash_hmac('sha256', collect($signed)->map(fn ($v, $k) => $k.'='.$v)->implode('&'), 'fixture-secret')];
    }

    public function test_disabled_and_incomplete_providers_are_omitted(): void
    {
        config(['payments.bank.account' => null, 'payments.momo.enabled' => true]);
        $this->getJson('/api/payment-methods')->assertOk()->assertJsonPath('data', ['cod']);
    }

    public function test_bank_requires_admin_exact_amount_and_unique_evidence(): void
    {
        $one = $this->order();
        $two = $this->order();
        $this->bank($one, 'BANK-1')->assertUnauthorized();
        $this->admin();
        $this->bank($one, 'BANK-SHORT', 2)->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson('/api/admin/payments?filter=review')->assertOk()->assertJsonCount(1, 'data');
        $this->bank($one, 'BANK-1')->assertOk()->assertJsonPath('data.status', 'captured');
        $this->bank($one, 'BANK-1')->assertOk();
        $this->bank($two, 'BANK-1')->assertConflict();
        $this->assertDatabaseHas('orders', ['id' => $one['id'], 'payment_status' => 'paid', 'fulfillment_status' => 'confirmed']);
        $this->assertDatabaseHas('orders', ['id' => $two['id'], 'payment_status' => 'awaiting_payment']);
        $this->assertSame(1, DB::table('payment_events')->where('action', 'captured')->count());
    }

    public function test_momo_verified_ipn_is_monotonic_and_mismatched_amount_is_flagged(): void
    {
        $this->momo();
        $order = $this->order('momo');
        $route = '/api/payments/momo/ipn';
        $valid = $this->signedIpn($order);
        $this->postJson($route, array_replace($valid, ['signature' => str_repeat('f', 64)]))->assertForbidden();
        $this->postJson($route, $this->signedIpn($order, ['amount' => 499999]))->assertNoContent();
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'awaiting_payment']);
        $this->postJson($route, $valid)->assertNoContent();
        $this->postJson($route, $valid)->assertNoContent();
        $this->postJson($route, $this->signedIpn($order, ['resultCode' => 1006]))->assertNoContent();
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'paid']);
        $this->assertSame(1, DB::table('payment_events')->where('action', 'captured')->count());
    }

    public function test_checkout_start_is_reused_and_scheduler_recovers_missing_ipn(): void
    {
        $this->momo();
        $order = $this->order('momo');
        $ref = $order['payment']['reference'];
        $host = 'https://test-payment.momo.vn';
        Http::fake([
            $host.'/v2/gateway/api/create' => Http::response(['resultCode' => 0, 'orderId' => $ref, 'payUrl' => $host.'/fixture']),
            $host.'/v2/gateway/api/query' => Http::sequence()->pushStatus(503)->push(['resultCode' => 0, 'partnerCode' => 'FIXTURE', 'orderId' => $ref, 'amount' => 500000, 'transId' => 4321]),
        ]);
        $route = '/api/orders/'.$order['public_id'].'/payment/start';
        $this->postJson($route)->assertNotFound();
        $this->withHeaders(['X-Order-Access' => $order['guest_access']]);
        $this->postJson($route)->assertOk()->assertJsonPath('data.url', $host.'/fixture');
        $this->postJson($route)->assertOk();
        Http::assertSentCount(1);
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'awaiting_payment']);
        $this->travel(16)->minutes();
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'paid']);
    }

    public function test_expired_payment_is_queued_for_review_and_refund_only_once(): void
    {
        $order = $this->order();
        $this->travel(25)->hours();
        app(OrderService::class)->expire();
        $this->admin();
        $this->bank($order, 'LATE-1')->assertOk()->assertJsonPath('data.status', 'review');
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'void', 'fulfillment_status' => 'expired']);
        $path = '/orders/'.$order['public_id'].'/payment/refund';
        $this->postJson('/api'.$path, ['reason' => 'Late deposit'])->assertOk();
        $body = ['reason' => 'Verified refund', 'receipt' => 'RETURN-1'];
        $this->postJson('/api/admin'.$path, $body)->assertOk()->assertJsonPath('data.status', 'refunded');
        $this->postJson('/api/admin'.$path, $body)->assertOk();
        $this->assertSame(0, $this->product->fresh()->reserved_stock);
        $this->assertSame(1, DB::table('payment_refunds')->count());
        $this->assertSame(1, DB::table('payment_events')->where('action', 'refund_completed')->count());
    }

    public function test_paid_cancellation_requires_refund_and_releases_the_hold_once(): void
    {
        $order = $this->order();
        $this->admin();
        $this->bank($order, 'BANK-2')->assertOk();
        $url = '/api/orders/'.$order['public_id'];
        $this->postJson($url.'/cancel', ['reason' => 'Requested'])->assertConflict();
        $this->withHeaders(['Authorization' => '', 'X-Order-Access' => $order['guest_access']]);
        $this->postJson($url.'/payment/refund', ['reason' => 'Requested'])->assertOk();
        $this->admin();
        $refund = '/api/admin/orders/'.$order['public_id'].'/payment/refund';
        for ($i = 0; $i < 2; $i++) {
            $this->postJson($refund, ['reason' => 'Verified', 'receipt' => 'OUT-2'])->assertOk();
        }
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'refunded', 'fulfillment_status' => 'cancelled']);
        $this->assertSame(1, DB::table('inventory_ledger')->where('kind', 'release')->count());
        $this->assertSame(500000, (int) DB::table('payment_refunds')->value('amount'));
    }

    public function test_cod_return_requires_stock_receipt_and_reconciles_sales(): void
    {
        $order = $this->order('cod');
        $this->admin();
        $url = '/api/admin/orders/'.$order['public_id'];
        foreach (['confirmed', 'packing', 'shipped', 'delivered'] as $status) {
            $this->patchJson($url, ['status' => $status, 'reason' => 'Fixture', 'tracking_number' => 'TRACK', 'cod_collected' => true])->assertOk();
        }
        $this->postJson('/api/orders/'.$order['public_id'].'/payment/refund', ['reason' => 'Full return'])->assertOk();
        $refund = ['reason' => 'Verified return', 'receipt' => 'OUT-COD'];
        $this->postJson($url.'/payment/refund', $refund)->assertConflict();
        $this->postJson($url.'/payment/refund', $refund + ['returned' => true])->assertOk();
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(0,$this->product->fresh()->sold_count);
        $this->getJson('/api/stats')->assertOk()->assertJsonPath('data.totalRevenue',0);
        $this->artisan('orders:inventory-audit')->assertSuccessful();
    }
}
