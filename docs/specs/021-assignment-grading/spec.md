# Assignment grading

Spec ID: 021 | Status: Draft | Version scope: v1 | Depends on: 020, 002, 004, 011 (files), 040 (gradebook), 050 (notifications), 060 (audit log)

## Summary

Teachers and permitted assistants grade assignments from one grading queue that shows who needs grading, who was late and who has not submitted, filtered by group. A grader page shows the submission (PDF, image and text preview in the browser) next to the grade box, feedback comments and feedback files, with keyboard-fast next/previous. Grades stay hidden from students until the teacher releases them (a minimal marking workflow), then flow to the gradebook with the late penalty from spec 020 and trigger one notification per student. Teachers can download all submissions as a ZIP; anonymous marking and an offline CSV/XLSX worksheet are P2.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Grades, writes feedback, uploads feedback files, releases grades, downloads submissions, uses batch actions, imports the offline worksheet (P2), reveals identities (P2) |
| assistant | Grades and writes feedback when the course switch `assistants_can_grade` is on, limited to own groups unless `assistants_see_all_groups`; cannot release grades |
| student | Sees grade, penalty breakdown, feedback comments and feedback files after release; gets a notification |
| org_manager | Read-only view of grading progress and grades in their unit |
| org_viewer | Read-only view of grading progress in their unit (no feedback text) |
| site_admin | Everything |
| viewer (course) | Read-only; student names hidden unless the course allows |

## User stories

### US-1 Grading queue with filters (P1)
As a teacher, I want one list of all students with their submission status, lateness and grade, with filters, so that I know who to grade next.

Acceptance scenarios:
1. Given 120 students, 95 submitted, 10 drafts, 15 nothing, and 30 already graded, When I open the queue with filter "Needs grading", Then I see 65 rows sorted by submitted time (oldest first), and the header shows "Submitted 95 · Needs grading 65 · Drafts 10 · Not submitted 15 · Late 12".
2. Given filter "Late", Then I see only submissions with `submitted_at` > the student's effective due date, each with "3 hours late" and any extension shown.
3. Given the course has separate groups and I pick group "Section B", Then only Section B members are listed and the counts refer to Section B.
4. Given I am an assistant with `assistants_see_all_groups` off and I belong to Section B only, Then the group selector offers only Section B.
5. Given S1 was graded at 10:00 and resubmitted at 11:00 (after revert to draft), Then S1 appears under "Needs grading" with the label "Graded, resubmitted".
6. Given I type "Hawre" in search, Then rows match on name, student number or email (case and diacritics insensitive; Arabic letter variants ي/ی and ك/ک normalised).

### US-2 Grade one submission with feedback (P1)
As a teacher, I want to open a submission, enter a grade, write feedback and attach a marked file, so that the student gets useful feedback.

Acceptance scenarios:
1. Given assignment max 20 and S2 submitted on time, When I enter 17.5, feedback "Good structure; cite sources." and attach `S2-marked.pdf`, and press Save, Then the grade row stores points 17.50, final 17.50, feedback HTML and one feedback file, `graded_by` = me.
2. Given I enter 21, Then it is refused: "Grade must be between 0 and 20".
3. Given I enter "17,5" in an Arabic-locale keyboard or "١٧٫٥", Then it is normalised to 17.50 and shown back as 17.50 (Western digits).
4. Given I clear the grade box and keep feedback, Then the grade is "Not graded" and feedback is saved (feedback without a grade is allowed).
5. Given another grader saved S2 after I opened the page, When I press Save, Then I get "This grade was changed by Dr Lana at 10:42. Review before saving." with both values shown, and nothing is overwritten.
6. Given S2 submitted 26 hours late with penalties on (≤ 1 day 10%, ≤ 3 days 30%), When I enter 16, Then the panel shows "16.00 − 6.00 late penalty (26 hours late, 30%) = 10.00", before I save.

### US-3 Preview the submission in the browser (P1)
As a teacher, I want to read PDFs, images and online text without downloading, so that grading on a laptop or tablet is fast.

Acceptance scenarios:
1. Given S3 uploaded `report.pdf` (40 pages), When I open the grader page, Then page 1 renders within 2 seconds on a 10 Mbit connection and I can scroll, zoom and search text.
2. Given S3 uploaded `photo.jpg`, Then it is shown fit-to-width with zoom and rotate (view only).
3. Given S3 uploaded `essay.docx`, Then I see "Preview not available for Word files in this version" with a Download button.
4. Given online text, Then it is shown with its word count; with "comment inline" (P2), I can copy it into the feedback box and annotate.

### US-4 Next and previous with keyboard (P1)
As a teacher with 200 scripts, I want to move between students without leaving the grader page, so that I grade quickly.

Acceptance scenarios:
1. Given I opened the grader from the queue filtered "Needs grading", When I press Save and next (or Ctrl/Cmd+Enter), Then the grade is saved and the next student in the same filtered order opens.
2. Given unsaved changes, When I press Next without saving, Then I am asked "Save changes to S4?" with Save / Discard / Cancel.
3. Given RTL interface, Then "Next" points left and Alt+Left moves to next; in LTR Alt+Right moves to next.

