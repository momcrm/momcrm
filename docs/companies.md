# Companies and contacts

The businesses you work for: the Companies and Contacts lists, a company's page and tabs, locations, assets, secrets, contracts, files and importing from CSV.

## The Companies list

**Companies** in the sidebar lists every company in your team. It is a spreadsheet-style table: ruled rows under one bar with **Search**, **Filter**, **Sort** and **Options**, and **Add company** at the end.

![The Companies list](../.github/screenshots/customers.webp)

### Search, filter and sort

- **Search** finds companies by name, prefix or email.
- **Filter** narrows the list by Type, Billing, Status or one of your custom fields that has fixed choices or is a checkbox. Type is offered once your team has company types.
- **Sort** orders the list by any column that can be sorted, ascending or descending. Companies can be sorted by name, number, prefix, email, status, billing, contacts, services, created, updated or a custom field.

Each filter and sort in use shows as a chip under the bar. Click a chip to change it, its × to remove it, **Add filter** for another, and **Reset** to clear the search, filters and sort.

### Columns

Until you pick your own, the list shows Name, Prefix, Type, Billing, Services, Balance due, Credit, Status and Updated.

- Click a column's header for a menu that filters or sorts by it (where it can), and has **Move left**, **Move right** and **Hide**.
- Drag a column's edge to resize it.
- Use the **+** after the last column to add a hidden one, such as Number, Contacts, Email, Phone, Website, Tax ID, Created or one of your custom fields. Type in its search box to find one.
- **Options → Fields** lists the shown columns. Drag them to reorder, pick one to hide it, and open **Hidden fields** to show one again.

The Name column is always first and can't be hidden. It stays in view as you scroll sideways. Your columns, their order and their widths are remembered per browser.

**Options** also has **Import companies**, and **Customize fields** for owners and admins, which opens **Settings → Objects → Companies**. See [fields and objects](objects.md).

### Footer figures

The list ends in a footer where each column can show a figure. Click the foot of a column and pick from its **Calculate** menu:

- **Count**: Count all, Count empty, Count not empty, Count unique values, and Count true or Count false for checkboxes.
- **Percent**: Percent empty or Percent not empty.
- **Date**: Earliest date or Latest date, for dates.
- **More options**: Min, Max, Average and Sum, for numbers.

A figure covers every company that the search and filters match, not just the page shown, and reads like "Empty of Website 40%". The Name column shows Count all until you pick otherwise. Your figures are remembered per browser.

### Editing cells in place

If you may update a company, click one of its cells to change it: the name, prefix, type, billing, status, email, phone, website, tax ID or a custom field. Enter or clicking away saves, Escape cancels and Tab moves to the next cell.

The name's cell has a pencil to rename the company and a ↗ button to open it. Where a cell can't be edited, clicking the name opens the company.

### Changing several at once

Tick the box at the start of each row, or the box in the header for every row on the page. A bar appears at the bottom with **Type**, **Billing** and **Status**: pick a value to set it on every company you ticked.

### Adding a company

Use **Add company**, or the **Add new** row under the last company. The **New company** dialog asks for:

- **Name**, and a **Prefix**: a short code to file them under, up to 8 letters, which search also finds.
- **Type**: one of your team's company types, or none.
- **Billing**: Automatic, Manual or Excluded, and the **Currency** they are billed in. See [services and billing](billing.md).
- **Email**, **Phone**, **Website** and **Tax ID**.
- **Status**: Active or Inactive.
- Your team's custom fields for companies, and **Notes**.

Each company gets a number, shown as #12 on its page. Company types are your team's own list: owners and admins add, rename, archive and delete them under **Settings → Workflow**. New teams start with Business and Residential. See [fields and objects](objects.md#editable-choices).

## A company's page

Opening a company shows its prefix, name, number, type, billing and, when set, an Inactive or Sample badge. Down the side are its tabs, each with a count:

