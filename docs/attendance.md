# Attendance

Clocking in and out, breaks, work schedules, holidays, leave requests and weekly or fortnightly timesheets, and how they are approved and exported.

## Where to find it

**Attendance** in the sidebar has four tabs:

- **Today**: who is working right now.
- **My time**: your shifts, week by week.
- **Leave**: time off you asked for, and for owners and admins, requests waiting for them.
- **Timesheets**: your pay periods to submit, and for owners and admins, everyone's timesheets to approve and export.

Owners and admins set attendance up in **Settings → Attendance**. Members don't see that page.

![The Today tab, with who is in and who is not in yet](../.github/screenshots/attendance.webp)

## Clocking in and out

The clock is in the top bar of every page.

1. Click **Clock in**. The button turns into a timer with the time you have worked so far.
2. To take a break, open the timer and choose **Take a break**. The timer shows how long the break has run. Choose **End break** to carry on.
3. To finish, open the timer and choose **Clock out**. A break that is still running ends at the same time.

The timer's menu also says when you clocked in and links to **My time**. Times are rounded down to the minute. You can clock in and out more than once a day; each time is its own shift. Clocking in from a second tab keeps the shift that is already running.

Your days are counted in your own timezone, set in **Settings → Profile**. If you haven't set one, the first time you clock in your browser's timezone is saved for you.

### If you forget to clock out

MomCRM never clocks anyone out for you, since a guessed time would end up in payroll. Instead, if you are still clocked in two hours after your scheduled end, or twelve hours after clocking in on a day you weren't scheduled, you get a "You’re still clocked in" message in your inbox. Each shift is reminded about once. Clock out, or ask an owner or admin to correct the time.

On your own server, the reminder is sent by `attendance:remind`, which the scheduler runs every hour. See [configuration](configuration.md) for running the scheduler.

## Today

The Today tab lists everyone in the team, grouped as **In**, **On a break**, **Not in**, **Finished** and **Off today**, with the hours each person has worked today. Each person's today is the date in their own timezone.

Everyone sees why someone is off (a holiday, a day off or leave), but not the kind of leave. Whether a day is going to plan (late, absent, overtime) is shown to owners and admins for everyone, and to each member for themselves. Owners and admins can click a name to open that person's week.

## My time

My time shows one week, Monday to Sunday, with each day's scheduled hours, its shifts and breaks, and the time worked. The top line adds up the week: worked against expected, time on breaks and overtime. Use the arrows and **This week** to move between weeks. **Timesheet** opens the timesheet for the pay period the week is in, with where it stands.

### Days measured against the schedule

When the team has work schedules, each day is marked:

- **On time**: worked, and in on time.
- **Late**: in after the start plus the grace, or not in yet once that has passed.
- **Left early**: clocked out for the day before the end, less the grace.
- **Absent**: a workday that ended with no time worked.
- **Scheduled**: a workday that hasn't started yet.
- **Holiday**, **Day off** or **On leave**: nothing expected. Time worked on these days is overtime.

A day can be both late and left early. Overtime is shown as "+1h overtime" when the time worked goes past what was expected by more than the grace. These marks are worked out each time from the schedule, so changing someone's schedule changes how their past days read too, except in approved timesheets. A team with no schedules has nothing to measure against, so its days are never marked.

### Adding and correcting shifts

If you forgot to clock in, use the + on a day to add the shift yourself: when you clocked in and out, any breaks and a note. You can do this for today and earlier days while that period's timesheet is open or was sent back. Once you have submitted it, ask an owner or admin.

Owners and admins can pick anyone from the list at the top of My time and add, correct or remove their shifts, using **Correct** and **Remove** on a shift's menu. Times in the form are in that member's timezone. A shift can't be in the future, can't be longer than 24 hours, and can't overlap another of their shifts. Breaks must fall inside the shift and not overlap. Nobody can change the days of an approved timesheet.

## Leave

### Asking for time off

1. On the Leave tab, click **Request leave**.
2. Choose the **Type of leave**, the **First day** and the **Last day**.
3. For one day, choose under **How much of the day**: **Full day**, **Morning** or **Afternoon**.
4. Add a note if you like, and click **Request**.

The request shows as "Waiting for approval", and the team's owners and admins are told in their inbox. You hear back in yours. Leave can't be longer than a year, and can't overlap leave you already have.

