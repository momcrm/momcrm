<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\EmailPreference\Properties\Email;
use App\EmailPreference\Properties\Status;
use App\EmailPreference\Properties\TeamId;
use App\Shared\Table;
use App\Shared\Types;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use LogicException;

/**
 * Narrows a list of leads or contacts by what the people behind their
 * addresses said about marketing emails. A record is matched to a preference
 * by its address in lower case.
 */
final class EmailPreferenceQuery
{
    /**
     * The query string key the filter arrives under:
     * `marketing=subscribed`, `unsubscribed` or `none`.
     */
    public const string FILTER = 'marketing';

    /**
     * Picks records whose address nobody has said anything about, and
     * records with no address.
     */
    public const string NONE = 'none';

    /**
     * The filter as asked for, or null when it makes no sense.
     */
    public static function accepts(mixed $value): ?string
    {
        return is_string($value) && ($value === self::NONE || EmailPreferenceStatusEnum::tryFrom($value) !== null) ? $value : null;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function filter(Builder $query, string $value): void
    {
        if ($value === self::NONE) {
            $query->whereNotExists(fn (QueryBuilder $preferences) => self::preferencesOf($query, $preferences)
                ->whereNotNull(Status::getDatabaseTableColumnNameWithTable(Table::EmailPreferences)));

            return;
        }

        $query->whereExists(fn (QueryBuilder $preferences) => self::preferencesOf($query, $preferences)
            ->where(Status::getDatabaseTableColumnNameWithTable(Table::EmailPreferences), $value));
    }

    /**
     * Only the records that can be sent marketing emails: those with an
     * address whose owner has not unsubscribed.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function emailable(Builder $query): void
    {
        $email = $query->getModel()->qualifyColumn('email');

        $query
            ->whereNotNull($email)
            ->where($email, '!=', '')
            ->whereNotExists(fn (QueryBuilder $preferences) => self::preferencesOf($query, $preferences)
                ->where(Status::getDatabaseTableColumnNameWithTable(Table::EmailPreferences), EmailPreferenceStatusEnum::Unsubscribed->value));
    }

    /**
     * How many different addresses the records can be sent marketing emails
     * at: several records with one address count once.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function countEmailable(Builder $query): int
    {
        $query = clone $query;
        self::emailable($query);

        return Types::int($query->toBase()->reorder()->selectRaw('COUNT(DISTINCT '.self::address($query).') AS addresses')->value('addresses'));
    }

    /**
     * The address a record's preference is kept under, as SQL: in lower
     * case, with no space around it.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return literal-string
     */
    private static function address(Builder $query): string
    {
        return match ($query->getModel()->getTable()) {
            Table::Leads->value => 'LOWER(TRIM(leads.email))',
            Table::Contacts->value => 'LOWER(TRIM(contacts.email))',
            default => throw new LogicException('Email preferences are kept for leads and contacts only.'),
        };
    }

    /**
     * The preferences of the outer query's record: its team's, for its address.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    private static function preferencesOf(Builder $query, QueryBuilder $preferences): QueryBuilder
    {
        return $preferences
            ->selectRaw('1')
            ->from(Table::EmailPreferences->value)
            ->whereColumn(TeamId::getDatabaseTableColumnNameWithTable(Table::EmailPreferences), $query->getModel()->qualifyColumn('team_id'))
            ->where(Email::getDatabaseTableColumnNameWithTable(Table::EmailPreferences), new Expression(self::address($query)));
    }
}
