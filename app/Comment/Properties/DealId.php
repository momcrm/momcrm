<?php

declare(strict_types=1);

namespace App\Comment\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The deal the comment is on; null for a comment on a ticket, a custom
 * object's record or a lead. A comment is on one of them.
 */
final class DealId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'deal_id';
    }
}
