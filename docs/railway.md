# Railway

What the Railway template sets up, how to sign in the first time, email and your own domain, and how to keep MomCRM up to date there.

## Deploy the template

Open the [MomCRM template on Railway](https://railway.com/deploy/momcrm) and deploy it. It asks for one thing: the email address of the first account.

The template sets up:

- **MomCRM**, the site.
- **Worker**, the queue worker.
- **Scheduler**, which runs MomCRM's scheduled tasks.
- **Postgres**, the database.
- **A bucket** for uploaded files.

MomCRM, Worker and Scheduler run a release's [Docker image](docker.md), such as `ghcr.io/momcrm/momcrm:0.7.0`, not the latest code. Railway starts them all at once; the site waits for the database, and the worker and the scheduler wait until it is up to date, so a new install doesn't fail when MomCRM is up before MySQL.

## Signing in

The first account's password is generated. Copy `ADMIN_PASSWORD` from the MomCRM service's variables, sign in at the service's address with it and the email you gave, then change the password in the app.

That account is a platform admin, who sees **Settings → Environment** and can update MomCRM.

## Email

Emails are only written to the logs until you set `MAIL_MAILER` to `smtp` and fill in the other `MAIL_*` variables: `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS`. Sign-in codes and invitations need it.

Give MomCRM, Worker and Scheduler the same values: sign-in codes are sent by the site, and most notifications by the worker. See [Configuration](configuration.md#mail).

## Your own domain

Add your domain to the MomCRM service in Railway, then set `APP_URL` to it, such as `https://crm.example.com`. Links in emails are built from `APP_URL`. If you set up Google or Microsoft sign-in, add the callback addresses on the new domain there too (see [Configuration](configuration.md#google-and-microsoft)).

## Changing variables

Change variables on the services in Railway, then deploy them so they take effect. MomCRM writes no `.env` in its containers, so these variables are all its settings. The [Configuration](configuration.md) page lists what each one does.

Once MomCRM has a Railway project token, as for [one-click updates](#in-one-click-from-momcrm), a platform admin can also change MomCRM's variables from **Settings → Environment**. See [Configuration](configuration.md#settings--environment).

## Updating

Read the [changelog](../CHANGELOG.md) before you update. A new major version comes with steps to do by hand. See [Updating](updating.md) for how versions work.

### By hand

1. In your Railway project, open the MomCRM, Worker and Scheduler services in turn.
2. In each one's **Settings → Source**, change the image's tag to the new release, such as `ghcr.io/momcrm/momcrm:0.7.0`, then deploy.

The database is updated before the new version of the site takes requests, and the worker and the scheduler wait for it.

### Automatic updates

To get new releases without changing the tag yourself, open each service's **Settings → Source → Configure Auto Updates** and choose minor updates and patches. A new major version still needs you, because it comes with steps to do by hand.

### In one click from MomCRM

A platform admin can update MomCRM from **Settings → Environment** once MomCRM has a Railway project token:

1. In your Railway project, open **Settings → Tokens**.
2. Create a token for the environment MomCRM runs in.
3. In MomCRM, open **Settings → Environment**, click **Update**, paste the token, and click **Update to** the new version.

MomCRM checks the token with Railway first. A project token reaches only one environment of one project; if it is for a different environment than the one MomCRM runs in, MomCRM refuses it. MomCRM then moves every service in that environment that runs `ghcr.io/momcrm/momcrm` to the new release's image, and Railway deploys them. The page follows the update until the new version runs.

The token is kept encrypted, and from then on an update takes one click. **Forget token** in the same dialog removes it. A new major version is never updated this way; the dialog shows the steps to do by hand instead.

Installs from the template made before 0.1.0 build from `main` instead of running the image. MomCRM finds no service running its image there, so it has nothing to update in one click; those services update when they are redeployed.
