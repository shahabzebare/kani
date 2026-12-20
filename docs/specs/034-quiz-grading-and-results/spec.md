# Quiz grading and results

Spec ID: 034 | Status: Draft | Version scope: v1 | Depends on: 032, 033, 030 (per-type grading), 040 (gradebook), 050, 060

## 1. Summary

After a student submits, Kani grades every automatically gradable question on the exam queue, puts essays into a manual grading queue that teachers work through question by question and anonymously, and computes the student's quiz result with the quiz's grading method. When an answer key was wrong, the teacher regrades with a dry run first and sees exactly whose marks would change. Teachers see a results table with marks per question, export it to Excel, show overall feedback by grade band, and the quiz result flows into the gradebook. Item statistics come later.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Grades essays, overrides any mark with a comment, runs regrades (dry run and commit), views and exports results, edits overall feedback bands, reveals names after anonymous grading |
| assistant | Grades essays and overrides marks only if the course switch `assistants_can_grade` is on; views results for own groups (or all, if `assistants_see_all_groups`); exports what they can see; cannot regrade |
| student | Sees own marks, feedback and overall feedback when review options and grade release allow (032 FR-060 to FR-066) |
| org_manager | Views and exports results of quizzes in their org unit (read-only) |
| site_admin | All teacher actions in any course |
| registrar | No access to quiz results here (receives final grades through the gradebook and SIS spec) |
| guest | No access |

## 3. User stories

### US-1 Automatic grading on submit (P1)
As a student, I want my objective questions marked automatically right after I submit so that results are ready as soon as the teacher releases them.

Acceptance scenarios:
1. Given an attempt with 38 auto-gradable questions and 2 essays is submitted at 10:12:44, When the `GradeAttempt` job runs on the exam queue, Then each auto-gradable question gets `auto_mark` = fraction x `max_mark`, each non-blank essay gets `needs_grading` = true, the attempt state becomes `needs_grading`, and `total_mark` stays NULL.
2. Given an attempt with no essays, When it is graded, Then `total_mark` = sum of marks, state `graded`, `graded_at` set, and the student's quiz result is recomputed within 5 seconds of submission at p95 during a 50 submits per second storm.
3. Given an essay left blank, When graded, Then its `auto_mark` is 0, `needs_grading` is false, and it does not appear in the grading queue (Moodle: `qbehaviour_manualgraded::process_finish` sets `gaveup` for a non-gradable response).
4. Given the `GradeAttempt` job runs twice for the same attempt (retry), Then the second run does nothing because the attempt is no longer in state `submitted` (Moodle: `task\grade_submission` checks state `SUBMITTED`).

### US-2 Grade essays question by question, anonymously (P1)
As a teacher, I want to grade all answers to Question 7 one after another without seeing names so that marking is fair and consistent.

Acceptance scenarios:
1. Given the quiz has 2 essay slots and 412 submitted attempts, When I open "Manual grading", Then I see one row per slot: "Q7 Essay: Explain the TCP handshake. To grade 214 / 412", "Q12 Essay: ... To grade 412 / 412".
2. Given anonymous grading is on (default for Midterm and Final exam presets), When I open Q7, Then answers appear as "Answer 1", "Answer 2"... in a random order that stays the same for me across pages, with the question text, the grader information from the question, a mark field (0 to 5 for a 5-mark slot) and a comment box; no student name, ID number or group is shown.
3. Given I enter 3.5 and a comment and press "Save and next", Then `manual_mark` = 3.5, a grading history row is written, and the next ungraded answer opens.
4. Given I enter 6 for a 5-mark slot, Then I see "Mark must be between 0 and 5" and nothing is saved (Moodle: `behaviour_base::process_comment` rejects fractions outside min/max).
5. Given I grade the last pending essay of an attempt, Then that attempt's `total_mark` is computed, its state becomes `graded`, and the student's quiz result is recomputed.
6. Given my colleague saved a mark for Answer 14 after I opened it, When I save mine, Then I see "Answer 14 was graded by Dr. Hawre at 10:05 (4 / 5). Overwrite?" and nothing changes unless I confirm.

### US-3 Override any mark with a comment (P1)
As a teacher, I want to change the mark of any question in one student's attempt so that I can correct a special case (for example a short answer with an acceptable spelling).

Acceptance scenarios:
1. Given an auto-graded short answer worth 2 with `auto_mark` 0, When I set the mark to 2 with comment "Accepted spelling 'protocal'", Then `manual_mark` = 2, the attempt total and quiz result are recomputed, and the history shows old 0, new 2, my name, time and comment.
2. Given a manual override exists, When I click "Clear override", Then `manual_mark` is NULL, the mark returns to the automatic value, and the history records it.

### US-4 Regrade after fixing an answer key, with a dry run (P1)
As a teacher, I want to fix a wrong answer key and see whose marks would change before applying it so that I can correct a mistake safely.

Acceptance scenarios:
1. Given Question 7 (single choice) had key B but the right answer is C, When I save a new version 3 with key C, Then the quiz shows the banner "Question 7 has a new version. 412 finished attempts use version 2. Review regrade."
2. Given I click "Dry run" for Question 7, all attempts, Then a job on the exam queue computes new marks without saving them and shows: "Attempts checked 412. Marks change in 287 attempts: 251 up, 36 down. 9 students cross the pass mark (8 now pass, 1 now fails). 4 attempts have a manual override on Question 7 that will not change." with a downloadable list.
3. Given the dry run is less than 24 hours old and no attempt has been graded or changed since, When I click "Commit regrade", Then exactly the dry-run results are applied, each changed question gets a history row with `kind` = `regrade` and the run id, the 412 attempts now point at version 3, quiz results and the gradebook are recomputed, and affected students are notified when their grade is released.
4. Given a new version changes the number of choices from 4 to 5, When I run a dry run, Then Question 7 is listed as "Cannot regrade: the number of choices changed" and no marks are computed for it (Moodle: `qtype_multichoice_question::validate_can_regrade_with_other_version` returns `regradeissuenumchoiceschanged`).
5. Given the dry run is older than 24 hours or attempts changed since, When I click "Commit", Then the system reruns the regrade on commit and shows the new summary in the confirmation.