### US-5 Quick grading in the table (P1)
As a teacher of a large class, I want to type grades and short comments directly in the queue table, so that I can enter paper-marked grades fast.

Acceptance scenarios:
1. Given quick grading on, When I type grades for 40 rows and press "Save all", Then 40 grades are saved in one request; rows changed meanwhile by another grader are skipped and listed ("2 rows not saved because they were changed by someone else").
2. Given a row value "abc", Then that row shows an inline error and the others are saved.

### US-6 Release grades (P1)
As a teacher, I want grades hidden from students until I release them, so that students do not see half-marked work.

Acceptance scenarios:
1. Given release mode "Manual" (default) and I graded 60 of 95, Then students see "Submitted for grading" and no grade or feedback; the gradebook shows the grades to teachers only.
2. When I press "Release grades" and confirm "Release 60 graded submissions to students?", Then all 60 rows get `released_at` = now, students see grade and feedback, the marks become visible in the student gradebook, and each of the 60 students gets one notification.
3. Given I grade 5 more after releasing, Then those 5 are not visible until I release again; the button reads "Release 5 new grades".
4. Given I select 3 students and choose "Release selected", Then only those 3 are released.
5. Given release mode "Immediate", When I save a grade with "Notify student" ticked, Then the student sees it at once and gets one notification after a 5-minute quiet period.
6. Given I change a released grade from 14 to 15, Then the student sees 15 immediately and is notified "Your grade for Homework 1 was updated" (if "Notify student" is ticked).

### US-7 Bulk download of submissions (P1)
As a teacher, I want to download all submissions as a ZIP, so that I can mark offline or archive them.

Acceptance scenarios:
1. Given 95 submitted and 10 drafts, When I choose "Download all", Then the ZIP contains 95 folders named "Family Given_2023001234" (student number), each with the student's files and `onlinetext.html` where present; drafts are excluded unless I tick "Include drafts".
2. Given the total size is 1.8 GB, When I request the download, Then a background job builds it and I get an in-app notification with a link valid for 24 hours.
3. Given filter "Section B" is active, Then only Section B is included and the ZIP name is `MATH101-Homework-1-Section-B-2027-02-17.zip`.
4. Given I select 4 rows and choose "Download selected", Then only those 4 are included.

### US-8 Batch actions (P1)
As a teacher, I want to apply an action to many students at once, so that I save time.

Acceptance scenarios:
1. Given I select 6 rows, Then I can choose: Release selected, Grant extension (020), Lock, Unlock, Revert to draft (020), Download selected, Send message.
2. Given I choose "Lock" for 6 rows, Then all 6 are locked in one transaction and one audit entry per student is written.

### US-9 Grade goes to the gradebook (P1)
As a teacher, I want released assignment grades to appear in the course gradebook automatically, so that I never retype them.

Acceptance scenarios:
1. Given assignment "Homework 1" (max 20) in category "Coursework 40%", When I release S5's grade final 10.00, Then the gradebook shows 10.00/20 for S5 with a "late penalty −6.00" indicator, and course totals are recomputed.
2. Given the gradebook entry for S5 has a teacher override of 12 with reason "Appeal", When I change the assignment grade to 11, Then the gradebook still shows 12 (override wins), and the grader page shows "Overridden in gradebook: 12".
3. Given the course gradebook is finalised, When I try to change a grade, Then the grade box is read-only with "Gradebook finalised on 2027-06-20".
4. Given an assignment with grade type "none", Then no gradebook item exists and only feedback is released.

### US-10 Student sees grade and feedback (P1)
As a student, I want to see my grade, the penalty explanation, feedback comments and feedback files once released, so that I understand my result.

Acceptance scenarios:
1. Given my grade is released, Then the assignment page shows "Grade: 10.00 / 20", "Late penalty: −6.00 (submitted 1 day 2 hours late, 30%)", "Mark before penalty: 16.00", the feedback text, feedback files, the grader's name and the date.
2. Given my grade is not yet released, Then I see nothing about grading except "Submitted for grading".
3. Given the gradebook item is hidden by the teacher in the gradebook, Then the assignment page also hides the grade (one visibility rule).

### US-11 Anonymous marking (P2)
As an exam office, I want markers to see "Participant 482913" instead of names, so that marking is blind.

Acceptance scenarios:
1. Given anonymous marking is on, Then the queue, grader page and ZIP show "Participant 482913" (random 6-digit code per student per assignment) and hide names, emails and photos.
2. Given any submission or grade exists, Then the anonymous setting is read-only.
3. Given anonymous marking is on, Then "Release grades" is disabled until "Reveal identities" is confirmed; revealing is one-way and audited.

### US-12 Offline grading worksheet (P2)
As a teacher, I want to download a worksheet, fill grades and comments in Excel, and upload it back, so that I can grade without internet.

