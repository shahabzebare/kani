# Enrolment (course membership)

Spec ID: 003 | Status: Draft | Version scope: v1 | Depends on: 001 (accounts and login), 002 (roles and permissions), 010 (courses and sections), 004 (groups), 005 (SIS sync and bulk upload), 050 (notifications), 060 (audit log)

## 1. Summary

A course member is a user who belongs to a course with exactly one course role (teacher, assistant, student, viewer). One membership row can have several **sources**: manual (added by staff), self (student entered an enrolment key), SIS, or CSV. A membership is **active**, **suspended** (kept, no access) or **removed** (left the course, all academic data kept). Kani never deletes grades, submissions or attempts when a student leaves a course, which is a deliberate change from Moodle.

## 2. Users and roles

| Role | Scope | What they do in this feature |
| --- | --- | --- |
| site_admin | site | Everything: add/suspend/remove any member in any course, configure defaults, purge members added by mistake |
| registrar | site | Add, suspend, remove members in any course; add teachers; cannot change site settings |
| org_manager | org unit | Add teachers, assistants, students and viewers to courses in their unit (and sub-units); suspend and remove |
| teacher | course | Add assistants, students and viewers; suspend, reactivate, remove members they are allowed to manage; configure self-enrolment and keys |
| assistant | course | See the participants list (only their groups when the course or activity is in separate group mode, see 004); cannot change memberships |
| student | course | Self-enrol with a key; see their own membership; leave a self-enrolled course (P3) |
| viewer | course | Read-only course access; sees no participants list unless the course allows it |
| guest | none | Cannot enrol (guest access is later) |

Role names and the assign matrix follow 002 (FR-018 to FR-021). `viewer` (external examiner) is a course role defined there.

## 3. User stories

### US-1 Teacher adds students and assistants by hand (P1)
As a teacher, I want to add students and assistants to my course by searching for them, so that people missing from the SIS can take part.

Acceptance scenarios:
1. Given course "CS101-2026-F" where I am teacher and user "Rawand Ali" (student number 20261234) is not a member, When I search "2026123" and add him as student, Then a membership exists with role student, status active, one source `manual`, `added_by` = me, and he sees CS101 in "My courses" on his next page load.
2. Given I select 40 users from search results, When I add them as students in one action, Then 40 memberships are created in one transaction and the success message reads "40 people added".
3. Given I am teacher, When I open the role picker, Then I see only "Assistant", "Student" and "Viewer"; "Teacher" is not offered (002 FR-018).
4. Given user "Rawand Ali" is already an active student in CS101, When I add him again as student, Then no new row is created, a `manual` source is added if missing, and the message says "Already a member".
5. Given user "Lana Omar" has account status `suspended` (site level), When I search, Then she appears greyed out with "Account suspended" and cannot be added.

### US-2 Teacher pastes a list of student numbers (P1)
As a teacher, I want to paste a list of student numbers into my course, so that I can enrol a whole class from an Excel column without the registrar.

Acceptance scenarios:
1. Given I paste 3 lines "20261234", "٢٠٢٦١٢٣٥" (Arabic-Indic digits), "99999999", When I press "Check", Then the preview shows 2 matched users (the second line normalised to 20261235) and 1 line "No user with student number 99999999", and nothing is saved yet.
2. Given the preview from scenario 1, When I press "Add 2 students", Then 2 memberships with source `manual` are created and the unmatched line is listed in the result.
3. Given I paste 1,001 lines, When I press "Check", Then I get the error "Paste at most 1,000 lines at a time".

### US-3 Org manager adds a teacher to a course (P1)
As an org manager (head of department), I want to add a lecturer as teacher to a course in my department, so that the course has an owner before term starts.

Acceptance scenarios:
1. Given I am org_manager of "Computer Science Dept" and course CS101 belongs to that unit, When I add "Dr. Hiwa Salih" as teacher, Then a membership with role teacher and source `manual` exists.
2. Given course "ME201" belongs to "Mechanical Engineering Dept", When I open its participants page, Then I get HTTP 404 (outside my unit, 002 FR-028) and nothing changes.

### US-4 Student self-enrols with a key (P1)
As a student, I want to join a course by typing the key my lecturer gave in class, so that I am enrolled without waiting for the registrar.

