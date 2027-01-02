<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\AiConnection\AiConnectionEloquentModel;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;
use Laravel\Passport\Token;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\post;

function aiAppsOwner(): UserEloquentModel
{
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->findOrFail($user->current_team_id)->update(['allows_ai_apps' => true]);

    return $user;
}

it('lets the app in, to the team they chose', function (): void {
    $user = aiAppsOwner();
    $team = TeamEloquentModel::factory()->create(['owner_id' => $user->id, 'name' => 'Second team']);
    $team->update(['allows_ai_apps' => true]);

    $connected = connectAiApp($user, ['team_id' => $team->id, 'can_write' => '1']);

    $connection = AiConnectionEloquentModel::query()->sole();

    expect($connection->user_id)->toBe($user->id)
        ->and($connection->team_id)->toBe($team->id)
        ->and($connection->client_id)->toBe($connected['client_id'])
        ->and($connection->name)->toBe('Claude')
        ->and($connection->can_write)->toBeTrue()
        ->and(ActivityEloquentModel::query()->where('type', 'ai_app_connected')->sole()->user_id)->toBe($user->id);

    callAiTool($connected['access_token'], 'get_workspace')
        ->assertOk()
        ->assertJsonPath('result.structuredContent.team.name', 'Second team');
});

it('only looks things up unless they let it make changes', function (): void {
    connectAiApp(aiAppsOwner());

    expect(AiConnectionEloquentModel::query()->sole()->can_write)->toBeFalse();
});

it('lets the app in for an hour, and again with its refresh token, which ends the first hour', function (): void {
    $connected = connectAiApp(aiAppsOwner());

    expect(Token::query()->sole()->expires_at?->diffInMinutes(now()->addHour(), absolute: true))->toBeLessThan(1);

    $renewed = post(route('passport.token'), [
        'grant_type' => 'refresh_token',
        'client_id' => $connected['client_id'],
        'refresh_token' => $connected['refresh_token'],
    ])->assertOk()->json('access_token');

    callAiTool($renewed, 'get_workspace')->assertOk();
    callAiTool($connected['access_token'], 'get_workspace')->assertUnauthorized();
});

it('refuses a team that does not allow AI apps, or is not theirs', function (Closure $team): void {
    $user = aiAppsOwner();
    $app = aiAppAsksToConnect();
    $authorize = route('passport.authorizations.authorize', $app['query']);

    actingAs($user)->withSession(confirmedIdentity())->get($authorize);

    post(route('passport.authorizations.approve'), ['auth_token' => session('authToken'), 'team_id' => $team($user)])
        ->assertSessionHasErrors(['team_id' => 'Choose one of your teams that allows AI apps.']);

    expect(AiConnectionEloquentModel::query()->count())->toBe(0);
})->with([
    'a team of theirs with AI apps off' => fn (UserEloquentModel $user): string => TeamEloquentModel::factory()->create(['owner_id' => $user->id])->id,
    "someone else's team" => function (): string {
        $team = TeamEloquentModel::factory()->create();
        $team->update(['allows_ai_apps' => true]);

        return $team->id;
    },
]);

it('leaves no connection behind when the answer is not to the question that was asked', function (): void {
    $user = aiAppsOwner();

    actingAs($user)->withSession(confirmedIdentity())->get(route('passport.authorizations.authorize', aiAppAsksToConnect()['query']));

    post(route('passport.authorizations.approve'), ['auth_token' => 'made-up', 'team_id' => $user->current_team_id])->assertForbidden();

    expect(AiConnectionEloquentModel::query()->count())->toBe(0)
        ->and(Token::query()->count())->toBe(0);
});

it('needs them to have confirmed it is them', function (): void {
    $user = aiAppsOwner();

    actingAs($user)
        ->post(route('passport.authorizations.approve'), ['auth_token' => 'x', 'team_id' => $user->current_team_id])
        ->assertRedirect(route('password.confirm'));
});

it('tells the app no when they cancel', function (): void {
    $user = aiAppsOwner();

    actingAs($user)->withSession(confirmedIdentity())->get(route('passport.authorizations.authorize', aiAppAsksToConnect()['query']));

    $location = (string) delete(route('passport.authorizations.deny'), ['auth_token' => session('authToken')])
        ->assertRedirect()
        ->headers->get('Location');

    expect($location)->toStartWith('https://claude.ai/api/mcp/auth_callback?')->toContain('error=access_denied')
        ->and(AiConnectionEloquentModel::query()->count())->toBe(0);
});
