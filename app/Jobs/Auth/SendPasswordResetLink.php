<?php

namespace App\Jobs\Auth;

use App\Services\Auth\PasswordResetService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class SendPasswordResetLink implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(private readonly string $email, private readonly string $locale) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(PasswordResetService $service): void
    {
        $service->deliver($this->email, $this->locale);
    }
}
