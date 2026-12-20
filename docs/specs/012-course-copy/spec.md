# Course copy from a previous term, and course reset

Spec ID: 012 | Status: Draft | Version scope: v1 | Depends on: 010 (courses and sections), 011 (content items and files), 013 (completion and access rules), 003 (enrolment), 004 (groups), 005 (SIS sync), 020/021 (assignments), 030 (question bank), 032 (quiz setup), 040 (gradebook), 050 (notifications), 051 (discussions), 060 (audit log)

## 1. Summary

Every term each lecturer teaches the same subject again in a new course that SIS sync (or a manager) has created empty. Course copy lets the lecturer fill that new course from last term's course in one step: sections, content items, files (without duplicating bytes), assignment and quiz settings, question bank entries used by those quizzes, and gradebook structure, with every date shifted to the new term. No student data is copied. The copy runs as a queued job with progress and a report. A second, rarer path is course reset (P2): empty a course of student data and shift its dates so the same course can be reused.

## 2. Users and roles

| Role | What they do |
| --- | --- |
| teacher | Copies content from any course they teach (or taught) into a course they teach that is empty; reviews the report and shifted dates |
| org_manager | Copies between any courses in scope; creates a new course as a copy of an existing one |
| site_admin, registrar | Same as org_manager across the site; registrar may run copies in bulk for a term (P2) |
| assistant, student, viewer | No access |

## 3. User stories

### US-1 Copy last term's content into my new empty course (P1)
As a teacher, I want to pull everything from last term's "Data Structures" into this term's empty course so that I do not rebuild it by hand.

Acceptance scenarios:
1. Given I teach `CS201-S2-2027` (empty: 4 empty sections, no items) and I taught `CS201-S2-2026` (12 sections, 40 items), when I open "Copy from another course" in `CS201-S2-2027`, then I see my past courses newest first, each with term, item count and last-modified date.
2. When I choose `CS201-S2-2026` and keep the default options, then a summary shows "12 sections, 40 items, 63 files (1.2 GB, no extra storage used), 3 assignments, 2 quizzes (85 questions), gradebook: 4 categories. Dates will move forward 364 days (from 2026-02-15 to 2027-02-14)."
3. When I confirm, then a job is queued, the course shows a banner "Copying content from CS201-S2-2026... 35%", and editing is blocked until it finishes.
4. When the job finishes, then the target course has the 12 sections and 40 items in the same order, all with `copied_from_item_id` set, no student submissions, attempts, grades, completions or posts, and I get an in-app notification "Copy finished: 40 items copied, 2 need attention" linking to the report.
5. Given the 4 empty default sections, then they are replaced by the source's 12 sections (empty sections are not kept as extras).

### US-2 Dates move to the new term (P1)
As a teacher, I want deadlines and release dates moved to the new term so that I only fine-tune them.

Acceptance scenarios:
1. Given source starts 2026-02-15 and target starts 2027-02-14, then offset = 364 days; assignment "HW 1" due 2026-03-01 23:59 becomes due 2027-02-28 23:59 (same weekday, same local time).
2. Given a Page available from 2026-03-08 08:00, then it becomes available from 2027-03-07 08:00.
3. Given I choose "Keep dates unchanged", then every date is copied as-is and every item with a date before the target start is listed under "Dates in the past".
4. Given I choose "Remove all dates", then due dates, cut-off dates, availability dates and quiz open/close times are cleared and the report lists the affected items.
5. Given a shifted date falls on a Friday (weekend), then the report lists it under "Falls on a weekend" with a link to edit; the date is not changed automatically.
6. Given a shifted date falls after the target course end date, then it is listed under "After course end".

### US-3 Choose what to copy (P1)
As a teacher, I want to leave out some sections or items so that old material does not come over.

Acceptance scenarios:
1. Given the selection tree (sections with their items, all ticked), when I untick section 12 and item "Old exam 2025", then neither is copied and the counts update.
2. Given I untick a quiz, then its question bank entries are not copied unless another copied quiz uses them.
3. Given items in the source recycle bin, then they are not shown and not copied.

