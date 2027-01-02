# MomCRM

An open-source CRM built with Laravel and Inertia. Website: [momcrm.app](https://momcrm.app).

MomCRM keeps a service business in one place: the customers you look after, the tickets and projects you work on for them, what you bill them, and a portal where they can see it all.

![Home: your tickets, deadlines, project progress and recent activity](.github/screenshots/home.webp)

## Features

- [Tickets](#tickets)
- [Projects and planning](#projects-and-planning)
- [Inbox and messages](#inbox-and-messages)
- [Customers](#customers)
- [Services and billing](#services-and-billing)
- [Knowledge base](#knowledge-base)
- [Customer portal](#customer-portal)
- [Attendance](#attendance)
- [Team and access](#team-and-access)
- [Make it yours](#make-it-yours)
- [Email and connectors](#email-and-connectors)
- [AI apps](#ai-apps)
- [Everywhere](#everywhere)

### Tickets

Every request and job, for customers and for your own projects. See them as a list, a board or a table, and filter, sort and group them however you like. Statuses, priorities, types and labels are your team's own, and each status counts as open or closed.

![Tickets as a list, grouped by status](.github/screenshots/tickets.webp)

A ticket has its customer, contact, location, project, group, due date and estimate, plus subtasks, files and linked knowledge base articles. Comments are internal notes or replies to the customer, and `@mentions` notify a teammate. Open a ticket in a drawer beside the list or as a full page. SLA policies set first-response and resolution targets per priority, in business hours or around the clock, with a policy per customer; each ticket shows its clock, the views filter by breached or due soon, and the assignee is warned before a deadline.

<p>
  <img src=".github/screenshots/tickets-board.webp" alt="Tickets as a board" width="49%">
  <img src=".github/screenshots/ticket.webp" alt="A ticket with its details and comments" width="49%">
</p>

### Projects and planning

Projects for customer jobs and your own work, each with a lead, a group, milestones and its tickets, shown as a list, a board, a table, a calendar or a timeline. The Overview shows the whole workspace: every project's progress, tickets by status and each person's workload.

<p>
  <img src=".github/screenshots/project.webp" alt="A project with its progress, upcoming tickets and milestones" width="49%">
  <img src=".github/screenshots/overview.webp" alt="The workspace overview" width="49%">
</p>

The calendar puts tickets on the day they're due and shows who is on leave; drag a ticket to reschedule it. The timeline lays out every dated ticket by project; drag a bar to move it.

<p>
  <img src=".github/screenshots/calendar.webp" alt="The calendar" width="49%">
  <img src=".github/screenshots/timeline.webp" alt="The timeline" width="49%">
</p>

### Inbox and messages

Mentions, assignments, comments and new customer tickets land in your inbox, with the ticket's conversation beside it so you can reply straight away. Message one teammate or several from Messages, in the same place. Each person chooses which notifications are also emailed to them, and pages update live as teammates work.

<p>
  <img src=".github/screenshots/inbox.webp" alt="The inbox with a ticket's conversation open" width="49%">
  <img src=".github/screenshots/messages.webp" alt="Direct messages" width="49%">
</p>

### Customers

The businesses you work for, with their contacts, locations, assets, services, contracts, files and secrets, plus their tickets, projects, invoices, payments and statement. Import customers and contacts from a CSV.

<p>
  <img src=".github/screenshots/customers.webp" alt="The customer list" width="49%">
  <img src=".github/screenshots/customer.webp" alt="A customer's dashboard" width="49%">
</p>

### Leads, deals and marketing

Keep the people who might buy as leads, by hand or from a form on your website, and turn them into deals with an amount, a probability and an expected close date. Both come as a list or a board, with tasks, notes and files. Save any filtered list of leads or contacts as a segment, then send it a broadcast or a sequence of emails and see who opened them and followed a link.

### Services and billing

Keep a list of rates, each priced in every currency you bill in, and products for one-off sales. A customer's services are billed from those rates each month, prorated when they start partway through, with payment terms, one-off charges and time logged on tickets at an hourly price. Bill one customer now or run billing for everyone at once.

<p>
  <img src=".github/screenshots/services.webp" alt="Services" width="49%">
  <img src=".github/screenshots/customer-billing.webp" alt="Billing a customer's services" width="49%">
</p>

Invoices are numbered with your own prefix, emailed with a PDF, and carry your billing details and tax ID. Record payments and spread them across invoices, keep credit, and send receipts and statements.

<p>
  <img src=".github/screenshots/invoice.webp" alt="An invoice" width="49%">
  <img src=".github/screenshots/payments.webp" alt="Payments" width="49%">
</p>

Import bank statements (CSV, OFX or BPAY) and MomCRM matches each deposit to the customer who paid it, by invoice number, customer number, payer name or your own rules. Apply a deposit and it becomes their payment.

![Bank feeds: deposits matched to customers](.github/screenshots/bank-feeds.webp)

### Knowledge base

The how-tos and notes your team relies on, written in a rich editor with images, tables and code. Articles have categories, labels, review dates and versions you can look back through, and link to tickets, assets and services. Confidential articles are only shown to the roles that may read them, and customer articles are shared in the portal.

<p>
  <img src=".github/screenshots/knowledge-base.webp" alt="The knowledge base" width="49%">
  <img src=".github/screenshots/article.webp" alt="An article" width="49%">
</p>

### Customer portal

Your customers' contacts sign in on the same page as your team and get a portal of their own: their tickets, which they can raise, reply to and close; their invoices, receipts and statement; their services and assets; and the articles shared with them. Access rules decide what each contact role may see.

<p>
  <img src=".github/screenshots/portal-home.webp" alt="The customer portal's home page" width="49%">
  <img src=".github/screenshots/portal-ticket.webp" alt="A ticket in the customer portal" width="49%">
</p>

### Attendance

Staff clock in and out, and take breaks, from the bar at the top of every page. Set work schedules and holidays, ask for and approve leave, and send weekly timesheets to an owner or admin to approve and export.

<p>
  <img src=".github/screenshots/attendance.webp" alt="Who is working today" width="49%">
  <img src=".github/screenshots/timesheets.webp" alt="Timesheets" width="49%">
</p>

### Team and access

Invite people by email, give each a role (owner, admin or member) and put them in groups. Access rules, which owners and admins edit, decide who may change what, for staff and for customers' contacts. Every change is kept in an audit log, and each person and team has an activity feed.

<p>
  <img src=".github/screenshots/members.webp" alt="Members" width="49%">
  <img src=".github/screenshots/access-rules.webp" alt="Access rules" width="49%">
</p>

### Make it yours

Add your own fields to any built-in record, such as tickets, customers or invoices, and create your own kinds of record, like vehicles or licences, each with its own list in the sidebar and links to everything else. Ticket statuses, priorities, types, labels, contact roles and leave types are all your team's to change.

![A custom object: vehicles with their own fields](.github/screenshots/custom-object.webp)

<p>
  <img src=".github/screenshots/settings-objects.webp" alt="Objects settings" width="49%">
  <img src=".github/screenshots/settings-workflow.webp" alt="Workflow settings" width="49%">
</p>

### Email and connectors

Connect a Microsoft 365 or Google mailbox, any IMAP/SMTP server or Cloudflare Email Routing, and emails sent to it become tickets. Replies go back from the same address, and an email is shown just as it was sent.

![Connectors](.github/screenshots/connectors.webp)

### AI apps

Connect Claude, ChatGPT, Cursor or another AI app over MCP and ask it about your tickets, companies, deals, invoices and articles, or have it open tickets, add notes and log time. It works with your own access, in the one team you choose, and only once the team's owner allows AI apps. See [AI apps](docs/ai-apps.md).

### Everywhere

- Press <kbd>⌘</kbd> <kbd>K</kbd> to search everything or jump anywhere, or <kbd>G</kbd> then a letter to go straight to a page.
- Sign in with an emailed code, a password, a passkey, Google or Microsoft, with optional two-factor authentication.
- Light and dark themes.
- Favorites, an archive, and more than one team per account.

<p>
  <img src=".github/screenshots/command-palette.webp" alt="The command palette" width="49%">
  <img src=".github/screenshots/home-dark.webp" alt="Home in the dark theme" width="49%">
</p>

## Stack

- [Laravel 13](https://laravel.com) (PHP 8.4+)
- [Inertia.js](https://inertiajs.com) + React 19 + TypeScript
- Tailwind CSS + [shadcn/ui](https://ui.shadcn.com)
- PostgreSQL
- Pest for tests

## Getting started

Requirements: PHP 8.4+, Composer, Node.js 22+, PostgreSQL 16+.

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

## Try it with Docker

From a clone of this repository, Docker is all you need, with nothing to fill in first:

```bash
docker compose -f docker-compose.quickstart.yaml up -d
docker compose -f docker-compose.quickstart.yaml logs setup
```

The second command prints the address, `http://localhost:8080`, and the email address and password to sign in with. Enter the email address, then choose **Use a password instead**: the code MomCRM offers to email is only written to the log. The first start downloads the images and sets up the database, so give it a few minutes.

It is for trying MomCRM on your own computer; to run it for a team, see below. More in [docs/docker.md](docs/docker.md#try-it-on-your-computer).

## Deploy on Railway

[![Deploy on Railway](https://railway.com/button.svg)](https://railway.com/deploy/momcrm?utm_medium=integration&utm_source=button&utm_campaign=momcrm)

The template sets up the app, a queue worker, the scheduler, PostgreSQL and a bucket for uploaded files. It asks for one thing: the email address of the first account.

The app, the worker and the scheduler run a release's Docker image, such as `ghcr.io/momcrm/momcrm:0.1.0`, not the latest code.

- **Updating.** Read the [changelog](CHANGELOG.md), then change the image's tag on all three services to the new release. To get new releases without doing that, open each service's Settings → Source → Configure Auto Updates and choose minor updates and patches; a new major version still needs you, because it comes with steps to do by hand.

- **Signing in.** The first account's password is generated. Copy `ADMIN_PASSWORD` from the MomCRM service's variables, sign in with it, then change it in the app.
- **Email.** Emails are only written to the logs until you set `MAIL_MAILER` to `smtp` and fill in the `MAIL_*` variables. Sign-in codes and invitations need it.
- **Your own domain.** Add it to the MomCRM service and set `APP_URL` to it.

## Deploy on Coolify or with Docker Compose

`docker-compose.yaml` runs MomCRM, a queue worker, the scheduler, PostgreSQL and Redis. The first three run one image built by `docker/Dockerfile`, and share a volume for uploaded files. The queue is on Redis, and the worker runs [Horizon](https://laravel.com/docs/horizon): platform admins can watch it at `/horizon`.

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
SERVICE_USER_POSTGRES=momcrm
SERVICE_PASSWORD_POSTGRES=
SERVICE_PASSWORD_REDIS=
ADMIN_EMAIL=you@example.com
```

Then run `docker compose --env-file docker.env up -d --build`. The site listens on port 8080 inside the `momcrm` container; put your proxy in front of it.

## Docker image

Every release is published as `ghcr.io/momcrm/momcrm`, tagged with its version (`0.1.0`), its minor version (`0.1`) and its major version (`0`), and the newest release as `latest`. Within a major version, an upgrade needs no steps by hand. The image runs the site on port 8080 by default; pass `worker` or `scheduler` to run the queue worker (Horizon, when `QUEUE_CONNECTION=redis`) or the scheduler instead, or `migrate` to update the database and stop. Each waits for the database rather than failing when it isn't up yet, and the worker and the scheduler wait until it is up to date. Settings come from the environment, as in `docker-compose.yaml`.

## Updating

Platform admins see on Settings → Environment which release this is and, when a newer one is out, an Update button. MomCRM asks GitHub for the newest release once a day and sends nothing about the installation; set `MOMCRM_CHECK_FOR_UPDATES=false` to stop it. Read the [changelog](CHANGELOG.md) before updating: a new major version comes with steps to do by hand, so it is never updated in one click.

Where MomCRM can reach its host, the update takes one click:

- **Railway**: paste a project token (the project's Settings → Tokens, made for the environment MomCRM runs in) the first time. MomCRM moves every service running `ghcr.io/momcrm/momcrm` to the new release and Railway deploys them.
- **Coolify**: paste an API token with the read, write and deploy permissions, and the application's Deploy Webhook, the first time. MomCRM points the application at the new release's tag and Coolify deploys it.
- **A git checkout** on a live install (`APP_ENV=production`), when the web server can write to the folder: MomCRM runs `php artisan momcrm:update` in the background, which checks out the release, installs it, updates the database and restarts the queue workers. It stops if the folder has changes of its own. You can run the same command yourself.

Tokens are stored encrypted and can be forgotten from the same dialog. Anywhere else, the dialog shows the steps to update by hand.

## Behind a proxy

When MomCRM runs behind a load balancer or a host's proxy that isn't set up above, set `TRUSTED_PROXIES` so it knows requests arrive over HTTPS. See `.env.example`.

The proxy must pass the `Host` it was asked for on to MomCRM, as Coolify, Caddy and Traefik do; nginx needs `proxy_set_header Host $host;`. MomCRM never takes its own address from an `X-Forwarded-*` header, because a visitor can send one through the proxy.

## Testing

```bash
composer test
```

## Contributing

Contributions are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md) and please follow our [Code of Conduct](CODE_OF_CONDUCT.md).

## Sponsors

MomCRM is free and open source. If it helps your business, you can support its development through [GitHub Sponsors](https://github.com/sponsors/momcrm). Backers ($25 a month) are named here, and business sponsors ($100 a month) get their logo and a link.

<!--
When someone sponsors, add them below this comment, under a heading for their tier:

### Business sponsors

<a href="https://example.com"><img src=".github/sponsors/example.svg" alt="Example" height="60"></a>

### Backers

[Ada Lovelace](https://github.com/example)
-->

No sponsors yet. Yours could be the first name here.

## Security

If you find a security vulnerability, please report it privately through [GitHub's private vulnerability reporting](https://github.com/momcrm/momcrm/security/advisories/new) instead of opening a public issue. See [SECURITY.md](SECURITY.md).

## License

MomCRM is open-source software licensed under the [MIT license](LICENSE).