Dashboard, Tickets, Projects, Contacts, Locations, Assets, Services, Deals, Contracts, Files, Secrets, Articles, Invoices, Billing, Payments, Statement and Settings.

![A company's dashboard](../.github/screenshots/customer.webp)

### Dashboard

- What they owe: Balance, Current, Overdue (in red when it isn't zero) and Credit, with **Record payment** above.
- **Open tickets**.
- **Draft invoices**: invoices waiting to be sent.
- **Ending soon**: active services and contracts that end in the next 30 days.
- **Details**: email, phone, website, tax ID and notes.
- Linked records, when other records link to the company. See [fields and objects](objects.md#record-links).
- A row of counts that open the tabs.

### Other tabs

- **Tickets**: the company's tickets, with **Open ticket**. See [tickets](tickets.md).
- **Projects**: projects for the company and how far along each is. See [projects and planning](projects.md).
- **Services**: what they get from you, as a table of rate, quantity, rental, status, auto-renew, next invoice, location and last update. See [services and billing](billing.md).
- **Deals**: the sales you are working towards with them, as a table or a board. See [leads and deals](leads-and-deals.md#the-deals-list).
- **Articles**: knowledge base articles about this company. See [knowledge base](knowledge-base.md#articles-for-a-company).
- **Invoices**, **Billing**, **Payments** and **Statement**: what you bill them, what they paid and their account over a period. See [services and billing](billing.md).

Contacts, locations, assets, contracts, files and secrets are described below.

### Settings

The Settings tab holds how the company is named, billed and reached:

- **Identity**: Name, Prefix and Type. For those who may open **Settings → Workflow**, **Edit types** beside Type opens the list of company types there.
- **Status and billing**: Status (inactive companies stay on record, marked as inactive), Billing, Days to pay (blank uses your team's default) and Currency, which is fixed once they have been invoiced.
- **Contact details**: Email, Phone, Website and Tax ID. The tax ID has a label of its own, such as ABN or VAT.
- **Main contact and location**: who to call first, and their head office or main site.
- **Custom fields** your team has added to companies, and **Notes**.

Changes wait in a bar at the bottom until you save or reset them.

People who may delete the company see **Delete company** under Danger zone. Its contacts, locations, assets, services, contracts, files, secrets, tickets and invoices are deleted with it, and it can't be undone. By default only owners and admins may delete. See [team and access](team-and-access.md#access-rules).

## Contacts

Contacts are the people you deal with at a company. Every contact belongs to one company.

### A company's Contacts tab

The tab lists the company's contacts with their position, email and phone. The main contact is listed first, marked Primary. **Add contact** opens the **New contact** dialog:

- **First name**, **Last name**, **Email**, **Position**, **Work phone** and **Mobile**.
- **Contact role**: one of your team's contact roles, used by the portal's access rules. The list is under **Settings → Workflow**.
- Your team's custom fields for contacts.
- **Primary contact for this company**. A company has one primary contact; making another one primary takes it off the last. This is the same as the main contact in the company's Settings.
- **Gets invoices by email**.
- **Can sign in to the company portal**. See [customer portal](portal.md).

Click a contact to open it in a resizable sheet beside the list, with two tabs:

- **Overview**: the company, position, email and phones with copy buttons, contact role, Primary contact and Gets invoices badges, whether they get your [marketing emails](marketing-emails.md#who-gets-them) and their email score, custom fields, when they were added and changed, the deals they are the contact for, the records that link to them, and the **Company portal** section.
- **Settings**: the same fields as above, and deleting the contact.

The Company portal section says whether they can sign in and when they were last there. It has **Invite to portal** (or **Invite again**), and **View as contact** for owners and admins when the contact has portal access. See [customer portal](portal.md#how-contacts-get-access).

### The Contacts list

**Contacts** in the sidebar lists the contacts of every company, in the same spreadsheet-style table as the Companies list, with the same bar, column menus, resizing, hidden columns and footer figures.

- Its columns are Name, Email, Company, Position, Work phone, Mobile, Primary contact, Gets invoices, Portal role, Portal access, Last in portal, Marketing emails, Email score, Created, Updated and your custom fields.
- **Search** finds contacts by name, email or company.
- **Filter** narrows it by portal role, primary contact, portal access, marketing emails, email score or a custom field.
- It can be sorted by most columns, including the company's name.
- **Options → Save as segment** keeps the search and filters as an audience for marketing emails. See [segments](marketing-emails.md#segments).

If you may update a contact, click a cell to change it: the first and last name side by side, email, company, position, phones, primary contact, gets invoices, portal role, portal access and custom fields. The name's cell has a pencil to rename the contact and a ↗ button that opens it in a sheet over the list.

## Locations

A company's offices and sites, so tickets and assets know where they belong. **Add location** asks for a **Name** (such as Head office or Warehouse), **Street address**, **Street address line 2**, **Suburb**, **State**, **Postcode**, **Country**, your custom fields for locations, and **Main location for this company**. The main location is marked Main.

A location opens in a sheet with three tabs:

- **Overview**: the address, with a button to copy it, the number of assets there, custom fields and linked records.
- **Assets**: the assets at this location.
- **Settings**: editing and deleting it.

## Assets

The devices and equipment you look after. **Add asset** asks for a **Name**, **Serial number**, **Location** (or no particular location), **Description**, labels and your custom fields for assets. New assets are Active; when editing, you can mark one Retired. The list shows each asset's serial number, location, labels and a Retired badge.

An asset opens in a sheet with these tabs:

- **Overview**: its labels, description, company, status, serial number (with a copy button), location, custom fields, linked records and when it was added and changed.
- **Secrets**: the logins and keys saved for it. **Open secrets** or **Add a secret** opens the company's Secrets tab filtered to this asset.
- **Articles**: knowledge base articles attached to it. **Attach** adds one, and × takes one off. See [knowledge base](knowledge-base.md#links-to-tickets-assets-and-services).
- **Logs**: its change history.
- **Settings**: editing and deleting it.

Labels are your team's own list, shared with tickets, projects and articles, under **Settings → Workflow**.

## Secrets

The Secrets tab keeps a company's logins, keys and codes, such as admin logins, Wi-Fi keys and recovery codes.

### How secrets are kept

A secret has a **Title**, a **Description**, an **Asset** (or the whole company) and one or more keys with values, such as username and password. A new secret starts with those two keys; **Add value** adds another, up to 50.

- The values are stored encrypted. The list, search and audit trail only ever see the title, description and asset.
- Values stay hidden until someone reveals them. They [confirm it's them](signing-in.md#confirming-its-you) first, unless they did in the last ten minutes, or [the time your team chose](team-and-access.md#how-long-secrets-can-be-revealed). Each person can reveal 10 a minute and 60 an hour. Each reveal is recorded in the audit trail, with who and when. See [team and access](team-and-access.md#activity-and-audit-trail).
- Revealing is an access rule action of its own. A team starts with a rule that lets everyone reveal secrets; change it in **Settings → Access rules** to limit who may. See [team and access](team-and-access.md#access-rules).

On your own server, values are encrypted with the app key, `APP_KEY`. Keep it, and keep it the same on every server, or saved secrets can't be read.

### Using a secret

Click a secret to open it. Its values show as dots until you click **Reveal**. Each value then has a copy button, and **Hide** masks them again. **Edit** and **Delete** are there for people allowed to.

When you edit a secret, its values stay as they are unless you click **Reveal to change**. Renaming a secret or moving it to another asset doesn't need them.

### One-time codes

Name a key "totp" (or "otp", "2fa" or "mfa") and put a login's two-factor setup key in it, the base32 code you get when setting up an authenticator app. Once revealed, that value has **Copy code**, which copies the current six-digit one-time code. The code is worked out in your browser.

### Tying a secret to an asset

Pick an asset under **Asset** to save a secret for it, such as a firewall's admin login. The list shows the asset beside the secret, the **Any asset** menu above the list filters by asset, and the asset's own sheet lists its secrets. **Search secrets** finds secrets by title or description.

## Contracts

The Contracts tab records your agreements with a company and their signed copies. **New contract** asks for:

- **Title**.
- **Type**: Master services agreement, Non-disclosure agreement, Service level agreement or Services agreement.
- **Status**: Draft, Awaiting signature, Active, Expired or Cancelled.
- **Signed**, **Starts** and **Ends** dates, a **Purchase order**, a **Description**, your custom fields for contracts and **Notes**.
- **Attach the signed copy or other documents**, to add files while adding it. If a file can't be stored, the contract isn't added either.

The status is set by hand: a contract past its end date isn't marked Expired for you. An active contract that ends in the next 30 days shows **Ends soon**, and appears under Ending soon on the dashboard.

The tab is a table of title, type, status, start and end, and can be filtered by status and type. A contract opens in a sheet beside it:

- **Overview**: its status, term and details.
- **Documents**: the signed copies and other documents.
- **Settings**: editing and deleting it. Deleting a contract deletes its documents too, and asks first.

Each row's ⋯ menu goes straight to **Documents** or **Settings**, or **Delete…**.

## Files

The Files tab holds documents, photos and diagrams for the company, sorted into folders.

- **Upload** adds files, or drop them on the page. Each file can be up to 20 MB, and up to ten go at once.
- **New folder** adds a folder in the one you're in. Folders can sit inside each other.
- Drag a file onto a folder to move it, or use **Move to** in its ⋯ menu. A file's menu also has **Download**, **Edit description** and **Delete**.
- A folder's menu has **Rename**, **Move to** and **Delete folder**. Deleting a folder deletes the folders inside it, and their files move to the top level.

## Importing companies and contacts

**Import companies**, in the Companies list's Options menu (or **Import** when there are no companies yet), takes a CSV from a spreadsheet or an old CRM. Only people whose [access rules](team-and-access.md#access-rules) let them import companies see it.

- Columns are matched by their heading. A name column is needed, headed Name, Company, Customer, Client, Business, Organisation or Account, for example.
- For a company, it reads Email, Phone, Website, the tax ID, Status (Active or Inactive), Currency (a code such as AUD), Days to pay (30, Net 30 and 30 days all mean 30) and Notes. A website without https://, such as acme.com, gets it. A tax ID column headed ABN, VAT, GST No, NZBN, UEN, TIN or EIN gives the tax ID that label; a column headed Tax ID label sets it per row.
- An address, from columns such as Address, Address 2, City or Suburb, State, Postcode and Country, becomes the company's main location, named Main office.
- For a contact, it reads Contact name (or First name and Last name), Contact email, Mobile, Work phone, Position (or Job title) and Gets invoices (yes or no).
- Your own fields for companies and contacts are read from a column headed with the field's name; for a contact's field, "Contact" and its name also works. A select takes the option's name, a multi-select several names separated by commas, a checkbox yes or no, and a date is written as 2026-12-31. Fields that link to other records aren't imported.
- When a column's heading matches nothing, or there is no column for the company name, nothing is saved yet. The import shows the file's first rows and asks what each column holds, with **Don't import** for the ones to leave out. It asks too when a file has contacts' names and a plain Email column, which is most likely the contacts' email.
- Rows with the same company name become one company, with one contact per row. The first contact of each company becomes its primary contact.
- A company you already have, by name in any letter case, isn't changed or duplicated: the file's contacts are added to it, except those it already has by email (or, without an email, by name). The first one added becomes its primary contact only if it has none.
- Up to 1,000 rows and 100 columns at a time, in a file of up to 1 MB.

The import is all or nothing. If any row is wrong, such as an email that isn't valid, a status other than Active or Inactive, or a select option that doesn't exist, it lists the rows and saves nothing. Importing contacts also needs the right to add contacts.
