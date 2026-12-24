# Notifications

Every notification appears in Kani. Email, push and WhatsApp are extra ways to the same person.

## How a message travels

1. A module calls `Notifier::send()`, or announces an event that Notifications listens to. This only puts jobs on the `notifications` queue, one for each 500 people.
2. Each job stores the notifications and a row in `notification_deliveries` for every message that should go out, in one transaction. The rules of the university, the person's own choices, muted courses, pauses and quiet hours are decided here.
3. Each message is a job of its own, so one that fails stops no other. Email and push go to the queue `deliveries`, urgent ones to `notifications`, and WhatsApp to `whatsapp`. No worker of the `exam` queue ever takes them.
4. A scheduled job looks every minute for messages that waited, need another try or were left behind by a crash.

## Why nothing arrives twice

- A person has at most one notification of a type and key. The database enforces it, so a job can run again safely.
- A worker claims a message before it sends it, and only one can.
- Kani tries again (after 1, 5 and 30 minutes) only when it is certain that the message did not leave. If the connection broke in the middle, or a worker stopped while sending, the message counts as failed. A missing email is better than two.
- Push is the exception. It may go again, because the second message takes the place of the first on the device.

A critical message that WhatsApp can't deliver goes by email and push, unless it went that way already. The notification itself is in Kani in every case.

## What leaves Kani

Emails, lock screens and WhatsApp say that a grade is there, never which one. Longer texts, such as the start of an announcement, go only into emails.

## Setup

- **Workers.** Horizon starts them. Without Horizon, run workers for `notifications`, `deliveries` and `whatsapp` (one worker is enough), and run `php artisan schedule:run` every minute.
- **Types.** `php artisan migrate` brings the list of types up to date, also when there is no new migration.
- **Email.** The normal Laravel mail settings. The address in the unsubscribe header must reach this site.
- **Push.** Run `php artisan kani:push-keys` once and put the two lines into `.env`. The site needs HTTPS. iPhones and iPads allow push only after "Add to Home Screen".
- **WhatsApp.** Run a [WAHA](https://waha.devlike.pro) server that only Kani can reach, with a phone number that you can afford to lose: WhatsApp doesn't support this way of sending and can block the number. Set `WAHA_*` in `.env`. In WAHA, send the events `message` and `message.ack` to `https://your-site/webhooks/whatsapp`, with `WAHA_WEBHOOK_SECRET` as the HMAC key. Kani checks every minute whether the session works and tells the site admins after three failures.

People connect WhatsApp by sending a code from their own phone, and leave with the word STOP. Kani ignores all other messages and stores none of them.

## Not tried for real

The tests use stand-ins for the mail server, the push services and WAHA. Before the first use, send one message by each way. The shape of WAHA's answer to `sendText` differs between its engines and the documentation doesn't show it. If read receipts stay empty in "What was sent", look at `WahaGateway::idIn()` first.
