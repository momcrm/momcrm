<?php

declare(strict_types=1);

namespace App\Task\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The lead or deal the task is for.
 */
final class SubjectId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'subject_id';
    }
}
