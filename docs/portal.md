# Customer portal

Where your companies' contacts sign in to raise and follow tickets and see their invoices, services, assets and shared articles.

## What the portal is

Each company's contacts can sign in to a portal of their own. They sign in on the same page as your staff and see only their company's records, as your team's access rules allow. The portal is part of MomCRM: there is nothing to set up or host apart.

![The portal's home page](../.github/screenshots/portal-home.webp)

## How contacts get access

A contact can use the portal when **Can sign in to the company portal** is ticked on them. Tick it when adding or editing the contact, or change **Portal access** in place on the Contacts list. See [companies and contacts](companies.md#contacts).

To invite someone, open the contact on their company's Contacts tab and use **Invite to portal** in the Company portal section. The contact needs an email address. Inviting turns on their portal access if it was off, and emails them a link to the sign-in page with their address filled in. **Invite again** sends it once more, as a reminder. The section also says whether they have signed in yet, when they were last there and when they were invited.

To take someone's access away, untick **Can sign in to the company portal**. A contact without portal access can do nothing in the portal.

### Signing in

Contacts sign in on the same page as staff:

1. They enter their email address and choose **Continue**.
2. They are emailed a code, which they type on **Check your email**. There is no password to remember.
3. They land on the portal's home page.

The link in an invitation opens that page with your team's name and logo. So do signing out of the portal, and the link to a ticket in an email about a reply, which then goes on to the ticket. The address is your log-in page's with `?portal=` and your team's ID, so you can copy it from an invitation, without the `email` part, and put it on your website. The log-in page opened any other way carries MomCRM's name: it can't show a team's from the address someone types, as that would tell anyone whose customer they are.

The code comes from your team when the contact opened your link, or is a contact of your team only. When their address is also a staff member's, or a contact of several teams, and they didn't open your link, it comes from MomCRM.

They can also continue with Google or Microsoft, when your server has those set up.

If the same address is a contact at more than one company, or is also a staff member's, they choose where to go on **Where to?**, and can move between them later with **Switch account** in the menu under their name. A browser is signed in as staff or as a contact, never both at once.

On your own server, invitations and sign-in codes are emailed, so outgoing mail has to be set up. See [configuration](configuration.md).

## What contacts see

The portal's top bar shows your team's logo, if it has one, and name, the sections the contact may see, and their name and company. The menu under their name has **Sign out**.

The sections are **Home**, **Tickets**, **Invoices**, **Receipts**, **Statement**, **Services**, **Assets** and **Knowledge base**. A section shows only when the access rules let the contact see something in it.

### Home

A greeting, the number of open tickets, what the company owes and how much of it is overdue, the latest open tickets, and **New ticket**. Each part shows only when the contact may see it.

### Tickets

The company's tickets, open or closed, most recently changed first. Subtasks and archived tickets aren't listed.

![A ticket in the portal](../.github/screenshots/portal-ticket.webp)

**New ticket** asks:

- **What do you need help with?**: the title.
- **Details**.
- **Type**, when your team has ticket types, or Not sure.
- **How urgent is it?**: one of your ticket priorities.
- **Files**, when the contact may add files.

**Raise ticket** opens it for their company, with them as its contact. The staff watching the company are told, or else the owners and admins.

A ticket shows its number, title, status and who raised it, the description, the conversation and its files. Staff replies are marked Support.

- **Send reply** adds to the conversation. Staff see it as from the customer, and the ticket's watchers are told.
- **Add files** shares files on the ticket.
- **Close ticket** moves it to your team's default closed status, and **Reopen** to the default open one.
- Replying to a closed ticket reopens it, when the contact may reopen tickets.

### Invoices, receipts and statement

- **Invoices**: invoices that were sent, with when each was issued and is due, its total and what is still owing. Click an invoice to open its PDF. Drafts and voided invoices never show.
- **Receipts**: their payments, each with a PDF receipt.
- **Statement**: their account between two dates, with the opening balance, what they owe or have in credit, and how old what they owe is. **PDF** downloads it.

A team starts with rules that show these to the company's primary contact and to contacts who get invoices.

### Services and assets

- **Services**: what the company gets from you, where, and what it costs each billing period. Archived services and staff notes are left out.
- **Assets**: the equipment you look after for them, with its serial number, location and status. Descriptions and secrets are left out.

### Knowledge base

Published articles whose audience is Companies, either for every company or written about theirs. Contacts can search them by title and read them, pictures included. Drafts, archived articles and articles for the team only never show. See [knowledge base](knowledge-base.md#articles-in-the-portal).

## Access rules for contacts

What each contact may see and do is set by the access rules for company contacts, under **Settings → Access rules**. A team starts with these:

- Contacts can see, raise and answer their tickets.
- Contacts can see services, assets and articles.
- Primary contacts can see billing: invoices, payments and their statement.
- Invoice recipients can see billing.

Rules can look at the contact: who they are, their company, its status or type, their contact role, whether they are the primary contact and whether they get invoices. A ticket rule can also look at the ticket, such as whether they raised it. Contact roles are your team's own list, under **Settings → Workflow**, and are set on each contact.

See [team and access](team-and-access.md#rules-for-company-contacts) for how rules work and how to change them.

## Viewing the portal as a contact

Owners and admins can see the portal exactly as a contact does. Open the contact on their company's Contacts tab and use **View as contact** in the Company portal section. The contact must have portal access.

A bar across the top says "You're viewing the portal as" the contact, and that nothing can be changed. **Exit** goes back to the contact in MomCRM. The visit is recorded in the contact's audit trail. See [team and access](team-and-access.md#activity-and-audit-trail).

## What the portal leaves out

Contacts never see:

- internal notes on tickets, only replies they were sent and what they wrote
- files on a ticket that weren't shared with the customer
- SLA targets and clocks
- who a ticket is assigned to, its priority or its subtasks
- archived tickets and archived services
- draft and voided invoices
- asset descriptions, secrets, contracts and company files
- articles whose audience isn't Companies, drafts and archived articles

## Replying to contacts from MomCRM

On a ticket, a reply to the customer (not an internal note) shows in the portal's conversation. A file on a ticket shows in the portal once you click **Share** on it; **Shared** hides it again.

If your team has connected a mailbox, replies are also emailed from it. If not, and the ticket's contact has portal access and an email address, they get an email with the reply and a **View the ticket** link to the portal. See [email and connectors](connectors.md) and [tickets](tickets.md).
