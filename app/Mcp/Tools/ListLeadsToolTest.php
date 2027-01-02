<?php

declare(strict_types=1);

use App\Lead\LeadEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListLeadsTool;
use App\User\UserEloquentModel;

it('narrows to the leads of the person the app works for, with names beside the ids', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $mine = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'owner_id' => $user->id]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId]);
    LeadEloquentModel::factory()->converted()->create(['team_id' => $teamId, 'owner_id' => $user->id]);

    MomCrmServer::actingAs($user)->tool(ListLeadsTool::class, ['owner' => 'me'])
        ->assertOk()
        ->assertStructuredContentPaths([
            'total' => 1,
            'leads.0.id' => $mine->id,
            'leads.0.status.id' => $mine->status_id,
            'leads.0.owner' => ['id' => $user->id, 'name' => $user->name],
            'leads.0.url' => route('leads.show', $mine->id),
        ]);
});

it('goes through the pages', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    LeadEloquentModel::factory()->count(26)->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListLeadsTool::class, ['page' => 2])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 26, 'page' => 2, 'last_page' => 2])
        ->assertStructuredContentCount(1, 'leads');
});

it('shows leads that became deals when asked', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $converted = LeadEloquentModel::factory()->converted()->create(['team_id' => $teamId]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListLeadsTool::class, ['converted' => 'only'])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 1, 'leads.0.id' => $converted->id]);
});
