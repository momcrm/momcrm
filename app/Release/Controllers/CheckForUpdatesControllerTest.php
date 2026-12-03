<?php

declare(strict_types=1);

use App\Release\Actions\CheckForUpdates;
use App\User\UserEloquentModel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;

it('checks GitHub and says a newer release is out', function (): void {
    installedVersion('0.1.0');
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::response([
        'tag_name' => 'v0.2.0',
        'html_url' => 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0',
    ])]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.check-for-updates'))
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MomCRM 0.2.0 is available.']);

    expect(CheckForUpdates::latest()['version'] ?? null)->toBe('0.2.0');
});

it('says when this is the newest release', function (): void {
    installedVersion('0.2.0');
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::response([
        'tag_name' => 'v0.2.0',
        'html_url' => 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0',
    ])]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.check-for-updates'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MomCRM is up to date.']);
});

it('says when GitHub cannot be reached', function (): void {
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::response([], 500)]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.check-for-updates'))
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => "Couldn't reach GitHub to check for updates. Try again later."]);
});

it('does not contact GitHub when update checks are turned off', function (): void {
    config()->set('app.check_for_updates', false);
    Http::fake([LATEST_RELEASE_URL => Http::response([], 500)]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.check-for-updates'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Update checks are turned off with MOMCRM_CHECK_FOR_UPDATES.']);

    Http::assertNotSent(fn (Request $request): bool => $request->url() === LATEST_RELEASE_URL);
});

it('forbids anyone who is not a platform admin', function (): void {
    Http::fake([LATEST_RELEASE_URL => Http::response([], 500)]);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('environment.check-for-updates'))
        ->assertForbidden();

    Http::assertNotSent(fn (Request $request): bool => $request->url() === LATEST_RELEASE_URL);
});
