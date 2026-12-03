<?php

declare(strict_types=1);

use App\Release\UpdateStatus;
use App\UpdateConnection\UpdateConnectionEloquentModel;

it('offers a newer release', function (): void {
    installedVersion('0.1.0');
    latestRelease('0.2.0');

    expect(UpdateStatus::present())
        ->installed->toBe('0.1.0')
        ->latest->toBe('0.2.0')
        ->latest_url->toBe('https://github.com/momcrm/momcrm/releases/tag/v0.2.0')
        ->is_update_available->toBeTrue()
        ->is_major_update->toBeFalse();
});

it('compares versions as numbers, not text', function (): void {
    installedVersion('0.9.0');
    latestRelease('0.10.0');

    expect(UpdateStatus::isUpdateAvailable())->toBeTrue();
});

it('marks a newer major version, which comes with steps to do by hand', function (): void {
    installedVersion('0.4.2');
    latestRelease('1.0.0');

    expect(UpdateStatus::present())
        ->is_update_available->toBeTrue()
        ->is_major_update->toBeTrue();
});

it('offers nothing when this is the newest release or newer', function (string $installed): void {
    installedVersion($installed);
    latestRelease('0.2.0');

    expect(UpdateStatus::isUpdateAvailable())->toBeFalse();
})->with(['the same release' => '0.2.0', 'a newer release' => '0.3.0']);

it('offers nothing when it does not know which release this is', function (): void {
    installedVersion(null);
    latestRelease('0.2.0');

    expect(UpdateStatus::isUpdateAvailable())->toBeFalse();
});

it('offers nothing before the first check', function (): void {
    installedVersion('0.1.0');

    expect(UpdateStatus::present())
        ->latest->toBeNull()
        ->checked_at->toBeNull()
        ->is_update_available->toBeFalse();
});

it('says how this copy was installed', function (?string $installedWith, string $expected): void {
    config()->set('app.installed_with', $installedWith);

    expect(UpdateStatus::installedWith())->toBe($expected);
})->with([
    'Railway' => ['railway', 'railway'],
    'the Docker image' => ['docker', 'docker'],
    'a git checkout' => ['git', 'git'],
    'anything else' => ['kubernetes', 'git'],
]);

it('says how this copy can update in one click, without giving away a token', function (): void {
    UpdateConnectionEloquentModel::factory()->create();

    $oneClick = UpdateStatus::present()['one_click'];

    expect($oneClick['railway'])->toMatchArray(['method' => 'railway', 'settings' => ['project' => 'momcrm', 'environment' => 'production']])
        ->and(json_encode($oneClick))->not->toContain('railway-token')
        ->and($oneClick['coolify'])->toBeNull()
        ->and($oneClick['git'])->toBe(['is_available' => false, 'unavailable_because' => 'Only a live install (APP_ENV=production) updates itself, so a development copy is never changed.']);
});
