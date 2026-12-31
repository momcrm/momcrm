# Time on tickets

Logging the time spent on a ticket, billing it to the ticket's company at an hourly price, and how it reaches their next invoice.

## Logging time

Open a ticket and find **Time**, under its subtasks. Click **Log time** and fill in:

- **Time spent**: how long it took. Type it, or click one of the quick picks: 15m, 30m, 1h or 2h.
- **Day worked**: today, unless you change it.
- **What was done**: a short note, up to 200 characters. It is optional.

Then click **Log time**. Once you've typed a time, the button shows it, such as **Log 1h 15m**. Escape or **Cancel** closes the form without logging anything.

You can log time on a ticket if you may change it. The Time section is hidden from people who can't log time, unless time has already been logged.

### Writing a time

All of these are an hour and a quarter:

- `1h 15m`
- `1:15`
- `1.25`, since a plain number is hours
- `75m`

`45m` and `2h` work too. One entry can be at most a day (24h).

## Billable or not

Under the note, choose **Not billable** or **Bill** followed by the company's name.

- **Not billable** time is counted on the ticket and never charged.
- **Bill** charges the time to the ticket's company.

To bill time, the ticket needs a company, and your role must allow charging companies (see [team and access](team-and-access.md)). Without a company, the form says to choose the ticket's company first.

### The hourly price

Billable time needs an hourly price, in the company's currency:

- When you have products priced in that currency, a list offers them, starting with the first. The product's price is used, and shows in grey in the price box. Products are set up in **Settings → Products**; see [services and billing](billing.md).
- Or type a price in the box. A price you type is used in place of the product's. Pick **Typed in** in the list to bill the time without a product.

Under the price, the form works out what the time comes to, such as 1h 15m × $120.00 = $150.00.

## How billable time is billed

Logging billable time adds a one-off charge to the company, for the whole time at the hourly price. It reads like "Time: 1h 15m on #128", or names the product in place of Time, followed by your note.

The charge waits with the company's other waiting lines and goes on their next invoice. Once it is on an invoice it counts as billed, so it isn't billed twice. If that invoice is voided, the charge waits for the next one again. See [services and billing](billing.md).

## Totals and the estimate

The Time heading shows the total time logged, and the ticket's estimate when it has one, such as "3h 30m of 4h". It also shows the amount still to bill: billable time not yet on an invoice.

With an estimate, a bar shows the time logged against it: billable time in the accent colour and the rest in a softer shade. Set the estimate in the ticket's **Estimate** field; see [tickets](tickets.md#its-fields).

Each entry lists who logged it, the note (or "worked on this"), the day, how long, and where it stands:

- **Not billed**: logged as not billable.
- An amount: billable, waiting for the next invoice.
- An amount and an invoice number: billed on that invoice.
- **Charge removed**: billable, but its charge has since been deleted.

## Deleting time

Click the bin on an entry to delete it. Billable time is deleted with its charge.

Time that is on an invoice can't be deleted. Void that invoice first; the message names it. You can delete your own time. Deleting someone else's takes an owner or admin, who must also be allowed to delete its charge if it was billable.

Time logged on tickets isn't shown in the [customer portal](portal.md).
