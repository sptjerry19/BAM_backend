<?php

namespace App\Services\Auth;

use App\Mail\PasswordResetCode;
use App\Models\Member;
use App\Models\User;
use App\Services\Storage\FileUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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

        if (! empty($data['password'])) {
            if (! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => [__('messages.current_password_invalid')],
                ]);
            }
            $user->password = $data['password'];
        }

        $uploaded = $avatarFile ? $this->uploads->upload($avatarFile, 'avatars') : null;
        try {
            DB::transaction(function () use ($user, $data, $uploaded) {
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
        // Forever: the refresh grace period must not keep a signed-out token alive.
        auth()->logout(true);
    }

    /**
     * Renew a session. Also accepts an expired token inside jwt.refresh_ttl, so closing the tab
     * does not sign the user out.
     *
     * @return array{access_token: string, token_type: string, expires_in: int, user: array}|null
     */
    public function refresh(): ?array
    {
        try {
            $token = auth()->refresh();
            /** @var User|null $user */
            $user = auth()->setToken($token)->user();
        } catch (JWTException) {
            return null;
        }

        if (! $user || ($user->member && $user->member->status !== 'active')) {
            auth()->logout(true);

            return null;
        }

        return $this->tokenPayload($token, $user);
    }

    /**
     * Mail a reset code. Runs after the response is sent, so neither the answer nor its timing
     * tells the caller whether the account exists.
     */
    public function forgotPassword(string $email): void
    {
        dispatch(function () use ($email) {
            app(self::class)->mailResetCode($email);
        })->afterResponse();
    }

    public function mailResetCode(string $email): void
    {
        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            return;
        }

        $codes = DB::table('password_reset_tokens')->where('email', $user->email);
        $seconds = config('auth.passwords.users.throttle');
        if ((clone $codes)->where('created_at', '>', now()->subSeconds($seconds))->exists()) {
            return;
        }

        $code = Str::random(48);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($code), 'created_at' => now()]
        );

        try {
            Mail::to($user->email)->send(new PasswordResetCode($code));
        } catch (\Throwable $e) {
            report($e);
            $codes->delete();
        }
    }

    /**
     * @return true|string Error translation key under auth.*
     */
    public function resetPassword(array $data): bool|string
    {
        $row = DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->first();

        if (! $row || ! Hash::check($data['token'], $row->token)) {
            return 'reset_invalid';
        }

        if ($row->created_at && now()->diffInMinutes($row->created_at, true) > 60) {
            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

            return 'reset_expired';
        }

        $user = User::query()->where('email', $data['email'])->firstOrFail();
        $user->password = $data['password'];
        $user->save();

        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

        return true;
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
