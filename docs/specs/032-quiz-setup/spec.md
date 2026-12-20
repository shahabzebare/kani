# Quiz setup

Spec ID: 032 | Status: Draft | Version scope: v1 | Depends on: 030 (question bank and types), 004 (groups), 010, 040 (gradebook), 050 (notifications)

## 1. Summary

A teacher creates a quiz inside a course, sets its timing (open, close, time limit), grading (attempts, grading method, maximum grade, grade to pass), layout (sections, pages, slots with fixed or random questions, shuffling), navigation, review options and basic exam security (password, allowed networks). Per-student and per-group overrides give extra time, other dates or extra attempts. A setup wizard with three presets (Practice, Midterm, Final exam) fills sensible defaults so a lecturer does not face Moodle's 40-plus settings. This spec covers configuration only; running attempts is 033, grading and results are 034.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Creates, edits, deletes and previews quizzes; builds the layout; sets review options, password and networks; manages overrides |
| assistant | Views settings and overrides; previews; cannot change settings or overrides (Moodle: `mod/quiz:viewoverrides` is granted to non-editing teacher, `manageoverrides` is not) |
| student | Sees the quiz description, its effective dates, time limit, attempts allowed and any access requirement (password, network) |
| org_manager | Views quizzes and settings of courses in their org unit; no edits |
| site_admin | Everything a teacher can do in any course; sets site defaults (pre-create lead time, network allowance, default preset) |
| registrar | No access to quiz configuration |
| guest | No access |

## 3. User stories

### US-1 Create a quiz from a preset (P1)
As a teacher, I want to create a quiz by choosing Practice, Midterm or Final exam so that the right settings are filled in without reading every option.

Acceptance scenarios:
1. Given I am a teacher of course "CS101", When I add a quiz named "Midterm" with preset "Midterm", Then the quiz is saved with: time limit 60 minutes, attempts allowed 1, grading method "highest", navigation "free", shuffle choices on, questions per page 1, review preset "Exam" (section 5.6), pre-create attempts on, max grade 100, and it is hidden from students until I publish it.
2. Given I choose preset "Practice", When I save, Then time limit is empty (no limit), attempts allowed is unlimited, grading method "highest", review preset "Practice" (everything shown immediately after the attempt), pre-create off.
3. Given I chose a preset, When I open the "All settings" panel, Then every value is editable and the preset label changes to "Custom" once I change any field.

### US-2 Set the quiz window and time limit (P1)
As a teacher, I want to set when the quiz opens and closes and how long each attempt lasts so that the exam runs in the scheduled slot.

Acceptance scenarios:
1. Given the university time zone is Asia/Baghdad, When I set open "2027-01-10 09:00" and close "2027-01-10 11:00" and time limit 90 minutes, Then `opens_at` is stored as 2027-01-10 06:00 UTC and `closes_at` as 08:00 UTC and `time_limit_seconds` = 5400.
2. Given I enter close "2027-01-10 08:00" and open "2027-01-10 09:00", When I save, Then I see "The close time must be after the open time" and nothing is saved.
3. Given I enter a time limit of 0 minutes or more than 1440 minutes, When I save, Then I see "Time limit must be between 1 and 1440 minutes, or empty for no limit".
4. Given a time limit of 90 minutes and close 11:00, When the student page shows the quiz, Then it reads "Time limit: 1 hour 30 minutes. Closes: 10 Jan 2027, 11:00" in Western digits.

### US-3 Build the layout with sections, pages and slots (P1)
As a teacher, I want to arrange questions into named sections and pages so that the exam has a clear structure ("Part A: multiple choice").

Acceptance scenarios:
1. Given an empty quiz, When I add 3 fixed questions from the bank, Then 3 slots are created at positions 1, 2, 3, each with `max_mark` equal to the question version's default mark, all in the default first section with an empty heading.
2. Given 10 slots and "questions per page" = 5, When I click "Repaginate", Then slots 1 to 5 are on page 1 and slots 6 to 10 on page 2.
3. Given section "Part A" contains slots 1 to 4 and I add a section break before slot 5 with heading "Part B", Then slots 5 to 10 belong to "Part B" and each section starts on a new page.
4. Given a slot with `max_mark` 1, When I change it to 2.5, Then the quiz "total of marks" shows the new sum and the maximum grade stays 100 (marks are rescaled at grading time, see 6.3).
5. Given a section has exactly one slot and there is more than one section, When I try to delete that slot, Then I am asked to remove the section break first (Moodle: `structure::remove_slot` refuses to remove the last slot in a section).

### US-4 Add random questions from a category (P1)
As a teacher, I want to add 20 random questions from category "Chapter 3" so that each of 3,000 students gets a different set.

Acceptance scenarios:
1. Given category "Chapter 3" holds 45 questions with status ready and 5 with status draft, When I add 20 random questions from it with "include subcategories" off, Then 20 random slots are created, each with max mark 1, and the editor shows "20 random questions from Chapter 3 (45 available)".
2. Given category "Chapter 3" holds 12 ready questions and the quiz already draws 10 from it, When I try to add 5 more random slots from the same category, Then I see the warning "This quiz now draws 15 questions from Chapter 3, which has only 12 ready questions" and the quiz cannot be published or opened until fixed.
3. Given a random slot, When I preview the quiz twice, Then each preview may draw different questions, never a draft or hidden version, and never the same question twice in one attempt.

### US-5 Shuffle questions and choices (P1)
As a teacher, I want questions shuffled within a section and choices shuffled within questions so that neighbours in the exam hall see different orders.

Acceptance scenarios:
1. Given section "Part A" has shuffle on and 4 slots, and questions per page = 2, When two students start, Then each student's order of those 4 slots is an independent random permutation, laid out 2 per page, and the order is fixed for that attempt.
2. Given "shuffle choices" is on for the quiz and a multiple-choice question has its own "shuffle choices" on, Then choices are shuffled per attempt; if either switch is off they appear in authored order (Moodle: `shufflewithin_help`, quiz switch and question switch both required).
3. Given section "Part B" has shuffle off, Then its slots appear in authored order and on the authored pages.

### US-6 Choose navigation method (P2)
As a teacher, I want sequential navigation so that students cannot go back to earlier pages in a final exam.

Acceptance scenarios:
1. Given navigation is "sequential", When a student is on page 3, Then the navigation panel shows pages 1 and 2 as locked and only "Next" is offered; a direct request for page 2 is refused by the server (see 033).
2. Given navigation is "free", Then the student can jump to any page from the navigation panel.

