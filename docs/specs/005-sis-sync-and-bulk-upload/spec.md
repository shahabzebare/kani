# SIS sync (read) and bulk user upload

Spec ID: 005 | Status: Draft | Version scope: v1 | Depends on: 001 (accounts and login), 002 (roles and permissions), 010 (courses and sections), 003 (enrolment), 004 (groups), 050 (notifications), 060 (audit log), 061 (site administration); related: 041 (grade export and finalise, including SIS write-back)

## 1. Summary

Kani reads people, org units, course offerings, sections and memberships from the student information systems BadinanSoft built (University of Zakho, Cihan University-Duhok), matching only on external IDs. Sync changes only rows it owns, never deletes, and suspends instead of removing. Runs are scheduled, logged, and stop for human approval when the SIS suddenly reports large removals. Universities without a supported SIS upload users and course memberships from a CSV or XLSX file with a full dry run, a preview, and a downloadable error report. Sending final grades back to the SIS is spec 041.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| site_admin | Configure the SIS connection (driver, URL, key, schedule, options); run, approve, cancel syncs; upload files; see all logs |
| registrar | Run a sync now, approve held removals, resolve conflicts, upload users and memberships, download reports; cannot change connection secrets |
| org_manager | See sync status and conflicts for courses in their unit (read-only); "Sync this course now" for courses in their unit |
| teacher | See "Managed by the student system" markers and the last sync time on their course; "Sync this course now" (rate-limited) |
| assistant, student | Affected by the sync; see their SIS-managed profile fields as read-only |

## 3. User stories

### US-1 Nightly full sync from the SIS (P1)
As a registrar, I want Kani to pull users, courses, sections and memberships from our SIS every night, so that the right students are in the right courses without manual work.

Acceptance scenarios:
1. Given the SIS returns 12,480 students, 640 staff, 1,210 course offerings for term "2026-2027 S1" and 61,300 memberships, and Kani is empty except org units, When the 02:00 full sync runs, Then Kani has 13,120 users with `managed_by` = sis, 1,210 courses, 61,300 memberships each with a `sis` source whose `source_ref` is the SIS enrolment ID, and run status "succeeded" with those counts.
2. Given the same SIS data, When the next full sync runs, Then 0 rows change and the run records "0 created, 0 updated, 0 suspended".
3. Given one student's family name changed in the SIS from "Ahmed" to "Ahmad", When the sync runs, Then only `family_name` changes, `display_name` is rebuilt, and the change is listed in the run's change log with before and after values.
4. Given a course offering has org unit code "ENG-ME" that does not exist in Kani, Then that course is skipped, conflict `unknown_org_unit` is raised with the code, and the rest of the run continues; run status "partial".

### US-2 Removals become suspensions (P1)
As a registrar, I want students the SIS drops from a course to lose access but keep their work, so that late transfers and mistakes are reversible.

Acceptance scenarios:
1. Given "Lana Omar" is in CS101 with only a `sis` source, When the SIS no longer lists her enrolment, Then the `sis` source is deleted, her membership status becomes suspended with reason `sis_removed`, and her grades and submissions are untouched.
2. Given she is suspended with reason `sis_removed`, When the SIS lists her again (same or new enrolment ID), Then a `sis` source is added and status returns to active.
3. Given "Karwan Aziz" has sources `sis` and `manual`, When the SIS drops him, Then only the `sis` source is deleted and he stays active.
4. Given the teacher suspended "Sara Jamal" (reason staff), When the SIS lists her, Then she stays suspended and conflict `staff_suspension_kept` is raised for the registrar.

### US-3 Safety stop on mass removals (P1)
As a registrar, I want the sync to stop and ask me before suspending many people at once, so that an SIS outage or bug cannot lock thousands of students out during exams.

Acceptance scenarios:
1. Given 61,300 SIS-sourced memberships and the SIS response would remove 9,000 (14.7 percent, above the 5 percent limit), When the full sync runs, Then creations and updates are applied, removals are not, the run status is "held_for_approval", and the registrar and site admin get an email and in-app message "SIS sync held: 9,000 removals need approval".
2. Given a held run, When I open it, Then I see removals grouped by course with counts, and buttons "Apply removals" and "Discard removals".
3. Given I press "Apply removals" within 24 hours, Then the 9,000 removals are applied as in US-2 and the run becomes "succeeded"; the audit log records me as approver.
4. Given the SIS returns 0 memberships for the term, Then the run stops before any removal with status "held_for_approval" and reason "SIS returned no memberships", whatever the percentage settings.
5. Given a held run is not approved within 24 hours, Then its removals are discarded automatically, and the next full sync computes removals afresh.

### US-4 Incremental sync during the day (P1)
As a registrar, I want changes in the SIS (late registrations, section moves) to appear in Kani within 15 minutes, so that students who register late can submit their first assignment.

Acceptance scenarios:
1. Given the SIS supports `updated_since`, When the incremental sync runs at 10:15 with cursor 10:00, Then only records changed since 10:00 minus 2 minutes overlap are fetched and applied (creates and updates only, no removals), and the cursor moves to the SIS response time.
2. Given a student is registered in the SIS at 10:05, Then by 10:30 at the latest she is an active member of the course.
3. Given an incremental run is still running at the next 15-minute tick, Then the new tick is skipped (no overlapping runs) and logged as "skipped: previous run still running".

### US-5 Sync one course now (P2)
As a teacher, I want to press "Sync this course now", so that a student who just registered can join today's quiz.

Acceptance scenarios:
1. Given CS101 has `sis_code` "CS101-2026-S1-A", When I press "Sync this course now", Then a course-scoped run is queued, completes within 60 seconds for 500 memberships, applies creates, updates and removals for that course only (removal limit applies per course: more than 20 percent or more than 30 members holds), and I see "Synced 2 minutes ago: 1 added".
2. Given I pressed it 3 minutes ago, Then the button is disabled with "You can sync again in 7 minutes".

### US-6 Sections become groups (P1)
As a teacher, I want the SIS lab sections of my course to appear as groups with their students and assistants, so that separate-groups grading works from day one.

Acceptance scenarios:
1. Given the SIS lists sections "A" and "B" for CS101 with 30 and 28 students and assistant "Hana Rasul" in section A, When the sync runs, Then groups with `sis_code` "A" and "B" exist (names from the SIS), with memberships of source `sis`, and Hana is a member of group A.
2. Given a student moves from section A to B in the SIS, Then the sync removes the `sis` membership in A and adds one in B; the student's work is unchanged.
3. Given the SIS drops section B entirely, Then group B is kept, its `sis` memberships are removed, and conflict `sis_group_missing` is raised so the teacher can delete it.

