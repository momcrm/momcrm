<?php

declare(strict_types=1);

namespace App\Comment\Notifications;

use App\Inbox\InboxKindEnum;
use App\Inbox\InboxNotification;
use App\Inbox\InboxPayload;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;

/**
 * Tells someone they were @mentioned in a comment on a lead.
 */
final class MentionedInLeadCommentNotification extends InboxNotification
{
    public function __construct(
        public readonly LeadEloquentModel $lead,
        public readonly ?UserEloquentModel $actor,
        public readonly string $excerpt,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return InboxPayload::forLead(InboxKindEnum::Mention, $this->lead, $this->actor, __('mentioned you'), $this->excerpt);
    }
}
