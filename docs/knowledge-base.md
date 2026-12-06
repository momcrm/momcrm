# Knowledge base

Articles your team writes and relies on: the editor, categories, labels, reviews, versions, who may read each one, and sharing articles in the portal.

## The knowledge base

**Knowledge base** in the sidebar lists the articles you may read. Down the side are **All articles**, **Review due**, your categories and your labels; click one to show only its articles.

![The knowledge base](../.github/screenshots/knowledge-base.webp)

Above the list:

- **Search titles and text** finds articles by their title or body.
- Filters narrow the list by category, status (Drafts and published, Draft, Published or Archived), company, label, audience and review date.
- The sort menu orders it by Recently updated, Least recently updated, Title A to Z or Title Z to A.

Each article in the list shows its title, summary, company, category, version, labels, status, and Review due when its review date has passed. Its audience shows too, unless it is Internal. Archived articles show only when you filter by Archived. **Clear filters** clears them all.

## Writing an article

**New article** asks for a **Title**, **Who can read it**, **About a company** (or No, for the whole team) and a **Category**, then opens the editor.

The editor has the title, a **Summary** (a sentence saying what the article is for, shown on the list) and the body. Its toolbar has:

- Heading, Subheading and Small heading
- Bold, Italic, Underline, Strikethrough and Inline code
- Link
- Bulleted list, Numbered list, Quote, Code block and Divider
- Picture
- Table, with Add a row, Add a column, Delete the row and Delete the table
- Undo and Redo

Add a picture with Picture, or paste or drop it into the body. Pictures can be PNG, JPEG, GIF or WebP, up to 10 MB each.

Beside the body are:

- **Publishing**: the status, the version, the length in words and minutes to read, and the note for the next version.
- **Audience**: who can read it.
- **Details**: the company it is about, its category, its next review date and its labels.
- **More details**: your custom fields for articles, when your team has some.

**Save draft** keeps it as a draft and **Publish** publishes it. Once it is published, the buttons are **Unpublish** and **Save**. Press ⌘ S, or Ctrl S, to save. Changes not saved yet wait in a bar at the bottom.

## Who can read an article

Every article has an audience, set under **Who can read it**:

- **Companies**: everyone in the team, and company contacts in the portal.
- **Internal**: everyone in the team. New articles start here.
- **Confidential**: owners and admins.
- **Strictly confidential**: the owner only.

People only see the articles their role may read: in the list, in search, on a company's Articles tab and when attaching an article to a record. You can only give an article an audience you may read yourself.

Who may write, archive or delete articles is set by your team's access rules. A team starts with rules that let everyone create and edit articles, and leave archiving, restoring and deleting to owners and admins. See [team and access](team-and-access.md#access-rules).

## Categories

Categories are where articles are filed. They are kept in **Settings → Knowledge base**, which owners and admins can open.

- **Add category** asks for a **Name** and, under **Inside**, the category it sits in. Categories can sit inside each other, such as Networking › Routers.
- The pencil beside a category edits it.
- Deleting a category moves its articles and the categories inside it up a level.

Pick an article's category when writing it, or under Details in the editor.

## Labels

Labels are tags for finding articles. An article can have several, set under Details in the editor. They are your team's own list, shared with tickets, projects and assets, under **Settings → Workflow**. See [fields and objects](objects.md#editable-choices).

## Review dates

Give an article a **Next review** date, under Details in the editor, for when someone should check it is still right. Once that day has passed, the article shows **Due for review** and is listed under **Review due**.

**Mark reviewed** on the article says you checked it today and it is still right. It asks when to review it again, six months on unless you change it, and doesn't make a new version. Leave the date empty to stop it coming up for review. The article then shows when it was last reviewed.

## Versions and history

Until an article is first published, it is edited in place. Publishing it makes it version 1.0, with an optional **Note for the first version**.

From then on, each save that changes the title, summary, body or audience keeps the article as it was in its history and moves it to the next version, such as 1.1. Say what you changed under **What changed**. Tick **Major change** to go to the next major version, such as 2.0, instead. Publishing or unpublishing alone, labels, categories, review dates and custom fields don't make a version.

**History** on the article lists every published version, with who saved it, when and its note. Pick a version to see its **Changes**, word by word against the version before, or the **Article** as it was. **Bring back** restores that version's title, summary and body as the next version, so nothing in between is lost. The audience stays as it is now.

## Archiving and deleting

The ⋯ menu on an article has **Archive**, **Restore** and **Delete**, for people allowed to.

- An archived article is kept for reference and can't be edited until it is restored. It is left out of the list unless you filter by Archived, and can't be attached to records.
- Deleting an article removes it for good.

## Links to tickets, assets and services

Attach an article to the ticket, asset or service it helps with:

- On a ticket, in its **Articles** section.
- On an asset, in its sheet's **Articles** tab.
- On a service, on its **Linked** tab.

**Attach** opens a search of the articles you may read that aren't archived; pick one to attach it. × takes it off. Both need permission to change the ticket, asset or service.

An article's page lists the records it is attached to under **Attached to**.

Your own fields can link to articles too. A record link that points at articles lets any record pick one, and the article's page lists those records under Linked records. See [fields and objects](objects.md#record-links).

## Articles for a company

An article can be about one company, such as how its network is set up. Pick the company under **About a company**.

Such an article names the company on its page and in its breadcrumbs. It is listed on the company's **Articles** tab, which has its own search and **New article**, with the company filled in. Each row's ⋯ menu edits or deletes the article; deleting from there stays on the tab. See [companies and contacts](companies.md).

## Articles in the portal

Company contacts read articles in the portal's **Knowledge base**. An article shows there when:

- its audience is **Companies**
- it is published and not archived
- it is for the whole team, or about the contact's own company

Contacts can search those articles by title, and their pictures show in the portal. A team starts with an access rule that lets contacts see articles; change it to limit who may. See [customer portal](portal.md#knowledge-base).

## Custom fields on articles

Articles are an object in **Settings → Objects**, like tickets and companies. Add your own fields to them there. They are filled in under **More details** in the editor, shown in the article's Details, and aren't part of a version. See [fields and objects](objects.md#custom-fields).