### US-5 Change a question's mark after the exam (P1)
As a teacher, I want to make a broken question worth 0 or change its weight so that the results reflect the exam board's decision.

Acceptance scenarios:
1. Given slot 9 is worth 2 marks and 412 attempts are graded, When I set its max mark to 0, Then every attempt's mark for slot 9 becomes 0, the sum of marks drops by 2, every result is rescaled to the quiz's max grade, and the change is logged as a regrade of kind `max_mark` with old and new values.
2. Given slot 3 goes from 1 to 2 marks, Then automatic and manual marks for slot 3 double (fractions are kept), and results are recomputed (Moodle: `structure::update_slot_maxmark` + `question_engine::set_max_mark_in_attempts`, then `recompute_all_attempt_sumgrades` and `recompute_all_final_grades`).

### US-6 See the results table (P1)
As a teacher, I want one table with each student's grade and per-question marks so that I can check the exam at a glance.

Acceptance scenarios:
1. Given 412 students with attempts and 18 without, When I open Results with "Show counted attempt only" and "Include students with no attempt", Then I see 430 rows: name, student number, group, state, started, submitted, duration, submitted by, grade out of 100, and one column per slot (Q1 ... Q40) in authored slot order, not the student's shuffled order.
2. Given a student has 3 attempts and grading method "highest", When "Show counted attempt only" is off, Then all 3 rows appear and the counted one is highlighted (ties go to the earliest attempt; Moodle: `quiz_report_grade_method_sql` highest picks the earlier attempt on equal `sumgrades`).
3. Given a question still needs grading, Then its cell shows "Needs grading" and the grade cell shows "Pending".
4. Given I filter group "Section B" and state "Needs grading", Then only matching rows show and the count reads "27 of 430".

### US-7 Export to Excel (P1)
As a teacher, I want an Excel file of the results so that I can send it to the exam committee.

Acceptance scenarios:
1. Given the current filters, When I click "Export Excel", Then I download `CS101-Midterm-grades-20270110-1145.xlsx` with sheet "Grades" (same columns as the table, numbers as numeric cells, Western digits), sheet "Info" (quiz, course, export time, filters, exported by) and, if I ticked "Include responses", sheet "Responses" (response summary and right answer per slot).
2. Given my interface language is Sorani, Then the sheets are right-to-left and headers are in Sorani; numbers and dates stay in Western digits.
3. Given more than 2,000 rows, Then the export runs on the reports queue and I get an in-app notification with a download link valid for 24 hours.

### US-8 Overall feedback by grade band (P2)
As a teacher, I want to show a message by grade band (for example 85 to 100%: "Excellent") so that students get a quick summary.

Acceptance scenarios:
1. Given bands with lower boundaries 85%, 70%, 50% and texts "Excellent", "Very good", "Pass", "Below pass", When a student's grade is 72 / 100, Then they see "Very good" when the review option "Overall feedback" is on for the current phase.
2. Given I enter boundaries 70% then 85% (increasing), When I save, Then I see "Boundaries must decrease from top to bottom" (Moodle: `feedbackerrororder`).
3. Given I change the quiz max grade from 100 to 20, Then the bands still apply by percentage (no rescale needed).

### US-9 Quiz result in the gradebook (P1)
As a teacher, I want the quiz result to appear in the gradebook automatically so that I do not copy marks by hand.

Acceptance scenarios:
1. Given max grade 100, grading method highest and attempts 60 and 75, Then the gradebook shows 75 for the quiz item.
2. Given the grade item is in `draft` release state, Then students do not see the quiz grade in the gradebook or in quiz review even if review options allow marks (032 FR-065).
3. Given I release the grade item, Then students with a final result get "Your grade for Midterm is available" (in-app, push; email digest).

### US-10 Student notified after manual grading (P2)
As a student, I want to know when my essays are graded so that I can see my final mark.

Acceptance scenarios:
1. Given the grade item is already released and the last essay of my attempt is graded at 14:00, Then at 14:30 (30 minute quiet period, in case the teacher edits again) I get "Your attempt at Midterm has been graded" (Moodle: `quiz_notify_attempt_manual_grading_completed`, default delay `notifyattemptgradeddelay` 5 hours).
2. Given the grade item is in draft, Then no notification is sent until release.

## 4. Functional requirements

### Automatic grading
- FR-001: Submitting an attempt (033) MUST dispatch `GradeAttempt` on the `exam` queue after commit; the job MUST only act on attempts in state `submitted`.
  - Moodle: `process_grade_submission()`; `task\grade_submission::execute` checks `SUBMITTED`. Moodle 5.x still grades synchronously in `process_attempt`; Kani grades on the queue (033 FR-071).
- FR-002: For each attempt question the job MUST call the type's grader from the question types spec with (version content, response, presentation) and receive a fraction; `auto_mark` = fraction x `max_mark`, rounded to 5 decimal places for storage.
- FR-003: For essays: blank or whitespace-only response (after stripping HTML) gives `auto_mark` = 0, `needs_grading` = false; otherwise `auto_mark` = NULL, `needs_grading` = true.
  - Moodle: `qbehaviour_manualgraded::process_finish` -> `gaveup` or `needsgrading`.
