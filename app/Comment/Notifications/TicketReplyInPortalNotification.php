<?php

declare(strict_types=1);

namespace App\Comment\Notifications;

use App\Inbox\InboxMail;
use App\Portal\PortalSignIn;
use App\Shared\BrandedMailMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a customer's contact that staff replied on their ticket, with the
 * reply and a link to it in the customer portal. Used when the team has no
 * mailbox to send the reply itself from.
 */
final class TicketReplyInPortalNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly string $ticketId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $teamName,
        public readonly string $authorName,
        public readonly string $body,
        public readonly ?string $teamLogoUrl = null,
        public readonly ?string $teamId = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return new BrandedMailMessage()
            // One queued before teams had logos was stored without this property, and likewise the team's id below.
            ->sentBy($this->teamName, $this->teamLogoUrl ?? null)
            ->subject(__('Re: [#:number] :title', ['number' => $this->number, 'title' => $this->title]))
            ->greeting(__(':name replied to your ticket', ['name' => InboxMail::plain($this->authorName)]))
            ->line(InboxMail::plain($this->body))
            ->action(__('View the ticket'), route('tickets.show', array_filter(['ticket' => $this->ticketId, PortalSignIn::PARAMETER => $this->teamId ?? null])))
            ->line(__('Reply in the company portal to keep the conversation going.'))
            ->salutation(__('Thanks, :team', ['team' => InboxMail::plain($this->teamName)]));
    }
}