Acceptance scenarios:
1. Given CS101 has self-enrolment enabled with key "Spring26" and no window, When I open the course link and enter "spring26 " (lower case, trailing space), Then I become an active student with source `self` and land on the course page.
2. Given I enter a wrong key, Then I see "This enrolment key is not correct" and no hint of the right key.
3. Given I enter a wrong key 5 times within 15 minutes for CS101, When I try a 6th time, Then I see "Too many attempts. Try again in 15 minutes" and the attempt is not checked.
4. Given self-enrolment opens on 2027-02-01 00:00 (Asia/Baghdad), When I try on 2027-01-31 23:59, Then I see "Self-enrolment opens on 01/02/2027 00:00" and cannot enrol.
5. Given self-enrolment closed on 2027-02-15 23:59, When I try on 2027-02-16, Then I see "Self-enrolment closed on 15/02/2027 23:59".
6. Given max members for self-enrolment is 120 and 120 members have a `self` source, When I enter the correct key, Then I see "This course is full" and am not enrolled.
7. Given I am already an active member, When I open the enrol page, Then I am redirected to the course page.
8. Given my membership was suspended by the teacher, When I enter the key again, Then I stay suspended and see "Your membership in this course is suspended. Contact your lecturer."

### US-5 Student self-enrols into a group with a group key (P1)
As a student, I want the key for my lab group to put me in both the course and my group, so that the right assistant grades my work.

Acceptance scenarios:
1. Given CS101 has "Use group keys" on, course key "Spring26", and group "Lab A" with key "LabA-7", When I enter "LabA-7", Then I become an active student with source `self` and a member of group "Lab A" with group source `self_key`.
2. Given I enter the course key "Spring26", Then I am enrolled with no group.
3. Given "Use group keys" is off, When I enter "LabA-7", Then I get "This enrolment key is not correct".
4. Given I am already a member of CS101 and not in a group, When I open the course's "Join a group with a key" box and enter "LabA-7", Then I am added to "Lab A" (P2).

### US-6 Teacher configures self-enrolment (P1)
As a teacher, I want to switch self-enrolment on, set a key and a window, so that only my class can join and only during add/drop week.

Acceptance scenarios:
1. Given I enable self-enrolment with key "Spring26", opens 2027-02-01, closes 2027-02-15, max 120, Then the options are saved and the key is shown to teachers in clear text with a copy button.
2. Given group "Lab A" has key "Spring26", When I set the course key to "spring26", Then I get "The course key must differ from every group key".
3. Given I set closes before opens, Then I get "Closing date must be after opening date".
4. Given I set a key of 51 characters, Then I get "Use at most 50 characters".
5. Given I press "Generate key", Then a random 8-character key from the alphabet without look-alike characters (no 0, O, 1, l, I) is filled in.

### US-7 Suspend and reactivate a member (P1)
As a teacher, I want to suspend a student without losing their work, so that I can block access during a disciplinary case and restore it later.

Acceptance scenarios:
1. Given "Rawand Ali" is an active student, When I suspend him with reason "Disciplinary committee", Then status = suspended, `status_reason` = staff, the reason note is saved, he can no longer open CS101 (HTTP 403 with "Your membership in this course is suspended"), and his grades and submissions remain.
2. Given he is suspended, When I open the grading queue, Then his submissions are hidden by default and shown when I tick "Show suspended".
3. Given he is suspended, When I reactivate him, Then status = active and he can open the course again with all his work.
4. Given a suspended student has an open quiz attempt, When he is suspended, Then the attempt is not deleted; it is closed at its normal deadline by the quiz rules (033).

### US-8 Remove a member and keep their grades (P1)
As a teacher, I want to remove a student who dropped the course, so that they leave my lists, but their record stays for appeals.

Acceptance scenarios:
1. Given "Lana Omar" is an active student with 3 graded assignments and only a `manual` source, When I remove her, Then status = removed, `removed_at` and `removed_by` are set, her grades, submissions and attempts are unchanged in the database, and she no longer sees the course.
2. Given she is removed, When I open the participants list, Then she is hidden, and appears with the label "Removed" when I choose the filter "Status: Removed".
3. Given she is removed, When I add her again (manual, self key, CSV or SIS), Then the same membership row becomes active and her 3 grades show again with no recovery step.
4. Given "Karwan Aziz" has a `sis` source, When I try to remove him, Then the Remove action is disabled with the note "Managed by the student system. Ask the registrar to change it in the SIS, or suspend instead."
5. Given "Karwan Aziz" has sources `sis` and `manual`, When I remove the `manual` source, Then only that source row is deleted and he stays active.

### US-9 Participants list with filters (P1)
As a teacher, I want to filter participants by role, group, status and source, so that I can find who is in my course quickly on my phone.

Acceptance scenarios:
1. Given 350 members, When I filter "Role: Student, Status: Active, Group: Lab A", Then I see only matching members, 50 per page, with a count "62 people".
2. Given a member's `ends_at` is in the past, Then the list shows the status "Ended" (derived) instead of "Active".
3. Given I search "20261", Then members whose student number, username or name contains "20261" are shown.
4. Given I select 20 members, Then bulk actions "Suspend", "Reactivate", "Remove", "Add to group", "Set end date" and "Export to Excel" are available, with "Remove" skipping SIS-managed members and reporting how many were skipped.

