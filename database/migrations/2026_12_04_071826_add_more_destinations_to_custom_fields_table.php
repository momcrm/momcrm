<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A link can point at more than one kind of record: a note's "About"
     * can be a company, a contact or a ticket. The first kind stays in
     * `relation`; the others are listed here, each with what its end of
     * the link is called.
     */
    public function up(): void
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->json('more_destinations')->nullable()->after('junction_field_id');
        });
    }

    public function down(): void
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->dropColumn('more_destinations');
        });
    }
};
