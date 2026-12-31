# Email and connectors

Connect a Microsoft 365, Google, IMAP/SMTP or Cloudflare account, add its mailboxes, and turn email into tickets that you answer from the same address.

![Settings → Connectors with connected accounts and the kinds you can add](../.github/screenshots/connectors.webp)

## How it fits together

Email takes two steps, each on its own settings page under Channels:

1. **Settings → Connectors**: connect an outside account, such as a Microsoft 365 sign-in or a mail server. This is how MomCRM reaches the mail.
2. **Settings → Email**: add the mailboxes that go through that account, such as support@yourcompany.com. Mail sent to a mailbox opens tickets, and replies on those tickets are sent from it.

Only owners and admins see these two pages.

## Connectors

**Settings → Connectors** lists the accounts your team has connected under Connected, and the kinds you can add under Choose an account to connect (or Connect another account, once you have one).

| Kind                 | What it connects                                                              | How you connect it     |
| -------------------- | ----------------------------------------------------------------------------- | ---------------------- |
| Microsoft 365        | Outlook and Exchange Online mailboxes, including shared mailboxes             | Sign in with Microsoft |
| Google               | Gmail and Google Workspace mailboxes                                          | Sign in with Google    |
| Cloudflare           | Addresses on your Cloudflare domains, through Email Routing and Email Sending | Sign in at Cloudflare  |
| Cloudflare API token | The same, connected with an API token instead of by signing in                | Fill in a form         |
| IMAP/SMTP            | Any other mail provider, by its IMAP and SMTP server settings                 | Fill in a form         |

A kind that signs in has a Connect button, which takes you to the provider to sign in and agree to what MomCRM asks for. A kind with a form has a Set up button. MomCRM checks what you typed before it saves anything, so an account that can't be reached is never listed.

If a kind isn't set up on your server, its card says Not set up here. A platform admin sees Add its keys instead, which opens **Settings → Environment**. See [What your own server needs](#what-your-own-server-needs).

### Microsoft 365

Click Connect, and tick This account opens shared mailboxes if you want to add a shared mailbox such as support@yourcompany.com. Shared mailboxes work with work and school accounts only. Then click Continue to Microsoft 365 and sign in.

An account connected without that option can only add its own mailbox. To add a shared mailbox later, reconnect it with the option ticked.

### Google

Click Connect and sign in with Google. Google asks you to agree each time you connect. A Google account adds its own mailbox only; it has no shared mailboxes.

### IMAP/SMTP

Click Set up and fill in:

- **Email address** and, optionally, **Name customers see**.
- **Incoming mail (IMAP)**: server, port (993 by default), encryption (SSL/TLS, STARTTLS or None), username and password.
- **Outgoing mail (SMTP)**: server, port (587 by default), encryption, username and password. Leave the SMTP username and password empty to use the incoming ones.

Only the ports mail servers use are taken: 143 or 993 for IMAP, and 25, 465, 587 or 2525 for SMTP.

Your mail provider lists these settings, often under "mail client setup". MomCRM signs in to both servers before it saves the connector, and says which one turned it away and why.

A server on the same machine or a private network is refused unless your server allows it (see below).

### Cloudflare Email Routing

Cloudflare has no inbox to read: it passes each email on as it arrives. When you connect a Cloudflare account, MomCRM puts a small Worker in it that hands mail over to MomCRM. Each mailbox you add becomes a routing rule that sends that address's mail to the Worker. Replies go out through Cloudflare Email Sending.

There are two ways to connect:

- **Cloudflare**: click Connect and sign in at Cloudflare. This needs your server to have its own OAuth client at Cloudflare.
- **Cloudflare API token**: click Set up and enter the **Account ID** (on the Overview page of any of your domains) and an **API token** (under Manage Account, then Account API Tokens). The token needs Workers Admin, Email Sending (Edit), Email Routing Rules (Edit), Zone (Read) and Zone Settings (Read), and must include the domains whose mail you want. Workers Admin is what lets MomCRM create the Worker.

Before you add a mailbox, turn on Email Routing for its domain in Cloudflare, under Email Service. MomCRM refuses an address whose domain it can't see in the account, whose domain doesn't have Email Routing on, or that Cloudflare already routes somewhere else. To send replies, Email Sending must be on for the domain too. On some Cloudflare plans, Email Sending only sends to addresses verified in the account.

Cloudflare has to be able to reach your MomCRM over the internet. A MomCRM that only runs on your own machine or a private network can't connect a Cloudflare account.

### A connected account

Each connected account shows its status (Connected or Needs reconnecting), what it is used for, its mailboxes, and who connected it and when. Its ⋯ menu has:

- **Reconnect**: sign in again, for an account that signs in.
- **Change settings**: open the form again, for IMAP/SMTP or a Cloudflare API token. Passwords and tokens have to be typed again. To use another email address or account, add it as a new connector.
- **Manage mailboxes**: open **Settings → Email**.
- **Disconnect**: MomCRM forgets how to reach the account and removes the mailboxes that go through it. Tickets they opened stay.

When the provider turns away what MomCRM has stored, for example because the sign-in was revoked or a password changed, the account is marked Needs reconnecting and shows why. It isn't used again until you click Reconnect or Update.

## Mailboxes

**Settings → Email** lists your mailboxes. Click Add mailbox, choose the Connected account, and:

- For Microsoft 365 with shared mailboxes, enter a **Shared mailbox address**, or leave it empty to add the account's own mailbox. The account must be able to open the shared mailbox.
- For Cloudflare, enter an **Address** on one of the account's domains.
- For Google and IMAP/SMTP, the account's own mailbox is added.

Only mail that arrives after you add a mailbox is read. Mail already in it is left alone. An address can be a mailbox in only one workspace.

