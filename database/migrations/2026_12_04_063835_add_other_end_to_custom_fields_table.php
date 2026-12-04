<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A record link has two ends. The field itself is the end that holds
     * the linked record; these name the other end, on the object linked to,
     * which lists the records that link back.
     */
    public function up(): void
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->string('icon', 32)->nullable()->after('name');
            $table->string('inverse_name', 50)->nullable()->after('relation_object_id');
            $table->string('inverse_icon', 32)->nullable()->after('inverse_name');
        });
    }

    public function down(): void
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->dropColumn(['icon', 'inverse_name', 'inverse_icon']);
        });
    }
};
