# Workshop (peer assessment)

Spec ID: 200 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, ability catalogue), 003 (enrolment, `course_members`), 004 (groups, group mode), 010 (courses, sections), 011 (content items, rich text, files), 013 (completion), 020 (submission rules, file limits, statement), 040 (gradebook), 050 (notifications), 060 (audit log), 061 (site settings). Optional: 101 (rubrics, to reuse the rubric editor).

## Summary

A workshop is a peer-assessment activity in phases. Students hand in work, then each student reviews a few classmates' work with a form the teacher designed, and finally the teacher closes the workshop. Each student gets two marks: one for their own work (the weighted mean of the reviews it received, or a teacher override) and one for the quality of their reviews (how close each review was to the consensus). The teacher controls the phases, the allocation of reviewers and the final marks; no mark reaches the gradebook until the teacher closes the workshop.

## Why not planned, and what would change that

- **Demand is low and specific.** The brief lists workshops as "Not in version 1" and kani-mapping.md files them under the brief's exclusions. features/03 says the parts actually used are "random peer allocation + rubric"; writing-heavy departments (English, journalism, architecture studios) are the only clear users in the region. No pilot request so far.
- **Cost is high for the value.** Moodle's module is about 31,000 lines across 175 PHP files, with 4 grading-form plugins, 3 allocators and an evaluator. Even the minimal Kani version below is 6 tables, 2 grade items per activity, a scheduled allocator and a statistical evaluation step: roughly 4 to 5 weeks.
- **Alternatives exist.** A teacher can run a simple peer review today with an assignment (020) plus a discussion (051), or link to an external peer-review tool. Rubrics (101) cover the teacher-marking half.
- **What would change it:** 2 or more partner universities asking for graded peer review in writing or design courses; rubrics (101) shipped, so the rubric form can be reused; or an AI-helper product decision to offer "peer review with AI moderation", which needs this workflow underneath.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Creates the workshop, writes instructions, builds the assessment form, switches phases, allocates reviewers (manual, random, scheduled), sets assessment weights, overrides marks, publishes good submissions, closes the workshop |
| assistant | Views submissions and assessments (own groups in separate mode); overrides marks and assesses when `assistants_can_grade` is on; cannot change setup or switch phases |
| student | Submits work in the submission phase, practises on example submissions, assesses allocated peers (and self if enabled), reads the reviews of their own work after close |
| org_manager, org_viewer | Read-only view of status and results in their unit |
| viewer | Read-only, identities per 002 `viewers_see_identities` |
| site_admin | Everything; site defaults (max marks, comparison strictness, default reviews per submission) |
| registrar, guest | No access |

## User stories

### US-1 Create a workshop with two marks (P1)
As a teacher, I want to create a workshop with a submission mark and an assessment mark so that students are rewarded both for their essay and for reviewing well.

Acceptance scenarios:
1. Given course ENG204 and section "Week 5", When I add a Workshop "Argumentative essay peer review" with submission max 80, assessment max 20, form type "Accumulative", text and file submission both allowed, Then a `content_items` row (type `workshop`) and a `workshops` row exist with `phase = 'setup'`, and two gradebook items exist: "Argumentative essay peer review (submission)" max 80 and "Argumentative essay peer review (assessment)" max 20, both hidden.
2. Given I untick both "Online text" and "File upload", When I save, Then I see "At least one submission type must be available" and nothing is saved.
3. Given submission closes 2027-03-10 23:59 and assessment opens 2027-03-09 08:00 (Asia/Baghdad), When I save, Then I see "The submission phase and the assessment phase cannot overlap" on the assessment start field.
4. Given pass mark for submission 85 with max 80, When I save, Then I see "Pass mark cannot be more than 80".

### US-2 Build the assessment form (P1)
As a teacher, I want to define criteria for reviewers so that every review uses the same questions.

Acceptance scenarios:
1. Given form type Accumulative, When I add criterion "Thesis is clear" (max 10, weight 2) and "Evidence" (max 10, weight 1), Then the preview shows both with a 0 to 10 selector and a comment box each.
2. Given form type Rubric, When I add criterion "Structure" with levels 0 "No structure", 2 "Some structure", 4 "Clear structure", Then reviewers pick exactly one level per criterion.
3. Given form type Comments, When I add 3 prompts, Then reviewers write comments only and each completed review counts as 100%.
4. Given 1 assessment has already been saved, When I try to delete or change the max or levels of a criterion, Then the change is refused with "The form is locked because 1 review has been saved. Duplicate the workshop to change it."; wording-only edits to criterion descriptions are allowed.

### US-3 Switch phases (P1)
As a teacher, I want to move the workshop from setup to submission to assessment to evaluation to closed so that students always know what to do now.

Acceptance scenarios:
1. Given phase Setup and a form with at least 1 criterion, When I press "Switch to submission phase" and confirm, Then `phase = 'submission'`, `phase_changed_at` is set, an audit row `workshop.phase_switched` (setup to submission) is written, and enrolled students get an in-app notification "Submissions are open: Argumentative essay peer review".
2. Given phase Setup and a form with 0 criteria, When I press "Switch to submission phase", Then I see "Add at least one criterion to the assessment form first".
3. Given phase Assessment, When I switch back to Submission, Then the switch is allowed, existing reviews are kept, and the teacher sees the warning "Students can edit submissions again. Reviews already saved may no longer match the work."
4. Given phase Evaluation, When I close the workshop, Then both grade items receive marks for every participant with a computed or overridden mark and become visible per the gradebook release rule (040), and students see the reviews of their own work.

### US-4 Automatic switch to assessment (P2)
As a teacher, I want the workshop to move to the assessment phase automatically at the submission deadline so that I do not have to be online at midnight.

Acceptance scenarios:
1. Given phase Submission, submission end 2027-03-10 23:59 and "Switch to the next phase after the submissions deadline" on, When the scheduler runs at 2027-03-11 00:00:30, Then the phase becomes Assessment, `auto_switch_assessment` is set to false, and an audit row `workshop.phase_switched` with `automatic = true` is written.
2. Given the same workshop also has scheduled allocation on (5 reviews per submission), When the automatic switch happens, Then the allocation runs in the same job, after the switch, and the teacher gets "Allocated 210 reviews for 42 submissions" in-app.
3. Given the teacher switched back to Submission after the automatic switch, When the scheduler runs again, Then nothing changes (the flag is off).

### US-5 Submit work (P1)
As a student, I want to submit my essay as text and/or a file during the submission phase so that classmates can review it.

