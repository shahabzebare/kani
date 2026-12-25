# Dashboard and deadlines

Spec ID: 052 | Status: Draft | Version scope: v1 | Depends on: 002 (roles), 003 (enrolment, `course_members`), 004 (groups), 010 (courses, activities, visibility), 013 (completion, for progress), 020 (assignment effective dates, `assignment_overrides`), 021 (needs-grading rule), 032 (quiz effective open and close, `quiz_overrides`), 033 and 034 (attempts, manual grading), 050 (notifications), 051 (announcements, unread counts), 061 (site settings).

## Summary

The dashboard is the first page after sign-in. Students see what is due across all their courses (overdue first), recent announcements, and their courses with a star, search and a progress bar. Teachers see what is waiting to be graded and what is coming up in the courses they teach. A full deadlines page lists every deadline with filters, and each user gets a private iCal feed URL (secret token) so deadlines appear in Google, Apple or Outlook calendars. Deadlines are computed live from assignment and quiz dates with per-student extensions and overrides; Kani keeps no copied calendar table. This spec also schedules the quiz "opens soon" reminders and the weekly "week ahead" digest.

## Users and roles

| Role | Dashboard |
| --- | --- |
| student | "Due soon" timeline, recent announcements, my courses (star, hide, search, progress), deadlines page, iCal feed |
| teacher | Everything a student sees for courses where they study (if any), plus "To grade" and "Upcoming in my courses"; iCal feed includes teaching deadlines |
| assistant | Same as teacher, limited to their own groups when `assistants_see_all_groups` is off; "To grade" only when `assistants_can_grade` is on |
| org_manager | My courses (courses they teach or study), recent announcements; a link to the org unit course list (010) instead of per-course widgets |
| org_viewer | Recent announcements and a link to reports (062) |
| registrar | Recent announcements, SIS sync status tile (005) |
| site_admin | Recent announcements, system tiles (queue health, WhatsApp gateway status from 050, failed deliveries count) |
| guest | No dashboard (redirect to sign-in) |

## User stories

### US-1 (P1) See what is due across all my courses
As a student, I want one list of everything I still have to do, soonest first, so that I never miss a deadline.

Acceptance scenarios:
1. Given it is `2027-03-01 10:00` Asia/Baghdad and Hevi is an active student in CS201, MATH102 and ENG105, with: Essay 1 (ENG105) due `2027-03-02 23:59`, not submitted; Lab 3 (CS201) due `2027-03-05 12:00`, submitted; Quiz 2 (MATH102) open `2027-03-03 09:00`, close `2027-03-03 10:00`, no attempt; When she opens the dashboard, Then "Due soon" shows Essay 1 ("Due tomorrow, 23:59", action "Add submission") and Quiz 2 ("Opens Wed 03/03 09:00", action "Attempt quiz", shown greyed as not yet actionable), and Lab 3 is not shown because it is submitted.
2. Given Hevi has an extension on Essay 1 to `2027-03-04 23:59`, When she opens the dashboard, Then Essay 1 shows her extended date with the label "Extended".
3. Given Homework 2 (CS201) was due `2027-02-27 23:59` with cut-off `2027-03-03 23:59` and Hevi has not submitted, When she opens the dashboard on `2027-03-01`, Then Homework 2 is listed first under "Overdue" in the warning colour "Overdue by 1 day 10 hours" with action "Add submission".
4. Given Homework 1 was due `2027-02-20 23:59` with cut-off `2027-02-22 23:59` and was never submitted, When she opens the dashboard on `2027-03-01`, Then Homework 1 is not listed, because it can no longer be submitted.
5. Given Quiz 2 closed at `2027-03-03 10:00` and Hevi never attempted it, When she opens the dashboard at `2027-03-03 10:01`, Then Quiz 2 is no longer listed.

### US-2 (P1) Filter, sort and search the timeline
As a student, I want to choose the time range and group the list by course so that I can plan my week.

Acceptance scenarios:
1. Given 14 open deadlines in the next 6 months, When Hevi picks "Next 7 days", Then only items due in the next 7 days plus all overdue items are shown, and her choice is remembered on her next visit.
2. Given the same, When she picks "Sort by course", Then items are grouped under each course (course order: by name), each group showing the 5 soonest items with "Show more".
3. Given she types "lab" in the timeline search, Then only items whose activity title or course name contains "lab" (case- and script-insensitive normalisation as in 051 FR-047) are shown.

### US-3 (P1) See recent announcements
As a student, I want the latest announcements from all my courses and my faculty on the dashboard so that I do not have to open every course.

Acceptance scenarios:
1. Given 9 announcements visible to Hevi were published in the last 14 days, 3 unread, When she opens the dashboard, Then the "Announcements" card shows the 5 newest, unread first and bold, each with its source (course short code, "College of Engineering" or the university name), and a "View all (9)" link.
2. Given an urgent announcement is unread, Then it is pinned to the top of the card with an "Urgent" label until read.

### US-4 (P1) My courses with star, hide, search and progress
As a student, I want my courses as cards I can star, search and hide so that this term's courses are easy to reach.

