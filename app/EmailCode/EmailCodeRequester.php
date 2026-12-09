<?php

declare(strict_types=1);

namespace App\EmailCode;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Names the browser a request comes from, so a code only works where it was
 * asked for. The name is a hash of a random token kept in the session, which
 * stays the same through signing in.
 */
final class EmailCodeRequester
{
    public const string SESSION_KEY = 'auth.code_requester';

    public static function for(Request $request): string
    {
        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            $request->session()->put(self::SESSION_KEY, $token);
        }

        return self::named($token);
    }

    /**
     * The name a browser holding this token goes by.
     */
    public static function named(string $token): string
    {
        return hash('sha256', $token);
    }
}
