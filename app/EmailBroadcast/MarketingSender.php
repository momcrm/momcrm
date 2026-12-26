<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\Team\Team;
use Illuminate\Validation\ValidationException;

/**
 * What a team owes the people it sends marketing emails to, for broadcasts
 * and sequences alike: a postal address in every email, and its word that
 * they agreed to get them.
 */
final class MarketingSender
{
    /**
     * The field in which whoever sends says that everyone in the segment
     * agreed to get marketing emails from the team.
     */
    public const string CONSENT = 'consent';

    /**
     * The address in the footer is the one on the team's invoices. While
     * there is none, the team's marketing emails wait.
     */
    public static function hasPostalAddress(Team $team): bool
    {
        return mb_trim($team->getBillingAddress()->toString()) !== '';
    }

    /**
     * @param  string  $field  where to say that the address is missing
     *
     * @throws ValidationException
     */
    public static function assertHasPostalAddress(Team $team, string $field): void
    {
        if (! self::hasPostalAddress($team)) {
            throw ValidationException::withMessages([$field => __('Add your postal address in Settings → Billing first. Every marketing email has to show it.')]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function consentRules(): array
    {
        return [self::CONSENT => ['accepted']];
    }

    /**
     * @return array<string, string>
     */
    public static function consentMessages(): array
    {
        return [self::CONSENT.'.accepted' => __('Confirm that everyone in the segment agreed to get marketing emails from you.')];
    }
}