### US-10 Participation window (P2)
As an org manager, I want to set an end date on a visiting student's membership, so that access stops automatically after the exchange term.

Acceptance scenarios:
1. Given I set `ends_at` = 2027-06-30 for "Sara Jamal", When the time is 2027-07-01 00:00 Asia/Baghdad, Then she can no longer open the course, her status column shows "Ended", and no background job was needed.
2. Given `starts_at` = 2027-02-01, When she opens the course on 2027-01-25, Then she sees "Your access to this course starts on 01/02/2027".

### US-11 Purge a membership added by mistake (P3)
As a site admin, I want to delete a membership that was created by mistake and has no academic data, so that lists and counts stay clean.

Acceptance scenarios:
1. Given a removed membership with no submissions, attempts, grades or posts, When I purge it, Then the row, its sources and its group memberships are deleted and an audit event is written.
2. Given the membership has 1 grade, Then "Purge" is refused with "This member has academic records; it can only be removed, not purged".

### US-12 Student leaves a self-enrolled course (P3)
As a student, I want to leave a course I joined by mistake with a key, so that it disappears from my list.

Acceptance scenarios:
1. Given my only source is `self`, When I press "Leave course" and confirm, Then my status becomes removed.
2. Given I also have a `sis` source, Then "Leave course" is not shown.

## 4. Functional requirements

### Membership model
- FR-001: The system MUST store at most one membership row per (course, user).
- FR-002: Each membership MUST have exactly one course role from {teacher, assistant, student, viewer}.
- FR-003: Each membership MUST have one or more source rows from {manual, self, sis, csv}; a membership with status active or suspended and zero sources MUST NOT exist (enforced in Actions and tested).
- FR-004: A source row MUST record `source`, `source_ref` (SIS enrolment ID, CSV batch ID, or empty), `added_by` (nullable) and `created_at`; (membership, source, source_ref) MUST be unique.
- FR-005: Membership status MUST be one of active, suspended, removed. Suspended memberships MUST store `status_reason` in {staff, sis_removed} and an optional note of at most 500 characters.

Moodle: enrolment and role are two separate records (`user_enrolments` per enrol instance plus `role_assignments` in the course context), joined on every list (`get_enrolled_join()`, `public/lib/enrollib.php` line 1575). A user may have several `user_enrolments` rows, one per method, each with its own status. Kani differs: one row per person per course with one role and a child table of sources, as proposed in `database/01-users-roles-enrolment.md` section 5.3. Status `completed` from that file is dropped in v1; archived courses already make everything read-only (010, 002).

### Access
- FR-006: A user MUST be able to open a course (view content, submit, attempt) only when membership status is active AND (`starts_at` IS NULL OR `starts_at` <= now) AND (`ends_at` IS NULL OR `ends_at` > now), unless the user has an org-unit or site role that grants access to the course.
- FR-007: The derived display status MUST be one of Active, Not started, Ended, Suspended, Removed (rule in section 6).
- FR-008: The participation window MUST be evaluated at request time; no scheduled job is needed for access to end.

Moodle: `get_enrolled_join()` with `$onlyactive` requires `ue.status = 0 AND e.status = 0 AND ue.timestart < now AND (ue.timeend = 0 OR ue.timeend > now)`, rounding now to 100 seconds for DB caching. The participants page shows "Not current" for not-yet-started, expired or disabled-method enrolments (`public/user/classes/table/participants.php` around line 370). Kani keeps the time-window rule and splits "Not current" into "Not started" and "Ended".

### Manual enrolment
- FR-009: Who may add which course role MUST follow the assign matrix of 002 FR-018: teacher adds assistant, student, viewer in their course; org_manager adds any course role in courses of their subtree; registrar and site_admin add any course role anywhere.
- FR-010: The add dialog MUST search users by name parts and Latin name parts (001 `name_search`), `student_number`, `staff_number`, username and email, returning at most 20 results per query; users with account status `suspended` or `archived` MUST be shown disabled and MUST NOT be addable; `pending` users MAY be added (they get access once activated).
- FR-011: Adding a user who already has a membership MUST: add the `manual` source if missing; if status is removed, set status active (restore); if status is suspended with reason staff, leave it suspended and report "Member is suspended"; never change the role silently (role change is a separate action).
- FR-012: Bulk add MUST accept up to 500 selected users or 1,000 pasted identifiers per action and run in one database transaction.
- FR-013: Pasted identifiers MUST be trimmed, Arabic-Indic (U+0660 to U+0669) and Extended Arabic-Indic (U+06F0 to U+06F9) digits MUST be converted to Western digits, and each line MUST be matched on `student_number`, then `staff_number`, then username (001 fields).
- FR-014: Manual add SHOULD let the adder set `starts_at`, `ends_at` and one group (004) at the same time. Defaults: `starts_at` NULL (now), `ends_at` NULL.

