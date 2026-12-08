<?php

declare(strict_types=1);

namespace App\Lead\Actions;

use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use App\Lead\Properties\CreatedAt;
use App\Lead\Properties\Id;
use App\Lead\Properties\Position;
use App\Lead\Properties\StatusId;
use App\Lead\Properties\TeamId;
use Illuminate\Support\Facades\DB;

/**
 * Puts a lead at a place in a status's column on the board. A new status
 * is saved as any status change is, with the lost reason the lead carries.
 * The column's positions are then rewritten as 0, 1, 2… under a lock, so
 * two moves at once can't leave two cards in one place.
 */
final readonly class MoveLead
{
    public function __construct(
        private Lead $lead,
        private string $statusId,
        private int $position,
        private ?string $movedById = null,
    ) {}

    public function __invoke(): Lead
    {
        return DB::transaction(function (): Lead {
            $leadId = $this->lead->getId()->toString();

            UpdateLead::fromLead($this->lead->setStatusId($this->statusId), $this->movedById);

            $column = LeadEloquentModel::query()
                ->withoutGlobalScopes()
                ->where(TeamId::getDatabaseTableColumnName(), $this->lead->getTeamId()->toString())
                ->where(StatusId::getDatabaseTableColumnName(), $this->statusId)
                ->whereKeyNot($leadId)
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
                    LeadEloquentModel::query()
                        ->withoutGlobalScopes()
                        ->whereKey($model === null ? $leadId : $model->id)
                        ->update([Position::getDatabaseTableColumnName() => $index]);
                }
            }

            return $this->lead->setPosition($position);
        });
    }

    public static function to(Lead $lead, string $statusId, int $position, ?string $movedById = null): Lead
    {
        return new self($lead, $statusId, $position, $movedById)->handle();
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
