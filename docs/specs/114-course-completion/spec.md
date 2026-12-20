# Course completion

Spec ID: 114 | Status: Draft | Version scope: later | Depends on: 013 (activity completion and access rules), 010 (courses), 011 (content items), 003 (enrolment, `course_members`), 004 (groups), 040 (gradebook results), 041 (finalised results), 050 (notifications), 052 (dashboard), 060 (audit log), 061 (site settings), 002 (roles and abilities). Used by: 111 (badges), 104 (Moodle import), 012 (course copy).

## 1. Summary

A teacher defines when a student has completed the whole course: by completing chosen activities (all or any), reaching a course grade, staying enrolled until a date or for a number of days, being marked complete by a teacher or assistant, or marking themselves complete. The conditions are combined with "all" or "any". Kani evaluates them as soon as something changes (not on a nightly cron), records the completion date once, shows students what is left, and gives teachers a report. Completion is kept when rules change later: rules are versioned instead of wiping everyone's data as Moodle does.

Why later: kani-mapping.md lists course completion under "Later" item 10, and features 02 notes that universities pass a course by grade in the SIS, not by Moodle completion. It matters for the training-centre and short-course market (certificates, badges in spec 111) and for non-credit university courses (orientation, academic integrity, staff training). Build it together with or just before badges (111), after v1's activity completion (013) is stable. Estimated 2 to 3 weeks.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| teacher | Sets the course completion rules; marks students complete for "teacher" criteria; revokes or overrides a completion with a reason; reads and exports the report |
| assistant | Marks students complete when the rules include an "assistant" criterion (own groups when the course limits assistants to their groups, spec 004); reads the report for their groups |
| student | Sees the rules and their own status; marks themselves complete when self-completion is a rule; gets a notification on completion |
| org_manager | Everything a teacher can, in their org unit; reads completion across courses of the unit |
| org_viewer | Reads reports in their unit (read-only) |
| registrar | Reads completion across the university; uses "finalised pass" rules for non-credit courses |
| site_admin | Turns the feature on or off site-wide, sets defaults, sees all |
| viewer | Reads the course report (identities per course setting) |

## 3. User stories

### US-1 (P1) Set completion rules for my course
As a teacher, I want to say which activities and grade make the course complete so that students and the system know when they are done.

Acceptance scenarios:
1. Given course "ORIENT-2027" has activity completion on (spec 013) with 6 trackable items, When I open Course completion settings, tick "All of these activities" with items "Welcome video", "Library quiz", "Integrity quiz", and set "Course grade at least 60%", with overall "All conditions", and save, Then the rule set is stored as version 1 and the course page shows a "Course completion" panel to students.
2. Given I try to add item "Week 1 notes" whose completion mode is `none`, Then it is not offered, with the hint "Turn on completion tracking for this item first".
3. Given I set "Course grade at least 120%", Then saving fails with "Enter a percentage between 0.01 and 100".
4. Given I enable no condition and save, Then course completion is off for the course and students see no panel.
5. Given the gradebook has no released items, When I add a course-grade condition, Then I see the warning "Students will meet this condition only when the course total is released".

### US-2 (P1) Completion happens immediately
As a student, I want the course to show "Completed" as soon as I finish the last requirement so that I can download my certificate right away.

Acceptance scenarios:
1. Given rules "All of: Library quiz, Integrity quiz" and I completed "Library quiz", When my "Integrity quiz" attempt is graded and 013 marks it complete, Then within 10 seconds my course completion becomes `complete` with `completed_at` equal to the time the quiz completion was recorded, and I get an in-app notification "You completed ORIENT-2027".
2. Given the rules include "Course grade at least 60%" and my released course total is 59.50%, Then the grade condition shows "Not met (59.50%, needs 60%)".
3. When the teacher releases the last grade item and my total becomes 64.00%, Then the condition becomes met and, if it was the last one, I am complete.
4. Given I am complete, When a regrade later lowers my total to 55%, Then my completion stays `complete` (completion is never removed automatically, FR-030), and the teacher's report marks me "Completed; grade condition no longer met".

### US-3 (P1) See what is left
As a student, I want a list of the completion requirements with my status so that I know what to do next.

Acceptance scenarios:
1. Given rules "All of: (all of 3 activities), course grade 60%, teacher marks complete", When I open the course, Then the panel reads "Requirements: all of the following" and lists "Activities: 2 of 3 done (Integrity quiz missing)", "Course grade: 64.00% of 60% needed - met", "Marked complete by your teacher - not yet", and my status "In progress".
2. Given I have done nothing in the course and no condition is met, Then my status is "Not started".
3. Given an activity in the rules is hidden from me by a group restriction, Then it is not listed for me and does not count (FR-021).
4. On a phone the panel collapses to "In progress - 3 of 5 requirements met" and expands on tap.

### US-4 (P1) Teacher marks students complete
As a teacher, I want to confirm completion for students (for example after an oral check) so that the course needs my approval.

Acceptance scenarios:
1. Given the rules include "Marked complete by a teacher", When I select 12 students in the report and press "Mark complete (teacher)", Then 12 marks are stored with my name and time, each student's completion is re-evaluated, and those who met all other rules become complete.
2. Given I marked Rawand by mistake, When I remove my mark before Rawand is complete, Then the mark is deleted and audited.
3. Given Rawand is already complete, When I remove the teacher mark, Then the mark is deleted but the completion stays; I must use "Revoke completion" (US-6) to undo the completion itself.
4. Given the rule is "Marked complete by an assistant" and I am an assistant limited to group "Lab A", Then I can mark only students in Lab A; marking a student in Lab B returns 403.
5. Given the rules include both teacher and assistant marks with "any of these roles", Then a mark by either role satisfies the condition.

### US-5 (P2) Self-completion
As a student, I want to confirm "I have finished this course" so that self-paced courses can end when I decide.

Acceptance scenarios:
1. Given the rules include "Students mark themselves complete", When I press "Mark course as complete" and confirm "Mark this course as complete? You cannot undo this yourself.", Then a self mark is stored and my completion is re-evaluated.
2. Given I already marked myself, Then the button is replaced by "You marked this course complete on 3 March 2027".
3. Given the self condition is not in the rules, Then the button is not shown and the API returns 404.