Acceptance scenarios:
1. Given phase Submission, no dates set, text "available", file "required", When I save title "Why cities need trees" with text and no file, Then I see "Add at least one file".
2. Given phase Submission and submission end 2027-03-10 23:59, When I save at 2027-03-10 22:10, Then a `workshop_submissions` row with `is_late = false` exists and I can edit it until 23:59.
3. Given late submissions are allowed and the phase is Assessment, When I submit for the first time at 2027-03-12 10:00, Then the submission is saved with `is_late = true` and `late_reason = 'during_assessment'`, and I can no longer edit it after saving.
4. Given late submissions are not allowed and it is 2027-03-11 00:05, When I open the workshop, Then the submit button is hidden and I see "Submissions closed on 10 Mar 2027, 23:59".
5. Given I already have a submission, When a second browser tab tries to create another, Then it is refused with "You already have a submission in this workshop" (unique constraint).

### US-6 Random allocation (P1)
As a teacher, I want to give each submission 3 reviewers at random so that review work is spread evenly.

Acceptance scenarios:
1. Given 40 students, 38 submissions, no groups, When I run random allocation with "3 per submission", "participants without submission may review: no", Then each of the 38 submissions has exactly 3 reviewers, no one reviews their own work, every reviewer has 2 to 4 reviews (lowest-workload first), and the result log lists counts.
2. Given 5 students with submissions and "6 per submission", When I run it, Then each submission gets 4 reviewers (all other authors) and the log shows "Not enough peers for 5 submissions".
3. Given separate groups "A" (4 students) and "B" (3 students), When I run "3 per submission", Then all reviewers come from the author's group and group B submissions get 2 reviewers each with a warning.
4. Given visible groups and "Prevent reviews by peers from the same group" on, When I run it, Then no reviewer shares a group with the author.
5. Given existing allocations and "Remove current allocations" on, When I run it, Then allocations without a saved review are deleted and allocations with a saved review are kept with the log line "Kept: Hevi already reviewed Karwan".

### US-7 Manual allocation (P1)
As a teacher, I want to add or remove a specific reviewer for a submission so that I can fix gaps.

Acceptance scenarios:
1. Given Rawa's submission has 2 reviewers, When I add Dilan as reviewer, Then an empty assessment row (weight 1) exists and Dilan sees Rawa's submission in "To review".
2. Given Dilan already saved the review, When I try to remove the allocation, Then I must confirm "This review has been saved. Removing it deletes the review and changes Rawa's mark." and the removal is audited with the old scores.
3. Given Dilan is already allocated to Rawa, When I add Dilan again, Then I see "Dilan already reviews this submission".

### US-8 Review peers (P1)
As a student, I want to review my allocated submissions with the form so that I earn my assessment mark.

Acceptance scenarios:
1. Given phase Assessment and 3 allocations, When I open "To review", Then I see 3 submissions without author names (author names hidden unless the teacher turned on "Reviewers see author names").
2. Given an Accumulative form ("Thesis" max 10 weight 2, "Evidence" max 10 weight 1), When I give Thesis 8 and Evidence 5 and save, Then the review grade is ((8/10 x 2) + (5/10 x 1)) / 3 x 100 = 70.00000 percent.
3. Given assessment end 2027-03-20 23:59, When I edit my review at 2027-03-21 00:01, Then saving is refused with "The assessment phase closed on 20 Mar 2027, 23:59".
4. Given overall feedback is "Required", When I save without the overall comment, Then I see "Overall feedback is required".
5. Given self-assessment is on and I was allocated my own work, When I review it, Then the review is saved like any other and counts towards my submission mark.

### US-9 Example submissions (P3)
As a teacher, I want students to practise on my example essays before reviewing so that reviews are better calibrated.

Acceptance scenarios:
1. Given examples mode "Before peer assessment" and 2 examples with reference assessments, When Hevi opens a peer review, Then she is redirected to "Assess the examples first (0 of 2 done)".
2. Given Hevi assessed both examples, When she opens the comparison, Then she sees her scores next to the reference scores per criterion; her practice reviews never affect any mark.
3. Given examples mode "Before submission", When Hevi has not assessed the examples, Then the submit button shows "Assess the examples first".

### US-10 Grading evaluation (P1)
As a teacher, I want Kani to compute the assessment marks by comparing each review with the best review so that careless reviewers get a lower mark.

Acceptance scenarios:
1. Given phase Evaluation and comparison strictness "Fair" (5), When I press "Calculate marks", Then each submission's mark is the weighted mean of its reviews, each review gets a grading grade 0 to 100, each reviewer's assessment mark is the plain mean of their grading grades, and a summary shows "38 submission marks, 40 assessment marks calculated".
2. Given a submission with exactly 1 review, When marks are calculated, Then that review's grading grade is 100.
3. Given a review whose weight the teacher set to 0, When marks are calculated, Then the review does not affect the submission mark or the "best" reference, but the reviewer still gets a grading grade for it.
4. Given I change strictness to "Strict" (3) and recalculate, Then grading grades are lower for reviews far from the best one, and the change is audited.

### US-11 Override marks and give feedback (P1)
As a teacher, I want to override a submission mark or a review's grading grade so that I can fix unfair results.

Acceptance scenarios:
1. Given phase Evaluation and Karwan's computed submission mark 52.5 of 80, When I set the override to 60 with feedback "Strong conclusion missed by reviewers", Then `grade_override_percent = 75.00000`, `grade_override_by` is me, the grading report shows 60 (overridden), and an audit row `workshop.submission_grade_overridden` stores 52.5 and 60.
2. Given I type 90 for a submission max 80, When I save, Then I see "Mark must be between 0 and 80" (Kani rejects instead of storing a wrong value).
3. Given phase Submission, When I open the override form, Then it is not shown ("Marks can be overridden in the grading evaluation phase").
4. Given I override a review's grading grade to 0 because the review was copied, When marks are recalculated, Then that reviewer's assessment mark uses 0 for this review and the computed values for the others.

### US-12 See results after close (P1)
As a student, I want to see the reviews of my work and both marks when the workshop is closed so that I can learn from them.

Acceptance scenarios:
1. Given phase Closed and grades released, When I open the workshop, Then I see my submission mark 60.00 / 80, my assessment mark 17.40 / 20, and each review with its scores and comments, reviewer names hidden.
2. Given phase Evaluation, When I open my submission, Then I do not see any reviews of it yet ("Reviews are shown when the workshop closes").
3. Given the teacher published 3 submissions, When I open "Published submissions", Then I see them with author names only if the teacher chose "Show author names on published work".

### US-13 Grading report and export (P2)
As a teacher, I want one table with every participant, their submission, received and given reviews and both marks so that I can check the workshop at a glance.

Acceptance scenarios:
1. Given 120 participants, When I open the grading report, Then it shows 50 rows per page, sortable by name, submission mark and assessment mark, filtered by group, and loads in at most 6 queries.
2. When I press "Export XLSX", Then the file has one row per participant with columns Student ID, Name, Submission title, Submission mark, Assessment mark, Reviews received, Reviews given, with Western digits.

