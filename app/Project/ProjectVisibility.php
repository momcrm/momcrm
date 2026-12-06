<?php

declare(strict_types=1);

namespace App\Project;

use App\Shared\MorphMapKeyEnum;
use App\Shared\Table;
use App\TeamUser\TeamRoleEnum;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\Builder;

/**
 * Who may see what in members-only projects. An open project is visible to the
 * whole team; a restricted one to its members and to the team's owners and
 * admins. A ticket in a restricted project is visible to whoever may see the
 * project and to whoever it is assigned to.
 */
final class ProjectVisibility
{
    /**
     * Limits a projects query to the ones someone may see. The owners and
     * admins of a project's team see it whether or not they are members.
     */
    public static function constrainProjects(QueryBuilder $query, string $userId, string $table = 'projects'): void
    {
        $query->where(fn (QueryBuilder $query) => $query
            ->where("{$table}.visibility", ProjectVisibilityEnum::Open->value)
            ->orWhereExists(fn (Builder $members) => $members
                ->selectRaw('1')
                ->from(Table::ProjectUser->value)
                ->whereColumn(Table::ProjectUser->value.'.project_id', "{$table}.id")
                ->where(Table::ProjectUser->value.'.user_id', $userId))
            ->orWhereExists(fn (Builder $managers) => $managers
                ->selectRaw('1')
                ->from(Table::TeamUser->value)
                ->whereColumn(Table::TeamUser->value.'.team_id', "{$table}.team_id")
                ->where(Table::TeamUser->value.'.user_id', $userId)
                ->whereIn(Table::TeamUser->value.'.role', [TeamRoleEnum::Owner->value, TeamRoleEnum::Admin->value])));
    }

    /**
     * Limits a tickets query to the ones someone may see.
     */
    public static function constrainTickets(QueryBuilder $query, string $userId, string $table = 'tickets'): void
    {
        $query->where(fn (QueryBuilder $query) => $query
            ->whereNull("{$table}.project_id")
            ->orWhere("{$table}.assignee_id", $userId)
            ->orWhereIn("{$table}.project_id", fn (Builder $projects) => self::visibleProjectIds($projects, $userId)));
    }

    /**
     * Leaves out activity about projects, and tickets in projects, someone may not see.
     */
    public static function constrainActivities(QueryBuilder $query, string $userId): void
    {
        $query
            ->where(fn (QueryBuilder $query) => $query
                ->where('subject_type', '!=', MorphMapKeyEnum::Project->value)
                ->orWhereNull('subject_type')
                ->orWhereIn('subject_id', fn (Builder $projects) => self::visibleProjectIds($projects, $userId)))
            ->where(fn (QueryBuilder $query) => $query
                ->where('subject_type', '!=', MorphMapKeyEnum::Ticket->value)
                ->orWhereNull('subject_type')
                ->orWhereIn('subject_id', function (Builder $tickets) use ($userId): void {
                    $tickets->select('id')->from(Table::Tickets->value);
                    self::constrainTickets($tickets, $userId);
                }));
    }

    /**
     * Limits a milestones query to those of projects someone may see.
     */
    public static function constrainMilestones(QueryBuilder $query, string $userId, string $table = 'milestones'): void
    {
        $query->whereIn("{$table}.project_id", fn (Builder $projects) => self::visibleProjectIds($projects, $userId));
    }

    private static function visibleProjectIds(Builder $projects, string $userId): void
    {
        $projects->select('id')->from(Table::Projects->value);
        self::constrainProjects($projects, $userId);
    }
}