Acceptance scenarios:
1. Given I download `MATH101-Homework-1-grades.xlsx`, Then it has columns `kani_row_ref`, `student_number`, `name`, `status`, `submitted_at`, `late`, `grade`, `feedback`, `grade_last_modified` with a header row of stable machine keys and a second row of localised labels.
2. Given I upload it with S6 grade 0, Then S6 is graded 0 (zero is a valid grade).
3. Given S7's grade was changed in Kani after the worksheet was downloaded, Then S7's row is skipped and listed as "changed since download", unless I tick "Overwrite newer grades".
4. Given a preview step, Then I see "34 grades will change, 2 skipped (changed since download), 1 error (row 17: 25 > max 20)" before confirming.

## Functional requirements

### Grading queue

- **FR-001** The queue MUST list one row per active student member of the course (and optionally inactive members with "Show suspended and unenrolled"), joined with the latest submission, its grade, participant state and effective dates (020 FR-013), in one SQL query per page.
  Moodle: `gradingtable.php` (`assign_grading_table::__construct()` builds one big SQL with `s.latest = 1`, user flags and grades).
- **FR-002** Filters MUST include: All, Needs grading, Submitted, Late, Draft, Not submitted, Graded, Not released, Extension granted; plus group selector and text search. Filters combine with AND.
  Moodle: `ASSIGN_FILTER_*` constants in `locallib.php`; `gradingtable.php` WHERE clauses; `get_filters()`. Kani adds Late and Not released (not filters in Moodle).
- **FR-003** "Needs grading" MUST mean: latest submission status = submitted AND (no grade row OR points is null OR `submitted_at` > `graded_at`).
  Moodle: `ASSIGN_FILTER_REQUIRE_GRADING` (`s.timemodified >= g.timemodified OR g.timemodified IS NULL OR g.grade IS NULL`). Kani differs: compares `submitted_at` (020 FR-033), not `timemodified`.
- **FR-004** Each row MUST show: student (or anonymous code), group(s), status, submitted time, late duration (if late), extension or override date, locked flag, grade (final and before penalty), released flag, last graded by/at, and file count.
  Moodle: `gradingtable::col_status()` (late message `submittedlateshort`, `gradedfollowupsubmit`, `userextensiondate`, `submissionslockedshort`).
- **FR-005** The header MUST show counts for the current group: participants, submitted, needs grading, drafts, not submitted, late, graded, released, computed in one aggregate query.
  Moodle: `get_assign_grading_summary_renderable()`, `count_submissions_need_grading()`, `count_submissions_with_status()`.
- **FR-006** Page size MUST be 25, 50 (default) or 100, remembered per user; sort by name, student number, status, submitted time, grade.
  Moodle: site `assign/maxperpage` options −1 (unlimited), 10, 20, 50, 100. Kani differs: no "unlimited" to protect the server.
- **FR-007** In separate-groups mode, an assistant MUST see only members of their own groups unless `assistants_see_all_groups`; teachers see all groups.
  Moodle: `groups_get_activity_groupmode()` + `moodle/site:accessallgroups` in `can_edit_submission()`, `get_notifiable_users()`.

### Grade entry and feedback

- **FR-008** Grade input MUST accept 0 to `max_points` with up to 2 decimals; it MUST accept Eastern Arabic digits (٠–٩), Persian digits (۰–۹), `٫` and `,` as decimal separators, normalise to a `numeric(8,2)`, and display Western digits.
  Moodle: `update_grade()` refuses grades > max or < 0; `unformat_float()` handles the locale decimal separator.
- **FR-009** An empty grade MUST mean "not graded"; saving feedback without a grade MUST be allowed.
  Moodle: `ASSIGN_GRADE_NOT_SET = -1`; `apply_grade_to_user()` saves when feedback changed even with no grade. Kani differs: NULL, not −1.
- **FR-010** Saving MUST compute and store `late_by_seconds`, `penalty_percent`, `penalty_points`, `final_points` and `penalty_policy_id` per 020 FR-032 to FR-039, in the same transaction as the grade.
  Moodle: `assign_grade_item_update()` → `penalty\helper::apply_penalty_to_user()` after every `grade_update()` (lib.php).
- **FR-011** Saving MUST use optimistic locking on the grade row `version`; on conflict the grader sees both values and must choose.
  Moodle: quick grading compares `grademodified_<userid>` with `g.timemodified` (`errorrecordmodified`); the single-grade form has no such check.
- **FR-012** Feedback comments MUST be rich text (sanitised HTML, max 65,535 chars) with the same editor as submissions; they are stored on the grade row.
  Moodle: `feedback/comments/locallib.php` (`assignfeedback_comments.commenttext`).
- **FR-013** Feedback files MUST allow up to 10 files per grade, each ≤ the university maximum, any type except the blocklist.
  Moodle: `feedback/file/locallib.php::get_file_options()` (course max bytes, any type, unlimited count). Kani differs: cap of 10.
- **FR-014** (P2) "Comment inline": copy the student's online text into the feedback editor as a starting point.
  Moodle: `assignfeedback_comments` setting `commentinline`, `convert_submission_text_to_feedback()`.
- **FR-015** A grade MUST NOT be editable when the gradebook entry for that student and item is locked or the gradebook is finalised; it MUST be editable but marked "Overridden in gradebook" when an override exists (the assignment mark is kept, the override stays in force).
  Moodle: `grading_disabled()` returns true when the gradebook grade is `locked` or `overridden`. Kani differs: overridden does not block editing the assignment mark, because the gradebook keeps the raw mark separate and the override wins (gradebook spec principle "one owner per number").
