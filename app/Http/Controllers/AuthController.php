<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $payload = $this->auth->login($request->validated());

        if (! $payload) {
            return $this->error(__('auth.login_failed'), 401);
        }

        return $this->success($payload, __('auth.login_success'));
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        return $this->success(
            $this->auth->register($request->validated()),
            __('auth.register_success'),
            201
        );
    }

    public function me(): JsonResponse
    {
        return $this->success($this->auth->me());
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $profile = $this->auth->updateProfile(
            $request->validated(),
            $request->file('avatar_file')
        );

        return $this->success($profile, __('messages.updated'));
    }

    public function logout(): JsonResponse
    {
        $this->auth->logout();

        return $this->success(null, __('auth.logout_success'));
    }

    public function refresh(Request $request): JsonResponse
    {
        $payload = $this->auth->refresh($request->bearerToken());

        return $payload ? $this->success($payload) : $this->error(__('auth.unauthorized'), 401);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $accepted = $this->auth->forgotPassword($request->validated()['email']);

        if (! $accepted) {
            return $this->error(__('auth.reset_unavailable'), 503);
        }

        return $this->success(null, __('auth.forgot_success'));
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->auth->resetPassword($request->validated());

        if ($result !== true) {
            return $this->error(__('auth.'.$result), 422);
        }

        return $this->success(null, __('auth.reset_success'));
    }
}
