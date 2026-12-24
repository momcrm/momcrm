<?php

declare(strict_types=1);

namespace App\EmailScore\Actions;

use App\EmailPreference\Properties\Email as PreferenceEmail;
use App\EmailScore\EmailScoreEloquentModel;
use App\EmailScore\Properties\Email;
use App\EmailScore\Properties\Score;
use App\EmailScore\Properties\TeamId;
use App\Shared\Types;

final class FindEmailScore
{
    /**
     * The address's score with the team, however the address is typed:
     * nought when it has earned nothing, or there is no address.
     */
    public static function forAddress(?string $teamId, ?string $email): int
    {
        $email = PreferenceEmail::normalise($email);

        if ($teamId === null || $email === null) {
            return 0;
        }

        return Types::intOrZero(
            EmailScoreEloquentModel::query()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->where(Email::getDatabaseTableColumnName(), $email)
                ->value(Score::getDatabaseTableColumnName()),
        );
    }

    /**
     * The score of each of these addresses that has earned any, by the
     * address in lower case. The others are left out.
     *
     * @param  array<array-key, string|null>  $emails
     * @return array<string, int>
     */
    public static function forAddresses(string $teamId, array $emails): array
    {
        $emails = array_values(array_unique(array_filter(array_map(PreferenceEmail::normalise(...), $emails))));

        if ($emails === []) {
            return [];
        }

        $scores = [];

        EmailScoreEloquentModel::query()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->whereIn(Email::getDatabaseTableColumnName(), $emails)
            ->where(Score::getDatabaseTableColumnName(), '>', 0)
            ->pluck(Score::getDatabaseTableColumnName(), Email::getDatabaseTableColumnName())
            ->each(function (mixed $score, mixed $email) use (&$scores): void {
                $scores[Types::string($email)] = Types::intOrZero($score);
            });

        return $scores;
    }
}