- **FR-016** Grading a student with no submission MUST be allowed (offline work, paper hand-in); it creates a submission row with status `new` (020).
  Moodle: `apply_grade_to_user()` → `get_user_grade($userid, true)` → `get_user_submission($userid, true)`.
- **FR-017** Quick grading MUST save all changed rows of the current page in one request, row by row in one transaction per row, returning per-row results; rows with a stale `version` are skipped and reported.
  Moodle: `process_save_quick_grades()`; disabled when advanced grading (rubric) is active (`errorquickgradingvsadvancedgrading`).
- **FR-018** Grades MUST be stored per attempt; only the latest attempt's grade is pushed to the gradebook.
  Moodle: `update_grade()` ("Only push to gradebook if the update is for the most recent attempt"); `get_user_grades_for_gradebook()` joins on `s.latest = 1`.

### Preview

- **FR-019** The grader page MUST preview in the browser: PDF (pdf.js, lazy page rendering, text search), images (JPEG, PNG, WebP, GIF; zoom, rotate view), plain text and online text. Other types MUST offer download. No server-side document conversion in v1.
  Moodle: PDF preview comes with `feedback/editpdf` and needs Ghostscript plus a document converter. Kani differs: preview only; annotation later.
- **FR-020** Preview files MUST be served through short-lived signed URLs (5 minutes) with `Content-Disposition: inline` only for the types in FR-019 and `attachment` for everything else, and a restrictive CSP sandbox for text.

### Release (minimal marking workflow)

- **FR-021** Each assignment MUST have `grade_release_mode` = `manual` (default) or `immediate`.
  Moodle: `markingworkflow` (6 states: notmarked, inmarking, readyforreview, inreview, readyforrelease, released); students see nothing until `released` (`get_assign_feedback_status_renderable()`), and `gradebook_item_update()` pushes −1 (no grade) to the gradebook until released. Kani differs: two modes instead of six states.
- **FR-022** In manual mode, a grade (points, penalty and feedback) MUST be invisible to the student and to the student's gradebook view until `released_at` is set; teachers see it everywhere.
- **FR-023** "Release grades" MUST set `released_at` = now on every graded, unreleased latest-attempt grade in the current group filter; "Release selected" on the selected rows only. Rows with neither points nor feedback MUST be skipped.
- **FR-024** Changing a released grade MUST keep it released (no un-release in v1) and MUST write a grade event.
- **FR-025** In immediate mode, a grade MUST be released when first saved.
- **FR-026** Student visibility MUST be one rule: released AND the gradebook item is not hidden for students AND the activity is visible to the student. The gradebook item release state for an assignment-linked item MUST be driven by this feature, not edited separately.
  Moodle: two unaware release mechanisms (assignment workflow and gradebook hidden), `features/05` section 5.2; `get_assign_feedback_status_renderable()` checks `$gradebookgrade->hidden`. Kani differs: one rule.
- **FR-027** Releasing MUST be refused (with a message) while anonymous marking is on and identities are not revealed (P2).
  Moodle: `gradebook_item_update()` does not push while `blindmarking` and not revealed; `reveal_identities()` pushes all grades.

### Gradebook push

- **FR-028** The assignment MUST be the single source of the raw mark: the gradebook reads `assignment_grades.final_points` (latest attempt, released or not, with a released flag) through its read model; nothing is copied.
  Moodle: `grade_update()` copies into `grade_grades.rawgrade`, then the penalty is written again to `grade_grades.deductedmark` and `finalgrade` (`penalty_manager::apply_penalty()`).
- **FR-029** Every grade change (points, penalty recalculation, feedback, release) MUST write one `grade_events` row (gradebook spec) in the same transaction, with source `assignment` or `late_penalty`, old and new values, and the actor, and dispatch `RecomputeCourseResults` (deduplicated per course).
- **FR-030** When the assignment has grade type `none`, no gradebook item MUST be created; when changed from points to none with grades present, the teacher MUST confirm that the gradebook column will be removed (grades kept in history).
  Moodle: `assign_grade_item_update()` maps `grade == 0` to `GRADE_TYPE_TEXT` or `GRADE_TYPE_NONE`.
- **FR-031** Changing `max_points` after grades exist MUST follow the gradebook spec's rescale/keep choice; penalties are recomputed after.

### Notifications

- **FR-032** The grader page MUST have "Notify student" (default = assignment `notify_students_default`, initially on).
  Moodle: `sendstudentnotifications` per assignment and per save; `notify_grade_modified()` sets `assign_user_flags.mailed = 0`.
- **FR-033** A student MUST receive at most one "feedback available" notification per assignment per 5-minute quiet period: each save with notify ticked (immediate mode) or each release (manual mode) schedules a delayed job keyed on (assignment, student); later saves within the window reset the timer; the job re-checks visibility (FR-026) and that the student is still an active member before sending.
  Moodle: `assign::cron()` sends feedback messages in batches for grades modified in the last 24 hours where `mailed = 0`, grade item not hidden, workflow released and `cm->uservisible`; holds the message if the student cannot see the activity.