### US-6 (P1) Revoke or override a completion
As a teacher, I want to revoke a completion given in error, or complete a student who met the goal another way, so that records are correct.

Acceptance scenarios:
1. Given Shilan is complete, When I choose "Revoke completion" with reason "Plagiarism case 2027/14" (at least 5 characters), Then her status becomes in progress, `revoked_at`, `revoked_by` and the reason are stored, an audit row is written, and she gets an in-app notification "Your completion of ORIENT-2027 was withdrawn".
2. Given a revoked completion, When conditions are re-evaluated, Then it does not become complete again until a condition changes after the revocation or a teacher overrides (FR-032).
3. Given Karwan did the course on paper, When I choose "Mark course complete" with reason "Completed offline, form 233", Then his status becomes complete with `completed_via = 'override'`.
4. Given I am a student, Then both actions return 403.

### US-7 (P1) Completion report
As a teacher, I want a grid of students by requirements so that I can see who is done and who is stuck.

Acceptance scenarios:
1. Given 180 students, When I open Reports > Course completion, Then I see 50 students per page with columns: each activity in the rules, course grade, date or duration, teacher mark, self mark, status, completion date; filters for group, status (not started, in progress, complete, revoked) and name; sticky first column.
2. Then the header shows "Complete: 72 of 180 (40%)".
3. When I export, Then I get an XLSX with one row per student, met conditions as "Yes"/"No", percent values with 2 decimals, dates as `YYYY-MM-DD HH:mm` in the university time zone, Western digits, column headers in my locale.
4. Given I am an assistant limited to my groups, Then I see only my groups' students and the header counts only them.

### US-8 (P2) Date and duration conditions
As a training-centre manager, I want "complete after 30 days enrolled" or "complete when the course closes on 30 June" so that attendance-style courses complete automatically.

Acceptance scenarios:
1. Given the rule "Enrolled for at least 30 days" and Hevi's membership starts 2027-03-01 10:00, Then the condition is met at 2027-03-31 10:00 and the scheduler marks her complete within 15 minutes of that time if all else is met.
2. Given the rule "On or after 2027-06-30" (university time zone, 00:00), When the scheduler runs on 2027-06-30 00:10, Then every active student who meets the other rules becomes complete with `completed_at = 2027-06-30 00:00`.
3. Given Hevi's membership was suspended on 2027-03-20, Then the duration condition is not evaluated for her while suspended (FR-024).

### US-9 (P2) Change rules without losing completions
As a teacher, I want to add a new activity to the rules next month without erasing who already completed so that past records stay valid.

Acceptance scenarios:
1. Given version 1 rules and 40 complete students, When I add "Ethics quiz" to the activities, Then I see "40 students have already completed this course. They will keep their completion (completed under the earlier rules). 140 students not yet complete will be checked against the new rules.", and on save the rules become version 2.
2. Then the 40 completions keep `rule_version = 1` and the report shows "Completed (rules v1)".
3. Given I tick "Also re-check students who already completed" (P3), Then a preview lists who would lose completion (for example "7 students") and I must confirm; their completions are revoked with reason "Rules changed (v2)".
4. Given teacher and self marks exist and the teacher and self conditions remain in version 2, Then the marks are kept.

### US-10 (P3) Prerequisite courses
As an org_manager, I want "Research methods 2" to be complete only after "Research methods 1" is complete so that a short-course pathway is enforced.

Acceptance scenarios:
1. Given RM2's rules include "Course RM1 completed", When a student completes RM1, Then RM2's completion is re-evaluated for that student within 10 seconds.
2. Given RM1 already requires RM2, When I save RM2 requiring RM1, Then saving fails with "This would create a loop of course prerequisites".
3. Given RM1 has no completion rules, Then it cannot be chosen ("RM1 has no completion rules").

## 4. Functional requirements

### 4.1 Enabling and rules

- **FR-001** Course completion MUST be available only when the site setting `course_completion.enabled` is true (default false while the feature is new) and the course's activity completion is on (`courses.completion_enabled`, spec 013 FR-001). When either is off, no panel, status or report is shown and no evaluation runs; stored data is kept.
  - Moodle: `$CFG->enablecompletion` and `course.enablecompletion` gate both activity and course completion; `completion_regular_task::execute()` returns when completion is disabled.
- **FR-002** A course's rules MUST consist of zero or more conditions of these types: `activity` (one per content item), `course_grade`, `date`, `duration`, `role_mark` (one per role: `teacher`, `assistant`), `self_mark`, `prerequisite_course` (one per other course, P3). With zero conditions, course completion is off for that course.
  - Moodle: `COMPLETION_CRITERIA_TYPE_SELF 1`, `DATE 2`, `UNENROL 3`, `ACTIVITY 4`, `DURATION 5`, `GRADE 6`, `ROLE 7`, `COURSE 8` (`public/completion/criteria/completion_criteria.php`).
- **FR-003** Moodle's "unenrolment" condition MUST NOT be offered.
  - Moodle: `completion_criteria_unenrol::review()` always returns false and the class has no `cron()`; nothing else in core marks it, so a course using it with "all" can never be completed. Kani drops it.
- **FR-004** An `activity` condition MUST reference a content item of the same course that has `completion_mode <> 'none'` and is not deleted (composite FK `(content_item_id, course_id)`).
  - Moodle: `course/completion_form.php` lists only activities with completion enabled (`err_noactivities` when none).
- **FR-005** A `course_grade` condition MUST store `required_percent` between 0.01 and 100 (2 decimals) and `grade_source` in (`live`, `finalised`). `live` uses the course total visible to the student (spec 040 `grade_results` root row, `audience = 'student'`, `official_percent`). `finalised` uses the course result in the latest finalised snapshot of spec 041 (percent and `is_pass`); with `finalised`, `required_percent` MAY be NULL meaning "passed according to the finalised result".
  - Moodle: `completion_criteria_grade` stores `gradepass` in course-total points (not percent), entered as free text with a `// TODO validation` comment in `update_config()`; a value of 0 or a non-number is silently not saved. `cron()` compares `grade_grades.finalgrade` of the course item, which includes hidden grades, with `gradepass`. Kani differs: percent (stable when the course maximum changes) and only released totals, so completion never reveals a hidden mark.
