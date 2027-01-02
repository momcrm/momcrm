<?php

declare(strict_types=1);

use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('asks the person, showing where the app is and which of their teams it can work in', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = TeamEloquentModel::query()->findOrFail($user->current_team_id);
    $team->update(['allows_ai_apps' => true]);
    $other = TeamEloquentModel::factory()->create(['owner_id' => $user->id, 'name' => 'No robots']);
    $app = aiAppAsksToConnect();

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->get(route('passport.authorizations.authorize', $app['query']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/connect-ai-app')
            ->where('appName', 'Claude')
            ->where('returnsTo', ['address' => 'claude.ai', 'is_this_computer' => false])
            ->where('email', $user->email)
            ->where('selectedTeamId', $team->id)
            ->where('canWrite', false)
            ->has('teams', 2)
            ->where('teams', fn ($teams): bool => collect($teams)->firstWhere('id', $other->id)['allows_ai_apps'] === false));
});

it('offers no team while none of theirs allows AI apps', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->get(route('passport.authorizations.authorize', aiAppAsksToConnect()['query']))
        ->assertInertia(fn (Assert $page) => $page->where('selectedTeamId', null));
});

it('says when the app is on their own computer', function (string $redirectUri, string $address): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->get(route('passport.authorizations.authorize', aiAppAsksToConnect('Editor', $redirectUri)['query']))
        ->assertInertia(fn (Assert $page) => $page->where('returnsTo', ['address' => $address, 'is_this_computer' => true]));
})->with([
    'a local port' => ['http://localhost:33418/callback', 'localhost'],
    'an address only an app opens' => ['cursor://anysphere.cursor-mcp/oauth/callback', 'cursor://anysphere.cursor-mcp'],
]);

it('asks again when the app was let in before, as they left it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->findOrFail($user->current_team_id)->update(['allows_ai_apps' => true]);
    $connected = connectAiApp($user, ['can_write' => '1']);

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->get(route('passport.authorizations.authorize', [...aiAppAsksToConnect()['query'], 'client_id' => $connected['client_id']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/connect-ai-app')->where('canWrite', true));
});

it('asks nobody who is signed out or has not confirmed it is them', function (): void {
    $url = route('passport.authorizations.authorize', aiAppAsksToConnect()['query']);

    get($url)->assertRedirect(route('login'));

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get($url)
        ->assertRedirect(route('password.confirm'));
});

it('refuses an app that sends people somewhere it did not register', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->withSession(confirmedIdentity())
        ->get(route('passport.authorizations.authorize', [...aiAppAsksToConnect()['query'], 'redirect_uri' => 'https://elsewhere.test/callback']))
        ->assertUnauthorized();
});
