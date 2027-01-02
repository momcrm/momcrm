<?php

declare(strict_types=1);

namespace App\AiConnection;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, AiConnection>
 */
final class AiConnectionCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return AiConnection::class;
    }
}
