<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Was an enum of pending, paid and shipped; the allowed values are in App\Models\Order.
            $table->string('status', 16)->default('pending')->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            // False for the orders from before stock was counted: cancelling those must not add any.
            $table->boolean('holds_stock')->default(false)->after('items');
            $table->timestamp('hold_until')->nullable()->after('holds_stock');
            $table->string('status_note', 500)->nullable()->after('hold_until');
            $table->timestamp('status_changed_at')->nullable()->after('status_note');
            $table->unsignedBigInteger('status_changed_by')->nullable()->after('status_changed_at');
            $table->index(['status', 'hold_until']);
        });
    }

    public function down(): void
    {
        DB::table('orders')->whereIn('status', ['confirmed', 'cancelled'])->update(['status' => 'pending']);

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'hold_until']);
            $table->dropColumn(['holds_stock', 'hold_until', 'status_note', 'status_changed_at', 'status_changed_by']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'paid', 'shipped'])->default('pending')->change();
        });
    }
};
