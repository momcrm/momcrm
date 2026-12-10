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

# MomCRM 2 and later run on PostgreSQL only. An install from before that is
# still set up for MySQL, and would otherwise wait for a database that never
# answers.
require_postgresql() {
    case "${DB_URL:-}" in
        '' | postgres://* | postgresql://* | pgsql://*) ;;
        *) refuse_other_database ;;
    esac

    if [ -z "${DB_URL:-}" ] && [ "${DB_CONNECTION:-pgsql}" != 'pgsql' ]; then
        refuse_other_database
    fi
}

refuse_other_database() {
    echo 'MomCRM runs on PostgreSQL, and this install is set up for another database.' >&2
    echo 'To bring it over from MySQL, see https://github.com/momcrm/momcrm/blob/main/docs/moving-to-postgresql.md' >&2
    exit 1
}

wait_for_database() {
    require_postgresql
    wait_until 300 'the database' php artisan db:show --json
}

# Moving an install from before 2.0: with MOMCRM_COPY_FROM_MYSQL set to its
# MySQL database (mysql://username:password@host:3306/database), everything
# in it is copied into PostgreSQL before MomCRM starts. Once PostgreSQL holds
# the install, this does nothing, so the setting is safe to leave for a while.
copy_from_mysql() {
    if [ -n "${MOMCRM_COPY_FROM_MYSQL:-}" ]; then
        php artisan momcrm:copy-from-mysql "$MOMCRM_COPY_FROM_MYSQL" --no-interaction --if-empty
    fi
}

# Fails while the migrations table is missing or a migration is pending.
wait_for_migrations() {
    wait_until 900 'the database to be updated' php artisan migrate:status --pending=1
}

case "${1:-web}" in
    web)
        wait_for_database
        copy_from_mysql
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
        require_postgresql
        php artisan optimize
        wait_for_migrations
        # With the queue on Redis, Horizon runs the workers. Jobs still
        # waiting in the database from before the move are run first.
        if [ "${QUEUE_CONNECTION:-database}" = 'redis' ]; then
            php artisan queue:work database --stop-when-empty
            exec php artisan horizon
        fi
        exec php artisan queue:work
        ;;
    scheduler)
        require_postgresql
        php artisan optimize
        wait_for_migrations
        exec php artisan schedule:work
        ;;
    migrate)
        wait_for_database
        copy_from_mysql
        exec php artisan migrate --force
        ;;
    *)
        exec "$@"
        ;;
esac
