<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Content Studio phase 4: publications, metrics and the connected account. Only new content_* tables. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_publications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('content_item_id')->constrained('content_items')->cascadeOnDelete();
            $t->foreignId('channel_id')->constrained('content_channels');
            $t->string('provider', 20); // tiktok | manual
            $t->string('status', 20);
            $t->string('idempotency_key', 64);
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('published_at')->nullable();
            // the provider's handle for an accepted request, and the public post once it exists
            $t->string('publish_id', 100)->nullable();
            $t->string('provider_post_id', 64)->nullable();
            $t->string('public_url', 500)->nullable();
            // exactly what the creator agreed to: texts, privacy, interactions, disclosure, versions
            $t->json('options_json')->nullable();
            $t->string('consent_by', 80)->nullable();
            $t->timestamp('consent_at')->nullable();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->string('error_code', 80)->nullable();
            $t->text('error_message')->nullable();
            $t->timestamps();
            $t->unique(['provider', 'idempotency_key']);
            $t->unique(['provider', 'provider_post_id']);
            $t->index(['status', 'scheduled_at']);
            $t->index('content_item_id');
        });

        Schema::create('content_metric_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('publication_id')->constrained('content_publications')->cascadeOnDelete();
            $t->timestamp('captured_at');
            $t->string('source', 10); // api | manual
            // null = not known; never zero by default
            foreach (['views', 'likes', 'comments', 'shares', 'profile_views'] as $column) {
                $t->unsignedBigInteger($column)->nullable();
            }
            $t->decimal('avg_watch_seconds', 8, 2)->nullable();
            $t->decimal('completion_rate', 5, 2)->nullable(); // percent
            $t->timestamps();
            $t->unique(['publication_id', 'captured_at']);
        });

        Schema::create('content_channel_metrics', function (Blueprint $t) {
            $t->id();
            $t->foreignId('channel_id')->constrained('content_channels')->cascadeOnDelete();
            $t->date('date');
            $t->unsignedBigInteger('followers')->nullable();
            $t->bigInteger('new_followers')->nullable();
            $t->unsignedBigInteger('profile_views')->nullable();
            $t->unsignedBigInteger('total_views')->nullable();
            $t->timestamps();
            $t->unique(['channel_id', 'date']);
        });

        Schema::create('content_provider_credentials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('channel_id')->constrained('content_channels')->cascadeOnDelete();
            $t->string('provider', 20);
            $t->string('open_id', 100)->nullable();
            $t->string('display_name', 191)->nullable();
            $t->string('scopes', 500)->nullable();
            // encrypted with the application key before they reach the database
            $t->text('access_token');
            $t->text('refresh_token');
            $t->timestamp('access_expires_at')->nullable();
            $t->timestamp('refresh_expires_at')->nullable();
            $t->string('connected_by', 80)->nullable();
            $t->string('last_error', 500)->nullable();
            $t->timestamps();
            $t->unique(['channel_id', 'provider']);
        });
    }

    public function down(): void
    {
        foreach (['content_provider_credentials', 'content_channel_metrics', 'content_metric_snapshots', 'content_publications'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
