<?php

declare(strict_types=1);

namespace App\Auth;

use App\TeamInvitation\Actions\FindTeamInvitation;
use App\User\UserEloquentModel;

/**
 * Who may make a new account. With MOMCRM_OPEN_SIGNUP anyone may; otherwise
 * only an address a team has invited, or whoever makes the very first account
 * on an install with no users yet. A customer's contact signing in to the
 * portal is not signing up, so is never asked.
 */
final class SignUp
{
    /**
     * Whether anyone at all may make an account, so the pages can offer it.
     */
    public static function isOpenToAnyone(): bool
    {
        return config('app.open_signup') === true
            || UserEloquentModel::query()->doesntExist();
    }

    /**
     * Whether whoever proved this address may make an account with it.
     */
    public static function allowsEmail(string $email): bool
    {
        return self::isOpenToAnyone() || FindTeamInvitation::existsPendingForEmail($email);
    }
}
