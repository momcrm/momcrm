<?php

declare(strict_types=1);

namespace App\Note\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The lead or deal the note is about.
 */
final class SubjectId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'subject_id';
    }
}