### US-4 Create a new course as a copy (P1)
As an org_manager, I want to create next term's course directly as a copy so that SIS-less departments can roll over quickly.

Acceptance scenarios:
1. Given I open `CS201-S2-2026` and choose "Copy course", when I enter code `CS201-S2-2027`, title "Data Structures", term "2026-2027 Semester 2" and visibility hidden, then a new course is created with those values, `copied_from_id` = the source id, and the copy job fills it.
2. Given I tick "Keep teachers" (default on), then the source's teachers and assistants become members of the new course with source `manual`; students are never copied.
3. Given code `CS201-S2-2027` already exists, then I get "This course code is already used" and nothing is created.
4. Given the job fails, then the newly created course is deleted (hard delete, never visible) and I am told why.

### US-5 Copy report and review (P1)
As a teacher, I want a clear report of what was copied and what needs attention so that I can trust the result.

Acceptance scenarios:
1. Given the copy finished, when I open the report, then I see counts per type, and lists: "Group restrictions removed" (groups are not copied), "Dates in the past", "Falls on a weekend", "After course end", "Not copied" (unsupported types, with reasons).
2. Given a Page restricted to group "Lab A" in the source, then in the target the Page has no group restriction, is hidden (`is_visible = false`) so it does not leak to all students, and is listed under "Group restrictions removed".
3. Given the report, then it stays available from the course settings page for 90 days.

### US-6 Copy into a course that already has content (P2)
As a teacher, I want to import selected sections into a course that already has some content so that I can reuse one unit from another course.

Acceptance scenarios:
1. Given the target has 3 sections with items, when I import 2 sections from another course, then they are appended after the existing sections; nothing existing is changed.
2. Given I choose "Append items into existing sections by position", then source section k's items are appended to target section k (sections created if missing).
3. Given the date offset defaults to 0 for this mode, then dates are unchanged unless I set a start date pair.

### US-7 Course reset for reuse (P2)
As an org_manager, I want to empty a non-SIS training course of last cohort's data so that the same course runs again.

Acceptance scenarios:
1. Given course `TRAIN-EXCEL` (no SIS code) with 30 students, submissions and grades, when I run reset with defaults and new start date 2027-04-01, then: student memberships from manual, self and CSV sources are removed; submissions, attempts, grades, completions, discussion posts, group memberships are deleted; groups are kept; all dates shift by the start-date difference; teachers stay.
2. Given I must type the course code `TRAIN-EXCEL` to confirm, then the Reset button is disabled until it matches exactly.
3. Given the course has `sis_code` set, then reset is not offered and the API returns 422 "Reset is not available for SIS courses. Use a new course and copy."
4. Given grades in the course are finalised (spec 041), then reset is refused.

## 4. Functional requirements

### 4.1 Entry points and preconditions

- **FR-001** "Copy from another course" (into the current course) MUST be available to teachers of the target course and to org_manager/site_admin in scope. The source list MUST include only courses where the user is (or was) a teacher, or courses in the user's org scope, excluding soft-deleted courses.
  - Moodle: Import (`public/backup/import.php`) requires `moodle/restore:restoretargetimport` on the target and `moodle/backup:backuptargetimport` on the source; both are granted to editing teachers by default. "Copy course" (`public/backup/copy.php`) needs `moodle/backup:backupcourse`, `moodle/restore:restorecourse` and `moodle/course:create` (`core_course\management\helper::get_course_copy_capabilities()`), so teachers usually cannot use it. Kani follows the import model for teachers because SIS creates the empty target.
- **FR-002** In "into current course" mode (P1) the target MUST be empty: no non-deleted content items, and every section has no title and no summary. Otherwise only the P2 import mode (US-6) is offered.
- **FR-003** "Copy course" (create new course as copy) MUST be available to site_admin, registrar and org_manager in scope, and MUST validate the new course like spec 010 FR-001 to FR-006 before queuing.
  - Moodle: `copy_form` validates shortname and idnumber uniqueness and dates with `course_validate_dates()`; `copy_helper::create_copy()` creates a placeholder course (fullname "Course copying in progress", shortname "copying") before the job.
