# 06. Communication, notifications, calendar, logging, analytics, AI, web services, payments

Source: Moodle 5.3.2 (Build 20261207), read from `/home/claude/src/moodle/public/`.

## In short

- Kani v1 needs four things from this area: **notifications** (one pipeline, many channels), **announcements**, **a calendar of deadlines**, and **an activity log**. Everything else here is later or never.
- Moodle's notification design (provider x channel matrix with admin locks and user choices) is worth copying. Its storage (4 overlapping message tables, a 2-table popup layer, digest queues) is not.
- Moodle's activity log (`logstore_standard_log`) is the biggest table on most sites and is **kept forever by default**. Kani must partition by month and set a retention period from day one.
- Moodle's AI subsystem lets the site call OpenAI, Anthropic, Gemini and others directly, with no teacher approval step. Kani's choice (separate paid service, teacher approves every output) is stricter and safer; copy Moodle's good parts: action log with token counts, per-user rate limits, policy acceptance, per-course on/off switch.
- CONFLICT WITH BRIEF: the brief lists "notifications" as one v1 line, but with WhatsApp, push, email digests, per-user preferences, quiet hours and delivery tracking it is a 2 to 3 week subsystem, not a small feature. Also, a **calendar / upcoming deadlines view** is not in the brief but students rely on it daily; it should be v1 (read-only, generated from assignment and quiz dates).

---

## 1. Personal messaging (chat between users)

**What it does.** Students and teachers send private messages to one person, to themselves ("personal space" notes-to-self), or inside a **group conversation** that Moodle creates automatically for a course group when the teacher turns on "Group messaging" for the group. Messages appear in a slide-out "message drawer" and on a full messaging page. Read state, typing "Enter to send", starring and muting are supported.

**Who.** Everyone. Mostly students messaging teachers.

**Sub-features**

| Feature | Detail |
| --- | --- |
| Private conversation | 1-to-1. Conversation is created on first message (`message_conversations.type = 1`). |
| Self conversation | Notes to yourself (`type = 3`). |
| Group conversation | One per course group when the group has "enablemessaging" on (`type = 2`, linked by `component='core_group', itemtype='groups', itemid=groupid`). Membership synced with the group. |
| Contacts and contact requests | Add contact sends a request; the other person accepts. |
| Blocking | Block a user. Users with the "message any user" capability (teachers, admins) cannot be blocked. |
| Messaging privacy | Per-user: "Accept messages from: My contacts only / My contacts and anyone in my courses / Anyone on the site" (the last only if admin enables `messagingallusers`). |
| Star (favourite), mute, delete | Per-user actions on a conversation. Delete for me; "delete for everyone" only with capability. |
| Email copy of messages | If the recipient is offline, an email copy is sent (or batched in a daily digest, see section 3). |
| Search | Search users and message text. |
| Unread counts and polling | Drawer polls the server every 10 seconds to 2 minutes (`MESSAGE_DEFAULT_MIN_POLL_IN_SECONDS`, `public/message/lib.php`). No websockets. |

**Important settings (Site admin > Messaging)**: `messaging` (on/off for whole site), `messagingallusers` (allow messaging anyone on site, default off), `messagingdefaultpressenter`, `messagingallowemailoverride` (user can set a different email for notifications). Capabilities `moodle/site:sendmessage`, `moodle/site:messageanyuser`, `moodle/site:deleteanymessage`, `moodle/course:bulkmessaging` (teacher messages selected participants from the participants page).

**Component**: `public/message/`, `public/message/classes/api.php`, `public/message/classes/helper.php`.

**Kani verdict: later.** The brief has "simple discussions" and announcements, not chat. Private student-teacher chat brings moderation, harassment and privacy work (blocking, reports, retention, "delete for everyone"). Most universities in the region already use WhatsApp/Telegram groups. Phase 2 can add 1-to-1 student-to-teacher questions tied to a course.

**Bulk "message selected participants"** (teacher picks students on the participants page and sends one message): **v1 as a notification**, not as chat. It is one of the most used teacher actions and maps to Kani's announcement + notification pipeline (send to a filtered group of students, no reply thread).

---

## 2. Notifications and notification preferences

