<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Charge\ChargeEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\LogTimeTool;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\TimeEntry\TimeEntryEloquentModel;
use App\User\UserEloquentModel;

beforeEach(fn () => letAiAppMakeChanges());

it('logs the time for today as the person, and never bills it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'number' => 123]);

    MomCrmServer::actingAs($user)->tool(LogTimeTool::class, ['number' => 123, 'minutes' => 45, 'note' => 'Swapped the tray', 'billable' => true, 'hourly_price' => 100])
        ->assertOk()
        ->assertStructuredContentPaths(['minutes' => 45, 'worked_on' => now()->toDateString(), 'note' => 'Swapped the tray', 'is_billable' => false]);

    expect(TimeEntryEloquentModel::query()->sole())
        ->ticket_id->toBe($ticket->id)
        ->user_id->toBe($user->id)
        ->billable->toBeFalse()
        ->and(ChargeEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it("keeps to the team's access rules", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['ticket'], 'actions' => ['update']]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'number' => 123]);

    MomCrmServer::actingAs($member)->tool(LogTimeTool::class, ['id' => $ticket->id, 'minutes' => 45])->assertHasErrors();

    expect(TimeEntryEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
