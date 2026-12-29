<?php

declare(strict_types=1);

namespace App\Contact\Notifications;

use App\Inbox\InboxMail;
use App\Portal\PortalSignIn;
use App\Shared\BrandedMailMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invites a customer's contact to the customer portal, with a link to its
 * sign-in page filled in with their address.
 */
final class PortalInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $teamName,
        public readonly string $customerName,
        public readonly string $email,
        public readonly ?string $invitedByName = null,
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
            ->sentBy($this->teamName, $this->teamLogoUrl)
            ->subject(__(':team has invited you to their company portal', ['team' => $this->teamName]))
            ->greeting(__('Hi,'))
            ->line($this->invitedByName === null
                ? __(':team has given you access to their company portal for :customer.', ['team' => InboxMail::plain($this->teamName), 'customer' => InboxMail::plain($this->customerName)])
                : __(':name at :team has given you access to their company portal for :customer.', ['name' => InboxMail::plain($this->invitedByName), 'team' => InboxMail::plain($this->teamName), 'customer' => InboxMail::plain($this->customerName)]))
            ->line(__('There you can raise and follow tickets, and see what your access allows, such as invoices and services.'))
            ->action(__('Open the company portal'), PortalSignIn::urlFor($this->teamId, $this->email))
            ->line(__("You sign in with a code we email you, so there's no password to remember."))
            ->salutation(__('Thanks, :team', ['team' => InboxMail::plain($this->teamName)]));
    }
}
