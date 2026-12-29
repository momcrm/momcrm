# Inbox and messages

What lands in your inbox and how to reply from it, My tickets, private messages with teammates, live updates and email notifications.

## The inbox

![The inbox with a ticket's conversation open](../.github/screenshots/inbox.webp)

Open the inbox from **Inbox** in the sidebar, or with G then I. Its badge counts the notifications and messages you haven't read. When the sidebar is out of sight, a bell in the top bar does the same job.

The inbox has two views, switched at the top: **Notifications** and **Messages**, each with its own unread count. It shows what belongs to the team you're in; switch teams to see another team's.

### What lands in the inbox

Notifications are sorted into tabs by kind. **All** shows every kind together.

**New tickets.** A customer raised a ticket, by email or in the portal. It goes to the ticket's watchers. While nobody is assigned the ticket, it also goes to the people who should pick it up: the members of the ticket's group, and everyone who starred its company. If that is nobody, it goes to everyone in the team.

**Mentions.** Someone @mentioned you in a comment on a ticket, or on a record of one of the team's own objects.

**Assignments.** Someone assigned a ticket to you, either when creating it or later. Assigning a ticket to yourself doesn't notify you. Requests to approve leave or a timesheet land here too.

**Comments.** Someone commented on a ticket you're assigned or have starred, or a customer replied to it. Your own comments don't notify you, and someone @mentioned in a comment gets the mention in its place. A customer's reply to a ticket nobody is assigned also goes to the people who should pick it up, as for new tickets.

**Updates.** These keep you up to date:

- A ticket you're assigned or have starred changes status.
- An open ticket assigned to you is due tomorrow. This is sent once a day.
- A ticket's SLA response or resolution is due within half an hour, or overdue. It goes to the assignee, or to the people who should pick up the ticket when nobody is assigned. See [SLAs](slas.md).
- A project you're a member of is marked at risk.
- Your leave request or timesheet was reviewed.
- You're still clocked in long after your day should have ended. See [Attendance](attendance.md).

Being assigned or starring a ticket makes you one of its watchers. Star a ticket to follow it without being assigned, and star a company to hear about its new tickets. See [Favorites](getting-started.md#favorites).

### Working through notifications

Click a notification to open it. It is marked read as you open it.

- A notification about a ticket opens the ticket's conversation on the right, so you can reply without leaving the inbox.
- Any other notification, such as a leave request or a project at risk, opens its page.

Hover over a notification for two buttons: **Mark read** or **Mark unread**, and **Clear**, which removes it from the inbox. At the top, **Unread only** hides what you've read, and the double tick (**Mark all read**) marks everything read.

On a phone, the list fills the screen; opening a ticket shows its conversation, and **Inbox** takes you back.

### Replying from the inbox

The right side shows the ticket's number, its project or company, its title, status and due date, and its description. A ticket opened by an email shows the email as it was sent, with **Email** and **Text** to switch to its text. **Open ticket** opens it on the Tickets page, with all its details. Below is the conversation, with two tabs: **Comments**, and **Activity** for the history of changes.

Write in the box at the bottom. Type @ and a name to mention a teammate; pick them from the list with the arrow keys and ↵ or Tab. Choose **Comment**, or press ⌘ Enter (Ctrl Enter on Windows and Linux), to send.

When the ticket can be answered by email, the box has two choices:

- **Internal note**: only your team sees it.
- **Reply to customer**: emailed to the person who wrote in, or else the ticket's contact, from the team's mailbox. The box shows both addresses before you send, and the button reads **Send reply**.

These choices only appear when the team has a connected mailbox and the ticket has someone to write to. Otherwise every comment is an internal note. A reply shows **Sending** until it goes, then **Sent to customer**, or **Not sent** if it failed. What the customer wrote is marked **Customer**, or **Customer · portal** when it came from the portal. A reply that came in by email is shown as it was sent; **Show text** shows it as plain text instead, and **Show email** goes back.

Setting up mailboxes is covered in [Email and connectors](connectors.md), and comments and replies in [Tickets](tickets.md).

## My tickets

**My tickets** in the sidebar, or G then M, lists everything assigned to you. Its badge counts your open tickets.

It has the same views and filters as the Tickets page: a list, a board or a table. **Calendar** opens the calendar with only your tickets on it, and **New ticket** starts a ticket with you as the assignee. See [Tickets](tickets.md).

Home also shows your tickets, as Upcoming, Overdue and Completed. See [Home](getting-started.md#home).

## Messages

![Direct messages](../.github/screenshots/messages.webp)

Messages are private conversations with teammates in your team. Only the people in a conversation see it. Open them with **Messages** at the top of the inbox.

### Starting a conversation

1. Choose **New message**.
2. Under **Find a teammate**, type a name and click the person. Click more people for a group conversation; click someone again, or the × beside their name, to take them off.
3. Write your message and press Enter to send it.

If you already have a conversation with exactly the same people, the message goes there instead of starting another. With nobody else in the team yet, the page asks you to invite teammates first.

### Writing in a conversation

Conversations are listed with the latest message first, each with the other people in it, its last message and how many messages you haven't read. Click one to open it; opening it counts as reading it. Press Enter to send a message, and Shift Enter for a new line.

## Live updates

When MomCRM runs with Reverb, pages update as soon as something changes, without reloading:

- The inbox, its notifications and the unread counts in the sidebar, in every tab you have open. Reading something in one tab updates the others.
- Messages, as they arrive.
- Ticket lists and an open ticket's conversation, as teammates and customers work.
- Tickets in the company portal, for the customer's contacts.

On your own server, live updates need Reverb running; see [Installing](install.md#live-updates-optional). Without it, the Messages view checks for new messages every five seconds, and a reply being sent checks until it has gone. Other pages show what changed when you open or reload them.

## Email notifications

Everything shows in your inbox. You choose which kinds are also emailed to you in **Settings → Notifications**; each change saves straight away. Until you change anything, you are emailed about new tickets, mentions, assignments and direct messages, and not about comments or updates. See [Notifications](signing-in.md#notifications).

A notification email says who did what, names the ticket by number and title, includes the comment when there is one, and has a button to open it in MomCRM.

A direct message is emailed five minutes after it was sent, and only if you haven't read it by then. If you were already emailed about an earlier message you still haven't read, you aren't emailed again: one email covers a run of unread messages.

If your email address is also one of the team's connected mailboxes, you are never emailed, because the email would come back in as a new ticket.

On your own server, notification emails are sent by the queue worker through your mail settings. See [Installing](install.md#the-queue-worker) and [Configuration](configuration.md).
