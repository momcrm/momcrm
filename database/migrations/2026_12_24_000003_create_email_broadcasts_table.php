<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Broadcasts: marketing emails a team sends once to a segment. One is a
 * draft until it is sent or scheduled; its recipients are picked when
 * sending begins and kept in email_broadcast_recipients.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_broadcasts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('subject', 200)->nullable();
            $table->text('body')->nullable();
            $table->string('reply_to')->nullable();
            $table->foreignUuid('segment_id')->nullable()->constrained('segments')->nullOnDelete();
            $table->string('segment_name', 100)->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'created_at']);
            // What the scheduler looks for each minute: broadcasts that are due or going out.
            $table->index(['status', 'scheduled_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_broadcasts');
    }
};
