<?php

declare(strict_types=1);

namespace App\User\Notifications;

use App\Inbox\InboxMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the address an account used to have that it now has another, so a
 * change its owner did not make does not go unnoticed.
 */
final class EmailChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $newEmail,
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
        return new MailMessage()
            ->subject(__('Your MomCRM email address was changed'))
            ->line(InboxMail::plain(__('The email address of your MomCRM account is now :email. Codes and notifications go there from now on, and this address no longer signs in.', ['email' => $this->newEmail])))
            ->line(__("Didn't change it? Someone else has been in your account. Reply to this email or tell your workspace's admin straight away."));
    }
}
