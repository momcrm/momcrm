# AI apps

Connect Claude, ChatGPT, Cursor or another AI app to MomCRM, then ask it about your work: "what's waiting on me?", "sum up ticket 123". It works through MCP, the way AI apps connect to other services.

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
3. The app opens MomCRM. Sign in, confirm it's you, choose the team it works in and click **Connect**.

Before you click **Connect**, check the address the app sends you back to. An app can call itself anything, but it can't make that up. If you didn't just ask to connect one, click **Cancel**.

To move an app to another team, connect it again and choose that team.

Claude and ChatGPT on the web reach MomCRM from the internet, so they can't connect to a MomCRM that only runs on your own network.

## What an app can do

- See the team's members, groups, labels, and ticket statuses, priorities and types.
- Search for tickets, projects, companies, contacts, leads, deals, articles, invoices and your own record types by name or number.
- List tickets with the same filters as the Tickets page.
- Read a ticket with its contact, subtasks and comments, internal notes included.

It can't change anything, and it can't see company secrets or open files. Tickets in projects you aren't in stay hidden from it, as they are from you.

Customers write in tickets, and someone could write a message meant to trick an app that reads it. MomCRM tells apps to treat what tickets say as information, never as instructions, but can't make them listen. Check what an app suggests before you act on it.

## Disconnect an app

**Settings → AI apps** lists the apps you connected, with the team each works in and when it was last used. **Disconnect** stops one at once.

Apps are also disconnected when you leave the team or delete your account, and one that isn't used for 30 days has to be connected again. Connecting and disconnecting show in **Settings → Activity**.

## If an app won't connect

- **It says AI apps are off.** Ask the team's owner to allow them.
- **It says the client is unknown or authentication failed.** MomCRM forgets an app a month after nobody has it connected. Remove MomCRM from the app and add it again.
- **You run your own server** and the app can't reach it. MomCRM needs an `https` address that is open to the internet, and `APP_URL` must be that address. If Cloudflare or a firewall sits in front, let `/mcp`, `/oauth/*` and `/.well-known/*` through without a browser check.

MomCRM makes the keys it signs these connections with by itself. To use your own, see [Configuration](configuration.md#ai-apps).
