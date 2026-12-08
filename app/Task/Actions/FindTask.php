<?php

declare(strict_types=1);

namespace App\Task\Actions;

use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Lead\Actions\FindLead;
use App\Lead\Lead;
use App\Shared\MorphMapKeyEnum;
use App\Task\Properties\CompletedAt;
use App\Task\Properties\CreatedAt;
use App\Task\Properties\DueOn;
use App\Task\Properties\Id;
use App\Task\Properties\Status;
use App\Task\Properties\SubjectId;
use App\Task\Properties\SubjectType;
use App\Task\Properties\TeamId;
use App\Task\Task;
use App\Task\TaskCollection;
use App\Task\TaskEloquentModel;
use App\Task\TaskStatusEnum;
use Illuminate\Database\Eloquent\Builder;

final class FindTask
{
    public static function byIdForTeam(?string $id, ?string $teamId): Task
    {
        if ($id === null || $teamId === null) {
            return Task::new();
        }

        return Task::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * A lead's or deal's tasks: open ones first, soonest due first and
     * those with no day last, then closed ones, most recently done first.
     */
    public static function forSubject(MorphMapKeyEnum $type, string $subjectId, string $teamId): TaskCollection
    {
        $tasks = self::query($teamId)
            ->where(SubjectType::getDatabaseTableColumnName(), $type->value)
            ->where(SubjectId::getDatabaseTableColumnName(), $subjectId)
            ->orderByRaw("CASE WHEN status IN ('done', 'canceled') THEN 1 ELSE 0 END")
            ->orderByRaw('due_on IS NULL')
            ->orderBy(DueOn::getDatabaseTableColumnName())
            ->orderByDesc(CompletedAt::getDatabaseTableColumnName())
            ->orderBy(CreatedAt::getDatabaseTableColumnName())
            ->orderBy(Id::getDatabaseTableColumnName())
            ->get();

        return Task::collect($tasks->all(), 'fromEloquentModel');
    }

    /**
     * How many open tasks each of these leads or deals has, by id; those
     * with none are left out.
     *
     * @param  array<int, string>  $subjectIds
     * @return array<string, int>
     */
    public static function openCountsFor(MorphMapKeyEnum $type, array $subjectIds): array
    {
        if ($subjectIds === []) {
            return [];
        }

        $tasks = TaskEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(SubjectType::getDatabaseTableColumnName(), $type->value)
            ->whereIn(SubjectId::getDatabaseTableColumnName(), $subjectIds)
            ->whereIn(Status::getDatabaseTableColumnName(), TaskStatusEnum::openValues())
            ->get([SubjectId::getDatabaseTableColumnName()]);
        $counts = [];

        foreach ($tasks as $task) {
            $counts[$task->subject_id] = ($counts[$task->subject_id] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * The lead or deal the task is for; an empty lead when it is gone.
     */
    public static function subjectOf(Task $task): Lead|Deal
    {
        $teamId = $task->getTeamId()->toNullableString();
        $subjectId = $task->getSubjectId()->toNullableString();

        return match ($task->getSubjectType()->toNullableEnum()) {
            MorphMapKeyEnum::Deal => FindDeal::byIdForTeam($subjectId, $teamId),
            MorphMapKeyEnum::Lead => FindLead::byIdForTeam($subjectId, $teamId),
            default => Lead::new(),
        };
    }

    /**
     * @return Builder<TaskEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return TaskEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
