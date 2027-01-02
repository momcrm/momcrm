<?php

declare(strict_types=1);

namespace App\Article\Actions;

use App\Article\Article;
use App\Article\ArticleCollection;
use App\Article\ArticleEloquentModel;
use App\Article\ArticleRelationship;
use App\Article\ArticleStatusEnum;
use App\Article\ArticleVisibility;
use App\Article\Properties\ArchivedAt;
use App\Article\Properties\BodyText;
use App\Article\Properties\CategoryId;
use App\Article\Properties\Classification;
use App\Article\Properties\CustomerId;
use App\Article\Properties\Id;
use App\Article\Properties\NextReviewOn;
use App\Article\Properties\Status;
use App\Article\Properties\Summary;
use App\Article\Properties\TeamId;
use App\Article\Properties\Title;
use App\Article\Properties\UpdatedAt;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads a team's articles, only ever the ones the person asking may read.
 */
final class FindArticle
{
    /** The list's status filter for archived articles, whatever their status. */
    public const string ARCHIVED = 'archived';

    /** Columns the list can be sorted by. */
    public const array SORTS = ['title', 'updated'];

    /**
     * One article, archived or not; empty when it isn't the team's or the
     * person may not read it.
     */
    public static function visibleByIdForTeam(?string $id, ?string $teamId, string $userId): Article
    {
        if ($id === null || $teamId === null) {
            return Article::new();
        }

        return Article::fromEloquentModel(
            self::visible($teamId, $userId)
                ->with([ArticleRelationship::Author->value, ArticleRelationship::Customer->value, ArticleRelationship::EditedBy->value, ArticleRelationship::Labels->value])
                ->where(Id::getDatabaseTableColumnName(), $id)
                ->first(),
        );
    }

    /**
     * The articles list. Archived articles show only under their own filter.
     *
     * @param  list<string>|null  $categoryIds  a category and the ones under it
     * @param  int|null  $page  The one in the address when it isn't given.
     * @return LengthAwarePaginator<int, Article>
     */
    public static function paginateVisible(
        string $teamId,
        string $userId,
        ?string $search = null,
        ?string $status = null,
        ?string $classification = null,
        ?array $categoryIds = null,
        ?string $labelId = null,
        bool $isReviewDue = false,
        ?string $customerId = null,
        string $sort = 'updated',
        string $direction = 'desc',
        int $perPage = 25,
        ?int $page = null,
    ): LengthAwarePaginator {
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return self::visible($teamId, $userId)
            ->with([ArticleRelationship::Author->value, ArticleRelationship::Customer->value, ArticleRelationship::Labels->value])
            ->when(
                $status === self::ARCHIVED,
                fn (Builder $query) => $query->whereNotNull(ArchivedAt::getDatabaseTableColumnName()),
                fn (Builder $query) => $query->whereNull(ArchivedAt::getDatabaseTableColumnName()),
            )
            ->when(ArticleStatusEnum::tryFrom((string) $status), fn (Builder $query, ArticleStatusEnum $status) => $query->where(Status::getDatabaseTableColumnName(), $status->value))
            ->when($classification, fn (Builder $query, string $classification) => $query->where(Classification::getDatabaseTableColumnName(), $classification))
            ->when($search, fn (Builder $query, string $search) => self::matching($query, $search))
            ->when($categoryIds, fn (Builder $query, array $categoryIds) => $query->whereIn(CategoryId::getDatabaseTableColumnName(), $categoryIds))
            ->when($labelId, fn (Builder $query, string $labelId) => $query->whereHas(ArticleRelationship::Labels->value, fn (Builder $query) => $query->whereKey($labelId)))
            ->when($customerId, fn (Builder $query, string $customerId) => $query->where(CustomerId::getDatabaseTableColumnName(), $customerId))
            ->when($isReviewDue, fn (Builder $query) => $query->whereDate(NextReviewOn::getDatabaseTableColumnName(), '<=', CarbonImmutable::today()))
            ->when(
                $sort === 'title',
                fn (Builder $query) => $query->orderBy(Title::getDatabaseTableColumnName(), $direction),
                fn (Builder $query) => $query->orderBy(UpdatedAt::getDatabaseTableColumnName(), $direction),
            )
            ->orderBy(Id::getDatabaseTableColumnName())
            ->paginate($perPage, page: $page)
            ->withQueryString()
            ->through(fn (ArticleEloquentModel $model): Article => Article::fromEloquentModel($model));
    }

    /**
     * How many of a customer's articles, not archived, the person may read.
     */
    public static function countVisibleForCustomer(string $teamId, string $userId, string $customerId): int
    {
        return self::visible($teamId, $userId)
            ->where(CustomerId::getDatabaseTableColumnName(), $customerId)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->count();
    }

    /**
     * Articles that aren't archived whose title, summary or body has the
     * term, most recently changed first; for the command palette.
     */
    public static function searchVisible(string $teamId, string $userId, string $term, int $limit): ArticleCollection
    {
        return Article::collect(
            self::visible($teamId, $userId)
                ->whereNull(ArchivedAt::getDatabaseTableColumnName())
                ->tap(fn (Builder $query) => self::matching($query, $term))
                ->latest(UpdatedAt::getDatabaseTableColumnName())
                ->limit($limit)
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    /**
     * @param  Builder<ArticleEloquentModel>  $query
     * @return Builder<ArticleEloquentModel>
     */
    private static function matching(Builder $query, string $search): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where(Title::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
            ->orWhere(Summary::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
            ->orWhere(BodyText::getDatabaseTableColumnName(), 'ilike', "%{$search}%"));
    }

    /**
     * @return Builder<ArticleEloquentModel>
     */
    private static function visible(string $teamId, string $userId): Builder
    {
        return ArticleVisibility::apply(
            ArticleEloquentModel::query()
                ->withoutGlobalScope(CurrentTeamScope::class)
                ->where(TeamId::getDatabaseTableColumnName(), $teamId),
            $teamId,
            $userId,
        );
    }
}
