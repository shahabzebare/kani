# Activity completion and access rules

Spec ID: 013 | Status: Draft | Version scope: v1 | Depends on: 010 (courses and sections), 011 (content items), 004 (groups), 003 (enrolment), 020/021 (assignments), 033/034 (quiz attempts and grading), 040 (gradebook), 052 (dashboard), 060 (audit log)

## 1. Summary

Activity completion puts a tick next to items: students tick some themselves (manual), others tick automatically when the student views the item, submits, receives a grade or passes. A progress bar shows the share of trackable items a student has completed, on the course page and dashboard cards. Access rules decide when and for whom an item or section is open: available from / until dates and "only these groups" in v1, and "after completing item X" as P2. Restricted items are either shown greyed out with the reason or hidden completely. Rules are plain columns and join tables, not Moodle's JSON tree.

## 2. Users and roles

| Role | What they do |
| --- | --- |
| teacher | Sets completion mode and conditions per item; sets access dates, group restrictions and prerequisites; overrides a student's completion; views the completion report |
| assistant | Views the completion report (own groups when group mode is separate, spec 004); can override completion (Q3) |
| student | Ticks manual items; sees ticks and conditions; sees progress; sees why an item is locked |
| viewer | Sees items as a teacher would; no ticks of their own |
| org_manager, org_viewer | View completion report in scope |
| site_admin | Turns completion on or off site-wide; sets defaults |

## 3. User stories

### US-1 Manual tick (P1)
As a student, I want to mark a reading as done so that I can track my own study.

Acceptance scenarios:
1. Given Page "Week 2 notes" has completion mode `manual`, when I tap "Mark as done", then it shows "Done" with a tick, `content_item_completions` has a row with state `complete` and `completed_at = now`, and my course progress increases.
2. When I tap "Done" again, then the row is deleted (state incomplete) and progress decreases.
3. Given the item is restricted to me (date not reached), then I cannot tick it (button absent; API returns 403).
4. Given I am a teacher previewing, then the tick button is shown disabled with "Students mark this as done".

### US-2 Complete on view (P1)
As a teacher, I want readings to tick automatically when opened so that students see progress without extra clicks.

Acceptance scenarios:
1. Given File "Lecture 3 slides" has mode `auto` with "on view", when a student opens the PDF preview or downloads it, then it is marked complete.
2. Given the student opened the file on 2027-03-01 and the teacher turns on "on view" on 2027-03-05, then the item becomes complete for that student when the recalculation job runs (views are always recorded, FR-009), without the student opening it again.
3. Given a Video with "on view", then tapping play marks it complete.

### US-3 Complete on submit, grade or pass (P1)
As a teacher, I want assignments and quizzes to tick when the student submits or passes so that progress reflects real work.

Acceptance scenarios:
1. Given assignment "HW 1" has mode `auto` with "on submit", when a student submits (final submission, spec 020), then it is complete.
2. Given quiz "Quiz 1" has "on grade", when the student's attempt is graded (auto or after manual essay grading), then it is complete.
3. Given "Quiz 1" has "on pass" with pass mark 50 out of 100, when the student scores 42, then the state is `complete_fail` (shown as a red cross "Not passed") and it does NOT count toward progress; when a regrade (spec 034) makes it 55, the state becomes `complete_pass` and progress increases.
4. Given both "on view" and "on submit" are set, then the item is complete only when both are met.
5. Given the grade item is hidden from students and the student failed, then the state shown is "incomplete" (no fail revealed before grades are released).

### US-4 Teacher override (P1)
As a teacher, I want to mark an activity complete for a student who did the work offline so that their progress is correct.

Acceptance scenarios:
1. Given student Rawand has not submitted "Lab report 2" (auto, on submit), when I open the completion report and mark it complete for Rawand, then the state is `complete` with `overridden_by = me`, and the cell shows "Complete (set by Shilan Ahmed)".
2. Given an override to complete exists, when Rawand's later grade would compute "incomplete", then the override holds (stays complete).
3. Given I override to incomplete, then the next automatic trigger (for example a new submission) recalculates normally.
4. Given I am a student, then the override API returns 403.

### US-5 Progress bar (P1)
As a student, I want to see my progress in each course so that I know how much is left.

Acceptance scenarios:
1. Given a course with 20 items with completion, of which 2 are hidden from me by a group restriction for another group, and I completed 9 of the 18 I can see, then my progress shows 50%.
2. Given an item is restricted by date but shown greyed out, then it counts in the denominator (I can see it coming).
3. Given a course with completion turned off, or no items with completion, then no progress bar is shown (not 0%).
4. Given 17 of 18 complete (94.4%), then the bar shows 94% (rounded down) so that 100% means all done.

### US-6 Completion report (P1)
As a teacher, I want a grid of students by items with completion status so that I can see who is behind.

