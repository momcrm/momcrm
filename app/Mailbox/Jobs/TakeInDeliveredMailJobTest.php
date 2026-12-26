<?php

declare(strict_types=1);

use App\Attachment\AttachmentEloquentModel;
use App\Comment\CommentEloquentModel;
use App\Connector\ConnectorEloquentModel;
use App\Connector\Types\Cloudflare\DeliveredMail;
use App\Contact\ContactEloquentModel;
use App\Mailbox\Jobs\TakeInDeliveredMailJob;
use App\Mailbox\MailboxEloquentModel;
use App\MailboxMessage\MailboxMessageEloquentModel;
use App\MailboxMessage\TicketReplyRoute;
use App\Team\TeamEloquentModel;
use App\Ticket\Ticket;
use App\Ticket\TicketEloquentModel;
use Illuminate\Support\Facades\Storage;

it('opens a ticket, with its file, from an email handed over for the mailbox', function (): void {
    Storage::fake();
    $mailbox = cloudflareMailbox();
    $id = DeliveredMail::forAddress('support@helpdesk.test')->keep(emailSource(withFile: true));

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);

    $ticket = TicketEloquentModel::query()->withoutGlobalScopes()->sole();

    expect($ticket)
        ->title->toBe('Printer offline')
        ->requester_email->toBe('sam@acme.test')
        ->requester_name->toBe('Sam Lee')
        ->mailbox_id->toBe($mailbox->getId()->toString())
        ->and(MailboxMessageEloquentModel::query()->withoutGlobalScopes()->sole())
        ->external_id->toBe($id)
        ->internet_message_id->toBe('message-1@acme.test')
        ->ticket_id->toBe($ticket->id)
        ->and(AttachmentEloquentModel::query()->withoutGlobalScopes()->sole()->name)->toBe('log.txt');
});

it('takes an email in once, however often it is queued', function (): void {
    Storage::fake();
    $mailbox = cloudflareMailbox();
    $id = DeliveredMail::forAddress('support@helpdesk.test')->keep(emailSource());

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);
    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->count())->toBe(1);
});

it('leaves the email where it is when the mailbox is not being read', function (Closure $stopReading): void {
    Storage::fake();
    $mailbox = cloudflareMailbox();
    $id = DeliveredMail::forAddress('support@helpdesk.test')->keep(emailSource());
    $stopReading($mailbox->getTeamId()->toString(), $mailbox->getConnectorId()->toString(), $mailbox->getId()->toString());

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0)
        ->and(DeliveredMail::forAddress('support@helpdesk.test')->source($id))->not->toBeNull();
})->with([
    'its team is suspended' => [fn (string $teamId) => TeamEloquentModel::query()->whereKey($teamId)->update(['suspended_at' => now()])],
    'its connector needs reconnecting' => [fn (string $teamId, string $connectorId) => ConnectorEloquentModel::query()->withoutGlobalScopes()->whereKey($connectorId)->update(['status' => 'needs_reconnect'])],
    'it was removed' => [fn (string $teamId, string $connectorId, string $mailboxId) => MailboxEloquentModel::query()->withoutGlobalScopes()->whereKey($mailboxId)->delete()],
]);

it('does nothing for an email that has been cleared out', function (): void {
    Storage::fake();
    $mailbox = cloudflareMailbox();

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), '1795000000000000-'.str_repeat('a', 32));

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('opens a ticket from whoever a contact form names to be answered, and replies go to them', function (): void {
    Storage::fake();
    $mailbox = cloudflareMailbox();
    $contact = ContactEloquentModel::factory()->create(['team_id' => $mailbox->getTeamId()->toString(), 'email' => 'kim@visitor.test']);
    $id = DeliveredMail::forAddress('support@helpdesk.test')->keep(emailSource(['From' => 'Kim Lee <form@website.test>', 'Reply-To' => 'Kim@Visitor.test']));

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);

    $ticket = TicketEloquentModel::query()->withoutGlobalScopes()->sole();

    expect($ticket)
        ->requester_email->toBe('kim@visitor.test')
        ->requester_name->toBe('Kim Lee')
        ->contact_id->toBe($contact->id)
        ->and(TicketReplyRoute::forTicket(Ticket::fromEloquentModel($ticket))->to)->toBe('kim@visitor.test')
        ->and(MailboxMessageEloquentModel::query()->withoutGlobalScopes()->sole()->from_address)->toBe('form@website.test');
});

it('goes by the sender when answers are asked for at an address of our own', function (string $replyTo): void {
    Storage::fake();
    config(['mail.from.address' => 'notifications@helpdesk.test']);
    $mailbox = cloudflareMailbox();
    MailboxEloquentModel::factory()->create(['address' => 'sales@helpdesk.test']);
    $id = DeliveredMail::forAddress('support@helpdesk.test')->keep(emailSource(['Reply-To' => $replyTo]));

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->sole()->requester_email)->toBe('sam@acme.test');
})->with([
    'the mailbox itself' => ['support@helpdesk.test'],
    'another mailbox' => ['Sales@helpdesk.test'],
    'the address notifications come from' => ['notifications@helpdesk.test'],
]);

it('opens no ticket for our own mail, whoever it asks to be answered', function (string $from): void {
    Storage::fake();
    config(['mail.from.address' => 'notifications@helpdesk.test']);
    $mailbox = cloudflareMailbox();
    $id = DeliveredMail::forAddress('support@helpdesk.test')->keep(emailSource(['From' => $from, 'Reply-To' => 'kim@visitor.test']));

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
})->with(['support@helpdesk.test', 'notifications@helpdesk.test']);

it('does not let a stranger onto a ticket by asking to be answered at its requester\'s address', function (): void {
    Storage::fake();
    $mailbox = cloudflareMailbox();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $mailbox->getTeamId()->toString(), 'number' => 12, 'requester_email' => 'kim@visitor.test']);
    $id = DeliveredMail::forAddress('support@helpdesk.test')->keep(emailSource(['From' => 'stranger@elsewhere.test', 'Reply-To' => 'kim@visitor.test', 'Subject' => 'Re: [#12]']));

    TakeInDeliveredMailJob::dispatch($mailbox->getId()->toString(), $id);

    expect(CommentEloquentModel::query()->withoutGlobalScopes()->where('ticket_id', $ticket->id)->count())->toBe(0)
        ->and(TicketEloquentModel::query()->withoutGlobalScopes()->count())->toBe(2);
});
