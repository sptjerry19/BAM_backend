<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;

class EnsureCurrentJwtSession
{
    public function handle(Request $request, Closure $next)
    {
        // Recovery/login must remain usable when a browser carries an old token.
        // Renewal accepts an expired token and runs the same checks itself.
        $guard = auth('api');
        $guard->setRequest($request)->forgetUser();
        app('tymon.jwt')->unsetToken();
        if ($request->routeIs('auth.login', 'auth.register', 'auth.forgot', 'auth.reset', 'auth.refresh') || ! $request->bearerToken()) {
            return $next($request);
        }

        try {
            $guard->setToken($request->bearerToken())->forgetUser();
            $user = $guard->user();
            if (! $user) {
                throw new AuthenticationException;
            }
            $current = User::with('member')->find($user->id);
            $version = $guard->payload()->get('auth_version', 0);
            if (! $current || ! is_int($version) || $version !== (int) $current->auth_version
                || ($current->member && $current->member->status !== 'active')) {
                throw new AuthenticationException;
            }
            $guard->setUser($current);
        } catch (JWTException|AuthenticationException $exception) {
            if (! $this->allowsGuestReading($request)) {
                throw new AuthenticationException;
            }
            // Optional authentication must not turn public reads into protected
            // endpoints. Remove stale credentials so downstream auth/privacy
            // checks cannot parse the token again or reuse a cached identity.
            $request->headers->remove('Authorization');
            $request->server->remove('HTTP_AUTHORIZATION');
            $request->server->remove('REDIRECT_HTTP_AUTHORIZATION');
            $guard->forgetUser();
            app('tymon.jwt')->unsetToken();
        }

        return $next($request);
    }

    private function allowsGuestReading(Request $request): bool
    {
        if (! $request->isMethodSafe()) {
            return false;
        }
        foreach (app('router')->gatherRouteMiddleware($request->route()) as $middleware) {
            if (is_a(explode(':', $middleware, 2)[0], Authenticate::class, true)) {
                return false;
            }
        }

        return true;
    }
}
