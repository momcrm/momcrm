<?php

declare(strict_types=1);

namespace App\UpdateConnection\Properties;

use Mom\Data\AbstractCollection;

/**
 * What the update needs to know about the host that is not secret, such as
 * the Railway project's name or the Coolify application's address. The token
 * is kept apart, encrypted.
 */
final class Settings extends AbstractCollection
{
    public static function getName(): string
    {
        return 'settings';
    }
}
