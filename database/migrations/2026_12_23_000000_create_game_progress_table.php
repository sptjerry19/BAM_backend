<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_progress', function (Blueprint $t) {
            $t->id();
            // Unique: one row per member, and what makes two first saves collide.
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('version');
            // Not a JSON column: MySQL would reorder keys and rewrite the document.
            $t->mediumText('data');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_progress');
    }
};
