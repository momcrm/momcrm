<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sequences: a series of marketing emails each person in a segment gets
 * one after another, a set time apart. A sequence is a draft until it is
 * turned on; its emails are in email_sequence_steps and the people going
 * through it in email_sequence_members.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_sequences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('reply_to')->nullable();
            $table->foreignUuid('segment_id')->nullable()->constrained('segments')->nullOnDelete();
            $table->string('status', 16)->default('draft');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'name']);
            // What the scheduler looks for each minute: sequences that are on.
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_sequences');
    }
};
