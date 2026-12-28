<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Accounts that the match server of the badminton game plays. No API for members may tell which ones they are.
        Schema::create('badminton_bots', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            // From 1 for the weakest; the game keeps what each one means (server/botLevels.ts).
            $t->unsignedTinyInteger('level');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badminton_bots');
    }
};