- **FR-006** A `date` condition MUST store `complete_on` (timestamptz, entered as a date and time in the university time zone; default time 00:00). It is met when `now >= complete_on` and the student is an active member at that moment.
  - Moodle: `completion_criteria_date::review()` (`timeend < time()`) and `cron()`, which marks every user with any role assignment in the course (teachers included) and uses `timeend` as the completion time.
- **FR-007** A `duration` condition MUST store `duration_days` from 1 to 365. It is met when `now >= enrol_start + duration_days days`, where `enrol_start = coalesce(course_members.starts_at, course_members.created_at)` of the student's membership.
  - Moodle: `completion_criteria_duration` offers 1 to 30 days, 40 to 180 in steps of 10, and 365; `review()` reads only `user_enrolments.timestart` (returns false when it is 0) while `cron()` falls back to `timecreated`, so the two disagree for enrolments without a start time; with several enrolment methods `review()` reads an arbitrary row. Kani has one membership row per course (spec 003) and one rule.
- **FR-008** A `role_mark` condition MUST store `role` in (`teacher`, `assistant`). It is met when a mark exists for the student on that condition made by a user who held that course role (active) at marking time.
  - Moodle: `completion_criteria_role` per role with `moodle/course:markcomplete` (teacher, editingteacher, manager by default); marking via `course/togglecompletion.php?user=&rolec=` requires `user_has_role_assignment()` with that role.
- **FR-009** A `self_mark` condition is met when the student has marked the course complete themselves.
  - Moodle: `completion_criteria_self`, `course/togglecompletion.php` (confirm page, `useralreadymarkedcomplete`), block `selfcompletion`.
- **FR-010** A `prerequisite_course` condition (P3) MUST reference another course that has course completion rules; it is met when the student's completion in that course is `complete` and not revoked. Saving MUST fail when it would create a cycle (checked with a recursive CTE over current rule versions).
  - Moodle: `completion_criteria_course` (`courseinstance`); `course_completion_form::validation()` checks only that the other course has completion enabled (and puts the error under a numeric key, so it is not shown next to the field); no cycle check.
- **FR-011** Aggregation MUST be stored as: `overall` (`all` or `any`), `activities` (`all` or `any`), `roles` (`all` or `any`), `prerequisites` (`all` or `any`); default `all` for each.
  - Moodle: `course_completion_aggr_methd` (course, criteriatype, method) with `COMPLETION_AGGREGATION_ALL 1`, `ANY 2`; `completion_info::get_aggregation_method()` defaults to ALL.

### 4.2 Rule versions

- **FR-012** Saving changed rules MUST create a new rule version (integer, starting at 1). Conditions of earlier versions MUST be kept read-only (`retired_in_version` set) for history and reports.
- **FR-013** Before saving a change while completions or marks exist, the form MUST show the counts: complete students who keep their completion, students to be re-evaluated, marks kept and marks dropped (marks of removed `role_mark` or `self_mark` conditions).
  - Moodle: `course/completion_form.php` freezes the whole form once any `course_completion_crit_compl` row exists (`is_course_locked()`), and the only way out is "Unlock completion options and delete user completion data" (`unlockcompletiondelete`), which calls `delete_course_completion_data()` and deletes every `course_completions` and `course_completion_crit_compl` row of the course. Self and role marks cannot be recalculated, so they are lost for good. Kani differs: rules are versioned and nothing is deleted.
- **FR-014** Existing completions MUST keep their `rule_version` and stay complete after a rule change. Students who are not complete MUST be re-evaluated against the new version by a queued job.
- **FR-015** Marks on `role_mark` and `self_mark` conditions MUST carry over to the new version when a condition of the same type and role exists in it (the condition row is reused, not copied).
- **FR-016** (P3) "Also re-check students who already completed" MUST show a preview of completions that would be revoked and require confirmation; confirmed revocations use reason "Rules changed (v{n})" and are audited one per student.

### 4.3 Who is tracked

- **FR-017** Only course members with role `student` and status `active` MUST be evaluated. Suspended and removed members keep their stored completion and marks but are not evaluated or shown in default report filters ("Show inactive" filter adds them).
  - Moodle: `completion_info::is_tracked_user()` uses `moodle/course:isincompletionreports` (students); the date, grade, course and activity crons join `role_assignments` with any role, so teachers can get criteria rows; `completion_daily_task` creates `course_completions` only for roles in `$CFG->gradebookroles`.

### 4.4 Evaluation

- **FR-020** The status of each tracked student MUST be computed by the `EvaluateCourseCompletion` Action using the rules in section 5.1, from current sources: 013 completion states, 040 student course total, 041 finalised snapshot, memberships, marks and other courses' completions.
- **FR-021** An `activity` condition whose item is deleted (bin), hidden (`is_visible = false`) or not visible to the student because of a group restriction (013 FR-028) MUST be ignored for that student. If all activity conditions are ignored for a student, the activity group MUST be treated as absent (not met and not failing). Teachers MUST see a warning on the settings page and report for each such condition ("Integrity quiz is in the recycle bin; it is ignored").
  - Moodle: `completion_info::get_criteria()` hides criteria of deleted modules from the form and report, but `aggregate_completions()` still reads them from `course_completion_criteria`, and no code deletes them when a module is deleted, so under "all" a deleted activity silently blocks every student's completion while being invisible to the teacher.
- **FR-022** An `activity` condition MUST be met when the item's 013 state for the student is `complete` or `complete_pass`, or `complete_fail` when the item does not require a pass (`complete_on_pass = false`), consistent with 013 FR-012.
  - Moodle: `api::mark_course_completions_activity_criteria()` (the code that actually marks) accepts COMPLETE, COMPLETE_PASS, and COMPLETE_FAIL when `completionpassgrade = 0`, but `completion_criteria_activity::review()` (used for the status column and "pending" display) accepts only COMPLETE and COMPLETE_PASS, so a student can be shown "No" for a condition the cron then marks met.