Each request shows how many of your working days it takes, a half day counting as a half. Holidays and days off inside it aren't counted.

You can cancel your own leave while it waits, or once approved until its first day. After that, ask an owner or admin.

### Approving leave

Owners and admins see **Waiting for you** on the Leave tab. **Approve** tells the member and takes the days off their schedule. **Decline** asks for an optional note, which goes to the member. A request that has been answered can't be answered again.

Owners and admins also see **Coming up**, the team's approved leave in the next 90 days, and can cancel anyone's leave. **Record leave** adds leave for someone else, such as a sick day phoned in, and approves it straight away.

Approved leave keeps people from showing as absent, and shows on the calendar. On the calendar, only owners, admins and the person on leave see the kind of leave; everyone else sees that they are away. Half a day's leave leaves the other half as a shorter workday.

### Leave types

The kinds of leave, such as annual and sick leave, belong to the team and are kept with its other lists in **Settings → Workflow**. **Settings → Attendance** links there with **Add leave types** or **Edit leave types**. Until there is at least one, nobody can ask for leave. See [fields and objects](objects.md) for how these lists work.

## Timesheets

A timesheet covers one pay period: a week, or a fortnight if the team chose that. Both start on a Monday. Weekly is the default.

![The Timesheets tab, with the team's timesheets for a week and your own](../.github/screenshots/timesheets.webp)

### Submitting yours

**Your timesheets** on the Timesheets tab lists your last six pay periods, each with your hours against what was expected, any overtime, leave and days late or absent, and where it stands:

- **Not submitted**: nobody has sent it yet.
- **Submitted**: waiting for an owner or admin.
- **Approved**: done, and its days are locked.
- **Sent back**: an owner or admin wants something fixed. Their note is shown beside it.

Click **Submit** to send a period to the team's owners and admins, who are told in their inbox. You can submit a period once it has started, and submit one again after it was sent back. Click a period to see it day by day: what was scheduled, how it went, and the hours expected and worked.

### Approving timesheets

Owners and admins see the whole team for one pay period at the top of the Timesheets tab, the last finished one to begin with. Use the arrows to move between periods. A submitted timesheet has **Approve** and **Send back**, here and on the timesheet itself.

- **Approve** keeps the timesheet's totals as they are and locks its days, so nobody can change that time. The member is told.
- **Send back** asks for a note saying what to fix, such as a missing day. The member sees it in their inbox, can add shifts again and can submit it again.

### Exporting for payroll

**Export CSV** downloads everyone's days in the period shown, one row per member per day, with these columns: Member, Email, Date, Status, Flags, Leave, Expected hours, Worked hours, Break hours, Overtime hours and Timesheet. Hours are decimals, such as 7.50. Approved timesheets give their days as they were approved. Only owners and admins can export.

## Settings → Attendance

Owners and admins set up attendance here.

### Work schedules

A work schedule is the hours people are expected to work. Click **Add schedule**, give it a name such as "Office hours", and for each weekday tick it and set its **Start**, **End** and unpaid **Break (min)**, or leave it unticked as a day off. A day can end after midnight. **Grace (minutes)** is how long after the start someone can come in before they count as late, and how early they can leave before they count as leaving early. The dialog adds up the week's hours.

The team's first schedule becomes the default. Everyone works to the default unless you choose another for them. A schedule's menu has **Edit**, **Make default** and **Delete**. While there are other schedules, make another one the default before deleting the default. Anyone working to a deleted schedule moves to the default, and their past days are measured against their new hours. Deleting the last schedule leaves nobody with hours to be measured against.

Work schedules are also used by [SLAs](slas.md) that count only working hours.

### Who works to which

Lists every member with the schedule they work to. Changing one saves straight away, and also changes how their past days are measured, except in approved timesheets.

### Holidays

Days nobody is expected to work, such as public holidays. Pick a date, type a name and click **Add**. There can be one holiday on each day. Time worked on a holiday counts as overtime. Past holidays stay listed, faded, from the start of last year.

### Timesheets

**Pay period** is **Weekly** or **Fortnightly**. Switching to fortnights counts them from this week's Monday.

### Leave types

Shows the team's leave types and links to **Settings → Workflow** to add or edit them.
