<?php

declare(strict_types=1);

namespace App\EmailSequenceSend;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailSequenceSend>
 */
final class EmailSequenceSendCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailSequenceSend::class;
    }
}
