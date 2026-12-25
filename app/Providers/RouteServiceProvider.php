<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        $reply = fn (Request $request, array $headers) => \App\Http\Responses\ApiResponse::error(__('auth.throttled'), 429)->withHeaders($headers);
        foreach (['auth-login' => [10, 30], 'auth-register' => [5, 10], 'auth-forgot' => [3, 10], 'auth-reset' => [5, 20]] as $name => [$perEmail, $perIp]) {
            RateLimiter::for($name, function (Request $request) use ($name, $perEmail, $perIp, $reply) {
                $input = $request->input('email');
                $email = hash('sha256', is_string($input) ? mb_strtolower(trim($input)) : '');
                return [
                    Limit::perMinute($perEmail)->by($name.':email:'.$email)->response($reply),
                    Limit::perMinute($perIp)->by($name.':ip:'.$request->ip())->response($reply),
                ];
            });
        }

        RateLimiter::for('checkout-order', fn (Request $request) => Limit::perMinute(10)->by('checkout-order:'.$request->ip())->response($reply));
        RateLimiter::for('checkout-booking', fn (Request $request) => Limit::perMinute(8)->by('checkout-booking:'.($request->user('api')?->id ?: $request->ip()))->response($reply));

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
