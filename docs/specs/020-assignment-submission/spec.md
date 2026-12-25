# Assignment settings and submission

Spec ID: 020 | Status: Draft | Version scope: v1 | Depends on: 001, 002, 004 (group mode), 010, 011 (files), 040 (gradebook), 050 (notifications), 060 (audit log)

## Summary

A teacher creates an assignment with instructions, an open date, a due date and an optional cut-off date, and chooses whether students upload files, type online text, or both. Students save a draft and then press Submit (with an academic-integrity statement if required). The system records exactly when work was submitted, flags late work against each student's own deadline (after extensions and overrides, held in one table), and works out late penalties from rules inherited university > faculty/department > course > assignment, the same model as Moodle 5. Students always see their deadline, their status and a receipt.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| student | Views the assignment, saves drafts, submits, accepts the statement, removes own draft, gets a receipt and reminders |
| teacher | Creates and edits assignments, sets dates and limits, grants extensions and overrides, submits or removes work on a student's behalf, reverts to draft, locks, reopens attempts, edits course penalty rules |
| assistant | Views submissions; when the course switch `assistants_can_grade` is on, grants extensions to students in their own groups (or all groups if `assistants_see_all_groups`) |
| org_manager | Read-only view of assignments in their unit; edits late-penalty rules for their org unit (faculty or department) |
| org_viewer | Read-only view of assignments and submission status in their unit |
| registrar | No access to submissions (enrolment only) |
| site_admin | Everything; university defaults (file types, max size, statement text) and university-level penalty rules |
| viewer (course) | Read-only, sees no student identities unless allowed by the course |
| guest | No access in v1 |

## User stories

### US-1 Create an assignment with dates (P1)
As a teacher, I want to create an assignment with instructions, attached brief files, an open date, a due date and an optional cut-off date, so that students know what to do and by when.

Acceptance scenarios:
1. Given I am a teacher of course MATH101, When I create "Homework 1" with opens 2027-02-01 08:00, due 2027-02-14 23:59, cut-off 2027-02-16 23:59 (university time zone Asia/Baghdad), Then it is saved and students see "Due Sunday 14 February 2027, 23:59".
2. Given I enter due 2027-02-14 23:59 and opens 2027-02-14 23:59, When I save, Then I get the error "Due date must be after the open date" and nothing is saved.
3. Given I enter cut-off 2027-02-13 23:59 and due 2027-02-14 23:59, When I save, Then I get "Cut-off date cannot be before the due date".
4. Given I leave the due date empty, When I save, Then the assignment is saved, no lateness is ever computed and the "Late penalties" switch is disabled.
5. Given I pick a date without changing the time, When the date picker fills the time, Then the default time is 23:59 for due and cut-off and 00:00 for open.

### US-2 Choose submission types and limits (P1)
As a teacher, I want to choose file upload, online text or both, with limits, so that students hand in what I can grade.

Acceptance scenarios:
1. Given file submission is on with max 2 files, 10 MB each, types `.pdf,.docx`, When a student uploads `essay.pdf` (3 MB) and `notes.docx` (1 MB), Then both are accepted.
2. Given the same settings, When a student uploads a third file, Then the upload is refused with "You can upload at most 2 files".
3. Given the same settings, When a student uploads `photo.jpg`, Then it is refused with "Allowed file types: PDF, Word (.docx)".
4. Given the same settings, When a student uploads a 12 MB PDF, Then it is refused with "Each file must be 10 MB or smaller" before the upload starts (client check) and again on the server.
5. Given a file renamed from `virus.exe` to `virus.pdf` whose content is not a PDF, When it is uploaded, Then the server rejects it ("File content does not match .pdf").
6. Given both submission types are off, When I save, Then the assignment becomes an "offline" assignment: students see instructions and their grade only, with no submit area.

### US-3 Online text with a word limit (P1)
As a teacher, I want students to type their answer with a word limit, so that short written tasks need no file.

Acceptance scenarios:
1. Given online text is on with word limit 500, When a student has typed 480 words, Then the counter shows "480 / 500 words".
2. Given the student has 520 words, When they press Save draft, Then the draft is saved and a warning says "520 words: 20 over the limit of 500. You cannot submit until you shorten it."
3. Given the student has 520 words, When they press Submit, Then submission is refused and the status stays Draft.
4. Given a Sorani text "خوێندکارێک بۆ زانکۆ" where words are joined with a zero-width non-joiner, When counted, Then the count is 3 (ZWNJ is not a word separator).

### US-4 Draft, then Submit, with a statement (P1)
As a student, I want to save my work as a draft and press Submit when I am finished, accepting the integrity statement, so that the teacher grades only my final work.

Acceptance scenarios:
1. Given "Require students to press Submit" is on, When I upload a file and press Save, Then my status is "Draft (not submitted)" and the teacher's queue does not list me as needing grading.
2. Given I have a draft and the statement is required, When I press Submit without ticking "This submission is my own work…", Then the Submit button stays disabled and the server rejects a forced request with 422.
3. Given I tick the statement and press Submit at 2027-02-14 21:15:07, Then my status becomes "Submitted for grading", `submitted_at` = 2027-02-14 21:15:07+03, I can no longer edit, and I receive a receipt (in-app and email) listing file names, sizes and SHA-256 short codes.
4. Given "Require students to press Submit" is off, When I press Save, Then the work is submitted at once, I can keep editing until the cut-off, and each save updates `submitted_at`.
5. Given my draft is empty (no file, no text), When I press Submit, Then it is refused with "Nothing to submit".

### US-5 Late detection (P1)
As a teacher, I want late work flagged against each student's own deadline, so that I treat students fairly.

Acceptance scenarios:
1. Given due 2027-02-14 23:59:00 and no extension, When a student submits at 2027-02-15 01:59:30, Then the submission is marked late with late_by = 7,230 seconds, shown as "Submitted 2 hours late" (two largest units, rounded down; the zero minutes are dropped).
2. Given due 2027-02-14 23:59:00, When a student submits at exactly 23:59:00, Then it is on time (late only when strictly after).
3. Given the student has an extension to 2027-02-18 23:59, When they submit on 2027-02-17 10:00, Then it is on time.
4. Given the student saved a draft on 2027-02-13 and presses Submit on 2027-02-15 10:00, Then lateness uses the Submit time (2027-02-15 10:00), not the draft time.

### US-6 Cut-off closes submissions (P1)
As a teacher, I want a hard stop after the cut-off date, so that I can publish solutions.

Acceptance scenarios:
1. Given cut-off 2027-02-16 23:59:00, When a student opens the assignment at 2027-02-17 00:00:05, Then they see "Submissions closed on 16 February 2027, 23:59" and no upload area.
2. Given the student loaded the page at 23:58 and presses Submit at 2027-02-17 00:00:02 (server time), Then the server rejects it with "Submissions closed" and the draft stays a draft; the teacher still sees the draft.
3. Given no cut-off date, When a student submits two weeks after the due date, Then it is accepted and flagged late.

### US-7 Per-student extension (P1)
As a teacher, I want to give one or several students a later personal deadline with a reason, so that I can handle medical notes and power cuts.

