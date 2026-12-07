<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('competitive_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('first_id')->constrained('members');
            $table->foreignId('second_id')->constrained('members');
            $table->foreignId('winner_id')->constrained('members');
            $table->date('played_on');
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('revision')->default(1);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
        Schema::create('competitive_points', function (Blueprint $table) {
            $table->foreignId('match_id')->constrained('competitive_matches');
            $table->foreignId('member_id')->constrained();
            $table->unsignedSmallInteger('points');
            $table->boolean('won');
            $table->primary(['match_id', 'member_id']);
        });
        Schema::create('competitive_match_events', function (Blueprint $table) {
            $table->foreignId('match_id')->constrained('competitive_matches');
            $table->unsignedInteger('revision');
            $table->unsignedBigInteger('actor_id');
            $table->json('result');
            $table->timestamp('created_at');
            $table->primary(['match_id', 'revision']);
        });
        Schema::create('ranking_snapshots', function (Blueprint $table) {
            $table->date('period_start');
            $table->unsignedBigInteger('member_id');
            $table->unsignedInteger('rank');
            $table->primary(['period_start', 'member_id']);
        });
    }

    public function down(): void
    {
        foreach (['ranking_snapshots', 'competitive_match_events', 'competitive_points', 'competitive_matches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