- **FR-034** Notification channels: in-app and push always; email per user preference (default on); WhatsApp only if the student opted in. The message contains assignment and course names and a link, never the grade itself on WhatsApp or push (privacy on lock screens).
  Moodle: message provider `assign_notification` (popup, email defaults); `feedbackavailablesms` contains no grade.
- **FR-035** Grader identity MAY be hidden from students per course setting (P3); default shown.
  Moodle: `hidegrader`, `feedbackavailableanon`.

### Download

- **FR-036** "Download all / selected" MUST include, per student, the latest attempt's files and `onlinetext.html`; folder name `<family name> <given name>_<student number>` (or `Participant_<code>` when anonymous); drafts excluded by default with an "Include drafts" option; respects the current group filter.
  Moodle: `classes/downloader.php` (folders per user by default, pref `assign_downloadasfolders`; prefix fullname + unique id; includes any latest submission, drafts included; group filter; `all_submissions_downloaded` event). Kani differs: drafts excluded by default.
- **FR-037** ZIPs up to 200 MB MUST stream directly; larger ones MUST be built by a queued job on the `default` queue (never the exam queue), stored for 24 hours, and announced by an in-app notification.
- **FR-038** File and folder names in the ZIP MUST be UTF-8 (ZIP flag bit 11) so Kurdish and Arabic names survive on Windows and macOS; characters `\ / : * ? " < > |` replaced with `_`.

### Batch actions

- **FR-039** Batch actions on selected rows MUST include: Release selected, Grant extension, Lock, Unlock, Revert to draft, Download selected, Send message (via the messaging/notifications spec). Each runs in one transaction and writes one audit entry per student.
  Moodle: `gradingbatchoperationsform.php`, `process_grading_batch_operation()` (lock, unlock, downloadselected, grantextension, reverttodraft, removesubmission, addattempt, setmarkingworkflowstate, setmarkingallocation, message).

### Anonymous marking (P2)

- **FR-040** When `anonymous` is on, every grading screen, ZIP and worksheet MUST show a random 6-digit `anonymous_code` per (assignment, student) instead of identity; the code MUST NOT be derived from row ids.
  Moodle: `assign_user_mapping.id` is the displayed number (`allocate_unique_ids()` shuffles users but the id leaks insert order).
- **FR-041** `anonymous` MUST become read-only once any submission or grade exists.
  Moodle: `blindmarking` frozen in `mod_form.php`; `blindmarking_help`.
- **FR-042** "Reveal identities" MUST be teacher-only, confirmed by typing the assignment title, one-way, audited, and then allow release.
  Moodle: `reveal_identities()` (cap `mod/assign:revealidentities`, editing teacher and manager), `identities_revealed` event, `revealidentitiesconfirm`.

### Offline worksheet (P2)

- **FR-043** Download MUST produce XLSX (default) or CSV (UTF-8 with BOM) with stable machine column keys in row 1 and localised labels in row 2; one row per student in the current filter.
  Kani differs: Moodle matches columns by localised header strings (`importgradeslib.php::init()` compares with `get_string('gradenoun')`, `recordid`, `lastmodifiedgrade`), so a file downloaded in Arabic fails when uploaded in English.
- **FR-044** Upload MUST show a preview (changes, skips, errors) and apply only after confirmation, in one transaction per row, writing grade events with one shared `request_id`.
- **FR-045** A row MUST be skipped when: the grade is unchanged; the grade cell is empty and feedback unchanged; the Kani grade was modified more than 60 seconds after the worksheet's `grade_last_modified` (unless "Overwrite newer grades"); the gradebook entry is locked/finalised; the grade is out of range.
  Moodle: `feedback/offline/locallib.php::process_import_grades()` (skip unchanged, empty, stale by > 60 s unless `ignoremodified`, locked, out of range).
- **FR-046** A grade of 0 MUST be imported as 0.
  Kani differs: Moodle's import treats 0 as "no change" because of `$record->grade && …` in `process_import_grades()` (and the same expression in `importgradesform.php`), so zero grades cannot be entered from the worksheet.

## Business rules and calculations

### Grading status per student (latest attempt)

```mermaid
stateDiagram-v2
    [*] --> NotGraded
    NotGraded --> GradedUnreleased : save grade or feedback (manual mode)
    NotGraded --> Released : save (immediate mode)
    GradedUnreleased --> GradedUnreleased : edit
    GradedUnreleased --> Released : Release / Release selected
    Released --> Released : edit (student notified if ticked)
    Released --> NeedsRegrade : student resubmits after revert (submitted_at > graded_at)
    GradedUnreleased --> NeedsRegrade : student resubmits after revert
    NeedsRegrade --> Released : save (stays released if it was)
    NeedsRegrade --> GradedUnreleased : save (if never released)
```

### Derived values

| Value | Rule |
| --- | --- |
| needs_grading | status = submitted AND (grade IS NULL OR points IS NULL OR submitted_at > graded_at) |
| final_points | 020: max(0, points − round(max_points × penalty_percent / 100, 2)), or points when no penalty |
| visible_to_student | released_at IS NOT NULL AND gradebook item not hidden AND activity visible to student |
| late label | 020 is_late / late_by_seconds, two largest units, rounded down |
| graded_by display | last grader's display name; anonymous to student only if `hidegrader` (P3) |