### US-7 Conflicts list (P1)
As a registrar, I want one list of everything the sync could not decide, so that I can fix data in the SIS or in Kani.

Acceptance scenarios:
1. Given conflicts from the last runs, When I open Administration > SIS sync > Conflicts, Then I see open conflicts with code, entity, external ID, message, first seen, last seen, and occurrences, filterable by code.
2. Given a conflict `email_taken` for SIS user 20265555, When I mark it "Ignored", Then it no longer appears in the open list and does not re-open on later runs unless its details change.
3. Given the cause is fixed in the SIS, When the next run succeeds for that record, Then the conflict closes automatically as "resolved by sync".

### US-8 Configure the SIS connection (P1)
As a site admin, I want to enter the SIS URL and API key and test the connection, so that sync can start without a developer.

Acceptance scenarios:
1. Given I enter driver "badinansoft", base URL `https://sis.uoz.edu.krd/api/v1`, and an API key, When I press "Test connection", Then Kani calls the SIS health endpoint and shows "Connected. SIS version 3.2. Terms: 2026-2027 S1, 2026-2027 S2".
2. Given the key is wrong, Then I see "The SIS rejected the API key (HTTP 401)" and nothing is saved until I choose "Save anyway".
3. Given I save, Then the key is stored encrypted, shown only as "Saved (ends in ...k3Q9)", and never returned to the browser.
4. Given I set "Active terms" to "2026-2027 S1", Then only offerings of that term are synced.

### US-9 Upload users and memberships from a spreadsheet (P1)
As a registrar at a university without SIS sync, I want to upload an Excel file of students and their courses, so that I can open the term on day one.

Acceptance scenarios:
1. Given an XLSX with header `student_number, given_name, father_name, family_name, email, phone, home_org_unit_code, course1, role1, group1` and 2,400 rows, When I upload it with mode "Create and update", Then within 60 seconds I see a preview: "2,350 users to create, 30 to update, 20 unchanged; 2,398 memberships to add; 2 errors", and nothing has been written to users or memberships.
2. Given row 17 has `course1` = "PHY999" which does not exist, Then the preview lists "Row 17: course PHY999 not found" and the row is marked error.
3. Given errors exist and "Skip rows with errors" is not ticked, Then "Apply" is disabled with "Fix the 2 errors or tick Skip rows with errors".
4. Given I tick "Skip rows with errors" and press "Apply", Then the 2,398 valid rows are applied in a background job, a progress bar shows rows done, and when finished I can download "result.xlsx" with my original columns plus `result` and `message` columns.
5. Given I upload the same file again, Then the preview shows "0 to create, 0 to update, 2,400 unchanged" (idempotent).

### US-10 Validation and dry run catch bad data before it lands (P1)
As a registrar, I want every row checked before anything is saved, so that a typo in row 1,900 does not leave half a term imported.

Acceptance scenarios:
1. Given row 5 has email "rawand@uoz" (no top-level domain), Then the preview shows "Row 5: email is not valid".
2. Given rows 8 and 9 have the same `student_number` 20261234 with different names, Then both rows show "Duplicate student_number 20261234 in this file (rows 8, 9)".
3. Given row 12 has `student_number` "٢٠٢٦١٢٣٦" (Arabic-Indic digits), Then it is normalised to 20261236 with the warning "Digits converted".
4. Given a CSV saved by Excel in Windows-1256 encoding with Arabic names, When I upload with encoding "Auto", Then names display correctly in the preview.
5. Given the file has a column `firstname` (Moodle style), Then it is accepted as `given_name` and the preview header shows "firstname -> given_name".
6. Given a column `shoesize` that Kani does not know, Then the preview stops with "Unknown column: shoesize" before reading rows.

### US-11 Initial passwords for uploaded users (P2)
As a registrar, I want new uploaded students to get a way to log in, so that they can start on day one.

Acceptance scenarios:
1. Given password option "Send activation link" and a new user with email and phone, When the import is applied, Then the account is created with status `pending` and the user gets an activation link by email and by WhatsApp (050 channels), valid for 7 days (001 FR-048).
2. Given option "Temporary passwords for printed slips", Then created accounts are `active` with `must_change_password` = true, and a printable slips PDF and the result file include a `temporary_password` column for created users only, downloadable by the uploader for 24 hours, then removed; temporary passwords are never sent by email or WhatsApp (001 FR-047).
3. Given the file has a `password` column with "abc", Then the row errors with "Password does not meet the password policy" (001 policy).

### US-12 Sync log and health (P1)
As a site admin, I want to see each run's status and counts and be told when sync fails, so that I find problems before lecturers do.

Acceptance scenarios:
1. Given the last 2 scheduled runs failed (SIS unreachable), Then site admins and registrars receive one email and one in-app alert "SIS sync failed twice in a row: connection timed out", and no more alerts until a run succeeds.
2. Given I open a run, Then I see trigger, scope, start, end, duration, counts per entity and action, errors, and a paginated change log (entity, action, Kani ID, external ID, before, after).
3. Given runs older than 400 days, Then their change logs are deleted by the nightly cleanup; run summaries are kept.

## 4. Functional requirements

### 4.1 Connector

- FR-001: Kani MUST read SIS data through a `SisConnector` interface with methods `health()`, `terms()`, `orgUnits()`, `people(?updatedSince)`, `offerings(term, ?updatedSince)`, `sections(term, ?updatedSince)`, `memberships(term, ?updatedSince, ?offeringCode)`, each returning lazy collections of spatie/laravel-data DTOs.
- FR-002: v1 MUST ship drivers `badinansoft` (HTTPS JSON API, API key header, page size 1,000, cursor pagination) and `fake` (fixtures for tests and demos).
- FR-003: The connector MUST time out each HTTP call after 30 seconds, retry 3 times with backoff 2, 8, 30 seconds on network errors and HTTP 429/5xx, and fail the run on HTTP 401/403 without retry.
- FR-004: Sync MUST be read-only towards the SIS; grade write-back is spec 041.
- FR-005: Connection settings MUST be stored in `sis_connections` with the API key encrypted; only site_admin may change them.

