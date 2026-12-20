# Attendance

Spec ID: 110 | Status: Draft | Version scope: later | Depends on: 002 (roles and permissions), 003 (enrolment), 004 (groups), 005 (SIS sync, for timetables later), 010 (courses, `academic_terms`, `org_units`), 011 (content items), 012 (course copy), 013 (completion), 040 (gradebook), 041 (grade finalise), 050 (notifications), 052 (dashboard), 060 (audit log), 061 (site administration), 062 (reports)

## 1. Summary

A teacher keeps a register for each course: a list of sessions (lectures, labs), and for each session a status per student (Present, Absent, Late, Excused). Students can mark themselves present with a session code or a rotating QR code shown on the projector, limited to the session time and, optionally, the campus network. Kani calculates each student's absence percentage the way Iraqi and KRG universities count it, warns students and staff at the university's thresholds (for example 5%, 7% and 10% without excuse), lists students over the limit for the exam committee, and can feed an attendance grade into the gradebook. A university that records attendance in the Ministry's Zanko system can instead switch the register off and show a link to Zanko, or export in a format to upload there.

Why later: kani-mapping.md section 3, item 7: "The plugin runs on 20,538 Moodle sites, but the Ministry's Zanko system already records attendance. Decide with the pilot whether Kani should do it or link to Zanko." community-demand.md ranks it number 4 and recommends v1; the mapping keeps it later. Build it right after the pilot if the pilot university does not use Zanko for attendance, or keep only the link-and-export mode (FR-060 to FR-063) if it does.

Source note: `mod_attendance` is a third-party plugin and is **not in Moodle 5.3.2 core**; there is no code for it in `/home/claude/src/moodle`. Its behaviour below is taken from docs.moodle.org (Attendance pages for 5.3), the plugin page on moodle.org, the plugin README on GitHub (danmarsden/moodle-mod_attendance, branch `MOODLE_503_STABLE`) and its English language file. Every "Moodle plugin:" note in this spec is **from docs, not code**.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Sets up the register, statuses and sessions, takes attendance, opens self-marking, edits records, approves excuses, sees reports, exports, links the grade |
| assistant | Takes attendance and edits records for their groups when `assistants_can_take_attendance` is on (default on); sees reports for their groups |
| student | Marks themselves present with a code or QR when allowed, sees their own record and percentage, submits an absence excuse |
| org_manager (dean, head of department) | Sees department and college attendance reports, the "over the limit" list, receives threshold warnings for their unit, approves excuses when the unit policy says so, sets unit thresholds |
| org_viewer (quality assurance) | Read-only reports for their unit |
| registrar | Read-only reports site-wide; exports for the exam committee and for Zanko |
| site_admin | Site defaults: thresholds, statuses, self-marking network ranges, Zanko mode |
| viewer | Read-only register (identities per `viewers_see_identities`) |
| guest | No access |

## 3. User stories

### US-1 Set up the register (P1)
As a teacher, I want a register for my course with the university's statuses already in place, so that I can start taking attendance in one minute.

Acceptance scenarios:
1. Given course CS201 and site default statuses Present (P, 2 points), Late (L, 1 point), Excused (E, 0 points, excused), Absent (A, 0 points, absent), When I add an Attendance register "Lectures", Then a content item of type `attendance` is created with those 4 statuses copied in that order.
2. Given I rename Late to "Late (more than 10 min)" and set its points to 1.5, Then only this register changes; the site defaults stay.
3. Given the register has records using "Late", When I try to delete "Late", Then it is hidden from new marking but kept on old records ("Hidden statuses stay on past records").
4. Given I try to save a register with no status flagged "counts as absent", Then save is refused with "At least one status must count as absent".

### US-2 Create sessions from the timetable (P1)
As a teacher, I want to create all lecture sessions for the term at once, so that I do not add 30 sessions by hand.

Acceptance scenarios:
1. Given term "2026-2027 Semester 2" runs 2027-02-14 to 2027-06-10, When I add repeating sessions every Sunday and Tuesday 08:30 to 10:00 from 2027-02-14 to 2027-06-01, every 1 week, Then 32 sessions are created, each 90 minutes, 1.5 hours.
2. Given 2027-03-21 (Newroz) is in the university's holiday list (061), Then sessions on 2027-03-21 are skipped and the preview says "1 date skipped: Newroz".
3. Given group mode separate and I choose group "Lab B", When I add weekly lab sessions on Wednesday 12:00 to 14:00, Then those sessions apply only to Lab B students.
4. Given a preview of 32 sessions, When I change "every 1 week" to "every 2 weeks", Then the preview shows 16 sessions before I confirm.

### US-3 Take attendance on a phone (P1)
As a teacher, I want to mark 120 students quickly on my phone, so that it takes less time than calling names.

Acceptance scenarios:
1. Given session Sunday 2027-03-07 08:30 with 120 students, When I open "Take attendance", Then students are listed by family name with photos, all unmarked, with buttons P, L, E, A per row.
2. When I press "All Present" and then tap A for 7 students, Then 113 are Present and 7 Absent; on Save the 120 records are stored in one request and the session shows "Taken 08:41 by Dr. Azad".
3. Given I add the remark "Arrived 25 min late" to Shilan's Late status, Then the remark is stored with the record and visible to Shilan.
4. Given my connection drops while marking, When I press Save, Then the marks are kept on the phone and sent automatically when the connection returns, and the page shows "Saved on this phone, will upload when online".
5. Given an assistant marked the same session 2 minutes earlier, When my offline save arrives, Then records the assistant changed after my page was loaded are not overwritten; I see "3 records were changed by Ari meanwhile" with both values to choose from.

### US-4 Students mark themselves with a rotating QR code (P1)
As a teacher, I want students to scan a QR code on the projector, so that 200 students are marked in 2 minutes and a photo of the code sent to friends does not work.

Acceptance scenarios:
1. Given self-marking with rotating QR is on for the session 08:30 to 10:00 and the window "first 15 minutes", When I press "Show QR" at 08:32, Then a full-screen QR and a 6-character code appear and change every 15 seconds.
2. Given Hana scans at 08:35 while signed in, Then she is marked Present with method `self_qr` and sees "You are marked Present for CS201, Sun 7 Mar 08:30".
3. Given a QR image taken at 08:35:00 is scanned at 08:35:50, Then marking is refused with "This code has expired. Scan the code on the screen again." (code valid for its 15-second slot plus a 10-second margin).
4. Given the window closed at 08:45, When Diyar scans at 08:47, Then he is refused with "Self-marking for this session closed at 08:45"; the teacher can still mark him.
5. Given "Mark late after 10 minutes" is on, When Ari scans at 08:42, Then he is marked Late, not Present.
6. Given a student is not enrolled in CS201, Then scanning shows "You are not a student of this course" and nothing is stored.

### US-5 Network and shared-device checks (P2)
As a teacher, I want self-marking only from the campus Wi-Fi, and one device per student, so that students at home cannot mark themselves.

Acceptance scenarios:
1. Given the register allows networks `10.20.0.0/16, 185.71.4.0/24`, When Rawan marks from IP 37.236.10.5, Then she is refused with "Connect to the university Wi-Fi to mark attendance".
2. Given "One device per student" with 60 minutes, When Diyar marks from the same device token and IP that Hana used 3 minutes earlier, Then he is refused with "This device was already used to mark another student"; the teacher sees the attempt in the session log.
3. Given a refusal, Then it is recorded (student, time, reason, IP) for the teacher, never as a status.

### US-6 Unmarked students at the end of the session (P1)
As a teacher, I want students who did not scan to become Absent automatically when the session ends, so that I do not forget to finish the register.