Acceptance scenarios:
1. Given due 2027-02-14 23:59 and cut-off 2027-02-16 23:59, When I grant student S1 an extension to 2027-02-20 23:59 with reason "Medical note 0412", Then S1's effective due and effective cut-off are both 2027-02-20 23:59, S1 sees "Your deadline was extended to 20 February 2027, 23:59", and the change is in the audit log.
2. Given due 2027-02-14 23:59, When I try an extension to 2027-02-12 23:59, Then it is refused with "Extension must be after the due date".
3. Given I select 12 students in the grading queue and choose "Extend", When I set 2027-02-18 12:00, Then 12 override rows are created or updated in one transaction.
4. Given S1 already has an extension, When I clear it, Then S1 returns to the assignment dates and penalties are recalculated if grades exist.

### US-8 Per-student date override (P1)
As a teacher, I want to change the open, due and cut-off dates for one student, so that a student who sits the task at another time is handled.

Acceptance scenarios:
1. Given the assignment opens 2027-02-01, When I set S2's override to open 2027-03-01, due 2027-03-07 23:59, cut-off empty, Then S2 cannot submit before 2027-03-01 and has no hard stop.
2. Given an override with due 2027-03-07 23:59 and cut-off 2027-03-05 23:59, When I save, Then it is refused ("Cut-off cannot be before due").
3. Given an override equal in every date to the assignment, When I save, Then it is refused with "No change from the assignment dates".

### US-9 Late penalty rules inherited down the university (P1)
As a site admin or dean, I want to define late-penalty steps once for the university or a faculty, so that every course applies the same policy unless it defines its own.

Acceptance scenarios:
1. Given the university rule set is "≤ 1 day: 10%, ≤ 3 days: 30%, later: 100%", and the College of Engineering defines "≤ 2 days: 5%, later: 50%", When an assignment in a Civil Engineering course (no course rules) is graded, Then the Engineering rules apply.
2. Given a course in the College of Science (no own rules), Then the university rules apply.
3. Given a teacher defines course rules "≤ 12 hours: 0%, later: 20%", Then the course rules apply to all its assignments, and the screen shows "Overrides College of Engineering rules".
4. Given the teacher resets course rules, Then inheritance resumes from the nearest parent.
5. Given I enter steps "≤ 1 day: 20%, ≤ 2 days: 10%", When I save, Then it is refused ("Each penalty must be higher than the one above it").

### US-10 Late penalty calculation (P1)
As a teacher, I want the penalty worked out automatically, so that I do not compute it by hand.

Acceptance scenarios:
1. Given max points 20, penalties enabled, rules "≤ 1 day: 10%, ≤ 3 days: 30%, later: 100%", a submission 26 hours late, and I award 16, Then penalty = 30% × 20 = 6.00 points, final = 10.00, and the student sees "16.00 − 6.00 late penalty = 10.00 / 20".
2. Given the same rules, a submission 23 hours late, and I award 3, Then penalty = 2.00 and final = 1.00.
3. Given 100% applies and I award 18, Then final = 0.00 (never below 0).
4. Given a grade of 0, Then no penalty is recorded.
5. Given penalties are disabled on the assignment, Then no penalty is applied even if rules exist.

### US-11 See my status and deadline (P1)
As a student, I want to see my deadline, time remaining, status and receipt on the assignment page, so that I know whether my work went through.

Acceptance scenarios:
1. Given now is 2027-02-12 20:00 and my due is 2027-02-14 23:59, Then I see "Due in 2 days 3 hours" and status "No submission".
2. Given due has passed and I have not submitted, Then I see "Overdue by 1 day 2 hours" in the warning colour with an icon (not red or brick, per brand) and, if a cut-off exists, "Submissions close 16 February 2027, 23:59".
3. Given I submitted, Then I see "Submitted for grading, 14 February 2027 21:15" with my files, the receipt code and "Graded: not yet".
4. Given "Always show description" is off and the open date is in the future, Then I see only the title and "Opens 1 February 2027, 08:00"; instructions and brief files are hidden.

### US-12 Teacher submits or removes on behalf of a student (P1)
As a teacher, I want to upload a paper hand-in for a student, or remove a wrong upload, so that the record is complete.

Acceptance scenarios:
1. Given S3 handed in on paper, When I upload a scan for S3 and press Submit, Then the submission is "Submitted", `submitted_by` = me, no statement is required, and S3 gets a receipt "Submitted for you by Dr Ahmed".
2. Given S4 submitted the wrong file, When I choose "Remove submission" and confirm, Then the files are detached (kept in storage for 30 days for audit), status returns to "No submission", and the action is audited with my reason.
3. Given a student's own Remove on a draft, Then it works only while submissions are open and the status is Draft.

### US-13 Revert to draft and lock (P1)
As a teacher, I want to send a submitted piece back to draft, or lock a student's submission, so that I can allow a correction or stop changes.

Acceptance scenarios:
1. Given S5 is "Submitted", When I choose "Revert to draft", Then S5's status is Draft, S5 is notified, and S5 can edit while submissions are open for S5.
2. Given S5 resubmits after the due date, Then lateness is computed from the new Submit time.
3. Given I lock S6, Then S6 cannot save or submit even before the due date, and sees "Your submission is locked by your teacher".

### US-14 Reopen for a new attempt (P2)
As a teacher, I want to give a student a new attempt while keeping the graded first attempt, so that I can ask for a resubmission.

Acceptance scenarios:
1. Given max attempts 2 and S7's attempt 1 is graded 8/20, When I choose "Allow another attempt", Then attempt 2 is created with status "Reopened", attempt 1 and its grade stay read-only in history.
2. Given max attempts 2 and S7 is on attempt 2, Then "Allow another attempt" is not offered.
3. Given the cut-off has passed, When I reopen, Then the dialog requires an extension date before it can be confirmed.

### US-15 Due-date reminders (P1)
As a student, I want reminders before the deadline and when I am overdue, so that I do not miss it.

Acceptance scenarios:
1. Given my effective due is 2027-02-14 23:59 and I have not submitted, When the reminder job runs at 2027-02-13 00:00, Then I get one "Due soon" notification (in-app and push; email and WhatsApp if I enabled them).
2. Given I submitted, Then no reminder is sent.
3. Given my due passed 1 hour ago and the cut-off is tomorrow, Then I get one "Overdue" notification; if the cut-off has already passed, none.
4. Given my extension moves the due date, Then reminders use the extended date.

## Functional requirements

### Settings

- **FR-001** The system MUST let a teacher create, edit, hide and delete an assignment in a course they teach, with: title (required, 1–255 chars), instructions (rich text, optional), up to 10 brief files, open date (optional), due date (optional), cut-off date (optional), "Always show instructions" (default on).
- **FR-002** Date validation MUST enforce: due > open (strict); cut-off ≥ due; cut-off ≥ open. Any of the three MAY be empty.
  Moodle: `mod_form.php::validation()` (same three rules, strict for due vs open, non-strict for cut-off).
