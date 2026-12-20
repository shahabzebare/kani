# Gradebook

Spec ID: 040 | Status: Draft | Version scope: v1 | Depends on: 001, 002, 003, 010, 020/021 (assignment marks), 034 (quiz marks), 060 (audit log)

## 1. Summary

The gradebook collects every mark a student gets in a course (assignments, quizzes and manual items such as a paper final exam), groups them into categories, and computes category totals and a course total out of the course maximum (default 100). A category is either **weighted %** ("Coursework 40%, Final 60%") or **points** ("marks add up"). Teachers enter and override marks in a spreadsheet-like grader view; every change is kept in an append-only history with a reason where it matters. Students see only released items, with a clearly labelled running total. Totals are recomputed by a queued job after every change; there is no "needs update" flag.

## 2. Users and roles

| Role | What they do in the gradebook |
| --- | --- |
| teacher | Builds the gradebook (categories, items, weights, pass mark, letter scheme choice if allowed), enters marks, overrides, excludes, releases, locks, reads history |
| assistant | Views the grader view; enters marks and overrides only when the course switch `assistants_can_grade` is on; limited to own groups when the course uses separate groups |
| student | Sees own released marks, feedback, category and course totals, letter and pass/fail |
| org_manager | Read-only grader view and history for courses in their org unit (dean, head of department) |
| registrar | Manages university letter schemes; reads any gradebook and history |
| site_admin | Everything the registrar can do, plus gradebook site settings |
| guest | No access |

`org_viewer` (quality assurance) and course `viewer` (external examiner), defined in `docs/moodle-research/database/01-users-roles-enrolment.md`, get the same read-only access as org_manager and no student identities for `viewer` unless the course allows it.

## 3. User stories

### US-1 Build the standard 40/60 gradebook (P1)
As a teacher, I want to create a "Coursework" category worth 40% and a "Final exam" item worth 60% so that the course total matches the college's rule.

Acceptance scenarios
1. Given a new course with the default gradebook (root category, weighted, max 100), When I add category "Coursework" (mode points, weight 40) and manual item "Final exam" (max 60, weight 60, role final_exam) under the root, Then the setup screen shows Coursework 40% (40.00 points of 100) and Final exam 60% (60.00 points of 100).
2. Given Coursework contains Quiz 1 (max 10), Quiz 2 (max 10), Midterm (max 15), Report (max 5), When I open setup, Then Coursework shows "items add up to 40" and each item shows its share of the course total: Quiz 1 10.00, Quiz 2 10.00, Midterm 15.00, Report 5.00.
3. Given Coursework items add up to 50 instead of 40, When I open setup, Then a notice says "Coursework items add up to 50; they are scaled to 40% of the course total", and nothing is blocked.
4. Given the root already has 2 levels of categories below it, When I try to add a third level, Then the request is rejected with "Categories can be nested at most 2 levels".

### US-2 Activities appear in the gradebook automatically (P1)
As a teacher, I want each graded assignment and quiz to appear as a grade item so that I do not retype marks.

Acceptance scenarios
1. Given I create assignment "Report" with max points 5, When it is saved, Then a grade item "Report" (source assignment, max 5) is created in the root category (or the category chosen on the assignment form) in the same transaction.
2. Given the student's assignment grade is 4 with a 10% late penalty (final_points 3.5), When I open the grader view, Then the cell shows 3.50 with a late marker and tooltip "4.00 - 10% late penalty".
3. Given a quiz with grading method "highest" and quiz_results.grade 7.25 for a student, When I open the grader view, Then the Quiz 1 cell shows 7.25 and is not stored a second time in the gradebook.
4. Given I change the assignment's max points from 5 to 10, When the assignment is saved, Then the grade item max becomes 10 (activity items cannot have their max edited in the gradebook) and a course recompute job is queued.

### US-3 Enter paper-exam marks quickly (P1)
As a teacher, I want to type or paste 120 final exam marks into one column so that I finish in minutes.

Acceptance scenarios
1. Given the manual item "Final exam" (max 60), When I type 39 in Ahmad's cell and press Enter, Then the mark is saved, focus moves to the next student, and Ahmad's course total updates to 69.00 within 2 seconds.
2. Given the keyboard input "٣٩" (Eastern Arabic digits), When saved, Then the stored value is 39 and it displays as "39.00".
3. Given I type 61 for an item with max 60, When I press Enter, Then the cell shows the error "Maximum is 60" and nothing is saved (no silent capping).
4. Given I paste a 120-row column copied from Excel into the Final exam column, When the preview shows 118 valid rows and 2 errors ("abc" on row 14, "75" above max on row 90), Then I can fix the 2 cells or save the 118 valid rows; all saved rows share one `request_id` in the history.
5. Given another teacher saved Ahmad's Final exam mark after I loaded the page, When I save my value, Then I get a conflict message showing their value and mine, and nothing is overwritten until I choose.

### US-4 Override an activity mark with a reason (P1)
As a teacher, I want to override a quiz mark and record why so that appeals are traceable.

Acceptance scenarios
1. Given Sara's Quiz 1 activity mark is 6.00, When I override it to 7.00 with reason "Question 4 answer key was wrong", Then the cell shows 7.00 with an override marker and the tooltip "Activity mark 6.00, overridden to 7.00 by <teacher> on 2027-01-12: Question 4 answer key was wrong".
2. Given I try to override without a reason, or with a reason shorter than 5 characters, Then the save is rejected with "A reason is required".
3. Given the quiz is later regraded and Sara's activity mark becomes 7.50, When I open the grader view, Then the cell still shows 7.00 and a warning "Activity mark changed to 7.50 after your override" appears, and the teacher gets an in-app notification.
4. Given I choose "Remove override" with reason "Regrade done", Then the cell shows the activity mark 7.50 again and both events are in the history.
5. Given a category total or course total cell, When I try to edit it, Then editing is not offered (totals cannot be overridden).

### US-5 Exclude a mark for an excused student (P1)
As a teacher, I want to exclude one student's midterm with a reason so that a medical absence does not count as zero.

Acceptance scenarios
1. Given Ali's Coursework (weighted mode) has Quiz 1 w1 = 8/10, Quiz 2 w1, Midterm w2 = 12/20, When I exclude Quiz 2 for Ali with reason "Medical report 2027-01-05", Then Ali's Coursework percent is (1 x 0.8 + 2 x 0.6) / 3 = 66.667% and the Quiz 2 cell shows "Excluded".
2. Given an excluded entry, When it is shown to Ali, Then he sees "Excluded" (not 0 and not empty) and the reason is not shown to him unless the teacher ticks "show reason to student".
3. Given I exclude without a reason, Then the save is rejected.

### US-6 Release marks when ready (P1)
As a teacher, I want each item hidden until I release it, or released automatically at a date, so that students see coursework before the final but not the final before the committee meets.

Acceptance scenarios
1. Given a new manual item, When it is created, Then its release state is `hidden` and students do not see the item at all.
2. Given I set Midterm to `scheduled` with release at 2027-01-20 09:00 Asia/Baghdad, When the scheduler runs at 09:00 that day, Then the state becomes `released`, a `released` event is written with actor "system", and the 87 enrolled students get an in-app and push notification "Midterm marks are available".
3. Given I click "Release now" on Quiz 1, Then students see Quiz 1 immediately and the student totals are recomputed from released items only.
4. Given I set release at a past time, Then the item is released immediately (same as "Release now").
5. Given an assignment whose teacher clicked "Release grades" on the assignment page, Then the gradebook item is `released` (one release state, shared by both screens).

### US-7 See my grades as a student (P1)
As a student, I want to see my marks, feedback and a total that does not mislead me so that I know where I stand.

