<?php

declare(strict_types=1);

use App\Release\Actions\CheckForUpdates;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('keeps the newest release GitHub names, without its v', function (): void {
    $this->freezeTime();
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::response([
        'tag_name' => 'v0.2.0',
        'html_url' => 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0',
    ])]);

    expect(CheckForUpdates::run())->toBeTrue()
        ->and(CheckForUpdates::latest())->toBe([
            'version' => '0.2.0',
            'url' => 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0',
            'checked_at' => now()->toIso8601String(),
        ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === LATEST_RELEASE_URL
        && $request->hasHeader('User-Agent', 'MomCRM'));
});

it('keeps what an earlier check found when GitHub fails', function (): void {
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::sequence()
        ->push(['tag_name' => 'v0.2.0', 'html_url' => 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0'])
        ->push(['message' => 'API rate limit exceeded'], 403)]);
    CheckForUpdates::run();

    expect(CheckForUpdates::run())->toBeFalse()
        ->and(CheckForUpdates::latest()['version'] ?? null)->toBe('0.2.0');
});

it('keeps what an earlier check found when GitHub cannot be reached', function (): void {
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::sequence()
        ->push(['tag_name' => 'v0.2.0', 'html_url' => 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0'])
        ->pushFailedConnection()]);
    CheckForUpdates::run();

    expect(CheckForUpdates::run())->toBeFalse()
        ->and(CheckForUpdates::latest()['version'] ?? null)->toBe('0.2.0');
});

it('ignores a release whose tag is not a version', function (): void {
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::response([
        'tag_name' => 'nightly',
        'html_url' => 'https://github.com/momcrm/momcrm/releases/tag/nightly',
    ])]);

    expect(CheckForUpdates::run())->toBeFalse()
        ->and(CheckForUpdates::latest())->toBeNull();
});