- **FR-003** When "Always show instructions" is off and the open date is in the future, the system MUST hide instructions and brief files from students (title and open date stay visible).
  Moodle: `alwaysshowdescription`; `assign::show_intro()`; `cron()` refreshes calendar text when the open date passes.
- **FR-004** The teacher MUST be able to turn file submission and online text on or off independently. With both off the assignment is an offline grade column (no submit area, no reminders).
  Moodle: `nosubmissions` flag set in `update_instance()`; overdue reminders skipped when no submission plugin is on (`notification_helper::get_users_within_assignment`).
- **FR-005** File settings MUST include: max files (1–20, default 3), max size per file (1 MB up to the university maximum, default 20 MB), accepted extensions (list; empty = any type not on the university blocklist).
  Moodle: `submission/file/locallib.php::get_settings()`; site maximum `assignsubmission_file/maxfiles` default 20; size is per file (`maxbytes` in file options). Kani differs: default 3 files instead of 20, because lecturers rarely want more and smaller limits stop accidental uploads.
- **FR-006** Online text settings MUST include an optional word limit (1–100,000).
  Moodle: `submission/onlinetext/locallib.php::get_settings()` (`wordlimit`, `wordlimitenabled`).
- **FR-007** "Require students to press Submit" MUST default to on and MUST become read-only once any submission exists.
  Moodle: `submissiondrafts`, frozen in `mod_form.php` when `has_submissions_or_grades()`. Kani differs: default on (Moodle site default is off), because universities expect an explicit final hand-in.
- **FR-008** "Require statement" MUST default to the university default (initially on). The statement text is a university setting per locale; the student sees it in their interface locale, falling back to English.
  Moodle: `requiresubmissionstatement`; site text `assign/submissionstatement` (default "This submission is my own work, except where I have acknowledged the use of the works of other people."). Kani differs: text per locale (5 locales), not one string.
- **FR-009** "Late penalties" MUST be available only when a due date is set and the grade type is points; default off; when on, the screen shows the effective rule set and where it is inherited from.
  Moodle: `mod_form.php` hides `gradepenalty` unless due date enabled and grade type is point; `penalty\helper::is_penalty_enabled()`.
- **FR-010** When grades exist and the teacher changes the due date, turns penalties on or off, the system MUST require a choice "Recalculate penalties for existing grades: yes / no" before saving.
  Moodle: `recalculatepenalty` select and `penaltyduedatechangemessage` in `mod_form.php`; `update_instance()` calls `assign_update_grades()` when "yes".
- **FR-011** "Notify teachers about submissions" MUST offer none (default) / late only / all.
  Moodle: `sendnotifications`, `sendlatenotifications` (both default 0).
- **FR-012** Grade type MUST be points (max 0.01–1,000, default 100, 2 decimals) or none (feedback only); optional pass points ≤ max. Scales are out of scope.

### Effective dates (one resolver)

- **FR-013** The system MUST compute each student's effective open, due and cut-off dates with one Query Builder scope (SQL) and one PHP Action, used by every screen, job and calculation (submit check, queue, late flag, penalty, reminders, calendar, dashboard).
  Kani differs: Moodle resolves dates in at least four places that disagree: `gradingtable::col_status()` prefers the extension even if earlier than an override; `penalty\helper::apply_penalty_to_user()` uses max(extension, override due); `notification_helper` reminders ignore extensions; `notify_graders()` late check ignores extensions.
- **FR-014** Resolution rule per field (open, due, cut-off): the student's own override value if not null; else the value from the student's group override with the lowest `priority` number (P2); else the assignment value.
  Moodle: `assign::override_exists()` (user override clobbers group; group = lowest `sortorder`, despite the doc comment saying "most lenient").
- **FR-015** Effective cut-off MUST be max(resolved cut-off, resolved due) whenever a cut-off exists, so a later personal due date is always usable.
  Moodle: `submissions_open()` sets final date = max(cut-off, `extensionduedate`) for extensions only; an override due date beyond the cut-off without an override cut-off silently blocks the student.

### Submission

- **FR-016** A student MAY save when: they are an active student member of the course, the assignment is visible to them, now ≥ effective open (or no open date), now ≤ effective cut-off (or no cut-off), their submission is not locked, their status is not Submitted while drafts are required, and their gradebook entry for this assignment is not locked or finalised.
  Moodle: `assign::submissions_open()` (dates, extension, `locked` flag, enrolment, drafts, gradebook lock).
- **FR-017** "Now" MUST be the server time at which the request is received (Laravel `now()`, mockable in tests), never a client clock.
- **FR-018** Files MUST be uploaded to temporary storage first (resumable chunked upload, 5 MB chunks) and attached to the submission only by the save or submit request; the server MUST re-check count, size, extension and content type (magic bytes) at attach time.
- **FR-019** Online text MUST be sanitised HTML; the word count MUST use one algorithm shared by PHP and TypeScript (identical test fixtures): strip tags (adding a space after block-level closing tags and `<br>`), decode entities, split on Unicode separators (`\p{Z}`), control characters (`\p{Cc}`), em dash and en dash; zero-width non-joiner is not a separator.
  Moodle: `count_words()` in `public/lib/moodlelib.php`.
- **FR-020** A draft MAY be saved over the word limit (with a warning); Submit MUST be refused while over the limit.
  Kani differs: Moodle refuses every save over the limit (`onlinetext::save()` → `check_word_count()`); on poor connections losing typed text is worse than a blocked Submit.
- **FR-021** Save and Submit MUST be refused when the resulting submission would be empty (no files and no non-blank text).
  Moodle: `new_submission_empty()`, `submission_empty()` in `save_submission()`; `show_submit_button()` hides Submit when empty.
- **FR-022** With drafts required, Save MUST set status Draft; Submit MUST set status Submitted and `submitted_at` = now. Without drafts, every successful save MUST set status Submitted and `submitted_at` = now.
  Moodle: `save_submission()`, `submit_submission()`; status values `new`, `draft`, `submitted`, `reopened`.
- **FR-023** When the statement is required and the student submits for themselves, the request MUST include acceptance; the system MUST store `statement_accepted_at`, the locale and a SHA-256 of the exact statement text shown. A teacher submitting on behalf MUST NOT be asked for it.
  Moodle: `submit_for_grading()` checks `submissionstatement` only when `$USER->id == $userid`; `statement_accepted` event.
- **FR-024** Save MUST use optimistic concurrency: the request carries the submission `version`; if another save changed it (for example a teacher on another device), the request is refused with "Your submission was changed elsewhere. Reload to see the latest version."
  Moodle: `save_submission()` compares `lastmodified` with `timemodified` (`submissionmodified` string).
- **FR-025** After a successful Submit (or save without drafts) the system MUST send the student a receipt with assignment name, course, time, file names, sizes and the first 8 hex characters of each file's SHA-256, plus a receipt code (submission id + attempt + short hash).
  Moodle: `notify_student_submission_receipt()` (site switch `assign/submissionreceipts`), file list in `get_submission_summaries_for_messages()` (5.0+). Kani differs: always on, and includes checksums for disputes.
