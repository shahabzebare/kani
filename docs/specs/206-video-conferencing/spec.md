# Live sessions and video conferencing

Spec ID: 206 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, abilities), 003 (enrolment), 004 (groups), 010 (courses, sections), 011 (content items, Link), 013 (completion), 040 (gradebook), 050 (notifications), 052 (dashboard and deadlines, iCal), 060 (audit log), 061 (site settings, encrypted secrets). Related: 205 (LTI, for vendors that integrate only by LTI)

## 1. Summary

Teachers schedule live online classes from the course page. A "Live session" item has a date, time and duration and either a link to an outside meeting (Zoom, Google Meet, Microsoft Teams, Jitsi, any https URL) or, when the university runs its own BigBlueButton server, a Kani-managed BigBlueButton room with roles, waiting room, recordings and attendance. Students see sessions in "What's due / Upcoming" and in their calendar feed, get a reminder before start, and join with one tap.

The spec has two tiers so a university can stop after the first: **Tier A, scheduled meeting link** (no server integration) and **Tier B, BigBlueButton integration**. Zoom, Teams and Meet API integrations (auto-creating meetings, pulling attendance) are out of scope.

## 2. Why not planned, and what would change that

- **Lecturers in the region already use Zoom, Google Meet and Teams links** (research `features/03-activities.md` section 12; `community-demand.md` #9 recommends "link only" first). A Link item (spec 011) plus an announcement (spec 051) covers the daily need today.
- **BigBlueButton needs a server the university must run** (4 to 8 cores and 16 GB RAM per roughly 100 to 150 concurrent users, TURN server, bandwidth). Moodle's bundled server is a Blindside test server flagged invalid (`classes/local/config.php`, `server_credentials_invalid()`). Few regional universities run BBB well; post-COVID usage fell.
- **Cost:** Tier A is about 1 week (it is a Link with a schedule). Tier B is about 4 to 5 weeks (API client, room lifecycle, roles, callbacks, recordings, attendance, guest access) plus operating support.
- **Alternatives:** link items; LTI 1.3 (spec 205) for vendors with LTI (Zoom has an LTI Pro app, BBB hosting companies offer LTI).
- **What would change it:** a client that already runs BigBlueButton (several Moodle sites in the region switched it on during COVID), a ministry requirement for attendance evidence from online classes, or the distance-learning market (training centres, private schools) in the brief's "later markets". Tier A could also be pulled into v1 cheaply if the pilot asks for "upcoming live classes" on the dashboard.

## 3. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns Tier A and Tier B on, configures the BBB server URL and secret, sets defaults and which settings teachers may change, sees server health |
| registrar | Reads attendance exports (read-only) |
| org_manager / org_viewer | Read session lists and attendance for their unit |
| teacher | Creates sessions, sets provider and schedule, is moderator in BBB rooms, ends meetings, manages recordings, reads attendance, marks attendance by hand |
| assistant | Joins as moderator in BBB rooms when allowed by the session (default yes); reads attendance for own groups |
| student | Sees schedule, gets reminders, joins, watches recordings |
| viewer | Sees schedule and recordings; joins as viewer only if the session allows observers |
| guest (not signed in) | Joins a BBB room through a guest link and password when the teacher allows it (Tier B only) |

## 4. User stories

### US-1 Schedule a live class with an outside link (P1, Tier A)
As a teacher, I want to add a live session with my Zoom link and time so that students know when and where to join.

Acceptance scenarios:
1. Given course "CS204", When I add a Live session "Week 3 lecture" with provider "Zoom", URL `https://us06web.zoom.us/j/81234567890?pwd=abc`, start 2027-03-09 10:00 (Asia/Baghdad), duration 90 minutes, Then the item shows "Tue 9 March 2027, 10:00 to 11:30" and the provider logo.
2. Given URL `http://meet.example.com/x` (not https), Then save is refused with "Meeting links must start with https://".
3. Given provider "Google Meet" and URL `https://zoom.us/j/1`, Then I see a warning "This link does not look like a Google Meet link" but can save.
4. Given a weekly repeat for 12 weeks, Then 12 sessions are created in one series, each editable on its own, and they appear in the students' iCal feed (spec 052).

### US-2 Join at the right time (P1, Tier A)
As a student, I want a clear Join button only when the class is about to start so that I don't miss it or join the wrong one.

Acceptance scenarios:
1. Given start 10:00 and join window "15 minutes before", When I open the course at 09:40, Then the session shows "Starts in 20 min" and no Join button; at 09:45 the "Join" button appears.
2. Given the session ended at 11:30 and has no recording, When I open it at 12:00, Then I see "Ended" and no Join button.
3. When I press Join, Then the link opens in a new tab (or the provider's app on phones) and Kani records a join click for me with the time.

### US-3 Reminders (P1, Tier A)
As a student, I want a reminder before class so that I join on time.

Acceptance scenarios:
1. Given reminder "30 minutes before" and my push enabled, Then at 09:30 I get a push "Week 3 lecture (CS204) starts at 10:00" with a deep link to the session.
2. Given the teacher changes the start to 11:00 at 08:00, Then students get "Time changed: Week 3 lecture now starts at 11:00" and the 30-minute reminder moves to 10:30.
3. Given the teacher cancels the session, Then students get "Cancelled: Week 3 lecture (Tue 9 March 10:00)" and it shows struck through for 7 days.

### US-4 BigBlueButton room (P1, Tier B)
As a teacher, I want Kani to create the online room for me so that I don't need my own Zoom account.

Acceptance scenarios:
1. Given Tier B is on and the BBB server is healthy, When I create a Live session with provider "BigBlueButton (university server)", Then no outside link is needed and the item shows "Room ready at 09:50".
2. Given I am a teacher in the course and press "Start" at 09:50, Then Kani calls BBB `create` with `meetingID` = the session's UUID (plus group suffix if grouped), `record` per settings, lock settings, and `logoutURL` back to the session page, then `join` with role MODERATOR, and I enter the room.
3. Given student Rawan presses Join at 09:52 and "Wait for a moderator" is on and no moderator is in the room, Then she sees "Waiting for the teacher to start the session", and the page checks every 15 seconds; she enters automatically once the teacher joins.
4. Given user limit 150 and 150 viewers already in the room, Then the 151st student sees "This session is full (150 participants)". Moderators are not blocked by the limit.

### US-5 Who is a moderator (P1, Tier B)
As a teacher, I want all teachers and assistants of my course to be moderators so that my co-lecturer can run the class.

Acceptance scenarios:
1. Given defaults, Then teachers and assistants join as MODERATOR and students and viewers as VIEWER.
2. Given I add student Diyar as a moderator for "Group presentation day", Then Diyar joins as MODERATOR in that session only.

### US-6 Recordings (P2, Tier B)
As a student, I want to watch the recording later so that I can catch up after a power cut.

Acceptance scenarios:
1. Given the session was recorded, When BBB calls the recording-ready callback (signed JWT, HS512 with the shared secret) at 12:40, Then Kani stores the recording, and students who were enrolled get "Recording available: Week 3 lecture".
2. Given the callback never arrives, Then the "sync recordings" job (every 10 minutes for 14 days, then hourly up to 60 days) finds it via `getRecordings` and stores it.
3. Given I unpublish the recording, Then students no longer see it; when I delete it, Kani asks for confirmation, calls BBB `deleteRecordings`, and keeps a tombstone row for the audit.

### US-7 Attendance (P2, Tier B; manual in Tier A)
As a teacher, I want to see who attended and for how long so that I can follow up and, where required, report attendance.

Acceptance scenarios:
1. Given a BBB session where Rawan was in the room 10:02 to 10:40 and 10:45 to 11:28, Then the attendance list shows Rawan: first join 10:02, last leave 11:28, minutes 81, status Present (threshold 60% of 90 = 54 minutes).
2. Given student Ari joined 10:50 to 11:05, Then Ari shows 15 minutes, status Partial.
3. Given a Tier A Zoom session, Then the list shows "Clicked Join at 09:58" per student and each student defaults to "Not recorded" until I mark Present / Late / Absent / Excused, or import the Zoom participants CSV (matched on email).
4. When I export, Then I get an XLSX with one row per student and one column per session, values P / L / A / E / minutes.

### US-8 Guests (P3, Tier B)
As a teacher, I want an outside speaker to join without an account.

Acceptance scenarios:
1. Given "Allow guests" on, Then the session shows a guest link and an 8-character password; a guest who opens the link enters a name and password and joins as VIEWER; with "Moderator must approve guests" on, the guest waits until a moderator accepts.
2. Given 5 wrong passwords from one IP in 10 minutes, Then that IP is blocked from the guest page for 15 minutes.

### US-9 Server health (P2, Tier B)
As a site admin, I want to know when the BBB server is down before a class starts.

Acceptance scenarios:
1. Given the server returns `checksumError` or times out for 3 checks in a row (every 2 minutes), Then site_admins get an in-app and email alert, and Start/Join buttons show "Live sessions are unavailable right now" while outside-link sessions are unaffected.
2. Given server URL `https://test-moodle.blindsidenetworks.com/bigbluebutton/`, Then saving settings is refused with "This is a public test server; use your university's server".

## 5. Functional requirements

### 5.1 Shared (Tier A)

- **FR-001** Content item type `live_session` MUST exist when site setting `live_sessions.enabled` is true (default true once built). Fields: title, description, provider (`zoom`, `google_meet`, `teams`, `jitsi`, `other_link`, `bigbluebutton`), meeting URL (https, max 2,048, required unless provider is `bigbluebutton`), starts_at (timestamptz), duration minutes (5 to 600, default 60), join window minutes before start (0 to 120, default 15), status (`scheduled`, `cancelled`).
  - Moodle: no link-with-time activity in core; teachers use URL resources plus calendar events. `bigbluebuttonbn` has `openingtime`/`closingtime` but no duration.
- **FR-002** Provider-specific URL checks MUST warn (not block) when the host does not match: Zoom `*.zoom.us`, Meet `meet.google.com`, Teams `teams.microsoft.com` / `teams.live.com`, Jitsi `meet.jit.si` or a site-configured Jitsi host.
- **FR-003** A series MAY be created with weekly repeat (1 to 30 occurrences, same weekday and time in the university time zone, so DST-free Asia/Baghdad gives fixed UTC); each occurrence is its own item with a shared `series_id`. Editing offers "This session" or "This and following".
- **FR-004** Sessions MAY be restricted to groups (spec 013 group restriction); in Tier B each group gets its own room when "Separate room per group" is on.
  - Moodle: `get_meeting_id()` appends `[groupid]` to `meetingid-courseid-instanceid`, so one activity has a room per group.
- **FR-005** The Join control MUST be visible from `starts_at − join_window` to `starts_at + duration`; teachers MAY open the link or room at any time.
  - Moodle: `instance::is_currently_open()` uses `openingtime` and `closingtime`; setting `scheduled_pre_opening` (default 10 minutes, "Accessible before opening time") is defined in `config.php` and the language file but is not read anywhere in the module code. Kani differs: the join window is real and per session.
- **FR-006** Each Join press MUST be logged in `live_session_joins` (user, time, source `link_click` or `bbb_join`), not in the audit log.
- **FR-007** Sessions MUST appear in the dashboard "Upcoming" widget and the iCal feed (spec 052) as events with start, end, title, course and the session page URL (never the raw meeting URL, which may contain passwords).
- **FR-008** Reminder notification MUST be sent `reminder_minutes` before start (choices 0 = none, 10, 30, 60, 1,440; default 30) to members who can see the session. Changing time or cancelling MUST notify the same audience and reschedule or cancel reminders.
  - Moodle: BBB sends `instance_updated` messages (`db/messages.php`) when a teacher ticks "notify" on edit; no reminder before start.
- **FR-009** The meeting URL MUST be shown only to members who can see the item, only from 24 hours before start (teachers always), so a forwarded course page screenshot days earlier does not leak it.
- **FR-010** Manual attendance MUST allow per student: `present`, `late`, `absent`, `excused`, with optional note (max 255); bulk "Mark all who clicked Join as Present".
- **FR-011** A Zoom/Teams participants CSV MAY be imported to fill attendance: match on email (case-insensitive) or on full name if exactly one match; unmatched rows listed; durations summed per person.

### 5.2 BigBlueButton integration (Tier B)

- **FR-012** site_admin MUST configure: server URL (https), shared secret (encrypted at rest), checksum algorithm (`SHA256` default, `SHA512`, `SHA1` refused), and which settings teachers may change. Public test servers MUST be refused.
  - Moodle: `config::DEFAULT_SERVER_URL` (Blindside test server) and `DEFAULT_SHARED_SECRET` are built-in constants; `server_credentials_invalid()` flags them; `CHECKSUM_ALGORITHMS` allows SHA1. Secrets and room passwords are stored in plain text (`bigbluebuttonbn.moderatorpass`, `viewerpass`, `guestpassword`).
- **FR-013** All BBB API calls MUST be built as `{server}/api/{call}?{query}&checksum=hash(call + query + secret)`, with a 5-second connect and 15-second total timeout, through one stateless `BigBlueButtonClient` service.
  - Moodle: `proxy_base::action_url()` and `get_checksum()`; secret trimmed (`sanitized_secret()`).
- **FR-014** Room creation MUST be lazy: the first moderator's Start calls `create` with `meetingID` (session UUID plus `-g{group_id}` when grouped), `name` (title, max 64 chars), `record`, `autoStartRecording`, `allowStartStopRecording`, `welcome`, `maxParticipants` (when > 0), `muteOnStart`, `lockSettings*`, `lockSettingsLockOnJoin`, `logoutURL`, `guestPolicy` (`ALWAYS_DENY` unless guests are allowed: `ASK_MODERATOR` or `ALWAYS_ACCEPT`), and `meta_bbb-origin=Kani`, `meta_bbb-context-id`, `meta_bbb-recording-ready-url`, `meta_analytics-callback-url`. Passwords (`attendeePW`, `moderatorPW`) MUST NOT be sent; Kani uses `role=MODERATOR|VIEWER` on `join` (BBB 2.6 and later).
  - Moodle: `meeting::create_meeting_data()` still sends `attendeePW`/`moderatorPW` (marked `@todo` for removal after BBB 2.6) and `create_meeting_metadata()` sends the creator's name and email in `bn-recording-status` when enabled.
- **FR-015** Joining MUST call `getMeetingInfo` (cached 15 seconds in Redis per meeting), then: if not running and the user is a moderator, `create` then `join`; if not running and "Wait for moderator" is on and the user is a viewer, show the waiting page polling every 15 seconds; if running and `participantCount >= maxParticipants` and the user is a viewer, refuse with "full".
  - Moodle: `meeting::prepare_meeting_join_action()`, `user_must_wait_to_join()`, `has_user_limit_been_reached()`; ping interval `waitformoderator_ping_interval` 10 s, cache `waitformoderator_cache_ttl` 60 s. In Moodle the limit check counts all participants and applies to moderators too (the code calls `has_user_limit_been_reached()` for everyone, although `does_current_user_count_towards_user_limit()` exists). Kani differs: moderators always get in.
- **FR-016** Join URL MUST include `fullName` (Kani display name), `meetingID`, `role`, `userID` = user `public_id`, `createTime` from `getMeetingInfo`, `redirect=true`, and `userdata-bbb_*` client preferences (`bbb_override_default_locale` = user locale mapped: `kmr-Arab` and `kmr` -> `ku`, `ckb` -> `ckb`, `ar` -> `ar`, `en` -> `en`).
- **FR-017** Moderator mapping MUST default to: teacher and assistant -> MODERATOR, student and viewer -> VIEWER. The teacher MAY add individual users or groups as moderators per session.
  - Moodle: `roles::get_participant_list_default()` makes everyone VIEWER and adds MODERATOR rules from `participant_moderator_default`, whose default `'0'` means "the activity owner only"; other teachers join as viewers unless an admin changes the setting.
- **FR-018** "End session" MUST be available to moderators and call `end`; Kani also marks the session `ended_at`.
- **FR-019** Room settings (teacher-editable unless locked by admin): wait for moderator (default on), record (default on), record from start (default off), hide record button (default off), mute on start (default on), lock camera / mic / private chat / public chat / shared notes / user list (default off), user limit (0 to 1,000, default 0 = server limit), welcome message (max 500, plain text), pre-uploaded slides (one PDF up to 30 MB).
  - Moodle: `config::defaultvalues()` (`waitformoderator_default` false, `recording_default` true, `muteonstart_default` false, `userlimit_editable` false, `preuploadpresentation_editable` false, etc.).
- **FR-020** Pre-uploaded slides MUST be passed to `create` as a signed URL valid 10 minutes, not as an inline file.
  - Moodle: `get_presentation_for_bigbluebutton_upload()` builds a pluginfile URL with a nonce.

### 5.3 Callbacks, recordings and attendance (Tier B)

- **FR-021** Callback endpoints (`/bbb/recording-ready/{session}` and `/bbb/analytics/{session}`) MUST verify a JWT signed HS512 with the shared secret, with `exp` in the future, and check the `meeting_id` belongs to the session; they MUST be idempotent (same `internal_meeting_id` processed once).
  - Moodle: `broker.php` validates `signed_parameters` JWT for recording-ready and a Bearer JWT for meeting events; `meeting::meeting_events()` deduplicates with `logger::log_event_callback()` and returns 202 on repeats.
- **FR-022** Recordings MUST be stored per BBB `recordID` with status `processing`, `published`, `unpublished`, `deleted`, playback formats and URLs, duration, size; teachers MAY publish, unpublish, rename, protect (BBB `protect=true`) and delete.
  - Moodle: `bigbluebuttonbn_recordings` with statuses AWAITING, DISMISSED, PROCESSED, NOTIFIED, RESET, DELETED; capabilities `publishrecordings`, `unpublishrecordings`, `protectrecordings`, `deleterecordings`, `importrecordings`.
- **FR-023** Recording sync job MUST run every 10 minutes for sessions ended within 14 days and hourly up to 60 days, calling `getRecordings` in batches of 25 meeting ids; after 60 days without a recording the session is marked "No recording".
  - Moodle: `check_pending_recordings` scans recordings awaiting processing only within `RECORDING_TIME_LIMIT_DAYS = 30`; older ones are never fetched.
- **FR-024** Attendance from BBB MUST be built from the analytics callback (per attendee: joins, leaves, duration, talk time, chats, raised hands, poll votes) keyed by `ext_user_id` = Kani public id; when the callback is not available, from Kani's own join log plus `getMeetingInfo` polls every 2 minutes during the session (attendees present at each poll), giving minutes within ±2.
  - Moodle: `meeting::process_meeting_events()` stores one summary log per attendee and queues `completion_update_state`; analytics callbacks need `meetingevents_enabled`, whose default is false.
- **FR-025** Attendance status per student and session MUST be: `present` when minutes >= `attendance_threshold_percent` (default 60) of the scheduled duration, `partial` when minutes > 0 but below, `absent` when 0; teachers MAY override any status with a note; overrides win.
- **FR-026** Completion conditions (spec 013, auto) MAY include: `complete_on_view`; attended at least N minutes in one session of this item (1 to 600). Engagement counts (chats, talks, raised hands, polls, emojis) are not completion conditions in Kani.
  - Moodle: `custom_completion::get_completionattendance_value()` sums `duration / 60` (integer division per log) across all summary logs of the activity, so three 10-minute visits to three different meetings in the same activity satisfy a 30-minute rule; engagement rules count chats, talks, raised hands, poll votes and emojis.
- **FR-027** A session MAY have a grade item (spec 040, manual marks, `source_type = 'live_session'`, max 1 to 1000) for participation marks; Kani never derives the grade from attendance automatically. A teacher MAY press "Fill marks from attendance" which proposes marks (present = max, partial = proportional, absent = 0) for the teacher to review and save.
  - Moodle: `bigbluebuttonbn_grade_item_update()` creates a value or scale item; grades are entered by hand in the gradebook.

### 5.4 Guests (Tier B)

- **FR-028** Guest access MUST be off by default site-wide; when on, a session MAY allow guests with a random guest link id (UUID) and a password of 8 characters from an unambiguous alphabet, stored hashed (argon2id) and shown once to the teacher with a "Reset password" action.
  - Moodle: `guestlinkuid`, `guestpassword` in plain text (`lib.php` generates them; `instance::get_guest_access_password()` returns it).
- **FR-029** Guest page MUST rate-limit by IP (5 failures per 10 minutes -> 15-minute block), require a display name (2 to 60 chars), and join as VIEWER with `guest=true`.

## 6. Business rules and calculations

### 6.1 Session timing

```
window_open  = starts_at - join_window_minutes
ends_at      = starts_at + duration_minutes
joinable(student) = status = 'scheduled' and window_open <= now < ends_at
reminder_at  = starts_at - reminder_minutes (if reminder_minutes > 0 and reminder_at > now at save)
```

Times are stored as timestamptz and entered/shown in the university time zone (spec 061, default Asia/Baghdad, UTC+3, no DST).

### 6.2 Attendance minutes (BBB)

```
minutes(user, session) = floor( sum over intervals [join, leave] clipped to [window_open, ends_at + 60 min] of length ) / 60s
overlapping intervals (two tabs) are merged before summing
status = override ?? (minutes >= ceil(threshold% * duration) ? present : minutes > 0 ? partial : absent)
```

Example: duration 90, threshold 60% -> 54 minutes needed; intervals 10:02 to 10:40 (38) and 10:45 to 11:28 (43) -> 81 -> present.

### 6.3 Session state machine

```mermaid
stateDiagram-v2
  [*] --> scheduled
  scheduled --> open: now >= window_open
  open --> live: first moderator starts room (Tier B) / first join click (Tier A)
  live --> ended: moderator ends, or now >= ends_at + 60 min with no participants
  open --> ended: now >= ends_at (nobody joined)
  scheduled --> cancelled: teacher cancels
  open --> cancelled: teacher cancels
  cancelled --> scheduled: teacher restores before starts_at
```

`open` and `live` are derived from time and BBB state, not stored; stored status is `scheduled` or `cancelled`, plus `ended_at` when a moderator ended the room.

### 6.4 Recording state machine (Tier B)

```mermaid
stateDiagram-v2
  [*] --> processing: room was recorded
  processing --> published: ready callback or sync finds it
  processing --> none: 60 days without recording
  published --> unpublished: teacher
  unpublished --> published: teacher
  published --> deleted: teacher (confirmed)
  unpublished --> deleted: teacher (confirmed)
```

### 6.5 Defaults and limits

| Setting | Default | Range |
| --- | --- | --- |
| `live_sessions.enabled` | true | bool |
| `live_sessions.bbb_enabled` | false | bool |
| Duration | 60 min | 5 to 600 |
| Join window | 15 min | 0 to 120 |
| Reminder | 30 min | 0, 10, 30, 60, 1,440 |
| Repeat | none | weekly, 1 to 30 occurrences |
| Attendance threshold | 60% | 10 to 100 |
| Wait for moderator | on | |
| Record | on | |
| User limit | 0 (server limit) | 0 to 1,000 |
| Guest access (site) | off | |
| getMeetingInfo cache | 15 s | |
| Waiting-room poll | 15 s | |
| Health check | every 2 min | |

## 7. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Configure providers, BBB server, defaults, locks | site_admin | site |
| Create, edit, cancel sessions; series | teacher (site_admin, org_manager acting in course) | course |
| Start a BBB room, end it, moderate | teacher, assistant (unless session turns assistants off), named moderators | course |
| Join | student, teacher, assistant; viewer only if session allows observers | course (and group restriction) |
| See meeting URL | members who can see the item, from 24 h before start; teachers always | course |
| Manage recordings | teacher | course |
| Watch recordings | members who can see the item | course |
| Read attendance | teacher, assistant (own groups), org_manager, org_viewer, registrar | course / org unit / site |
| Edit attendance, import CSV | teacher; assistant if `assistants_can_grade` | course |
| Allow guests on a session | teacher, if site guest access is on | course |
| Join as guest | anyone with link and password | session |

New abilities: `live_session.manage`, `live_session.join`, `live_session.moderate`, `live_session.attendance_view`, `live_session.attendance_edit`, `live_session.recordings_manage`.

Moodle: `mod/bigbluebuttonbn:addinstance`, `addinstancewithmeeting`, `addinstancewithrecording`, `join` (also granted to the `guest` role), `view`, `managerecordings`, `viewallrecordingformats`, `publishrecordings`, `unpublishrecordings`, `protectrecordings`, `unprotectrecordings`, `deleterecordings`, `importrecordings`, `seepresentation` in `db/access.php`.

## 8. Data model

```sql
create table live_session_series (
  id          uuid primary key default gen_random_uuid(),
  course_id   bigint not null references courses(id) on delete cascade,
  weekday     smallint not null check (weekday between 1 and 7),
  local_time  time not null,
  occurrences smallint not null check (occurrences between 1 and 30),
  created_by  bigint references users(id) on delete set null,
  created_at  timestamptz not null default now()
);

create table content_live_sessions (            -- detail of content_items, type pinned
  content_item_id        bigint primary key,
  type                   text not null default 'live_session' check (type = 'live_session'),
  uuid                   uuid not null unique default gen_random_uuid(),   -- BBB meetingID base
  series_id              uuid references live_session_series(id) on delete set null,
  provider               text not null check (provider in ('zoom','google_meet','teams','jitsi','other_link','bigbluebutton')),
  meeting_url            text check (meeting_url ~ '^https://' and char_length(meeting_url) <= 2048),
  starts_at              timestamptz not null,
  duration_minutes       smallint not null default 60 check (duration_minutes between 5 and 600),
  join_window_minutes    smallint not null default 15 check (join_window_minutes between 0 and 120),
  reminder_minutes       smallint not null default 30 check (reminder_minutes in (0,10,30,60,1440)),
  status                 text not null default 'scheduled' check (status in ('scheduled','cancelled')),
  cancelled_at           timestamptz,
  ended_at               timestamptz,
  attendance_threshold_percent smallint not null default 60 check (attendance_threshold_percent between 10 and 100),
  allow_observers        boolean not null default false,
  assistants_moderate    boolean not null default true,
  -- Tier B room settings (null when provider is not bigbluebutton)
  separate_group_rooms   boolean,
  wait_for_moderator     boolean,
  record                 boolean,
  record_from_start      boolean,
  hide_record_button     boolean,
  mute_on_start          boolean,
  lock_camera            boolean, lock_mic boolean, lock_private_chat boolean,
  lock_public_chat       boolean, lock_notes boolean, hide_user_list boolean,
  user_limit             smallint check (user_limit between 0 and 1000),
  welcome_message        text check (char_length(welcome_message) <= 500),
  slides_file_id         uuid references files(id) on delete set null,
  guests_allowed         boolean not null default false,
  guests_need_approval   boolean not null default true,
  guest_link_id          uuid unique,
  guest_password_hash    text,
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade,
  check ((provider = 'bigbluebutton') = (meeting_url is null)),
  check ((status = 'cancelled') = (cancelled_at is not null)),
  check (not guests_allowed or (provider = 'bigbluebutton' and guest_link_id is not null and guest_password_hash is not null))
);
create index on content_live_sessions (starts_at) where status = 'scheduled';   -- reminders, dashboard

create table live_session_moderators (          -- extra moderators beyond the role defaults
  content_item_id bigint not null references content_live_sessions(content_item_id) on delete cascade,
  user_id         bigint references users(id) on delete cascade,
  group_id        bigint references groups(id) on delete cascade,
  check (num_nonnulls(user_id, group_id) = 1),
  unique nulls not distinct (content_item_id, user_id, group_id)
);

create table live_session_rooms (               -- one BBB meeting run (per group when separate rooms)
  id                  bigint generated always as identity primary key,
  content_item_id     bigint not null references content_live_sessions(content_item_id) on delete cascade,
  group_id            bigint references groups(id) on delete set null,
  meeting_id          text not null,            -- uuid or uuid-g{group}
  internal_meeting_id text unique,              -- from BBB create
  created_at          timestamptz not null default now(),
  ended_at            timestamptz
);
create index on live_session_rooms (content_item_id);

create table live_session_joins (               -- click and join log (Tier A and B)
  id               bigint generated always as identity,
  content_item_id  bigint not null references content_live_sessions(content_item_id) on delete cascade,
  room_id          bigint references live_session_rooms(id) on delete set null,
  user_id          bigint references users(id) on delete cascade,      -- null for guests
  guest_name       text,
  source           text not null check (source in ('link_click','bbb_join','bbb_guest_join')),
  role             text check (role in ('moderator','viewer')),
  joined_at        timestamptz not null default now(),
  primary key (id, joined_at)
) partition by range (joined_at);

create table live_session_attendance (
  content_item_id   bigint not null references content_live_sessions(content_item_id) on delete cascade,
  user_id           bigint not null references users(id) on delete restrict,
  minutes           smallint check (minutes between 0 and 1440),
  first_join_at     timestamptz,
  last_leave_at     timestamptz,
  talk_seconds      integer, chats integer, raised_hands integer, poll_votes integer,   -- informational
  computed_status   text check (computed_status in ('present','partial','absent','not_recorded')),
  override_status   text check (override_status in ('present','late','absent','excused')),
  override_note     text check (char_length(override_note) <= 255),
  overridden_by     bigint references users(id) on delete set null,
  overridden_at     timestamptz,
  source            text not null check (source in ('bbb_analytics','bbb_polling','csv_import','manual')),
  updated_at        timestamptz not null default now(),
  primary key (content_item_id, user_id),
  check ((override_status is null) = (overridden_at is null))
);

create table live_session_recordings (
  id               bigint generated always as identity primary key,
  content_item_id  bigint not null references content_live_sessions(content_item_id) on delete cascade,
  room_id          bigint references live_session_rooms(id) on delete set null,
  record_id        text not null unique,          -- BBB recordID
  status           text not null check (status in ('processing','published','unpublished','deleted')),
  title            text,
  duration_seconds integer,
  size_bytes       bigint,
  playback         jsonb not null default '[]',   -- [{format, url, length}] from BBB; display only
  is_protected     boolean not null default false,
  ready_at         timestamptz,
  deleted_at       timestamptz,
  deleted_by       bigint references users(id) on delete set null,
  created_at       timestamptz not null default now()
);

create table bbb_callback_receipts (            -- idempotency of callbacks
  kind                text not null check (kind in ('recording_ready','analytics')),
  internal_meeting_id text not null,
  received_at         timestamptz not null default now(),
  primary key (kind, internal_meeting_id)
);
```

Notes: no `university_id`. `live_session_joins` is partitioned monthly with 2-year retention (spec 060 policy). BBB server URL and secret are site settings (spec 061) with the secret encrypted. Models: `LiveSession` (`LiveSessionQuery::upcomingFor(User)`, `joinableNow()`), `LiveSessionAttendance`, `LiveSessionRecording`. Actions: `CreateLiveSessionAction`, `CreateLiveSessionSeriesAction`, `RescheduleLiveSessionAction`, `CancelLiveSessionAction`, `JoinLiveSessionAction`, `StartBbbRoomAction`, `EndBbbRoomAction`, `HandleBbbRecordingReadyAction`, `HandleBbbAnalyticsAction`, `ComputeAttendanceAction`, `OverrideAttendanceAction`, `ImportAttendanceCsvAction`, `ProposeMarksFromAttendanceAction`. Jobs: `SendLiveSessionReminder` (delayed job per session, re-queued on change), `SyncBbbRecordings`, `PollBbbMeetings`, `CheckBbbHealth`. DTOs: `LiveSessionData`, `BbbMeetingInfoData`, `AttendanceRowData`.

Moodle comparison: `bigbluebuttonbn` (46 columns incl. plaintext passwords and `participants` JSON in a text column), `bigbluebuttonbn_recordings`, `bigbluebuttonbn_logs` (no keys, unbounded, `meta` JSON text).

## 9. Events, notifications and audit

| Domain event | Fired by | Notified | Channel | Audit (spec 060) |
| --- | --- | --- | --- | --- |
| `LiveSessionScheduled` | CreateLiveSessionAction | students who can see it, only if teacher ticks "Notify students" | in-app, push | `live_session.created` |
| `LiveSessionReminderDue` | SendLiveSessionReminder | students who can see it | in-app, push; email off by default; WhatsApp off (opt-in per university for critical only) | none |
| `LiveSessionRescheduled` | RescheduleLiveSessionAction | same audience | in-app, push, email | `live_session.rescheduled` old/new time |
| `LiveSessionCancelled` | CancelLiveSessionAction | same audience | in-app, push, email | `live_session.cancelled` |
| `BbbRoomStarted` / `BbbRoomEnded` | Start/EndBbbRoomAction | students waiting on the page (broadcast) | live update | `live_session.room_started` (activity_log) |
| `LiveSessionJoined` | JoinLiveSessionAction | none | | activity_log |
| `RecordingAvailable` | HandleBbbRecordingReadyAction / SyncBbbRecordings | members who can see the item | in-app, push | activity_log |
| `RecordingDeleted` | DeleteRecordingAction | none | | `live_session.recording_deleted` (audit_log) |
| `AttendanceOverridden` | OverrideAttendanceAction | none | | `live_session.attendance_overridden` old/new (audit_log) |
| `BbbServerDown` / `BbbServerRecovered` | CheckBbbHealth | site_admins | in-app, email | activity_log |

New notification types (spec 050): `live_session.reminder` (normal, digest no, email Off, push On, WhatsApp Off), `live_session.changed` (normal, email On, push On), `live_session.cancelled` (critical when within 24 h of start: email F, push F, WhatsApp On; otherwise normal), `live_session.recording_available` (low, email Off, push On), `live_session.server_down` (critical, site_admin).

Moodle: message providers `recording_ready` and `instance_updated`; events in `classes/event/` (meeting created, joined, left, ended, recording viewed, published, deleted...).

## 10. Interface notes

- **Course page:** a session row shows provider icon, date and time, and a live state chip: "Starts in 20 min", "Live now" (pulsing indigo dot; brick is kept for brand and AI moments), "Ended", "Cancelled". The Join button appears inline only in the join window. Classic: row in the section list; Modern: card with countdown.
- **Session page:** time in the university zone with the user's local zone if different ("10:00 Baghdad, 08:00 your time"), Join button, recordings list, attendance tab for staff.
- **Waiting room (Tier B):** full-screen page "Waiting for the teacher to start" with a live indicator, no polling spinner jitter; auto-redirect when the room starts (broadcast via Reverb, poll fallback every 15 s).
- **Attendance:** table with student, minutes, status chip, override menu; group filter; XLSX export; Western digits.
- **RTL and locales:** all 5 locales (Badini `kmr-Arab`, Sorani `ckb`, Arabic `ar` RTL; Kurmanji `kmr`, English `en` LTR). Date and time with Western digits; weekday names localised. BBB client language set from the user's locale (FR-016); Kurdish BBB client translations are incomplete, so Sorani users may see Arabic or English in the room (noted in help text).
- **Phone-first:** Join opens the provider app via universal links where available; BBB works in mobile browsers; the session page is under 50 KB of JS.

## 11. Performance and Octane notes

- Join spike: 300 students pressing Join within one minute = 5 requests per second; each Join does 1 Redis read (`getMeetingInfo` cache 15 s, one upstream call per meeting per 15 s, guarded by a Redis lock to avoid a thundering herd) and 1 insert into `live_session_joins`.
- Waiting-room polling uses Reverb broadcast first; HTTP poll every 15 s only as fallback; the poll endpoint reads Redis only.
- Reminders are delayed jobs on the `notifications` queue (spec 050), never the `exam` queue.
- Dashboard "Upcoming" query uses the partial index on `starts_at` and the course membership cache; no N+1 (one query for all sessions in the user's courses in the next 7 days).
- `BigBlueButtonClient` is stateless; server URL and secret read from settings per call (settings cached in Redis); no per-request data in singletons (Octane).
- Polling attendance (`PollBbbMeetings`) runs only for rooms currently live; at most one job per room every 2 minutes.

## 12. Edge cases

- Teacher edits the Zoom URL 5 minutes before start: students who loaded the page earlier get the new URL when they press Join (Join goes through Kani's redirect endpoint, not a cached link).
- Session spans midnight (22:00 for 180 minutes): shown with both dates; dashboard puts it under the start date.
- Student in two groups with separate group rooms: asked to pick a group room; joins logged per room.
- BBB server down at start time: Start returns "Live sessions are unavailable right now"; teacher can switch the session to an outside link in one step ("Use a link instead"), which notifies students.
- Recording callback arrives for a deleted session item (in recycle bin): stored against the item; visible if restored; purged with the item.
- Same student in two tabs in BBB: intervals merged (6.2), minutes not double-counted.
- Guest uses a Kani user's name: guest joins are labelled "(guest)" in BBB via `fullName` suffix and in the attendance list.
- Daylight saving: Asia/Baghdad has none; for sites in zones with DST, series occurrences keep local wall time.
- Course archived: sessions read-only; recordings stay viewable; no new rooms.
- Student unenrolled: attendance rows kept for history (never deleted on unenrol).

## 13. Out of scope (not planned)

- Zoom, Microsoft Teams and Google Meet API integrations (auto-create meetings with the university's account, pull participant reports automatically). Could be a later spec using each vendor's OAuth app; CSV import (FR-011) covers attendance meanwhile.
- BBB recording import across activities and from deleted activities (Moodle `importrecordings_enabled`, `import_view.php`).
- Engagement-based completion (chats, talks, raise hand, polls, emojis).
- BBB sub-plugins (`bbbext_*` extension API).
- Breakout room management from Kani, shared whiteboard export, live captions/transcription (BBB features configured on the server).
- An attendance module for in-person classes (kani-mapping "Later" item 7; decide with the pilot whether Kani or the ministry's Zanko records attendance).

## 14. Moodle import mapping

| Moodle (.mbz `activities/bigbluebuttonbn_<id>/bigbluebuttonbn.xml`) | Kani |
| --- | --- |
| `name`, `intro` | `content_items.title`, `description` |
| `type` 0 (room and recordings) / 1 (room only) | `live_session` with provider `bigbluebutton` if Tier B is on, otherwise `other_link` with empty URL and a warning "Add a meeting link" |
| `type` 2 (recordings only) | not imported as a session; listed in the import report |
| `openingtime` | `starts_at`; if empty, the import uses the course start and marks "Time not set" |
| `closingtime − openingtime` | `duration_minutes` (clamped 5 to 600; default 60 when closing time is empty) |
| `wait`, `record`, `recordallfromstart`, `recordhidebutton`, `muteonstart`, `disablecam`, `disablemic`, `disableprivatechat`, `disablepublicchat`, `disablenote`, `hideuserlist`, `userlimit`, `welcome` | same-named Kani room settings |
| `participants` (JSON rules: all/role/user -> moderator/viewer) | role rules map to defaults; `user` rules for users found in the course become `live_session_moderators` |
| `guestallowed`, `mustapproveuser` | `guests_allowed` (off unless site guest access is on), `guests_need_approval`; `guestpassword` not imported (new password generated) |
| `moderatorpass`, `viewerpass`, `meetingid`, `voicebridge` | dropped |
| `completionattendance` | completion "attended at least N minutes" |
| `completionengagement*` | dropped with warning |
| `grade` > 0 | grade item `source_type = 'live_session'`, max = grade; scale grades (negative) not imported |
| `bigbluebuttonbn_recordings` | not imported (recordings live on the old BBB server); listed with their `recordingid` for manual follow-up |
| `bigbluebuttonbn_logs` (Join/Summary) | optional: Summary logs to `live_session_attendance` with source `bbb_analytics` |

## 15. Open questions

1. Does the pilot university (or any client) run its own BigBlueButton server? If none does, build Tier A only.
2. Should Tier A (scheduled link with reminders and dashboard entry) be pulled into v1 as an extension of the Link item? It is about a week and answers community-demand #9. Guess: yes, if the pilot uses online lectures.
3. Is online attendance evidence required by the ministry or the university (for example for a 10% attendance mark or exam eligibility)? Affects FR-024 to FR-027 priority.
4. Default reminder channel: push only (assumed) or WhatsApp for the first lecture of term?
5. Should students' meeting joins be visible to them ("You attended 81 minutes")? Assumed yes.

## Changes needed in v1 specs

| Spec | Change |
| --- | --- |
| 011 | Add `live_session` to `content_items.type` CHECK; detail table `content_live_sessions`; allow slides PDF as a `files` owner (via `content_item_id`, purpose `attachment`) |
| 052 | Add live sessions to the Upcoming widget and iCal feed (event start/end, not a deadline) |
| 050 | Add notification types `live_session.reminder`, `live_session.changed`, `live_session.cancelled`, `live_session.recording_available`, `live_session.server_down` |
| 040 | Add `live_session` to `grade_items.source_type` (manual-entry activity item) |
| 013 | Add completion condition "attended at least N minutes" for live sessions |
| 002 | Add abilities `live_session.manage`, `join`, `moderate`, `attendance_view`, `attendance_edit`, `recordings_manage` |
| 061 | Settings `live_sessions.enabled`, `live_sessions.bbb_enabled`, BBB server URL, encrypted secret, checksum algorithm, teacher-editable locks, guest access switch; health check "BBB server" |
