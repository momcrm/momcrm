<?php

declare(strict_types=1);

namespace App\CustomField\Properties;

use Mom\Data\AbstractString;

/**
 * What the other end of a record link is called: the field on the object
 * linked to that lists the records linking back, such as "Tickets" on a
 * vehicle. Null until someone names it, when it goes by the name of the
 * object the link is on.
 */
final class InverseName extends AbstractString
{
    public static function getName(): string
    {
        return 'inverse_name';
    }
}