### US-14 Reset and copy (P3)
As a teacher, I want to copy last term's workshop without student work so that I can reuse the form and instructions.

Acceptance scenarios:
1. Given a closed workshop, When I copy the course (012), Then the new workshop has the same settings and form, `phase = 'setup'`, and no submissions, allocations, reviews or examples' student practice reviews.

## Functional requirements

### Setup and settings

- FR-001: A workshop MUST be a content item of type `workshop` (011) with a 1:1 `workshops` detail row; creating it MUST set `phase = 'setup'`.
  Moodle: `workshop_add_instance()` in `public/mod/workshop/lib.php` sets `phase = PHASE_SETUP`, `usepeerassessment = 1`, `evaluation = 'best'`.
- FR-002: Settings MUST include: instructions for authors, instructions for reviewers, conclusion text, submission max points (default 80), assessment max points (default 20), pass points for each (optional, not above max), display decimals 0 to 3 (default 0 in Moodle; Kani default 2 to match 040), form type, submission types (text: disabled / available / required; file: disabled / available / required), max files 1 to 7 (default 1), allowed extensions, max file size, allow late submissions, self-assessment, overall feedback mode (disabled / optional / required, default optional), feedback files 0 to 7, examples on/off and mode, four optional dates, and the automatic switch flag.
  Moodle: `mod_form.php` and `settings.php` (defaults `grade` 80, `gradinggrade` 20, `gradedecimals` 0, `strategy` accumulative, `examplesmode` voluntary, `overallfeedbackmode` 1, `nattachments` 1).
- FR-003: Validation MUST reject: both submission types disabled; submission start not before submission end; assessment start not before assessment end; submission phase end later than assessment phase start (phase overlap, computed as in Moodle: end of submission = max(start, end), start of assessment = min of the non-zero assessment dates); pass points above max points.
  Moodle: `mod_workshop_mod_form::validation()`.
- FR-004: Text "required" MUST imply a non-blank text; file "required" MUST imply at least 1 file; when neither is required, a submission MUST contain text or at least 1 file.
  Moodle: `workshop::validate_submission_data()`.

### Assessment form

- FR-005: The form type MUST be one of `accumulative`, `comments`, `rubric`. The type MUST NOT change after the first assessment is saved.
  Kani differs: Moodle also ships `numerrors` (number of errors mapped to grades); it is out of scope (see section 13).
- FR-006: Accumulative criteria MUST have a description, max points 1 to 100 and weight 0 to 16 (default 1). A criterion with weight 0 MUST be shown but MUST NOT count.
  Moodle: `workshopform_accumulative` table; weights in `form/accumulative/edit_form.php`; zero weight skipped in `calculate_peer_grade()`.
- FR-007: Rubric criteria MUST have at least 2 levels with distinct points; reviewers MUST pick exactly one level per criterion. Layout MUST be `grid` or `list`.
  Moodle: `workshopform_rubric_levels`, `workshopform_rubric_config.layout`.
- FR-008: Comments criteria MUST have a description only; a saved comments review MUST have grade 100.
  Moodle: `form/comments/lib.php` `save_assessment()` stores 100.00000 for every dimension and the assessment.
- FR-009: Each criterion response MUST allow a peer comment (max 5,000 characters).
- FR-010: After the first assessment of a real submission is saved, the form MUST be locked for structural changes (add, delete, reorder, change max, weight or levels). Description text edits MUST remain allowed and MUST be audited.
  Kani differs: Moodle lets teachers delete dimensions at any time (`delete_dimensions()` in `form/accumulative/lib.php`), which silently leaves saved scores pointing to nothing and changes marks.
- FR-011: A teacher MUST be able to preview the form as a reviewer sees it, in any phase.
  Moodle: `editformpreview.php`.
- FR-012: If spec 101 (rubrics) has shipped, the rubric editor SHOULD reuse 101's components; the data stays in workshop tables because scores are per review, not per grade.

### Phases

- FR-013: Phases MUST be `setup`, `submission`, `assessment`, `evaluation`, `closed`. A teacher MAY switch to any phase from any phase; each switch MUST require confirmation that names the effect (texts in section 6).
  Moodle: `workshop::switch_phase()` accepts any known phase; `switchphase.php` shows `switchphaseNNinfo`.
- FR-014: Switching out of `setup` MUST require at least 1 criterion.
  Kani differs: Moodle only warns in the phase checklist.
- FR-015: Switching to `closed` MUST compute (if not yet computed since the last change) and push both marks to the gradebook in the same transaction as the phase change.
  Moodle: `switch_phase(PHASE_CLOSED)` calls `workshop_update_grades()`; it does not recompute, so a teacher who never pressed "Re-calculate grades" closes with empty marks. Kani recomputes when `results_stale = true`.
- FR-016: Leaving `closed` for an earlier phase MUST keep gradebook marks but mark them "provisional" (040 release state set back to hidden) and warn the teacher.
- FR-017: A scheduled job MUST switch `submission` to `assessment` when `auto_switch_assessment = true` and `submission_ends_at < now()`, then set `auto_switch_assessment = false` so a manual switch back is not undone.
  Moodle: `mod_workshop\task\cron_task::execute()` (selects `phase = 20 AND phaseswitchassessment = 1 AND submissionend < now`, then sets `phaseswitchassessment = 0`).
- FR-018: The job MUST run every minute on the `default` queue with a per-workshop lock, and MUST be idempotent.

### Submissions

- FR-019: A student MAY create a submission when: phase is `submission`, and now is within the submission dates when set; or when late submissions are allowed, phase is `submission` or `assessment` and now is after the submission start when set.
  Moodle: `workshop::creating_submission_allowed()`.
- FR-020: A student MAY edit their submission only in phase `submission` and within the submission dates; a late submission MUST NOT be editable after it is saved.
  Moodle: `workshop::modifying_submission_allowed()` (edits only in submission phase, never after `submissionend`, even with late submissions).
- FR-021: There MUST be at most one real submission per author per workshop (unique constraint); a second create MUST fail with "You already have a submission in this workshop".
  Moodle: `validate_submission_data()` counts rows (race window); Kani uses a partial unique index.
- FR-022: Lateness MUST be stored as two booleans: `submitted_after_deadline` (saved after `submission_ends_at`) and `submitted_during_assessment` (saved in phase `assessment`).
  Moodle: bit mask `late` 0x1 / 0x2 in `workshop::edit_submission()`.