### US-7 Set grading options (P1)
As a teacher, I want to set attempts allowed, grading method, maximum grade and grade to pass so that the quiz result reaches the gradebook correctly.

Acceptance scenarios:
1. Given attempts allowed = 3 and grading method "average", When a student scores 40, 60 and 80 (out of 100), Then the quiz result is 60 (computation in 034).
2. Given attempts allowed = 1, Then the grading method field is hidden unless an override grants more than 1 attempt (Moodle: `mod_form::get_max_attempts_for_any_override`).
3. Given max grade 20 and grade to pass 25, When I save, Then I see "Grade to pass cannot be higher than the maximum grade (20)".
4. Given max grade 0, Then the quiz is ungraded: no gradebook item is created and overall feedback bands are disabled (Moodle: `quiz_grade_item_update` with `grade = 0` sets type none).

### US-8 Configure review options (P1)
As a teacher, I want to control what students see after an attempt and when so that exam answers do not leak while other students are still sitting it.

Acceptance scenarios:
1. Given review preset "Exam", When a student submits at 10:20 and the quiz closes at 11:00, Then at 10:21 the student sees only "Submitted at 10:20, receipt Q-48213-7F3A" and no marks, answers or feedback.
2. Given the same quiz after 11:00 and the grade item is released in the gradebook, Then the student sees their marks per question and total, but not the right answers (preset "Exam" shows right answers never).
3. Given I tick "Right answer" in the "After the quiz is closed" column and the quiz has no close time, Then the checkbox is disabled with the hint "Set a close time to use this column" (Moodle: `mod_form` disables `*closed` fields when `timeclose` is not enabled).
4. Given I untick "Max marks" in a column, Then "Marks" in that column is disabled and saved as hidden (Moodle: `disabledIf('marks', 'maxmarks')`).

### US-9 Give one student extra time (P1)
As a teacher, I want to give a student with a documented disability 30 extra minutes so that the exam is fair.

Acceptance scenarios:
1. Given quiz time limit 60 minutes, When I add a user override for student "Aram" with time limit 90 minutes and reason "Medical letter 2027/14", Then Aram's effective time limit is 90 minutes, other students keep 60, and Aram is notified in-app and by email "Your time limit for Midterm is now 1 hour 30 minutes".
2. Given Aram already has an attempt in progress started at 09:00 with deadline 10:00, When I save the override at 09:30, Then his deadline becomes 10:30 immediately (in PostgreSQL and Redis) and his timer updates within 30 seconds (Moodle: `override_manager::save_override` calls `quiz_update_open_attempts`).
3. Given I enter override values identical to the quiz settings (time limit 60), When I save, Then those fields are stored as empty (inherit) and if nothing remains I see "Change at least one setting" (Moodle: `clear_unused_values`, `nooverridedata`).
4. Given Aram already has a user override, When I try to add a second one, Then I am sent to edit the existing one (Moodle: `overridemultiplerecordsexist`).

### US-10 Give a group different dates (P1)
As a teacher, I want group "Section B" to sit the quiz from 13:00 to 15:00 so that two lab sessions can share one quiz.

Acceptance scenarios:
1. Given a group override for "Section B" with open 13:00 and close 15:00, When student "Shilan" (only in Section B) views the quiz, Then she sees open 13:00 and close 15:00.
2. Given student "Dilan" is in both "Section B" (close 15:00) and "Section C" (close 16:00, time limit 120), Then Dilan's effective close is 16:00 and effective time limit 120 (most lenient group value per field).
3. Given Dilan also has a user override with time limit 75 and nothing else, Then Dilan's time limit is 75 (user override wins for that field) and close stays 16:00 (no user value, so the group rule applies).
4. Given a group with an override is deleted, Then its override is deleted and affected open attempts get their deadlines recomputed (Moodle: `delete_orphaned_group_overrides_in_course`).

### US-11 Protect the quiz with a password and networks (P1)
As a teacher, I want a password read aloud in the exam hall and a list of allowed lab networks so that only students in the hall can start.

Acceptance scenarios:
1. Given password "Zakho-417" is set, When a student starts, Then they must enter "Zakho-417" exactly (case sensitive); a wrong value shows "Wrong password" and after 5 wrong tries in 1 minute the start button is disabled for 60 seconds.
2. Given I open the settings later, Then I can see the password in clear text after clicking "Show" (it is stored encrypted, not hashed, because proctors must read it out).
3. Given allowed networks "10.20.0.0/16, 192.168.5.40", When a student whose real client IP is 10.20.3.7 starts, Then access is allowed; from 85.10.1.2 they see "This quiz can only be taken from the exam labs".
4. Given I enter "10.20.300.0/16", When I save, Then I see "10.20.300.0/16 is not a valid IP address or network".
5. Given a group override sets a different password for "Section B", Then a student in Section B may use either the group password or, if they belong to several overriding groups, any of those groups' passwords (Moodle: `quiz_update_effective_access` `extrapasswords`).

### US-12 Preview the quiz (P1)
As a teacher or assistant, I want to preview the quiz as a student would so that I can check questions and timing.

Acceptance scenarios:
1. Given I click "Preview", Then a preview attempt starts with the same layout rules, ignores open/close times, password and networks, is marked "Preview" on every page, and is never counted in results or the gradebook.
2. Given I start a new preview, Then my previous preview attempts for this quiz are deleted (Moodle: `quiz_delete_previews`).

### US-13 Lock rules once the exam has started (P1)
As a teacher, I want the system to stop me making changes that would break attempts in progress so that no student loses answers.

Acceptance scenarios:
1. Given at least one non-preview attempt is in progress or finished, When I open the layout editor, Then adding, removing, moving slots, changing sections, page breaks and shuffle are disabled with the notice "Questions cannot be changed after students have started. 214 attempts exist." (Moodle: `structure::can_be_edited` = `!quiz_has_attempts`).
2. Given the same quiz, Then I can still change slot max marks, the maximum grade, review options, close time, time limit, password and overrides; changing a max mark asks "Regrade 214 attempts now?" (see 034).
3. Given attempts are only pre-created (state not_started) and none has started, When I change the layout, Then the system warns "214 prepared attempts will be rebuilt" and rebuilds them on save (Kani differs, see FR-046).

### US-14 Set site defaults (P2)
As a site_admin, I want to set default values for new quizzes and the pre-create lead time so that all departments start from the university's rules.

Acceptance scenarios:
1. Given I set "Pre-create lead time" to 20 minutes, When a quiz with pre-create on opens at 09:00, Then attempts are prepared from 08:40.
2. Given I set the default preset to "Midterm", Then the add-quiz screen preselects "Midterm".

## 4. Functional requirements

