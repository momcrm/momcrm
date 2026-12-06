# Bank feeds

Importing bank statements and BPAY files, matching each deposit to the company that paid, and recording it as their payment.

## How it works

1. An owner or admin adds the bank account your companies pay into, under **Settings → Bank feeds**.
2. You export a statement from your online banking and import it on the **Bank feeds** page.
3. Each deposit becomes a line. MomCRM works out which company paid it when it can.
4. You check the company, choose one where it couldn't tell, and record the deposit as that company's payment.

Recording a deposit makes a payment like any other, applied to the company's invoices, with anything left over kept as their credit. See [services and billing](billing.md#payments).

![The Bank feeds page](../.github/screenshots/bank-feeds.webp)

## Setting up

**Settings → Bank feeds** has two parts: bank accounts and rules. Only team owners and admins can open it.

### Bank accounts

Click **Add account** and fill in:

- **Name**, such as "CBA business cheque".
- **Files**: **Bank statement (CSV or OFX)** for an ordinary account, or **BPAY biller file (CSV)** for the payments made to your BPAY biller code. This can't be changed later.
- **Currency**: the account's deposits can pay companies billed in this currency. It can't change once statements are imported.

Each account in the list shows its currency, its kind of file and when it was last imported into. Use the pencil to change an account's name, or its currency until statements are imported.

Deleting an account deletes the bank feed lines imported into it too. Payments already recorded from them stay.

### BPAY

If companies pay you by BPAY, put your biller code in **Settings → Billing details**. Invoices then show the code and the company's reference number (CRN): its company number with a check digit on the end. Add a bank account with **BPAY biller file (CSV)** for the files your bank sends you. Payments in them are matched to the company by their CRN, which is exact.

### Rules

Rules say who deposits are from, or hide ones that aren't payments from companies, by text in their description. Click **Add rule**:

- **When the description contains**: the text to look for. It is not case sensitive.
- **Then**: **Is from a company**, and choose the company, or **Hide it**.

Rules apply to deposits imported from now on, and to pending ones when you click **Match again**. They come before anything worked out from invoice numbers or names.

You can also make a rule while choosing a deposit's company. See [Choosing the company](#choosing-the-company).

## Importing a statement

On the **Bank feeds** page, click **Import statement**.

1. Choose the **Account**.
2. Choose the **Statement files**. You can pick up to 10 at once, of up to 5 MB and 5,000 rows each.
3. Click **Import**.

A statement account takes CSV, OFX or QFX files exported from your online banking. A BPAY account takes your bank's BPAY biller report as CSV.

What happens to each file:

- Only money in is kept. Payments out are counted and skipped.
- Anything already imported is skipped, so you can import statements that overlap. OFX and QFX lines are told apart by the bank's own transaction ID, BPAY payments by their transaction reference number, and CSV rows by their contents.
- If a file can't be read, or is in another currency than the account, nothing from any of the files is imported, and you are told why.

When it's done, a message says how many deposits came in, how many were already in and how many payments out were skipped.

### CSV columns

MomCRM reads a CSV's columns from their headings, as most banks write them: a date, a description (or narrative, details, memo and so on), and either one amount column or separate credit and debit columns.

If a file has no headings, or its dates could be read day-first or month-first, MomCRM shows its first rows and asks:

- **Date**: the column with the date, and how **Dates are written**: Day first (31/12/2025), Month first (12/31/2025) or Year first (2025-12-31).
- **Description**: tick one or more columns to make up the description.
- **Money**: **One amount column, money out negative**, or **Separate credit and debit columns**, with **Credit (money in)** and **Debit (money out)**.

The columns are kept on the account, so the next file from it in the same layout imports without asking.

### BPAY files

A BPAY biller file needs a heading row with Customer Reference Number, Amount, Transaction Reference Number and a date column. A payer name column is used when there is one. Rows that aren't payments, such as reversals and corrections, are skipped as money out.

## How deposits are matched

Each new line's company is worked out from what the bank sent, trying the most certain ways first:

1. **BPAY reference**: a BPAY payment's CRN names the company exactly.
2. **Rules**: a rule whose text is in the description. If two rules point at different companies, neither counts.
3. **Invoice or company number**: invoice numbers in the description (such as `INV-0042`, `INV42` or a bare `0042`), and company numbers or prefixes.
4. **Name**: words in the description that match a company's name.

Only companies billed in the account's currency are considered. When a way points at more than one company, MomCRM doesn't guess, and leaves the line for you. A line's company says how it was found, such as "Matched by a rule" or "Matched by name".

A deposit that a hide rule applies to comes in hidden.

Click **Match again** to look again for the company of pending lines that have none, such as after adding the company that paid or a new rule.

## Working through the lines

The **Bank feeds** page shows pending lines to start with. Filter by status (Pending, Applied, Hidden or any), by account and by date, or search by description, company or amount. Each line shows its date, description (with the CRN for BPAY), account, company, amount and status.

- **Pending**: still to deal with.
- **Applied**: recorded as a payment.
- **Hidden**: put aside as not a payment from a company.

### Choosing the company

Click the company on a pending line, or **Choose…** when it has none, or choose **Choose company…** or **Change company…** from the line's menu. In **Who paid this?**, search for and pick the company, then click **Choose company**. Only companies billed in the account's currency are listed.

Owners and admins can tick **Remember: deposits containing this text are from them**. The text starts as the description without the numbers and dates that change each time, and you can change it. This adds a rule, so later deposits like it are matched to the same company.

### Recording a payment

Click **Record** beside a line's company, or choose **Record as payment…** from its menu. This opens **Record from bank feed**: the amount and date are the deposit's and can't be changed. Pick the invoices it pays and click **Record payment**. Anything not applied to an invoice is kept as the company's credit, and the line shows as applied.

To record many at once, tick pending lines that have a company and click **Record payments**. Each becomes a payment that pays the company's oldest invoices first, with the rest kept as credit. The method is BPAY for a BPAY account and Bank transfer (EFT) otherwise, the reference is the CRN when there is one, and the description goes in the notes.

A line's company must be billed in the account's currency to record it. An applied line's menu opens its payment. Deleting that payment puts the line back to pending.

### Lines that aren't payments

Not every deposit is a company paying an invoice: transfers between your own accounts, refunds, interest.

- **Hide** a line to put it aside. Hidden lines can be brought back with **Back to pending**, one at a time from the menu or several at once with **Pending**. A line recorded as a payment can't be hidden; delete the payment first.
- **Delete** a line to remove it. Importing the same statement again brings it back, so to keep a line out of the way for good, hide it instead.
- Add a rule with **Hide it** for deposits that come in again and again.

A line you leave pending stays on the page until you deal with it.
