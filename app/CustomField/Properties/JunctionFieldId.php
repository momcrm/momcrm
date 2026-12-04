<?php

declare(strict_types=1);

namespace App\CustomField\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * Set on a link whose field is on a junction object, such as "Vehicle" on
 * an assignment: another link on the same object, such as its "Driver".
 * The link's other end then lists what that link points at, a vehicle's
 * drivers, instead of the assignments in between. Null for a plain link.
 */
final class JunctionFieldId extends AbstractUuid
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'junction_field_id';
    }
}
