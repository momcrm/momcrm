<?php

declare(strict_types=1);

namespace App\EmailPreference\Properties;

use Mom\Data\AbstractString;

/**
 * The address the preference is about, in lower case with no space around
 * it, so one address has one preference however it was typed.
 */
final class Email extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email';
    }

    /**
     * The address as preferences are kept under, or null when there is none.
     */
    public static function normalise(?string $email): ?string
    {
        $email = mb_strtolower(mb_trim((string) $email));

        return $email === '' ? null : $email;
    }
}
