# Configuration

The environment settings MomCRM reads, grouped by what they do, and what platform admins can change from Settings → Environment.

## Where settings live

From source, settings live in `.env` in MomCRM's folder; `php artisan momcrm:install` creates it from `.env.example` and fills in the essentials. In a container, they come only from the environment the host passes in: the Docker image runs the installer with `--without-env-file`, so no `.env` is written there. A real environment variable wins over the same key in `.env`.

If you cache the config (`php artisan optimize` or `php artisan config:cache`), MomCRM reads `.env` again only when the cache is rebuilt. Queue workers keep the settings they started with until they restart (`php artisan queue:restart`).

## The app

| Variable                    | Default            | What it is                                                                                                                                                                                                                                                                                                |
| --------------------------- | ------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `APP_NAME`                  | `Laravel`          | The app's name, used as the sender's name in emails. `.env.example` sets `MomCRM`.                                                                                                                                                                                                                        |
| `APP_URL`                   | `http://localhost` | The address people open MomCRM at, such as `https://crm.example.com`. Links in emails are built from it.                                                                                                                                                                                                  |
| `APP_KEY`                   |                    | The encryption key, `base64:` followed by 32 random bytes in base64. The installer generates it into `.env`. In the Docker image it has to be set in the environment, or the installer stops.                                                                                                             |
| `APP_PREVIOUS_KEYS`         |                    | Earlier keys, comma-separated, so values encrypted with them can still be read after you change `APP_KEY`.                                                                                                                                                                                                |
| `APP_ENV`                   | `production`       | `production` for a live install, which asks for strong passwords. On anything else, a password needs only 8 characters.                                                                                                                                                                                   |
| `APP_DEBUG`                 | `false`            | `true` shows error details. Keep it `false` on a live install.                                                                                                                                                                                                                                            |
| `TRUSTED_PROXIES`           |                    | Behind a load balancer or a host's proxy: `*` for whatever is in front of the app, or a comma-separated list of addresses and ranges. Leave it empty when people reach the app directly, or anyone could claim another IP address.                                                                        |
| `AUTH_CONFIRMATION_TIMEOUT` | `600`              | How many seconds someone isn't asked again after [confirming it's them](signing-in.md#confirming-its-you). A team can choose [its own time](team-and-access.md#how-long-secrets-can-be-revealed) for revealing its secrets. It was called `AUTH_PASSWORD_TIMEOUT`, which still works when this isn't set. |

Keep `APP_KEY` safe and don't change it. It encrypts company secrets, connector credentials, the tokens for one-click updates and the keys AI apps connect with, and signs sessions; with a different key those can't be read, everyone is signed out and AI apps have to be connected again. For the same reason **Settings → Environment** never shows it or lets anyone change it.

## Sign-up

| Variable             | Default | What it is                                                                                 |
| -------------------- | ------- | ------------------------------------------------------------------------------------------ |
| `MOMCRM_OPEN_SIGNUP` | `false` | `true` lets anyone who can reach the sign-up page make an account and a team of their own. |

Without it, MomCRM is invite-only: an account can only be made for an address with a pending team invitation, for the very first account on a server with no accounts yet, or by `php artisan momcrm:install`. Company contacts sign in to the portal either way. See [Signing in and your account](signing-in.md#a-new-address).

## Database

MomCRM runs on PostgreSQL 16 or newer, and on no other database. To bring an install over from MySQL, see [Moving from MySQL to PostgreSQL](moving-to-postgresql.md).

| Variable        | Default     | What it is                                                                                                                                    |
| --------------- | ----------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `DB_CONNECTION` | `pgsql`     | Leave it as `pgsql`.                                                                                                                          |
| `DB_HOST`       | `127.0.0.1` | The database server.                                                                                                                          |
| `DB_PORT`       | `5432`      | Its port.                                                                                                                                     |
| `DB_DATABASE`   | `laravel`   | The database's name.                                                                                                                          |
| `DB_USERNAME`   | `root`      | Who to connect as.                                                                                                                            |
| `DB_PASSWORD`   |             | Their password.                                                                                                                               |
| `DB_URL`        |             | All of the above in one URL, such as `postgresql://user:password@host:5432/momcrm`. When it is set, the installer asks no database questions. |
| `DB_SSLMODE`    | `prefer`    | Whether to connect over TLS: `require` to insist on it, `disable` for none.                                                                   |

Lists are put in order by the database, so names sort the way its collation says. A database made with a language's collation, such as `en_US.UTF-8`, sorts names the way people expect; one made with the `C` collation sorts capital letters before small ones.

## Mail

People sign in with codes sent by email, and invitations go out by email, so a live install needs a mail server.

| Variable            | Default             | What it is                                                                                                                    |
| ------------------- | ------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `MAIL_MAILER`       | `log`               | `smtp` to send email. `log` only writes emails to the log.                                                                    |
| `MAIL_HOST`         | `127.0.0.1`         | The SMTP server.                                                                                                              |
| `MAIL_PORT`         | `2525`              | Its port, often `587`.                                                                                                        |
| `MAIL_USERNAME`     |                     | Who to sign in to it as.                                                                                                      |
| `MAIL_PASSWORD`     |                     | Their password.                                                                                                               |
| `MAIL_SCHEME`       |                     | `smtps` for a server that expects TLS from the start (usually port 465). Leave it empty otherwise.                            |
| `MAIL_URL`          |                     | The SMTP settings in one URL, in place of the ones above.                                                                     |
| `MAIL_EHLO_DOMAIN`  | `APP_URL`'s host    | The name MomCRM gives the SMTP server when it connects.                                                                       |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | The address emails come from. `.env.example` sets `hello@momcrm.app`; change it to an address your mail server may send from. |
| `MAIL_FROM_NAME`    | `APP_NAME`          | The name emails come from. Emails a team sends its customers, such as invoices, come from the team's name instead.            |

The site sends sign-in codes itself, and the queue worker sends most notifications and emailed invoices, so both need these settings.

### Marketing emails

Broadcasts and sequences go out through the mail server above unless you give them one of their own. If your mail service is only for transactional email, or you don't want marketing emails to affect how your sign-in codes and invoices are delivered, set `MARKETING_MAILER` to `marketing`, fill in the SMTP server of a service that allows marketing email, and send from an address on a subdomain set up for it, such as `news@mail.example.com`.

How to write and send them is covered in [Marketing emails](marketing-emails.md). A team needs a postal address in **Settings → Billing details** before its marketing emails go out, as every one of them shows it. Whoever sends a broadcast or turns on a sequence also confirms that everyone in the segment agreed to be emailed.

| Variable                      | Default             | What it is                                                                                                                |
| ----------------------------- | ------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| `MARKETING_BROADCASTS`        | `true`              | `false` turns broadcasts and sequences off. What exists stays readable, and nothing is sent.                              |
| `MARKETING_MAILER`            | `MAIL_MAILER`       | `marketing` to send marketing emails through the SMTP server below. It can also name another mailer in `config/mail.php`. |
| `MARKETING_FROM_ADDRESS`      | `MAIL_FROM_ADDRESS` | The address marketing emails come from, in the team's name. Replies go there too unless the team gives another address.   |
| `MARKETING_MAIL_HOST`         |                     | The SMTP server for marketing emails.                                                                                     |
| `MARKETING_MAIL_PORT`         | `587`               | Its port.                                                                                                                 |
| `MARKETING_MAIL_USERNAME`     |                     | Who to sign in to it as.                                                                                                  |
| `MARKETING_MAIL_PASSWORD`     |                     | Their password.                                                                                                           |
| `MARKETING_MAIL_SCHEME`       |                     | `smtps` for a server that expects TLS from the start (usually port 465). Leave it empty otherwise.                        |
| `MARKETING_EMAILS_PER_MINUTE` | `60`                | How many emails one broadcast, or one sequence, sends a minute.                                                           |
| `MARKETING_POINTS_OPENED`     | `1`                 | The points an address's email score gets the first time it opens a marketing email.                                       |
| `MARKETING_POINTS_CLICKED`    | `3`                 | The points it gets the first time it follows a link in one.                                                               |

The site sends the tests and the queue worker sends the rest, so give both the same values, and the scheduler too. Send yourself a test after changing them: an email the server refuses is not tried again.

#### Amazon SES

MomCRM can work more closely with Amazon SES when marketing emails go out through it. All of these are optional.

| Variable                          | What it is                                                                                                                |
| --------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| `MARKETING_SES_CONFIGURATION_SET` | The name of an SES configuration set. Each marketing email is sent with it and says which team it is from.                |
| `MARKETING_SES_TOPIC_ARN`         | The ARN of the SNS topic that configuration set publishes to. Bounces and spam complaints are taken from it and no other. |
| `MARKETING_SES_IDENTITY_ARN`      | The ARN of the verified domain in SES, such as `arn:aws:ses:us-east-1:123456789012:identity/mail.example.com`.            |
| `MARKETING_SES_KEY`               | An IAM access key that may call `ses:CreateTenant`, `ses:CreateTenantResourceAssociation` and `ses:GetTenant`.            |
| `MARKETING_SES_SECRET`            | Its secret. This is not the SMTP password, which SES gives you separately.                                                |

**Bounces and complaints.** Set the first two. In SES, give the configuration set an event destination that publishes hard bounces and complaints to the SNS topic, then subscribe `https://your-domain/webhooks/ses` to the topic over HTTPS, with raw message delivery off. MomCRM confirms the subscription itself, so set the variables first. An address that bounces for good, or whose owner reports an email as spam, is then unsubscribed from the marketing emails of the team that sent it, and the broadcast or sequence shows that email as bounced or reported as spam. Your team can subscribe a bounced address again once it is fixed; after a spam report only the person can. SES may still hold the address on its own suppression list, where you remove it in the SES console.

**A tenant for each team.** Set the other three as well. Each team then sends as an SES tenant of its own, made the first time it sends, so SES can pause one team without stopping the rest. While a team is paused, or SES can't be reached, its emails wait and go out afterwards. All teams still share your SES account's overall standing.

Connected mailboxes, which MomCRM reads and replies from, are set up in the app, not here. See [Email and connectors](connectors.md).

## Files

| Variable                      | Default | What it is                                                                                     |
| ----------------------------- | ------- | ---------------------------------------------------------------------------------------------- |
| `FILESYSTEM_DISK`             | `local` | Where uploads are kept: `local` for `storage/app/private` on the server, or `s3` for a bucket. |
| `AWS_ACCESS_KEY_ID`           |         | The bucket's access key.                                                                       |
| `AWS_SECRET_ACCESS_KEY`       |         | Its secret.                                                                                    |
| `AWS_DEFAULT_REGION`          |         | The bucket's region.                                                                           |
| `AWS_BUCKET`                  |         | The bucket's name.                                                                             |
| `AWS_ENDPOINT`                |         | For an S3-compatible service other than Amazon, such as Cloudflare R2: its endpoint URL.       |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `false` | `true` for services that need the bucket in the path rather than the host name.                |

Files are served through MomCRM, which checks who may see them, so the bucket can stay private. MomCRM reads every file from the disk set now; if you switch, move the existing files yourself.

## Queue, cache and sessions

All three are kept in the database by default, so MomCRM needs nothing besides PostgreSQL. `docker-compose.yaml` keeps the queue on Redis instead, and Horizon runs its workers: see [Installing](install.md#on-redis-with-horizon).

| Variable                | Default     | What it is                                                                                    |
| ----------------------- | ----------- | --------------------------------------------------------------------------------------------- |
| `QUEUE_CONNECTION`      | `database`  | Where queued jobs wait for the worker. `redis` runs them with Horizon.                        |
| `REDIS_HOST`            | `127.0.0.1` | The Redis server, for `QUEUE_CONNECTION=redis`. `REDIS_PORT` and `REDIS_PASSWORD` go with it. |
| `HORIZON_MAX_PROCESSES` | `3`         | The most queue workers Horizon runs at once.                                                  |
| `CACHE_STORE`           | `database`  | Where cached values are kept, including the result of the daily update check.                 |
| `SESSION_DRIVER`        | `database`  | Where sessions are kept.                                                                      |
| `SESSION_LIFETIME`      | `120`       | Minutes of inactivity before a session ends.                                                  |
| `SESSION_DOMAIN`        |             | The domain the session cookie is for. Leave it empty for the address MomCRM is on.            |
| `SESSION_SECURE_COOKIE` |             | `true` to send the session cookie over HTTPS only.                                            |

## Broadcasting

Without a websocket server, the few pages that need fresh data poll for it. With Reverb, they update the moment something changes.

| Variable                                                                            | Default               | What it is                                                                                          |
| ----------------------------------------------------------------------------------- | --------------------- | --------------------------------------------------------------------------------------------------- |
| `BROADCAST_CONNECTION`                                                              | `null`                | `reverb` to broadcast changes through Reverb.                                                       |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`                              |                       | Random values you choose.                                                                           |
| `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`                                       |                       | Where MomCRM and browsers reach Reverb, such as `crm.example.com`, `443` and `https`.               |
| `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`                                          | `0.0.0.0`, `8080`     | The address and port `php artisan reverb:start` listens on.                                         |
| `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME` | The `REVERB_*` values | What the front end connects to. They are built into it, so run `npm run build` after changing them. |

Keep `php artisan reverb:start` running alongside the queue worker. The Docker image doesn't run Reverb, and its front end is built without these settings.

## Google and Microsoft

Google and Microsoft each give MomCRM two things with one OAuth client: a **Sign in with** button for your team, and a connector for reading and sending a mailbox. Each appears only once both its client ID and secret are set.

| Variable                  | Default  | What it is                                                                                                |
| ------------------------- | -------- | --------------------------------------------------------------------------------------------------------- |
| `GOOGLE_CLIENT_ID`        |          | The OAuth client's ID, from Google Cloud.                                                                 |
| `GOOGLE_CLIENT_SECRET`    |          | Its secret.                                                                                               |
| `MICROSOFT_CLIENT_ID`     |          | The app registration's application (client) ID, from Microsoft Entra.                                     |
| `MICROSOFT_CLIENT_SECRET` |          | Its client secret.                                                                                        |
| `MICROSOFT_TENANT`        | `common` | Which accounts may sign in: `common` for any, or your directory (tenant) ID for only your organization's. |

Add both callback addresses to the client as redirect URIs, on the address people open MomCRM at:

|           | Sign-in                                           | Mailbox connector                                                |
| --------- | ------------------------------------------------- | ---------------------------------------------------------------- |
| Google    | `https://crm.example.com/auth/google/callback`    | `https://crm.example.com/settings/connectors/google/callback`    |
| Microsoft | `https://crm.example.com/auth/microsoft/callback` | `https://crm.example.com/settings/connectors/microsoft/callback` |

What the mailbox connectors ask for:

- **Google** reads and sends through the Gmail API, with the `gmail.readonly` and `gmail.send` scopes, so turn on the Gmail API for the client's project.
- **Microsoft** reads and sends through Microsoft Graph. Give the app registration the delegated permissions `offline_access`, `User.Read`, `Mail.ReadWrite` and `Mail.Send`, and `Mail.ReadWrite.Shared` and `Mail.Send.Shared` for shared mailboxes.

## Cloudflare

| Variable                   | Default | What it is                                                                               |
| -------------------------- | ------- | ---------------------------------------------------------------------------------------- |
| `CLOUDFLARE_CLIENT_ID`     |         | An OAuth client at Cloudflare, so people can connect a Cloudflare account by signing in. |
| `CLOUDFLARE_CLIENT_SECRET` |         | Its secret.                                                                              |

Without them, people connect a Cloudflare account with an API token instead. The OAuth client's redirect URI is `https://crm.example.com/settings/connectors/cloudflare/callback`. Cloudflare can only hand mail to MomCRM when MomCRM's address can be reached from the internet. See [Email and connectors](connectors.md).

## AI apps

Nothing needs setting for [AI apps](ai-apps.md). MomCRM makes the pair of keys that signs their connections the first time it needs one, and keeps it encrypted in the database. To use your own pair, set both:

| Variable               | Default | What it is                         |
| ---------------------- | ------- | ---------------------------------- |
| `PASSPORT_PRIVATE_KEY` |         | An RSA private key, in PEM format. |
| `PASSPORT_PUBLIC_KEY`  |         | The public key that belongs to it. |

Changing the keys disconnects every AI app.

## Updates

| Variable                   | Default | What it is                                                                                                                                            |
| -------------------------- | ------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| `MOMCRM_CHECK_FOR_UPDATES` | `true`  | Once a day MomCRM asks GitHub for its newest release, and sends nothing about the installation. Set to `false` if the server must not contact GitHub. |
| `MOMCRM_INSTALLED_WITH`    | `git`   | How this copy was installed, so **Settings → Environment** shows the right update steps first. The Docker image sets `docker`.                        |

Railway sets `RAILWAY_PROJECT_ID`, `RAILWAY_ENVIRONMENT_ID` and `RAILWAY_SERVICE_ID` itself. MomCRM reads them to know it runs on Railway, and which environment and service are its own. See [Updating](updating.md).

## Logs and retention

| Variable                   | Default  | What it is                                                                                                                           |
| -------------------------- | -------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `LOG_CHANNEL`              | `stack`  | Where logs go. `.env.example` uses `stack` with `LOG_STACK=daily`: a file per day in `storage/logs`. The Docker image uses `stderr`. |
| `LOG_STACK`                | `single` | The channels `stack` writes to, comma-separated.                                                                                     |
| `LOG_LEVEL`                | `debug`  | The least serious message that is logged.                                                                                            |
| `LOG_DAILY_DAYS`           | `14`     | How many daily log files to keep.                                                                                                    |
| `LOG_DAILY_JSON`           | `true`   | Writes daily log files as JSON.                                                                                                      |
| `AUDIT_LOG_RETENTION_DAYS` | `365`    | Audit log rows older than this are deleted, every day.                                                                               |
| `ACTIVITY_RETENTION_DAYS`  | `180`    | Activity rows older than this are deleted, every day.                                                                                |

## Docker only

The image's `web` container reads these to create the first account. See [Docker](docker.md#settings).

| Variable           | Default | What it is                          |
| ------------------ | ------- | ----------------------------------- |
| `ADMIN_EMAIL`      |         | Email address of the first account. |
| `ADMIN_PASSWORD`   |         | Its password.                       |
| `ADMIN_FIRST_NAME` | `Admin` | Its first name.                     |
| `ADMIN_LAST_NAME`  | `User`  | Its last name.                      |

## Settings → Environment

Platform admins can change the installation's settings from **Settings → Environment**. Team owners and admins can't; the settings belong to the whole installation, not a team.

Where it reads and writes:

- **A `.env` file**, whenever there is one. The variables are listed in file order.
- **Coolify or Railway**, when there is no `.env` and MomCRM has a token for the host. The Docker image writes no `.env`, so on those hosts the page uses the host's variables once it is connected. Connect it once from the page; it's the same token as for [one-click updates](updating.md#in-one-click). On Coolify the token also needs the `read:sensitive` and `delete` permissions.

On the page you can:

- **Search** the variables. Secrets are searched by name only.
- **Add**, **edit** and **remove** a variable. Keys are upper case letters, digits and underscores, starting with a letter. Type values unquoted; they are quoted as needed.
- **Reveal** a secret. Values whose names mention `KEY`, `SECRET`, `PASSWORD`, `TOKEN`, `WEBHOOK`, `PRIVATE`, `CREDENTIAL` and the like are hidden until revealed, one at a time. You [confirm it's you](signing-in.md#confirming-its-you) before revealing or changing anything.
- **Apply** the changes.

`APP_KEY` is never shown, changed or removed.

A change is saved straight away, but the running app uses it only once you apply. For a `.env`, every change first copies the old file to `storage/app/private/environment-backups`, which keeps the last 20. Applying rebuilds the cached config, if there is one, and restarts the queue workers after their current job. Long-running processes you started yourself, such as Reverb, keep their old values until you restart them. On Coolify or Railway, applying deploys MomCRM again with the saved variables, which takes a few minutes.

A wrong database or cache value can take the app down, and this page with it. On your own server you then fix `.env` over SSH, where the backups are; on a host, fix the variable there and deploy again.

Adding, changing, removing and revealing a variable, and applying, are recorded as activity, with the variable's name and never its value.
