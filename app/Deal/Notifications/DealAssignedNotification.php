<?php

declare(strict_types=1);

namespace App\Deal\Notifications;

use App\Deal\DealEloquentModel;
use App\Inbox\InboxKindEnum;
use App\Inbox\InboxNotification;
use App\Inbox\InboxPayload;
use App\User\UserEloquentModel;

/**
 * Tells someone they were made a deal's owner.
 */
final class DealAssignedNotification extends InboxNotification
{
    public function __construct(
        public readonly DealEloquentModel $deal,
        public readonly ?UserEloquentModel $actor,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return InboxPayload::forDeal(InboxKindEnum::Assignment, $this->deal, $this->actor, __('gave you a deal'));
    }
}
