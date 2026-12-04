<?php

declare(strict_types=1);

namespace App\CustomField\Properties;

use Mom\Data\AbstractString;

/**
 * The icon of the other end of a record link; null for the icon of the
 * object the link is on.
 */
final class InverseIcon extends AbstractString
{
    public static function getName(): string
    {
        return 'inverse_icon';
    }
}