Moodle: `enrol/manual/ajax.php` action `enrol` enrols selected users and whole cohorts; start options are course start, today 00:00, now (default 4 = now, floored to 100 seconds) or an explicit date; end = explicit date or start + duration; optional group. Teachers (editingteacher archetype) may assign only `teacher` and `student` (`get_default_role_archetype_allows()`, `public/lib/accesslib.php` line 2203). Kani's matrix (002 FR-018) lets teachers add assistants, students and viewers. Enrol-a-cohort becomes "enrol a student set" later.

### Self-enrolment
- FR-015: Each course MUST have at most one self-enrolment configuration with: `enabled` (default false), `key` (nullable, at most 50 characters, stored encrypted and readable by teachers), `use_group_keys` (default false), `opens_at`, `closes_at` (nullable), `max_members` (nullable, 1 to 10,000), `duration_days` (nullable, 1 to 730), `welcome_message` (nullable, at most 2,000 characters).
- FR-016: Self-enrolment MUST be refused, in this order, when: the user is not logged in (redirect to login); the account is not active; the course is archived or hidden from students; `enabled` is false; now < `opens_at`; now > `closes_at`; the user already has a membership that is suspended (message in US-4.8); `max_members` is set and the count of non-removed memberships having a `self` source >= `max_members`.
- FR-017: If a key is set, the entered value MUST be trimmed and compared case-insensitively (Unicode case folding) to the course key, and, when `use_group_keys` is true, to each group key of the course. If the course key is empty and `use_group_keys` is true, an entered group key MUST still be accepted to place the student in that group, and an empty entry MUST enrol without a group.
- FR-018: A failed key check MUST NOT reveal any part of the key.
- FR-019: Key checks MUST be rate-limited to 5 failures per user per course per 15 minutes and 20 failures per IP address per 15 minutes.
- FR-020: Self-enrolment MUST always give the role student.
- FR-021: When `duration_days` is set, `ends_at` MUST be set to enrolment time + `duration_days` days.
- FR-022: The course key MUST differ (case-insensitively) from every group key in the same course; saving either side MUST validate this.
- FR-023: A removed member who self-enrols with a valid key MUST be restored (same row, status active, `self` source added).
- FR-024: When `welcome_message` is set, the system SHOULD send it in-app and by email to the new member, replacing the placeholders `{first_name}`, `{full_name}`, `{course_name}`, `{course_link}`.

Moodle: `enrol_self_plugin::is_self_enrol_available()` (`public/enrol/self/lib.php` line 310) checks instance enabled, `enrolstartdate`, `enrolenddate`, `customint6` (allow new enrolments), existing enrolment, `customint3` (max enrolled, counting all `user_enrolments` of the instance, suspended included) and `customint5` (cohort only). The key check is in `enrol_self\form\enrol_form::validation()`: exact, case-sensitive `!==` comparison; with `customint1` (group keys) any group's `enrolmentkey` is also accepted, and `enrol_self()` then adds the user to the first group whose key matches. Group keys only work when the course key is set (`if ($instance->password && $instance->customint1)`). Optional `showhint` reveals the first character of the key. Key length is limited to 50 (`edit_instance_validation()`), and the course key may not equal a group key (`passwordmatchesgroupkey`). There is no rate limit on key attempts. `enrolperiod` sets `timeend = now + enrolperiod`. Kani differs: case-insensitive trimmed comparison (students type keys on phones with auto-capitalisation), group keys work without a course key, no hint, rate limit added, role fixed to student, and the cohort-only option waits for student sets (later).

### Suspend, remove, restore
- FR-025: Staff with the right (section 7) MUST be able to suspend an active membership with an optional note; status becomes suspended with reason staff.
- FR-026: Reactivate MUST set status active and clear `status_reason` and note.
- FR-027: Remove MUST set status removed, `removed_at` = now, `removed_by` = actor, and delete all source rows except `sis` rows. Remove MUST be refused for any membership that has a `sis` source.
- FR-028: Removing or suspending a membership MUST NOT delete or modify grades, grade history, submissions, quiz attempts, discussion posts or group memberships.
- FR-029: Suspending, removing or changing the role of a member MUST require that the actor may assign that member's role (002 FR-019); so a teacher cannot act on another teacher, org_manager and above can.
- FR-030: Removing, suspending or demoting the last active teacher of a non-archived course MUST be refused for teachers and allowed for site_admin, registrar and org_manager in scope after confirming a warning (002 FR-020).
- FR-031: A user MUST NOT be able to suspend or remove their own membership through staff actions (students leave via US-12 only).
- FR-032: Restoring a removed membership MUST reuse the same row so all linked academic records reappear without a recovery step.
- FR-033: Purge (hard delete) MUST be allowed only to site_admin, only for removed memberships, and only when no submission, quiz attempt, grade, grade history or post references the membership or the user in that course; its sources and group memberships are deleted with it (ON DELETE CASCADE).

