<?php

declare(strict_types=1);

namespace App\UpdateConnection;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, UpdateConnection>
 */
final class UpdateConnectionCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return UpdateConnection::class;
    }
}
