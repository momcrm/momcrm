<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Release\Hosts\Railway;
use App\Release\UpdateMethodEnum;
use App\Release\UpdateProgress;
use App\UpdateConnection\UpdateConnectionEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

use function Pest\Laravel\actingAs;

it('updates on Railway with the token it was given', function (): void {
    installedVersion('0.3.0');
    Http::preventStrayRequests();
    latestRelease('0.4.0');
    UpdateConnectionEloquentModel::factory()->create();
    Http::fake([Railway::API => Http::sequence()
        ->push(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0']))
        ->push(['data' => ['serviceInstanceUpdate' => true]])
        ->push(['data' => ['serviceInstanceDeployV2' => 'deployment-1']])]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.start'), ['method' => 'railway'])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Railway is deploying MomCRM 0.4.0 to MomCRM. It restarts in a few minutes.']);

    expect(UpdateProgress::present('0.3.0'))
        ->method->toBe('railway')
        ->version->toBe('0.4.0')
        ->status->toBe('running');
});

it('refuses to start', function (Closure $arrange, string $method, string $message): void {
    installedVersion('0.3.0');
    Http::preventStrayRequests();
    $arrange();
    Process::fake();

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.start'), ['method' => $method])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => $message]);

    Process::assertNothingRan();
})->with([
    'when up to date' => [fn () => latestRelease('0.3.0'), 'git', 'MomCRM is up to date.'],
    'a new major version' => [fn () => latestRelease('1.0.0'), 'git', '1.0.0 is a new major version. Follow its changelog to update by hand.'],
    'without a Railway token' => [fn () => latestRelease('0.4.0'), 'railway', 'Give MomCRM a Railway token first.'],
    'a development copy from git' => [fn () => latestRelease('0.4.0'), 'git', 'Only a live install (APP_ENV=production) updates itself, so a development copy is never changed.'],
    'while an update is under way' => [function (): void {
        latestRelease('0.4.0');
        UpdateProgress::start(UpdateMethodEnum::Railway, '0.4.0');
    }, 'railway', 'An update is already under way.'],
]);

it('refuses a way of updating it does not know', function (): void {
    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.start'), ['method' => 'kubernetes'])
        ->assertSessionHasErrors(['method' => 'The selected method is invalid.']);
});

it('forbids anyone who is not a platform admin', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('environment.update.start'), ['method' => 'railway'])
        ->assertForbidden();
});

it('records who started the update and between which versions', function (): void {
    installedVersion('0.3.0');
    Http::preventStrayRequests();
    latestRelease('0.4.0');
    UpdateConnectionEloquentModel::factory()->create();
    Http::fake([Railway::API => Http::sequence()
        ->push(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0']))
        ->push(['data' => ['serviceInstanceUpdate' => true]])
        ->push(['data' => ['serviceInstanceDeployV2' => 'deployment-1']])]);
    $admin = UserEloquentModel::factory()->platformAdmin()->create();

    actingAs($admin)->post(route('environment.update.start'), ['method' => 'railway']);

    $activity = ActivityEloquentModel::query()->where('type', 'update_started')->sole();

    expect($activity->user_id)->toBe($admin->id)
        ->and($activity->details)->toEqual(['from' => '0.3.0', 'to' => '0.4.0', 'method' => 'railway']);
});

it('records nothing for an update that did not start', function (): void {
    installedVersion('0.3.0');
    Http::preventStrayRequests();
    latestRelease('0.3.0');

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.start'), ['method' => 'git']);

    expect(ActivityEloquentModel::query()->where('type', 'update_started')->exists())->toBeFalse();
});
