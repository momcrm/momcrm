<?php

declare(strict_types=1);

use App\Installation\Actions\CopyDatabase;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A database to copy from, with the two tables below as MySQL would hold
 * them: yes-or-no values as numbers, JSON as text, ids as text.
 */
function databaseToCopy(): Connection
{
    config(['database.connections.copy_source' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('copy_source');

    $schema = Schema::connection('copy_source');
    $schema->create('copy_folders', function (Blueprint $table): void {
        $table->string('id', 36)->primary();
        $table->string('parent_id', 36)->nullable();
        $table->string('owner_id', 36)->nullable();
        $table->string('name');
        $table->integer('is_shared');
        $table->text('settings')->nullable();
        $table->integer('has_parent')->nullable();
    });
    $schema->create('copy_files', function (Blueprint $table): void {
        $table->integer('id')->primary();
        $table->string('folder_id', 36);
        $table->string('only_in_the_source')->nullable();
    });
    $schema->create('copy_left_behind', function (Blueprint $table): void {
        $table->integer('id')->primary();
    });

    return DB::connection('copy_source');
}

/**
 * The same two tables in the database the tests run on, the way MomCRM's
 * migrations make them: foreign keys, a table that points at itself, a
 * numbered id, and a column the database works out.
 */
function tablesToCopyInto(): void
{
    Schema::create('copy_folders', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('parent_id')->nullable();
        $table->uuid('owner_id')->nullable();
        $table->string('name');
        $table->boolean('is_shared');
        $table->json('settings')->nullable();
        $table->boolean('has_parent')->storedAs('parent_id is not null');
        $table->string('only_in_the_target')->default('kept');
    });
    Schema::table('copy_folders', function (Blueprint $table): void {
        $table->foreign('parent_id')->references('id')->on('copy_folders');
    });
    Schema::create('copy_files', function (Blueprint $table): void {
        $table->id();
        $table->foreignUuid('folder_id')->constrained('copy_folders');
    });
}

const INBOX = '01a25945-6a71-7147-a881-325c073266c5';
const INVOICES = '01a25945-6d37-706d-b2a6-67064aee88cf';

it('copies every row of the tables both databases have, as PostgreSQL holds them', function (): void {
    $source = databaseToCopy();
    tablesToCopyInto();
    // Each row points at one copied after it: files before folders, a folder before its parent.
    $source->table('copy_folders')->insert([
        ['id' => INBOX, 'parent_id' => INVOICES, 'owner_id' => '', 'name' => "In\0box", 'is_shared' => 1, 'settings' => '{"colour":"red"}'],
        ['id' => INVOICES, 'parent_id' => null, 'owner_id' => null, 'name' => 'Invoices', 'is_shared' => 0, 'settings' => null],
    ]);
    $source->table('copy_files')->insert(['id' => 7, 'folder_id' => INBOX, 'only_in_the_source' => 'dropped']);
    $source->table('copy_left_behind')->insert(['id' => 1]);

    $rows = CopyDatabase::run($source, DB::connection());

    expect($rows)->toBe(['copy_files' => 1, 'copy_folders' => 2])
        ->and((array) DB::table('copy_folders')->where('id', INBOX)->first())->toBe([
            'id' => INBOX,
            'parent_id' => INVOICES,
            'owner_id' => null,
            'name' => 'Inbox',
            'is_shared' => true,
            'settings' => '{"colour":"red"}',
            'has_parent' => true,
            'only_in_the_target' => 'kept',
        ])
        ->and(DB::table('copy_folders')->where('id', INVOICES)->value('is_shared'))->toBeFalse()
        ->and(DB::table('copy_files')->pluck('folder_id', 'id')->all())->toBe([7 => INBOX]);
});

it('numbers the next row after the ones it copied', function (): void {
    $source = databaseToCopy();
    tablesToCopyInto();
    $source->table('copy_folders')->insert(['id' => INBOX, 'name' => 'Inbox', 'is_shared' => 0]);
    $source->table('copy_files')->insert(['id' => 7, 'folder_id' => INBOX]);

    CopyDatabase::run($source, DB::connection());

    expect(DB::table('copy_files')->insertGetId(['folder_id' => INBOX]))->toBe(8);
});

it('replaces the rows a table already had', function (): void {
    $source = databaseToCopy();
    tablesToCopyInto();
    DB::table('copy_folders')->insert(['id' => INVOICES, 'name' => 'Made by a migration', 'is_shared' => false]);
    $source->table('copy_folders')->insert(['id' => INBOX, 'name' => 'Inbox', 'is_shared' => 0]);

    CopyDatabase::run($source, DB::connection());

    expect(DB::table('copy_folders')->pluck('name')->all())->toBe(['Inbox']);
});

it('tells what it copied table by table', function (): void {
    $source = databaseToCopy();
    tablesToCopyInto();
    $source->table('copy_folders')->insert(['id' => INBOX, 'name' => 'Inbox', 'is_shared' => 0]);
    $told = [];

    CopyDatabase::run($source, DB::connection(), function (string $table, int $rows) use (&$told): void {
        $told[$table] = $rows;
    });

    expect($told)->toBe(['copy_files' => 0, 'copy_folders' => 1]);
});

it('keeps no rows when one points at a record that is not there', function (): void {
    $source = databaseToCopy();
    tablesToCopyInto();
    $source->table('copy_folders')->insert(['id' => INBOX, 'name' => 'Inbox', 'is_shared' => 0]);
    $source->table('copy_files')->insert(['id' => 7, 'folder_id' => INVOICES]);

    expect(fn () => CopyDatabase::run($source, DB::connection()))->toThrow(QueryException::class)
        ->and(DB::table('copy_folders')->count())->toBe(0)
        ->and(DB::table('copy_files')->count())->toBe(0);

    // The foreign keys are checked row by row again.
    expect(fn () => DB::transaction(fn () => DB::table('copy_files')->insert(['folder_id' => INVOICES])))->toThrow(QueryException::class);
});
