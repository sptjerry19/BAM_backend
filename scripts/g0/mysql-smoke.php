<?php

if (PHP_SAPI !== 'cli' || getenv('G0_DOCKER_FIXTURE') !== 'true' || ! is_file('/.dockerenv')) {
    fwrite(STDERR, "Run only through docker-compose.g0.yml in the isolated G0 network.\n");
    exit(1);
}
$runtime = dirname(__DIR__, 2).'/storage/framework/g0';
foreach (['/storage/logs', '/storage/framework/views', '/storage/framework/cache/data'] as $suffix) {
    if (! is_dir($runtime.$suffix)) {
        mkdir($runtime.$suffix, 0775, true);
    }
}
$app = require __DIR__.'/bootstrap.php';
config([
    'database.default' => 'g0_mysql',
    'database.connections.g0_mysql' => [
        'driver' => 'mysql', 'host' => 'mysql', 'port' => 3306,
        'database' => 'jbam_g0', 'username' => 'g0', 'password' => 'g0-fixture-only',
        'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => true,
    ],
]);
$db = \Illuminate\Support\Facades\DB::connection();
if ($db->getDatabaseName() !== 'jbam_g0' || $db->getConfig('host') !== 'mysql') {
    throw new RuntimeException('Refusing any non-fixture MySQL database.');
}
$code = \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
if ($code !== 0) {
    fwrite(STDERR, \Illuminate\Support\Facades\Artisan::output());
    exit($code);
}
$columns = $db->select("SHOW COLUMNS FROM products WHERE Field = 'category'");
if (! str_contains($columns[0]->Type, "'other'")) {
    throw new RuntimeException('MySQL category migration was not applied.');
}
$redis = new Redis;
$redis->connect('redis', 6379, 2);
$redis->setex('g0:probe', 10, 'isolated');
if ($redis->get('g0:probe') !== 'isolated') {
    throw new RuntimeException('Redis probe failed.');
}
$redis->del('g0:probe');
echo json_encode([
    'fixture' => 'jbam-g0', 'php' => PHP_VERSION,
    'mysql_version' => $db->selectOne('SELECT VERSION() AS version')->version,
    'migrations' => $db->table('migrations')->count(),
    'category_other' => true, 'redis_ping_write_read_delete' => 'pass',
    'note' => 'Isolated MySQL migration and Redis probe only; not booking concurrency, realtime, or worker verification.',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
