<?php

declare(strict_types=1);

namespace App\Lead\Actions;

use App\Choice\ChoiceEloquentModel;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldTargetEnum;
use App\EmailPreference\EmailPreferenceQuery;
use App\EmailScore\EmailScoreQuery;
use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use App\Lead\LeadListFilters;
use App\Lead\Properties\ConvertedAt;
use App\Lead\Properties\CreatedAt;
use App\Lead\Properties\Email;
use App\Lead\Properties\FirstName;
use App\Lead\Properties\Id;
use App\Lead\Properties\LastName;
use App\Lead\Properties\Organization;
use App\Lead\Properties\OwnerId;
use App\Lead\Properties\Position;
use App\Lead\Properties\SourceId;
use App\Lead\Properties\StatusId;
use App\Lead\Properties\TeamId;
use App\Shared\Calculations\CalculateColumns;
use App\Shared\Calculations\CalculatedColumn;
use App\Shared\Calculations\ColumnCalculationEnum;
use App\Shared\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class FindLead
{
    /**
     * Columns the lead list can sort by, mapped to database columns. The
     * name sorts by first name, then last name, then organisation; the
     * status sorts by the status's place in the team's list.
     *
     * @var array<string, string>
     */
    public const array SORTS = [
        'name' => 'first_name',
        'email' => 'email',
        'mobile_phone' => 'mobile_phone',
        'phone' => 'phone',
        'job_title' => 'job_title',
        'organization' => 'organization',
        'website' => 'website',
        'employees' => 'employees',
        'annual_revenue' => 'annual_revenue_in_cents',
        'industry' => 'industry',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    /** The board's order: each status column by its cards' positions. */
    public const string BOARD_SORT = 'position';

    /** The sorts that order leads by a choice's place in the team's list. */
    public const array CHOICE_SORTS = [
        'status' => 'status_id',
        'source' => 'source_id',
    ];

    public static function byIdForTeam(?string $id, ?string $teamId): Lead
    {
        if ($id === null || $teamId === null) {
            return Lead::new();
        }

        return Lead::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * Whether the sort is one the lead list knows: one of SORTS or
     * CHOICE_SORTS, or a custom field as `cf:<id>`.
     */
    public static function isKnownSort(string $sort, CustomFieldCollection $fields): bool
    {
        return array_key_exists($sort, self::SORTS)
            || array_key_exists($sort, self::CHOICE_SORTS)
            || CustomFieldQuery::sortField($sort, $fields)->isNotNull();
    }

    /**
     * A page of the team's leads matching the filters, newest first unless
     * another sort is asked for. BOARD_SORT orders them by their place on
     * the board, newest first among equals.
     *
     * @param  'asc'|'desc'  $direction
     * @param  int|null  $page  The one in the address when it isn't given.
     * @return LengthAwarePaginator<int, Lead>
     */
    public static function paginateForTeam(
        string $teamId,
        LeadListFilters $filters,
        string $sort = 'created_at',
        string $direction = 'desc',
        int $perPage = 50,
        ?int $page = null,
    ): LengthAwarePaginator {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead);

        return self::filtered($teamId, $filters, $fields)
            ->tap(function (Builder $query) use ($fields, $sort, $direction): void {
                $customField = CustomFieldQuery::sortField($sort, $fields);

                if ($sort === self::BOARD_SORT) {
                    $query->orderBy(Position::getDatabaseTableColumnName());
                } elseif ($customField->isNotNull()) {
                    CustomFieldQuery::sort($query, $customField, $direction);
                } elseif (array_key_exists($sort, self::CHOICE_SORTS)) {
                    $query->orderBy(
                        ChoiceEloquentModel::query()
                            ->withoutGlobalScopes()
                            ->select('position')
                            ->whereColumn(Table::Choices->value.'.id', Table::Leads->value.'.'.self::CHOICE_SORTS[$sort]),
                        $direction,
                    );
                } elseif ($sort === 'name') {
                    $query->orderBy(FirstName::getDatabaseTableColumnName(), $direction)
                        ->orderBy(LastName::getDatabaseTableColumnName(), $direction)
                        ->orderBy(Organization::getDatabaseTableColumnName(), $direction);
                } elseif (array_key_exists($sort, self::SORTS)) {
                    $query->orderBy(self::SORTS[$sort], $direction);
                }
            })
            ->orderByDesc(CreatedAt::getDatabaseTableColumnName())
            ->orderBy(Id::getDatabaseTableColumnName())
            ->paginate($perPage, page: $page)
            ->withQueryString()
            ->through(fn (LeadEloquentModel $model): Lead => Lead::fromEloquentModel($model));
    }

    /**
     * How many of the team's leads the filters match.
     */
    public static function countForTeam(string $teamId, LeadListFilters $filters): int
    {
        return self::filtered($teamId, $filters, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead))->count();
    }

    /**
     * How many different addresses the leads the filters match can be sent
     * marketing emails at: those whose owner has not unsubscribed.
     */
    public static function countEmailableForTeam(string $teamId, LeadListFilters $filters): int
    {
        return EmailPreferenceQuery::countEmailable(
            self::filtered($teamId, $filters, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead)),
        );
    }

    /**
     * Hands over, a batch at a time, the leads the filters match that can
     * be sent marketing emails, each with what an email to them is
     * addressed with. Several leads may share an address.
     *
     * @param  callable(list<array{id: string, email: string, first_name: ?string, last_name: ?string, company: ?string}>): void  $each
     */
    public static function eachEmailableForTeam(string $teamId, LeadListFilters $filters, callable $each): void
    {
        $query = self::filtered($teamId, $filters, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead));
        EmailPreferenceQuery::emailable($query);

        $query->reorder()->chunkById(500, function (Collection $leads) use ($each): void {
            $each(array_values($leads->map(fn (LeadEloquentModel $lead): array => [
                'id' => $lead->id,
                'email' => (string) $lead->email,
                'first_name' => $lead->first_name,
                'last_name' => $lead->last_name,
                'company' => $lead->organization,
            ])->all()));
        });
    }

    /**
     * Figures for the lead list's footer, worked out over every lead the
     * list's search and filters match. A column the list can't work a figure
     * out for, or a figure that makes no sense for it, is left out.
     *
     * @param  array<string, ColumnCalculationEnum>  $calculations  By column id.
     * @return array<string, int|float|string|null>
     */
    public static function calculateForTeam(string $teamId, LeadListFilters $filters, array $calculations): array
    {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead);
        $query = self::filtered($teamId, $filters, $fields);
        $columns = self::calculatedColumns($fields);
        $asked = [];

        foreach ($calculations as $columnId => $calculation) {
            $column = $columns[$columnId] ?? null;

            if ($column !== null && $calculation->appliesTo($column->kind)) {
                $asked[$columnId] = [$column, $calculation];
            }
        }

        return CalculateColumns::over($query, $asked);
    }

    /**
     * The lead list's columns a figure can be worked out for, by the list's
     * column id. The name counts every lead, since a lead may have no first
     * name.
     *
     * @return array<string, CalculatedColumn>
     */
    private static function calculatedColumns(CustomFieldCollection $fields): array
    {
        $columns = [
            'name' => CalculatedColumn::text('id'),
            'email' => CalculatedColumn::text('email'),
            'mobile_phone' => CalculatedColumn::text('mobile_phone'),
            'phone' => CalculatedColumn::text('phone'),
            'job_title' => CalculatedColumn::text('job_title'),
            'organization' => CalculatedColumn::text('organization'),
            'website' => CalculatedColumn::text('website'),
            'employees' => CalculatedColumn::text('employees'),
            'annual_revenue' => CalculatedColumn::number('annual_revenue_in_cents / 100.0'),
            'industry' => CalculatedColumn::text('industry'),
            'status' => CalculatedColumn::text('status_id'),
            'source' => CalculatedColumn::text('source_id'),
            'owner' => CalculatedColumn::text('owner_id'),
            'created_at' => CalculatedColumn::date('created_at'),
            'updated_at' => CalculatedColumn::date('updated_at'),
        ];

        foreach ($fields as $field) {
            $columns[CustomFieldQuery::SORT_PREFIX.$field->getId()->toString()] = CustomFieldQuery::calculatedColumn($field);
        }

        return $columns;
    }

    /**
     * The team's leads matching the list's search and filters, in no
     * particular order. The search looks at the person's name, email
     * address and organisation. Converted leads are left out unless asked for.
     *
     * @return Builder<LeadEloquentModel>
     */
    private static function filtered(string $teamId, LeadListFilters $filters, CustomFieldCollection $fields): Builder
    {
        return self::query($teamId)
            ->when($filters->search, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where(FirstName::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhere(LastName::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhere(Email::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhere(Organization::getDatabaseTableColumnName(), 'ilike', "%{$search}%")))
            ->when($filters->statusId, fn (Builder $query, string $statusId) => $query->where(StatusId::getDatabaseTableColumnName(), $statusId))
            ->when($filters->sourceId, fn (Builder $query, string $sourceId) => $query->where(SourceId::getDatabaseTableColumnName(), $sourceId))
            ->when($filters->ownerId === LeadListFilters::NOBODY, fn (Builder $query) => $query->whereNull(OwnerId::getDatabaseTableColumnName()))
            ->when($filters->ownerId !== null && $filters->ownerId !== LeadListFilters::NOBODY, fn (Builder $query) => $query->where(OwnerId::getDatabaseTableColumnName(), $filters->ownerId))
            ->when($filters->converted === null, fn (Builder $query) => $query->whereNull(ConvertedAt::getDatabaseTableColumnName()))
            ->when($filters->converted === LeadListFilters::CONVERTED_ONLY, fn (Builder $query) => $query->whereNotNull(ConvertedAt::getDatabaseTableColumnName()))
            ->when($filters->marketing, fn (Builder $query, string $marketing) => EmailPreferenceQuery::filter($query, $marketing))
            ->when($filters->score, fn (Builder $query, string $score) => EmailScoreQuery::filter($query, $score))
            ->tap(function (Builder $query) use ($fields, $filters): void {
                foreach ($fields as $field) {
                    $value = $filters->customFields[$field->getId()->toString()] ?? null;

                    if ($value !== null) {
                        CustomFieldQuery::filter($query, $field, $value);
                    }
                }
            });
    }

    /**
     * @return Builder<LeadEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return LeadEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
