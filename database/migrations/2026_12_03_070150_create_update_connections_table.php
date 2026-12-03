<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How MomCRM reaches the host it runs on to update itself, such as a Railway
 * project token: at most one per host. They belong to the installation, not
 * to a team. The token is stored encrypted; settings hold nothing secret.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('update_connections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('method')->unique();
            $table->text('credentials');
            $table->json('settings')->nullable();
            $table->foreignUuid('connected_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('update_connections');
    }
};