- **FR-004** A course MUST NOT have more than one running copy job as target; a second request MUST return 409 "A copy into this course is already running".
- **FR-005** While a copy targets a course, every structural write in specs 010 and 011 on that course MUST be refused with 423 and the banner text; reads remain allowed.
  - Moodle: string `pendingasyncedit` "There is a pending backup or copy requested for this course. Please do not edit the course until this is complete." (advisory only). Kani enforces it.
- **FR-006** The source MUST NOT be modified by a copy. The source is read inside a `REPEATABLE READ` snapshot so concurrent edits in the source do not produce a half-old, half-new copy.

### 4.2 What is copied

- **FR-007** The copy MUST include, for each selected non-deleted section and item:

| Element | Copied | Notes |
| --- | --- | --- |
| Sections | title, summary (with embedded files), visibility, availability dates (shifted), `hide_when_restricted` | position order kept |
| Content items | all shared fields of spec 011 FR-002 except ids; `copied_from_item_id` set | |
| Detail rows | Page body, File/Folder options, Link URL, Video, Text body | |
| Files | new `files` rows pointing to the same `file_blobs` | zero bytes copied (FR-012) |
| Completion settings | mode and conditions (spec 013) | |
| Availability | dates shifted; completion prerequisites (P2, spec 013) remapped to copied items | |
| Assignments | settings (spec 020): instructions, attachments, submission types, word limit, due/cut-off/grading-due dates (shifted), max grade, late penalty rules, grading method | via the assignment `copyInto` handler |
| Quizzes | settings (spec 032): timing (open/close shifted, time limit), attempts, grading method, navigation, review options, password (copied), IP ranges; slots and question references | via the quiz `copyInto` handler |
| Question bank | questions used by copied quizzes, latest version only, with their category path | FR-016 |
| Gradebook structure | categories, weights, aggregation, grade items for copied activities, manual grade items (without grades), letter boundaries | via the gradebook `copyStructure` handler (spec 040) |
| Course settings (into-current mode) | layout, week-dates flag, hidden-sections mode, completion flag; NOT title, code, SIS code, unit, term, dates, visibility | target keeps its identity |
| Course summary and image | copied only if the target has none | |
| Highlighted section | not copied | |

  - Moodle: `MODE_COPY` and `MODE_IMPORT` run the full backup/restore pipeline (`backup_controller`, `restore_controller`); import defaults come from `backup_import_*` settings in `backup_controller_dbops::apply_config_defaults()` (activities, blocks, filters, badges, calendar events, permissions, groups, competencies, custom fields, content bank).

- **FR-008** The copy MUST NOT include: student or assistant memberships (except FR-020), submissions, feedback, attempts, grades and grade history, overrides and extensions, completions and views, discussion posts and announcement posts, groups and group memberships (Q1), deadlines' per-user state, access logs, audit history, recycle-bin items, SIS codes of items (`content_items.sis_code` copied only if the target course has no clash), notifications, the source's `structure_version`.
  - Moodle: copy without "user data" sets the backup `users` setting to 0 (`asynchronous_copy_task::execute()`), so no user data; groups ARE copied by default in Moodle (import setting `backup_import_groups`). Kani differs on groups: next term's groups come from SIS or are made fresh; copying last term's group names creates empty, misleading groups.

- **FR-009** Items whose type the target does not support (none in v1, but future types or disabled types) MUST be skipped and listed in the report with the reason.
- **FR-010** Group restrictions on items and sections MUST be removed in the copy; each affected item or section MUST be set hidden (`is_visible = false`) and listed in the report under "Group restrictions removed".
  - Kani choice: without the group the content would otherwise become visible to all students.
- **FR-011** Discussion forums (spec 051) MUST be copied as empty forums with their settings; the course Announcements forum MUST NOT be duplicated (the target already has one).

