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
        Schema::create('booking_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->date('booking_date');
            $table->string('status', 16);
            $table->string('payment_status', 16);
            $table->unsignedBigInteger('total_price');
            $table->timestamp('hold_expires_at')->nullable();
            $table->uuid('request_key')->nullable()->unique();
            $table->string('fingerprint', 64)->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->index(['status', 'hold_expires_at']);
            $table->index(['court_id', 'booking_date']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignUuid('group_id')->nullable()->constrained('booking_groups');
            $table->index(['court_id', 'booking_date', 'court_number']);
        });
        Schema::create('court_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('court_number');
            $table->date('booking_date');
            $table->unsignedSmallInteger('start_minute');
            $table->unsignedSmallInteger('end_minute');
            $table->text('reason');
            $table->unsignedBigInteger('actor_id');
            $table->timestamp('lifted_at')->nullable();
            $table->timestamps();
            $table->index(['court_id', 'booking_date']);
        });
        Schema::create('booking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('group_id')->nullable()->constrained('booking_groups');
            $table->foreignId('closure_id')->nullable()->constrained('court_closures');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 30);
            $table->text('reason')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        DB::table('bookings')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $id = (string) Str::uuid();
                DB::table('booking_groups')->insert([
                    'id' => $id, 'court_id' => $row->court_id, 'member_id' => $row->member_id,
                    'booking_date' => $row->booking_date, 'status' => $row->status,
                    'payment_status' => 'unverified', 'total_price' => $row->total_price,
                    'hold_expires_at' => $row->status === 'pending' ? now() : null,
                    'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
                DB::table('bookings')->where('id', $row->id)->update(['group_id' => $id]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_events');
        Schema::dropIfExists('court_closures');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_id');
            $table->dropIndex(['court_id', 'booking_date', 'court_number']);
        });
        Schema::dropIfExists('booking_groups');
    }
};