- **FR-023** Evaluation MUST be triggered (queued, coalesced per course and student for 5 seconds) by: `ItemCompletionChanged` (013) for an item that is in the rules; `GradebookResultsRecomputed` or `GradeItemReleased` (040) when a `course_grade` condition exists; finalisation or reopening (041) when `grade_source = 'finalised'`; a mark added or removed; a membership activated, re-activated or its `starts_at` changed (003); a completion in a prerequisite course; a rule change (FR-014, whole course).
  - Moodle: `completion_info::internal_set_data()` calls `mark_course_completions_activity_criteria($userdata)` and `aggregate_completions()` only for single-user updates; that call uses `get_record_sql()` and marks one criterion per update; everything else (grade, date, duration, prerequisites, bulk updates) waits for `completion_regular_task`, and the student block shows "Pending" (`completion_criteria::is_pending()`) in the meantime.
- **FR-024** A scheduler MUST run every 15 minutes and evaluate students whose `date` condition time or `duration` threshold passed since the last run (indexed query, section 10). A student is never evaluated while their membership is not active.
- **FR-025** Evaluation MUST NOT change anything for a student whose completion is `complete` (sticky, FR-030), except storing the "condition no longer met" flag for the report (FR-031).

### 4.5 States, sticky completion, revoke and override

- **FR-026** Status per (course, student) MUST be one of: `not_started` (no row), `in_progress`, `complete`. `in_progress` is set the first time any condition is met, any mark exists, or the student has any 013 completion in the course; `started_at` records that moment.
  - Moodle: `course_completions.timeenrolled`, `timestarted`, `timecompleted`; `completion_completion::mark_inprogress()` sets `timestarted` when the first criterion is met; `completion_daily_task` sets `timeenrolled`.
- **FR-027** When the rules are met, the Action MUST set `status = 'complete'`, `completed_at` (FR-028), `completed_rule_version`, `completed_via = 'rules'` and a `criteria_snapshot` (each condition with met or not, value such as the percent, and the time it was met), and fire `CourseCompleted`.
- **FR-028** `completed_at` MUST be the latest time among the conditions that made the rules true (for example the 013 `completed_at` of the last activity, the time the course total was released or computed, `complete_on` for a date, `enrol_start + duration` for a duration, the mark time), not the time the job ran.
  - Moodle: `aggregate_completions()` uses `max(timecompleted)` of the criteria completions; date criteria use `timeend`, duration criteria `timestart + enrolperiod`.
- **FR-029** Course completion MUST be recorded at most once per (course, student) at a time: a unique key on (course_id, student) and an idempotent Action (re-running evaluation for a complete student is a no-op).
  - Moodle: `completion_completion::mark_complete()` returns early when `timecompleted` is set ("Never change a completion time").
- **FR-030** Automatic evaluation MUST NOT remove a completion (grade lowered, activity reset, condition removed, membership suspended).
- **FR-031** When a complete student no longer meets the rules of the version they completed under, the report MUST show "Completed; {condition} no longer met" (flag recomputed on evaluation), and no notification is sent.
- **FR-032** Teachers MUST be able to revoke a completion with a reason (5 to 500 characters). Revocation sets `status = 'in_progress'`, stores `revoked_at`, `revoked_by`, `revoke_reason`, keeps the previous `completed_at` in `last_completed_at`, and fires `CourseCompletionRevoked`. After revocation, automatic evaluation MUST complete the student again only if a source event with a time after `revoked_at` makes the rules true (so a revocation is not immediately undone by unchanged data).
- **FR-033** Teachers MUST be able to override a student to complete with a reason (`completed_via = 'override'`), regardless of rules. Override completions are sticky like any other.
- **FR-034** Each mark, removal, revocation and override MUST be audited (spec 060) with actor, student, course, condition and reason.

### 4.6 Marks

- **FR-035** Teachers and assistants MUST be able to add `role_mark` marks for one or many selected students from the report (bulk up to 500 per request), only for conditions whose role equals their own course role.
- **FR-036** A mark MUST be removable by its author or any teacher while the student is not complete; once complete, removal deletes the mark but keeps the completion (US-4 scenario 3).
- **FR-037** Students MUST be able to add a `self_mark` for themselves only, once, after a confirmation step; students MUST NOT be able to remove it; teachers MAY remove it while the student is not complete.
  - Moodle: self completion cannot be undone by the student; there is no UI to clear a self mark short of unlocking (which wipes all data).

### 4.7 Student view

- **FR-038** The course page MUST show students a completion panel when the course has rules: overall requirement ("all of" or "any of"), each condition with met or not and its detail (activities done count and missing titles; percent and required percent; date or days remaining; who must mark; self button), and the status with date.
  - Moodle: `block_completionstatus` and `blocks/completionstatus/details.php` (status `notyetstarted`, `inprogress`, `complete`, `pending`; columns criteria group, criteria, requirement, status, complete, completion date).
- **FR-039** The dashboard course card (spec 052) MUST show "Completed" with the date for complete courses and classify the course as `past` per 052 FR-012; progress MUST show 100 when complete (052 FR-015).

### 4.8 Report

- **FR-040** The report MUST list tracked students (50 per page) by current conditions, with status, `started_at`, `completed_at`, rule version, override and revocation markers, the "no longer met" flag, filters (group, status, name, show inactive), sorting by name, status or completion date, and counts in the header.
  - Moodle: `report/completion/index.php` (25 per page, `COMPLETION_REPORT_PAGE`, first and last initial filters, group menu, role-mark links per cell, `dataformat` download).
- **FR-041** Assistants limited to their groups (spec 004) MUST see only their groups; in separate group mode without "see all groups", the report MUST refuse "all participants".
  - Moodle: `report/completion/index.php` requires `moodle/site:accessallgroups` to view all in separate groups mode.
- **FR-042** Export MUST produce XLSX and CSV (UTF-8 with BOM) with the same filters, Western digits, dates `YYYY-MM-DD HH:mm` in the university time zone.
- **FR-043** org_manager and org_viewer MUST get a per-unit summary: per course, number of tracked students, complete, in progress, not started, and median days from `started_at` to `completed_at`.

### 4.9 Copy, import, reset

- **FR-044** Course copy (spec 012) MUST copy the current rule version: activity conditions remapped through `item_map` (dropped and reported when the item is not copied), `date` shifted with the copy's date mode, other conditions copied; `prerequisite_course` conditions copied unchanged (same university). Completions and marks are never copied.
- **FR-045** Course reset (spec 012 P2) MUST delete course completions and marks when "Delete completion data" is chosen, and keep the rules.
  - Moodle: `reset_course_userdata()` with `reset_completion` calls `delete_all_completion_data()`.

