# Tickets

Raising tickets, the list, board and table views, a ticket's fields and conversation, closing and archiving, and the ticket lists in Settings → Workflow.

![Tickets as a list, grouped by status](../.github/screenshots/tickets.webp)

## Where tickets are

- **Tickets** in the sidebar shows every ticket the team has, for companies and for your own projects.
- **My tickets** shows only the tickets assigned to you.
- A company's **Tickets** tab shows that company's tickets, and a project's List, Board and Table tabs show that project's. See [projects and planning](projects.md).

Each ticket has a number, such as #128, counted per team. Subtasks are kept under their ticket and aren't listed on their own.

## Raising a ticket

### From MomCRM

Click **New ticket** on the Tickets page, pick **Ticket** from the **New** menu in the top bar, or choose **Create ticket** in the command palette. Starting from a company's Tickets tab or a project fills in that company or project for you.

The **New ticket** dialog asks for a title, and has room for details. Every ticket is for a company or a project, so pick at least one of them. The rest is optional:

- **Project**, **Company**, **Status**, **Assignee**, **Priority**, **Type**, **Group**, **Due date** and **Start date**.
- **Labels**.
- **Contact** and **Location**, once a company is picked. Both must belong to that company.
- **Subtasks**: type one and press Enter to add it.
- **Attachments**: click **Attach files** or drop files on it.
- Your team's own ticket fields, if it has any. See [fields and objects](objects.md#custom-fields).

A new ticket starts in the default open status and the default priority, and the dialog assigns it to you unless you pick someone else. A project ticket with no company or group takes the project's. Turn on **Create more** to keep the dialog open for the next one, then click **Create ticket**.

On the board, each column has a **+** to add a ticket straight into that status: type a title and, unless the board is one project's or one company's, choose the project or company it's for. When the list is grouped by status, each heading has the same **+**.

If you assign a ticket to someone else, they are told in their [inbox](inbox-and-messages.md).

### From email

When a mailbox is connected, an email sent to it opens a new ticket, and a reply to one of your emails is added to the ticket it answers. A reply reopens the ticket if it was closed. A ticket opened by someone who isn't yet one of your contacts may have no company until you choose one. See [how emails become tickets](connectors.md#how-emails-become-tickets).

### From the portal

A company's contacts can raise tickets in the [customer portal](portal.md). The contact is set as the ticket's contact and requester, and the files they attach are shared with the company.

New tickets from email or the portal that nobody is assigned land in the inbox of the people who should pick them up. See [inbox and messages](inbox-and-messages.md).

## Views

Switch between **List**, **Board** and **Table** at the right of the toolbar.

- **List** has a section per status (or per priority, assignee or project, if you group by those), each with a count, that folds away. Each row shows the status, assignee, priority, due date and project (or company). A row's menu has **Open ticket** and **Add to favorites**.
- **Board** has a column per status, in your team's order. Drag a card to another column to change its status, or within a column to change its order.
- **Table** has a ruled column per field. Click a column's header to sort by it. Use **Columns** to show or hide Status, Priority, Assignee, Due date, Labels, Estimate, Project, Type and your own ticket fields.

![Tickets as a board](../.github/screenshots/tickets-board.webp)

### Search, filter, sort and group

The toolbar has a search box, which matches a ticket's title or its number (with or without the #), and these menus:

- **Filter** adds conditions, each read as "Where Status is Open and Priority is Urgent". You can filter by Status (Any, Open or Closed), Priority, Assignee (Me, Unassigned or a person), SLA (Breached or Due within an hour), Project, Type, Group, Labels and your own ticket fields. **Clear all** removes them.
- **Sort** orders by Number, Priority, Due date, Title, Status, Created, Last updated or one of your own fields, ascending or descending. The board's order is always the one you drag cards into.
- **Group** sections the list and table by Status, Priority, Assignee or Project, or None.

The list and table show open tickets until you change the Status filter; the board shows every status. The filters you use appear in a bar under the toolbar, where each can be removed.

### What is remembered

Search, filters and sort are kept in the page's address, so a link to it opens the same view. Grouping and the table's columns are remembered by your browser.

### Changing several tickets at once

In the list and the table, tick tickets to bring up a bar at the foot of the page. Change their **Status**, **Assignee** or **Priority** together, or **Archive** them. Escape clears the selection.

## A ticket

Click a ticket to open it in a drawer beside the list. The address keeps it open when you reload or share the link. **Full page** expands the drawer over the list, and **Side panel** puts it back; your browser remembers which you used last. **Copy link** copies the link to the ticket's own page, which shows the same details on a page of its own.

![A ticket with its details and comments](../.github/screenshots/ticket.webp)

Most of a ticket is changed in place: click a field, pick or type, and it saves. Click the title to rename it.

### Its fields

