# Getting started

Your first team, sample data, inviting people, and finding your way around: the sidebar, Home, the command palette, shortcuts, favorites and themes.

## What MomCRM is

MomCRM keeps a service business in one place: the companies you look after, the tickets and projects you work on for them, what you bill them, and a portal where they can see it all. It is built for IT providers and managed service providers first, and works for other service businesses too.

## Your first team

Sign up with your work email on the sign-up page, enter the 6-digit code MomCRM emails you, then give your first and last name. A password is optional. See [Signing in and your account](signing-in.md) for every way to sign in.

A new account comes with a team of its own, named after you, and you are its owner. A team is a workspace: everyone in it shares the same companies, contacts, tickets and settings.

On your own server, the account `php artisan momcrm:install` made goes through the same steps the first time you sign in. Sign-up there is invite-only unless `MOMCRM_OPEN_SIGNUP=true`, so everyone else needs an invitation to make an account. See [Signing in and your account](signing-in.md#a-new-address).

### The setup steps

Before you reach Home, MomCRM asks a few questions, one screen at a time. A bar at the top shows how far along you are.

1. **What brings you to MomCRM?** Managing IT or support for clients, running an agency or consultancy, selling to other businesses, or something else.
2. **What's your role?**
3. **How many people are on your team?** Just you is fine.
4. **Create your workspace.** Give the team a name. Most people use their business name; you can change it later in **Settings → Team**.
5. **Invite your team.** Type the email addresses of the people you work with and pick a role for them. Choose **I'll do this later** to skip.
6. **How do you want to start?** Pick one of three starting points.

Each of the first three questions can be skipped with **Skip**, and **Back** goes to the one before.

### Picking a starting point

- **Explore with sample data** adds a few example companies, with contacts, tickets and more, so you can click around. Choose **Use sample data**.
- **Bring your companies in** imports your companies and contacts from a CSV, such as one saved from a spreadsheet or your old CRM. See [Companies and contacts](companies.md).
- **Start from scratch** gives you an empty workspace. Choose **Start blank**.

The choice marked **Recommended** follows your first answer: sample data for most people, the CSV import for "Selling to other businesses", and a blank workspace for "Something else".

Someone who joins an existing team from an invitation skips these steps and goes straight in.

## Sample data

The sample data looks like an IT provider's customers. It adds three companies (Harbour Dental, Coastal Logistics and Bright Spark Electrical), each with contacts, a location, assets, logins kept as secrets, a service and tickets. Two of them have an agreement, and one has an invoice. It also adds projects with milestones and their tickets, labels, a group and a knowledge base article.

While the team has sample data, a banner at the top of every page says "You're looking at sample data." Owners and admins see **Remove sample data** in it. That deletes the sample companies and projects, and everything that belongs to them: their contacts, tickets, invoices, articles and the rest. The labels, article categories and the group stay, as they are team settings you may want to keep. The companies you added yourself are not touched.

Sample data can only be added during the setup steps.

### The getting-started checklist

Home shows a checklist of first things to do:

- **Add your first company**
- **Add a contact** at that company
- **Open a ticket**
- **Invite a teammate**, shown to owners and admins
- **Secure your account** by adding a passkey

A step is done when the thing it asks for exists. Sample data doesn't count, so the checklist still guides you after you remove it. Until every step is done or you hide the checklist, a **Getting started** entry with a progress ring sits at the top of the sidebar. **I'll explore on my own** hides it for good; once every step is done, the checklist says so and offers **Hide checklist**.

## Inviting people

Owners and admins invite people by email, from **Settings → Team**, from **Invite member** on the Members page or the **New** menu, or during setup. Type one or more addresses, separated by commas, spaces or new lines, and pick a role, Member or Admin; only the owner can invite an admin. Each person gets an email with a link to join; invitations expire after 7 days.

Roles, groups and what each person may do are covered in [Team and access](team-and-access.md).

## Finding your way

![Home: your tickets, deadlines, project progress and recent activity](../.github/screenshots/home.webp)

### The sidebar

The sidebar on the left takes you to every part of MomCRM. By default it has these sections:

- **Home**, **Inbox** and **My tickets** at the top. Inbox shows how many notifications and messages you haven't read, and My tickets how many open tickets are assigned to you.
- **Favorites**: what you starred. See [Favorites](#favorites).
- **Workspace**: Overview, Projects, Tickets, Calendar, Timeline, Knowledge base, Attendance and Members.
- **CRM**: Companies, Contacts, Leads, Deals, Segments, Broadcasts, Sequences and Services. See [Leads and deals](leads-and-deals.md) and [Marketing emails](marketing-emails.md).
- **Billing**: Invoices, Payments and Bank feeds.
- **Projects**: the most recently updated projects that aren't already in Favorites. The project you're in opens out into its views.
- **Groups**: a link to each of the team's groups.
- **Objects**: the team's own kinds of record. See [Fields and objects](objects.md).
- **Settings**, at the foot.

Click a section's heading to fold it away and bring it back. ⌘ B (Ctrl B on Windows and Linux) collapses the whole sidebar to icons and opens it again. On a phone, the sidebar opens over the page and closes once you follow a link.

On a Settings page, the sidebar shows the Settings menu instead, with a way back to the page you left. The menu lists your own pages first (Profile, Security, Activity, Notifications, Appearance), then the team's. You only see the team pages you may open.

### Arranging the sidebar for the team

The sidebar is the same for everyone in a team. Owners and admins arrange it in **Settings → Sidebar**: move sections and the links in them up and down with the arrows, rename or remove sections, use **Add section** for a new one, and hide pages nobody uses. Hidden pages leave the sidebar for everyone but can still be opened from the command palette. **Save** keeps the changes, **Discard changes** drops them, and **Reset to default** puts back the sidebar every team starts with. Favorites stay personal whatever the order.

### The bar at the top

The bar above every page shows where you are on the left. On the right are:

- **Search or jump to…**, which opens the command palette.
- **New**, to create a ticket, company, contact, project or invoice, or to invite a member.
- The attendance clock, to clock in and out. See [Attendance](attendance.md).
- Your avatar, which opens the account menu: View profile, Account settings, the theme, Keyboard shortcuts and Sign out.

When the sidebar is out of sight, a bell in the bar takes you to the inbox and shows whether anything in it is unread.

### Home

Home greets you and shows how the workspace is doing:

- **Invite**, **New project** and **New ticket** buttons.
- Four figures: Active projects (with how many are at risk), Open tickets (with how many are assigned to you), Completed this week and Overdue. Each opens the page behind it.
- When sent invoices are still unpaid, what they come to, per currency, and how many are overdue.
- **My tickets**: your tickets as Upcoming, Overdue and Completed (finished in the last two weeks).
- **Upcoming deadlines**: tickets due today, tomorrow and this week.
- **Project progress** for active projects.
- **Recent activity** in the team.

Once the checklist is gone, and until you add a passkey or turn on two-factor authentication, Home suggests adding a passkey. **Not now** hides the suggestion in that browser.

## The command palette

![The command palette](../.github/screenshots/command-palette.webp)

Press ⌘ K (Ctrl K on Windows and Linux) from anywhere, even while typing, to open the command palette. / opens it too, when you're not typing in a field. So does **Search or jump to…** in the top bar.

With nothing typed, it shows:

- **Suggestions**: Create ticket, Create project, Create company, and Switch to dark mode or Switch to light mode.
- **Recent tickets**.
- **Navigation**: "Go to" every page, with its shortcut.

Type to search the team's tickets, projects, companies, contacts, leads, deals, records of your own objects and knowledge base articles. Invoices are searched by number when what you type has a digit in it. Each group shows up to five results. Articles only show if your role may read them.

Use ↑ and ↓ to move, ↵ to open, and Esc to close.

## Keyboard shortcuts

Press ? to see every shortcut. It is also under **Keyboard shortcuts** in the account menu.

| Shortcut | What it does                      |
| -------- | --------------------------------- |
| ⌘ K      | Open or close the command palette |
| /        | Open the command palette          |
| ?        | List the keyboard shortcuts       |
| ⌘ B      | Collapse or open the sidebar      |
| ⌘ ↵      | Save or submit a form             |
| Esc      | Close a panel or dialog           |

On Windows and Linux, use Ctrl in place of ⌘.

### Go to a page

Press G, then a letter within a second, to go straight to a page. Like / and ?, this doesn't work while you're typing in a field or while a dialog or menu is open.

| Keys     | Page           |
| -------- | -------------- |
| G then H | Home           |
| G then I | Inbox          |
| G then M | My tickets     |
| G then W | Overview       |
| G then P | Projects       |
| G then T | Tickets        |
| G then L | Calendar       |
| G then R | Timeline       |
| G then N | Knowledge base |
| G then U | Members        |
| G then C | Companies      |
| G then O | Contacts       |
| G then E | Services       |
| G then V | Invoices       |
| G then B | Payments       |
| G then K | Bank feeds     |
| G then F | Favorites      |
| G then Y | Activity       |
| G then A | Archive        |
| G then S | Settings       |

These work even for pages the team has hidden from the sidebar.

## Favorites

Star a project, ticket or company to keep it one click away. What you star is listed under **Favorites** in the sidebar, in the order you starred it; the section shows once you have starred something. **Unstar** beside an entry takes it off. **All favorites** beside the heading, or G then F, opens the Favorites page, which lists your starred projects, tickets and companies.

Favorites are yours alone. Starring also changes what you hear about:

- Starring a ticket makes you one of its watchers: you are told when someone comments on it or its status changes.
- Starring a company means you are told about its new tickets while nobody is assigned them.

See [Inbox and messages](inbox-and-messages.md).

## Archive

Tickets and projects you archive move to the Archive. Open it with **Archived** on the Tickets or Projects page, or press G then A. It has a tab for tickets and one for projects. **Restore** puts something back where it was. Deleting from the Archive is for good: a ticket goes with its subtasks, and a project with its tickets.

## Activity

Activity is a tab of the Overview: what the team did on tickets and projects, one line per change, grouped by day. Press G then Y to open it. Your own account's activity is in **Settings → Activity**; see [Signing in and your account](signing-in.md#activity).

## More than one team

You can belong to more than one team. Each account starts with its own team, and you join others by accepting an invitation to them. Each team has its own companies, tickets, settings, inbox and messages.

The team's name at the top of the sidebar opens a list of your teams under **Teams**. The one you're in has a tick; pick another to switch to it.

To join a team, open the link in the invitation email and choose **Join** with the team's name. If you don't have an account yet, choose **Create your account**, or **I already have an account** to sign in first. Use the address the invitation was sent to, so MomCRM can match you to it.

## Light and dark

MomCRM has a light and a dark theme. Pick one of three:

- **Light**
- **Dark**
- **System**, which follows your device's setting. This is the default.

Switch from the theme buttons in the account menu, from **Settings → Appearance**, or with Switch to dark mode or Switch to light mode in the command palette. The theme is kept in the browser you chose it in, so another device keeps its own.

![Home in the dark theme](../.github/screenshots/home-dark.webp)

**Settings → Appearance** also has an accent colour and a density, Comfortable or Compact. See [Signing in and your account](signing-in.md#appearance).
