# Team and access

Inviting people, roles and groups, access rules for staff and for contacts in the portal, removing someone, and the activity and audit trail.

## Teams

Everyone in a team shares the same companies, contacts, tickets and settings. A new account starts with a team of its own, named after you, and you are its owner. You can belong to more than one team: the team's name at the top of the sidebar opens a list of your teams, and picking one switches to it.

**Settings → Team** shows the team's name, its members with their role, and, for owners and admins, the pending invitations and a form to invite people. Only the owner can rename the team, change its logo or choose how long its secrets can be revealed.

### Your team's logo

The owner uploads a logo with **Upload logo** in **Settings → Team**, and can **Replace** or **Remove** it there. It is saved as soon as you pick it. Your customers see it beside your team's name:

- in the emails your team sends them: invoices, receipts, statements, portal invitations, portal ticket replies and [marketing emails](marketing-emails.md)
- on invoice, receipt and statement PDFs
- in the [customer portal](portal.md), and on its sign-in page when they come from one of your emails

Use a PNG or JPG of up to 1 MB, between 56 and 4,000 pixels wide and high. It can be up to 5 times as wide as it is high, or twice as high as it is wide.

### How long secrets can be revealed

People [confirm it's them](signing-in.md#confirming-its-you) before they reveal a company's secret, and can then reveal more for a while without being asked again. The owner chooses how long under **Ask again before revealing secrets** in **Settings → Team**: 5, 10, 15 or 30 minutes, an hour, or the server's own time, which is ten minutes unless whoever runs the server changed it. It applies to everyone in the team.

It only covers the team's secrets. Changing how you sign in, deleting your account and the server's environment settings always use the server's time, as they don't belong to a team.

## Members

The **Members** page in the sidebar lists everyone in the team and everyone invited who hasn't joined yet. Each row shows the person's role, groups, active projects, open tickets, when they were last active (or Online) and their status, Active or Invited. Search by name or email, or filter by role with All, Owner, Admin and Member.

The page has three tabs: Members, Groups, and Roles & permissions.

Click someone to open their profile. It shows their job title, groups, email, timezone and local time, when they joined and when they were last active. It also shows counts of active projects, assigned, completed and overdue tickets, the tickets assigned to them, their active projects and their recent activity. Their Attendance panel (hours this week, leave this year and their last timesheet) is shown to the person themselves and to owners and admins.

The ⋯ menu on a member has View profile, View their tickets, Assign a ticket, Copy email, and, for those allowed, Change role and Remove from team.

![The Members page](../.github/screenshots/members.webp)

### Inviting people

Owners and admins can invite people, from **Invite member** on the Members page or from **Settings → Team**.

1. Type one or more addresses under Email addresses, separated by commas or spaces. You can invite up to 20 people at a time.
2. Pick a Role: Member or Admin. Only the owner can invite someone as an admin.
3. Optionally pick a Group to put them in when they join.
4. Click **Send invites**.

Each address gets an email with a link to join. The link works for 7 days. Addresses that already belong to the team are skipped. Inviting an address again, or using **Resend invite** in its ⋯ menu, sends a new link and starts the 7 days again; the old link stops working.

The link opens a page that names the team and who invited you:

- Without an account, choose **Create your account** or **I already have an account**. Use the address the invitation was sent to; you join the team as soon as you have signed up or logged in.
- Signed in with that address, click **Join** and the team's name.
- Signed in with another address, log out and open the link again.

A link that has run out or was already used says so; ask for a new one. To cancel an invitation, use **Revoke invitation** in its ⋯ menu, or **Revoke** on **Settings → Team**.

On your own server, sign-up is invite-only unless `MOMCRM_OPEN_SIGNUP=true`, so an invitation is how new people get an account. Someone without an account can make one only while an invitation to their address is pending: not yet accepted, revoked or run out. See [Signing in and your account](signing-in.md#a-new-address).

Invitations are sent by email, so your own server needs mail set up. See [configuration](configuration.md).

## Roles

Each person in a team has one role.

- **Owner**: the person who created the team. There is one owner, the role can't be given to someone else, and the owner can't be removed. Access rules never stop the owner, so nobody can lock the team out.
- **Admin**: runs the team with the owner. The team starts with an access rule that lets owners and admins do everything to records.
- **Member**: does the day-to-day work. What a member may change is set by the access rules.

Only the owner can change someone's role, from the Role column on the Members page or **Change role** in the ⋯ menu. A role can be Admin or Member.

### What each role may do

Owners and admins, and nobody else:

- invite people and revoke invitations
- change the access rules
- view the portal as one of a company's contacts
- remove the sample data
- see everyone's time and correct shifts
- see every project, with its tickets, milestones and activity, including projects they aren't a member of that are set to **Members, owners and admins**
- write and send [marketing emails](marketing-emails.md)
- open the team's settings pages: Sidebar, Workflow, SLAs, Objects, Lead form, Knowledge base, Attendance, Billing details, Rates, Products, Bank feeds, Email and Connectors

Only the owner can:

- rename the team and change its logo
- choose how long the team's secrets can be revealed
- invite someone as an admin, and change members' roles
- see the team's activity and audit trail

Owners remove admins and members; admins remove members. Nobody can remove themselves or the owner.

Knowledge base articles also have a classification that limits who reads them: Confidential articles are for owners and admins, and Strictly confidential ones for the owner only. See [knowledge base](knowledge-base.md).

The Roles & permissions tab on the Members page sums this up in a table. Its first three rows (creating and editing, deleting and archiving, and changing the access rules) show the access rules as a team starts with them.

## Groups

Groups bring together people who work together, such as Support or Field techs. A ticket and a project can each be given a group, and access rules can look at the groups someone is in or leads.

To add one, open the Groups tab on the Members page and click **New group**. Give it a Name, a colour, a Description, a Lead and its Members. The lead is always one of its members.

A group's page lists its projects, its open tickets and its members, each shown as Lead or Member. **Edit group** changes it. Deleting a group leaves its projects and tickets in place, without a group.

Creating, editing, deleting and changing a group's members are actions in the access rules. As a team starts, everyone can create and edit groups, and only owners and admins can delete them or change who is in them.

## Access rules

**Settings → Access rules** decides who may do what to the team's records. Only owners and admins can open it. The page has two sets of rules, picked at the top: Staff, for the people in your team, and Company contacts, for contacts signed in to the [customer portal](portal.md). A rule only applies to its own set.

![Access rules](../.github/screenshots/access-rules.webp)

### How rules decide

1. The team owner may always act.
2. Otherwise, a matching Deny rule refuses.
3. Otherwise, a matching Allow rule permits.
4. Otherwise, the action is refused.

So with no staff rules, only the owner can make changes, and with no contact rules, contacts who sign in to the portal see nothing. When something is refused, the message names the rule that denied it, or says no rule allows it.

For staff, the rules cover changes: creating, editing, deleting and so on. Everyone in the team can see the team's records, with two exceptions: a project set to **Members, owners and admins**, and its tickets, are seen only by its members and the team's owners and admins (and a ticket also by its assignee); and articles classified above what someone's role may read are hidden from them. See [projects](projects.md).

### Writing a rule

Click **Add rule**, or the pencil on a rule to edit it.

- **Name**: what the rule is for, such as "Leads can archive their project's tickets".
- **Effect**: Allow or Deny.
- **Records**: the kinds of record it covers. Pick none to cover every kind.
- **Actions**: what it allows or denies. Pick none to cover every action.
- **Conditions**: when it applies. Click **Add condition**, then pick what to look at, a comparison (is, is not, is any of, is none of, is yes, is no) and a value. All of a rule's conditions must hold. With none, the rule applies to everyone, or to every contact with portal access. "Is not" and "is none of" also hold when the field is empty: a rule for tickets whose group is not Support covers a ticket with no group.

A rule is shown as a sentence, such as "Archive on tickets", with its conditions below it ("When they are the assignee is yes").

The kinds of record staff rules can cover are articles, assets, bank feeds, comments, companies, contacts, contracts, custom object records, deals, files, groups, invoices, leads, locations, milestones, one-off charges, payments, projects, secrets, services and tickets. The actions depend on the kind, and include Create, Edit, Delete, Archive, Restore, Import, Close, Reopen, Move, Change status, Change visibility, Manage members and Reveal (for secrets).

Conditions can look at the person acting: their team role, who they are, the groups they are in and the groups they lead. When a rule covers one kind of record, conditions can also look at that record. For tickets that includes its status, priority, type, labels, group and project, whether it is archived, and whether the person is its assignee, in or leading its group, or a member or lead of its project. Projects, groups, companies, invoices, assets and custom object records have conditions of their own.

### Turning rules off

Untick **In effect** to stop a rule applying and keep it for later. Delete it to remove it. If a group, label, project or other record that a condition names is deleted, the condition is tidied up; a condition left without a value says "(choose a value)".

### The rules a team starts with

For staff:

- Owners and admins can do everything
- Everyone can create and edit (create, edit, import, move, close, reopen and change status, on every kind of record)
- Everyone can delete comments and files
- Everyone can reveal secrets

Deleting, archiving and restoring other records, and managing who is in a project or group, are left to owners and admins until you add a rule that allows more.

For company contacts:

- Contacts can see, raise and answer their tickets
- Contacts can see services, assets and articles
- Primary contacts can see billing (invoices, payments and their statement)
- Invoice recipients can see billing

### Rules for company contacts

Contact rules decide what contacts can see and do in the portal. Only contacts with portal access can sign in, and a contact whose portal access is turned off may do nothing.

Contacts can view tickets, articles, assets, invoices, payments, services and their statement; raise, close and reopen tickets; and add comments and files. Conditions can look at the contact: who they are, their company, their company's status or type, their contact role, whether they are the primary contact and whether they get invoices. A ticket rule can also look at the ticket, including whether they raised it.

Contact roles are set on each contact, and the list of roles is the team's own, under **Settings → Workflow**. A team starts with Admin, Billing and Technical. See [fields and objects](objects.md).

## Removing a member

Use **Remove from team** in a member's ⋯ menu. They lose access to the team straight away, and:

- they are taken out of its groups and projects
- they stop leading any project they led
- their open tickets become unassigned

Their closed tickets, comments and activity stay as they were. Each group, project and ticket they were taken off records it in the audit trail.

## Activity and audit trail

MomCRM keeps two kinds of record of what happens.

- **Activity** says what someone did, in a line such as "Closed a ticket" or "Signed in", with who, their IP address and when.
- **The audit trail** records each record created, changed, deleted or viewed, with the fields and their old and new values, who did it and when. Hidden values, such as passwords, are left out. For some, such as an article's body or a connector's credentials, the trail only says they changed. Revealing a secret and viewing the portal as a contact are recorded as viewed.

### The Activity page

**Overview → Activity** shows the team's work on tickets, projects, services and custom object records, newest first: tickets opened, closed, reopened, assigned, commented on, archived and restored, and status changes; projects created, archived, restored and their status changed; records added, changed and commented on; services turned on or off, archived, restored and their rate changed; files attached; and companies imported. Filter it by All, Status changes, Comments, Projects or Files, and by person. Everyone in the team can open it, and it leaves out projects and tickets you can't see.

### Team activity

The owner can open **View team activity** on **Settings → Team**. It shows the team's activity and its full audit trail. Besides the work above, this includes:

- invitations sent and accepted, the team renamed, people switching to the team, sample data added and removed
- statements and payment receipts emailed, bank statements imported
- environment variables added, changed, removed or revealed (the name, never the value), and updates of MomCRM started
- contacts signing in to and out of the portal

In the audit trail, a change made by a contact in the portal names the contact, and a change made while viewing the portal as a contact names both people. Deleting a record also records each record deleted with it.

### Your own activity

**Settings → Activity** shows your account's activity: sign-ins and sign-outs, failed sign-ins and lock-outs, password and two-factor changes, passkeys and profile changes. Below it, the audit trail lists changes to your account details.

### How long it is kept

Activity is kept for 180 days and the audit trail for 365 days; a daily scheduled job deletes older rows. On your own server, `ACTIVITY_RETENTION_DAYS` and `AUDIT_LOG_RETENTION_DAYS` change how long, and the scheduler has to be running for anything to be deleted. See [configuration](configuration.md).

## Deleting a team

There is no page to delete a team. Deleting your account, under **Settings → Profile**, deletes every team you own, with its companies, tickets, invoices, settings and uploaded files. This can't be undone. Anyone who was only in that team gets a new, empty team of their own.
