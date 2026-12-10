# Updating

How MomCRM's versions work, what to do before you update, and how to update in one click or by hand on each kind of host.

## Versions

Each release has a version such as `0.7.0`. The number says what upgrading takes:

- **A major version** (`1.0.0`) needs steps by hand, such as new required settings, changed configuration, or data to look at.
- **A minor version** (`0.8.0`) adds features, and migrations that run by themselves.
- **A patch** (`0.7.1`) fixes bugs.

So within a major version, an update needs nothing from you besides starting it.

Releases are listed on [GitHub](https://github.com/momcrm/momcrm/releases), and each is published as the Docker image `ghcr.io/momcrm/momcrm`, tagged with its version. `main` is the newest code, which may be ahead of the newest release.

## Reading the changelog

Read [CHANGELOG.md](../CHANGELOG.md) before you update. Each release has its own heading, with what was added, changed and fixed. What is on `main` but not released yet is under **Unreleased**. A GitHub release's notes are the same as its part of the changelog.

For a new major version, the changelog lists the steps to do by hand, before or after updating. Do them in the order it gives.

MomCRM knows which release it is from the same file: the newest version with its own heading in `CHANGELOG.md`.

## Before you update

MomCRM has no backup feature of its own. Back up these before you update, with your host's tools or your own:

- **The database.** For example:

    ```bash
    pg_dump -U postgres momcrm > momcrm.sql
    ```

    With the repository's `docker-compose.yaml`:

    ```bash
    docker compose exec postgres sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' > momcrm.sql
    ```

- **Uploaded files**: `storage/app` (`storage/app/private` holds the files), the `momcrm-files` volume with Docker Compose, or your bucket.
- **`APP_KEY`** and the rest of your settings. Without the same key, company secrets, connector credentials and update tokens in a restored database can't be read.

The Update dialog only offers newer releases. To go back, restore your backup and run the release you had.

## Checking for updates

Once a day, MomCRM asks GitHub for its newest release. It sends nothing about the installation. To check straight away, click **Check now** on **Settings → Environment**, or run:

```bash
php artisan momcrm:check-for-updates
```

To stop the checks, set `MOMCRM_CHECK_FOR_UPDATES=false`. The page then links to the releases instead.

When a newer release is out, platform admins see **Update available** with its version in the sidebar, and **Update** on **Settings → Environment**. Nobody else sees either.

## The Update dialog

**Settings → Environment** shows which release this is, when MomCRM last checked, and whether a newer one is out. **Update** opens a dialog with a link to what's new in the release, and how to update:

- Before any host is connected, it shows a tab for each way to run MomCRM (on Railway, with Docker or Coolify, from a git checkout), starting with the way this copy seems to be installed.
- Once Railway or Coolify is connected, it shows only that host's update.

Each tab offers a one-click update where MomCRM can reach its host, with **Update by hand instead** below it.

A new major version is never updated in one click. The dialog says it is a major version and shows only the steps to do by hand.

## In one click

MomCRM can update itself in three ways. Each moves it to the newest release the update check found.

### On Railway

Paste a Railway project token the first time: in your Railway project, open **Settings → Tokens** and create a token for the environment MomCRM runs in. MomCRM moves every service in that environment that runs `ghcr.io/momcrm/momcrm` to the new release, and Railway deploys them. The database is updated before the new version takes requests. See [Railway](railway.md#in-one-click-from-momcrm).

### On Coolify

Paste a Coolify API token with the `read`, `write` and `deploy` permissions, and the application's Deploy Webhook, the first time. MomCRM points the application at the new release (its git tag, or its image tag for an application that runs the image), and Coolify deploys it. It only does this for an application built from MomCRM's own repository or image. See [Coolify](coolify.md#in-one-click-from-momcrm).

Railway and Coolify tokens are kept encrypted, and **Forget token** in the dialog removes them. Connecting or disconnecting a token is recorded in the audit trail.

### From a git checkout

A copy that runs from a git checkout updates itself in its own folder. It can when:

- It doesn't run the Docker image or on Railway.
- It is a live install: `APP_ENV=production`. A development copy is never changed.
- The folder MomCRM runs from is a git checkout.
- The web server can write to the folder and to its `.git` folder, and can run `git`, `composer` and `npm`.

If one of these isn't true, the dialog says which and shows the steps to do by hand.

The update runs `php artisan momcrm:update` in the background, writing to `storage/logs/update.log`. It takes these steps, and the page shows which one it is on:

1. Fetches the releases (`git fetch --tags --force`).
2. Checks the folder has no changes of its own (`git diff --quiet HEAD`). If you changed MomCRM's files, it stops here rather than overwrite them. Commit or undo the changes, then update again.
3. Checks out the release (`git checkout v0.7.0`).
4. Installs the PHP packages (`composer install --no-dev --no-interaction --optimize-autoloader`).
5. Installs the front-end packages (`npm ci`).
6. Builds the front end (`npm run build`).
7. Updates the database (`php artisan momcrm:install --no-interaction --skip-assets`).
8. Restarts the queue workers (`php artisan queue:restart`).

You can run the same command yourself, with the release to update to or without, for the newest one the update check found:

```bash
php artisan momcrm:update 0.7.0
```

### Following an update

While an update runs, the page follows it and says when the new version is running. If it stops, the page says why, with what the failed step printed, and **Try again** starts it again. If an update on Railway or Coolify is still running after half an hour, its deploy may have failed: the page asks you to check it on the host, and shows **Update** again.

Starting an update is recorded as activity, with the versions it went from and to.

## By hand

### From source

In the folder MomCRM runs from, as the Update dialog shows:

```bash
git fetch --tags
git checkout v0.7.0
composer install --no-dev
npm ci
npm run build
php artisan momcrm:install --no-interaction --skip-assets
php artisan queue:restart
```

`momcrm:install` keeps your settings and updates the database, and `queue:restart` has the queue workers pick up the new code. If you run Horizon, run `php artisan horizon:terminate` as well, so it starts again with any change to its settings. If you run Reverb, restart it too with `php artisan reverb:restart`.

### Docker

Start the new release's image, such as `ghcr.io/momcrm/momcrm:0.7.0`, in place of the old one, for the site, the worker and the scheduler. The site updates the database when it starts, and the worker and the scheduler wait for it. See [Docker](docker.md#updating).

The major version's tag, such as `ghcr.io/momcrm/momcrm:0`, always points at the newest release that needs no steps by hand.

### Docker Compose

In the folder you cloned, with the same `--env-file` you started it with:

```bash
git fetch --tags
git checkout v0.7.0
docker compose --env-file docker.env up -d --build
```

### Railway

Change the image's tag on the MomCRM, Worker and Scheduler services, or let Railway's auto updates follow minor updates and patches. See [Railway](railway.md#updating).

### Coolify

Set the application's branch to the release's tag, such as `v0.7.0`, and redeploy. See [Coolify](coolify.md#by-hand).
