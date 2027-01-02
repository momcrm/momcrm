<?php

declare(strict_types=1);

use App\Attachment\AttachmentEloquentModel;
use App\Comment\CommentEloquentModel;
use App\Connector\ConnectorEloquentModel;
use App\Mailbox\Actions\DeleteMailbox;
use App\Mailbox\Mailbox;
use App\Mailbox\MailboxEloquentModel;
use App\MailboxMessage\Actions\ProcessInboundMessage;
use App\MailboxMessage\MailboxMessageEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetTicketTool;
use App\Mcp\Tools\ListTicketsTool;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\UpdateTicketTool;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

/**
 * A ticket that an email to a connected mailbox opened.
 */
function emailedTicket(UserEloquentModel $user, bool $throughGmail = true): TicketEloquentModel
{
    $connector = ConnectorEloquentModel::factory()->when($throughGmail, fn ($factory) => $factory->google())->create(['team_id' => $user->current_team_id]);
    $mailbox = MailboxEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'connector_id' => $connector->id]);
    $kept = ProcessInboundMessage::fromMessage(Mailbox::fromEloquentModel($mailbox), messageFromGraph(graphMessage()));

    return TicketEloquentModel::query()->withoutGlobalScopes()->findOrFail($kept->getTicketId()->toString());
}

it('leaves out what an email from Gmail says, and keeps what the team added', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = emailedTicket($user);
    CommentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'ticket_id' => $ticket->id, 'user_id' => $user->id, 'body' => 'Ordered a new drum', 'visibility' => 'internal']);
    AttachmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'attachable_type' => 'ticket', 'attachable_id' => $ticket->id, 'name' => 'from-the-email.png', 'uploaded_by_id' => null]);
    AttachmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'attachable_type' => 'ticket', 'attachable_id' => $ticket->id, 'name' => 'quote.pdf', 'uploaded_by_id' => $user->id]);

    MomCrmServer::actingAs($user)->tool(GetTicketTool::class, ['id' => $ticket->id])
        ->assertOk()
        ->assertDontSee(['Printer offline', 'The printer on level 2', 'sam@acme.test', 'Sam Lee', 'from-the-email.png'])
        ->assertStructuredContentPaths([
            'number' => $ticket->number,
            'from_gmail' => true,
            'title' => null,
            'description' => null,
            'requester' => null,
            'status.id' => $ticket->status_id,
            'attachments' => ['quote.pdf'],
            'attachments_left_out' => 1,
            'comments.0.body' => 'Ordered a new drum',
        ]);
});

it('still leaves it out once the mailbox is disconnected', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = emailedTicket($user);
    DeleteMailbox::fromMailbox(Mailbox::fromEloquentModel(MailboxEloquentModel::query()->withoutGlobalScopes()->sole()));

    MomCrmServer::actingAs($user)->tool(GetTicketTool::class, ['id' => $ticket->id])
        ->assertDontSee('Printer offline')
        ->assertStructuredContentPath('from_gmail', true);
});

it('leaves out a reply from Gmail on a ticket that did not come from there', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'title' => 'Printer jammed']);
    $reply = CommentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'ticket_id' => $ticket->id, 'user_id' => null, 'sender_name' => 'Sam Lee', 'body' => 'It broke again']);
    MailboxMessageEloquentModel::factory()->fromGmail()->create(['team_id' => $user->current_team_id, 'ticket_id' => $ticket->id, 'comment_id' => $reply->id]);

    MomCrmServer::actingAs($user)->tool(GetTicketTool::class, ['id' => $ticket->id])
        ->assertDontSee(['It broke again', 'Sam Lee'])
        ->assertStructuredContentPaths([
            'title' => 'Printer jammed',
            'from_gmail' => false,
            'comments.0.id' => $reply->id,
            'comments.0.body' => null,
            'comments.0.from_gmail' => true,
        ]);
});