- FR-023: Submission files MUST follow 020's upload rules (virus scan, extension list, size limit) and be stored as `files` rows owned by the submission.
- FR-024: Teachers with `workshop.manage` MAY delete a submission only before any review of it is saved; after that, deletion MUST require typing the student ID and MUST soft-delete the submission and its reviews (kept for audit).
  Kani differs: `workshop::delete_submission()` hard-deletes the submission, all its assessments and files, including graded ones.
- FR-025: Users with `workshop.ignore_deadlines` (teachers) MUST bypass date checks but not phase checks.
  Moodle: `mod/workshop:ignoredeadlines`.

### Allocation

- FR-026: An allocation MUST be an assessment row (submission, reviewer, weight) with no scores; creating a duplicate (same submission and reviewer) MUST be refused.
  Moodle: `workshop::add_allocation()` returns `ALLOCATION_EXISTS`; weight clamped to 0 to 16.
- FR-027: Manual allocation MUST let a teacher add a reviewer to a submission or a submission to a reviewer, and remove an allocation. Removing an allocation with a saved review MUST need an extra confirmation and MUST be audited with the scores.
  Moodle: `allocation/manual/lib.php`.
- FR-028: Random allocation MUST take: number of reviews (0 to 30), per submission or per reviewer, whether participants without a submission may review, whether to remove current allocations, whether to add self-assessments, and in visible-groups mode whether to exclude same-group reviewers.
  Moodle: `workshop_random_allocator_setting`; `available_numofreviews_list()` offers 0 to 20 then 30 to 100 in tens; default 5 (`workshopallocation_random/numofreviews`).
  Kani differs: capped at 30; above that the allocation is not peer review.
- FR-029: The random algorithm MUST: process circles (authors or reviewers) in rounds 1..N, each round shuffling the circles and giving each circle one more link to the square with the lowest current workload (random tie-break), never to self, never twice to the same square; in separate groups, choose squares only from the circle's group; in visible groups, first pick the square group with the lowest average workload (excluding the circle's own groups when requested) and skip circles that are in no group; and log every shortfall.
  Moodle: `workshop_random_allocator::random_allocation()`, `get_element_with_lowest_workload()`.
- FR-030: "Remove current allocations" MUST NOT delete any allocation whose review has been saved.
  Moodle: `execute()` skips assessments with non-null `grade` ("allocationdeallocategraded").
- FR-031: The random allocation MUST run in a queued job with a per-workshop lock, inside one transaction, and store a result log (status, counts, messages) the teacher can reopen.
- FR-032: Scheduled allocation MUST store the random settings and run once when the workshop is in phase `submission` (or was just switched automatically) and `submission_ends_at` has passed and it has not run since the current `submission_ends_at`.
  Moodle: `workshop_scheduled_allocator::execute()` (checks `timeallocated >= submissionend`).
  Kani differs: Moodle also runs it from the `course_module_viewed` observer (`workshopallocation_scheduled\observer::workshop_viewed`), so a student's page view can trigger a whole-class allocation inside a GET request; and it never tells the teacher the result ("Todo inform the teachers"). Kani runs it only from the scheduler and notifies the teacher.
- FR-033: Teachers MUST be able to set a review's weight 0 to 16 (default 1).
  Moodle: `mod/workshop:allocate` gives `cansetassessmentweight` in `assessment.php`.

### Reviewing

- FR-034: A reviewer MAY create or edit an allocated review only in phase `assessment` within the assessment dates; a user with `workshop.grade` MAY also assess in phase `evaluation`.
  Moodle: `workshop::assessing_allowed()`.
- FR-035: Saving a review MUST compute its grade (percent 0 to 100, 5 decimals) with the form formula (section 6), save criterion scores, peer comments and the overall feedback, and MUST NOT change the submission mark until marks are calculated.
  Moodle: `edit_assessment()` saves the raw grade via `set_peer_grade()`; aggregation happens only in `aggregate.php`.
- FR-036: Overall feedback MUST follow `overall_feedback_mode`; feedback files MUST follow the feedback file limits.
- FR-037: In examples mode "before assessment", a non-teacher reviewer MUST have their own submission and MUST have assessed every example before editing a peer review; in "before submission", they MUST have assessed every example before creating a submission.
  Moodle: `check_examples_assessed_before_assessment()`, `check_examples_assessed_before_submission()`.
- FR-038: An author MUST NOT see reviews of their own work before phase `closed`, unless they hold `workshop.view_all`.
  Moodle: `workshop::check_view_assessment()`; `assessments_available()` returns true only in `PHASE_CLOSED`.
- FR-039: Author names MUST be hidden from reviewers unless `reviewers_see_authors = true`; reviewer names MUST be hidden from authors unless `authors_see_reviewers = true`. Teachers always see both.
  Moodle: capabilities `viewauthornames` (student allowed by default) and `viewreviewernames` (teacher only).
  Kani differs: Moodle's defaults show author names to student reviewers; Kani defaults to blind review in both directions, set per workshop instead of by role override.

### Examples

- FR-040: Teachers MAY add example submissions and must save one reference assessment for each before students can practise on it.
  Moodle: `exsubmission.php` (reference = assessment with `weight = 1`; training assessment = `weight = 0`).
- FR-041: Example reviews MUST be stored with `kind = 'example_reference'` or `kind = 'example_practice'`, never by overloading weight, and MUST be excluded from every mark.
  Kani differs: Moodle encodes the kind in `workshop_assessments.weight` (1 or 0), which collides with the real weight setting.

### Marks

- FR-042: The submission mark MUST be the weighted mean of saved review grades with weight > 0: sum(grade x weight) / sum(weight); NULL when no such review exists. A teacher override, when set, MUST replace it.
  Moodle: `workshop::aggregate_submission_grades_process()`, `workshop_update_grades()` uses `gradeover` when not null.
- FR-043: Grading grades MUST be computed with the "comparison with the best assessment" method in section 6, per submission, from reviews with saved scores.
  Moodle: `workshop_best_evaluation::process_assessments()` in `eval/best/lib.php`.
- FR-044: The assessment mark MUST be the plain mean of the reviewer's grading grades over their saved reviews of real submissions, using the override for a review when set; review weight MUST NOT be used.
  Moodle: `aggregate_grading_grades_process()` ("The assessment weight is not taken into account here").
- FR-045: "Calculate marks" MUST be available in phase `evaluation` to `workshop.grade` holders, MUST run on a queued job for more than 200 reviews (synchronously otherwise), and MUST set `results_computed_at` and clear `results_stale`.
  Moodle: `aggregate.php` runs all three steps in the request.
- FR-046: Any review save, weight change, allocation removal or override after a calculation MUST set `results_stale = true`, shown to the teacher as "Marks need recalculating".
- FR-047: Overrides MUST be entered in points, validated to 0..max, converted to percent with 5 decimals, and store who and when.
  Kani differs: `workshop::raw_grade_value()` returns `$max` (not 100) when the entered value is above max, so 25 of 20 is stored as "20 percent"; Kani rejects the input.
