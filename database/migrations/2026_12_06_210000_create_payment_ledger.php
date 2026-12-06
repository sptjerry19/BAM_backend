<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained();
            $table->string('provider', 16);
            $table->string('reference', 40)->unique();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('VND');
            $table->string('status', 24)->default('pending')->index();
            $table->string('receipt', 160)->nullable();
            $table->unique(['provider', 'receipt']);
            $table->text('checkout_url')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();
        });
        // G2 recorded verified COD collection when delivery completed.
        // Legacy, unverified orders are excluded.
        DB::table('orders')->where('lifecycle_version', 1)->where('payment_method', 'cod')
            ->where('fulfillment_status', 'delivered')->where('payment_status', 'paid')
            ->chunkById(250, function ($orders) {
                $attempts = $orders->map(fn ($order) => [
                    'order_id' => $order->id, 'provider' => 'cod', 'reference' => 'JB'.Str::upper(Str::random(20)),
                    'amount' => $order->total, 'status' => 'captured', 'captured_at' => $order->updated_at,
                    'created_at' => now(), 'updated_at' => now(),
                ])->all();
                DB::table('payment_attempts')->insert($attempts);
            });
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_attempt_id')->constrained();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 40);
            $table->string('evidence', 255)->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_attempt_id')->unique()->constrained();
            $table->unsignedBigInteger('amount');
            $table->text('reason');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->string('status', 24);
            $table->string('proof', 160)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_attempts');
    }
};