Moodle: `enrol_plugin::unenrol_user()` (`public/lib/enrollib.php` line 2299) deletes the `user_enrolments` row; when it was the user's last enrolment in the course it also removes all role assignments, all group memberships (`groups_delete_group_members()`), all grades (`grade_user_unenrol()` in `public/lib/gradelib.php` line 1612 deletes every `grade_grades` row for the course, leaving copies in `grade_grades_history`) and the `user_lastaccess` row. Grades come back only if the re-enrolment passes `recovergrades` (`grade_recover_history_grades()`, skipped if the user already has any grade), and the site default `recovergradesdefault` is 0 (`public/admin/settings/grades.php` line 80). Suspension (`update_user_enrol()` with status 1) keeps everything. External DB enrolments can be unenrolled by hand only when suspended (`enrol_database_plugin::allow_unenrol_user()`). Kani differs: remove is a soft status that keeps every record, so the Moodle "lost grades after unenrol" support case cannot happen.

### Role change
- FR-034: Staff MUST be able to change a member's role within the roles they may assign; the change MUST set `role_managed_by` = manual so SIS sync no longer changes the role (005).
- FR-035: Changing a role MUST NOT change status, sources or academic records.

### Participants list
- FR-036: The list MUST support filters role, status (derived), source, group (including "No group"), and a text search on name parts, Latin name parts, student_number, staff_number, username, email; paginated 50 per page; sortable by family name, given name, student number, last access.
- FR-037: The default filter MUST show statuses Active, Not started and Suspended; Removed and Ended MUST appear only when chosen.
- FR-038: Bulk actions MUST report per-member outcomes (done, skipped with reason).
- FR-039: Export MUST produce XLSX with columns student_number or staff_number, full name (Arabic script), full Latin name, username, email, role, status, sources, groups, last access (Western digits, ISO dates).
- FR-040: Who sees which rows is governed by 004 (separate groups) and the 002 course switch `students_see_participants` (default true; students then see only display names and photos of active members, 002 FR-032). Identity columns need `members.view_identity` (002).

Moodle: `public/user/index.php` and `public/user/classes/table/participants_search.php` filter by role, group, enrolment method, status, inactivity and keywords; in separate group mode a user without `moodle/site:accessallgroups` is forced to their own groups and, if in no group, gets "You are not in any group" and nothing else (line 126 to 146).

### Defaults on course creation
- FR-041: The user who creates a course by hand MUST become a teacher member with source manual, unless they are site_admin, registrar or org_manager and untick "Add me as teacher" (default ticked for org_manager, unticked for site_admin and registrar).
- FR-042: Courses created by SIS sync MUST NOT get an automatic teacher; teachers come from SIS memberships (005).

Moodle: `enroladminnewcourse` and `creatornewroleid` give the creator a role in the new course.

## 5. Business rules and calculations

### 5.1 Membership state machine

```mermaid
stateDiagram-v2
    [*] --> active: add (manual, self, csv, sis)
    active --> suspended: staff suspend (reason staff)
    active --> suspended: last source removed by SIS (reason sis_removed)
    suspended --> active: staff reactivate
    suspended --> active: SIS re-adds (only if reason sis_removed)
    active --> removed: staff remove (no sis source)
    suspended --> removed: staff remove (no sis source)
    removed --> active: any add (restore same row)
    removed --> [*]: purge (site_admin, no academic data)
```

Rules:
- A staff suspension always wins over an SIS re-add; the sync records conflict `staff_suspension_kept` (005).
- Removing the last non-SIS source from an active member who still has an SIS source does nothing to status.
- Removing the last source of any kind through the UI is "Remove" (status removed).

### 5.2 Derived display status

| Condition (checked in order) | Display status |
| --- | --- |
| status = removed | Removed |
| status = suspended | Suspended |
| `starts_at` > now | Not started |
| `ends_at` <= now | Ended |
| otherwise | Active |

### 5.3 Self-enrolment capacity

`self_count = COUNT(*) FROM course_members m JOIN course_member_sources s ON s.course_member_id = m.id AND s.source = 'self' WHERE m.course_id = :course AND m.status <> 'removed'`

Enrol allowed when `max_members IS NULL OR self_count < max_members`. The check and insert run in one transaction with `SELECT ... FOR UPDATE` on the `course_enrolment_options` row so two students cannot take the last place at once.

### 5.4 Time zone and date rules

