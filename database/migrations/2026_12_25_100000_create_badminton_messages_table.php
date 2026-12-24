<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The game's shared channel. Reports of these messages are rows of `reports` with the subject type `badminton_message`.
        Schema::create('badminton_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->uuid('client_message_id');
            $t->text('body');
            // Taken out by a reviewer; kept, so that its reports still have a subject.
            $t->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('hidden_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'client_message_id']);
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badminton_messages');
    }
};