- FR-004: Unanswered auto-gradable questions MUST get `auto_mark` = 0.
  - Moodle: `qbehaviour_deferredfeedback::process_finish` sets `gaveup` (mark 0) when the response is not complete.
- FR-005: Description items (max mark 0) MUST be skipped.
- FR-006: After marking, the job MUST in one transaction: write all `auto_mark`/`needs_grading` values with one `UPDATE ... FROM (VALUES ...)`; insert one `attempt_question_gradings` row per question with `kind` = `auto` (batched); set `total_mark` (sum of `mark`, or NULL if any `needs_grading`), state `graded` or `needs_grading`, `graded_at`; then recompute the student's quiz result (FR-050) and fire `AttemptGraded`.
  - Moodle: `question_usage_by_activity::get_total_mark()` returns NULL when any question with max mark > 0 needs grading.
- FR-007: The job MUST use cached question version content (033 FR-032 uses a student view; grading uses `qv:{id}:full`, never sent to browsers) and MUST NOT issue per-question queries.
- FR-008: A grading failure for one question (exception in a grader) MUST NOT lose the submission: the attempt stays `submitted`, the job is retried 3 times with backoff, then the attempt is flagged "Grading failed" on the results table and the site_admin is alerted.

### Manual grading queue
- FR-010: The grading screen MUST list every slot that has at least one attempt question with `needs_grading` or with a manual mark, showing slot number, question name, counts "to grade" and "total", grouped by slot (random slots: grouped by drawn question version within the slot).
  - Moodle: `quiz_grading_report` lists questions needing grading by slot and question id.
- FR-011: Graders MUST be able to filter: needs grading (default), manually graded, all; and to choose page size 1, 5, 10 (default), 20, 50.
  - Moodle: `gradeattemptsneedsgrading`, `gradeattemptsmanuallygraded`, `gradeattemptsall`; `gradenextungraded`.
- FR-012: Default order MUST be random but stable per grader and slot (seeded by grader id, slot id); other orders: submission time; student name and student number (only when names are visible).
  - Moodle: `quiz_grading_report::DEFAULT_ORDER = 'random'`; name orders refused without `quiz/grading:viewstudentnames`.
- FR-013: The quiz MUST have `anonymous_grading` (boolean; default true for Midterm and Final presets, false for Practice). When on, the grading screen MUST show "Answer N" (N = the stable order index) and hide name, student number, group and picture for all graders.
  - Moodle: capabilities `quiz/grading:viewstudentnames` and `quiz/grading:viewidnumber`. Kani differs: a per-quiz switch, because Kani roles are not per-capability.
- FR-014: A teacher MAY reveal names for a quiz (a button "Reveal names" with confirmation); the reveal MUST be audited and MUST be refused while any essay still needs grading unless the teacher confirms "Reveal before grading is complete".
- FR-015: Each item MUST show the question text, the student's response (sanitised HTML for essays, word count), the grader information from the question version, the current mark, history, a mark input and a comment editor.
- FR-016: A manual mark MUST be a number between 0 and `max_mark` inclusive, with at most `question_decimal_places` (or 2 when unset) decimals; empty mark with a comment MUST save only the comment.
- FR-017: Saving MUST use optimistic locking on `attempt_questions.grading_revision`; a stale revision returns a conflict showing who graded it, when and with what mark (US-2 scenario 6).
- FR-018: Saving the last pending essay of an attempt MUST set `total_mark`, state `graded`, recompute the quiz result and fire `AttemptGradingCompleted`.
- FR-019: Comments MUST be shown to the student only when review options show specific feedback for the current phase (032 section 5.6) and the grade is released.
  - Moodle: `display_options::make_from_quiz` sets `manualcomment` = `feedback` setting.
- FR-020: Grading MUST be allowed only for attempts in `needs_grading` or `graded` (never `in_progress`).
  - Moodle: `process_comment` throws "Cannot manually grade a question before it is finished".

### Mark override on a single attempt
- FR-025: On the attempt review page, a grader MUST be able to set `manual_mark` on any question (auto-gradable included) with an optional comment, and to clear an override; the same validation and locking as FR-016 and FR-017 apply.
  - Moodle: `comment.php`, `question_attempt::manual_grade`.
- FR-026: Every mark change (auto, manual, override cleared, regrade, max mark, reopen reset) MUST insert an `attempt_question_gradings` row with old and new effective mark, actor, time, comment and kind.

