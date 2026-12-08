<?php

declare(strict_types=1);

namespace App\Task\Properties;

use App\Shared\Abstracts\AbstractMorphMapKeyEnum;

/**
 * What kind of record the task is for: a lead or a deal.
 */
final class SubjectType extends AbstractMorphMapKeyEnum
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'subject_type';
    }
}