Acceptance scenarios:
1. Given Hevi has 7 courses (5 this term, 2 last term), When she opens the dashboard, Then "My courses" shows the 5 in-progress courses by default (grouping "In progress"), sorted by last accessed, each card with course name, short code, teacher name(s), next deadline and progress.
2. Given she stars MATH102, Then MATH102 moves to the first position and appears in the "Starred" grouping.
3. Given she hides ENG099 (a finished bridging course), Then it disappears from all groupings except "Hidden", from which she can unhide it.
4. Given she types "math" in course search, Then only courses whose name or code contains "math" are shown.
5. Given CS201 tracks completion with 20 trackable activities and Hevi completed 13, Then the CS201 card shows a progress bar "65%"; Given ENG105 has no completion tracking, Then its card shows no progress bar.

### US-5 (P1) Teacher: what needs grading
As a teacher, I want to see how many submissions and quiz answers wait for my grading so that I grade in time.

Acceptance scenarios:
1. Given Dr. Azad teaches CS201 where "Lab 3" has 65 submissions needing grading (021 FR-003) and "Midterm" has 40 essay answers needing manual grading (034), When he opens the dashboard, Then "To grade" shows "Lab 3 · CS201 · 65 to grade" and "Midterm · CS201 · 40 answers to grade", sorted by the oldest waiting submission first, each linking to the grading queue.
2. Given assistant Shilan can grade only her groups Lab A and Lab B (`assistants_can_grade` on, `assistants_see_all_groups` off), When she opens the dashboard, Then counts include only students in Lab A and Lab B.
3. Given `assistants_can_grade` is off in a course, Then that course contributes nothing to Shilan's "To grade".

### US-6 (P1) Teacher: upcoming in my courses
As a teacher, I want to see deadlines in my courses for the next 14 days with submission progress so that I can remind students.

Acceptance scenarios:
1. Given "Essay 1" in ENG105 is due `2027-03-02 23:59` and 41 of 60 active students have submitted, When the teacher opens the dashboard on `2027-03-01`, Then "Upcoming in my courses" shows "Essay 1 · ENG105 · due tomorrow 23:59 · 41/60 submitted" with a link to the grading queue filtered "Not submitted".
2. Given 3 students have extensions beyond the default due date, Then the row shows "3 extensions" as a secondary note.

### US-7 (P1) Deadlines page
As a student, I want a full page of all deadlines, including past ones, so that I can check what I submitted and what I missed.

Acceptance scenarios:
1. Given Hevi opens `/deadlines`, Then she sees deadlines grouped by day in her time zone ("Today", "Tomorrow", then weekday and date), with filters: course, type (assignment, quiz), status (to do, submitted, missed), range (past 30 days, next 7, 30, 90, 180 days).
2. Given filter status "Missed", Then she sees items whose effective cut-off or close time has passed with no submission or attempt, marked "Missed".
3. Given she taps an item, Then she lands on the activity page.

### US-8 (P1) Subscribe to my deadlines in my calendar app
As a student, I want a calendar link that I add once to Google Calendar so that my phone shows Kani deadlines.

Acceptance scenarios:
1. Given Hevi opens Deadlines > "Add to calendar", When she presses "Create my calendar link", Then Kani shows `https://kani.uoz.edu.krd/ical/<43-character token>.ics` with "Copy", "Open in Google Calendar" and "Open in Apple Calendar" buttons and instructions in her locale.
2. Given Google Calendar fetches the URL, Then it receives `text/calendar` with one VEVENT per deadline from 5 days ago to 365 days ahead, each with a stable UID, summary such as "ENG105: Essay 1 (due)", start and end at the effective due time in UTC, a description with the link, and no grades.
3. Given Hevi presses "Reset link", Then the old URL returns HTTP 404 from then on and a new URL is shown; the reset is audited.
4. Given Hevi's account is suspended, Then her feed URL returns HTTP 404.
5. Given the same URL is requested 61 times within one hour, Then the 61st request returns HTTP 429 with `Retry-After`.

### US-9 (P2) Quiz opens soon reminders
As a student, I want a reminder before a quiz opens so that I am ready on time.

Acceptance scenarios:
1. Given Quiz 2 opens `2027-03-03 09:00` for Hevi and she has no finished attempt, When the reminder job runs at `2027-03-02 09:00`, Then she receives `quiz.open_soon` ("Quiz 2 (MATH102) opens tomorrow at 09:00") in-app and push; and at `2027-03-03 08:00` a second one ("opens in 1 hour"), never by WhatsApp for the 1-hour reminder.
2. Given the teacher moves the open time to `2027-03-04 09:00` after the 24-hour reminder was sent, Then a new 24-hour reminder is sent on `2027-03-03 09:00` (the reminder key includes the open time), and 032's `quiz.time_changed` informs students of the change.
3. Given Rawa has a user override opening Quiz 2 at `2027-03-03 11:00`, Then her reminders are at `2027-03-02 11:00` and `2027-03-03 10:00`.