**What it does.** Every system event that should reach a person (assignment graded, forum post, quiz submitted, course enrolment, badge, new login, backup failed) is a **message provider**. Each provider can be delivered by each **output (processor)**: web popup, email, mobile push (Airnotifier), SMS (new in 4.5/5.x). The admin sets defaults and locks per provider x output; users adjust what is not locked.

**Who.** All users receive; admins configure defaults; users set preferences at Preferences > Notification preferences (`public/message/notificationpreferences.php`).

**How the matrix works**

| Admin choice per provider x output | Meaning |
| --- | --- |
| Disallowed (`MESSAGE_DISALLOWED`) | Never sent through this output. |
| Permitted (`MESSAGE_PERMITTED`) | User decides; admin sets the default on/off. |
| Forced (`MESSAGE_FORCED`) | Always sent; user can't turn off. |

Defaults come from each plugin's `db/messages.php` (e.g. `public/lib/db/messages.php` has about 30 core providers like `newlogin`, `instantmessage`, `backup`, `coursecompleted`, `gradenotifications`, `insights`, `personalaccesstokenexpiry`). There are 16 `db/messages.php` files in core plugins (assign, forum, quiz, feedback, lesson etc.).

**Outputs (`public/message/output/`)**

| Output | What it does | Notes |
| --- | --- | --- |
| popup | Bell icon in the header, notifications page, unread badge | Always on. |
| email | Sends email; users may choose **digest** (one email per day) | Digest queue table `message_email_messages`, task `send_email_task`. |
| airnotifier | Push to the Moodle Mobile app via Moodle HQ's Airnotifier server | Needs registration with Moodle HQ; free tier limited, Premium "Moodle App plans" for branded apps. Settings: `airnotifierurl`, `airnotifieraccesskey`, `message_airnotifier/encryptnotifications`. |
| sms | Sends SMS through an SMS gateway (AWS SNS, Modica) | New in 4.5+; gateways in `public/sms/gateway/`. |

**Clean-up settings**: `messagingdeletereadnotificationsdelay` (default 1 week) and `messagingdeleteallnotificationsdelay` (default 1 month) remove old notifications by scheduled task. Good practice Kani should copy.

**Missing in Moodle (common complaints)**: no quiet hours, no per-course mute of notifications (only per-forum subscription), no web push for browsers (only the native app), no WhatsApp/Telegram, no delivery status per channel, emails are often caught as spam because each event sends one email.

**Component**: `public/message/`, `public/lib/classes/message/manager.php`, `public/message/output/*`.

**Kani verdict: v1.** Copy the provider x channel x lock idea. Channels: in-app (database + live via Reverb/SSE), email (with daily digest option), web push (PWA, VAPID), WhatsApp via WAHA. Add quiet hours and "critical" vs "normal" priority. CONFLICT WITH BRIEF: size (see In short), and WAHA is an unofficial WhatsApp Web bridge: Meta may ban the sending number, so WhatsApp must be best-effort with email/push as fallback and rate limits per number; consider the official WhatsApp Business Cloud API as an option for paying cloud customers.

---

## 3. Email digests and reply-by-email

| Feature | What it does | Component | Kani |
| --- | --- | --- | --- |
| Email digest for messages | User picks "digest" and gets one daily email of messages instead of one per message | `public/message/output/email/classes/task/send_email_task.php` | **v1** (daily digest of non-critical notifications; cuts email volume and spam scores) |
| Forum digests | Daily digest of forum posts (forum agent covers this) | `public/mod/forum/` | v1 for discussions |
| Inbound message processing | Users reply to a forum email and the reply is posted; or email files to "private files". Uses a mailbox plus signed per-user addresses (`messageinbound_*` tables) | `public/admin/tool/messageinbound/` | **later**. Needs IMAP mailbox and spoof protection; little used. |

---

## 4. Announcements (news forum)

**What it does.** Each course has an "Announcements" forum where only teachers post and every student is force-subscribed (emails/notifications go to all). Site-level "Site announcements" on the front page. Covered in detail by the forum research file.

**Kani verdict: v1** (already in brief). Kani should build announcements as their own simple model (course or site scope, audience filter by group, schedule time, pinned), sent through the notification pipeline, not as a special forum. This avoids Moodle's "forced subscription forum" workaround.

---

## 5. Matrix / communication rooms per course

