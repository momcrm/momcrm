<?php

declare(strict_types=1);

namespace App\Comment\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The lead the comment is on; null for a comment on a ticket or a custom
 * object's record. A comment is on one of them.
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
