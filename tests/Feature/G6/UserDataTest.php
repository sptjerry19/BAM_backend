<?php

namespace Tests\Feature\G6;

use App\Models\Booking;
use App\Models\BookingGroup;
use App\Models\Court;
use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use App\Services\Ranking\RankingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\UsesSecurityDatabase;
use Tests\TestCase;

class UserDataTest extends TestCase
{
    use UsesSecurityDatabase;

    private function user(string $name, string $role = 'user'): User
    {
        $member = Member::create(['name' => $name, 'email' => $name.'@g6.test', 'join_date' => '2025-11-01', 'total_cost' => 900000, 'points' => 900]);
        return User::create(['name' => $name, 'email' => $member->email, 'member_id' => $member->id, 'role' => $role, 'password' => 'fixture-password']);
    }

    private function login(User $user): void
    {
        auth('api')->forgetUser();
        $this->withToken(auth('api')->login($user));
    }

    private function court(): Court
    {
        return Court::create(['name' => 'Fixture', 'address' => 'Fixture', 'district' => 'Fixture', 'price' => 100000, 'surfaces' => 'Mat', 'courts' => 2, 'hours' => '08:00–12:00']);
    }

    public function test_storefront_import_is_account_scoped_versioned_and_idempotent(): void
    {
        $path = '/api/me/storefront';
        $a = $this->user('A');
        $b = $this->user('B');
        $court = $this->court();
        $product = Product::create(['name' => 'Fixture', 'brand' => 'Fixture', 'category' => 'racket', 'price' => 500000, 'stock' => 10]);
        $this->assertEquals($product->id, $court->id);
        $key = (string) Str::uuid();
        $cart = [['productId' => $product->id, 'qty' => 2]];
        $this->getJson($path)->assertUnauthorized();
        $this->login($a);
        $this->putJson($path, ['revision' => 0, 'cart' => $cart])->assertOk()->assertJsonPath('data.revision', 1);
        $payload = ['request_id' => $key, 'cart' => [['productId' => $product->id, 'qty' => 4]],
            'favorites' => ['product:'.$product->id, 'court:'.$court->id]];
        $this->putJson($path, $payload)->assertOk()->assertJsonPath('data.cart', $cart)->assertJsonPath('data.favorites', $payload['favorites']);
        $this->putJson($path, $payload)->assertOk()->assertJsonPath('data.revision', 2);
        $this->putJson($path, ['revision' => 1, 'cart' => []])->assertConflict();
        $this->login($b);
        $this->getJson($path)->assertOk()->assertJsonPath('data.cart', [])->assertJsonPath('data.favorites', []);
        $this->login($a);
        $this->getJson($path)->assertOk()->assertJsonPath('data.cart', $cart);
        $this->putJson($path, ['revision' => 2, 'cart' => [], 'favorites' => ['court:'.$court->id]])->assertOk()
            ->assertJsonPath('data.cart', [])->assertJsonPath('data.favorites', ['court:'.$court->id]);
    }

    public function test_a_match_uses_only_approved_points_and_compares_a_real_prior_snapshot(): void
    {
        $a = $this->user('A');
        $b = $this->user('B');
        $admin = $this->user('admin', 'admin');
        $this->travelTo(now('Asia/Ho_Chi_Minh')->startOfWeek()->addHours(10));
        $path = '/api/admin/matches';
        $result = ['first_id' => $a->member_id, 'second_id' => $b->member_id, 'winner_id' => $a->member_id, 'played_on' => now('Asia/Ho_Chi_Minh')->toDateString()];
        $this->login($a);
        $this->postJson($path, $result)->assertForbidden();
        $this->login($admin);
        $id = $this->postJson($path, $result)->assertCreated()->json('data.id');
        $url = $path.'/'.$id;
        $rankings = app(RankingService::class);
        $this->assertSame(0, $rankings->boards()['athletes'][0]['points']);
        $this->patchJson($url, ['action' => 'approve', 'revision' => 1])->assertOk();
        $this->patchJson($url, ['action' => 'approve', 'revision' => 1])->assertConflict();
        $this->assertSame(3, $rankings->boards()['athletes'][0]['points']);
        $this->assertNull($rankings->boards()['athletes'][0]['trend']);
        $rankings->snapshot();
        $rankings->snapshot();
        $this->assertDatabaseCount('ranking_snapshots', 3);
        $this->travel(1)->weeks();
        $this->login($admin);
        $this->patchJson($url, array_replace($result, ['action' => 'edit', 'revision' => 2, 'winner_id' => $b->member_id]))->assertOk()->assertJsonPath('data.status', 'draft');
        $this->assertDatabaseCount('competitive_points', 0);
        $this->patchJson($url, ['action' => 'approve', 'revision' => 3])->assertOk();
        $top = $rankings->boards()['athletes'][0];
        $this->assertSame((string) $b->member_id, $top['id']);
        $this->assertSame('up', $top['trend']);
        $this->assertSame(3, $top['points']);
        $this->patchJson($url, ['action' => 'cancel', 'revision' => 4])->assertOk();
        $this->assertDatabaseCount('competitive_points', 0);
        $this->assertDatabaseCount('competitive_match_events', 5);
        $this->assertSame(900, Member::findOrFail($a->member_id)->points);
    }

