<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\AiConnection\AiConnectionEloquentModel;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('stops the app at once and for good', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->findOrFail($user->current_team_id)->update(['allows_ai_apps' => true]);
    $connected = connectAiApp($user);

    actingAs($user)
        ->delete(route('ai-connections.destroy', AiConnectionEloquentModel::query()->sole()->id))
        ->assertRedirect(route('ai-connections.index'));

    expect(AiConnectionEloquentModel::query()->count())->toBe(0)
        ->and(ActivityEloquentModel::query()->where('type', 'ai_app_disconnected')->sole()->user_id)->toBe($user->id);

    callAiTool($connected['access_token'], 'get_workspace')->assertUnauthorized();

    post(route('passport.token'), [
        'grant_type' => 'refresh_token',
        'client_id' => $connected['client_id'],
        'refresh_token' => $connected['refresh_token'],
    ])->assertBadRequest();
});

it("can't disconnect someone else's", function (): void {
    $connection = AiConnectionEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->delete(route('ai-connections.destroy', $connection->id))
        ->assertNotFound();

    expect($connection->fresh())->not->toBeNull();
});
