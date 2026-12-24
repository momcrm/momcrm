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
    | Sequences, which send a segment's people a series of emails, go by
    | the same two settings.
    |
    | Each broadcast, and each sequence, is sent to at most this many people
    | a minute, so a large one does not run into the mail server's own limits.
    |
    */

    'broadcasts' => [
        'enabled' => (bool) env('MARKETING_BROADCASTS', true),
        'per_minute' => (int) env('MARKETING_EMAILS_PER_MINUTE', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Email score
    |--------------------------------------------------------------------------
    |
    | Each address earns points with a team for taking to its marketing
    | emails: so many the first time it opens one, and so many the first
    | time it follows a link in one. Lists and segments can be narrowed by
    | the score, and a step of a sequence can go only to those above or
    | below a mark.
    |
    */

    'scoring' => [
        'opened' => (int) env('MARKETING_POINTS_OPENED', 1),
        'clicked' => (int) env('MARKETING_POINTS_CLICKED', 3),
    ],

];
