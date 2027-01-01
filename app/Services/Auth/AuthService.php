<?php

namespace App\Services\Auth;

use App\Models\Member;
use App\Models\User;
use App\Services\Badminton\Presence;
use App\Services\Storage\FileUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Exceptions\JWTException;

class AuthService
{
    public function __construct(private readonly FileUploadService $uploads) {}

    /**
     * @return array{access_token: string, token_type: string, expires_in: int, user: array}|null
     */
    public function login(array $credentials): ?array
    {
        if (! $token = auth()->attempt($credentials)) {
            return null;
        }

        /** @var User $user */
        $user = auth()->user();
        $user->loadMissing('member');

        if ($user->member && $user->member->status !== 'active') {
            auth()->logout();

            throw ValidationException::withMessages([
                'email' => [__('auth.account_hidden')],
            ]);
        }

        return $this->tokenPayload($token, $user);
    }

    /**
     * @return array{access_token: string, token_type: string, expires_in: int, user: array}
     */
    public function register(array $data): array
    {
        $member = Member::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'avatar' => 'https://i.pravatar.cc/150?u='.(string) Str::uuid(),
            'level' => 'beginner',
            'points' => 0,
            'matches' => 0,
            'wins' => 0,
            'total_cost' => 0,
            'join_date' => now()->toDateString(),
            'status' => 'active',
            'equipment' => [],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'user',
            'member_id' => $member->id,
        ]);

        $token = auth()->login($user);

        return $this->tokenPayload($token, $user);
    }

    public function me(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return $user->toAuthArray();
    }

    public function updateProfile(array $data, ?UploadedFile $avatarFile = null): array
    {
        /** @var User $user */
        $user = auth()->user();

        $uploaded = $avatarFile ? $this->uploads->upload($avatarFile, 'avatars') : null;
        try {
            DB::transaction(function () use ($user, $data, $uploaded) {
                $user = User::lockForUpdate()->findOrFail($user->id);
                if (! empty($data['password'])) {
                    if (! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
                        throw ValidationException::withMessages(['current_password' => [__('messages.current_password_invalid')]]);
                    }
                    $user->password = $data['password'];
                    $user->auth_version = (int) $user->auth_version + 1;
                    $user->setRememberToken(Str::random(60));
                }
                if (! empty($data['password']) || $user->email !== $data['email']) {
                    DB::table('password_reset_tokens')->whereIn('email', [$user->email, $data['email']])->delete();
                }
                $user->name = $data['name'];
                $user->email = $data['email'];
                $user->save();
                $user->member?->update([
                    'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
                    'avatar' => $uploaded['url'] ?? $data['avatar'] ?? $user->member->avatar,
                ]);
            });
        } catch (\Throwable $e) {
            if ($uploaded) {
                $this->uploads->delete($uploaded['path'], $uploaded['disk']);
            }
            throw $e;
        }

        return $user->fresh()->toAuthArray();
    }

    public function logout(): void
    {
        // Friends in the badminton game see the member leave at once. A failure there must not stop a sign-out.
        rescue(fn () => app(Presence::class)->leave((int) auth()->id()));
        // Forever: the grace period for renewals must not keep a signed-out token alive.
        auth()->logout(true);
    }

    /**
     * Renew a session. Also accepts an expired token inside jwt.refresh_ttl, so closing the tab or
     * putting the computer to sleep does not sign the member out.
     *
     * @return array{access_token: string, token_type: string, expires_in: int, user: array}|null null when the session has ended
     */
    public function refresh(#[\SensitiveParameter] ?string $bearer): ?array
    {
        if (! $bearer) {
            return null;
        }

        $guard = auth('api');
        try {
            $token = $guard->setToken($bearer)->refresh();
            /** @var User|null $user */
            $user = $guard->setToken($token)->user();
            $version = $guard->payload()->get('auth_version', 0);
        } catch (JWTException) {
            return null;
        } finally {
            // The library leaves this on, and it lets expired tokens through.
            $guard->manager()->setRefreshFlow(false);
        }

        // The same rules as EnsureCurrentJwtSession.
        if (! $user || ! is_int($version) || $version !== (int) $user->auth_version
            || ($user->member && $user->member->status !== 'active')) {
            return null;
        }

        return $this->tokenPayload($token, $user);
    }

    public function forgotPassword(string $email): bool
    {
        return app(PasswordResetService::class)->requestLink($email);
    }

    public function resetPassword(#[\SensitiveParameter] array $data): bool|string
    {
        return app(PasswordResetService::class)->reset($data) ? true : 'reset_invalid';
    }

    /**
     * @return array{access_token: string, token_type: string, expires_in: int, user: array}
     */
    private function tokenPayload(string $token, User $user): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth()->factory()->getTTL() * 60,
            'user' => $user->toAuthArray(),
        ];
    }
}