Acceptance scenarios
1. Given Quiz 1 (9/10) and Midterm (14/15) are released and Quiz 2, Report and Final exam are not, When I open My grades for the course, Then I see Quiz 1 9.00 / 10, Midterm 14.00 / 15, and the course total "So far: 92.00% (based on 2 of 5 items)"; unreleased items are not listed.
2. Given all 5 items are released and Report is empty, When I open the page, Then I see "So far: X" and "If ungraded items count as 0: Y" side by side (both labelled), and Report shows "Not graded".
3. Given the course is finalised (spec 041), Then I see only the official total, letter and Pass/Fail, labelled "Final result".
4. Given my phone is set to Sorani, Then labels are in Sorani, layout is right-to-left, and all numbers use Western digits.

### US-8 Spreadsheet grader view (P1)
As a teacher, I want a fast grid of students by items with totals so that I can check and edit the whole class.

Acceptance scenarios
1. Given a course with 300 students and 30 items, When I open the grader view, Then the first 100 rows render in under 1.5 s (p95, server time under 300 ms) and the rest load on scroll.
2. Given the course uses separate groups and I am an assistant in group B, When I open the grader view, Then I see only group B students and any attempt to save a mark for a group A student returns 403.
3. Given I collapse "Coursework", Then only the Coursework total column shows; the choice is remembered per user and course.
4. Given a recompute job is running, Then the header shows "Updating totals..." and, when done, "Totals updated 10:42".

### US-9 Pass mark and letters (P1)
As a teacher, I want the course total to show a letter band and Pass/Fail using the university scheme so that results match the regulations.

Acceptance scenarios
1. Given the university default scheme (Excellent 90, Very good 80, Good 70, Medium 60, Acceptable 50, Fail 0; rounding half-up to 0 decimals) and pass percent 50, When Ahmad's final percent is 69.00, Then his official total is 69, band "Medium", Pass.
2. Given Hana's final percent is 49.50, When results are computed, Then her official total is 50 (half-up), band "Acceptable", Pass; with a scheme whose rounding is `none` the result would be 49.50, Fail.
3. Given an item "Lab report" with pass points 3 of 5, When Hana has 2.5, Then her cell shows a "below pass" marker (items never decide the course Pass/Fail in v1).

### US-10 Grade history (P1)
As a teacher or registrar, I want every change to a mark with who, when, old value, new value and reason so that disputes can be settled.

Acceptance scenarios
1. Given Sara's Quiz 1 was set by the quiz to 6.00, overridden to 7.00, then the override removed, When I open history filtered by Sara and Quiz 1, Then I see 3 rows in time order with source (quiz, gradebook, gradebook), actor, old and new value and reasons.
2. Given I tick "Revised only", Then only rows where an existing value changed are shown.
3. Given anyone (including site_admin) tries to update or delete a history row, Then the database refuses (privilege and trigger) and the attempt is logged.

### US-11 Change an item's maximum safely (P1)
As a teacher, I want to choose whether existing marks keep their points or keep their percentage when I change a manual item's max so that nothing changes silently.

Acceptance scenarios
1. Given manual item "Lab" max 10 with 40 marks entered, When I change max to 20, Then I must choose "Keep points (6 stays 6/20)" or "Rescale (6/10 becomes 12/20)"; saving without a choice is rejected.
2. Given I choose "Keep points" and some marks would exceed the new max (e.g. max lowered to 5 and a mark is 6), Then the change is rejected listing the affected students.
3. Given I choose "Rescale", Then each changed entry gets a `max_rescaled` event with old and new points and one shared `request_id`.

### US-12 Lock an item (P1)
As a teacher, I want to lock the Final exam column after entry so that nobody (including a quiz regrade) changes it by accident.

Acceptance scenarios
1. Given Final exam is locked, When anyone tries to save a mark in it, Then the save is rejected with "Item is locked".
2. Given a locked quiz item, When the quiz is regraded, Then the gradebook keeps showing the marks as they were at lock time (the locked values are frozen in `grade_item_lock_values`) and shows "Activity marks changed after lock" to the teacher.
3. Given I set "Lock at" 2027-02-01 00:00, When the scheduler passes that time, Then the item is locked and a `locked` event is written by "system".
4. Given I unlock with reason "Late medical exam", Then the item accepts changes again and the event is in the history.

### US-13 Import marks from a spreadsheet file (P2)
As a teacher, I want to upload an XLSX or CSV file of marks matched by student number so that I can reuse the sheet I already keep.

Acceptance scenarios
1. Given a file with columns "Student number", "Midterm", "Final", When I upload it, Then I map "Midterm" to item Midterm and "Final" to item Final exam, and the preview lists per row: matched student, old value, new value, error.
2. Given 3 student numbers are not enrolled in the course, Then those rows are shown as "Not in this course" and are never imported.
3. Given a target item is an activity item, Then imported values become overrides and the import asks for one reason applied to all of them.
4. Given any row fails validation, When I click "Import valid rows", Then all valid rows commit in one database transaction or none do.

### US-14 Drop the lowest quiz (P2)
As a teacher, I want "best 3 of 4 quizzes" so that one bad day does not count.

Acceptance scenarios
1. Given category "Quizzes" (points) with 4 items each max 10 and drop lowest 1, When a student has 7, 9, 5, 8, Then the category is (7 + 9 + 8) / 30 = 80.000% and Quiz 3 shows "Dropped".
2. Given two equal lowest values (6, 6, 9, 10), Then the earlier item by position is dropped.
3. Given the items have different maxima (10, 10, 10, 20), When I try to set drop lowest 1, Then it is rejected with "All items in this category must have the same maximum".
4. Given only 1 of the 4 quizzes is graded, Then the running value uses that 1 quiz (drop never removes the last counted value).

### US-15 Hold back one student's mark (P2)
As a teacher, I want to withhold one student's released mark (for example during a misconduct investigation) so that the rest of the class still sees theirs.

Acceptance scenarios
1. Given Midterm is released and I withhold Omar's Midterm with reason "Under investigation", Then Omar does not see Midterm and his student totals are computed without it; other students are unaffected.

### US-16 Extra credit item (P3)
As a teacher, I want a bonus item that adds marks without raising the maximum so that I can reward extra work.

Acceptance scenarios
1. Given category "Coursework" (points) with Q1 max 10, Q2 max 10 and "Bonus" max 5 marked extra credit, When a student has 8, 9 and 4, Then the category value is min(1, (8 + 9 + 4) / 20) = 100% when `allow_over_max` is false, and 105% when it is true.
2. Given a category with drop lowest set, When I mark a child as extra credit, Then it is rejected ("Extra credit cannot be used with drop lowest").

## 4. Functional requirements

### Structure
- **FR-001** Every course MUST have exactly one gradebook row and exactly one root category, created with the course. The root category's result is the course total.
  Moodle: `grade_category::fetch_course_category()` creates the course category lazily; one course item per course is enforced only in code (`grade_item::fetch_course_item()`). Kani differs: created eagerly with a partial unique index.
- **FR-002** A category MUST have aggregation mode `weighted` or `points`. Default for new categories: `points`; default for the root: `weighted`.
  Moodle: 9 methods in `public/lib/grade/constants.php`; site default Natural (`GRADE_AGGREGATE_SUM`). Kani differs: 2 modes cover the regional 40/60 model (research file 05, section 3.2).
- **FR-003** Categories MUST be nestable at most 2 levels below the root. Moving a category or item that would break the limit MUST be rejected.
  Moodle: unlimited depth with a materialised `path` (`grade_category::build_path()`).
