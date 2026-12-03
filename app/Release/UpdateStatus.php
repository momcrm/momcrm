<?php

declare(strict_types=1);

namespace App\Release;

use App\Release\Actions\CheckForUpdates;

/**
 * Whether this copy of MomCRM is behind the newest release, as the
 * Environment page shows it. A newer major version comes with steps to do by
 * hand (see CHANGELOG.md), so it is told apart from the others.
 */
final class UpdateStatus
{
    /**
     * @return array{installed: ?string, latest: ?string, latest_url: ?string, releases_url: string, checked_at: ?string, checks_enabled: bool, is_update_available: bool, is_major_update: bool, installed_with: string}
     */
    public static function present(): array
    {
        $installed = app(InstalledVersion::class)->version();
        $latest = CheckForUpdates::latest();
        $isUpdateAvailable = self::isNewer($latest['version'] ?? null, $installed);

        return [
            'installed' => $installed,
            'latest' => $latest['version'] ?? null,
            'latest_url' => $latest['url'] ?? null,
            'releases_url' => 'https://github.com/'.CheckForUpdates::repository().'/releases',
            'checked_at' => $latest['checked_at'] ?? null,
            'checks_enabled' => CheckForUpdates::isEnabled(),
            'is_update_available' => $isUpdateAvailable,
            'is_major_update' => $isUpdateAvailable && $installed !== null && $latest !== null
                && self::major($latest['version']) > self::major($installed),
            'installed_with' => self::installedWith(),
        ];
    }

    public static function isUpdateAvailable(): bool
    {
        return self::isNewer(CheckForUpdates::latest()['version'] ?? null, app(InstalledVersion::class)->version());
    }

    /**
     * How this copy was installed, so the update steps start with the right
     * ones: `railway`, `docker` (the published image) or `git`.
     */
    public static function installedWith(): string
    {
        $installedWith = config('app.installed_with');

        return in_array($installedWith, ['railway', 'docker'], true) ? $installedWith : 'git';
    }

    private static function isNewer(?string $latest, ?string $installed): bool
    {
        return $latest !== null && $installed !== null && version_compare($latest, $installed, '>');
    }

    private static function major(string $version): int
    {
        return (int) explode('.', $version)[0];
    }
}