## 5. Business rules and calculations

### 5.1 Evaluation (per course, per tracked student)

```
rules = current version conditions, minus activity conditions ignored for this student (FR-021)

met(c):
  activity          -> state(c.item) in {complete, complete_pass}
                       or (state = complete_fail and not c.item.complete_on_pass)
  course_grade/live -> student_total_percent != null and student_total_percent >= c.required_percent
  course_grade/fin. -> finalised_result exists and (c.required_percent is null ? finalised_result.is_pass
                                                  : finalised_result.percent >= c.required_percent)
  date              -> now >= c.complete_on
  duration          -> now >= enrol_start + c.duration_days days
  role_mark         -> mark exists for (c, student)
  self_mark         -> mark exists for (c, student)
  prerequisite      -> completion(c.course, student).status = complete

group(kind, method) over conditions of that kind:      // kinds: activity, role_mark, prerequisite
  no conditions -> absent
  all           -> every met
  any           -> at least one met

overall over: each course_grade, date, duration, self_mark condition individually,
              plus each non-absent group result
  overall all -> every item true
  overall any -> at least one item true
  no items    -> course completion not configured
```

Same structure as Moodle's `aggregate_completions()` and `completion_cron_aggregate()` in `public/lib/completionlib.php`: activity, role and prerequisite criteria are aggregated in their own group with their own method, then combined with the other criteria using the overall method.

Worked example (P1 regression fixture): overall `all`; activities `any` of {A, B}; course grade 60% live; role_mark teacher.
- Student 1: A complete, total 64.00%, teacher mark → activity group true, grade true, roles true → complete.
- Student 2: B `complete_fail` and B requires pass, A incomplete, total 70% → activity group false → in progress.
- Student 3: A complete, total 59.99% → grade false → in progress (display "59.99% of 60% needed").

`student_total_percent` is 040's `official_percent` of the root category, `audience = 'student'` (already rounded by the letter scheme; Kani compares the rounded value the student sees, unlike Moodle's letter logic that uses the unrounded total).

### 5.2 State machine (per course, per student)

```mermaid
stateDiagram-v2
    [*] --> not_started
    not_started --> in_progress: first condition met / mark / any activity completion
    in_progress --> complete: rules met (completed_via rules)
    not_started --> complete: rules met in one step
    in_progress --> complete: teacher override (completed_via override)
    complete --> in_progress: teacher revokes (reason)
    complete --> complete: rule change / grade drop / suspension (sticky, flag only)
```

### 5.3 Time rules

- All conditions use the server clock in UTC; dates are entered and displayed in the university time zone (`Asia/Baghdad`, spec 010 Q3).
- `date`: a date chosen without time means 00:00 local on that day; "On or after 30 June 2027" is met from 2027-06-30 00:00 local.
- `duration`: whole days of 24 hours from `enrol_start` (no DST in the region; if a DST zone is configured, use local calendar days and the same wall-clock time).
- Scheduler latency: at most 15 minutes after the threshold; `completed_at` still equals the threshold (FR-028).

### 5.4 Defaults and limits

| Setting | Default |
| --- | --- |
| `course_completion.enabled` (site) | false |
| `course_completion.notify_student` | true (in-app, email; push on) |
| `course_completion.notify_teachers_digest` | false (P3: daily digest of new completions) |
| Max conditions per course | 200 activity conditions, 1 grade, 1 date, 1 duration, 2 roles, 1 self, 20 prerequisites |
| Bulk mark per request | 500 students |
| Re-evaluation chunk | 500 students |
| Evaluation coalescing window | 5 seconds per (course, student) |
| Scheduler interval | 15 minutes |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn the feature on site-wide; set defaults | site_admin | site |
| Edit completion rules | teacher; org_manager, site_admin acting in the course | course / org unit / site |
| Add or remove a teacher mark | teacher | course |
| Add or remove an assistant mark | assistant (own groups when limited, spec 004); teacher may remove | course |
| Add own self mark | student (active member) | own |
| Remove a student's self mark (not yet complete) | teacher | course |
| Revoke a completion; override to complete | teacher, org_manager, site_admin | course / org unit / site |
| View own status and conditions | student | own |
| View course report | teacher, assistant (groups per 004), viewer, org_manager, org_viewer, site_admin | course / org unit / site |
| Export course report | teacher, org_manager, site_admin | course / org unit / site |
| Unit summary | org_manager, org_viewer, registrar, site_admin | org unit / site |

New abilities for spec 002's catalogue: `course.completion_rules.manage`, `course.completion.mark_teacher`, `course.completion.mark_assistant`, `course.completion.self_mark`, `course.completion.revoke`, `course.completion.report_view`, `course.completion.report_export`.

Moodle: `moodle/course:update` for the settings page (`course/completion.php`), `moodle/course:markcomplete` (teacher, editingteacher, manager), `moodle/course:overridecompletion` (same, activity level), `report/completion:view` (teacher, editingteacher, manager; `RISK_PERSONAL`), `moodle/course:isincompletionreports` (student).

## 7. Data model

PostgreSQL, one database per university, no `university_id`, all times `timestamptz`.

### 7.1 `course_completion_settings`

| Column | Type | Notes |
| --- | --- | --- |
| course_id | bigint PK FK courses(id) ON DELETE CASCADE | |
| current_version | integer NOT NULL DEFAULT 0 | 0 = no rules ever saved; CHECK (current_version >= 0) |
| overall_method | text NOT NULL DEFAULT 'all' | CHECK IN ('all','any') |
| activities_method | text NOT NULL DEFAULT 'all' | CHECK IN ('all','any') |
| roles_method | text NOT NULL DEFAULT 'all' | CHECK IN ('all','any') |
| prerequisites_method | text NOT NULL DEFAULT 'all' | CHECK IN ('all','any') |
| has_rules | boolean NOT NULL DEFAULT false | true when the current version has at least one condition |
| updated_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| updated_at | timestamptz NOT NULL | |

Aggregation methods of older versions are kept in `course_completion_rule_versions.methods`.

