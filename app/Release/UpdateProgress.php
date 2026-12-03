<?php

declare(strict_types=1);

namespace App\Release;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * An update that was started from the Environment page, so the page can say
 * it is under way, which step a git update is on, or why it failed. It is
 * over once this copy is the release it was updating to: Railway and Coolify
 * never call back, so that is the only sign they finished.
 */
final class UpdateProgress
{
    public const string CACHE_KEY = 'release:update';

    /**
     * After this long the page says to look at the host, whose deploy may have
     * failed without MomCRM hearing of it.
     */
    private const int SLOW_AFTER_MINUTES = 30;

    public static function start(UpdateMethodEnum $method, string $version): void
    {
        Cache::forever(self::CACHE_KEY, [
            'method' => $method->value,
            'version' => $version,
            'status' => 'running',
            'step' => null,
            'message' => null,
            'output' => null,
            'started_at' => CarbonImmutable::now()->toIso8601String(),
        ]);
    }

    /**
     * Which step a git update is on, such as "Building the front end".
     */
    public static function step(string $step): void
    {
        self::change(['step' => $step]);
    }

    /**
     * Stops the update with what went wrong and the end of the failed step's
     * output.
     */
    public static function fail(string $message, ?string $output = null): void
    {
        self::change([
            'status' => 'failed',
            'message' => $message,
            'output' => $output === null ? null : mb_substr(mb_trim($output), -4000),
        ]);
    }

    public static function clear(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function isRunning(?string $installed): bool
    {
        $update = self::present($installed);

        return $update !== null && $update['status'] === 'running' && ! $update['is_slow'];
    }

    /**
     * The update the page shows, or null when there is none or this copy is
     * already the release it was updating to.
     *
     * @return array{method: string, version: string, status: string, step: ?string, message: ?string, output: ?string, started_at: string, is_slow: bool}|null
     */
    public static function present(?string $installed): ?array
    {
        $update = Cache::get(self::CACHE_KEY);

        if (! is_array($update) || ! is_string($update['version'] ?? null) || ! is_string($update['method'] ?? null)
            || ! is_string($update['status'] ?? null) || ! is_string($update['started_at'] ?? null)) {
            return null;
        }

        if ($installed !== null && version_compare($installed, $update['version'], '>=')) {
            return null;
        }

        $startedAt = CarbonImmutable::parse($update['started_at']);

        return [
            'method' => $update['method'],
            'version' => $update['version'],
            'status' => $update['status'],
            'step' => is_string($update['step'] ?? null) ? $update['step'] : null,
            'message' => is_string($update['message'] ?? null) ? $update['message'] : null,
            'output' => is_string($update['output'] ?? null) ? $update['output'] : null,
            'started_at' => $update['started_at'],
            'is_slow' => $update['status'] === 'running' && $startedAt->addMinutes(self::SLOW_AFTER_MINUTES)->isPast(),
        ];
    }

    /**
     * @param  array<string, ?string>  $changes
     */
    private static function change(array $changes): void
    {
        $update = Cache::get(self::CACHE_KEY);

        if (is_array($update)) {
            Cache::forever(self::CACHE_KEY, [...$update, ...$changes]);
        }
    }
}
