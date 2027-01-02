<?php

declare(strict_types=1);

namespace App\Contact\Actions;

use App\Contact\Contact;
use App\Contact\ContactCollection;
use App\Contact\ContactEloquentModel;
use App\Contact\ContactListFilters;
use App\Contact\ContactRelationship;
use App\Contact\Properties\ContactRoleId;
use App\Contact\Properties\CreatedAt;
use App\Contact\Properties\CustomerId;
use App\Contact\Properties\Email;
use App\Contact\Properties\FirstName;
use App\Contact\Properties\Id;
use App\Contact\Properties\IsPrimary;
use App\Contact\Properties\LastName;
use App\Contact\Properties\PortalAccess;
use App\Contact\Properties\TeamId;
use App\Customer\CustomerEloquentModel;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldTargetEnum;
use App\EmailPreference\EmailPreferenceQuery;
use App\EmailScore\EmailScoreQuery;
use App\Shared\Calculations\CalculateColumns;
use App\Shared\Calculations\CalculatedColumn;
use App\Shared\Calculations\ColumnCalculationEnum;
use App\Shared\Table;
use App\Shared\Types;
use App\Team\Scopes\CurrentTeamScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class FindContact
{
    /**
     * Columns the contact list can sort by, mapped to database columns. The
     * company is sorted by its name, so it isn't here.
     *
     * @var array<string, string>
     */
    public const array SORTS = [
        'name' => 'first_name',
        'email' => 'email',
        'position' => 'position',
        'work_phone' => 'work_phone',
        'mobile_phone' => 'mobile_phone',
        'is_primary' => 'is_primary',
        'receives_invoices' => 'receives_invoices',
        'portal_access' => 'portal_access',
        'portal_last_seen_at' => 'portal_last_seen_at',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    /** The sort that orders contacts by their company's name. */
    public const string SORT_BY_COMPANY = 'customer';

    public static function byIdForTeam(?string $id, ?string $teamId): Contact
    {
        if ($id === null || $teamId === null) {
            return Contact::new();
        }

        return Contact::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * The team's contact with this email address, whatever its letter case.
     * Addresses are not unique, so when several contacts share one the oldest
     * is used, and the same contact is found every time. The team's contacts
     * are narrowed by the team index first, so comparing in lower case is cheap.
     */
    public static function byEmailForTeam(?string $email, string $teamId): Contact
    {
        $email = mb_strtolower(mb_trim((string) $email));

        if ($email === '') {
            return Contact::new();
        }

        return Contact::fromEloquentModel(
            self::query($teamId)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->oldest(CreatedAt::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->first(),
        );
    }

    /**
     * A page of the team's contacts with their company, by name unless
     * another sort is asked for: one of SORTS, the company's name, or a
     * custom field as `cf:<id>`. With `$customerId`, only that company's.
     *
     * @param  array<string, string>  $customFields  Filters on custom fields, by field id.
     * @param  'asc'|'desc'  $direction
     * @param  string|null  $marketing  What they said about marketing emails, as EmailPreferenceQuery takes it.
     * @param  string|null  $score  Their email score, as EmailScoreQuery takes it.
     * @param  int|null  $page  The one in the address when it isn't given.
     * @return LengthAwarePaginator<int, Contact>
     */
    public static function paginateForTeam(
        string $teamId,
        ?string $search = null,
        int $perPage = 25,
        ?string $roleId = null,
        ?bool $isPrimary = null,
        ?bool $hasPortalAccess = null,
        array $customFields = [],
        string $sort = 'name',
        string $direction = 'asc',
        ?string $customerId = null,
        ?string $marketing = null,
        ?string $score = null,
        ?int $page = null,
    ): LengthAwarePaginator {
        $fields = $customFields === [] && ! str_starts_with($sort, CustomFieldQuery::SORT_PREFIX)
            ? CustomFieldCollection::make()
            : FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact);

        return self::filtered($teamId, $search, $roleId, $isPrimary, $hasPortalAccess, $customFields, $fields, $customerId, $marketing, $score)
            ->with(ContactRelationship::Customer->value)
            ->tap(function (Builder $query) use ($fields, $sort, $direction): void {
                $customField = CustomFieldQuery::sortField($sort, $fields);

                if ($customField->isNotNull()) {
                    CustomFieldQuery::sort($query, $customField, $direction);
                } elseif ($sort === self::SORT_BY_COMPANY) {
                    $query->orderBy(
                        CustomerEloquentModel::query()
                            ->withoutGlobalScope(CurrentTeamScope::class)
                            ->select('name')
                            ->whereColumn(Table::Customers->value.'.id', CustomerId::getDatabaseTableColumnNameWithTable(Table::Contacts->value)),
                        $direction,
                    );
                } elseif ($sort !== 'name' && array_key_exists($sort, self::SORTS)) {
                    $query->orderBy(self::SORTS[$sort], $direction);
                }
            })
            ->orderBy(FirstName::getDatabaseTableColumnName(), $sort === 'name' ? $direction : 'asc')
            ->orderBy(LastName::getDatabaseTableColumnName(), $sort === 'name' ? $direction : 'asc')
            ->orderBy(Id::getDatabaseTableColumnName())
            ->paginate($perPage, page: $page)
            ->withQueryString()
            ->through(fn (ContactEloquentModel $model): Contact => Contact::fromEloquentModel($model));
    }

    /**
     * How many of the team's contacts the filters match.
     */
    public static function countForTeam(string $teamId, ContactListFilters $filters): int
    {
        return self::filteredBy($teamId, $filters)->count();
    }

    /**
     * How many different addresses the contacts the filters match can be
     * sent marketing emails at: those whose owner has not unsubscribed.
     */
    public static function countEmailableForTeam(string $teamId, ContactListFilters $filters): int
    {
        return EmailPreferenceQuery::countEmailable(self::filteredBy($teamId, $filters));
    }

    /**
     * Hands over, a batch at a time, the contacts the filters match that
     * can be sent marketing emails, each with what an email to them is
     * addressed with. Several contacts may share an address.
     *
     * @param  callable(list<array{id: string, email: string, first_name: ?string, last_name: ?string, company: ?string}>): void  $each
     */
    public static function eachEmailableForTeam(string $teamId, ContactListFilters $filters, callable $each): void
    {
        $query = self::filteredBy($teamId, $filters);
        EmailPreferenceQuery::emailable($query);

        $query->reorder()->chunkById(500, function (Collection $contacts) use ($each): void {
            $companies = CustomerEloquentModel::query()
                ->withoutGlobalScopes()
                ->whereKey($contacts->pluck(CustomerId::getDatabaseTableColumnName())->filter()->unique()->all())
                ->pluck('name', 'id');

            $each(array_values($contacts->map(fn (ContactEloquentModel $contact): array => [
                'id' => $contact->id,
                'email' => (string) $contact->email,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'company' => Types::nullableString($companies->get($contact->customer_id)),
            ])->all()));
        });
    }

    /**
     * Figures for the contact list's footer, worked out over every contact
     * the list's search and filters match. A column the list can't work a
     * figure out for, or a figure that makes no sense for it, is left out.
     *
     * @param  array<string, string>  $customFields  Filters on custom fields, by field id.
     * @param  array<string, ColumnCalculationEnum>  $calculations  By column id: one of the columns calculatedColumns() names.
     * @return array<string, int|float|string|null>
     */
    public static function calculateForTeam(
        string $teamId,
        ?string $search = null,
        ?string $roleId = null,
        ?bool $isPrimary = null,
        ?bool $hasPortalAccess = null,
        array $customFields = [],
        array $calculations = [],
        ?string $customerId = null,
        ?string $marketing = null,
        ?string $score = null,
    ): array {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact);
        $query = self::filtered($teamId, $search, $roleId, $isPrimary, $hasPortalAccess, $customFields, $fields, $customerId, $marketing, $score);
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
     * The contact list's columns a figure can be worked out for, by the
     * list's column id. A name always has a first name, so the name column
     * counts that.
     *
     * @return array<string, CalculatedColumn>
     */
    private static function calculatedColumns(CustomFieldCollection $fields): array
    {
        $columns = [
            'name' => CalculatedColumn::text('first_name'),
            'email' => CalculatedColumn::text('email'),
            'customer' => CalculatedColumn::text('customer_id'),
            'position' => CalculatedColumn::text('position'),
            'work_phone' => CalculatedColumn::text('work_phone'),
            'mobile_phone' => CalculatedColumn::text('mobile_phone'),
            'role' => CalculatedColumn::text('contact_role_id'),
            'is_primary' => CalculatedColumn::boolean('is_primary'),
            'receives_invoices' => CalculatedColumn::boolean('receives_invoices'),
            'portal_access' => CalculatedColumn::boolean('portal_access'),
            'portal_last_seen_at' => CalculatedColumn::date('portal_last_seen_at'),
            'created_at' => CalculatedColumn::date('created_at'),
            'updated_at' => CalculatedColumn::date('updated_at'),
        ];

        foreach ($fields as $field) {
            $columns[CustomFieldQuery::SORT_PREFIX.$field->getId()->toString()] = CustomFieldQuery::calculatedColumn($field);
        }

        return $columns;
    }

    /**
     * The team's contacts matching the list's search and filters, in no
     * particular order. The search looks at their name, email address and
     * company's name. With `$customerId`, only that company's.
     *
     * @param  array<string, string>  $customFields  Filters on custom fields, by field id.
     * @return Builder<ContactEloquentModel>
     */
    private static function filtered(
        string $teamId,
        ?string $search,
        ?string $roleId,
        ?bool $isPrimary,
        ?bool $hasPortalAccess,
        array $customFields,
        CustomFieldCollection $fields,
        ?string $customerId = null,
        ?string $marketing = null,
        ?string $score = null,
    ): Builder {
        return self::query($teamId)
            ->when($customerId, fn (Builder $query, string $customerId) => $query->where(CustomerId::getDatabaseTableColumnName(), $customerId))
            ->when($search, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where(FirstName::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhere(LastName::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhere(Email::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhereHas(ContactRelationship::Customer->value, fn (Builder $query) => $query
                    ->withoutGlobalScope(CurrentTeamScope::class)
                    ->where('name', 'ilike', "%{$search}%"))))
            ->when($roleId, fn (Builder $query, string $roleId) => $query->where(ContactRoleId::getDatabaseTableColumnName(), $roleId))
            ->when($isPrimary !== null, fn (Builder $query) => $query->where(IsPrimary::getDatabaseTableColumnName(), $isPrimary))
            ->when($hasPortalAccess !== null, fn (Builder $query) => $query->where(PortalAccess::getDatabaseTableColumnName(), $hasPortalAccess))
            ->when($marketing, fn (Builder $query, string $marketing) => EmailPreferenceQuery::filter($query, $marketing))
            ->when($score, fn (Builder $query, string $score) => EmailScoreQuery::filter($query, $score))
            ->tap(function (Builder $query) use ($fields, $customFields): void {
                foreach ($fields as $field) {
                    $value = $customFields[$field->getId()->toString()] ?? null;

                    if ($value !== null) {
                        CustomFieldQuery::filter($query, $field, $value);
                    }
                }
            });
    }

    /**
     * The team's contacts matching the list's filters, in no particular order.
     *
     * @return Builder<ContactEloquentModel>
     */
    private static function filteredBy(string $teamId, ContactListFilters $filters): Builder
    {
        return self::filtered(
            $teamId,
            $filters->search,
            $filters->roleId,
            $filters->isPrimary,
            $filters->hasPortalAccess,
            $filters->customFields,
            FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact),
            $filters->customerId,
            $filters->marketing,
            $filters->score,
        );
    }

    /**
     * A customer's contacts, the primary contact first.
     */
    public static function forCustomer(string $customerId, string $teamId): ContactCollection
    {
        $contacts = self::query($teamId)
            ->where(CustomerId::getDatabaseTableColumnName(), $customerId)
            ->orderByDesc(IsPrimary::getDatabaseTableColumnName())
            ->orderBy(FirstName::getDatabaseTableColumnName())
            ->get();

        return Contact::collect($contacts->all(), 'fromEloquentModel');
    }

    /**
     * Every contact in the team as id/name pairs, named "Name · Customer" so
     * people with the same name can be told apart, for pickers.
     *
     * @return Collection<int, array{id: string, name: string}>
     */
    public static function optionsForTeam(string $teamId): Collection
    {
        return self::query($teamId)
            ->with(ContactRelationship::Customer->value)
            ->orderBy(FirstName::getDatabaseTableColumnName())
            ->orderBy(LastName::getDatabaseTableColumnName())
            ->get()
            ->map(function (ContactEloquentModel $model): array {
                $contact = Contact::fromEloquentModel($model);
                $customer = $model->customer?->name;

                return [
                    'id' => $model->id,
                    'name' => $customer === null ? $contact->getFullName() : "{$contact->getFullName()} · {$customer}",
                ];
            })
            ->values();
    }

    /**
     * @return Builder<ContactEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return ContactEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
