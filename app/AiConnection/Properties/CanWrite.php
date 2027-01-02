<?php

declare(strict_types=1);

namespace App\AiConnection\Properties;

use Mom\Data\AbstractBoolean;

/**
 * Whether the person let the app make changes, or only look things up.
 */
final class CanWrite extends AbstractBoolean
{
    public static function getName(): string
    {
        return 'can_write';
    }

    public function default(): bool
    {
        return false;
    }
}
