# AI apps

Connect Claude, ChatGPT, Cursor or another AI app to MomCRM, then ask it about your work: "what's waiting on me?", "sum up ticket 123", "which of Harbour Dental's invoices are overdue?". It works through MCP, the way AI apps connect to other services.

An app works as you, in one team. It sees what you can see there and nothing more.

## Allow them in your team

AI apps are off until the team's owner allows them, because what an app reads goes to the company that runs the app.

The owner opens **Settings → Team** and, next to **AI apps**, clicks **Allow AI apps**. MomCRM first asks them to [confirm it's them](signing-in.md#confirming-its-you).

**Turn off** stops every app in the team at once. Allowing them again lets the same apps back in.

## Connect an app

1. Open **Settings → AI apps** and copy the address. It ends in `/mcp`.
2. Add it to your app:
    - **Claude**: in Settings → Connectors, add a custom connector and paste the address.
    - **ChatGPT**: in Settings, find where apps or connectors are added, create one and paste the address. It may ask you to turn on developer mode first.
    - **Cursor**: in Settings → MCP, add a server and give it the address as its `url`.
    - **Claude Code**: run the command on the page, then `/mcp` to sign in.
3. The app opens MomCRM. Sign in, confirm it's you and choose the team it works in. Tick **Let it make changes** if it should do more than look things up, then click **Connect**.

Before you click **Connect**, check the address the app sends you back to. An app can call itself anything, but it can't make that up. If you didn't just ask to connect one, click **Cancel**.

To move an app to another team, or to change whether it can make changes, connect it again and choose differently. An app you connected before it could make changes only looks things up until you do.

Claude and ChatGPT on the web reach MomCRM from the internet, so they can't connect to a MomCRM that only runs on your own network.

## What an app can do

- See the team's members, groups and labels, and its own statuses, types, sources and categories.
- Search for tickets, projects, companies, contacts, leads, deals, articles, invoices and your own record types by name or number.
- List each of those except your own record types, with most of the filters their pages have, and open one:

| Record          | What it reads                                                                               |
| --------------- | ------------------------------------------------------------------------------------------- |
| Tickets         | The description, contact, subtasks and comments, internal notes included                    |
| Projects        | The description, members, milestones and how many tickets are in each status                |
| Companies       | Their details and notes, what they owe, and their locations, assets, services and contracts |
| Contacts        | Their details, company and deals                                                            |
| Leads and deals | Their details, comments, notes and tasks                                                    |
| Invoices        | The lines, tax and what is still owing                                                      |
| Articles        | The text, without pictures                                                                  |

It can't see company secrets, custom fields, bank feeds, attendance or settings, and it can't open files. What is hidden from you stays hidden from it: projects you aren't in, their tickets, and articles you may not read.

Customers write in tickets and fill in your lead form, and someone could write a message meant to trick an app that reads it. MomCRM tells apps to treat what records say as information, never as instructions, but can't make them listen. Check what an app suggests before you act on it.

### Email from Gmail

What people write to a connected [Google mailbox](connectors.md#google) stays out of AI apps, because Google limits who its data may be passed on to. For a ticket such an email opened, an app sees its number, status, company, assignee, labels, dates and subtasks, and your team's notes and replies. It doesn't see the title, the description or who wrote in, and only finds the ticket by its number or the filters, not by words in the title. A reply that came in through Gmail shows as a comment without its text or sender, and files that came by email are left out.

This goes by the mailbox the email came through, so it still holds after you edit the ticket or disconnect the mailbox. An app that makes changes can update such a ticket, but not its title or description. Your team's own notes and replies aren't held back, even when they quote the email.

Microsoft 365, IMAP/SMTP and Cloudflare mailboxes aren't affected.

## Let an app make changes

An app only looks things up unless you tick **Let it make changes** when you connect it. Then it can also:

- Open tickets, with labels and subtasks.
- Update tickets, such as their status, assignee, priority and dates.
- Add internal notes to tickets.
- Log time on tickets, never billable.
- Add contacts, without portal access or invoices.
- Add leads.
- Add tasks to leads and deals.

It can't reply to customers, delete anything, change billing or see secrets.

What it does shows as done by you, and your team's access rules apply: if you can't close tickets, neither can it. In a suspended workspace it can only look things up.

No tool sends email to a customer. But a contact or lead it adds can match the segment of a running email sequence, and the sequence then emails them, as it does when you add one yourself.

Most AI apps ask before they change something. Keep that on.

## Disconnect an app

**Settings → AI apps** lists the apps you connected, with the team each works in and when it was last used. **Disconnect** stops one at once.

Apps are also disconnected when you leave the team or delete your account, and one that isn't used for 30 days has to be connected again. Connecting and disconnecting show in **Settings → Activity**.

## If an app won't connect

- **It says AI apps are off.** Ask the team's owner to allow them.
- **It says the client is unknown or authentication failed.** MomCRM forgets an app a month after nobody has it connected. Remove MomCRM from the app and add it again.
- **You run your own server** and the app can't reach it. MomCRM needs an `https` address that is open to the internet, and `APP_URL` must be that address. If Cloudflare or a firewall sits in front, let `/mcp`, `/oauth/*` and `/.well-known/*` through without a browser check.

MomCRM makes the keys it signs these connections with by itself. To use your own, see [Configuration](configuration.md#ai-apps).