    public function test_stats_reconcile_cash_and_open_capacity_in_a_vietnamese_date_range(): void
    {
        $this->login($this->user('admin', 'admin'));
        $court = $this->court();
        $stamp = '2025-11-04 02:00:00';
        $earlier = '2025-11-03 16:59:59';
        foreach ([['amount' => 400000, 'paid' => true, 'date' => $stamp], ['amount' => 90000, 'paid' => false, 'date' => $stamp], ['amount' => 333000, 'paid' => true, 'date' => $earlier]] as $index => $line) {
            $id = DB::table('orders')->insertGetId([
                'total' => $line['amount'], 'items' => '[]', 'lifecycle_version' => 1, 'fulfillment_status' => 'confirmed',
                'payment_status' => $line['paid'] ? 'paid' : 'cod_due', 'created_at' => $line['date'], 'updated_at' => $line['date'],
            ]);
            if ($line['paid']) {
                $attempt = DB::table('payment_attempts')->insertGetId(['order_id' => $id, 'provider' => 'cod', 'reference' => 'fixture-'.$index, 'amount' => $line['amount'], 'captured_at' => $line['date']]);
                if ($index === 0) {
                    DB::table('payment_refunds')->insert(['payment_attempt_id' => $attempt, 'amount' => 100000, 'reason' => 'fixture', 'status' => 'completed', 'updated_at' => $stamp]);
                }
            }
        }
        foreach ([['paid', 'confirmed', '08:00'], ['venue_due', 'confirmed', '10:00'], ['awaiting_payment', 'pending', '09:00']] as [$payment, $status, $time]) {
            $group = BookingGroup::create(['id' => Str::uuid()->toString(), 'court_id' => $court->id, 'booking_date' => '2025-11-04', 'status' => $status, 'payment_status' => $payment, 'total_price' => 120000]);
            Booking::create(['group_id' => $group->id, 'court_id' => $court->id, 'court_number' => 1, 'booking_date' => '2025-11-04', 'status' => $status, 'hours' => 1, 'start_time' => $time, 'total_price' => 120000]);
            if ($payment === 'paid') {
                DB::table('booking_events')->insert(['group_id' => $group->id, 'action' => 'collect', 'created_at' => $stamp]);
            }
        }
        DB::table('court_closures')->insert([
            'court_id' => $court->id, 'court_number' => 2, 'booking_date' => '2025-11-04',
            'start_minute' => 480, 'end_minute' => 540, 'reason' => 'maintenance', 'actor_id' => 1,
        ]);

        $this->getJson('/api/stats?from=2025-11-04&to=2025-11-04')->assertOk()
            ->assertJsonPath('data.orderPaymentsReceived', 400000)->assertJsonPath('data.orderRefundsPaid', 100000)
            ->assertJsonPath('data.bookingPaymentsReceived', 120000)->assertJsonPath('data.totalRevenue', 420000)
            ->assertJsonPath('data.orderValue', 490000)->assertJsonPath('data.outstandingOrders', 90000)
            ->assertJsonPath('data.outstandingBookings', 120000)->assertJsonPath('data.courtStatuses.0.booked_minutes', 120)
            ->assertJsonPath('data.courtStatuses.0.open_minutes', 420)->assertJsonPath('data.courtStatuses.0.occupancy', 28.6);
    }
}