**What it does.** The "communication" subsystem creates a chat room for each course (and optionally each group) in an external chat service, and keeps members in sync with enrolments. Providers: **Matrix** (creates rooms on a Synapse server via the Matrix API, users get Matrix accounts) and **Custom link** (just shows a link to e.g. a WhatsApp group or Teams channel on the course page).

**Who.** Teacher enables per course ("Communication" in course settings); admin configures providers.

**Settings**: `enablecommunicationsubsystem` is still under **Site admin > Development > Experimental** (`public/admin/settings/development.php` line 37, default off). Matrix needs homeserver URL and access token.

**Component**: `public/communication/`, `public/communication/provider/matrix/`, `public/communication/provider/customlink/`.

**Kani verdict: later (custom link: v1 as a simple course field).** A "course chat link" field (WhatsApp/Telegram group URL shown on the course page) is cheap and matches how the region works. Full Matrix integration is still experimental in Moodle itself.

---

## 6. SMS subsystem

**What it does.** Central SMS gateway configuration (AWS SNS, Modica) used by MFA (SMS one-time codes, `public/admin/tool/mfa/factor/sms/`) and by the SMS notification output. Logs every SMS sent (`sms_messages`, with a flag for sensitive content like codes).

**Component**: `public/sms/`, `public/message/output/sms/`.

**Kani verdict: later.** In Iraq SMS gateways are expensive and unreliable for bulk; WhatsApp reaches more students. Keep the channel abstraction so an SMS channel (local Iraqi providers such as Korek/Asiacell aggregators) can be added later, mainly for OTP login.

---

## 7. Calendar

**What it does.** A month/day/upcoming view of everything with a date. Events come from two places: activity dates (assignment due, quiz open/close, forum due, lesson deadlines, created automatically by each module) and manually created events.

| Event type | Who creates | Who sees |
| --- | --- | --- |
| Site | Admin | Everyone |
| Category | Category manager | Users in courses of that category |
| Course | Teacher | All participants |
| Group | Teacher | Group members |
| User | Anyone | Only that user |
| Action events (`type = 1`) | Modules | Students; they drive the **Timeline block** on the Dashboard ("what is due next", with overdue, next 7/30 days, sorted by `timesort`) |

**Other features**

| Feature | Detail | Kani |
| --- | --- | --- |
| Repeating events | Weekly repeats (`repeatid`) | later |
| Export iCal | Personal URL with token, choose events and time range (`enablecalendarexport`, `calendar_exportlookahead`, `calendar_exportlookback`, `calendar_exportsalt`) | **v1** (one read-only iCal feed per user so students see deadlines in Google/Apple calendar; cheap and highly valued) |
| Import / subscribe | Import .ics file or subscribe to a URL polled every hour/day/week (`event_subscriptions`) | later |
| Upcoming events block, Timeline block, Calendar block | Dashboard widgets | **v1** (timeline / "due soon" list) |
| Calendar type | Gregorian is the only core type (`public/calendar/type/gregorian`); plugins exist for Hijri/Persian | later; Kani should store UTC and format per locale. Hijri display may be wanted by some Arabic users: later |
| Week start day, 12/24h time | `calendar_startwday`, `calendar_site_timeformat` | v1 as locale settings (week starts Saturday or Sunday in Iraq; 24h, Western digits) |
| Location field | Free text | later |

**Component**: `public/calendar/`, `public/calendar/lib.php` (constants `CALENDAR_EVENT_SITE` etc.), `public/blocks/timeline/`.

**Kani verdict: v1 for a deadline view and iCal export; later for manual events, groups, repeats and imports.** CONFLICT WITH BRIEF: not listed in v1, but a "what's due" view is the student's main daily screen.

---

## 8. Blogs

**What it does.** Each user has a personal blog; entries can be associated with a course or activity, tagged, commented, and published as "yourself (draft)", "anyone on this site" or "anyone in the world". External blogs (RSS) can be imported into a user's blog. Blog visibility level: world, site, users who share a course, nobody (`bloglevel`).

**Component**: `public/blog/`, stored in the generic `post` table with `module='blog'`.

**Kani verdict: never.** Very little use in universities; public blogs are a spam magnet (Moodle sites get blog spam, which is why `public/admin/tool/spamcleaner` exists).

---

## 9. Notes (teacher notes about students)

