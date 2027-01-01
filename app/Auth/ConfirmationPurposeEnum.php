<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * What someone confirms it's them for, which decides how long that lasts.
 */
enum ConfirmationPurposeEnum: string
{
    /**
     * Their own account, or the server's settings. Neither belongs to a team,
     * so no team decides: someone could switch to one that asks less often.
     */
    case Account = 'account';

    /**
     * Revealing the secrets of the team they are in, which has its own say.
     */
    case Secrets = 'secrets';
}
