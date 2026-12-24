<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailBroadcast>
 */
final class EmailBroadcastCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailBroadcast::class;
    }
}
