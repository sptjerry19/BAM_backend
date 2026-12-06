<?php

// Local synthetic fixture only. The bootstrap denies external HTTP.
if (PHP_SAPI !== 'cli-server' || ! in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__g5') {
    header('Content-Type: application/json');
    echo json_encode(['fixture' => 'g5', 'database' => 'synthetic-sqlite', 'external_providers' => 'disabled']);
    exit;
}

define('LARAVEL_START', microtime(true));
$app = require dirname(__DIR__).'/g0/bootstrap.php';
config([
    'content-studio.enabled' => true,
    'content-studio.queues.connection' => 'sync',
    'content-studio.render.driver' => 'gd',
    'content-studio.storage.disk' => 'local',
]);

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->handle($request = \Illuminate\Http\Request::capture())->send();
