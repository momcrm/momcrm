<?php

declare(strict_types=1);

use App\Environment\EnvironmentVariables;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    temporaryEnvironmentFile("APP_KEY=base64:secret\nMAIL_HOST=smtp.example.com\nMAIL_PASSWORD=hunter2\nMAIL_FROM_NAME=\n");
});

it('lists the variables in file order with secrets and the app key masked', function (): void {
    $admin = UserEloquentModel::factory()->platformAdmin()->withPersonalTeam()->create();
    EnvironmentVariables::markChanged();

    actingAs($admin)
        ->get(route('environment.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/environment')
            ->where('canManageEnvironment', true)
            ->where('variables', [
                ['key' => 'APP_KEY', 'value' => null, 'is_secret' => true, 'is_locked' => true, 'is_empty' => false],
                ['key' => 'MAIL_HOST', 'value' => 'smtp.example.com', 'is_secret' => false, 'is_locked' => false, 'is_empty' => false],
                ['key' => 'MAIL_PASSWORD', 'value' => null, 'is_secret' => true, 'is_locked' => false, 'is_empty' => false],
                ['key' => 'MAIL_FROM_NAME', 'value' => '', 'is_secret' => false, 'is_locked' => false, 'is_empty' => true],
            ])
            ->where('meta.config_cached', false)
            ->where('meta.has_pending_changes', true),
        );
});

it('forbids everyone but platform admins, team owners included', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)->get(route('environment.edit'))->assertForbidden();
    actingAs($owner)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('canManageEnvironment', false));
});

it('says which release this is and that a newer one is out', function (): void {
    installedVersion('0.1.0');
    latestRelease('0.2.0');
    config()->set('app.installed_with', 'docker');

    actingAs(UserEloquentModel::factory()->platformAdmin()->withPersonalTeam()->create())
        ->get(route('environment.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isUpdateAvailable', true)
            ->where('release.installed', '0.1.0')
            ->where('release.latest', '0.2.0')
            ->where('release.latest_url', 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0')
            ->where('release.releases_url', 'https://github.com/momcrm/momcrm/releases')
            ->where('release.checks_enabled', true)
            ->where('release.is_update_available', true)
            ->where('release.is_major_update', false)
            ->where('release.installed_with', 'docker'),
        );
});

it('tells only platform admins that an update is out', function (): void {
    installedVersion('0.1.0');
    latestRelease('0.2.0');

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('isUpdateAvailable', false));
});
