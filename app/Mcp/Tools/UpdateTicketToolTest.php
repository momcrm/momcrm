<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\UpdateTicketTool;
use App\Project\ProjectEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

beforeEach(fn () => letAiAppMakeChanges());

it('changes what it is given and leaves the rest', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'number' => 123, 'title' => 'Printer jammed', 'description' => 'Every morning.', 'due_on' => '2027-01-31']);
    $closed = ticketStatusId($teamId, 'Closed');

    MomCrmServer::actingAs($user)->tool(UpdateTicketTool::class, ['number' => 123, 'status_id' => $closed, 'assignee_id' => 'me', 'due_on' => null])
        ->assertOk()
        ->assertStructuredContentPaths(['number' => 123, 'status.id' => $closed, 'assignee.id' => $user->id, 'due_on' => null]);

    expect($ticket->refresh())
        ->status_id->toBe($closed)
        ->assignee_id->toBe($user->id)
        ->due_on->toBeNull()
        ->closed_at->not->toBeNull()
        ->title->toBe('Printer jammed')
        ->description->toBe('Every morning.')
        ->customer_id->toBe($company->id);
});

it("does not close a ticket when the team's access rules keep the person from it", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id]);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['ticket'], 'actions' => ['close']]);

    MomCrmServer::actingAs($member)->tool(UpdateTicketTool::class, ['id' => $ticket->id, 'status_id' => ticketStatusId($teamId, 'Closed')])->assertHasErrors();

    expect($ticket->refresh()->closed_at)->toBeNull();
});

it("changes nothing of another team's ticket, one in a project the person is not in, or one that is not there", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    $private = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'visibility' => 'restricted']);
    $hidden = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'project_id' => $private->id, 'number' => 7, 'title' => 'As it was']);
    $theirs = TicketEloquentModel::factory()->create(['title' => 'As it was']);

    foreach ([['id' => $hidden->id], ['number' => 7], ['id' => $theirs->id], ['number' => 999]] as $which) {
        MomCrmServer::actingAs($member)->tool(UpdateTicketTool::class, [...$which, 'title' => 'Changed'])->assertHasErrors(['Ticket not found.']);
    }

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->pluck('title')->unique()->all())->toBe(['As it was']);
});
