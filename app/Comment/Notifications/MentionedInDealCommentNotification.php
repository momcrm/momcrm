<?php

declare(strict_types=1);

namespace App\Comment\Notifications;

use App\Deal\DealEloquentModel;
use App\Inbox\InboxKindEnum;
use App\Inbox\InboxNotification;
use App\Inbox\InboxPayload;
use App\User\UserEloquentModel;

/**
 * Tells someone they were @mentioned in a comment on a deal.
 */
final class MentionedInDealCommentNotification extends InboxNotification
{
    public function __construct(
        public readonly DealEloquentModel $deal,
        public readonly ?UserEloquentModel $actor,
        public readonly string $excerpt,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return InboxPayload::forDeal(InboxKindEnum::Mention, $this->deal, $this->actor, __('mentioned you'), $this->excerpt);
    }
}
