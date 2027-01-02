<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Comment\CommentEloquentModel;
use App\MailboxMessage\MailboxMessageEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\AddTicketNoteTool;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => letAiAppMakeChanges());

it('adds an internal note as the person, even when asked for a reply to the customer', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'number' => 123]);

    MomCrmServer::actingAs($user)->tool(AddTicketNoteTool::class, ['number' => 123, 'body' => 'Tray is worn.', 'visibility' => 'public', 'to' => ['mia@harbour.test']])
        ->assertOk()
        ->assertStructuredContentPaths(['visibility' => 'internal', 'body' => 'Tray is worn.', 'ticket_url' => route('tickets.show', $ticket->id)]);

    expect(CommentEloquentModel::query()->sole())
        ->ticket_id->toBe($ticket->id)
        ->user_id->toBe($user->id)
        ->visibility->toBe('internal')
        ->and(MailboxMessageEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('needs something to say', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'number' => 123]);

    MomCrmServer::actingAs($user)->tool(AddTicketNoteTool::class, ['id' => $ticket->id, 'body' => '  '])->assertHasErrors(['Write a comment first.']);
});

it("keeps to the team's access rules", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['comment'], 'actions' => ['create']]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'number' => 123]);

    MomCrmServer::actingAs($member)->tool(AddTicketNoteTool::class, ['id' => $ticket->id, 'body' => 'Tray is worn.'])->assertHasErrors();

    expect(CommentEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