### Creation and presets
- FR-001: The system MUST let a teacher create a quiz as an activity in a course section with a name (1 to 255 characters, per-locale JSONB like other activity titles) and an optional rich-text description.
- FR-002: The add-quiz screen MUST offer the presets Practice, Midterm and Final exam with the values in section 5.5; choosing a preset MUST only prefill fields, never lock them.
- FR-003: A new quiz MUST be hidden from students until the teacher publishes it; publishing MUST run the readiness check (FR-040).
- FR-004: The system MUST store the preset name used (`practice`, `midterm`, `final`, `custom`) for analytics; any edit after creation MUST set it to `custom`.
  - Moodle: no presets; `mod_form.php` shows all sections; defaults come from `settings.php` (`quiz/*`). Kani differs: community demand item 12 ("quiz setup is hard", `community-demand.md`).

### Timing
- FR-010: The system MUST store `opens_at` and `closes_at` as timestamptz, both optional; when both are set `closes_at` MUST be later than `opens_at`.
  - Moodle: `mod_form::validation` `closebeforeopen` (Moodle allows equal; Kani requires strictly later).
- FR-011: The system MUST store `time_limit_seconds` as an optional integer between 60 and 86,400; empty means no limit.
  - Moodle: `timelimit` duration, 0 = none, no upper bound. Kani differs: bound to catch unit mistakes (minutes typed as hours).
- FR-012: The quiz MUST have a "when time expires" setting with the single v1 value `auto_submit`; the column MUST exist so that `grace_period` can be added later without a migration of meaning.
  - Moodle: `overduehandling` = `autosubmit` (default), `graceperiod`, `autoabandon` (`quiz_get_overdue_handling_options`). Kani differs: `autoabandon` ("not counted unless submitted") is never offered because it is the main cause of "my exam disappeared"; grace period is later.
- FR-013: Date and time inputs MUST be shown and entered in the university time zone (site setting, default `Asia/Baghdad`) and converted to UTC on save; the UI MUST show the time zone abbreviation next to every date.
- FR-014: The quiz page MUST show the student their effective open time, close time, time limit and attempts allowed after overrides (section 5.1).

### Grading options
- FR-020: `attempts_allowed` MUST be an integer from 1 to 10, or NULL for unlimited.
  - Moodle: `QUIZ_MAX_ATTEMPT_OPTION` = 10, 0 = unlimited.
- FR-021: `grade_method` MUST be one of `highest`, `average`, `first`, `last`; default `highest`.
  - Moodle: `QUIZ_GRADEHIGHEST` 1, `QUIZ_GRADEAVERAGE` 2, `QUIZ_ATTEMPTFIRST` 3, `QUIZ_ATTEMPTLAST` 4 (`lib.php`).
- FR-022: `max_grade` MUST be a numeric(8,3) from 0 to 1000; 0 means ungraded (no gradebook item).
- FR-023: `pass_grade` MUST be optional and, when set, 0 < `pass_grade` <= `max_grade`.
- FR-024: `decimal_places` (0 to 5, default 2) and `question_decimal_places` (NULL = same as overall, or 0 to 7) MUST control display only; stored marks keep full precision.
  - Moodle: `QUIZ_MAX_DECIMAL_OPTION` 5, `QUIZ_MAX_Q_DECIMAL_OPTION` 7, `questiondecimalpoints = -1` "same as overall".
- FR-025: The system MUST refuse to open a graded quiz whose total of slot marks is 0 (Moodle: `quiz_create_attempt` throws `cannotstartgradesmismatch` when `sumgrades` ~ 0 and `grade` > 0).

### Layout
- FR-030: A quiz MUST have at least one section; the first section always starts at slot position 1. Each section has an optional heading (per-locale text, max 255) and a `shuffle_questions` flag (default off).
- FR-031: A slot MUST reference exactly one of: a fixed question (with optional pinned version), or a random draw from a question category (with `include_subcategories`). A database CHECK MUST enforce this.
  - Moodle: polymorphic `question_references` / `question_set_references` (`filtercondition` JSON text). Kani differs: real FKs.
- FR-032: "Add N random questions" MUST create N random slots, each worth 1 mark by default, sharing the same category and subcategory flag.
  - Moodle: `structure::add_random_questions` creates `$number` slots with `maxmark` 1. Kani refines the research proposal (`random_count` on one slot): one slot per drawn question keeps per-slot marks, regrade and Moodle import one-to-one.
- FR-033: Each slot MUST have `max_mark` numeric(8,3) >= 0 (0 allowed: "drop this question") and a `page` number >= 1.
- FR-034: The teacher MUST be able to move a slot, insert or remove a page break, insert or remove a section break, and repaginate with "N questions per page" (0 = all on one page, 1 to 50).
  - Moodle: `quiz_questions_per_page_options` (`QUIZ_MAX_QPP_OPTION` = 50), `repaginate.php`.
- FR-035: Every section MUST start on a new page; pages are numbered globally across sections.
  - Moodle: `quiz_start_new_attempt` appends a page break (`0`) after each section in the layout.
- FR-036: Adding a fixed question whose latest version is `draft` MUST be refused with "Approve the question before adding it to a quiz"; random draws MUST only consider `ready` versions.
  - Moodle: `quiz_start_new_attempt` throws `questiondraftonly`; `random_question_loader` filters `status = ready`.
- FR-037: A fixed slot MUST default to "always use the latest ready version"; the teacher MAY pin a specific version.
  - Moodle: `question_references.version` NULL = latest.
- FR-038: The quiz MUST store `shuffle_choices` (default on); a question's own shuffle flag MUST also be on for its choices to shuffle.
- FR-039: The editor MUST show, per random category used, "draws N, ready M" and MUST flag shortage when N > M, counting fixed slots that use questions from that category as already used.

### Readiness, locking and pre-create setting
- FR-040: Publishing or opening the quiz MUST be blocked, with a list of problems, if: there are no slots; any random category has fewer ready questions than draws (FR-039); any fixed slot points to a question with no ready version; the quiz is graded and the sum of marks is 0; or close is before open.
  - Moodle: fails only at attempt start (`notenoughrandomquestions`, `cannotstartnoquestions`). Kani differs: fail at setup time, not in front of 3,000 students.
- FR-041: The quiz MUST store `precreate_attempts` (boolean). When on and `opens_at` is set, attempts are prepared `precreate_lead_minutes` (site setting, default 15, allowed 5 to 720) before `opens_at` (behaviour in 033).
  - Moodle: `quiz/precreateperiod` 1 to 24 hours (default off), per-quiz `precreateattempts`, hourly task `precreate_attempts`. Kani differs: minutes, so the lock window is short.