Acceptance scenarios:
1. Given "When the session ends, set unmarked students to Absent" is on, When the session ends at 10:00, Then within 5 minutes every unmarked active student of the session gets Absent with method `auto` and the session becomes "Taken (automatic)".
2. Given a student was suspended at 09:00, Then no record is created for them.
3. Given the teacher later changes one of those Absent records to Present, Then the change is stored with the teacher as `marked_by` and the old value in history.

### US-7 My attendance (P1)
As a student, I want to see my attendance and how close I am to the limit, so that I am not surprised by a warning.

Acceptance scenarios:
1. Given CS201 has 32 planned sessions (48 hours), 12 taken, and Shilan was Absent 2 times (3 hours) without excuse and Excused 1 time (1.5 hours), When she opens "My attendance", Then she sees a list of the 12 sessions with status and remark, "Unexcused absence: 3 of 48 hours (6.3%)", "All absence: 4.5 of 48 hours (9.4%)", the limits "Warning at 5%, final warning at 10%, limit 10% unexcused / 15% total", and "You have had 1 warning".
2. Given the dashboard (052), Then a course card shows "Absence 6.3%" with a warning colour when over the first threshold.
3. Given the teacher hid attendance from students (`show_to_students = false`), Then she sees nothing but the teacher still sees her record.

### US-8 Threshold warnings (P1)
As a head of department, I want students warned automatically at the university's absence thresholds, and to be told who passed the limit, so that we follow the regulations without manual counting.

