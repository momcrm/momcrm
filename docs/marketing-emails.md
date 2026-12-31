# Marketing emails

Emails to many leads or contacts at once: who gets them, segments, broadcasts sent once, sequences sent one after another, email scores, and how to see what was opened.

## How it fits together

- A **segment** is a saved audience of leads or contacts, such as "Newsletter" or "Leads from the website".
- A **broadcast** is one email sent once to a segment, now or at a time you pick.
- A **sequence** is a series of emails that each person in a segment gets one after another, starting when they come into it.

**Segments**, **Broadcasts** and **Sequences** are in the CRM section of the sidebar. Everyone in the team can save segments, and see broadcasts and sequences and how they went. Only owners and admins write and send them.

## Before you send

**Add your postal address.** Every marketing email shows it, and nothing is sent without it. An owner or admin adds it under **Address** in **Settings → Billing details**. See [billing details](billing.md#billing-details).

**Have people's consent.** Each time you send or schedule a broadcast, or turn on a sequence, you confirm that everyone in the segment agreed to get marketing emails from you, and that the list was not bought, rented or collected from other websites.

**Add your logo**, if you like. Emails show it beside your team's name. See [your team's logo](team-and-access.md#your-teams-logo).

On your own server, marketing emails need the scheduler and the queue worker running, and can have a mail server of their own. See [Configuration](configuration.md#marketing-emails).

## Who gets them

Each lead and contact shows whether they get your marketing emails: on a lead's page under **Marketing**, and on a contact's sheet under **Marketing emails**.

- **Subscribed**: they, or your team, said yes.
- **Unsubscribed**: they are never sent one.
- **Nothing said**: nobody has said either way. They are sent marketing emails when they are in a segment you send to.

So a segment's emails go to everyone in it who has an email address and hasn't unsubscribed. To send only to people who said yes, filter the list by **Marketing emails: Subscribed** before you save the segment.

The choice belongs to the email address, so it holds for every lead and contact with that address. It is about marketing only: people who unsubscribe still get replies, invoices and other emails about your work for them.

### Changing it

Anyone who may change the lead or contact can open the menu there and pick **Subscribe** or **Unsubscribe**.

Someone who unsubscribed themselves, or reported an email as spam, can only be subscribed again by themselves. **Copy preferences link** copies the address of their own preferences page, where they can unsubscribe or subscribe again without signing in. Send it to them if they ask to come back.

Every marketing email has an **Unsubscribe** link to that page, and works with the unsubscribe button many mail programs show.

## Segments

A segment keeps the search and filters of your Leads or Contacts list. It always holds whoever matches at the time, so people come and go by themselves.

To save one:

1. Open **Leads** or **Contacts** and filter the list down to the people you want.
2. Pick **Options → Save as segment**.
3. Give it a name and click **Save segment**.

The **Segments** page lists them, with how many **People** each matches now and how many addresses **Can be emailed**. Click one to open its list with its filters on. To change who is in it, change the filters there and pick **Options → Update** and the segment's name. **Rename** and **Delete** are in its ⋯ menu on the Segments page; deleting a segment doesn't touch the people in it.

A segment is of leads or of contacts, not both. See [Leads and deals](leads-and-deals.md#the-leads-list) and [the Contacts list](companies.md#the-contacts-list) for what each can be filtered by.

## Writing an email

Broadcasts and the emails of a sequence are written the same way, in Markdown, beside a preview of how the email will look:

- `**bold**` for bold, `# Heading` for a heading and `[a link](https://example.com)` for a link.
- `{{first_name}}`, `{{last_name}}`, `{{name}}`, `{{company}}` and `{{email}}` are replaced by each person's own details. They work in the subject too.
- Add what to say when someone has no such detail after a bar: `{{first_name|there}}` says "there" to someone with no first name.

Your team's name, the unsubscribe link and your postal address are added for you.

Emails come from your server's marketing address, in your team's name. **Replies go to** sets another address for answers.

**Send me a test** sends the email to your own address, with a made-up person's details and "[Test]" before the subject.

## Broadcasts

1. On the **Broadcasts** page, click **New broadcast**.
2. Fill in the **Subject**, the segment it goes **To**, **Replies go to** and the **Email**. **Save draft** keeps it for later.
3. Click **Send me a test** and check it in your inbox.
4. Click **Send now**, or **Schedule** to pick a time. Confirm that the segment agreed, and send.

Who gets it is worked out when sending begins, not when you schedule it. An address that several people in the segment share gets it once.

A scheduled broadcast can be changed until its time comes: **Back to draft** takes it off the schedule. If its segment is deleted before then, it goes back to being a draft by itself.

Large broadcasts go out over time, 60 emails a minute unless your server sets another rate. **Stop sending** stops one part-way: emails already sent can't be taken back, and whoever was still waiting is skipped.

**Use again** starts a new draft from a broadcast. Deleting a broadcast also deletes the record of who it went to and who opened it.

### How it went

Once sending begins, the broadcast's page shows:

- **Recipients**, and how many emails were **Sent**.
- **Not sent**: the mail server refused the email, or the person was skipped because they unsubscribed first or the broadcast was stopped. A refused email isn't tried again.
- **Opened** and **Clicked**: how many people opened it and followed a link in it.
- **Bounced** and **Reported as spam**, when your server hears of them. See [bounces and spam reports](#bounces-and-spam-reports).

The table below lists each person, with when they were sent the email, opened it and followed a link. The buttons above it narrow it down.

Opened is a guide, not a count. It is known from a picture in the email being loaded, which some mail programs do by themselves and others never do.

## Sequences

1. On the **Sequences** page, click **New sequence**.
2. Give it a **Name**, pick the segment under **For people in**, and click **Save**.
3. Click **Add email** for each email, and set how long it waits: the first from when the person joins, the others from the email before.
4. Send yourself a test of each, with the flask button beside it (**Send me a test**).
5. Click **Turn on** and confirm that the segment agreed.

Everyone in the segment who can be emailed starts straight away. After that, MomCRM looks at the segment every 10 minutes: anyone who came into it starts, and anyone who left it stops.

The segment can't be changed once the sequence has been turned on. The emails can, at any time, but an email that has reached someone can't be removed.

### Sending an email only to some

An email can be for only some of the people who reach it. Under **Send it to**, pick:

- people who opened, or did not open, an earlier email of the sequence
- people who followed a link, or no link, in an earlier email
- people whose [email score](#email-score) is at least, or below, a number

Everyone else passes it by and waits for the email after. This is looked at when the email is due, so its wait is how long people have to open the earlier one. Someone who was never sent the earlier email passes this one by too.

For example, to remind people who missed your first email, add a second that waits 3 days and goes to **People who did not open** email 1.

### The people in it

The figures at the top count who **Joined**, and who is still **Going**, has **Finished** or was **Stopped**. Each email shows how many it was sent to, who opened it and followed a link, and how many passed it by.

**People** lists everyone with how far they have got and when their next email is due. Someone is stopped when they:

- leave the segment or can no longer be emailed. They carry on from where they were if they come back.
- unsubscribe. They carry on if they subscribe again.
- are taken out by an owner or admin, with the button at the end of their row. They aren't started on it again.

### Pausing and deleting

**Pause** stops everything where it is: nobody joins and nothing is sent. **Turn on again** carries on, and sends what came due in the meantime. A sequence whose segment is deleted is paused, and can't be turned on again.

Pause a sequence to delete it. Its emails and the record of who went through it are deleted too.

## Email score

Each address earns points for taking to your marketing emails: 1 the first time it opens an email, and 3 the first time it follows a link in one. Your server can set other amounts.

The score shows on a lead's page and a contact's sheet, and as the **Email score** column on both lists. Filter a list by it to find the people who like your emails, or with **No score** those who haven't opened any, and save them as a segment.

## Bounces and spam reports

When your server sends marketing emails through Amazon SES and is set up to hear back, MomCRM learns which emails bounced for good or were reported as spam. Those addresses are unsubscribed from your team's marketing emails, and the lead or contact says why.

Your team can subscribe a bounced address again once it is fixed. After a spam report, only the person can. See [Amazon SES](configuration.md#amazon-ses) to set it up.

## When nothing is sent

- **"Your team has none yet, so nothing is sent"**: add your postal address. Scheduled broadcasts and sequences that are on wait, and carry on once it is there.
- **"Nobody in this segment can be sent marketing emails"**: everyone in it has unsubscribed or has no email address.
- **"Marketing emails are turned off on this installation"**: whoever runs your server set `MARKETING_BROADCASTS=false`.
- **On your own server**, check that the [scheduler](install.md#the-scheduler) and the [queue worker](install.md#the-queue-worker) are running.
