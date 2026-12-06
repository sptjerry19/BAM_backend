<?php

namespace Tests\Feature;

use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnvironmentIsolationTest extends TestCase
{
    public function test_default_database_is_disposable_and_external_services_are_disabled(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('mail.default'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertFalse(config('content-studio.enabled'));
        $this->assertFalse(config('content-studio.ai.enabled'));
        $this->assertFalse((bool) config('content-studio.tiktok.enabled', false));
        $this->assertNull(config('services.openai.key') ?: null);
        $this->assertNull(config('filesystems.disks.s3.key'));
    }

    public function test_unfaked_laravel_http_calls_are_refused_before_sending(): void
    {
        $this->expectException(StrayRequestException::class);
        Http::get('https://unexpected.example.test/never-send');
    }

    public function test_default_storage_is_a_test_disk(): void
    {
        $root = str_replace('\\', '/', Storage::disk('local')->path(''));
        $this->assertStringContainsString('/framework/testing/disks/local', $root);
    }
}
