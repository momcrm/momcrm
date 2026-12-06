<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')),
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Updates
    |--------------------------------------------------------------------------
    |
    | Once a day MomCRM asks GitHub for its newest release, so platform admins
    | see on the Environment page when this copy is behind. It sends nothing
    | about the installation. Set MOMCRM_CHECK_FOR_UPDATES=false to stop it.
    |
    | "installed_with" picks which update steps the page shows first: Railway
    | sets RAILWAY_PROJECT_ID, and the published Docker image sets
    | MOMCRM_INSTALLED_WITH=docker. Anything else is a git checkout.
    |
    | On Railway, a one-click update only touches the environment MomCRM runs
    | in, which Railway names in RAILWAY_ENVIRONMENT_ID. The Environment page
    | edits the variables of the service in RAILWAY_SERVICE_ID.
    |
    */

    'check_for_updates' => (bool) env('MOMCRM_CHECK_FOR_UPDATES', true),

    'releases_repository' => 'momcrm/momcrm',

    'installed_with' => env('RAILWAY_PROJECT_ID') ? 'railway' : env('MOMCRM_INSTALLED_WITH', 'git'),

    'railway_environment_id' => env('RAILWAY_ENVIRONMENT_ID'),

    'railway_service_id' => env('RAILWAY_SERVICE_ID'),

    /*
    |--------------------------------------------------------------------------
    | Sign-up
    |--------------------------------------------------------------------------
    |
    | Out of the box MomCRM is invite-only: an account can only be made for an
    | address with a pending team invitation, or for the very first account on
    | an install with no users yet. Set MOMCRM_OPEN_SIGNUP=true to let anyone
    | who can reach the sign-up page make an account and a team of their own.
    | Customers' contacts sign in to the portal either way.
    |
    */

    'open_signup' => (bool) env('MOMCRM_OPEN_SIGNUP', false),

];
