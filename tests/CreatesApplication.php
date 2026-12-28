<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        // Never load the developer's .env, even when tests run on a workstation
        // with real database / publishing / storage credentials.
        $app->loadEnvironmentFrom('tests/.env.testing');
        $app->make(Kernel::class)->bootstrap();

        if (! $app->environment('testing')
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Tests require the testing environment and in-memory SQLite.');
        }

        return $app;
    }
}