### Regrade
- FR-030: When a question used by a quiz gets a new `ready` version, the quiz MUST show a banner per affected slot with the number of finished attempts on older versions; slots pinned to a version are excluded unless the teacher changes the pin.
- FR-031: A regrade run MUST have: scope attempts (all finished, or selected attempt ids), scope slots (all, or selected), mode `dry_run` or `commit`, target version per slot (the slot's pinned version or the latest ready version).
  - Moodle: overview report options `regrade_allattempts`, `regrade_selectedattempts`, `regrade_allquestions`, `regrade_selectedquestions`, `regrade_dryrun`, `regrade_commitregrade`; target from `qbank_helper::get_version_information_for_questions_in_attempt`.
- FR-032: Before computing, the run MUST validate each (slot, old version, target version) pair: same question type; same set of choice keys for choice types; same stem and choice keys for matching. Invalid pairs MUST be reported per slot and skipped.
  - Moodle: `question_definition::validate_can_regrade_with_other_version` (type), multichoice (number of answers), match (number of stems and choices).
- FR-033: Responses MUST map to the new version by stable choice keys (the question types spec keeps keys stable across versions); the stored `presentation` order MUST be kept.
  - Moodle: `update_attempt_state_data_for_new_version` maps `_order` answer ids by position.
- FR-034: Only attempts in `needs_grading` or `graded` MUST be regraded; `submitted` attempts are picked up by their pending `GradeAttempt` job (which uses the current version for their slots only if they were already on it); in-progress attempts keep their version and are counted in the banner.
- FR-035: A dry run MUST compute new `auto_mark` per question into `quiz_regrade_items` without changing attempts and MUST produce a summary: attempts checked, attempts changed (up, down), questions changed, mean change, result changes, pass/fail crossings (using `pass_grade`), count of questions where a manual override hides the change.
- FR-036: Committing MUST: if the latest dry run for the same scope is under 24 hours old and every affected attempt's `grading_revision` equals the one recorded, apply the stored items; otherwise recompute; then set `question_version_id` to the target version, update `auto_mark`, write history rows with `kind` = `regrade` and `regrade_run_id`, recompute `total_mark` and quiz results, and fire `QuizRegraded`.
  - Moodle: `quiz_overview_regrades` rows with `regraded` 0 (dry run) or 1; "Commit regrade" (`regradealldrydo`) reruns `regrade_attempt` for flagged attempts; runs synchronously in the request with a progress bar. Kani differs: queued, with a stored summary.
- FR-037: Manual overrides MUST be kept by regrade (the effective mark is `coalesce(manual_mark, auto_mark)`); the dry-run summary MUST list them and the commit dialog MUST offer "Also clear manual overrides on these questions" (default off).
- FR-038: Regrade jobs MUST run on the `exam` queue with lower priority than `GradeAttempt` and MUST process attempts in chunks of 200 with one bulk UPDATE per chunk; progress MUST be visible (percentage) and the run MUST be resumable after a worker restart.
- FR-039: Only one regrade run per quiz MAY be running at a time; a second request waits or is refused with "A regrade is already running (63%)".
- FR-040: Changing a slot's `max_mark` after attempts exist MUST rescale `max_mark`, `auto_mark` and `manual_mark` of every attempt question of that slot by new / old (when old > 0; when old = 0, auto marks are recomputed from the grader and manual marks cleared with a warning), recompute totals and results, and log a regrade run of kind `max_mark`.
- FR-041: Changing the quiz `max_grade` MUST recompute quiz results only (attempt raw marks are unchanged).
  - Moodle: `grade_calculator::update_quiz_maximum_grade` rescales `quiz_grades` and `quiz_feedback`.

### Quiz result (final grade per student)
- FR-050: `RecomputeQuizResult(quiz, user)` MUST compute the result with section 5.2 and upsert `quiz_results`, firing `QuizResultChanged` only if `points` or `status` changed.
  - Moodle: `grade_calculator::recompute_final_grade` and `compute_final_grade_from_attempts`; writes `quiz_grades`, then `quiz_update_grades`.
- FR-051: A bulk `RecomputeAllQuizResults(quiz)` MUST compute all students in one SQL statement (window functions) and upsert in one statement; used after regrade, max grade or grade method changes.
  - Moodle: `recompute_all_final_grades` (single SQL per grade method).
- FR-052: Deleting or reopening an attempt MUST recompute the student's result; if no counted attempt remains, the result row MUST be deleted (gradebook shows no grade).
- FR-053: Preview attempts MUST never affect results.

### Gradebook integration
- FR-060: A graded quiz (`max_grade` > 0) MUST have exactly one gradebook item with `source_type` = `quiz` (gradebook spec `grade_items.quiz_id`), created with the quiz and updated when `max_grade` or `pass_grade` change (max points = `max_grade`, pass points = `pass_grade`).
  - Moodle: `quiz_grade_item_update`.
- FR-061: The gradebook MUST read the quiz mark from `quiz_results.points` (gradebook design: activity marks are not copied); `QuizResultChanged` MUST trigger the gradebook's recompute job for that student and a `grade_events` history row.
- FR-062: Results with status `pending` or `provisional` MUST be exposed to the gradebook as such (shown "Needs grading" / with a marker), never as 0.
- FR-063: A gradebook override of the quiz item MUST NOT be changed by quiz recomputation; the results table MUST show both values with "Overridden in gradebook".
- FR-064: When the grade item is locked (finalised), quiz recomputation MUST still update `quiz_results` but the gradebook MUST keep the locked value and show "Quiz result changed after locking" to the teacher (gradebook spec decides the workflow).
  - Moodle: `quiz_grade_item_update` asks `confirm_regrade` when the grade item is locked.

### Results table
- FR-070: The results table MUST show one row per attempt (or per student with "counted attempt only"), with columns: name, student number, group(s), state, started, submitted, duration, submitted by, reopened count, grade (scaled to `max_grade`), and one column per slot in authored slot order with the mark or "Needs grading" / "-" (not answered).
- FR-071: Filters: group (respecting group mode and the viewer's groups), state, counted only, include students without attempts, regraded in the last run, needs grading, overridden marks; free-text search on name and student number.
  - Moodle: overview report `attemptsonly`, `noattemptsonly`, `allattempts`, `optonlyregradedattempts`, `showdetailedmarks`.
- FR-072: The table MUST be server-side paginated (50, 100, 500 per page) and sortable by name, student number, grade, submitted, duration and any slot column.
- FR-073: The counted attempt MUST be highlighted per section 5.2 (highest: ties to the earliest; first; last; average: all attempts contribute).
- FR-074: Clicking a row MUST open the attempt review (teacher view shows everything, 032 FR-066) with mark overrides (FR-025), attempt events timeline (033 `attempt_events`) and late responses (033 FR-095).
- FR-075: Bulk actions from the table: regrade selected attempts (teacher), delete selected attempts (teacher, 033 FR-100), reopen (single row, 033 FR-096).
- FR-076: Summary strip above the table: attempts finished, needs grading, average, median, highest, lowest, pass rate (if `pass_grade`), computed in one aggregate query.

### Export
- FR-080: Export MUST produce XLSX (default) or CSV with the current filters and sort; sheets "Grades", "Info", and optionally "Responses" (per slot: response summary text and the right-answer summary from the question types spec).
- FR-081: XLSX MUST be streamed with OpenSpout (no full in-memory sheet); up to 2,000 rows synchronously, above that on the `reports` queue with a signed download link valid 24 hours.
- FR-082: Numbers MUST be numeric cells with the quiz's decimal places as cell format; dates in the university time zone as date cells; Western digits; sheet direction right-to-left when the exporting user's locale is Arabic, Sorani or Badini.
- FR-083: Filename MUST be `{course_short_name}-{quiz_name_slug}-grades-{YYYYMMDD-HHmm}.xlsx` (and `-responses` when only responses are exported).
  - Moodle: `quiz_report_download_filename` = course short name - quiz name - report.
- FR-084: Every export MUST be audited (who, filters, row count, with or without responses).

### Overall feedback
- FR-090: A quiz MAY have up to 10 overall feedback bands, each with a lower boundary in percent and per-locale feedback text; the top band applies up to and including 100%, the lowest band's boundary is 0%.
- FR-091: Boundaries MUST be strictly decreasing, each strictly between 0 and 100 (except the implicit 0 of the last band), entered as percent or as points (converted using `max_grade`).
  - Moodle: `mod_form::validation` `feedbackerrorboundaryformat`, `feedbackerrorboundaryoutofrange`, `feedbackerrororder`, `feedbackerrorjunkinboundary`.
- FR-092: The band for a grade g (out of `max_grade`) is the band with the highest lower boundary b such that `100 x max(g, 0) / max_grade >= b`.
  - Moodle: `quiz_feedback_record_for_grade` (`mingrade <= grade < maxgrade`, negative grades clamped to 0).
- FR-093: Ungraded quizzes (`max_grade` = 0) MUST allow only one band (shown to everyone who finishes).
  - Moodle: `mod_form` disables boundaries when `grade` = 0.
- FR-094: Overall feedback MUST be shown only when the review option `show_overall_feedback` is on for the current phase and the result is final.

### Notifications after grading
- FR-100: When the grade item is released and an attempt becomes `graded` through manual grading, the student MUST be notified after a 30 minute quiet period (cancelled and restarted if the teacher changes another mark of the same attempt).
  - Moodle: `quiz_notify_attempt_manual_grading_completed` scheduled task, `notifyattemptgradeddelay` default 5 hours, skipped while `manualcomment` review is hidden.
- FR-101: When a regrade or max mark change changes a released result, the student MUST be notified: "Your mark for Midterm changed from 14 to 15 after a correction to question 7."
- FR-102: Release notifications themselves belong to the gradebook spec.

### AI helper boundary
- FR-110: If the paid AI helper suggests essay marks (later), suggestions MUST be displayed as drafts next to the mark field and MUST NOT be saved as `manual_mark` without a grader pressing Save; history rows record `kind` = `manual` with `ai_suggested` = true in the comment metadata.

## 5. Business rules and calculations

### 5.1 Marks
```
auto_mark      = fraction x max_mark                     (fraction from the type grader, in [min_fraction, 1])
mark           = coalesce(manual_mark, auto_mark)        (generated column)
total_mark     = sum(mark) over attempt questions        if no question has needs_grading, else NULL
grade (points) = total_mark x quizzes.max_grade / quizzes.sum_marks    if sum_marks >= 0.000005, else 0
display        = round(grade, decimal_places); question marks round(mark, question_decimal_places or decimal_places)
```
Moodle: `quiz_rescale_grade`, `grade_calculator::ALMOST_ZERO`, `display_options::markdp`.
Negative marks are possible only if the question types spec allows negative fractions; totals are clamped at 0 for the quiz grade (open question 2).

### 5.2 Quiz result from attempts
Let A = the student's non-preview attempts in states `submitted`, `needs_grading`, `graded` (finished attempts); G = attempts in A with `total_mark` not NULL.

| Grade method | Counted attempt(s) | points | status |
| --- | --- | --- | --- |
| highest | the attempt in G with the highest `total_mark`; tie: lowest `number` | its grade | `provisional` if any attempt in A is not in G, else `final`; `pending` if G empty |
| average | all of G | mean of grades over G | `provisional` if A has attempts not in G, `pending` if G empty |
| first | the attempt in A with the lowest `number` | its grade | `pending` if that attempt is not in G, else `final` |
| last | the attempt in A with the highest `number` | its grade | `pending` if that attempt is not in G, else `final` |

If A is empty: no result row.
Moodle: `compute_final_grade_from_attempts` (first/last over finished attempts including abandoned with NULL `sumgrades`; average ignores NULL; highest compares with `>`), `quiz_report_grade_method_sql` (ties to the earlier attempt). Kani differs: an explicit `status` so "needs grading" never shows as 0 in the gradebook.

### 5.3 Attempt grading states
```mermaid
stateDiagram-v2
    submitted --> graded: GradeAttempt, no essay pending
    submitted --> needs_grading: GradeAttempt, at least one non-blank essay
    needs_grading --> graded: last pending essay marked
    graded --> needs_grading: regrade clears a manual mark on an essay (only if teacher chose "clear overrides")
    graded --> in_progress: reopen (033)
    needs_grading --> in_progress: reopen (033)
```

### 5.4 Regrade run lifecycle
```mermaid
stateDiagram-v2
    [*] --> queued
    queued --> running
    running --> dry_run_ready: mode dry_run
    running --> committed: mode commit
    dry_run_ready --> running: commit requested and stale (recompute)
    dry_run_ready --> committed: commit requested and fresh (apply stored items)
    dry_run_ready --> expired: older than 24 hours
    running --> failed: error after 3 retries
```
Freshness test for commit: `now - finished_at < 24 h` and for every item, `attempt_questions.grading_revision` = `quiz_regrade_items.grading_revision_seen`.

### 5.5 Pass/fail crossing in dry run
`crossed_up` = old grade < `pass_grade` <= new grade; `crossed_down` = old grade >= `pass_grade` > new grade (computed on quiz results, not single attempts).

### 5.6 Grading throughput budget
- 50 submits per second produce 50 `GradeAttempt` jobs per second; each job: 1 SELECT (attempt questions), graders in memory, 1 bulk UPDATE, 1 bulk INSERT history, 1 UPDATE attempt, 1 result upsert = 5 statements, target under 40 ms; 8 exam workers handle about 200 jobs per second.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Manual grading of essays, mark overrides | teacher; assistant if `assistants_can_grade` (own groups if group mode is separate and not `assistants_see_all_groups`); site_admin | course |
| Reveal names in anonymous grading | teacher; site_admin | course |
| Regrade (dry run, commit), change slot max mark after attempts | teacher; site_admin | course |
| View results table and attempt reviews of others | teacher; assistant (own groups rule as above); org_manager (read-only); site_admin | course; org unit |
| Export results | teacher; assistant (rows they can see); org_manager; site_admin | course; org unit |
| Edit overall feedback bands | teacher; site_admin | course |
| See own marks, comments, overall feedback | student (when review options and release allow) | own |

Moodle: `mod/quiz:grade` (teacher and editing teacher), `mod/quiz:regrade` (cloned from grade, so non-editing teachers can regrade by default; Kani restricts to teacher), `mod/quiz:viewreports`, `quiz/grading:viewstudentnames`, `quiz/grading:viewidnumber`.

## 7. Data model

Columns `auto_mark`, `manual_mark`, `mark`, `needs_grading`, `total_mark`, `graded_at` are defined in 033 (`attempt_questions`, `quiz_attempts`). This spec adds:

### Additions to existing tables
| Table | Column | Type | Notes |
| --- | --- | --- | --- |
| attempt_questions | grading_revision | integer NOT NULL DEFAULT 0 | incremented on every mark change; optimistic lock |
| attempt_questions | manual_comment | text NULL | sanitised HTML, max 5,000 characters |
| attempt_questions | manual_graded_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| attempt_questions | manual_graded_at | timestamptz NULL | |
| attempt_questions | needs_review_if_changed | boolean NOT NULL DEFAULT false | set by reopen (033 FR-097) |
| quizzes | anonymous_grading | boolean NOT NULL DEFAULT true | preset-driven (032) |
| quizzes | names_revealed_at | timestamptz NULL | |

CHECK on attempt_questions: `manual_mark IS NULL OR (manual_mark >= 0 AND manual_mark <= max_mark)`.

### attempt_question_gradings (append-only history)
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| attempt_question_id | bigint NOT NULL FK attempt_questions(id) ON DELETE CASCADE | snapshot also kept in audit on attempt delete |
| kind | text NOT NULL CHECK in ('auto','manual','override_cleared','regrade','max_mark','reopen_reset','late_accepted') | |
| old_mark | numeric(10,5) NULL | effective mark before |
| new_mark | numeric(10,5) NULL | effective mark after |
| old_auto_mark, new_auto_mark | numeric(10,5) NULL | |
| question_version_id | bigint NOT NULL FK question_versions(id) ON DELETE RESTRICT | version graded against |
| comment | text NULL | |
| actor_id | bigint NULL FK users(id) ON DELETE SET NULL | NULL = system |
| regrade_run_id | bigint NULL FK quiz_regrade_runs(id) ON DELETE SET NULL | |
| metadata | jsonb NOT NULL DEFAULT '{}' | e.g. {"ai_suggested": true}; JSONB justified: rare optional flags |
| created_at | timestamptz NOT NULL DEFAULT now() | |

Index `(attempt_question_id, created_at)`. Expected size: about 1.1 rows per attempt question (auto) plus manual and regrade rows; 130,000 rows per 3,000-student exam. Partition later if needed.

### quiz_regrade_runs
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | |
| kind | text NOT NULL CHECK in ('version','max_mark','manual') | |
| mode | text NOT NULL CHECK in ('dry_run','commit') | |
| status | text NOT NULL CHECK in ('queued','running','dry_run_ready','committed','expired','failed') | |
| scope_attempt_ids | bigint[] NULL | NULL = all finished attempts |
| scope_slot_ids | bigint[] NULL | NULL = all slots |
| target_versions | jsonb NOT NULL DEFAULT '{}' | {slot_id: version_id}; JSONB justified: small map captured at run time |
| clear_manual_overrides | boolean NOT NULL DEFAULT false | |
| summary | jsonb NULL | counts in 5.5 / FR-035; JSONB justified: report payload |
| skipped_slots | jsonb NOT NULL DEFAULT '[]' | [{slot_id, reason_code}] |
| progress_done, progress_total | integer NOT NULL DEFAULT 0 | |
| based_on_run_id | bigint NULL FK quiz_regrade_runs(id) ON DELETE SET NULL | commit of a dry run |
| requested_by | bigint NOT NULL FK users(id) ON DELETE RESTRICT | |
| created_at, started_at, finished_at | timestamptz | |

Unique partial index `(quiz_id) WHERE status IN ('queued','running')` (one running regrade per quiz).

### quiz_regrade_items
| Column | Type | Notes |
| --- | --- | --- |
| run_id | bigint NOT NULL FK quiz_regrade_runs(id) ON DELETE CASCADE | |
| attempt_question_id | bigint NOT NULL FK attempt_questions(id) ON DELETE CASCADE | PK (run_id, attempt_question_id) |
| attempt_id | bigint NOT NULL | for grouping (no FK; covered by attempt_question) |
| old_auto_mark | numeric(10,5) NULL | |
| new_auto_mark | numeric(10,5) NULL | |
| has_manual_override | boolean NOT NULL | |
| grading_revision_seen | integer NOT NULL | freshness check |

Only rows where the effective or automatic mark changes are stored (Moodle stores only changed fractions in `quiz_overview_regrades`). Index `(run_id, attempt_id)`.

### quiz_results
| Column | Type | Notes |
| --- | --- | --- |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | PK (quiz_id, user_id) |
| user_id | bigint NOT NULL FK users(id) ON DELETE RESTRICT | |
| points | numeric(8,3) NULL | scaled to `max_grade`; NULL when status `pending` |
| raw_mark | numeric(10,5) NULL | |
| status | text NOT NULL CHECK in ('final','provisional','pending') | |
| counted_attempt_id | bigint NULL FK quiz_attempts(id) ON DELETE SET NULL | NULL for average |
| finished_attempts | smallint NOT NULL | |
| feedback_band_id | bigint NULL FK quiz_feedback_bands(id) ON DELETE SET NULL | |
| updated_at | timestamptz NOT NULL DEFAULT now() | |

CHECK `status = 'pending' OR points IS NOT NULL`. Index `(user_id)`. Replaces Moodle `quiz_grades` (which had no FK on `userid`). The gradebook view reads `points` and `status`.

### quiz_feedback_bands
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | |
| min_percent | numeric(7,4) NOT NULL CHECK (min_percent >= 0 AND min_percent < 100) | UNIQUE (quiz_id, min_percent) |
| feedback | jsonb NOT NULL | per-locale sanitised HTML; JSONB justified: translatable text |

Rule: the band with `min_percent` = 0 must exist when any band exists (Action check). Percent instead of Moodle's absolute `mingrade`/`maxgrade` means no rescale when `max_grade` changes.

### Classes (conventions)
- Actions: `GradeAttempt`, `SaveManualMark`, `ClearManualMark`, `RevealGraderNames`, `StartRegradeRun`, `ExecuteRegradeRun`, `RescaleSlotMarks`, `RecomputeQuizResult`, `RecomputeAllQuizResults`, `ExportQuizResults`, `SaveFeedbackBands`.
- Query Builders: `AttemptQuestionQuery::needingGrading($slot)`, `QuizResultQuery`, `ResultsTableQuery` (one query with window functions for counted attempt and a `jsonb_object_agg` per row for slot marks).
- DTOs: `ManualMarkData`, `RegradeRequestData`, `RegradeSummaryData`, `ResultsRowData`, `ResultsFilterData`, `FeedbackBandData`.
- Jobs: `GradeAttempt` (exam), `ExecuteRegradeRun` (exam, low priority), `ExportQuizResults` (reports), `NotifyAttemptGraded` (notifications, delayed 30 min, unique per attempt).

## 8. Events, notifications and audit

| Domain event | Notified | Channel | Audit |
| --- | --- | --- | --- |
| `AttemptGraded` (auto) | none | | none per attempt (history rows suffice); counts in metrics |
| `QuestionManuallyGraded` | none immediately | | `audit_events` `quiz.question_manually_graded` (attempt, slot, old, new) |
| `AttemptGradingCompleted` | student after 30 min quiet period if released | in-app, push, email | `audit_events` |
| `ManualMarkCleared` | none | | `audit_events` |
| `GraderNamesRevealed` | none | | `audit_events` `quiz.grader_names_revealed` |
| `RegradeDryRunCompleted` | requesting teacher | in-app | `audit_events` with summary |
| `QuizRegraded` (commit) | requesting teacher; students whose released result changed | in-app, email (students also push) | `audit_events` with run id and summary |
| `SlotMaxMarkRescaled` | as `QuizRegraded` | | `audit_events` |
| `QuizResultChanged` | none directly (gradebook decides) | | `grade_events` row (gradebook spec) |
| `QuizResultsExported` | none | | `audit_events` (filters, rows, responses yes/no) |
| `AttemptGradingFailed` | site_admins, teacher | in-app, email | `audit_events` |

## 9. Interface notes

- Results screen: summary strip, filter bar (chips on phones), table with sticky name column; slot columns scroll horizontally; cells colour-coded with icons and text (never colour alone). Classic style: dense table like Moodle's Grades report inside the course layout. Modern style: the same table with a card summary on top and a command palette action "Export Excel".
- Manual grading: list of slots; grading page with the question at the top (collapsible), one answer card per item, mark input with stepper, comment editor, "Save and next". Phone: one answer per screen with swipe-free Next button (no gesture-only actions). Anonymous badge "Anonymous grading" at the top.
- Regrade: banner on the quiz page; regrade dialog with scope choices; dry-run result page with summary cards and a table of changed students (old, new, change) that can be exported; "Commit regrade" button with the confirmation text containing the counts.
- Overall feedback editor: rows of boundary (percent) + feedback text with a locale switcher; live preview "A grade of 72 shows: Very good".
- RTL: tables mirror (name column at the start edge); numeric columns stay left-to-right internally with Western digits in all 5 locales; Excel sheets set right-to-left for Arabic, Sorani and Badini.
- Student review: marks and feedback appear only as allowed (032); "Your grade: 75.00 / 100" with overall feedback text below.

## 10. Performance and Octane notes

- Results table: 1 query for the page of rows (window function `row_number() over (partition by user_id order by ...)` for counted attempt; slot marks aggregated as `jsonb_object_agg(slot_id, mark)`), 1 count query, 1 summary aggregate, 1 slots query; no N+1 at any page size. Target p95 < 400 ms for 3,000 attempts x 40 slots.
- Index support: `attempt_questions (attempt_id, position)` unique, `quiz_attempts (quiz_id, state)`, `quiz_results (quiz_id, user_id)` PK.
- Grading queue counts: one grouped query over the partial index `(slot_id) WHERE needs_grading`.
- Export: cursor (`lazyById`, chunk 1,000) streamed into OpenSpout; memory under 64 MB for 10,000 rows.
- Regrade: chunks of 200 attempts; per chunk 1 SELECT, graders in memory, 1 bulk UPDATE, 1 bulk INSERT; 3,000 attempts x 40 questions in under 2 minutes; runs on the exam queue at low priority and refuses to start while the same quiz has attempts in progress unless the teacher confirms.
- `RecomputeAllQuizResults`: single `INSERT ... SELECT ... ON CONFLICT DO UPDATE` statement.
- Octane: grader classes are stateless; no static caches of question content; cached content comes from Redis per call.

## 11. Edge cases

- Essay with only an image or only spaces in HTML: whitespace after stripping tags counts as blank; an image-only answer counts as non-blank (needs grading).
- Teacher changes `max_mark` of an essay slot while answers are half graded: manual marks rescale; graders see the new range.
- Regrade while some attempts are still `submitted` (grading queue backlog at the deadline): those are excluded from the run and graded by their own job against their stored version; the banner keeps counting attempts not on the target version.
- Question hidden in the bank after the exam: regrade target must be a `ready` version; hidden versions can still be graded against for existing attempts.
- Random slot where students drew different questions: regrade applies per drawn question version; the dry-run summary groups by question.
- Grading method changed from highest to last after results were released: all results recomputed; affected released results notify students (FR-101).
- Student deleted from the course after grading: results kept; table shows "(not enrolled)" with a filter to hide.
- Two teachers commit regrades on the same quiz at once: the unique running-run index refuses the second.
- Gradebook item locked by finalisation (grade submission to SIS done): quiz results update but the gradebook keeps the locked value and flags the difference (FR-064).
- Overall feedback text missing in the student's locale: fall back to the course language, then English.
- A student with 0 finished attempts but one in progress: no result row; table shows state "In progress".
- `sum_marks` becomes 0 because all slots set to max mark 0: grades are 0, the teacher is warned before saving.
- Very large comment pasted from Word: sanitised; capped at 5,000 characters with a counter.

## 12. Out of scope for v1

- Item statistics (facility index, discrimination index, standard deviation, Cronbach's alpha-style coefficient of internal consistency, response analysis): later, as a batch job over `attempt_questions` with real FKs (Moodle `quiz_statistics`, `question_statistics` keyed by `hashcode`).
- A separate Responses report screen (v1 includes responses in the Excel export).
- Grade distribution chart in the results page (Moodle overview chart): P3.
- Rubrics or marking guides for essays (later spec, needed by the AI essay helper).
- Multiple markers and moderation for quiz essays.
- AI essay grading suggestions (paid service, later; boundary in FR-110).
- Multiple grade items per quiz (Moodle 4.4 `quiz_grade_items`).

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `quiz_grades` (quiz, userid, grade) | `quiz_results` recomputed from imported attempts; imported `grade` kept in the import report for comparison (difference > 0.01 flagged) |
| `quiz_attempts.sumgrades` | `quiz_attempts.total_mark` |
| last graded step per `question_attempts` (`fraction` x `maxmark`, state `graded*`) | `attempt_questions.auto_mark` |
| manual grading steps (`mangr*` states, step data `-mark`, `-maxmark`, `-comment`) | `manual_mark` (= `-mark`, scaled if `-maxmark` differs from the slot max), `manual_comment`, `manual_graded_by` (step `userid`), `manual_graded_at`; one `attempt_question_gradings` row of kind `manual` per manual step |
| state `needsgrading` | `needs_grading` = true |
| `quiz_overview_regrades` | not imported (transient) |
| `quiz_feedback` (feedbacktext, mingrade, maxgrade in points) | `quiz_feedback_bands` with `min_percent` = 100 x mingrade / quiz.grade; text into the course language key |
| `quiz_statistics`, `question_statistics`, `question_response_analysis` | not imported (recomputed later when statistics exist) |

## 14. Open questions

1. Should assistants be allowed to regrade? Moodle allows non-editing teachers by default (`mod/quiz:regrade` cloned from `mod/quiz:grade`). Guess: no; regrade changes many grades at once.
2. Negative marking: if the question types spec allows negative fractions (Moodle multichoice allows them), should a quiz total below 0 be clamped to 0? Moodle clamps only for feedback bands. Guess: clamp the quiz grade at 0.
3. Anonymous grading default: on for Midterm and Final presets. Should it be university-wide mandatory for final exams? Confirm with the pilot exam committee.
4. Quiet period before "graded" notifications: 30 minutes (Moodle default is 5 hours). Guess; confirm.
5. Should the Excel export include student emails? Default no (privacy); student number only. Confirm with the registrar.
6. Should committing a regrade after grades were submitted to the SIS be blocked, or allowed with a warning and a resubmission workflow? Depends on the gradebook finalisation spec.
