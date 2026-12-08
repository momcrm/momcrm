<?php

declare(strict_types=1);

namespace App\Note\Actions;

use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Lead\Actions\FindLead;
use App\Lead\Lead;
use App\Note\Note;
use App\Note\NoteCollection;
use App\Note\NoteEloquentModel;
use App\Note\Properties\CreatedAt;
use App\Note\Properties\Id;
use App\Note\Properties\SubjectId;
use App\Note\Properties\SubjectType;
use App\Note\Properties\TeamId;
use App\Shared\MorphMapKeyEnum;
use Illuminate\Database\Eloquent\Builder;

final class FindNote
{
    public static function byIdForTeam(?string $id, ?string $teamId): Note
    {
        if ($id === null || $teamId === null) {
            return Note::new();
        }

        return Note::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * A lead's or deal's notes, newest first.
     */
    public static function forSubject(MorphMapKeyEnum $type, string $subjectId, string $teamId): NoteCollection
    {
        $notes = self::query($teamId)
            ->where(SubjectType::getDatabaseTableColumnName(), $type->value)
            ->where(SubjectId::getDatabaseTableColumnName(), $subjectId)
            ->orderByDesc(CreatedAt::getDatabaseTableColumnName())
            ->orderByDesc(Id::getDatabaseTableColumnName())
            ->get();

        return Note::collect($notes->all(), 'fromEloquentModel');
    }

    /**
     * The lead or deal the note is about; an empty lead when it is gone.
     */
    public static function subjectOf(Note $note): Lead|Deal
    {
        $teamId = $note->getTeamId()->toNullableString();
        $subjectId = $note->getSubjectId()->toNullableString();

        return match ($note->getSubjectType()->toNullableEnum()) {
            MorphMapKeyEnum::Deal => FindDeal::byIdForTeam($subjectId, $teamId),
            MorphMapKeyEnum::Lead => FindLead::byIdForTeam($subjectId, $teamId),
            default => Lead::new(),
        };
    }

    /**
     * @return Builder<NoteEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return NoteEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
