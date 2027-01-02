# Installing

What MomCRM needs, how `php artisan momcrm:install` sets it up, and what has to keep running on your server afterwards.

If you'd rather not run a server, the same app runs at [momcrm.app](https://momcrm.app).

## Ways to run it

- **From source**, on a server you look after. This page covers it.
- **[Railway](railway.md)**: a template that sets up everything in a few clicks.
- **[Coolify](coolify.md)**: builds MomCRM from the repository with Docker Compose.
- **[Docker](docker.md)**: the published image, `ghcr.io/momcrm/momcrm`, or `docker-compose.yaml` on any server with Docker.

## Requirements

- PHP 8.4 or newer, with the `gd`, `intl`, `pcntl`, `posix`, `pdo_pgsql` and `sodium` extensions, and `redis` to keep the queue on Redis. The Docker image installs `gd`, `intl`, `opcache`, `pcntl`, `pdo_pgsql`, `redis` and `zip` (and `pdo_mysql`, only for [moving an install over from MySQL](moving-to-postgresql.md)), and PHP there has `posix` and `sodium` already; giving your PHP the same is the safe choice. `pcntl` doesn't exist for PHP on Windows, so on Windows run MomCRM in Docker or WSL.
- Composer.
- Node.js 22 or newer, to build the front end.
- PostgreSQL 16 or newer. MomCRM runs on no other database.
- A web server that sends requests to the `public` folder.
- A mail server you can send through over SMTP, for a live install.

## Install from source

```bash
git clone https://github.com/momcrm/momcrm.git momcrm
cd momcrm
composer install
php artisan momcrm:install
```