### US-10 (P2) The week ahead
As a student, I want one message on Saturday morning listing everything due in the coming week so that I can plan.

Acceptance scenarios:
1. Given Hevi has 4 deadlines between `2027-03-06 08:00` and `2027-03-13 08:00`, When the job runs on Saturday `2027-03-06 08:00` Asia/Baghdad, Then she receives one `deadlines.week_ahead` notification (in-app, email; listed by day, Western digits).
2. Given Karwan has no deadlines that week, Then he receives nothing.

### US-11 (P3) Month view of deadlines
As a student, I want a month grid with dots on days that have deadlines so that I can see busy weeks.

Acceptance scenarios:
1. Given March 2027, When Hevi switches the deadlines page to "Month", Then she sees a 7-column grid starting on the university's week start day (default Saturday), days with deadlines marked with a count, and tapping a day lists its items.

## Functional requirements

### Deadline items (shared source of truth)

- FR-001 Deadline items MUST be produced by one Query Builder class `DeadlineQuery` (per user) that unions, for courses where the user is an active member: assignment due items (effective due from 020 `withEffectiveDates()`), quiz open items and quiz close items (effective open and close from 032 `ResolveEffectiveQuizSettings` logic in SQL). No dates are copied into a separate events table.
  - Kani differs: Moodle copies activity dates into the `event` table (`assign_update_events()`, `quiz_update_events()`), creating per-user and per-group override events that each module must keep in sync; the research found this a source of stale data (database 06, problem 13).
- FR-002 Each item MUST carry: kind (`assignment_due`, `quiz_open`, `quiz_close`), activity id and title, course id, short code and name, effective time (`timestamptz`), `is_extended` (a user or group override changed the time), effective cut-off (assignments) or close (quizzes), status for the user (see Business rules), `actionable` (boolean) and action label and URL.
- FR-003 Items MUST be excluded when: the course is hidden or archived for students, the activity is not visible to the user (010 visibility and 013 access rules), the membership is not active, the activity has no relevant date (assignment without due date, quiz without open or close time).
  - Moodle: `notification_helper::get_users_within_assignment()` skips users whose due date is empty; `mod_assign_core_calendar_is_event_visible()` and `uservisible` checks in `export_execute.php`.
- FR-004 For the "Due soon" timeline (student view) an item MUST be removed once done: assignment status `submitted` (or graded); quiz with a finished attempt and no attempts left; activity completion state complete (013) when completion is tracked.
  - Moodle: `mod_assign_core_calendar_provide_event_action()` returns null when the submission status is `submitted` or completion is not incomplete ("we want to remove the event from the Dashboard entirely"); `mod_quiz_core_calendar_provide_event_action()` returns null when the quiz is closed, the user is not a participant, or any attempt exists.
- FR-005 An assignment item MUST be `actionable` when 020 `can_save` is true for the user; a quiz open item is `actionable` only when `now >= effective open`; items not actionable are shown greyed with a reason ("Opens Wed 09:00").
  - Moodle: the action's `actionable` flag (`is_any_submission_plugin_enabled() && can_edit_submission()` for assign; `timeopen > time()` makes quiz not actionable).
- FR-006 Teachers and assistants MUST NOT see "Due soon" items for courses where they are staff (only courses where they are students).
  - Moodle: provide_event_action returns null for non-participants ("This will filter out the events for teachers").

### Student dashboard

- FR-007 The dashboard MUST show, in this order on phones: "Due soon", "Announcements", "My courses". On wide screens (Classic and Modern), "Due soon" and "Announcements" sit in a side column next to "My courses".
- FR-008 "Due soon" MUST support filters `overdue`, `next7days`, `next30days` (default), `next3months`, `next6months`, `all`; `all` and every `next*` filter also show overdue items (looked back at most 14 days). Sort `by_date` (default) or `by_course`. The choice MUST be saved per user.
  - Moodle: `block_timeline` filters with `daysoffset = -14` for `all` and `overdue`, `dayslimit` 7, 30, 90, 180; default `BLOCK_TIMELINE_FILTER_BY_30_DAYS`; sort `sortbydates` or `sortbycourses`; preferences `block_timeline_user_filter_preference`, `block_timeline_user_sort_preference` (`public/blocks/timeline/lib.php`, `js/esm/src/Timeline.tsx`).
- FR-009 "Due soon" MUST show at most 5 items per page by default (user can choose 5, 10, 25) with "Show more" using keyset pagination on (effective time, kind, activity id).
  - Moodle: `BLOCK_TIMELINE_ACTIVITIES_LIMIT_DEFAULT = 5`; `core_calendar\local\api::get_action_events_by_timesort()` limit 1 to 50 with `aftereventid` cursor.
