# Notifications

Spec ID: 050 | Status: Draft | Version scope: v1 | Depends on: 001 (accounts, locale, phone), 002 (roles), 003 (enrolment), 004 (groups), 010 (courses), 060 (audit log), 061 (site settings). Used by: every spec that informs a person (003, 005, 012, 020, 021, 032 to 034, 040, 041, 051, 052, 060, 062).

## Summary

One pipeline delivers every message Kani sends to a person. A feature fires a typed notification; Kani always writes it to the user's in-app inbox (bell, live badge) and then decides, per channel, whether to also send email, web push (installed PWA) or WhatsApp (through a self-hosted WAHA bridge, opt-in only). Admins set a default and a lock for each notification type and channel, as in Moodle; users change what is not locked, choose a daily email digest and quiet hours, and can mute a course. Critical notifications (exam time changed, urgent announcement, security) skip digests and quiet hours. Every channel attempt is tracked, retried and, for WhatsApp, rate limited with email and push as fallback.

## Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Sets the type x channel matrix (default on/off, lock), enables channels, configures email sender, VAPID keys and the WAHA gateway, sees the delivery log and channel health, sets retention |
| registrar | Receives operational notifications (SIS sync, bulk upload results); no configuration rights |
| org_manager | Receives notifications for their org unit (for example grade finalise requests in 041); no configuration rights |
| org_viewer | Receives only account notifications |
| teacher | Receives course notifications (submissions, reports on posts, grading due); manages own preferences |
| assistant | Same as teacher within their courses and groups |
| student | Receives course, deadline, grade and announcement notifications; manages own preferences, connects push devices and WhatsApp |
| guest | Receives nothing |
| system | Queue workers render and deliver; scheduler runs digests, deferred sends, retention and WAHA health checks |

## User stories

### US-1 (P1) See notifications live in the app
As a student, I want a bell with an unread count that updates without reloading so that I notice new grades and announcements while I work.

Acceptance scenarios:
1. Given student Hevi has 2 unread notifications and the Kani tab is open, When teacher Dr. Azad releases grades for "Lab Report 3" at `2027-03-02 14:00:00`, Then within 5 seconds Hevi's bell shows `3`, a toast "Grades released: Lab Report 3 (CS201)" appears for 6 seconds, and no page reload happens.
2. Given Hevi opens the bell panel, When she taps the "Grades released" item, Then she lands on the Lab Report 3 feedback page, the item is marked read (`read_at` set) and the badge shows `2`.
3. Given Hevi has 37 unread items, When she taps "Mark all as read", Then all 37 rows get `read_at` in one database statement and the badge disappears.
4. Given the server runs on plain PHP-FPM without Reverb or Mercure, When a notification is created for Hevi, Then her open tab picks it up at the next poll (every 60 seconds while visible, paused while the tab is hidden).

### US-2 (P1) Get important things by email, or once a day
As a student, I want to choose between an email per notification and one daily digest so that my inbox is not flooded.

Acceptance scenarios:
1. Given Karwan has `email_digest = off` and the type `assignment.graded` has email "permitted, on by default", When his grade is released, Then one email in his locale (Sorani) is sent with subject "نمرە دانرا: Lab Report 3" and a link to the feedback page, and a delivery row `channel = email, status = sent` exists.
2. Given Karwan switches to `email_digest = daily` with `digest_hour = 17`, When he receives 6 non-critical notifications between 08:00 and 16:30 and reads 2 of them in the app before 17:00, Then at 17:00 Asia/Baghdad he gets one email listing the 4 still-unread items, grouped by course, and the 2 read items are not in it.
3. Given Karwan is on daily digest, When an urgent announcement (critical) is posted at 10:00, Then the email for it is sent immediately and it is not repeated in the 17:00 digest.
4. Given no unread non-critical items are waiting at 17:00, When the digest job runs, Then no email is sent.

### US-3 (P1) Get push notifications on my phone
As a student who installed Kani on my phone's home screen, I want push notifications so that I see deadlines and grades like any other app.

Acceptance scenarios:
1. Given Hevi opened Kani as an installed PWA on Android, When she taps "Turn on notifications for this device" in Preferences and accepts the browser prompt, Then a `push_subscriptions` row is stored with her endpoint and keys, and a test push "Notifications are on for this device" arrives.
2. Given Hevi has push subscriptions on 2 devices, When `assignment.due_soon` fires for her, Then both devices receive a push whose title is "Due in 2 days: Essay 1" and whose body contains no grade or personal data, and tapping it opens the assignment page.
3. Given one of Hevi's endpoints returns HTTP 410 Gone, When Kani sends a push to it, Then that subscription row is deleted, the delivery for that device is recorded as `failed` with reason `subscription_gone`, and the other device still receives it.
4. Given Hevi uses iPhone Safari without adding Kani to the home screen, When she opens push settings, Then the page explains "On iPhone, add Kani to your Home Screen first (Share > Add to Home Screen)" and the enable button is hidden.

### US-4 (P2) Get critical messages on WhatsApp, only if I opt in
As a student who rarely reads email, I want to connect my WhatsApp number so that I get urgent university messages where I actually look.

Acceptance scenarios:
1. Given WhatsApp is enabled by the admin with university number `+964 750 123 4567`, When student Rawa taps "Connect WhatsApp", Then Kani shows a one-time code `KANI 483920` valid for 15 minutes and a button that opens `https://wa.me/9647501234567?text=KANI%20483920`.
2. Given Rawa sends that exact text from `+964 751 987 6543` within 15 minutes, When WAHA delivers the inbound webhook, Then `whatsapp_contacts` stores `phone_e164 = +9647519876543`, `verified_at` and `opted_in_at`, an audit row `notifications.whatsapp_opted_in` is written, and Rawa receives a WhatsApp reply "Connected. You will get urgent messages from Kani here. Send STOP to turn off."
3. Given Rawa is connected, When an exam time change (`quiz.time_changed`, critical) is published for her course, Then a WhatsApp message under 500 characters with the new time in Western digits and a deep link is queued on the `whatsapp` queue and sent within the gateway rate limit.
4. Given Rawa sends `STOP`, When the webhook arrives, Then `opted_out_at` is set, no further WhatsApp messages are sent to her, and the preferences page shows WhatsApp as disconnected.
5. Given the WAHA session status is not `WORKING` for 3 consecutive health checks, When a critical WhatsApp delivery is due, Then the delivery is marked `skipped` with reason `channel_unavailable`, an email (and push, if subscribed) is sent instead if none was already sent for that notification, and site admins get one alert per hour at most.

### US-5 (P1) Choose what I receive, within the university's rules
As a student, I want a simple table of notification categories and channels so that I can turn off what I do not need.

