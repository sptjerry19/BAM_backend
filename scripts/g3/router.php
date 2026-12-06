<?php

if (PHP_SAPI !== 'cli-server' || ! in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__g3') {
    header('Content-Type: application/json');
    echo json_encode(['fixture' => 'g3', 'database' => 'synthetic-sqlite']);
    exit;
}
$fixture = [
    'BANK_TRANSFER_ENABLED' => 'true',
    'BANK_TRANSFER_BANK' => 'Ngân hàng thử nghiệm G3',
    'BANK_TRANSFER_ACCOUNT' => '0000000000',
    'BANK_TRANSFER_BENEFICIARY' => 'G3 FIXTURE',
    'MOMO_ENABLED' => 'false',
];
foreach ($fixture as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
require dirname(__DIR__).'/g2/router.php';
