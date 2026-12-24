<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each email of a sequence that went to someone, or was to: whether it
 * went, and whether it was opened or a link in it followed. A person gets
 * a step once.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_sequence_sends', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('email_sequence_id')->constrained('email_sequences')->cascadeOnDelete();
            $table->foreignUuid('email_sequence_step_id')->constrained('email_sequence_steps')->cascadeOnDelete();
            $table->foreignUuid('email_sequence_member_id')->constrained('email_sequence_members')->cascadeOnDelete();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('token', 40)->unique();
            $table->string('status', 16)->default('sending');
            $table->string('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->unsignedInteger('opens')->default(0);
            $table->timestamp('clicked_at')->nullable();
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();

            $table->unique(['email_sequence_member_id', 'email_sequence_step_id']);
            $table->index(['email_sequence_step_id', 'status']);
            $table->index(['email_sequence_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_sequence_sends');
    }
};