- FR-010 "Announcements" MUST show the 5 newest announcements visible to the user (051) published in the last 14 days, unread first (urgent unread pinned on top), then by `published_at` desc, with a "View all" link to an announcements page across all sources.
- FR-011 "My courses" MUST list courses where the user has an active membership, with groupings: `in_progress` (default), `future`, `past`, `starred`, `all` (excluding hidden), `hidden`; sorts: `last_accessed` (default), `name`, `start_date`; views: cards (default on wide screens) and list (default on phones); page sizes 12 (default), 24, 48, all. Choices saved per user.
  - Moodle: `block_myoverview` groupings `all`, `inprogress`, `future`, `past`, `favourites`, `hidden`, `allincludinghidden`, sorts `title`, `lastaccessed`, `shortname`, `startdate`, views `card`, `list`, `summary`, paging 12/24/48/96/all (`public/blocks/myoverview/lib.php`).
- FR-012 Course classification MUST be: `past` when the course is archived, or its end date plus `courses.grace_days_after` (default 0) is before today, or the user's course completion is complete; `future` when its start date minus `courses.grace_days_before` (default 0) is after today; otherwise `in_progress`. Dates compare in the site time zone at day granularity.
  - Moodle: `course_classify_for_timeline()` with `coursegraceperiodafter`, `coursegraceperiodbefore` (`public/course/lib.php`).