Moodle: `enrol_database_plugin` (`public/enrol/database/lib.php`) reads an external table over ADOdb with configurable local and remote field names; `auth_db` (`public/auth/db/auth.php`) syncs users from another table. Kani differs: a typed API connector for BadinanSoft's own SIS instead of raw database access, because the SIS is ours and SQL access across networks is fragile and insecure.

### 4.2 Matching

- FR-006: People MUST be matched only on `users.sis_person_id` (001 FR-008); org units on `org_units.sis_code` (002 FR-008); terms on `academic_terms.sis_code` (010); course offerings on `courses.sis_code`; sections on (`course_groups.course_id`, `course_groups.sis_code`); memberships on (course, user) with `course_member_sources.source_ref` = SIS enrolment ID. Names and emails MUST NEVER be used to match; numbers are used only for adoption (FR-008).
- FR-007: External IDs MUST be normalised before matching: trim, Arabic-Indic and Extended Arabic-Indic digits to Western, and case-insensitive comparison for codes (stored as received, compared upper-cased).
- FR-008: When a user with `managed_by` = csv or moodle_import has the same `sis_person_id` as an SIS person, or has no `sis_person_id` and the same `student_number` (students) or `staff_number` (staff), which are unique in 001, the sync MUST adopt it (set `managed_by` = sis) when the setting `adopt_matching_users` is true (default true), else raise `unmanaged_user_has_sis_id`. A user with `managed_by` = manual (created by hand, or unlocked by a registrar under 001 FR-012) MUST NOT be overwritten; the sync MUST raise `manual_user_not_overwritten` and still sync that user's memberships.
- FR-009: When an SIS person would create a user whose `username` or `email` already belongs to a different user, the sync MUST skip that person and raise `username_taken` or `email_taken`.

Moodle: `sync_enrolments()` matches users by a configurable local field (`localuserfield`, default `idnumber`) using `get_record(..., IGNORE_MULTIPLE)`, so duplicate `idnumber` values silently pick one user; unknown users are skipped with an error line; `idnumber` is not unique in the `user` table. Kani differs: `sis_person_id` is unique in the database (001), so a match is always exactly one row or none.

### 4.3 Ownership

- FR-010: The sync MUST create and update only: users with `managed_by` = sis; courses with a non-null `sis_code` (SIS-linked, 010 FR-007); membership source rows with `source` = sis; group membership rows with `source` = sis; groups with a non-null `sis_code` that the sync created.
- FR-011: SIS-owned user fields (`sis_person_id`, `student_number`, `staff_number`, the four name parts and four Latin name parts, `email`, `phone`, `home_org_unit_id`, account status) MUST be read-only in the Kani UI for users with `managed_by` = sis; Kani-owned fields (password, locale, timezone, preferences, `whatsapp_allowed`, photo) MUST NOT be touched by the sync. This restates 001 FR-012.
- FR-012: A field the SIS sends as null or empty MUST NOT overwrite a non-empty Kani value for `email` and `phone` (the SIS often lacks them and students add them in Kani); for name fields and `home_org_unit_id` the SIS value always wins.
- FR-013: SIS-owned course fields (`sis_code`, `code`, `org_unit_id`, `term_id`) MUST always follow the SIS; `title` and `alt_title` (010) MUST be updated only when `update_course_titles` is true (default true); teachers' content, visibility and settings MUST never be touched.

Moodle: `enrol_database` tags its role assignments with `component = 'enrol_database'` and `itemid` = instance ID and only removes those (`role_unassign(..., 'enrol_database', $instance->id)`); `auth_db` removes or suspends only users whose `auth` = 'db'. Field locking per auth plugin (`field_lock_*`) makes synced fields read-only.

### 4.4 Creating, updating, removing

- FR-014: For each SIS person: create the user if missing (`managed_by` = sis, status from the mapping in 5.3, password NULL; the person signs in after a password reset by email or WhatsApp, or a temporary password issued by a registrar, per 001), else update changed SIS-owned fields.
- FR-015: People missing from a full SIS response MUST be handled by `missing_user_action`: `keep` (default) or `suspend` (account status suspended with reason sis_missing). The sync MUST NEVER delete or anonymise a user.
- FR-016: For each SIS offering in an active term: create the course in the org unit with that `sis_code` if missing (`code` and `sis_code` from the offering code, `title` and `alt_title`, term, `starts_at` = term start 00:00 and `ends_at` = term end 23:59:59 university time, `is_visible` = false per 010 so the teacher publishes it, group mode from setting `default_group_mode_for_sis_courses`, default `separate` when the offering has sections, else `none`), else update per FR-013. An offering whose org unit code is unknown MUST be skipped with conflict `unknown_org_unit`.
- FR-017: Offerings missing from a full SIS response MUST NOT be deleted, hidden or archived; the sync MUST raise `sis_course_missing` once per course.
- FR-018: For each SIS membership: ensure a course member exists (003), add the `sis` source with `source_ref` = SIS enrolment ID, and set the role from the mapping in 5.4 when the member is new or `role_managed_by` = sis.
- FR-019: Memberships missing from a full SIS response (or a course-scoped run) MUST be removed by deleting their `sis` source row; if the member then has no source, status MUST become suspended with reason `sis_removed` (003 FR-005). The sync MUST NEVER set status removed and MUST NEVER delete a membership.
- FR-020: A member suspended with reason `sis_removed` who reappears MUST become active; a member suspended with reason staff MUST stay suspended and raise `staff_suspension_kept`; a removed member who reappears MUST be restored (003 FR-032).
- FR-021: For each SIS section: create or update the group (`sis_code`, name); add `sis` group memberships for listed members; remove `sis` group memberships no longer listed (full or course runs only). Sections missing from the SIS MUST NOT be deleted; raise `sis_group_missing`.
- FR-022: Incremental runs MUST NOT perform any removal (FR-015, FR-017, FR-019, FR-021 removals); removals are computed only by full and course-scoped runs.
- FR-023: Users referenced by a membership but absent from the people feed MUST be skipped with conflict `membership_unknown_person`.
- FR-024: Staff roles from the SIS (for example head of department to org_manager) MAY be synced into `staff_roles` with `source` = sis (P3, off by default).

Moodle: `sync_enrolments()` enrols requested users, re-activates suspended ones, assigns and unassigns roles, then applies `unenrolaction`: `ENROL_EXT_REMOVED_UNENROL` (the default, `public/enrol/database/settings.php` line 100) calls `unenrol_user()`, which deletes grades when it is the last enrolment; `KEEP`; `SUSPEND`; `SUSPENDNOROLES`. `sync_courses()` only creates courses (never updates or deletes) and skips a course whose category does not exist ("better not continue because unwanted ppl might get access"). Kani keeps the create-only-safe category rule, but fixes the default: removal always means suspend.

