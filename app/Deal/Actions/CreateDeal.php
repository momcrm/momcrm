<?php

declare(strict_types=1);

namespace App\Deal\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Customer\CustomerEloquentModel;
use App\Deal\Deal;
use App\Deal\DealEloquentModel;
use App\Deal\DealStatusCategoryEnum;
use App\Deal\Notifications\DealAssignedNotification;
use App\Deal\Properties\Id;
use App\Deal\Properties\Position;
use App\Deal\Properties\StatusId;
use App\Deal\Properties\TeamId;
use App\Shared\CurrencyEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;

/**
 * Adds a deal. With no status it starts in the team's default open one;
 * with no probability it takes its status's; with no currency it takes its
 * company's, or else the app's default. One added already won or lost
 * closed today. It goes to the top of its status's column on the board,
 * and the new owner is told, unless they added it themselves.
 */
final readonly class CreateDeal
{
    public function __construct(
        private Deal $deal,
        private ?string $createdById = null,
    ) {}

    public function __invoke(): Deal
    {
        return DB::transaction(function (): Deal {
            $teamId = $this->deal->getTeamId()->toString();

            if ($this->deal->getId()->isNull()) {
                $this->deal->setId(Id::generate());
            }

            if ($this->deal->getStatusId()->isNull()) {
                $this->deal->setStatusId(FindChoice::defaultForTeam($teamId, ChoiceListEnum::DealStatus, DealStatusCategoryEnum::Open->value)->getId()->toNullableString());
            }

            $status = FindChoice::byIdForTeam($this->deal->getStatusId()->toNullableString(), $teamId);

            if ($this->deal->getProbability()->isNull()) {
                $this->deal->setProbability($status->getProbability()->toNullableInteger());
            }

            if ($this->deal->getCurrency()->isNull()) {
                $customerCurrency = $this->deal->getCustomerId()->isNull()
                    ? null
                    : CustomerEloquentModel::query()->withoutGlobalScopes()->whereKey($this->deal->getCustomerId()->toString())->value('currency');

                $this->deal->setCurrency(is_string($customerCurrency) ? $customerCurrency : CurrencyEnum::default()->value);
            }

            $this->deal->setClosedOn(DealStatusCategoryEnum::isClosed($status) ? now()->toDateString() : null);

            DealEloquentModel::query()
                ->withoutGlobalScopes()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->where(StatusId::getDatabaseTableColumnName(), $this->deal->getStatusId()->toNullableString())
                ->increment(Position::getDatabaseTableColumnName());
            $this->deal->setPosition(0);

            $model = DealEloquentModel::query()->create($this->deal->forDatabaseCreate());
            $deal = Deal::fromEloquentModel($model->refresh());

            RecordActivity::for(
                type: ActivityTypeEnum::DealCreated,
                userId: $this->createdById,
                teamId: $teamId,
                subject: $model,
                details: ['name' => $deal->getDisplayName()],
            );

            $ownerId = $deal->getOwnerId()->toNullableString();

            if ($ownerId !== null && $ownerId !== $this->createdById) {
                UserEloquentModel::query()->find($ownerId)?->notify(new DealAssignedNotification(
                    $model,
                    $this->createdById === null ? null : UserEloquentModel::query()->find($this->createdById),
                ));
            }

            return $deal;
        });
    }

    public static function fromDeal(Deal $deal, ?string $createdById = null): Deal
    {
        return new self($deal, $createdById)->handle();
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
