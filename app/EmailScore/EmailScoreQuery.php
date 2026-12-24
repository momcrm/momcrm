<?php

declare(strict_types=1);

namespace App\EmailScore;

use App\EmailPreference\EmailPreferenceQuery;
use App\EmailScore\Properties\Email;
use App\EmailScore\Properties\Score;
use App\EmailScore\Properties\TeamId;
use App\Shared\Table;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;

/**
 * Narrows a list of leads or contacts by their email score. A record is
 * matched to a score by its address in lower case, as it is to what the
 * person said about marketing emails.
 */
final class EmailScoreQuery
{
    /**
     * The query string key the filter arrives under: `score=10` for a
     * score of ten or more, `score=none` for no score at all.
     */
    public const string FILTER = 'score';

    /**
     * Picks records that have earned nothing, and records with no address.
     */
    public const string NONE = 'none';

    /**
     * The highest score a list can be narrowed to.
     */
    public const int MAX = 100000;

    /**
     * The filter as asked for, or null when it makes no sense.
     */
    public static function accepts(mixed $value): ?string
    {
        if ($value === self::NONE) {
            return self::NONE;
        }

        if (! is_string($value) || ! ctype_digit($value) || strlen($value) > 6) {
            return null;
        }

        $score = (int) $value;

        return $score >= 1 && $score <= self::MAX ? (string) $score : null;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  string  $value  What accepts() let through.
     */
    public static function filter(Builder $query, string $value): void
    {
        if ($value === self::NONE) {
            $query->whereNotExists(fn (QueryBuilder $scores) => self::scoresOf($query, $scores, 1));

            return;
        }

        $query->whereExists(fn (QueryBuilder $scores) => self::scoresOf($query, $scores, (int) $value));
    }

    /**
     * The outer query's record's score, when it is at least so much: its
     * team's, for its address.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    private static function scoresOf(Builder $query, QueryBuilder $scores, int $atLeast): QueryBuilder
    {
        return $scores
            ->selectRaw('1')
            ->from(Table::EmailScores->value)
            ->whereColumn(TeamId::getDatabaseTableColumnNameWithTable(Table::EmailScores), $query->getModel()->qualifyColumn('team_id'))
            ->where(Email::getDatabaseTableColumnNameWithTable(Table::EmailScores), new Expression(EmailPreferenceQuery::address($query)))
            ->where(Score::getDatabaseTableColumnNameWithTable(Table::EmailScores), '>=', $atLeast);
    }
}
