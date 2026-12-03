<?php

declare(strict_types=1);

namespace App\Release\Hosts;

use App\Release\UpdateStatus;
use Illuminate\Support\Facades\Process;

use function Illuminate\Support\php_binary;

/**
 * Updates a copy of MomCRM that runs from a git checkout, in its own folder:
 * the steps the Environment page used to list, run by `momcrm:update`. That
 * command is started in the background, so it outlives the request that
 * started it and the queue workers it restarts at the end.
 */
final readonly class GitCheckout
{
    /**
     * Why this copy can't update itself, or null when it can. A development
     * copy never does: `composer install --no-dev` would take its tools away.
     */
    public static function unavailableBecause(): ?string
    {
        $folder = base_path();

        if (UpdateStatus::installedWith() !== 'git') {
            return __("This copy doesn't run from a git checkout.");
        }

        if (! app()->isProduction()) {
            return __('Only a live install (APP_ENV=production) updates itself, so a development copy is never changed.');
        }

        if (! file_exists("{$folder}/.git")) {
            return __('The folder MomCRM runs from is not a git checkout.');
        }

        if (! is_writable($folder) || ! is_writable("{$folder}/.git")) {
            return __("The web server can't write to the folder MomCRM runs from, so it can't update it.");
        }

        return null;
    }

    /**
     * The update's steps, in order: what the page says each one is doing, and
     * the command. Checking for changes of the folder's own comes first, so a
     * customised copy is never overwritten.
     *
     * @return list<array{label: string, command: list<string>, failure?: string}>
     */
    public static function steps(string $version): array
    {
        return [
            ['label' => __('Fetching releases'), 'command' => ['git', 'fetch', '--tags', '--force']],
            [
                'label' => __('Checking for changes of its own'),
                'command' => ['git', 'diff', '--quiet', 'HEAD'],
                'failure' => __('The folder has changes of its own, which updating would overwrite. Commit or undo them, then update again.'),
            ],
            ['label' => __('Switching to :version', ['version' => $version]), 'command' => ['git', 'checkout', '--quiet', "v{$version}"]],
            ['label' => __('Installing PHP packages'), 'command' => ['composer', 'install', '--no-dev', '--no-interaction', '--optimize-autoloader']],
            ['label' => __('Installing front-end packages'), 'command' => ['npm', 'ci']],
            ['label' => __('Building the front end'), 'command' => ['npm', 'run', 'build']],
            ['label' => __('Updating the database'), 'command' => [php_binary(), 'artisan', 'momcrm:install', '--no-interaction', '--skip-assets']],
            ['label' => __('Restarting the queue workers'), 'command' => [php_binary(), 'artisan', 'queue:restart']],
        ];
    }

    /**
     * Starts `momcrm:update` in the background and returns straight away. Its
     * output goes to storage/logs/update.log.
     */
    public static function start(string $version): void
    {
        $command = implode(' ', array_map(escapeshellarg(...), [php_binary(), base_path('artisan'), 'momcrm:update', $version]));
        $log = escapeshellarg(storage_path('logs/update.log'));

        Process::path(base_path())->run("nohup {$command} > {$log} 2>&1 &");
    }
}
