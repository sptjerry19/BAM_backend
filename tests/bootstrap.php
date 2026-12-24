<?php

// Keep PHPUnit independent from the developer's .env and cached production config.
// This file is not an alternative application bootstrap and never clears real caches.
$testEnvironment = [
    'APP_ENV' => 'testing',
    'APP_CONFIG_CACHE' => __DIR__.'/runtime/unused-config.php',
    'APP_ROUTES_CACHE' => __DIR__.'/runtime/unused-routes.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DATABASE_URL' => '',
    'CACHE_DRIVER' => 'array',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
    'MAIL_MAILER' => 'array',
    'FILESYSTEM_DISK' => 'local',
    'SCOUT_DRIVER' => 'null',
    'BROADCAST_CONNECTION' => 'null',
    'BROADCAST_DRIVER' => 'null',
];

foreach ($testEnvironment as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
unset($testEnvironment, $name, $value);

require dirname(__DIR__).'/vendor/autoload.php';