### 7.2 `course_completion_rule_versions`

| Column | Type | Notes |
| --- | --- | --- |
| course_id | bigint NOT NULL FK courses(id) ON DELETE CASCADE | |
| version | integer NOT NULL | CHECK (version >= 1) |
| methods | jsonb NOT NULL | {overall, activities, roles, prerequisites}; justified: frozen snapshot of 4 values, read whole |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at | timestamptz NOT NULL | |

PK (course_id, version).

### 7.3 `course_completion_conditions`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL FK courses(id) ON DELETE CASCADE | |
| type | text NOT NULL | CHECK IN ('activity','course_grade','date','duration','role_mark','self_mark','prerequisite_course') |
| content_item_id | bigint NULL | FK (content_item_id, course_id) → content_items(id, course_id) ON DELETE CASCADE (purge only; soft delete handled by FR-021) |
| required_percent | numeric(5,2) NULL | CHECK (required_percent > 0 AND required_percent <= 100) |
| grade_source | text NULL | CHECK IN ('live','finalised') |
| complete_on | timestamptz NULL | |
| duration_days | smallint NULL | CHECK (duration_days BETWEEN 1 AND 365) |
| role | text NULL | CHECK IN ('teacher','assistant') |
| prerequisite_course_id | bigint NULL FK courses(id) ON DELETE CASCADE | CHECK (prerequisite_course_id <> course_id) |
| added_in_version | integer NOT NULL | |
| retired_in_version | integer NULL | CHECK (retired_in_version IS NULL OR retired_in_version > added_in_version) |
| position | integer NOT NULL DEFAULT 0 | display order |
| created_at | timestamptz NOT NULL | |

Type checks:
- CHECK (type <> 'activity' OR content_item_id IS NOT NULL)
- CHECK (type <> 'course_grade' OR (grade_source IS NOT NULL AND (grade_source = 'finalised' OR required_percent IS NOT NULL)))
- CHECK (type <> 'date' OR complete_on IS NOT NULL)
- CHECK (type <> 'duration' OR duration_days IS NOT NULL)
- CHECK (type <> 'role_mark' OR role IS NOT NULL)
- CHECK (type <> 'prerequisite_course' OR prerequisite_course_id IS NOT NULL)
- CHECK (num_nonnulls(content_item_id, required_percent, complete_on, duration_days, role, prerequisite_course_id) <= 1 OR type = 'course_grade')

Uniqueness among current conditions (partial, `WHERE retired_in_version IS NULL`): UNIQUE (course_id, content_item_id); UNIQUE (course_id, role); UNIQUE (course_id, prerequisite_course_id); UNIQUE (course_id, type) WHERE type IN ('course_grade','date','duration','self_mark').

Indexes: (content_item_id) WHERE retired_in_version IS NULL (trigger lookup from 013 events); (complete_on) WHERE type = 'date' AND retired_in_version IS NULL; (course_id) WHERE type = 'duration' AND retired_in_version IS NULL; (prerequisite_course_id) WHERE retired_in_version IS NULL. Requires UNIQUE (id, course_id) on `content_items` (already added by spec 013).

Moodle: `course_completion_criteria` (`course`, `criteriatype`, `module` name string, `moduleinstance` cm id, `courseinstance`, `enrolperiod` seconds, `timeend`, `gradepass`, `role`) with no declared foreign keys (research database/02, problems 4 and 15).

### 7.4 `course_completion_marks`

| Column | Type | Notes |
| --- | --- | --- |
| condition_id | bigint NOT NULL FK course_completion_conditions(id) ON DELETE CASCADE | role_mark or self_mark only (checked in Action) |
| user_id | bigint NOT NULL FK users(id) ON DELETE RESTRICT | student |
| marked_by | bigint NULL FK users(id) ON DELETE SET NULL | equals user_id for self marks |
| marked_role | text NOT NULL | CHECK IN ('teacher','assistant','student') |
| marked_at | timestamptz NOT NULL | |

PK (condition_id, user_id). Removal deletes the row (audited).

### 7.5 `course_completions`

| Column | Type | Notes |
| --- | --- | --- |
| course_id | bigint NOT NULL FK courses(id) ON DELETE CASCADE | |
| user_id | bigint NOT NULL FK users(id) ON DELETE RESTRICT | users are archived, not deleted (spec 001) |
| status | text NOT NULL | CHECK IN ('in_progress','complete') |
| started_at | timestamptz NOT NULL | |
| completed_at | timestamptz NULL | CHECK ((status = 'complete') = (completed_at IS NOT NULL)) |
| completed_rule_version | integer NULL | CHECK (completed_via IS DISTINCT FROM 'rules' OR completed_rule_version IS NOT NULL) |
| completed_via | text NULL | CHECK IN ('rules','override','import'); CHECK ((status = 'complete') = (completed_via IS NOT NULL)) |
| criteria_snapshot | jsonb NULL | [{condition_id, type, met, value, met_at}]; justified: frozen evidence for certificates and disputes, read whole |
| override_reason | text NULL | CHECK (completed_via <> 'override' OR length(btrim(override_reason)) BETWEEN 5 AND 500) |
| overridden_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| no_longer_met | boolean NOT NULL DEFAULT false | FR-031 |
| revoked_at | timestamptz NULL | |
| revoked_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| revoke_reason | text NULL | CHECK ((revoked_at IS NULL) = (revoke_reason IS NULL)) |
| last_completed_at | timestamptz NULL | completion time before the latest revocation |
| updated_at | timestamptz NOT NULL | |

PK (course_id, user_id). Indexes: (user_id, status) for dashboard and badges; (course_id, status, completed_at) for reports.

Moodle: `course_completions` (`userid`, `course`, `timeenrolled`, `timestarted`, `timecompleted`, `reaggregate`) plus `course_completion_crit_compl` (`userid`, `course`, `criteriaid`, `gradefinal`, `unenroled`, `timecompleted`). Kani stores no per-criterion rows except marks: other conditions are computed from their sources (013, 040, 041, 003), and the snapshot freezes them at completion.

### 7.6 Code structure

