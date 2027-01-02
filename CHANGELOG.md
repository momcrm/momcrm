# Changelog

All notable changes to MomCRM will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). For an app, the version says what upgrading takes: a major version needs manual steps (new required settings, changed configuration or data to look at), a minor version adds features and migrations that run by themselves, and a patch fixes bugs.

## [Unreleased]

## [6.0.0] - 2027-01-02

This is a new major version because PHP now needs the `sodium` extension. Installs without Docker should check for it before updating, with `php -m | grep sodium`: `composer install` stops without it. Most PHP installs have it already. Docker installs need nothing by hand.

AI apps stay off until a team's owner allows them. If Cloudflare or a firewall sits in front of your MomCRM, they also need `/mcp`, `/oauth/*` and `/.well-known/*` let through without a browser check.

### Added

- Connect Claude, ChatGPT, Cursor or another AI app to MomCRM and ask it about your tickets, projects, companies, contacts, leads, deals, invoices and articles. It works with your access, in one team you choose. If you let it make changes, it can also open and update tickets, add internal notes, log unbilled time, and add contacts, leads and tasks. AI apps are off until the team's owner allows them in **Settings → Team**. What people write to a connected Gmail mailbox stays out of them. See [AI apps](docs/ai-apps.md).

## [5.1.0] - 2027-01-01

Nothing needs doing by hand. Revealing secrets, opening **Settings → Security** and deleting an account now take more than a password. People without a passkey or two-factor authentication get a code by email instead, so check that MomCRM can send email.

### Added

- Docs for [leads and deals](docs/leads-and-deals.md) and for [marketing emails](docs/marketing-emails.md): segments, broadcasts, sequences and email scores. The other pages are brought up to date with what changed since 1.0.0, such as the team's logo, copying people in on a reply and changing your email address.
- The team's owner can choose how long people can reveal the team's secrets before they confirm it's them again, from 5 minutes to an hour, in **Settings → Team**.

### Changed

- **Settings → Security**, a new email address and a new password ask you to confirm it's you more often: ten minutes after you last did, where it was three hours. On your own server, `AUTH_CONFIRMATION_TIMEOUT` changes how long. It was called `AUTH_PASSWORD_TIMEOUT`, and that name still works.

### Security

