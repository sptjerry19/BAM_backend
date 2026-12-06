<?php

// Local synthetic fixture only. Mailpit has no external relay.
if (PHP_SAPI !== 'cli-server' || ! in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
define('LARAVEL_START', microtime(true));
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (in_array($path, ['/__g0', '/__g1'], true)) {
    header('Content-Type: application/json');
    echo json_encode(['fixture' => $path === '/__g0' ? 'g0' : 'g1', 'database' => 'synthetic-sqlite', 'external_providers' => 'disabled']);
    exit;
}
$app = require dirname(__DIR__).'/g0/bootstrap.php';
config([
    'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1',
    'mail.mailers.smtp.port' => 11025, 'mail.mailers.smtp.username' => null,
    'mail.mailers.smtp.password' => null, 'mail.mailers.smtp.encryption' => null,
    'mail.mailers.smtp.scheme' => null, 'mail.mailers.smtp.url' => null,
    'mail.from.address' => 'fixture@example.test',
    'auth.password_reset_frontend_url' => 'http://127.0.0.1:15173',
    'cache.default' => 'file',
]);
// RouteServiceProvider already resolved the limiter while G0 was bootstrapping.
// Rebind its callbacks to persistent fixture storage for real HTTP throttling.
$oldLimiter = app(\Illuminate\Cache\RateLimiter::class);
$limiter = new \Illuminate\Cache\RateLimiter(app('cache')->store('file'));
foreach (['api', 'auth-login', 'auth-register', 'auth-forgot', 'auth-reset', 'order-create', 'order-quote', 'order-read', 'order-cancel'] as $name) {
    $limiter->for($name, $oldLimiter->limiter($name));
}
\Illuminate\Support\Facades\RateLimiter::swap($limiter);
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = \Illuminate\Http\Request::capture());
$response->send();
$kernel->terminate($request, $response);
