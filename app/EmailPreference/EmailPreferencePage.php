<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Exceptions\CouldNotFindEmailPreference;
use App\Team\Actions\FindTeam;

/**
 * The public side of an email preference: the page a person reaches from
 * their own link, to say whether they want a team's marketing emails. It
 * works while the team is suspended too, since an unsubscribe always has to
 * be taken.
 */
final class EmailPreferencePage
{
    /**
     * @throws CouldNotFindEmailPreference
     */
    public static function preference(string $token): EmailPreference
    {
        $preference = FindEmailPreference::byToken($token);

        if ($preference->isNull()) {
            throw CouldNotFindEmailPreference::notFound();
        }

        return $preference;
    }

    /**
     * What the public page needs to show the preference.
     *
     * @return array{teamName: string, email: string, status: ?string}
     */
    public static function props(EmailPreference $preference): array
    {
        return [
            'teamName' => FindTeam::byId($preference->getTeamId()->toNullableString())->getName()->toString(),
            'email' => $preference->getEmail()->toString(),
            'status' => $preference->getStatus()->toNullableEnum()?->value,
        ];
    }
}