Acceptance scenarios:
1. Given the admin set `discussion.post_created` email to "permitted, on", When Hevi turns email off for "Discussions" in her preferences, Then a `notification_preferences` row (`enabled = false`) is stored for each type in that category and the next discussion post sends her no email but still appears in her bell.
2. Given the admin set `announcement.posted` email to "forced", When Hevi opens her preferences, Then the email toggle for "Course announcements" is shown on, disabled, with a lock icon and the text "Required by your university".
3. Given the admin set `account.new_login` WhatsApp to "disallowed", When Hevi opens her preferences, Then no WhatsApp toggle is shown for that type.
4. Given Hevi turns on "Pause non-essential notifications" for 3 days, When normal notifications arrive during that time, Then only the in-app inbox receives them; forced channels and critical notifications are still delivered.

### US-6 (P1) Set university defaults and locks
As a site admin, I want to set, for every notification type and channel, whether it is disallowed, optional (default on or off) or forced so that important messages always arrive and noisy ones do not.

Acceptance scenarios:
1. Given the default matrix from the catalogue below, When the admin changes `discussion.post_created` email from "permitted, on" to "permitted, off", Then users without their own preference stop receiving those emails from the next notification, users who explicitly turned it on keep it, and an audit row `notifications.matrix_changed` records old and new state.
2. Given the admin tries to set WhatsApp to "forced" for any type, When she saves, Then the form refuses with "WhatsApp needs each person's consent and cannot be forced", because WhatsApp is consent-based.
3. Given the admin disables the type `course.content_updated` entirely, When a teacher saves content with "Notify students" ticked, Then no notification row is created and the teacher sees "Content-change notifications are turned off for this university".

### US-7 (P2) Quiet hours
As a student, I want no buzzing phone between 23:00 and 07:00 so that I can sleep, unless something is critical.

Acceptance scenarios:
1. Given Hevi set quiet hours 23:00 to 07:00 (Asia/Baghdad), When `discussion.post_created` fires at 23:40, Then the in-app row is written at once, the push delivery is stored as `deferred` with `scheduled_at = 07:00` next morning, and it is sent at 07:00 (one push per deferred notification, at most 5 pushes; more are collapsed into one push "You have 9 new notifications").
2. Given the same quiet hours, When `quiz.time_changed` (critical) fires at 01:15, Then push and WhatsApp are sent at once.
3. Given quiet hours, When an email notification fires at 23:40, Then the email is sent at once (email does not ring a phone; quiet hours apply to push and WhatsApp only).

### US-8 (P2) Mute one course
As a teacher's assistant enrolled as a student in a busy elective, I want to mute that course so that its notifications stop reaching my phone and email.

Acceptance scenarios:
1. Given Hevi mutes course "ENG105" with no end date, When a discussion post or a normal announcement in ENG105 notifies her, Then only the in-app row is created (marked `muted = true`, no toast) and no email, push or WhatsApp is sent.
2. Given ENG105 is muted, When an urgent (critical) announcement is posted in ENG105, Then it is delivered on all chosen channels, because critical notifications ignore course mute.

### US-9 (P2) See delivery status and fix failures
As a site admin, I want to see whether emails, pushes and WhatsApp messages were sent so that I can answer "I never got the message" complaints.

Acceptance scenarios:
1. Given student Rawa says she never got the exam change message, When the admin opens Administration > Notifications > Delivery log and searches Rawa, Then she sees the notification `quiz.time_changed` created `2027-05-10 18:02`, email `sent 18:02:07`, push `failed: subscription_gone`, WhatsApp `delivered 18:03:41, read 18:10:02`.
2. Given 40 email deliveries failed because the SMTP server was down from 09:00 to 09:20, When the admin presses "Retry failed (last 24 h)" for channel email, Then those 40 deliveries are re-queued, and the action is audited.

### US-10 (P3) Old notifications clean themselves up
As a site admin, I want read notifications deleted after a period so that the database stays small.

Acceptance scenarios:
1. Given `notifications.retention_read_days = 180` and `notifications.retention_all_days = 365`, When the nightly cleanup runs on `2027-09-01`, Then notifications read before `2027-03-05` and all notifications created before `2026-09-01` are deleted in batches of 5,000 rows, with their delivery rows (cascade).

## Functional requirements

### Registry and catalogue

- FR-001 Every notification type MUST be declared in code as a case of the PHP enum `NotificationType` with: key (dotted, stable, for example `assignment.graded`), category, priority (`critical`, `normal`, `low`), audience rule, digestible flag, owner spec, and default state per channel.
- FR-002 A console command `kani:notifications:sync` MUST upsert the enum into `notification_types` and `notification_type_channels` on deploy without overwriting admin changes to channel states; types removed from code MUST be marked `retired_at` (not deleted) so old rows still render.
  - Moodle: `message_update_providers()` in `public/lib/messagelib.php` syncs each plugin's `db/messages.php` into `message_providers`; defaults are stored in `config_plugins` as `<processor>_provider_<component>_<name>_locked` and `message_provider_<component>_<name>_enabled`.
- FR-003 The catalogue MUST contain at least the types listed in "Business rules > Notification type catalogue". Adding a type requires a lang string per locale for title, body, email subject and WhatsApp text.

### Creating a notification

- FR-004 Features MUST send notifications only through the Action `SendNotificationAction::execute(NotificationData $data, iterable|UserQuery $recipients)`, called from the feature's own Action after its database transaction commits (`DB::afterCommit`).
  - Moodle: `\core\message\manager::send_message_to_processors()` buffers messages while a DB transaction is open and sends them in `database_transaction_commited()`; rolled back transactions drop the buffer (`public/lib/classes/message/manager.php`).
- FR-005 `NotificationData` (spatie/laravel-data) MUST carry: type, actor_id (nullable; null means "Kani"), course_id (nullable), subject (morph-mapped type and id), `params` (scalar values used by lang strings, for example `{"activity_title":"Essay 1","due_at":"2027-03-04T23:59:00+03:00"}`), deep link route name and parameters, optional `dedupe_key`, optional priority override (only upwards, for example `normal` to `critical` for an urgent announcement).
- FR-006 The pipeline MUST drop a recipient, with no row written, when: the type is disabled site-wide; the recipient's `users.status` is not `active`; the recipient is the actor (no self-notifications, except types flagged `notify_actor`, such as `assignment.submission_receipt`); or the recipient fails the type's audience rule.
  - Moodle: `message_send()` returns early when `<provider>_disable` is set, and checks `message_get_providers_for_user()` (provider capability); the popup processor skips notifications where `userfrom == userto` (`public/message/output/popup/message_output_popup.php`). Email and Airnotifier skip suspended, deleted and `nologin` users. Kani differs: suspended users get no inbox row at all.
- FR-007 For every remaining recipient the pipeline MUST insert one `notifications` row (the in-app inbox entry). In-app delivery cannot be turned off by users or admins.
  - Kani differs: Moodle lets a user deselect every output; the notification is then stored and immediately marked read (`manager::send_message()`). Kani keeps a complete inbox because the bell is the record of what the university told the student.
