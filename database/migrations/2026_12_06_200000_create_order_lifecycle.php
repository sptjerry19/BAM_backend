<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->unsignedInteger('reserved_stock')->default(0);
        });
        Schema::create('inventory_baselines', function (Blueprint $t) {
            $t->unsignedBigInteger('product_id')->primary();
            $t->unsignedInteger('stock');
            $t->unsignedInteger('sold_count');
            $t->timestamp('created_at');
        });
        DB::table('inventory_baselines')->insertUsing(['product_id', 'stock', 'sold_count', 'created_at'], DB::table('products')->select('id', 'stock', 'sold_count', DB::raw('CURRENT_TIMESTAMP')));
        Schema::create('inventory_adjustments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('product_id');
            $t->bigInteger('stock_delta');
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->timestamps();
        });
        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('type', 16);
            $t->unsignedBigInteger('value');
            $t->unsignedBigInteger('min_subtotal')->default(0);
            $t->unsignedBigInteger('max_discount')->nullable();
            $t->unsignedInteger('max_uses')->nullable();
            $t->unsignedInteger('per_user_limit')->nullable();
            $t->boolean('allow_points')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->timestamps();
        });
        Schema::table('orders', function (Blueprint $t) {
            // Existing orders remain historical: no inventory or wallet effects are inferred.
            $t->uuid('public_id')->nullable()->unique();
            $t->unsignedTinyInteger('lifecycle_version')->default(0);
            $t->string('fulfillment_status', 24)->default('legacy');
            $t->string('payment_status', 24)->default('unverified');
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('shipping_fee')->default(0);
            $t->unsignedBigInteger('voucher_discount')->default(0);
            $t->unsignedBigInteger('points_discount')->default(0);
            $t->unsignedInteger('points_used')->default(0);
            $t->foreignId('promotion_id')->nullable()->constrained('promotions');
            $t->string('voucher_code', 40)->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamp('cancellation_requested_at')->nullable();
            $t->string('tracking_number', 120)->nullable();
            $t->string('guest_token_hash', 64)->nullable();
        });
        Schema::create('order_idempotencies', function (Blueprint $t) {
            $t->string('key_hash', 64)->primary();
            $t->string('fingerprint', 64);
            $t->foreignId('order_id')->nullable()->constrained('orders');
            $t->timestamps();
        });
        Schema::create('point_wallets', function (Blueprint $t) {
            $t->foreignId('member_id')->primary()->constrained('members');
            $t->unsignedBigInteger('balance')->default(0);
            $t->unsignedBigInteger('reserved')->default(0);
            $t->timestamps();
        });
        Schema::create('point_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('order_id')->constrained('orders');
            $t->string('kind', 24);
            $t->bigInteger('balance_delta');
            $t->bigInteger('reserved_delta');
            $t->timestamps();
            $t->unique(['order_id', 'kind']);
        });
        Schema::create('promotion_redemptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('promotion_id')->constrained('promotions');
            $t->foreignId('order_id')->unique()->constrained('orders');
            $t->foreignId('member_id')->nullable()->constrained('members');
            $t->string('state', 16);
            $t->timestamps();
        });
        Schema::create('inventory_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders');
            $t->unsignedBigInteger('product_id');
            $t->string('kind', 16);
            $t->integer('stock_delta');
            $t->integer('reserved_delta');
            $t->timestamps();
            $t->unique(['order_id', 'product_id', 'kind']);
        });
        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders');
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('action', 32);
            $t->string('from_status', 24)->nullable();
            $t->string('to_status', 24);
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('order_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->unique()->constrained('order_events');
            $t->string('recipient');
            $t->string('status', 16)->default('pending');
            $t->unsignedInteger('attempts')->default(0);
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['order_notifications', 'order_events', 'inventory_ledger', 'promotion_redemptions', 'point_ledger', 'point_wallets', 'order_idempotencies'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('orders', function (Blueprint $t) {
            $t->dropForeign(['promotion_id']);
            $t->dropColumn(['public_id', 'lifecycle_version', 'fulfillment_status', 'payment_status', 'subtotal', 'shipping_fee', 'voucher_discount', 'points_discount', 'points_used', 'promotion_id', 'voucher_code', 'expires_at', 'cancellation_requested_at', 'tracking_number', 'guest_token_hash']);
        });
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('inventory_baselines');
        Schema::dropIfExists('inventory_adjustments');
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn('reserved_stock');
        });
    }
};
