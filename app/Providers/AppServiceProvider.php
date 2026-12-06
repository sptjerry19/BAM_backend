<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // JWTs are credentials, accepted only in the Authorization header.
        $this->app->make('tymon.jwt.parser')->setChain([new \Tymon\JWTAuth\Http\Parser\AuthHeaders]);
        // The public app URL is authoritative for generated media links behind TLS proxies.
        if (parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https') {
            URL::forceScheme('https');
        }
    }
}