it('leaves the title out beside another ticket, in lists and in search, and does not find it by its words', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = emailedTicket($user);
    $parent = TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'number' => 500, 'title' => 'Printers on level 2']);

    MomCrmServer::actingAs($user)->tool(ListTicketsTool::class)
        ->assertDontSee('Printer offline')
        ->assertStructuredContentPaths(['total' => 2, 'tickets.1.id' => $ticket->id, 'tickets.1.title' => null, 'tickets.1.from_gmail' => true]);
    MomCrmServer::actingAs($user)->tool(ListTicketsTool::class, ['query' => 'printer'])
        ->assertStructuredContentPaths(['total' => 1, 'tickets.0.id' => $parent->id]);
    MomCrmServer::actingAs($user)->tool(SearchTool::class, ['query' => 'offline'])
        ->assertOk()
        ->assertSee('Nothing in this team matches that.');
    MomCrmServer::actingAs($user)->tool(SearchTool::class, ['query' => "#{$ticket->number}"])
        ->assertDontSee('Printer offline')
        ->assertStructuredContentPaths(['tickets.0.id' => $ticket->id, 'tickets.0.title' => null]);

    $ticket->update(['parent_id' => $parent->id]);

    MomCrmServer::actingAs($user)->tool(GetTicketTool::class, ['id' => $parent->id])
        ->assertDontSee('Printer offline')
        ->assertStructuredContentPaths(['subtasks.0.id' => $ticket->id, 'subtasks.0.title' => null]);
});

it('lets an app change the ticket, but not write over what it cannot see', function (): void {
    letAiAppMakeChanges();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = emailedTicket($user);

    MomCrmServer::actingAs($user)->tool(UpdateTicketTool::class, ['id' => $ticket->id, 'description' => 'Summed up'])
        ->assertHasErrors()
        ->assertSee('came in through Gmail');
    MomCrmServer::actingAs($user)->tool(UpdateTicketTool::class, ['id' => $ticket->id, 'assignee_id' => 'me'])
        ->assertOk()
        ->assertDontSee('Printer offline')
        ->assertStructuredContentPath('assignee.id', $user->id);

    expect($ticket->refresh())
        ->assignee_id->toBe($user->id)
        ->description->toBe('The printer on level 2 is offline.');
});

it('gives the email of a mailbox that is not Gmail', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = emailedTicket($user, throughGmail: false);

    MomCrmServer::actingAs($user)->tool(GetTicketTool::class, ['id' => $ticket->id])
        ->assertStructuredContentPaths([
            'title' => 'Printer offline',
            'from_gmail' => false,
            'description' => 'The printer on level 2 is offline.',
            'requester.email' => 'sam@acme.test',
        ]);
});

it('works out which earlier emails came from Gmail when it is upgraded', function (): void {
    $google = MailboxEloquentModel::factory()->create(['connector_id' => ConnectorEloquentModel::factory()->google()]);
    $messages = [
        'google' => MailboxMessageEloquentModel::factory()->create(['mailbox_id' => $google->id]),
        'microsoft' => MailboxMessageEloquentModel::factory()->create(),
        'google, mailbox gone' => MailboxMessageEloquentModel::factory()->create(['external_id' => '18c2f0a1b2d3e4f5']),
        'unknown, mailbox gone' => MailboxMessageEloquentModel::factory()->create(['external_id' => '1700000000:42']),
    ];

    foreach (['google, mailbox gone', 'unknown, mailbox gone'] as $name) {
        $messages[$name]->update(['mailbox_id' => null]);
    }

    $migration = require database_path('migrations/2027_01_02_000004_add_connector_type_to_mailbox_messages_table.php');
    $migration->down();
    $migration->up();

    expect(array_map(fn (MailboxMessageEloquentModel $message): ?string => $message->refresh()->connector_type, $messages))->toBe([
        'google' => 'google',
        'microsoft' => 'microsoft',
        'google, mailbox gone' => 'google',
        'unknown, mailbox gone' => null,
    ]);
});