### Limits

| Item | Limit |
| --- | --- |
| Grade precision | 2 decimals, 0 ≤ points ≤ max_points |
| Feedback text | 65,535 characters |
| Feedback files | 10 per grade |
| Queue page size | 25 / 50 / 100 |
| Quick grading batch | one page (≤ 100 rows) |
| Direct ZIP | ≤ 200 MB, else queued |
| ZIP link lifetime | 24 hours |
| Notification quiet period | 5 minutes |
| Preview signed URL | 5 minutes |
| Worksheet stale tolerance | 60 seconds |

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View grading queue and submissions | teacher; assistant; org_manager, org_viewer (read-only); site_admin | course (assistant: own groups unless allowed); org unit; site |
| Enter or change grade and feedback | teacher; assistant when `assistants_can_grade` | course (assistant: own groups) |
| Quick grading | same as grade entry | same |
| Release grades | teacher, site_admin | course; site |
| Download submissions | teacher; assistant when `assistants_can_grade` | course (assistant: own groups) |
| Batch lock / unlock / revert / extend | teacher; assistant when `assistants_can_grade` | course |
| Offline worksheet (P2) | teacher; assistant when `assistants_can_grade` | course |
| Turn anonymous on, reveal identities (P2) | teacher | course |
| See identities while anonymous (P2) | site_admin only | site |
| View own released grade and feedback | student | own |

Moodle: `db/access.php` — `mod/assign:grade` (teacher, editingteacher, manager), `releasegrades` and `revealidentities` (editingteacher, manager), `viewblinddetails` (manager only), `viewgrades` (teacher, editingteacher, manager).

## Data model

Uses `assignments` (020: `grade_release_mode`, `notify_students_default`, `anonymous`, `max_points`, `late_penalty_enabled`), `assignment_submissions`, `assignment_participant_states.anonymous_code` (020).

```sql
create table assignment_grades (
  id                 bigint generated always as identity primary key,
  submission_id      bigint not null references assignment_submissions(id) on delete cascade,
  assignment_id      bigint not null references assignments(activity_id) on delete cascade,  -- denormalised for queries
  student_id         bigint not null references users(id) on delete restrict,                -- one per member for group work later
  attempt            smallint not null,
  points             numeric(8,2) check (points >= 0),           -- as typed; null = not graded
  late_by_seconds    integer check (late_by_seconds >= 0),       -- basis of the penalty applied
  penalty_percent    numeric(5,2) not null default 0 check (penalty_percent between 0 and 100),
  penalty_points     numeric(8,2) not null default 0 check (penalty_points >= 0),
  final_points       numeric(8,2) check (final_points >= 0),     -- written by the Action; null when points null
  penalty_policy_id  bigint references late_penalty_policies(id) on delete set null,
  feedback_html      text check (length(feedback_html) <= 65535),
  graded_by          bigint references users(id) on delete set null,
  graded_at          timestamptz,
  released_at        timestamptz,
  released_by        bigint references users(id) on delete set null,
  notify_pending_at  timestamptz,                                -- when the debounced notification is due
  notified_at        timestamptz,
  version            integer not null default 1,                 -- optimistic locking
  created_at         timestamptz not null default now(),
  updated_at         timestamptz not null default now(),
  unique (submission_id, student_id),
  unique (assignment_id, student_id, attempt),
  check (final_points is null or points is not null),
  check (final_points is null or final_points <= points),
  check (released_at is null or graded_at is not null)
);
create index assignment_grades_assignment on assignment_grades (assignment_id, student_id);
create index assignment_grades_unreleased on assignment_grades (assignment_id) where released_at is null and graded_at is not null;
create index assignment_grades_notify on assignment_grades (notify_pending_at) where notify_pending_at is not null;

create table grade_feedback_files (
  grade_id       bigint not null references assignment_grades(id) on delete cascade,
  attachment_id  bigint not null references attachments(id) on delete restrict,
  position       smallint not null default 0,
  primary key (grade_id, attachment_id)
);

-- Large ZIP builds (FR-037)
create table submission_download_jobs (
  id             uuid primary key,
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  requested_by   bigint not null references users(id) on delete cascade,
  group_id       bigint references course_groups(id) on delete set null,
  student_ids    bigint[],                                    -- null = all in filter
  include_drafts boolean not null default false,
  status         text not null default 'queued' check (status in ('queued','building','ready','failed','expired')),
  storage_key    text,
  size_bytes     bigint,
  expires_at     timestamptz,
  created_at     timestamptz not null default now()
);
create index submission_download_jobs_expiry on submission_download_jobs (expires_at) where status = 'ready';

-- Offline worksheet imports (P2): staging for preview
create table grade_worksheet_imports (
  id             uuid primary key,
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  uploaded_by    bigint not null references users(id) on delete cascade,
  overwrite_newer boolean not null default false,
  rows           jsonb not null,               -- parsed rows with per-row verdict; justified: short-lived staging, deleted after 24 h
  status         text not null default 'previewed' check (status in ('previewed','applied','discarded')),
  created_at     timestamptz not null default now()
);
```

