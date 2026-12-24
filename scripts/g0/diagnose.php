<?php

// Read-only inventory, no application .env, credentials, DB login, or external HTTP.
$extensions = [];
foreach (['pdo_sqlite', 'pdo_mysql', 'redis', 'gd', 'mbstring', 'curl', 'openssl', 'fileinfo', 'dom'] as $extension) {
    $extensions[$extension] = extension_loaded($extension);
}
$ports = [];
foreach (['mysql' => 3306, 'redis' => 6379, 'api_existing' => 8080, 'reverb' => 8081, 's3' => 9000, 'localstack' => 4566, 'elasticsearch' => 9200] as $name => $port) {
    $socket = @fsockopen('127.0.0.1', $port, $errorCode, $errorText, 0.25);
    $ports[$name] = ['port' => $port, 'tcp_open' => is_resource($socket), 'note' => 'TCP only; not a service/auth health check'];
    if (is_resource($socket)) {
        fclose($socket);
    }
}
echo json_encode([
    'checked_at' => gmdate(DATE_ATOM), 'php' => PHP_VERSION, 'os' => PHP_OS_FAMILY,
    'extensions' => $extensions,
    'phpunit_bootstrap' => ['exists' => is_file(__DIR__.'/../../vendor/autoload.php'), 'readable' => is_readable(__DIR__.'/../../vendor/autoload.php')],
    'local_ports' => $ports,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
