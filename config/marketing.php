<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Broadcasts
    |--------------------------------------------------------------------------
    |
    | Broadcasts are marketing emails a team sends to a segment. They go out
    | through the app's own mailer, from MAIL_FROM_ADDRESS, in the team's
    | name. An installation whose mailer should not carry marketing mail
    | can turn them off: what exists stays readable, and nothing is sent.
    |
    | Each broadcast is sent to at most this many recipients a minute, so a
    | large one does not run into the mail server's own limits.
    |
    */

    'broadcasts' => [
        'enabled' => (bool) env('MARKETING_BROADCASTS', true),
        'per_minute' => (int) env('MARKETING_EMAILS_PER_MINUTE', 60),
    ],

];
