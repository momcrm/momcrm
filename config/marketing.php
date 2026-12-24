<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Broadcasts
    |--------------------------------------------------------------------------
    |
    | Broadcasts are marketing emails a team sends to a segment, in the
    | team's name. An installation that should not send marketing emails can
    | turn them off: what exists stays readable, and nothing is sent.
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
    | Mailer
    |--------------------------------------------------------------------------
    |
    | Which mailer of config/mail.php marketing emails go through, and the
    | address they come from. Left empty, they are the app's own. "marketing"
    | is an SMTP server of their own (MARKETING_MAIL_*): with an address on a
    | subdomain of its own too, marketing emails do not wear down the standing
    | that sign-in codes, ticket replies and invoices depend on.
    |
    */

    'mail' => [
        'mailer' => env('MARKETING_MAILER') ?: null,
        'from' => env('MARKETING_FROM_ADDRESS') ?: null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Amazon SES
    |--------------------------------------------------------------------------
    |
    | For marketing emails that go out through Amazon SES. With the name of a
    | configuration set, each email says which team it is from. With the SNS
    | topic that set publishes to, bounces and spam complaints unsubscribe
    | the address. With the ARN of the sending domain and an access key too,
    | each team sends as an SES tenant of its own, so SES can pause one team
    | without stopping the others.
    |
    */

    'ses' => [
        'configuration_set' => env('MARKETING_SES_CONFIGURATION_SET') ?: null,
        'topic_arn' => env('MARKETING_SES_TOPIC_ARN') ?: null,
        'identity_arn' => env('MARKETING_SES_IDENTITY_ARN') ?: null,
        'key' => env('MARKETING_SES_KEY') ?: null,
        'secret' => env('MARKETING_SES_SECRET') ?: null,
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
