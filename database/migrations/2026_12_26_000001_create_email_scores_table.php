<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How taken each address is with a team's marketing emails, as points
 * earned by opening them and following links in them. Kept by team and
 * address in lower case, so every lead and contact with it shares one.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_scores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('email');
            $table->unsignedInteger('score')->default(0);
            $table->timestamps();

            $table->unique(['team_id', 'email']);
            $table->index(['team_id', 'score']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_scores');
    }
};
