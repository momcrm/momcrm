<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The people going through a sequence, one row an address: how many of
 * its emails they have been through, when the next is due, and whether
 * they are still going, have finished or were stopped. An address goes
 * through a sequence once.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_sequence_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('email_sequence_id')->constrained('email_sequences')->cascadeOnDelete();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('email');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('company')->nullable();
            $table->string('record_type', 32)->nullable();
            $table->uuid('record_id')->nullable();
            $table->string('status', 16)->default('active');
            $table->string('stop_reason', 16)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('next_send_at')->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['email_sequence_id', 'email']);
            // Whose next email is due.
            $table->index(['email_sequence_id', 'status', 'next_send_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_sequence_members');
    }
};