**What it does.** Teachers write notes about a student: **personal** (only the author), **course** (teachers of the course), **site** (all teachers on the site). Used for "student was absent, called parents" style records. Stored in the same `post` table with `module='notes'`.

**Component**: `public/notes/`; `enablenotes` setting.

**Kani verdict: later.** Useful for advisers but carries privacy duties (students can request their data). Simple to add later as a proper `student_notes` table.

---

## 10. Comments

**What it does.** A generic "comment on anything" widget: used by the Comments block on course pages, blog entries, assignment submission comments (student-teacher thread on a submission), database and glossary entries, learning plan competencies.

**Component**: `public/comment/`, table `comments` (polymorphic: `contextid + component + commentarea + itemid`). Setting `usecomments`.

**Kani verdict: v1 only for assignment submission comments** (private thread between student and grader on one submission, which teachers use a lot). Build it as a specific `submission_comments` table, not a generic polymorphic one.

---

## 11. Events API and logging

**What it does.** Every action in Moodle fires an **event** object (637 event classes in core, 260 in `public/lib/classes/event/`). Events have fixed fields: name, component, action, target, CRUD letter, educational level (teaching / participating / other), context, user, related user, course, and an `other` JSON blob. Events are then:

1. Sent to **observers** (plugins react, e.g. completion, badges, notifications, Event Monitor rules).
2. Written by **log stores** (`public/admin/tool/log/store/`).

| Log store | What it does | Settings |
| --- | --- | --- |
| Standard log | Writes each event as one row in `logstore_standard_log` | `logguests`, `jsonformat`, `buffersize` (default 50 rows per insert batch), **`loglifetime` default 0 = never delete** |
| External database log | Writes events into a table in another database (MySQL, Postgres, Oracle, SQL Server) for BI tools | `dbdriver`, `dbhost`, `dbtable`, `includelevels`, `includeactions`, `logguests` |
| Legacy log | Removed as a store; the old `log` table remains in install.xml | none |

**Who uses the logs**

- Teachers: course **Logs report** (filter by user, activity, date, action), **Live logs** (last hour), **Activity report** (views per activity), **Course participation report**, **"Last access to course"** on participants page.
- Admins: site logs, config change report (`config_log`), task logs (`task_log`), security investigations ("who changed this grade?").
- Analytics, completion "has viewed" and many reports read the log.

**Retention.** The clean-up task (`public/admin/tool/log/store/standard/classes/task/cleanup_task.php`, runs daily around 04:00) deletes in one-day chunks for at most 5 minutes per run. Because the default is "never delete", most Moodle sites have tens to hundreds of millions of rows; this table is routinely the largest in the database (often 50 to 90 percent of DB size) and backups, upgrades and reports get slow. Turning on retention after years means weeks of slow chunked deletes and big table bloat on PostgreSQL (needs VACUUM FULL or pg_repack to give space back).

**Event monitoring (`public/admin/tool/monitor/`)**: users or teachers create rules like "notify me when there are more than 10 failed logins in 1 hour" or "when a file is uploaded in this course", and subscribe to them. **Kani: later.**

**Kani verdict: v1** for an activity log with: login/logout, course view, content view, assignment submit, quiz attempt start/submit, grade change (grade history is separate and covered by the gradebook), enrolment change, admin setting change. Monthly partitions, retention setting (default 13 months, so a full academic year plus a term is always kept), and a teacher "last access" per student. No external DB log store; offer CSV export and a read-only DB role for BI instead.

---

## 12. Analytics (Learning analytics, predictive models)

**What it does.** Machine-learning models run on log and completion data to predict things and notify teachers ("insights"):

| Model (`public/lib/db/analytics.php`) | Prediction | Default |
| --- | --- | --- |
| Students at risk of dropping out (`course_dropout`) | Uses indicators like "any write action", "cognitive depth", "social breadth" per activity; needs training on finished courses | Off; must be trained |
| No teaching | Course starts soon with no teacher or no students | On (static rule) |
| Upcoming activities due | Reminds students of due work | On (static rule) |
| No access since course start | Student never entered the course | On |
| No recent accesses | Student hasn't accessed for a while | On |

Teachers see "Insights" with suggested actions (message student, view outline, mark as useful/not useful). Admin manages models in `public/admin/tool/analytics/` (create, evaluate, train, export/import). The ML backend is Python only in 5.3 (`public/lib/mlbackend/python`), meaning a separate Python package on the server; the old PHP backend is gone.

