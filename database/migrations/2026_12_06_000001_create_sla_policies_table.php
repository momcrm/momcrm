<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sla_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('name', 100);
            $table->boolean('is_default')->default(false);
            $table->foreignUuid('work_schedule_id')->nullable()->constrained('work_schedules')->nullOnDelete();
            $table->string('timezone', 64);
            $table->json('targets');
            $table->timestamps();

            $table->index('team_id');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignUuid('sla_policy_id')->nullable()->constrained('sla_policies')->nullOnDelete();
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignUuid('sla_policy_id')->nullable()->constrained('sla_policies')->nullOnDelete();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('resolution_due_at')->nullable();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('response_warned_at')->nullable();
            $table->timestamp('resolution_warned_at')->nullable();

            $table->index(['team_id', 'resolution_due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['team_id', 'resolution_due_at']);
            $table->dropConstrainedForeignId('sla_policy_id');
            $table->dropColumn(['response_due_at', 'resolution_due_at', 'first_responded_at', 'response_warned_at', 'resolution_warned_at']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sla_policy_id');
        });

        Schema::dropIfExists('sla_policies');
    }
};
