<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The addresses a broadcast goes to, picked when sending begins: one row an
 * address, with who it belonged to then, whether the email went, and
 * whether it was opened or a link in it followed.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_broadcast_recipients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('email_broadcast_id')->constrained('email_broadcasts')->cascadeOnDelete();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('email');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('company')->nullable();
            // The lead or contact it was picked as. Not a foreign key: the row outlives the record.
            $table->string('record_type', 32)->nullable();
            $table->uuid('record_id')->nullable();
            $table->string('token', 40)->unique();
            $table->string('status', 16)->default('pending');
            $table->string('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->unsignedInteger('opens')->default(0);
            $table->timestamp('clicked_at')->nullable();
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();

            $table->unique(['email_broadcast_id', 'email']);
            $table->index(['email_broadcast_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_broadcast_recipients');
    }
};
