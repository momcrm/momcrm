# Signing in and your account

How to sign in with a code, a password, a passkey, Google or Microsoft, two-factor authentication, and your own settings pages.

## Signing in

The **Log in** page asks for your work email. Enter it and choose **Continue**, and MomCRM emails you a code. The page looks the same whether or not the address has an account, so it never tells anyone who uses MomCRM.

From there you can sign in in any of these ways.

### An emailed code

Type the 6-digit code from the email. It works for 10 minutes. After five wrong tries the code stops working and you need a new one; **Send a new code** sends another. **Use a different email** starts again.

You never need a password: if you don't set one, you get a code each time you log in.

### A password

If you set a password, choose **Use a password instead** on the code page, type it and choose **Log in**. **Use a code instead** goes back to the code.

Forgot it? Choose **Forgot it?** beside the password field, and MomCRM emails you a link to set a new one.

### A passkey

A passkey lets you sign in with your face, fingerprint or device PIN. On the Log in page, choose **Sign in with a passkey** above the email field. You add passkeys in **Settings → Security**; see [Passkeys](#passkeys).

### Google or Microsoft

The **Google** and **Microsoft** buttons sign you in with that account.

- The first time, MomCRM checks the email address the account gives. Google addresses that Google says are verified are trusted straight away. Otherwise MomCRM emails a code to that address, and you type it to finish.
- After that, the Google or Microsoft account is linked to yours and signs you straight in.

On your own server, the buttons only show once their OAuth keys are set. See [Configuration](configuration.md).

### A new address

If the address has no account yet, MomCRM asks for your first and last name, and lets you set a password if you want one. It then makes your account with a team of your own and takes you through the setup steps in [Getting started](getting-started.md).

On momcrm.app, anyone can sign up this way.

On your own server, sign-up is invite-only. Only an address with a pending invitation to a team can make an account, apart from the very first account on a server that has none yet. The sign-up page asks you to **Sign up with the email your invitation was sent to**, and the Log in page says **New to MomCRM? Ask your team's owner for an invitation.** in place of a Sign up link. Anyone else who proves their address, with an emailed code, Google or Microsoft, is sent back to the Log in page with "This MomCRM is invite-only, so you'll need an invitation to join. Ask your team's owner to invite you, then sign up with the email address the invitation was sent to." No account or team is made for them. See [Inviting people](team-and-access.md#inviting-people).

To let anyone who can reach the sign-up page make an account, set `MOMCRM_OPEN_SIGNUP=true`. See [Configuration](configuration.md#sign-up). Each of them gets a team of their own, and doesn't see your team's data unless you invite them.

Signing in to the [customer portal](portal.md) as a company's contact isn't signing up, so invite-only never stops contacts.

### Staff and portal contact

If your address belongs both to a team member and to a company's contact, MomCRM asks **Where to?** after you sign in: your workspace or the company portal. A browser is signed in as one or the other, not both. See [Customer portal](portal.md).

### Staying signed in

You stay signed in on each device until you sign out. To sign out, open the account menu (your avatar, top right) and choose **Sign out**.

### On your own server

Codes, password resets and invitations are sent by email, so your server needs a working mail setup. Until it has one, emails are only written to the logs. See [Configuration](configuration.md).

## Two-factor authentication

Two-factor authentication asks for a second code from an authenticator app on your phone each time you sign in with an emailed code, a password, Google or Microsoft.

### Turning it on

1. Open **Settings → Security** and choose **Enable 2FA**.
2. [Confirm it's you](#confirming-its-you), if you're asked to.
3. Scan the QR code with your authenticator app, or type the setup key into it by hand.
4. Type the code the app shows, and confirm.

Once it's on, **View recovery codes** shows a list of recovery codes. Keep them in a password manager: each one gets you in once if you lose your phone, and is then used up. **Regenerate codes** replaces them with a new set.

### Signing in with it

After your code, password, Google or Microsoft account, MomCRM asks for the authentication code from your app. If you don't have your phone, choose **login using a recovery code** and type one of your recovery codes.

### Turning it off

Choose **Disable 2FA** in **Settings → Security**.

## Confirming it's you

MomCRM asks you to confirm it's you before you:

- reveal a company's secret, or an environment variable
- open **Settings → Security**, where you change your password, two-factor authentication and passkeys
- change your email address
- add, change, remove or apply environment variables
- delete your account

How you confirm depends on your account:

- **A passkey**, if you have one.
- **Your authenticator app**, if two-factor authentication is on. A recovery code works too, and is then used up.
- **An emailed code**, if two-factor authentication is off.

Your password isn't enough, because someone who stole it would have it too. The exception is a server that doesn't send email yet and only writes it to the log: there, people without a passkey or two-factor authentication can use their password.

The dialog says how long until you're asked again: ten minutes, unless your server sets another time with [`AUTH_CONFIRMATION_TIMEOUT`](configuration.md#the-app). For revealing a company's secrets, a team can [choose its own time](team-and-access.md#how-long-secrets-can-be-revealed).

## Your settings

Open Settings from the foot of the sidebar, from **Account settings** in the account menu, or with G then S. The Settings menu starts with your own pages, which everyone has:

- **Account**: Profile, Security and Activity.
- **Preferences**: Notifications and Appearance.

Below them come the team's pages. Everyone sees **Team**; the rest only show to those allowed, which by default means owners and admins. They are described on the pages for each feature, such as [Team and access](team-and-access.md).

### Profile

**Settings → Profile** has:

- **First name** and **Last name**.
- **Email address**, which you sign in with.
- **Job title**, shown on your member page.
- **Timezone**, also shown on your member page. Your working days in [Attendance](attendance.md) are counted in it; until you set one, the app's timezone is used.

Choose **Save** to keep changes.

Changing your email address takes two steps. First [confirm it's you](#confirming-its-you), if you haven't just done so, and save the new address. Then type the code MomCRM emails to it and choose **Confirm new email**. Until then you keep signing in with the old address; **Send a new code** sends another, and **Keep my current email** drops the change. The old address is told once it has changed.

### Deleting your account

**Delete account** is at the bottom of **Settings → Profile**. You [confirm it's you](#confirming-its-you) first, if you haven't just done so.

This can't be undone. Any team you own is deleted with your account, with everything in it and the files it uploaded. Teams you only belong to stay, without you.

### Security

**Settings → Security** has three parts:

- **Update password** changes your password; you type the current one first. Every other browser you're signed in on is signed out. If you sign in with codes only, the heading reads **Set a password** and adds one; other browsers stay signed in.
- **Two-factor authentication**; see [Two-factor authentication](#two-factor-authentication).
- **Passkeys**.

### Passkeys

To add a passkey, choose **Add passkey** in **Settings → Security**, give it a name such as "MacBook Pro" or "iPhone" so you can tell it apart later, and choose **Register passkey**. Your browser or device then asks you to create it. Some browsers don't support passkeys, and say so.

Each passkey is listed with its name. **Remove passkey** deletes one, and you can no longer sign in with it.

### Activity

**Settings → Activity** shows your account's history in two lists:

- Sign-ins and security changes on your account. Wrong passwords, wrong two-factor codes and wrong emailed codes tried on your account are listed here too.
- Changes to your account details, such as your name or email address.

### Notifications

Everything that happens for you shows in your inbox. **Settings → Notifications** chooses what you are also emailed about. Each change saves straight away.

| Kind                | What it covers                                                                                                                                                                                                                         |
| ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **New tickets**     | A customer raises a ticket by email or in the portal, and nobody is assigned it yet.                                                                                                                                                   |
| **Mentions**        | Someone @mentions you in a comment.                                                                                                                                                                                                    |
| **Assignments**     | A ticket, lead, deal or task is given to you, a lead comes in from the web form, or someone asks you to approve leave or a timesheet.                                                                                                  |
| **Comments**        | Someone comments on, or a customer replies to, a ticket you are assigned or have starred.                                                                                                                                              |
| **Updates**         | A ticket you watch changes status, a ticket of yours is due tomorrow or near its SLA deadline, a project you're in is at risk, your leave or timesheet is reviewed, or you are still clocked in long after your day should have ended. |
| **Direct messages** | A teammate messages you. Sent five minutes later, and only if you haven't read it by then.                                                                                                                                             |

Until you change anything, you are emailed about new tickets, mentions, assignments and direct messages.

Who gets each notification is explained in [Inbox and messages](inbox-and-messages.md#what-lands-in-the-inbox). If your email address is also one of the team's connected mailboxes, you are never emailed, because the email would come back in as a ticket.

### Appearance

**Settings → Appearance** sets how MomCRM looks in the browser you're using:

- **Theme**: Light, Dark, or System to follow your device.
- **Accent colour**: one of six colours.
- **Density**: Comfortable, with more room around everything, or Compact, to fit more on the screen.

Each change applies at once. Another browser or device keeps its own appearance.

### The sidebar

The sidebar's order is the team's, not yours: owners and admins arrange it for everyone in **Settings → Sidebar**. See [Arranging the sidebar for the team](getting-started.md#arranging-the-sidebar-for-the-team). What is yours is the Favorites section, which lists what you starred.
