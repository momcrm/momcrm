<?php

declare(strict_types=1);

namespace App\Note\Properties;

use App\Shared\Abstracts\AbstractMorphMapKeyEnum;

/**
 * What kind of record the note is about: a lead or a deal.
 */
final class SubjectType extends AbstractMorphMapKeyEnum
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'subject_type';
    }
}
