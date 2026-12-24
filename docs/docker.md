# Docker

The MomCRM image, how a container decides what to run, the settings it needs, and a Docker Compose setup that matches the repository's files.

## The image

Every release is published as `ghcr.io/momcrm/momcrm`, built from `docker/Dockerfile`. Each release gets these tags:

| Tag               | Example  | Follows                             |
| ----------------- | -------- | ----------------------------------- |
| The version       | `0.7.0`  | Nothing: it is always that release. |
| The minor version | `0.7`    | The newest `0.7.x` release.         |
| The major version | `0`      | The newest `0.x` release.           |
| `latest`          | `latest` | The newest release.                 |

A pre-release, such as `1.0.0-rc.1`, gets only its own tag. Within a major version an upgrade needs no steps by hand, so the major tag is the furthest you can follow without reading the changelog. A new major version comes with steps to do yourself. See [Updating](updating.md).

The image is built for `linux/amd64`. It runs PHP 8.4 with FrankenPHP, and the front end is already built into it.

## What a container runs

One image runs every part of MomCRM. Its entrypoint, `start-momcrm` (`docker/start.sh`), picks the part from its first argument:

| Argument            | What it does                                                                                                                                    |
| ------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| `web` (the default) | Waits for the database, runs `php artisan momcrm:install --no-interaction --skip-assets --without-env-file`, then serves the site on port 8080. |
| `worker`            | Waits until the database is up to date, then runs the queue worker (`php artisan queue:work`).                                                  |
| `scheduler`         | Waits until the database is up to date, then runs the scheduler (`php artisan schedule:work`).                                                  |
| `migrate`           | Waits for the database, updates it (`php artisan migrate --force`) and stops.                                                                   |
| Anything else       | Runs as a command, such as `php artisan about`.                                                                                                 |

Each part waits instead of failing when it starts before the database. The site and `migrate` wait up to 5 minutes for the database to answer. The worker and the scheduler wait up to 15 minutes for the migrations to be run, so they never work against tables that aren't there yet or are a release behind.

Every start of `web` runs the installer. It updates the database, and creates the first account from `ADMIN_EMAIL` and `ADMIN_PASSWORD` while there is no platform admin yet. Once there is one, those two are no longer used. It writes no `.env`: every setting comes from the container's environment, which the `web`, `worker` and `scheduler` containers all get from the host.

You need one `web` container, one `worker` and one `scheduler`, all with the same settings.

## Settings

Settings come from the environment only; no `.env` is written in the container. The image already sets `APP_ENV=production`, `APP_DEBUG=false` and `LOG_CHANNEL=stderr`, so logs go to the container's output as JSON.

| Variable                                                                                       | Needed                                      | What it is                                                                                                                                                                                |
| ---------------------------------------------------------------------------------------------- | ------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `APP_KEY`                                                                                      | Yes                                         | `base64:` followed by 32 random bytes in base64, such as the output of `openssl rand -base64 32`. Every container must have the same one. Keep it: it encrypts stored secrets and tokens. |
| `APP_URL`                                                                                      | Yes                                         | The address people open MomCRM at, such as `https://crm.example.com`.                                                                                                                     |
| `DB_CONNECTION`                                                                                | Yes                                         | `pgsql`.                                                                                                                                                                                  |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`                              | Yes                                         | The PostgreSQL database.                                                                                                                                                                  |
| `ADMIN_EMAIL`                                                                                  | On the `web` container, for the first start | Email address of the first account.                                                                                                                                                       |
| `ADMIN_PASSWORD`                                                                               | On the `web` container, for the first start | Its password: at least 12 characters, with upper and lower case letters, a number and a symbol, and not found in known data leaks.                                                        |
| `ADMIN_FIRST_NAME`, `ADMIN_LAST_NAME`                                                          | No                                          | Its name. `Admin` and `User` if not set.                                                                                                                                                  |
| `TRUSTED_PROXIES`                                                                              | Behind a proxy                              | `*` when a proxy in front of the container passes requests on, so MomCRM knows they arrived over HTTPS.                                                                                   |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | For email                                   | Emails are only written to the log until `MAIL_MAILER` is `smtp`.                                                                                                                         |
| `MARKETING_*`                                                                                  | No                                          | Whether marketing emails are sent, and a mail server of their own. See [Marketing emails](configuration.md#marketing-emails).                                                             |
| `FILESYSTEM_DISK` and `AWS_*`                                                                  | For a bucket                                | `local` keeps uploads in the container's `/app/storage/app`; `s3` keeps them in a bucket.                                                                                                 |

If `APP_KEY` isn't set, the installer stops and the `web` container exits, with a log line asking you to set it. A key made in the container would be lost when it is replaced, and with it every session and every secret kept in MomCRM. `docker-compose.yaml` sets it from `SERVICE_REALBASE64_APPKEY`.

If the first account can't be created on the first start, for example because `ADMIN_PASSWORD` is empty or too weak, the `web` container exits. Its log says why.

To change settings later, change them where the host keeps them and start the containers again. **Settings → Environment** can change them for you on Coolify or Railway, once it is connected to the host. See [Configuration](configuration.md#settings--environment).

The [Configuration](configuration.md) page lists every setting.

## Volumes

- **`/app/storage/app`** holds uploaded files when `FILESYSTEM_DISK=local`. Mount a volume there and share it between the `web`, `worker` and `scheduler` containers. With a bucket you don't need it.
- **The database's data**, for the PostgreSQL container: `/var/lib/postgresql` with the `postgres:18` image.

## Try it on your computer

Docker is all you need, with nothing to fill in first:

```bash
docker compose -f docker-compose.quickstart.yaml up -d
docker compose -f docker-compose.quickstart.yaml logs setup
```

The second command prints the address, `http://localhost:8080`, and the email address and password to sign in with. Enter the email address, then choose **Use a password instead**: the code MomCRM offers to email is only written to the log. The first start downloads the images and sets up the database, so give it a few minutes.