### 4.5 Safety limits

- FR-025: Before applying removals of any entity type, a full run MUST compute `removal_ratio = removals / existing SIS-owned rows of that type` and MUST hold the run (status held_for_approval) when `removal_ratio` > `max_removal_ratio` (default 0.05) AND removals > `min_removals_to_hold` (default 50), or when the SIS returned 0 rows for that type while Kani has more than 0 SIS-owned rows.
- FR-026: Course-scoped runs MUST hold when removals in that course > 20 percent of its SIS-sourced members AND > 30.
- FR-027: While held, creations and updates of the same run MUST already be applied; only removals wait. Held removals MUST be stored in `sis_sync_pending_removals`.
- FR-028: A registrar or site_admin MUST be able to apply or discard held removals; held removals MUST expire after 24 hours (discarded automatically).
- FR-029: Only one sync run per university MAY execute at a time (Redis lock `sis-sync`, TTL 2 hours, renewed while running); a run that cannot get the lock MUST be recorded as skipped.

Moodle: `sync_enrolments()` only guards the case "external table is completely empty" (`$preventfullunenrol = empty($externalcourses)`), and only for the unenrol action. `auth_db::sync_users()` has no guard: when the external user list is empty it selects every `auth = 'db'` user for removal (suspend or full delete). Kani differs: ratio and absolute limits for every entity type, with approval.

### 4.6 Scheduling and runs