- All timestamps are stored as `timestamptz` (UTC).
- The university time zone is a site setting (default `Asia/Baghdad`, UTC+3, no daylight saving).
- Date-only inputs: `opens_at` and `starts_at` mean 00:00:00 local; `closes_at` and `ends_at` mean 23:59:59 local of the chosen day. Display format DD/MM/YYYY HH:mm with Western digits.
- `duration_days`: `ends_at = enrolled_at + duration_days * 24 hours`.

### 5.5 Key rules

| Rule | Value |
| --- | --- |
| Length | 1 to 50 characters after trim |
| Comparison | trim, Unicode case fold, exact match |
| Generated key | 8 characters from `ABCDEFGHJKMNPQRSTUVWXYZ23456789` |
| Uniqueness | course key differs from all group keys in the course; group keys unique within the course (004) |
| Storage | Laravel `encrypted` cast; a separate `key_hash` (HMAC-SHA256 of the folded key with the app key) for comparison without decrypting every group key |
| Rate limit | 5 failures / user / course / 15 min; 20 failures / IP / 15 min (Redis limiter) |

### 5.6 Defaults

| Setting | Default |
| --- | --- |
| Self-enrolment enabled on new course | false |
| `use_group_keys` | false |
| Manual add `starts_at` / `ends_at` | NULL / NULL |
| `students_see_participants` (002 switch) | true |
| Participants page size | 50 |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View participants list | teacher, assistant (own groups in separate mode), viewer, org_manager, org_viewer, registrar, site_admin; student only if `students_see_participants` (names and photos only) | course / org unit / site |
| Add assistant, student or viewer | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Add teacher | org_manager, registrar, site_admin | org unit / site |
| Change role | same as adding the target role, and the actor may also assign the current role | course / org unit / site |
| Suspend / reactivate student or assistant | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Suspend / reactivate teacher | org_manager, registrar, site_admin | org unit / site |
| Remove (non-SIS member) | teacher (students, assistants), org_manager, registrar, site_admin | course / org unit / site |
| Remove member with SIS source | nobody (change in SIS) | none |
| Purge removed member | site_admin | site |
| Configure self-enrolment and keys | teacher, org_manager, site_admin | course / org unit / site |
| See enrolment key in clear | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Self-enrol | any logged-in user with active account | own |
| Leave a self-enrolled course | student | own |
| Export participants | teacher, org_manager, registrar, site_admin | course / org unit / site |

Policies: `CourseMemberPolicy`, `CourseEnrolmentOptionsPolicy`, using the 002 abilities `members.view`, `members.view_identity`, `members.manage` (add, suspend, reactivate, remove, change role, configure self-enrolment; then filtered by the assign matrix) and `course.edit_settings`. New abilities this spec adds to the 002 enum: `members.purge` (site_admin only) and `members.self_enrol` (any active account; checked against FR-016).

## 7. Data model

Tables `users` (001), `courses` (010), `org_units` and `course_role_settings` (002) are owned elsewhere. This spec owns:

### `course_members`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL | FK `courses(id)` ON DELETE CASCADE |
| user_id | bigint NOT NULL | FK `users(id)` ON DELETE RESTRICT (users are archived, not deleted) |
| role | text NOT NULL | CHECK in ('teacher','assistant','student','viewer') |
| role_managed_by | text NOT NULL DEFAULT 'manual' | CHECK in ('manual','self','csv','sis') |
| status | text NOT NULL DEFAULT 'active' | CHECK in ('active','suspended','removed') |
| status_reason | text NULL | CHECK in ('staff','sis_removed'); CHECK (status = 'suspended') = (status_reason IS NOT NULL) |
| status_note | varchar(500) NULL | |
| status_changed_at | timestamptz NULL | |
| status_changed_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| starts_at | timestamptz NULL | |
| ends_at | timestamptz NULL | CHECK (starts_at IS NULL OR ends_at IS NULL OR ends_at > starts_at) |
| removed_at | timestamptz NULL | CHECK ((status = 'removed') = (removed_at IS NOT NULL)) |
| removed_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| last_accessed_at | timestamptz NULL | updated at most once per 5 minutes per member (Redis debounce) |
| created_at, updated_at | timestamptz NOT NULL | |

Constraints and indexes:
- UNIQUE (course_id, user_id)
- INDEX (user_id, status) for "My courses"
- INDEX (course_id, status, role) for participants and counts
- INDEX (course_id, role) WHERE status = 'active' AND role = 'teacher' (last-teacher check, course contacts)

### `course_member_sources`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| course_member_id | bigint NOT NULL | FK `course_members(id)` ON DELETE CASCADE |
| source | text NOT NULL | CHECK in ('manual','self','csv','sis') (`meta`, `cohort` added later) |
| source_ref | text NOT NULL DEFAULT '' | SIS enrolment ID, CSV batch ID, or '' |
| added_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| created_at | timestamptz NOT NULL | |

