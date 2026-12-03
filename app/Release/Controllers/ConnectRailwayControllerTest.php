<?php

declare(strict_types=1);

use App\Release\Hosts\Railway;
use App\Release\UpdateMethodEnum;
use App\Release\UpdateProgress;
use App\UpdateConnection\Actions\FindUpdateConnection;
use App\UpdateConnection\UpdateConnectionEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;

it('keeps the token, encrypted, and updates straight away', function (): void {
    installedVersion('0.3.0');
    Http::preventStrayRequests();
    latestRelease('0.4.0');
    Http::fake([Railway::API => Http::sequence()
        ->push(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0']))
        ->push(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0']))
        ->push(['data' => ['serviceInstanceUpdate' => true]])
        ->push(['data' => ['serviceInstanceDeployV2' => 'deployment-1']])]);
    $admin = UserEloquentModel::factory()->platformAdmin()->create();

    actingAs($admin)
        ->post(route('environment.update.railway'), ['token' => ' project-token ', 'update' => true])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Railway is deploying MomCRM 0.4.0 to MomCRM. It restarts in a few minutes.']);

    $connection = FindUpdateConnection::forMethod(UpdateMethodEnum::Railway);
    expect($connection?->token())->toBe('project-token')
        ->and($connection?->getSettings()->toArray())->toEqual(['project' => 'momcrm', 'environment' => 'production'])
        ->and($connection?->getConnectedById()->toString())->toBe($admin->id)
        ->and(DB::table('update_connections')->value('credentials'))->not->toContain('project-token')
        ->and(UpdateProgress::present('0.3.0'))->not->toBeNull();
});

it('replaces the token it had', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::response(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0']))]);
    UpdateConnectionEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.railway'), ['token' => 'new-token'])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MomCRM can now update itself on Railway.']);

    assertDatabaseCount('update_connections', 1);
    expect(FindUpdateConnection::forMethod(UpdateMethodEnum::Railway)?->token())->toBe('new-token');
});

it('keeps nothing when Railway refuses the token', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::response(['errors' => [['message' => 'Not Authorized']], 'data' => null])]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.railway'), ['token' => 'wrong'])
        ->assertSessionHasErrors(['token' => "Railway didn't accept this token. Use a project token, made in the project's Settings → Tokens."]);

    assertDatabaseCount('update_connections', 0);
});

it('needs a token', function (): void {
    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.railway'), [])
        ->assertSessionHasErrors(['token' => 'The token field is required.']);
});

it('forbids anyone who is not a platform admin', function (): void {
    Http::preventStrayRequests();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('environment.update.railway'), ['token' => 'project-token'])
        ->assertForbidden();

    assertDatabaseCount('update_connections', 0);
});
