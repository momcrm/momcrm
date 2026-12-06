# SLAs

SLA policies set how soon a ticket must get a first reply and be resolved, by priority, and MomCRM shows each ticket's clock and warns before a deadline.

## Policies

Owners and admins set up policies in **Settings → SLAs**. Each policy has:

- **Name**, such as Standard support.
- **Counts during**: **Around the clock**, or one of your team's work schedules. With a work schedule, only its working hours count, and holidays are skipped.
- **Time zone**: the zone the working hours and holidays are read in. A new policy starts in your own time zone.
- **Targets**: a **First response** and a **Resolution** target for each ticket priority.
- **The default policy**: tick it for the policy that holds every company not on a policy of its own.
- **Companies on this policy**: tick the companies held to it. **Find a company** narrows the list. A company already on another policy says which.

Click **Add policy** to add one, the pencil to edit one, or the bin to delete one. The list shows each policy's hours, time zone, which companies it holds and its targets, such as "Urgent reply 1h · resolve 8h".

Work schedules and holidays are set up in **Settings → Attendance**. See [work schedules](attendance.md#work-schedules) and [holidays](attendance.md#holidays).

### Targets

Targets are set per priority, so add your ticket priorities in **Settings → Workflow** first (see [tickets](tickets.md#statuses-priorities-types-and-labels)).

Write a target as minutes, hours or both:

- `30m`
- `4h`
- `1h 30m`
- `1:30`, or `1.5` for an hour and a half

Leave a target blank and that priority isn't timed for it. A priority with neither target isn't timed at all, and a policy with no targets times nothing. Resolution can't be due before the first response, and the longest target is a year.

### Working hours

With **Around the clock**, a 4h target runs out four hours after the ticket is raised, whatever the day.

With a work schedule, the clock only runs during each working day's hours in the policy's time zone. Days off and holidays are skipped, and breaks don't stop it. A ticket raised on Friday evening against a 4h target, with a Monday to Friday schedule, is due four working hours into Monday.

### Which policy a ticket follows

A ticket follows its company's own policy, or else the default policy. A company can be on one policy at a time. Taking a company off a policy puts it back on the default.

Deleting a policy doesn't change tickets already timed: they keep their deadlines. If you delete the default, companies without a policy of their own are no longer timed; if you delete another policy, its companies go back to the default.

## When the clock starts

A ticket is timed from the moment it is raised. Its deadlines are worked out then, from its company's policy and its priority.

They are worked out again, still counted from when the ticket was raised, when its priority or its company changes.

Changing a policy applies to tickets raised from then on, and to tickets whose priority or company changes. Other tickets keep the deadlines they have.

No status pauses the clock. A ticket waiting on the customer is still being timed.

### What counts as a first response

The first response is the first comment a member of your team posts with **Reply to customer**. Internal notes don't count, and neither do replies from the customer. See [comments](tickets.md#comments).

### What counts as resolved

A ticket is resolved when it is closed, by moving it to any closed status. If it is reopened, its resolution clock runs again against the same deadline.

## The clock on a ticket

In the list, board and table, a timed ticket shows the deadline that matters most: the one missed longest ago, or else the next to run out. It reads as the time left, such as 3h 10m, or as how late it is, such as 45m late. Hover over it to see which deadline it is and when it is due.

- Grey while there is more than an hour left.
- Amber in the last hour.
- Red once the deadline is missed.

Once every deadline is met, or the ticket is closed, the chip goes away.

In the ticket's drawer, **SLA** lists each deadline:

- **Due in** how long is left, amber in the last hour.
- **Overdue by** how long, in red.
- **Met**, in green, when it was met in time, or **Met 20m late**, in red, when it was met after the deadline.
- **Closed without a reply**, when the ticket was closed before anyone replied to the customer.

Hover over a line to see the deadline's day and time in your own time zone.

## Finding tickets at risk

The ticket views have an **SLA** filter (see [search, filter, sort and group](tickets.md#search-filter-sort-and-group)):

- **Breached**: open tickets past a deadline they haven't met.
- **Due within an hour**: open tickets with a deadline in the next hour and none missed yet.

## Warnings

Half an hour before a deadline, MomCRM warns:

- the ticket's assignee, or
- while nobody is assigned, the members of the ticket's group and anyone who starred its company, or the whole team when that is nobody.

The warning lands in their [inbox](inbox-and-messages.md) as "SLA response due soon" or "SLA resolution due soon". A deadline that has already passed without a warning is sent as "SLA response overdue" or "SLA resolution overdue". Each deadline is warned about once; if the deadlines are worked out again, they can be warned about again.

Warnings are Updates, so they are also emailed to people who chose to be emailed about updates in **Settings → Notifications**.

Only open tickets that aren't archived are warned about, and a first-response warning isn't sent once someone has replied.

The `tickets:warn-sla` command sends the warnings, and the scheduler runs it every five minutes. On your own server the scheduler must be running, or no warnings are sent; the clocks and filters work without it. See [the scheduler](install.md#the-scheduler).

## What isn't timed

- Tickets without a company. A ticket that comes in by email from someone who isn't yet a contact is timed once you choose its company, counted from when it was raised.
- Subtasks.
- Priorities the company's policy has no targets for.
- Companies on no policy, when there is no default.

SLAs aren't shown in the [customer portal](portal.md).