### 4.3 Files

- **FR-012** Copying a file MUST insert a new `files` row with the same `blob_id`, name, folder path, purpose and position, owned by the new item/section/course. No bytes are read or written on storage.
  - Moodle: restore writes files from the backup archive into `files` (deduplicated by `contenthash`, so no new bytes on disk), but the pipeline still zips and unzips the whole course into a temporary backup file (`asynchronous_copy_task`: `extract_to_pathname`). Kani differs: same-database copy needs no archive.
- **FR-013** Embedded file references (`data-file-id`) in every copied HTML field MUST be rewritten to the new file ids using an id map built during the copy.
  - Moodle: `restore_decode_processor` rewrites `@@PLUGINFILE@@` and links to course modules (`$@PAGEVIEWBYID*123@$`) through decode rules.
- **FR-014** Links inside HTML that point to other items of the source course (`/items/{id}`, `/courses/{id}`) MUST be rewritten to the copied items and the target course; links to items not copied MUST be left unchanged and listed in the report.
  - Moodle: `restore_decode_rule` per module (e.g. `PAGEVIEWBYID`) rewrites internal links.
- **FR-015** Blobs with `scan_status = 'infected'` MUST NOT be copied; the item is copied with the file missing and listed in the report.

### 4.4 Question bank

- **FR-016** For each copied quiz, the questions it references MUST be copied into the target course's question bank (category path preserved under a top category named after the source course code), latest version only, with new ids; quiz slots in the copy MUST reference the copies. A question used by several copied quizzes MUST be copied once.
  - Moodle: quiz backup includes `question_references` and the question bank of the context; restore matches existing identical questions by stamp/version (`restore_questions_parser_processor`). Kani v1 keeps it simple: always copy into the target bank (exact data model in spec 030).
- **FR-017** Random-question slots (if supported by specs 030 and 032) MUST copy the whole source category they draw from.

### 4.5 Date shifting

- **FR-018** The date mode MUST be one of `shift` (default), `keep`, `clear`. For `shift`, `offset_days = local_date(target.starts_at) − local_date(source.starts_at)` in the university time zone; the teacher MAY override the offset by choosing a different "old start" and "new start" date pair. Each shifted timestamp MUST be converted to university local time, moved by `offset_days` calendar days, and converted back (local wall-clock time preserved).
  - Moodle: `restore_step::apply_date_offset()` adds `course_startdate(new) − original_course_startdate` in seconds to each date; reset uses `timeshift = reset_start_date − reset_start_date_old` (`reset_course_userdata()`). Kani differs: whole calendar days, so a 23:59 deadline stays 23:59 and weekdays are preserved when the offset is a multiple of 7; second-based offsets move times by the difference in course start hours.
