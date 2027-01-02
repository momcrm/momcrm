<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The kind of account each email went through, such as "google". It is kept
 * on the message itself, because the message outlives its mailbox: what a
 * Gmail mailbox took in stays out of AI apps after it is disconnected too.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mailbox_messages', function (Blueprint $table) {
            $table->string('connector_type')->nullable()->after('mailbox_id');
        });

        DB::statement(<<<'SQL'
            update mailbox_messages
            set connector_type = connectors.type
            from mailboxes
            join connectors on connectors.id = mailboxes.connector_id
            where mailboxes.id = mailbox_messages.mailbox_id
            SQL);

        // A mailbox that is gone no longer says what it was, but Gmail's ids
        // do: 16 hexadecimal digits, which no other service's ids look like.
        DB::table('mailbox_messages')
            ->whereNull('connector_type')
            ->whereRaw("external_id ~ '^[0-9a-f]{16}$'")
            ->update(['connector_type' => 'google']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mailbox_messages', function (Blueprint $table) {
            $table->dropColumn('connector_type');
        });
    }
};
