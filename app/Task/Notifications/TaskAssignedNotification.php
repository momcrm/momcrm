<?php

declare(strict_types=1);

namespace App\Task\Notifications;

use App\Deal\DealEloquentModel;
use App\Inbox\InboxKindEnum;
use App\Inbox\InboxNotification;
use App\Inbox\InboxPayload;
use App\Lead\LeadEloquentModel;
use App\Shared\MorphMapKeyEnum;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;

/**
 * Tells someone they were given a task on a lead or a deal, linking to it.
 */
final class TaskAssignedNotification extends InboxNotification
{
    public function __construct(
        public readonly TaskEloquentModel $task,
        public readonly ?UserEloquentModel $actor,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $message = __('gave you a task');

        if ($this->task->subject_type === MorphMapKeyEnum::Deal->value) {
            return InboxPayload::forDeal(InboxKindEnum::Assignment, DealEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->task->subject_id), $this->actor, $message, $this->task->title);
        }

        return InboxPayload::forLead(InboxKindEnum::Assignment, LeadEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->task->subject_id), $this->actor, $message, $this->task->title);
    }
}