- FR-042: Once any non-preview attempt is `in_progress` or later, the system MUST refuse changes to slots, sections, page breaks, shuffle flags, random filters and pinned versions.
  - Moodle: `structure::check_can_be_edited` throws `cannoteditafterattempts`.
- FR-043: After attempts exist, the system MUST still allow changes to: slot `max_mark`, `max_grade`, `pass_grade`, review options, `closes_at`, `time_limit_seconds`, `attempts_allowed`, `grade_method`, password, networks, overrides, name and description. Changes that affect marks MUST offer a regrade (034); changes that affect deadlines MUST recompute deadlines of open attempts (033 FR on deadline recompute).
  - Moodle: `edit_rest.php` `update_slot_maxmark` then `recompute_quiz_sumgrades`, `recompute_all_attempt_sumgrades`, `recompute_all_final_grades`; `grade_calculator::update_quiz_maximum_grade` rescales `quiz_grades`.
- FR-044: Changing `opens_at` to a time earlier than now while attempts are pre-created MUST NOT delete them.
- FR-045: Changing `grade_method` or `attempts_allowed` after attempts exist MUST recompute every student's quiz result (034).
- FR-046: When only `not_started` attempts exist, a layout change MUST delete and rebuild them in a queued job before the quiz opens, and MUST warn the teacher with the count.
  - Kani differs: Moodle locks the layout as soon as pre-created attempts exist (`quiz_has_attempts` counts all non-preview attempts) and only swaps question versions at start (`update_questions_to_new_version_if_changed`).

### Navigation
- FR-050: `navigation` MUST be `free` (default) or `sequential`. In sequential mode the server MUST refuse access to any page other than the current page, the next page and the summary.
  - Moodle: `QUIZ_NAVMETHOD_SEQ`, `quiz_attempt::check_page_access`.

### Review options
- FR-060: The system MUST store review options as a matrix of 7 items x 4 phases (section 5.6): items `attempt`, `correctness`, `marks` (`hidden`, `max_only`, `mark_and_max`), `specific_feedback`, `general_feedback`, `right_answer`, `overall_feedback`; phases `during`, `immediately_after`, `later_while_open`, `after_close`.
- FR-061: In phase `during`, `attempt` MUST be always on and `overall_feedback` always off; with deferred feedback (the only v1 behaviour) the other `during` items MUST be off and disabled.
  - Moodle: `mod_form` `disabledIf('attemptduring', ..., 'neq', 'wontmatch')`; `get_behaviour_unused_display_options`.
- FR-062: In other phases, `correctness`, `specific_feedback`, `general_feedback` and `right_answer` MUST be off and disabled when `attempt` is off.
- FR-063: The `after_close` column MUST be disabled when the quiz has no close time.
- FR-064: The UI MUST offer presets that fill the matrix: Exam, Practice, Marks only after close, Show nothing (section 5.6); manual edits switch the preset label to Custom.
- FR-065: Student visibility of marks MUST additionally require that the quiz's gradebook item is released (gradebook spec `release_state`), so review options can only narrow what a released grade shows, never reveal an unreleased grade.
  - Moodle: `quiz_grade_item_update` derives gradebook `hidden` from `reviewmarks` in `LATER_WHILE_OPEN` and `AFTER_CLOSE`. Kani differs: one explicit release switch, tied to the gradebook.
- FR-066: Staff with the "view results" permission MUST always see everything when reviewing a student attempt, except in their own preview where they see what students see.
  - Moodle: `quiz_get_review_options` shows all to users with `mod/quiz:viewreports` and `moodle/grade:viewhidden`.

### Overrides
- FR-070: A teacher MUST be able to create one override per (quiz, student) and one per (quiz, group). Overridable fields: `opens_at`, `closes_at`, `time_limit_seconds`, `attempts_allowed`, `password`. Each override MUST store an optional `reason` (max 1000 characters).
  - Moodle: `override_manager::OVERRIDEABLE_QUIZ_SETTINGS` (also `duedate`, not in Kani v1).
- FR-071: Saving an override MUST clear (set NULL) every field equal to the quiz value and MUST refuse an override with no non-NULL field and no reason change.
- FR-072: Validation MUST apply: `closes_at` > `opens_at` when both set; `time_limit_seconds` in 60..86,400 or the explicit value "no limit"; `attempts_allowed` in 1..10 or the explicit value "unlimited"; user must be enrolled as student in the course; group must belong to the course.
- FR-073: Effective settings MUST be resolved per field as in section 5.1 (user value wins; else most lenient group value; else quiz value).
- FR-074: Saving, changing or deleting an override MUST, in the same Action, recompute `deadline_at` for that student's (or that group's members') open attempts and update the Redis attempt metadata (033).
- FR-075: Adding a student to, or removing them from, a group MUST invalidate their cached effective settings and recompute deadlines of their open attempts.
  - Moodle: hooks `after_group_membership_added/removed` purge `quiz_overrides_cache_manager`.
- FR-076: Deleting a group MUST delete its overrides and recompute deadlines.
- FR-077: The override list MUST show, per row: student or group, each changed value next to the quiz value, reason, who changed it and when; assistants see the list read-only. When group mode is "separate groups" and the viewer cannot see all groups, only overrides for their groups MUST be listed.
  - Moodle: `quiz_override_summary`, `can_view_override`.
- FR-078: The student MUST be notified (in-app and email) when an override that affects them is created, changed or deleted, with the new effective values.

### Access rules (v1)
- FR-080: Access checks MUST be implemented as rule classes behind one interface (`QuizAccessRule` with `preventStart`, `preventAccess`, `preflightFields`, `validatePreflight`, `endTime`), so that Safe Exam Browser can be added later as a new rule without changing the attempt engine.
  - Moodle: `access_rule_base`, `access_manager::get_end_time` takes the minimum `end_time` of all rules.
- FR-081: v1 rules: open/close window, time limit, attempts allowed, password, allowed networks.
- FR-082: The password MUST be stored with Laravel's encrypted cast (AES-256, app key per university), compared with a constant-time comparison, max 64 characters, and shown to teachers on demand.
  - Moodle: `quiz.password` plain text; `quizaccess_password::validate_preflight_check` uses `strcmp`. Kani differs: encrypted at rest; not hashed because proctors must read it out.
- FR-083: Password entry MUST be rate-limited to 5 failures per student per quiz per minute; each failure MUST be audited (aggregated per minute).
- FR-084: A correct password MUST be remembered for the current attempt only (stored on the attempt session token, see 033) and MUST be asked again when a new attempt starts or when the attempt is resumed on a new device.
  - Moodle: `$SESSION->passwordcheckedquizzes[quizid]`, cleared in `current_attempt_finished`.
