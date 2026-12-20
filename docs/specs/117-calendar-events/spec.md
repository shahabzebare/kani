# Calendar events

Spec ID: 117 | Status: Draft | Version scope: later | Depends on: 001 (accounts, time zone, locale), 002 (roles, `org_units`, abilities), 003 (`course_members`), 004 (`course_groups`, `course_group_members`), 010 (courses, archive, visibility), 011 (rich text cleaning), 012 (course copy, date shift), 050 (notifications), 052 (deadlines, `DeadlineQuery`, iCal feed, `calendar.week_start`), 060 (audit log), 061 (site settings).

## 1. Summary

Kani v1 shows deadlines computed from assignments and quizzes (052) but has no calendar of its own. This spec adds manual events at five levels (whole university, an org unit such as a college, a course, a group, and personal), with repeating events (weekly lectures, office hours), an academic calendar of holidays and exam periods, cancelling single sessions, optional reminders, and import of external calendars (an `.ics` file or a subscribed URL refreshed on a schedule). A calendar page shows these events together with 052's deadlines in month, week, day and agenda views, and 052's iCal feed starts including them.

Why later: kani-mapping lists "calendar events beyond deadlines" in "Later" item 10, and 052 deliberately leaves manual events and iCal import out of v1 (052 "Out of scope"). Build it after the pilot, when lecturers ask to publish lecture times, office hours and extra sessions, or when the registrar wants the academic calendar in Kani. The cheapest useful slice is course and site events with weekly repeats and the calendar page (US-1 to US-5, US-8): about 2 weeks. Subscriptions (US-9, US-10) add about 1 week.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Creates university-wide events and the academic calendar, subscribes the site calendar to external feeds, sets calendar settings |
| registrar | Creates university-wide events and the academic calendar (holidays, exam periods, registration weeks) |
| org_manager | Creates events for their org unit subtree (college or department meetings, faculty exam weeks); subscribes the unit to a feed |
| org_viewer | Sees org unit and site events; opens course calendars in the subtree read-only |
| teacher | Creates course and group events in own courses (lectures, labs, extra sessions, office hours); cancels sessions; subscribes the course to a feed |
| assistant | Creates group events for own groups; creates course events when `assistants_can_edit_content` is on |
| student | Sees site, org unit, course and group events that apply to them; creates personal events; subscribes their personal calendar to a feed |
| viewer | Sees course events of the course read-only |
| guest | Nothing (calendar pages need sign-in; the 052 iCal feed URL works without a session) |

## 3. User stories

### US-1 (P1) Publish my weekly lecture times
As a teacher, I want to add my lecture as a repeating course event so that students see it in their calendar every week.

Acceptance scenarios:
1. Given I teach CS201 (starts `2027-02-13`), When I open Course > Calendar > New event and enter title "CS201 lecture", kind "Class session", location "Hall B12", start Sunday `2027-02-14 08:30`, end `10:00`, repeat "Weekly on Sunday and Tuesday" until `2027-05-27`, and press Save, Then one series is created with 30 occurrences (15 weeks x 2 days), each 08:30 to 10:00 Asia/Baghdad, visible to every active member of CS201.
2. Given I choose "Repeat weekly, 300 times", When I save, Then I see "A series can have at most 200 events and must end within 2 years" and nothing is saved.
3. Given I leave the end time empty, Then the event is saved as a moment (no duration) and shown as "08:30".
4. Given end `07:30` before start `08:30`, When I save, Then I see "The end must be after the start".
5. Given the start is `2027-01-20`, before the course start date, When I save, Then I see the warning "This is before the course starts (13/02/2027)" and can confirm; the event is saved.
6. Given the title is empty or longer than 255 characters, Then I see the matching validation message.

### US-2 (P1) See everything in one calendar
As a student, I want one calendar with my lectures, deadlines and university holidays so that I can plan my week.

Acceptance scenarios:
1. Given Hevi is a student in CS201 and MATH102 and it is `2027-03-01`, When she opens Calendar (week view), Then she sees CS201 lectures on Sunday and Tuesday, MATH102 lab on Monday (group event for her lab group), the 052 deadline "Essay 1 due 23:59" on Tuesday, and the site holiday "Nawroz" on `2027-03-21` when she moves to that week.
2. Given the week view, Then the week starts on the site's `calendar.week_start` (default Saturday) and times use the 24-hour clock with Western digits.
3. Given she filters out "Course events", Then course and group events are hidden, deadlines stay, and the choice is remembered on her other devices.
4. Given she opens the event "CS201 lecture", Then she sees title, time, location "Hall B12", description, course, and the series line "Every Sunday and Tuesday until 27/05/2027".
5. Given she is in MATH102 group "Lab A" but not "Lab B", Then she sees only Lab A's group events.

### US-3 (P1) Cancel or move one session
As a teacher, I want to cancel next Tuesday's lecture or move it to another room so that students are not confused.

Acceptance scenarios:
1. Given the CS201 series, When I open the occurrence on `2027-03-16` and choose "Cancel this event" with reason "Lecturer at a conference" and tick "Notify participants", Then that occurrence shows struck through with "Cancelled: Lecturer at a conference", the other 29 occurrences are unchanged, and each active member receives `calendar.event_cancelled` (in-app, email, push).
2. Given I change only the occurrence on `2027-03-23` to room "Lab 4", Then that occurrence becomes detached from the series ("edited") and the others keep "Hall B12".
3. Given I then change the whole series to "Hall C01" with "All events", Then all future non-detached, non-cancelled occurrences get "Hall C01"; past occurrences and the detached `2027-03-23` one keep their values.
4. Given I change the time from 08:30 to 09:00 with "This and following events" on `2027-04-04`, Then the series is split: occurrences before `2027-04-04` stay at 08:30 in the original series, and a new series from `2027-04-04` to `2027-05-27` has 09:00.
5. Given a cancelled occurrence, When I choose "Restore", Then it is scheduled again and, if participants were notified of the cancellation, they get `calendar.event_restored`.

### US-4 (P1) The academic calendar
As a registrar, I want to publish holidays and exam periods for the whole university so that everyone plans around them.

