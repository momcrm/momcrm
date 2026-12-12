<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Behind a load balancer or a host's own proxy, the scheme and client IP
    | of a request arrive in `X-Forwarded-Proto` and `X-Forwarded-For`.
    | Laravel only believes them from the proxies named here: `*` for whatever
    | is in front of the app, or a comma-separated list of addresses and
    | ranges.
    |
    | The app's own address is never taken from a header (bootstrap/app.php),
    | so the proxy must pass the `Host` it was asked for on to the app.
    |
    | Leave it empty when people reach the app directly, or anyone could
    | claim another IP address by sending the headers themselves.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