- **FR-004** Grade items MUST be of source `assignment`, `quiz` or `manual`. Activity items MUST be created, renamed, re-maxed and soft-deleted by the activity's own Actions in the same transaction; the gradebook MUST NOT let users edit an activity item's name or max.
  Moodle: activities call `grade_update()` (`public/lib/gradelib.php` line 64), which creates or updates the item with `itemname, grademax, hidden...` from the module.
- **FR-005** Item `max_points` MUST be greater than 0 and at most 1000; marks MUST be at least 0. Minimum grade is always 0 in Kani.
  Moodle: `item_form.php` validation only rejects `grademax <= grademin`; negative minimums are allowed. LSU reports divide-by-zero with Natural and a zero max (community-demand #3). Kani differs: no zero or negative ranges.
- **FR-006** An item MAY have `pass_points` (0 <= pass_points <= max_points). An item's pass flag is informational only in v1.
  Moodle: `course/moodleform_mod.php` line 396 (`gradepassgreaterthangrade`); `grade_grade::is_passed()` returns null when gradepass equals grademin.
- **FR-007** An item MAY be marked `counts_towards_total = false` ("Not counted"). It is shown to staff and students but never enters any aggregation.
  Community-demand #19: optional items showing as F or 0.
- **FR-008** An item `code` (1 to 32 chars, `[A-Za-z0-9_-]`) MUST be unique per course when set; it is used in import, export and SIS mapping.
  Moodle: `grade_verify_idnumber()`, ID numbers unique per course.
- **FR-009** Changing a manual item's `max_points` when entries exist MUST require an explicit choice `keep_points` or `rescale`; `keep_points` MUST be rejected if any entry would exceed the new max.
  Moodle: `item_form.php` validation (`mustchooserescaleyesorno`) and `grade_item::rescale_grades_keep_percentage()`; `minmaxtouse` course setting. Kani differs: no `minmaxtouse` setting; every entry stores the max it was given against (`out_of`).

### Marks, overrides, exclusions
- **FR-010** The effective mark of a student in an item MUST be: the override if set; otherwise the manual mark (manual items) or the activity mark (activity items); otherwise empty. The activity mark MUST be read from the activity's own table, never copied into gradebook tables.
  Moodle: mark copied three times (`assign_grades` -> `grade_grades.rawgrade` -> `finalgrade`), synced by push (`grade_item::update_raw_grade()`). Kani differs: one owner per number (database file 05, section 5).
- **FR-011** Saving a mark MUST reject values above `max_points` (or above max + 0 for extra credit items) and below 0 with a validation error; it MUST NOT clamp silently.
  Moodle: grader report `process_data()` calls `bounded_grade()` and saves the clamped value with only a warning (`morethanmax`, `lessthanmin`).
- **FR-012** Mark input MUST accept Western digits, Eastern Arabic digits (U+0660 to U+0669), Persian digits (U+06F0 to U+06F9), and `.` or `٫` (U+066B) as decimal separator, with at most 3 decimals; anything else is rejected. An empty input clears a manual mark.
- **FR-013** An override MUST have a reason of 5 to 500 characters. The override, its reason, actor and time, and the activity mark at the moment of override MUST be stored.
  Moodle: `grade_grade::set_overridden()` stores only a timestamp; no reason field anywhere (database file 05, problem 8).
- **FR-014** When an activity mark changes while an override exists, the override MUST stay, the grader cell MUST show a warning with the new activity mark, and the teachers MUST get an in-app notification.
  Moodle: `update_raw_grade()` skips the final grade when `is_overridden()`; the change is invisible in the UI.
- **FR-015** Removing an override MUST require a reason and MUST restore the current activity mark.
  Moodle: `grade_grade::set_overridden(false)` then `refresh_grades()`.
- **FR-016** Category and course totals MUST NOT be overridable.
  Moodle: allowed by default (`grade_overridecat`, `grade_grade::is_editable()`), and an overridden total stops updating (`aggregate_grades()` returns early for overridden grades). Kani differs: decision marks are handled in 041.
- **FR-017** Excluding an entry MUST require a reason. An excluded entry MUST be removed from aggregation in both running and final values (its weight is redistributed), and shown as "Excluded".
  Moodle: `aggregate_grades()` moves excluded items to `$dropped` and renormalises.
- **FR-018** An entry MAY carry `mark_flag = 'absent'`; it counts as 0 in aggregation and displays as "Absent" (Arabic export code per 041).
- **FR-019** Saving a mark MUST use optimistic locking on `grade_entries.version`; a stale version MUST return 409 with the current value and actor.
  Moodle: grader report compares `timepageload` with `get_dategraded()` and skips the cell with `gradewasmodifiedduringediting`.
- **FR-020** Feedback text (up to 5,000 characters, plain text with line breaks) MAY be saved per entry; activity feedback stays in the activity and is shown read-only.
- **FR-021** Entries MUST NOT be deleted when a student is unenrolled or suspended; they remain and are shown when the student returns. Users are archived, never hard-deleted while grades exist (`ON DELETE RESTRICT`).
  Moodle: `grade_user_unenrol()` deletes the student's `grade_grades`; `grade_recover_history_grades()` restores them from history on re-enrolment. Kani differs: nothing to recover.

### Aggregation and results
- **FR-022** Results MUST be computed by one pure calculator class (`GradebookCalculator`) used by the queued job, the inline single-student recompute and tests. It MUST be deterministic for the same inputs and `rules_version`.
- **FR-023** For every student and every category the calculator MUST produce a running value (empty entries ignored) and a final value (empty entries count as 0), each as a fraction and as points, for two audiences: `staff` (all items) and `student` (released items only, per student withholding applied).
  Moodle: `aggregateonlygraded` chooses one of the two per category (default "exclude empty"); student-facing totals with hidden items are re-derived on the fly by `grade_grade::get_hiding_affected()` and by default hidden (`grade_report_user_showtotalsifcontainhidden` = hide).
- **FR-024** Weighted mode MUST compute `sum(w_i * f_i) / sum(w_i)` over counted children with `w_i > 0`; children with weight 0 MUST be shown as "0% weight" and not counted. If no child counts, the value MUST be empty (not 0, not an error).
  Moodle: `aggregate_values_and_adjust_bounds()` case `GRADE_AGGREGATE_WEIGHTED_MEAN` skips `aggregationcoef <= 0` and returns null when `weightsum == 0`.
- **FR-025** Points mode MUST compute `sum(points_i) / sum(max_i)` over counted children; a child category contributes `f_child * max_child` points where `max_child` is its own sum of child maxima.
  Moodle: Natural (`GRADE_AGGREGATE_SUM`) without weight overrides; `auto_update_max()` sums child maxima.
- **FR-026** The course total points MUST always be `f_root * gradebook.max_points` (default 100), whatever the children add up to. The setup screen MUST show a notice when points-mode children do not add up to the category's share.
  Moodle: Natural course total stays "out of" the sum of maxima (e.g. 150) even with weight overrides (research file 05, section 3.6).
- **FR-027** The calculator MUST record per student and per child a breakdown: status (`used`, `empty`, `excluded`, `dropped`, `not_counted`, `unreleased`, `extra_credit`), the normalised weight used and the contribution in course points. The student view MUST show "Contribution to course total" from this breakdown.
  Moodle: `set_usedinaggregation()` writes `aggregationstatus` and `aggregationweight` onto the source `grade_grades` rows. Kani differs: stored in `grade_results.breakdown`, a rebuildable output.
- **FR-028** Category values MUST be capped at 1.0 (100%) unless `gradebook.allow_over_max` is true; with it true, the cap is 1.5.
  Moodle: `grade_item::bounded_grade()` caps at grademax unless `unlimitedgrades`, then at `gradeoverhundredprocentmax` (default 10 = 1000%).
- **FR-029** (P2) A category MAY set `drop_lowest` N >= 1. It MUST only be allowed when all children are items (no subcategories), none is extra credit, all have the same `max_points`, and in weighted mode all have the same weight, and N is less than the number of children. Per student, the N lowest fractions among counted values are dropped, but at least 1 value is kept; ties drop the lower `position` first.
  Moodle: `grade_category::apply_limit_rules()` (ties resolved toward the higher grademax, otherwise first in order) and `can_apply_limit_rules()` (Natural only: no subcategories, no extra credit, equal weights and maxima); the form makes `droplow` and `keephigh` mutually exclusive. Moodle can drop every value and then returns a null total. Kani differs: keep at least 1; no keep-highest.
- **FR-030** (P3) An item MAY be extra credit. In points mode its points are added to the numerator only; in weighted mode `w_e * f_e` is added to the numerator only. Extra credit MUST NOT be combined with drop lowest.
  Moodle: extra credit via overloaded `aggregationcoef` in Natural, Simple weighted mean and Mean with extra credits; `auto_update_max()` skips extra credit maxima.
- **FR-031** The official course total MUST be `round(final_percent, scheme.rounding_decimals, scheme.rounding_mode)` where final_percent = 100 x f_root (final value). Letter band and Pass/Fail MUST be evaluated on the official (rounded) value. Display decimals (0 to 3) are separate and never change the official value.
  Moodle: `grade_format_gradevalue_letter()` compares the unrounded value with boundaries, so 49.996 displays as "50.00" but gets the band below 50. Kani differs: rounding is policy, applied before letter and pass.
- **FR-032** Course Pass/Fail MUST be `official_percent >= gradebook.pass_percent` (default 50). If pass_percent is null the result is "no pass mark".
  Moodle: `grade_grade::is_passed()`: `finalgrade >= gradepass`, null when gradepass equals grademin.

### Release, visibility, locking
- **FR-033** Each item MUST have `release_state` in `hidden`, `scheduled`, `released`. `scheduled` requires `release_at`. Manual items start `hidden`; activity items follow the activity's release setting.
  Moodle: `hidden` is 0, 1 or a "hidden until" Unix time (`grade_object::is_hidden()`), plus a second release in assignment marking workflow (`ASSIGN_MARKING_WORKFLOW_STATE_RELEASED`). Kani differs: one explicit state, shared with the assignment "Release grades" switch.
- **FR-034** A scheduler MUST release due `scheduled` items every minute, writing one `released` event per item with actor `system`, and dispatch notifications.
- **FR-035** Hiding or releasing a category MUST apply to all its children in one Action; releasing a child of a hidden category MUST release the category too.
  Moodle: `grade_category::set_hidden($hidden, $cascade)`; making an item visible makes its parent visible (MDL-21367 comment in `grade_item::set_hidden()`).
- **FR-036** Students MUST only ever receive data for released items (server-side filter on every student endpoint; no hidden item names, values or counts beyond "based on X of Y items").
  Moodle: `grade_report_user_showhiddenitems` default 1 shows names of "hidden until" items; Kani differs: hidden items are invisible.
- **FR-037** (P2) A teacher MAY withhold an entry for one student with a reason; withheld entries are treated as unreleased for that student.
  Moodle: per-grade `grade_grades.hidden`.
- **FR-038** An item MAY be locked (`locked_at`) and MAY have `lock_at` for scheduled locking. A locked item MUST reject all mark, override, exclusion and max changes. When an activity item is locked, the effective marks at lock time MUST be frozen into `grade_item_lock_values`, so later activity regrades do not change gradebook values until unlocked.
  Moodle: `grade_item::set_locked()` (cascades to grades; if `needsupdate`, sets `locktime = time() - 1`), `grade_cron_task` locks due items only when the course has no pending regrade; `update_raw_grade()` refuses locked items.
- **FR-039** Unlocking an item MUST require a reason. Unlocking while the gradebook status is not `open` MUST be refused (see 041).

### Recalculation
- **FR-040** Every Action that changes an input (entry, item, category, weights, release, lock, letter scheme, pass percent, enrolment status) MUST increment `gradebooks.input_version` in the same transaction.
- **FR-041** Mark changes for one student MUST recompute that student's results inline in the same request (O(items)) so the grader sees the new total at once. All other changes MUST dispatch `RecomputeGradebookResults(course_id)` on the `grades` queue, unique per course.
  Moodle: `grade_item::update_final_grade()` does a fast single-user regrade via `grade_regrade_final_grades($courseid, $userid, $item)`; structure changes set `needsupdate` (`force_regrading()`), and the next report view regrades, queuing an ad hoc task when the course has more than 100 grades (`grade_needs_regrade_progress_bar()`).
- **FR-042** The job MUST read `input_version` at start, compute all students in memory, upsert results with `computed_version`, and re-dispatch itself if `input_version` moved during the run. Result upserts MUST NOT replace a row that has a higher `computed_version`.
- **FR-043** When `results_version < input_version` the grader and student views MUST show "Updating totals..." with the last computed time; results are never blocked from reading. If the job fails 3 times, `results_error` MUST be set and shown to teachers with a "Retry" button.
  Moodle: a broken calculation leaves `needsupdate` set forever and every page load retries (research file 05, section 7).
- **FR-044** `gradebooks.rules_version` MUST be stored on each result row. A change to calculation rules in a Kani release MUST bump the version for new courses only; existing courses keep their version until a teacher or registrar accepts the new results after a preview of differences.
  Moodle: `gradebook_calculations_freeze_<courseid>` config flags (20150619 and others in `grade_category.php`, 20260808 in `penalty_manager.php`, MDL-88407 / MDL-89497).

### Letters
- **FR-045** Letter schemes MUST be defined at university level by registrar or site_admin, with one default. Bands MUST have unique `min_percent` values, unique `code`, a localised label in all 5 locales and an `is_pass` flag, and MUST include a band at 0.
  Moodle: `grade/edit/letter/index.php` has no validation: out-of-range boundaries are skipped silently, duplicates collapse by key, and no 0 band is required, so `grade_format_gradevalue_letter()` can return "-".
- **FR-046** A course uses the default scheme unless the teacher picks another scheme from the list (only if the site setting `courses_may_choose_scheme` is on) or org_manager sets one. Editing a scheme in use MUST queue recomputes for every open gradebook using it and MUST NOT change finalised snapshots (041).
  Moodle: letters per context, inherited site -> category -> course (`grade_get_letters()`).

### History
- **FR-047** Every input change MUST write one `grade_events` row in the same transaction (Action, not observer). Recomputed totals MUST NOT write events.
  Moodle: `grade_object::update()` copies the whole row into `grade_grades_history` on every save, including aggregation writes (`source = 'aggregation'`), and that table lacks `deductedmark`.
- **FR-048** `grade_events` MUST be append-only (no UPDATE, DELETE, TRUNCATE for the app role; trigger as second guard) and hash-chained per course; a nightly job MUST verify the chain and alert site_admin on a break.
- **FR-049** The history screen MUST filter by student, item, actor, date range and "revised only", and MUST be exportable to XLSX.
  Moodle: `public/grade/report/history/classes/filter_form.php` (users, item, grader, datefrom, datetill, revisedonly).
- **FR-050** History MUST be kept forever (not configurable).
  Moodle: `gradehistorylifetime` (default never) and `grade_history_cleanup_task`.

### Grader, student view and import
- **FR-051** The grader view MUST show students (rows) by items grouped under categories (columns) with category totals, course total, letter and pass, with per-cell markers: override, excluded, dropped, late penalty, absent, withheld, locked, activity-changed-under-override.
- **FR-052** The grader view MUST support keyboard entry (Enter/Tab/arrows), multi-cell paste of a column range, collapse per category, sort by name, student number or any column, search by name or number, and group filter.
- **FR-053** There MUST be a single-item view (all students for one item) and a single-student view (all items for one student); on screens under 768 px these replace the grid.
  Moodle: `public/grade/report/singleview/` (item and user screens, bulk insert for empty grades).
- **FR-054** The single-item view MUST offer "Fill empty cells with value X" for manual items, writing one event per filled cell with a shared `request_id`.
  Moodle: singleview `bulk_insert` (apply to "all" or "empty").
- **FR-055** (P2) XLSX/CSV import MUST match students by student number (`users.student_number`) or username, map columns to items, show a preview, and commit all valid rows in one transaction; values for activity items become overrides with one shared reason; rows for non-enrolled students are never imported.
  Moodle: `public/grade/import/csv/classes/load_data.php` (maps by user field; aborts on locked items; "force import" vs exported time) and `grade_import_commit()` in `public/grade/import/lib.php`, which is not transactional and imports grades for non-enrolled users (`get_unenrolled_users_in_import()`).
- **FR-056** The student view MUST show, per released item: mark, out of, percent, feedback, status markers, and per category and course: running value, final value (only when all counted items are released), contribution, letter and pass. Rank and class average MUST NOT be shown to students in v1.
  Moodle: user report columns and defaults in `public/grade/report/user/settings.php` (rank off, percentage on, weight on, average off, letter off, contribution on).

## 5. Business rules and calculations

### 5.1 Effective mark

```
effective(item, student) =
  if item.locked and lock value exists           -> grade_item_lock_values.points
  elif entry.override_points is not null         -> entry.override_points
  elif item.source = 'manual'                    -> entry.manual_points
  elif item.source = 'assignment'                -> assignment_grades.final_points (latest graded submission; penalty already applied)
  elif item.source = 'quiz'                      -> quiz_results.grade (per quiz grade method)
  else                                           -> empty
fraction f_i = effective / item.max_points   (absent flag -> 0)
```

### 5.2 Counted children, per student, per category

| Child state | Running value | Final value |
| --- | --- | --- |
| counts_towards_total = false | not counted | not counted |
| excluded | not counted | not counted |
| unreleased or withheld (student audience only) | not counted | not counted |
| empty | not counted | counted as f = 0 |
| absent flag | f = 0 | f = 0 |
| has mark | counted | counted |
| dropped (drop lowest) | not counted | not counted |

Drop lowest is applied after the table, separately for running and final value sets.

### 5.3 Formulas

Weighted category: `f_cat = sum(w_i * f_i, i counted, w_i > 0, not extra) + sum(w_e * f_e, extra) ) / sum(w_i, i counted, w_i > 0, not extra)`, empty if the denominator is 0.

Points category: `f_cat = ( sum(f_i * M_i, counted, not extra) + sum(f_e * M_e, extra) ) / sum(M_i, counted, not extra)`, where `M_i` is the item max or, for a subcategory, the sum of its non-extra child maxima.

Cap: `f_cat = min(f_cat, allow_over_max ? 1.5 : 1.0)`.

Course: `course_points = f_root * gradebook.max_points`; `official = round(100 * f_root_final, d, mode)`; band = highest band with `min_percent <= official`; pass = `official >= pass_percent`.

Contribution of a leaf to the course total: product of normalised weights along the path x f_leaf x gradebook.max_points (weighted parents: `w_i / sum(w counted)`; points parents: `M_i / sum(M counted)`).

Precision: compute with PHP `BCMath\Number` (scale 10), store fractions as `numeric(12,8)`, points as `numeric(10,5)`. Never use floats.

### 5.4 Worked example (P1 regression test fixture)

Root weighted: Coursework (points, weight 40) and Final exam (manual, max 60, weight 60). Coursework: Quiz 1 /10, Quiz 2 /10, Midterm /15, Report /5. Scheme: default, half-up, 0 decimals, pass 50.

| Student | Q1 | Q2 | Mid | Rep | Final | Coursework running | Coursework final | Course running | Course final | Official | Band | Pass |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Ahmad | 8 | 6 | 12 | 4 | 39 | 75.000% | 75.000% | 69.000% | 69.000% | 69 | Medium | Yes |
| Sara | 9 | empty | 14 | empty | empty | 92.000% (23/25) | 57.500% (23/40) | 92.000% | 23.000% | 23 | Fail | No |
| Hana | 6 | 5 | 8 | 3 | 30.25 | 55.000% | 55.000% | 52.250% | 52.250% | 52 | Acceptable | Yes |
| Rawa | 5 | 5 | 7.5 | 2.5 | 30 | 50.000% | 50.000% | 50.000% | 50.000% | 50 | Acceptable | Yes |
| Dilan | 5 | 5 | 7 | 2.5 | 30 | 48.750% | 48.750% | 49.500% | 49.500% | 50 | Acceptable | Yes |

Check Ahmad: 0.4 x 0.75 + 0.6 x 0.65 = 0.69. Dilan: 0.4 x (19.5/40 = 0.4875) + 0.6 x 0.5 = 0.195 + 0.3 = 0.495, rounded half-up to 50.

### 5.5 Release state machine

```mermaid
stateDiagram-v2
    [*] --> hidden: manual item created
    hidden --> scheduled: set release_at (future)
    hidden --> released: release now / release_at in past
    scheduled --> released: scheduler at release_at
    scheduled --> hidden: clear schedule
    released --> hidden: hide (reason optional, event written)
```

### 5.6 Lock state machine (item level)

```mermaid
stateDiagram-v2
    [*] --> open
    open --> locked: lock now / scheduler at lock_at
    locked --> open: unlock with reason (gradebook status = open)
    locked --> frozen: gradebook finalised (041)
    frozen --> locked: unlock by registrar (041)
```

### 5.7 Defaults and limits

| Setting | Default | Limit |
| --- | --- | --- |
| gradebook.max_points | 100 | 1 to 1000 |
| gradebook.pass_percent | 50 | 0 to 100 or null |
| display decimals | 2 | 0 to 3 |
| scheme rounding | half_up, 0 decimals | modes `half_up`, `half_even`, `floor`, `none`; 0 to 2 decimals |
| allow_over_max | false | cap 150% when true |
| category depth | 2 below root | |
| items per course | | 200 (rejected above) |
| students per course for grader SLA | | 1,000 (works above, slower) |
| reason length | | 5 to 500 chars |
| feedback length | | 5,000 chars |

Time: `release_at` and `lock_at` are `timestamptz`, entered in the university time zone (site setting, default `Asia/Baghdad`), shown in the viewer's time zone with the zone name.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View grader view, single views | teacher, assistant | course (assistant: own groups if separate groups) |
| View grader view read-only | org_manager, registrar, site_admin (and org_viewer, viewer) | org unit / site / course |
| Enter or clear manual marks, feedback | teacher; assistant if `assistants_can_grade` | course (assistant: own groups) |
| Override and remove override | teacher; assistant if `assistants_can_grade` | course (assistant: own groups) |
| Exclude, withhold, mark absent | teacher | course |
| Create, edit, move, delete categories and manual items; weights; pass percent; max change | teacher | course |
| Release, hide, schedule release | teacher | course |
| Lock, unlock item (gradebook open) | teacher | course |
| Import marks (P2) | teacher | course |
| Choose course letter scheme | teacher (if `courses_may_choose_scheme`), org_manager | course / org unit |
| Manage university letter schemes | registrar, site_admin | site |
| Gradebook site settings | site_admin | site |
| View history | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Accept new rules_version results | teacher, registrar | course / site |
| View own released grades | student | own |
| Anything | guest | none |

Policies: `GradebookPolicy`, `GradeEntryPolicy` reading `RoleAbilities` from code; group restriction checked in the Action, not only the UI.

## 7. Data model

All tables in the university's own database. No university_id.

```sql
create table letter_schemes (
  id                bigint generated always as identity primary key,
  name              jsonb not null,                      -- {"en","ar","ckb","kmr","kmr-Arab"}
  rounding_mode     text not null default 'half_up' check (rounding_mode in ('half_up','half_even','floor','none')),
  rounding_decimals smallint not null default 0 check (rounding_decimals between 0 and 2),
  is_default        boolean not null default false,
  archived_at       timestamptz,
  created_at        timestamptz not null default now(),
  updated_at        timestamptz not null default now()
);
create unique index letter_schemes_one_default on letter_schemes (is_default) where is_default;

create table letter_bands (
  id               bigint generated always as identity primary key,
  letter_scheme_id bigint not null references letter_schemes(id) on delete cascade,
  min_percent      numeric(7,4) not null check (min_percent between 0 and 100),
  code             text not null check (code ~ '^[A-Z0-9_+-]{1,16}$'),   -- stable code for SIS: EXC, VG, G, M, ACC, F
  label            jsonb not null,
  is_pass          boolean not null,
  unique (letter_scheme_id, min_percent),
  unique (letter_scheme_id, code)
);
-- "band at 0 exists" checked in SaveLetterSchemeAction (deferred constraint trigger as backup).

create table gradebooks (
  course_id           bigint primary key references courses(id) on delete cascade,
  letter_scheme_id    bigint references letter_schemes(id) on delete restrict,  -- null = university default
  max_points          numeric(8,3) not null default 100 check (max_points > 0 and max_points <= 1000),
  pass_percent        numeric(7,4) default 50 check (pass_percent between 0 and 100),
  display_decimals    smallint not null default 2 check (display_decimals between 0 and 3),
  allow_over_max      boolean not null default false,
  status              text not null default 'open' check (status in ('open','submitted','approved','finalised')), -- written only by 041 Actions
  rules_version       smallint not null default 1,
  input_version       bigint not null default 0,
  results_version     bigint not null default 0,
  results_computed_at timestamptz,
  results_error       text,
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now()
);

create table grade_categories (
  id           bigint generated always as identity primary key,
  course_id    bigint not null references gradebooks(course_id) on delete cascade,
  parent_id    bigint references grade_categories(id) on delete restrict,
  name         jsonb not null,
  aggregation  text not null default 'points' check (aggregation in ('weighted','points')),
  weight       numeric(9,4) check (weight >= 0),            -- weight in parent when parent is weighted
  drop_lowest  smallint not null default 0 check (drop_lowest between 0 and 20),
  position     integer not null default 0,
  release_state text not null default 'released' check (release_state in ('hidden','scheduled','released')),
  release_at   timestamptz,
  created_at   timestamptz not null default now(),
  updated_at   timestamptz not null default now(),
  deleted_at   timestamptz,
  check (release_state <> 'scheduled' or release_at is not null)
);
create unique index grade_categories_one_root on grade_categories (course_id) where parent_id is null and deleted_at is null;
create index on grade_categories (course_id, parent_id);
-- Depth <= 2 below root and drop_lowest preconditions enforced in Actions; tree read with one recursive CTE.

create table grade_items (
  id                  bigint generated always as identity primary key,
  course_id           bigint not null references gradebooks(course_id) on delete cascade,
  category_id         bigint not null references grade_categories(id) on delete restrict,
  source_type         text not null check (source_type in ('assignment','quiz','manual')),
  activity_id         bigint references content_items(id) on delete restrict,   -- assignment or quiz activity row
  name                jsonb,                                                  -- manual items only; activity items use activity title
  code                text check (code ~ '^[A-Za-z0-9_-]{1,32}$'),
  grade_type          text not null default 'points' check (grade_type in ('points','pass_fail')),
  max_points          numeric(8,3) not null check (max_points > 0 and max_points <= 1000),
  pass_points         numeric(8,3) check (pass_points >= 0),
  weight              numeric(9,4) check (weight >= 0),
  is_extra_credit     boolean not null default false,
  counts_towards_total boolean not null default true,
  role                text not null default 'normal' check (role in ('normal','final_exam','resit')),  -- resit used by 041
  release_state       text not null default 'hidden' check (release_state in ('hidden','scheduled','released')),
  release_at          timestamptz,
  locked_at           timestamptz,
  locked_by           bigint references users(id) on delete restrict,
  lock_at             timestamptz,
  position            integer not null default 0,
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now(),
  deleted_at          timestamptz,
  check ((source_type = 'manual') = (activity_id is null)),
  check (source_type <> 'manual' or name is not null),
  check (pass_points is null or pass_points <= max_points),
  check (release_state <> 'scheduled' or release_at is not null)
);
create unique index grade_items_activity on grade_items (activity_id) where activity_id is not null and deleted_at is null;
create unique index grade_items_code on grade_items (course_id, code) where code is not null and deleted_at is null;
create index on grade_items (course_id, category_id, position) where deleted_at is null;
create index grade_items_due_release on grade_items (release_at) where release_state = 'scheduled';
create index grade_items_due_lock on grade_items (lock_at) where locked_at is null and lock_at is not null;

create table grade_entries (                          -- inputs only; activity marks are never copied here
  id                    bigint generated always as identity primary key,
  grade_item_id         bigint not null references grade_items(id) on delete cascade,
  user_id               bigint not null references users(id) on delete restrict,
  manual_points         numeric(8,3) check (manual_points >= 0),
  out_of                numeric(8,3),                 -- item max when the manual/override value was given
  override_points       numeric(8,3) check (override_points >= 0),
  override_reason       text,
  overridden_by         bigint references users(id) on delete restrict,
  overridden_at         timestamptz,
  activity_points_at_override numeric(8,3),          -- to detect "activity changed under override"
  is_excluded           boolean not null default false,
  excluded_reason       text,
  exclusion_reason_visible boolean not null default false,
  is_withheld           boolean not null default false,   -- P2
  withheld_reason       text,
  mark_flag             text check (mark_flag in ('absent')),
  feedback              text check (length(feedback) <= 5000),
  version               integer not null default 1,
  updated_by            bigint not null references users(id) on delete restrict,
  updated_at            timestamptz not null default now(),
  unique (grade_item_id, user_id),
  check ((override_points is null) = (override_reason is null)),
  check (override_reason is null or length(btrim(override_reason)) between 5 and 500),
  check (not is_excluded or length(btrim(coalesce(excluded_reason,''))) >= 5),
  check (not is_withheld or withheld_reason is not null),
  check (mark_flag is null or (manual_points is null and override_points is null))
);
create index on grade_entries (user_id);

create table grade_item_lock_values (                 -- frozen effective marks of a locked activity item
  grade_item_id bigint not null references grade_items(id) on delete cascade,
  user_id       bigint not null references users(id) on delete restrict,
  points        numeric(8,3),
  primary key (grade_item_id, user_id)
);

create table grade_results (                          -- outputs only; fully rebuildable
  course_id        bigint not null references gradebooks(course_id) on delete cascade,
  user_id          bigint not null references users(id) on delete restrict,
  category_id      bigint not null references grade_categories(id) on delete cascade,  -- root = course total
  audience         text not null check (audience in ('staff','student')),
  running_fraction numeric(12,8),
  final_fraction   numeric(12,8),
  running_points   numeric(10,5),
  final_points     numeric(10,5),
  official_percent numeric(7,4),                     -- root only, rounded per scheme
  letter_band_id   bigint references letter_bands(id) on delete set null,   -- root only
  is_pass          boolean,                          -- root only
  counted_items    smallint not null,
  total_items      smallint not null,
  breakdown        jsonb not null default '[]',      -- per child: {child_type, child_id, status, weight, contribution}
  rules_version    smallint not null,
  computed_version bigint not null,
  computed_at      timestamptz not null default now(),
  primary key (course_id, user_id, category_id, audience)
);
create index on grade_results (user_id, audience);   -- "My grades" across courses

create view grade_marks as                            -- the single read model used by calculator and screens
  select gi.id as grade_item_id, cm.user_id, ge.id as entry_id,
         ag.final_points as activity_points_assignment, qr.grade as activity_points_quiz,
         ge.manual_points, ge.override_points, ge.is_excluded, ge.is_withheld, ge.mark_flag, lv.points as locked_points
  from grade_items gi
  join course_members cm on cm.course_id = gi.course_id and cm.role = 'student'
  left join grade_entries ge on ge.grade_item_id = gi.id and ge.user_id = cm.user_id
  left join grade_item_lock_values lv on lv.grade_item_id = gi.id and lv.user_id = cm.user_id
  left join assignment_current_grades ag on gi.source_type = 'assignment' and ag.activity_id = gi.activity_id and ag.student_id = cm.user_id
  left join quiz_results qr on gi.source_type = 'quiz' and qr.quiz_id = gi.activity_id and qr.user_id = cm.user_id
  where gi.deleted_at is null;
-- assignment_current_grades: view owned by the assignments spec (latest graded submission per student).
```

`grade_events` (append-only audit of all inputs) as in `docs/moodle-research/database/05-grades-competencies-badges.md` section 5.2, with these refinements: `event_type` adds `withheld`, `unwithheld`, `absent_set`, `lock_values_frozen`, `rules_version_accepted`; `source` adds `scheduler`; reason required for `override_set`, `override_cleared`, `excluded`, `included`, `withheld`, `unlocked`, `max_rescaled`; partitioned by academic year; `REVOKE UPDATE, DELETE, TRUNCATE` from the app role; `BEFORE UPDATE OR DELETE` trigger raises; `prev_hash`/`row_hash` chained per course under `pg_advisory_xact_lock(course_id)`.

Refinements to the research schema, with reasons:
- `grade_items.activity_id` replaces separate `assignment_id`/`quiz_id`: spec 011 models both as `content_items` rows (column name `activity_id` kept), so one FK with `source_type` is enough.
- `grade_results` gains `audience`: student totals from released items only are stored, not recomputed per page view (Moodle's `get_hiding_affected()` runs per report view).
- `grade_entries` gains `out_of`, `activity_points_at_override`, withholding and `mark_flag`.
- No `role = 'adjustment'` item: decision marks live in 041's own table.

Code layout: Actions `CreateGradeCategoryAction`, `SaveGradeItemAction`, `ChangeItemMaxAction`, `SaveMarkAction`, `OverrideMarkAction`, `ClearOverrideAction`, `ExcludeEntryAction`, `WithholdEntryAction`, `ReleaseGradeItemAction`, `LockGradeItemAction`, `UnlockGradeItemAction`, `ImportMarksAction`, `SaveLetterSchemeAction`, `RecomputeStudentResultsAction`; job `RecomputeGradebookResults`; Query Builders `GradeItemQuery`, `GradeEntryQuery`, `GradeResultQuery`, `GradeEventQuery`; DTOs `MarkInputData`, `GradeItemData`, `CategoryData`, `StudentGradesData`, `GraderPageData`.

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notified | Channel | Audit |
| --- | --- | --- | --- |
| `GradeItemReleased` (manual or scheduler) | Students in the course with at least one non-empty mark in the item | In-app + push; email only if the student enabled grade emails; WhatsApp off by default (opt-in per university, rate-limited) | `grade_events.released` |
| `GradeMarkSaved` | none (batched; no per-mark notification) | | `mark_set` with old/new |
| `GradeOverridden` / `GradeOverrideCleared` | none | | event with reason |
| `ActivityMarkChangedUnderOverride` | Course teachers | In-app (one digest per item per hour) | none (the activity writes its own event) |
| `GradeEntryExcluded` / `Included` / `Withheld` | none | | event with reason |
| `GradebookStructureChanged` (categories, weights, max, pass, scheme) | none | | `item_changed` / `category_changed` with old/new JSON |
| `GradeItemLocked` / `Unlocked` | none | | event (reason on unlock) |
| `GradebookResultsRecomputed` | none | Broadcast to open grader views (Reverb/Pusher private channel `course.{id}.grades`) | no grade event; job run logged in `activity_log` |
| `GradebookRecomputeFailed` (3 tries) | Course teachers, site_admin | In-app + email | `activity_log` |
| `GradeEventChainBroken` | site_admin | In-app + email | `activity_log` |

Students are never notified about a mark change on an item that is not released. Released-item mark changes after release generate a single "Your mark in Midterm was updated" in-app notification (debounced 10 minutes).

## 9. Interface notes

- **Grader view (Classic):** inside the course page with the left sidebar; full-width grid with frozen first columns (student number, name) and frozen header; category headers span their items; totals at the end of each category (fixed, not configurable).
- **Grader view (Modern):** same grid in a card under the top bar; command palette actions ("Release Final exam", "Lock Coursework", "Go to student Ahmad").
- **Phone (< 768 px):** no grid. Single-item view (list of students with one input each, numeric keypad `inputmode="decimal"`) and single-student view. "Next student" button large and thumb-reachable.
- **Setup screen:** a tree with drag-and-drop; each row shows mode, weight as entered, normalised %, points share of the course total, release and lock state. Plain-language helper under each mode: "Weighted %: each item counts by the weight you give it" / "Points: marks add up".
- **Cell states:** empty "-", value, override (brick dot is reserved for AI; use an indigo "O" badge), excluded ("Excl." in grey), dropped (strike-through), late (clock icon), absent ("Abs."), withheld (eye-off icon), locked (padlock), warning (triangle).
- **Student view:** list of cards per category; course total card at top with "So far" and, when applicable, "If ungraded count as 0"; after finalisation one "Final result" card.
- **RTL:** grid column order mirrors in RTL; numbers are wrapped in `<bdi dir="ltr">`; logical CSS only (`margin-inline-start`, `inset-inline-end`).
- **Locales:** Badini, Sorani, Kurmanji, Arabic, English for all labels, band labels and errors; category and item names are JSONB per locale with fallback order: user locale, course default locale, English, first non-empty.
- **Digits:** `Intl.NumberFormat(locale, { numberingSystem: 'latn' })` everywhere; server formatting with Western digits; inputs normalise Eastern Arabic and Persian digits (FR-012).
- **Empty, loading, error states:** "No grade items yet - add an assignment, quiz or manual item"; skeleton rows while loading; "Updating totals..." badge; conflict dialog (FR-019).
- Inertia v3: grader page uses partial reloads for results only (`only: ['results']`) after a broadcast; prefetch the single-student view on row hover.

## 10. Performance and Octane notes

- **Query budget, grader page (300 x 30):** 1 query gradebook + categories (recursive CTE), 1 query items, 1 query students (paged 100, with groups), 1 query `grade_marks` for the page's students, 1 query results for the page's students, 1 query permissions/groups. At most 6 queries, no N+1 (Pest test with `DB::getQueryLog()` count assertion).
- **Student "My grades":** 3 queries per course page; cross-course overview reads `grade_results` by `(user_id, audience)` only.
- **Recompute job:** loads all inputs for the course in 3 queries, computes in memory with BCMath, writes results with one multi-row upsert per 500 rows. Target: 300 x 30 in under 2 s, 1,000 x 50 in under 10 s. Queue `grades` (not the `exam` queue). `ShouldBeUnique` on course id with `uniqueFor` 120 s plus the version re-dispatch rule (FR-042).
- **Quiz deadlines:** quiz result writes during an exam MUST NOT recompute inline; the quiz spec dispatches `RecomputeStudentResults` to the `grades` queue in batches (debounced 30 s per course) so the exam queue stays free.
- **Caching:** letter schemes cached in Redis (`letter_schemes:v{updated_at}`); no per-request static state; the calculator is a stateless service resolved per call (Octane-safe; no singletons holding course data).
- **Indexes** as in section 7; `grade_results` primary key serves the grader query; `grade_entries (grade_item_id, user_id)` unique serves `grade_marks`.
- **Broadcast** only a version number on recompute; clients reload results with an Inertia partial reload.

## 11. Edge cases

- Item max changed by the activity while overrides exist: overrides keep their points and `out_of`; any override above the new max is shown with an error badge and excluded from aggregation until the teacher fixes it; teachers are notified.
- Activity deleted: its grade item is soft-deleted in the same transaction; entries and events stay; results recompute without it; restoring the activity restores the item.
- Student unenrolled: rows hidden from the grader view by default ("Show inactive" toggle shows them with a "Left course" label); results kept; not exported to SIS unless 041 says so.
- Student re-enrolled: same entries reappear; nothing to recover.
- Weighted category where every counted child has weight 0: value empty, setup shows "No weight to distribute".
- All children excluded for a student: category value empty; parent treats it as empty.
- Category with no items: value empty; shown as "No items" in setup.
- Points category whose items add up to 0 counted max (all excluded): empty.
- Extra credit only category: running value empty (no denominator); setup warns.
- Drop lowest with only 1 counted value: nothing dropped.
- Two teachers editing the same cell: 409 conflict (FR-019).
- Grade pasted with thousands separator "1,5" or "1٬5": rejected as invalid (comma is not a decimal separator).
- Scheduled release time in the past at save: released immediately.
- Clock skew between app servers: scheduler uses database `now()`.
- Course total exactly on a boundary (89.995 with 2-decimal rounding half-up -> 90.00): band Excellent.
- Letter scheme edited after a gradebook was finalised: live results recompute, finalised snapshot unchanged (041).
- Quiz regrade while item locked: gradebook values unchanged (lock values); teacher warned.
- Group mode switched from separate to none: assistants immediately see all students (permission read at request time).
- A student with suspended enrolment appears in the grader view with a "Suspended" label and can still be graded.
- History write fails (e.g. hash lock timeout): the whole Action rolls back and the user sees "Could not save, try again".

## 12. Out of scope for v1

| Item | Later spec (suggested) |
| --- | --- |
| Formulas / calculated items | gradebook formulas (later) |
| Median, mode, lowest, highest aggregation; keep highest | later; "highest" may return with resit variants |
| Scales other than Pass/Fail; outcomes | scales spec (later); outcomes never |
| Multiple grade items per activity (quiz multi-grade, forum ratings) | later |
| Rubrics and marking guides | rubrics spec (first after v1) |
| Grade publishing URL, XML import/export | never (SIS push in 041) |
| Multiplicator / offset, curving | never; a later "curve" Action would write overrides with a reason |
| Class rank and averages shown to students | later, per-university switch |
| Category or course total overrides | never (decision marks in 041) |
| Grade summary report (averages per item) | later (trivial on `grade_results`) |
| Per-course display type settings (letter only, percentage only) | later |

## 13. Moodle import mapping

From `.mbz` `gradebook.xml` (full backup import is a later phase; the mapping is fixed now so the schema supports it):

| Moodle | Kani |
| --- | --- |
| `grade_categories.aggregation` 10 (Weighted mean) | `weighted`, weights from `grade_items.aggregationcoef` |
| 13 (Natural) without weight overrides; 11 (Simple weighted mean) | `points` |
| 13 (Natural) with any `weightoverride = 1` | `weighted`, weights = `aggregationcoef2 x 100` (the normalised Natural weights) |
| 0 (Mean of grades) | `weighted`, all weights 1 |
| 2, 4, 6, 8, 12 (median, min, max, mode, mean with extra credit) | `weighted` equal weights, import warning listing the category |
| `droplow` | `drop_lowest` if preconditions hold, else 0 with warning |
| `keephigh` K | `drop_lowest = children - K` if preconditions hold, else warning |
| `aggregateonlygraded` | ignored (Kani computes both running and final) |
| Category depth above 2 | flattened into the level-2 ancestor with warning |
| `grade_items.itemtype = 'manual'` | manual item (`itemname` -> name in course default locale) |
| `itemtype = 'mod'` (assign, quiz) | linked to the imported activity; others (forum, lesson, workshop) -> manual item with the final grades, warning |
| `calculation` not null | manual item holding current final grades, warning "formula not imported" |
| `idnumber` | `code` (invalid characters replaced with `_`) |
| `grademax` / `gradepass` | `max_points` / `pass_points` (grademin <> 0: warning, values shifted) |
| `multfactor` <> 1 or `plusfactor` <> 0 | not imported; warning; final grades imported as overrides with reason "Imported from Moodle (factor applied)" |
| `hidden` 0 / 1 / > 1 | `released` / `hidden` / `scheduled` with `release_at = to_timestamp(hidden)` |
| `locked` > 0, `locktime` | `locked_at`, `lock_at` |
| `aggregationcoef > 0` in Natural (extra credit) | `is_extra_credit = true` |
| `grade_grades.overridden > 0` | `override_points = finalgrade`, reason "Imported from Moodle, overridden on <date>" |
| `grade_grades.excluded > 0` | `is_excluded`, reason "Imported from Moodle" |
| `grade_grades.finalgrade` on manual items | `manual_points` |
| `grade_grades.feedback` | `feedback` (HTML stripped to text) |
| `grade_grades.hidden` per grade | `is_withheld`, reason "Imported from Moodle" |
| `grade_letters` (course context) | a new letter scheme "Imported: <course>" with `code` = letter, labels = letter in all locales; requires registrar review before use |
| `grade_grades_history` | optional (P3) import into `grade_events` with `source = 'import'`, outside the hash chain start |

CSV/XLSX exported from Moodle (columns "ID number", "Email address", "Assignment: Report (Real)") is accepted by FR-055's mapping: the importer strips the "(Real)" suffix and offers the item with the same name.

## 14. Open questions

1. Default letter bands and labels: is "Excellent 90 / Very good 80 / Good 70 / Medium 60 / Acceptable 50 / Fail" right for the pilot university, and what are the exact Badini and Sorani labels? (Guess based on common Iraqi practice.)
2. Rounding: is the official total rounded to a whole number half-up (49.5 -> 50)? Is rounding applied per item too (some colleges round the coursework before adding)? (Guess: course total only.)
3. Must some colleges enforce "minimum on the final exam to pass" (for example 15 of 60)? If yes, it becomes an item-level `pass_points` that decides course Pass/Fail (P2). (Unverified.)
4. Should assistants be allowed to override activity marks, or only enter manual marks?
5. Is "If ungraded count as 0" useful or confusing for students before finalisation? Pilot should test both labels.
6. Should students be notified by WhatsApp when grades are released, given WAHA number-ban risk?
7. Do any departments need more than 2 category levels (for example practical sub-parts in medicine)?
8. Should class average per item be visible to students (some lecturers want it)?
