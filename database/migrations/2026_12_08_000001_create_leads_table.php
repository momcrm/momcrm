<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Leads: people or organisations who might buy, worked through the team's
 * lead statuses until they are converted or lost.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile_phone', 50)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('job_title')->nullable();
            $table->string('organization')->nullable();
            $table->string('website')->nullable();
            $table->string('employees', 16)->nullable();
            $table->unsignedBigInteger('annual_revenue_in_cents')->nullable();
            $table->string('industry')->nullable();
            $table->foreignUuid('status_id')->nullable()->constrained('choices')->nullOnDelete();
            $table->foreignUuid('source_id')->nullable()->constrained('choices')->nullOnDelete();
            $table->foreignUuid('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('lost_reason_id')->nullable()->constrained('choices')->nullOnDelete();
            $table->text('lost_notes')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->json('custom_fields')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'status_id', 'position']);
            $table->index(['team_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
