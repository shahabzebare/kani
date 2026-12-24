# Activating many accounts

The student system sync creates accounts without a password. Site admins and registrars give a whole unit or course access at once, under Administration, Users, "Activate many", or with "Access slips" on the member list of a course. Managers of a unit can't, because they can't reset passwords either.

## How it works

1. **Prepare.** Staff choose a unit or a course. Kani sorts everybody whose account still waits into sheets of at most 500 people, by department. No account changes and no code exists yet.
2. **Make slips.** Each sheet has a button. It makes the codes and shows them once, eight slips to an A4 page.
3. **Activate.** The student opens `/activate`, types the 16 digits and chooses a password.

If staff ask for it, people with an email address get a link instead of a slip. It is off at first, because nobody has confirmed the addresses from the student system. Slips work for 7, 14 or 30 days from the day they are made, links for 7.

People with a site-wide role are left out. Activate their accounts one by one.

## Rules that keep it safe

- **A code can be read once.** `account_tokens` keeps an HMAC of it, made with `APP_KEY`. Codes are in the answer to one request, never in the session, the page's props, the browser's history, a log or a queue. Changing `APP_KEY` makes all open slips useless.
- **Active accounts are never touched.** Every step looks at the account again under a lock.
- **A repeated run is harmless.** People with a code or link that works are left out, unless staff choose to replace it. Two runs over the same people don't cancel each other's slips.
- **Printing again makes new codes** for those who haven't activated yet, and asks first. A page that is out of date gets a refusal, so a double click or a colleague can't cancel slips that were just printed.
- **Emails carry ids, not links, through the queue** `deliveries`. A link is made when it is sent. A job that stops halfway starts again and skips those who have theirs. If a worker dies in the moment of sending, one person may get two emails, and the second one works.
- 100 wrong codes a minute from one address are refused. The limit is high because a campus can share one address.

## Why slips need no queue

No password is hashed when codes are made, only when a student chooses one. With 20,000 accounts in 40 departments, on a 4-core cloud machine, preparing took 1.1 seconds, and making the slips of 500 people 0.12 seconds at most. The students' own sign-ups cost one password hash each, as a sign-in does.

## Tables

`activation_runs`, `activation_sheets` and `activation_people` are not in the reference schema. They say who prepared and printed what, and hold no codes.
