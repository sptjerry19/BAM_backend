<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('account_storefronts', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->json('cart');
            $table->json('favorites');
            $table->unsignedBigInteger('revision')->default(0);
        });
        Schema::create('storefront_imports', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('request_id');
            $table->primary(['user_id', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_imports');
        Schema::dropIfExists('account_storefronts');
    }
};