- FR-085: Allowed networks MUST be stored as `cidr[]`; input accepts IPv4 or IPv6 addresses (stored as /32 or /128) and CIDR blocks, comma or newline separated, max 50 entries.
  - Moodle: `subnet` free text, `address_in_subnet` accepts partial prefixes ("192.168.") and ranges ("1.2.3.10-20").
- FR-086: The client IP MUST be the real address resolved through the configured trusted proxies (Laravel `TrustProxies`), never a raw `X-Forwarded-For` header.
- FR-087: The network rule MUST apply to starting an attempt and to every attempt request (page load, autosave, submit). An autosave from a disallowed network MUST be rejected with code `network_not_allowed` and audited, and the student told "You have left the exam network".
  - Moodle: `quizaccess_ipaddress::prevent_access` is checked on every attempt page.
- FR-088: Teachers and assistants previewing MUST bypass password and network rules, with a visible notice.
  - Moodle: `subnetnotice` "As teacher you are allowed to preview anyway".
- FR-089: Safe Exam Browser MUST NOT be built in v1; the quiz table MUST NOT carry SEB columns.

### Preview
- FR-090: Teachers and assistants MUST be able to preview; preview attempts MUST be flagged `is_preview`, ignore open/close, password and network rules, keep the time limit, and be excluded from results, statistics, the gradebook and the readiness lock (FR-042).
- FR-091: Starting a new preview MUST delete the user's earlier previews of that quiz; changing the layout MUST delete all previews.

### Deletion and copying
- FR-095: Deleting a quiz with non-preview attempts MUST require typing the quiz name and MUST soft-delete the activity (restorable for 30 days); attempts and results are kept until the hard delete.
- FR-096: Course copy (course copy spec) MUST copy quiz settings, sections, slots, review options and overall feedback bands, but MUST NOT copy overrides, passwords, networks, attempts or results; dates shift by the copy's date offset.

## 5. Business rules and calculations

### 5.1 Effective settings for one student (resolver)
Implemented once in `ResolveEffectiveQuizSettings` (Action) and cached per (quiz, user) in Redis for 10 minutes, invalidated on any override, group membership or quiz change.

For each field F in {opens_at, closes_at, time_limit_seconds, attempts_allowed}:
1. If the student's user override has F set, use it.
2. Else collect F from every group override for groups the student belongs to in this course:
   - `opens_at`: earliest.
   - `closes_at`, `time_limit_seconds`, `attempts_allowed`: if any group says "none/unlimited" (stored as the explicit `no_close`, `no_time_limit` or `unlimited_attempts` flag, section 7), that wins; else the largest.
3. Else use the quiz value.

Passwords: the user override password if set; else the set of all group override passwords (any one accepted); else the quiz password.

Moodle: `quiz_update_effective_access()` in `lib.php` and `override_manager::get_effective_times()`; the "0 wins" rule is `resolve_latest_group_override_date`.

### 5.2 Validation summary
| Field | Rule | Error text (English source string) |
| --- | --- | --- |
| name | 1..255 characters per locale, at least one locale | "Enter a name" |
| opens_at / closes_at | closes_at > opens_at | "The close time must be after the open time" |
| time_limit_seconds | NULL or 60..86400 | "Time limit must be between 1 and 1440 minutes, or empty for no limit" |
| attempts_allowed | NULL or 1..10 | "Attempts must be between 1 and 10, or unlimited" |
| max_grade | 0..1000, 3 decimals | "Maximum grade must be between 0 and 1000" |
| pass_grade | NULL or 0 < x <= max_grade | "Grade to pass cannot be higher than the maximum grade ({max})" |
| questions per page | 0..50 | n/a (select) |
| slot max_mark | 0..1000, 3 decimals | "Mark must be between 0 and 1000" |
| password | 0..64 characters, no leading/trailing spaces (trimmed) | "Password must be 64 characters or fewer" |
| allowed_networks | each entry valid inet/cidr, max 50 | "{value} is not a valid IP address or network" |
| override | at least one field differs from quiz | "Change at least one setting" |

### 5.3 Marks and grade scale
- Sum of marks S = sum of `max_mark` over all slots (random slots count once each).
- Quiz grade for an attempt = attempt raw marks x `max_grade` / S (if S >= 0.000005, else 0). Rounding only for display.
- Moodle: `quiz_rescale_grade()`, `grade_calculator::ALMOST_ZERO = 0.000005`.

### 5.4 Layout algorithm (fixed at attempt creation, implemented in 033)
For each section in order:
- If `shuffle_questions`: take the section's slots, shuffle with a CSPRNG (`random_int` Fisher-Yates), then place `questions_per_page` per page (all on one page if 0).
- Else: keep authored order and authored page numbers.
- End every section with a page break.
Moodle: `quiz_start_new_attempt()` layout block in `locallib.php`.

### 5.5 Preset values
| Setting | Practice | Midterm | Final exam |
| --- | --- | --- | --- |
| time limit | none | 60 min | 120 min |
| attempts allowed | unlimited | 1 | 1 |
| grade method | highest | highest | highest |
| navigation | free | free | free (teacher may switch to sequential) |
| questions per page | 1 | 1 | 1 |
| shuffle choices | on | on | on |
| shuffle sections | off | on | on |
| review preset | Practice | Exam | Exam |
| pre-create attempts | off | on | on |
| password | none | none | prompt "Set a hall password?" |
| max grade | 10 | 100 | 100 |

Guess: values to confirm with the pilot department.

### 5.6 Review option presets (phase x item)
Legend: A attempt, C correctness, M marks (H hidden, X max only, B mark and max), SF specific feedback, GF general feedback, R right answer, OF overall feedback.

| Preset | during | immediately_after (first 2 minutes) | later_while_open | after_close |
| --- | --- | --- | --- | --- |
| Exam | A, M=X | none, M=H | none, M=H | A, C, M=B, SF, GF, OF |
| Practice | A, M=X | all on, M=B | all on, M=B | all on, M=B |
| Marks only after close | A, M=X | none, M=H | none, M=H | M=B, OF |
| Show nothing | A, M=X | none, M=H | none, M=H | none, M=H |

"Immediately after" lasts 2 minutes after submission. Moodle: `quiz_attempt::IMMEDIATELY_AFTER_PERIOD = 2 * MINSECS`; phase chosen by `quiz_attempt_state()`; bits `DURING 0x10000`, `IMMEDIATELY_AFTER 0x01000`, `LATER_WHILE_OPEN 0x00100`, `AFTER_CLOSE 0x00010` in `display_options.php`.