- Actions: `SaveCompletionRules` (creates a version, validates cycles), `EvaluateCourseCompletion` (pure core `CourseCompletionEvaluator` taking a `CompletionInputsData` DTO, unit-testable without DB), `AddCompletionMark`, `RemoveCompletionMark`, `SelfMarkCourseComplete`, `RevokeCourseCompletion`, `OverrideCourseCompletion`, `ReevaluateCourseCompletions` (job, chunks of 500), `RunTimedCompletionChecks` (scheduled every 15 minutes).
- Listeners call Actions only (no observers): on `ItemCompletionChanged`, `GradebookResultsRecomputed`, `GradeItemReleased`, `GradebookFinalised`, `GradebookReopened`, `CourseMemberActivated`, `CourseMemberDatesChanged`, `CourseCompleted` (for prerequisites).
- Query Builders: `CourseCompletionQuery` (`forUser`, `inCourse`, `complete`), `CourseCompletionConditionQuery` (`current`, `forItem`, `dueDateBetween`).
- DTOs: `CompletionRulesData`, `CompletionConditionData`, `CompletionInputsData`, `CompletionResultData` (status, per-condition results, completed_at), `CompletionReportRowData`.

## 8. Events, notifications and audit

| Domain event | When | Notification | Audit key |
| --- | --- | --- | --- |
| `CompletionRulesChanged` | rules saved (new version) | none | `course.completion_rules_changed` (version, diff of conditions, counts from FR-013) |
| `CourseCompleted` | status becomes complete (rules or override) | student: in-app, email and push, type `course.completed` (category `courses`, priority normal), "You completed {course}"; consumed by 111 badges and 052 | `course.completed` only for overrides (automatic completions are recorded in `course_completions`, high volume) |
| `CourseCompletionRevoked` | teacher revokes | student: in-app "Your completion of {course} was withdrawn" (type `course.completion_revoked`) | `course.completion_revoked` (reason) |
| `CourseCompletionOverridden` | teacher completes by override | as `CourseCompleted` | `course.completion_overridden` (reason) |
| `CompletionMarkAdded` / `CompletionMarkRemoved` | teacher, assistant or self mark | none | `course.completion_mark_added` / `_removed` (condition, actor) |

Moodle: event `\core\event\course_completed` fired by `completion_completion::mark_complete()`, which then sends message provider `coursecompleted` (popup, email and mobile enabled by default, `public/lib/db/messages.php`); `\core\event\course_completion_updated` when settings are saved. In `mark_complete()`, `$data` is only set when the save succeeds, yet the notification code after it always uses `$data`.

WhatsApp: not used for completion (not urgent).

## 9. Interface notes

- Settings page (Course > Completion > Course completion): sections "Activities" (checklist of trackable items in course order with "All" / "Any"), "Course grade" (percent field, source "Live course total" or "Finalised result"), "Date" (date-time picker, time zone shown), "Enrolment duration" (number of days), "Marked complete by" (Teacher, Assistant, with "All" / "Any"), "Self-completion" (switch), "Other courses" (P3 course picker), and "Overall: all / any" at the top. Before saving with data present, a summary dialog shows FR-013 counts.
- Student panel: card on the course page (Classic: right column under the course progress; Modern: card under the course header) listing conditions with tick or open circle plus text; never colour alone. Self-completion button opens a confirmation sheet.
- Report: Classic dense table with sticky header and first column; Modern adds a summary strip (complete, in progress, not started) and a per-student drawer on phones. Bulk select checkboxes with "Mark complete (teacher)" and "Mark complete (assistant)" actions.
- Completed state: brand indigo badge "Completed 3 March 2027" (no green, per the brief).
- RTL: lists and the table mirror with logical properties; percentages "64.00%" and dates in Western digits; all strings in kmr-Arab, kmr, ckb, ar, en.
- Phone-first: the student panel collapses to one line; mark buttons are at least 44 px.

## 10. Performance and Octane notes

| Operation | Budget |
| --- | --- |
| Evaluate one student | 1 query current conditions (cached per course in Redis, key `completion_rules:{course}:v{version}`), 1 query 013 states for the rule items, 1 query student course total, 1 query marks, 1 query membership; no per-condition queries |
| Course page panel | evaluation result cached `course_completion:{course}:{user}` (TTL 1 day, deleted on evaluation) |
| Report page (50 students) | 1 query members page, 1 query completions, 1 query 013 states for those students and rule items, 1 query totals, 1 query marks |
| Re-evaluation job (rule change) | chunks of 500 students; set-based SQL per chunk |
| Timed checks every 15 min | 1 query `date` conditions with `complete_on` in (last_run, now]; 1 query per `duration` course joining `course_members` where `coalesce(starts_at, created_at) + duration_days` in (last_run, now] |

- Evaluation jobs run on the `default` queue, never on the exam queue. During a quiz deadline spike, 013 completion events are already coalesced (013 section 10); course completion adds a second 5-second coalescing per (course, student) using a Redis `SET NX` key.
- Prerequisite chains are evaluated by the queued job for each dependent course; chains deeper than 5 are processed in sequence (no recursion inside one request).
- Octane: the evaluator receives `now` and all inputs as parameters; caches are keyed by course and version; nothing in statics.

## 11. Edge cases

