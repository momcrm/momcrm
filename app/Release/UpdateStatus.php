<?php

declare(strict_types=1);

namespace App\Release;

use App\Release\Actions\CheckForUpdates;
use App\Release\Hosts\GitCheckout;
use App\UpdateConnection\Actions\FindUpdateConnection;

/**
 * Whether this copy of MomCRM is behind the newest release, as the
 * Environment page shows it. A newer major version comes with steps to do by
 * hand (see CHANGELOG.md), so it is told apart from the others.
 */
final class UpdateStatus
{
    /**
     * @return array{installed: ?string, latest: ?string, latest_url: ?string, releases_url: string, checked_at: ?string, checks_enabled: bool, is_update_available: bool, is_major_update: bool, installed_with: string, one_click: array{railway: ?array{method: string, settings: array<string, mixed>, connected_at: ?string}, coolify: ?array{method: string, settings: array<string, mixed>, connected_at: ?string}, git: array{is_available: bool, unavailable_because: ?string}}, update: ?array{method: string, version: string, status: string, step: ?string, message: ?string, output: ?string, started_at: string, is_slow: bool}}
     */
    public static function present(): array
    {
        $installed = app(InstalledVersion::class)->version();
        $latest = CheckForUpdates::latest();
        $gitUnavailableBecause = GitCheckout::unavailableBecause();

        return [
            'installed' => $installed,
            'latest' => $latest['version'] ?? null,
            'latest_url' => $latest['url'] ?? null,
            'releases_url' => 'https://github.com/'.CheckForUpdates::repository().'/releases',
            'checked_at' => $latest['checked_at'] ?? null,
            'checks_enabled' => CheckForUpdates::isEnabled(),
            'is_update_available' => self::isUpdateAvailable(),
            'is_major_update' => self::isMajorUpdate(),
            'installed_with' => self::installedWith(),
            'one_click' => [
                'railway' => FindUpdateConnection::forMethod(UpdateMethodEnum::Railway)?->present(),
                'coolify' => FindUpdateConnection::forMethod(UpdateMethodEnum::Coolify)?->present(),
                'git' => ['is_available' => $gitUnavailableBecause === null, 'unavailable_because' => $gitUnavailableBecause],
            ],
            'update' => UpdateProgress::present($installed),
        ];
    }

    public static function isUpdateAvailable(): bool
    {
        return self::availableVersion() !== null;
    }

    /**
     * The newer release this copy could be updated to, or null when it is up
     * to date or nobody has checked yet.
     */
    public static function availableVersion(): ?string
    {
        $latest = CheckForUpdates::latest()['version'] ?? null;

        return self::isNewer($latest, app(InstalledVersion::class)->version()) ? $latest : null;
    }

    /**
     * Whether the newer release is a new major version, which comes with steps
     * to do by hand.
     */
    public static function isMajorUpdate(): bool
    {
        $installed = app(InstalledVersion::class)->version();
        $latest = CheckForUpdates::latest()['version'] ?? null;

        return $installed !== null && $latest !== null && self::isNewer($latest, $installed)
            && self::major($latest) > self::major($installed);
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