**Reality.** Very few institutions use the trained dropout model: it needs several finished, well-structured courses with completion tracking, and its accuracy is often low. The static "rule" models are what people actually get.

**Kani verdict: later**, and as rules, not ML. In v1, a teacher view "students who have not opened the course / not submitted / no access in 14 days" built from the activity log covers 90 percent of the value. Predictive AI can be part of the paid AI service later, with teacher-only output.

---

## 13. AI subsystem (Moodle 4.5+, extended in 5.x)

**What it does.** A pluggable layer between Moodle features and external AI models.

| Piece | What it is | In 5.3.2 |
| --- | --- | --- |
| **Providers** (`public/ai/provider/`) | Connections to AI services, each with API key and model settings; several instances allowed, ordered | OpenAI, Azure AI, Anthropic, Gemini, AWS Bedrock, DeepSeek, Ollama (self-hosted) |
| **Actions** (`public/ai/classes/aiactions/`) | Standard tasks | Generate text, Generate image, Summarise text, Explain text |
| **Placements** (`public/ai/placement/`) | Where users trigger actions | Text editor (TinyMCE: generate text / image into the editor) and Course assistance (summarise or explain the current page, in a drawer) |
| **Policy acceptance** | Each user must accept the site AI usage policy once before first use (`ai_policy_register`); admin report of acceptances | Yes |
| **Usage log** | Every call is logged with user, course, context, provider, model, prompt tokens, completion tokens, success/error; full prompt and response kept per action type; admin can open an action's detail | Yes (`ai_action_register` + `ai_action_*`) |
| **Rate limits** | Site-wide requests per hour and per-user requests per hour, per provider instance | Yes |
| **Course / activity switch** | "Allow AI tools for this course" (`course.enableaitools`) and per-activity "Allow AI tools in this activity" with chosen actions | Yes (`public/course/moodleform_mod.php` line 682) |
| **Watermark** | Images can be marked "Generated by AI" (`contentwatermark`) | Yes |
| **Capabilities** | Per placement action, e.g. `aiplacement/editor:generate_text`, `aiplacement/courseassist:summarise_text` | Yes |

**Who.** Teachers (editor placement while writing content), students (course assistance: summarise / explain a page), admins (providers, limits, reports).

### Moodle's AI vs Kani's AI decision

| Question | Moodle 5.3 | Kani (brief) | Comment |
| --- | --- | --- | --- |
| Where does AI run? | Site calls the AI vendor directly with the site's API key | BadinanSoft AI service, called with a key per university | Kani keeps vendor keys and prompt engineering in one place; universities don't manage OpenAI billing. |
| Is it in the open-source core? | Yes, all providers in core (GPL) | No; core has only a client/interface, service is paid | Moodle's design shows the core needs a clean **provider interface** anyway. Kani should ship an interface in core so self-hosters could plug in their own (e.g. Ollama) later, even if BadinanSoft's is the default. Decide this explicitly: it affects AGPL community goodwill. |
| Human approval | **None**. Generated text goes into the editor; the user may or may not edit; summaries go straight to students | Teacher approves every output; AI never changes grades or content by itself | Kani's rule is stricter and should stay. Moodle's student-facing "summarise this page" has no teacher check: Kani should not offer student-facing generation in v1. |
| Data protection | Prompts and full responses stored in the site DB; vendor data use depends on vendor | Service never stores or trains on student data | Kani still needs a **local log** in the university DB: who asked, what action, tokens, approved/rejected, by whom. Store the approved output with the content, not the raw prompt with student text. |
| Policy acceptance | Yes, per user, once | Not specified | Copy for teachers (and students if any student-facing action is added). |
| Cost control | Per-hour rate limits per site and per user | Paid per university | Copy: per-teacher daily quota plus per-university monthly quota; show usage to admin. |
| Course-level switch | Yes, course and activity | Not specified | Copy: admin site switch, course switch (teacher), and per-feature toggles. |
| Actions | Generic text/image/summary/explain | Question drafts from PDFs, essay grading suggestions, summaries, Kurdish text tools | Kani's actions are more task-specific and more valuable to teachers. Essay grading suggestions must land in the grading queue as a suggestion, never as a grade. |