- **Status**: where the ticket is in its life. Each status counts as open or closed.
- **Priority**: how urgent it is.
- **Type**: what kind of request it is, or **No type**.
- **Group**: the team of people it belongs to, or **No group**. See [groups](team-and-access.md#groups).
- **Assignee**: one person, or **Unassigned**. When the ticket has a group, that group's members are listed first.
- **SLA**: the ticket's first-response and resolution clock, when it is timed. See [SLAs](slas.md).
- **Due date** and **Start date**. An open ticket past its due date shows how many days it is overdue, with **Reschedule** to pick a new date.
- **Project**, or **No project**. A ticket in a project only its members, owners and admins may see shows "A members-only project" to anyone else.
- **Company**, or **No company**.
- **Requester**: who wrote in, and whether by email or the portal, for tickets that came in that way.
- **Contact** and **Location**, when the ticket has them.
- **Labels**: as many as you like.
- **Estimate**: in hours, in steps of a quarter hour.
- Your team's own ticket fields.

Under the fields is the **Description**. Click it to edit it, and click away to save. A ticket opened by an email shows the email as it was sent, with **Email** and **Text** to switch to the text, which is what you edit.

The assignee of an open ticket due tomorrow is reminded in their inbox each morning.

### Starring

**Star** a ticket to keep it in your favorites. You are then told when it changes status or someone comments on it, as you are for tickets assigned to you.

### Subtasks

Under the description, type in **Add a subtask** and press Enter. A subtask is a ticket of its own, for the same company and project, with its own number. Tick the circle beside a subtask to complete it or reopen it, or click its title to open it. The heading counts how many are done, such as 2/5. A subtask can't have subtasks of its own, and subtasks aren't timed against an SLA.

### Time

The **Time** section logs the time spent on a ticket, and can bill it to the company. See [time on tickets](time.md).

### Files

Drop files on **Files** or click to upload them. You can add up to 10 at a time, up to 20 MB each: images, PDFs, Office documents, text, CSV or zip files. **Share** on a file shows it to the company in the portal; **Shared** hides it again.

### Articles and linked records

**Articles** lists the [knowledge base](knowledge-base.md) articles attached to the ticket. **Attach** searches the articles you may read, and the × on one takes it off.

If your team has record links that point at tickets, the records that link to this ticket are listed under what that end of the link is called. See [record links](objects.md#record-links).

## Comments

The conversation at the foot of a ticket shows its comments and its history of changes, oldest first. Write in the box and click **Comment**, or press ⌘ Enter (Ctrl Enter on Windows and Linux).

- An **Internal note** is seen only by your team.
- **Reply to customer** emails the comment to whoever wrote in, or else to the ticket's contact, from the mailbox the ticket came in through, or else from your team's first connected mailbox. **To** starts with their address: change it, or add more with commas between them. **Cc** adds a field for people to copy in. The box says which mailbox it goes from. These choices appear when your team has a mailbox connected in **Settings → Email**, even when the ticket has no address of its own yet: type one under **To**. See [replying from the same address](connectors.md#replying-from-the-same-address).

A reply shows whether it was **Sent to customer**, is **Sending**, or was **Not sent**, and who it went to and was copied to. Replies are also shown to the company's contacts in the portal; internal notes never are. A member's first reply to the customer is the ticket's first response for its [SLA](slas.md).

The assignee and anyone who starred the ticket are told about new comments.

### Mentions

Type @ and the start of a teammate's name, then pick them from the list, to mention them. They are told in their [inbox](inbox-and-messages.md), and the mention is highlighted in the comment.

You can delete a comment if your role allows it.

## Closing, archiving and deleting

**Mark complete** at the top of a ticket moves it to the default closed status, and **Reopen** moves a closed ticket back to the default open status. Moving a ticket to any closed status closes it, and the time it closed is kept. Who may close and reopen tickets depends on your role; see [team and access](team-and-access.md).

**Archive** puts a ticket away: it drops out of every list and count. Archived tickets are on the **Archive** page, which **Archived** on the Tickets page opens. There you can **Restore** a ticket to where it was, or delete it. Deleting removes it and its subtasks for good. Only archived tickets can be deleted.

## Statuses, priorities, types and labels

Owners and admins set up the lists tickets choose from in **Settings → Workflow**. Changes apply straight away. Click a list to open it.

![Settings → Workflow](../.github/screenshots/settings-workflow.webp)

- **Ticket statuses**: where a ticket is in its life. Statuses are in two groups. Open is for tickets still being worked on, and new tickets start in its default. Closed is for finished tickets, and **Mark complete** uses its default. A status stays in the group it was added to. New teams start with New, In progress, Waiting on customer, Waiting on supplier and Closed.
- **Ticket priorities**: how urgent a ticket is, most urgent first. Each has an icon as well as a colour. New teams start with Urgent, High, Normal (the default) and Low.
- **Ticket types**: what kind of request a ticket is. A ticket can have none. New teams start with Incident, Service request, Question and Task.
- **Labels**: tags shared by tickets, projects, assets and articles. A record can have several.

The same page holds the lists for [leads and deals](leads-and-deals.md#statuses-sources-and-lost-reasons), company types, contact roles and leave types; see [fields and objects](objects.md#editable-choices).

In a list:

- Type a name in the last row and press Enter to add a choice. For statuses, add it under Open or Closed.
- Click a choice's name to rename it. Enter saves and Escape cancels.
- Click the coloured dot to change its colour, and use the arrows to move it up or down.
- Each choice shows how many records use it. Its menu has **Make default** for statuses and priorities, **Archive**, and **Delete** for types and labels.

### Archiving and deleting choices

An archived choice isn't offered any more. Tickets that use it keep it, and can still be edited, until you change them. When you archive a status or priority that tickets use, you can pick **Move them to** another one instead. The default status or priority, and the last one in its list or group, can't be archived.

Archived choices are listed under **Archived**, where you can **Restore** them. An archived status or priority can only be deleted once no ticket uses it. Deleting a type or a label takes it off the records that have it, and can't be undone.
