<?php

declare(strict_types=1);

namespace App\Lead\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use App\Lead\LeadStatusCategoryEnum;
use App\Lead\Notifications\LeadAssignedNotification;
use App\Lead\Properties\Id;
use App\Lead\Properties\Position;
use App\Lead\Properties\StatusId;
use App\Lead\Properties\TeamId;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;

/**
 * Adds a lead. With no status it starts in the team's default open one,
 * and it goes to the top of its status's column on the board. The new
 * owner is told, unless they added it themselves or the caller tells them
 * its own way.
 */
final readonly class CreateLead
{
    public function __construct(
        private Lead $lead,
        private ?string $createdById = null,
        private bool $tellsOwner = true,
        private ?string $actorName = null,
    ) {}

    public function __invoke(): Lead
    {
        return DB::transaction(function (): Lead {
            $teamId = $this->lead->getTeamId()->toString();

            if ($this->lead->getId()->isNull()) {
                $this->lead->setId(Id::generate());
            }

            if ($this->lead->getStatusId()->isNull()) {
                $this->lead->setStatusId(FindChoice::defaultForTeam($teamId, ChoiceListEnum::LeadStatus, LeadStatusCategoryEnum::Open->value)->getId()->toNullableString());
            }

            LeadEloquentModel::query()
                ->withoutGlobalScopes()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->where(StatusId::getDatabaseTableColumnName(), $this->lead->getStatusId()->toNullableString())
                ->increment(Position::getDatabaseTableColumnName());
            $this->lead->setPosition(0);

            $model = LeadEloquentModel::query()->create($this->lead->forDatabaseCreate());
            $lead = Lead::fromEloquentModel($model->refresh());

            RecordActivity::for(
                type: ActivityTypeEnum::LeadCreated,
                userId: $this->createdById,
                teamId: $teamId,
                subject: $model,
                details: array_filter([
                    'name' => $lead->getDisplayName(),
                    'actor_name' => $this->createdById === null ? $this->actorName : null,
                ], fn (?string $value): bool => $value !== null),
            );

            $ownerId = $lead->getOwnerId()->toNullableString();

            if ($this->tellsOwner && $ownerId !== null && $ownerId !== $this->createdById) {
                UserEloquentModel::query()->find($ownerId)?->notify(new LeadAssignedNotification(
                    $model,
                    $this->createdById === null ? null : UserEloquentModel::query()->find($this->createdById),
                ));
            }

            return $lead;
        });
    }

    /**
     * @param  string|null  $actorName  Who added it when nobody in the team did, such as someone filling in the web form.
     */
    public static function fromLead(Lead $lead, ?string $createdById = null, bool $tellsOwner = true, ?string $actorName = null): Lead
    {
        return new self($lead, $createdById, $tellsOwner, $actorName)->handle();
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
