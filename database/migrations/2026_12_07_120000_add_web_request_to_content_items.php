<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->uuid('web_request_id')->nullable();
            $table->char('web_request_hash', 64)->nullable();
            $table->unique(['channel_id', 'web_request_id']);
        });
    }

    public function down(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropUnique(['channel_id', 'web_request_id']);
            $table->dropColumn(['web_request_id', 'web_request_hash']);
        });
    }
};