Acceptance scenarios:
1. Given I open Administration > Calendar > New event, When I create site event "Final exams, Semester 2" kind "Exam period" all-day from `2027-06-05` to `2027-06-20`, Then it shows on every user's calendar as an all-day bar across those 16 days.
2. Given I create site event "Nawroz" kind "Holiday" all-day on `2027-03-21`, Then it shows on every calendar and is listed in the "Holidays" filter.
3. Given an org manager of "College of Medicine" creates org unit event "Clinical rotation induction" for that college, Then it shows to students and staff who belong to courses or home units in the college, and not to students of other colleges.
4. Given a teacher sets an assignment due date on `2027-03-21`, Then the assignment form (020) shows a notice "This date is a holiday: Nawroz" (warning only).

### US-5 (P1) Personal events
As a student, I want to add my own events so that the calendar is my single planner.

Acceptance scenarios:
1. Given Hevi creates personal event "Study group" on `2027-03-04 16:00` to `18:00`, Then only she can see it.
2. Given she sets a reminder "1 hour before", Then at `15:00` she receives `calendar.event_reminder` (in-app, push).
3. Given the site setting `calendar.personal_events_enabled` is false, Then the "Personal" option is not offered and existing personal events stay visible to their owners read-only.

### US-6 (P2) Reminders for course events
As a teacher, I want students reminded before an extra session so that more of them attend.

Acceptance scenarios:
1. Given I create course event "Revision session" on `2027-05-30 14:00` with reminder "1 day before", Then on `2027-05-29 14:00` every active member gets `calendar.event_reminder` (in-app, push; email per their preferences).
2. Given I move the event to `2027-05-31 14:00` after the reminder was sent, Then a new reminder is sent on `2027-05-30 14:00` (the dedupe key includes the start time).
3. Given a student muted CS201 (050), Then they get no reminder.

### US-7 (P2) Notify participants when I add or change an event
As a teacher, I want to tell students about a new session in the same step so that I do not need a separate announcement.

Acceptance scenarios:
1. Given I create course event "Extra lab" with "Notify participants" ticked, Then every active member gets `calendar.event_created` with title, time and location.
2. Given an event starting within the next 7 days whose participants were notified, When I change its start time, Then they get `calendar.event_changed` with old and new time; changes to events more than 7 days away notify only when I tick "Notify participants" again.
3. Given I create 30 occurrences in a series with "Notify participants", Then one notification describes the series ("Every Sunday and Tuesday from 14/02/2027"), not 30.

### US-8 (P1) Office hours
As a teacher, I want to publish weekly office hours so that students know when to find me.

Acceptance scenarios:
1. Given I create course event "Office hours" kind "Office hours" every Wednesday 12:00 to 13:00 for 15 weeks in CS201 and MATH102 at once (multi-course select), Then one series per course is created, and each course calendar shows it.
2. Given a student opens the course page, Then a "Next office hours: Wed 03/03 12:00, Room 214" line appears in the course header area (P3).

### US-9 (P2) Subscribe to an external calendar
As a teacher, I want to bring my department's Google Calendar into my course so that seminar times appear automatically.

Acceptance scenarios:
1. Given I open Course > Calendar > Subscriptions > Add, When I enter name "CS seminars", URL `https://calendar.google.com/calendar/ical/.../basic.ics`, refresh "Daily", Then Kani fetches it within 1 minute, imports its 18 events as read-only course events marked "From CS seminars", and shows "Last updated 01/03/2027 10:02, 18 events".
2. Given I enter a `webcal://` URL, Then it is treated as `https://`.
3. Given I enter `http://192.168.1.10/cal.ics`, Then I see "This address is not allowed" (private network addresses are blocked).
4. Given the feed later cancels one seminar (removes it or marks it `STATUS:CANCELLED`) and adds another on the same day, Then at the next refresh the removed one disappears or shows cancelled and the new one appears.
5. Given the feed has a weekly seminar with an `EXDATE` for `2027-03-21`, Then no occurrence is shown on `2027-03-21`.
6. Given the feed fails 5 refreshes in a row (HTTP 404), Then the subscription becomes `failed`, its events stay as they were, and I get `calendar.subscription_failed`.
7. Given I try to edit an event that came from the URL subscription, Then editing is disabled with "This event comes from CS seminars and is updated from there".

### US-10 (P2) Import an .ics file
As a registrar, I want to import last year's academic calendar from an `.ics` file so that I do not retype it.

Acceptance scenarios:
1. Given an `.ics` file of 300 KB with 46 VEVENTs, When I import it into the site calendar with kind "Holiday", Then a preview lists 46 events (titles, dates) and 0 errors, and after confirming, 46 editable site events are created.
2. Given 2 VEVENTs have no `DTSTART`, Then the preview lists them as "Skipped: no start time" and imports the other 44.
3. Given a file larger than 2 MB, Then I see "The file must be at most 2 MB".
4. Given I import the same file again, Then events with the same `UID` are updated, not duplicated.

### US-11 (P3) Course calendar for staff overview
As an org manager, I want to see all class sessions in my department in one week view so that I can spot room clashes.

Acceptance scenarios:
1. Given I manage "Computer Science", When I open the department calendar and choose kind "Class session", Then I see every course's class sessions in the subtree for that week, grouped by location.
2. Given two sessions share location "Hall B12" and overlap on `2027-03-02 08:30`, Then both are flagged "Location clash" (exact text match on the location, trimmed and case-folded).

## 4. Functional requirements

### 4.1 Settings

- FR-001 Calendar events MUST be controlled by `calendar.events_enabled` (default true once this spec ships). When off, the calendar page shows deadlines only (052), event screens return 404 and no reminders or subscription refreshes run.
- FR-002 Site settings MUST include `calendar.personal_events_enabled` (default true), `calendar.subscriptions_enabled` (default true), `calendar.subscription_min_interval` (default `hourly`), `calendar.max_series_occurrences` (default 200, max 500), `calendar.max_series_years` (default 2). `calendar.week_start` stays owned by 052.
  - Moodle: `calendar_startwday` (default from the language pack), `calendar_weekend` (bit mask, default 65 = Saturday and Sunday), `calendar_lookahead` (21 days), `calendar_maxevents` (10), `calendar_adminseesall` (`public/admin/settings/appearance.php`, `public/calendar/lib.php` constants).

### 4.2 Event scopes and visibility

- FR-003 Every event MUST have exactly one scope: `site`, `org_unit`, `course`, `group` or `user`, with only the matching reference set (org unit; course; course and group; user).
  - Moodle: one `event` table with `eventtype` plus nullable `categoryid`, `courseid`, `groupid`, `userid`; site events use `courseid = SITEID`; the scope is inferred in `calendar_event::calculate_context()` from whichever column is set first.
- FR-004 Visibility MUST be:

| Scope | Who sees it in their own calendar |
| --- | --- |
| `site` | every active account |
| `org_unit` | active accounts with a home unit in the subtree, an active course membership in a course of the subtree, or a staff role at the unit or above |
| `course` | active members of the course (any course role), within 002 FR-026 dates; for a hidden course only members holding `course.view_hidden` |
| `group` | active members of the group; course staff holding `groups.access_all`; assistants who are members of the group |
| `user` | the owner only |

  - Moodle: `calendar_view_event_allowed()` returns true for any category event whose category exists ("If this is a category we need to be able to see the category"), and for site events always; group events need enrolment plus `groups_is_member()` or `manageentries`/`managegroupentries`. Kani differs: org unit events are limited to people who belong to the unit.
- FR-005 Staff with read access to a course (org_manager, org_viewer, registrar, site_admin) MUST be able to open that course's calendar, but course events MUST NOT appear in their personal calendar unless they are members.
- FR-006 Personal events MUST NOT be visible to any other user, site_admin included, in the interface; they are included only in the owner's data export.
  - Kani differs: `calendar_can_manage_user_event()` lets anyone with `moodle/calendar:manageentries` at site level (managers) manage other users' events, except site admins' events.
- FR-007 Events of an archived course MUST stay visible to its members and become read-only (002 FR-039).

### 4.3 Event content and validation

- FR-008 An event MUST have: title (1 to 255 characters, plain text), kind (`general`, `class_session`, `office_hours`, `meeting`, `exam_period`, `holiday`, `registration`, `teaching_break`), optional description (rich text cleaned by 011 rules, at most 20,000 characters), optional location (at most 255 characters), optional location URL (`https` or `http` only, for online sessions), start, optional end, all-day flag.
  - Moodle: `event.name`, `description` (with files), `location` (free text, `PARAM_RAW_TRIMMED`), `timestart`, `timeduration`; no kind, no URL field (`classes/local/event/forms/create.php`).
- FR-009 `holiday`, `exam_period`, `registration` and `teaching_break` MUST be allowed only for `site` and `org_unit` scopes.
- FR-010 The end MUST be after the start; an event with no end is a moment. An all-day event MUST have start and end dates (end date inclusive, at most 366 days after the start date) and is stored from local midnight of the start date to local midnight after the end date in the event's time zone.
  - Moodle: `validation()` rejects "until" before start and minutes below 1 (`invalidtimedurationuntil`, `invalidtimedurationminutes`); Moodle has no all-day flag, and the iCal importer turns 24-hour events starting at midnight into zero-duration events ("This is not correct, we don't do anything differently for all day events. See MDL-56227").
- FR-011 A course or group event starting before the course start date MUST produce a confirmable warning, not an error.
  - Kani differs: Moodle refuses it (`errorbeforecoursestart` in `create::validation()`), which blocks orientation sessions held the week before teaching starts.
