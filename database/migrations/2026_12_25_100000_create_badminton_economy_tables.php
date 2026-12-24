<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badminton_wallets', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            // Unsigned: the database itself refuses to go below zero.
            $t->unsignedInteger('balance')->default(0);
            // JSON of slot => item id; null until the member chooses.
            $t->text('outfit')->nullable();
            $t->timestamp('opened_at')->nullable();
            $t->timestamps();
        });
        // Only ever added to. `source` says why and is what makes a repeat impossible.
        Schema::create('badminton_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('source', 80);
            $t->integer('amount');
            $t->unsignedInteger('balance');
            $t->string('item', 48)->nullable();
            $t->unsignedInteger('catalogue')->nullable();
            $t->timestamp('created_at');
            $t->unique(['user_id', 'source']);
        });
        Schema::create('badminton_items', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('item', 48);
            $t->timestamp('created_at');
            $t->primary(['user_id', 'item']);
        });
        // One row per paid player of a finished online match; quests count the wins in it.
        Schema::create('badminton_match_rewards', function (Blueprint $t) {
            $t->uuid('match_id');
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->boolean('won');
            $t->unsignedInteger('xp');
            $t->unsignedInteger('coins');
            // UTC, by the match server's clock.
            $t->dateTime('ended_at', 3);
            $t->timestamp('created_at');
            $t->primary(['match_id', 'user_id']);
            $t->index(['user_id', 'won', 'ended_at']);
        });
        Schema::create('badminton_mails', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The same letter reaches a member once.
            $t->string('key', 60);
            $t->string('title', 120);
            $t->text('body');
            $t->unsignedInteger('coins');
            $t->timestamp('created_at');
            $t->unique(['user_id', 'key']);
        });
        Schema::create('badminton_event_entries', function (Blueprint $t) {
            $t->string('event', 60);
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at');
            $t->primary(['event', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['event_entries', 'mails', 'match_rewards', 'items', 'ledger', 'wallets'] as $table) {
            Schema::dropIfExists('badminton_'.$table);
        }
    }
};
