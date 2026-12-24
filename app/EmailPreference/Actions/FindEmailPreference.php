<?php

declare(strict_types=1);

namespace App\EmailPreference\Actions;

use App\EmailPreference\EmailPreference;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\Properties\Email;
use App\EmailPreference\Properties\Status;
use App\EmailPreference\Properties\TeamId;
use App\EmailPreference\Properties\Token;
use App\Shared\Types;

final class FindEmailPreference
{
    /**
     * The preference with this public address; empty if there is none.
     */
    public static function byToken(string $token): EmailPreference
    {
        return EmailPreference::fromEloquentModel(
            EmailPreferenceEloquentModel::query()->where(Token::getDatabaseTableColumnName(), $token)->first(),
        );
    }

    /**
     * What the team knows about emailing this address, however it is
     * typed; empty when nothing has been said or asked yet.
     */
    public static function forAddress(?string $teamId, ?string $email): EmailPreference
    {
        $email = Email::normalise($email);

        if ($teamId === null || $email === null) {
            return EmailPreference::new();
        }

        return EmailPreference::fromEloquentModel(
            EmailPreferenceEloquentModel::query()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->where(Email::getDatabaseTableColumnName(), $email)
                ->first(),
        );
    }

    /**
     * The status of each of these addresses that has one, by the address in
     * lower case. Addresses nobody has said anything about are left out.
     *
     * @param  array<array-key, string|null>  $emails
     * @return array<string, string>
     */
    public static function statusesForTeam(string $teamId, array $emails): array
    {
        $emails = array_values(array_unique(array_filter(array_map(Email::normalise(...), $emails))));

        if ($emails === []) {
            return [];
        }

        $statuses = [];

        EmailPreferenceEloquentModel::query()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->whereIn(Email::getDatabaseTableColumnName(), $emails)
            ->whereNotNull(Status::getDatabaseTableColumnName())
            ->pluck(Status::getDatabaseTableColumnName(), Email::getDatabaseTableColumnName())
            ->each(function (mixed $status, mixed $email) use (&$statuses): void {
                $statuses[Types::string($email)] = Types::string($status);
            });

        return $statuses;
    }
}
