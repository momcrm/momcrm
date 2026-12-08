<?php

declare(strict_types=1);

namespace App\Lead\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use App\Lead\LeadFieldNames;
use App\Lead\LeadStatusCategoryEnum;
use App\Lead\Notifications\LeadAssignedNotification;
use App\Team\Scopes\CurrentTeamScope;
use App\User\UserEloquentModel;

/**
 * Saves a lead, and records what changed in the team's activity: its
 * status (with the reason when it was lost), its owner, and the names of
 * any other fields. The lost reason and notes are not named again when
 * the status changed with them. Leaving a lost status clears the reason
 * it was lost. A new owner is told, unless they made the change.
 */
final readonly class UpdateLead
{
    public function __construct(
        private Lead $lead,
        private ?string $updatedById = null,
    ) {}

    public function __invoke(): Lead
    {
        $model = LeadEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->lead->getId()->toString());

        if ($model === null) {
            return $this->lead;
        }

        $before = Lead::fromEloquentModel($model);
        $teamId = $this->lead->getTeamId()->toString();
        $statusChanged = $before->getStatusId()->toNullableString() !== $this->lead->getStatusId()->toNullableString();
        $status = FindChoice::byIdForTeam($this->lead->getStatusId()->toNullableString(), $teamId);

        if (! $status->hasCategory(LeadStatusCategoryEnum::Lost)) {
            $this->lead->setLostReasonId(null)->setLostNotes(null);
        }

        $model->update($this->lead->forDatabaseUpdate());

        $name = $this->lead->getDisplayName();

        if ($statusChanged) {
            RecordActivity::for(
                type: ActivityTypeEnum::LeadStatusChanged,
                userId: $this->updatedById,
                teamId: $teamId,
                subject: $model,
                details: [
                    'name' => $name,
                    'from' => FindChoice::byIdForTeam($before->getStatusId()->toNullableString(), $teamId)->getName()->toString(),
                    'to' => $status->getName()->toString(),
                    'reason' => FindChoice::byIdForTeam($this->lead->getLostReasonId()->toNullableString(), $teamId)->getName()->toNullableString(),
                ],
            );
        }

        $ownerId = $this->lead->getOwnerId()->toNullableString();

        if ($ownerId !== null && $ownerId !== $before->getOwnerId()->toNullableString()) {
            RecordActivity::for(
                type: ActivityTypeEnum::LeadAssigned,
                userId: $this->updatedById,
                teamId: $teamId,
                subject: $model,
                details: ['name' => $name, 'assignee' => UserEloquentModel::query()->find($ownerId)?->name],
            );

            if ($ownerId !== $this->updatedById) {
                UserEloquentModel::query()->find($ownerId)?->notify(new LeadAssignedNotification(
                    $model->refresh(),
                    $this->updatedById === null ? null : UserEloquentModel::query()->find($this->updatedById),
                ));
            }
        }

        $changed = LeadFieldNames::changed($teamId, $before, $this->lead);

        if ($statusChanged) {
            $changed = array_values(array_diff($changed, LeadFieldNames::LOST));
        }

        if ($changed !== []) {
            RecordActivity::for(
                type: ActivityTypeEnum::LeadUpdated,
                userId: $this->updatedById,
                teamId: $teamId,
                subject: $model,
                details: ['name' => $name, 'fields' => $changed],
            );
        }

        return $this->lead;
    }

    public static function fromLead(Lead $lead, ?string $updatedById = null): Lead
    {
        return new self($lead, $updatedById)->handle();
    }

    public function handle(): Lead
    {
        return $this->__invoke();
    }

    public function execute(): Lead
    {
        return $this->__invoke();
    }
}