This runs the published image with a queue worker, the scheduler and PostgreSQL. It makes its own app key and first password, and keeps them in a volume. It is for trying MomCRM, not for a team: it answers on your computer only, over plain HTTP, and emails are only written to the log.

- **Another port, or your own email address.** Put `MOMCRM_PORT=8090` or `ADMIN_EMAIL=you@example.com` in front of the first command. The email address is only read on the first start.
- **On ARM**, such as a Mac with Apple silicon, Docker emulates the image, which is slower.
- **Stop it** with `docker compose -f docker-compose.quickstart.yaml down`. Add `-v` to delete its data too.

## With Docker Compose

`docker-compose.yaml` in the repository runs the site, a queue worker, the scheduler, PostgreSQL 18 and Redis. It builds the image from `docker/Dockerfile` rather than pulling it, and is the same file [Coolify](coolify.md) uses. Uploaded files are kept in the `momcrm-files` volume the three MomCRM containers share, and the database in `momcrm-postgres`.

It reads the values Coolify would fill in. Without Coolify, put them in a file kept out of Git, for example `docker.env`:

```dotenv
SERVICE_URL_MOMCRM=https://crm.example.com
# openssl rand -base64 32
SERVICE_REALBASE64_APPKEY=
# The first account's password is this followed by -Aa1.
SERVICE_PASSWORD_ADMIN=
SERVICE_USER_POSTGRES=momcrm
SERVICE_PASSWORD_POSTGRES=
SERVICE_PASSWORD_REDIS=
ADMIN_EMAIL=you@example.com
```

Then start it from the folder you cloned:

```bash
docker compose --env-file docker.env up -d --build
```

The site listens on port 8080 inside the `momcrm` container; put your proxy in front of it. The file sets `TRUSTED_PROXIES=*` for it. Sign in with `ADMIN_EMAIL` and `SERVICE_PASSWORD_ADMIN` followed by `-Aa1`, then change the password in the app.

The same file also reads `APP_NAME`, `ADMIN_FIRST_NAME`, `ADMIN_LAST_NAME`, `POSTGRES_DB` (`momcrm` if not set), the `MAIL_*` settings, `FILESYSTEM_DISK` and the `AWS_*` settings, so you can add those to `docker.env` too.

### With the published image

To run a release's image instead of building it, replace each MomCRM service's `build` section with the image. A shortened example, with the same settings as `docker-compose.yaml`:

```yaml
services:
    momcrm:
        image: ghcr.io/momcrm/momcrm:0.7.0
        command: ['web']
        environment: &momcrm-environment
            APP_URL: https://crm.example.com
            APP_KEY: base64:your-key
            TRUSTED_PROXIES: '*'
            ADMIN_EMAIL: you@example.com
            ADMIN_PASSWORD: your-strong-password
            DB_CONNECTION: pgsql
            DB_HOST: postgres
            DB_PORT: 5432
            DB_DATABASE: momcrm
            DB_USERNAME: momcrm
            DB_PASSWORD: your-database-password
        volumes:
            - momcrm-files:/app/storage/app
        depends_on:
            postgres:
                condition: service_healthy

    worker:
        image: ghcr.io/momcrm/momcrm:0.7.0
        command: ['worker']
        environment: *momcrm-environment
        volumes:
            - momcrm-files:/app/storage/app

    scheduler:
        image: ghcr.io/momcrm/momcrm:0.7.0
        command: ['scheduler']
        environment: *momcrm-environment
        volumes:
            - momcrm-files:/app/storage/app

    postgres:
        image: postgres:18.7
        environment:
            POSTGRES_DB: momcrm
            POSTGRES_USER: momcrm
            POSTGRES_PASSWORD: your-database-password
        volumes:
            - momcrm-postgres:/var/lib/postgresql
        healthcheck:
            test:
                [
                    'CMD-SHELL',
                    'pg_isready -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"',
                ]
            interval: 5s
            timeout: 20s
            retries: 20

volumes:
    momcrm-files:
    momcrm-postgres:
```

Use the same tag on all three MomCRM services.

## Running commands

Run Artisan commands in the running site's container:

```bash
docker compose exec momcrm php artisan users:platform-admin someone@example.com
```

In a new container, pass the command in place of `web`, `worker` or `scheduler`, with the same settings, and it runs that instead.

## Live updates

The image's front end is built without the `VITE_REVERB_*` settings, and no container runs Reverb, so the pages that need fresh data poll for it.

## Updating

Change the image's tag on every MomCRM container to the new release and start them again. The `web` container updates the database when it starts, and the worker and the scheduler wait for it. With the repository's `docker-compose.yaml`, which builds the image, check out the release first, then build and start it with the same `--env-file` as before:

```bash
git fetch --tags
git checkout v0.7.0
docker compose --env-file docker.env up -d --build
```

Read the [changelog](../CHANGELOG.md) first. See [Updating](updating.md).
