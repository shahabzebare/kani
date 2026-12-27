# Advanced marking workflow

Spec ID: 116 | Status: Draft | Version scope: later | Depends on: 002 (roles and permissions), 004 (groups), 020 (assignment submission), 021 (assignment grading), 040 (gradebook), 050 (notifications), 060 (audit log), 101 (rubrics and marking guides), 108 (group submissions), 109 (PDF annotation, per-marker layers)

## Summary

For coursework and exams that need more than "grade, then release", a teacher can switch an assignment to the marking workflow: each script moves through Not marked, In marking, Marking completed, In review, Ready for release and Released, and students see nothing until Released. The teacher can allocate markers to students (by hand or spread evenly), ask for double marking (2 or more required markers, optional extra markers), and let Kani compute the agreed grade (average or maximum) or have it agreed by hand. Markers can mark independently (they do not see each other's marks until their own is complete), a reviewer moderates a sample, and anonymous marking (021 US-11) extends to the whole workflow with a one-way reveal.

Why later: kani-mapping.md section 2 puts only the "Release grades" switch in v1 (021 FR-021); features 03 marks "full marking workflow, allocation" and "multiple markers" as later ("UK-style double marking; rare in Iraq/KRG"), while exam committees in KRG universities do review final-exam marks. Build it after 101 (rubrics, reused per marker) and 109 (per-marker annotation layers), when a pilot faculty asks for second marking or committee review of final coursework.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Turns the workflow on, sets marker counts and the agreement method, allocates markers, marks, agrees grades, reviews, returns scripts to markers, releases, reveals identities |
| assistant | Marks the students allocated to them (or their groups when allocation is off) when `assistants_can_grade` is on; sets own marks to Marking completed; cannot review, agree or release |
| org_manager | Read-only progress view; reviews (moderates) when the university setting `marking.org_managers_can_review` is on (exam committee in a department) |
| org_viewer, viewer (course) | Read-only progress counts; no marks |
| student | Sees nothing about marking until Released; then the agreed grade and released feedback (021) |
| site_admin | Everything; sees identities while anonymous (021) |
| registrar, guest | No access |

"Marker" below means any teacher or assistant allocated to a student (or, when allocation is off, any user who may grade that student under 021). "Reviewer" means a user holding `assignment.review_grades` in the course.

## User stories

### US-1 Turn on the marking workflow (P1)
As a teacher, I want grades to pass through marking, review and release stages, so that half-checked marks never reach students.

Acceptance scenarios:
1. Given assignment "Final project" (max 40, no grades yet), When I set Release mode = "Marking workflow" with "Review required" on and save, Then `grade_release_mode = 'workflow'`, `review_required = true`, and the grading queue shows a "Marking state" column with every student "Not marked".
2. Given the workflow is on, When I save a grade for S1, Then S1's state becomes "In marking" automatically, the student sees "Submitted for grading" only, and the gradebook student view shows nothing for this item.
3. Given 30 grades already saved in manual release mode (021) and none released, When I switch to "Marking workflow", Then the 30 grades get state "Marking completed" and the other students "Not marked"; released grades (if any) get "Released".
4. Given the workflow is on and 5 grades are Released, When I try to switch back to "Manual", Then I must confirm "Unreleased grades (25) will become 'graded, not released'. Released grades stay released."; states are kept in history.

### US-2 Mark and complete (single marker) (P1)
As a marker, I want to save my mark as I go and mark it complete when I am done, so that the teacher knows which scripts are finished.

Acceptance scenarios:
1. Given I am allocated to S2, When I enter 31 and press Save, Then the mark is stored, the state is "In marking", and nothing is visible to S2.
2. When I press "Mark as complete", Then the state becomes "Marking completed" and the queue counter "Completed 1 of 60" updates.
3. Given my mark is empty, When I press "Mark as complete", Then it is refused with "Enter a mark before completing".
4. Given S2 is "Marking completed" and review has not started, When I press "Reopen my marking", Then the state returns to "In marking".
5. Given S2 is "In review", Then my mark and feedback are read-only with "With the reviewer since 14:20".

### US-3 Allocate markers (P1)
As a teacher of a course with 300 students and 3 assistants, I want to split the scripts among markers, so that each marker sees only their own pile.

Acceptance scenarios:
1. Given allocation is on, When I select 300 students and choose "Distribute evenly" among Rawa, Hemin and Shilan, Then each gets 100 students (differences at most 1), assigned in a random order seeded per request, and each marker gets one in-app and email message "You have 100 scripts to mark for Final project (due 2027-06-10)".
2. Given "Keep groups together" is ticked and groups "Lab A" (20) … "Lab O" (20), Then whole groups are assigned to markers (sizes as even as possible) and each group goes to one marker.
3. Given Rawa (assistant) is allocated 100 students, When she opens the queue, Then the default filter is "Allocated to me" and she cannot open students allocated to others (403).
4. Given S3 is allocated to Hemin and Hemin has saved a mark, When I try to reallocate S3 to Shilan, Then I must give a reason (5 to 500 characters); Hemin's mark is kept as "superseded" and not used in any calculation; if S3 is later allocated back to Hemin, his mark is used again.
5. Given S4 is "Ready for release", Then the required-marker allocation for S4 is read-only.
6. Given allocation is on and S5 has no marker, Then S5 appears under the filter "No marker" and only teachers can grade S5.

### US-4 Double marking with an agreed grade (P2)
As an exam office, I want two markers to mark each final project and an agreed grade to be worked out, so that grades are fair.

Acceptance scenarios:
1. Given required markers = 2, agreement = Average, rounding = "2 decimals", When marker 1 completes with 30 and marker 2 completes with 33, Then the agreed grade 31.50 is written to `assignment_grades.points` with `agreed_method = 'average'`, and the state becomes "Marking completed".
2. Given agreement = Average and rounding "Whole number, half up", Then marks 30 and 33 give 32 (31.5 rounds up); "Whole number, down" gives 31; "Whole number, up" gives 32.
3. Given agreement = Maximum, Then marks 30 and 33 give 33.00.
4. Given agreement = Manual, When both marks are complete, Then the state is "Marking completed" with the badge "Agreement needed", and the agreeing user (lead marker or teacher) enters 32 with a note; the agreed grade is 32.00 with `agreed_method = 'manual'`.
5. Given marker 2 has not completed, Then the agreed grade and state controls are disabled with "Waiting for 1 of 2 markers"; a teacher may override with a reason (P2), stored with `agreed_method = 'override'`.
6. Given marker 1 reopens and changes 30 to 28 after the agreed grade was computed (Average), Then the agreed grade is cleared until marker 1 completes again, then recomputed as 30.50.
7. Given discrepancy threshold 10% of max (4 points) and marks 24 and 33 (difference 9), Then the row gets the flag "Marks differ by 9.00" and is excluded from automatic agreement until the teacher chooses "Use agreement method anyway" or "Add optional marker".

### US-5 Independent marking (P2)
As a second marker, I want not to see the first marker's mark until I finish mine, so that my judgement is not influenced.

Acceptance scenarios:
1. Given marks visibility = Independent, When marker 2 opens S6 while marker 1 has completed 30, Then marker 2 sees "Marker 1: completed" without the mark, feedback, rubric filling or annotation layer.
2. When marker 2 completes, Then both marks, feedback and annotation layers become visible to both markers and to the agreeing user.
3. Given marks visibility = Open, Then every marker sees the other marks as they are saved.
4. Given I am a teacher not allocated to S6, Then I always see all marks (I may need to agree or review).

### US-6 Optional marker for disputed scripts (P2)
As a teacher, I want to add a third marker only for scripts where the two markers disagree, so that I don't triple-mark everything.

Acceptance scenarios:
1. Given optional markers = 1 and S7 flagged for discrepancy, When I enable the optional marker for S7 and allocate Dr Lana, Then the expected marker count for S7 becomes 3 and any computed agreed grade is cleared until Dr Lana completes.
2. Given agreement = Average, When Dr Lana completes with 30, Then the agreed grade is the average of the three marks.
3. Given optional markers were never enabled for S8, Then S8's agreed grade uses only the 2 required marks.

### US-7 Review and moderation (P1 for review, P2 for sampling)
As a reviewer (head of the exam committee), I want to check a sample of marked scripts and send problems back, so that marking quality is checked before release.

Acceptance scenarios:
1. Given review is required and 60 scripts are "Marking completed", When I open "Review", Then I see a sample proposed by the rule "all fails, the 3 highest, and 10% random (at least 5)", here 14 scripts, and I can add or remove scripts.
2. When I press "Start review" on the sample, Then those 14 become "In review" and markers see them read-only.
3. When I approve 12 of them, Then they become "Ready for release".
4. When I return S9 with the comment "Question 3 marked too generously; please recheck", Then S9 goes back to "In marking" for its marker(s), each marker gets an in-app message with the comment, and the comment is kept in S9's history.
5. Given the sample is approved, When I press "Approve the rest without review" and confirm, Then the 46 scripts outside the sample that are "Marking completed" become "Ready for release" with the transition note "Approved after sample review".
6. Given review is not required, Then a teacher can move "Marking completed" directly to "Ready for release".

### US-8 Release (P1)
As a teacher, I want to release all ready grades at once, so that every student gets results at the same time.

Acceptance scenarios:
1. Given 58 "Ready for release" and 2 "In review", When I press "Release ready grades (58)" and confirm, Then the 58 rows become "Released" with `released_at` = now, students see grades and feedback (021 FR-026), the gradebook shows them, and notifications go per 021 FR-033.
2. Given "Release selected" on 3 ready rows, Then only those 3 are released.
3. Given a row is "Marking completed" (not ready), Then it is not released by "Release ready grades" and "Release selected" skips it with "S10: not ready for release".
4. Given a released grade 31.50, When the teacher changes it to 33 with reason "Re-mark after appeal", Then the grade stays released, the student sees 33.00 and is notified per 021 (if ticked), and a `grade_events` row records the reason. There is no move back from Released.
5. Given "Release on date" (P2) set to 2027-06-15 09:00 (Asia/Baghdad), Then at that time all rows that are "Ready for release" are released by the scheduler; rows not ready are skipped and the teacher is told the count.

### US-9 Anonymous marking with the workflow (P2)
As an exam office, I want markers and reviewers to see participant codes only, and to reveal identities once at the end, so that marking is blind.

Acceptance scenarios:
1. Given anonymous marking (021 US-11) and the workflow are on, Then markers, reviewers and the allocation screen show "Participant 482913" codes only; allocation by code works; group names are hidden from markers.
2. Given identities are not revealed, Then "Release" is disabled with "Reveal identities first", unless the assignment setting "Allow release before reveal" is on.
3. Given identities are not revealed, Then the gradebook column for this assignment shows "Anonymous marking in progress" instead of marks for every viewer except site_admin, so teachers cannot match marks to names there.
4. When the teacher reveals identities (typing the assignment title) while 2 scripts are still "In marking", Then a warning lists "2 scripts are not finished" and requires a second confirmation; the reveal is one-way and audited.
5. Given "Allow release before reveal" is on, When a ready grade is released, Then the student sees it, and the gradebook shows the released marks with names to teachers, with the warning on the setting "Released marks will be visible with names in the gradebook".

### US-10 Track marking progress (P1)
As a teacher, I want to see who has finished marking, so that I can chase markers before the deadline.

Acceptance scenarios:
1. Given 3 markers, When I open "Marking progress", Then I see per marker: allocated 100, not started 20, in marking 30, completed 50, and per state totals for the whole assignment.
2. Given marking due date 2027-06-10 23:59 (Asia/Baghdad) and Hemin has 40 not completed, When it is 2027-06-08 09:00, Then Hemin gets one reminder "40 scripts left to mark for Final project, due 2027-06-10" (in-app, email).
3. Given the marking due date has passed, Then markers with unfinished scripts appear with an "Overdue" badge (warning colour with the word, not colour only); no automatic action is taken.

### US-11 Change multi-marking settings after marks exist (P2)
As a teacher, I want to change the agreement method safely, so that existing agreed grades are handled as I choose.

Acceptance scenarios:
1. Given 20 agreed grades with Average, When I change agreement to Maximum, Then saving requires a choice "Keep current agreed grades", "Recalculate agreed grades" or "Clear agreed grades".
2. Given I choose "Recalculate", Then the 20 are recomputed with Maximum in one queued job with a shared `request_id` and a `grade_events` row each.
3. Given 15 students each have 2 allocated required markers, When I reduce required markers from 2 to 1, Then it is refused with "Remove the second marker from 15 students first".
4. Given I increase required markers from 1 to 2 with 10 completed single marks, Then I must choose how existing grades are handled ("Keep" leaves the 10 agreed as they are; "Clear" empties them until a second mark is completed).

## Functional requirements

### Workflow mode and states

- **FR-001** 021's `grade_release_mode` MUST accept a third value `workflow`. In `workflow` mode a grade is visible to students only after the state `released`; `released_at` MUST be set only by the release transition.
  Moodle: `assign.markingworkflow`; `gradebook_item_update()` pushes −1 to the gradebook while `get_grading_status()` is not `released` (`mod/assign/locallib.php`); `assign::cron()` mails only released grades.
- **FR-002** Each latest-attempt grade row MUST have `workflow_state` in (`not_marked`, `in_marking`, `marking_completed`, `in_review`, `ready_for_release`, `released`); a new attempt (020 reopen) MUST start at `not_marked`.
  Moodle: `ASSIGN_MARKING_WORKFLOW_STATE_*` constants (`notmarked`, `inmarking`, `readyforreview` shown as "Marking completed", `inreview`, `readyforrelease`, `released`); state stored per student in `assign_user_flags.workflowstate`, not per attempt. Kani differs: per attempt, on the grade row, so a reopened attempt cannot inherit "Released".
- **FR-003** Only the transitions in the state diagram (Business rules) MUST be allowed; any other requested transition MUST be refused per row with a reason.
  Kani differs: Moodle lets a user set any state their capabilities list (`get_marking_workflow_states_for_current_user()`, `apply_grade_to_user()` accepts any `$validstates` key), so a marker can jump from Not marked to Marking completed and a releaser can go straight from Not marked to Released.
- **FR-004** Saving a mark or feedback on a `not_marked` row MUST move it to `in_marking` automatically.
- **FR-005** `marking_completed` MUST require a mark (points not null) for every expected marker of that row (or the single mark).
  Moodle: `validate_mark_workflow_state()` forces `inmarking` when Marking completed is requested without a mark; `mark_is_marked()` requires state `readyforreview` and `mark >= 0`.
- **FR-006** The grade value MUST be read-only in `in_review` (for markers) and in `ready_for_release` (for everyone); to change it, a reviewer or teacher moves the row back (`ready_for_release` → `in_review`, `in_review` → `in_marking`).
  Moodle: `workflow_state_locked()` locks `readyforrelease` and `released`; `grading_locked()` freezes the grade field.
- **FR-007** A `released` grade MUST NOT move back to another state. A user with `assignment.release_grades` MAY edit it with a reason (5 to 500 characters); it stays released and 021 FR-024 and FR-033 apply.
  Kani differs: in Moodle a teacher moves a released grade back to In review to edit it, and `gradebook_item_update()` then pushes −1, so the student's grade disappears from the gradebook until re-release.
- **FR-008** Switching an assignment into `workflow` mode MUST map existing grades: released → `released`; graded and not released → `marking_completed`; others → `not_marked`. Switching out of `workflow` MUST require confirmation with counts; unreleased rows become 021 "graded, not released".
- **FR-009** "Review required" (`review_required`, default on when the workflow is turned on) MUST make `in_review` mandatory between `marking_completed` and `ready_for_release`, except through the sample rule (FR-033).

### Allocation

- **FR-010** "Marker allocation" (`marker_allocation`, default off) MUST be available only in workflow mode. When on, a marker MUST be able to view and grade only students (or groups, 108) allocated to them; teachers MUST be able to view all students; assistants without an allocation see nobody, with the notice "No scripts are allocated to you".
  Moodle: `apply_grade_to_user()` silently returns when the user is not an allocated marker (`$this->is_marking() && markingallocation`), but the grading table still lists every student the marker's groups allow, and only users with `manageallocations` get the marker filter (`gradingtable.php`). Kani differs: allocation also limits what a marker sees, and the marker's default filter is "Allocated to me".
- **FR-011** Allocation MUST replace 002 FR-033's group limit for assistants on this assignment: an allocated assistant may grade allocated students outside their groups.
- **FR-012** Allocatable markers MUST be active course members with `assignment.grade` in the course (teachers; assistants when `assistants_can_grade`). A user MUST NOT be allocated to their own submission or to a student twice on one assignment.
  Moodle: `process_set_batch_marking_allocation()` lists `get_enrolled_users($context, 'mod/assign:grade')`; duplicates are dropped in `update_marker_allocations()`.
- **FR-013** Allocation MUST be per student, or per group submission when 108 group mode is on (`group_id` instead of `student_id`).
  Kani differs: Moodle skips allocation for team submissions (`apply_grade_to_user()`: "Update allocated markers, but only if this is not a group submission").
- **FR-014** Allocation positions MUST be 1..`required_marker_count` (required) then `required_marker_count + 1`..total (optional); optional positions carry `enabled`.
  Moodle: `get_marker_allocations()` keys allocations by position (required first, then optional); `validate_marker_positions()`.
- **FR-015** "Distribute evenly" MUST assign the selected students (or groups) to the selected markers for one position so that counts differ by at most 1, in a random order seeded per request (the seed stored in the audit entry); with "Keep groups together" it MUST assign whole course groups (004) with greedy largest-first balancing; students already allocated at that position MUST be skipped unless "Replace existing" is ticked.
  Kani differs: Moodle has only manual and batch "set marker" for selected rows.
- **FR-016** Changing the required-position marker MUST be refused when the row is in `marking_completed`, `in_review`, `ready_for_release` or `released`; optional positions MUST be changeable until `ready_for_release`.
  Moodle: `marker_allocation_locked_states()` (required: readyforreview, inreview, readyforrelease, released; optional: readyforrelease, released); `can_allocate_marker()`.
- **FR-017** Replacing a marker who already saved a mark or moved past `not_marked` MUST require a teacher and a reason; the old mark MUST stay stored with `superseded_at` and MUST be excluded from agreement; re-allocating the same marker MUST restore it.
  Moodle: `can_allocate_marker()` requires `managemarkedallocations` (manager only) once `has_started_marking()`; old `assign_mark` rows stay "orphaned, so they can be brought back if the marker is re-allocated" (`update_allocated_markers()` comment) and `get_marks()` reads only currently allocated markers.
- **FR-018** Every allocation change MUST recompute the row's overall state and agreed grade (FR-024) in the same transaction.
  Moodle: `update_marker_allocations()` calls `calculate_and_save_overall_workflow_state()` and `calculate_and_save_agreed_grade()`.
- **FR-019** Batch allocation MUST apply per row atomically (all modified positions or none for that row) and return per-row results ("S11: marker 1 has started; not changed").
  Moodle: `process_set_batch_marking_allocation()` skips a user when any position cannot be updated (`continue 2`).

### Multiple markers and the agreed grade

- **FR-020** `required_marker_count` MUST be 1 to 5 (default 1) and `optional_marker_count` 0 to 3 (default 0); multiple marking is active when allocation is on and the total is above 1.
  Moodle: `markercount` 1 to `maxmarkercount` (default 10), `optionalmarkercount`, `is_using_multiple_marking()` (`markingworkflow && markingallocation && total > 1`); defaults `ASSIGN_MULTIMARKING_DEFAULT_MARKERS = 2` when enabled. Kani differs: lower limits (no use case for 10 markers in the region).
- **FR-021** Each marker MUST have their own mark row per grade row with `points`, `state` (`not_marked`, `in_marking`, `completed`), internal feedback (rich text, never shown to students unless copied into the released feedback), and, with 101, their own form filling (`grading_form_fillings.mark_id`) and, with 109, their own annotation layer.
  Moodle: `assign_mark` (`gradeid`, `marker`, `mark`, `workflowstate`), per-marker `assignfeedback_comments.mark` and editpdf rows. Kani differs: Moodle has no unique key on (`gradeid`, `marker`); Kani adds one.
- **FR-022** `agreement_method` MUST be `manual`, `average` or `maximum` (default `average` when multiple marking is turned on). `average` MUST use `average_rounding` in (`two_decimals` default, `whole_half_up`, `whole_down`, `whole_up`).
  Moodle: `multimarkmethod` (`manual`, `maximum`, `average`; `first` is defined but unused), `multimarkrounding` (none, natural, down, up to whole numbers) in `calculate_and_update_grade_from_average_mark()`. Kani differs: "no rounding" becomes 2 decimals because grades are `numeric(8,2)`; Moodle's natural rounding uses PHP `round()` half away from zero, which equals half-up for non-negative marks.
- **FR-023** With 101 forms, multiple markers MUST be allowed only with `agreement_method = 'manual'`; the agreeing user fills the agreed form (filling with `mark_id` null), optionally starting from "Copy marker 1's choices".
  Kani differs: Moodle hides multiple-marker settings unless simple grading is used (`apply_multimark_conditions()` hides them when `advancedgradingmethod_submissions` is set; `update_instance()` resets `markercount = 1` otherwise).
- **FR-024** The agreed grade MUST be computed only when every expected marker's mark is `completed` (expected = required count + enabled optional positions with a marker), only for the latest attempt, and MUST be cleared when a completed mark is reopened or changed, when an optional marker is enabled, or when a counted marker is replaced (methods `average` and `maximum` only; manual agreed grades are never cleared automatically).
  Moodle: `all_markers_marked()`, `expected_marker_count()`, `can_determine_agreed_grade()`, `should_clear_stale_agreed_grade()` (not for manual), `clear_agreed_grade()` sets −1; enabling an optional marker sets `$clearstale = true` in `update_marker_allocations()`.
- **FR-025** Writing an agreed grade MUST go through 021's save path (late penalty, `final_points`, optimistic lock, `grade_events` with `new_value.agreed_method` and the counted mark ids), with `graded_by` = the agreeing user for manual, or the system user for computed agreement.
  Moodle: `update_agreed_grade()` sets `grader = -1` and fires `agreed_grade_calculated`.
- **FR-026** While the agreed grade cannot be determined, the agreed-grade and state controls MUST be disabled for everyone except holders of `assignment.override_agreement`, who MUST give a reason; the result has `agreed_method = 'override'`.
  Moodle: `grading_restricted()` and `mod/assign:managerestrictedgrades` (manager only; no reason recorded).
- **FR-027** The overall state of a multi-marked row MUST be derived: `not_marked` when no mark started; `in_marking` when at least one started and not all expected are completed; `marking_completed` when all expected marks are completed (and, for manual, regardless of whether the agreed grade is entered, shown with the badge "Agreement needed"). Derivation MUST NOT override `in_review`, `ready_for_release` or `released`.
  Moodle: `calculate_and_save_overall_workflow_state()` (all readyforreview → readyforreview; any started → inmarking; else empty), and it leaves non-calculated states as they are.
- **FR-028** `ready_for_release` MUST require an agreed grade (points not null) on multi-marked rows.
- **FR-029** A discrepancy threshold (`discrepancy_threshold`, percent of `max_points`, null = off) MUST flag rows whose highest and lowest completed marks differ by more than the threshold; flagged rows MUST NOT get an automatic agreed grade until a teacher chooses "Use agreement method anyway", enables an optional marker, or agrees manually.
  Kani differs: Moodle has no discrepancy rule.
- **FR-030** Changing `agreement_method`, `average_rounding` or increasing `required_marker_count` when agreed grades exist MUST require a choice `keep`, `recalculate` or `clear`; reducing a marker count MUST be refused while any student has more allocations at those positions than the new count; reducing MUST trigger "calculate missing" for rows that become complete.
  Moodle: `mod_form::validation()` (`multimarkupdatecalculatevalidation`, `multimarkupdatemarkervalidation`, `markercountdecreasevalidation`), `resolve_multiple_marking_action()` (reduced count → `missing`), `recalculate_agreed_grades()` (recalculate, clear, missing; recalculate with manual clears).
- **FR-031** With `marks_visibility = 'independent'` (default for multiple marking), a marker MUST NOT receive another marker's points, feedback, filling or annotation layer (not in props, not in API) until their own mark is `completed`; markers' states MUST be visible. With `open`, all marks are visible to all markers. Teachers and reviewers always see all marks.
  Kani differs: Moodle's grading table shows every marker's mark column (`col_marker()`) to anyone who can grade.

### Review and moderation

- **FR-032** Reviewers MUST be able to move `marking_completed` → `in_review`, `in_review` → `ready_for_release` (approve) and `in_review` → `in_marking` (return, comment of 5 to 2,000 characters required, sent to the row's markers).
  Moodle: `inreview` and `readyforrelease` need `mod/assign:reviewgrades` or `managegrades`; there is no return comment (feedback must be written elsewhere).
- **FR-033** (P2) The review screen MUST propose a sample by the assignment's rule: all rows below `pass_points` (020) when set, the `sample_top_count` highest (default 3), and `sample_percent` random (default 10, at least `sample_min` 5) of the rest; the reviewer MAY add or remove rows; the sample and its outcome MUST be stored. After every sampled row is approved, "Approve the rest without review" MUST move the remaining `marking_completed` rows to `ready_for_release` with a transition note.
  Kani differs: Moodle has no sampling; "In review" is set row by row or by batch.
- **FR-034** Reviewers MAY change the agreed grade while a row is `in_review`, with a reason (5 to 500 characters); the change is recorded as `agreed_method = 'review'`.

### Release

- **FR-035** "Release ready grades" and "Release selected" MUST release only `ready_for_release` rows (in the current group filter for "Release ready grades"), set `released_at`, write `grade_events` `released` with a shared `request_id`, and notify per 021 FR-033. Other rows MUST be skipped and reported.
  Moodle: batch "Change marking state" to Released (`process_set_batch_marking_workflow_state()`), clears `mailed` only when "notify students" is ticked and the student can see the activity.
- **FR-036** (P2) "Release on date" MUST store `release_scheduled_at` on the assignment; a scheduler job each minute MUST release the then-ready rows once at or after that time, notify the teacher with released and skipped counts, and clear the schedule.
- **FR-037** Released feedback MUST be the grade row's feedback (021) only; markers' internal feedback MUST NOT be shown to students. The agreeing user or teacher MAY copy a marker's feedback into the released feedback with one action. With 109, the released annotation layer is the main (agreed) layer unless the teacher selects a marker layer.
  Moodle: `assignfeedback_comments::get_all_feedback_comments()` returns every allocated marker's comments plus the overall comment.

### Anonymous marking with the workflow

- **FR-038** When `anonymous` (021) is on, markers, reviewers and the allocation screens MUST show only `anonymous_code`; group names MUST be hidden from markers; allocation MUST work by code; identities MUST be visible only to site_admin until revealed.
  Moodle: `blindid` parameters and `get_uniqueid_for_user()`; `viewblinddetails` (manager only).
- **FR-039** Until identities are revealed, release MUST be refused unless `allow_release_before_reveal` is on (default off, requires workflow mode), and the gradebook read model MUST return no marks for this item to anyone except site_admin ("Anonymous marking in progress").
  Moodle: `gradebook_item_update()` does not push while `is_blind_marking() && !is_marking_anonymous()`; `markinganonymous` ("Allow partial release of grades while marking anonymously") needs workflow and blind marking (`update_instance()` forces it to 0 otherwise). Kani differs: 021's read model would otherwise show teachers the marks with names in the gradebook.
- **FR-040** Revealing identities while any row is not `ready_for_release` or `released` MUST show the count of unfinished rows and need a second confirmation; reveal stays one-way (021 FR-042).
- **FR-041** Anonymous marking MUST NOT be combined with "reopen until pass" attempts.
  Moodle: `mod_form::validation()` `reopenuntilpassincompatiblewithblindmarking`.

### Batch actions, progress and reminders

- **FR-042** Batch "Set marking state" MUST apply only allowed transitions per row and report skipped rows; markers using it act on their own mark states only (`not_marked`, `in_marking`, `completed`).
  Moodle: `process_set_batch_marking_workflow_state()` with `workflowcontext = 'mark'` for markers (skips users the marker is not allocated to and invalid states).
- **FR-043** The grading queue (021) MUST add filters: marking state, "Allocated to me", marker (teachers), "No marker", "Agreement needed", "Discrepancy", "In sample"; and columns: state, markers with their mark state (marks per FR-031), agreed grade.
  Moodle: `get_marking_workflow_filters()`, `get_marking_allocation_filters()`, `ASSIGN_MARKER_FILTER_NO_MARKER`.
- **FR-044** The marking progress page MUST show per marker and per state counts in one aggregate query, and per marker "not started / in marking / completed / overdue".
- **FR-045** `marking_due_at` (optional, after `due_at` when both set) MUST drive one reminder per marker 48 hours before it (if they have unfinished allocated marks) and an "Overdue" badge after it; reminders MUST be de-duplicated per (assignment, marker, due time).
  Moodle: `gradingduedate` ("Remind me to grade by") only creates a calendar/timeline event for graders; validation `gradingdueduedatevalidation`.
- **FR-046** A marker MUST see a warning on the queue when they have saved marks not set to completed: "You have 12 marks that are not completed. Only completed marks count towards agreed grades."
  Moodle: `markinginprogresswarning`, `has_unfinished_marks()`.

## Business rules and calculations

### Overall state machine (one latest-attempt grade row)

```mermaid
stateDiagram-v2
    [*] --> not_marked
    not_marked --> in_marking : first mark or feedback saved
    in_marking --> marking_completed : all expected marks completed, or Mark as complete for one marker
    marking_completed --> in_marking : marker reopens before review, or mark changed
    marking_completed --> in_review : reviewer starts review
    marking_completed --> ready_for_release : approve, when review is not required or after the sample
    in_review --> ready_for_release : reviewer approves
    in_review --> in_marking : reviewer returns with comment
    ready_for_release --> in_review : reviewer or teacher pulls back
    ready_for_release --> released : release now, selected or scheduled
    released --> released : correction with reason
```

### Per-marker mark states

| From | To | Who | Condition |
| --- | --- | --- | --- |
| not_marked | in_marking | the marker | saves points, feedback, filling or annotation |
| in_marking | completed | the marker | points not null (and filling valid with 101) |
| completed | in_marking | the marker | overall state is `marking_completed` or `in_marking` |
| completed / in_marking | in_marking | reviewer return | row returned from review |

### Agreed grade

Let `m_1..m_k` be the completed, non-superseded marks of the expected markers (k = expected count).

| Method | Agreed points |
| --- | --- |
| average, two_decimals | round_half_up(sum(m) / k, 2) |
| average, whole_half_up | round_half_up(sum(m) / k, 0) |
| average, whole_down | floor(sum(m) / k) |
| average, whole_up | ceil(sum(m) / k) |
| maximum | max(m) |
| manual | typed by the agreeing user, 0 to max_points, 2 decimals |
| override | typed by a holder of `assignment.override_agreement` with reason |
| review | changed by a reviewer during review, with reason |

- Computed with BCMath; the result is `points` in 021; then the late penalty (020) applies to the agreed points, never to individual marks.
- Discrepancy: `max(m) − min(m) > discrepancy_threshold / 100 × max_points` sets `discrepancy_flagged_at`; automatic methods wait (FR-029).
- Worked examples (max 40): marks 30, 33 → average 31.50, whole_half_up 32, whole_down 31, whole_up 32, maximum 33.00. Threshold 10% (4.00): 24 and 33 differ by 9.00 → flagged.
- Moodle's average check `is_float($value)` skips rounding when PHP's division returns an int; Kani always applies the rule (no observable difference except types).

### Defaults and limits

| Setting | Default | Range |
| --- | --- | --- |
| grade_release_mode | manual (021) | immediate, manual, workflow |
| review_required | on (when workflow turned on) | |
| marker_allocation | off | workflow only |
| required_marker_count | 1 (2 suggested when multiple marking is ticked) | 1 to 5 |
| optional_marker_count | 0 | 0 to 3 |
| agreement_method | average | manual, average, maximum |
| average_rounding | two_decimals | two_decimals, whole_half_up, whole_down, whole_up |
| marks_visibility | independent | independent, open |
| discrepancy_threshold | null (off) | 1 to 100 percent of max |
| sample_percent / sample_min / sample_top_count | 10 / 5 / 3 | 0 to 100 / 0 to 50 / 0 to 20 |
| marking_due_at reminder | 48 hours before | |
| Return comment | required | 5 to 2,000 characters |
| Reason (override, reallocation, post-release edit) | required | 5 to 500 characters |

Time zone: all dates stored as `timestamptz`, shown and entered in the university time zone (061, default Asia/Baghdad); "Release on date" fires at or after the stored instant.

## Permissions

New abilities for 002's enum: `assignment.manage_allocations`, `assignment.review_grades`, `assignment.agree_grades`, `assignment.override_agreement`. Existing: `assignment.grade`, `assignment.release_grades`, `assignment.view_submissions`.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn workflow on, set marker counts, agreement, visibility, sampling, due dates | teacher; site_admin | course |
| Mark (own mark rows), complete, reopen own mark | teacher; assistant when `assistants_can_grade` | course (allocation when on; else 021 group limits) |
| Allocate markers, distribute evenly, enable optional markers | teacher (`assignment.manage_allocations`); site_admin | course |
| Replace a marker who started marking | teacher (with reason); site_admin | course |
| Enter manual agreed grade | teacher (`assignment.agree_grades`); the marker in position 1 ("lead marker") when the setting `lead_marker_agrees` is on (default on) | course (allocated rows for the lead) |
| Override agreement before all marks complete | teacher (`assignment.override_agreement`); site_admin | course |
| Review: start, approve, return, change agreed grade | teacher (`assignment.review_grades`); org_manager when `marking.org_managers_can_review`; site_admin | course; org unit subtree |
| Release, schedule release, post-release correction | teacher (`assignment.release_grades`); site_admin | course |
| Reveal identities | teacher; site_admin | course |
| See identities while anonymous | site_admin | site |
| View progress counts | teacher, assistant (own allocation), org_manager, org_viewer, viewer | course / org unit |

Moodle (`mod/assign/db/access.php`): `grade` (teacher, editingteacher, manager), `reviewgrades`, `releasegrades`, `managegrades`, `manageallocations`, `manageoptionalallocations`, `revealidentities` (editingteacher, manager), `managemarkedallocations` and `managerestrictedgrades` (manager only), `viewblinddetails` (manager only). Kani differs: replacing a started marker and overriding agreement are allowed to the teacher with a recorded reason, because KRG courses rarely have a manager-level user on hand.

## Data model

Extends 020, 021, 101 and 108; one database per university.

```sql
-- 020/021 assignments: new columns
alter table assignments
  drop constraint if exists assignments_grade_release_mode_check,
  add constraint assignments_grade_release_mode_check
      check (grade_release_mode in ('immediate','manual','workflow')),
  add column review_required        boolean not null default true,
  add column marker_allocation      boolean not null default false,
  add column required_marker_count  smallint not null default 1 check (required_marker_count between 1 and 5),
  add column optional_marker_count  smallint not null default 0 check (optional_marker_count between 0 and 3),
  add column agreement_method       text check (agreement_method in ('manual','average','maximum')),
  add column average_rounding       text not null default 'two_decimals'
                                    check (average_rounding in ('two_decimals','whole_half_up','whole_down','whole_up')),
  add column marks_visibility       text not null default 'independent' check (marks_visibility in ('independent','open')),
  add column lead_marker_agrees     boolean not null default true,
  add column discrepancy_threshold  numeric(5,2) check (discrepancy_threshold between 1 and 100),
  add column sample_percent         smallint not null default 10 check (sample_percent between 0 and 100),
  add column sample_min             smallint not null default 5 check (sample_min between 0 and 50),
  add column sample_top_count       smallint not null default 3 check (sample_top_count between 0 and 20),
  add column marking_due_at         timestamptz,
  add column release_scheduled_at   timestamptz,
  add column allow_release_before_reveal boolean not null default false,
  add constraint assignments_allocation_needs_workflow
      check (not marker_allocation or grade_release_mode = 'workflow'),
  add constraint assignments_multi_needs_allocation
      check (required_marker_count + optional_marker_count = 1 or marker_allocation),
  add constraint assignments_multi_needs_method
      check (required_marker_count + optional_marker_count = 1 or agreement_method is not null),
  add constraint assignments_release_before_reveal_ck
      check (not allow_release_before_reveal or (anonymous and grade_release_mode = 'workflow')),
  add constraint assignments_schedule_needs_workflow
      check (release_scheduled_at is null or grade_release_mode = 'workflow'),
  add constraint assignments_marking_due_after_due
      check (marking_due_at is null or due_at is null or marking_due_at > due_at);
-- 101 rule (forms + multiple markers => manual) checked in UpdateAssignment Action + Pest test.

-- 021 assignment_grades: new columns
alter table assignment_grades
  add column workflow_state         text check (workflow_state in
        ('not_marked','in_marking','marking_completed','in_review','ready_for_release','released')),
  add column workflow_changed_at    timestamptz,
  add column workflow_changed_by    bigint references users(id) on delete set null,
  add column agreed_method          text check (agreed_method in ('single','manual','average','maximum','override','review')),
  add column agreed_by              bigint references users(id) on delete set null,
  add column agreed_at              timestamptz,
  add column discrepancy_flagged_at timestamptz,
  add column discrepancy_accepted_by bigint references users(id) on delete set null,
  add constraint assignment_grades_released_state_ck
      check (workflow_state is null or (workflow_state = 'released') = (released_at is not null)),
  add constraint assignment_grades_ready_needs_points_ck
      check (workflow_state not in ('ready_for_release','released') or points is not null or feedback_html is not null);
create index assignment_grades_workflow on assignment_grades (assignment_id, workflow_state);
-- workflow_state is null for assignments not in workflow mode.
-- A grade row is created (points null) when a row first needs a state other than not_marked or gets an allocation's first mark;
-- rows with no grade row are read as not_marked.

-- Allocation: per student, or per group submission (108)
create table assignment_marker_allocations (
  id             bigint generated always as identity primary key,
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  student_id     bigint references users(id) on delete cascade,
  group_id       bigint references course_groups(id) on delete cascade,
  position       smallint not null check (position between 1 and 8),
  is_optional    boolean not null,
  enabled        boolean not null default true,         -- optional positions only
  marker_id      bigint references users(id) on delete restrict,   -- null = enabled optional slot not yet filled
  allocated_by   bigint not null references users(id) on delete restrict,
  allocated_at   timestamptz not null default now(),
  check ((student_id is null) <> (group_id is null)),
  check (is_optional or enabled),
  check (marker_id is distinct from student_id)
);
create unique index ama_student_position on assignment_marker_allocations (assignment_id, student_id, position) where student_id is not null;
create unique index ama_group_position   on assignment_marker_allocations (assignment_id, group_id, position)   where group_id is not null;
create unique index ama_student_marker   on assignment_marker_allocations (assignment_id, student_id, marker_id) where student_id is not null and marker_id is not null;
create unique index ama_group_marker     on assignment_marker_allocations (assignment_id, group_id, marker_id)   where group_id is not null and marker_id is not null;
create index ama_marker on assignment_marker_allocations (assignment_id, marker_id);

-- One marker's mark for one grade row (attempt)
create table assignment_marks (
  id              bigint generated always as identity primary key,
  grade_id        bigint not null references assignment_grades(id) on delete cascade,
  assignment_id   bigint not null references assignments(activity_id) on delete cascade,  -- denormalised
  marker_id       bigint not null references users(id) on delete restrict,
  points          numeric(8,2) check (points >= 0),
  state           text not null default 'not_marked' check (state in ('not_marked','in_marking','completed')),
  internal_feedback_html text check (length(internal_feedback_html) <= 65535),
  completed_at    timestamptz,
  superseded_at   timestamptz,               -- marker no longer allocated; excluded, restorable
  version         integer not null default 1,
  created_at      timestamptz not null default now(),
  updated_at      timestamptz not null default now(),
  unique (grade_id, marker_id),
  check ((state = 'completed') = (completed_at is not null)),
  check (state <> 'completed' or points is not null)
);
create index assignment_marks_marker_open on assignment_marks (assignment_id, marker_id) where state <> 'completed' and superseded_at is null;
-- points <= assignments.max_points checked in the SaveMark Action (cross-table).

-- 101: per-marker fillings
alter table grading_form_fillings
  add constraint grading_form_fillings_mark_fk foreign key (mark_id) references assignment_marks(id) on delete cascade;
create unique index grading_form_fillings_current_mark on grading_form_fillings (mark_id)
  where mark_id is not null and status in ('active','needs_regrade');
-- 109: annotation_layers.marker_id already per marker; visibility rule FR-031 applies.

-- Transition history (also mirrored in the audit log)
create table assignment_workflow_transitions (
  id           bigint generated always as identity primary key,
  grade_id     bigint not null references assignment_grades(id) on delete cascade,
  from_state   text,
  to_state     text not null,
  actor_id     bigint not null references users(id) on delete restrict,
  comment      text check (comment is null or length(trim(comment)) between 5 and 2000),
  request_id   uuid,                         -- batch actions
  created_at   timestamptz not null default now(),
  check (to_state <> 'in_marking' or from_state is distinct from 'in_review' or comment is not null)  -- return needs a comment
);
create index assignment_workflow_transitions_grade on assignment_workflow_transitions (grade_id, created_at);

-- Moderation sample (P2)
create table assignment_review_samples (
  assignment_id  bigint not null references assignments(activity_id) on delete cascade,
  grade_id       bigint not null references assignment_grades(id) on delete cascade,
  reason         text not null check (reason in ('below_pass','top','random','added')),
  outcome        text not null default 'pending' check (outcome in ('pending','approved','returned','changed')),
  reviewer_id    bigint references users(id) on delete set null,
  random_seed    bigint,                      -- reproducible draw
  created_at     timestamptz not null default now(),
  decided_at     timestamptz,
  primary key (assignment_id, grade_id)
);

-- Marker reminder de-duplication
create table assignment_marker_reminders_sent (
  assignment_id   bigint not null references assignments(activity_id) on delete cascade,
  marker_id       bigint not null references users(id) on delete cascade,
  marking_due_at  timestamptz not null,
  sent_at         timestamptz not null default now(),
  primary key (assignment_id, marker_id, marking_due_at)
);
```

Notes:
- Moodle keeps grade state in four places (`assign_grades.grade`, `assign_mark.mark`, `assign_user_flags.workflowstate`, `assign_mark.workflowstate`, then `grade_grades`); Kani keeps the overall state and agreed points on the grade row, per-marker state on `assignment_marks`, and the gradebook reads through 021's read model (no copy).
- Moodle's `assign_allocated_marker` and `assign_mark` have no unique keys; Kani adds them.
- Actions: `EnableMarkingWorkflow`, `UpdateMarkingSettings` (with keep/recalculate/clear choice), `SaveMark`, `CompleteMark`, `ReopenMark`, `AllocateMarkers` (manual and batch), `DistributeMarkersEvenly`, `EnableOptionalMarker`, `ReplaceMarker`, `ResolveAgreedGrade` (pure + writer), `AgreeGradeManually`, `OverrideAgreement`, `AcceptDiscrepancy`, `TransitionWorkflowState` (single and batch, validates the state machine), `ProposeReviewSample`, `StartReview`, `ApproveReview`, `ReturnToMarker`, `ApproveRestAfterSample`, `ReleaseReadyGrades`, `ScheduleRelease`, `RunScheduledReleases` (scheduler), `SendMarkingReminders` (scheduler), `RecalculateAgreedGrades` (queued). All fire events from the Action; no observers.
- Query Builders: `AssignmentMarkQueryBuilder` (`forGrade()`, `counted()`, `openFor(User)`), `MarkerAllocationQueryBuilder` (`forMarker()`, `unallocated()`), `GradingQueueQuery` gains `withWorkflow()` (one lateral join for marks and allocations). DTOs: `MarkingSettingsData`, `MarkInputData`, `AllocationData`, `TransitionRequestData`, `ReviewSampleRuleData`.

## Events, notifications and audit

| Domain event | Fired by | Notification | Audit (060 key) |
| --- | --- | --- | --- |
| `MarkingWorkflowEnabled` / `Disabled` | EnableMarkingWorkflow, UpdateMarkingSettings | none | `assignment.marking_workflow_changed` (mapping counts) |
| `MarkersAllocated` | AllocateMarkers, DistributeMarkersEvenly | each marker once per action: in-app + email "You have N scripts to mark for X (due D)" | `assignment.markers_allocated` (positions, counts, seed) |
| `MarkerReplaced` | ReplaceMarker | old and new marker: in-app | `assignment.marker_replaced` (reason, superseded mark id) |
| `MarkSaved` / `MarkCompleted` / `MarkReopened` | SaveMark, CompleteMark, ReopenMark | none (completed counts update live for the teacher) | `assignment.mark_saved` etc. (no points for anonymous assignments in the summary line) |
| `AgreementNeeded` | ResolveAgreedGrade (manual, all complete) | agreeing user (lead marker or teachers): in-app digest every 30 minutes | none |
| `DiscrepancyFlagged` | ResolveAgreedGrade | teachers: in-app digest | `assignment.discrepancy_flagged` |
| `AgreedGradeSet` | ResolveAgreedGrade, AgreeGradeManually, OverrideAgreement, review change | none | `grade_events` `mark_set` with `new_value.agreed_method`, mark ids, reason |
| `WorkflowStateChanged` | TransitionWorkflowState (and every Action that changes state) | returned rows: the row's markers, in-app + email with the comment; ready-for-release: users with `assignment.release_grades`, in-app digest | `assignment_workflow_transitions` row + `assignment.workflow_state_changed` |
| `GradesReleased` | ReleaseReadyGrades, RunScheduledReleases | students per 021 FR-033 (debounced; no grade in push or WhatsApp); teacher: summary for scheduled release | `grade_events` `released`, shared `request_id` |
| `MarkingReminderSent` | SendMarkingReminders | marker: in-app + email (WhatsApp only if opted in) | none |
| `AssignmentIdentitiesRevealed` | 021 RevealAssignmentIdentities | none | `assignment.identities_revealed` (unfinished count at reveal) |

Moodle events (`mod/assign/classes/event/`): `submission_marked`, `agreed_grade_calculated`, `marker_added`, `marker_removed`, `marker_updated`, `marker_enabled_updated`, `workflow_state_updated`, `identities_revealed`, `batch_set_workflow_state_viewed`, `batch_set_marker_allocation_viewed`. Moodle sends no message to markers on allocation or to anyone when marking completes.

## Interface notes

- **Assignment settings** — a "Marking" section: Release mode (Immediate / Manual / Marking workflow), then, only in workflow mode, Review required, Marker allocation, Required and optional markers, Agreement method with rounding, Marks visibility, Discrepancy threshold, Marking due date, Sampling rule, Release on date. Settings that are locked show the reason ("Locked: 15 students have 2 markers").
- **Grading queue** — Classic: extra columns State, Marker 1, Marker 2 (name + mark state chip; mark shown per FR-031), Agreed; filter chips for states. Modern: on phones each card shows the state chip and "2 of 2 marks"; a top segmented control "My scripts / All". Status chips use text and icon, not colour alone; no green or yellow (brief); overdue uses the warning colour, brick is only for the brand, "New" and AI.
- **Grader page** — marker view: "Your mark" panel with Save and "Mark as complete"; other markers listed with their state (and marks after completion when independent). Agreeing view: marks side by side, discrepancy banner, "Agreed grade" input or computed value with method label, "Copy feedback from marker 1". Reviewer view: Approve, Return (comment sheet), Change agreed grade (reason).
- **Allocation screen** — table of students (or codes when anonymous) with marker selectors per position; batch bar with "Distribute evenly", "Set marker", "Enable optional marker"; preview "Rawa 100, Hemin 100, Shilan 100" before applying.
- **Marking progress** — per marker bars with counts (numbers always printed, Western digits), per state totals, overdue badges; export to XLSX.
- **Review screen** — sample list with reason chips (Below pass, Top, Random, Added), progress "12 of 14 decided", "Approve the rest" button enabled when all sampled rows are decided.
- **Locales and RTL** — state names translated in kmr-Arab, ckb, kmr, ar, en with stable machine keys; side-by-side marks mirror in RTL (marker 1 at the start side); dates in the university time zone with Western digits.

## Performance and Octane notes

- Queue page in workflow mode: at most 7 queries (021's 5 plus one lateral join returning allocations and marks as a JSON aggregate per row, and one aggregate for state counts with `FILTER (WHERE …)`); p95 < 400 ms for 1,000 students with 2 markers.
- Marking progress: one `GROUP BY marker_id, state` query over `assignment_marks` joined to allocations.
- Agreed-grade resolution runs inside the mark Action's transaction with `SELECT … FOR UPDATE` on the grade row to serialise two markers completing at the same moment.
- Batch transitions and releases: one `UPDATE … WHERE id = ANY(?) AND workflow_state = ? RETURNING id` (state check in SQL guards races), batch insert of transitions and `grade_events`; notifications chunked on `notifications`; recalculation of agreed grades on the `grades` queue in chunks of 200; never the `exam` queue.
- Distribute evenly for 3,000 students: one insert of allocation rows; marker notifications one per marker.
- Schedulers (`RunScheduledReleases` every minute, `SendMarkingReminders` hourly) use `withoutOverlapping()` and `onOneServer()` (061 FR-039).
- Octane: no static state; the independent-visibility filter is applied in the Query Builder per request user; Redis keys include the university prefix.

## Edge cases

- **Marker is unenrolled or loses the assistant role**: their allocations stay but they lose access; the teacher sees "Marker no longer in course" and can replace them (marks superseded, restorable).
- **Marker allocated to a student who is also an assistant in another group**: allowed unless it is the marker's own submission (check constraint).
- **Two markers complete at the same instant**: row lock serialises; the second completion computes the agreed grade once.
- **Student resubmits (new attempt) after marking started**: new grade row at `not_marked`; allocations carry over (per student); old attempt's marks stay with the old grade row.
- **Group submission (108) with allocation**: allocation per group; one set of marks per group grade; the agreed grade is copied to members per 108; individual member adjustment (108) is a teacher action recorded as `agreed_method = 'override'` for that member.
- **Late penalty changes after agreement (extension granted)**: 021 recomputes `final_points` from the agreed `points`; marks are unaffected.
- **Workflow on, grade type none**: states still apply to feedback; agreement settings hidden; "Mark as complete" requires feedback instead of points.
- **Rubric form changed (101) while marks exist**: marker fillings are marked `needs_regrade` like any filling; marks keep their points until the marker re-saves; completed marks stay completed but show the regrade badge.
- **Anonymous assignment, marker emails the teacher with a student's name**: no system effect.
- **Release on date passes during maintenance mode (061)**: the scheduler runs when maintenance ends and releases then; the teacher's summary states the actual time.
- **Gradebook finalised (041) before release**: release is refused with "Gradebook finalised on 2027-06-20"; a registrar must reopen (041).
- **Teacher turns allocation off with allocations present**: allocations are kept but ignored; assistants fall back to 021 group limits; turning it on again restores them.
- **Reviewer is also a marker of a row**: they may not approve a row they marked when `review_required` is on ("You marked this script; another reviewer must approve it"); teachers can still release.
- **Discrepancy flag and manual agreement**: the flag is informational; the agreeing user sees both marks and the difference.

## Out of scope for this spec

- External examiners with accounts limited to one assignment – later (needs a time-limited course role in 002).
- Blind second marking across different courses or paper scripts scanning – not planned.
- Statistical moderation (scaling all marks of a marker by a factor) – not planned; reviewers change individual agreed grades.
- Marking workflow for quizzes (essay questions) – later; 034 manual grading stays single-marker.
- Peer assessment (workshop) – not planned in this version (brief excludes workshops).
- AI checks of marker consistency – later AI spec.

## Moodle import mapping

From the `.mbz` assignment (spec 104 reads the archive; structure in `mod/assign/backup/moodle2/`).

| Moodle | Kani |
| --- | --- |
| `assign.markingworkflow = 1` | `grade_release_mode = 'workflow'`, `review_required = false` (Moodle never forces review) |
| `assign.markingallocation`, `markercount`, `optionalmarkercount` | `marker_allocation`, `required_marker_count` (values above 5 are capped with a warning), `optional_marker_count` (capped at 3) |
| `assign.multimarkmethod` (`manual`, `maximum`, `average`, `first` or null) | `agreement_method` (`first` → `manual` with a warning) |
| `assign.multimarkrounding` 0 / 1 / 2 / 3 | `two_decimals` / `whole_half_up` / `whole_down` / `whole_up` |
| `assign.markinganonymous` | `allow_release_before_reveal` |
| `assign.gradingduedate` | `marking_due_at` (0 → null) |
| `assign_user_flags.workflowstate` (`''`, notmarked, inmarking, readyforreview, inreview, readyforrelease, released) | latest attempt's `assignment_grades.workflow_state` (`''` → `not_marked`, `readyforreview` → `marking_completed`, others by name); `released` sets `released_at = graded_at` |
| `assign_allocated_marker` (`student`, `marker`, `optional`, `enabled`) | `assignment_marker_allocations` with positions by `optional ASC, id ASC` as in `get_marker_allocations()`; duplicate (student, marker) rows dropped and reported |
| `assign_mark` (`gradeid`, `marker`, `mark`, `workflowstate`) | `assignment_marks` (`readyforreview` → `completed`, `inmarking` → `in_marking`, empty → `not_marked`; mark −1 or null → null); marks of markers no longer allocated → `superseded_at` = import time |
| `assignfeedback_comments` rows with `mark` set | `assignment_marks.internal_feedback_html` (re-sanitised) |
| `assign_grades.grade` with `grader = -1` | `points` with `agreed_method` = the imported method; otherwise `single` |
| `assign_user_mapping` | not imported; new random `anonymous_code` per student (021) |

## Open questions

1. Do pilot faculties need double marking at all, or only committee review of final coursework? (Decides whether US-4 to US-6 ship with US-1 to US-3.) Exam office of the pilot university.
2. Should org_managers (department heads, exam committees) be able to review and change agreed grades (`marking.org_managers_can_review`)? Guess: off by default.
3. May the lead marker agree grades, or only a teacher? Guess: lead marker allowed (`lead_marker_agrees` on).
4. Default sampling rule (all fails + 3 highest + 10%, at least 5): does it match KRG/Iraqi exam committee practice? To confirm with the Ministry guidance the pilot follows.
5. Should a reviewer who marked a script be barred from approving it (proposed), or is that too strict for small departments?
6. Is "Release on date" needed for the pilot (results day), or is manual release enough? Guess: P2.
7. Should students be told how many markers marked their work? Guess: no.

## Changes needed in v1 specs

- **002**: add abilities `assignment.manage_allocations`, `assignment.review_grades`, `assignment.agree_grades`, `assignment.override_agreement` (teacher; site_admin; `review_grades` for org_manager behind the university setting); FR-033's group limit must yield to allocation when allocation is on.
- **020**: `assignments` gets the marking columns above; the `grade_release_mode` check gains `workflow`.
- **021**: `assignment_grades` gets the workflow and agreement columns; FR-021 to FR-027 must defer to this spec in `workflow` mode (release only from `ready_for_release`); the queue gains workflow filters and columns; FR-024 post-release edits need a reason in workflow mode; the gradebook read model must hide marks of an anonymous, unrevealed assignment from everyone except site_admin (also needed for 021's own P2 anonymous marking).
- **040**: read model must expose "Anonymous marking in progress" for such items; `grade_events.new_value` documents `agreed_method` and `mark_ids`.
- **050**: notification types `assignment.markers_allocated`, `assignment.returned_to_marker`, `assignment.ready_for_release`, `assignment.agreement_needed`, `assignment.marking_reminder`, `assignment.scheduled_release_done`.
- **060**: audit keys listed in Events.
- **061**: setting `marking.org_managers_can_review` (bool, false).
- **101**: `grading_form_fillings.mark_id` FK and per-mark unique index (this spec's migration); forms with multiple markers require manual agreement.
- **108**: allocation per group (`assignment_marker_allocations.group_id`) replaces "116 allocates per student" in 108's out-of-scope note.
