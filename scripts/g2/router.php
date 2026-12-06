<?php

if (PHP_SAPI !== 'cli-server' || ! in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__g2') {
    header('Content-Type: application/json');
    echo json_encode(['fixture' => 'g2', 'database' => 'synthetic-sqlite', 'external_providers' => 'disabled']);
    exit;
}
putenv('FRONTEND_URL=http://127.0.0.1:15173');
$_ENV['FRONTEND_URL'] = $_SERVER['FRONTEND_URL'] = 'http://127.0.0.1:15173';
require dirname(__DIR__).'/g1/router.php';