**Kani verdict: later (paid service; not in v1 list).** For v1, reserve the database tables and the "AI drafts, teacher approves" states (draft, approved, rejected) so the service plugs in without migrations.

---

## 14. Web services, external functions and REST APIs

**What it does.** Exposes Moodle functions to other systems and to the Moodle mobile app.

| Feature | Detail |
| --- | --- |
| External functions | About 760 functions declared in `db/services.php` files (542 in `public/lib/db/services.php`), e.g. `core_user_create_users`, `core_course_get_contents`, `mod_assign_save_submission`. Each has typed parameters and return structures. Also used by Moodle's own JavaScript (AJAX). |
| Protocols | REST (`public/webservice/rest/`, XML or JSON output) and SOAP (`public/webservice/soap/`). XML-RPC was removed. |
| Services | Groups of functions (`external_services`), built-in (e.g. "Moodle mobile web service") or custom; can be limited to authorised users with IP restriction and expiry. |
| Tokens | Per user per service (`external_tokens`), created by admin or by the user via the mobile login; optional IP restriction and valid-until. |
| New in 5.x: routed REST API | Modern routes under `/api/rest/v2/...` defined by PHP attributes (`#[route]`), with an **OpenAPI/Swagger** description (`public/admin/classes/route/controller/swagger_controller.php`). Few endpoints yet (user preferences, question bank, templates, OAuth2 client admin). |
| New in 5.x: OAuth 2 server | Moodle can act as an OAuth 2 authorisation server for third-party apps: authorization code with PKCE, client credentials (machine-to-machine), scopes, secrets with expiry (`oauth2_server_*` tables). |
| New in 5.x: Personal access tokens | Users create named tokens with scopes and expiry, get notified on creation and before expiry (`rest_api_tokens`, providers `personalaccesstokencreated`, `personalaccesstokenexpiry`). |
| Documentation | Admin "API documentation" page lists every function with parameters (`public/webservice/wsdoc.php`). |

**Kani verdict: v1 internal only, public API later.** Inertia means Kani's UI does not need a public API. SIS sync is in v1 and should use a **small, versioned REST API with scoped tokens** (Laravel Sanctum or Passport) for the SIS integration only. A full public API with OpenAPI docs and an OAuth server is later (needed for a future Flutter app and partner integrations). Copy Moodle 5.x's newer ideas (scoped, expiring, named personal tokens with expiry notifications), not the old `external_tokens` design.

---

## 15. Moodle mobile app support

**What it does.** `public/admin/tool/mobile/` turns on the mobile web service and configures the official Moodle App: login type (in-app, browser, embedded browser), QR-code login, auto-logout, minimum app version, disabled features, custom menu items, custom language strings, branding, smart app banners on the website, offline file download types. Push via Airnotifier (section 2). Branded custom apps are a paid Moodle HQ service.

**Kani verdict: never for the Moodle App; v1 PWA instead.** The brief decides PWA only in phase 1. The useful ideas to copy into the PWA: QR-code login from desktop to phone, "minimum app version" (force-refresh the service worker), offline download of course files (later).

---

## 16. Payments

**What it does.** Sell course enrolment ("Enrolment on payment", `public/enrol/fee/`). Admin creates **payment accounts** (e.g. per faculty), adds **gateways** per account, and the enrolment method sets cost and currency. Core gateway: **PayPal only** (`public/payment/gateway/paypal/`); Stripe, Razorpay etc. are third-party plugins. Payments report per account.

**Kani verdict: never for universities in v1; later for the training-centre market.** Iraqi universities collect fees through their own finance/SIS systems, not per course online. When Kani enters private schools and training centres, add gateways used in Iraq (FIB, ZainCash, Qi Card/FastPay) behind a gateway interface. PayPal is not usable in Iraq.

---

## 17. RSS feeds

**What it does.** Moodle publishes RSS feeds for forums, glossaries, databases and blogs (per-user secret key in `user_private_key`); the "Remote RSS feeds" block shows external feeds on a course page (`block_rss_client`). Setting `enablerssfeeds` (default off).

**Kani verdict: never** for publishing (iCal and notifications cover it); **later** for an "external feed" widget if requested.

---

## 18. Portfolios

