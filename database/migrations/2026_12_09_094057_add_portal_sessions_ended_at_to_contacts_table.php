<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a contact's portal sign-ins were last ended: their email address was
 * changed or their access turned off. Whoever signed in before then is
 * signed out, so the person the address used to belong to does not stay in.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->timestamp('portal_sessions_ended_at')->nullable()->after('portal_last_seen_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('portal_sessions_ended_at');
        });
    }
};
