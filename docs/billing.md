# Services and billing

Your price list, the services companies get, one-off charges, and how they become invoices, payments and statements.

## How it fits together

- **Rates** are your price list for things billed again and again, such as a support plan. Each rate has a price in every currency you bill in.
- **Products** are things you sell once, such as a laptop or a call-out.
- A **service** is what one company gets from you, priced from a rate. Services are billed by the period.
- A **one-off charge** is a single line for a company, often from a product or from time on a ticket. It waits until the company's next invoice.
- **Invoices** are drafted from services and charges, by hand or by the monthly run. You send them, or the monthly run emails them for companies billed Automatic.
- **Payments** are recorded against invoices. Money that isn't applied to an invoice is kept as the company's credit.

Billing details, rates, products and bank feeds are set up in the Billing part of **Settings**. Only team owners and admins see those pages. Who may work with invoices, payments and one-off charges is set by your access rules; see [team and access](team-and-access.md).

## Billing details

**Settings → Billing details** says who your invoices are from. These show at the top of every invoice and its PDF. The PDF also has [your team's logo](team-and-access.md#your-teams-logo), if there is one.

- **Business name**: your registered or trading name. Leave it blank to use your team name.
- **Tax ID**: what it is called (for example ABN, VAT or GST No.) and the number. With a tax ID, invoices that charge tax are headed "Tax invoice", or "VAT invoice" when the label starts with VAT. Otherwise they are headed "Invoice".
- **Email**, **Phone** and **Address**. The address is also the postal address on your [marketing emails](marketing-emails.md#before-you-send), which aren't sent without one.
- **How to pay**: bank details or a payment link. Shown on invoices that are still to be paid.
- **BPAY biller code**: if companies can pay you by BPAY. Invoices then show the code with the company's reference number, and BPAY payments match to them when you import them. See [bank feeds](bank-feeds.md).
- **Days to pay**: how long after an invoice is issued it is due. It starts at 14. A company can have its own.
- **Invoice number prefix**: what invoice numbers start with, such as `INV-`. Leave it blank for plain numbers. It can be up to 12 characters of letters, numbers and `- / _ . #`.

## A company's billing settings

Each company has a **Status and billing** section in its **Settings** tab:

- **Billing**: Automatic, Manual or Excluded. Automatic and Manual companies are both billed, by hand and by the monthly run. The monthly run emails an Automatic company's invoice without review, and leaves a Manual company's as a draft for someone to check and send. Excluded companies are left out of billing. See [The monthly run](#the-monthly-run).
- **Days to pay**: leave it blank to use your team's days to pay.
- **Currency**: what their services are priced and invoiced in. It can't change once they have been invoiced.

MomCRM bills in AUD, CAD, EUR, GBP, HKD, NZD, PHP, SGD and USD. A company is billed in one currency, and everything on its invoices is in that currency.

## Rates

**Settings → Rates** is your price list. Each service is priced from a rate in its company's currency, so changing a rate changes what its services are billed from their next invoice.

Click **Add rate** and fill in:

- **Name**, such as "Managed IT support, per seat".
- **Under**: another rate to group it under, or "Nothing, at the top". A rate with rates under it can still be sold. The plus button on a rate adds one under it.
- **Description**.
- A price in each currency you bill in, and if you like, what it costs you. Prices are per month.
- **Billed**: Monthly, Every 3 months, Every 6 months, Yearly, Every 24 months or Every 36 months. A service can bill differently from its rate.
- **Charge part of the first month**: a service that starts part-way through a month pays only for the days left. Turn it off for things sold whole, such as domain names.

A rate keeps a price in each currency that companies on it are billed in. To add a service, its rate needs a price in the company's currency.

Archive a rate when you no longer offer it. It isn't offered for new services, but services already on it keep it and are still billed. Archived rates are listed below the others and can be restored.

## Products

**Settings → Products** lists things you sell once, such as hardware or a call-out. Click **Add product** and give it a name, a description and a price in each currency.

Charging a product to a company makes a one-off charge that goes on its next invoice. Products also price billable time on tickets. Archive a product to stop offering it for new charges; you can restore it.

## Services

A service is what a company gets from you, priced from one of your rates. The **Services** page in the sidebar lists every company's services, with their rate, quantity, rental, status, auto-renew and next invoice. Search by name, short name or company, and filter by status, rate, company or auto-renew.

![The Services page](../.github/screenshots/services.webp)

### Adding a service

Services are added from their company. Open the company, go to its **Services** tab and click **Add service**.

- **Name**: what the company gets from you, for example Managed IT support.
- **Short name**: unique to the company, such as a domain. Left blank, it's made from the name.
- **Rate**: priced in the company's currency. Only rates with a price in that currency can be picked.
- **Status**: Active or Inactive. Only active services are billed.
- **Quantity**: how many. The service's price is the quantity times the rate's price.
- **Billed**: "As the rate", or a period of its own.
- **Billing starts**: the first day it's billed for.
- **Expires**: optional, such as a domain's expiry date. Unless the service renews by itself, it is turned off after this day and isn't billed for periods starting later.
- **Location** and **Contact**.
- **Renews by itself**: for things that renew with a supplier, such as a domain name. When it expires, its expiry date moves on by its billing period and billing carries on.
- **Note**.

### How a service is billed

A service is billed by the period, from its billing start. A period runs to the end of the month it closes in, so every period after the first starts on the 1st.

When the service starts part-way through a month and its rate charges part of the first month, the first period costs only the days left in that month. For example, a monthly service starting on 19 November pays for 19 to 30 November, then for December, and so on. A quarterly one starting on the same day pays for 19 November to 31 January: the rest of November and two whole months. When the rate doesn't charge part of the first month, the first month costs the full price.

A service is billed only when it is active, not archived, on a rate with a price in the company's currency, and its billing start has come. A service that doesn't renew by itself isn't billed for periods that start after its expiry date; the period it expires in is billed in full. A service that has gone unbilled catches up: each period that has started is a line of its own on the next invoice. A period that is already on an invoice, or waiting to be, is never billed again, unless that invoice is voided.

### A service's page

Click a service to open it. Its tabs are **Overview**, **Linked**, **Invoices**, **Activity** and **Settings**.

The Overview leads with the rental per billing period, with the rate, the quantity times the unit price, and the next invoice beside it. Along the bottom are when billing starts, how often it's billed, whether it renews by itself and when it expires. A service that isn't billed says why: it isn't on a rate, its rate has no price in the company's currency, or it's turned off.

The **Invoices** tab lists the invoices it was billed on. **Linked** holds knowledge base articles and records that link to it.

### Changing a service

In the service's **Settings** tab you can change its name, short name, quantity, billing period, billing start, expiry, location, contact, custom fields and note. The same tab has:

- **Rate**: click **Change rate** to move it to another rate. The new rate applies from the next invoice.
- **Status**: **Turn off** stops billing and auto-renew; the service stays on the company. **Turn on** bills it again.
- **Renews by itself**: **Renew by itself** or **Stop renewing**. Only an active service can renew by itself.
- **Archive this service**: it leaves the company's list, is never billed and stops renewing. You can restore it.
- **Delete this service**: invoices keep their lines, without the link to it. This can't be undone.

On the **Services** page, tick several services to change their rate, billing period, auto-renew or status at once.

### Expiry and auto-renew

Every day, MomCRM looks at the active, unarchived services whose expiry date has passed:

- A service that renews by itself has its expiry date moved on by its billing period, as many times as it takes to be in the future again, and is billed as before. A yearly service that expired on 10 March 2026 then expires on 10 March 2027.
- A service that doesn't renew by itself is turned off, once every period up to its expiry date is on an invoice or waiting to be. Until then it stays on, so the monthly run or you can bill what it owes, and a later day turns it off. It is recorded as turned off like any other service. If its company is inactive or billed Excluded, so the monthly run doesn't bill it, or the service has no rate, it is turned off straight away.

A company's **Dashboard** lists services that expire in the next 30 days under **Ending soon**.

Renews by itself only moves the expiry date in MomCRM: it doesn't renew anything with your supplier. The **Services** page can filter by it.

## One-off charges

A one-off charge is a single line for a company: a product, a call-out, or anything else. It goes on the company's next invoice, whether you bill them now or the monthly run does. A charge goes on the first invoice drafted on or after its date.

To add one, open the company's **Billing** tab, choose **Combine Invoice Items** and click **Add line**. In **New one-off charge**:

- **Product**: optional. Picking one fills in its name and its price in the company's currency; both can still be changed.
- **Description**, **Quantity**, **Price** and **Date**.

A charge can be edited or deleted until it is on an invoice. After that, change it on the invoice while it is a draft, or void the invoice first.

### Billable time

Billable time logged on a ticket becomes a one-off charge for the ticket's company, at an hourly price typed in or taken from a product. It goes on their next invoice like any other charge. See [time on tickets](time.md).

## A company's Billing tab

Open a company and go to its **Billing** tab to bill it now. The top says what the company is billed in, how many services it has on a rate and how many lines are waiting. There are four ways to bill, each worked through in steps:

![A company's Billing tab](../.github/screenshots/customer-billing.webp)

### Multiple Service Billing

Invoice their services for a month in one go.

1. Pick a **Month**. It bills what is due by the end of that month.
2. Tick the **Services** to bill, then click **Verify**.
3. Check the invoice items: each service period due, plus any waiting lines. Untick any you don't want.
4. Click **Create invoice**.

The invoice is a draft, issued today and due by the company's payment terms. Open it to check it, then send it.

### Single Service Billing

Queue one service's next period as a waiting line.

1. Pick a **Service** and a **Month**.
2. Click **Verify** to see the next period due by the end of that month.
3. Click **Add to waiting lines**.

The period goes on their next invoice: combine it now, or the monthly run picks it up. If the service is already billed or waiting for every period starting by then, there is nothing to add.

### Product Billing

Queue a product as a waiting line.

1. Pick a product. Only products priced in the company's currency are listed.
2. Check or change the **Description**, **Quantity**, **Price** and **Date**.
3. Click **Add to waiting lines**.

### Combine Invoice Items

Turn waiting lines into one invoice. The card shows how many lines are waiting.

Waiting lines come from Single Service Billing, Product Billing, one-off charges and billable time. Each says whether it is a service period, a product or a one-off charge. Edit or delete a line, add one with **Add line**, tick the ones to bill and click **Create invoice**. The invoice is a draft.

## Billing everyone at once

### The monthly run

On the 2nd of each month, MomCRM makes the month's invoices: one for each active company billed Automatic or Manual that has something due. Each invoice has the service periods that have started by that day and the one-off charges made by then, and is due by the company's payment terms.

- **Automatic**: the invoice is emailed to the company's contacts who get invoices, or else its primary contact, as **Send** would, and marked sent. If none of them has an email address, it stays a draft, and the run names the company.
- **Manual**: the invoice stays a draft, waiting for you on the **Invoices** page to check and send.

Running it again makes nothing new, since what is on an invoice that wasn't voided counts as billed.

### Billing run

To check first, or to bill on another day, open **Invoices** and click **Billing run**.

1. Set **Bill periods starting by** to the day to bill up to.
2. Every billable company is listed with the lines it is due, all ticked. Untick companies or lines you don't want to bill.
3. Click **Draft** with the number of invoices.
4. Click **Send all** to email them to each company's contacts who get invoices, or **View drafts** to check them first.

A billing run only drafts: its invoices aren't emailed until you send them, even for companies billed Automatic.

If anything was billed or changed since the page was shown, nothing is drafted and you are asked to look again.

## Invoices

The **Invoices** page lists what you've billed and what's still owed. Filter by status, find an invoice by its number, and click one to open it. A sent invoice past its due date shows as **Overdue**. A company's **Invoices** tab lists only theirs.

![An invoice](../.github/screenshots/invoice.webp)

### Creating an invoice

Invoices are usually drafted from services and charges, but you can write one yourself. Click **Create invoice** on the **Invoices** page or in a company's **Invoices** tab.

- **Company**, and an optional **Purchase order**.
- **Issued** and **Due**. The due date follows the company's payment terms until you change it.
- Lines, each with a description, quantity and price. **Add line** adds a blank one; **Add a service** adds one of the company's services at its price.
- **Notes**: shown on the invoice.
- **Tax**: a percentage, starting at 10%.
- Any custom fields your team has added to invoices.

Saving makes a draft. Only drafts can be edited: open the invoice and click **Edit**.

### Numbering

Invoices are numbered in order within your team, after the prefix in your billing details, with at least four digits: `INV-0042`. Changing the prefix doesn't change invoices already drafted; they keep the prefix they were made with.

### What's on an invoice

An invoice shows who it's from (your billing details) and who it bills, when it was issued and is due, its lines, the subtotal, tax and total, any payments and the balance due. While something is still owing, it shows how to pay: your payment details, and with a BPAY biller code, the code and the company's reference number. The reference number is the company's number with a check digit on the end.

Click **PDF** to download it, named after its number, such as `INV-0042.pdf`.

### Sending

Click **Send** on an invoice, tick the contacts to email and send it. The contacts who get invoices start ticked, or else the primary contact. The email says the amount due and when, gives BPAY details if you have a biller code, and has the PDF attached. Sending a draft marks it sent.

To mark an invoice sent without emailing it, click **Mark as sent**.

To send many, tick them on the **Invoices** page and click **Send**. Each goes to its company's contacts who get invoices, or else its primary contact, and drafts are marked sent. Companies with no contact to send to are named, and their invoices aren't sent.

Contacts who sign in to the [customer portal](portal.md) can see their invoices there.

### Statuses

- **Draft**: being prepared. It can be edited, and isn't owed yet.
- **Sent**: owed. Only sent invoices can be paid.
- **Paid**: payments cover it. An invoice is never marked paid by hand; it becomes paid when nothing is owing, and goes back to sent if a payment comes off it.
- **Void**: cancelled.

When an invoice is marked sent, any credit the company has is applied to it.

### Voiding

Click **Void** on a draft or sent invoice. Any payments applied to it come off and become the company's credit. Its service periods and charges are free to be billed again.

A paid invoice can't be voided until its payments are taken off. Invoices can't be deleted; void one instead.

## Payments

### Recording a payment

Click **Record payment** on a sent invoice, or on the company's **Dashboard**, **Invoices** or **Payments** tab.

- **Amount**, **Paid on** and **Method**: Bank transfer (EFT), BPAY, Card, Cash, Cheque or Credit adjustment.
- **Reference**: the bank or receipt reference, if there is one.
- **Notes**.
- **Invoices still owing**: the company's sent invoices, oldest due first. The amount spreads over the ticked invoices, oldest due first, up to what is owing on each. Change any amount by hand.

Click **Record payment**. Anything not applied to an invoice is kept as the company's credit. An invoice with nothing left owing becomes paid. Payments are numbered `PAY-0001`, `PAY-0002` and so on.

To record money that came into your bank account, you can also start from the bank feed. See [bank feeds](bank-feeds.md).

![The Payments page](../.github/screenshots/payments.webp)

### Credit

Money not applied to an invoice stays on the company as credit. It is used:

- when an invoice is marked sent, or sent by email from a draft: the company's credit pays it, oldest payments first, until it is paid or the credit runs out
- when you click **Apply credit** on a sent invoice
- when you click **Apply to invoices** on a payment with money left, and choose the invoices

Voiding an invoice, or taking a payment off an invoice, turns that money back into credit.

### A payment's details

Click a payment to open it. It shows the company, when and how it was paid, its reference, whether it came from the bank feed, how much is not applied, and the invoices it paid.

- Change how much goes to an invoice, or take the payment off it. What comes off is credit.
- **Edit** the amount, date, method, reference and notes. The amount can't drop below what is applied to invoices.
- **Delete** the payment. It comes off the invoices it paid, which are owed again. A payment from the bank feed puts its line back to pending.

### Receipts

On a payment, click **Receipt** to download it as a PDF, or **Send receipt** to email it to the company's contacts with the PDF attached. The receipt lists the amount received, the invoices it paid and any amount kept as credit.

### The Payments page

The **Payments** page lists every payment you have received and the invoices it went to. Search, filter by method and by the date paid, and click **Export CSV** for a file of what the list shows. A company's **Payments** tab shows only theirs.

## Statements

A company's **Statement** tab shows their account over a period: invoices charged, payments received and what they owe.

- Set the period with **From** and **To**. It starts as the last three months: from the start of the month two months ago to today.
- The top shows the opening balance, the balance owing (or how much they are in credit) and the credit available.
- Each invoice is a debit on the day it was issued and each payment a credit on the day it was paid, with a running balance. Drafts and voided invoices are left out. Click a line to open it.
- **Owing today, by age** splits what is owing on sent invoices into Current, 1–30 days, 31–60 days, 61–90 days and Over 90 days past due.

Click **PDF** to download it, or **Send statement** to email it to the company's contacts with the PDF attached. Contacts can also see their statement in the [customer portal](portal.md).

## On your own server

- The monthly run is `php artisan services:invoice`, which the scheduler runs at midnight on the 2nd of each month. Add `--date=YYYY-MM-DD` to bill as if it were another day, or `--team=` with a team's ID to bill only that team. It says how many invoices it drafted and sent, and names the Automatic companies whose invoices it left as drafts. The scheduler has to be running.
- Expired services are renewed or turned off by `php artisan services:expire`, which the scheduler runs every day at 01:00. Add `--date=YYYY-MM-DD` to run it as if it were another day. It says how many services it renewed, turned off and left on because they still owe.
- Invoices, receipts and statements are emailed, so your server needs mail set up. The monthly run's emails, and sending many invoices at once, use the queue, so the queue worker has to be running too.

See [configuration](configuration.md).