- FR-012 Each event MUST store the IANA time zone it was created in (the creator's effective zone, default `Asia/Baghdad`); recurrence and all-day boundaries MUST be computed in that zone; display MUST use the viewer's effective zone (001 FR-060).
- FR-013 A teacher MAY create the same event in several of their courses at once (up to 10 courses); Kani MUST create one event or series per course.

### 4.4 Repeating events

- FR-014 A series MUST support: frequency `daily`, `weekly` (with one or more weekdays) or `monthly` (same day of month, or the Nth weekday such as "second Monday"), interval 1 to 4, and an end by count or by date. A series MUST NOT produce more than `calendar.max_series_occurrences` occurrences or extend beyond `calendar.max_series_years` from its first occurrence.
  - Moodle: manual repeats are weekly only: `calendar_event::update()` inserts `repeats - 1` copies, adding `P7D` in the user's time zone; the form allows up to 999 repeats (`maxlength 3` on `repeats`, `create::add_event_repeat_elements()`). Imported RRULEs are expanded by `rrule_manager`, which materialises unlimited rules for 10 years (`TIME_UNLIMITED_YEARS = 10`).
- FR-015 Occurrences MUST be materialised as event rows linked to the series (position 1 to N), so lists, reminders and exports read one table; the series row keeps the rule.
- FR-016 Occurrence times MUST keep the local wall-clock time in the series time zone (a 08:30 lecture stays 08:30 across a daylight saving change in that zone).
  - Moodle: creation adds `P7D` in the user's zone (correct), but "edit all" shifts every occurrence by the same number of seconds (`timestart = timestart + ?`), which moves occurrences across a DST change by one hour.
- FR-017 Editing an occurrence MUST offer "This event", "This and following events" and "All events":
  - "This event" changes only that row and marks it detached.
  - "This and following" ends the original series before this occurrence and creates a new series from it with the new values.
  - "All events" applies to occurrences that are not in the past, not detached and not cancelled; time changes are applied as new local times, not as a shift in seconds.
  - Moodle: only "this event" or "all events in the series" (`repeateditall`); "all" updates every row with the same `repeatid`, past occurrences included, and detached edits are overwritten.
- FR-018 Deleting MUST offer the same three choices; deleting the first occurrence MUST NOT break the series.
  - Moodle: `calendar_event::delete()` promotes the next row to be the series parent by rewriting `repeatid` when the parent is deleted.
- FR-019 Cancelling an occurrence MUST keep the row with status `cancelled`, a reason (at most 200 characters), `cancelled_at` and `cancelled_by`; cancelled occurrences MUST show struck through with the reason and MAY be restored.
  - Kani differs: Moodle has no cancel state; teachers delete the occurrence and students see nothing.

### 4.5 Who may create and change events

- FR-020 Creation and editing rights MUST be:

| Scope | Create, edit, cancel, delete |
| --- | --- |
| `site` | site_admin, registrar |
| `org_unit` | org_manager for units in their subtree; site_admin |
| `course` | teacher; assistant when `assistants_can_edit_content`; site_admin |
| `group` | teacher; assistant who is a member of the group; site_admin |
| `user` | the owner only |

  - Moodle: `moodle/calendar:manageentries` (teacher, editingteacher, manager), `managegroupentries` (teacher, editingteacher, manager; requires group membership in `calendar_edit_event_allowed()`), `manageownentries` (user, manager) (`public/lib/db/access.php`). Kani differs: non-editing teachers (Kani assistants) do not get course-wide events by default.
- FR-021 Events created by a URL subscription MUST NOT be editable; events imported from a file MUST be editable like manual events.
  - Moodle: `calendar_edit_event_allowed()` refuses events whose subscription has a URL.

### 4.6 Calendar views

- FR-022 The calendar page MUST offer month, week, day and agenda (list) views, merging events visible to the user with 052 deadline items for the same range, with filters by source: site, org unit, course (multi-select), group, personal, deadlines, and by kind. Filter choices MUST be stored per user.
  - Moodle: month, day and upcoming views (`calendar_get_view()`); type filters stored as user preference `calendar_savedflt` (`calendar_show_event_type()`, `calendar_set_event_type_display()`).
- FR-023 Course pages MUST have a course calendar (course events, its group events visible to the user, and the course's deadlines), and org unit pages a unit calendar for staff (P3, US-11).
- FR-024 Event details MUST show title, kind, time range in the viewer's zone (with the zone name when it differs from the site zone), location (and URL as a link), description, scope label (course code, group name, unit name), series summary in words, and, for cancelled events, the reason.
- FR-025 Upcoming events (next 7 days, at most 5) MUST be offered as a dashboard widget beside 052's "Due soon" (P2).
  - Moodle: Upcoming events block with `calendar_lookahead` 21 days and `calendar_maxevents` 10.

### 4.7 Reminders and notifications

- FR-026 Course, group, org unit and site events MAY have one reminder lead (`15m`, `1h`, `1d`, `2d`) set by their creator; personal events MAY have one set by their owner. A job every 5 minutes MUST send `calendar.event_reminder` to each visible recipient once per (event, lead, start time) using 050 `dedupe_key` `cal_rem:{event_id}:{lead}:{starts_epoch}`. Cancelled events MUST NOT send reminders.
  - Kani differs: Moodle sends no notifications for calendar events at all (`public/lib/db/messages.php` has no calendar provider).
- FR-027 "Notify participants" on create MUST send one `calendar.event_created` per recipient per action (one per series, not per occurrence). Changes to the start, end or location of a notified event starting within 7 days MUST send `calendar.event_changed`; cancelling or restoring with "Notify participants" MUST send `calendar.event_cancelled` or `calendar.event_restored`.
- FR-028 Site and org unit events MUST NOT notify everyone by default; "Notify participants" on those scopes MUST require confirming the recipient count ("This will notify 18,240 people").

### 4.8 Subscriptions (iCal import)

- FR-029 A subscription MUST have: scope (same five, with the same creation rights as FR-020), name (1 to 100 characters), source `url` or `file`, refresh interval (`never`, `hourly`, `daily`, `weekly`; not shorter than `calendar.subscription_min_interval`), default kind for imported events, owner, status (`active`, `paused`, `failed`). File subscriptions MUST have interval `never`.
  - Moodle: `event_subscriptions` (`url`, `pollinterval` 0, hourly, daily, weekly, monthly 2,628,000 s, yearly; `lastupdated`), file subscriptions forced to 0 (`calendar_add_subscription()`).
- FR-030 URLs MUST be `https://` or `http://` (`webcal://` rewritten to `https://`), at most 2,000 characters, stored encrypted (they often carry a private token) with a SHA-256 hash for duplicate detection; the same URL MUST NOT be subscribed twice in the same scope.
  - Moodle: URL stored in plain text, limited to 255 characters in the form, `webcal://` replaced by `http://` (`managesubscriptions::strip_webcal()`).
- FR-031 Fetching MUST run on the `calendar_sync` queue, never in the web request: 10 second timeout, at most 3 redirects, body at most 2 MB, refusal of loopback, link-local, private and reserved IP ranges after DNS resolution and on every redirect, a fixed `User-Agent` without the university name, and conditional requests with `If-None-Match` and `If-Modified-Since`.
  - Moodle: the subscription form fetches the URL synchronously during validation (`managesubscriptions::validation()` calls `calendar_get_icalendar()`), and `calendar_cron_task` runs every minute and refreshes all due subscriptions one after another in one process, so one slow feed delays all others.
- FR-032 Parsing MUST use a maintained RFC 5545 library and MUST support `VEVENT` with `DTSTART`, `DTEND` or `DURATION`, `VALUE=DATE` all-day events, `TZID` and `VTIMEZONE` (Windows zone names mapped to IANA), `RRULE`, `EXDATE`, `RECURRENCE-ID` overrides and `STATUS:CANCELLED`. Recurring events MUST be expanded only within the window from 30 days ago to 365 days ahead, at most 5,000 occurrences per subscription.
  - Moodle: `calendar_add_icalendar_event()` skips events without `SUMMARY` or `DTSTART`; `rrule_manager` ignores `EXDATE` and `RECURRENCE-ID`, so cancelled or moved occurrences of a recurring external event still show at their original time.
- FR-033 Each refresh MUST reconcile by (`UID`, `RECURRENCE-ID` or occurrence start): insert new occurrences, update changed ones (compared by a content hash), and remove occurrences that are no longer in the feed, in one transaction per subscription.
  - Moodle: `calendar_import_events_from_ical()` deletes missing events only when the stored count is greater than the feed count (`if (count($eventsuuids) > $icaleventscount)`), so a feed that removes one event and adds another keeps the removed one forever.
- FR-034 Imported titles, descriptions and locations MUST be stored as plain text (HTML stripped), titles cut to 255 characters and descriptions to 20,000.
  - Moodle: `clean_param(..., PARAM_NOTAGS)` on name and description.
- FR-035 After 5 consecutive failed refreshes the subscription MUST become `failed`, keep its events, and notify the owner (`calendar.subscription_failed`); the owner MAY retry or pause it. Retries MUST back off (refresh interval, then 2x, 4x, capped at 1 day).
- FR-036 Deleting a subscription MUST delete its events after confirmation showing the count; pausing MUST keep them.
  - Moodle: `calendar_delete_subscription()` deletes all its events.
- FR-037 Per-owner limits: a personal calendar MAY have at most 10 subscriptions, a course 5, an org unit 10, the site 20.

### 4.9 Export, copy and the rest of Kani

- FR-038 052's iCal feed MUST include manual events visible to the user in its export window, with `UID` = `kani-event-{id}@{host}`, `DTSTART`/`DTEND` in UTC (`VALUE=DATE` for all-day), `LOCATION`, `URL`, `CATEGORIES` = scope label, and `STATUS:CANCELLED` for cancelled occurrences in the window. Personal events MUST be included only in the owner's own feed. Events imported from URL subscriptions MUST be excluded from the feed by default (they already exist in the source calendar), with a user option to include them.
- FR-039 Course copy (012) MUST copy course events (not group events, not imported events) with dates shifted by the copy's date offset, regenerating series from their rules; cancelled occurrences MUST NOT be copied.
- FR-040 `holiday` events at site and org unit scope MUST be exposed through a `HolidayCalendar` service (`isHoliday(date, orgUnit)`, `holidaysBetween()`) that 012's date warnings and 020/032 date pickers MAY use for warnings.
- FR-041 Deleting a group (004) MUST delete its group events after the group delete confirmation lists the count; removing a member from a group MUST remove those events from the member's calendar immediately (visibility is computed, nothing to delete).

## 5. Business rules and calculations

### 5.1 Occurrence generation

```
local_start(n) = the n-th date matching the rule, at the series' local start time, in series.timezone
starts_at(n)   = local_start(n) converted to UTC
ends_at(n)     = starts_at(n) + duration   (duration in minutes; null for moments)
all-day:  starts_at = local midnight of date(n); ends_at = local midnight of date(n) + days
stop when n > count, or local date > until_date, or n > max_series_occurrences, or date > first date + max_series_years
```

Example: weekly, Sunday and Tuesday, 08:30 to 10:00, from `2027-02-14` until `2027-05-27`, zone `Asia/Baghdad` (UTC+3): first occurrence `2027-02-14T05:30:00Z` to `07:00:00Z`; 30 occurrences.

Monthly Nth weekday: "second Monday" of each month; months where the rule has no match (for example "fifth Monday") are skipped. "Same day of month" on day 31 skips months without day 31 (RFC 5545 behaviour).

### 5.2 Event status

```mermaid
stateDiagram-v2
    [*] --> scheduled
    scheduled --> cancelled: cancel (reason)
    cancelled --> scheduled: restore
    scheduled --> [*]: delete
    cancelled --> [*]: delete
```

Detached is a flag, not a status: an occurrence edited alone keeps `series_id` and `is_detached = true`.

### 5.3 Range overlap for views

An event is in the range [from, to) when `starts_at < to AND COALESCE(ends_at, starts_at) >= from`. Moments at exactly `to` belong to the next range. All-day events are drawn on each local day they cover in the viewer's zone, using the event's own dates (an all-day event created in `Asia/Baghdad` shows on the same dates for a viewer in `Europe/Berlin`).

### 5.4 Reminder time

`send_at = starts_at - lead` for timed events. All-day events would otherwise get reminders at midnight, so for them `1d` fires at 08:00 local time (event zone) on the day before the start date and `2d` at 08:00 two days before; `15m` and `1h` are not offered for all-day events. Example: holiday on `2027-03-21` with `1d` fires at `2027-03-20 08:00` Asia/Baghdad.

### 5.5 Subscription refresh

```mermaid
stateDiagram-v2
    [*] --> active
    active --> active: refresh ok (failures = 0)
    active --> active: refresh failed (failures < 5, backoff)
    active --> failed: 5th consecutive failure
    active --> paused: owner pauses
    paused --> active: owner resumes
    failed --> active: owner retries and refresh ok
```

`next_fetch_at = last_attempt_at + interval x 2^(min(failures, 3) - 1)` when failures > 0, capped at 1 day; otherwise `last_success_at + interval`.

### 5.6 Limits and defaults

| Item | Value |
| --- | --- |
| Title | 1 to 255 characters |
| Description | 20,000 characters |
| Location | 255 characters |
| Occurrences per series | 200 (setting, max 500) |
| Series span | 2 years (setting) |
| Courses per multi-course create | 10 |
| All-day span | 366 days |
| Subscription file or body size | 2 MB |
| Expanded occurrences per subscription | 5,000 |
| Expansion window | 30 days back, 365 days ahead |
| Fetch timeout, redirects | 10 seconds, 3 |
| Consecutive failures before `failed` | 5 |

## 6. Permissions

New abilities added to 002's `Ability` enum: `calendar.manage_site`, `calendar.manage_org_unit`, `calendar.manage_course`, `calendar.manage_group`, `calendar.manage_own`, `calendar.subscribe`, `calendar.configure`.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Change calendar settings | site_admin | site |
| Create, edit, cancel, delete site events; site subscriptions | site_admin, registrar | site |
| Same for org unit events and subscriptions | org_manager (subtree), site_admin | org unit |
| Same for course events and course subscriptions | teacher; assistant with `assistants_can_edit_content`; site_admin | course |
| Same for group events | teacher; assistant who is a member of the group; site_admin | course (group) |
| Personal events and personal subscriptions | every signed-in active account | own |
| View the calendar page | every signed-in role | own |
| Open a course calendar | course members; org_manager, org_viewer (subtree); registrar; site_admin | course |
| Open a unit calendar (P3) | org_manager, org_viewer (subtree); registrar; site_admin | org unit |

## 7. Data model

All tables in the university's own database. No `university_id`. Replaces the research's `calendar_events` sketch (database 06, section 5.3) with a fuller design.

### 7.1 `calendar_event_series`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| scope, org_unit_id, course_id, group_id, user_id | as in 7.2 | copied to each occurrence; same CHECKs |
| frequency | text NOT NULL | CHECK in (`daily`, `weekly`, `monthly`) |
| interval | smallint NOT NULL DEFAULT 1 | CHECK `interval BETWEEN 1 AND 4` |
| by_weekdays | smallint[] NULL | ISO weekday numbers 1 (Monday) to 7; required for `weekly` (CHECK `frequency <> 'weekly' OR cardinality(by_weekdays) >= 1`) |
| monthly_mode | text NULL | CHECK in (`day_of_month`, `nth_weekday`); required for `monthly` |
| count | smallint NULL | CHECK `count BETWEEN 1 AND 500` |
| until_date | date NULL | CHECK `num_nonnulls(count, until_date) = 1` |
| first_local_date | date NOT NULL | |
| local_start_time | time NULL | null for all-day |
| duration_minutes | integer NULL | CHECK `> 0`; null = moment |
| all_day_days | smallint NULL | CHECK `BETWEEN 1 AND 366`; set only for all-day |
| timezone | text NOT NULL | IANA name, validated in the DTO |
| split_from_series_id | bigint NULL FK `calendar_event_series(id)` ON DELETE SET NULL | "this and following" history |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

### 7.2 `calendar_events`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| scope | text NOT NULL | CHECK in (`site`, `org_unit`, `course`, `group`, `user`) |
| org_unit_id | bigint NULL FK `org_units(id)` ON DELETE CASCADE | |
| course_id | bigint NULL FK `courses(id)` ON DELETE CASCADE | courses are archived, so the cascade runs only on purge |
| group_id | bigint NULL | composite FK (`group_id`, `course_id`) → `course_groups(id, course_id)` ON DELETE CASCADE |
| user_id | bigint NULL FK `users(id)` ON DELETE CASCADE | owner of a personal event |
| kind | text NOT NULL DEFAULT 'general' | CHECK in the FR-008 list; CHECK `kind NOT IN ('holiday','exam_period','registration','teaching_break') OR scope IN ('site','org_unit')` |
| title | text NOT NULL | CHECK `char_length(title) BETWEEN 1 AND 255` |
| description | text NULL | cleaned HTML; CHECK length at most 20,000 |
| location | text NULL | CHECK at most 255 |
| location_url | text NULL | CHECK `location_url ~* '^https?://'` |
| starts_at | timestamptz NOT NULL | |
| ends_at | timestamptz NULL | CHECK `ends_at IS NULL OR ends_at > starts_at` |
| all_day | boolean NOT NULL DEFAULT false | CHECK `NOT all_day OR ends_at IS NOT NULL` |
| timezone | text NOT NULL | |
| during | tstzrange GENERATED ALWAYS AS (`tstzrange(starts_at, COALESCE(ends_at, starts_at), '[]')`) STORED | GiST index |
| series_id | bigint NULL FK `calendar_event_series(id)` ON DELETE CASCADE | |
| series_position | smallint NULL | CHECK `(series_id IS NULL) = (series_position IS NULL)`; UNIQUE (`series_id`, `series_position`) |
| is_detached | boolean NOT NULL DEFAULT false | |
| status | text NOT NULL DEFAULT 'scheduled' | CHECK in (`scheduled`, `cancelled`) |
| cancel_reason | text NULL | CHECK at most 200 |
| cancelled_at | timestamptz NULL | CHECK `(status = 'cancelled') = (cancelled_at IS NOT NULL)` |
| cancelled_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| reminder_lead | text NULL | CHECK in (`15m`, `1h`, `1d`, `2d`) |
| participants_notified_at | timestamptz NULL | used by FR-027 |
| subscription_id | bigint NULL FK `calendar_subscriptions(id)` ON DELETE CASCADE | |
| external_uid | text NULL | CHECK `(subscription_id IS NULL) OR external_uid IS NOT NULL` |
| external_recurrence_key | text NULL | `RECURRENCE-ID` or occurrence start, ISO 8601 UTC |
| external_hash | bytea NULL | SHA-256 of the normalised imported fields |
| created_by, updated_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Scope CHECK:
```
(scope = 'site'     AND num_nonnulls(org_unit_id, course_id, group_id, user_id) = 0) OR
(scope = 'org_unit' AND org_unit_id IS NOT NULL AND num_nonnulls(course_id, group_id, user_id) = 0) OR
(scope = 'course'   AND course_id IS NOT NULL AND num_nonnulls(org_unit_id, group_id, user_id) = 0) OR
(scope = 'group'    AND course_id IS NOT NULL AND group_id IS NOT NULL AND num_nonnulls(org_unit_id, user_id) = 0) OR
(scope = 'user'     AND user_id IS NOT NULL AND num_nonnulls(org_unit_id, course_id, group_id) = 0)
```

Indexes: GiST (`during`); (`course_id`, `starts_at`) WHERE `course_id IS NOT NULL`; (`group_id`, `starts_at`) WHERE `group_id IS NOT NULL`; (`user_id`, `starts_at`) WHERE `scope = 'user'`; (`org_unit_id`, `starts_at`) WHERE `scope = 'org_unit'`; (`starts_at`) WHERE `scope = 'site'`; partial (`starts_at`) WHERE `reminder_lead IS NOT NULL AND status = 'scheduled'` for the reminder job; UNIQUE (`subscription_id`, `external_uid`, `external_recurrence_key`) NULLS NOT DISTINCT WHERE `subscription_id IS NOT NULL`.

Kani differs from Moodle `event`: no polymorphic `modulename` + `instance` (deadlines stay computed in 052), `timestamptz` instead of integer seconds, typed scope with a CHECK, cancel state, series table.

### 7.3 `calendar_subscriptions`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| scope, org_unit_id, course_id, group_id, user_id | as in 7.2 | same scope CHECK |
| name | text NOT NULL | CHECK `char_length(name) BETWEEN 1 AND 100` |
| source | text NOT NULL | CHECK in (`url`, `file`) |
| url_encrypted | text NULL | Laravel encrypted cast; CHECK `(source = 'url') = (url_encrypted IS NOT NULL)` |
| url_hash | bytea NULL | SHA-256 of the normalised URL; UNIQUE (`scope`, `org_unit_id`, `course_id`, `group_id`, `user_id`, `url_hash`) NULLS NOT DISTINCT |
| refresh_interval | text NOT NULL DEFAULT 'daily' | CHECK in (`never`, `hourly`, `daily`, `weekly`); CHECK `source = 'url' OR refresh_interval = 'never'` |
| default_kind | text NOT NULL DEFAULT 'general' | |
| status | text NOT NULL DEFAULT 'active' | CHECK in (`active`, `paused`, `failed`) |
| etag, last_modified | text NULL | for conditional requests |
| last_attempt_at, last_success_at, next_fetch_at | timestamptz NULL | partial index (`next_fetch_at`) WHERE `status = 'active' AND source = 'url'` |
| consecutive_failures | smallint NOT NULL DEFAULT 0 | |
| last_error | text NULL | at most 500 characters, no URL |
| last_counts | jsonb NULL | `{"inserted": 2, "updated": 1, "removed": 1, "skipped": 0}`; JSONB because it is display-only |
| owner_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | |
| created_at, updated_at | timestamptz NOT NULL | |

### 7.4 `user_calendar_settings`

| Column | Type | Rules |
| --- | --- | --- |
| user_id | bigint PK FK `users(id)` ON DELETE CASCADE | |
| default_view | text NOT NULL DEFAULT 'week' | CHECK in (`month`, `week`, `day`, `agenda`) |
| hidden_sources | text[] NOT NULL DEFAULT '{}' | subset of (`site`, `org_unit`, `course`, `group`, `user`, `deadlines`) |
| hidden_course_ids | bigint[] NOT NULL DEFAULT '{}' | small per-user list; array instead of a join table because it is always read whole with the settings |
| hidden_kinds | text[] NOT NULL DEFAULT '{}' | |
| include_subscribed_in_feed | boolean NOT NULL DEFAULT false | FR-038 |
| updated_at | timestamptz NOT NULL | |

### 7.5 Diagram

```mermaid
erDiagram
    org_units ||--o{ calendar_events : "org unit scope"
    courses ||--o{ calendar_events : "course scope"
    course_groups ||--o{ calendar_events : "group scope"
    users ||--o{ calendar_events : "personal"
    calendar_event_series ||--o{ calendar_events : occurrences
    calendar_event_series ||--o{ calendar_event_series : "split from"
    calendar_subscriptions ||--o{ calendar_events : imports
    users ||--o{ calendar_subscriptions : owns
    users ||--o| user_calendar_settings : has
```

### 7.6 Code shape

| Piece | Names |
| --- | --- |
| Actions | `CreateCalendarEvent`, `CreateEventSeries`, `UpdateCalendarEvent` (with `EditScope` enum `this`, `following`, `all`), `CancelCalendarEvent`, `RestoreCalendarEvent`, `DeleteCalendarEvent`, `CreateCalendarSubscription`, `RefreshCalendarSubscription`, `ImportIcsFile`, `PauseCalendarSubscription`, `DeleteCalendarSubscription`, `SaveCalendarSettings` |
| Services | `RecurrenceExpander` (pure: rule + zone to local dates), `IcsParser` (wraps the library), `SafeHttpFetcher` (SSRF rules), `HolidayCalendar`, `CalendarFeedContributor` (adds events to 052's feed) |
| Query builders | `CalendarEventQueryBuilder` (`visibleTo(User)`, `overlapping(from, to)`, `forCourse()`, `withDeadlines()`), `CalendarSubscriptionQueryBuilder` (`dueForRefresh()`) |
| Jobs | `SendCalendarReminders` (every 5 minutes), `RefreshDueSubscriptions` (every minute, dispatches one `RefreshCalendarSubscription` job per due subscription on `calendar_sync`) |
| DTOs | `CalendarEventData`, `RecurrenceRuleData`, `SubscriptionData`, `ImportPreviewData` |

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notified | Channel | Audit (060) |
| --- | --- | --- | --- |
| `CalendarEventCreated` (one per action; series id when a series) | participants when "Notify participants" (`calendar.event_created`) | in-app, push On, email Off | course, org unit and site scopes: standard; personal: no |
| `CalendarEventUpdated` (edit scope, changed fields) | participants of notified events within 7 days (`calendar.event_changed`) | in-app, push On, email On | standard (not personal) |
| `CalendarEventCancelled`, `CalendarEventRestored` | participants when ticked (`calendar.event_cancelled`, `calendar.event_restored`) | in-app, push On, email On | standard |
| `CalendarEventDeleted` | nobody | none | standard (not personal) |
| Reminder job | visible recipients (`calendar.event_reminder`) | in-app, push On, email Off, digestible | no |
| `CalendarSubscriptionCreated`, `Updated`, `Deleted`, `Paused` | nobody | none | standard (URL never logged) |
| `CalendarSubscriptionRefreshed` (counts) | nobody | none | activity log only |
| `CalendarSubscriptionFailed` | owner (`calendar.subscription_failed`) | in-app, email On | standard |
| `IcsFileImported` | nobody | none | standard |

New 050 category `calendar`; types: `calendar.event_created` (normal), `calendar.event_changed` (normal), `calendar.event_cancelled` (normal), `calendar.event_restored` (low), `calendar.event_reminder` (low, digestible), `calendar.subscription_failed` (normal). None critical; WhatsApp disallowed for all (exam changes stay with 032's critical `quiz.time_changed`). 052 listens to every event above to bump the dashboard and feed cache versions.

Moodle: events `calendar_event_created`, `calendar_event_updated` (one per row of a series), `calendar_event_deleted`, `calendar_subscription_created`, `_updated`, `_deleted`; no message providers.

## 9. Interface notes

- Calendar page `/calendar`: Classic style puts it in the left sidebar under Deadlines with a mini month on the right; Modern style has a top bar segmented control (Month, Week, Day, Agenda) and command palette entries "New event", "Go to today", "Add calendar subscription".
- Phones (primary): agenda view by default (list grouped by day), week view as a horizontally swipeable 3-day strip; the month view shows dots with counts. New event is a full-screen sheet with steps: what, when (with repeat), who (scope), reminder.
- Colours: scope by indigo ink tints and icons (building for site, layers for org unit, book for course, people for group, person for personal); deadlines keep 052's style; holidays use a hatched background with a label; never yellow or green; cancelled events struck through with the reason text, not only colour.
- Repeat editor: plain-language summary updated live ("Every Sunday and Tuesday, 08:30 to 10:00, until 27/05/2027, 30 events").
- Edit and delete dialogs for series: three radio options (This event / This and following / All events), default "This event".
- RTL: week view columns flow from the inline-start (Saturday at the right edge in RTL locales when the week starts on Saturday); times and dates in `<bdi>` with Western digits; event titles `dir="auto"`; URLs `dir="ltr"`.
- Subscriptions page: list with status chip (Active, Paused, Failed), last update, counts, buttons Refresh now (rate limited to once per 5 minutes), Pause, Delete; the URL is shown masked after saving ("https://calendar.google.com/…/basic.ics").
- Hijri dates are not shown (out of scope); Gregorian dates with Western digits in all locales.

## 10. Performance and Octane notes

- Visible-events query for a week: one SQL with `during && tstzrange(from, to)` and a visibility predicate built from the user's memberships (course ids, group ids, unit paths), which are already cached per request by 002; merged with 052's `DeadlineQuery` for the same range. Budget: 3 queries, under 40 ms for a student with 8 courses and 300 events in range.
- Cache per user and range key `cal:{user_id}:{range}:v{user_version}:{course_versions_hash}` for 5 minutes; Actions bump course or unit versions instead of fanning out writes.
- Series creation inserts up to 500 rows in one `INSERT ... SELECT` from the expander output inside one transaction; "all events" edits are one `UPDATE ... WHERE series_id = ? AND starts_at >= now() AND NOT is_detached AND status = 'scheduled'` with per-row new times computed in SQL from `first_local_date`, positions and the zone (`AT TIME ZONE`).
- Reminder job: one indexed query for events with `starts_at - lead` in the last 5 minutes window, then recipients resolved set-based per event and notifications dispatched in chunks of 500 on the `notifications` queue, never on `exam`.
- Subscription refresh: `calendar_sync` queue with at most 4 workers, one job per subscription, `WithoutOverlapping` per subscription id, per-host rate limit 1 request per 10 seconds; parsing streams the body; a 5,000-occurrence reconcile runs in one transaction with batched upserts keyed by the unique index.
- Octane: `RecurrenceExpander` and `IcsParser` are stateless; the HTTP client is created per job; the clock and the user's zone are passed in; no static caches.

## 11. Edge cases

- Student added to a course mid-term: sees all course events at once (visibility is computed); no reminders for events whose reminder time already passed.
- Student suspended in a course (003): course and group events disappear from their calendar and feed.
- Teacher removed from a course: events they created stay (owned by the course, `created_by` kept).
- Group renamed: events show the new name; group deleted: its events are deleted after the count is confirmed (FR-041).
- Course hidden: course events visible only to members with `course.view_hidden`.
- Course archived: events read-only; reminders still sent for future events (an archived course can still have a final meeting) unless the teacher deletes them.
- Course purged after the bin period: events cascade-deleted.
- Event in a series edited alone, then "All events" change of time: the detached occurrence keeps its own time (FR-017).
- "This and following" on the first occurrence: equivalent to "All events" for future occurrences; no empty series is left.
- A series whose remaining occurrences are all cancelled: shown with "All remaining sessions cancelled".
- A viewer in a different time zone (student abroad): times in their zone with the zone label; all-day events keep their dates.
- Event at 00:00 local: shown on that day; the 052 rule "teacher UI defaults to 23:59" does not apply to events.
- External feed with 50,000 past events: only the window is expanded and stored; the preview says "Showing events from 29/01/2027 to 01/03/2028".
- External feed returns HTTP 304: counts unchanged, `last_success_at` updated.
- External feed redirects to a private IP: refused, counted as a failure with "Address not allowed".
- External feed with a VTIMEZONE named "Arab Standard Time" (Windows): mapped to `Asia/Riyadh` (same offset as Baghdad, UTC+3).
- External event without `UID`: a UID is derived from SHA-256 of `DTSTART` + `SUMMARY`; a later title change then counts as remove plus add (reported in counts).
- Duplicate personal event created by double-tapping Save: the button stays disabled while the request runs; no dedupe beyond that.
- Calendar events turned off with series in the database: data kept, feed stops including them.

## 12. Out of scope for this spec

| Item | Note |
| --- | --- |
| Room and resource booking with clash prevention | Not planned; US-11 only flags clashes by location text |
| Attendance taking from class sessions | Later, separate attendance spec (kani-mapping "Later" item 7); `class_session` events are the natural hook |
| RSVP or invitations to individual users | Not planned; use groups or personal events |
| Hijri or Persian calendar display | Later (052 open item) |
| Two-way sync to Google or Microsoft calendars | Not planned; 052's feed plus import cover the common need |
| Moodle's "user override priority" events for activities | Not needed; 052 computes effective deadlines |
| Timetable import from the SIS | Later; would create `class_session` series per course from 005 |

## 13. Moodle import mapping

| Moodle | Kani | Rule |
| --- | --- | --- |
| `event` with `eventtype = 'site'` | `calendar_events` scope `site` | `timestart` to `starts_at`; `timeduration` > 0 to `ends_at`; `location`; description HTML cleaned; kind `general` |
| `eventtype = 'category'` | scope `org_unit` | `categoryid` mapped through the category to org unit map (005/010 import) |
| `eventtype = 'course'` | scope `course` | `courseid` mapped |
| `eventtype = 'group'` | scope `group` | `groupid` mapped |
| `eventtype = 'user'` with `courseid = 0` | scope `user` | only from a site database migration, owner mapped |
| rows sharing `repeatid` | `calendar_event_series` (weekly, count = rows) when occurrences are exactly 7 days apart in the creator's zone; otherwise single events | reported |
| `event` rows with `modulename` set (assign, quiz, forum, lesson...) | not imported | 052 computes deadlines |
| `event.subscriptionid` rows | not imported | the subscription is recreated and refetched |
| `event_subscriptions` with `url` | `calendar_subscriptions` | `pollinterval` 3,600 to `hourly`, 86,400 to `daily`, 604,800 to `weekly`, monthly and yearly to `weekly` (reported), 0 to `never`; URL re-validated (FR-030, FR-031) |
| `event_subscriptions` without `url` (file) | not imported | its events are imported as normal events of the scope |
| user preferences `calendar_savedflt`, `calendar_timeformat`, `calendar_startwday` | `user_calendar_settings` (filters); time format and week start not imported (Kani is always 24-hour; week start is a site setting) | |

`.mbz` course backups carry course events in `calendar.xml`; they are imported with the course (later full `.mbz` import) as course events shifted by the import date offset.

## 14. Open questions

1. Should assistants create course-wide events by default (Moodle allows non-editing teachers), or only group events (this spec)? Pilot university.
2. Week start: Saturday (052 guess) is reused here; confirm with the pilot.
3. Should org unit events reach staff whose only link is teaching a course in the unit (yes in this spec) and students whose home unit is elsewhere but who take a course there (yes in this spec)?
4. Do lecturers want to publish timetables in Kani at all, or does the SIS or a printed timetable already do it? If the SIS has timetables, a later import (section 12) may be better than manual series.
5. Should site holidays move deadlines automatically? This spec only warns (guess: warn only).
6. Is importing external URLs acceptable to university IT (outbound requests from the server)? `calendar.subscriptions_enabled` lets them turn it off.

## Changes needed in v1 specs

- 052: include manual events in the calendar page and the iCal feed through `CalendarFeedContributor` (FR-038); add a `user_calendar_settings` link or move 052's `deadlines_view` into it; remove "Manual calendar events" and "Importing external calendars" from 052 "Out of scope"; listen to the events in section 8 for cache bumps.
- 002: add the abilities in section 6 to the `Ability` enum and default map.
- 050: add category `calendar` to the `notification_types.category` CHECK and the types in section 8.
- 012: register `calendar_events` and `calendar_event_series` with the copy hooks and `DateShiftRegistry` (FR-039); use `HolidayCalendar` in date warnings.
- 004: the group delete confirmation must list the count of group events that will be deleted.
- 061: add the `calendar.*` settings in FR-002.
- 020 and 032: date pickers MAY show the holiday warning (FR-040).
