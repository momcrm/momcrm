<?php

declare(strict_types=1);

use App\AiConnection\AiConnectionEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\TeamUser\TeamUserEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Someone who belongs to a team that allows AI apps and has an app connected
 * to it.
 *
 * @return array{user: UserEloquentModel, team: TeamEloquentModel, token: string}
 */
function memberWithAiApp(): array
{
    $team = TeamEloquentModel::factory()->create();
    $team->update(['allows_ai_apps' => true]);
    $user = UserEloquentModel::factory()->create(['current_team_id' => $team->id]);
    CreateTeamUser::fromIds(teamId: $team->id, userId: $user->id);

    return ['user' => $user, 'team' => $team, 'token' => connectAiApp($user)['access_token']];
}

it('works in the team the app was connected to, whichever one they have open', function (): void {
    ['user' => $user, 'team' => $team, 'token' => $token] = memberWithAiApp();
    $open = TeamEloquentModel::factory()->create(['owner_id' => $user->id]);
    $user->update(['current_team_id' => $open->id]);
    TicketEloquentModel::factory()->create(['team_id' => $team->id, 'title' => 'In the connected team']);
    TicketEloquentModel::factory()->create(['team_id' => $open->id, 'title' => 'In the open team']);

    callAiTool($token, 'list_tickets')
        ->assertOk()
        ->assertJsonPath('result.structuredContent.total', 1)
        ->assertJsonPath('result.structuredContent.tickets.0.title', 'In the connected team');

    expect($user->refresh()->current_team_id)->toBe($open->id);
});

it('stops when they leave the team, AI apps are turned off or their email is unconfirmed', function (Closure $change): void {
    $member = memberWithAiApp();

    callAiTool($member['token'], 'get_workspace')->assertOk();

    $change($member);

    callAiTool($member['token'], 'get_workspace')
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate');
})->with([
    'left the team' => fn (array $member) => TeamUserEloquentModel::query()->where('user_id', $member['user']->id)->where('team_id', $member['team']->id)->delete(),
    'turned off' => fn (array $member) => $member['team']->update(['allows_ai_apps' => false]),
    'email unconfirmed' => fn (array $member) => $member['user']->forceFill(['email_verified_at' => null])->save(),
]);

it('keeps when the app was last used', function (): void {
    freezeSecond();
    ['token' => $token] = memberWithAiApp();

    callAiTool($token, 'get_workspace')->assertOk();

    expect(AiConnectionEloquentModel::query()->sole()->last_used_at?->toIso8601String())->toBe(now()->toIso8601String());
});

it('tells an app without a token where to sign in', function (): void {
    $header = (string) postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])
        ->assertUnauthorized()
        ->headers->get('WWW-Authenticate');

    expect($header)->toContain(url('/.well-known/oauth-protected-resource/mcp'));

    getJson('/.well-known/oauth-protected-resource/mcp')
        ->assertOk()
        ->assertJsonPath('resource', url('/mcp'));

    getJson('/.well-known/oauth-authorization-server')
        ->assertOk()
        ->assertJsonPath('authorization_endpoint', route('passport.authorizations.authorize'))
        ->assertJsonPath('token_endpoint', route('passport.token'))
        ->assertJsonPath('registration_endpoint', url('/oauth/register'));
});
