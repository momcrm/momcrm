<?php

declare(strict_types=1);

namespace App\Environment\Controllers;

use App\Environment\EnvironmentFile;
use App\Environment\EnvironmentStore;
use App\Environment\EnvironmentVariables;
use App\Environment\Exceptions\CouldNotReachHost;
use App\Environment\HostEnvironment;
use App\Release\UpdateStatus;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The installation's variables, one row each, for platform admins: the
 * `.env` in file order, or the host's when there is no file and MomCRM is
 * connected to one. Secrets are listed without their values. When the host
 * can't be reached, the page says why instead of listing nothing. The page
 * also says which MomCRM release this is and whether a newer one is out.
 */
final class ShowEnvironmentController
{
    public function __invoke(EnvironmentStore $store): Response
    {
        Gate::authorize('manage', EnvironmentVariables::class);

        $file = app(EnvironmentFile::class);

        try {
            $variables = array_map(
                fn (array $variable): array => EnvironmentVariables::present($variable['key'], $variable['value']),
                $store->variables(),
            );
            $error = null;
        } catch (CouldNotReachHost $exception) {
            $variables = [];
            $error = $exception->getMessage();
        }

        return Inertia::render('settings/environment', [
            'variables' => $variables,
            'source' => [
                ...$store->source(),
                'error' => $error,
                'file_exists' => $file->exists(),
                'connectable' => HostEnvironment::connectable(),
            ],
            'meta' => [
                'config_cached' => app()->configurationIsCached(),
                'modified_at' => $file->modifiedAt()?->toIso8601String(),
                'changed_at' => EnvironmentVariables::changedAt()?->toIso8601String(),
                'applied_at' => EnvironmentVariables::appliedAt()?->toIso8601String(),
                'has_pending_changes' => EnvironmentVariables::hasPendingChanges(),
            ],
            'release' => UpdateStatus::present(),
        ]);
    }
}
