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
     * A comment can now be on a deal, beside tickets, custom object records
     * and leads.
     */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignUuid('deal_id')->nullable()->after('lead_id')->constrained('deals')->cascadeOnDelete();
            $table->index(['deal_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations. Comments on deals go with the column.
     */
    public function down(): void
    {
        DB::table('comments')->whereNotNull('deal_id')->delete();

        // The foreign key goes first: MySQL will not drop an index it uses.
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['deal_id']);
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['deal_id', 'created_at']);
            $table->dropColumn('deal_id');
        });
    }
};
