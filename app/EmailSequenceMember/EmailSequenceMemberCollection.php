<?php

declare(strict_types=1);

namespace App\EmailSequenceMember;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailSequenceMember>
 */
final class EmailSequenceMemberCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailSequenceMember::class;
    }
}
