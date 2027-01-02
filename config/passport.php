<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Passport Guard
    |--------------------------------------------------------------------------
    |
    | Who can let an AI app in: people signed in to MomCRM itself, never a
    | customer's contact signed in to the portal.
    |
    */

    'guard' => 'web',

    'middleware' => [],

    /*
    |--------------------------------------------------------------------------
    | Encryption Keys
    |--------------------------------------------------------------------------
    |
    | The keys that sign what AI apps connect with. Left empty, MomCRM makes a
    | pair the first time it needs one and keeps it encrypted in the database
    | (App\AiConnection\SigningKeys).
    |
    */

    'private_key' => env('PASSPORT_PRIVATE_KEY'),

    'public_key' => env('PASSPORT_PUBLIC_KEY'),

    'connection' => null,

];
