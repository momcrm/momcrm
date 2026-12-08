<?php

declare(strict_types=1);

namespace App\Lead\Notifications;

use App\Inbox\InboxKindEnum;
use App\Inbox\InboxNotification;
use App\Inbox\InboxPayload;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;

/**
 * Tells someone they were made a lead's owner.
 */
final class LeadAssignedNotification extends InboxNotification
{
    public function __construct(
        public readonly LeadEloquentModel $lead,
        public readonly ?UserEloquentModel $actor,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return InboxPayload::forLead(InboxKindEnum::Assignment, $this->lead, $this->actor, __('gave you a lead'));
    }
}
