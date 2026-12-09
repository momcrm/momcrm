<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which browser asked for a code, as a hash of a token kept in its session.
 * A code only works in the browser that asked for it, so someone else asking
 * for a code to the same address neither replaces it nor uses up its tries.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('email_codes', function (Blueprint $table) {
            $table->string('requester', 64)->nullable()->after('purpose');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_codes', function (Blueprint $table) {
            $table->dropColumn('requester');
        });
    }
};
