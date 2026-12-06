<?php

// Always start this router on loopback: php -S 127.0.0.1:18080 scripts/g0/router.php
if (PHP_SAPI !== 'cli-server' || ! in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
define('LARAVEL_START', microtime(true));
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__g0') {
    header('Content-Type: application/json');
    echo json_encode(['fixture' => 'g0', 'database' => 'synthetic-sqlite', 'external_providers' => 'disabled']);
    exit;
}
$app = require __DIR__.'/bootstrap.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = \Illuminate\Http\Request::capture());
$response->send();
$kernel->terminate($request, $response);
