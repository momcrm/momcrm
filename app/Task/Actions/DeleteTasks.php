<?php

declare(strict_types=1);

namespace App\Task\Actions;

use App\Shared\MorphMapKeyEnum;
use App\Task\Properties\SubjectId;
use App\Task\Properties\SubjectType;
use App\Task\TaskEloquentModel;

/**
 * Deletes every task of a lead or deal, as the record itself is deleted.
 */
final class DeleteTasks
{
    public static function for(MorphMapKeyEnum $type, string $subjectId): void
    {
        TaskEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(SubjectType::getDatabaseTableColumnName(), $type->value)
            ->where(SubjectId::getDatabaseTableColumnName(), $subjectId)
            ->delete();
    }
}
