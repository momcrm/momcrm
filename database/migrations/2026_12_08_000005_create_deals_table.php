<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deals: sales being worked with a company or a person, through the team's
 * deal statuses until they are won or lost.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('name');
            $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignUuid('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignUuid('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignUuid('status_id')->nullable()->constrained('choices')->nullOnDelete();
            $table->foreignUuid('source_id')->nullable()->constrained('choices')->nullOnDelete();
            $table->foreignUuid('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('lost_reason_id')->nullable()->constrained('choices')->nullOnDelete();
            $table->text('lost_notes')->nullable();
            $table->unsignedBigInteger('amount_in_cents')->nullable();
            $table->char('currency', 3)->default('AUD');
            $table->unsignedTinyInteger('probability')->nullable();
            $table->date('expected_close_on')->nullable();
            $table->date('closed_on')->nullable();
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
        Schema::dropIfExists('deals');
    }
};