- **FR-026** Graders MUST be notified per FR-011: active teachers and assistants of the course who may grade the student (respecting separate groups), never the submitter themselves; "late" uses the effective due date.
  Moodle: `notify_graders()`, `get_notifiable_users()`, cap `mod/assign:receivegradernotifications`.
- **FR-027** A student MAY remove their own submission only while it is a Draft (or Submitted without drafts) and FR-016 allows saving. A teacher MAY remove any student's current submission with a reason. Removal detaches files (retained 30 days, then purged by a job), resets status to New (or Reopened for attempt > 1).
  Moodle: `remove_submission()` (status back to `new` or `reopened`, plugins `remove()`); cap `editothersubmission`.
- **FR-028** A teacher MAY save and submit on a student's behalf (`submitted_by` = teacher), subject to the same date rules as the student unless the teacher first grants an extension.
  Moodle: `can_edit_submission()` requires `mod/assign:editothersubmission` (no default role in Moodle) and the same `submissions_open()` checks. Kani differs: teachers have it by default; assistants do not.
- **FR-029** A teacher MAY revert a Submitted submission to Draft; this MUST NOT change `submitted_at` until the student submits again, and MUST notify the student.
  Moodle: `revert_to_draft()` (does not update `timemodified`; touches the grade's modified time).
- **FR-030** A teacher MAY lock and unlock a student; a locked student cannot save, submit or remove.
  Moodle: `lock_submission()`, `unlock_submission()`, `assign_user_flags.locked`, checked in `submissions_open()` and `save_submission()`.
- **FR-031** (P2) A teacher MAY allow another attempt when `max_attempts` > current attempt number; the new attempt starts Reopened with no files (an option "copy previous files" is P3); earlier attempts and grades become read-only history; a locked student is unlocked.
  Moodle: `add_attempt()`, `reopen_submission_if_required()` (manual method only in Kani v1; `automatic` and `untilpass` out of scope).

### Lateness and penalties

- **FR-032** A submission MUST be late when `submitted_at` > effective due (strict). `late_by_seconds` = `submitted_at` − effective due, computed when shown or graded, not stored on the submission (it depends on dates that can change).
  Moodle: `gradingtable::col_status()` (`$timesubmitted > $due`); `penalty_calculator::get_penalty_from_rules()` (`$diff <= 0` means no penalty).
- **FR-033** Kani MUST store `submitted_at` as the time of the final Submit (drafts mode) or the last save (no-drafts mode), and use only that for lateness.
  Kani differs: Moodle uses `assign_submission.timemodified`, which also changes on teacher actions on behalf and on every draft save.
- **FR-034** Penalty rule sets MAY be defined at four scopes: university, org unit (faculty, department or centre, any depth), course, assignment. The effective set is the nearest scope that has one, walking assignment → course → the course's org unit → its ancestors → university.
  Moodle: `penalty_rule::get_rules()` walks every parent context, but `gradepenalty_duedate\penalty_calculator::find_effective_penalty_rules()` checks only module, course and system contexts (category rules are ignored), and the management page links only from course and module navigation (`lib.php`). Kani differs: faculty and department rules work, as universities here set policy per college.
- **FR-035** A rule set MUST contain 0–10 steps plus one final step. Each step has "late up to" (minutes, 1 minute to 365 days) and a penalty percent (0–100, 2 decimals). Steps MUST be strictly increasing in both "late up to" and percent; the final step percent MUST be greater than the last step's percent (or ≥ 0 when there are no steps).
  Moodle: `edit_penalty_form::validation()` (strictly greater overdue and penalty), constants `OVERDUEBY_MIN = 1` s, `OVERDUEBY_MAX = YEARSECS`, `PENALTY_MIN = 0`, `PENALTY_MAX = 100`; final rule stored as a row with `overdueby` = last + 1 day. Kani differs: minute granularity instead of seconds, and the final step is a flagged row, not a fake duration.
- **FR-036** Penalty percent for a late submission MUST be the percent of the first step whose "late up to" ≥ late_by; if none, the final step's percent.
  Moodle: `penalty_calculator::get_penalty_from_rules()`.
- **FR-037** Penalty points MUST be `round(max_points × percent / 100, 2)`; final points MUST be `max(0, points − penalty_points)`. The deduction is based on max points, not on the awarded mark.
  Moodle: `penalty_calculator::calculate_penalty()` (`get_max_grade() * $deductedpercentage / 100`), clamped in `penalty_container::get_grade_after_penalties()`.
- **FR-038** No penalty MUST be applied when: penalties are off on the assignment, there is no due date, points is null or 0, the submission is not late, the gradebook entry is overridden, locked or finalised.
  Moodle: `penalty_manager::is_penalty_enabled_for_grade()` (no penalty on min grade, overridden or locked grades), `penalty\helper::is_penalty_enabled()`.
- **FR-039** Kani MUST store on the grade row (021): `points` (as typed), `late_by_seconds`, `penalty_percent`, `penalty_points`, `final_points` and the id of the rule set used. Kani MUST NOT store a percent derived from the awarded grade.
  Kani differs: Moodle stores `assign_grades.penalty` = deducted ÷ awarded × 100, which exceeds 100% when the deduction is larger than the mark, and 5.3 needed a gradebook freeze (`penalty_manager::PENALTY_CALCULATION_FREEZE_VERSION`, MDL-88407) after inconsistent penalty storage.
- **FR-040** Changing a rule set, an override or extension, or (with "yes") the due date MUST queue a recalculation for affected graded students; recalculation MUST skip rows excluded by FR-038 and MUST write grade events (gradebook spec) only where `final_points` changes.
  Moodle: `penalty_recalculator::recalculate_penalty()` queues `task\recalculate_penalties` per assignment; `override_manager::recalculate_penalties()`.

### Extensions and overrides

- **FR-041** Extensions and per-student overrides MUST live in one table, `assignment_overrides`; an extension is a row with `kind = 'extension'` and only `due_at` set; an override is `kind = 'override'` with any of open, due, cut-off.
  Kani differs: Moodle has two mechanisms, `assign_user_flags.extensionduedate` and `assign_overrides`, with cross-validation in `override_manager::validate_data()`.
- **FR-042** An extension date MUST be after the student's resolved due date (without the extension) and after the resolved open date.
  Moodle: `save_user_extension()` and `extensionform.php::validation()` (`extensionnotafterduedate`, `extensionnotafterfromdate`).
- **FR-043** An override MUST target exactly one student (v1) or one group (P2); MUST change at least one date compared with the assignment; MUST satisfy FR-002 on its resolved values; at most one row per student and per group per assignment.
  Moodle: `override_manager::validate_data()` (`overridemustseteitheruserorgroup`, `overridecannotsetboth`, `nooverridedata`), `clear_unused_values()` nulls values equal to the assignment; saving a second override for the same user merges into the old one.
- **FR-044** Granting or changing an extension or override MUST require a reason (5–500 chars) and record who and when; it MUST be audited and the student notified.
  Moodle: `assign_overrides.reason` (optional); `extension_granted`, `user_override_created/updated/deleted` events; no student message. Kani differs: reason mandatory and the student is told.
- **FR-045** Batch extension MUST apply to the selected students in one transaction; validation is per student and the whole batch fails if any student fails, listing the names.
  Moodle: `process_save_extension()` (validates against the maximum dates of the selected users, saves one by one).
- **FR-046** (P2) Group overrides MUST carry a `priority` (1 = highest); when a student is in several overridden groups, the lowest number wins per FR-014.
  Moodle: `assign_overrides.sortorder`, `move_group_override()`, `reorder_group_overrides()`.

### What students see and reminders

- **FR-047** The student assignment page MUST show: instructions (per FR-003), brief files, effective open/due/cut-off with "extended" label if an override applies, time remaining or overdue duration, status (No submission, Draft, Submitted, Reopened, Locked), files and text submitted, receipt code, and grade/feedback only once released (021).
  Moodle: `get_assign_submission_status_renderable()`, `view_student_summary()`; strings `submissionstatus_*`, `overdue`, `timeremaining`.
- **FR-048** Reminder jobs MUST send, to active students who have not submitted, are not graded and can see the assignment: "Due soon" once when the effective due is within the next 48 hours; "Overdue" once within 2 hours after the effective due, unless the effective cut-off has passed; a weekly digest of assignments due in 7 days (P2). "Once" is keyed on (student, assignment, type, effective due) so a changed deadline re-arms the reminder.
  Moodle: `notification_helper` constants `INTERVAL_DUE_SOON = 2 days`, `INTERVAL_OVERDUE = 2 hours`, `INTERVAL_DUE_DIGEST = 1 week`; `has_user_been_sent_a_notification_already()` keyed on JSON of assignment id and due date; message providers in `db/messages.php`.
- **FR-049** Calendar and dashboard MUST list each student's effective due date (one entry per student when overridden).
  Moodle: calendar event types `due`, `extension` (`save_user_extension()`), override events via `assign_update_events()`.

## Business rules and calculations

### Submission state machine

```mermaid
stateDiagram-v2
    [*] --> New : first view or teacher grades without work
    New --> Draft : save (drafts on)
    New --> Submitted : save (drafts off)
    Draft --> Draft : save
    Draft --> Submitted : Submit (+ statement)
    Draft --> New : remove (student or teacher)
    Submitted --> Submitted : save (drafts off, before cut-off)
    Submitted --> Draft : teacher reverts
    Submitted --> New : teacher removes
    Submitted --> Reopened : teacher allows another attempt (P2, new row)
    Reopened --> Draft : save
    Reopened --> Submitted : save (drafts off)
```

Locking is orthogonal: a locked student keeps the current state and every transition by the student is refused.

### Effective dates

| Field | Formula |
| --- | --- |
| eff_open | COALESCE(user_override.opens_at, group_override.opens_at, assignment.opens_at) |
| eff_due | COALESCE(user_override.due_at, group_override.due_at, assignment.due_at) |
| eff_cutoff | CASE WHEN COALESCE(user_override.cutoff_at, group_override.cutoff_at, assignment.cutoff_at) IS NULL THEN NULL ELSE GREATEST(that value, eff_due) END |
| can_save | member active AND visible AND (eff_open IS NULL OR now ≥ eff_open) AND (eff_cutoff IS NULL OR now ≤ eff_cutoff) AND NOT locked AND NOT (require_submit AND status = 'submitted') AND gradebook entry not locked/finalised |
| is_late | submitted_at IS NOT NULL AND eff_due IS NOT NULL AND submitted_at > eff_due |
| late_by_seconds | EXTRACT(EPOCH FROM submitted_at − eff_due) when is_late |

group_override = the row for any of the student's groups with the smallest `priority` (P2).

### Penalty

```
steps   = effective rule set (nearest scope), ordered by late_up_to ASC
percent = first step where late_by_seconds <= late_up_to_seconds, else final_step.percent
penalty_points = round(max_points * percent / 100, 2)      -- half up
final_points   = max(0, points - penalty_points)
```

Worked example: max 20, steps ≤ 1 day 10%, ≤ 3 days 30%, final 100%; late 26 h → 30% → 6.00; awarded 16 → 10.00.

### Defaults and limits

| Setting | Default | Limit |
| --- | --- | --- |
| Max files | 3 | 1–20 (university max, default 20) |
| Max size per file | 20 MB | university max (default 100 MB) |
| Accepted types | university default list (`.pdf,.docx,.doc,.pptx,.xlsx,.jpg,.png,.zip`) | blocklist always applies (`.exe,.bat,.cmd,.com,.msi,.js,.vbs,.scr,.ps1,.sh`) |
| Word limit | off | 1–100,000 |
| Require Submit | on | frozen after first submission |
| Statement | university default (on) | text per locale, max 2,000 chars |
| Late penalties | off | needs due date and points |
| Penalty steps | none | 10 steps + final |
| Brief files | 0 | 10 files, university max size each |
| Max attempts (P2) | 1 | 1–10 |
| Removed-file retention | 30 days | fixed |

### Time zone and deadline rules

- All times are stored as `timestamptz` (UTC). They are shown in the university time zone (setting, default `Asia/Baghdad`, UTC+3, no daylight saving); the student's own time zone preference, if set, is shown as a second line.
- Default times: open 00:00, due and cut-off 23:59:00 in the university time zone. Seconds are 00 unless imported.
- The server request time is authoritative. There is no grace period in v1 (see Open questions).
- Durations shown to users use the two largest units, rounded down ("1 day 2 hours", "59 minutes"), with Western digits.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View assignment page | student, teacher, assistant, viewer; org_manager, org_viewer; site_admin | course; org unit; site |
| Save / submit / remove own draft | student | own |
| Create, edit, delete assignment | teacher, site_admin | course; site |
| View all submissions | teacher, assistant (own groups unless `assistants_see_all_groups`), org_manager, org_viewer, site_admin | course; org unit; site |
| Submit or remove on behalf | teacher, site_admin | course; site |
| Revert to draft, lock, unlock | teacher; assistant when `assistants_can_grade` | course (assistant: own groups) |
| Grant extension | teacher; assistant when `assistants_can_grade` | course (assistant: own groups) |
| Create/edit/delete date override | teacher, site_admin | course; site |
| Allow another attempt (P2) | teacher; assistant when `assistants_can_grade` | course |
| Edit penalty rules: assignment | teacher | course |
| Edit penalty rules: course | teacher | course |
| Edit penalty rules: org unit | org_manager, site_admin | org unit (and descendants); site |
| Edit penalty rules: university | site_admin | site |
| Edit university defaults (types, sizes, statement) | site_admin | site |

Moodle: `db/access.php` (`submit` student; `grade`, `grantextension` teacher/editingteacher/manager; `manageoverrides` editingteacher/manager; `editothersubmission` no default role); `gradepenalty/duedate:manage` manager only at system level.

## Data model

All tables live in the university's own database. Laravel migrations, PostgreSQL.

```sql
-- 1:1 detail of activities (activities owned by the courses spec)
create table assignments (
  activity_id            bigint primary key references content_items(id) on delete cascade,
  instructions           text,                         -- sanitised HTML
  always_show_instructions boolean not null default true,
  opens_at               timestamptz,
  due_at                 timestamptz,
  cutoff_at              timestamptz,
  accepts_files          boolean not null default true,
  accepts_text           boolean not null default false,
  max_files              smallint not null default 3 check (max_files between 1 and 20),
  max_file_bytes         bigint   not null default 20971520 check (max_file_bytes > 0),
  allowed_extensions     text[]   not null default '{}',   -- lower case, no dot; empty = university default list
  word_limit             integer check (word_limit between 1 and 100000),
  require_submit         boolean not null default true,
  require_statement      boolean not null default true,
  late_penalty_enabled   boolean not null default false,
  grade_type             text not null default 'points' check (grade_type in ('points','none')),
  max_points             numeric(8,2) check (max_points between 0.01 and 1000),
  pass_points            numeric(8,2),
  notify_graders         text not null default 'none' check (notify_graders in ('none','late','all')),
  max_attempts           smallint not null default 1 check (max_attempts between 1 and 10),
  -- 021 fields (grading) live here too: grade_release_mode, notify_students_default, anonymous
  grade_release_mode     text not null default 'manual' check (grade_release_mode in ('immediate','manual')),
  notify_students_default boolean not null default true,
  anonymous              boolean not null default false,
  submission_mode        text not null default 'individual' check (submission_mode in ('individual','group')), -- 'group' UI later
  created_at             timestamptz not null default now(),
  updated_at             timestamptz not null default now(),
  check (due_at is null or opens_at is null or due_at > opens_at),
  check (cutoff_at is null or due_at is null or cutoff_at >= due_at),
  check (cutoff_at is null or opens_at is null or cutoff_at >= opens_at),
  check (grade_type = 'none' or max_points is not null),
  check (pass_points is null or (max_points is not null and pass_points between 0 and max_points)),
  check (not late_penalty_enabled or (due_at is not null and grade_type = 'points')),
  check (accepts_text or word_limit is null)
);
create index assignments_due_at_idx on assignments (due_at) where due_at is not null;   -- reminder job

create table assignment_brief_files (
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  attachment_id  bigint not null references attachments(id) on delete restrict,
  position       smallint not null default 0,
  primary key (assignment_id, attachment_id)
);

-- One row per student per attempt (group submissions: group_id set, student_id null; UI later)
create table assignment_submissions (
  id                    bigint generated always as identity primary key,
  assignment_id         bigint not null references assignments(activity_id) on delete cascade,
  student_id            bigint references users(id) on delete restrict,
  group_id              bigint references course_groups(id) on delete restrict,
  attempt               smallint not null default 1 check (attempt >= 1),
  is_latest             boolean not null default true,
  status                text not null default 'new'
                        check (status in ('new','draft','submitted','reopened')),
  online_text           text,                          -- sanitised HTML
  word_count            integer,
  first_saved_at        timestamptz,
  submitted_at          timestamptz,
  submitted_by          bigint references users(id) on delete set null,   -- differs from student when on behalf
  statement_accepted_at timestamptz,
  statement_locale      text,
  statement_sha256      bytea,
  version               integer not null default 1,    -- optimistic locking (FR-024)
  created_at            timestamptz not null default now(),
  updated_at            timestamptz not null default now(),
  check ((student_id is null) <> (group_id is null)),
  check (status <> 'submitted' or submitted_at is not null),
  unique (assignment_id, student_id, attempt),
  unique (assignment_id, group_id, attempt)
);
create unique index assignment_submissions_latest_student
  on assignment_submissions (assignment_id, student_id) where is_latest and student_id is not null;
create unique index assignment_submissions_latest_group
  on assignment_submissions (assignment_id, group_id) where is_latest and group_id is not null;
create index assignment_submissions_queue
  on assignment_submissions (assignment_id, status, submitted_at) where is_latest;
create index assignment_submissions_student on assignment_submissions (student_id, assignment_id);

create table submission_files (
  submission_id   bigint not null references assignment_submissions(id) on delete cascade,
  attachment_id   bigint not null references attachments(id) on delete restrict,
  position        smallint not null default 0,
  detached_at     timestamptz,           -- removal keeps the row 30 days (FR-027)
  detached_by     bigint references users(id) on delete set null,
  primary key (submission_id, attachment_id)
);
create index submission_files_purge on submission_files (detached_at) where detached_at is not null;
-- attachments (courses spec) must carry: storage_key, original_name, mime, size_bytes, sha256 bytea, uploaded_by, created_at

-- One table for extensions and overrides
create table assignment_overrides (
  id             bigint generated always as identity primary key,
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  student_id     bigint references users(id) on delete cascade,
  group_id       bigint references course_groups(id) on delete cascade,
  kind           text not null check (kind in ('extension','override')),
  priority       smallint,                    -- group overrides only, 1 = highest
  opens_at       timestamptz,
  due_at         timestamptz,
  cutoff_at      timestamptz,
  reason         text not null check (length(trim(reason)) between 5 and 500),
  created_by     bigint not null references users(id) on delete restrict,
  updated_by     bigint not null references users(id) on delete restrict,
  created_at     timestamptz not null default now(),
  updated_at     timestamptz not null default now(),
  check ((student_id is null) <> (group_id is null)),
  check ((group_id is null) = (priority is null)),
  check (opens_at is not null or due_at is not null or cutoff_at is not null),
  check (kind <> 'extension' or (due_at is not null and opens_at is null and cutoff_at is null)),
  check (due_at is null or opens_at is null or due_at > opens_at),
  check (cutoff_at is null or due_at is null or cutoff_at >= due_at),
  unique (assignment_id, student_id),
  unique (assignment_id, group_id),
  unique (assignment_id, priority)
);

-- Per student, not per attempt
create table assignment_participant_states (
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  student_id     bigint not null references users(id) on delete cascade,
  locked_at      timestamptz,
  locked_by      bigint references users(id) on delete set null,
  anonymous_code integer,                      -- 021, P2: random 6-digit code, not a row id
  primary key (assignment_id, student_id),
  unique (assignment_id, anonymous_code)
);

-- Late penalty rule sets
create table late_penalty_policies (
  id            bigint generated always as identity primary key,
  scope_type    text not null check (scope_type in ('university','org_unit','course','assignment')),
  org_unit_id   bigint references org_units(id) on delete cascade,
  course_id     bigint references courses(id) on delete cascade,
  assignment_id bigint references assignments(activity_id) on delete cascade,
  updated_by    bigint not null references users(id) on delete restrict,
  updated_at    timestamptz not null default now(),
  check ( (scope_type = 'university' and org_unit_id is null and course_id is null and assignment_id is null)
       or (scope_type = 'org_unit'   and org_unit_id is not null and course_id is null and assignment_id is null)
       or (scope_type = 'course'     and course_id is not null and org_unit_id is null and assignment_id is null)
       or (scope_type = 'assignment' and assignment_id is not null and org_unit_id is null and course_id is null) )
);
create unique index late_penalty_policies_university on late_penalty_policies (scope_type) where scope_type = 'university';
create unique index late_penalty_policies_org        on late_penalty_policies (org_unit_id)   where org_unit_id is not null;
create unique index late_penalty_policies_course     on late_penalty_policies (course_id)     where course_id is not null;
create unique index late_penalty_policies_assignment on late_penalty_policies (assignment_id) where assignment_id is not null;

create table late_penalty_steps (
  policy_id        bigint not null references late_penalty_policies(id) on delete cascade,
  position         smallint not null check (position between 1 and 11),
  late_up_to       interval,                   -- null only on the final step
  penalty_percent  numeric(5,2) not null check (penalty_percent between 0 and 100),
  is_final         boolean not null default false,
  primary key (policy_id, position),
  check (is_final = (late_up_to is null)),
  check (late_up_to is null or (late_up_to >= interval '1 minute' and late_up_to <= interval '365 days'))
);
create unique index late_penalty_steps_one_final on late_penalty_steps (policy_id) where is_final;
-- strict monotonicity (FR-035) is checked in the SavePenaltyPolicy Action and a Pest test

-- Reminder de-duplication (FR-048)
create table assignment_reminders_sent (
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  student_id     bigint not null references users(id) on delete cascade,
  type           text not null check (type in ('due_soon','overdue')),
  due_at         timestamptz not null,
  sent_at        timestamptz not null default now(),
  primary key (assignment_id, student_id, type, due_at)
);
```

Notes:
- `new` status exists (unlike the research sketch) because a teacher can grade a student who never submitted (offline assignments); the grade row (021) needs a submission row to hang on, as Moodle does (`get_user_submission($userid, true)`).
- `late_by_seconds` is not stored on submissions; it is stored on the grade at grading time (021) as the basis of the penalty actually applied.
- Effective dates: `AssignmentSubmissionQueryBuilder::withEffectiveDates()` adds a lateral join to the user override and (P2) the best group override, producing `eff_open`, `eff_due`, `eff_cutoff`, `is_late`, `late_by_seconds` in SQL.
- Actions (one class each, firing events, no observers): `CreateAssignment`, `UpdateAssignment`, `SaveSubmissionDraft`, `SubmitSubmission`, `RemoveSubmission`, `RevertSubmissionToDraft`, `LockParticipant`, `UnlockParticipant`, `GrantExtensions` (batch), `SaveOverride`, `DeleteOverride`, `AllowAnotherAttempt` (P2), `SavePenaltyPolicy`, `ResetPenaltyPolicy`, `ResolveEffectiveDates`, `ResolvePenaltyPolicy`, `CalculateLatePenalty` (pure), `RecalculateAssignmentPenalties` (queued). DTOs via spatie/laravel-data (`AssignmentSettingsData`, `SubmissionSaveData`, `OverrideData`, `PenaltyPolicyData`).

## Events, notifications and audit

| Domain event | Fired by | Notification | Audit log (060) |
| --- | --- | --- | --- |
| `AssignmentCreated` / `AssignmentUpdated` | Create/UpdateAssignment | none | yes, with changed fields (dates old → new) |
| `SubmissionDraftSaved` | SaveSubmissionDraft | none | yes (file ids + sha256, word count) |
| `SubmissionSubmitted` | SubmitSubmission | student: receipt (in-app, push, email; WhatsApp if opted in). Graders: per `notify_graders` (in-app, email) | yes, incl. `statement_sha256`, IP, user agent |
| `StatementAccepted` | SubmitSubmission | none | yes |
| `SubmissionRemoved` | RemoveSubmission | student (if removed by teacher) | yes, with reason and file ids |
| `SubmissionRevertedToDraft` | RevertSubmissionToDraft | student | yes |
| `ParticipantLocked` / `Unlocked` | Lock/UnlockParticipant | student | yes |
| `ExtensionGranted` / `OverrideSaved` / `OverrideDeleted` | GrantExtensions, SaveOverride, DeleteOverride | student: "Your deadline is now …" | yes, old and new dates, reason |
| `AttemptReopened` (P2) | AllowAnotherAttempt | student | yes |
| `PenaltyPolicyChanged` | Save/ResetPenaltyPolicy | none | yes, old and new steps |
| `LatePenaltiesRecalculated` | RecalculateAssignmentPenalties | none | grade events written by the gradebook spec where final points change |
| `AssignmentDueSoon` / `AssignmentOverdue` | reminder jobs | student (in-app, push; email/WhatsApp per preference) | no |

- WhatsApp (WAHA) messages are rate-limited per the notifications spec and never contain file contents; email and push are the fallback.
- Notification texts use the recipient's locale and Western digits.

Moodle: events in `classes/event/` (`assessable_submitted`, `submission_created`, `submission_updated`, `statement_accepted`, `submission_removed`, `submission_status_updated`, `submission_locked`, `submission_unlocked`, `extension_granted`, `user_override_*`, `group_override_*`); messages `assign_notification`, `assign_due_soon`, `assign_overdue`, `assign_due_digest`.

## Interface notes

- **Teacher settings form**: sections General, Availability (dates with university time zone label), Submission types, Feedback and grading, Late penalties (shows "Using College of Engineering rules: ≤ 2 days 5%, later 50%" with "Edit for this assignment" and "Edit for this course"). Classic: long form with sidebar section links. Modern: stepped card layout with a summary card.
- **Student assignment page** (phone first): top card with status chip, effective due date and countdown; instructions; submit area (file list with progress bars and retry per chunk; online-text editor with live word counter); sticky bottom bar with "Save draft" and "Submit". Submit opens a confirmation sheet with the statement checkbox and file list. After submit, a receipt card with the receipt code and "Copy".
- **States**: not open yet; open; due soon (≤ 48 h, ink highlight); overdue (warning colour with an icon and the word, no red or brick); closed; submitted; reverted to draft (banner "Your teacher returned this to draft"); locked; extended ("Your deadline: 20 Feb 23:59, extended").
- **Overrides page**: table of students with kind, dates, reason, by whom; "Add extension" (multi-select) and "Add override".
- **Penalty rules editor**: rows "Late up to [n] [minutes/hours/days] → [p] %", plus "Later than that → [p] %"; inline validation; preview "A submission 26 hours late loses 30% of 20 = 6 points".
- **RTL and locales**: Badini, Sorani, Arabic RTL, Kurmanji and English LTR; logical CSS only; file names shown with `dir="auto"`; dates and durations localised but always Western digits; the statement shown in the student's locale.
- **Accessibility**: countdown is text, not only colour; upload progress announced to screen readers.

## Performance and Octane notes

- Student page: ≤ 6 queries (assignment+activity, effective dates via one lateral-join query, latest submission with files, participant state, gradebook lock check, released grade). No N+1 over files (eager load).
- Effective dates computed in SQL for lists (queue, reminders, dashboard); `ResolveEffectiveDates` for single rows uses the same query builder scope. Cache the resolved penalty policy per (assignment, policy version) in Redis for 10 minutes, keyed by university prefix; bust on `PenaltyPolicyChanged`.
- Uploads: chunked to object storage via pre-signed URLs; the PHP worker never holds the file in memory; virus scan (ClamAV, if configured) runs in a queued job before the file becomes visible to graders (student sees "Checking file…" for ≤ 1 minute).
- Deadline spike: up to 3,000 students submitting in the last 10 minutes of a large course is about 5 submits/second; Submit is a small transaction (status update + statement + event), receipts and grader notifications are queued on the `notifications` queue, never the exam queue.
- Reminder jobs: one scheduled job every 15 minutes selects candidate assignments by `due_at` index window, then students in SQL batches of 500; inserts into `assignment_reminders_sent` with `ON CONFLICT DO NOTHING` to stay idempotent.
- Octane: no request or user data in static properties; the clock comes from `now()` (testable with `travelTo`); no per-request singletons holding an assignment.

## Edge cases

- **Student unenrolled after submitting**: submission kept; hidden from queue unless "show inactive" is on; restored on re-enrolment.
- **Suspended student**: cannot submit; reminders not sent.
- **Assignment hidden or deleted**: students cannot submit; deleting with submissions requires typing the assignment title; soft delete keeps files 30 days.
- **Due date moved earlier after students submitted**: lateness and penalties recomputed only if the teacher chose "Recalculate: yes" (FR-010); otherwise grades keep their stored penalty, and the late flag in lists shows the new truth with a note "Penalty based on earlier due date".
- **Extension granted after grading**: penalty recalculated automatically (FR-040).
- **Upload finishes after the cut-off but started before**: the attach request is after cut-off, so it is refused; the student keeps the draft and sees "Upload finished after the cut-off; ask your teacher for an extension".
- **Two devices**: optimistic lock (FR-024) refuses the stale save; nothing is overwritten silently.
- **Same file name twice**: second is renamed `essay (2).pdf`.
- **Zero-byte file**: refused.
- **File type allowed by extension but MIME mismatch**: refused (FR-018).
- **Online text pasted from Word with images**: images stripped from online text in v1 (text only), with a notice.
- **Gradebook entry locked or finalised**: student cannot submit (FR-016) and sees "Grades for this course are finalised".
- **No due date but penalties on**: impossible (DB check).
- **Rule set with no steps and final 0%**: valid, means "no penalty", useful to cancel an inherited policy.
- **Teacher changes max points after penalties were applied**: penalty points recomputed with the new max when recalculation runs (handled with the gradebook spec's rescale choice).
- **Daylight saving**: none in Iraq today; storing UTC keeps any future change safe.
- **Student in two overridden groups (P2)**: lowest priority number wins; the student page says which group override applies.
- **Reopened attempt after cut-off (P2)**: blocked unless an extension is granted in the same dialog (US-14.3), unlike Moodle where the reopened student silently cannot submit.

## Out of scope for v1

- Group submissions UI (schema ready: `submission_mode`, `group_id`) – later spec.
- Group overrides UI (schema ready) – P2 within this spec if time allows, else later.
- Time limit ("Begin" countdown), activity instructions shown only during submission, copy previous attempt files, automatic and "until pass" reopen methods – later.
- Submission comments thread – later (021 feedback covers most needs).
- Plagiarism/similarity checks – later; a `SubmissionSubmitted` listener is the hook.
- Scales and rubrics – later (rubrics spec).
- Grace period after cut-off – open question.
- Weekly due digest – P2.

## Moodle import mapping

Applies to the later .mbz import (structure in features 07); XML/GIFT question import does not touch assignments.

| Moodle (.mbz `activities/assign_*/assign.xml`) | Kani |
| --- | --- |
| `assign.name`, `intro`, `introattachment` files | `activities.title`, `assignments.instructions`, `assignment_brief_files` |
| `allowsubmissionsfromdate`, `duedate`, `cutoffdate` (Unix, 0 = none) | `opens_at`, `due_at`, `cutoff_at` (`to_timestamp`, 0 → NULL) |
| `alwaysshowdescription`, `submissiondrafts`, `requiresubmissionstatement`, `gradepenalty` | same-named booleans |
| `sendnotifications` / `sendlatenotifications` | `notify_graders` = 'all' / 'late' / 'none' |
| `grade` > 0 / = 0 / < 0 (scale) | `max_points` / `grade_type = 'none'` / import as points 0–N with a warning (scales unsupported) |
| `assign_plugin_config` (`file.enabled`, `maxfilesubmissions`, `maxsubmissionsizebytes`, `filetypeslist`; `onlinetext.enabled`, `wordlimit`, `wordlimitenabled`) | `accepts_files`, `max_files` (capped at 20), `max_file_bytes` (0 → university default), `allowed_extensions` (expand Moodle type groups like `document` to extensions), `accepts_text`, `word_limit` |
| `teamsubmission = 1` | `submission_mode = 'group'` (read-only until UI exists) |
| `assign_submission` (`status`, `attemptnumber`, `latest`, `timemodified`) | `assignment_submissions` (`attempt = attemptnumber + 1`; `submitted_at = timemodified` when status `submitted`; `new` rows imported only if a grade exists) |
| `assignsubmission_onlinetext.onlinetext` | `online_text` (re-sanitised, word count recomputed) |
| `assignsubmission_file` + `files` area `submission_files` | `attachments` + `submission_files` (sha256 computed on import) |
| `assign_user_flags.extensionduedate` | `assignment_overrides` kind `extension`, reason "Imported from Moodle" |
| `assign_user_flags.locked` | `assignment_participant_states.locked_at = import time` |
| `assign_overrides` (user) | kind `override`; reason = `reason` or "Imported from Moodle"; `timelimit` dropped |
| `assign_overrides` (group, `sortorder`) | group override, `priority = sortorder + 1` |
| `gradepenalty_duedate_rule` at system / course / module context | `late_penalty_policies` at university / course / assignment; steps from rows ordered by `sortorder`; last row → final step; `overdueby` seconds → interval rounded up to whole minutes. Category-context rows → org unit policies only if the admin maps categories to org units |

## Open questions

1. Should there be a grace period after the cut-off for slow uploads (for example 5 minutes, flagged "submitted in grace period")? Guess: no grace in v1, extensions cover it. Shahab / pilot university.
2. Penalty basis: percent of max points (Moodle) or percent of the awarded mark? Guess: max points, as Moodle; confirm with the pilot registrar.
3. Should assistants grant extensions by default (Moodle allows non-editing teachers)? Guess: yes when `assistants_can_grade` is on.
4. Default accepted file types and university maximum file size (guess: list in Business rules, 100 MB max).
5. Statement default text in Badini, Sorani, Kurmanji and Arabic needs native-speaker proofreading.
6. Is WhatsApp an acceptable channel for submission receipts, given WAHA ban risk? Guess: opt-in only.
7. Must removed submission files be kept longer than 30 days for appeal deadlines? Pilot university's exam rules.
8. Can a teacher submit on behalf after the cut-off without an extension (for paper hand-ins)? Guess: no; grant an extension first so the record shows why.
