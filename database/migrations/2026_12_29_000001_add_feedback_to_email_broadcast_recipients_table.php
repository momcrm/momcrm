<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What came back about an email after it was sent: that it bounced, or that
 * its recipient reported it as spam.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('email_broadcast_recipients', function (Blueprint $table) {
            $table->string('feedback', 16)->nullable()->after('error');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_broadcast_recipients', function (Blueprint $table) {
            $table->dropColumn('feedback');
        });
    }
};