Notes:
- Group work later: one `assignment_grades` row per member against the shared group submission (`unique (submission_id, student_id)`), matching the research design.
- Feedback lives on the grade row (no separate comments table): Moodle's `assignfeedback_comments` and `assign_grades` join was 1:1 apart from multi-marker rows, which are out of scope.
- Gradebook link: `grade_items.assignment_id` (gradebook spec) with a unique partial index; the gradebook's read model selects `final_points`, `penalty_points` and `released_at` from the latest-attempt grade.
- Actions: `SaveAssignmentGrade`, `QuickSaveAssignmentGrades`, `ReleaseAssignmentGrades` (all / selected), `BuildSubmissionsZip` (queued), `StreamSubmissionsZip`, `SendFeedbackAvailableNotification` (delayed job), `RevealAssignmentIdentities` (P2), `ExportGradingWorksheet`, `PreviewGradingWorksheet`, `ApplyGradingWorksheet` (P2). Query Builders: `AssignmentGradeQueryBuilder` (`latestAttempt()`, `released()`, `needsGrading()`), `GradingQueueQuery` (composes 020's `withEffectiveDates()`). DTOs: `GradeInputData`, `GradingQueueFilterData`, `GradingQueueRowData`.

## Events, notifications and audit

| Domain event | Fired by | Notification | Audit |
| --- | --- | --- | --- |
| `AssignmentGradeSaved` | SaveAssignmentGrade, QuickSave, ApplyGradingWorksheet | student (debounced, FR-033) if visible and notify ticked | `grade_events` row (`mark_set` / `feedback_set`, source `assignment`) |
| `LatePenaltyApplied` | SaveAssignmentGrade, RecalculateAssignmentPenalties (020) | none | `grade_events` (source `late_penalty`) when final changes |
| `AssignmentGradesReleased` | ReleaseAssignmentGrades | each released student (debounced) | `grade_events` `released`, one per student, shared `request_id` |
| `SubmissionsDownloaded` | Stream/BuildSubmissionsZip | requester (when queued ZIP ready) | audit_events (who, which students, size) |
| `GradingWorksheetImported` (P2) | ApplyGradingWorksheet | none | grade events with shared `request_id` |
| `AssignmentIdentitiesRevealed` (P2) | RevealAssignmentIdentities | none | audit_events |
| `GradingQueueViewed` | queue controller | none | not logged (noise); Moodle logs `grading_table_viewed` |

Notification text examples (English source; translated in 5 locales): "Feedback is available for Homework 1 in MATH101." / "Your grade for Homework 1 was updated." Channels per FR-034.

Moodle: events `submission_graded`, `feedback_viewed`, `all_submissions_downloaded`, `identities_revealed`, `workflow_state_updated`; strings `feedbackavailable*`.

## Interface notes

- **Grading queue** — Classic: dense table with sticky header, filter chips above, group selector in the sidebar, quick-grading inputs in the Grade column. Modern: on phones a card list (name, status chip, late badge, grade), filters in a bottom sheet; on desktop the same table with a command palette action "Grade next needing grading". Empty states: "Nothing to grade" with counts.
- **Grader page** — desktop: split view, preview on the start side, grade panel on the end side (mirrors in RTL); tablet: preview full width with a slide-over panel; phone: tabs Submission / Grade. Panel: student card (or anonymous code), status and late badge, effective dates, grade input with "/ 20", live penalty breakdown, feedback editor, feedback files drop zone, "Notify student" checkbox, Save, Save and next. Keyboard: Ctrl/Cmd+S save, Ctrl/Cmd+Enter save and next, Alt+Right/Left next/previous (swapped in RTL), `/` focus grade.
- **Release bar** — sticky banner when unreleased grades exist: "35 grades not released. Release all" with confirmation sheet listing counts.
- **Student result card** — grade large, penalty breakdown in smaller text, feedback below, files as chips; brick accent only for the late-penalty line (no red, no green).
- **Locales and RTL** — logical CSS; numbers always Western digits; decimal input accepts Arabic separators (FR-008); student names shown in Arabic script as stored, with Latin name as secondary where present; ZIP names UTF-8.
- **Accessibility** — all actions keyboard reachable; preview has a text layer for PDFs; status not by colour alone.

## Performance and Octane notes

- Queue page: ≤ 5 queries (rows with effective dates and grades in one SQL with `LIMIT/OFFSET` or keyset on sort column; counts in one aggregate with `FILTER (WHERE …)`; groups for selector; current user's role and group memberships; file counts via `LEFT JOIN LATERAL (select count(*) …)`). Target p95 < 300 ms for 1,000 students.
- Grader page: ≤ 7 queries; next/previous ids come from the same filtered ordering (ids list for the filter cached per user for 30 minutes in Redis, like Moodle's `useridlist` cache), recomputed on save.
- Inertia: partial reloads for the panel after save; prefetch the next student's submission metadata and first PDF page.
- Release of 3,000 grades: one UPDATE … RETURNING inside a transaction plus a batch insert of grade events; notifications enqueued in chunks of 500 on the `notifications` queue; `RecomputeCourseResults` dispatched once.
- ZIP: streamed with a ZIP stream writer reading from object storage in chunks; queued builds run on `default`; never the exam queue.
- Octane: no static caches of assignment or user; queue filter state comes from the request; Redis keys include the university prefix.

## Edge cases

- **Grade saved, then the student's extension changes**: penalty recalculated (020 FR-040); if the grade is released and final changes, the student is notified "Your grade for Homework 1 was updated".
- **Teacher reverts to draft after grading**: grade stays; once the student resubmits, the row shows "Graded, resubmitted" and counts as needs grading (FR-003).
- **Student unenrolled after grading**: grade kept and still feeds the gradebook history; hidden from the default queue.
- **Two graders on the same student**: optimistic lock (FR-011).
- **Gradebook override exists**: assignment mark editable, gradebook shows override; grader page warns (FR-015).
- **Gradebook finalised**: grading read-only; release still allowed only if nothing changes the number (release of feedback-only rows allowed). (Guess; see Open questions.)
- **Release with zero graded rows**: button disabled with "Nothing to release".
- **Grade type none**: release releases feedback only; no gradebook column.
- **max_points lowered below existing grades**: blocked unless the teacher chooses rescale (gradebook spec).
- **Corrupt PDF**: preview shows "Cannot display this file" plus Download; never blocks grading.
- **Huge PDF (500 pages, 80 MB)**: lazy page loading; only visible pages render.
- **File still being virus-scanned (020)**: preview and download wait with "Checking file…".
- **Anonymous assignment and a student emails the teacher (P2)**: identities stay hidden in Kani; nothing to do.
- **Worksheet edited in a different locale (P2)**: machine keys in row 1 make it work.
- **Worksheet with an extra student row not in the course (P2)**: row error "Unknown student".
- **Notification after the student lost access**: the delayed job re-checks and drops it (FR-033).

## Out of scope for v1

- PDF annotation (draw, highlight, stamp, sticky notes) – later spec; v1 preview only.
- Full marking workflow (in marking, in review, ready for release), marker allocation, multiple markers and agreed grade – later.
- Rubrics and marking guides – later rubrics spec (needed first for the AI essay helper; AI suggestions never change grades without teacher approval).
- Feedback ZIP upload matched by filename – later.
- Scales – later.
- Hide grader identity – P3.
- Submission comment thread – later.
- Un-release (hide again after release) – not planned; correct by editing.
- Server-side Word/PowerPoint preview conversion – later.

## Moodle import mapping

For the later .mbz import (assignment structure in 020).

| Moodle | Kani |
| --- | --- |
| `assign_grades` (`userid`, `attemptnumber`, `grade`, `grader`, `timemodified`) | `assignment_grades` (`attempt = attemptnumber + 1`; `grade = -1` → `points NULL`; `graded_by`, `graded_at`) |
| `assign_grades.penalty` (percent of awarded grade) | recompute: `penalty_points = round(grade × penalty / 100, 2)`, `penalty_percent = penalty_points / max × 100`; `final_points = max(0, grade − penalty_points)`; `penalty_policy_id NULL`, `late_by_seconds` recomputed from imported dates |
| `assignfeedback_comments.commenttext` | `feedback_html` (re-sanitised; `@@PLUGINFILE@@` URLs rewritten to imported attachments) |
| `assignfeedback_file` + `files` area `feedback_files` | `attachments` + `grade_feedback_files` |
| `assign.markingworkflow = 0` | `grade_release_mode = 'immediate'`, `released_at = graded_at` for graded rows |
| `assign.markingworkflow = 1`, `assign_user_flags.workflowstate = 'released'` | `grade_release_mode = 'manual'`, `released_at = graded_at` |
| other workflow states | `grade_release_mode = 'manual'`, `released_at NULL` |
| `assign.blindmarking`, `revealidentities` | `anonymous`; if not revealed, new random `anonymous_code` per student |
| `assign.sendstudentnotifications` | `notify_students_default` |
| `assign_mark`, `assign_allocated_marker`, `assignfeedback_editpdf_*` | not imported in v1 (reported in the import summary) |
| `grade_grades.overridden`, `locked` | gradebook spec (override rows with reason "Imported from Moodle") |

## Open questions

1. Default release mode: manual (proposed, protects half-marked work) or immediate (Moodle default without workflow)? Pilot teachers.
2. Should assistants be able to release grades for their own groups? Guess: no in v1.
3. Should push and WhatsApp messages include the grade? Guess: no (privacy), email may.
4. After the gradebook is finalised, may teachers still release feedback-only changes? Guess: yes, numbers frozen.
5. Is a 5-minute notification quiet period right, or should release notifications go at once? Guess: 5 minutes for saves, immediate for explicit Release.
6. Do pilot universities require anonymous marking for any coursework in v1 (would move US-11 to P1)? Exam office.
7. Word/PowerPoint preview: is download-only acceptable for the pilot, given many students submit .docx? Guess: yes for v1; LibreOffice conversion is the first follow-up.
8. Student number format for ZIP folder names and worksheets (SIS field) to confirm with the SIS team.