- FR-008 When `dedupe_key` is set, the pipeline MUST NOT create a second row with the same (`user_id`, `type_key`, `dedupe_key`); the insert uses `ON CONFLICT DO NOTHING` and the recipient is skipped for all channels.
  - Moodle: `mod_assign\notification_helper::has_user_been_sent_a_notification_already()` compares `notifications.customdata` text to a JSON of assignment id and due date. Kani uses an indexed column instead of a text comparison.
- FR-009 Recipient fan-out MUST run on the `notifications` queue in chunks of 500 recipients per job, with one bulk insert per chunk. It MUST NEVER run on the `exam` queue.

### Channel resolution

- FR-010 For each recipient and each external channel (`email`, `push`, `whatsapp`), the resolver MUST compute "send", "defer", "digest" or "skip (reason)" with the algorithm in "Business rules > Channel resolution" and write one `notification_deliveries` row for every channel that is sent, deferred, put in a digest or skipped for a reason other than "admin disallowed" or "user turned off".
  - Moodle: same matrix logic in `message_send()` and `manager::send_message_to_conversation()`: forced and user-configured outputs always; permitted outputs follow the user preference, else the site default; `emailstop` disables all non-forced outputs.
- FR-011 A channel MUST count as configured for a user only when: email: `users.email` is present and not flagged invalid; push: at least one `push_subscriptions` row exists; WhatsApp: a `whatsapp_contacts` row with `verified_at` and `opted_in_at` set and `opted_out_at` null exists. A forced channel that is not configured MUST be recorded as `skipped / not_configured`.
  - Moodle: `is_user_configured()` per processor; forcing an unconfigured output only logs a debugging message.
- FR-012 WhatsApp MUST NOT be settable to `forced` for any type, and MUST default to `permitted_off` for every type except those with priority `critical`, which default to `permitted_on`.
- FR-013 Each delivery MUST re-check relevance immediately before sending by calling the type's `stillRelevant(Notification $n): bool` (for example: the student is still an active member of the course, the activity is still visible to them, the post is not deleted). If false, the delivery is `skipped / no_longer_relevant`.
  - Moodle: `mod_forum\task\send_user_notifications::execute()` re-checks course visibility, `forum_user_can_see_discussion()`, subscription and `forum_user_can_see_post()` at send time ("Permissions may have changed since it was queued"); `notification_helper::send_due_soon_notification_to_user()` re-checks visibility, due date and submission.

### In-app channel and live updates