- FR-048: Submission-mark overrides MUST be allowed only in phase `evaluation`; review grading-grade overrides MUST be allowed in `evaluation` and `closed` (closed recomputes and re-pushes the assessment mark).
  Moodle: `submission.php` `$canoverride` requires `PHASE_EVALUATION`.
- FR-049: Each workshop MUST own two grade items in 040, keys `submission` and `assessment`, with max points from settings; renaming the workshop or changing max MUST update both items.
  Moodle: `workshop_grade_item_update()` creates items 0 and 1; `workshop_grade_item_category_update()` keeps both in one category.
- FR-050: Marks MUST be pushed to 040 only on close and on recalculation while closed; points = max x percent / 100, rounded to 5 decimals in storage and to display decimals on screen.
  Moodle: `workshop_update_grades()`.
- FR-051: A teacher MAY publish submissions in phase `closed`; published submissions MUST be visible to all course participants with `course.view`; author names on published work MUST follow `published_show_authors`.
  Moodle: `workshop_submissions.published`, `viewpublishedsubmissions`, `viewauthorpublished`.

### Groups, completion, copy

- FR-052: Group mode (004) MUST limit, in separate mode, what non-`groups.access_all` staff see, and MUST drive random allocation as in FR-029.
- FR-053: Completion (013) MUST support "submitted", "has assessed N peers" and "receives a passing submission mark".
  Moodle: completion via `completionpassgrade` with `completiongradeitemnumber` choosing item 0 or 1.
- FR-054: Course copy (012) MUST copy settings, form and examples with reference assessments, set phase `setup` and clear all dates shifted by 012's date shift.

## Business rules and calculations

### Phase state machine

```mermaid
stateDiagram-v2
    [*] --> setup
    setup --> submission: teacher (needs 1+ criterion)
    submission --> assessment: teacher, or scheduler at submission end
    assessment --> evaluation: teacher
    evaluation --> closed: teacher (recompute if stale, push marks)
    closed --> evaluation: teacher (marks hidden again)
    assessment --> submission: teacher (warning)
    evaluation --> assessment: teacher
    submission --> setup: teacher
    closed --> [*]
```

What each phase allows:

| Phase | Students | Teachers |
| --- | --- | --- |
| setup | View instructions only | Edit settings and form, add examples |
| submission | Create and edit own submission within dates; practise examples (mode 0 or 1) | Allocate (manual, random), configure scheduled allocation |
| assessment | Late first submission if allowed; review allocated work within dates; practise examples (mode 0 or 2) | Allocate, set weights, assess |
| evaluation | View own submission and own reviews; no edits | Calculate marks, override, assess, set weights |
| closed | View marks, reviews of own work, published work | Publish, override grading grades |

### Review grade formulas (percent, 5 decimals)

| Form | Formula | Moodle |
| --- | --- | --- |
| Accumulative | sum over criteria with weight > 0 and max > 0 of (score / max x weight x 100) / sum(weight); 0 if no criterion counts | `workshop_accumulative_strategy::calculate_peer_grade()` |
| Rubric | 100 x (sum of chosen level points - sum of minimum level points) / (sum of maximum level points - sum of minimum level points); NULL if max = min | `workshop_rubric_strategy::calculate_peer_grade()` |
| Comments | 100 | `workshop_comments_strategy::save_assessment()` |

Example (rubric): criteria Structure (levels 0, 2, 4) and Language (levels 1, 3, 5). Reviewer picks 2 and 5. Min sum 1, max sum 9, chosen 7. Grade = 100 x (7 - 1) / (9 - 1) = 75.00000.

### Submission mark

`submission_percent = sum(g_i x w_i) / sum(w_i)` over reviews with a saved grade and `w_i > 0`. Example: reviews 70 (w 1), 80 (w 1), 40 (w 2) gives (70 + 80 + 80) / 4 = 57.5 percent, which is 46.00 of 80.

### Grading grade: comparison with the best assessment

