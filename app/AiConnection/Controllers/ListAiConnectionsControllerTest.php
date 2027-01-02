<?php

declare(strict_types=1);

use App\AiConnection\AiConnectionEloquentModel;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('shows the address to connect to and only the apps they connected', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = TeamEloquentModel::query()->findOrFail($user->current_team_id);
    $team->update(['allows_ai_apps' => true, 'name' => 'Bluegum']);
    $mine = AiConnectionEloquentModel::factory()->create(['user_id' => $user->id, 'team_id' => $team->id]);
    AiConnectionEloquentModel::factory()->create(['team_id' => $team->id]);

    actingAs($user)
        ->get(route('ai-connections.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/ai-apps')
            ->where('serverUrl', url('/mcp'))
            ->where('team', ['name' => 'Bluegum', 'allows_ai_apps' => true, 'can_update' => true])
            ->has('connections', 1)
            ->where('connections.0.id', $mine->id)
            ->where('connections.0.team_name', 'Bluegum')
            ->where('connections.0.is_working', true)
            ->where('connections.0.last_used_at', null));
});

it('says when an app has stopped because its team turned AI apps off', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    AiConnectionEloquentModel::factory()->create(['user_id' => $user->id, 'team_id' => $user->current_team_id]);

    actingAs($user)
        ->get(route('ai-connections.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('team.allows_ai_apps', false)
            ->where('connections.0.is_working', false));
});