- Item in the rules moved to the recycle bin: ignored with a teacher warning (FR-021); restoring it brings the condition back; purging it deletes the condition in the current version and creates no new version (the change is listed in the audit as "condition removed because item purged").
- Item in the rules has completion turned off later (013): the item save MUST warn "This item is a course completion requirement"; if confirmed, the condition stays but is ignored like a deleted item until completion is turned on again.
- All activity conditions ignored for a student (all hidden by group restriction): activity group absent; with overall `all` and no other condition, course completion is not configured for that student and the panel says "No requirements apply to you; contact your teacher".
- Course total maximum changed from 100 to 50 points: percent rule unaffected (Kani differs from Moodle's points `gradepass`).
- Grade condition with `live` source while the course total is hidden: never met; student sees "Waiting for course grade".
- Finalised source and the gradebook is reopened (041): completions already recorded stay (sticky); not-yet-complete students are re-evaluated when finalised again.
- Student suspended after completion: completion kept and shown in their history; not counted in default report filters.
- Student removed then re-enrolled: their `course_completions` row is kept and continues (duration counts from the new `starts_at` if set, else the original `created_at`); a complete student stays complete.
- Teacher and assistant both are role conditions with `all`: both marks needed; an assistant promoted to teacher later: earlier mark keeps `marked_role = 'assistant'`.
- Teacher removed from the course after marking: the mark stays (it was valid at marking time).
- Two evaluation jobs for the same student at the same time: the upsert with `ON CONFLICT (course_id, user_id)` and the sticky rule make the result identical; `CourseCompleted` fires once (guarded by `status` transition in the same statement, `RETURNING`).
- Date condition set in the past when saving: allowed; the re-evaluation job completes eligible students with `completed_at = complete_on`, or `completed_at = enrol_start` for students whose membership started after that date.
- Duration on a membership with `starts_at` in the future: not met until `starts_at + days`.
- Prerequisite course deleted (bin): condition ignored with a warning; purged: condition deleted (cascade).
- Rules saved with only a self-mark condition and overall `all`: valid (self-paced course).
- Course copied: completions are not copied; rules copied per FR-044.
- 3,000 students complete the final quiz within a minute: up to 3,000 evaluation jobs, coalesced; each writes one row; notifications go through spec 050's queue with batching.

## 12. Out of scope (later than this spec)

| Item | Note |
| --- | --- |
| Certificates (PDF with QR verification) | Later spec (with or after 111 badges); consumes `CourseCompleted` and `criteria_snapshot` |
| "N of M activities" (minimum count) | P3 option on the activity group if teachers ask |
| Completion by competency, by attendance | Not planned (competencies and attendance are not in Kani) |
| Unenrolment condition | Not offered (FR-003) |
| Time-limited completion (expires after N months, recertification) | Later for company training |
| Teacher digest of completions | P3 setting `notify_teachers_digest` |
| Learning plans and programs across many courses | Not planned; prerequisites cover simple pathways |

## 13. Moodle import mapping

From `.mbz` `course/completion.xml` (criteria and aggregation) and, with user data, `course_completions` (spec 104):

| Moodle | Kani |
| --- | --- |
| `course_completion_aggr_methd` criteriatype NULL / 4 / 7 / 8, method 1 / 2 | `overall_method` / `activities_method` / `roles_method` / `prerequisites_method` = `all` / `any` |
| criteriatype 1 (self) | `self_mark` |
| criteriatype 2 (date), `timeend` | `date`, `complete_on = timeend` shifted with the import's date mode |
| criteriatype 3 (unenrol) | not imported; report "This Moodle condition can never be met; removed" |
| criteriatype 4 (activity), `moduleinstance` | `activity` with the imported item (via the import's cm map); dropped and reported if the activity was not imported or has no completion |
| criteriatype 5 (duration), `enrolperiod` seconds | `duration`, `duration_days = ceil(enrolperiod / 86400)` capped at 365 |
| criteriatype 6 (grade), `gradepass` points | `course_grade` live, `required_percent = round(100 × gradepass / course total grademax, 2)` (course item `grademax` from `gradebook.xml`); if no course item, dropped and reported |
| criteriatype 7 (role), `roleshortname` | `editingteacher` → `role_mark` teacher; `teacher` (non-editing) → `role_mark` assistant; `manager` and others → dropped and reported |
| criteriatype 8 (course), `courseinstanceshortname` | `prerequisite_course` matched by course code; dropped and reported if no match |
| `course_completions.timecompleted` (user data, site_admin import only) | `course_completions` status complete, `completed_via = 'import'`, `completed_at = timecompleted`, `criteria_snapshot = []` |
| `course_completion_crit_compl` for role and self criteria (user data) | `course_completion_marks` with `marked_by` NULL and `marked_role` from the criterion |
| other `course_completion_crit_compl` rows | not imported (recomputed from sources) |

Moodle: `restore_course_completion_structure_step::process_course_completion_criteria()` maps roles by `roleshortname`, modules by the course-module mapping, and other courses by `courseinstanceshortname`, skipping a criterion with a log message when any mapping fails; `timeend` goes through `apply_date_offset()`.

## 14. Open questions

| # | Question | Default guess |
| --- | --- | --- |
| Q1 | Which pilot courses would use course completion (orientation, integrity, staff training, training centres)? Without a user, keep the feature off. | Off by default (guess) |
| Q2 | Should a completion ever be removed automatically (for example when a grade is corrected downward)? | No; teacher revokes (guess, matches Moodle's "never change a completion time") |
| Q3 | Should assistants be allowed to mark completion by default when the rules include the assistant role, or only with a course switch? | Allowed when the rule exists (guess) |
| Q4 | Should the "finalised result" source be the default for credit courses? | Live for non-credit, finalised offered (guess) |
| Q5 | Should teachers be notified of completions (digest)? | Not in the first version (guess) |
| Q6 | Is self-completion acceptable for any university course, or only for staff training? | Allowed; teachers decide (guess) |

## Changes needed in v1 specs

| Spec | Change |
| --- | --- |
| 002 | Add abilities listed in section 6 |
| 013 | Item form warning when turning off completion on an item used by course completion (edge case); fire `ItemCompletionChanged` with `completed_at` in the payload (used for FR-028) |
| 040 | Expose the student-audience course total (`official_percent`) and fire `GradebookResultsRecomputed` with the affected user ids so 114 evaluates only those students |
| 041 | Fire `GradebookFinalised` and `GradebookReopened` events with the snapshot id |
| 003 | Fire `CourseMemberActivated` and `CourseMemberDatesChanged` (or document existing event names) for duration conditions |
| 050 | Add notification types `course.completed` and `course.completion_revoked` (category `courses`) |
| 052 | FR-012 and FR-015 already refer to "course completion"; point them to `course_completions.status = 'complete'` |
| 060 | Add audit keys `course.completion_rules_changed`, `course.completed` (override only), `course.completion_revoked`, `course.completion_overridden`, `course.completion_mark_added`, `course.completion_mark_removed` |
| 061 | Add `course_completion.enabled` and `course_completion.notify_student` |
| 062 | The "course completion" report listed as later in 062 is this spec's report (FR-040 to FR-043) |
| 111 | Add a badge criterion `course_completed` (replacing or alongside `course_progress`) once this spec ships |
| 012 | Copy rules per FR-044 through a `CourseCompletionRulesCopier` handler |
