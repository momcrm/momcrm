# Coolify

How to deploy MomCRM on Coolify from its repository, the settings Coolify asks for, and how to give MomCRM a token so it can update itself.

## What to create

In [Coolify](https://coolify.io), create a resource from MomCRM's repository, `https://github.com/momcrm/momcrm`, and choose the **Docker Compose** build pack. Coolify reads `docker-compose.yaml`, which runs four services from one image built by `docker/Dockerfile`:

- **momcrm**, the site, on port 8080.
- **worker**, the queue worker.
- **scheduler**, which runs MomCRM's scheduled tasks.
- **postgres**, PostgreSQL 18.

Uploaded files are kept in the `momcrm-files` volume the three MomCRM services share, and the database in `momcrm-postgres`.

Give the `momcrm` service a domain, then deploy. Coolify puts its proxy in front of the site, and the compose file sets `TRUSTED_PROXIES=*` so MomCRM knows requests arrive over HTTPS. The site waits for the database and sets it up on its first start; the worker and the scheduler start once the site is healthy.

## Environment

Coolify fills in most values itself:

| Variable                                             | What Coolify does                                                      |
| ---------------------------------------------------- | ---------------------------------------------------------------------- |
| `SERVICE_URL_MOMCRM`                                 | The `momcrm` service's domain. It becomes `APP_URL`.                   |
| `SERVICE_REALBASE64_APPKEY`                          | Generated. It becomes `APP_KEY`, without which the site doesn't start. |
| `SERVICE_PASSWORD_ADMIN`                             | Generated. The first account's password is this followed by `-Aa1`.    |
| `SERVICE_USER_POSTGRES`, `SERVICE_PASSWORD_POSTGRES` | Generated, for PostgreSQL.                                             |
| `ADMIN_EMAIL`                                        | Asked for: the email address of the first account.                     |

You can also set:

| Variable                                                                                         | Default         | What it is                                                                                                                    |
| ------------------------------------------------------------------------------------------------ | --------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `APP_NAME`                                                                                       | `MomCRM`        | The app's name, used in emails.                                                                                               |
| `ADMIN_FIRST_NAME`, `ADMIN_LAST_NAME`                                                            | `Admin`, `User` | The first account's name.                                                                                                     |
| `POSTGRES_DB`                                                                                    | `momcrm`        | The database's name.                                                                                                          |
| `AUTH_CONFIRMATION_TIMEOUT`                                                                      | `600`           | How many seconds someone isn't asked again after [confirming it's them](signing-in.md#confirming-its-you).                    |
| `MAIL_MAILER`                                                                                    | `log`           | Set to `smtp` to send email.                                                                                                  |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`                  | Port `587`      | The SMTP server and the address to send from.                                                                                 |
| `MARKETING_*`                                                                                    |                 | Whether marketing emails are sent, and a mail server of their own. See [Marketing emails](configuration.md#marketing-emails). |
| `FILESYSTEM_DISK`                                                                                | `local`         | Set to `s3` to keep uploads in a bucket.                                                                                      |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT` |                 | The bucket, for `s3`. `AWS_ENDPOINT` is for an S3-compatible service other than Amazon.                                       |

The compose file passes the mail and bucket settings to all three MomCRM services. Each service gets only the variables listed under its `environment` in `docker-compose.yaml`. See [Configuration](configuration.md) for what each one does.

## Signing in

Sign in with `ADMIN_EMAIL` and the first account's password: the value of `SERVICE_PASSWORD_ADMIN` in Coolify's environment variables, followed by `-Aa1`. Then change it in the app.

That account is a platform admin, who sees **Settings → Environment** and can update MomCRM.

## Email

Emails are only written to the logs until you set `MAIL_MAILER` to `smtp` and fill in the `MAIL_*` variables. Sign-in codes and invitations need it. Redeploy after changing them.

## Updating

Read the [changelog](../CHANGELOG.md) before you update. A new major version comes with steps to do by hand. See [Updating](updating.md).

### In one click from MomCRM

A platform admin can update MomCRM from **Settings → Environment** once MomCRM has a Coolify API token and the application's Deploy Webhook:

1. In Coolify, turn on **Settings → Advanced → API access**, and allow the IP address of the server MomCRM runs on.
2. Under **Keys & Tokens → API tokens**, create a token with the `read`, `write` and `deploy` permissions. Add `read:sensitive` and `delete` if you also want to edit MomCRM's variables from **Settings → Environment**.
3. Copy the Deploy Webhook from the MomCRM application's **Webhooks** tab. It looks like `https://coolify.example.com/api/v1/deploy?uuid=…`.
4. In MomCRM, open **Settings → Environment**, click **Update**, paste the Deploy Webhook and the token, and click **Update to** the new version.

MomCRM finds Coolify's address and the application from the webhook, and asks Coolify about the application before it keeps the token. It refuses an application that isn't built from MomCRM's own repository (`momcrm/momcrm`) or doesn't run its published image (`ghcr.io/momcrm/momcrm`), such as a fork or a private deploy repository. Update those the way you deploy them.

To update, MomCRM points the application at the new release and asks Coolify to deploy it:

- An application built from the repository, as above, has its branch set to the release's tag, such as `v0.7.0`.
- An application that runs the published image has its image tag set to the release, such as `0.7.0`. Only the application whose webhook you gave is changed, so if the worker and the scheduler run as other applications, update them yourself.

The site updates the database when it starts. The token is kept encrypted, and from then on an update takes one click. **Forget token** in the same dialog removes it. A new major version is never updated this way; the dialog shows the steps to do by hand instead.

If Coolify refuses the token, MomCRM shows Coolify's reason, such as API access being off or the server's IP address not being allowed.

### By hand

Do what the one-click update does: in the application's settings, set the branch to the new release's tag, such as `v0.7.0`, and redeploy. Redeploying without changing the branch builds the same branch again. For an application that runs the published image, change its image tag instead.

## Changing variables

Change variables in Coolify, then redeploy. MomCRM writes no `.env` in its containers, so these variables are all its settings.

Once MomCRM has a Coolify token with the `read:sensitive` and `delete` permissions, as in [one-click updates](#in-one-click-from-momcrm), a platform admin can also change them from **Settings → Environment**. See [Configuration](configuration.md#settings--environment).
