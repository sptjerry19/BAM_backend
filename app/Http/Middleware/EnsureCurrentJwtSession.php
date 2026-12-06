<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;

class EnsureCurrentJwtSession
{
    public function handle(Request $request, Closure $next)
    {
        // Recovery/login must remain usable when a browser carries an old token.
        $guard = auth('api');
        $guard->setRequest($request)->forgetUser();
        app('tymon.jwt')->unsetToken();
        if ($request->routeIs('auth.login', 'auth.register', 'auth.forgot', 'auth.reset') || ! $request->bearerToken()) {
            return $next($request);
        }

        try {
            $guard->setToken($request->bearerToken())->forgetUser();
            $user = $guard->user();
        } catch (JWTException $exception) {
            throw new AuthenticationException;
        }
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

        return $next($request);
    }
}