- FR-030: Scheduled runs MUST be: full sync daily at `full_sync_time` (default 02:00 university time); incremental every `incremental_interval_minutes` (default 15, allowed 5 to 120) between 06:00 and 23:00 when the SIS supports `updated_since`.
- FR-031: Manual triggers MUST be: "Run full sync now" (site_admin, registrar), "Sync this course now" (teacher and org_manager of the course, at most once per 10 minutes per course).
- FR-032: Each run MUST be processed by queued jobs on the `sis-sync` queue (not the `exam` queue, and not the `sis` queue that 041 uses for grade pushes, so 041's circuit breaker never stops reads), in chunks of at most 500 people or one course's memberships per transaction, so a failure rolls back only that chunk.
- FR-033: A failed chunk MUST NOT stop the run; the run MUST finish with status partial and list failed chunks; a connector failure before any data is fetched MUST give status failed.
- FR-034: Each run MUST store trigger, scope, status, counts per entity and action, start and end times, error text, the incremental cursor used and produced, and the SIS response time.
- FR-035: Each applied change MUST be logged in `sis_sync_changes` (entity, action, Kani ID, external ID, before and after values of changed fields only); change logs older than 400 days MUST be deleted daily.
- FR-036: Sync MAY be paused by site_admin ("Pause sync"); paused schedules record runs as skipped with reason paused.

### 4.7 Conflicts

- FR-037: Conflicts MUST be stored with a code from the list in 5.5, entity type, external ID, Kani ID (nullable), details JSON, `first_seen_at`, `last_seen_at`, `occurrences`, status (open, ignored, resolved), resolver and resolution time.
- FR-038: The same (code, entity type, external ID) MUST update one open conflict row, not create duplicates.
- FR-039: A conflict MUST close automatically (resolved by sync) when a later run processes that record without the problem.
- FR-040: Ignored conflicts MUST re-open only when `details` change.

### 4.8 Bulk upload (CSV/XLSX)

- FR-041: Upload MUST accept `.csv` (UTF-8, UTF-8 with BOM, Windows-1256, auto-detected or chosen), `.xlsx` (first sheet), up to 10 MB and 20,000 data rows; delimiter auto-detected among comma, semicolon and tab.
- FR-042: The header row MUST be validated before rows: unknown columns, duplicate columns and missing required columns stop the upload with a message naming the column.
- FR-043: Columns (case-insensitive) MUST be: `student_number`, `staff_number`, `username`, `email`, `given_name`, `father_name`, `grandfather_name`, `family_name`, `given_name_latin`, `father_name_latin`, `grandfather_name_latin`, `family_name_latin`, `phone`, `locale` (ckb, kmr-Arab, kmr, ar, en), `home_org_unit_code`, `account_status` (active, suspended), `password`, and repeating groups `courseN`, `roleN`, `groupN`, `statusN` (active, suspended), `startsN`, `endsN` for N = 1 to 20. Aliases MUST be accepted: `idnumber` -> student_number, `firstname` -> given_name, `lastname` -> family_name, `phone1` -> phone, `lang` -> locale, `suspended` (0/1) -> account_status, `enrolstatusN` (0/1) -> statusN, `enroltimestartN` -> startsN.
- FR-044: Modes MUST be `create_only`, `create_and_update` (default), `update_only`. Match key MUST be `student_number` (or `staff_number`) when the column exists, else `username`; matching by email MUST be offered only as an option and only when the email is unique in Kani.
- FR-045: Required columns: for creating users, a match key plus `given_name` and `family_name` (or `firstname`/`lastname`); for memberships only, a match key and `course1`.
- FR-046: `courseN` MUST match `courses.code` first, then `courses.sis_code` (010); `roleN` MUST accept teacher, assistant, student, viewer and Moodle shortnames editingteacher -> teacher, teacher -> assistant, student -> student; empty role means student. `groupN` MUST match a group name in that course or create it.
- FR-047: Validation MUST run over every row (not a sample) in a queued job before any write, normalising digits (FR-007), trimming, checking email syntax, phone as E.164 after adding the default country code +964 to local numbers starting with 07, locale codes, org unit codes, course existence, role permission for the uploader, duplicate match keys inside the file, username/email collisions with other users, and the password policy when a password is given.
- FR-048: The preview MUST show totals (users to create, update, unchanged; memberships to add, change, unchanged; groups to create; rows with errors; rows with warnings) and a paginated row table with per-row messages, and MUST offer a download of the full validation report as XLSX.
- FR-049: Apply MUST be blocked when any row has errors unless "Skip rows with errors" is ticked; apply MUST re-validate each row inside its chunk transaction (data may have changed since preview) and MUST run as queued jobs in chunks of 500 rows.
- FR-050: Users created by upload MUST get `managed_by` = csv; memberships MUST get source `csv` with `source_ref` = batch ID; group memberships source `csv`. Upload MUST NOT modify users with `managed_by` = sis (row error "Managed by the SIS") nor remove any membership or source.
- FR-051: `statusN` = suspended MUST suspend the membership with reason staff; `account_status` = suspended MUST suspend the account (001). Upload MUST NOT remove memberships or delete users in v1.
- FR-052: Password options for created users MUST follow 001 FR-047 and FR-048: "Send activation link" (default; status pending), "Temporary passwords for printed slips" (status active, `must_change_password` = true; stored encrypted, downloadable by the uploader for 24 hours, then deleted), or "Use password column" (must pass the 001 policy; `must_change_password` = true).
- FR-053: The result file MUST contain the original columns plus `result` (created, updated, unchanged, skipped, error) and `message`; batches and files MUST be kept 30 days, then the uploaded file and row data are deleted and only the batch summary remains.
- FR-054: Uploading the same file twice MUST be idempotent (second apply shows all rows unchanged).
- FR-055: Only site_admin and registrar MAY upload users; the uploader MUST be able to assign the role teacher only if allowed by 003 permissions (registrar and site_admin may).

Moodle: `tool_uploaduser` (`public/admin/tool/uploaduser/`) validates the header (`uu_validate_user_upload_columns()` in `locallib.php`: at least 2 columns, unknown or duplicate columns stop the upload; special columns `course`, `role`, `group`, `enrolperiod`, `enrolstatus`, `enroltimestart`, `cohort`, `sysrole`, `category`, `categoryrole` with a number suffix). Its preview (`classes/preview.php`) checks only the first 10 to 100,000 rows you choose (default 10) and only username, email and theme; `process.php` then processes line by line with no transaction, so a failure mid-file leaves a partial import. Modes are add new, add with username increment, add and update, update only (`UU_USER_*`); update types (`UU_UPDATE_*`); match on email; allow renames, deletes, suspends; passwords from the file or generated and emailed. Enrolment columns use the course's manual enrolment instance and fail if none exists; an unknown `groupN` is created automatically; numeric group names are not supported. Courses cannot be unenrolled from the file (only `sysrole` accepts a "-" prefix). `tool_uploadcourse` has a real validating preview (`tool_uploadcourse_processor::preview()` calls `prepare()` per row without writing). Kani differs: whole-file dry run, transactions per chunk, XLSX and Windows-1256 support, Arabic-Indic digit normalisation, no deletes and no renames in v1.

## 5. Business rules and calculations

### 5.1 Run state machine

```mermaid
stateDiagram-v2
    [*] --> queued
    queued --> skipped: lock held or sync paused
    queued --> running: lock acquired
    running --> failed: connector error before data
    running --> succeeded: all chunks ok, no hold
    running --> partial: some chunks failed or records skipped with errors
    running --> held_for_approval: removal limit exceeded
    held_for_approval --> succeeded: removals applied
    held_for_approval --> succeeded_without_removals: removals discarded or expired (24 h)
    succeeded --> [*]
    partial --> [*]
    failed --> [*]
    skipped --> [*]
    succeeded_without_removals --> [*]
```

### 5.2 Order of a full run

1. Health check and term list.
2. Org units (read and verify codes; Kani does not create org units from the SIS in v1, unknown codes raise conflicts).
3. People (create, update), then compute missing people (FR-015).
4. Offerings (create, update), compute missing offerings (FR-017, conflicts only).
5. Sections per offering.
6. Memberships per offering (create, update, compute removals).
7. Section memberships.
8. Safety check (FR-025) across steps 3, 6, 7; apply or hold removals.
9. Close resolved conflicts; write run summary; fire events.

Incremental runs do steps 1, 3, 4, 5, 6, 7 without removals.

### 5.3 Person status mapping (guess; confirm with the SIS team)

| SIS status | Kani account status |
| --- | --- |
| active, registered, postponed (تأجيل) | active |
| suspended, withdrawn, dismissed | suspended (reason sis) |
| graduated | archived (001: can log in read-only) |
| deceased | suspended (reason sis) |

### 5.4 Role mapping

| SIS membership type | Kani course role |
| --- | --- |
| lecturer, coordinator | teacher |
| assistant, lab_instructor | assistant |
| student | student |
| auditor, examiner | viewer |
| other | skipped, conflict `unknown_role` |

### 5.5 Conflict codes

| Code | Meaning | Typical fix |
| --- | --- | --- |
| `unknown_org_unit` | offering or person references an org unit code missing in Kani | create the org unit in Kani with that code |
| `unmanaged_user_has_sis_id` | CSV or Moodle-imported user has the SIS person ID and adoption is off | adopt or fix |
| `manual_user_not_overwritten` | SIS sends changes for a `managed_by = manual` user (001 edge case) | set back to sis or ignore |
| `username_taken`, `email_taken` | SIS person collides with another user | fix in SIS or Kani |
| `membership_unknown_person` | membership for a person not in the people feed | SIS data fix |
| `unknown_role` | membership type not mapped | extend mapping |
| `staff_suspension_kept` | SIS lists a member that staff suspended | reactivate in Kani or ignore |
| `sis_course_missing` | SIS no longer lists a synced course | archive in Kani if right |
| `sis_group_missing` | SIS no longer lists a section | delete the group if right |
| `group_name_clash` | new SIS section name equals a manual group name in the course | merge by hand |
| `invalid_record` | required field missing or malformed (details name the field) | SIS data fix |

### 5.6 Removal safety formula

```
existing = count of SIS-owned rows of the type before the run
removals = existing rows not present in the SIS response
hold if (existing > 0 and returned_rows_of_type = 0)
     or (removals > min_removals_to_hold and removals / existing > max_removal_ratio)
defaults: max_removal_ratio = 0.05, min_removals_to_hold = 50
course-scoped: max ratio 0.20, min 30
```

### 5.7 Time rules

- University time zone setting (default `Asia/Baghdad`) is used for schedules and display.
- SIS timestamps without an offset are read as university local time.
- Incremental cursor = SIS response `server_time` of the previous successful incremental or full run, minus a 2-minute overlap; the first incremental after a full run uses the full run's `server_time`.

### 5.8 Upload row result rules

| Situation | Row result |
| --- | --- |
| user not found, mode create_only or create_and_update | created |
| user found, values differ, mode create_and_update or update_only | updated |
| user found, mode create_only | skipped ("User exists") with membership columns still applied |
| user not found, mode update_only | error ("User not found") |
| all values equal and memberships already present | unchanged |
| user `managed_by` = sis | error ("Managed by the SIS") for user fields; memberships still added with source csv |

### 5.9 Defaults and limits

| Setting | Default | Allowed |
| --- | --- | --- |
| `full_sync_time` | 02:00 | any time |
| `incremental_interval_minutes` | 15 | 5 to 120 |
| `adopt_matching_users` | true | |
| `missing_user_action` | keep | keep, suspend |
| `update_course_titles` | true | |
| `max_removal_ratio` | 0.05 | 0.01 to 0.50 |
| `min_removals_to_hold` | 50 | 0 to 10,000 |
| Held removal expiry | 24 hours | fixed |
| Course sync cooldown | 10 minutes | fixed |
| Upload size | 10 MB, 20,000 rows | fixed in v1 |
| Change log retention | 400 days | 90 to 1,000 |
| Upload batch retention | 30 days | fixed |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Configure SIS connection and options | site_admin | site |
| Test connection | site_admin | site |
| Run full sync now, pause, resume | site_admin, registrar (pause: site_admin only) | site |
| Approve or discard held removals | site_admin, registrar | site |
| View runs, change logs | site_admin, registrar | site |
| View sync status of a course | teacher, assistant, org_manager, org_viewer, registrar, site_admin | course / org unit / site |
| Sync this course now | teacher, org_manager, registrar, site_admin | course / org unit / site |
| View and resolve conflicts | site_admin, registrar (all); org_manager (view only, own units) | site / org unit |
| Upload users and memberships | site_admin, registrar | site |
| Download upload reports | the uploader, site_admin | own / site |
| Download temporary passwords and slips | the uploader only | own |

Abilities: 002 `sis.manage` (site_admin, registrar) covers run, pause/resume, approve, conflicts and logs. New abilities this spec adds to the 002 enum: `sis.configure` (site_admin only: connection and secrets), `sis.course_sync` (teacher and org_manager of the course, registrar, site_admin), `sis.view_status` (anyone who can view the course, for the status line), `users.bulk_upload` (site_admin, registrar).

## 7. Data model

Columns requested from other specs:

| Table (owner) | Column | Type |
| --- | --- | --- |
| `users` (001) | `sis_person_id`, `student_number`, `staff_number`, `managed_by` | already defined in 001 (`managed_by` in manual, csv, sis, moodle_import) |
| `users` (001) | `sis_synced_at` | timestamptz NULL (new, requested) |
| `users` (001) | `sis_hash` | text NULL (new, requested: hash of SIS-owned fields for change detection) |
| `courses` (010) | `sis_code` | already defined in 010 |
| `courses` (010) | `sis_synced_at` | timestamptz NULL (new, requested) |
| `course_groups` (004) | `sis_code` | already defined |
| `org_units` (002) | `sis_code` | already defined in 002 |
| `academic_terms` (010) | `sis_code` | already defined in 010 |

### `sis_connections` (at most one row in v1)

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| driver | text NOT NULL | CHECK in ('badinansoft','fake') |
| base_url | text NOT NULL | https only (CHECK `base_url LIKE 'https://%'`, except driver fake) |
| api_key | text NOT NULL | encrypted cast |
| api_key_last4 | char(4) NOT NULL | for display |
| active_term_codes | text[] NOT NULL DEFAULT '{}' | |
| settings | jsonb NOT NULL DEFAULT '{}' | the options in 5.9; validated by a Data DTO (justified: a small, versioned options bag edited as one form) |
| paused | boolean NOT NULL DEFAULT false | |
| last_success_at | timestamptz NULL | |
| consecutive_failures | smallint NOT NULL DEFAULT 0 | |
| updated_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| created_at, updated_at | timestamptz NOT NULL | |

- UNIQUE index on `((true))` to allow only one row.

### `sis_sync_runs`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| kind | text NOT NULL | CHECK in ('full','incremental','course') |
| trigger | text NOT NULL | CHECK in ('schedule','manual') |
| course_id | bigint NULL | FK `courses(id)` ON DELETE SET NULL; CHECK (kind = 'course') = (course_id IS NOT NULL) |
| triggered_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| status | text NOT NULL DEFAULT 'queued' | CHECK in ('queued','running','succeeded','partial','failed','skipped','held_for_approval','succeeded_without_removals') |
| skip_reason | text NULL | |
| counts | jsonb NOT NULL DEFAULT '{}' | `{ "users": {"created": 0, "updated": 0, "unchanged": 0, "suspended": 0}, "courses": {...}, "memberships": {...}, "groups": {...}, "group_memberships": {...} }` (justified: fixed shape, read as a whole, never queried by key) |
| cursor_in, cursor_out | timestamptz NULL | |
| sis_server_time | timestamptz NULL | |
| error | text NULL | |
| hold_reason | text NULL | |
| approved_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| approved_at | timestamptz NULL | |
| queued_at | timestamptz NOT NULL | |
| started_at, finished_at | timestamptz NULL | |

- INDEX (status, queued_at DESC); INDEX (course_id, queued_at DESC)

### `sis_sync_changes` (partitioned by month on `created_at`)

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity | PK (id, created_at) |
| run_id | bigint NOT NULL | FK `sis_sync_runs(id)` ON DELETE CASCADE |
| entity | text NOT NULL | CHECK in ('user','course','membership','group','group_membership') |
| action | text NOT NULL | CHECK in ('created','updated','suspended','reactivated','source_added','source_removed','adopted') |
| subject_id | bigint NULL | Kani ID (no FK: polymorphic by `entity`, documented) |
| external_id | text NOT NULL | |
| before | jsonb NULL | changed fields only |
| after | jsonb NULL | changed fields only |
| created_at | timestamptz NOT NULL | |

- INDEX (run_id); INDEX (entity, subject_id)

### `sis_sync_pending_removals`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| run_id | bigint NOT NULL | FK `sis_sync_runs(id)` ON DELETE CASCADE |
| entity | text NOT NULL | CHECK in ('user','membership','group_membership') |
| subject_id | bigint NOT NULL | Kani ID of the user, course member or group membership key |
| course_id | bigint NULL | FK `courses(id)` ON DELETE CASCADE, for grouping in the UI |
| external_id | text NOT NULL | |
| expires_at | timestamptz NOT NULL | run time + 24 h |

- INDEX (run_id, course_id)

### `sis_sync_conflicts`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| code | text NOT NULL | CHECK in the list in 5.5 |
| entity | text NOT NULL | |
| external_id | text NOT NULL | |
| subject_id | bigint NULL | |
| course_id | bigint NULL | FK `courses(id)` ON DELETE CASCADE (for org_manager scoping) |
| details | jsonb NOT NULL DEFAULT '{}' | |
| details_hash | char(64) NOT NULL | to detect changes for ignored conflicts |
| status | text NOT NULL DEFAULT 'open' | CHECK in ('open','ignored','resolved') |
| occurrences | integer NOT NULL DEFAULT 1 | |
| first_seen_run_id, last_seen_run_id | bigint NOT NULL | FK `sis_sync_runs(id)` ON DELETE CASCADE |
| first_seen_at, last_seen_at | timestamptz NOT NULL | |
| resolved_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| resolved_at | timestamptz NULL | |

- UNIQUE (code, entity, external_id) WHERE status <> 'resolved'
- INDEX (status, code); INDEX (course_id) WHERE status = 'open'

### `user_import_batches`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| uploaded_by | bigint NOT NULL | FK `users(id)` ON DELETE RESTRICT |
| file_path | text NULL | private storage; NULL after 30 days |
| original_name | varchar(255) NOT NULL | |
| file_sha256 | char(64) NOT NULL | |
| encoding, delimiter | text NULL | detected |
| options | jsonb NOT NULL | mode, match key, password option, skip errors (validated DTO) |
| column_map | jsonb NOT NULL | file header -> Kani field |
| status | text NOT NULL DEFAULT 'uploaded' | CHECK in ('uploaded','validating','validated','applying','applied','failed','cancelled','expired') |
| counts | jsonb NOT NULL DEFAULT '{}' | totals of 4.8 |
| error | text NULL | header-level error |
| validated_at, applied_at, expires_at | timestamptz NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

### `user_import_rows`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| batch_id | bigint NOT NULL | FK `user_import_batches(id)` ON DELETE CASCADE |
| row_number | integer NOT NULL | 2 = first data row |
| raw | jsonb NOT NULL | original cells (deleted after 30 days by clearing to '{}') |
| normalized | jsonb NULL | |
| planned_action | text NULL | CHECK in ('create','update','unchanged','skip','error') |
| messages | jsonb NOT NULL DEFAULT '[]' | `[{"level":"error","field":"email","code":"invalid_email"}]` |
| result | text NULL | CHECK in ('created','updated','unchanged','skipped','error') |
| user_id | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| initial_password | text NULL | encrypted; cleared 24 h after apply |

- UNIQUE (batch_id, row_number); INDEX (batch_id, planned_action)

Laravel: Actions `RunSisSync`, `SyncPeopleChunk`, `SyncOfferings`, `SyncCourseMemberships`, `SyncSections`, `ApplyHeldRemovals`, `DiscardHeldRemovals`, `RecordSyncConflict`, `TestSisConnection`, `StoreUserImportFile`, `ValidateUserImport`, `ApplyUserImportChunk`, `BuildUserImportReport`; jobs on queue `sis-sync` (sync) and `imports` (uploads); DTOs `SisPersonData`, `SisOfferingData`, `SisSectionData`, `SisMembershipData`, `UserImportRowData`, `UserImportOptionsData`; membership changes go through 003 Actions (`AddCourseMembers`, internal `RemoveCourseMemberSource`) so rules live in one place.

### Proposed BadinanSoft SIS API contract (to agree with the SIS team)

| Endpoint | Returns (per item) |
| --- | --- |
| `GET /health` | `version`, `server_time` |
| `GET /terms` | `code`, `name`, `starts_on`, `ends_on` |
| `GET /org-units` | `code`, `parent_code`, `type`, `name_ar`, `name_ckb`, `name_en` |
| `GET /people?updated_since=&cursor=` | `person_id` (stable), `number` (student or staff number), `kind` (student, staff), names (4 parts, Arabic script), Latin names (4 parts), `email`, `phone`, `org_unit_code`, `stage`, `study_shift`, `status`, `updated_at` |
| `GET /offerings?term=&updated_since=` | `code`, `title_ar`, `title_en`, `org_unit_code`, `term`, `credits`, `updated_at` |
| `GET /sections?term=&updated_since=` | `offering_code`, `code`, `name`, `updated_at` |
| `GET /memberships?term=&offering=&updated_since=` | `id` (stable enrolment ID), `offering_code`, `section_code` (nullable), `person_id`, `type`, `status`, `updated_at`; deleted items returned with `status = deleted` in incremental mode |

## 8. Events, notifications and audit

| Domain event | Notification | Audit (060) |
| --- | --- | --- |
| `SisSyncRunStarted` | none | no |
| `SisSyncRunFinished` (status, counts) | none on success | yes: one summary event per run (trigger, actor, counts) |
| `SisSyncRunFailed` | when `consecutive_failures` reaches 2: email + in-app to site_admins and registrars, once until the next success | yes |
| `SisSyncRunHeld` (removal counts, reason) | email + in-app to site_admins and registrars immediately | yes |
| `SisHeldRemovalsApplied` / `Discarded` / `Expired` | in-app to the approver and other registrars | yes, with approver |
| `SisConflictOpened` | daily digest in-app to registrars at 08:00 if new conflicts exist | no (conflicts table is the record) |
| `SisConnectionUpdated` | email to all site_admins ("SIS connection settings changed by {name}") | yes (never the key) |
| `UserImportValidated` | in-app to uploader "Your file is ready to review" | no |
| `UserImportApplied` (counts) | in-app + email to uploader | yes: summary with batch ID |
| Per-row membership changes from sync or upload | 003 events with source sis or csv (no member notifications) | per-change detail lives in `sis_sync_changes` and `user_import_rows`, not in the audit log |

WhatsApp is not used for sync alerts in v1 (number ban risk; see research).

Moodle: sync tasks write only text trace output (`progress_trace`) to the task log; there is no structured change log, no conflict list and no alert on failure beyond the generic failed-task report. Enrolment and user events fire per change (`user_enrolment_created`, `user_created`, `user_updated`).

## 9. Interface notes

- Administration > SIS sync: status card (connected, last success, next run, paused), buttons "Run full sync now", "Pause"; tabs Runs, Conflicts, Held removals, Settings. Phone: cards; settings form single column.
- Run detail: counts table per entity and action, chunk errors, change log with filters (entity, action, search by external ID); held runs show removals grouped by course with "Apply" and "Discard" (confirmation states the number).
- Course page for teachers: small line "Synced from SIS 12 minutes ago" with "Sync now" (P2) and lock icons on SIS-managed members and groups.
- User profile for SIS users: SIS-owned fields read-only with "From the student system".
- Upload wizard (Administration > Users > Upload): 1 Choose file and options; 2 Column mapping (auto, editable, shows aliases); 3 Validation progress; 4 Preview (totals, error rows first, download report); 5 Apply progress; 6 Result with download. A sample XLSX template is downloadable in each locale with headers in English (header names are not translated, so files work across locales).
- Classic vs Modern: same pages; Modern adds command palette entries "Run SIS sync", "Upload users".
- RTL: preview tables keep identifiers LTR in `<bdi>`; Arabic-script names render right-to-left; numbers Western.

## 10. Performance and Octane notes

- Full sync for 13,000 people and 60,000 memberships must finish within 20 minutes on the pilot server; people are upserted in chunks of 500 with one `SELECT ... WHERE sis_person_id IN (...)` and one `INSERT ... ON CONFLICT (sis_person_id) WHERE sis_person_id IS NOT NULL DO UPDATE ... WHERE (changed columns) IS DISTINCT FROM (excluded)` per chunk; memberships per course in 3 queries (load current sources, upsert members, upsert/delete sources).
- No per-row queries: org unit codes and course codes are loaded once into an in-memory map per job (job-local variable, not static).
- Change detection by comparing a hash of SIS-owned fields stored as `users.sis_hash` (text NULL, requested from 001) so unchanged people cost no write.
- Queues: `sis-sync` with 1 worker by default (runs are serialised by the Redis lock; chunks run in order); `imports` for uploads; `sis` stays for 041 grade pushes; none shares workers with the `exam` queue. During an exam window (033 flag) the scheduler postpones full sync start by up to 2 hours.
- Upload validation streams the file (PhpSpreadsheet read filter / chunked CSV reader), memory under 256 MB for 20,000 rows; row results written in batches of 1,000.
- Octane: connectors are resolved per job, HTTP client created per run; no static caches; Redis lock for single run.

## 11. Edge cases

- SIS unreachable during the full run: status failed, no changes; incremental runs keep trying on schedule.
- SIS returns a partial page then errors: the run fails before step 8, so no removals are computed from incomplete data (removals require a complete fetch of that entity; a flag `complete` per entity is set only after the last page).
- Student changes department in SIS: `home_org_unit_id` updated; course memberships unaffected (they follow memberships feed).
- SIS reuses a membership ID for a different course: treated as a new source for the new course and a removal for the old one.
- Same person appears twice in the SIS with different person IDs: two Kani users; Kani cannot detect it (names are not matched); a "possible duplicates" report is later.
- Teacher manually added a student who later appears in the SIS: member gets a `sis` source too; when the SIS drops them, the manual source keeps them active.
- Course archived in Kani while SIS still lists memberships: sync skips archived courses (no changes) and logs it in counts as `skipped_archived`.
- Upload row has `course1` and `group1` but the user lacks permission to add to that course: row error "Not allowed to enrol into CS101".
- XLSX with formulas: computed values are read; cells with errors (`#REF!`) are row errors.
- Excel turned a long student number into scientific notation ("2.0261E+07"): row error "Student number looks like a number format; format the column as text".
- Phone "0750 123 4567": normalised to +9647501234567.
- Two registrars apply the same batch at once: the batch status moves `validated` -> `applying` with a conditional update; the second gets "Already being applied".

## 12. Out of scope for v1

- Grade write-back to the SIS: spec 041.
- Creating org units from the SIS (they are set up once by hand or by seed file).
- Student sets (department + stage + shift) synced from the SIS and auto-enrolled into courses (`student_sets` in research): later.
- LDAP, external database, IMS Enterprise, flat-file drop folder connectors: never as generic plugins (research verdict).
- Upload of courses from CSV (Moodle `tool_uploadcourse`): belongs to 010 (courses and sections).
- Deleting users or removing memberships by upload; renaming usernames by upload.
- User picture upload by ZIP.
- Sync of staff roles from SIS is P3 and off by default (FR-024).
- Real-time push (webhooks) from the SIS: later; polling is enough for v1.

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `user.idnumber` (after de-duplication) | `users.student_number` (001 import rules); users with `auth = 'db'` or `ldap` become `managed_by` = sis only when the SIS later matches them (adoption, FR-008) |
| other Moodle users | `managed_by` = moodle_import (001); adopted by the first SIS sync that matches their `sis_person_id` (FR-008) |
| `enrol` instances `database` and their `user_enrolments` | membership sources `sis` with `source_ref` = 'moodle-import'; the first real sync replaces them with SIS enrolment IDs by matching (course, user) |
| `course.idnumber` (the `localcoursefield` default) | `courses.sis_code` |
| `groups.idnumber` | `course_groups.sis_code` |
| enrol_database settings (`remoteenroltable`, field names, `unenrolaction`) | not imported; reported so the admin knows what Moodle did (in particular if `unenrolaction` was 0 = unenrol, grades of past students may already be gone) |
| `tool_uploaduser` CSV files | accepted directly by FR-043 aliases (`username`, `firstname`, `lastname`, `email`, `idnumber`, `course1`, `role1`, `group1`, `enrolstatus1`, `enroltimestart1`, `suspended`) |

## 14. Open questions

1. What API does the BadinanSoft SIS expose today (REST, versions, `updated_since`, stable enrolment IDs, deleted-record feed)? The contract in section 7 is a proposal (guess).
2. Does the SIS store lab sections and assistants per section? Groups and TA scoping (004) depend on it.
3. Person status values and their meaning (5.3 is a guess), especially postponed (تأجيل) and graduated students' access.
4. Should missing people be suspended (`missing_user_action`) at the pilot? Guess: keep, because students sit resits after leaving the active list.
5. Removal limits (5 percent and 50) are guesses; registrars at Zakho should confirm what a normal day looks like (add/drop week has many changes).
6. Are temporary passwords on printed slips acceptable to the university's IT security, or must every student use a set-password link or SSO? Guess: allow both, default activation link.
7. Do universities without SIS also need teachers (not only registrars) to upload membership files for their own course? Guess: teachers use "Paste list" (003 US-2) instead.
