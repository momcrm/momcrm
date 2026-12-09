<?php

declare(strict_types=1);

namespace App\Installation;

use App\Installation\Actions\CopyDatabase;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Pdo\Mysql;
use Throwable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\note;
use function Laravel\Prompts\outro;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Moves an install from before MomCRM 2 to PostgreSQL: copies everything in
 * its MySQL database into the PostgreSQL database this copy is set up with.
 *
 * MySQL is only read, so it stays as it was and the move can be tried again.
 * The PostgreSQL database is first given the tables the MySQL one has, then
 * the rows, then whatever newer migrations this release adds.
 */
final class CopyFromMysqlCommand extends Command
{
    private const string SOURCE_CONNECTION = 'momcrm_mysql';

    /**
     * @var string
     */
    protected $signature = 'momcrm:copy-from-mysql
        {source? : The MySQL database to copy, as mysql://username:password@host:3306/database. Asked for when left out}
        {--replace : Empty the PostgreSQL database first without asking}
        {--if-empty : Do nothing when the PostgreSQL database already holds an install, as on every start after the move}';

    /**
     * @var string
     */
    protected $description = 'Copy a MySQL install of MomCRM into this PostgreSQL database';

    public function handle(Migrator $migrator): int
    {
        intro(__('Copy MomCRM from MySQL to PostgreSQL'));

        $target = DB::connection();

        if ($target->getDriverName() !== 'pgsql') {
            error(__('Set MomCRM up with a PostgreSQL database first (DB_CONNECTION=pgsql), then run this again.'));

            return self::FAILURE;
        }

        // Asked before MySQL is looked for: after the move it may be gone.
        if ($this->option('if-empty') && $this->holdsAnInstall($target)) {
            info(__('The PostgreSQL database already holds an install, so nothing was copied.'));

            return self::SUCCESS;
        }

        if (! extension_loaded('pdo_mysql')) {
            error(__('PHP needs the pdo_mysql extension to read the MySQL database.'));

            return self::FAILURE;
        }

        $source = $this->source();

        if ($source === null) {
            return self::FAILURE;
        }

        try {
            return $this->copy($source, $target, $migrator);
        } finally {
            DB::purge(self::SOURCE_CONNECTION);
        }
    }

    private function copy(Connection $source, Connection $target, Migrator $migrator): int
    {
        $migrations = $this->migrationsToMatch($source, $migrator);

        if ($migrations === null || ! $this->emptyTarget($target)) {
            return self::FAILURE;
        }

        info(__('Creating the tables.'));

        if ($this->call('migrate', ['--force' => true, '--realpath' => true, '--path' => $migrations]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        info(__('Copying the rows.'));

        try {
            $rows = CopyDatabase::run($source, $target, function (string $table, int $rows): void {
                $this->components->twoColumnDetail($table, (string) $rows);
            });
        } catch (Throwable $exception) {
            error(__('Could not copy the rows, so none were kept. :problem', ['problem' => $exception->getMessage()]));

            return self::FAILURE;
        }

        // Whatever this release adds since the MySQL database was last updated.
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        note(__('The MySQL database was not changed. Once MomCRM looks right, you can remove it.'));
        outro(__('Copied :rows rows in :tables tables.', ['rows' => array_sum($rows), 'tables' => count($rows)]));

        return self::SUCCESS;
    }

    /**
     * Connects to the MySQL database named by the argument, or asked for.
     */
    private function source(): ?Connection
    {
        $url = $this->argument('source');

        if (is_string($url) && preg_match('#^(mysql|mariadb)://#', $url) !== 1) {
            error(__('The database to copy has to be a MySQL one, such as mysql://username:password@host:3306/database.'));

            return null;
        }

        $settings = is_string($url) ? ['url' => $url] : [
            'host' => text(label: __('MySQL host'), default: '127.0.0.1', required: true),
            'port' => text(label: __('MySQL port'), default: '3306', required: true, validate: ['port' => ['integer', 'between:1,65535']]),
            'database' => text(label: __('MySQL database name'), default: 'momcrm', required: true),
            'username' => text(label: __('MySQL username'), default: 'root', required: true),
            'password' => password(label: __('MySQL password')),
        ];

        Config::set('database.connections.'.self::SOURCE_CONNECTION, [
            'driver' => 'mysql',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            // Rows are read as they are copied, not all loaded first.
            'options' => [Mysql::ATTR_USE_BUFFERED_QUERY => false],
            ...$settings,
        ]);

        $source = DB::connection(self::SOURCE_CONNECTION);

        try {
            $hasMomcrm = $source->getSchemaBuilder()->hasTable('migrations') && $source->getSchemaBuilder()->hasTable('users');
        } catch (Throwable $exception) {
            error(__('Could not connect to the MySQL database. :problem', ['problem' => $exception->getMessage()]));

            return null;
        }

        if (! $hasMomcrm) {
            error(__('That database has no MomCRM tables in it.'));

            return null;
        }

        return $source;
    }

    /**
     * The migration files for the migrations the MySQL database has run, so
     * PostgreSQL gets the same tables before the rows go in.
     *
     * @return ?list<string> Null when the MySQL database is from a newer MomCRM than this one.
     */
    private function migrationsToMatch(Connection $source, Migrator $migrator): ?array
    {
        $files = $migrator->getMigrationFiles([...$migrator->paths(), $this->laravel->databasePath('migrations')]);
        $paths = [];

        foreach ($source->table('migrations')->orderBy('id')->pluck('migration') as $migration) {
            if (! is_string($migration) || ! isset($files[$migration])) {
                error(__('The MySQL database has run ":migration", which this release of MomCRM does not have. Update MomCRM, then run this again.', ['migration' => is_string($migration) ? $migration : '']));

                return null;
            }

            $paths[] = $files[$migration];
        }

        return $paths;
    }

    /**
     * Whether the PostgreSQL database has MomCRM's tables with an account in
     * them: an install someone may be using.
     */
    private function holdsAnInstall(Connection $target): bool
    {
        $schema = $target->getSchemaBuilder();

        return $schema->hasTable('migrations') && $schema->hasTable('users') && $target->table('users')->exists();
    }

    /**
     * The copy goes into an empty database. MomCRM's own tables with no
     * account in them are what a copy that stopped leaves, and are emptied.
     * Anything else is only emptied when the person agrees, or `--replace`
     * says so.
     */
    private function emptyTarget(Connection $target): bool
    {
        $schema = $target->getSchemaBuilder();

        if ($schema->getTableListing($schema->getCurrentSchemaName()) === []) {
            return true;
        }

        $isLeftover = $schema->hasTable('migrations') && $schema->hasTable('users') && ! $this->holdsAnInstall($target);
        $name = $target->getDatabaseName();

        if (! $isLeftover && ! $this->option('replace') && ! ($this->input->isInteractive() && confirm(__('The PostgreSQL database ":name" already has tables. Delete everything in it and copy the MySQL database over it?', ['name' => $name]), default: false))) {
            error(__('The PostgreSQL database ":name" already has tables. Run this again with --replace to empty it first.', ['name' => $name]));

            return false;
        }

        return $this->call('db:wipe', ['--force' => true]) === self::SUCCESS;
    }
}