- **FR-019** Every date column in copied rows MUST be registered as shiftable by its owning spec (`DateShiftRegistry`): sections and items `available_from/until`; assignment due, cut-off, grading due, allow-submissions-from; quiz open, close; discussion due dates; completion expected (later). Columns not registered MUST be copied unchanged; a test MUST fail if a new `timestamptz` column on a copied table is neither registered as shiftable nor declared "not a schedule date".
  - Moodle: each restore step calls `apply_date_offset()` on chosen fields; mistakes show up as unshifted dates (each module's restore step must remember).
- **FR-020** "Keep teachers" (new-course mode only, default on) MUST add the source's active teachers and assistants to the new course with source `manual` and the same course role. Students MUST never be copied.
  - Moodle: "Keep roles" (`keptroles`) enrols users of chosen roles via the manual enrolment plugin after restore (`asynchronous_copy_task`); copying students' user data is possible with `userdata = 1`. Kani differs: no user data option at all.
- **FR-021** After the copy the system MUST compute review lists: dates before target start ("Dates in the past"), dates after target end ("After course end"), dates on a weekend day (site setting `general.weekend_days`, default Friday and Saturday; to be added to spec 061), and items hidden because of removed group restrictions.

### 4.6 Job, progress, failure

- **FR-022** The copy MUST run as a queued job on the `default` queue (never the exam queue) with a database record (`course_copy_jobs`) holding status, options, progress (0 to 100), counts, report, error, timestamps, requester.
  - Moodle: `copy_helper::create_copy()` stores backup and restore controllers in `backup_controllers` and queues `\core\task\asynchronous_copy_task`; progress is written to `backup_controllers.progress` through `\core\progress\db_updater`.
- **FR-023** The data writes of a copy MUST run in one database transaction (sections, items, detail rows, files rows, questions, gradebook structure). If any step fails, the transaction MUST roll back; in new-course mode the new course MUST then be hard-deleted.
  - Moodle: on failure `asynchronous_copy_task` calls `delete_course($restorerecord->itemid)` to remove the partially created course.
- **FR-024** A copy job MUST time out after 10 minutes; at most 2 copy jobs MAY run concurrently per university (queue concurrency setting) so a term rollover does not starve other jobs.
- **FR-025** Progress MUST be updated at least after each section (as a fraction of selected items processed) and published to the target course page via polling every 3 seconds (or broadcast if enabled).
- **FR-026** When the job ends, the requester MUST get an in-app notification (and email) with the result and a link to the report.
  - Moodle: `async_helper('copy', ...)->send_message()` when `backup/backup_async_message_users` is on.
- **FR-027** Jobs stuck in `queued` or `running` for more than 30 minutes MUST be marked `failed` by a cleanup job and their target unlocked.
  - Moodle: `copy_helper::cleanup_orphaned_copy_controllers()` marks orphaned controllers failed after one minute without a restore controller.

### 4.7 Course reset (P2)

- **FR-028** Reset MUST be available only for courses with `sis_code IS NULL`, to org_manager in scope and site_admin, and only when the course's grades are not finalised (spec 041).
  - Moodle: `moodle/course:reset` is granted to editing teachers and managers; any course. Kani differs: SIS courses are one-term records; resetting them would destroy the official grade history.
- **FR-029** Reset options (defaults in brackets): new start date [unchanged]; new end date [shifted with start]; remove student memberships from manual, self and CSV sources [on]; delete submissions, feedback, attempts, overrides [on]; delete grades (keep gradebook structure) [on]; delete completion data [on]; delete discussion posts [on]; delete groups [off]; remove group memberships [on]; delete course-level calendar items [on].
  - Moodle: `reset_form.php` defaults `reset_events`, `reset_roles_local`, `reset_gradebook_grades`, `reset_notes` on and `unenrol_users` = student roles; each module adds its own defaults via `*_reset_course_form_defaults()`.
- **FR-030** When the start date changes, reset MUST shift every registered schedule date (FR-019) by `offset_days`, and the end date by the same offset unless a new end date is given; validation MUST apply spec 010 FR-003 to the resulting dates.
  - Moodle: `reset_course_userdata()` sets `startdate`, shifts course events, `availability_date\condition::update_all_dates()`, `completionexpected`; `reset_form::validation()` computes the resulting end date and validates with `course_validate_dates()`.
- **FR-031** Reset MUST require typing the course code exactly, MUST run as a queued job in one transaction, MUST write an audit event with the options and the counts deleted, and MUST be irreversible (no recycle bin) after a final confirmation.
  - Moodle: `course/reset.php` can queue `\core_course\task\reset_course` (ad hoc) or run inline with a `reset_timeout`; events `course_reset_started` and `course_reset_ended`.
- **FR-032** SIS-sourced memberships MUST NOT be removed by reset (not applicable because reset is refused for SIS courses, but enforced in the Action as a guard).

## 5. Business rules and calculations

### 5.1 Date offset

```
offset_days = date_local(target.starts_at) − date_local(source.starts_at)      // integer days
shifted(ts) = to_utc( date_local(ts) + offset_days days, time_local(ts) )
```

Example (Asia/Baghdad, UTC+3, no DST):
- source start 2026-02-15, target start 2027-02-14 → offset_days = 364 (52 weeks, weekdays preserved)
- due 2026-03-01 23:59 local (2026-03-01 20:59 UTC) → 2027-02-28 23:59 local (2027-02-28 20:59 UTC)

If the teacher sets old start 2026-02-15 and new start 2027-02-20 (offset 370, not a multiple of 7), the report warns "Weekdays will change (offset is not a whole number of weeks)".

### 5.2 Job state machine

```mermaid
stateDiagram-v2
    [*] --> queued: request accepted (target locked)
    queued --> running: worker picks up
    running --> succeeded: commit ok (target unlocked, notify)
    running --> failed: exception or timeout (rollback; new course deleted; unlocked; notify)
    queued --> failed: stuck > 30 min (cleanup job)
    running --> failed: stuck > 30 min (cleanup job)
    queued --> cancelled: requester cancels before start (unlocked)
    succeeded --> [*]
    failed --> [*]
    cancelled --> [*]
```

### 5.3 Copy pipeline order (inside one transaction)

1. Lock target course row; verify emptiness (into-current mode) or create course (new mode).
2. Delete the target's empty default sections except General (into-current mode).
3. Copy sections in position order (General merged into General).
4. Copy content items per section in position order with detail rows; build `item_map[source_id] = target_id`.
5. Copy files rows; build `file_map`.
6. Copy question bank entries used by copied quizzes; build `question_map`; copy quiz slots.
7. Copy gradebook structure; map grade items to copied activities.
8. Rewrite HTML (`data-file-id`, internal links) using the maps.
9. Remap prerequisites (spec 013, P2) via `item_map`; drop those pointing to uncopied items (report).
10. Apply date mode to all registered columns.
11. Remove group restrictions, hide affected items (FR-010).
12. Bump `structure_version`; compute report; commit.

### 5.4 Limits

| Limit | Value |
| --- | --- |
| Max items per copy | 2,000 (above: refuse with "Copy in parts using selection") |
| Job timeout | 10 minutes |
| Concurrent copy jobs per university | 2 |
| Stuck job threshold | 30 minutes |
| Report retention | 90 days |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Copy into a course (empty target) | teacher of target (source must be a course they teach or taught), org_manager, site_admin, registrar | course / org unit / site |
| Import into non-empty course (P2) | same | course / org unit / site |
| Copy course (create new) | org_manager, site_admin, registrar | org unit (both source and target unit) / site |
| Keep teachers in new course | same as copy course | org unit / site |
| View copy report | requester, teachers of target, org_manager, site_admin | course / org unit / site |
| Cancel queued copy | requester, site_admin | own / site |
| Reset course (P2) | org_manager, site_admin | org unit / site; non-SIS courses only |

## 7. Data model

### 7.1 `course_copy_jobs`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| source_course_id | bigint NULL FK courses(id) ON DELETE SET NULL | kept for history if the source is purged |
| target_course_id | bigint NULL FK courses(id) ON DELETE CASCADE | NULL until created in new-course mode |
| mode | text NOT NULL | CHECK IN ('into_empty','new_course','import_append') |
| status | text NOT NULL DEFAULT 'queued' | CHECK IN ('queued','running','succeeded','failed','cancelled') |
| options | jsonb NOT NULL | selection (section and item ids), date mode, offset_days, keep_teachers, new course fields; justified: request snapshot, not queried by field |
| progress | smallint NOT NULL DEFAULT 0 | CHECK (progress BETWEEN 0 AND 100) |
| counts | jsonb NULL | per type copied counts |
| report | jsonb NULL | review lists (ids, titles, reasons) |
| error | text NULL | |
| requested_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| queued_at | timestamptz NOT NULL | |
| started_at, finished_at | timestamptz NULL | |

Indexes: partial unique (target_course_id) WHERE status IN ('queued','running') (FR-004); (requested_by, queued_at DESC); (status, queued_at) for the cleanup job.

Retention: a daily job nulls `report` and `options` older than 90 days (keeps the row for audit).

### 7.2 `course_reset_runs` (P2)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL FK courses(id) ON DELETE CASCADE | |
| status | text NOT NULL | CHECK IN ('queued','running','succeeded','failed') |
| options | jsonb NOT NULL | chosen options |
| offset_days | integer NOT NULL DEFAULT 0 | |
| deleted_counts | jsonb NULL | per data type |
| requested_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| queued_at, started_at, finished_at | timestamptz | |

### 7.3 Columns used on other tables

- `courses.copied_from_id` (spec 010) set in new-course mode, and in into-empty mode when the target had none.
- `content_items.copied_from_item_id` (spec 011) on every copied item.
- Question copies record `copied_from_question_id` (spec 030).

### 7.4 Code structure

- Actions: `RequestCourseCopy`, `RunCourseCopy` (job handler), `CopySections`, `CopyContentItems`, `RewriteCopiedHtml`, `ShiftCopiedDates`, `BuildCopyReport`, `ResetCourse`.
- Interfaces implemented by other specs: `ContentTypeHandler::copyInto(source, targetSection, CopyContext)` (spec 011 and activity specs), `GradebookStructureCopier` (spec 040), `QuestionBankCopier` (spec 030), `DateShiftRegistry::register(table, columns)`.
- DTOs: `CopyOptionsData`, `CopyContext` (maps, offset, report collector), `CopyReportData`.

## 8. Events, notifications and audit

| Domain event | When | Notification | Audit |
| --- | --- | --- | --- |
| `CourseCopyRequested` | request accepted | none | `course.copy_requested` (source, target, options) |
| `CourseCopySucceeded` | commit | in-app + email to requester: "Copy finished: {n} items copied, {m} need attention" | `course.copied` (counts) |
| `CourseCopyFailed` | rollback | in-app + email to requester with reason | `course.copy_failed` (error) |
| `CourseCreated` | new-course mode | none | via spec 010 |
| `CourseResetCompleted` (P2) | reset commit | in-app to teachers of the course | `course.reset` (options, deleted counts) |

Copied items do NOT trigger "new content" notifications to students (spec 011 FR-062); the target is usually hidden and has no students yet.

## 9. Interface notes

- Entry: empty target course shows a prominent card "Start from a previous term" (Classic: in main column; Modern: hero card) and the course menu has "Copy from another course".
- Step 1 Source: list of the user's courses grouped by term (newest first), search by code/title.
- Step 2 Select: collapsible tree of sections and items with checkboxes, all ticked; counts and file size summary ("no extra storage used").
- Step 3 Dates: three radio options (shift, keep, clear) with the computed offset sentence and an "Advanced: choose old and new start dates" pair of date pickers; preview table of the first 5 dated items old → new.
- Step 4 Confirm: summary, "Start copy".
- During copy: banner with progress bar on the target course; editing controls disabled with tooltip.
- Report: tabs or sections "Summary", "Needs attention", "Not copied"; each line links to the item's edit form.
- Phone: steps as full-screen pages with a sticky bottom "Next" button.
- Dates shown with Western digits and locale month names; offset shown as "364 days (52 weeks)".
- RTL: tree indentation uses `padding-inline-start`.

## 10. Performance and Octane notes

- The copy is set-based: per section, one `INSERT ... SELECT` for items with `RETURNING id, copied_from_item_id`; one multi-row insert per detail table; one insert for files rows. Target: a 300-item, 500-file course copies in under 10 seconds of DB time.
- HTML rewrite is done in PHP on the copied rows in batches of 200, then one `UPDATE ... FROM (VALUES ...)` per table.
- No storage I/O for files (blob reuse).
- The transaction holds a lock on the target course row only; source is read in a snapshot without locks.
- The course page polls `GET /courses/{id}/copy-status` (1 indexed query, cached 2 seconds in Redis).
- Jobs run on the `default` queue with `tries = 1` (no automatic retry after a partial failure; the user retries) and `timeout = 600`.
- Octane: the job keeps maps in the `CopyContext` object passed through Actions, never in statics or singletons.

## 11. Edge cases

- Source course has items in its recycle bin: not shown, not copied.
- Source course is itself being copied into elsewhere at the same time: allowed (source is read-only in a snapshot).
- Target receives a new SIS student enrolment during the copy: allowed (membership writes are not structural); students cannot see the course if it is hidden.
- Teacher removed from the source course after it ended: they still see it as a source if they were a teacher of it (historic membership with status `completed`, spec 003); if the membership row was deleted, they need an org_manager.
- Source and target are the same course: refused (422).
- Target course soft-deleted before the job starts: job fails "Target course no longer exists".
- Source has no start date: impossible (start is required, spec 010); imported legacy courses with no start date get `keep` mode forced.
- Offset would move a date before 1970 or after 2100: date cleared and reported (defensive).
- Assignment with per-student extensions in source: extensions are user data, not copied.
- Quiz with a password: password copied (teacher can change it); listed in report as "Quiz password copied".
- Link item pointing to the source course page: rewritten to the target course.
- A question in the source bank used by an uncopied quiz only: not copied.
- Copy of 2,500 items: refused before queuing with guidance to select parts.
- Job worker crashes mid-transaction: Postgres rolls back automatically; the cleanup job marks the job failed after 30 minutes and unlocks the target.
- Two teachers of the same target click "Start copy" at the same time: partial unique index allows one; the other gets 409.

## 12. Out of scope for v1

| Item | Later |
| --- | --- |
| Copy with student data (Moodle "Keep user data") | Never for universities |
| Copying groups and groupings | Q1; later option |
| Bulk rollover of all courses of a term by the registrar | P3 / later (uses the same job) |
| Full .mbz backup and restore | Later (brief); spec 012 mapping helps |
| Copy between universities (different databases) | Later, via export/import file |
| Course reset of SIS courses | Not planned |
| Merging question bank duplicates by content hash | Later |

## 13. Moodle import mapping

| Moodle concept | Kani equivalent |
| --- | --- |
| Course copy (`backup/copy.php`, `MODE_COPY`, `asynchronous_copy_task`) | "Copy course" (new-course mode) |
| Import (`backup/import.php`, `MODE_IMPORT`, `TARGET_CURRENT_ADDING`) | "Copy from another course" (into-empty mode) and P2 import-append |
| Import `TARGET_CURRENT_DELETING` (replace current content) | Not offered; teachers delete content first (bin) then copy into the now-empty course |
| `keptroles` | "Keep teachers" (teachers and assistants only) |
| `userdata = 1` | Not supported |
| `restore_step::apply_date_offset()` (seconds) | Calendar-day offset (FR-018) |
| Reset (`course/reset.php`, `reset_course_userdata()`) | P2 reset for non-SIS courses |
| `course.originalcourseid` | `courses.copied_from_id` |
| `backup_controllers` (status 700 awaiting, 1000 finished ok, 2000 error) | `course_copy_jobs.status` |

When importing a Moodle .mbz later, the importer reuses this spec's pipeline steps 3 to 12 with a Moodle reader instead of a Kani source course.

## 14. Open questions

| # | Question | Default guess |
| --- | --- | --- |
| Q1 | Should group names be copyable as an option (for courses where lab groups are fixed names like "Lab A, Lab B" every term)? | Off in v1; add option if the pilot asks (guess) |
| Q2 | Weekend days for review warnings: Friday and Saturday for all pilots? | Yes (guess) |
| Q3 | Should a copied course's quiz passwords be cleared for exam security? | Keep, but list in report (guess; confirm with exam office) |
| Q4 | Who may reset non-SIS courses: also teachers, as in Moodle? | No, org_manager and site_admin only (guess) |
| Q5 | Should "Copy course" be offered to teachers when a department has no SIS link (teacher creates next term's course themselves)? | No in v1; managers create (ties to spec 010 Q1) |