- UNIQUE (course_member_id, source, source_ref)
- INDEX (source, source_ref) for SIS reconciliation

### `course_enrolment_options`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL | FK `courses(id)` ON DELETE CASCADE |
| type | text NOT NULL DEFAULT 'self' | CHECK in ('self') (`guest` later) |
| enabled | boolean NOT NULL DEFAULT false | |
| key | text NULL | encrypted cast |
| key_hash | char(64) NULL | HMAC-SHA256 of folded key |
| use_group_keys | boolean NOT NULL DEFAULT false | |
| opens_at, closes_at | timestamptz NULL | CHECK (closes_at > opens_at) when both set |
| max_members | integer NULL | CHECK between 1 and 10000 |
| duration_days | smallint NULL | CHECK between 1 and 730 |
| welcome_message | varchar(2000) NULL | |
| updated_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| created_at, updated_at | timestamptz NOT NULL | |

- UNIQUE (course_id, type)

Laravel layout: models `CourseMember`, `CourseMemberSource`, `CourseEnrolmentOptions`; query builders `CourseMemberQueryBuilder` (scopes `active()`, `currentlyAccessible(now)`, `withSource()`, `forGroups()`), Actions `AddCourseMembers`, `SelfEnrol`, `SuspendCourseMember`, `ReactivateCourseMember`, `RemoveCourseMember`, `ChangeCourseMemberRole`, `PurgeCourseMember`, `UpdateEnrolmentOptions`; DTOs `AddMembersData`, `SelfEnrolData`, `MemberStatusChangeData`.

## 8. Events, notifications and audit

| Domain event (fired from Action) | Notification | Audit log (060) |
| --- | --- | --- |
| `CourseMemberAdded` (member, source, actor) | Student added by manual or self: in-app "You were added to {course}"; no email, no WhatsApp. Added by csv or sis: none (term start would send thousands) | yes: actor, member, role, source |
| `CourseMemberRestored` | in-app to the member | yes |
| `CourseMemberSuspended` (reason, note) | in-app to the member: "Your access to {course} is suspended" (note not shown) | yes, with note |
| `CourseMemberReactivated` | in-app to the member | yes |
| `CourseMemberRemoved` | none | yes |
| `CourseMemberRoleChanged` (from, to) | in-app to the member | yes |
| `CourseMemberPurged` | none | yes (who, which course, snapshot of the row) |
| `SelfEnrolmentKeyFailed` (user, course, ip) | none | no; counted in Redis for rate limit; 5 failures write one audit row `self_enrol.rate_limited` |
| `EnrolmentOptionsUpdated` | none | yes; records "key changed" but never the key value |
| Welcome message (FR-024) | in-app + email to the member | no |

Listeners are queued on the `default` queue; delivery and user channel preferences follow 050. Enrolment notifications are never sent by WhatsApp.

Moodle: events `\core\event\user_enrolment_created`, `user_enrolment_updated`, `user_enrolment_deleted`, `role_assigned`, `role_unassigned`, `enrol_instance_*`; message provider `expiry_notification` (popup and email on by default) in `enrol/self/db/messages.php` and `enrol/manual/db/messages.php`; welcome message via `send_course_welcome_message_to_user()` (`public/lib/enrollib.php` line 3642) with placeholders `{$a->coursename}`, `{$a->courselink}`, `{$a->fullname}` and others.

## 9. Interface notes

- Participants page (course > Participants): table on desktop, card list on phones (name, student number, role chip, status chip, groups). Filters in a bottom sheet on phones. Classic: in the course sidebar. Modern: tab in the course top bar and the command palette action "Add participants".
- Add participants dialog: tabs "Search" and "Paste list"; role select limited by permission; optional group and dates under "More options".
- Self-enrol page (course link for non-members): course title, teacher names, key field (`inputmode="text"`, `autocapitalize="off"`, `autocomplete="off"`), "Enrol me" button; states: available, opens later, closed, full, suspended, not logged in.
- Enrolment settings page: toggle, key with "Show", "Copy", "Generate", window, max, duration, group keys switch, welcome message with placeholder chips.
- Status chips: Active (ink), Not started, Ended, Suspended, Removed; colours from design system tokens, never yellow or green.
- Source shown as small icons with text labels for screen readers: Manual, Key, SIS (lock icon), CSV.
- RTL: all five locales; names render in Arabic script with `dir="auto"` per cell; student numbers and dates always LTR isolated (`<bdi>`), Western digits.
- Messages to translate (examples): "This enrolment key is not correct", "This course is full", "Managed by the student system".

## 10. Performance and Octane notes

