<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListProjectsTool;
use App\Project\ProjectEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

it('narrows by the filters and says how far the tickets are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);
    $project = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'lead_id' => $user->id, 'name' => 'Office move', 'status' => 'at_risk']);
    TicketEloquentModel::factory()->create(['team_id' => $teamId, 'project_id' => $project->id]);
    TicketEloquentModel::factory()->create(['team_id' => $teamId, 'project_id' => $project->id, 'status_id' => ticketStatusId($teamId, 'Closed')]);
    ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'status' => 'at_risk']);
    ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'status' => 'planning']);

    MomCrmServer::actingAs($user)->tool(ListProjectsTool::class, ['status' => 'at_risk', 'company_id' => $company->id])
        ->assertOk()
        ->assertStructuredContentPaths([
            'total' => 1,
            'projects.0.id' => $project->id,
            'projects.0.name' => 'Office move',
            'projects.0.company' => ['id' => $company->id, 'name' => 'Harbour Dental'],
            'projects.0.lead' => ['id' => $user->id, 'name' => $user->name],
            'projects.0.tickets_count' => 2,
            'projects.0.closed_tickets_count' => 1,
            'projects.0.url' => route('projects.show', $project->id),
        ]);
});

it('leaves out restricted projects the person is not in', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: (string) $owner->current_team_id, userId: $member->id);
    ProjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'visibility' => 'restricted']);

    MomCrmServer::actingAs($member)->tool(ListProjectsTool::class)->assertOk()->assertStructuredContentPath('total', 0);
});