- FR-013 Users MUST be able to star and unstar, and hide and unhide, any of their courses. Starred courses sort first within any grouping and sort.
- FR-014 Each course card MUST show: course name (in the user's locale when the course has a localised name), short code, up to 2 teacher names (then "+1"), term label, course colour or image, progress (FR-015) when available, unread announcements count, and the next deadline title and time.
- FR-015 Progress MUST be `floor(completed / trackable * 100)` where trackable = activities with completion tracking visible to the user, completed = those the user has completed (013); 100 when course completion is complete; not shown when completion is off or trackable = 0.
  - Moodle: `\core_completion\progress::get_course_progress_percentage()` returns null when completion is disabled, the user is not tracked or no modules support completion; returns 100 when the course is complete (`public/completion/classes/progress.php`). Kani differs: floor to an integer for display.
- FR-016 Course search MUST match name and short code, normalised (051 FR-047), on the client when the user has at most 100 courses, otherwise on the server.

### Teacher dashboard

- FR-017 "To grade" MUST list, for courses where the user is teacher (or assistant with `assistants_can_grade`), each assignment with needs-grading count > 0 (021 FR-003) and each quiz with answers awaiting manual grading > 0 (034), limited to groups the user may grade, sorted by the oldest waiting submission time, at most 10 rows with "View all".
  - Moodle: grading-due action events (`ASSIGN_EVENT_TYPE_GRADINGDUE`) with `itemcount = count_submissions_need_grading()`, actionable only when `can_grade()` and after `allowsubmissionsfromdate` (`mod_assign_core_calendar_provide_event_action()`).
- FR-018 "Upcoming in my courses" MUST list deadlines in the next 14 days of courses the user teaches with "submitted / active students" counts (within the user's groups for limited assistants), extension count, and a link to the grading queue filtered "Not submitted".
- FR-019 Teacher counts MUST be computed by one aggregate query per widget (not per course or per assignment).

### Deadlines page and month view

- FR-020 `/deadlines` MUST list items from `DeadlineQuery` including done and missed ones, grouped by local day, with filters: course (multi-select), kind, status (`to_do`, `submitted`, `missed`, `all`), range (`past30days`, `next7days`, `next30days` default, `next3months`, `next6months`), and text search.
- FR-021 The page MAY offer a month grid (P3) that starts on `calendar.week_start` (site setting, values `saturday`, `sunday`, `monday`; default `saturday`, see Open questions).

### iCal feed

- FR-022 Each user MAY have one active feed token. Creating it MUST generate 32 random bytes encoded base64url (43 characters); Kani MUST store its SHA-256 hash for lookup and an encrypted copy (Laravel encrypted cast) so the user can view and copy the URL again later.
  - Kani differs: Moodle's token is `sha1(userid . password hash . calendar_exportsalt)` (`calendar_get_export_token()` in `public/calendar/lib.php`); the URL also carries `userid`; the token cannot be revoked on its own and changes silently when the password changes, breaking subscriptions.
- FR-023 `GET /ical/{token}.ics` MUST: look up by hash (constant-time comparison), return 404 for unknown, revoked or non-active users (never 401, to avoid user enumeration), require no session or cookies, and update `last_used_at` at most once per hour.
  - Moodle: `export_execute.php` defines `NO_MOODLE_COOKIES`, returns "Invalid authentication" text, and requires `enablecalendarexport` (default on).
- FR-024 The feed MUST contain one `VEVENT` per deadline item in the window from now minus `calendar.export_lookback_days` (default 5) to now plus `calendar.export_lookahead_days` (default 365), including done items (calendars are records, not to-do lists), for courses where the user is a student, teacher or assistant (teaching items labelled "(teaching)").
  - Moodle: `calendar_exportlookback` default 5, `calendar_exportlookahead` default 365 (`public/admin/settings/appearance.php`), preset `recentupcoming`.
- FR-025 Each VEVENT MUST have: `UID` = `kani-{kind}-{activity_id}-{user_id}@{host}` (stable across date changes so calendar apps update the same event); `DTSTAMP` = generation time; `DTSTART` and `DTEND` = the effective time in UTC (`Z`), zero duration; `SUMMARY` = `{short code}: {activity title} ({due|opens|closes})` in the user's locale; `DESCRIPTION` = plain text with course name, time in the user's time zone and the activity URL; `URL`; `CATEGORIES` = course short code; `LAST-MODIFIED` = latest change of the activity or override; `CLASS:PRIVATE`; `TRANSP:TRANSPARENT`. The calendar MUST include `METHOD:PUBLISH`, `X-WR-CALNAME` ("Kani – {university short name}"), `X-WR-TIMEZONE` (user time zone), `REFRESH-INTERVAL;VALUE=DURATION:PT1H` and `X-PUBLISHED-TTL:PT1H`.
  - Moodle: UID `{event id}@{host}`, zero-duration events for due dates ("the event is instantaneous", MDL-56227), `CATEGORIES` = course short name, `CLASS:PUBLIC`, `html_to_text` description.
- FR-026 The feed MUST NOT contain grades, feedback, submission status words that reveal results, or other users' names.
- FR-027 Responses MUST be cached per user in Redis for 15 minutes, sent with a strong `ETag` and honour `If-None-Match` (304). Requests MUST be rate limited to 60 per hour per token.
- FR-028 Users MUST be able to reset (new token, old one revoked) and delete their feed. Site admins MUST be able to disable feeds site-wide (`calendar.export_enabled`, default true) and revoke all tokens of a user.
- FR-029 Suspending or archiving a user (001, 003) MUST make their feed return 404 without deleting the token (it works again if the user is reactivated); resetting a password MUST NOT change the token.

### Reminders scheduled here

- FR-030 A job every 10 minutes MUST send `quiz.open_soon` to quiz participants (active students who can see the quiz and have no finished attempt with no attempts left) when the effective open time falls in the next 24 hours (first reminder) and in the next 60 minutes (second reminder), each at most once per (user, quiz, lead, effective open) via the 050 `dedupe_key` `quiz_open:{quiz_id}:{lead}:{opens_at_epoch}`. The 60-minute reminder MUST NOT be sent by WhatsApp.
  - Moodle: `mod_quiz\notification_helper::DEFAULT_DATE_RANGE = 2 days`, scheduled task `queue_all_quiz_open_notification_tasks` every 2 hours (`public/mod/quiz/db/tasks.php`). Kani follows 032's 24 h and 1 h rule.
- FR-031 The week-ahead job MUST run hourly and, for users whose local time is Saturday 08:00 (setting `deadlines.week_ahead_day` and `deadlines.week_ahead_hour`), send one `deadlines.week_ahead` listing their to-do items due in the next 7 days, dedupe key `week_ahead:{iso_year}-{iso_week}`. Users with no items receive nothing.
  - Moodle: `assign_due_digest` sends daily at 01:00 for assignments due exactly 7 days later (`notification_helper::INTERVAL_DUE_DIGEST`, `get_due_digest_assignments()`).
- FR-032 Assignment due-soon and overdue reminders are owned by 020 (FR-048); this spec MUST NOT send them again.

### Preferences

- FR-033 Dashboard choices (timeline filter, sort, page size; courses grouping, sort, view, page size) MUST be stored in `user_dashboard_settings` and restored on the next visit on any device.

## Business rules and calculations

### Deadline item status (per user)

| Kind | Status | Condition |
| --- | --- | --- |
| `assignment_due` | `submitted` | latest submission status `submitted`, or a grade exists |
| `assignment_due` | `upcoming` | not submitted and `now < eff_due` |
| `assignment_due` | `overdue` | not submitted, `now >= eff_due` and (`eff_cutoff` is null or `now <= eff_cutoff`) |
| `assignment_due` | `missed` | not submitted and `eff_cutoff` not null and `now > eff_cutoff` |
| `quiz_open` | `upcoming` | `now < eff_open` and the user has attempts left |
| `quiz_open` | (hidden once open; the `quiz_close` item takes over) | `now >= eff_open` |
| `quiz_close` | `upcoming` | `eff_open <= now < eff_close` (or no open time) and attempts left and no finished attempt |
| `quiz_close` | `submitted` | a finished attempt exists |
| `quiz_close` | `missed` | `now >= eff_close` and no finished attempt |

"Due soon" shows `upcoming` and `overdue` only; `overdue` items are listed only while `now - eff_due <= 14 days` and still submittable.

```mermaid
stateDiagram-v2
    [*] --> upcoming
    upcoming --> submitted: student submits
    upcoming --> overdue: eff_due passes (assignment)
    upcoming --> missed: eff_close passes (quiz)
    overdue --> submitted: late submission before cut-off
    overdue --> missed: eff_cutoff passes
    submitted --> upcoming: teacher reverts to draft before eff_due
    submitted --> overdue: teacher reverts to draft after eff_due
    missed --> overdue: extension granted
    missed --> upcoming: extension granted beyond now
```

### Effective times (from other specs)

| Item | Effective time | Source |
| --- | --- | --- |
| Assignment due | `eff_due = COALESCE(user_override.due_at, group_override.due_at, assignment.due_at)` | 020 Business rules |
| Assignment cut-off | `eff_cutoff = GREATEST(COALESCE(user, group, assignment cut-off), eff_due)` or null | 020 |
| Quiz open / close | user override, else group override (most favourable per 032), else quiz value; `no_close` means no close item | 032 |

### Day grouping and relative labels

- Convert the effective time to the user's time zone (`user_notification_settings.timezone`, default `Asia/Baghdad`, UTC+3, no daylight saving).
- Group labels: `Today` (same local date), `Tomorrow`, then weekday plus date (`Wed 03/03`) up to 6 days ahead, then date (`15/03/2027`).
- Relative labels: "Due in 3 hours" when under 24 hours; "Due tomorrow, 23:59"; overdue duration "Overdue by 1 day 10 hours" using the two largest units, rounded down (same rule as 020 for "late by").
- All digits Western; 24-hour clock.

### Timeline windows

| Filter | From | To |
| --- | --- | --- |
| `overdue` | now − 14 days | now (overdue items only) |
| `next7days` | now − 14 days (overdue only) | start of local today + 8 days |
| `next30days` | as above | start of local today + 31 days |
| `next3months` | as above | start of local today + 91 days |
| `next6months` | as above | start of local today + 181 days |
| `all` | now − 14 days | no limit |

Moodle computes `timesortto` from local midnight plus `dayslimit` days (`Timeline.tsx`); Kani uses the same idea with end-of-day inclusive.

### iCal token lifecycle

```mermaid
stateDiagram-v2
    [*] --> none
    none --> active: create
    active --> active: used (last_used_at, at most hourly)
    active --> revoked: reset or delete or admin revoke
    revoked --> [*]
    active --> blocked: user suspended or archived
    blocked --> active: user reactivated
```

`blocked` is not stored; it is derived from `users.status` at request time.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View own dashboard, deadlines page | every signed-in role | own |
| View "To grade" | teacher; assistant with `assistants_can_grade` | course, own groups for limited assistants |
| View "Upcoming in my courses" | teacher, assistant | course, own groups for limited assistants |
| Star, hide own courses; save dashboard choices | every signed-in role | own |
| Create, view, reset, delete own iCal feed | every signed-in role | own |
| Disable feeds site-wide; revoke a user's feed | site_admin | site |
| View another user's dashboard ("view as") | site_admin (support, audited, read-only) | site |

## Data model

All tables live in the university's own database. No `university_id`. No calendar events table in v1 (manual events are later; the research's `calendar_events` design is reserved for that).

### `course_user_prefs`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `course_id` | bigint FK `courses.id` ON DELETE CASCADE | |
| `starred_at` | timestamptz null | |
| `hidden_at` | timestamptz null | |
| `updated_at` | timestamptz not null | |
| PK | (`user_id`, `course_id`) | partial index (`user_id`) where `starred_at IS NOT NULL` |

Kani differs: Moodle stores stars in the generic `favourites` table (`component = 'core_course'`) and hidden courses as user preferences named `block_myoverview_hidden_course_<id>`.

### `user_dashboard_settings`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint PK FK `users.id` ON DELETE CASCADE | |
| `timeline_filter` | text not null default `next30days` | check in (`overdue`, `next7days`, `next30days`, `next3months`, `next6months`, `all`) |
| `timeline_sort` | text not null default `by_date` | check in (`by_date`, `by_course`) |
| `timeline_page_size` | smallint not null default 5 | check in (5, 10, 25) |
| `courses_grouping` | text not null default `in_progress` | check in (`in_progress`, `future`, `past`, `starred`, `all`, `hidden`) |
| `courses_sort` | text not null default `last_accessed` | check in (`last_accessed`, `name`, `start_date`) |
| `courses_view` | text null | check in (`cards`, `list`); null = device default |
| `courses_page_size` | smallint not null default 12 | check in (0, 12, 24, 48); 0 = all |
| `deadlines_view` | text not null default `list` | check in (`list`, `month`) |
| `updated_at` | timestamptz not null | |

### `calendar_feed_tokens`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `token_hash` | bytea not null unique | SHA-256 of the token |
| `token_encrypted` | text not null | Laravel encrypted cast, for re-display |
| `created_at` | timestamptz not null | |
| `last_used_at` | timestamptz null | |
| `last_used_ip` | inet null | kept 30 days then nulled by a cleanup job |
| `revoked_at` | timestamptz null | |
| `revoked_by` | bigint FK `users.id` ON DELETE SET NULL | |

Partial unique index (`user_id`) where `revoked_at IS NULL` (one active token per user).

### Read-side sources (owned elsewhere, indexes this spec relies on)

| Table (spec) | Index needed |
| --- | --- |
| `course_members` (003) | (`user_id`, `status`) |
| `assignments` (020) | (`due_at`) and (`course_id` via `activities`) |
| `assignment_overrides` (020) | unique (`assignment_id`, `student_id`); (`group_id`) |
| `assignment_submissions` (020) | (`assignment_id`, `student_id`) with latest-attempt flag |
| `quizzes` (032) | (`closes_at`), (`opens_at`) |
| `quiz_overrides` (032) | unique (`quiz_id`, `user_id`), unique (`quiz_id`, `group_id`) |
| `quiz_attempts` (033) | (`quiz_id`, `user_id`, `state`) |
| `announcement_reads`, `announcements` (051) | as defined in 051 |
| completion state tables (013) | (`user_id`, `course_id`) |

```mermaid
erDiagram
    users ||--o{ course_user_prefs : "stars or hides"
    courses ||--o{ course_user_prefs : "for course"
    users ||--o| user_dashboard_settings : has
    users ||--o{ calendar_feed_tokens : "iCal feed"
    users ||--o{ course_members : "member of"
    courses ||--o{ course_members : has
    courses ||--o{ activities : contains
    activities ||--o| assignments : "is a"
    activities ||--o| quizzes : "is a"
    assignments ||--o{ assignment_overrides : "extensions, overrides"
    quizzes ||--o{ quiz_overrides : overrides
```

## Events, notifications and audit

| Domain event (fired from Action) | Effect | Audit log (060) |
| --- | --- | --- |
| `CalendarFeedCreated` / `Reset` / `Deleted` | none | Yes (never the token) |
| `CalendarFeedsRevokedByAdmin` (user) | none | Yes |
| `CalendarFeedFetched` | none | No (activity log `calendar.feed_fetched`, throttled hourly) |
| `CourseStarred` / `Unstarred` / `Hidden` / `Unhidden` | none | No |
| Quiz open reminder job | `quiz.open_soon` (in-app, push; WhatsApp only 24 h reminder if user opted in) | No |
| Week-ahead job | `deadlines.week_ahead` (in-app, email) | No |
| Cache invalidation listeners for `SubmissionSubmitted`, `SubmissionRevertedToDraft`, `AssignmentOverrideSaved`, `AssignmentDatesChanged`, `QuizOverrideSaved`, `QuizDatesChanged`, `QuizAttemptFinished`, `CourseMemberAdded`, `CourseMemberSuspended`, `ActivityVisibilityChanged`, `AnnouncementPublished` | Bump the user's or course's dashboard cache version | No |

## Interface notes

- Classic style: left sidebar navigation (Dashboard, My courses, Deadlines, Notifications); dashboard main column "My courses", right column "Due soon" and "Announcements". Modern style: top bar; dashboard as cards; command palette entries "Go to deadlines", "Search my courses", "Copy calendar link".
- Phones (primary target): single column, "Due soon" first, sticky filter chips (Overdue, 7 days, 30 days, All) that scroll horizontally; course cards as a compact list with progress bars.
- Overdue uses the warning colour with an icon and the word (not colour alone); never brick, yellow or green for status. Progress bars use the indigo ink colour.
- RTL: layout mirrors with logical properties; progress bars fill from the inline-start; timeline chevrons mirror. Course codes, times and counts in `<bdi>`; digits always Western ("Due in 3 hours" localised in all 5 locales).
- Empty states: "Nothing due in the next 30 days" with a link to the deadlines page; "You are not enrolled in any courses yet" with guidance to self-enrol (003) where enabled.
- iCal page: copy button, QR code (to add on a phone from a desktop), step-by-step instructions for Google Calendar (Android), Apple Calendar (iPhone) and Outlook, in the user's locale; a warning "Anyone with this link can see your deadlines; reset it if you shared it by mistake".
- Inertia: dashboard uses deferred props for the three widgets so the shell renders immediately; the deadlines page prefetches on hover or touch of the sidebar link.

## Performance and Octane notes

- Query budget, student dashboard: 1 memberships query (courses with teacher names and last access, eager), 1 `DeadlineQuery` (single SQL with `UNION ALL` and lateral joins for overrides, limited to the filter window), 1 announcements query (051), 1 announcement unread query, 1 progress aggregate (013), 1 starred/hidden prefs, 1 settings. At most 7 queries; p95 server time under 150 ms with warm cache.
- Teacher widgets: 1 aggregate query each ("To grade", "Upcoming"), filtered by the user's taught courses and groups.
- Cache: per user `dash:{user_id}:v{n}` (deadline items for the next 30 days plus overdue) in Redis for 5 minutes, versioned; listeners bump `n` on the events above; course-wide events bump a course version mixed into each member's key, so no fan-out writes. Cache stampede at 08:00 on exam days is prevented with a Redis lock per key (`Cache::lock`, 5 seconds) and serving stale data while one worker rebuilds.
- `DeadlineQuery` must use effective-date scopes from 020 and 032 as SQL (no PHP loops per item). Target: under 30 ms for a student with 8 courses and 120 activities.
- iCal: generated from the same query for the export window, streamed, cached 15 minutes; worst case 365 days for a teacher of 10 courses (about 600 events, under 200 KB).
- Reminder jobs run on the `notifications` queue with `withoutOverlapping()`; candidate selection is one SQL per run using indexes on `quizzes.opens_at` and `quiz_overrides`; never on the `exam` queue. The 1-hour quiz reminder for a 3,000-student exam is 3,000 notifications fanned out in 6 chunks, about 45 minutes before attempt pre-creation starts (032 `quiz.precreate_lead_minutes` 15).
- Octane: `DeadlineQuery` and dashboard services are stateless; user, time zone and "now" are passed in (a `Clock` service, request-scoped, makes tests deterministic); no static caches.

## Edge cases

- Extension granted after the 48-hour assignment reminder: item shows the new date immediately (cache bumped); 020 re-arms reminders.
- Due date moved earlier: item moves; 050 `assignment.deadline_changed_earlier` informs students (020).
- Student in two groups with different group overrides: 020 and 032 decide the effective date; this spec only displays it.
- Assignment with due date but no cut-off and not submitted 30 days later: status `overdue`, but "Due soon" shows it only during the first 14 days after due; the deadlines page shows it as overdue for as long as it is open.
- Quiz with no open time but a close time: only a `quiz_close` item.
- Quiz with an open time and `no_close`: only a `quiz_open` item; after opening, nothing (no deadline).
- Quiz attempt in progress at close time: status `upcoming` until the attempt is finished or closed by 033's sweeper.
- Course start date in the future but the teacher already opened activities: the course is in `future` grouping, but its deadlines still appear in "Due soon" (deadlines do not depend on course classification).
- Course archived mid-term: disappears from "Due soon" for students; stays in `past` grouping.
- User with 60 courses (staff who are also enrolled as students in training courses): courses list paginates; search moves to server side above 100.
- Time zone set to a zone with daylight saving (a student abroad): grouping uses the user's zone; iCal uses UTC so calendar apps convert correctly.
- Due at exactly 00:00: shown as "Sat 06/03 00:00", grouped under Saturday; teacher UI (020) defaults to 23:59 to avoid confusion.
- iCal client fetching every 5 minutes (some Outlook setups): served from cache or 304; rate limit allows 60 per hour.
- iCal URL pasted into a public place: user resets; audit shows the reset; admins can revoke.
- Token lookup timing attacks: lookup by hash with a unique index; comparison of the stored hash uses `hash_equals`.
- Announcements from an org unit the student left (changed department): visibility re-evaluated at read time (051 FR-004).
- Hidden activity that a student submitted to earlier: excluded everywhere for students; the teacher still sees it in "To grade".

## Out of scope for v1

- Manual calendar events (site, org unit, course, group, personal), repeating events and locations (later; research `calendar_events` design).
- Importing external calendars (iCal subscriptions, Moodle `event_subscriptions`).
- Hijri or Persian calendar display (store UTC, format Gregorian; later).
- Per-course selection inside the iCal feed and alarms (`VALARM`) in the feed.
- Discussion or forum due dates (no discussion grading in v1).
- Recently accessed items widget, learning analytics ("students at risk") on the dashboard (later; 062 has inactive-student reports).
- Customisable dashboard layouts or blocks (Moodle's block system is in the "never" list).

## Moodle import mapping

Dashboard state is personal and mostly not worth importing; deadlines are not imported as data because they are computed from imported assignments and quizzes (020, 031, later `.mbz`).

| Moodle source | Kani target |
| --- | --- |
| `event` rows with `modulename` in (`assign`, `quiz`) | not imported; regenerated from `assignments`, `quizzes` and overrides |
| `event` rows of type `site`, `category`, `course`, `group`, `user` | not imported in v1 (manual events are later); import report lists the count |
| `favourites` where `component = 'core_course'` and `itemtype = 'courses'` | `course_user_prefs.starred_at` (optional, from a database migration) |
| `user_preferences` `block_myoverview_hidden_course_<id>` | `course_user_prefs.hidden_at` (optional) |
| `user_preferences` `block_timeline_user_filter_preference`, `block_timeline_user_sort_preference` | `user_dashboard_settings` (optional; values map one to one, `sortbydates` to `by_date`, `sortbycourses` to `by_course`) |
| Moodle calendar export URLs | not migrated; users create a Kani feed (old Moodle URLs stop working when Moodle is retired) |

## Open questions

1. Week start day: Saturday (Iraqi working week Sunday to Thursday, weekend Friday and Saturday) or Sunday? Default set to Saturday as a guess. Pilot university.
2. Default timeline filter: Moodle uses "next 30 days"; students may prefer "next 7 days". Guess: 30 days; check pilot analytics.
3. Week-ahead digest on Saturday 08:00: does it suit the academic week? Pilot university.
4. Should the iCal feed include "missed" and submitted items (current: yes, as calendar records) or only to-do items? Shahab.
5. Should org managers get a dashboard widget for their unit (courses without teachers, low submission rates), or is 062 reports enough for v1? Shahab.
6. Progress bar depends on 013 completion tracking, which is a "small, add if cheap" item; if 013 is cut, should the card show "x of y assessments submitted" instead? Shahab.