The newest code is on `main`. To run a release instead, check out its tag before installing, for example `git checkout v0.7.0`. The [releases](https://github.com/momcrm/momcrm/releases) list them. A copy that runs a release tag can later [update itself in one click](updating.md#from-a-git-checkout).

For a live install, install the PHP packages without the development tools:

```bash
composer install --no-dev --optimize-autoloader
```

### What the installer asks

`momcrm:install` takes a fresh copy to the point where someone can sign in. It asks, in order:

1. **The address people will open MomCRM at**, such as `https://crm.example.com`. It becomes `APP_URL`.
2. **Whether this is a live install that other people will use.** Yes sets `APP_ENV=production` and `APP_DEBUG=false`: error details are hidden and passwords must be strong. No sets `APP_ENV=local` and `APP_DEBUG=true`.
3. **The database**: host, port, name, username and password. It tries them before going on, and asks again until it can connect. If the database doesn't exist yet, it offers to create it. When `DB_URL` is set, it asks nothing and uses what the environment file says. It stops if the database isn't a PostgreSQL one.
4. **How to send email**: through an SMTP server, or not at all, writing emails to the log. For SMTP it asks for the host, port, username, password and the address to send from. If the environment file already names another mailer, you can keep it.
5. **Your account**: email address, first name, last name and a password, typed twice.
6. **Whether to build the front-end assets now.** This runs `npm install` and `npm run build`. Without them every page is blank, so a failed build fails the install.

On a live install the password must be at least 12 characters, with upper and lower case letters, a number and a symbol, and must not appear in known data leaks.

### What it writes

- It creates `.env` from `.env.example` when there is no `.env`, and generates `APP_KEY` when it is empty.
- It writes your answers to `.env`: `APP_URL`, `APP_ENV`, `APP_DEBUG`, the `DB_*` settings and the `MAIL_*` settings. Only settings that changed are written; the rest of the file is left as it is.
- With `--without-env-file`, it does neither: no `.env` is created or written. See [Without questions](#without-questions).
- It runs the database migrations.
- It creates your account, with its own workspace, and makes you a platform admin: the person who looks after the installation, such as its environment and updates.
- If the config is cached, it caches it again so the new settings are used.

Before any of this it checks that `storage`, `storage/framework`, `storage/logs` and `bootstrap/cache` exist and can be written to, and stops if not. The web server has to be able to write to them too.

### Running it again

It is safe to run again. Every question starts from the current setting, so pressing Enter keeps it. Once a platform admin exists, no second account is made. Running it again is also how the database is brought up to date after an update.

### Without questions

For a scripted install, put the settings in `.env` or the environment, and pass the first account as options:

```bash
php artisan momcrm:install --no-interaction \
    --email=you@example.com --first-name=Ada --last-name=Lovelace --password='a strong password'
```

| Option               | What it does                                                                                                                                                                                                                    |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `--email`            | Email address of the first account.                                                                                                                                                                                             |
| `--first-name`       | First name of the first account.                                                                                                                                                                                                |
| `--last-name`        | Last name of the first account.                                                                                                                                                                                                 |
| `--password`         | Password of the first account.                                                                                                                                                                                                  |
| `--skip-assets`      | Leaves the front-end assets as they are, instead of building them.                                                                                                                                                              |
| `--no-interaction`   | Asks nothing: keeps the current settings and takes the first account from the options above.                                                                                                                                    |
| `--without-env-file` | Takes every setting from the environment and writes no `.env`, as in a container. `APP_KEY` must be set in the environment; without it the installer stops and says so, since a key made here would be lost with the container. |

Without a terminal, all four account options are needed to create the account. If you pass only `--email` and an account with that email already exists, that account is made a platform admin. Otherwise no account is made, and the installer says so.

Without `--skip-assets`, a run without questions builds the front end only when it hasn't been built yet.

The [Docker image](docker.md#what-a-container-runs) runs the installer with `--no-interaction --skip-assets --without-env-file` each time the site starts.

## What has to keep running

When the installer finishes on a live install, it reminds you of the two things besides the web server that must run all the time.

On any install, unless `MOMCRM_OPEN_SIGNUP=true`, it also notes that only people you invite can make an account: invite them from **Settings → Team**, or set `MOMCRM_OPEN_SIGNUP=true` to let anyone sign up. See [Configuration](configuration.md#sign-up).

### The web server

Point your web server at the `public` folder, with PHP 8.4. MomCRM answers `/up` with a plain success page, which you can use as a health check.

### The queue worker

Email notifications, invoices sent by email, sending and syncing connected mailboxes, and mail delivered by Cloudflare all go through the queue. Keep a worker running:

```bash
php artisan queue:work
```

Use whatever keeps a process running on your server, such as systemd or Supervisor. After you change the code or `.env`, restart the workers so they pick it up:

```bash
php artisan queue:restart
```

The queue is kept in the database by default (`QUEUE_CONNECTION=database`), so it needs nothing else.

#### On Redis, with Horizon

With Redis, set `QUEUE_CONNECTION=redis` and the `REDIS_*` settings, and keep [Horizon](https://laravel.com/docs/horizon) running in place of `queue:work`:

```bash
php artisan horizon
```

Horizon starts one worker and adds more while jobs wait, up to `HORIZON_MAX_PROCESSES` (3 by default). Platform admins see the queue, its throughput and its failed jobs at `/horizon`; no one else can open it. After you change the code or `.env`, have Horizon finish its jobs and stop, for systemd or Supervisor to start it again:

```bash
php artisan horizon:terminate
```

Jobs still waiting in the database when you switch run only once something works the database queue, such as `php artisan queue:work database --stop-when-empty`. The Docker image does that by itself.

### The scheduler

Run the scheduler every minute from cron:

```bash
* * * * * cd /path/to/momcrm && php artisan schedule:run
```

It runs these, in UTC:

| Command                    | When                           | What it does                                                                                                                                                                                  |
| -------------------------- | ------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `broadcasts:run`           | Every minute                   | Starts scheduled broadcasts and sends the next emails of those going out. See [Marketing emails](marketing-emails.md).                                                                        |
| `sequences:run`            | Every minute                   | Sends the emails of sequences that are due, and looks for people who joined or left their segments.                                                                                           |
| `mailboxes:sync`           | Every five minutes             | Reads new mail from every connected mailbox.                                                                                                                                                  |
| `tickets:warn-sla`         | Every five minutes             | Warns assignees before a ticket's SLA runs out.                                                                                                                                               |
| `attendance:remind`        | Every hour                     | Reminds members who are still clocked in after their day.                                                                                                                                     |
| `tickets:remind-due`       | Daily at 07:00                 | Tells assignees about open tickets due tomorrow.                                                                                                                                              |
| `model:prune`              | Daily                          | Deletes audit log and activity rows past their retention.                                                                                                                                     |
| `momcrm:check-for-updates` | Daily at 04:17                 | Asks GitHub for the newest release, unless `MOMCRM_CHECK_FOR_UPDATES=false`.                                                                                                                  |
| `services:invoice`         | The 2nd of each month at 00:00 | Invoices customers' services that are due, emailing those of companies billed Automatic. See [Services and billing](billing.md#the-monthly-run).                                              |
| `services:expire`          | Daily at 01:00                 | Moves on the expiry date of services that renew by themselves, and turns off the others once they have expired and been billed. See [Services and billing](billing.md#expiry-and-auto-renew). |
| `horizon:snapshot`         | Every five minutes             | Keeps the queue's figures for Horizon, when the queue is on Redis.                                                                                                                            |

### Live updates (optional)

Without a websocket server, the few pages that need fresh data poll for it. To have them update the moment something changes, run Reverb:

1. Set `BROADCAST_CONNECTION=reverb` and give `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET` random values.
2. Set `REVERB_HOST`, `REVERB_PORT` and `REVERB_SCHEME` to where browsers reach Reverb.
3. Rebuild the front end with `npm run build`, because the `VITE_REVERB_*` values are built into it.
4. Keep `php artisan reverb:start` running, like the queue worker.

See [Configuration](configuration.md#broadcasting) for the settings.

## Files

Uploaded files, such as attachments and article images, are kept on the disk named by `FILESYSTEM_DISK`:

- **`local`**, the default, keeps them in `storage/app/private` on the server. Back that folder up with the database. If you run more than one server or container, they must share it.
- **`s3`** keeps them in a bucket at Amazon S3 or any S3-compatible service, such as Cloudflare R2. Fill in the `AWS_*` settings; for a service other than Amazon, set `AWS_ENDPOINT` too.

Files are always served through MomCRM, which checks who may see them, so the bucket doesn't need to be public. MomCRM reads every file from the disk set now, so if you switch disks later, move the existing files yourself. See [Configuration](configuration.md#files).

## Email

People sign in with codes sent by email, and invitations go out by email, so a live install needs a mail server. Until `MAIL_MAILER` is `smtp` and the `MAIL_*` settings are filled in, emails are only written to the log. The installer asks for them; you can also change them later in `.env` or from **Settings → Environment**. See [Configuration](configuration.md#mail).

## The first account

Open the address you gave and sign in with the email and password from the installer. What you see next is described in [Getting started](getting-started.md).

The first account is a platform admin. Platform admins see **Settings → Environment**, where they can change the installation's settings and update MomCRM. To make someone else one, or to stop them being one:

```bash
php artisan users:platform-admin someone@example.com
php artisan users:platform-admin someone@example.com --revoke
```

There is no page for this, so nobody can make themselves a platform admin from the app.

## Developing

On your own machine, answer no to the live install question, then start everything with:

```bash
composer run dev
```

It runs the site at http://localhost:8000, a queue listener, Vite and the other development processes. `php artisan dev:list` shows them.