- Revealing a company's secret or an environment variable asks you to confirm it's you, unless you did in the last ten minutes, or the time the team chose for its secrets. So does changing, adding, removing or applying environment variables. See [Confirming it's you](docs/signing-in.md#confirming-its-you).
- Your password no longer confirms it's you, since whoever stole it has it too. Use a passkey, your authenticator app or, without two-factor authentication, an emailed code. A server that only writes its emails to the log still takes the password, until it sends them.
- Deleting your account asks you to confirm it's you in the same way, where it took the password.
- Changing or resetting your password signs out every other browser. Setting a first one doesn't.
- Each person can reveal 10 secrets a minute and 60 an hour, environment variables included.
- Logging in with a password is limited to 20 tries a minute from one IP address, whichever accounts they are for. Before, only tries at the same account were limited, so one sender could go through many. If MomCRM runs behind a proxy, set `TRUSTED_PROXIES`, or everyone shares the proxy's address and this limit.

## [5.0.1] - 2026-12-31

Nothing needs doing by hand.

### Fixed

- Dates and steps in a sequence's **People** table stay on one line.
- Dates in a broadcast's table of recipients stay on one line.

### Security

- The build tool, `vite-plus`, is updated past five published advisories.
- `ws`, a WebSocket package the development tools use, is updated past two published advisories.
- Six PHP packages are updated past ten published advisories. The most serious are in the ones that check email addresses and read HTML.

## [5.0.0] - 2026-12-30

This is a new major version because installs without Docker have a step of their own. They need PHP's `gd` extension before updating: `composer install` stops without it. Docker, Coolify and Railway installs need nothing by hand.

### Added

- Your team's logo is on its invoice, receipt and statement PDFs, and beside its name in the customer portal.
- Your customers sign in to the portal under your team's name and logo when they open the link in a portal invitation or a ticket reply, and again after they sign out. Their sign-in code comes from your team too. Emails sent before this version open the page with MomCRM's name, as does the log-in page opened any other way. See [Customer portal](docs/portal.md#signing-in).
- You can search your notifications in the inbox.
- Beside a ticket in the inbox are its contact and how to reach them, the open deal with them or their company, the latest changes and the ticket's files. See [Inbox and messages](docs/inbox-and-messages.md#replying-from-the-inbox).

### Changed

- The inbox has a new layout in three columns: the list, the conversation and the ticket's details. Each notification shows its ticket's company and assignee, older messages are folded to a line, the box to answer in is always in view, and the ticket's assignee, company and status can be changed there. **Notifications** and **Messages** are now in a menu beside the title.
- Invoices, receipts, statements, portal invitations and portal ticket replies come from your team by name, not from MomCRM. The address they come from is the same.
- In the customer portal, the browser tab shows your team's name instead of MomCRM's, and error pages stay inside the portal, in words meant for customers.

### Fixed

- A dark logo with a see-through background can be seen in emails read in dark mode.

## [4.1.0] - 2026-12-29

Nothing needs doing by hand.

### Changed

- The inbox shows a ticket opened by an email as the email was sent, as the ticket itself does, with **Email** and **Text** to switch to its text.

### Fixed

- A long web address in a ticket's description no longer runs off the side of the inbox, and web addresses there are links.

## [4.0.0] - 2026-12-29

This is a new major version because teams that send marketing emails have a step of their own: they now need a postal address. An owner or admin of each such team adds it in Settings → Billing, before or after updating. Until then, scheduled broadcasts and sequences that are on wait, and carry on once it is there. Teams that send no marketing emails need nothing by hand, and the migrations run by themselves.

### Added

- Your team can have a logo. The team owner uploads a PNG or JPG in Settings → Team, and emails the team sends its customers show it beside the team's name: broadcasts, sequences, invoices, receipts, statements, portal invitations and portal ticket replies. A team without one keeps the first letter of its name.
- Broadcasts and sequences show which of their emails bounced or were reported as spam, with how many of each, once Amazon SES reports back to MomCRM. This is for emails sent from this version on. See [Configuration](docs/configuration.md#amazon-ses).

### Changed

- Sending or scheduling a broadcast, and turning on a sequence, asks you to confirm that everyone in the segment agreed to get marketing emails from you.
- Marketing emails always show your team's postal address, and their footer says people get them because they agreed to hear from you.

### Fixed

- A ticket opened by an email that asks for answers at another address (its Reply-To), such as one a website's contact form sends, is from that address, so replies reach the person who wrote. Before, they went to the address the form sends from. This covers mailboxes through Cloudflare, Google and IMAP/SMTP, not yet Microsoft 365.

## [3.6.0] - 2026-12-24

Nothing needs doing by hand, and nothing changes unless you fill in the new `MARKETING_SES_*` settings.

### Added

- Marketing emails sent through Amazon SES can report back. With `MARKETING_SES_CONFIGURATION_SET` and `MARKETING_SES_TOPIC_ARN` set, an address that bounces for good or whose owner reports an email as spam is unsubscribed from that team's marketing emails, and the lead or contact says why. With `MARKETING_SES_IDENTITY_ARN`, `MARKETING_SES_KEY` and `MARKETING_SES_SECRET` too, each team sends as an SES tenant of its own, so SES can pause one team without stopping the others; a paused team's emails wait. See [Configuration](docs/configuration.md#amazon-ses).

## [3.5.0] - 2026-12-24

Nothing needs doing by hand. If you run MomCRM with `docker-compose.yaml`, on Coolify or by itself, and set `MARKETING_BROADCASTS=false` for 3.4.0, it takes effect with this version.

### Added

- Marketing emails can have a mail server of their own: set `MARKETING_MAILER=marketing` and the `MARKETING_MAIL_*` settings, and broadcasts and sequences go through it while sign-in codes, ticket replies and invoices stay on the app's own. `MARKETING_FROM_ADDRESS` sets the address they come from. Without these settings they go out as before. See [Configuration](docs/configuration.md#marketing-emails).

### Fixed

- `docker-compose.yaml` passes the `MARKETING_*` settings to MomCRM. Before, setting `MARKETING_BROADCASTS=false` on Coolify or with Docker Compose did nothing, and marketing emails stayed on.

## [3.4.0] - 2026-12-24

Nothing needs doing by hand: the migrations run by themselves. Marketing emails go out through the app's own mailer, so set `MARKETING_BROADCASTS=false` if yours should not carry them.

### Added

- Leads and contacts say whether they get your marketing emails. Each has a preferences page of their own, reached by a link you can copy, where they unsubscribe or subscribe again. Your team can unsubscribe anyone, but once someone unsubscribes themselves only they can subscribe again. It is kept by email address, so it holds for every lead and contact with that address, and each change is in the audit log. Both lists can be filtered by it and show it in a Marketing emails column.
- Segments: save the search and filters of your leads or contacts as a named audience from the list's Options menu. A segment shows whoever matches at the time, with how many of them can be sent marketing emails. They are under Segments in the sidebar.
- Email score: each lead's and contact's address earns points for opening your marketing emails and following links in them (1 and 3 by default, set with `MARKETING_POINTS_OPENED` and `MARKETING_POINTS_CLICKED`). The score shows on the lead and the contact and as a column on both lists, and both lists can be filtered by it, so a segment can be the people who have taken to your emails, or those who have not.
- Sequences can branch: an email of a sequence can go only to people who opened an earlier email of it or followed a link in it, to those who did not, or to those whose email score is above or below a mark. Anyone it is not for passes it by and waits for the email after, and each email shows how many passed it by.
- Sequences: a series of marketing emails each person in a segment gets one after another. Write the emails, say how long each waits after the one before, pick a segment and turn it on. Everyone in the segment who can be emailed starts, and so does anyone who comes into it later; someone who leaves the segment or unsubscribes stops, and carries on from where they were if they come back. Each email shows how many it went to, who opened it and who followed a link, and the sequence lists everyone going through it, how far they have got and when their next email is due. You can pause a sequence, send yourself a test of any email, and take a person out. Owners and admins write and run them; everyone in the team can read them. They use the same mailer, sending rate and off switch (`MARKETING_BROADCASTS=false`) as broadcasts, and the scheduler must be running.
- Broadcasts: write a marketing email in Markdown and send it to a segment, now or at a time you pick. Merge fields such as `{{first_name|there}}` put each person's own details in, a preview shows the email as you write it, and you can send yourself a test first. Each email carries an unsubscribe link and the one-click unsubscribe header mail programs look for, and nobody who has unsubscribed is sent one. Afterwards the broadcast shows who it went to, who opened it and who followed a link. Owners and admins write and send them; everyone in the team can see how they went. They go out through the app's own mailer, a set number a minute (`MARKETING_EMAILS_PER_MINUTE`, 60 by default), and `MARKETING_BROADCASTS=false` turns them off. The scheduler must be running for them to send.

### Changed

- Settings has a new look: each page opens with its name and what it is for, and its settings sit in cards in the middle of the page. Team shows its members and pending invitations in one list.

## [3.3.1] - 2026-12-22

It holds a security fix for the Docker image: update when you can if you run it. Nothing needs doing by hand. If you run MomCRM on your own PHP, update that to 8.4.29 yourself.

### Security

- The Docker image runs PHP 8.4.29, the security release of 17 December, instead of 8.4.28. Its web server, FrankenPHP, goes from 1.14.0 to 1.14.2, which also fixes vulnerabilities.

## [3.3.0] - 2026-12-22

It holds security fixes: update when you can. Nothing needs doing by hand.

### Added

- `docker-compose.quickstart.yaml` runs MomCRM on your own computer with one command and no settings to fill in. See [Docker](docs/docker.md#try-it-on-your-computer).

### Security

- Symfony, Guzzle, CommonMark and phpseclib are updated to releases that fix 55 published vulnerabilities, 18 of them rated high.

## [3.2.0] - 2026-12-16

It holds security fixes: update when you can. Nothing needs doing by hand. Three things work differently afterwards: an access rule with "is not" or "is none of" now also matches a record whose field is empty, an IMAP/SMTP connector can only be connected on a mail port, and the company import page needs the right to import companies.

### Added

- The company import asks what each column holds when it can't tell from a heading, showing the file's first rows, instead of leaving the column out. It also reads a company's status, currency, days to pay, notes and address (as its main location), a contact's work phone, position and whether they get invoices, and your own fields for companies and contacts. A company you already have, by name, gets the file's new contacts instead of a second copy of the company.

### Changed

- The company import page and its links are only shown to people whose access rules let them import companies, and importing contacts also needs the right to add contacts. Before, only the upload itself was checked.
- In an access rule, "is not" and "is none of" hold when the field is empty, as they already did for a ticket with no labels. A rule that denies tickets whose group is not Support now also denies a ticket with no group; before, that ticket slipped past the rule. The same goes for allow rules: "allow where the group is not Finance" now also allows a ticket with no group. Check any rule that uses either.
- An IMAP/SMTP connector takes only the ports mail servers use: 143 or 993 for IMAP, and 25, 465, 587 or 2525 for SMTP. A connector already on another port keeps working until it is connected again.
- Only the team's owner can invite someone as an admin. An admin could, though only the owner can change a member's role. The invitation form leaves the Admin role out for people who may not give it.
- A member can delete only their own time on a ticket. Deleting someone else's takes an owner or admin who may also delete its charge; before, anyone who could edit the ticket could.
- The IP address a change was made from is shown only on the owner's team activity page and on each person's own account activity. It is no longer sent with the activity on a ticket, a deal, a record or the workspace page.

### Security

- A team's name or a person's name is printed as plain text in an email. The footer, the sign-off and the greeting of the confirm-email message are read as Markdown, so a name written as a link became a link in an email MomCRM sends.
- Someone removed from a team is no longer emailed about the conversations they were in or the tickets they were watching there, and the stars they left in the team are deleted.
- What is typed into a form that fails validation is no longer written to the session. A mailbox password, an API token or a secret's value was kept there until the next request.
- The audit log stores the address of a request with its tokens and codes taken out, so a password reset token or a sign-in code is not kept with the change.
- An invoice no longer names another team's invoice. A charge from another team was looked up before it was refused, and the error gave the reference of the invoice it was billed on.
- A slash in an invoice's prefix is replaced in the PDF's file name.
- `DB_URL`, `DATABASE_URL`, `REDIS_URL`, `MAIL_URL` and `MAILER_URL` are hidden on the environment page, as other secrets are. Each carries a password.
- An email with hostile HTML no longer stalls or crashes a worker. One with an unclosed `<style>` or `<script>` took seconds to turn into plain text, and far longer as it grew; one nested tens of thousands of tags deep crashed PHP when it was cleaned for display. HTML nested deeper than any real email or article is now shown as plain text.
- An IMAP message over 64 MB is skipped and logged instead of being read into memory.
- A suspended team stays read-only in two more places: its portal, for a contact who is also signed in as staff of another team, and the page a connector sends someone back to after signing in.

## [3.1.0] - 2026-12-12

It holds security fixes: update when you can. The migration runs by itself. Behind nginx, check that it passes the `Host` it was asked for (`proxy_set_header Host $host;`) before updating, or links in emails may point at the wrong address; Coolify, Caddy and Traefik need nothing.

### Added

- A reply to the customer on a ticket can go to any email addresses, and be copied to others: the reply box has a To field and a Cc field. To starts with the ticket's own address, and works on a ticket that has none. Each reply sent by email shows who it went to and who was copied. Microsoft 365, Gmail, IMAP/SMTP and Cloudflare all send the copies.

### Security

- MomCRM never takes its own address from a header a proxy passes on. With `TRUSTED_PROXIES` set, a visitor could send `X-Forwarded-Host` through the proxy, and the links in emails such as a password reset then pointed at the host they named. A trusted proxy is now believed only about the visitor's address and whether they came over HTTPS (`X-Forwarded-For` and `X-Forwarded-Proto`), so it must pass the `Host` it was asked for on to MomCRM: Coolify, Caddy and Traefik do, and nginx needs `proxy_set_header Host $host;`.
- Changing who leads a project needs the right to manage its members. Someone who could only edit a project could make themselves or anyone else its lead, which also added that person to a project only its members can see. The Lead field is left out for people who may not change it.

## [3.0.0] - 2026-12-11

This is a new major version because installs without Docker have a step of their own. They need PHP's `pcntl` and `posix` extensions before updating: `composer install` stops without them. Docker installs need nothing by hand.

### Added

- [Horizon](https://laravel.com/docs/horizon) runs the queue when it is on Redis (`QUEUE_CONNECTION=redis`): it starts one worker and adds more while jobs wait, up to `HORIZON_MAX_PROCESSES` (3 by default), and retries a failed job twice, 30 seconds apart, unless the job says otherwise. Platform admins watch the queue, its throughput and its failed jobs at `/horizon`; no one else can open it.

### Changed

- `docker-compose.yaml`, and so Coolify, runs Redis for the queue, and its worker runs Horizon. Jobs still waiting in the database are run first. Without Docker Compose, the queue stays in the database unless you move it: see [Installing](docs/install.md#on-redis-with-horizon).
- The Docker image has the `redis` extension. Its worker runs Horizon when `QUEUE_CONNECTION=redis`, and `queue:work` as before otherwise.

## [2.1.0] - 2026-12-09

A security release: update when you can. Nothing needs doing by hand; the migrations run by themselves.

### Changed

- Changing your email address takes two steps: confirm it's you (password, emailed code or passkey), then enter the code sent to the new address. Until then the old address stays, and it is told once the address has changed. Setting a first password asks you to confirm it's you as well.
- A sign-in code works only in the browser that asked for it, and an address is sent at most 10 codes an hour.
- A team can send 10 invitations and 30 resends an hour, the forgot-password page takes 5 requests a minute, and connecting a mail server 20 a minute.
- A contact is signed out of the company portal when their email address changes or their portal access is turned off, and has to sign in again.
- Notification emails are held back only when your address is a mailbox of one of your own teams.

### Security

- An account whose email address was never confirmed can no longer be used to take over the address: signing in with a code or with Google or Microsoft hands it to whoever proves the address, and removes its password, passkeys, linked sign-ins, two-step verification and open sessions. Accepting an invitation and becoming a platform admin need a confirmed address.
- Guessing a sign-in code is counted correctly when many guesses arrive at once, and asking for a new code no longer cancels the code someone else is waiting for.
- A mail server (IMAP/SMTP) is connected to at the address that was checked, so a name can't lead inside the server's own network after the check, and shared (100.64.0.0/10), benchmarking and translated IPv6 ranges are refused. The certificate is still checked against the name you typed.
- Names and other text people type can no longer add links or formatting to the emails MomCRM sends (invitations, portal replies, invoices, receipts and statements).
- Payment and timesheet exports no longer let a cell that starts with `=`, `+`, `-` or `@` run as a formula in a spreadsheet.
- A staff member viewing the portal as a contact is stopped as soon as they are no longer an owner or admin of the team.
- Links in image maps of received emails open in a new tab like other links, connector access tokens are encrypted in the cache, sign-in tokens and codes are left out of logged addresses, `APP_PREVIOUS_KEYS` can't be changed from the environment page, and the forgot-password page answers the same whether or not the address has an account.
- Dependencies are updated past 41 published advisories (Laravel, Symfony, WebAuthn and others) and one in the build tooling.

## [2.0.0] - 2026-12-09

This is a new major version. MomCRM now runs on PostgreSQL only, so an install whose data is in MySQL has to be moved by hand: follow [Moving from MySQL to PostgreSQL](docs/moving-to-postgresql.md) when you update. Started with its MySQL settings, the new release stops and says so, and changes nothing.

### Added

- `php artisan momcrm:copy-from-mysql` copies an install's MySQL database into PostgreSQL: the tables, every row, then the migrations the new release adds. MySQL is only read. The Docker image runs it by itself when `MOMCRM_COPY_FROM_MYSQL` names the MySQL database and PostgreSQL holds no install yet.

### Changed

- **MomCRM runs on PostgreSQL 16 or newer, and no longer on MySQL.** `.env.example`, the installer, the Docker image, `docker-compose.yaml` and the docs are set up for PostgreSQL; the compose file's variables are now `SERVICE_USER_POSTGRES`, `SERVICE_PASSWORD_POSTGRES` and `POSTGRES_DB`. The installer stops when the database is not a PostgreSQL one.
- Lists are sorted by PostgreSQL, so names sort the way the database's collation says, and a column's empty values come last when it is sorted from A to Z and first from Z to A. Sorting by a custom field still puts records without a value first.
- A search for a ticket by number matches only a whole number, with or without `#`: "12abc" no longer finds ticket 12.
- Lead and deal pages are redesigned. The name sits in a header card with a coloured mark and links to email, call or visit (a lead) or to the company, contact and lead it came from (a deal). Statuses show as a row of steps, from the first open one to won, with the lost ones folded into the last step; clicking a step moves the record there. The key figures run along the bottom of the card: owner, source, added and updated for a lead; amount, probability, weighted amount and close date for a deal. Won, converted and lost records get a banner saying so, and each section sits on its own card.

## [1.0.0] - 2026-12-09

Updating to 1.0.0 takes two steps of your own before you update:

- Sign-up is now invite-only. To keep letting anyone sign up, set `MOMCRM_OPEN_SIGNUP=true`.
- The Docker image no longer writes a `.env`. Set the app key in the environment as `APP_KEY`, with the value your install already uses, or the container stops and says so.

### Added

- Docs: how to use MomCRM and how to run it on your own server, in `docs/`, with `docs/README.md` as their table of contents. They are also published at momcrm.app/docs.
- Company types can be added, renamed, archived and deleted in Settings → Workflow, where a company's "Edit types" link now opens them. Before, the list was nowhere to be changed.
- Leads, for people who might buy, in the sidebar's CRM section. The Leads page lists them in the record table (search, filters by status, source, owner and custom fields, sort, columns to pick, footer figures, changes in place), and "New lead" adds one. A lead's own page shows its details beside its activity, comments, files and linked records. Lead statuses, sources and lost reasons are edited in Settings → Workflow; existing teams get the defaults. A lead moved to a lost status needs a reason, and the reason "Other" needs notes. The new owner of a lead is told in their inbox. Leads can have custom fields, be linked to and from other records, be found in search, and be covered by access rules.
- A board of leads, picked from the Leads page's view menu, with a column per lead status. Dragging a card changes its status and its place in the column; dropping it on a lost status asks why first, and cancelling puts it back. Each column's + adds a lead in that status. A status change made with a lost reason shows the reason in the lead's activity, on the same line.
- Deals, for sales being worked towards, in the sidebar's CRM section after Leads. A deal has a name, a company and contact, an amount in a currency (the company's unless another is picked), a probability, an expected close date, a status, a source and an owner. The Deals page shows them in the record table, with the amount and the amount weighted by its probability added up in the footer, or as a board with a column per deal status and each column's total. A deal's own page shows its figures and details beside its activity, comments, files and linked records. Deal statuses (Qualification, Demo, Proposal, Negotiation, Ready to close, Won, Lost) are edited in Settings → Workflow, each with a probability that a deal takes when it moves to that status; existing teams get the defaults. A deal moved to Won or Lost records the day it closed, and a lost one needs a reason, from the same lost reasons as leads. Deals can have custom fields, be linked to and from other records, be found in search, and be covered by access rules.
- A company's Deals tab lists its deals as the Deals page does, in the record table or on the board, and "New deal" there starts one for that company. A contact's sheet lists the deals they are the contact for, each opening its page.
- "Convert to deal" on a lead's page turns it into a deal. The company and the contact are each made from the lead, picked from the team's (a company with the lead's organisation name, or a contact with its email address, is picked to start with), or left out. The deal gets the lead's owner, source and the custom fields both have by name and type, and links back to the lead, whose comments, files and activity stay with it. The lead moves to the first qualified status and is hidden from the Leads page and board unless the new Converted filter asks for it. A lost lead can't be converted, and converting twice opens the deal it already became.
- Tasks on leads and deals: a Tasks section on their pages lists what is to be done, open tasks first and soonest due first, with the closed ones folded away. A task has a title, a description, a status (Backlog, To do, In progress, Done, Canceled), a priority, a due day and who it is for; ticking it marks it done. "Follow up" adds a task for tomorrow, for whoever clicks it. Someone given a task by someone else is told in their inbox. Board cards show how many open tasks a lead or deal has.
- Notes on leads and deals, under their tasks on the record's page: what was said or learned, written in the same editor as articles, with an optional title. Each note shows who wrote it and when; anyone who may change the lead or deal can add, change or delete one. A lead's or deal's notes go when it is deleted.
- A lead form, in Settings → Lead form: a public page anyone with its address can fill in to become one of your leads, without signing in. Pick which of first name, last name, email, phone, organisation, website and message it asks for and which are required, who its leads go to, and the thank-you message. Its leads come from the "Web form" source, the message becomes the lead's first comment, and the owner (or, with none, the team's owners and admins) is told in their inbox. The form can be put on your own website as plain HTML, or sent JSON; it takes a few enquiries a minute from one address, ignores bots that fill in a hidden field, and can be given a new address when spam arrives.
- `services:expire` runs every day at 01:00. A service that renews by itself has its expiry date moved on by its billing period each time the date passes. One that doesn't is turned off once its expiry date has passed and every period up to it has been billed, or straight away when nothing would bill it (no rate, or its company is inactive or Excluded), recorded as turned off like any other.

### Changed

- Sign-up is invite-only unless `MOMCRM_OPEN_SIGNUP=true`. Without it, an account can only be made by someone with a pending invitation, for the first account of an install, or by `momcrm:install`; anyone else, by the sign-up page, an emailed code or Google or Microsoft, is told the install is invite-only and no account or team is made. Company contacts sign in to the portal as before. **To keep letting anyone sign up, set `MOMCRM_OPEN_SIGNUP=true` before updating.**
- Owners and admins see every project, members-only ones included, with their tickets, milestones and activity. Other people still see a members-only project only as its members, or a ticket in it they are assigned. Its option is now called "Members, owners and admins".
- The monthly invoice run (`services:invoice`) emails the invoices of companies billed Automatic, as their billing type said it would, to the contacts who get invoices (or else the primary contact). Without an address to send to, the invoice stays a draft and the run names the company. Manual companies' invoices stay drafts. The run says how many invoices it drafted and sent.
- A service that doesn't renew by itself isn't billed for periods that start after its expiry date. The period it expires in is billed in full.
- Opening a contact from the Contacts page, from search or from a link to them opens their sheet over the Contacts page, which keeps its filters, sort and page, instead of taking you to their company. Saving or deleting there stays on the Contacts page. Contacts opened from a company's Contacts tab still open there.
- A company's Contacts tab shows its contacts in the same table as the Contacts page, without the company column: cells can be changed in place, with search, filters, sort, columns to pick and figures in the footer. The main contact is still listed first until another sort is picked.
- A company's Services tab shows its services in the new record table: search, filters (status, rate, auto-renew), sort by any column but rental and next invoice, columns to pick, and figures in the footer worked out over every matching service. Archived services are picked with the Archived status instead of the "Show archived" link, and the list is paged.
- The Services page uses the same record table as a company's Services tab, with a Company filter, and services can still be picked for a bulk change.
- Services can be changed in place in both tables by those who may update them: name, short name, rate, quantity, status, auto-renew, billing start, expiry, location and custom fields. A rate or status change goes through the service's own actions, so it still shows in its activity. Clearing the short name makes one from the name, as the service's settings do.
- Both services tables show a column for each service custom field, which can be filtered, sorted and worked out in the footer like the others. "Customize fields" in Options opens the service's fields for those who manage them.
- A company's pages use the full width of the window instead of a narrow column in the middle.
- The Docker image's start command runs `momcrm:install --without-env-file`: settings come from the environment only and no `.env` is written in the container, where it was lost with the container and never seen by the worker or the scheduler. The app key must be in the environment (`APP_KEY`), as `docker-compose.yaml` sets it; the installer stops and says so when it isn't.

### Fixed

- In a container, Settings → Environment could change the throwaway `.env` the installer had written, instead of the variables kept by the host.
- The Update dialog's steps for Docker Compose pass `--env-file docker.env`, and its steps for a git checkout build the front end and restart the queue workers, as an update from the app does.

## [0.7.0] - 2026-12-06

### Added

- SLA timers. Settings → SLAs holds the team's policies: a first-response and a resolution target for each ticket priority, typed as "30m", "4h" or "1h 30m", counted around the clock or only in a work schedule's hours, in the policy's time zone, skipping holidays. One policy is the default; a company can be put on a policy of its own. A ticket with a company is timed from when it is raised, and again from then when its priority or company changes. Its first response is a member's first reply to the client; internal notes don't count. Tickets show a clock that turns amber in the last hour and red once missed, the drawer says whether each target was met, and the ticket views filter by SLA breached or due within an hour. The assignee, or the people who should pick up an unassigned ticket, is warned half an hour before a deadline, by `tickets:warn-sla`, which runs every five minutes. Subtasks aren't timed. SLAs aren't shown in the client portal.
- Time can be logged on a ticket: how long, what was done and the day, typed as "1h 15m", "45m", "1:15" or "1.25", or picked as 15m, 30m, 1h or 2h. Billable time is charged to the ticket's company at an hourly price, typed in or taken from a product priced in their currency, and goes on their next invoice like any other one-off charge, so it is never billed twice. Each entry shows who logged it and what it came to, or the invoice it is on; the ticket shows its total time against its estimate and what is still to bill. Time that isn't billed is counted too. Time can be deleted, with its charge, until it is on an invoice.
- The sample data looks more like an IT provider's: its companies have logins kept as secrets (a Microsoft 365 admin with a one-time code, a PC's local admin tied to the PC, a firewall's admin tied to the firewall, and a backup portal), and two have an active agreement, a managed services agreement and a service level agreement. Removing the sample data removes them too.
- The companies list is a spreadsheet-style table: ruled rows under one bar with search, Filter, Sort and Options. Each column's header opens a menu to filter or sort by it, move it or hide it; drag a column's edge to resize it, and use the "+" after the last column to add another, including Number, Contacts, Email, Phone, Website, Tax ID, Created and your custom fields. The company name stays in view as you scroll sideways. Columns, their order and their widths are remembered per browser.
- Companies can be sorted by name, number, prefix, email, status, billing, contacts, services, created, updated or a custom field.
- The companies list ends in a footer where each column can show a figure, picked from its "Calculate" menu: Count (all, empty, not empty, unique values, and true or false for checkboxes), Percent (empty or not empty), Date (earliest or latest) for dates, and More options (min, max, average, sum) for numbers. Figures cover every company the search and filters match, not just the page shown, read like "Empty of Website 40%", and are remembered per browser. The name column shows Count all until you pick otherwise.
- Cells of the companies list can be changed in place by anyone who may update the company: click a cell to edit the name, prefix, type, billing, status, email, phone, website, tax ID or a custom field. Enter or clicking away saves, Escape cancels and Tab moves to the next cell. The name's cell has a pencil to rename the company and a ↗ button to open it.
- The contacts list is the same spreadsheet-style table as the companies list, with the same bar, column menus, resizing, hidden columns and footer figures. Its columns are Name, Email, Company, Position, Work phone, Mobile, Primary contact, Gets invoices, Portal role, Portal access, Last in portal, Created, Updated and your custom fields. It can be filtered by portal role, primary contact, portal access or a custom field, sorted by most columns including the company's name, and searched by a contact's name, email or company.
- Cells of the contacts list can be changed in place by anyone who may update the contact: the first and last name side by side, email, company, position, phones, primary contact, gets invoices, portal role, portal access and custom fields. The name's cell has a pencil to rename the contact and a ↗ button to open it on its company.
- The audit trail says which contact made a change in the company portal, and names both people when a staff member was viewing the portal as a contact. A contact signing in to or out of the portal is listed in the team's activity.
- Activity now lists: environment variables added, changed, removed or revealed, and the environment applied (the variable's name, never its value); an update of MomCRM started, and from which version to which; a bank statement imported, with its files and how many lines came in; a statement or payment receipt emailed, and to whom; a wrong sign-in password, two-factor code or emailed code, and an emailed code that ran out of tries, on the account it was for.
- The audit trail records connecting and disconnecting the Railway or Coolify token used for updates.
- Packages can hold back deleting a team: a `BeforeTeamIsDeleted` hook runs before any team is deleted for good, also for each team owned by someone deleting their account, and if it throws nothing is deleted and the person stays signed in.

### Fixed

- Changes that left no trace in the audit trail now do: a group's or project's members and a ticket's, project's, asset's or article's labels; the tickets, project leads, groups and projects a removed team member was taken off; the records moved to a replacement when a choice is archived, or cleared when one is deleted; the categories and articles moved up when an article category is deleted.
- Deleting a company, ticket, invoice, project, custom object, bank account or connector records each record that goes with it (a company's tickets, contacts, invoices and so on), not only the one deleted.
- A change to an article's body alone, or to a connector's credentials, is recorded as changed, without what it held.
- Settings → Objects → Companies lists the built-in Tax ID field, not an ABN field companies no longer have.
- Deleting your own account removes the files uploaded by the teams you owned, as deleting a team does. Before, they stayed in storage.

## [0.6.0] - 2026-12-04

### Added

- A record link has two ends, each a field with its own name and icon: one on the object whose records hold the linked record, and one on the object linked to, which lists the records that link back. A link is added from either end as Belongs to or Has many, and can be renamed, archived and deleted from either object's page in Settings → Objects. On a record, linked records are listed under what that end is called.
- A record's Linked records panel lists every link that points at that kind of record, also when nothing is linked yet. A + on each links a record from this end, and an × beside a linked record takes the link away. Both change the record at the other end, so they need permission to change that record.
- Many-to-many links, through an object of your own that sits in between. When that object has two links, say an Assignment with a Company and a Driver, the end of one of them can be marked as a junction in Settings → Objects: a company then lists its drivers in place of its assignments. Linking a driver from the company adds the assignment in between, and unlinking deletes it, so both need permission to add and delete those records.
- A record link can point at more than one kind of record: a ticket's "About" can be a company, a contact or one of your own objects. Add another destination when creating a "Belongs to" link in Settings → Objects; each kind gets its own field at the other end, with its own name and icon. The picker on a record searches every kind and says which each result is.
- Settings → Objects has a diagram of the team's data model: a card for each object, built in or your own, with the fields that link to another object and a line to it. Drag to move around and scroll to zoom. Open it with Visualise, or the button on the picture at the top of the page.
- A company's Articles tab has a ⋯ menu on each row to edit or delete the article. Deleting from there stays on the tab.
- Articles are an object in Settings → Objects, like tickets and companies. Add your own fields to articles: they are filled in under More details in the article editor, shown in the article's Details, and are not part of a version. A record link can point at an article, and an article's page lists the records that link to it under Linked records. Pickers only offer articles your role may read, and leave out archived ones.

### Changed

- Adding a field to an object in Settings → Objects is redesigned. Add field opens a dialog that first asks what kind of field to add, each kind with what it holds, then names the field and sets it up under a preview of the field on a record. Add link goes straight to setting up a link: the preview shows both objects with the field at each end and says the link in a sentence, the relation type is one of two cards that say what each means, and Links to is one list to tick, in alphabetical order. A "Belongs to" link can lead to several objects, which all call their end the same.
- Settings → Objects is one table of every object, built in and your own, with where each comes from and how many fields and records it has. It can be searched, sorted by any column, and filtered to leave out archived objects. Add object is under the table. One of your own objects has a ⋮ menu to edit it, move it in the sidebar or archive it; an archived one stays in the table, greyed, with Restore and Delete in its menu.
- An object's page in Settings → Objects is redesigned, with two tabs. Fields has a table of the object's links, in both directions, and a table of its fields, each of which can be searched, sorted and filtered to leave out archived fields; one of your own fields opens from its row and has a ⋮ menu to edit, move or archive it. Settings has the object's icon, colour, names and description, and Archive for one of your own. Add link and Add field are under their tables. Archiving an object returns to the list of objects.
- A service's Overview is redesigned. Its rental per billing period leads, with the rate, quantity × unit price and the next invoice beside it, and when billing starts, how often, whether it renews and when it expires along the bottom. A service that isn't billed says why, with a link to choose a rate. The company, location, contact, short name and custom fields are listed with icons, and when it was added, changed and archived is shown as a timeline.
- A company's Services tab is a table, like the Services page: rate, quantity, rental, status, auto-renew, next invoice, location and last update for each service. Clicking a row opens the service.
- A company's Billing tab is redesigned. The four ways to bill are cards that say what each does, with a count of waiting lines on Combine Invoice Items. Each one is worked in a single card: its steps along the top, and Back, the next step and what will be billed along the bottom. Lists of services and lines have a tick for all of them and a total.
- An article written for a company names the company in its breadcrumbs, linking to the company's Articles tab. The article's edit and history pages do too.
- A service's articles are on its Linked tab, as on a ticket: attached articles first, then the records that link to it. They count towards the tab's number and are no longer on the Overview.
- Once Railway or Coolify is connected for one-click updates, the Update dialog shows just that update. The other ways to install MomCRM and the steps to update by hand are left out. A new major version still shows that host's steps to do by hand.

### Fixed

- Connecting Coolify for one-click updates now refuses an application that isn't built from MomCRM's own repository or image (a fork, or a private deploy repository) as soon as the Deploy Webhook is entered. Before, it saved the token, and the update failed only when it was started.

## [0.5.0] - 2026-12-03

### Added

- The sidebar tells platform admins when a newer MomCRM release is out, with its version. It opens Settings → Environment, where the update is started.
- Settings → Environment edits the variables on Coolify or Railway when MomCRM runs in a container there. Those installs have no `.env`, so the page used to be empty. Connect the host once from the page (the same token as one-click updates). Changes are saved on the host, and Apply deploys MomCRM again with them. On Coolify the API token also needs the read:sensitive and delete permissions. A `.env` is still edited in place whenever there is one.

### Fixed

- When Coolify refuses MomCRM's API token, the message now says why in Coolify's own words, such as "You are not allowed to access the API." when the server's IP address isn't on Coolify's API allowlist.
- A one-click update on Coolify refuses an application that isn't built from MomCRM's repository or published image, such as a fork or a private deploy repository, instead of pointing it at a release tag it doesn't have.

## [0.4.0] - 2026-12-03

### Added

- Update MomCRM in one click from Settings → Environment. On Railway, paste a project token once; on Coolify, an API token and the application's Deploy Webhook. MomCRM then moves its services to the new release and the host deploys them. A git checkout on a live install updates itself in its own folder (`php artisan momcrm:update`). Tokens are stored encrypted and can be forgotten from the same dialog. The page follows the update until the new version is running, and says why if it stopped. A new major version is still updated by hand.

### Changed

- A contract opens in a resizable sheet beside the company's Contracts tab, like assets, contacts and locations do: an overview of its status, term and details, its documents, and its settings, where it is edited or deleted. A contract just added opens there too, even when the tab's filters would hide it, and the filters stay as they were. Each row's ⋯ menu goes straight to a contract's documents or settings, or deletes it. Deleting a contract now asks first, and keeps the tab's filters.

## [0.3.0] - 2026-12-03

### Added

- Attach the signed copy, or any other document, while adding a contract instead of after it. If a document can't be stored, the contract isn't added either.

### Fixed

- An upload the storage refuses, such as on a full disk or an unreachable bucket, now fails with an error instead of being attached with no file behind it.

## [0.2.0] - 2026-12-03

### Added

- Every release is published as a Docker image, `ghcr.io/momcrm/momcrm`, tagged with its version, minor version and major version, and the newest as `latest`.
- Settings → Environment says which MomCRM release this is and, when a newer one is out, offers it with the steps to update for Railway, Docker or a git checkout. Platform admins see a badge on Environment in the Settings menu. MomCRM asks GitHub for the newest release once a day (`momcrm:check-for-updates`) and sends nothing about the installation; set `MOMCRM_CHECK_FOR_UPDATES=false` to turn it off.

### Changed

- The Railway template runs a release's Docker image instead of building the latest code, and can follow new releases with Railway's auto updates.

### Fixed

- A new install from the Railway template no longer fails when MomCRM starts before its database. The image's site waits for the database to answer, and the queue worker and the scheduler wait until it is up to date, instead of crashing. `start-momcrm migrate` waits the same way before updating the database.

## [0.1.0] - 2026-12-03

The first release of MomCRM, an open-source CRM for service businesses built with Laravel 13, Inertia and React 19. It needs PHP 8.4+, Node.js 22+ and MySQL 8+.

### Added

- **Tickets.** Every request and job, for customers and for your own projects, as a list, a board or a table, with search, filters, sort, grouping, columns, stars and bulk changes. A ticket has its company, contact, location, project, group, assignees, due date, estimate, subtasks, files and linked articles. Comments are internal notes or replies to the customer, and `@mentions` notify a teammate. Open a ticket in a drawer beside the list or as a full page, and archive it when it's done.
- **Projects and planning.** Projects with a lead, a group, milestones and their tickets, shown as a list, a board, a table, a calendar or a timeline. The Overview shows every project's progress, tickets by status and each person's workload. Drag tickets on the calendar or the timeline to reschedule them.
- **Inbox and messages.** Mentions, assignments, comments and new company tickets land in the inbox beside the ticket's conversation. Tickets nobody has picked up reach the group, the company's watchers or else the whole team. Members message one teammate or several privately. Each person chooses which notifications are also emailed to them.
- **Live updates.** Pages and the company portal update as teammates and customers work, through Laravel Reverb. Without Reverb, pages check for changes every few seconds.
- **Companies.** The businesses you work for, each in its own workspace with a dashboard and tabs for contacts, locations, assets, services, contracts with their signed documents, files in nested folders, encrypted secrets revealed on demand with an audit trail, tickets, projects, invoices, payments and statement. Contacts, locations and assets open in resizable sheets. Import companies and contacts from a CSV, or start a new workspace with sample data.
- **Services and billing.** A price list of rates, each priced in every currency you bill in and nestable, and a catalogue of products for one-off sales. A company's services are billed from those rates each month, prorated when they start partway through, with payment terms, waiting periods and one-off charges. Bill one company now or run billing for everyone at once.
- **Invoices and payments.** Invoices numbered with your team's own prefix, emailed with a PDF, carrying your billing details and a labelled tax ID. Record payments and spread them across invoices, keep the rest as credit, and send receipts and statements.
- **Bank feeds.** Import bank statements as CSV, OFX, QFX or BPAY files. Deposits are matched to the company that paid by invoice number, company number, payer name or your own rules, and applying one records the payment.
- **Knowledge base.** Articles written in a rich editor with images, tables and code, with categories, labels, review dates and version history. Articles link to tickets, assets and services; confidential ones are shown only to the roles that may read them, and company articles are shared in the portal.
- **Company portal.** Companies' contacts sign in on the same page as staff and get their own tickets (raise, reply, close), invoices, receipts, statement, services, assets and shared articles. Staff can invite contacts and view the portal as one of them.
- **Attendance.** Staff clock in and out and take breaks from the top bar. Work schedules, holidays, late and absent flags, leave requests with approval, and weekly timesheets approved by an owner or admin and exported as CSV.
- **Team and access.** Teams with owners, admins and members, invitations by email, groups and member profiles. Admin-editable access rules decide who may change what, for staff and for contacts. Every create, update and delete is kept in an audit log, and each person and team has an activity feed.
- **Make it yours.** Custom fields on every built-in record, custom objects with their own fields, lists, sidebar entries, comments, files and activity, and record links in both directions. Ticket statuses (each open or closed), priorities, types, labels, contact roles and leave types belong to the team. Each team arranges its sidebar, and each person keeps favorites.
- **Email and connectors.** Connect a Microsoft 365 or Google mailbox, any IMAP/SMTP server or Cloudflare Email Routing; emails become tickets, replies are added to the ticket they answer, and answers go back from the same address in the customer's thread. Attachments are kept on the ticket, and an email is shown as it was sent.
- **Signing in.** An emailed code, a password, a passkey, Google or Microsoft, with optional two-factor authentication. People stay signed in on their devices.
- **Everywhere.** Search everything or jump anywhere with ⌘K or `/`, go to a page with G then a letter, and submit forms with ⌘↵. Light and dark themes, dialogs that move and resize, and MomCRM's own logo and email design.
- **Installing and running.** `php artisan momcrm:install` sets up `.env`, the database and the first account, with or without questions. Deploy with the Railway template, on Coolify or with Docker Compose. Platform admins edit the `.env` from Settings. `TRUSTED_PROXIES` for running behind a proxy, uploads on any filesystem disk such as S3, structured JSON logs with a request id, and audit and activity retention pruned daily.
- **Extending.** Packages can add pages to the Settings menu, suspend teams (a suspended team is read-only and scheduled work skips it) and link the suspended banner to what to do about it.

[Unreleased]: https://github.com/momcrm/momcrm/compare/v6.0.0...HEAD
[6.0.0]: https://github.com/momcrm/momcrm/compare/v5.1.0...v6.0.0
[5.1.0]: https://github.com/momcrm/momcrm/compare/v5.0.1...v5.1.0
[5.0.1]: https://github.com/momcrm/momcrm/compare/v5.0.0...v5.0.1
[5.0.0]: https://github.com/momcrm/momcrm/compare/v4.1.0...v5.0.0
[4.1.0]: https://github.com/momcrm/momcrm/compare/v4.0.0...v4.1.0
[4.0.0]: https://github.com/momcrm/momcrm/compare/v3.6.0...v4.0.0
[3.6.0]: https://github.com/momcrm/momcrm/compare/v3.5.0...v3.6.0
[3.5.0]: https://github.com/momcrm/momcrm/compare/v3.4.0...v3.5.0
[3.4.0]: https://github.com/momcrm/momcrm/compare/v3.3.1...v3.4.0
[3.3.1]: https://github.com/momcrm/momcrm/compare/v3.3.0...v3.3.1
[3.3.0]: https://github.com/momcrm/momcrm/compare/v3.2.0...v3.3.0
[3.2.0]: https://github.com/momcrm/momcrm/compare/v3.1.0...v3.2.0
[3.1.0]: https://github.com/momcrm/momcrm/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/momcrm/momcrm/compare/v2.1.0...v3.0.0
[2.1.0]: https://github.com/momcrm/momcrm/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/momcrm/momcrm/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/momcrm/momcrm/compare/v0.7.0...v1.0.0
[0.7.0]: https://github.com/momcrm/momcrm/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/momcrm/momcrm/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/momcrm/momcrm/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/momcrm/momcrm/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/momcrm/momcrm/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/momcrm/momcrm/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/momcrm/momcrm/releases/tag/v0.1.0
