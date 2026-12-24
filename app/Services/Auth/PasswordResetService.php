<?php

namespace App\Services\Auth;

use App\Jobs\Auth\SendPasswordResetLink;
use App\Models\User;
use App\Notifications\PasswordResetLink;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetService
{
    public function requestLink(string $email): bool
    {
        $url = parse_url((string) config('auth.password_reset_frontend_url'));
        if (! $this->safeMailer((string) config('mail.default'))
            || ! in_array($url['scheme'] ?? '', ['https', 'http'], true) || empty($url['host'])
            || (app()->environment('production') && (($url['scheme'] ?? '') !== 'https'
                || config('queue.connections.'.config('queue.default').'.driver') === 'sync'))) {
            return false;
        }
        // Queue the same operation for existing and unknown addresses. The HTTP
        // response never contains the broker status, the user, or the reset token.
        try {
            SendPasswordResetLink::dispatch($email, app()->getLocale());
        } catch (Throwable $exception) {
            Log::warning('Password reset dispatch failed', ['exception_type' => $exception::class]);

            // A synchronous development mail failure must not distinguish a
            // known address from an unknown one. Production requires a worker.
            return config('queue.connections.'.config('queue.default').'.driver') === 'sync';
        }

        return true;
    }

    private function safeMailer(string $name, array $seen = []): bool
    {
        if (in_array($name, $seen, true)) {
            return false;
        }
        $mailer = config('mail.mailers.'.$name, []);
        $transport = $mailer['transport'] ?? null;
        if ($transport === 'log' || $transport === null) {
            return false;
        }
        if ($transport === 'array') {
            return app()->environment(['local', 'testing']);
        }
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $children = $mailer['mailers'] ?? [];
            return $children !== [] && collect($children)->every(fn ($child) => $this->safeMailer($child, [...$seen, $name]));
        }

        return true;
    }

    public function deliver(string $email, string $locale): void
    {
        DB::transaction(function () use ($email, $locale) {
            // Same lock order as reset/profile change. A failed send rolls back
            // token creation, so the queued retry is not swallowed by cooldown.
            User::where('email', $email)->lockForUpdate()->first();
            Password::broker()->sendResetLink(['email' => $email], function (User $user, #[\SensitiveParameter] string $token) use ($locale) {
                $user->notify((new PasswordResetLink($token))->locale($locale));
            });
        });
    }

    public function reset(#[\SensitiveParameter] array $data): bool
    {
        return DB::transaction(function () use ($data) {
            User::where('email', $data['email'])->lockForUpdate()->first();
            DB::table('password_reset_tokens')->where('email', $data['email'])->lockForUpdate()->first();
            $status = Password::broker()->reset($data, function (User $user, #[\SensitiveParameter] string $password) {
                $user->password = $password;
                $user->auth_version = (int) $user->auth_version + 1;
                $user->setRememberToken(Str::random(60));
                $user->save();
                event(new PasswordReset($user));
            });

            return $status === Password::PASSWORD_RESET;
        });
    }
}
