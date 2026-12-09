# Moving from MySQL to PostgreSQL

MomCRM 2 runs on PostgreSQL only. An install from before that keeps its data in MySQL, and this page is how to bring it over. A new install needs none of this.

## How the move works

`php artisan momcrm:copy-from-mysql` copies everything in a MySQL install into the PostgreSQL database MomCRM is set up with:

1. It gives PostgreSQL the tables the MySQL database has.
2. It copies every row, in one go: if anything stops it, PostgreSQL keeps none of them and you can run it again.
3. It checks that every row points at records that are there, then runs whatever migrations the new release adds.

MySQL is only read. It stays exactly as it was, so you can go back to the release you had by pointing it at MySQL again.

The cache is not copied; it rebuilds itself. Sessions are, so people stay signed in.

## Before you start

- **Update to the newest 1.x release first**, and check MomCRM works on it.
- **Back up** the MySQL database, your uploaded files and your settings, as [Updating](updating.md#before-you-update) describes.
- **Keep `APP_KEY` the same.** Company secrets, connector credentials and update tokens in the database can only be read with the key they were saved with.
- **Have a PostgreSQL 16 or newer database ready**, empty, with a user who owns it.
- **Plan for a few minutes of downtime.** Nobody should use MomCRM while the rows are copied: what they change in MySQL after the copy starts is left behind.

Searching and sorting change slightly on PostgreSQL. Search still ignores capital letters. Lists are sorted by the database, so names sort the way its collation says: make the database with your language's collation, such as `en_US.UTF-8`, and not `C`, which sorts capital letters before small ones.

## From source

In the folder MomCRM runs from:

1. Stop people using it, and the queue worker and scheduler:

    ```bash
    php artisan down
    ```

2. Check out the new release and install it, without updating the database yet:

    ```bash
    git fetch --tags
    git checkout v2.0.0
    composer install --no-dev
    npm ci
    npm run build
    ```

    PHP needs the `pdo_pgsql` extension from here on, and still `pdo_mysql` for the copy.

3. Point `.env` at the PostgreSQL database:

    ```dotenv
    DB_CONNECTION=pgsql
    DB_HOST=127.0.0.1
    DB_PORT=5432
    DB_DATABASE=momcrm
    DB_USERNAME=momcrm
    DB_PASSWORD=your-database-password
    ```

4. Copy the MySQL database, naming it as `mysql://username:password@host:port/database`. Leave the address out and the command asks for each part instead, which keeps the password out of your shell's history:

    ```bash
    php artisan config:clear
    php artisan momcrm:copy-from-mysql "mysql://root:your-password@127.0.0.1:3306/momcrm"
    ```

5. Finish the update and let people back in:

    ```bash
    php artisan momcrm:install --no-interaction --skip-assets
    php artisan queue:restart
    php artisan up
    ```

## With Docker, Coolify or Railway

The image copies the data itself when it starts with `MOMCRM_COPY_FROM_MYSQL` set to the MySQL database, as `mysql://username:password@host:3306/database`. It does so only while PostgreSQL holds no install. Once it does, the setting does nothing, so it is safe to leave until you tidy up.

A password with characters such as `@`, `:` or `/` has to be written URL-encoded in that address.

### The repository's `docker-compose.yaml`, with or without Coolify

The file runs PostgreSQL, and still knows the old MySQL service, which it only starts when asked to.

1. Check out the new release (on Coolify, point the resource at it).
2. Add these to the environment (`docker.env`, or the resource's variables on Coolify). The MySQL values you already have stay as they are:

    ```dotenv
    SERVICE_USER_POSTGRES=momcrm
    SERVICE_PASSWORD_POSTGRES=a-new-password
    COMPOSE_PROFILES=mysql
    MOMCRM_COPY_FROM_MYSQL=mysql://momcrm:your-mysql-password@mysql:3306/momcrm
    ```

    Coolify generates the two `SERVICE_…_POSTGRES` values itself. The MySQL user is `SERVICE_USER_MYSQL` and its password `SERVICE_PASSWORD_MYSQL`.

3. Deploy, or start it yourself:

    ```bash
    docker compose --env-file docker.env up -d --build
    ```

    The site copies the data before it starts, and its log lists each table with how many rows it had.

4. Once MomCRM looks right, remove `COMPOSE_PROFILES` and `MOMCRM_COPY_FROM_MYSQL` and deploy again. The MySQL container stops; its data stays in the `momcrm-mysql` volume until you delete it.

### Your own containers

Run a PostgreSQL container next to the MySQL one, give every MomCRM container the new release's image and the PostgreSQL settings (`DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), and give the `web` container `MOMCRM_COPY_FROM_MYSQL`. Start them. Remove the setting and the MySQL container once MomCRM looks right.

### Railway

1. Add a PostgreSQL database to the project.
2. On the MomCRM, Worker and Scheduler services, point the `DB_*` variables at it:

    ```dotenv
    DB_CONNECTION=pgsql
    DB_HOST=${{Postgres.PGHOST}}
    DB_PORT=${{Postgres.PGPORT}}
    DB_DATABASE=${{Postgres.PGDATABASE}}
    DB_USERNAME=${{Postgres.PGUSER}}
    DB_PASSWORD=${{Postgres.PGPASSWORD}}
    ```

3. On the MomCRM service, set `MOMCRM_COPY_FROM_MYSQL` to the MySQL service's private address: `${{MySQL.MYSQL_URL}}`.
4. Change the image's tag on all three services to the new release and deploy them.
5. Once MomCRM looks right, remove `MOMCRM_COPY_FROM_MYSQL`, then the MySQL service.

## If MomCRM doesn't start

- **"MomCRM runs on PostgreSQL, and this install is set up for another database."** The new release was started with the MySQL settings. Point `DB_*` at PostgreSQL as above. Nothing was changed.
- **"Could not copy the rows, so none were kept."** The message after it says which row PostgreSQL refused. PostgreSQL is left without the rows, and running the copy again starts over.
- **"The PostgreSQL database already has tables."** It holds something other than a copy that stopped. Use an empty database, or run the command with `--replace` to delete everything in it first.

## Going back

MySQL was not changed. Point `DB_*` back at it and run the release you had before.
