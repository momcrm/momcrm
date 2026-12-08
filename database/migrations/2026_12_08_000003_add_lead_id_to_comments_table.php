<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A comment can now be on a lead, beside tickets and custom object
     * records.
     */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignUuid('lead_id')->nullable()->after('record_id')->constrained('leads')->cascadeOnDelete();
            $table->index(['lead_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations. Comments on leads go with the column.
     */
    public function down(): void
    {
        DB::table('comments')->whereNotNull('lead_id')->delete();

        // The foreign key goes first: MySQL will not drop an index it uses.
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['lead_id']);
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['lead_id', 'created_at']);
            $table->dropColumn('lead_id');
        });
    }
};
