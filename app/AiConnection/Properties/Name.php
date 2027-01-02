<?php

declare(strict_types=1);

namespace App\AiConnection\Properties;

use Mom\Data\AbstractString;

/**
 * What the app calls itself. Nothing checks that it's true, so pages show it
 * beside the address the app sends people back to.
 */
final class Name extends AbstractString
{
    public static function getName(): string
    {
        return 'name';
    }
}
