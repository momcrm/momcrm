<?php

declare(strict_types=1);

namespace App\Shared;

use Illuminate\Support\Facades\Context;

/**
 * Request details for log, audit and activity rows. Values are only present
 * while handling an HTTP request (AddRequestContext middleware has run).
 */
final class RequestContext
{
    public const string REQUEST_ID = 'request_id';

    public const string USER_ID = 'user_id';

    public const string TEAM_ID = 'team_id';

    public const string URL = 'url';

    public static function requestId(): ?string
    {
        $value = Context::get(self::REQUEST_ID);

        return is_string($value) ? $value : null;
    }

    public static function isHttp(): bool
    {
        return self::requestId() !== null;
    }

    public static function ipAddress(): ?string
    {
        return self::isHttp() ? request()->ip() : null;
    }

    public static function userAgent(): ?string
    {
        return self::isHttp() ? request()->userAgent() : null;
    }

    /**
     * The address asked for, as AddRequestContext keeps it: without the
     * tokens and codes that let someone in, which an audit row would
     * otherwise show to everyone who may read it.
     */
    public static function url(): ?string
    {
        $value = Context::get(self::URL);

        return self::isHttp() && is_string($value) ? $value : null;
    }
}