Acceptance scenarios:
1. Given unit thresholds for College of Engineering: level 1 "Initial warning" at 5% unexcused, level 2 "First warning" at 7% unexcused, level 3 "Final warning" at 10% unexcused or 15% total, When a taken session pushes Shilan's unexcused absence from 4.7% to 6.3%, Then she gets "Attendance warning (initial) for CS201: 6.3% unexcused absence" (in-app, push, email) and a warning record is stored with level 1, percentage 6.3 and the session that triggered it.
2. Given she later drops back to 4.7% (a record corrected to Excused) and then rises again to 6.3%, Then no second level-1 warning is sent (each level once per student and course).
3. Given level 3 is reached, Then the student, the course teachers and the head of department (org_manager of the course's unit) are notified, and the student appears on the "Over the limit" list for CS201.
4. Given "Number of taken sessions before warnings" = 3, When the first taken session gives 1 absence out of 1 session, Then no warning is sent until 3 sessions are taken. (With basis "planned" this matters little; with basis "taken" it prevents warnings in week 1.)
5. Given the warning list for the department, When I export it, Then I get a sheet with student number, name, course, level, percentage and date, ready to post on the department board as the regulations require.

### US-9 Over-the-limit list for the exam committee (P1)
As a dean, I want the list of students who passed the absence limit per course, so that the committee decides who is barred or failed, and Kani does not decide by itself.

Acceptance scenarios:
1. Given 3 students in CS201 are over 10% unexcused, When I open "Over the limit" for College of Engineering, term Semester 2, Then I see those 3 with percentages, warnings sent, excuse requests pending, and a decision column.
2. When the committee records decision "Barred from final exam" for Shilan with reason "Committee meeting 2027/05/20" (at least 10 characters), Then the decision is stored with who and when, Shilan is notified, and the gradebook shows the flag "Barred (attendance)" next to her name for the teacher; no grade is changed.
3. Given the decision "Excuse accepted, no action", Then the student is marked as reviewed and stays off the list unless she passes a higher threshold.

### US-10 Absence excuses (P2)
As a student, I want to submit a medical report for days I was absent, so that my absences are counted as excused.

Acceptance scenarios:
1. Given Shilan was Absent on 2027-03-07 and 2027-03-09, When she submits an excuse for 2027-03-07 to 2027-03-09 with reason "Hospital" and a PDF (max 10 MB), Then a request is stored covering the 2 sessions in CS201 and the matching sessions of her other courses in those dates, and each course's teacher (or the unit office, per policy) sees it.
2. When the teacher approves it, Then those Absent records change to Excused with remark "Excuse approved (request 2027-114)", percentages are recalculated, and Shilan is notified.
3. When the request is rejected with a reason, Then records stay Absent and Shilan sees the reason.
4. Given the unit policy "Excuses approved by the department office", Then teachers see the request read-only and org_manager of the unit approves.

### US-11 Attendance grade (P2)
As a teacher, I want attendance to be worth 10 marks in the gradebook, so that the attendance mark is calculated for me.

Acceptance scenarios:
1. Given the register is linked to a gradebook item "Attendance" with max 10 points and the method "points over taken sessions", When Diyar has 38 of 40 possible points over 20 taken sessions, Then the item shows 9.50.
2. Given method "percentage present over planned sessions" and Diyar was present at 18 of 32 planned sessions by week 10, Then the item shows 5.63 and the student sees "So far" (040).
3. Given the teacher overrides Diyar's attendance mark in the gradebook (040), Then the override wins and later attendance changes show "activity changed under override".

### US-12 Reports (P1)
As a teacher, I want a register grid and an Excel export, so that I can print it for the department.

Acceptance scenarios:
1. Given 120 students and 12 taken sessions, When I open the report, Then I see a grid of students by sessions with status acronyms, and per student: P/L/E/A counts, points, percentage, unexcused and total absence percentages, warnings level; filter by group and by "over threshold only".
2. When I export to Excel in locale `ar`, Then the sheet is right-to-left, has student number as text, one column per session headed `2027-03-07 08:30`, Western digits, and an "About" sheet (062).
3. Given the dean opens "Attendance by course" for the department, Then one row per course shows students, sessions planned and taken, average attendance, number of students over each threshold, and courses with no session taken in the last 14 days.

### US-13 Use Zanko instead (P1 for universities that use Zanko)
As a site admin of a university that records attendance in Zanko, I want Kani's register switched off and a link to Zanko shown, so that lecturers do not record attendance twice.

Acceptance scenarios:
1. Given site setting `attendance.mode = external` and URL `https://zanko.example.krd/attendance`, Then teachers cannot add Attendance registers, and each course page shows a card "Attendance is recorded in Zanko" with an "Open Zanko" button (opens in a new tab).
2. Given `attendance.mode = both`, Then registers can be used and a "Export for Zanko" action produces the configured CSV layout per session.
3. Given `attendance.mode = kani` (default), Then no Zanko card is shown.

## 4. Functional requirements

### Register and statuses
- FR-001: A register MUST be a content item of type `attendance` (011) with a 1:1 row in `attendance_registers`. A course MAY have several registers (for example "Lectures" and "Labs"); reports combine them only when the teacher marks them `counts_for_course_limit` (default true).
- FR-002: Each register MUST have its own status set, copied from the unit default (or site default) on creation: 1 to 10 statuses, each with acronym (1 to 3 characters, unique in the register), label per locale, points (0.00 to 100.00), `kind` in {`present`, `late`, `excused`, `absent`}, `self_mark_minutes` (NULL = not selectable by students; otherwise how many minutes after session start a student may select it), position, visible flag.
- FR-003: At least one visible status MUST have kind `absent`, and at least one kind `present`. The highest points value among visible statuses defines `max_points` of a session.
- FR-004: A status used by any record MUST NOT be deleted; it MAY be hidden (not offered for new marks, still shown on old records). Changing its points MUST recompute affected percentages and grades and MUST be audited.
- FR-005: Register settings and defaults: `show_to_students` (true), `limit_basis` ('planned'; or 'taken'), `measure` ('hours'; or 'sessions'), `counts_for_course_limit` (true), `self_marking` ('off'), self-mark options (FR-020 to FR-027), `auto_mark_at_end` (false) with `auto_mark_status_id`, group mode and grouping (004).

Moodle plugin (from docs, not code): default status set Present, Absent, Late, Excused, each with an acronym and points, editable per activity under "Status set"; statuses can be added; each status has an availability limit ("Restrict availability of this status", `availability_help`) used for student self-marking; a "set unmarked" status (`setunmarked_help`: "set this status if a student has not marked their own attendance"). Docs note that pressing Add loses unsaved edits and vice versa. Commenters on the plugin page report that "statuses cannot be cleared once set" (GitHub issue 284). Kani differs: a `kind` per status (the plugin has only points, so "absence" must be inferred), which the regional absence rules need; statuses with records are hidden, not deleted; a record MAY be cleared (FR-016).

### Sessions
- FR-006: A session MUST have `starts_at` (timestamptz), `duration_minutes` (5 to 600), optional `group_id` (NULL = all students of the register's population), optional description (500 characters), `kind` label (lecture, lab, tutorial, exam, other) and `hours` (default `duration_minutes / 60`, editable 0.25 to 10).
- FR-007: Repeating creation MUST take first date, start time, duration, weekdays, every N weeks (1 to 4), last date (within 1 year), group, description; it MUST skip dates in the university holiday calendar (061 `holidays`) and show a preview with the count and skipped dates; at most 400 sessions per action.
- FR-008: Sessions MUST be importable from CSV/XLSX (columns `date` `yyyy-mm-dd`, `from` `HH:MM`, `to` `HH:MM`, optional `group` by name or SIS code, `description`, `kind`), validated fully before any write, with a preview.
- FR-009: A session MAY be edited at any time; moving `starts_at` of a taken session MUST require confirmation and MUST be audited; deleting a taken session MUST require typing the session date and MUST delete its records (audited with counts) and recompute percentages.
- FR-010: A session MAY be cancelled (`cancelled_at`, reason): cancelled sessions MUST be excluded from planned and taken counts and shown struck through.
- FR-011: When the course's group membership changes, a group session's population MUST be evaluated at marking time; records already stored MUST NOT be removed when a student leaves the group.

Moodle plugin (from docs, not code): sessions are "Common" (all students) or for one or more groups; "Create multiple sessions" with first date, duration, last date, weekday checkboxes and frequency in weeks; CSV import with headers `course, groups, sessiondate, from, to, description, repeaton, repeatevery, repeatuntil, studentscanmark, passwordgrp, randompassword, subnet, automark, autoassignstatus, absenteereport, preventsharedip, preventsharediptime, calendarevent, includeqrcode, rotateqrcode`; the docs list known issues ("repeaton does not work; Password does not save"). Each session has "Include session when calculating absentee report" (`includeabsentee`) and "Create calendar event for session". Kani differs: holidays skipped, cancelled sessions, hours per session.

### Taking attendance
- FR-012: Holders of `attendance.take` MUST be able to mark a session at any time after it is created (before, during or after the session), with "Set all to …" per status and per-row status and remark (500 characters).
- FR-013: A save MUST send the whole set of changed rows with the `version` each row had when the page loaded; rows whose version changed meanwhile MUST NOT be overwritten and MUST be returned as conflicts (US-3.5); all other rows MUST be stored in one transaction.
- FR-014: The marking page MUST work offline as a PWA: changes are queued in IndexedDB with the row versions and sent when online (same conflict rule); a queued save older than 7 days MUST be refused by the server with a message to re-check.
- FR-015: Only active students (and suspended when the teacher ticks "Show suspended") of the session's population MUST be listed; teachers, assistants and viewers MUST NOT be markable.
- FR-016: A record MAY be cleared (back to unmarked) by holders of `attendance.take`; clearing MUST be audited.
- FR-017: Every change to a record MUST append a row to `attendance_record_history` (old status, new status, by, method, at).
- FR-018: A session becomes `taken` when at least one record exists; `taken_at` and `taken_by` record the first save; "fully taken" is shown when every population member has a record.
- FR-019: In separate group mode, an assistant without all-groups access MUST see and mark only students of their groups (004 FR-017), and only sessions for their groups or for all students.

Moodle plugin (from docs, not code): the teacher clicks the session's take button; clicking a status column heading sets all students; remarks hold details "such as absence reason or minutes late"; capabilities `mod/attendance:takeattendances` and `mod/attendance:changeattendances` separate first marking from changing. Kani: one ability with history and conflict control; offline marking added (the plugin has none; poor connectivity is common in the region, kani-mapping "Only 24.4% of students in an Erbil study had good internet").

### Student self-marking
- FR-020: `self_marking` MUST be one of `off`, `code` (a 6-character code from an alphabet without look-alike characters `ABCDEFGHJKMNPQRSTUVWXYZ23456789`, fixed per session), `rotating` (code and QR change every `rotate_seconds`, default 15, 10 to 60, accepted for the current and previous slot within `rotate_margin_seconds`, default 10).
- FR-021: Self-marking MUST be accepted only between `starts_at - 5 minutes` and `starts_at + self_mark_window_minutes` (default 15, 1 to 240), and only after a teacher has opened it for that session ("Open self-marking") unless `self_mark_auto_open` is true.
- FR-022: The QR MUST encode a URL `/{locale}/a/{session_public_id}?c={code}`; opening it signed in MUST mark the student; signed out MUST go through login and return. The code MUST be verified as `HMAC-SHA256(session_secret, floor(unix_time / rotate_seconds))` truncated to 6 characters of the alphabet; `session_secret` (32 random bytes) MUST be stored encrypted and never sent to clients except the teacher's projector page, which computes codes from a short-lived token refreshed every 5 minutes.
- FR-023: The status given by self-marking MUST be the visible status of kind `present` (or `late` after `late_after_minutes`, when set) whose `self_mark_minutes` allows it; students MUST NOT choose Excused or Absent.
- FR-024: When `allowed_networks` (list of CIDR ranges, IPv4 and IPv6, at most 50) is set on the register or site, self-marking from other client IPs MUST be refused. The client IP MUST come from the trusted proxy configuration (Laravel `TrustProxies`), never from a raw header.
- FR-025: When `one_device_per_student` is on, a device (identified by a random device token stored in the browser and by IP) used to self-mark one student MUST NOT self-mark another student in the same session within `shared_device_minutes` (default 60).
- FR-026: A student who already has a record for the session MUST NOT change it by self-marking unless `students_can_update_own` is true and the window is open; a record set by staff MUST NEVER be changed by self-marking.
- FR-027: Every refused self-mark attempt MUST be logged in `attendance_self_mark_attempts` (session, user, reason, IP, at), kept 90 days, visible to the teacher; at most 10 attempts per student per session per minute (rate limit).

Moodle plugin (from docs, not code): "Allow students to record own attendance" (`studentscanmark`), "Students record attendance during session time" with "Session end (minutes)"; a unique password per session, optionally random (`randompassword`); a QR code that opens the recording page with the password filled in (`includeqrcode`); "Rotate QR code" with "Rotate QR code/password interval (seconds)" and "expiry margin (seconds)" (about every 15 seconds per the plugin page); "Require network address" with a comma-separated subnet list, configurable at activity level if the admin allows; "Prevent students sharing IP address" with "Time to allow re-use of IP address (minutes)"; "Allow students to update own attendance". Plugin page commenters report rotating passwords expiring out of order (`qr_pass_wrong`) and sign-in problems from the Moodle app. Kani differs: codes derived from time by HMAC (no stored password list to get out of order), device token plus IP (IP alone blocks whole classrooms behind one NAT), automatic Late after N minutes.

### Automatic marking
- FR-028: When `auto_mark_at_end` is true, a scheduled job (every minute) MUST, for sessions whose end (`starts_at + duration`) passed within the last 24 hours and that are not cancelled, create a record with `auto_mark_status_id` (kind `absent` by default) and method `auto` for every active population member without a record, then set `auto_marked_at`.
- FR-029: Automatic marking MUST be idempotent (unique record per session and student) and MUST NOT run for a session with self-marking `off` and no records at all, unless the register option `auto_mark_without_self_marking` is true (prevents a whole class becoming Absent when the teacher simply forgot).

Moodle plugin (from docs, not code): "Automatic marking" options "Disabled", "Yes" and "Set unmarked at end of session" (`automarkclose`), a scheduled task "Check for attendance sessions that require auto marking", capability `mod/attendance:manualautomark`, and "Auto-mark status availability handling". Kani keeps only "set unmarked at end"; marking from course access logs ("Yes") is not offered because opening the course page is not attendance.

### Calculations, thresholds and warnings
- FR-030: For each student and course (combining registers with `counts_for_course_limit`), Kani MUST compute: planned units (sessions or hours of non-cancelled sessions in the student's population), taken units, units by status kind, `unexcused_absence_percent`, `total_absence_percent` and `attendance_percent` per section 5.
- FR-031: Threshold rules MUST be defined per org unit (inherited down the tree, overridable at lower units by org_manager, default from site): an ordered list of 1 to 5 levels, each with a name (per locale), `unexcused_percent` and/or `total_percent` (either reaching triggers), `notify_student`, `notify_teachers`, `notify_unit_managers`, `adds_to_limit_list` (boolean).
- FR-032: Default rules (site setting, from the regional regulations found, to confirm per university): level 1 "Initial warning" unexcused 5%; level 2 "First warning" unexcused 7%; level 3 "Final warning / limit" unexcused 10% or total 15% with `adds_to_limit_list`.
- FR-033: After every change that affects a student's percentages (record change, session taken, cancelled, deleted, status points or kind change, excuse approval), the `EvaluateAttendanceThresholds` Action MUST run for the affected students (queued, debounced 2 minutes per course) and MUST send each level at most once per student and course (`attendance_warnings` unique per course, student, level). A warning already sent is never withdrawn; dropping below a level MUST NOT delete it.
- FR-034: Warnings MUST NOT be sent until at least `warn_after_taken` sessions are taken in the course (default 3) and MUST NOT be sent for courses that have ended more than 30 days ago.
- FR-035: Each warning MUST store level, both percentages, triggering session, notified users and time, and MUST be exportable per unit (US-8.5).
- FR-036: Kani MUST NOT change any grade, enrolment or exam eligibility because of attendance on its own. The "Over the limit" list (FR-037) is for people to decide.

Moodle plugin (from docs, not code): statistics "Over taken sessions" and "Over all sessions" (past and future), "Percentage over all sessions", "Points over taken sessions"; warnings: "Warn if percentage falls under" (overall percentage), "Number of sessions taken before warning", "Maximum number of e-mail warnings" ("only one warning per session is sent"), "Email user", custom subject and body with placeholders (`%userfirstname%`, `%coursename%`, `%warningpercent%`), "Notify other users" (who need `mod/attendance:viewreports`), a task "Send warnings to users", capability `mod/attendance:warningemails`, and an "Absentee report". The plugin warns on attendance points percentage, not on counted absences. Kani differs: thresholds on absence by kind (unexcused versus total), per org unit, multi-level, as the regulations define them.

Regional evidence (from a published regulation, not from Moodle): Tishk International University Student Regulations 2024-2025, Seventeenth Article: absence of 10% without a permitted excuse fails the student; 15% with a permitted excuse (death of a close relative, illness proven by medical report) leads to deferral; warnings at 5% ("initial"), 7% ("first initial") and a final warning above 10% (or 15% with special conditions); warnings posted on department boards with copies to the Ministry. Public universities may differ (Open question 1).

### Over-the-limit list and decisions
- FR-037: For each course, students who reached a level with `adds_to_limit_list` MUST appear on the course's "Over the limit" list, visible to teachers, org_manager and org_viewer of the unit, registrar and site_admin.
- FR-038: Holders of `attendance.decide` (org_manager, registrar, site_admin; teachers when the unit setting `teachers_record_attendance_decisions` is true) MUST be able to record a decision per student and course: `barred_from_exam`, `failed_for_absence`, `deferred`, `no_action`, with a reason of 10 to 500 characters; decisions MUST be audited (long retention) and notified to the student; a decision MAY be revised (new row, old kept).
- FR-039: The gradebook (040) grader view MUST show a flag for students with decision `barred_from_exam` or `failed_for_absence`; 041 grade submission MUST include the decision in the registrar sheet as a column "Attendance decision". No mark is changed.

### Excuses
- FR-040: A student MAY submit an excuse request for a date range (at most 30 days, not in the future beyond 7 days) with reason category (`medical`, `bereavement`, `official`, `other`), text (10 to 1,000 characters) and 0 to 3 files (PDF or image, 10 MB each, 011 file rules and virus scan).
- FR-041: The request MUST cover every session of the student's courses in that range (one `attendance_excuse_items` row per affected session); approval MAY be per session.
- FR-042: Approver by unit policy `excuse_approver`: `teacher` (default; each course's teachers approve their sessions) or `unit_office` (org_manager of the course's unit). Approving MUST change covered records of kind `absent` (or unmarked sessions in the past) to the register's first visible `excused` status with a remark, through the normal record history; records of kind present or late MUST stay unchanged.
- FR-043: Excuse files MUST be visible only to the student, the approvers and site_admin, never to other students or viewers.

Moodle plugin: no excuse workflow is documented (from docs, not code). Kani adds it because the regulations distinguish excused absence and require proof.

### Grade
- FR-044: A register MAY be linked to one gradebook item (040) with `source_type = 'attendance'`; the linked register is the source of the item's activity points.
- FR-045: Grade methods: `points_taken` = points earned / max points over taken sessions × item max; `points_planned` = points earned / max points over planned sessions × item max; `present_percent_planned` = units with kind present or late / planned units × item max. Excused records MAY be excluded from the denominator (`exclude_excused`, default true). Results MUST be rounded to 2 decimals only at display (040 rules apply).
- FR-046: Activity points MUST be exposed to 040 through a view `attendance_current_grades (register_id, student_id, points)`, recomputed on the `grades` queue in batches after record changes (debounced 2 minutes per register), never per page view.

Moodle plugin (from docs, not code): optional attendance grade pushed to the gradebook; "The Attendance module displays your current attendance grade based on the number of points you have earned to date"; a plugin page commenter notes the grade totals points for the whole course rather than only taken sessions. Kani makes the basis an explicit choice.

### Reports, export, dashboard
- FR-047: Course report: grid (students × sessions) with per-student summary columns (FR-030), filters (group, status, threshold level, date range), sticky headers; at most 60 session columns per screen with paging by month.
- FR-048: Student report: own sessions, statuses, remarks, percentages, limits, warnings, excuse requests (when `show_to_students`).
- FR-049: Unit report (added to 062 as "R8 Attendance"): per course: students, planned and taken sessions, average attendance percent, students per threshold level, last taken session date, flag "no attendance taken in 14 days"; drill down to the course report; org_viewer sees counts only (no names), per 062 FR-009 spirit.
- FR-050: Exports: XLSX and CSV (UTF-8 BOM) of the course grid, the warnings list and the over-the-limit list, following 062 export rules (RTL sheets, SIS IDs as text, Asia/Baghdad times, Western digits, "About" sheet).
- FR-051: 052 course cards MUST show the student's current unexcused absence percent when `show_to_students` and a threshold is configured, coloured by level.
- FR-052: Sessions MAY appear in the student's calendar feed (052 iCal) when the register option `sessions_in_calendar` is on (default off).

### Course copy, completion, privacy
- FR-053: Course copy (012) MUST copy registers, statuses and self-mark settings, and MAY copy sessions shifted by date (`DateShiftRegistry`: `attendance_sessions.starts_at`), never records, warnings, decisions or excuses.
- FR-054: Completion (013): registers support `complete_on_view` only (attendance is not a student task).
- FR-055: IP addresses and device tokens of self-marking MUST be kept at most 90 days, then nulled by a daily job; records keep the method but not the IP.

### Zanko and external mode
- FR-060: Site setting `attendance.mode` MUST be one of `kani` (default), `external`, `both`.
- FR-061: In `external` mode, the `attendance` content type MUST NOT be offered; existing registers become read-only; each course page MUST show a card with the label (per locale, default "Attendance is recorded in Zanko") and URL from `attendance.external_url` (https only), opened in a new tab.
- FR-062: In `both` mode, an export "For external system" MUST produce a CSV per session or per date range with a configurable column map (site admin: column name, source field among `student_number`, `national_id` (when available from SIS), `course_sis_code`, `date`, `start_time`, `status_code`, `status_kind`, `remark`) and a configurable status code map (for example Present → `1`, Absent → `0`).
- FR-063: Direct API exchange with Zanko MUST NOT be built until the Ministry publishes an API and the university requests it (Open question 3).

## 5. Business rules and calculations

### 5.1 Definitions (per student s, course c, combining registers with `counts_for_course_limit`)

- Population: s is in a session's population if s is an active student member of the course at the session's start (or at marking time for future sessions) and, for group sessions, a member of the session's group.
- Unit of a session: `u = 1` when `measure = 'sessions'`, `u = hours` when `measure = 'hours'`.
- `planned = Σ u` over non-cancelled sessions in s's population within the term.
- `taken = Σ u` over those sessions that have a record for s.
- `absent_unexcused = Σ u` over records of kind `absent`.
- `absent_excused = Σ u` over records of kind `excused`.
- `late = Σ u` over records of kind `late` (counted as attended; a university MAY set `late_counts_as_absence_fraction`, default 0, e.g. 0.5 means two lates = one absence).
- `base = planned` when `limit_basis = 'planned'`, else `taken`.

```
unexcused_absence_percent = base = 0 ? 0 : (absent_unexcused + late_fraction * late) / base * 100
total_absence_percent     = base = 0 ? 0 : (absent_unexcused + absent_excused + late_fraction * late) / base * 100
attendance_percent        = taken = 0 ? null : (taken - absent_unexcused - absent_excused) / taken * 100
```

Percentages are stored with 4 decimals and shown with 1 decimal (half up). Threshold comparisons use the stored value with `>=`.

Example (US-7.1): measure hours, planned 48, unexcused 3, excused 1.5, late fraction 0: unexcused 3/48 = 6.25% (shown 6.3%), total 4.5/48 = 9.375% (shown 9.4%).

Why `planned` by default: regulations count absence against the whole course (all lectures of the year or term), so the percentage can only grow during the term and a warning at 5% means 5% of the course. Basis `taken` (the plugin's "over taken sessions") makes week-1 absences look like 50% and is offered only for registers without fixed timetables.

### 5.2 Grade (FR-045)

```
max_points(session) = max(points of visible statuses at marking time)
points_taken  = Σ points(record) / Σ max_points(sessions with a record, minus excused when exclude_excused) * item_max
points_planned = Σ points(record) / Σ max_points(planned sessions, minus excused when exclude_excused) * item_max
present_percent_planned = (units with kind present or late) / (planned units - excused units when exclude_excused) * item_max
```

Example (US-11.1): 20 taken sessions, max 2 points each = 40, earned 38: 38/40 × 10 = 9.50.

### 5.3 Session state

```mermaid
stateDiagram-v2
    [*] --> Planned
    Planned --> SelfMarkingOpen: teacher opens (or auto-open at start)
    SelfMarkingOpen --> Planned: window ends, no records
    SelfMarkingOpen --> Taken: first record
    Planned --> Taken: teacher saves records
    Taken --> Taken: records changed
    Planned --> Cancelled: teacher cancels
    Taken --> Cancelled: teacher cancels (records kept, excluded)
    Cancelled --> Planned: teacher restores
    Taken --> AutoCompleted: session end + auto_mark_at_end
```

### 5.4 Warning levels

For each level L (ordered): reached when `unexcused_absence_percent >= L.unexcused_percent` (if set) OR `total_absence_percent >= L.total_percent` (if set). On evaluation, every reached level without an existing warning row is created in ascending order (a jump from 4% to 11% creates levels 1, 2 and 3 at once, and only the highest is notified, with the text listing the lower ones).

### 5.5 Rotating code

```
slot = floor(unix_now / rotate_seconds)
code(slot) = base32_alphabet(HMAC_SHA256(session_secret, session_id || ":" || slot))[0..6]
accept if code in { code(slot), code(slot - k) for k with (unix_now - (slot - k) * rotate_seconds) <= rotate_seconds + margin }
fixed-code mode: code = stored per session (random, 6 characters)
```

Codes are compared case-insensitively after removing spaces; Arabic-script lookalikes are not part of the alphabet.

### 5.6 Time rules

All times `timestamptz`, displayed in the user's time zone (default Asia/Baghdad). Session dates in repeating creation are local dates in the university time zone (061), so a 08:30 lecture stays 08:30 across any DST change. Self-marking window uses the server clock. Weekend days come from 061 `general.weekend_days` (default Friday and Saturday) and only affect the repeat preview warnings.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Add, edit, delete register; edit statuses | teacher; assistant when `assistants_can_edit_content` | course |
| Create, edit, cancel, delete sessions | teacher; assistant when `assistants_can_take_attendance` (own groups) | course |
| Take attendance, edit and clear records | teacher; assistant when `assistants_can_take_attendance` (G) | course |
| Open self-marking, show QR | same as take attendance | course |
| Self-mark | student (active, in session population) | own |
| View own record | student, when `show_to_students` | own |
| View course report | teacher, assistant (G), viewer, org_manager, org_viewer, registrar, site_admin | course / org unit / site |
| Export course report | teacher, assistant (G), org_manager, registrar, site_admin | course / org unit / site |
| View unit report and over-the-limit list | org_manager, org_viewer (counts only for names-free view), registrar, site_admin; teachers for own courses | org unit / site / course |
| Record attendance decisions | org_manager, registrar, site_admin; teacher when unit setting allows | org unit / site / course |
| Submit excuse | student | own |
| Approve excuses | teacher (policy `teacher`) or org_manager (policy `unit_office`); site_admin | course / org unit / site |
| Set unit thresholds and excuse policy | org_manager (own subtree, not above), site_admin | org unit / site |
| Site defaults, networks, Zanko mode | site_admin | site |

New 002 abilities: `attendance.take` (teacher; assistant S `assistants_can_take_attendance`, G), `attendance.self_mark` (student), `attendance.view_own` (student), `attendance.view_reports` (site_admin, registrar, org_manager, org_viewer, teacher, assistant G, viewer), `attendance.export`, `attendance.decide`, `attendance.approve_excuse`, `attendance.manage_rules` (org_manager, site_admin). New course switch `assistants_can_take_attendance` (default true).

Moodle plugin (from docs, not code): capabilities `mod/attendance:addinstance`, `view`, `takeattendances`, `changeattendances`, `manageattendances`, `changepreferences`, `viewreports`, `viewsummaryreports`, `export`, `import`, `managetemporaryusers`, `manualautomark`, `warningemails`, `canbelisted` ("Appears in the roster"). Kani maps roster membership to the course role `student`.

## 7. Data model

### `content_items` (011)

Add `'attendance'` to the `type` CHECK.

### `attendance_registers`

| Column | Type | Rules |
| --- | --- | --- |
| content_item_id | bigint PK | FK (content_item_id, type) → content_items(id, type) ON DELETE CASCADE |
| type | text NOT NULL DEFAULT 'attendance' | CHECK (type = 'attendance') |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE; composite FK (content_item_id, course_id) → content_items(id, course_id) |
| show_to_students | boolean NOT NULL DEFAULT true | |
| limit_basis | text NOT NULL DEFAULT 'planned' | CHECK IN ('planned','taken') |
| measure | text NOT NULL DEFAULT 'hours' | CHECK IN ('hours','sessions') |
| counts_for_course_limit | boolean NOT NULL DEFAULT true | |
| self_marking | text NOT NULL DEFAULT 'off' | CHECK IN ('off','code','rotating') |
| self_mark_window_minutes | smallint NOT NULL DEFAULT 15 | CHECK BETWEEN 1 AND 240 |
| self_mark_auto_open | boolean NOT NULL DEFAULT false | |
| late_after_minutes | smallint NULL | CHECK BETWEEN 1 AND 240 |
| rotate_seconds | smallint NOT NULL DEFAULT 15 | CHECK BETWEEN 10 AND 60 |
| rotate_margin_seconds | smallint NOT NULL DEFAULT 10 | CHECK BETWEEN 0 AND 60 |
| allowed_networks | cidr[] NULL | at most 50 elements (Action) |
| one_device_per_student | boolean NOT NULL DEFAULT false | |
| shared_device_minutes | smallint NOT NULL DEFAULT 60 | CHECK BETWEEN 1 AND 600 |
| students_can_update_own | boolean NOT NULL DEFAULT false | |
| auto_mark_at_end | boolean NOT NULL DEFAULT false | |
| auto_mark_status_id | bigint NULL | FK attendance_statuses(id) ON DELETE RESTRICT; CHECK (NOT auto_mark_at_end OR auto_mark_status_id IS NOT NULL) (deferred FK, statuses created in the same transaction) |
| auto_mark_without_self_marking | boolean NOT NULL DEFAULT false | |
| sessions_in_calendar | boolean NOT NULL DEFAULT false | |
| group_mode | text NOT NULL DEFAULT 'none' | CHECK IN ('none','separate','visible') |
| grouping_id | bigint NULL | FK course_groupings(id) ON DELETE SET NULL |
| grade_method | text NULL | CHECK IN ('points_taken','points_planned','present_percent_planned') |
| exclude_excused | boolean NOT NULL DEFAULT true | |
| late_counts_as_absence_fraction | numeric(3,2) NOT NULL DEFAULT 0 | CHECK BETWEEN 0 AND 1 |
| created_at, updated_at | timestamptz NOT NULL | |

### `attendance_statuses`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| register_id | bigint NOT NULL | FK attendance_registers(content_item_id) ON DELETE CASCADE |
| acronym | varchar(3) NOT NULL | UNIQUE (register_id, upper(acronym)) |
| label | jsonb NOT NULL | per-locale labels `{"kmr-Arab","ckb","kmr","ar","en"}`; JSONB because labels are shown to students in 5 locales and edited as one unit |
| kind | text NOT NULL | CHECK IN ('present','late','excused','absent') |
| points | numeric(5,2) NOT NULL | CHECK BETWEEN 0 AND 100 |
| self_mark_minutes | smallint NULL | CHECK BETWEEN 0 AND 240 |
| position | smallint NOT NULL | UNIQUE (register_id, position) DEFERRABLE INITIALLY DEFERRED |
| is_visible | boolean NOT NULL DEFAULT true | |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE (id, register_id). "At least one visible present and absent" is checked in `SaveAttendanceStatuses`.

### `attendance_sessions`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| public_id | uuid NOT NULL UNIQUE DEFAULT gen_random_uuid() | used in QR URLs |
| register_id | bigint NOT NULL | FK attendance_registers(content_item_id) ON DELETE CASCADE |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE (denormalised for course-level queries) |
| group_id | bigint NULL | FK course_groups(id) ON DELETE RESTRICT (a group with sessions is not deletable until sessions move; 004 FR-005 guard) |
| starts_at | timestamptz NOT NULL | |
| duration_minutes | smallint NOT NULL | CHECK BETWEEN 5 AND 600 |
| ends_at | timestamptz GENERATED ALWAYS AS (starts_at + make_interval(mins => duration_minutes)) STORED | |
| hours | numeric(4,2) NOT NULL | CHECK BETWEEN 0.25 AND 10 |
| kind | text NOT NULL DEFAULT 'lecture' | CHECK IN ('lecture','lab','tutorial','exam','other') |
| description | varchar(500) NULL | |
| self_mark_opened_at | timestamptz NULL | |
| fixed_code | char(6) NULL | code mode |
| secret_encrypted | text NULL | rotating mode (Laravel encrypted cast) |
| taken_at | timestamptz NULL | |
| taken_by | bigint NULL | FK users(id) ON DELETE SET NULL |
| auto_marked_at | timestamptz NULL | |
| cancelled_at | timestamptz NULL | |
| cancel_reason | varchar(200) NULL | CHECK ((cancelled_at IS NULL) = (cancel_reason IS NULL)) |
| created_by | bigint NULL | FK users(id) ON DELETE SET NULL |
| created_at, updated_at | timestamptz NOT NULL | |

Indexes: (register_id, starts_at); (course_id, starts_at); (ends_at) WHERE auto_marked_at IS NULL AND cancelled_at IS NULL (auto-mark job).

### `attendance_records`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| session_id | bigint NOT NULL | FK attendance_sessions(id) ON DELETE CASCADE |
| register_id | bigint NOT NULL | part of composite FK (status_id, register_id) → attendance_statuses(id, register_id) ON DELETE RESTRICT |
| user_id | bigint NOT NULL | FK users(id) ON DELETE RESTRICT |
| status_id | bigint NOT NULL | |
| remark | varchar(500) NULL | |
| method | text NOT NULL | CHECK IN ('staff','self_code','self_qr','auto','excuse') |
| marked_by | bigint NULL | FK users(id) ON DELETE SET NULL (NULL for auto) |
| marked_at | timestamptz NOT NULL | |
| client_ip | inet NULL | self-marking only, nulled after 90 days |
| device_hash | char(64) NULL | SHA-256 of device token, self-marking only, nulled after 90 days |
| version | integer NOT NULL DEFAULT 1 | optimistic concurrency (FR-013) |

UNIQUE (session_id, user_id). Indexes: (user_id, register_id) for student summaries; (session_id) INCLUDE (status_id); (session_id, device_hash) WHERE device_hash IS NOT NULL.

### `attendance_record_history`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| session_id | bigint NOT NULL | FK attendance_sessions(id) ON DELETE CASCADE |
| user_id | bigint NOT NULL | FK users(id) ON DELETE RESTRICT |
| old_status_id, new_status_id | bigint NULL | FK attendance_statuses(id) ON DELETE RESTRICT; NULL = unmarked |
| method | text NOT NULL | same CHECK as records plus 'cleared' |
| changed_by | bigint NULL | FK users(id) ON DELETE SET NULL |
| changed_at | timestamptz NOT NULL | |

Append-only (app role has no UPDATE/DELETE). Index (session_id, user_id, changed_at).

### `attendance_self_mark_attempts`

`id` bigint identity PK; `session_id` FK ON DELETE CASCADE; `user_id` FK users ON DELETE CASCADE; `reason` text CHECK IN ('expired_code','wrong_code','window_closed','not_opened','network','shared_device','not_in_population','already_marked','rate_limited'); `client_ip` inet; `created_at` timestamptz. Index (session_id, created_at). Purged after 90 days.

### `attendance_threshold_rules`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| org_unit_id | bigint NULL | FK org_units(id) ON DELETE CASCADE; NULL = site default |
| level | smallint NOT NULL | CHECK BETWEEN 1 AND 5; UNIQUE (org_unit_id, level) NULLS NOT DISTINCT |
| name | jsonb NOT NULL | per-locale |
| unexcused_percent | numeric(5,2) NULL | CHECK BETWEEN 0.01 AND 100 |
| total_percent | numeric(5,2) NULL | CHECK BETWEEN 0.01 AND 100; CHECK (num_nonnulls(unexcused_percent, total_percent) >= 1) |
| notify_student, notify_teachers, notify_unit_managers | boolean NOT NULL | |
| adds_to_limit_list | boolean NOT NULL DEFAULT false | |
| warn_after_taken | smallint NOT NULL DEFAULT 3 | same for all levels of a unit (Action) |
| updated_by | bigint NULL | FK users(id) ON DELETE SET NULL |
| updated_at | timestamptz NOT NULL | |

Effective rules for a course = the rule set of the nearest unit up the `org_units.path` that has rows, else site default (one query with `ORDER BY nlevel(path) DESC LIMIT` per level set).

### `attendance_course_stats` (read model, rebuildable)

| Column | Type | Rules |
| --- | --- | --- |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE |
| user_id | bigint NOT NULL | FK users(id) ON DELETE CASCADE |
| planned_units, taken_units, absent_unexcused_units, absent_excused_units, late_units | numeric(8,2) NOT NULL | |
| unexcused_absence_percent, total_absence_percent | numeric(7,4) NOT NULL | |
| attendance_percent | numeric(7,4) NULL | |
| computed_at | timestamptz NOT NULL | |

PRIMARY KEY (course_id, user_id). Recomputed by `RecomputeAttendanceStats` (queued, debounced per course) from records; screens and thresholds read this table.

### `attendance_warnings`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE |
| user_id | bigint NOT NULL | FK users(id) ON DELETE RESTRICT |
| level | smallint NOT NULL | |
| rule_id | bigint NULL | FK attendance_threshold_rules(id) ON DELETE SET NULL |
| level_name | jsonb NOT NULL | snapshot |
| unexcused_percent, total_percent | numeric(7,4) NOT NULL | snapshot |
| triggering_session_id | bigint NULL | FK attendance_sessions(id) ON DELETE SET NULL |
| notified_user_ids | bigint[] NOT NULL | |
| created_at | timestamptz NOT NULL | |

UNIQUE (course_id, user_id, level).

### `attendance_decisions`

`id` bigint identity PK; `course_id` FK courses ON DELETE CASCADE; `user_id` FK users ON DELETE RESTRICT; `decision` text CHECK IN ('barred_from_exam','failed_for_absence','deferred','no_action'); `reason` varchar(500) CHECK (char_length(btrim(reason)) >= 10); `decided_by` FK users ON DELETE RESTRICT; `decided_at` timestamptz; `superseded_by` bigint NULL FK attendance_decisions(id). Partial UNIQUE (course_id, user_id) WHERE superseded_by IS NULL.

### `attendance_excuses` and `attendance_excuse_items`

`attendance_excuses`: `id` bigint identity PK; `user_id` FK users ON DELETE RESTRICT; `from_date`, `to_date` date (CHECK to_date >= from_date AND to_date - from_date <= 30); `category` text CHECK IN ('medical','bereavement','official','other'); `reason` varchar(1000); `status` text CHECK IN ('pending','approved','partly_approved','rejected','withdrawn'); `created_at`, `updated_at`. Files through 011 `files` with a new nullable FK `attendance_excuse_id` (purpose `attachment`).

`attendance_excuse_items`: `excuse_id` FK ON DELETE CASCADE; `session_id` FK attendance_sessions ON DELETE CASCADE; `decision` text CHECK IN ('pending','approved','rejected'); `decided_by` FK users ON DELETE SET NULL; `decided_at` timestamptz; `decision_note` varchar(500); PRIMARY KEY (excuse_id, session_id).

### Site and unit settings (061)

`attendance.mode` ('kani'), `attendance.external_url`, `attendance.external_label` (per locale), `attendance.external_csv_columns` (JSON column map), `attendance.external_status_codes`, `attendance.default_statuses`, `attendance.allowed_networks` (site-wide default CIDRs), `holidays` (date list, if 061 does not have it yet). Unit settings: `excuse_approver`, `teachers_record_attendance_decisions`.

Laravel: models for each table; builders `AttendanceSessionQuery` (`inPopulationOf(User)`, `endedUnmarked()`), `AttendanceRecordQuery`, `AttendanceStatsQuery`; Actions `SaveAttendanceRegister`, `SaveAttendanceStatuses`, `CreateAttendanceSessions` (single, repeating, import), `CancelAttendanceSession`, `DeleteAttendanceSession`, `SaveAttendanceRecords` (conflict-aware), `ClearAttendanceRecord`, `OpenSelfMarking`, `SelfMarkAttendance`, `AutoMarkEndedSessions` (scheduled every minute), `RecomputeAttendanceStats`, `EvaluateAttendanceThresholds`, `RecordAttendanceDecision`, `SubmitAttendanceExcuse`, `DecideAttendanceExcuse`, `ExportAttendance`, `ExportForExternalSystem`; DTOs `SessionRepeatData`, `RecordChangeData`, `SelfMarkData`, `ThresholdRuleData`, `AttendanceSummaryData`; `AttendanceContentTypeHandler` for 012.

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notification (050) | Audit (060) |
| --- | --- | --- |
| `AttendanceRegisterSaved`, `AttendanceStatusesChanged` | none | yes, old and new |
| `AttendanceSessionsCreated` / `Cancelled` / `Deleted` (counts) | cancelled: type `attendance.session_cancelled` (category `courses`) in-app + push to the session's students when cancelled less than 24 hours before start | yes |
| `AttendanceRecordsSaved` (session, changed count, by) | none | yes, standard class, one event per save with changed user IDs and old/new status |
| `AttendanceSelfMarked` | none (on-screen confirmation) | standard class |
| `AttendanceAutoMarked` (session, count) | none | yes |
| `AttendanceThresholdReached` (student, course, level) | type `attendance.warning` (new category `attendance`, priority normal; level with `adds_to_limit_list` = critical): student in-app + push + email; teachers and unit managers in-app + daily email digest | yes, long retention |
| `AttendanceDecisionRecorded` | type `attendance.decision`: student in-app + email (critical, not digestible); teachers in-app | yes, long retention |
| `AttendanceExcuseSubmitted` | type `attendance.excuse_submitted`: approvers in-app (digest) | yes |
| `AttendanceExcuseDecided` | type `attendance.excuse_decided`: student in-app + push | yes |
| `AttendanceExported` | none | yes |

WhatsApp: permitted off by default for `attendance.warning` and `attendance.decision` (university MAY turn it on; 050 rate limits apply). Warning text includes the percentage in Western digits and a link to "My attendance".

## 9. Interface notes

- **Take attendance (phone first):** one row per student with photo, name, student number and 4 large status buttons (acronyms, colour by kind from the design system's neutral and warning tokens, never yellow, green or brick); "All Present" at top; sticky Save with counts "P 113 · L 0 · E 0 · A 7"; offline banner. Search by name or number. Classic: table layout on wide screens; Modern: card list with keyboard shortcuts (P, L, E, A, arrows).
- **Projector QR page:** full-screen, high-contrast QR, the 6-character code in IBM Plex Mono at large size, countdown ring, live counter "143 marked", "Close self-marking" button; works in RTL with the code always LTR (`dir="ltr"`).
- **Student scan result:** full-screen success or error state with the reason (FR-027 reasons translated).
- **Register grid:** sticky first columns (number, name) at the inline-start edge, sessions as columns grouped by month, summary columns at the inline end; cells show acronyms; tap a cell to change it (with history popover).
- **My attendance:** a progress bar per threshold (markers at 5%, 7%, 10%), list of sessions, "Submit an excuse" button.
- **Unit report:** table with sorting and filters; "no attendance in 14 days" chip.
- **Locales:** UI in `kmr-Arab`, `ckb`, `kmr`, `ar`, `en`; status labels per locale with acronyms shown as configured (Latin or Arabic script both allowed; acronyms are user content); all percentages, times, codes and counts in Western digits.

## 10. Performance and Octane notes

- Peak: 200 students self-marking in 60 seconds per session, several sessions at 08:30 across the university (assume 50 concurrent sessions, 10,000 marks in 2 minutes = about 85 requests per second). `SelfMarkAttendance`: verify code in memory (HMAC), 1 indexed lookup of population membership (cached per session in Redis for the window: set of student IDs), 1 upsert. Target p95 under 150 ms. Not on the exam queue; no queue at all for the mark itself.
- Rate limiting via Redis per (session, user) and per IP.
- Take attendance save: one `INSERT … ON CONFLICT (session_id, user_id) DO UPDATE … WHERE version = excluded_version` statement for all rows, returning conflicts; history rows by one bulk insert.
- Stats and thresholds: `RecomputeAttendanceStats` on the `default` queue, debounced 2 minutes per course with a Redis lock, one set-based SQL per course (grouped by user and status kind); threshold evaluation reads the stats table. Grade recompute on the `grades` queue (040).
- Course report: 3 queries (population, sessions in range, records in range as a compact matrix); page by month for courses with more than 60 sessions.
- Unit report: reads `attendance_course_stats` aggregated per course; for a college with 300 courses, one query.
- Octane: no static session caches; the QR projector token is signed and short-lived; population caches are keyed per session in Redis with TTL equal to the window.

## 11. Edge cases

- Student enrolled after half the term: planned units count only sessions from their enrolment start (population rule), so late joiners are not "absent" for sessions before they joined.
- Student moved from Lab A to Lab B mid-term: past Lab A records stay; future Lab B sessions apply; planned units follow the population at each session.
- Student suspended then reactivated: sessions during suspension are not in the population; the teacher may still mark them if they attended (records for non-population students are allowed when "Show suspended" is ticked).
- Two registers (Lectures 2 hours/week, Labs 2 hours/week) with `counts_for_course_limit`: combined planned hours; a lab-only register can be excluded.
- Teacher forgets to take attendance: no auto-mark without self-marking (FR-029); the session stays "Planned (past)" and the unit report flags the course after 14 days.
- Session time moved after students self-marked: records stay; audit records the change.
- Status kind changed from `late` to `absent` after records: confirmation lists affected students and recomputes; warnings may be triggered.
- Excuse approved for a session the teacher later marks Present: the teacher's mark wins (later change), with history.
- Duplicate scans from the same student within seconds: the second returns "Already marked Present at 08:35" (no new history row).
- A student scans another course's QR: refused as not in population.
- Clock skew on the projector device: codes are computed on the server and fetched by the projector every rotation slot, not computed on the device clock.
- Courses archived (002): registers read-only; reports and exports still available.
- `attendance.mode` switched from `kani` to `external` mid-term: registers become read-only, data kept, reports still available.

## 12. Out of scope for this spec

- Geolocation (GPS) checks and face recognition: privacy and reliability concerns; not planned.
- Bluetooth or NFC beacons.
- Temporary (guest) users in the register (Moodle plugin "Temporary users" with merge): Kani requires real course members.
- Marking from course access logs (plugin automark "Yes").
- Parent or guardian access (asked on the plugin page): not for universities.
- Direct Zanko API sync (FR-063) until an API exists.
- Timetable import from the SIS (sessions created from the official timetable): later, through 005 when the SIS exposes timetables.
- Attendance for staff.

## 13. Moodle import mapping

`mod_attendance` is not part of Moodle core; .mbz files from sites that installed it contain `attendance.xml` in the activity folder. Mapping (from the plugin's documented fields, not code):

| Moodle plugin | Kani |
| --- | --- |
| activity name, intro, grade | `content_items.title`, description; grade linked to a 040 item with `grade_method = 'points_taken'` (closest to the plugin's grade) |
| status set (acronym, description, grade/points, availability, setunmarked, visible, deleted) | `attendance_statuses` (acronym, label in the site default locale, points, `self_mark_minutes` from availability, hidden for deleted); `kind` guessed: highest points = present, 0 points named "Absent"/acronym A = absent, "Excused"/E = excused, others = late; the import screen asks the teacher to confirm kinds |
| sessions (sessdate, duration, groupid, description, studentscanmark, rotateqrcode, subnet, preventsharedip, automark, includeabsentee, calendarevent) | `attendance_sessions` (starts_at, duration, group, description, hours = duration/60); register-level options set from the most common session values; `automark = 2` → `auto_mark_at_end`; `includeabsentee = 0` sessions are imported as normal sessions with a warning, because Kani has no per-session exclusion from the absence count (the teacher cancels such a session instead) |
| log records (studentid, statusid, remarks, timetaken, takenby) | `attendance_records` with method `staff`, `marked_by` = takenby, `marked_at` = timetaken |
| warnings configuration (warningpercent, warnafter, maxwarn, emails) | not imported; thresholds come from unit rules; import log lists them |
| temporary users | skipped with a warning |
| CSV session import format (headers listed in FR-008 note) | Kani's session import accepts these header names as aliases (`sessiondate` → date, `from`, `to`, `groups` with `;`) |

## 14. Open questions

1. Which regulations apply at the pilot university (public universities under MoHESR KRG, or a private university)? The defaults use the Tishk International University 2024-2025 regulations (5%, 7%, 10% unexcused, 15% total); public universities may count differently (hours versus lectures, per course versus per year). Guess, to confirm.
2. Does the pilot record attendance in Zanko today? If yes, ship only `external` mode first (US-13). This decides whether 110 is built at all (kani-mapping item 7).
3. Does Zanko offer any import format or API for attendance? Unknown; FR-062 CSV mapping is a placeholder.
4. Who approves excuses: lecturer or department office? (FR-042 default `teacher`, a guess.)
5. Should late count as a fraction of an absence (`late_counts_as_absence_fraction`)? Default 0.
6. Are attendance warnings to be posted publicly on department boards (as the TIU regulation says), and should Kani generate the printable list per department? Proposed: yes, as an export only.
7. Is an attendance grade common in the region, and with which method?
8. Should students be barred automatically from the exam in Kani's quiz module when the decision is `barred_from_exam`? Proposed: no automatic block; the teacher sets a quiz override (032) manually. Confirm.

## Changes needed in v1 specs

- **011**: add `'attendance'` to `content_items.type`; add nullable FK `files.attendance_excuse_id` and include it in the `num_nonnulls` CHECK.
- **002**: add abilities `attendance.take`, `attendance.self_mark`, `attendance.view_own`, `attendance.view_reports`, `attendance.export`, `attendance.decide`, `attendance.approve_excuse`, `attendance.manage_rules`; add course switch `assistants_can_take_attendance` (default true).
- **004**: deleting a group that has attendance sessions must be refused with a message (sessions reference the group with ON DELETE RESTRICT), or the sessions moved to "all students" first.
- **040**: add `'attendance'` to `grade_items.source_type` and a join to `attendance_current_grades` in the `grade_marks` view; grader view flag for attendance decisions.
- **041**: registrar sheet column "Attendance decision".
- **050**: add category `attendance` to `notification_types.category` CHECK and types `attendance.warning`, `attendance.decision`, `attendance.excuse_submitted`, `attendance.excuse_decided`, `attendance.session_cancelled`.
- **052**: course card absence percentage; optional session events in the iCal feed.
- **061**: settings listed in section 7; a university holiday calendar (`holidays`) if not already present.
- **062**: add report R8 "Attendance" (FR-049).
- **012**: copy hook and `DateShiftRegistry` entry for `attendance_sessions.starts_at`.
- **013**: allow `complete_on_view` for type `attendance`.