Acceptance scenarios:
1. Given 120 students and 25 trackable items, when I open the report, then I see a grid paginated by 50 students, with a filter by group, sticky student names, and per-item counts "84/120 complete".
2. When I export, then I get an XLSX with one row per student, columns per item with values `Complete`, `Complete (passed)`, `Not passed`, `Incomplete`, and completion dates in `YYYY-MM-DD HH:mm`.
3. Given I am an assistant and the course is in separate group mode and I am not allowed to see all groups, then I see only students of my groups.

### US-7 Release on a date (P1)
As a teacher, I want lecture notes to appear on Monday 08:00 each week so that students follow the schedule.

Acceptance scenarios:
1. Given Page "Week 5 notes" has `available_from = 2027-03-15 08:00` (Asia/Baghdad), when a student opens the course at 2027-03-15 07:59, then the item shows greyed "Available from 15 March 08:00" and cannot be opened (direct URL → 403 with the same message).
2. At 08:00 the item opens without any job running (evaluated at request time).
3. Given `hide_when_restricted = true`, then before 08:00 the item is not listed at all.
4. Given `available_until = 2027-03-20 00:00`, then after that moment it shows "Available until end of 19 March" greyed (or hidden).
5. Given a section has `available_from = 2027-04-01 00:00`, then all its items are restricted until then, whatever their own dates.

### US-8 Restrict to groups (P1)
As a teacher, I want lab instructions visible only to "Lab A" so that each lab group sees its own sheet.

Acceptance scenarios:
1. Given item "Lab A sheet" is restricted to group "Lab A", then members of Lab A see and open it; other students see "Available to: Lab A" greyed, or nothing if `hide_when_restricted` is on.
2. Given the item is restricted to "Lab A" and "Lab B", then members of either group can open it.
3. Given a student is in no group, then they cannot open it.
4. Given teachers and assistants, then they always see and open it.
5. Given group "Lab A" is deleted, then the restriction row is removed; if no group remains, the item becomes hidden (`is_visible = false`) and teachers are notified "Lab A sheet was restricted to a group that was deleted; it is now hidden".

### US-9 Prerequisite: complete another item first (P2)
As a teacher, I want "Lab 2" to open only after the student completes "Quiz 1" so that students prepare first.

Acceptance scenarios:
1. Given "Lab 2" requires "Quiz 1" complete, when a student has not completed Quiz 1, then Lab 2 shows "Available after you complete Quiz 1".
2. Given the requirement is "passed", and the student's Quiz 1 state is `complete_fail`, then Lab 2 stays locked.
3. Given "Quiz 1" is deleted (bin), then the prerequisite is shown as "(missing activity)" and Lab 2 stays locked for students; teachers see a warning on Lab 2.
4. Given I try to make Quiz 1 require Lab 2 while Lab 2 requires Quiz 1, then I get "This would create a loop of prerequisites".

## 4. Functional requirements

### 4.1 Completion settings

- **FR-001** Each course MUST have `completion_enabled` (default true). When false, no completion UI is shown, no states are recorded, and progress is not computed; existing rows are kept.
  - Moodle: `course.enablecompletion`; `completion_info::is_enabled()`; site switch `$CFG->enablecompletion`.
- **FR-002** Each item MUST have `completion_mode` in (`none`, `manual`, `auto`). Default for new items: `manual` for page, file, folder, link, video; `none` for text; `auto` with `complete_on_submit` for assignments; `auto` with `complete_on_grade` for quizzes (site defaults; teacher can change).
  - Moodle: `COMPLETION_TRACKING_NONE = 0`, `MANUAL = 1`, `AUTOMATIC = 2` (`public/lib/completionlib.php`); defaults per type in `course_completion_defaults`.
- **FR-003** In `auto` mode at least one condition MUST be set. Conditions available per type:

| Type | on view | on submit | on grade | on pass |
| --- | --- | --- | --- | --- |
| page, file, folder, link, video | yes | no | no | no |
| text | no (manual only) | no | no | no |
| assignment | yes | yes | yes | yes (needs pass mark) |
| quiz | yes | yes (attempt finished) | yes | yes (needs pass mark) |
| discussion | yes | yes (posted at least once, P2) | no (v1) | no |

  - Moodle: `FEATURE_COMPLETION_TRACKS_VIEWS` per module (`label` false); grade conditions via `completiongradeitemnumber` and `completionpassgrade`; custom rules via `activity_custom_completion` (e.g. assign `completionsubmit`, quiz `completionattemptsexhausted`).
- **FR-004** "On pass" MUST be selectable only when the item's grade item has a pass mark greater than 0; saving with "on pass" and no pass mark MUST fail with "Set a pass mark first".
  - Moodle: `internal_get_grade_state()` only reports pass/fail when `gradepass > 0.000009`; otherwise any grade counts as complete.
