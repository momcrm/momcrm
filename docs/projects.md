# Projects and planning

Projects with their lead, group, milestones, members and tickets, the workspace Overview, and the Calendar and Timeline for planning dated tickets.

## Projects

A project groups the tickets for a company job or your own work. **Projects** in the sidebar lists them, and the sidebar's Projects section lists the ones updated most recently, each with its status. The project you're in opens out into links to its Board, List, Timeline and Files.

On the Projects page:

- Switch between **Grid**, **List** and **Table**.
- Filter by status (**Any status** or one of them) and by label (**Any label** or one of them).
- Sort the grid and list by Name, Due date, Recently updated or Status. The table sorts by its column headers.
- **Search projects** by name.
- **Archived** opens the [archive](#archiving-and-deleting).

### Adding a project

Click **New project** on the Projects page, the + beside Projects in the sidebar, or **Add project** on a company's Projects tab, which starts the project for that company. The **New project** dialog has:

- **Name**, a **Colour** and an **Icon**.
- **Description**.
- **Status**: Planning, In progress, At risk, On hold or Completed.
- **Who can see it**: **Everyone in the team**, or **Members, owners and admins**.
- **Company**, or **Internal project** for your own work.
- **Lead**: you, unless you pick someone else.
- **Group**, or **No group**, when your team has groups. See [groups](team-and-access.md#groups).
- **Start date** and **Due date**.
- Labels.
- **Members**: click people to add or remove them.
- Your team's own project fields, if it has any. See [fields and objects](objects.md#custom-fields).

Click **Create project**. Later, **Settings** on the project's page opens the same fields as **Project settings**. Who may change a project, its visibility and its members depends on your role; see [team and access](team-and-access.md).

### Members-only projects

A project open to everyone in the team is visible to the whole team. A members-only project, set to **Members, owners and admins** and shown with a lock, is visible only to its members and to the team's owners and admins, with its tickets, milestones and activity. A ticket in a members-only project is visible to whoever may see the project and to whoever it is assigned to. Anyone else who sees such a ticket's project field sees "A members-only project".

### Status

Change a project's status from the pill at the top of its page. Marking a project **At risk** tells its other members in their [inbox](inbox-and-messages.md).

### Tickets in a project

**New ticket** on a project's page opens the [new ticket dialog](tickets.md#raising-a-ticket) for that project. A new ticket in a project takes the project's company and group when it is given none of its own. You can also move any ticket into a project from its **Project** field.

## A project's page

The top of a project's page shows its icon and name, a star to keep it in your favorites, its company (or Internal project) and group, its labels, its status, its members, **Settings** and **New ticket**. Its tabs are:

- **Overview**
- **List**, **Board** and **Table**: the project's tickets, with the same search, filters, sort, grouping and bulk changes as the [ticket views](tickets.md#views). On the board, a column's **+** adds a ticket to the project.
- **Calendar**: the project's tickets on their due dates. See [Calendar](#calendar).
- **Timeline**: the project's dated tickets and milestones. See [Timeline](#timeline).
- **Files**: drop files there or click to upload them.

![A project with its progress, upcoming tickets and milestones](../.github/screenshots/project.webp)

### Overview

- **About**: the project's description.
- **Progress**: the share of its tickets that are done, such as "12 of 20 tickets done · 2 overdue", with a bar and a count for each status.
- **Coming up**: the next six open tickets with a due date, soonest first. Click one to open it.
- **Recent activity**: who did what on the project and its tickets.
- **Details**: the company, lead, group, start and due dates, visibility, the project's number and its own fields.
- **Milestones**.
- The records that link to the project, if your team has record links that point at projects. See [record links](objects.md#record-links).

### Milestones

Milestones mark points along the way, such as Design signed off. Each has a name and a due date.

- Click **+** beside Milestones, type a **Milestone name** and a due date, and click **Add**.
- Tick the diamond beside a milestone to mark it done, or tick it again to undo that.
- A milestone past its due date that isn't done shows its date in red.
- Click a milestone to open it, where you can change its name and due date and fill in its own fields.
- The bin beside a milestone deletes it.

Milestones also show on the [Timeline](#timeline) and under **Upcoming milestones** on the [Overview](#overview-page).

### Archiving and deleting

The **⋯** menu on a project's page has **Move to archive**. An archived project's page says "This project is archived.", with **Restore**.

Archived projects are on the **Archive** page, under Projects, which **Archived** on the Projects page opens. There you can **Restore** a project or delete it. Deleting removes the project and all its tickets for good.

## Overview page

**Overview** in the sidebar shows how the whole workspace is doing. Its **Summary** tab has:

- **Active projects**, **Tickets** (with how many are open and overdue), **Completion rate** (with how many closed this week) and **Members**.
- A table of every project with its status, company, progress, lead, members and due date. Sort it by its headers.
- **Tickets by status**: a bar and a count for each status.
- **Workload**: each person's open tickets, by status, busiest first.
- **Upcoming milestones** across every project.

Its **Activity** tab lists what has happened across the workspace. Counts leave out archived tickets and subtasks.

![The workspace overview](../.github/screenshots/overview.webp)

## Calendar

**Calendar** in the sidebar puts tickets on the day they're due, and shows who is on leave.

- Switch between **Month** and **Week**, and use **Today** and the arrows to move around.
- Click a ticket to open it in the drawer.
- Drag a ticket to another day to change its due date.
- In the month view, a busy day shows **+ more**; click it to see the rest.
- In the week view, each day has a **+** to add a ticket due that day.
- **New ticket** opens the new ticket dialog.

Tickets are tinted in their project's colour and show their priority and assignee. Closed tickets stay, struck through.

The search and **Filter** work as in the [ticket views](tickets.md#search-filter-sort-and-group). The calendar shows every status until you pick one.

Approved leave is shown on each day it covers, with the person's name. The kind of leave, in its colour, is shown to owners and admins and to the person on leave; everyone else sees that they're away. See [attendance](attendance.md).

A project's Calendar tab works the same way for that project's tickets, without leave, and the tickets added from it go in that project.

![The calendar](../.github/screenshots/calendar.webp)

## Timeline

**Timeline** in the sidebar lays out every ticket with a start or due date as a bar, grouped by project. Each project has a row showing its own span and its milestones above its tickets, and tickets without a project are grouped under No project. A line marks today, and weekends are shaded.

- Switch the zoom between **Weeks** and **Months**, and use **Today**, **Earlier** and **Later** to move around.
- Drag a bar to move the ticket, keeping its length.
- Drag either end of a bar to change its start or due date.
- Click a bar to open the ticket.

A ticket with only a due date is a one-day bar. Moving it keeps it one day; once you drag it to cover several days, its start date is saved too. Hover over a milestone to see its name and date.

A project's Timeline tab shows just that project.

![The timeline](../.github/screenshots/timeline.webp)
