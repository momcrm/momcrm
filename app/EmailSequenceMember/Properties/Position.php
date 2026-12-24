<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use Mom\Data\AbstractInteger;

/**
 * How many of the sequence's steps they have been through, which is also
 * the position of the step they get next.
 */
final class Position extends AbstractInteger
{
    public static function getName(): string
    {
        return 'position';
    }
}