- **FR-005** All set conditions MUST be combined with AND.
  - Moodle: `internal_get_state()` reduces all condition states: any INCOMPLETE → INCOMPLETE; else any FAIL → FAIL; else PASS if any PASS; else COMPLETE.

### 4.2 Completion states and triggers

- **FR-006** Completion state per (item, student) MUST be one of `incomplete` (no row), `complete`, `complete_pass`, `complete_fail`.
  - Moodle: `COMPLETION_INCOMPLETE 0`, `COMPLETE 1`, `COMPLETE_PASS 2`, `COMPLETE_FAIL 3`, `COMPLETE_FAIL_HIDDEN 4`. Kani does not store "fail hidden"; it is computed at display time (FR-011).
- **FR-007** Only students (course role `student`, status active) MUST be tracked. Teachers, assistants and viewers MUST NOT get rows.
  - Moodle: `completion_info::is_tracked_user()` uses `moodle/course:isincompletionreports` (students).
- **FR-008** Manual toggle MUST be allowed only for `manual` items that the student can currently access; it sets `complete` or deletes the row.
  - Moodle: `update_state()` with `COMPLETION_TRACKING_MANUAL` accepts COMPLETE or INCOMPLETE; `moodle/course:togglecompletion` (authenticated user).
- **FR-009** Every view of an item by a student MUST be recorded once in `content_item_views` (first view time and last view time), independent of completion settings; "on view" MUST be satisfied when a view row exists.
  - Moodle: `course_modules_viewed` written by `set_module_viewed()` only when `completionview` is on, so views before enabling are lost. Kani differs: views are always recorded, so enabling "on view" later counts past views.
- **FR-010** Auto completion MUST be re-evaluated by the `EvaluateItemCompletion` Action when: a view is recorded; a submission becomes final or is reverted to draft (spec 020); a quiz attempt is finished or abandoned (spec 033); a grade is set, changed, overridden, deleted or regraded (spec 040/034); grade visibility changes; item completion settings change (FR-019).
  - Moodle: `set_module_viewed()`, `update_state()`, `inform_grade_changed()` called by modules and the gradebook.
- **FR-011** Grade conditions MUST use the final grade (after overrides) of the item's grade item. "On grade" is met when a final grade exists. "On pass" gives `complete_pass` when `grade >= pass_mark`, else `complete_fail`. When the grade item or grade is hidden from the student (not released, spec 040/021), a failing state MUST be shown to the student as incomplete and MUST NOT satisfy prerequisites; passing states MAY show only after release (Q2).
  - Moodle: `internal_get_grade_state()` returns `COMPLETION_COMPLETE_FAIL_HIDDEN` for a hidden failing grade, which `get_core_completion_state()` turns into INCOMPLETE for the pass condition.
- **FR-012** When only "on grade" is set (not "on pass") and the grade item has a pass mark, the stored state MUST still be `complete_pass` or `complete_fail` for display, and `complete_fail` MUST count as done for progress and for prerequisites requiring `complete`.
  - Moodle: `count_modules_completed()` counts only `COMPLETE` and `COMPLETE_PASS`, so a graded-but-failed item without "require pass" still shows FAIL and is not counted. Kani differs: if the teacher only asked for "receive a grade", a failing grade meets it; showing "not done" contradicts the teacher's setting.
- **FR-013** Each state change MUST set `completed_at` (when becoming complete/pass/fail) and fire `ItemCompletionChanged`.

### 4.3 Override

- **FR-014** Teachers (and assistants, Q3) MUST be able to set a student's state to `complete` or `incomplete` for any item with completion; the row records `overridden_by` and `overridden_at`.
  - Moodle: `update_state($cm, $state, $userid, override=true)` requires `moodle/course:overridecompletion` (teacher, editingteacher, manager); records `overrideby`.
- **FR-015** An override to `complete` MUST hold against later automatic evaluations: automatic triggers MAY refine it to `complete_pass` but MUST NOT change it to incomplete or fail.
  - Moodle: `update_state()` keeps `overrideby` and holds COMPLETE/COMPLETE_PASS for automatic tracking ("upgrade only, never downgrade", MDL-37361).
- **FR-016** An override to `incomplete` MUST be released at the next automatic trigger (normal evaluation resumes, `overridden_by` cleared).
  - Moodle: same comment in `update_state()`: only a COMPLETE-or-better override holds.
- **FR-017** Every override MUST be audited (actor, student, item, old state, new state).

### 4.4 Changing completion settings

- **FR-018** When completion settings of an item change and completion rows exist for it, the form MUST warn "N students have completion data for this item. Changing the settings will recalculate it." before saving.
  - Moodle: `moodleform_mod` locks completion settings when data exists until the teacher clicks "Unlock completion settings" (`completionunlocked`); `update_moduleinfo()` then calls `completion_info::reset_all_state()`.
