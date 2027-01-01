<?php

declare(strict_types=1);

namespace App\Auth;

use App\Team\Actions\FindTeam;
use Carbon\CarbonInterval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

/**
 * Whether someone confirmed it's them a moment ago, in one of the ways
 * ConfirmationMethods allows. Revealing a secret, changing how an account
 * signs in and deleting it need it.
 */
final class RecentConfirmation
{
    public static function has(Request $request, ConfirmationPurposeEnum $purpose = ConfirmationPurposeEnum::Account): bool
    {
        $confirmedAt = $request->session()->get(AuthSession::PASSWORD_CONFIRMED_AT, 0);
        $secondsAgo = Date::now()->unix() - (is_int($confirmedAt) ? $confirmedAt : 0);

        return $secondsAgo <= self::seconds($request, $purpose);
    }

    public static function record(Request $request): void
    {
        $request->session()->put(AuthSession::PASSWORD_CONFIRMED_AT, Date::now()->unix());
    }

    /**
     * How long a confirmation lasts, in words, such as "10 minutes".
     */
    public static function duration(Request $request, ConfirmationPurposeEnum $purpose = ConfirmationPurposeEnum::Account): string
    {
        return CarbonInterval::seconds(self::seconds($request, $purpose))->cascade()->forHumans();
    }

    /**
     * Sends them to confirm it's them, and back to the page they were on.
     */
    public static function ask(): RedirectResponse
    {
        return redirect()->guest(route('password.confirm'));
    }

    private static function seconds(Request $request, ConfirmationPurposeEnum $purpose): int
    {
        $teamMinutes = $purpose === ConfirmationPurposeEnum::Secrets
            ? FindTeam::byId($request->user()?->current_team_id)->getSecretConfirmationMinutes()->toNullableInteger()
            : null;

        return $teamMinutes === null ? Config::integer('auth.password_timeout') : $teamMinutes * 60;
    }
}
