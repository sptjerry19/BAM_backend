<?php

// Disposable compose network only; never uses the developer's .env or database.
if (getenv('G0_DOCKER_FIXTURE') !== 'true') {
    throw new RuntimeException('Isolated Docker fixture required');
}
$app = require dirname(__DIR__).'/g0/bootstrap.php';
config(['database.default' => 'g2_mysql', 'database.connections.g2_mysql' => ['driver' => 'mysql', 'host' => 'mysql', 'port' => 3306, 'database' => 'jbam_g0', 'username' => 'g0', 'password' => 'g0-fixture-only', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => true], 'mail.default' => 'array']);
use App\Models\Member;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Services\Order\OrderPricingService;
use App\Services\Order\OrderService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function race(array $bodies): array
{
    DB::disconnect();
    $children = [];
    $files = [];
    $barrier = '/tmp/g2-barrier-'.bin2hex(random_bytes(8));
    foreach ($bodies as $i => $body) {
        $file = $barrier.'-'.$i;
        $files[] = $file;
        $pid = pcntl_fork();
        if ($pid === -1) {
            throw new RuntimeException('Cannot fork');
        }
        if ($pid === 0) {
            DB::purge('g2_mysql');
            auth('api')->forgetUser();
            if (isset($body['_user'])) {
                auth('api')->setUser(User::findOrFail($body['_user']));
                unset($body['_user']);
            }
            for ($wait = 0; ! file_exists($barrier) && $wait < 100; $wait++) {
                usleep(50000);
            }
            try {
                $order = app(OrderService::class)->create($body);
                $out = ['status' => 201, 'id' => $order['id']];
            } catch (ValidationException $e) {
                $out = ['status' => 422];
            } catch (HttpResponseException $e) {
                $out = ['status' => $e->getResponse()->getStatusCode()];
            } catch (Throwable $e) {
                $out = ['status' => 500, 'type' => $e::class, 'message' => $e->getMessage()];
            }
            file_put_contents($file, json_encode($out));
            exit(0);
        }
        $children[] = $pid;
    }
    touch($barrier);
    foreach ($children as $pid) {
        pcntl_waitpid($pid, $status);
    }
    $results = array_map(fn ($file) => json_decode(file_get_contents($file), true), $files);
    foreach ($files as $file) {
        unlink($file);
    } unlink($barrier);
    DB::purge('g2_mysql');

    return $results;
}
function body(Product $p, array $extra = []): array
{
    $data = array_merge(['items' => [['product_id' => (string) $p->id, 'qty' => 1]], 'customer_name' => 'G2 Race', 'customer_phone' => '0900000000', 'customer_email' => 'race@example.test', 'shipping_address' => 'Synthetic fixture', 'payment_method' => 'cod', 'idempotency_key' => (string) Str::uuid()], $extra);
    $quote = app(OrderPricingService::class)->quote($data);

    return $data + array_intersect_key($quote, array_flip(['quote_hash', 'quote_expires_at']));
}
function expectRace(string $name, array $results, array $expected): array
{
    $statuses = array_column($results, 'status');
    sort($statuses);
    sort($expected);
    if ($statuses !== $expected) {
        throw new RuntimeException($name.': '.json_encode($results));
    }

    return ['case' => $name, 'status' => 'pass', 'responses' => $statuses];
}
if (Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}
$results = [];
$p = Product::create(['name' => 'G2 last unit '.uniqid(), 'brand' => 'G2', 'category' => 'racket', 'price' => 100000, 'stock' => 1]);
$results[] = expectRace('last physical unit', race([body($p), body($p)]), [201, 422]);
if ((int) $p->fresh()->reserved_stock !== 1) {
    throw new RuntimeException('Inventory oversold');
}
$p = Product::create(['name' => 'G2 idempotency '.uniqid(), 'brand' => 'G2', 'category' => 'racket', 'price' => 100000, 'stock' => 10]);
$body = body($p);
$race = race([$body, $body]);
$results[] = expectRace('same idempotency key', $race, [201, 201]);
if ($race[0]['id'] !== $race[1]['id'] || (int) $p->fresh()->reserved_stock !== 1) {
    throw new RuntimeException('Duplicate order');
}
$promo = Promotion::create(['code' => strtoupper(uniqid('G2')), 'type' => 'fixed', 'value' => 1000, 'min_subtotal' => 0, 'max_uses' => 1, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'active' => true]);
$results[] = expectRace('last voucher usage', race([body($p, ['voucher_code' => $promo->code]), body($p, ['voucher_code' => $promo->code])]), [201, 422]);
$m = Member::create(['name' => 'Race wallet', 'email' => uniqid().'@example.test', 'join_date' => '2026-12-06']);
$user = User::create(['name' => 'Race wallet', 'email' => $m->email, 'password' => 'fixture-password', 'member_id' => $m->id, 'role' => 'user']);
DB::table('point_wallets')->insert(['member_id' => $m->id, 'balance' => 100, 'reserved' => 0]);
auth('api')->setUser($user);
$first = body($p, ['points_to_use' => 100]) + ['_user' => $user->id];
$second = body($p, ['points_to_use' => 100]) + ['_user' => $user->id];
$results[] = expectRace('same point balance', race([$first, $second]), [201, 422]);
if ((int) DB::table('point_wallets')->where('member_id', $m->id)->value('reserved') !== 100) {
    throw new RuntimeException('Points double spent');
}
if (getenv('G2_SMTP_SMOKE') === 'true') {
    auth('api')->forgetUser();
    app('tymon.jwt')->unsetToken();
    config(['queue.default' => 'redis', 'database.redis.default.host' => 'redis', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'jbam-g2-mailpit', 'mail.mailers.smtp.port' => 1025, 'mail.mailers.smtp.encryption' => null, 'mail.mailers.smtp.username' => null, 'mail.mailers.smtp.password' => null, 'mail.mailers.smtp.url' => null, 'mail.from.address' => 'fixture@example.test', 'orders.frontend_url' => 'http://127.0.0.1:15173']);
    $order = app(OrderService::class)->create(body($p));
    $event = DB::table('order_events')->where('order_id', $order['id'])->value('id');
    if (DB::table('order_notifications')->where('event_id', $event)->value('status') !== 'pending') {
        throw new RuntimeException('Notice must be queued after commit');
    }
    $count = DB::table('orders')->count();
    Artisan::call('queue:work', ['connection' => 'redis', '--once' => true, '--tries' => 1, '--timeout' => 30]);
    if (DB::table('order_notifications')->where('event_id', $event)->value('status') !== 'sent' || DB::table('orders')->count() !== $count) {
        throw new RuntimeException('Redis worker failed to deliver via SMTP');
    }
    $results[] = ['case' => 'Redis worker + real SMTP Mailpit after commit', 'status' => 'pass'];
}
if (Artisan::call('orders:inventory-audit') !== 0) {
    throw new RuntimeException(Artisan::output());
}
$results[] = ['case' => 'inventory baseline / movements / reservations reconciliation', 'status' => 'pass'];
echo json_encode(['fixture' => 'jbam-g2-isolated', 'mysql' => DB::selectOne('SELECT VERSION() AS v')->v, 'migrations' => DB::table('migrations')->count(), 'results' => $results], JSON_PRETTY_PRINT).PHP_EOL;
