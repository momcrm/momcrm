<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a step of a sequence go only to some of the people reaching it:
 * those who opened an earlier email of it or followed a link in one, or
 * did not, or whose email score is above or below a mark.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('email_sequence_steps', function (Blueprint $table) {
            $table->string('condition', 24)->nullable();
            $table->foreignUuid('condition_step_id')->nullable()->constrained('email_sequence_steps')->nullOnDelete();
            $table->unsignedInteger('condition_score')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_sequence_steps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('condition_step_id');
            $table->dropColumn(['condition', 'condition_score']);
        });
    }
};
