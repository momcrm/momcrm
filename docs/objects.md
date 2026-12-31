# Fields and objects

Add your own fields to tickets, companies and other records, make objects of your own, link records together, and edit the team's lists of choices.

## Settings → Objects

**Settings → Objects** shows every kind of record your team works with, in one table. Only owners and admins can open it.

The built-in objects are Tickets, Companies, Contacts, Projects, Assets, Locations, Services, Contracts, Invoices, Milestones, Articles, Leads and Deals. Objects you make yourself are listed beside them.

The table has these columns:

- **Name**: what several records are called.
- **App**: Standard for a built-in object, Custom for one of your own.
- **Fields**: how many fields each record has, built in and your own.
- **Records**: how many records of that kind the team has.

Search the table with "Search for an object...", click a column header to sort by it, and use the filter button to show or hide archived objects. Click an object to open its page. Your own objects also have a ⋮ menu: Fields, Edit, Move up in the sidebar, Move down in the sidebar and Archive.

### An object's page

An object's page has two tabs.

- **Fields** has two tables. **Links** lists the links between this object and others, in both directions. **Fields** lists the fields on every record of this kind. Each table can be searched, sorted by Name, App or type, and filtered to show or hide archived fields. Add link and Add field are under their tables.
- **Settings** has the object's icon, colour, names and description. A built-in object's settings are shown but can't be changed. One of your own can be changed here and archived under Danger zone.

Built-in fields, such as a ticket's Status or a company's Tax ID, are fixed: they can't be renamed, moved or removed. Your own fields come after them. Click one of your own fields to edit it, or use its ⋮ menu to edit it, move it up or down, or archive it. The order in the table is the order records show the fields in.

## Custom fields

You can add fields of your own to any object, built in or yours. Open the object in **Settings → Objects** and click Add field. The New field dialog first asks what kind of field to add:

