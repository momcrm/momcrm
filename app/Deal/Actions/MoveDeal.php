<?php

declare(strict_types=1);

namespace App\Deal\Actions;

use App\Deal\Deal;
use App\Deal\DealEloquentModel;
use App\Deal\Properties\CreatedAt;
use App\Deal\Properties\Id;
use App\Deal\Properties\Position;
use App\Deal\Properties\StatusId;
use App\Deal\Properties\TeamId;
use Illuminate\Support\Facades\DB;

/**
 * Puts a deal at a place in a status's column on the board. A new status
 * is saved as any status change is, with the lost reason the deal carries.
 * The column's positions are then rewritten as 0, 1, 2… under a lock, so
 * two moves at once can't leave two cards in one place.
 */
final readonly class MoveDeal
{
    public function __construct(
        private Deal $deal,
        private string $statusId,
        private int $position,
        private ?string $movedById = null,
    ) {}

    public function __invoke(): Deal
    {
        return DB::transaction(function (): Deal {
            $dealId = $this->deal->getId()->toString();

            UpdateDeal::fromDeal($this->deal->setStatusId($this->statusId), $this->movedById);

            $column = DealEloquentModel::query()
                ->withoutGlobalScopes()
                ->where(TeamId::getDatabaseTableColumnName(), $this->deal->getTeamId()->toString())
                ->where(StatusId::getDatabaseTableColumnName(), $this->statusId)
                ->whereKeyNot($dealId)
                ->orderBy(Position::getDatabaseTableColumnName())
                ->orderByDesc(CreatedAt::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->lockForUpdate()
                ->get([Id::getDatabaseTableColumnName(), Position::getDatabaseTableColumnName()])
                ->all();

            $position = max(0, min($this->position, count($column)));
            array_splice($column, $position, 0, [null]);

            foreach ($column as $index => $model) {
                if ($model === null || $model->position !== $index) {
                    DealEloquentModel::query()
                        ->withoutGlobalScopes()
                        ->whereKey($model === null ? $dealId : $model->id)
                        ->update([Position::getDatabaseTableColumnName() => $index]);
                }
            }

            return $this->deal->setPosition($position);
        });
    }

    public static function to(Deal $deal, string $statusId, int $position, ?string $movedById = null): Deal
    {
        return new self($deal, $statusId, $position, $movedById)->handle();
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