- **FR-019** After such a change, a queued job MUST recalculate the state for every tracked student: switching to `manual` keeps existing `complete` rows and drops pass/fail detail (`complete_pass`/`complete_fail` → `complete` only if they counted as complete); switching to `none` deletes all rows; switching to or within `auto` re-evaluates from views, submissions and grades; overrides to complete are kept (FR-015).
  - Moodle: `reset_all_state()`: manual → delete all state; auto → delete all and recalculate for previous and currently tracked users. Kani differs: does not wipe manual ticks students made.

### 4.5 Progress

- **FR-020** Course progress for a student MUST be `floor(100 × completed / trackable)` where trackable = items with `completion_mode <> 'none'` that are not deleted, are effectively visible to the student (spec 010 §5.1) and are not hidden from the student by an access rule with `hide_when_restricted` or by a group restriction excluding them; items greyed out (shown but restricted) count. Completed = trackable items in state `complete` or `complete_pass`, or `complete_fail` when FR-012 counts it. If trackable = 0 or completion is disabled, progress MUST be null.
  - Moodle: `core_completion\progress::get_course_progress_percentage()` returns `completed / count × 100` (float) over `get_user_activities_with_completion()` (visible or restricted on course page, excluding hidden and group-restricted) and `count_modules_completed()` (visible cms, COMPLETE or COMPLETE_PASS); returns null when completion is disabled or no activities. Kani differs: floor to integer so 100% means all done.
- **FR-021** Progress MUST be shown on the course page header and the dashboard course card (spec 052), and per student in the completion report.

### 4.6 Completion report

- **FR-022** The completion report MUST list tracked students (rows) by trackable items (columns, course order), with state icons, override marker, completion date on hover/tap, group filter, name search, pagination 50 rows, per-item completion counts, and XLSX export.
  - Moodle: `public/report/progress/` (Activity completion report).
- **FR-023** Assistants MUST see only students in their groups when the course is in separate group mode and assistants cannot see all groups (spec 004 switch `assistants_see_all_groups`).

### 4.7 Access rules: dates

- **FR-024** Items and sections MAY have `available_from` and `available_until`. A date rule is met when `(available_from IS NULL OR now >= available_from) AND (available_until IS NULL OR now < available_until)`.
  - Moodle: `availability_date\condition::is_available_for_all()`: from → `now >= time`; until → `now < time`.
- **FR-025** If both are set, `available_until` MUST be later than `available_from` (validation error otherwise).
- **FR-026** Dates MUST be entered and shown in the university time zone; when `available_until` is exactly midnight, the message MUST read "until end of {previous day}".
  - Moodle: `availability_date\condition::show_time()` subtracts one day for midnight "until" dates and uses the `full_until_date` string.
- **FR-027** Evaluation MUST happen at request time against the server clock; no job flips flags at the release moment. The outline cache stores the dates, not the result.

### 4.8 Access rules: groups

- **FR-028** Items and sections MAY be restricted to one or more groups of the same course (`content_item_groups`, `course_section_groups`). The rule is met when the student is a member of at least one listed group.
  - Moodle: `availability_group\condition::is_available()`: member of the specific group, or of any group when no group is chosen; a "must not" variant exists; users with `moodle/site:accessallgroups` bypass.
