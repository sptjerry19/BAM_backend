<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('badminton_profiles', function (Blueprint $t) {
            // Character shown as the member's picture in the game; null keeps the Jbam picture.
            $t->string('avatar', 20)->nullable();
            $t->boolean('hide_presence')->default(false);
            // Last report of a signed-in game page; null after signing out.
            $t->timestamp('last_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('badminton_profiles', fn (Blueprint $t) => $t->dropColumn(['avatar', 'hide_presence', 'last_seen_at']));
    }
};
