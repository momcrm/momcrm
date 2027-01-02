<?php

declare(strict_types=1);

use App\Comment\CommentEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetTicketTool;
use App\Project\ProjectEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

it('gives the ticket by the number people quote, saying which comments are internal', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'number' => 123, 'title' => 'Printer jammed', 'description' => 'It jams every morning.']);
    CommentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'ticket_id' => $ticket->id, 'user_id' => $user->id, 'body' => 'Check the tray first', 'visibility' => 'internal']);

    MomCrmServer::actingAs($user)->tool(GetTicketTool::class, ['number' => 123])
        ->assertOk()
        ->assertStructuredContentPaths([
            'id' => $ticket->id,
            'title' => 'Printer jammed',
            'description' => 'It jams every morning.',
            'status.id' => $ticket->status_id,
            'comments.0.body' => 'Check the tray first',
            'comments.0.visibility' => 'internal',
            'comments.0.author_name' => $user->name,
            'earlier_comments_left_out' => 0,
            'url' => route('tickets.show', $ticket->id),
        ]);
});

it('keeps to the newest comments of a long ticket', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    CommentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'ticket_id' => $ticket->id, 'body' => 'The first one', 'created_at' => now()->subDay()]);
    CommentEloquentModel::factory()->count(50)->create(['team_id' => $user->current_team_id, 'ticket_id' => $ticket->id]);

    MomCrmServer::actingAs($user)->tool(GetTicketTool::class, ['id' => $ticket->id])
        ->assertOk()
        ->assertDontSee('The first one')
        ->assertStructuredContentPath('earlier_comments_left_out', 1);
});

it("gives nothing of another team's ticket, or one in a project the person is not in", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: (string) $owner->current_team_id, userId: $member->id);
    $private = ProjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'visibility' => 'restricted']);

    foreach ([
        TicketEloquentModel::factory()->create(),
        TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'project_id' => $private->id]),
    ] as $ticket) {
        MomCrmServer::actingAs($member)->tool(GetTicketTool::class, ['id' => $ticket->id])
            ->assertHasErrors(["There is no such ticket in this team, or this person can't see it."]);
    }
});
