<?php

declare(strict_types=1);

namespace App\AiConnection;

use Illuminate\Http\Request;

/**
 * The connection the AI app asking right now came in with, kept on its
 * request. Without one it is empty, so it may change nothing.
 */
final class CurrentAiConnection
{
    private const string ATTRIBUTE = 'ai_connection';

    public static function set(Request $request, AiConnection $connection): void
    {
        $request->attributes->set(self::ATTRIBUTE, $connection);
    }

    public static function of(Request $request): AiConnection
    {
        $connection = $request->attributes->get(self::ATTRIBUTE);

        return $connection instanceof AiConnection ? $connection : AiConnection::new();
    }
}