Each mailbox shows its status, the account it goes through, when it was last checked, and the last error if any. You can change:

- **New tickets go to**: the group new tickets from this mailbox are put in, or No group.
- **Open a ticket for new mail**: when this is off, the mailbox still adds replies to the tickets they answer, but other mail doesn't open a ticket.

Check now reads the mailbox straight away. Remove stops MomCRM reading and sending from the mailbox. The account it goes through stays connected, and tickets it opened stay. For Cloudflare, the routing rule is removed too.

## How emails become tickets

MomCRM reads every connected mailbox every five minutes, up to 50 new messages each time; the next read carries on from there. Cloudflare mailboxes are taken in as soon as Cloudflare hands the mail over. An email that reaches more than one of your mailboxes is kept once.

For each new email, MomCRM first looks for the ticket it answers:

1. By its headers: it answers or follows an email that is already on a ticket.
2. Failing that, by a ticket number in its subject, such as `[#123]`, but only if the sender is already on that ticket: its requester, its contact, or someone who wrote in on it before.

If it finds one, the email is added to the ticket as a reply from the customer, without the quoted thread beneath it. A closed ticket is reopened to your default open status. An archived ticket takes no replies, so mail about it opens a new ticket.

Otherwise, if the mailbox opens tickets, a new ticket is opened:

- The subject is its title and the email's text its description.
- The sender is its requester. If the email asks for answers at another address (its Reply-To), as the emails a website's contact form sends do, that address is the requester instead, and replies go there. Mail read from Microsoft 365 always goes by its sender.
- If the requester's address belongs to one of your contacts, the ticket gets that contact and their company.
- It goes in the mailbox's group.

The ticket's watchers are told it arrived. While nobody is assigned, so are the members of its group and anyone who starred its company, or everyone in the team when that is nobody. See [Inbox and messages](inbox-and-messages.md).

Files attached to the email are saved on the ticket, including pictures shown inside the message, up to 20 MB each.

Some mail is kept but never opens a ticket: mail with no sender, mail from the mailbox's own address, and mail from the address MomCRM sends its notifications from. This stops a mailbox from opening tickets about its own messages.

## Replying from the same address

On a ticket with an email address to reply to, the comment box has Internal note and Reply to customer. With Reply to customer chosen, it says who the reply goes to and where from, such as "Emailed to jo@example.com from support@yourcompany.com", and the button says Send reply.

- The reply goes to whoever wrote in, or else to the ticket's contact.
- It is sent from the mailbox the ticket came in through, or else from the first of your mailboxes whose account is working.
- If the customer has written in on the ticket, the email answers their last message and keeps their subject, so it stays in the same conversation in their mail. Otherwise it starts a new thread, with the ticket's title as the subject and the ticket number, such as `[#123]`, in it.

A reply shows Sending, then Sent to customer. If it fails it shows Not sent, and hovering over it says why. A reply is tried once and not sent again by itself, so the customer never gets the same email twice.

If your team has no mailbox and the ticket's contact uses the [customer portal](portal.md), the contact is emailed a link to the reply in the portal instead, and the reply shows In the portal. With neither, MomCRM asks you to connect a mailbox in **Settings → Email** first. Internal notes are never emailed. See [Tickets](tickets.md).

## How an email is shown

A ticket opened by email shows its description as the email was sent, with its layout and pictures. Switch between Email and Text above the description. A reply that came in by email is shown the same way, with Show text and Show email to switch.

- A long email is folded. Click Show the whole email, or Show less.
- Pictures from the web are left out, because loading one tells the sender the email was opened. Click Show pictures to load them, and Hide pictures to leave them out again.
- Scripts, frames, forms and anything else in the email that does something are taken out, and links open in a new tab.

Only people who can see the ticket can see the email.

## What your own server needs

On your own server, set these in your environment. See [Configuration](configuration.md) for how.

- **A queue worker.** Reading a mailbox, taking in Cloudflare mail and sending replies are queued jobs.
- **The scheduler.** `mailboxes:sync` reads every connected mailbox every five minutes. Without the scheduler, Microsoft 365, Google and IMAP/SMTP mailboxes are only read when you click Check now.
- **Microsoft 365**: register an app with Microsoft and set `MICROSOFT_CLIENT_ID` and `MICROSOFT_CLIENT_SECRET`. Add `https://your-momcrm/settings/connectors/microsoft/callback` as a redirect URI. MomCRM asks for `offline_access`, `User.Read`, `Mail.ReadWrite` and `Mail.Send`, or `Mail.ReadWrite.Shared` and `Mail.Send.Shared` when shared mailboxes are ticked. `MICROSOFT_TENANT` is `common` by default, which takes work, school and personal accounts; set it to your tenant to take only your organisation's.
- **Google**: create an OAuth client in Google Cloud with the Gmail API, and set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`. Add `https://your-momcrm/settings/connectors/google/callback` as a redirect URI. MomCRM asks to read and send Gmail.
- **Cloudflare by signing in**: create an OAuth client at Cloudflare and set `CLOUDFLARE_CLIENT_ID` and `CLOUDFLARE_CLIENT_SECRET`, with `https://your-momcrm/settings/connectors/cloudflare/callback` as its redirect URI. Without one, connect Cloudflare with an API token. Either way, `APP_URL` must be an address Cloudflare can reach from the internet.
- **IMAP/SMTP on your own network**: set `CONNECTORS_ALLOW_PRIVATE_HOSTS=true` to let IMAP/SMTP connectors reach mail servers on the same machine or a private network. It is off by default.

The `MAIL_` settings are separate. They are how MomCRM sends its own email, such as notifications and invitations, not replies on tickets.
