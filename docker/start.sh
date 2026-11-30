#!/bin/sh
# Starts one part of MomCRM: the site (web), the queue worker (worker) or the
# scheduler (scheduler). Settings come from the environment, not a .env file.
set -e

case "${1:-web}" in
    web)
        # Safe on every start: it updates the database, and creates the first
        # account only while there is no platform admin.
        php artisan momcrm:install --no-interaction --skip-assets \
            --email="$ADMIN_EMAIL" \
            --first-name="${ADMIN_FIRST_NAME:-Admin}" \
            --last-name="${ADMIN_LAST_NAME:-User}" \
            --password="$ADMIN_PASSWORD"
        php artisan optimize
        exec frankenphp php-server --listen :8080 --root /app/public
        ;;
    worker)
        php artisan optimize
        exec php artisan queue:work
        ;;
    scheduler)
        php artisan optimize
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
