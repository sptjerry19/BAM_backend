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
        // Content Studio media tools (tests swap in fakes)
        $this->app->bind(\App\Services\ContentStudio\Contracts\Transcriber::class, \App\Services\ContentStudio\Video\WhisperTranscriber::class);
        $this->app->bind(\App\Services\ContentStudio\Contracts\SpeechSynthesizer::class, \App\Services\ContentStudio\Video\EdgeSpeechSynthesizer::class);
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