- FR-014 When a `notifications` row is created and the notification is not muted, Kani MUST broadcast `NotificationCreated` on the private channel `users.{id}` with: notification id, rendered title and body in the recipient's locale, icon, deep link URL, priority and the new unread count.
- FR-015 The live transport MUST be selectable by the setting `realtime.driver`: `reverb` (Laravel Reverb WebSockets, default for BadinanSoft cloud), `mercure` (Server-Sent Events through FrankenPHP's built-in Mercure hub, for Octane self-hosts) or `poll` (plain PHP-FPM). With `poll`, the client MUST call `GET /notifications/unread-count` every 60 seconds while the tab is visible and stop while hidden.
  - Moodle: no push to the browser; the message drawer polls between 10 seconds and 2 minutes (`MESSAGE_DEFAULT_MIN_POLL_IN_SECONDS`, `MESSAGE_DEFAULT_MAX_POLL_IN_SECONDS` in `public/message/lib.php`). Kani differs: SSE with Octane must not hold a PHP worker per connection, which is why it goes through Mercure, not a PHP loop.
- FR-016 The bell panel MUST list the newest 20 notifications with keyset pagination ("Load more"), show unread items first in bold, and offer "Mark all as read". The full page `/notifications` MUST filter by read state, category and course.
- FR-017 Opening a notification's link MUST mark it read. "Mark all as read" MUST be one `UPDATE ... WHERE user_id = ? AND read_at IS NULL`.
  - Moodle: `\core_message\api::mark_all_notifications_as_read()` loops and updates row by row, firing one `notification_viewed` event per row. Kani does it in one statement and fires one `NotificationsMarkedRead` event with the count.
- FR-018 Notification title and body MUST be rendered at display time from the type's lang strings and `params` in the viewer's current locale, so a user who switches from Arabic to Badini sees old notifications in Badini. Only names and titles written by people (course names, activity titles) stay as written.
  - Kani differs: Moodle stores `subject`, `fullmessage`, `fullmessagehtml` and `smallmessage` per recipient in the sender-time language (one forum post to 500 students is 500 HTML copies).

### Email

- FR-019 Emails MUST be sent through Laravel Mail on the `notifications` queue with a per-locale Blade template (HTML and plain text), `dir="rtl"` and `lang` set for Badini, Sorani and Arabic, IBM Plex Sans Arabic web font with system fallbacks, a "Manage notification settings" link and an unsubscribe header (`List-Unsubscribe` pointing to a signed one-click URL that turns off email for that category, unless the channel is forced).
- FR-020 Users MUST be able to choose `email_digest` = `off` (one email per notification) or `daily`, and `digest_hour` 0 to 23 in their time zone (default 17).
  - Moodle: forum digests are sent at `digestmailtime`, default 17 (`public/mod/forum/settings.php`); `message_email` digests group conversation messages only, at 22:00 by its scheduled task (`public/message/output/email/db/tasks.php`). Normal notifications in Moodle cannot be digested. Kani differs: any type flagged `digestible` can go into the daily digest.
- FR-021 The daily digest job MUST run every hour at minute 5, pick users whose local `digest_hour` equals the current local hour, collect their deliveries with `status = digest` whose notification is still unread, snapshot the highest delivery id first, send one email grouped by course (newest first, at most 50 items listed, then "and 12 more"), and mark exactly the snapshotted deliveries `sent` with the `email_digest_id`. Read items MUST be marked `skipped / read_before_digest`.
  - Moodle: `message_email\task\send_email_task` snapshots `MAX(id)` first, sends per user and deletes the queue rows `id <= maxid` only on success; the `message_viewed` observer deletes queue rows for messages already read (`classes/event_observers.php`).
- FR-022 If the digest email fails, the deliveries MUST stay `digest` and be retried at the next hourly run, at most 3 times, then marked `failed`.

### Web push

- FR-023 Kani MUST support Web Push with VAPID (RFC 8030, 8291, 8292). Keys are generated by `kani:webpush:keys` at install and stored encrypted in settings (061). Changing keys invalidates all subscriptions; the admin page MUST warn before regenerating.
- FR-024 The client MUST request browser permission only after the user presses "Turn on notifications for this device" (never on page load), then store the subscription (endpoint, `p256dh`, `auth`, content encoding, user agent, a device label such as "Chrome on Android").
- FR-025 Push payloads MUST be at most 3,000 bytes, contain only title, short body (at most 120 characters), deep link URL, notification id and a `tag` for collapsing, and never contain grades, marks, private reply text or personal data of other people.
  - Moodle: Airnotifier replaces `smallmessage` with "View notification" when the JSON exceeds 4,000 bytes (Firebase limit) and offers payload encryption (`message_output_airnotifier::send_message()`). Moodle has no browser push at all; Kani's PWA push replaces the Moodle App.
- FR-026 Critical notifications MUST be sent with header `Urgency: high` and `TTL: 3600`; normal with `Urgency: normal` and `TTL: 86400`; low with `Urgency: low` and `TTL: 86400`.
- FR-027 Response handling: 201 sent; 404 or 410 delete the subscription and mark `failed / subscription_gone`; 413 log and mark `failed / payload_too_large`; 429 and 5xx retry; other 4xx mark `failed`.

### WhatsApp via WAHA

- FR-028 The WhatsApp channel MUST be off until a site admin sets the WAHA base URL, API key (stored encrypted), session name and the university's sending number, and the health check reports the session as `WORKING`.
- FR-029 Opt-in MUST be started by the user and proven by an inbound message: Kani shows a 6-digit code (valid 15 minutes, stored hashed) and a `wa.me` link with the text `KANI <code>`; the WAHA inbound webhook matches the code and the sender's number, then stores the verified number and the opt-in time. Kani MUST NOT send the first message to an unverified number.
  - Kani differs: Moodle's SMS output (`public/message/output/sms/`) sends to the profile phone number without a consent step. A user-initiated first message both proves number ownership and lowers the risk that WhatsApp flags the university number for unsolicited messages.
- FR-030 Inbound `STOP`, `ستۆپ` or `توقف` (case-insensitive, trimmed) MUST opt the user out immediately and send one confirmation. The preferences page MUST offer "Disconnect WhatsApp" with the same effect.
- FR-031 All WhatsApp sends MUST go through the `whatsapp` queue with one worker and a Redis rate limiter: at most 1 message per `whatsapp.min_interval_seconds` (default 4) with random jitter of 0 to 2 seconds, at most `whatsapp.daily_cap` (default 1,000) per sending number per day, and at most 5 messages per recipient per day. Messages over a cap MUST be `skipped / rate_limited` and trigger the fallback (FR-034) when critical.
- FR-032 WhatsApp text MUST come from a per-type, per-locale template of at most 500 characters: university short name, what happened, the date or time in Western digits, and a deep link. It MUST NOT contain grades, marks, feedback text or other students' names.
- FR-033 Kani MUST record WAHA `message.ack` webhooks into the delivery row: ack 1 sets `sent`, ack 2 sets `delivered` and `delivered_at`, ack 3 or 4 sets `read` and `read_at`, ack -1 sets `failed`. Webhooks MUST be authenticated with an HMAC secret (header check) and processed idempotently.
- FR-034 Fallback: when a WhatsApp delivery for a `critical` notification ends `failed` or `skipped` (any reason other than user opt-out), Kani MUST send it by email and push if no email or push delivery for that notification is already `sent` or later.
- FR-035 A health check MUST run every minute and read the WAHA session status. After 3 consecutive non-`WORKING` results, the channel is marked unavailable, pending WhatsApp deliveries follow FR-034, and site admins receive `system.whatsapp_unavailable` (in-app and email, at most once per hour). When the status returns to `WORKING`, the channel is marked available and admins get one recovery notice.
- FR-036 The gateway MUST be behind an interface `WhatsAppGateway` (methods `send`, `sessionStatus`, `parseWebhook`) so that a later driver for the official WhatsApp Business Cloud API can replace WAHA for paying cloud customers without changing callers.

### Preferences

- FR-037 The preferences page MUST show categories (not every type) as rows and channels as columns; a toggle changes the preference for every type in the category. An "Advanced" link expands to individual types.
- FR-038 Locked cells (admin state `forced`) MUST show a disabled "on" toggle with a lock icon; `disallowed` cells MUST not be shown. Changing a lock never deletes users' stored preferences; they apply again if the lock is removed.
- FR-039 Users MUST be able to set quiet hours (start and end, local time, may cross midnight, default off; suggested values 23:00 to 07:00), pause non-essential notifications for 1, 3 or 7 days, choose the digest, manage push devices (list, rename, remove, send test) and connect or disconnect WhatsApp.
  - Moodle: users can only turn off every output with "Disable notifications" (`emailstop`); there are no quiet hours.
- FR-040 Users MUST be able to mute a course from the course page menu ("Mute notifications for this course") until a date or indefinitely; muted course notifications are written to the inbox with `muted = true` and are not broadcast as toasts.

### Delivery, retries and retention

- FR-041 Each external delivery MUST be its own queued job with `tries = 4` and back-off of 60, 300 and 1,800 seconds; after the last failure the delivery is `failed` with `last_error` (truncated to 1,000 characters).
  - Moodle: email and processors are called synchronously; a failed processor only logs "Error calling message processor"; forum notifications re-queue failed posts with a 60-second delay (`send_user_notifications::execute()`).
- FR-042 A scheduler job every minute MUST dispatch deliveries with `status = deferred` and `scheduled_at <= now()`, collapsing more than 5 deferred pushes for one user into one summary push.
- FR-043 The admin delivery log MUST allow search by user, type, channel, status and date range, and bulk "Retry failed" for a channel within the last 24 hours.
- FR-044 A nightly job MUST delete read notifications older than `notifications.retention_read_days` (default 180) and all notifications older than `notifications.retention_all_days` (default 365), and delivery rows older than 90 days, in batches of 5,000 with a pause between batches.
  - Moodle: `\core\task\messaging_cleanup_task` with `messagingdeletereadnotificationsdelay` default 604,800 s (1 week) and `messagingdeleteallnotificationsdelay` default 2,620,800 s (about 1 month) (`public/admin/settings/messaging.php`). Kani differs: longer defaults, because students look back at grade and announcement notifications during the whole term.

## Business rules and calculations

### Channels and admin states

| Channel key | Name | Configurable by admin | Configurable by user |
| --- | --- | --- | --- |
| `in_app` | Inbox and bell | No (always on) | No |
| `email` | Email | Yes | Yes, unless forced or disallowed |
| `push` | Web push (PWA) | Yes | Yes, unless forced or disallowed |
| `whatsapp` | WhatsApp (WAHA) | Yes, but never forced | Yes, unless disallowed; needs opt-in |

Admin state per type and channel (Moodle bit flags in brackets, from `public/message/lib.php`):

| State | Meaning | Moodle |
| --- | --- | --- |
| `disallowed` | Never sent on this channel | `MESSAGE_DISALLOWED` (0x04) |
| `permitted_on` | User decides; on if the user has no preference | `MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED` (0x09) |
| `permitted_off` | User decides; off if the user has no preference | `MESSAGE_PERMITTED` (0x08) |
| `forced` | Always sent if the channel is configured for the user | `MESSAGE_FORCED + MESSAGE_DEFAULT_ENABLED` (0x0d) |

### Channel resolution (per recipient, per external channel)

Evaluated in this order; the first rule that decides wins.

1. Channel disabled site-wide or (WhatsApp) gateway unavailable: skip `channel_unavailable` (critical: fallback, FR-034).
2. Admin state `disallowed`: skip, no delivery row.
3. Channel not configured for the user (FR-011): skip `not_configured` if the state is `forced`; otherwise skip with no row.
4. State `forced`: send (go to step 8).
5. Notification is muted (course mute) and priority is not `critical`: skip with no row.
6. User has paused non-essential notifications (`paused_until > now`) and priority is not `critical`: skip with no row.
7. User preference row exists: use it; else use the admin default (`permitted_on` = send, `permitted_off` = skip with no row).
8. Channel is `email`, user digest is `daily`, type is digestible and priority is not `critical`: status `digest`.
9. Channel is `push` or `whatsapp`, quiet hours are on, local time is inside them and priority is not `critical`: status `deferred`, `scheduled_at` = next local end of quiet hours.
10. Otherwise: status `pending`, dispatched now.

```mermaid
stateDiagram-v2
    [*] --> pending
    [*] --> deferred: quiet hours
    [*] --> digest: daily digest
    [*] --> skipped: rule 1, 3 or cap
    deferred --> pending: scheduled_at reached
    digest --> sent: digest email sent
    digest --> skipped: read before digest
    digest --> failed: 3 digest failures
    pending --> sending: worker picks job
    sending --> sent: provider accepted
    sending --> pending: retryable error, attempts < 4
    sending --> failed: permanent error or attempts = 4
    sending --> skipped: no longer relevant or rate limited
    sent --> delivered: WhatsApp ack 2
    delivered --> read: WhatsApp ack 3 or 4
    sent --> read: WhatsApp ack 3 or 4
    sent --> failed: WhatsApp ack -1
    failed --> pending: admin retry
```

### Quiet hours

- Stored as local `time` values plus the user's IANA time zone (default `Asia/Baghdad`, UTC+3, no daylight saving).
- Inside quiet hours when: if `quiet_from < quiet_to`: `quiet_from <= local_time < quiet_to`; else (crosses midnight): `local_time >= quiet_from OR local_time < quiet_to`.
- `scheduled_at` = the next instant when local time equals `quiet_to`, converted to UTC.
- Email is never deferred. In-app is never deferred.

### Priorities

| Priority | Bypasses digest | Bypasses quiet hours | Bypasses course mute and pause | WhatsApp default | Push urgency |
| --- | --- | --- | --- | --- | --- |
| `critical` | Yes | Yes | Yes | `permitted_on` | high, TTL 1 h |
| `normal` | No | No | No | `permitted_off` | normal, TTL 24 h |
| `low` | No | No | No | `disallowed` | low, TTL 24 h |

Only these may be critical in v1: `quiz.time_changed`, `quiz.cancelled`, `announcement.urgent`, `assignment.deadline_changed_earlier`, `account.new_login`, `account.password_changed`, `account.email_changed`. Features may raise a notification to critical only through these types.

### WhatsApp capacity (why WhatsApp is for critical messages only)

| Setting | Default | Throughput |
| --- | --- | --- |
| `whatsapp.min_interval_seconds` | 4 (plus 0 to 2 s jitter, mean 5 s) | about 12 messages per minute |
| `whatsapp.daily_cap` | 1,000 per sending number | 1,000 per day |

An urgent announcement to 3,000 students would take about 250 minutes and exceed the daily cap; this is why bulk normal notifications never default to WhatsApp, and why fallback to email and push exists. These limits are guesses based on community reports of WhatsApp Web bans; tune after the pilot (Open questions).

### Notification type catalogue (v1)

Channel defaults use: F = forced, On = permitted_on, Off = permitted_off, X = disallowed. In-app is always on. D = digestible.

| Key | Category | Priority | Recipients | Email | Push | WhatsApp | D | Owner spec | Moodle equivalent |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `account.new_login` | Account | critical | The user, on sign-in from a new device | F | On | On | No | 001 | `moodle/newlogin` (forced popup, email, airnotifier) |
| `account.password_changed` | Account | critical | The user | F | On | On | No | 001 | none (email only via `auth`) |
| `account.email_changed` | Account | critical | The user (old and new address) | F | X | X | No | 001 | none |
| `account.whatsapp_connected` | Account | normal | The user | On | X | X | No | 050 | none |
| `enrolment.added` | Courses | normal | Member added manually or by self-enrolment | Off | On | X | Yes | 003 | `moodle/enrolcoursewelcomemessage` |
| `enrolment.welcome` | Courses | normal | Member, when the course sends a welcome message | On | On | X | No | 003 | `enrol_*` welcome message |
| `enrolment.status_changed` | Courses | normal | Member suspended, reactivated, role changed | Off | On | X | Yes | 003 | none |
| `course.content_updated` | Courses | low | Course students, when a teacher ticks "Notify students" on a content edit | Off | Off | X | Yes | 011 | `moodle/coursecontentupdated` |
| `course.copy_completed` | Courses | normal | Teacher who started the copy | On | On | X | No | 012 | `moodle/asyncbackupnotification` |
| `announcement.posted` | Announcements | normal | Announcement audience | F | On | Off | No | 051 | `mod_forum/posts` in a forced-subscription news forum |
| `announcement.urgent` | Announcements | critical | Announcement audience | F | F | On | No | 051 | none |
| `announcement.updated` | Announcements | low | Audience, only when the author ticks "Notify again" | On | Off | X | Yes | 051 | none |
| `discussion.post_created` | Discussions | normal | Followers of the thread (see 051) | On | On | X | Yes | 051 | `mod_forum/posts` |
| `discussion.private_reply` | Discussions | normal | The student the reply is addressed to | On | On | X | No | 051 | `mod_forum/posts` (private reply) |
| `discussion.post_reported` | Discussions | normal | Course moderators | On | On | X | Yes | 051 | none |
| `discussion.report_resolved` | Discussions | low | The reporter | Off | Off | X | Yes | 051 | none |
| `assignment.submission_receipt` | Assignments | normal | The student (notify_actor) | On | Off | X | No | 020 | `mod_assign/assign_notification` (`submissionreceipt`) |
| `assignment.submitted_for_grader` | Assignments | low | Graders, if the assignment has "Notify graders" on | Off | Off | X | Yes | 020 | `assign_notification` (`gradersubmissionupdated`, `sendnotifications`) |
| `assignment.late_submitted_for_grader` | Assignments | normal | Graders, if "Notify graders of late submissions" is on | On | Off | X | Yes | 020 | `sendlatenotifications` |
| `assignment.extension_granted` | Assignments | normal | The student | On | On | Off | No | 020 | none (only the date changes) |
| `assignment.deadline_changed_earlier` | Assignments | critical | Students who have not submitted | F | On | On | No | 020 | none |
| `assignment.graded` | Grades | normal | The student, when feedback is released | On | On | Off | Yes | 021 | `assign_notification` (`feedbackavailable`) |
| `assignment.due_soon` | Deadlines | normal | Students who have not submitted, 48 h before the effective due time | On | On | Off | No | 020 (FR-048) | `mod_assign/assign_due_soon` |
| `assignment.overdue` | Deadlines | normal | Students who have not submitted, in the 2 h after the due time, while before cut-off | On | On | Off | No | 020 (FR-048) | `mod_assign/assign_overdue` |
| `deadlines.week_ahead` | Deadlines | low | Students with at least one deadline in the next 7 days, Saturday 08:00 local | On | Off | X | No | 052 | `mod_assign/assign_due_digest` |
| `quiz.open_soon` | Deadlines | normal | Quiz participants without a finished attempt, 24 h and 1 h before the effective open time (WhatsApp only for the 24 h reminder) | On | On | Off | No | 052 (scheduled per 032) | `mod_quiz/quiz_open_soon` (48 h) |
| `quiz.time_changed` | Exams | critical | Quiz participants, when open, close or time limit changes within 72 h of the old or new open time | F | F | On | No | 032 | none |
| `quiz.cancelled` | Exams | critical | Quiz participants | F | F | On | No | 032 | none |
| `quiz.submission_confirmation` | Exams | normal | The student (notify_actor) | On | Off | X | No | 033 | `mod_quiz/confirmation` |
| `quiz.submitted_for_teacher` | Exams | low | Teachers, if enabled on the quiz | Off | Off | X | Yes | 033 | `mod_quiz/submission` |
| `quiz.attempt_overdue` | Exams | normal | The student, when time ran out and the grace period has started | On | On | Off | No | 033 | `mod_quiz/attempt_overdue` |
| `quiz.attempt_reopened` | Exams | normal | The student | On | On | Off | No | 033 | none |
| `quiz.attempt_graded` | Grades | normal | The student, when manual grading finishes and results are released | On | On | Off | Yes | 034 | `mod_quiz/attempt_grading_complete` |
| `grades.released` | Grades | normal | Students, when a grade item or the course total is released | On | On | Off | Yes | 040 | `moodle/gradenotifications` |
| `grades.changed_after_release` | Grades | normal | The student whose released grade changed | On | On | Off | No | 040 | none |
| `grades.finalise_requested` | Grades | normal | Org managers / exam committee | On | On | X | No | 041 | none |
| `grades.finalised` | Grades | normal | Course teachers | On | On | X | No | 041 | none |
| `sis.sync_failed` | Administration | normal | Site admins and registrars | On | On | X | No | 005 | none (task log only) |
| `import.completed` | Administration | normal | User who started a CSV/XLSX upload | On | On | X | No | 005 | none |
| `report.export_ready` | Administration | low | User who requested an export | Off | On | X | No | 060, 062 | `moodle/reportbuilderschedule` |
| `system.whatsapp_unavailable` | Administration | normal | Site admins | F | On | X | No | 050 | none |
| `system.queue_failures` | Administration | normal | Site admins | F | On | X | No | 060 | `moodle/failedtaskmaxdelay` |

Moodle providers deliberately not mapped: `instantmessage`, `messagecontactrequests` (no chat in v1), badges, competencies, insights, payments, OAuth server secrets, available updates and registration (Kani is updated by package, not by a site admin page).

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Read, mark read own notifications | every signed-in role | own |
| Change own preferences, quiet hours, digest, mutes | every signed-in role | own |
| Add or remove own push devices, connect own WhatsApp | every signed-in role | own |
| Edit type x channel matrix, enable channels | site_admin | site |
| Configure SMTP sender, VAPID keys, WAHA gateway | site_admin | site |
| View delivery log, retry failed deliveries | site_admin | site |
| View another user's notifications (support) | site_admin | site (audited, read-only, never marks read) |
| Send a notification | no role; only Actions of other specs | n/a |

## Data model

All tables live in the university's own database. No `university_id`.

### `notification_types`

| Column | Type | Notes |
| --- | --- | --- |
| `key` | text PK | for example `assignment.graded`; check `key ~ '^[a-z_]+\.[a-z_]+$'` |
| `category` | text not null | check in (`account`, `courses`, `announcements`, `discussions`, `assignments`, `deadlines`, `exams`, `grades`, `administration`) |
| `priority` | text not null | check in (`critical`, `normal`, `low`) |
| `digestible` | boolean not null default false | |
| `notify_actor` | boolean not null default false | |
| `enabled` | boolean not null default true | site-wide switch (Moodle `_disable`) |
| `retired_at` | timestamptz null | set when removed from code |
| `created_at`, `updated_at` | timestamptz not null | |

### `notification_type_channels`

| Column | Type | Notes |
| --- | --- | --- |
| `type_key` | text FK `notification_types.key` ON DELETE CASCADE | |
| `channel` | text | check in (`email`, `push`, `whatsapp`) |
| `state` | text not null | check in (`disallowed`, `permitted_on`, `permitted_off`, `forced`); check not (`channel = 'whatsapp' AND state = 'forced'`) |
| `code_default_state` | text not null | value from code, for "reset to default" |
| `updated_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `updated_at` | timestamptz not null | |
| PK | (`type_key`, `channel`) | |

### `notification_preferences` (only where the user differs from the admin default)

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `type_key` | text FK `notification_types.key` ON DELETE CASCADE | |
| `channel` | text | check in (`email`, `push`, `whatsapp`) |
| `enabled` | boolean not null | |
| `updated_at` | timestamptz not null | |
| PK | (`user_id`, `type_key`, `channel`) | |

### `user_notification_settings`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint PK FK `users.id` ON DELETE CASCADE | row created lazily with defaults |
| `email_digest` | text not null default `off` | check in (`off`, `daily`) |
| `digest_hour` | smallint not null default 17 | check between 0 and 23 |
| `quiet_hours_enabled` | boolean not null default false | |
| `quiet_from` | time null | required when enabled (check) |
| `quiet_to` | time null | required when enabled; check `quiet_from <> quiet_to` |
| `timezone` | text not null default `Asia/Baghdad` | IANA name; validated in the DTO |
| `paused_until` | timestamptz null | |
| `email_invalid_at` | timestamptz null | set by bounce handling (later) or admin |
| `updated_at` | timestamptz not null | |

Index: (`digest_hour`) where `email_digest = 'daily'`.

### `whatsapp_contacts`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint PK FK `users.id` ON DELETE CASCADE | |
| `phone_e164` | text null | check `phone_e164 ~ '^\+[1-9][0-9]{7,14}$'` |
| `verification_code_hash` | text null | SHA-256 of the 6-digit code plus app key |
| `code_expires_at` | timestamptz null | |
| `verified_at` | timestamptz null | |
| `opted_in_at` | timestamptz null | |
| `opted_out_at` | timestamptz null | |
| `last_inbound_at` | timestamptz null | |
| `updated_at` | timestamptz not null | |

Partial unique index: (`phone_e164`) where `verified_at IS NOT NULL AND opted_out_at IS NULL` (one active account per number; see Open questions).

### `push_subscriptions`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `endpoint` | text not null unique | |
| `p256dh` | text not null | |
| `auth` | text not null | |
| `content_encoding` | text not null default `aes128gcm` | check in (`aes128gcm`, `aesgcm`) |
| `device_label` | text not null | at most 80 characters |
| `user_agent` | text null | |
| `last_success_at` | timestamptz null | |
| `created_at` | timestamptz not null | |

Index: (`user_id`).

### `course_notification_mutes`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `course_id` | bigint FK `courses.id` ON DELETE CASCADE | |
| `muted_until` | timestamptz null | null = until unmuted |
| `created_at` | timestamptz not null | |
| PK | (`user_id`, `course_id`) | |

### `notifications`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | uuid PK | UUIDv7 (time-ordered) |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | recipient |
| `type_key` | text FK `notification_types.key` ON DELETE RESTRICT | |
| `priority` | text not null | copied at creation; check in (`critical`, `normal`, `low`) |
| `actor_id` | bigint FK `users.id` ON DELETE SET NULL | |
| `course_id` | bigint FK `courses.id` ON DELETE CASCADE | null for non-course types |
| `subject_type` | text null | morph-map alias (`assignment`, `announcement`, `discussion_post`, `quiz`); no FK |
| `subject_id` | bigint null | |
| `params` | jsonb not null default `'{}'` | scalar values for lang strings; justified: each type has a different small set; check `pg_column_size(params) < 4096` |
| `link_route` | text not null | Laravel route name |
| `link_params` | jsonb not null default `'{}'` | |
| `dedupe_key` | text null | |
| `muted` | boolean not null default false | |
| `read_at` | timestamptz null | |
| `created_at` | timestamptz not null default now() | |

Indexes: (`user_id`, `created_at` desc); partial (`user_id`) where `read_at IS NULL`; unique (`user_id`, `type_key`, `dedupe_key`) where `dedupe_key IS NOT NULL`; (`created_at`) for retention; (`subject_type`, `subject_id`).

### `notification_deliveries`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `notification_id` | uuid FK `notifications.id` ON DELETE CASCADE | |
| `channel` | text not null | check in (`email`, `push`, `whatsapp`) |
| `status` | text not null | check in (`pending`, `deferred`, `digest`, `sending`, `sent`, `delivered`, `read`, `failed`, `skipped`) |
| `reason` | text null | check in (`quiet_hours`, `digest`, `not_configured`, `channel_unavailable`, `rate_limited`, `no_longer_relevant`, `read_before_digest`, `subscription_gone`, `payload_too_large`, `provider_error`, `opted_out`, `fallback`) |
| `scheduled_at` | timestamptz null | for `deferred` |
| `attempts` | smallint not null default 0 | |
| `provider_message_id` | text null | WAHA message id, SMTP message id |
| `push_subscription_id` | bigint FK `push_subscriptions.id` ON DELETE SET NULL | one row per device for push |
| `email_digest_id` | bigint FK `email_digests.id` ON DELETE SET NULL | |
| `last_error` | text null | at most 1,000 characters |
| `created_at`, `updated_at` | timestamptz not null | |
| `sent_at`, `delivered_at`, `read_at` | timestamptz null | |

Indexes: unique (`notification_id`, `channel`, `push_subscription_id`) NULLS NOT DISTINCT; partial (`scheduled_at`) where `status = 'deferred'`; partial (`status`, `created_at`) where `status IN ('pending','failed')`; partial (`channel`, `provider_message_id`) where `provider_message_id IS NOT NULL`; (`created_at`) for retention.

### `email_digests`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `max_delivery_id` | bigint not null | snapshot |
| `item_count` | integer not null | |
| `status` | text not null | check in (`sent`, `failed`) |
| `attempts` | smallint not null default 1 | |
| `created_at`, `sent_at` | timestamptz | |

Redis (not tables): WhatsApp rate limiter keys, gateway status (`whatsapp:status`, consecutive failure counter), unread count cache `notif:unread:{user_id}` (TTL 10 minutes, updated on create and read).

```mermaid
erDiagram
    users ||--o{ notifications : receives
    notification_types ||--o{ notifications : "type"
    notification_types ||--o{ notification_type_channels : "admin matrix"
    users ||--o{ notification_preferences : overrides
    notification_types ||--o{ notification_preferences : "for type"
    users ||--o| user_notification_settings : has
    users ||--o| whatsapp_contacts : "opt-in"
    users ||--o{ push_subscriptions : devices
    users ||--o{ course_notification_mutes : mutes
    courses ||--o{ course_notification_mutes : "muted"
    courses ||--o{ notifications : about
    notifications ||--o{ notification_deliveries : "channel attempts"
    push_subscriptions ||--o{ notification_deliveries : "push device"
    email_digests ||--o{ notification_deliveries : groups
    users ||--o{ email_digests : gets
```

## Events, notifications and audit

| Domain event (fired from Action) | Effect | Audit log (060) |
| --- | --- | --- |
| `NotificationCreated` | Broadcast on `users.{id}` (unless muted) | No |
| `NotificationsMarkedRead` (user, count) | Broadcast new unread count | No |
| `NotificationDeliveryFailed` (final) | Counted for the admin health tile | No |
| `NotificationMatrixChanged` (type, channel, old, new) | Cache version bump | Yes: `notifications.matrix_changed` |
| `NotificationTypeToggled` | Cache version bump | Yes |
| `WhatsAppGatewayConfigured` | Health check restarts | Yes (never the API key) |
| `WhatsAppOptedIn` / `WhatsAppOptedOut` (user, phone last 4 digits, source) | Confirmation message | Yes: consent record |
| `WhatsAppGatewayUnavailable` / `Recovered` | `system.whatsapp_unavailable` to site admins | Yes |
| `PushSubscriptionAdded` / `Removed` | none | No |
| `FailedDeliveriesRetried` (channel, count, admin) | Re-queue | Yes |
| `NotificationsViewedAsAdmin` (admin, user) | none | Yes |

Notification bodies are never written to the audit log (060 FR-004).

## Interface notes

- Bell: header icon with a count badge (`99+` above 99), Western digits in every locale. Panel on desktop is a popover; on phones it is a full-screen sheet. Classic style: bell in the top header next to the user menu. Modern style: bell in the top bar; the command palette has "Open notifications" and "Notification settings".
- Toasts appear at the inline-end bottom corner (logical position), 6 seconds, stacked at most 3; critical toasts stay until closed and use the brick accent only for the icon, never yellow or green.
- Each item: icon by category, title (bold if unread), one-line body, course short code, relative time ("3 min", rendered with `Intl.RelativeTimeFormat` in the user's locale but forced to Latin digits `numberingSystem: 'latn'`).
- Preferences page: table of categories x channels on desktop; on phones, one card per category with three toggles. Locked toggles carry a lock icon and tooltip text. Sections: Channels (email address shown read-only, push devices, WhatsApp), Daily digest, Quiet hours, Pause, Muted courses.
- RTL: Badini, Sorani and Arabic use `dir="rtl"`; Kurmanji and English `ltr`. Phone numbers, codes, times and URLs are wrapped in `<bdi dir="ltr">`. Email templates set `dir` on `<html>` and mirror layout with logical properties.
- WhatsApp templates per locale; Kurmanji uses Latin script. All times are "dd/MM/yyyy HH:mm" with Western digits in every locale (to confirm with native speakers).
- Push permission flow explains first (one screen) and only then calls the browser prompt; if the user denies, show how to re-enable in browser settings.

## Performance and Octane notes

- Query budget for fan-out of one 500-recipient chunk: 1 query for the type matrix (cached in Redis by `notif:matrix:v{version}`, memoised per worker with a version check), 1 for preferences (`whereIn user_id`), 1 for settings, 1 for course mutes, 1 for configured channels (email flag, push existence, WhatsApp contacts), 1 bulk insert for notifications, 1 bulk insert for deliveries. Total at most 7 queries per chunk, no per-recipient query.
- An announcement to 3,000 students: 6 chunk jobs; in-app rows visible in under 10 seconds on staging; emails sent at the SMTP provider's rate.
- Bell panel: 1 indexed query (`user_id, created_at desc`, limit 21) plus the unread count from Redis; target p95 under 50 ms.
- Queues: `notifications` (fan-out, email, push, 4 workers), `whatsapp` (exactly 1 worker), never `exam`. During an exam window (from 033), Horizon must keep the `exam` queue's workers separate; notifications triggered by quiz submissions (`quiz.submission_confirmation`) are dispatched after the submit transaction to the `notifications` queue.
- Broadcasting with Reverb uses the queue (`ShouldBroadcast` on `notifications` queue) so a request never waits for the WebSocket server.
- Octane safety: the resolver, renderers and gateways are stateless singletons; the per-worker memo of the type matrix stores only site-wide data keyed by version; no user or request data in static properties. The current recipient's locale is passed explicitly to the renderer (`App::setLocale` is not called inside queued jobs).
- `notifications` volume estimate: 20,000 students x 10 per week x 40 weeks = 8 million rows per year; with 365-day retention a plain table with the indexes above is fine. Revisit partitioning above 50 million rows.

## Edge cases

- Recipient unenrolled between fan-out and delivery: `stillRelevant` fails, external deliveries `skipped / no_longer_relevant`; the inbox row stays (it was true when written) unless the type says `removeOnIrrelevant` (for example `assignment.due_soon`), in which case the row is deleted.
- User has no email address (SIS-created account): email is `not_configured`; forced email types record `skipped / not_configured`; the admin health tile counts such users.
- Subject deleted (assignment removed): link resolves to a "This item is no longer available" page; the notification still renders from `params`.
- Same event fired twice (job retried after a timeout): `dedupe_key` (types that set one) or the unique (`notification_id`, `channel`, `push_subscription_id`) index prevents double delivery.
- Admin changes a lock while a fan-out is running: chunks already resolved keep their decision; later chunks use the new matrix version.
- User changes digest from daily to off while items wait: waiting `digest` deliveries are sent in the next hourly run as one digest, then new ones go out one by one.
- User changes time zone: quiet hours and digest hour follow the new zone from the next evaluation; deferred rows keep their computed `scheduled_at`.
- Quiet hours from 07:00 to 07:00 (same time): rejected by validation.
- Locale removed or string missing: fall back to English, then to the type key; log a missing-string warning.
- WhatsApp number used by two students (siblings sharing a phone): the second verification fails with "This number is already connected to another Kani account" (see Open questions).
- WAHA returns success but the number is not on WhatsApp: ack -1 or no ack within 24 hours; mark `failed` and, for critical, fall back.
- Push subscription from a browser profile signed in as another user: endpoints are unique; re-subscribing moves the row to the current user.
- An admin is a student in another course: preferences are per user, not per role; course mute applies per course.
- 50 notifications in 1 minute for one user (bulk grade release in several courses): toasts are throttled to 3 per 10 seconds; the bell count is exact.
- Email provider rate limit (for example 14 per second on SES sandbox): mail jobs use a Redis throttle `mail.per_second` (default 10).

## Out of scope for v1

- SMS and Telegram channels (keep the channel interface; SMS later mainly for one-time login codes).
- Official WhatsApp Business Cloud API driver (later, for paying cloud customers; FR-036 prepares it).
- Reply by email and inbound email processing (Moodle `tool_messageinbound`).
- Private messaging and group chat (Moodle `core_message` conversations); see the "later" list in the mapping.
- Weekly email digest option, per-type digest choice.
- Email bounce and complaint webhooks (SES, Postmark): only the `email_invalid_at` column is prepared.
- User-defined event monitor rules (Moodle `tool_monitor`).
- Native mobile push (Flutter app is not in phase 1).

## Moodle import mapping

Notifications themselves are not imported (they are history, not content). Preferences can be imported from a Moodle database dump when a university asks for it (optional, P3):

| Moodle source | Kani target |
| --- | --- |
| `user_preferences.name = 'message_provider_mod_assign_assign_notification_enabled'`, value `popup,email` | `notification_preferences` for `assignment.graded` (email on), only if different from the Kani default |
| `message_provider_mod_forum_posts_enabled` | `discussion.post_created` |
| `message_provider_mod_assign_assign_due_soon_enabled` | `assignment.due_soon` |
| `message_provider_mod_quiz_confirmation_enabled` | `quiz.submission_confirmation` |
| `message_provider_moodle_gradenotifications_enabled` | `grades.released` |
| `user.emailstop = 1` | `user_notification_settings.paused_until` is not imported (Moodle has no end date); instead email preferences for all digestible types are set to off |
| `user.maildigest > 0` (forum digest) | `email_digest = daily` |
| `airnotifier` output values | ignored (no Moodle App in Kani) |

## Open questions

1. WhatsApp limits (4 s interval, 1,000 per day, 5 per recipient per day) are guesses from community reports, not published by WhatsApp. Run a 2-week pilot with one number and adjust. Shahab.
2. WAHA edition: WAHA Core (free) or WAHA Plus (paid, more engines and sessions). Who pays for Plus on self-hosted installs? Shahab.
3. Can one WhatsApp number be connected to two student accounts (siblings or a parent's phone)? Current rule: no. Pilot university.
4. Should students be able to turn off email for `grades.released`? Current default: permitted_on (yes, they can). Some registrars may want it forced. Pilot registrar.
5. Default digest hour 17:00 copies Moodle; evening (20:00) may suit students better. Guess; check pilot usage.
6. Retention 180/365 days is a guess. Pilot university.
7. Should org_managers be able to set course-level locks (for example force email for announcements in their faculty)? Not in v1. Shahab.
