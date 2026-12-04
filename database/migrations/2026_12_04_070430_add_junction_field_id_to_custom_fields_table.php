<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A link whose field is on a junction object can have its other end
     * skip that object: it then lists what another of the object's links
     * points at, which makes the two links one many-to-many link.
     */
    public function up(): void
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->foreignUuid('junction_field_id')->nullable()->after('inverse_icon')->constrained('custom_fields')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->dropConstrainedForeignId('junction_field_id');
        });
    }
};
