# MomCRM

An open-source CRM built with Laravel and Inertia. Website: [momcrm.app](https://momcrm.app).

## Stack

- [Laravel 13](https://laravel.com) (PHP 8.4+)
- [Inertia.js](https://inertiajs.com) + React 19 + TypeScript
- Tailwind CSS + [shadcn/ui](https://ui.shadcn.com)
- MySQL
- Pest for tests

## Getting started

Requirements: PHP 8.4+, Composer, Node.js 22+, MySQL 8+.

```bash
git clone <repo-url> momcrm
cd momcrm
composer install
php artisan momcrm:install
composer run dev
```

`momcrm:install` asks for the address, database and mail server, writes them to `.env`, creates the database and its tables, makes your account and builds the front-end assets. It is safe to run again: it starts from the current settings and only writes what changed.

For a scripted install, put the settings in `.env` or the environment and run it without questions:

```bash
php artisan momcrm:install --no-interaction \
    --email=you@example.com --first-name=Ada --last-name=Lovelace --password='a strong password'
```

The app runs at http://localhost:8000.

## Deploy on Railway

[![Deploy on Railway](https://railway.com/button.svg)](https://railway.com/deploy/momcrm?utm_medium=integration&utm_source=button&utm_campaign=momcrm)

The template sets up the app, a queue worker, the scheduler, MySQL and a bucket for uploaded files. It asks for one thing: the email address of the first account.

- **Signing in.** The first account's password is generated. Copy `ADMIN_PASSWORD` from the MomCRM service's variables, sign in with it, then change it in the app.
- **Email.** Emails are only written to the logs until you set `MAIL_MAILER` to `smtp` and fill in the `MAIL_*` variables. Sign-in codes and invitations need it.
- **Your own domain.** Add it to the MomCRM service and set `APP_URL` to it.

## Deploy on Coolify or with Docker Compose

`docker-compose.yaml` runs MomCRM, a queue worker, the scheduler and MySQL from one image built by `docker/Dockerfile`. Uploaded files are kept in a volume the three share.

On [Coolify](https://coolify.io), create a resource from this repository and choose the Docker Compose build pack. Coolify generates the app key and passwords and asks for `ADMIN_EMAIL`, the email address of the first account. Give the `momcrm` service a domain.

- **Signing in.** The first account's password is `SERVICE_PASSWORD_ADMIN` followed by `-Aa1`. Sign in with it, then change it in the app.
- **Email.** Emails are only written to the logs until you set `MAIL_MAILER` to `smtp` and fill in the `MAIL_*` variables.
- **Files in S3.** Set `FILESYSTEM_DISK` to `s3` and fill in the `AWS_*` variables.

Without Coolify, give Docker Compose the values Coolify would fill in, in a file kept out of Git, for example `docker.env`:

```dotenv
SERVICE_URL_MOMCRM=https://crm.example.com
# openssl rand -base64 32
SERVICE_REALBASE64_APPKEY=
# The first account's password is this followed by -Aa1.
SERVICE_PASSWORD_ADMIN=
SERVICE_USER_MYSQL=momcrm
SERVICE_PASSWORD_MYSQL=
SERVICE_PASSWORD_MYSQLROOT=
ADMIN_EMAIL=you@example.com
```

Then run `docker compose --env-file docker.env up -d --build`. The site listens on port 8080 inside the `momcrm` container; put your proxy in front of it.

## Behind a proxy

When MomCRM runs behind a load balancer or a host's proxy that isn't set up above, set `TRUSTED_PROXIES` so it knows requests arrive over HTTPS. See `.env.example`.

## Testing

```bash
composer test
```

## Contributing

Contributions are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md) and please follow our [Code of Conduct](CODE_OF_CONDUCT.md).

## Security

If you find a security vulnerability, please report it privately through [GitHub's private vulnerability reporting](https://github.com/momcrm/momcrm/security/advisories/new) instead of opening a public issue. See [SECURITY.md](SECURITY.md).

## License

MomCRM is open-source software licensed under the [MIT license](LICENSE).
