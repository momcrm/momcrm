<?php

declare(strict_types=1);

use App\Deal\DealEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListDealsTool;
use App\User\UserEloquentModel;

it('narrows to the deals of the person the app works for, with names beside the ids', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $mine = DealEloquentModel::factory()->create(['team_id' => $teamId, 'owner_id' => $user->id]);
    DealEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListDealsTool::class, ['owner' => 'me'])
        ->assertOk()
        ->assertStructuredContentPaths([
            'total' => 1,
            'deals.0.id' => $mine->id,
            'deals.0.status.id' => $mine->status_id,
            'deals.0.owner' => ['id' => $user->id, 'name' => $user->name],
            'deals.0.url' => route('deals.show', $mine->id),
        ]);
});

it('goes through the pages', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    DealEloquentModel::factory()->count(26)->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListDealsTool::class, ['page' => 2])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 26, 'page' => 2, 'last_page' => 2])
        ->assertStructuredContentCount(1, 'deals');
});