- "My courses" = 1 query on `course_members (user_id, status)` joined to `courses`; cached per user in Redis for 5 minutes, busted by any membership event for that user.
- Course access check: membership row loaded once per request into a request-scoped container binding (not a static), keyed by (course_id, user_id); about 1 indexed lookup.
- Participants page: at most 4 queries (members page, sources for the page, groups for the page, total count) regardless of page size; eager-load, no N+1 (Pest test asserts query count).
- Bulk add of 500 users: one `INSERT ... ON CONFLICT (course_id, user_id) DO UPDATE` for members and one for sources, inside one transaction; events dispatched after commit (`afterCommit`).
- Self-enrol rate limiter in Redis (`RateLimiter` with key prefix per university).
- `last_accessed_at` writes debounced via Redis (5 minutes) to avoid a write per page view.
- No request data in static properties; the course access resolver is a scoped binding reset per request under Octane.

## 11. Edge cases

- Account `pending` (activation link not used yet, 001): membership can be created; access starts when the account becomes active.
- User account suspended at site level (001) while membership active: access denied by account status first; membership untouched.
- User archived (graduated): membership rows kept; they appear as "Account archived" in lists.
- Course archived: no adds, no removes, no self-enrolment; status changes refused with "Course is archived".
- Two staff add the same user at the same moment: UNIQUE (course_id, user_id) plus upsert makes the second a no-op that adds its source.
- Student self-enrols while the teacher disables self-enrolment: the transaction re-reads `enabled` under lock; the student gets "Self-enrolment is closed".
- Group key matches a group that was deleted a second ago: enrol without group and show "Enrolled; the group no longer exists".
- Key typed with Arabic-Indic digits ("Lab٣"): digits are normalised to Western before comparison.
- Teacher removes themself: refused (FR-031); org_manager must do it.
- Last teacher removed by SIS (source deleted, no other source): status becomes suspended (sis_removed); the course shows a warning to org managers "This course has no active teacher".
- `ends_at` passed while a quiz attempt is open: the attempt follows the quiz rules; the student cannot start new attempts (033 decides whether an open attempt may be finished).
- Membership row exists with status removed and the SIS adds the person again: restored, `sis` source added, role set from SIS only if `role_managed_by` = sis.

## 12. Out of scope for v1

- Guest access to courses (later; `course_enrolment_options.type = 'guest'`).
- Enrolment expiry notifications and automatic expiry actions (Moodle `expirynotify`, `expiredaction`); access simply ends at `ends_at`.
- Unenrol after N days of inactivity (Moodle self `customint2`, `longtimenosee`).
- Cohort-only self-enrolment and enrolling a whole student set (needs student sets, later).
- Course meta links (parent course pulling members from section courses), later.
- Paid enrolment, PayPal, LTI, LDAP, flat file, IMS Enterprise: never or later as in the research.
- Several roles per person per course (Moodle allows it); Kani has one role.
- Per-course custom role names.

## 13. Moodle import mapping

| Moodle data | Kani |
| --- | --- |
| `user_enrolments` + `role_assignments` (course context) per user and course | one `course_members` row; role: editingteacher -> teacher, teacher -> assistant, student -> student, other roles -> viewer (reported) |
| `enrol.enrol` of each `user_enrolments` row | one `course_member_sources` row: manual -> manual, self -> self, database -> sis, flatfile/cohort/meta -> csv with `source_ref` = 'moodle-import' (reported) |
| `user_enrolments.status` (0/1) across all rows | active if any row active, else suspended (reason staff) |
| `timestart`, `timeend` (0 = none) | `starts_at`, `ends_at` (NULL when 0); earliest start and latest end across rows |
| `enrol` self instance: `password`, `customint1`, `enrolstartdate`, `enrolenddate`, `customint3`, `enrolperiod`, `customtext1`, `status` | `course_enrolment_options`: key, use_group_keys, opens_at, closes_at, max_members, duration_days (seconds / 86400, rounded up), welcome_message, enabled |
| Grades of users unenrolled in Moodle (only in `grade_grades_history`) | not imported in v1; listed in the import report |

Source: `.mbz` `course/enrolments.xml` and `course/roles.xml` (full .mbz import is later); a site-level import reads the Moodle database export.

## 14. Open questions

1. Should teachers see the self-enrolment key in clear text (Moodle shows it to editing teachers)? Guess: yes.
2. Should case-insensitive key comparison be the default, or a site setting? Guess: default on, no setting.
3. Should "added to course" in-app notices be sent for CSV and SIS adds at the start of term (thousands at once)? Guess: no.
4. Can an assistant add students in some universities (for example lab coordinators)? Guess: no in v1; a per-course switch later.
5. Should a student be allowed to leave a self-enrolled course (US-12), or must staff remove them? Guess: allowed, P3.