- **Text**: a line of text.
- **Number**: a figure, to count or add up.
- **Date**: a day on the calendar.
- **Checkbox**: yes or no.
- **Select**: one option from a list.
- **Multi-select**: several options from a list.
- **Record link**: a record of another object, with a field at both ends. See [record links](#record-links).

Then give the field a name and, if you like, a hint. The hint is shown under the field to say what belongs in it. A preview shows the field as it will look on a record.

For a select or multi-select, list its options under Options. Each option has a name and a colour, and can be moved up or down or removed. Add option adds another.

Click Add field to save it. The field shows on every record of that kind, where the record's other details are edited. On the companies, contacts and tickets lists, custom fields can be added as columns.

### Editing a field

Click a field of your own to open Edit field. You can change its name, its hint and a select's options. Renaming a field or an option keeps the values records already have. A field's kind can't be changed once it is added.

## Your own objects

An object of your own is a kind of record MomCRM doesn't have, such as vehicles, licences or software. Each gets its own list in the sidebar, under Objects.

To add one, click Add object under the table in **Settings → Objects**. Owners and admins also have a + beside Objects in the sidebar, which opens that page. Fill in:

- **One is called**: the name of one record, such as Vehicle.
- **Several are called**: the name of several, such as Vehicles.
- **Description**: optional. Shown above the object's list.
- **Colour** and **Icon**: how it looks in the sidebar.

Then add its fields from the object's page. Every record of your own object has a name, so a new object starts with one field.

Renaming an object keeps its records and fields. To change where it sits in the sidebar, use Move up in the sidebar or Move down in the sidebar in its ⋮ menu.

![A custom object's list of records](../.github/screenshots/custom-object.webp)

### Working with records

The object's list shows its records with a number, the name, a column for each field and when each was last updated. You can:

- Search by name.
- Filter by a checkbox, select, multi-select or record link field.
- Sort by name, number, updated, or a text, number, date, checkbox or select field.
- Hide and show columns with Columns. This is remembered per browser.

Click Add (followed by the object's name, such as Add vehicle) to add a record. Only the name is needed; the rest can be filled in later.

A record's page shows its name and fields, which you can change in place, when it was added and updated, its linked records, files, and a conversation with comments and its activity. You can `@mention` a teammate in a comment. Who may see, add, change or delete records of your own objects is set by access rules for Custom object records. See [team and access](team-and-access.md).

## Record links

A record link connects the records of two objects, such as a ticket and a vehicle. A link has two ends, and each end is a field with its own name and icon: one on the object whose records hold the linked record, and one on the object linked to, which lists the records that link back.

For example, a link from Tickets to Vehicles can be called Vehicle on a ticket and Repairs on a vehicle. A ticket then picks one vehicle, and a vehicle lists its repairs.

Built-in links, such as a ticket's Company or Project, are listed in the Links table too, marked Standard.

### Adding a link

On an object's page, click Add link, or pick Record link in the New field dialog. The preview shows both objects with the field at each end and says the link in a sentence. Then choose:

- **Relation type**: Belongs to, where each record here holds one record of the other object, or Has many, where each record here lists many records of the other object.
- **Links to**: the object at the other end. Team members can be picked for a Belongs to link; such a field has no other end.
- **Field on** each object: the name and icon of each end. The other end starts named after this object.

Click Add link to save it. A link can be edited, archived and deleted from either object's page. Renaming either end keeps the records already linked. Its relation type and what it links to can't be changed afterwards.

### Several destinations

A Belongs to link can point at more than one kind of record. Under Links to, tick more than one object. A ticket's "About" field could then hold a company, a contact or one of your own records. Each kind gets its own field at its end, which starts with the same name and can be renamed on its own. The picker on a record searches every kind and says which each result is.

### Linked records on a record

Records that link to a record are listed in its Linked records panel, under what that end of the link is called. The panel lists every link that points at that kind of record, also when nothing is linked yet.

- The + on a link links a record from this end.
- The × beside a linked record unlinks it.

Both change the record at the other end, so you need permission to change that record.

### Many-to-many links

A many-to-many link goes through an object of your own that sits in between, called a junction object. Say an Assignment object has two Belongs to links: one to Companies and one to a Drivers object. Each company can then have many drivers, and each driver many companies.

To set it up:

1. Open Companies in **Settings → Objects**.
2. In Links, click the link that comes from Assignments.
3. Tick "Assignments is a junction object".
4. Under Target link on Assignments, pick the link to Drivers.
5. Save.

A company then lists its drivers in place of its assignments. Linking a driver from the company adds the assignment in between, and unlinking deletes it, so you need permission to add and delete assignments.

## The data model diagram

Click Visualise under Visualise data model in **Settings → Objects**, or the button on the picture at the top of the page. The diagram has a card for each object, built in or your own, with how many records it has, the fields that link to another object, and a line to that object.

Drag to move around and scroll to zoom. The buttons in the corner zoom in, zoom out and fit the whole diagram in view.

## Archiving, restoring and deleting

Your own objects, fields and links are archived first and can only be deleted once archived. Built-in objects and fields can't be archived or deleted.

- **Archiving an object** takes it out of the sidebar. Its records are kept until the object is deleted. It stays in the table, greyed, with Edit, Restore and Delete in its ⋮ menu.
- **Deleting an object** removes it with all its records, for good. A link that pointed only at it goes too; a link that can also point at other kinds of record stays, without this one.
- **Archiving a field** hides it from records. The values records hold for it are kept, and Restore brings them back.
- **Deleting a field** removes it and every value records hold for it, for good. Deleting a link removes it from both objects, with what their records hold for it.

Deleting can't be undone.

## Editable choices

Some lists of choices belong to your team and are edited in **Settings → Workflow**, which only owners and admins can open. Besides the ticket lists, which are covered in [tickets](tickets.md), these are:

- **Labels**: tags for sorting and finding tickets, projects, assets and articles. Each record can have several.
- **Company types**: what kind of company each one is, for sorting and filtering the companies list. A company can have none. New teams start with Business and Residential. See [companies and contacts](companies.md).
- **Contact roles**: what a company's contact looks after. Portal access rules can give each role its own access; see [customer portal](portal.md) and [team and access](team-and-access.md). New teams start with Admin, Billing and Technical.
- **Lead statuses**, **deal statuses**, **lead sources** and **lost reasons**: where a sale is, where it came from and why it was lost. See [leads and deals](leads-and-deals.md#statuses-sources-and-lost-reasons).
- **Leave types**: the kinds of time off people can ask for. New teams start with Annual leave (the default), Sick leave, Personal leave and Unpaid leave. See [attendance](attendance.md).

Open a list to edit it. Changes apply straight away.

- Type a name in the last row and press Enter to add a choice.
- Click a choice's name to rename it. Enter saves and Escape cancels.
- Click the coloured dot beside it to change its colour, and use the arrows to move it up or down.
- Its menu has Archive, and Make default for leave types, or Delete for labels, company types and contact roles.

An archived choice isn't offered any more, but anything that uses it keeps it until you change it. When you archive a choice that is in use, you can move its records to another choice instead. Archived choices are listed under Archived, where they can be restored or deleted.

Leave types always keep a default: the default and the last leave type can't be archived, and an archived leave type can only be deleted once nothing uses it. Deleting a label, company type or contact role takes it off the records that have it.
