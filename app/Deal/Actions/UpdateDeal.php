<?php

declare(strict_types=1);

namespace App\Deal\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Deal\Deal;
use App\Deal\DealEloquentModel;
use App\Deal\DealFieldNames;
use App\Deal\DealStatusCategoryEnum;
use App\Deal\Notifications\DealAssignedNotification;
use App\Team\Scopes\CurrentTeamScope;
use App\User\UserEloquentModel;

/**
 * Saves a deal, and records what changed in the team's activity: its
 * status (with the reason when it was lost), its owner, and the names of
 * any other fields. A change of status sets what goes with it: the
 * status's probability, the day the deal closed when it is won or lost (or
 * none when it is open again), and no lost reason unless it is lost. Those
 * are not named again in the activity. A new owner is told, unless they
 * made the change.
 */
final readonly class UpdateDeal
{
    public function __construct(
        private Deal $deal,
        private ?string $updatedById = null,
    ) {}

    public function __invoke(): Deal
    {
        $model = DealEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->deal->getId()->toString());

        if ($model === null) {
            return $this->deal;
        }

        $before = Deal::fromEloquentModel($model);
        $teamId = $this->deal->getTeamId()->toString();
        $statusChanged = $before->getStatusId()->toNullableString() !== $this->deal->getStatusId()->toNullableString();
        $status = FindChoice::byIdForTeam($this->deal->getStatusId()->toNullableString(), $teamId);

        if (! $status->hasCategory(DealStatusCategoryEnum::Lost)) {
            $this->deal->setLostReasonId(null)->setLostNotes(null);
        }

        if ($statusChanged) {
            $wasClosed = DealStatusCategoryEnum::isClosed(FindChoice::byIdForTeam($before->getStatusId()->toNullableString(), $teamId));

            if ($status->getProbability()->isNotNull()) {
                $this->deal->setProbability($status->getProbability()->toInteger());
            }

            if (! DealStatusCategoryEnum::isClosed($status)) {
                $this->deal->setClosedOn(null);
            } elseif (! $wasClosed || $this->deal->getClosedOn()->isNull()) {
                $this->deal->setClosedOn(now()->toDateString());
            }
        }

        $model->update($this->deal->forDatabaseUpdate());

        $name = $this->deal->getDisplayName();

        if ($statusChanged) {
            RecordActivity::for(
                type: ActivityTypeEnum::DealStatusChanged,
                userId: $this->updatedById,
                teamId: $teamId,
                subject: $model,
                details: [
                    'name' => $name,
                    'from' => FindChoice::byIdForTeam($before->getStatusId()->toNullableString(), $teamId)->getName()->toString(),
                    'to' => $status->getName()->toString(),
                    'reason' => FindChoice::byIdForTeam($this->deal->getLostReasonId()->toNullableString(), $teamId)->getName()->toNullableString(),
                ],
            );
        }

        $ownerId = $this->deal->getOwnerId()->toNullableString();

        if ($ownerId !== null && $ownerId !== $before->getOwnerId()->toNullableString()) {
            RecordActivity::for(
                type: ActivityTypeEnum::DealAssigned,
                userId: $this->updatedById,
                teamId: $teamId,
                subject: $model,
                details: ['name' => $name, 'assignee' => UserEloquentModel::query()->find($ownerId)?->name],
            );

            if ($ownerId !== $this->updatedById) {
                UserEloquentModel::query()->find($ownerId)?->notify(new DealAssignedNotification(
                    $model->refresh(),
                    $this->updatedById === null ? null : UserEloquentModel::query()->find($this->updatedById),
                ));
            }
        }

        $changed = DealFieldNames::changed($teamId, $before, $this->deal);

        if ($statusChanged) {
            $changed = array_values(array_diff($changed, DealFieldNames::SET_BY_STATUS));
        }

        if ($changed !== []) {
            RecordActivity::for(
                type: ActivityTypeEnum::DealUpdated,
                userId: $this->updatedById,
                teamId: $teamId,
                subject: $model,
                details: ['name' => $name, 'fields' => $changed],
            );
        }

        return $this->deal;
    }

    public static function fromDeal(Deal $deal, ?string $updatedById = null): Deal
    {
        return new self($deal, $updatedById)->handle();
    }

    public function handle(): Deal
    {
        return $this->__invoke();
    }

    public function execute(): Deal
    {
        return $this->__invoke();
    }
}