Phase rule for an attempt (evaluated with the student's effective close time):
```
if attempt.state in (not_started, in_progress, overdue): phase = during
elif effective_closes_at is not null and now >= effective_closes_at: phase = after_close
elif now < attempt.submitted_at + 120 s: phase = immediately_after
else: phase = later_while_open
```
Kani differs: Moodle uses the quiz close time (`$quiz->timeclose`) after overrides are applied to the quiz object; Kani makes the per-student close explicit so a student with a later override does not see answers early, and others do not see answers only after the last override closes (open question Q4).

### 5.7 Time zone
- All instants stored in UTC (`timestamptz`); displayed in the university time zone (Asia/Baghdad, UTC+3, no daylight saving at present) unless the user has a personal time zone.
- All server rules compare against the database or Redis server clock; client clocks are never trusted.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit, delete quiz; edit layout | teacher; site_admin | course |
| View settings and layout | teacher, assistant; org_manager; site_admin | course; org unit |
| Preview | teacher, assistant; site_admin | course |
| View password | teacher; site_admin | course |
| Create, edit, delete overrides | teacher; site_admin | course |
| View overrides | teacher, assistant (own groups only when group mode is separate and `assistants_see_all_groups` is off); site_admin | course |
| See quiz info page (effective dates, limits) | student (enrolled, active) | own |
| Set site quiz defaults, pre-create lead time, network allowance | site_admin | site |

Moodle: `mod/quiz:addinstance`, `manage`, `preview`, `manageoverrides`, `viewoverrides` in `public/mod/quiz/db/access.php`.

## 7. Data model

All tables in the university's own database. Times are `timestamptz`. Enums are `text` with CHECK constraints mirrored by PHP backed enums.

### quizzes
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| activity_id | bigint NOT NULL UNIQUE FK content_items(id) ON DELETE CASCADE | course, section, title, visibility live on `activities` |
| description | text NULL | sanitised HTML |
| preset | text NOT NULL DEFAULT 'custom' CHECK in ('practice','midterm','final','custom') | |
| opens_at | timestamptz NULL | |
| closes_at | timestamptz NULL | CHECK (closes_at IS NULL OR opens_at IS NULL OR closes_at > opens_at) |
| time_limit_seconds | integer NULL CHECK (time_limit_seconds BETWEEN 60 AND 86400) | |
| overdue_handling | text NOT NULL DEFAULT 'auto_submit' CHECK in ('auto_submit') | widen to 'grace_period' later |
| attempts_allowed | smallint NULL CHECK (attempts_allowed BETWEEN 1 AND 10) | NULL = unlimited |
| grade_method | text NOT NULL DEFAULT 'highest' CHECK in ('highest','average','first','last') | |
| max_grade | numeric(8,3) NOT NULL DEFAULT 100 CHECK (max_grade BETWEEN 0 AND 1000) | |
| pass_grade | numeric(8,3) NULL CHECK (pass_grade IS NULL OR (pass_grade > 0 AND pass_grade <= max_grade)) | |
| sum_marks | numeric(10,3) NOT NULL DEFAULT 0 | cache of SUM(quiz_slots.max_mark), updated by the Action that changes slots |
| decimal_places | smallint NOT NULL DEFAULT 2 CHECK (0..5) | |
| question_decimal_places | smallint NULL CHECK (0..7) | NULL = same as overall |
| questions_per_page | smallint NOT NULL DEFAULT 1 CHECK (0..50) | used by repaginate and shuffled sections |
| navigation | text NOT NULL DEFAULT 'free' CHECK in ('free','sequential') | |
| shuffle_choices | boolean NOT NULL DEFAULT true | |
| password | text NULL | Laravel `encrypted` cast; ciphertext |
| allowed_networks | cidr[] NOT NULL DEFAULT '{}' | CHECK (cardinality(allowed_networks) <= 50) |
| precreate_attempts | boolean NOT NULL DEFAULT false | |
| precreated_at | timestamptz NULL | set by the pre-create job when it finishes (033); reset to NULL when not-started attempts are rebuilt |
| network_allowance_seconds | smallint NOT NULL DEFAULT 10 CHECK (0..60) | see 033 |
| review_preset | text NOT NULL DEFAULT 'exam' CHECK in ('exam','practice','marks_after_close','nothing','custom') | |
| structure_locked_at | timestamptz NULL | set when the first non-preview attempt starts |
| layout_version | integer NOT NULL DEFAULT 1 | incremented on any layout change; pre-created attempts store it (033) |
| created_by | bigint NOT NULL FK users(id) ON DELETE RESTRICT | |
| created_at, updated_at | timestamptz NOT NULL | |

Indexes: `(opens_at) WHERE precreate_attempts AND opens_at IS NOT NULL` (pre-create scheduler); `(closes_at)` (dashboard deadlines).

### quiz_sections
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | |
| position | smallint NOT NULL | UNIQUE (quiz_id, position) DEFERRABLE INITIALLY DEFERRED |
| heading | jsonb NULL | per-locale text: {"en": "Part A", "ckb": "..."}; justified: same pattern as other translatable titles |
| shuffle_questions | boolean NOT NULL DEFAULT false | |

Kani differs: membership by `quiz_slots.section_id`, not Moodle's `quiz_sections.firstslot`.

### quiz_slots
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | |
| section_id | bigint NOT NULL FK quiz_sections(id) ON DELETE RESTRICT | a section with slots cannot be dropped directly |
| position | smallint NOT NULL | UNIQUE (quiz_id, position) DEFERRABLE INITIALLY DEFERRED |
| page | smallint NOT NULL CHECK (page >= 1) | |
| max_mark | numeric(8,3) NOT NULL CHECK (max_mark BETWEEN 0 AND 1000) | |
| question_id | bigint NULL FK questions(id) ON DELETE RESTRICT | fixed question |
| question_version_id | bigint NULL FK question_versions(id) ON DELETE RESTRICT | pinned version; NULL = latest ready |
| random_category_id | bigint NULL FK question_categories(id) ON DELETE RESTRICT | |
| random_include_subcategories | boolean NOT NULL DEFAULT false | |

CHECKs: `(question_id IS NOT NULL) <> (random_category_id IS NOT NULL)`; `question_version_id IS NULL OR question_id IS NOT NULL`. An Action also checks the pinned version belongs to `question_id`.
Indexes: `(question_id)`, `(random_category_id)` (bank "usage" view and shortage checks).

### quiz_review_options
| Column | Type | Notes |
| --- | --- | --- |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | |
| phase | text NOT NULL CHECK in ('during','immediately_after','later_while_open','after_close') | PK (quiz_id, phase) |
| show_attempt | boolean NOT NULL | |
| show_correctness | boolean NOT NULL | |
| show_marks | text NOT NULL CHECK in ('hidden','max_only','mark_and_max') | |
| show_specific_feedback | boolean NOT NULL | |
| show_general_feedback | boolean NOT NULL | |
| show_right_answer | boolean NOT NULL | |
| show_overall_feedback | boolean NOT NULL | |

CHECK: `phase <> 'during' OR (show_attempt AND NOT show_overall_feedback)`. Four rows per quiz, created with the quiz. Replaces Moodle's 8 bitmask columns `quiz.review*`.

### quiz_overrides
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | |
| user_id | bigint NULL FK users(id) ON DELETE CASCADE | |
| group_id | bigint NULL FK course_groups(id) ON DELETE CASCADE | |
| opens_at | timestamptz NULL | |
| closes_at | timestamptz NULL | |
| no_close | boolean NOT NULL DEFAULT false | explicit "no close time" (Moodle stores 0) |
| time_limit_seconds | integer NULL CHECK (BETWEEN 60 AND 86400) | |
| no_time_limit | boolean NOT NULL DEFAULT false | explicit "no limit" |
| attempts_allowed | smallint NULL CHECK (BETWEEN 1 AND 10) | |
| unlimited_attempts | boolean NOT NULL DEFAULT false | |
| password | text NULL | encrypted cast |
| reason | text NULL CHECK (char_length(reason) <= 1000) | |
| created_by, updated_by | bigint NOT NULL FK users(id) ON DELETE RESTRICT | |
| created_at, updated_at | timestamptz NOT NULL | |

CHECKs: `(user_id IS NULL) <> (group_id IS NULL)`; `NOT (no_close AND closes_at IS NOT NULL)`; `NOT (no_time_limit AND time_limit_seconds IS NOT NULL)`; `NOT (unlimited_attempts AND attempts_allowed IS NOT NULL)`; `closes_at IS NULL OR opens_at IS NULL OR closes_at > opens_at`.
Unique: `(quiz_id, user_id) WHERE user_id IS NOT NULL`; `(quiz_id, group_id) WHERE group_id IS NOT NULL`.
Kani differs: Moodle overloads 0 as "none" in `timeclose`/`timelimit`/`attempts`; Kani uses explicit booleans so NULL always means "inherit".

### quiz_feedback_bands
Defined in 034 (overall feedback).

### Site settings (settings table, see admin spec)
`quiz.precreate_lead_minutes` (default 15), `quiz.default_preset` (default `midterm`), `quiz.network_allowance_seconds_default` (10), `quiz.autosave_interval_seconds` (15, see 033).

### Classes (conventions)
- Models: `Quiz`, `QuizSection`, `QuizSlot`, `QuizReviewOption`, `QuizOverride`, each with a Query Builder (`QuizQuery`, ...), e.g. `QuizOverrideQuery::forStudent($quiz, $user)`.
- Actions: `CreateQuiz`, `UpdateQuizSettings`, `AddFixedSlots`, `AddRandomSlots`, `MoveSlot`, `UpdateSlotMaxMark`, `SetPageBreak`, `SetSectionBreak`, `Repaginate`, `UpdateReviewOptions`, `SaveQuizOverride`, `DeleteQuizOverride`, `CheckQuizReadiness`, `ResolveEffectiveQuizSettings`, `DeleteQuiz`.
- DTOs (spatie/laravel-data): `QuizSettingsData`, `QuizOverrideData`, `ReviewMatrixData`, `EffectiveQuizSettingsData`, `ReadinessReportData`.
- Access rules: `OpenCloseRule`, `TimeLimitRule`, `AttemptsRule`, `PasswordRule`, `NetworkRule` implementing `QuizAccessRule`.

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notified | Channel | Audit (`audit_events.event`) |
| --- | --- | --- | --- |
| `QuizCreated` | none | | `quiz.created` |
| `QuizSettingsUpdated` (diff of changed fields) | students, only if open/close/time limit changed after publish | in-app, email, push | `quiz.settings_updated` with old/new values (password masked) |
| `QuizPublished` | enrolled students | in-app, push | `quiz.published` |
| `QuizLayoutChanged` | none | | `quiz.layout_changed` (slot ids, positions) |
| `QuizSlotMarkChanged` | none | | `quiz.slot_mark_changed` (old, new) |
| `QuizOverrideSaved` | affected student(s) | in-app, email | `quiz.override_saved` (old/new, reason) |
| `QuizOverrideDeleted` | affected student(s) | in-app, email | `quiz.override_deleted` |
| `QuizPasswordFailed` (aggregated per minute) | none | | `quiz.password_failed` (count, ip) |
| `QuizNetworkDenied` | none | | `quiz.network_denied` (ip) |
| `QuizDeleted` | none | | `quiz.deleted` |

- "Quiz opens soon" reminders (24 hours and 1 hour before effective open, in-app and push; WhatsApp only for the 24 hour reminder and only if the university enabled it, rate-limited) are scheduled by the notifications spec from `opens_at` and overrides. Moodle: `queue_quiz_open_notification_tasks`, `notification_helper::DEFAULT_DATE_RANGE` 2 days.
- Calendar and dashboard deadlines use the effective close time per student (Moodle: `quiz_update_events`, `quiz_get_user_timeclose`).

## 9. Interface notes

- Screens: Quiz info (student), Settings (wizard + "All settings"), Questions (layout editor), Overrides, Preview.
- Wizard: step 1 preset and name, step 2 dates and time limit, step 3 add questions, step 4 review and publish (readiness list). Phone-first single column.
- Layout editor: sections as cards with heading and a shuffle toggle; slots as rows (position, type icon, question name or "Random from Chapter 3", mark input, page badge). Drag handles with keyboard alternatives (move up/down buttons) for accessibility. Classic style: full-width table in the main column with the course sidebar. Modern style: cards with a sticky "Total marks 40 / Max grade 100" bar and command palette actions ("Add random questions").
- Review options: a 4-column matrix on desktop; on phones one accordion per phase. Presets as segmented buttons above.
- Overrides: list with search; "Add user override" / "Add group override" in a side sheet; the form shows the quiz value as placeholder in each field.
- RTL: all layouts use logical properties; drag-and-drop direction follows writing direction; slot numbers and marks use Western digits in all 5 locales (Badini, Sorani, Kurmanji, Arabic, English). Date pickers show Gregorian dates with month names translated.
- Password field uses a "show" toggle; never autofilled (`autocomplete="off"`).
- Locked state: a banner with the attempt count and a link to results.

## 10. Performance and Octane notes

- Settings page: at most 6 queries (quiz with activity, sections, slots with question names via one join, review options, overrides count, readiness counts via one grouped query on `question_versions` by category).
- Readiness check of random categories: one recursive CTE per distinct category set, cached 60 seconds in Redis under the university prefix; invalidated on question status changes in those categories.
- `ResolveEffectiveQuizSettings` is called on every attempt request; it MUST read from Redis (`quizeff:{quizId}:{userId}`) and fall back to a single SQL query joining `quiz_overrides` and `course_group_members`.
- Octane: no static caches of quiz settings; resolvers are request-scoped or stateless; the encrypted password is decrypted only inside the Action that compares it.
- Override saves trigger one batched `UPDATE quiz_attempts ... FROM (VALUES ...)` for open attempts plus one Redis pipeline; no per-attempt queries.

## 11. Edge cases

- Quiz has no open time but pre-create is on: pre-create is ignored (Moodle: setting only applies to quizzes with an opening time).
- Teacher shortens the time limit during the exam: open attempts' deadlines shrink; if a new deadline is already in the past, those attempts are auto-submitted by the sweeper within one sweep interval with `submitted_at` = the new deadline (Moodle: `handle_if_time_expired` uses `timeclose` as finish time for offline students). The teacher is warned before saving: "17 attempts would end immediately".
- Teacher moves the close time earlier than now during the exam: same as above; the warning lists counts.
- Group override exists and student leaves the group mid-exam: deadline recomputed (FR-075).
- Student in two groups with conflicting passwords: either password accepted.
- Override for a student later unenrolled: kept (cascade only on user delete), ignored while unenrolled.
- A random category is deleted: blocked by FK RESTRICT; the bank must move questions first.
- A pinned version is hidden in the bank: slot keeps using it (hidden versions stay usable by existing slots); readiness check warns.
- Max grade changed from 100 to 20 after attempts: results rescale; overall feedback bands stored as percentages need no change (034).
- Time zone: an exam at 2027-03-31 00:30 local is stored 2027-03-30 21:30 UTC; the student list and Excel export show local time.
- Questions per page 0 with 200 questions on a phone: allowed, but the editor warns "Long pages are slow on phones; 5 to 10 per page recommended".
- Password with Kurdish or Arabic letters: allowed; compared as exact UTF-8 bytes after NFC normalisation.

## 12. Out of scope for v1

- Grace period after time expires; due date separate from close time (Moodle 5.3 `duedate`).
- Delay between attempts (`delay1`, `delay2`); require previous question; custom question numbering; each attempt builds on the last; redo questions within an attempt.
- Safe Exam Browser rule (later spec, after rubrics); secure window (never); offline attempts (never in phase 1).
- Multiple grade items per quiz (`quiz_grade_items`); completion rules (min attempts, attempts exhausted) beyond the course completion spec.
- Show user picture during attempt; blocks during attempt.
- Interactive and immediate-feedback behaviours (review `during` items stay disabled).
- Tag filters on random questions.

## 13. Moodle import mapping

v1 imports questions only (Moodle XML, GIFT, Aiken). Quiz settings arrive with `.mbz` course backups (later). Mapping to apply then:

| Moodle (`quiz`, `quiz_*`) | Kani |
| --- | --- |
| `timeopen`, `timeclose` (0 = none, Unix seconds) | `opens_at`, `closes_at` (NULL for 0), converted to timestamptz |
| `timelimit` (0 = none) | `time_limit_seconds` (NULL for 0; values < 60 rounded up to 60 with an import warning) |
| `overduehandling` autosubmit / graceperiod / autoabandon | `auto_submit` in all cases; import report lists quizzes that used grace period or "not counted" |
| `attempts` (0 = unlimited) | `attempts_allowed` (NULL for 0; > 10 capped at 10 with a warning) |
| `grademethod` 1..4 | `highest`, `average`, `first`, `last` |
| `grade`, `sumgrades`, `decimalpoints`, `questiondecimalpoints` (-1) | `max_grade`, `sum_marks`, `decimal_places`, `question_decimal_places` (NULL for -1) |
| `questionsperpage`, `navmethod`, `shuffleanswers` | same meaning |
| `review*` bitmasks | 4 `quiz_review_options` rows decoded with bits 0x10000, 0x01000, 0x00100, 0x00010; `reviewmaxmarks`+`reviewmarks` -> `show_marks` |
| `password` (plain) | `password` encrypted |
| `subnet` (partial prefixes, ranges) | `allowed_networks`: "192.168." -> 192.168.0.0/16; "10.1.2.3-20" -> list of /32 or minimal CIDR cover; unparseable entries reported, quiz imported without them and flagged |
| `browsersecurity`, SEB tables, `delay1/2`, `showuserpicture`, `showblocks`, `canredoquestions`, `attemptonlast`, `preferredbehaviour` | dropped; non-default values listed in the import report |
| `precreateattempts` | `precreate_attempts` |
| `quiz_sections` (`firstslot`, `heading`, `shufflequestions`) | `quiz_sections` + `quiz_slots.section_id` |
| `quiz_slots` + `question_references` (version NULL = latest) | fixed slots with `question_id`, `question_version_id` |
| `quiz_slots` + `question_set_references.filtercondition` (category, includesubcategories) | random slots; tag filters dropped with a warning |
| `quiz_overrides` (userid xor groupid, 0 = none) | `quiz_overrides` with `no_close`, `no_time_limit`, `unlimited_attempts` for 0 values; `duedate` dropped |
| `quiz_feedback` | `quiz_feedback_bands` (034) |

## 14. Open questions

1. Preset values in 5.5 are guesses; confirm with the pilot department (especially Final exam navigation and time limits).
2. Should the pre-create lead time default be 15 minutes (short lock window) or 60 minutes (more margin if the job is slow)? Guess: 15.
3. Should assistants be allowed to manage overrides when the course flag `assistants_can_grade` is on? Moodle says no. Guess: no.
4. Review phase per student (5.6): confirm that a student whose override closes later must not cause everyone else's answers to stay hidden. Guess: per-student close is right, but the teacher may want "show answers only after the last student finishes"; add a quiz-level option later if asked.
5. Is "allowed networks" needed per override (a student sitting in the disability office lab)? Moodle has no such override. Guess: later.
6. Should quiz names be per-locale (JSONB) like other activity titles, or single text? Follows the activities spec decision.
