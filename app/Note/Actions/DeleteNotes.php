<?php

declare(strict_types=1);

namespace App\Note\Actions;

use App\Note\NoteEloquentModel;
use App\Note\Properties\SubjectId;
use App\Note\Properties\SubjectType;
use App\Shared\MorphMapKeyEnum;

/**
 * Deletes every note of a lead or deal, as the record itself is deleted.
 */
final class DeleteNotes
{
    public static function for(MorphMapKeyEnum $type, string $subjectId): void
    {
        NoteEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(SubjectType::getDatabaseTableColumnName(), $type->value)
            ->where(SubjectId::getDatabaseTableColumnName(), $subjectId)
            ->delete();
    }
}
