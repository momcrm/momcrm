<?php

declare(strict_types=1);

namespace App\Comment\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The lead the comment is on; null for a comment on a ticket, a custom
 * object's record or a deal. A comment is on one of them.
 */
final class LeadId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'lead_id';
    }
}