- **FR-029** The group's course MUST equal the item's course (enforced by composite FK).
- **FR-030** "Any group" and "not in group" variants MUST NOT be offered in v1.
- **FR-031** When the last group of a restriction is deleted, the item or section MUST become hidden (`is_visible = false`) and teachers notified, instead of silently opening to everyone.
  - Moodle: a deleted group shows "(Missing group)" (`availability_group` string `missing`) and the condition fails for everyone (group id not in user's groups).

### 4.9 Access rules: prerequisites (P2)

- **FR-032** Items and sections MAY require other items of the same course with a required state: `complete` (complete or pass), `passed` (`complete_pass` only), `not_complete`, `failed` (`complete_fail`). (P2)
  - Moodle: `availability_completion\condition::is_available()`: expected COMPLETE also accepts PASS; INCOMPLETE also accepts FAIL; PASS and FAIL need exact match; missing or deleting activity → false; option "previous activity with completion" (`OPTION_PREVIOUS = -1`).
- **FR-033** A prerequisite MUST reference an item with completion enabled; saving a prerequisite loop (directly or indirectly) MUST fail.
- **FR-034** A prerequisite pointing to an item in the bin or purged MUST evaluate as not met and show "(missing activity)"; purge cascades the prerequisite row and the dependent item becomes hidden with a teacher notification (same rule as FR-031).
- **FR-035** "Previous activity with completion" MUST NOT be offered in v1.

### 4.10 Combining rules and display

- **FR-036** An item is accessible to a student when ALL hold: section date rule, section group rule, section prerequisites (P2), item date rule, item group rule, item prerequisites (P2). No OR or NOT combinations in v1.
  - Moodle: `core_availability\tree` supports `&`, `|`, `!&`, `!|` and nesting; section availability is checked before the module's (`info_module`). Kani differs: AND only; research database/02 section 5.3 plans a JSONB tree with an `availability_references` table if OR is needed later.
- **FR-037** When an item is effectively visible but not accessible: if `hide_when_restricted = false` (default), it MUST be listed greyed out with the reasons in plain language (one line per unmet rule, e.g. "Available from 15 March 08:00", "Available to: Lab A, Lab B", "Available after you complete Quiz 1"); if `hide_when_restricted = true`, it MUST NOT be listed. A group restriction the student does not meet SHOULD default to hidden for that item (setting per item; default `hide_when_restricted = true` when a group rule exists) so students do not see other groups' material titles.
  - Moodle: per-condition eye icon (`showc` for AND trees); `cm_info::update_user_visible()` sets `uservisibleoncoursepage` true when the cm is visible and has `availableinfo`.
- **FR-038** Teachers, assistants, viewers, org_managers and org_viewers in scope MUST bypass access rules and see a badge summarising them ("From 15 March 08:00 - Lab A").
  - Moodle: `moodle/course:ignoreavailabilityrestrictions` (manager, coursecreator, editingteacher, teacher).
- **FR-039** All entry points (item view, file download, link open, assignment submit, quiz start, autosave) MUST enforce access through one `ItemAccessPolicy`; an inaccessible item MUST return 403 with the reasons; a hidden item MUST return 404.
- **FR-040** Access rules MUST NOT change deadlines: an assignment due date or quiz close time remains as set even if `available_until` is earlier or later (the stricter wins in practice; the form warns when `available_until` is before the due date).

## 5. Business rules and calculations

### 5.1 Completion state evaluation (auto mode)

```
conds = []
if complete_on_view:   conds += view_exists ? COMPLETE : INCOMPLETE
if complete_on_submit: conds += final_submission_or_finished_attempt ? COMPLETE : INCOMPLETE
if complete_on_grade:  conds += final_grade == null ? INCOMPLETE
                              : (pass_mark > 0 ? (grade >= pass_mark ? PASS : FAIL) : COMPLETE)
if complete_on_pass:   conds += final_grade == null ? INCOMPLETE
                              : (grade >= pass_mark ? PASS : FAIL)

state = reduce(conds):
    any INCOMPLETE -> incomplete
    any FAIL                     -> complete_fail   (counts as done only when "on pass" is not set, FR-012)
    any PASS                     -> complete_pass
    else                         -> complete

if override = complete and state in (incomplete, complete_fail): state = complete   (FR-015)
```

Display to student: if state = `complete_fail` and the grade is not released → show "incomplete".

### 5.2 Completion state machine (per item, per student)

```mermaid
stateDiagram-v2
    [*] --> incomplete
    incomplete --> complete: manual tick / auto conditions met / teacher override
    complete --> incomplete: manual untick / auto condition lost (e.g. submission reverted, grade deleted) unless override holds
    incomplete --> complete_pass: graded >= pass mark
    incomplete --> complete_fail: graded < pass mark
    complete_fail --> complete_pass: regrade or new attempt >= pass mark
    complete_pass --> complete_fail: regrade < pass mark (no complete override)
    complete_fail --> complete: teacher override to complete
    complete_pass --> incomplete: grade deleted (no override)
```

### 5.3 Progress

`progress = trackable == 0 ? null : floor(100 × done / trackable)`

Example: trackable 18, done 9 → 50. Trackable 18, done 17 → floor(94.44) = 94.

### 5.4 Access evaluation order

```
visible = course, section, item visibility (spec 010)          -> if false: 404 / not listed
rules   = [section dates, section groups, section prereqs, item dates, item groups, item prereqs]
unmet   = rules where not met
if unmet empty: accessible
else if any unmet rule's owner has hide_when_restricted: not listed (404 on direct access)
else: listed greyed with unmet reasons (403 on direct access)
```

### 5.5 Date display examples (locale English, Western digits)

| Stored (Asia/Baghdad) | Message |
| --- | --- |
| from 2027-03-15 08:00 | Available from 15 March 2027, 08:00 |
| from 2027-03-15 00:00 | Available from 15 March 2027 |
| until 2027-03-20 00:00 | Available until end of 19 March 2027 |
| until 2027-03-20 17:00 | Available until 20 March 2027, 17:00 |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Set completion settings and access rules on items and sections | teacher; org_manager, site_admin acting in course | course / org unit / site |
| Toggle own manual completion | student (active, item accessible) | own |
| Override a student's completion | teacher; assistant if Q3 = yes (own groups in separate mode) | course |
| View completion report | teacher, assistant (group-limited per spec 004), org_manager, org_viewer, site_admin | course / org unit / site |
| Export completion report | teacher, org_manager, site_admin | course / org unit / site |
| See own progress and ticks | student | own |
| Bypass access rules | teacher, assistant, viewer, org_manager, org_viewer, site_admin | course / org unit / site |
| Enable completion site-wide; set default completion per type | site_admin | site |
| Enable or disable completion for a course | teacher, org_manager, site_admin | course / org unit / site |

Moodle reference: `moodle/course:togglecompletion` (user), `moodle/course:overridecompletion` and `markcomplete` (teacher, editingteacher, manager), `moodle/course:ignoreavailabilityrestrictions`, `moodle/site:accessallgroups`.

## 7. Data model

### 7.1 Columns on `content_items` (table owned by spec 011)

| Column | Type | Notes |
| --- | --- | --- |
| completion_mode | text NOT NULL DEFAULT 'none' | CHECK IN ('none','manual','auto') |
| complete_on_view | boolean NOT NULL DEFAULT false | |
| complete_on_submit | boolean NOT NULL DEFAULT false | |
| complete_on_grade | boolean NOT NULL DEFAULT false | |
| complete_on_pass | boolean NOT NULL DEFAULT false | |
| available_from, available_until | timestamptz NULL | CHECK until > from |
| hide_when_restricted | boolean NOT NULL DEFAULT false | |

CHECK (completion_mode = 'auto' OR NOT (complete_on_view OR complete_on_submit OR complete_on_grade OR complete_on_pass));
CHECK (completion_mode <> 'auto' OR (complete_on_view OR complete_on_submit OR complete_on_grade OR complete_on_pass));
CHECK (type <> 'text' OR completion_mode IN ('none','manual')).

Same `available_from`, `available_until`, `hide_when_restricted` on `course_sections` (spec 010).

### 7.2 `content_item_completions`

| Column | Type | Notes |
| --- | --- | --- |
| content_item_id | bigint NOT NULL FK content_items(id) ON DELETE CASCADE | |
| user_id | bigint NOT NULL FK users(id) ON DELETE CASCADE | |
| course_id | bigint NOT NULL FK courses(id) ON DELETE CASCADE | denormalised for per-course progress queries; equals item's course (enforced in Action and a trigger-free check via composite FK below) |
| state | text NOT NULL | CHECK IN ('complete','complete_pass','complete_fail') |
| completed_at | timestamptz NOT NULL | |
| overridden_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| override_state | text NULL | CHECK IN ('complete','incomplete'); NULL = no override |
| overridden_at | timestamptz NULL | |
| updated_at | timestamptz NOT NULL | |

PK (content_item_id, user_id). Composite FK (content_item_id, course_id) → content_items(id, course_id) requires UNIQUE (id, course_id) on `content_items` (added by this spec). Index (user_id, course_id) for progress and dashboard.

An override to incomplete is not stored: it deletes the row (or sets `override_state = 'incomplete'` when needed to block a stale automatic state until the next trigger) and is audited (FR-016, FR-017).

### 7.3 `content_item_views`

| Column | Type | Notes |
| --- | --- | --- |
| content_item_id | bigint NOT NULL FK content_items(id) ON DELETE CASCADE | |
| user_id | bigint NOT NULL FK users(id) ON DELETE CASCADE | |
| first_viewed_at | timestamptz NOT NULL | |
| last_viewed_at | timestamptz NOT NULL | |
| view_count | integer NOT NULL DEFAULT 1 | |

PK (content_item_id, user_id). Writes go through a Redis buffer flushed every 60 seconds, except the first view of an item with "on view", which is written synchronously so the tick appears immediately. This table also serves "recently accessed items" (replacing research's `content_item_user_access`).

Moodle: `course_modules_viewed` (`coursemoduleid`, `userid`) and `block_recentlyaccesseditems`.

### 7.4 `content_item_groups` and `course_section_groups`

| Table | Columns |
| --- | --- |
| `content_item_groups` | `content_item_id` bigint, `course_id` bigint, `group_id` bigint; PK (content_item_id, group_id); FK (content_item_id, course_id) → content_items(id, course_id) ON DELETE CASCADE; FK (group_id, course_id) → course_groups(id, course_id) ON DELETE CASCADE |
| `course_section_groups` | `section_id`, `course_id`, `group_id`; PK (section_id, group_id); FK (section_id, course_id) → course_sections(id, course_id) ON DELETE CASCADE; FK (group_id, course_id) → course_groups(id, course_id) ON DELETE CASCADE |

Requires UNIQUE (id, course_id) on `course_groups` (spec 004). Index (group_id) on both for "what is restricted to this group".

Cascade from a deleted group triggers FR-031 through the `DeleteGroup` Action (spec 004), which first lists affected items and sections, then hides those left with no group, then deletes the group (no DB trigger, no observer).

### 7.5 `content_item_prerequisites` (P2)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL | |
| content_item_id | bigint NULL | dependent item; FK (content_item_id, course_id) → content_items(id, course_id) ON DELETE CASCADE |
| section_id | bigint NULL | dependent section; FK (section_id, course_id) → course_sections(id, course_id) ON DELETE CASCADE |
| required_item_id | bigint NOT NULL | FK (required_item_id, course_id) → content_items(id, course_id) ON DELETE CASCADE |
| required_state | text NOT NULL | CHECK IN ('complete','passed','not_complete','failed') |

CHECK (num_nonnulls(content_item_id, section_id) = 1); CHECK (content_item_id IS DISTINCT FROM required_item_id); UNIQUE (content_item_id, required_item_id), UNIQUE (section_id, required_item_id). Loop detection in the Action (recursive CTE).

### 7.6 Site settings

| Key | Default |
| --- | --- |
| `completion.enabled` | true |
| `completion.default_mode.{type}` | as FR-002 |
| `views.flush_seconds` | 60 |

### 7.7 Code structure

- Actions: `ToggleManualCompletion`, `RecordItemView`, `EvaluateItemCompletion`, `OverrideCompletion`, `RecalculateItemCompletions` (job), `SaveAccessRules`, `ComputeCourseProgress`.
- Policy/service: `ItemAccessPolicy` (pure, takes outline DTO + user context: group ids, completion map, now) so it is unit-testable without the database.
- Query Builders: `ContentItemCompletionQuery` (`forUserInCourses`, `forItem`), `ContentItemViewQuery`.
- DTOs: `CompletionStateData`, `AccessDecisionData` (accessible, listed, reasons[]), `ProgressData`.

## 8. Events, notifications and audit

| Domain event | When | Notification | Audit |
| --- | --- | --- | --- |
| `ItemCompletionChanged` | any state change | none to students (UI updates); feeds dashboard progress cache | not audited for automatic and manual student changes (high volume) |
| `CompletionOverridden` | teacher override | in-app to the student "Your teacher marked {item} as complete" (setting, default on) | `completion.overridden` (actor, student, item, old, new) |
| `CompletionSettingsChanged` | item completion settings saved with existing data | none | `content_item.updated` includes completion fields |
| `ItemRestrictionOrphaned` | last group or prerequisite of a rule deleted; item hidden | in-app + email to course teachers | `content_item.auto_hidden` |
| `AccessRulesChanged` | rules saved | none | `content_item.updated` (rule fields) |

Release notifications at `available_from` are handled by spec 011 FR-062 (scheduled "new content" notification).

## 9. Interface notes

- Item on course page (student): completion control at the inline-end of the row: manual items show an outlined "Mark as done" button that becomes a filled "Done" with tick; auto items show the condition chips ("View", "Submit", "Pass") with ticks per met condition; pass/fail shows tick or cross plus text (not colour alone).
- Restricted items: lock icon, greyed title, reasons listed under the title; tapping shows the same reasons in a sheet.
- Progress: thin bar plus "50% done" text in the course header; dashboard card shows the same (brand indigo on paper; no green).
- Item form "Completion" panel: radio None / Students mark as done / Automatic; checkboxes for conditions available to the type; inline warning when data exists (FR-018).
- Item form "Availability" panel: two datetime pickers (university time zone stated), group multi-select, "Hide completely when not available" switch, P2 "Requires completion of" picker.
- Completion report: Classic: dense table with sticky header and first column; Modern: same table with card summary per item on phones (tap an item to see student list).
- RTL: control positions mirror via logical properties; dates and percentages use Western digits ("50%", "15 March 2027, 08:00").
- Phone-first: the tick button is at least 44 px; report on phones defaults to the per-item view.

## 10. Performance and Octane notes

| Operation | Budget |
| --- | --- |
| Course page overlay for a student | 1 query completions `WHERE user_id = ? AND course_id = ?`; 1 query user's group ids in the course (also used by spec 004, cached per request); prerequisites read from the outline cache; access computed in PHP |
| Dashboard progress for 8 courses | 1 query completions grouped by course for the user + outlines from Redis (mget) |
| Manual toggle | 1 upsert/delete + progress cache bust (Redis key `progress:{course}:{user}`) |
| View recording | Redis `HSET` buffer; synchronous insert only when the item has "on view" and no completion row |
| Completion report (120 × 25) | 1 query members page, 1 query completions for those members and the course, 1 query groups; no per-cell queries |
| Recalculation job (FR-019) | Chunks of 500 students; set-based evaluation using joins to views, submissions, grades |

- Quiz deadline spike: completion evaluation triggered by 3,000 quiz submissions MUST be queued on the `default` queue (not the exam queue) and coalesced per (item, user); the submit request itself does not wait for completion.
- Progress cache: `progress:{course_id}:{user_id}:v{structure_version}` in Redis, TTL 1 day, deleted on `ItemCompletionChanged` for that user and course; structure changes invalidate via the version in the key.
- Octane: `ItemAccessPolicy` receives `now` as a parameter (Carbon immutable) per request; no clock or user in statics.

## 11. Edge cases

- Student completes an item, then the teacher hides it: the row is kept; progress excludes it while hidden; it counts again when shown.
- Item deleted (bin): excluded from progress; restored with rows intact.
- Student unenrolled then re-enrolled: completion rows kept (they belong to user and item), so progress returns (Q4).
- Submission reverted to draft by the teacher (spec 021): "on submit" re-evaluated; state may drop to incomplete unless an override holds.
- Grade deleted: "on grade" re-evaluated → incomplete unless override.
- Quiz with multiple attempts and "on pass": state follows the quiz's final grade (grading method highest/average/first/last, spec 034).
- Pass mark removed from a grade item while "on pass" is set: saving the gradebook change MUST warn; evaluation treats pass mark 0 as "any grade passes" and shows a teacher warning on the item.
- Date rule where `available_from` is in the past and `available_until` in the past: item locked "Available until end of ..." (closed).
- Section restricted to Lab A and item inside restricted to Lab B: no student can access (AND); the item form warns "Section is restricted to Lab A; this item will never be available to anyone".
- Clock skew between app servers: all evaluation uses the database server time or NTP-synced servers; a request at 07:59:59.900 might open at 08:00:00 on another node — acceptable.
- Timezone setting changed by admin: stored timestamps unchanged; display changes (warning shown on the settings page).
- Prerequisite item in another course: impossible (composite FK).
- Student in 0 groups and item restricted to groups but `hide_when_restricted` false: greyed with "Available to: Lab A".
- Completion turned off for the course while rows exist: rows kept; turning it on again restores progress.
- 3,000 students tick the same item within a minute after a lecture: 3,000 single-row upserts with PK; no lock contention beyond the row.

## 12. Out of scope for v1

| Item | Later |
| --- | --- |
| Course completion (criteria, aggregation, certificates) | Later (training market) |
| "Expect completed on" dates in timeline | Later |
| OR / NOT rule trees, nested conditions | Later (JSONB tree + references table, research database/02 §5.3) |
| Grade-range condition, grouping condition, user profile condition | Later / never (profile) |
| "Previous activity with completion" shortcut | Later |
| Default completion per type per course (site defaults only in v1) | Later |
| Bulk edit of completion settings across items | P2 via spec 010 bulk edit (add "Set completion") |
| Discussion "post N times" rule | P2 with discussions spec |
| Self-completion of the whole course | Later |

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `course.enablecompletion` | `courses.completion_enabled` |
| `course_modules.completion` 0/1/2 | `completion_mode` none/manual/auto |
| `completionview = 1` | `complete_on_view` |
| `completiongradeitemnumber` not null | `complete_on_grade` |
| `completionpassgrade = 1` | `complete_on_pass` |
| assign `completionsubmit`, quiz attempt rules | `complete_on_submit`; `completionattemptsexhausted` and `completionminattempts` dropped (reported) |
| `completionexpected` | dropped (reported) |
| `course_modules_completion` (user data) | not imported in v1 (course content only) |
| availability JSON `{"type":"date","d":">=","t":...}` | `available_from` (multiple from-dates: latest wins; reported) |
| `{"type":"date","d":"<","t":...}` | `available_until` (earliest wins) |
| `{"type":"group","id":N}` | `content_item_groups` (group mapped by name if groups are imported; else dropped and item hidden, reported) |
| `{"type":"group"}` (any group) | dropped, item hidden, reported |
| `{"type":"completion","cm":N,"e":1/0/2/3}` | P2 `content_item_prerequisites` with `complete` / `not_complete` / `passed` / `failed`; `cm = -1` (previous) resolved to the previous item with completion at import time |
| `showc` / `show` flags | `hide_when_restricted = !show` (if any child hidden → true) |
| `op` `|`, `!&`, `!|`, nested trees, grade, grouping, profile conditions | not imported; item hidden; listed in report for manual review |

## 14. Open questions

| # | Question | Default guess |
| --- | --- | --- |
| Q1 | Do pilot lecturers want completion on by default for every new course, or off until they turn it on? | On, with manual mode for resources (guess) |
| Q2 | Should a "passed" tick show before grades are released (it reveals the result)? | No; show only after release (guess; ties to spec 021 release switch) |
| Q3 | Can assistants override completion? | Yes for their groups (guess) |
| Q4 | On re-enrolment, keep old completion (same course) or reset? | Keep (guess) |
| Q5 | Should group-restricted items be hidden by default from non-members (privacy of titles) or greyed (transparency)? | Hidden by default (guess) |
