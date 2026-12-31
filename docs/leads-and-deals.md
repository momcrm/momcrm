# Leads and deals

People who might buy from you and the sales you are working towards: the lists and boards, tasks and notes, turning a lead into a deal, and a web form that brings leads in.

## How it fits together

- A **lead** is a person or organisation who might buy. It isn't one of your companies or contacts yet.
- A **deal** is a sale you are working towards, with an amount and a day you expect to close it. It can be with one of your companies and contacts.
- **Convert to deal** turns a lead into a deal, and can make its company and contact for you.

**Leads** and **Deals** are in the CRM section of the sidebar. Everyone in the team can see them. Who may add, change and delete them is set by your [access rules](team-and-access.md#access-rules).

## The Leads list

The list is the same kind of table as the [Companies list](companies.md#the-companies-list), with the same search, sort, columns, footer figures and cells you change in place.

- **Search** finds leads by name, email or organisation.
- **Filter** narrows the list by Status, Source, Owner, Converted, Marketing emails, Email score or one of your custom fields that has fixed choices or is a checkbox.
- The columns are Name, Status, Organisation, Email, Mobile, Phone, Job title, Source, Owner, Website, Employees, Annual revenue, Industry, Marketing emails, Email score, Created, Updated and your custom fields.

Leads that became a deal are hidden. Set the **Converted** filter to **Converted too** to include them, or **Converted only** to see just those.

**Options** also has **Save as segment**, which keeps the search and filters as an audience for marketing emails. See [Marketing emails](marketing-emails.md#segments).

### The board

Pick **Board** in the view menu at the start of the bar for a column per lead status. Drag a card to another column to change its status, or within a column to change its order. A column's **+** adds a lead in that status; lost columns have none. A card shows how many open tasks its lead has.

### Adding a lead

Click **Add lead**. The **New lead** dialog asks for First name, Last name, Email, Mobile, Organisation, Job title, Website, Employees, Status, Source and Owner. A lead needs a first name or an organisation.

Leads can also come in by themselves, from [the lead form](#the-lead-form).

## A lead's page

The card at the top has the lead's name, job title and organisation, with links to email them, call them or open their website. Under it are the statuses as a row of steps: click one to move the lead there. **Owner** and **Source** can be changed along the bottom.

The panel beside it holds the rest: the **Person**, their **Organisation**, and your own fields under **More**. Click a value to change it. It saves when you press Enter or click away, and Escape puts it back.

- **Marketing** says whether they get your marketing emails. See [who gets marketing emails](marketing-emails.md#who-gets-them).
- **Email score** says how they have taken to them. See [email score](marketing-emails.md#email-score).

Below the card are linked records, [tasks](#tasks), [notes](#notes), files, and a conversation with comments and the lead's activity. Type @ and a name in a comment to mention a teammate. Comments are only seen by your team.

When someone else makes you a lead's owner, you are told in your [inbox](inbox-and-messages.md).

**Delete lead**, in the ⋯ menu, deletes the lead with its comments, notes and files. It can't be undone.

### Losing a lead

Moving a lead to a lost status, on its page, in the list or on the board, asks why. Pick a **Reason** and add notes if you like; the reason Other needs them. Cancelling leaves the lead where it was. The reason shows on the lead's page and in its activity.

## Converting a lead

**Convert to deal** on a lead's page opens a dialog with three parts:

- **Company**: made from the lead, one of yours, or none. If you already have a company with the lead's organisation name, it is picked to start with.
- **Contact**: made from the lead, one of yours, or none. If you already have a contact with the lead's email address, it is picked to start with. A new contact needs a company, and a lead with a first name.
- **Deal**: its Name, Amount, Currency, Expected close and Status. Without a name it is named after the company, or else the lead.

Click **Convert** and the deal opens. It has the lead's owner and source, and the values of custom fields that leads and deals both have, matched by name and kind.

The lead moves to your first qualified status and links to the deal, and the deal links back. The lead's comments, files and activity stay on the lead. A lost lead can't be converted; move it to another status first.

You need to be allowed to change the lead and add deals, and to add companies or contacts to make new ones.

## The Deals list

The Deals list works as the Leads list does.

- **Search** finds deals by name, company or contact.
- **Filter** narrows it by Status, Company, Source, Owner or one of your custom fields that has fixed choices or is a checkbox.
- The columns are Name, Status, Company, Contact, Amount, Probability, Weighted amount, Currency, Expected close, Closed, Source, Owner, Created, Updated and your custom fields.

**Weighted amount** is the amount times the probability: a deal of $10,000 at 25% counts for $2,500. The footer adds up both amounts until you pick other figures.

**Board** has a column per deal status, with each column's total.

A company's **Deals** tab shows that company's deals the same way, and **Add deal** there starts one for it. A contact's sheet lists the deals they are the contact for.

### Adding a deal

Click **Add deal**. The **New deal** dialog asks for a Name, Company, Contact, Amount, Currency, Expected close, Status, Source and Owner. A deal is in its company's currency unless you pick another.

## A deal's page

The card at the top links to the deal's company and the lead it came from, and shows its statuses as a row of steps, and its Amount, Probability, Weighted amount and Expected close. The panel beside it is where you change them, along with the company, contact, source, owner and your own fields.

Moving a deal to another status:

- sets its probability to that status's, if it has one. You can change it on the deal afterwards.
- records the day it **Closed** when the status is won or lost, and clears it if the deal is opened again.
- asks why when the status is lost, as for a lead.

Below are the same linked records, tasks, notes, files and conversation as on a lead. When someone else makes you a deal's owner, you are told in your inbox.

## Tasks

**Tasks** on a lead's or deal's page lists what is to be done, soonest due first. Closed tasks are folded away under the open ones.

- **Add task** asks for a Title, Description, Status, Priority, Due day and who it is **For**. A new task is for you unless you pick someone else.
- **Follow up** adds a task to follow up tomorrow, for you.
- Tick a task to mark it done, or click its title to change or delete it.

A task's status is Backlog, To do, In progress, Done or Canceled, and its priority Low, Medium or High. Someone given a task by someone else is told in their inbox.

These tasks belong to the lead or deal. They aren't [tickets](tickets.md), and don't show under My tickets.

## Notes

**Notes** keeps what was said or learned, newest first, each with who wrote it and when. **Add note** opens the editor that articles use, with an optional title. Anyone who may change the lead or deal can add, change or delete its notes.

## The lead form

A public page anyone with its address can fill in to become one of your leads, without signing in. Owners and admins set it up in **Settings → Lead form**:

1. Tick **Take enquiries through the form**.
2. Under **What it asks for**, set each of First name, Last name, Email, Phone, Organisation, Website and Message to **Not asked**, **Optional** or **Required**. Every lead needs a name, so ask for a first name or an organisation.
3. Under **Give its leads to**, pick who owns them.
4. Write a **Thank-you message**, or leave it blank for the usual one.
5. Click **Save**. The form's address then shows under **Address**.

Each enquiry becomes a lead with the Web form source, and the message is its first comment. The owner is told in their inbox, or your owners and admins if you picked nobody.

While the form is off, its address shows "not found" and nothing sent to it is kept.

### On your own website

Link to the form's address, or copy the HTML under **On your website** into a page of your own and style it as you like. Copy it again after you change what the form asks for.

A developer can send the same fields as JSON to the address instead, with `Accept: application/json`. The answer is the thank-you message, or what was wrong.

### Spam

The HTML has a hidden field that people never see. An enquiry that fills it in is taken to be from a bot and isn't kept, so leave that field in place. The form also takes at most 5 enquiries a minute from one address on the internet, and 300 an hour in all.

If spam still arrives, click **New address**. The old address stops working at once, so update your website with the new one.

## Statuses, sources and lost reasons

Owners and admins edit these lists in **Settings → Workflow**, as described in [editable choices](objects.md#editable-choices).

- **Lead statuses** are in three groups: Open, Qualified and Lost. New teams start with New, Contacted and Nurture (open), Qualified, and Unqualified and Junk (lost).
- **Deal statuses** are Open, Won or Lost, each with a probability. New teams start with Qualification (10%), Demo (25%), Proposal (50%), Negotiation (70%), Ready to close (90%), Won (100%) and Lost (0%).
- **Lead sources** are shared by leads and deals. New teams start with Website, Web form, Referral, Existing customer, Cold call, Email, Advertisement and Event. If you rename or archive Web form, leads from the lead form have no source.
- **Lost reasons** are shared too. New teams start with Pricing, Competition, Budget, Missing features, No decision maker, Unresponsive, Poor fit and Other.
