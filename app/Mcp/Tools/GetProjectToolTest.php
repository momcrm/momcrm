<?php

declare(strict_types=1);

use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetProjectTool;
use App\Milestone\MilestoneEloquentModel;
use App\Project\ProjectEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

it('gives the project with its milestones and its tickets by status', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $project = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Office move', 'description' => 'To the new building.']);
    $milestone = MilestoneEloquentModel::factory()->create(['project_id' => $project->id, 'name' => 'Cabling done', 'due_on' => '2027-02-01']);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'project_id' => $project->id]);

    MomCrmServer::actingAs($user)->tool(GetProjectTool::class, ['id' => $project->id])
        ->assertOk()
        ->assertStructuredContentPaths([
            'id' => $project->id,
            'description' => 'To the new building.',
            'milestones' => [['id' => $milestone->id, 'name' => 'Cabling done', 'due_on' => '2027-02-01', 'completed_at' => null]],
            'tickets_by_status.0.status.id' => $ticket->status_id,
            'tickets_by_status.0.count' => 1,
        ]);
});

it('gives nothing of a restricted project the person is not in', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: (string) $owner->current_team_id, userId: $member->id);
    $private = ProjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'visibility' => 'restricted']);

    MomCrmServer::actingAs($member)->tool(GetProjectTool::class, ['id' => $private->id])
        ->assertHasErrors(["There is no such project in this team, or this person can't see it."]);
});