For each submission, over its reviews with saved scores:
1. Normalise each criterion score to 0..100: `(score - min) / (max - min) x 100`; if min = max, use the max value (Moodle behaviour, kept for parity).
2. Weighted average review `A[c] = sum(score[c] x w) / sum(w)` using review weights. If `sum(w) = 0`, all grading grades for this submission become NULL.
3. Weighted variance per criterion `var[c]` (West's incremental algorithm over reviews with w > 0); NULL when fewer than 2 such reviews; `var = max(var, 0.01)`.
4. Distance of review R to reference X: `d = round( sum_c ( |R[c] - X[c]| x (R[c] - X[c])^2 / (k x var[c]) x cw[c] ) / sum_c cw[c], 4)` where `cw[c]` is the criterion weight (1 for rubric and comments) and `k` is the strictness: 9 very lax, 7 lax, 5 fair (default), 3 strict, 1 very strict.
5. Best reviews = those with the minimum distance to A (ties all count).
6. For each review, distance = the minimum distance to any best review; `grading_grade = clamp(100 - distance, 0, 100)`.

Moodle: `eval/best/lib.php` (`normalize_grades`, `average_assessment`, `weighted_variance`, `assessments_distance`); default `workshopeval_best/comparison = 5`.

For comments-only forms every review scores 100 on every criterion, so every grading grade is 100. Kani MUST say so on the evaluation screen ("Comments forms give every reviewer full assessment marks; override where needed").

### Assessment mark

`assessment_percent = mean(override_i if set else grading_grade_i)` over the reviewer's saved reviews of real submissions; NULL if none.

### Defaults and limits

| Setting | Default | Limit |
| --- | --- | --- |
| Submission max points | 80 | 0 to 1,000 |
| Assessment max points | 20 | 0 to 1,000 |
| Display decimals | 2 | 0 to 3 |
| Max files per submission | 1 | 1 to 7 |
| Feedback files | 0 | 0 to 7 |
| Reviews per submission (random) | 5 | 0 to 30 |
| Review weight | 1 | 0 to 16 |
| Strictness | 5 (fair) | 1, 3, 5, 7, 9 |
| Criteria per form | none | 1 to 30 |
| Rubric levels per criterion | none | 2 to 10 |

### Time zone and deadlines

All dates are `timestamptz`, entered and shown in `general.timezone` (default Asia/Baghdad) with Western digits. A deadline at 23:59 means 23:59:59 in that zone. Comparisons use the database clock (`now()`), never the browser clock.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit settings and form, delete workshop | teacher; assistant when `assistants_can_edit_content` | course |
| Switch phase, configure scheduled allocation | teacher | course |
| Allocate, set weights | teacher | course |
| Calculate marks, override marks, assess in evaluation | teacher; assistant when `assistants_can_grade` (G) | course |
| Publish submissions | teacher | course |
| View all submissions and reviews, grading report | teacher, assistant (G), org_manager, org_viewer, viewer, site_admin | course; org unit; site |
| Export grading report | teacher, assistant (G), org_manager, site_admin | course; org unit; site |
| Submit own work | student | own |
| Review allocated work | student | own allocations |
| View reviews of own work (after close) | student | own |
| View published submissions | everyone with `course.view` in the course | course |
| Site defaults | site_admin | site |

New abilities for 002's enum: `workshop.manage` (teacher A, assistant S `assistants_can_edit_content`), `workshop.allocate` (teacher A), `workshop.grade` (teacher A, assistant S `assistants_can_grade` G), `workshop.view_all` (site_admin, registrar, org_manager, org_viewer, teacher, assistant G, viewer), `workshop.submit` and `workshop.peer_assess` (student only, participation abilities per 002 FR-006), `workshop.ignore_deadlines` (teacher).

Moodle: `public/mod/workshop/db/access.php` has 19 capabilities, including `switchphase`, `editdimensions`, `allocate`, `overridegrades`, `ignoredeadlines`, `viewauthornames`, `viewreviewernames`, `publishsubmissions`, `deletesubmissions`, `exportsubmissions` (students allowed by default).

## Data model

```sql
create table workshops (
  content_item_id          bigint primary key,
  type                     text not null default 'workshop' check (type = 'workshop'),
  instructions_authors     text,                 -- sanitised HTML
  instructions_reviewers   text,
  conclusion               text,
  phase                    text not null default 'setup'
                           check (phase in ('setup','submission','assessment','evaluation','closed')),
  phase_changed_at         timestamptz,
  form_type                text not null default 'accumulative' check (form_type in ('accumulative','comments','rubric')),
  rubric_layout            text not null default 'grid' check (rubric_layout in ('grid','list')),
  submission_max_points    numeric(8,3) not null default 80 check (submission_max_points between 0 and 1000),
  assessment_max_points    numeric(8,3) not null default 20 check (assessment_max_points between 0 and 1000),
  submission_pass_points   numeric(8,3),
  assessment_pass_points   numeric(8,3),
  display_decimals         smallint not null default 2 check (display_decimals between 0 and 3),
  text_mode                text not null default 'available' check (text_mode in ('disabled','available','required')),
  file_mode                text not null default 'available' check (file_mode in ('disabled','available','required')),
  max_files                smallint not null default 1 check (max_files between 1 and 7),
  max_file_bytes           bigint not null default 20971520 check (max_file_bytes > 0),
  allowed_extensions       text[] not null default '{}',
  allow_late               boolean not null default false,
  self_assessment          boolean not null default false,
  feedback_mode            text not null default 'optional' check (feedback_mode in ('disabled','optional','required')),
  feedback_max_files       smallint not null default 0 check (feedback_max_files between 0 and 7),
  examples_enabled         boolean not null default false,
  examples_mode            text not null default 'voluntary' check (examples_mode in ('voluntary','before_submission','before_assessment')),
  reviewers_see_authors    boolean not null default false,
  authors_see_reviewers    boolean not null default false,
  published_show_authors   boolean not null default true,
  submission_starts_at     timestamptz,
  submission_ends_at       timestamptz,
  assessment_starts_at     timestamptz,
  assessment_ends_at       timestamptz,
  auto_switch_assessment   boolean not null default false,
  strictness               smallint not null default 5 check (strictness in (1,3,5,7,9)),
  results_stale            boolean not null default true,
  results_computed_at      timestamptz,
  form_locked_at           timestamptz,          -- set when the first real review is saved
  created_at               timestamptz not null default now(),
  updated_at               timestamptz not null default now(),
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade,
  check (text_mode <> 'disabled' or file_mode <> 'disabled'),
  check (submission_starts_at is null or submission_ends_at is null or submission_starts_at < submission_ends_at),
  check (assessment_starts_at is null or assessment_ends_at is null or assessment_starts_at < assessment_ends_at),
  check (submission_pass_points is null or submission_pass_points <= submission_max_points),
  check (assessment_pass_points is null or assessment_pass_points <= assessment_max_points),
  check (not auto_switch_assessment or submission_ends_at is not null)
);
create index workshops_auto_switch on workshops (submission_ends_at) where auto_switch_assessment and phase = 'submission';

create table workshop_criteria (
  id                bigint generated always as identity primary key,
  workshop_id       bigint not null references workshops(content_item_id) on delete cascade,
  position          smallint not null,
  description       text not null,             -- sanitised HTML
  max_points        numeric(6,2) check (max_points between 1 and 100),   -- accumulative only
  weight            smallint not null default 1 check (weight between 0 and 16),
  unique (workshop_id, position) deferrable initially deferred
);

create table workshop_criterion_levels (      -- rubric only
  id            bigint generated always as identity primary key,
  criterion_id  bigint not null references workshop_criteria(id) on delete cascade,
  points        numeric(6,2) not null check (points >= 0),
  definition    text not null,
  unique (criterion_id, points)
);

create table workshop_submissions (
  id                          bigint generated always as identity primary key,
  workshop_id                 bigint not null references workshops(content_item_id) on delete cascade,
  kind                        text not null default 'student' check (kind in ('student','example')),
  author_id                   bigint not null references users(id) on delete restrict,
  title                       text not null check (char_length(title) between 1 and 255),
  body                        text,                       -- sanitised HTML
  submitted_after_deadline    boolean not null default false,
  submitted_during_assessment boolean not null default false,
  grade_percent               numeric(8,5) check (grade_percent between 0 and 100),
  grade_computed_at           timestamptz,
  grade_override_percent      numeric(8,5) check (grade_override_percent between 0 and 100),
  grade_override_by           bigint references users(id) on delete set null,
  grade_override_at           timestamptz,
  teacher_feedback            text,
  is_published                boolean not null default false,
  version                     integer not null default 1,   -- optimistic locking
  created_at                  timestamptz not null default now(),
  updated_at                  timestamptz not null default now(),
  deleted_at                  timestamptz,
  deleted_by                  bigint references users(id) on delete set null,
  check (kind = 'student' or (grade_override_percent is null and not is_published))
);
create unique index workshop_submissions_one_per_author
  on workshop_submissions (workshop_id, author_id) where kind = 'student' and deleted_at is null;
create index on workshop_submissions (workshop_id, kind) where deleted_at is null;

create table workshop_assessments (
  id                       bigint generated always as identity primary key,
  submission_id            bigint not null references workshop_submissions(id) on delete cascade,
  reviewer_id              bigint not null references users(id) on delete restrict,
  kind                     text not null default 'peer' check (kind in ('peer','self','example_reference','example_practice')),
  weight                   smallint not null default 1 check (weight between 0 and 16),
  grade_percent            numeric(8,5) check (grade_percent between 0 and 100),   -- NULL until saved
  saved_at                 timestamptz,
  grading_grade            numeric(8,5) check (grading_grade between 0 and 100),
  grading_override         numeric(8,5) check (grading_override between 0 and 100),
  grading_override_by      bigint references users(id) on delete set null,
  grading_override_at      timestamptz,
  feedback_to_author       text,
  feedback_to_reviewer     text,           -- teacher's comment on the review
  allocated_by             text not null default 'manual' check (allocated_by in ('manual','random','scheduled','self','system')),
  version                  integer not null default 1,
  created_at               timestamptz not null default now(),
  updated_at               timestamptz not null default now(),
  deleted_at               timestamptz,
  unique (submission_id, reviewer_id, kind)
);
create index on workshop_assessments (reviewer_id, submission_id) where deleted_at is null;

create table workshop_assessment_scores (
  assessment_id  bigint not null references workshop_assessments(id) on delete cascade,
  criterion_id   bigint not null references workshop_criteria(id) on delete restrict,
  points         numeric(6,2),               -- accumulative score, or chosen level points
  level_id       bigint references workshop_criterion_levels(id) on delete restrict,
  comment        text check (char_length(comment) <= 5000),
  primary key (assessment_id, criterion_id)
);

create table workshop_reviewer_results (
  workshop_id     bigint not null references workshops(content_item_id) on delete cascade,
  reviewer_id     bigint not null references users(id) on delete restrict,
  assessment_percent numeric(8,5) check (assessment_percent between 0 and 100),
  computed_at     timestamptz not null,
  primary key (workshop_id, reviewer_id)
);

create table workshop_allocation_runs (
  id              bigint generated always as identity primary key,
  workshop_id     bigint not null references workshops(content_item_id) on delete cascade,
  trigger         text not null check (trigger in ('manual_random','scheduled')),
  settings        jsonb not null,   -- {reviews, per, allow_no_submission, remove_current, add_self, exclude_same_group}; justified: small fixed DTO, read whole
  status          text not null check (status in ('pending','running','done','failed','void')),
  created_count   integer not null default 0,
  kept_count      integer not null default 0,
  removed_count   integer not null default 0,
  log             jsonb not null default '[]',   -- list of {level, message_key, params}
  ran_for_deadline timestamptz,                 -- submission_ends_at at run time (run once per deadline)
  started_by      bigint references users(id) on delete set null,
  created_at      timestamptz not null default now(),
  finished_at     timestamptz
);

create table workshop_scheduled_allocations (
  workshop_id     bigint primary key references workshops(content_item_id) on delete cascade,
  is_enabled      boolean not null default true,
  settings        jsonb not null,
  last_run_id     bigint references workshop_allocation_runs(id) on delete set null
);
```

Notes:
- Scores live in one table with a real FK to the criterion; Moodle's `workshop_grades.dimensionid` points to one of four tables chosen by `strategy` (research database/03).
- The `files` table (011) gets nullable FKs `workshop_submission_id` and `workshop_assessment_id` (feedback files), each ON DELETE CASCADE, and its owner CHECK updated.
- Models and Query Builders: `Workshop` (`WorkshopQuery::dueForAutoSwitch()`), `WorkshopSubmission` (`forAuthor`, `students`, `examples`), `WorkshopAssessment` (`saved`, `forReviewer`, `realOnly`). Actions: `CreateWorkshop`, `SwitchWorkshopPhase`, `SaveWorkshopSubmission`, `AllocateReviewer`, `RemoveAllocation`, `RunRandomAllocation`, `SaveWorkshopAssessment`, `CalculateWorkshopMarks`, `OverrideSubmissionGrade`, `OverrideGradingGrade`, `PublishWorkshopSubmission`. DTOs: `WorkshopSettingsData`, `CriterionData`, `RandomAllocationSettingsData`, `AssessmentScoresData`.

```mermaid
erDiagram
    content_items ||--|| workshops : "type workshop"
    workshops ||--o{ workshop_criteria : form
    workshop_criteria ||--o{ workshop_criterion_levels : "rubric levels"
    workshops ||--o{ workshop_submissions : has
    workshop_submissions ||--o{ workshop_assessments : "reviewed by"
    workshop_assessments ||--o{ workshop_assessment_scores : scores
    workshop_criteria ||--o{ workshop_assessment_scores : "answers"
    workshops ||--o{ workshop_reviewer_results : "assessment marks"
    workshops ||--o{ workshop_allocation_runs : runs
    workshops ||--o| workshop_scheduled_allocations : schedule
```

## Events, notifications and audit

| Domain event | Fired by | Notification (050) | Audit key (060) |
| --- | --- | --- | --- |
| `WorkshopPhaseSwitched` | SwitchWorkshopPhase, scheduler | students: in-app and push for submission, assessment and closed phases (`workshop.phase_changed`, normal); email digestible | `workshop.phase_switched` (from, to, automatic) |
| `WorkshopSubmissionSaved` | SaveWorkshopSubmission | student receipt in-app (`workshop.submission_receipt`, notify_actor) | `workshop.submission.saved` (file sha256 list, late flags) |
| `WorkshopReviewsAllocated` | RunRandomAllocation, AllocateReviewer | each reviewer once per run: in-app, push "You have 3 submissions to review by 20 Mar" (`workshop.reviews_allocated`) | `workshop.allocation.run` (counts) / `workshop.allocation.added` |
| `WorkshopAllocationRemoved` | RemoveAllocation | reviewer in-app | `workshop.allocation.removed` (scores if saved) |
| `WorkshopAllocationFailed` | scheduled run | teacher in-app and email (`workshop.allocation_result`) | `workshop.allocation.run` (status failed) |
| `WorkshopAssessmentSaved` | SaveWorkshopAssessment | none | `workshop.assessment.saved` (grade, first or update) |
| reminder | scheduler, 24 h before `assessment_ends_at` | reviewers with unsaved allocations: in-app, push (`workshop.assessment_due_soon`) | none |
| `WorkshopMarksCalculated` | CalculateWorkshopMarks | teacher in-app when queued run ends | `workshop.marks.calculated` (strictness, counts) |
| `WorkshopGradeOverridden` | OverrideSubmissionGrade / OverrideGradingGrade | none until close | `workshop.submission_grade_overridden` / `workshop.grading_grade_overridden` (old, new, reason) |
| `WorkshopMarksPushed` | close | grade notifications follow 040 release | `grade_events` rows (040) |

Moodle: 14 events in `classes/event/` (`phase_switched`, `phase_automatically_switched`, `submission_assessed`, `assessment_evaluated`, ...) but no `db/messages.php`: Moodle sends no notification at all for phase changes, allocations or results.

## Interface notes

- Main screen is a phase bar (5 steps) with a "What to do now" card per role: student ("Submit your work by 10 Mar, 23:59", "Review 3 submissions: 1 of 3 done"), teacher (phase checklist with counts: submissions 38/40, reviews 92/114).
- Classic: phase bar as a horizontal table under the title, with the Moodle-like checklist below. Modern: stepper at the top, cards for tasks, and the command palette entries "Switch phase" and "Allocate".
- Review screen on a phone: submission on top (collapsible), criteria as stacked cards with large tap targets for points or levels; rubric grid becomes a list under 640 px.
- Grading report: sticky first column (name), horizontal scroll; columns use logical properties so RTL mirrors correctly.
- All five locales (kmr-Arab, ckb, kmr, ar, en); Western digits for marks, counts and dates; percent shown with display decimals.
- The evaluation screen explains strictness with a one-line example per level, not a formula.

## Performance and Octane notes

- Grading report: 1 query for participants (paginated), 1 for submissions, 1 for assessments with reviewer ids, 1 for reviewer results, 1 for groups; no per-row queries.
- Mark calculation streams assessments ordered by submission (`cursor()`), computes in PHP per batch, and writes with one `update ... from (values ...)` per 500 rows; target under 5 s for 300 students x 5 reviews.
- Random allocation for 300 students and 5 reviews runs in memory (1,500 links) in under 2 s, then one bulk insert.
- All jobs run on the `default` queue, never the `exam` queue; per-workshop Redis lock `workshop:{id}:lock` (60 s).
- No static state; the allocator is a plain class built per job with an injectable random source (seeded in tests for deterministic Pest assertions).

## Edge cases

- Student unenrolled after allocation: their pending allocations are hidden from them; saved reviews stay and count; their submission stays reviewable. Re-enrolment restores everything.
- Reviewer with saved review is removed by the teacher: review soft-deleted, `results_stale = true`.
- Submission with 0 saved reviews at calculation: submission mark NULL; teacher sees "No reviews" and can override.
- All reviews of a submission have weight 0: submission mark NULL and grading grades NULL for those reviews (Moodle: `average_assessment()` returns null).
- Only one saved review: grading grade 100 (distance to itself is 0).
- Form type comments: all grading grades 100 (see section 6 notice).
- Teacher changes max points after marks are pushed: grade items update; percent values stay, so points rescale; audited.
- Submission dates cleared while auto switch is on: validation refuses (CHECK `auto_switch_assessment` needs `submission_ends_at`).
- Scheduled allocation set but teacher already switched to assessment manually: the run happens at the next scheduler tick if `submission_ends_at` passed and it has not run for that deadline; Moodle would fail with "resultfailedphase".
- Two teachers press "Calculate marks" at once: the second waits on the lock and returns the first result.
- Late submission arrives after random allocation: it has no reviewers; the teacher sees "1 submission without reviewers" and can allocate manually or re-run random allocation without "remove current".
- Example submissions never appear in random allocation or marks.

## Out of scope for v1

Whole feature (not planned). Inside this minimal spec, also out:
- Number-of-errors form (`numerrors`) and scale-based criteria.
- Group submissions in workshops.
- Portfolio export and plagiarism hooks (`assessable_uploaded`).
- Other evaluation methods (Moodle ships only "best" anyway).
- AI-assisted review moderation (would need a teacher-approve step; possible later product).

## Moodle import mapping

From .mbz (spec for full course import, later):

| Moodle | Kani |
| --- | --- |
| `workshop` | `content_items` (type workshop) + `workshops`; `phase` 10..50 to text; `strategy` to `form_type` (`numerrors` imported as accumulative with yes/no criteria max 1, flagged for teacher review); `grade`, `gradinggrade`; `submissiontypetext/file` 0/1/2 to disabled/available/required; dates from Unix time to timestamptz; `examplesmode` 0/1/2 to text |
| `workshopform_accumulative` | `workshop_criteria` (`grade` to `max_points`; negative grade = scale: converted to 0..n points, flagged) |
| `workshopform_rubric`, `_levels`, `_config` | `workshop_criteria`, `workshop_criterion_levels`, `rubric_layout` |
| `workshopform_comments` | `workshop_criteria` |
| `workshop_submissions` | `workshop_submissions`; `example` 1 to kind example; `late` bits to two booleans; `gradeover` to `grade_override_percent` |
| `workshop_assessments` | `workshop_assessments`; for examples weight 1 to `example_reference`, weight 0 to `example_practice`; self when reviewer = author |
| `workshop_grades` | `workshop_assessment_scores` (dimension resolved by strategy) |
| `workshop_aggregations` | `workshop_reviewer_results` |
| `workshopeval_best_settings.comparison` | `strictness` |
| `workshopallocation_scheduled` | `workshop_scheduled_allocations` (serialized settings parsed into the DTO) |

## Open questions

1. Is there any pilot department asking for graded peer review? (Decides whether this stays "not planned".)
2. Default blind review in both directions: acceptable, or should students see author names as in Moodle? (Guess: blind.)
3. Should the assessment mark be allowed to count in the course total by default, or should the second grade item default to "does not count towards total"? (Guess: counts, as Moodle.)
4. Is the "best assessment" method explainable enough for students and appeal committees, or should Kani offer a simpler "agreement with teacher's review" method? (Needs registrar input.)

## Changes needed in v1 specs

- **011**: add `workshop` to `content_items.type` CHECK; add `files.workshop_submission_id` and `files.workshop_assessment_id` with the owner CHECK updated.
- **040**: `grade_items.source_type` add `workshop`; add `grade_items.item_key text not null default 'main'` and replace the unique index on `activity_id` with UNIQUE (`activity_id`, `item_key`) so one activity can own two items (`submission`, `assessment`).
- **002**: add abilities `workshop.manage`, `workshop.allocate`, `workshop.grade`, `workshop.view_all`, `workshop.ignore_deadlines`, and participation abilities `workshop.submit`, `workshop.peer_assess`.
- **050**: add notification types `workshop.phase_changed`, `workshop.submission_receipt`, `workshop.reviews_allocated`, `workshop.assessment_due_soon`, `workshop.allocation_result`.
- **013**: completion conditions "assessed N peers" and "passing mark on a chosen grade item key".
- **012**: copy handler for workshops (settings, form, examples only).
- Naming: 020 and 040 call the parent table `activities`; 011 calls it `content_items`. This spec uses `content_items`; align in one place.
