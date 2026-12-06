#!/bin/sh
# Starts one part of MomCRM: the site (web), the queue worker (worker), the
# scheduler (scheduler) or the database update (migrate). Settings come from
# the environment, not a .env file.
#
# Railway, and hosts like it, start every service at once, so on a new
# install MomCRM is often up before its database. Each part waits instead of
# failing: the site and the update for the database to answer, the worker and
# the scheduler for the database to be up to date, so they never run against
# tables that aren't there yet or are a release behind.
set -e

# Runs the command after the first two arguments every 2 seconds until it
# succeeds, for at most $1 seconds, saying once what it is waiting for ($2).
wait_until() {
    seconds=$1
    reason=$2
    shift 2
    waited=0

    until "$@" >/dev/null 2>&1; do
        if [ "$waited" -ge "$seconds" ]; then
            echo "Gave up after ${seconds} seconds waiting for ${reason}." >&2
            exit 1
        fi

        if [ "$waited" -eq 0 ]; then
            echo "Waiting for ${reason}..."
        fi

        sleep 2
        waited=$((waited + 2))
    done
}

wait_for_database() {
    wait_until 300 'the database' php artisan db:show --json
}

# Fails while the migrations table is missing or a migration is pending.
wait_for_migrations() {
    wait_until 900 'the database to be updated' php artisan migrate:status --pending=1
}

case "${1:-web}" in
    web)
        wait_for_database
        # Safe on every start: it updates the database, and creates the first
        # account only while there is no platform admin. It writes no .env:
        # one made here would be lost with the container, and the worker and
        # the scheduler, in containers of their own, would never see it.
        php artisan momcrm:install --no-interaction --skip-assets --without-env-file \
            --email="$ADMIN_EMAIL" \
            --first-name="${ADMIN_FIRST_NAME:-Admin}" \
            --last-name="${ADMIN_LAST_NAME:-User}" \
            --password="$ADMIN_PASSWORD"
        php artisan optimize
        exec frankenphp php-server --listen :8080 --root /app/public
        ;;
    worker)
        php artisan optimize
        wait_for_migrations
        exec php artisan queue:work
        ;;
    scheduler)
        php artisan optimize
        wait_for_migrations
        exec php artisan schedule:work
        ;;
    migrate)
        wait_for_database
        exec php artisan migrate --force
        ;;
    *)
        exec "$@"
        ;;
esac
