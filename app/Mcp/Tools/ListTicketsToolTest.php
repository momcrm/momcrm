<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListTicketsTool;
use App\Project\ProjectEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

it('narrows by the filters, with names beside the ids', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $company = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Harbour Dental']);
    $mine = TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $company->id, 'assignee_id' => $user->id, 'title' => 'Printer jammed']);
    TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $company->id, 'assignee_id' => null]);
    TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'assignee_id' => $user->id]);

    MomCrmServer::actingAs($user)->tool(ListTicketsTool::class, ['assignee' => 'me', 'company_id' => $company->id])
        ->assertOk()
        ->assertStructuredContentPaths([
            'total' => 1,
            'tickets.0.id' => $mine->id,
            'tickets.0.title' => 'Printer jammed',
            'tickets.0.status.id' => $mine->status_id,
            'tickets.0.company' => ['id' => $company->id, 'name' => 'Harbour Dental'],
            'tickets.0.assignee' => ['id' => $user->id, 'name' => $user->name],
            'tickets.0.url' => route('tickets.show', $mine->id),
        ]);
});

it('goes through the pages', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TicketEloquentModel::factory()->count(26)->create(['team_id' => $user->current_team_id]);

    MomCrmServer::actingAs($user)->tool(ListTicketsTool::class, ['page' => 2])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 26, 'page' => 2, 'last_page' => 2])
        ->assertStructuredContentCount(1, 'tickets');
});

it('leaves out tickets of projects the person is not in', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: (string) $owner->current_team_id, userId: $member->id);
    $private = ProjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'visibility' => 'restricted']);
    TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'project_id' => $private->id]);

    MomCrmServer::actingAs($member)->tool(ListTicketsTool::class)->assertOk()->assertStructuredContentPath('total', 0);
});

it('says what is wrong with a filter', function (array $arguments): void {
    MomCrmServer::actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->tool(ListTicketsTool::class, $arguments)
        ->assertHasErrors();
})->with([
    'a name for an id' => [['assignee' => 'Sam']],
    'a status that is not one' => [['status' => 'waiting']],
]);
