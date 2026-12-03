<?php

declare(strict_types=1);

namespace App\Release\Actions;

use App\Release\InstalledVersion;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Asks GitHub for MomCRM's newest release and keeps it, so the Environment
 * page can say when this copy is behind. The request is a plain GET to
 * GitHub's public API: it sends nothing about this installation. Drafts and
 * pre-releases are never "latest" there, so they are never offered.
 */
final readonly class CheckForUpdates
{
    public const string CACHE_KEY = 'release:latest';

    /**
     * False when GitHub can't be reached or doesn't answer with a release.
     * What an earlier check found is kept then.
     */
    public static function run(): bool
    {
        $repository = self::repository();

        try {
            $response = Http::acceptJson()
                ->withUserAgent('MomCRM')
                ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
                ->timeout(10)
                ->get("https://api.github.com/repos/{$repository}/releases/latest");
        } catch (ConnectionException $exception) {
            Log::warning('Could not check for MomCRM updates', ['error' => $exception->getMessage()]);

            return false;
        }

        $tag = $response->json('tag_name');
        $url = $response->json('html_url');

        if ($response->failed() || ! is_string($tag) || ! is_string($url)
            || preg_match('/^v?('.InstalledVersion::VERSION_PATTERN.')$/', $tag, $matches) !== 1) {
            Log::warning('Could not check for MomCRM updates', ['status' => $response->status()]);

            return false;
        }

        Cache::forever(self::CACHE_KEY, [
            'version' => $matches[1],
            'url' => $url,
            'checked_at' => CarbonImmutable::now()->toIso8601String(),
        ]);

        return true;
    }

    /**
     * Turned off with MOMCRM_CHECK_FOR_UPDATES=false, for installations that
     * must not contact GitHub.
     */
    public static function isEnabled(): bool
    {
        return config('app.check_for_updates') === true;
    }

    /**
     * What the last successful check found.
     *
     * @return array{version: string, url: string, checked_at: string}|null
     */
    public static function latest(): ?array
    {
        $latest = Cache::get(self::CACHE_KEY);

        return is_array($latest) && is_string($latest['version'] ?? null) && is_string($latest['url'] ?? null) && is_string($latest['checked_at'] ?? null)
            ? ['version' => $latest['version'], 'url' => $latest['url'], 'checked_at' => $latest['checked_at']]
            : null;
    }

    public static function repository(): string
    {
        $repository = config('app.releases_repository');

        return is_string($repository) && $repository !== '' ? $repository : 'momcrm/momcrm';
    }
}
