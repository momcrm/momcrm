<?php

declare(strict_types=1);

namespace App\Project\Actions;

use App\Project\Project;
use App\Project\ProjectCollection;
use App\Project\ProjectEloquentModel;
use App\Project\ProjectRelationship;
use App\Project\ProjectVisibility;
use App\Project\Properties\ArchivedAt;
use App\Project\Properties\CustomerId;
use App\Project\Properties\DueOn;
use App\Project\Properties\Id;
use App\Project\Properties\Name;
use App\Project\Properties\Status;
use App\Project\Properties\TeamId;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use App\Ticket\Properties\ArchivedAt as TicketArchivedAt;
use App\Ticket\Properties\ParentId as TicketParentId;
use App\Ticket\Properties\StatusId as TicketStatusId;
use App\Ticket\TicketStatusCategoryEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class FindProject
{
    /**
     * Columns the project list can sort by.
     *
     * @var array<int, string>
     */
    public const array SORTS = ['name', 'due_on', 'updated_at', 'status'];

    public static function byIdForTeam(?string $id, ?string $teamId): Project
    {
        if ($id === null || $teamId === null) {
            return Project::new();
        }

        return Project::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * A project someone may see: any open project of the team, or a restricted
     * one they are a member of.
     */
    public static function visibleByIdForTeam(?string $id, ?string $teamId, string $userId): Project
    {
        if ($id === null || $teamId === null) {
            return Project::new();
        }

        return Project::fromEloquentModel(
            self::visibleQuery($teamId, $userId)->where(Id::getDatabaseTableColumnName(), $id)->first(),
        );
    }

    /**
     * A project someone may see, with its lead, customer, group, members and
     * ticket counts, for its page; empty when they may not.
     */
    public static function withDetailsForTeam(string $id, string $teamId, string $userId): Project
    {
        return Project::fromEloquentModel(self::withListDetails(self::visibleQuery($teamId, $userId))
            ->with(ProjectRelationship::Group->value)
            ->where(Id::getDatabaseTableColumnName(), $id)
            ->first());
    }

    /**
     * The team's live projects someone may see, with their lead, customer,
     * members, labels and ticket counts, optionally only those with a label
     * or for one customer.
     */
    public static function listForTeam(string $teamId, string $userId, ?string $search = null, ?string $status = null, string $sort = 'name', string $direction = 'asc', ?string $labelId = null, ?string $customerId = null): ProjectCollection
    {
        $query = self::withListDetails(self::visibleQuery($teamId, $userId))
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->when($search, fn (Builder $query, string $search) => $query->where(Name::getDatabaseTableColumnName(), 'ilike', "%{$search}%"))
            ->when($status, fn (Builder $query, string $status) => $query->where(Status::getDatabaseTableColumnName(), $status))
            ->when($customerId, fn (Builder $query, string $customerId) => $query->where(CustomerId::getDatabaseTableColumnName(), $customerId))
            ->when($labelId, fn (Builder $query, string $labelId) => $query->whereHas(ProjectRelationship::Labels->value, fn (Builder $query) => $query->whereKey($labelId)));

        $query = match ($sort) {
            'due_on' => $query->orderByRaw($direction === 'asc' ? 'due_on is null, due_on asc' : 'due_on is null, due_on desc'),
            'updated_at' => $query->orderBy('updated_at', $direction === 'asc' ? 'asc' : 'desc'),
            'status' => $query->orderBy(Status::getDatabaseTableColumnName(), $direction === 'asc' ? 'asc' : 'desc'),
            default => $query->orderBy(Name::getDatabaseTableColumnName(), $direction === 'asc' ? 'asc' : 'desc'),
        };

        return Project::collect($query->limit(200)->get()->all());
    }

    /**
     * A customer's live projects someone may see.
     */
    public static function forCustomer(string $teamId, string $userId, string $customerId): ProjectCollection
    {
        return Project::collect(self::withListDetails(self::visibleQuery($teamId, $userId))
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->where(CustomerId::getDatabaseTableColumnName(), $customerId)
            ->orderBy(Name::getDatabaseTableColumnName())
            ->get()
            ->all());
    }

    /**
     * Archived projects someone may see, most recently archived first.
     */
    public static function archivedForTeam(string $teamId, string $userId): ProjectCollection
    {
        return Project::collect(self::withListDetails(self::visibleQuery($teamId, $userId))
            ->whereNotNull(ArchivedAt::getDatabaseTableColumnName())
            ->orderByDesc(ArchivedAt::getDatabaseTableColumnName())
            ->get()
            ->all());
    }

    /**
     * Some projects by id, in the order given, for favourites and the sidebar.
     *
     * @param  array<int, string>  $ids
     */
    public static function liveByIds(string $teamId, string $userId, array $ids): ProjectCollection
    {
        $projects = self::withListDetails(self::visibleQuery($teamId, $userId))
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->whereIn(Id::getDatabaseTableColumnName(), $ids)
            ->get()
            ->all();

        return Project::collect($projects)
            ->sortBy(fn (Project $project): int|false => array_search($project->getId()->toString(), $ids, true))
            ->values();
    }

    /**
     * The projects the sidebar lists: the most recently updated, up to a
     * handful, leaving out the ones given (those starred, which the sidebar
     * lists under Favorites).
     *
     * @param  array<int, string>  $exceptIds
     * @return Collection<int, array{id: string, name: string, hue: ?int, status: string}>
     */
    public static function forSidebar(string $teamId, string $userId, array $exceptIds = [], int $limit = 6): Collection
    {
        return self::visibleQuery($teamId, $userId)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->whereNotIn(Id::getDatabaseTableColumnName(), $exceptIds)
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get()
            ->map(self::sidebarItem(...))
            ->values();
    }

    /**
     * The live projects with the given ids that someone may see, keyed by id,
     * in the sidebar's shape.
     *
     * @param  array<int, string>  $ids
     * @return array<string, array{id: string, name: string, hue: ?int, status: string}>
     */
    public static function sidebarItemsByIds(string $teamId, string $userId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return self::visibleQuery($teamId, $userId)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->whereIn(Id::getDatabaseTableColumnName(), $ids)
            ->get()
            ->mapWithKeys(fn (ProjectEloquentModel $project): array => [$project->id => self::sidebarItem($project)])
            ->all();
    }

    /**
     * @return array{id: string, name: string, hue: ?int, status: string}
     */
    private static function sidebarItem(ProjectEloquentModel $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'hue' => $project->hue,
            'status' => $project->status,
        ];
    }

    /**
     * The team's live projects someone may see, as pickers need them: id, name,
     * colour and customer.
     *
     * @return Collection<int, array{id: string, name: string, hue: ?int, customer_id: ?string}>
     */
    public static function optionsForTeam(string $teamId, string $userId): Collection
    {
        return self::visibleQuery($teamId, $userId)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->orderBy(Name::getDatabaseTableColumnName())
            ->get()
            ->map(fn (ProjectEloquentModel $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'hue' => $project->hue,
                'customer_id' => $project->customer_id,
            ]);
    }

    /**
     * @param  Builder<ProjectEloquentModel>  $query
     * @return Builder<ProjectEloquentModel>
     */
    private static function withListDetails(Builder $query): Builder
    {
        $liveTickets = fn (Builder $query) => $query
            ->whereNull(TicketArchivedAt::getDatabaseTableColumnName())
            ->whereNull(TicketParentId::getDatabaseTableColumnName());

        return $query
            ->with([
                ProjectRelationship::Customer->value,
                ProjectRelationship::Labels->value,
                ProjectRelationship::Lead->value,
                ProjectRelationship::Members->value,
            ])
            ->withCount([
                ProjectRelationship::Tickets->value => $liveTickets,
                ProjectRelationship::Tickets->value.' as closed_tickets_count' => fn (Builder $query) => $liveTickets($query)
                    ->whereIn(TicketStatusId::getDatabaseTableColumnName(), TicketStatusCategoryEnum::Closed->statusIds()),
                ProjectRelationship::Tickets->value.' as overdue_tickets_count' => fn (Builder $query) => $liveTickets($query)
                    ->whereIn(TicketStatusId::getDatabaseTableColumnName(), TicketStatusCategoryEnum::Open->statusIds())
                    ->where(DueOn::getDatabaseTableColumnName(), '<', now()->toDateString()),
            ]);
    }

    /**
     * @return Builder<ProjectEloquentModel>
     */
    private static function visibleQuery(string $teamId, string $userId): Builder
    {
        $query = self::query($teamId);
        ProjectVisibility::constrainProjects($query->getQuery(), $userId, Table::Projects->value);

        return $query;
    }

    /**
     * @return Builder<ProjectEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return ProjectEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