**What it does.** Export content (forum posts, assignment submissions, glossary entries) to an external portfolio: file download, Google Drive, Flickr, Mahara (via MNet). Off by default (`enableportfolios`).

**Kani verdict: never.** "Download my submission" covers the need.

---

## 19. Moodle Network (MNet)

**What it does.** Old (2007) XML-RPC system for single sign-on and enrolment between Moodle sites and Mahara: users "roam" from one site to another, remote enrolments, shared logs (`mnet_*` tables, 11 of them). Off by default (`mnet_dispatcher_mode = off`). Moodle has been replacing it with LTI and OAuth.

**Kani verdict: never.** Kani's one-database-per-university rule and SSO (SAML/OIDC, later) cover this.

---

## 20. Other related admin features

| Feature | What it does | Component | Kani |
| --- | --- | --- | --- |
| Config change log | Who changed which admin setting, old and new value | `config_log` table, report `public/report/configlog/` | **v1** (part of activity log, `admin.setting_changed`) |
| Scheduled task log | Every cron task run with timing, DB reads/writes, output | `task_log` | **v1** via Laravel Horizon / queue monitoring, not a custom table |
| User devices | Registered phones for push | `user_devices` | **v1** as `push_subscriptions` (web push endpoints) |
| Message to all users / bulk user actions | Admin sends a message to selected users | `public/admin/user/user_bulk_message.php` | **v1** as site announcement with audience filter |

---

## Summary table

| Feature | Verdict | Note |
| --- | --- | --- |
| Private 1-to-1 messaging | later | Moderation and privacy cost; region uses WhatsApp |
| Group conversations | later | Ties to groups; after discussions |
| Contacts, requests, blocking, privacy | later | Only needed with chat |
| Teacher "message selected participants" | v1 | As a notification/announcement, no replies |
| Notifications (provider x channel matrix) | v1 | CONFLICT WITH BRIEF: bigger than it looks |
| In-app notifications (bell) | v1 | With live update |
| Email notifications + daily digest | v1 | Digest reduces spam flags |
| Web push (PWA) | v1 | VAPID, per-device subscriptions |
| WhatsApp via WAHA | v1 | Best effort; ban risk; fallback channel required |
| SMS | later | Only for OTP later |
| Quiet hours, priority | v1 | Missing in Moodle, cheap to add |
| Reply by email | later | Needs mailbox and anti-spoofing |
| Announcements | v1 | Own model, not a forced forum |
| Course chat link (custom link) | v1 | One field on course |
| Matrix rooms | later | Experimental in Moodle |
| Calendar: deadlines / timeline | v1 | CONFLICT WITH BRIEF: missing, students need it |
| iCal export | v1 | Cheap, high value |
| Manual site/course/group/user events | later | After v1 |
| iCal import / subscriptions | later | Low use |
| Repeating events, Hijri calendar | later | Locale formatting only in v1 |
| Blogs | never | Low use, spam |
| Teacher notes on students | later | Privacy duties |
| Generic comments | never | Use specific tables |
| Assignment submission comments | v1 | Specific table |
| Activity log | v1 | Partitioned monthly, retention default 13 months |
| External DB log store | never | CSV export / read-only role instead |
| Teacher logs and "last access" reports | v1 | Filtered by course, user, date |
| Live logs | later | Nice to have |
| Event monitoring rules | later | Admin security alerts |
| Config change log | v1 | Part of activity log |
| Predictive analytics (ML) | later | Rules first; ML via paid AI later |
| Inactive-student rules | v1 | Simple queries on activity log |
| AI subsystem | later | Paid service; reserve tables and approval states in v1 |
| AI policy acceptance, quotas, usage log | later | Copy from Moodle when AI ships |
| External functions / SOAP | never | Not needed with Inertia |
| SIS sync API (scoped tokens) | v1 | Small versioned REST API |
| Public REST API + OpenAPI + OAuth server | later | For Flutter app and partners |
| Personal access tokens | later | Copy Moodle 5.x design |
| Moodle mobile app support | never | PWA instead |
| QR login to PWA | later | Good idea from tool_mobile |
| Payments / enrolment on fee | never (v1); later for training centres | Iraqi gateways (FIB, ZainCash, Qi Card) |
| RSS | never | iCal and notifications instead |
| Portfolios | never | Download covers it |
| MNet | never | Obsolete |
