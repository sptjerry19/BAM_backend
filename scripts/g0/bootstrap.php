<?php

// Local-only integration fixture. Does not load .env or reuse app storage/DB.
$g0Runtime = dirname(__DIR__, 2).'/storage/framework/g0';
$g0Env = [
    'APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:18080',
    'APP_KEY' => 'base64:nugRhXRzO7LCBYtnyXJletNrpIEnCCvZoRFvg67UhpY=',
    'JWT_SECRET' => 'g0-local-fixture-only-not-for-production-01234567890123456789',
    'APP_CONFIG_CACHE' => $g0Runtime.'/unused-config.php',
    'APP_ROUTES_CACHE' => $g0Runtime.'/unused-routes.php',
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $g0Runtime.'/database.sqlite', 'DATABASE_URL' => '',
    'CACHE_DRIVER' => 'array', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array', 'FILESYSTEM_DISK' => 'local',
    'SCOUT_DRIVER' => 'null', 'BROADCAST_CONNECTION' => 'null', 'BROADCAST_DRIVER' => 'null',
    'CONTENT_STUDIO_ENABLED' => 'false', 'CONTENT_AI_ENABLED' => 'false',
    'CONTENT_AUTOPUBLISH_ENABLED' => 'false', 'CONTENT_TIKTOK_ENABLED' => 'false',
    'OPENAI_API_KEY' => '', 'TIKTOK_CLIENT_KEY' => '', 'TIKTOK_CLIENT_SECRET' => '',
];
foreach ($g0Env as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->loadEnvironmentFrom('tests/.env.testing');
$app->useStoragePath($g0Runtime.'/storage');
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.database') !== $g0Runtime.'/database.sqlite') {
    throw new RuntimeException('G0 fixture refuses to use any other database.');
}
\Illuminate\Support\Facades\Http::preventStrayRequests();
return $app;
