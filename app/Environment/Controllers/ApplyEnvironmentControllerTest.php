<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Environment\EnvironmentVariables;
use App\UpdateConnection\UpdateConnectionEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    withSession(confirmedIdentity());
});

it('restarts the queue workers and clears the pending changes', function (): void {
    EnvironmentVariables::markChanged();
    $this->travel(1)->seconds();

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.apply'))
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Web requests already read the environment file. Queue workers restart after their current job.']);

    expect(Cache::get('illuminate:queue:restart'))->not->toBeNull()
        ->and(EnvironmentVariables::hasPendingChanges())->toBeFalse();
});

it('forbids anyone who is not a platform admin', function (): void {
    EnvironmentVariables::markChanged();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('environment.apply'))
        ->assertForbidden();

    expect(EnvironmentVariables::hasPendingChanges())->toBeTrue();
});

it('redeploys MomCRM on the connected host when there is no .env', function (): void {
    unlink(temporaryEnvironmentFile('')->path);
    UpdateConnectionEloquentModel::factory()->coolify()->create();
    EnvironmentVariables::markChanged();
    $this->travel(1)->seconds();
    Http::preventStrayRequests();
    Http::fake(['https://coolify.example.com/api/v1/deploy?uuid=app-uuid&force=false' => Http::response(['deployments' => []])]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.apply'))
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Coolify is redeploying MomCRM with the new values. It restarts in a few minutes.']);

    expect(EnvironmentVariables::hasPendingChanges())->toBeFalse();
});

it('records who applied the environment', function (): void {
    $admin = UserEloquentModel::factory()->platformAdmin()->create();

    actingAs($admin)->post(route('environment.apply'))->assertRedirectToRoute('environment.edit');

    expect(ActivityEloquentModel::query()->where('type', 'environment_applied')->sole()->user_id)->toBe($admin->id);
});
