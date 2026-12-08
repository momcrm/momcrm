<?php

declare(strict_types=1);

namespace App\LeadForm\Notifications;

use App\Inbox\InboxKindEnum;
use App\Inbox\InboxNotification;
use App\Inbox\InboxPayload;
use App\Lead\LeadEloquentModel;

/**
 * Tells the form's owner, or the team's owners and admins, that someone
 * filled in the web form, with the start of their message.
 */
final class WebFormLeadNotification extends InboxNotification
{
    public function __construct(
        public readonly LeadEloquentModel $lead,
        public readonly ?string $excerpt,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return InboxPayload::forLead(InboxKindEnum::Assignment, $this->lead, null, __('new lead from the web form'), $this->excerpt);
    }
}
