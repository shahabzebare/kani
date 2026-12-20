# Lesson (branching lessons)

Spec ID: 203 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, ability catalogue), 003 (enrolment), 004 (groups, for overrides), 010 (courses, sections), 011 (content items, rich text, sanitiser, files), 012 (course copy), 013 (completion and access rules), 030 (question bank and question versions), 032 (quiz setup: override pattern, password rule), 034 (manual grading pattern), 040 (gradebook), 050 (notifications), 060 (audit log), 061 (site settings).

## Summary

A lesson is a path through pages. Content pages show text and buttons ("Continue", "Review the theory", "I'm ready for the case"); question pages ask one question and send the student to a page chosen by their answer. Teachers can group questions into a cluster from which one unseen question is drawn at random. The lesson can be practice (no grade) or graded, with a time limit, a password, dates, retakes and per-student or per-group overrides. Essay answers are marked by the teacher afterwards. Kani's version reuses the question bank (030) for question pages, stores page order as positions (not a linked list) and keeps all attempt state in the database, never in the PHP session.

## Why not planned, and what would change that

- **Low demand.** features/03 rates Lesson "later / never: lecturers rarely build branching lessons; quizzes plus content pages cover most uses". It is not in the brief and not in kani-mapping.md's "later" list.
- **High cost.** Moodle's module is about 25,600 lines with 10 page types, 11 magic jump codes, a linked-list page order, flash-card mode, clusters, timers and its own question engine. Even reusing 030 for questions, the minimal Kani version below is about 4 weeks.
- **Alternatives.** Linear lessons: content items plus completion and access rules (013) plus short quizzes (032). Branching scenarios: the H5P player (kani-mapping.md "Later" item 4) includes "Branching Scenario", which most new branching content in Moodle sites now uses.
- **What would change it:** a medical or nursing faculty asking for case-based branching ("the patient's pressure drops: what do you do?") that must be graded in Kani, and H5P not covering it; or a large import of existing Moodle lessons from a migrating university that cannot be dropped.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Builds the lesson (pages, buttons, question pages, jumps, clusters), sets scoring, retakes, time limit, password, dates; adds overrides; marks essays; views reports |
| assistant | Views reports (own groups in separate mode); marks essays when `assistants_can_grade` is on; edits pages when `assistants_can_edit_content` is on |
| student | Works through the lesson, answers questions, retakes when allowed, sees score and feedback |
| org_manager, org_viewer, viewer | Read-only reports |
| site_admin | Everything; site defaults |
| registrar, guest | No access |

## User stories

### US-1 Create a graded lesson (P1)
As a teacher, I want to create a lesson with a grade so that students' path through a case counts.

Acceptance scenarios:
1. Given course NUR220, When I add Lesson "Chest pain case" with Practice = no, max points 10, scoring "Custom", retakes "allowed, use highest", max tries per question 1, Then a `content_items` row (type `lesson`) and a `lessons` row exist and one hidden gradebook item "Chest pain case" with max 10 exists (040).
2. Given Practice = yes, When I save, Then no grade item exists and the lesson report says "Practice lesson: not graded".
3. Given the lesson has no pages, When a student opens it, Then they see "This lesson is not ready yet" and the teacher sees "Add your first page".

### US-2 Content pages with buttons (P1)
As a teacher, I want content pages with buttons that jump to other pages so that students choose where to go.

Acceptance scenarios:
1. Given an empty lesson, When I add content page "Arrival" with text and buttons "Take history" (jump: next page) and "Order ECG first" (jump: page "ECG"), Then the page is at position 1 and has 2 buttons in that order.
2. Given "Arrival", When I set "Show buttons vertically", Then buttons are stacked; on phones they are always stacked.
3. Given a button with jump to a page that is later deleted, When I open the lesson editor, Then the button shows "Jump target missing" in red and the lesson shows a warning "1 broken jump" before students can open it.

### US-3 Question pages from the question bank (P1)
As a teacher, I want a question page that sends students to different pages depending on their answer so that wrong choices lead to remediation.

Acceptance scenarios:
1. Given the course question bank has single-choice question "First drug?" (version 2, choices "Aspirin", "Morphine", "Nitroglycerin"), When I add a question page with it and set jumps Aspirin = next page, score 1, response "Correct"; Morphine = page "Morphine risks", score 0; Nitroglycerin = this page, score 0, Then a `lesson_pages` row (kind question, `question_version_id` = version 2) and 3 `lesson_answer_rules` rows exist.
2. Given a short-answer question with answers "aspirin" (100%) and "asa" (100%) and "Any other answer" rule jump = page "Pharmacology recap", When a student types "Paracetamol", Then they get the "Any other answer" response and go to "Pharmacology recap".
3. Given a numerical question with answer 0.4 tolerance 0.05, When a student types "٠٫٤٢" (Eastern digits and Arabic decimal separator), Then the input is normalised to 0.42 and matched.
4. Given an essay question page, When the student submits text, Then they go to the page set for "Any answer" and the answer waits for teacher marking.
5. Given the question bank version 3 of "First drug?" is created later, When a student plays the lesson, Then the page still uses version 2 until the teacher chooses "Update to latest version" (which is refused while any attempt exists, offering "Duplicate lesson" instead).

### US-4 Play the lesson (P1)
As a student, I want to move through the lesson page by page with a progress bar so that I know how far I am.

Acceptance scenarios:
1. Given a lesson with 12 countable pages, When I have seen 6 of them, Then the progress bar shows 50%.
2. Given I answered "Morphine" on "First drug?" with max tries 1, When I continue, Then my answer is recorded once, I see the response "Morphine can hide ongoing ischaemia", and I go to "Morphine risks".
3. Given max tries 3 and the wrong answer's jump is "this page", When I answer wrongly twice and then correctly, Then 3 tries are recorded, I see "You have 1 try left" after the second, and I then go to the correct answer's page.
4. Given max tries 2 and I answered wrongly twice, When the answer's jump is "this page", Then Kani moves me to the next page in order and shows "Maximum number of tries reached".
5. Given I close the browser on page 7, When I return the next day within the lesson dates, Then I am asked "Continue where you left off (page 7)?" or "Start again" (start again only if retakes are allowed).
6. Given I double-click Continue, Then only one answer is recorded (idempotency key per page view).

### US-5 Scoring (P1)
As a teacher, I want scores calculated in a documented way so that I can explain them to students.

Acceptance scenarios:
1. Given simple scoring (each try counts), When a student answered 4 questions with tries: Q1 right, Q2 wrong then right, Q3 right, Q4 wrong (max tries 2, wrong twice), Then earned = 1 + 1 + 1 + 0 = 3 correct tries out of 1 + 2 + 1 + 2 = 6 tries, so 50.00%, which is 5.00 of 10.
2. Given custom scoring, When a student answered 3 questions whose best answer scores are 2, 1, 3 and earned 2, 0, 3 (last try counts), Then the score is 5 / 6 = 83.33%, which is 8.33 of 10.
3. Given simple scoring with "minimum questions" 6 and the student answered 4 questions with 4 tries, 3 correct, Then the total is 4 + (6 - 4) = 6 and the score is 3 / 6 = 50.00%.
4. Given custom scoring and minimum questions 6 and the student answered 4, Then the lesson ends without a grade and shows "You answered 4 questions; at least 6 are needed for a grade."

### US-6 Clusters (P2)
As a teacher, I want a block of 10 questions from which each student gets random unseen ones so that students cannot copy the path.

Acceptance scenarios:
1. Given cluster "Drug questions" with 10 question pages and the cluster's exit jump "next page after the cluster", When a student enters the cluster, Then Kani picks one question page at random from those not yet seen in this retake, and each question's correct answer jump is "next unseen question in cluster".
2. Given the student has seen all 10, When they answer the last, Then they leave the cluster to the page after the end of cluster.
3. Given a seeded random source in tests, When two runs use the same seed, Then they pick the same order (deterministic Pest test).

### US-7 Retakes (P1)
As a student, I want to retake the lesson when allowed so that I can improve.

Acceptance scenarios:
1. Given retakes allowed with "use highest" and my grades 40% and 70%, Then the gradebook shows 7.00 of 10.
2. Given "use mean" and grades 40% and 70%, Then the gradebook shows 5.50 of 10.
3. Given retakes not allowed and I finished once, When I open the lesson, Then I see my result and "You have completed this lesson" and cannot start again.
4. Given max retakes 3 (Kani option) and I finished 3 times, When I open the lesson, Then "Start again" is hidden.

### US-8 Time limit, dates and password (P2)
As a teacher, I want a time limit, open and close dates and a password so that the lesson can be used in a supervised lab.

Acceptance scenarios:
1. Given time limit 20 minutes, When a student starts at 10:00:00, Then a countdown shows the server deadline 10:20:00; at 10:19:00 they see "1 minute left".
2. Given the student's next request arrives at 10:20:05, Then the retake ends as "out of time", answered questions are scored, and they see "Time is up".
3. Given the student never returns after 10:12, When the sweeper runs at 10:20:30, Then the retake is closed as out of time and graded with the answers given (0 if none).
4. Given close date 2027-05-01 23:59 (Asia/Baghdad), When a student opens the lesson at 2027-05-02 00:01, Then they see "This lesson closed on 1 May 2027, 23:59" and can review their result only.
5. Given password "lab-7", When a student types "lab-7", Then the lesson unlocks for this retake; when the teacher changes the password, earlier unlocks stop working.

### US-9 Overrides (P2)
As a teacher, I want to give one student or group a different close date, time limit or retakes so that I can handle medical cases.

Acceptance scenarios:
1. Given Hevi has an override close date 2027-05-04 23:59 and time limit 30 minutes, When she opens the lesson on 2027-05-03, Then it opens with a 30-minute limit.
2. Given Hevi is in group "Lab B" with an override close 2027-05-03 and her own override close 2027-05-04, Then her own override wins.
3. Given Hevi is in groups "Lab A" (close 2027-05-02) and "Lab B" (close 2027-05-03), Then the later date applies (most generous).

### US-10 Mark essays (P1)
As a teacher, I want to mark essay answers and have the lesson grade update so that students get a full score.

Acceptance scenarios:
1. Given 30 essay answers waiting, When I open "Essays to mark", Then I see them grouped by question, oldest first, with student names (hidden if the lesson is set to anonymous marking).
2. When I give Rawa 2 of 3 points with comment "Good, but mention ST elevation", Then her retake grade is recalculated, the gradebook is updated, and she gets the notification "Your essay in Chest pain case was marked".
3. Given until I mark it, When Rawa views her result, Then she sees "Your score is 5 of 7 so far. 1 essay (3 points) is still to be marked."

### US-11 Reports (P2)
As a teacher, I want an overview and a per-student detail so that I can see where students go wrong.

Acceptance scenarios:
1. Given 80 students, When I open the overview, Then I see one row per student per retake with score, time spent, completed or not, and a summary (average 62.5%, high 100%, low 10%), paginated 50 per page, exportable to XLSX.
2. When I open the detail for Rawa's retake 2, Then I see each page she visited in order, her answers and the responses shown.
3. When I open the page statistics, Then each question shows how many students chose each answer (percent), and each content page shows how many pressed each button.

### US-12 Import questions (P3)
As a teacher, I want to build question pages from existing bank questions in bulk so that I do not add them one by one.

Acceptance scenarios:
1. Given 15 selected bank questions, When I press "Add as question pages", Then 15 question pages are appended with default rules (correct answers: next page, score 1; wrong answers: this page, score 0; "any other answer": this page).

## Functional requirements

### Settings

- FR-001: A lesson MUST be a content item of type `lesson` (011) with a 1:1 `lessons` row: `is_practice` (default false), `max_points` (default 100, 0.01 to 1,000, ignored when practice), `pass_points`, `scoring` (`simple` or `custom`, default `custom`), `max_tries` (1 to 10, default 1), `min_questions` (0 to 100, default 0), `retakes_allowed` (default false), `max_retakes` (null = unlimited), `retake_grade` (`highest` or `mean`, default `mean`), `show_progress` (default false), `show_running_score` (default false), `show_default_feedback` (default false), `show_menu` (default false), `menu_min_percent` (0 to 100, default 0), `allow_review_on_wrong` (default false), `opens_at`, `closes_at`, `time_limit_seconds`, `password_hash`, `password_version`, `anonymous_essay_marking` (default false), `media_file_id`.
  Moodle: `mod_form.php` and `settings.php` defaults: `practice` 0, `customscoring` 1, `maximumnumberofattempts` 1, `minimumnumberofquestions` 0, `retakesallowed` 0, `handlingofretakes` 0 (mean), `progressbar` 0, `ongoing` 0, `defaultfeedback` 0, `displayleftmenu`, `displayleftif`, `displayreview` 0, `timelimit` 0, `password` 0.
  Kani differs: `max_retakes` is new (Moodle allows unlimited retakes once allowed).
- FR-002: Validation MUST reject: `closes_at <= opens_at`; `pass_points > max_points`; a password shorter than 4 characters when a password is set.
- FR-003: Kani MUST NOT support slideshow mode, the separate media popup window, flash-card mode ("action after a correct answer": show an unseen or unanswered page), offline attempts or the deprecated "dependent on another lesson" setting; 013 access rules replace the dependency.
  Moodle: `slideshow`, `mediafile` popup, `nextpagedefault` with `maxpages`, `allowofflineattempts`, `dependency` (form shows `warningobsolete`).

### Pages and order

- FR-004: Page kinds MUST be `content`, `question`, `cluster_start`, `cluster_end` and `branch_end`. Pages MUST be ordered by an integer `position` unique per lesson (deferrable), and moves MUST renumber in one transaction.
  Moodle: 10 page types in `pagetypes/` with order kept as a doubly linked list (`lesson_pages.prevpageid`, `nextpageid`), updated by several separate queries without a transaction in `lesson_page::create()`, `delete()` and `lesson::resort_pages()`.
- FR-005: Content pages MUST have a title (1 to 255 characters), sanitised rich text, an optional "show buttons vertically" flag, an optional "show in menu" flag, and 1 to 10 buttons (label 1 to 100 characters, jump).
  Moodle: `branchtable` page with `maxanswers` (default 5) answers used as buttons; contents saved with `noclean => true` in `lesson_page::create()`.
  Kani differs: content is sanitised by 011 on save.
- FR-006: Question pages MUST reference one `question_versions` row (030) of type `single_choice`, `multi_choice`, `true_false`, `short_answer`, `numerical`, `essay` or `matching`, pinned to that version.
  Kani differs: Moodle has its own question storage in `lesson_pages.qtype` and `lesson_answers`, separate from the question bank; Kani reuses 030 so questions, versions, media and import (031) are shared.
- FR-007: Each question page MUST have answer rules: one per answer key of the question version (choice id, short-answer id, numerical answer id, or for matching and multi-choice the keys `correct` and `incorrect`), plus one `any_other` rule; each rule has a jump, a score (custom scoring, -100 to 100) and an optional response (sanitised rich text). Essay pages MUST have one `any` rule.
  Moodle: `lesson_answers` (`answer`, `response`, `jumpto`, `score`) and `LESSON_OTHER_ANSWERS = '@#wronganswer#@'` for "any other answer".
- FR-008: A jump MUST be one of: `this_page`, `next_page`, `previous_page`, `end_of_lesson`, `page` (with a target page id), `unseen_in_branch` (next unseen question in the current branch), `random_in_branch` (random content page in the current branch), `cluster_next` (next unseen question in the current cluster); stored as a kind plus a nullable target FK.
  Moodle: magic integers in `lesson_answers.jumpto`: `0` this page, `-1` next, `-40` previous, `-9` end, `-50` unseen question in branch, `-60` random page in branch, `-70` random branch, `-80` cluster jump, `-99` undefined, positive = page id.
  Kani differs: no magic numbers; target page FK with ON DELETE SET NULL and a "broken jump" check (FR-011).
- FR-009: A `cluster_start` MUST be followed later by exactly one `cluster_end`; clusters MUST NOT nest; only question pages MAY sit inside a cluster.
  Moodle: `cluster` and `endofcluster` pages; `lesson::cluster_jump()` also tolerates content pages inside clusters.
- FR-010: A `branch_end` page MUST return the student to the most recent content page they came from (the branch table), as in Moodle's "end of branch".
  Moodle: `endofbranch` page type and `lesson_branch` history.
- FR-011: Before the lesson can be shown to students, a validation MUST list: jumps to deleted pages, clusters without end, pages unreachable from page 1, question pages without an `any_other` rule (non-essay), and content pages without buttons. Errors block publishing; warnings do not.
  Kani differs: Moodle shows only `lesson_display_teacher_warning()` for links to other activities.
- FR-012: Deleting a page MUST be refused while any attempt references it; teachers MAY instead hide it (`is_hidden`), which skips it for jumps `next_page` and `previous_page` and blocks direct jumps (treated as `next_page`).
  Kani differs: `lesson_page::delete()` deletes all students' attempts on that page and their files, silently changing completed grades.
- FR-013: Duplicating a page MUST copy content, buttons or rules, and files, and insert the copy after the original.
  Moodle: `lesson::duplicate_page()`.

### Playing

- FR-014: Starting the lesson MUST create a `lesson_retakes` row (retake number = previous max + 1, `started_at`, `deadline_at` = started_at + effective time limit, or null) unless an open retake exists, which MUST be resumed.
  Moodle: retake number is `COUNT(*)` of `lesson_grades` rows for the user (`record_attempt()`, `process_eol_page()`), recomputed on every request; there is no row for a retake in progress.
- FR-015: The current position (current page id, branch stack) MUST be stored on the retake row, never in the PHP session.
  Kani differs: Moodle keeps review state in `$USER->modattempts`, unlock state in `$USER->lessonloggedin`, and start state in `$USER->startlesson`, which breaks under Octane workers, multiple tabs and the mobile app.
- FR-016: Each answer submission MUST carry the page view token issued when the page was shown; a repeated token MUST return the stored result without recording a second try.
- FR-017: Answer checking MUST use 030's grading for the question type, with input normalisation (Eastern Arabic and Persian digits to Western, Arabic decimal separator U+066B and comma to a point for numerical) and MUST return the matched answer key, whether it is correct (fraction = 1 in 030, or any choice with fraction > 0 for partial types counted as incorrect in simple scoring), and the rule to apply.
  Moodle: `pagetypes/shortanswer.php` builds regular expressions from the teacher's answer (`*` wildcard, or raw teacher regex with `--` and `++` prefixes when `qoption` is set) and runs them on student input without the `u` flag; `pagetypes/numerical.php` casts with `(float)`, so "٣" becomes 0.
  Kani differs: no teacher regex (030's short-answer rules apply); digit normalisation.
- FR-018: In simple scoring, "correct" MUST come from the question version's answer key, never from the jump direction.
  Kani differs: Moodle's simple scoring calls `lesson::jumpto_is_correct()`, which treats an answer as correct when its jump goes forward in page order, so reordering pages changes which answers are "correct".
- FR-019: A try MUST be recorded for each submitted answer while tries used < `max_tries`; when the limit is reached on a wrong answer, the student MUST move to `next_page` (in page order) with the message "Maximum number of tries reached", whatever the rule's jump.
  Moodle: `lesson_page::record_attempt()` (`maximumnumberofattemptsreached`, then `LESSON_NEXTPAGE`).
- FR-020: Empty answers MUST NOT count as tries ("Please answer the question").
  Moodle: `$result->noanswer` shows the same page with `noanswer`.
- FR-021: After an answer, Kani MUST show the rule's response; if there is none and `show_default_feedback` is on, it MUST show "That's the correct answer" or "That's the wrong answer"; if neither, it MUST go straight to the next page.
  Moodle: `record_attempt()` default feedback logic (`thatsthecorrectanswer`, `thatsthewronganswer`, `nodefaultresponse`).
- FR-022: With `allow_review_on_wrong`, a wrong answer MUST offer "Try again" (same page) and "Continue" (rule's jump), and show "That is not right" on the first wrong try and "Still not right" on later ones.
  Moodle: `review` setting with `firstwrong`, `secondpluswrong`, `finalwrong`.
- FR-023: Pressing a content-page button MUST record a `lesson_page_visits` row (page, button) and follow the button's jump.
  Moodle: `lesson_branch` rows (`pageid`, `retry`, `nextpageid`).
- FR-024: `unseen_in_branch` MUST pick the next question page after the current branch table in page order not yet answered in this retake, else the branch's end; `random_in_branch` MUST pick a random content page between the current branch table and the next branch end; `cluster_next` MUST pick a random question page of the cluster not yet answered in this retake, else the page after the cluster end.
  Moodle: `lesson_unseen_question_jump()`, `lesson_random_question_jump()`, `lesson::cluster_jump()`.
- FR-025: Teachers previewing the lesson MUST follow the same rules but MUST NOT create retakes or tries; random jumps for teachers MUST go to the next page in order so they can check every page.
  Moodle: `calculate_new_page_on_jump()` sends managers to `nextpageid` for unseen-branch and cluster jumps; `record_attempt()` records nothing for `mod/lesson:manage` holders.
- FR-026: Progress MUST be (distinct countable pages seen in this retake) / (countable pages) x 100, rounded down, where countable pages are content and question pages outside clusters plus 1 per cluster, excluding `cluster_end` and `branch_end`.
  Moodle: `lesson::calculate_progress()` (`round(count / count, 2) * 100`).
- FR-027: The page menu (when `show_menu`) MUST list content pages flagged "show in menu"; when `menu_min_percent > 0` it MUST appear only after the student has a finished retake with at least that percent.
  Moodle: `displayleft`, `displayleftif`, `lesson_displayleftif()`.

### Ending and grading

- FR-028: A retake MUST end when the student reaches `end_of_lesson`, when the deadline passes (request after deadline or sweeper), or when the lesson closes (sweeper).
  Moodle: `process_eol_page()` runs only when the student reaches the end page or makes a request after the time limit (`check_time()`); an abandoned timed attempt is never closed or graded.
- FR-029: A scheduler MUST run every minute and close open retakes whose `deadline_at` or effective close date has passed, marking them `out_of_time` and grading them.
- FR-030: On end, the retake grade MUST be computed with the formulas in section 6 and stored on the retake with `earned`, `possible`, `percent`, `pending_manual_points`. If custom scoring and answered questions < `min_questions`, the retake MUST end `ungraded` with the notice.
  Moodle: `lesson_grade()` and `process_eol_page()` (custom scoring with too few questions sets `gradelesson = false`).
- FR-031: A retake that ends with zero answered questions MUST be graded 0 when the lesson has a time limit and the retake ran out of time, and MUST be `ungraded` otherwise (content-only path).
  Moodle: `process_eol_page()` inserts grade 0 only for `timelimit` and `outoftime == 'normal'`; otherwise shows "well done" without a grade.
- FR-032: The gradebook value MUST be: retakes not allowed: the first graded retake; `highest`: max percent of graded retakes; `mean`: mean percent of graded retakes; points = percent x max_points / 100. Practice lessons MUST NOT write grades.
  Moodle: `lesson_get_user_grades()` (first attempt by `MIN(id)`, `MAX(grade)` or `AVG(grade)`); `lesson_grade_item_update()` uses `GRADE_TYPE_NONE` for practice.
- FR-033: Essay marking MUST store points (0 to the essay rule's score in custom scoring, 0 or 1 in simple), a comment, marker and time, then recompute that retake and the gradebook value in one transaction and notify the student.
  Moodle: `essay.php` stores a serialized PHP object in `lesson_attempts.useranswer`, recalculates with `lesson_grade()` and sends the `graded_essay` message when the teacher presses "Send".
  Kani differs: essay data in columns, not serialized objects; the notification is sent on save (with the 050 release rules), not on a separate "email" action.
- FR-034: While essays are unmarked, the student result MUST show the provisional score and the points still to be marked.
  Moodle: `displayscorewithessays` (`tempmaxgrade`).

### Access, overrides, password

- FR-035: The effective `opens_at`, `closes_at`, `time_limit_seconds`, `max_tries`, `max_retakes`, `retakes_allowed` and password MUST be resolved as: user override field if set, else the most generous group override (latest close, earliest open, longest time limit, most tries and retakes; any group password also accepted), else the lesson setting.
  Moodle: `lesson::update_effective_access()` (user override first, then group overrides choosing the most lenient value; `extrapasswords` from group overrides).
- FR-036: Passwords MUST be stored hashed (`Hash::make`) and checked with a constant-time verify; an unlock MUST be stored on the retake (or, before a retake exists, in the Laravel session with the `password_version`), so changing the password invalidates unlocks.
  Kani differs: Moodle stores the password in plain text (or MD5 for old data) and compares with `===` against both (`get_password_restriction_status()`), keeping the unlock in `$USER->lessonloggedin`.
- FR-037: 013 access rules (dates, completion of another item, grade conditions, groups) MUST apply before the lesson's own dates.

### Reports, completion, copy

- FR-038: The overview report MUST show per student and retake: percent, points, time spent (`ended_at - started_at`, or time to last activity for open retakes), status; with average, highest and lowest percent of graded retakes.
  Moodle: `lesson_get_overview_report_table_and_data()`.
- FR-039: The detail report MUST show each visited page in order with the student's answer, matched rule and response.
  Moodle: `lesson_get_user_detailed_report_data()`.
- FR-040: Completion (013) MUST support: reached the end, spent at least N minutes (sum of retake durations), and receive a passing grade.
  Moodle: `completionendreached`, `completiontimespent` (sum of `lesson_timer.lessontime - starttime`).
- FR-041: Course copy (012) MUST copy settings, pages, buttons, rules and the referenced question versions (by the 030 copy hook), shifting dates; overrides, retakes and tries MUST NOT be copied.
- FR-042: Teachers' preview and student play MUST use the same Action pipeline (`ResolveLessonJump`), so tests cover both.

## Business rules and calculations

### Retake state machine

```mermaid
stateDiagram-v2
    [*] --> in_progress: start (password ok, within dates, retake allowed)
    in_progress --> in_progress: view page, answer, press button
    in_progress --> finished: reach end of lesson
    in_progress --> out_of_time: deadline or close date passed (request or sweeper)
    finished --> graded: grade computed, no unmarked essays
    finished --> awaiting_marking: unmarked essays
    out_of_time --> graded
    out_of_time --> awaiting_marking
    awaiting_marking --> graded: last essay marked
    finished --> ungraded: practice, or custom scoring below min questions, or no questions on path
    graded --> graded: essay re-marked (recompute)
```

### Simple scoring (Moodle parity)

For the retake, over question pages with at least one recorded try (tries beyond `max_tries` ignored):
- `earned = sum over pages of (number of correct tries)`; for an essay, the marked points (0 or 1).
- `tries = sum over pages of (number of tries)`.
- `possible = tries` if `min_questions = 0` or answered pages >= `min_questions`; else `tries + (min_questions - answered pages)`.
- `percent = round(100 x earned / possible, 5)`; 0 if `possible = 0`.

Example: tries per page 1, 2, 1, 2 with correct counts 1, 1, 1, 0 gives 3 / 6 = 50%.

Moodle: `lesson_grade()` non-custom branch (`$earned += $attempt->correct` for each try; `$total = $nviewed`).

### Custom scoring (Moodle parity)

For the retake, over question pages with at least one recorded try:
- `earned = sum over pages of (score of the rule matched by the last counted try)`; essays use the marked points.
- `possible = sum over those pages of (max rule score on the page)`.
- `percent = round(100 x earned / possible, 5)`, clamped to 0..100 in Kani (negative rule scores can make it negative in Moodle).

Note: `possible` counts only answered pages, so a student whose path skips questions is graded on the questions they met. This is Moodle's behaviour and is shown in the lesson editor as a hint.

Moodle: `lesson_grade()` custom branch (`$bestscores` per answered page).

### Gradebook value

| Setting | Value |
| --- | --- |
| Retakes not allowed | percent of the first graded retake |
| Retakes, highest | max(percent) over graded retakes |
| Retakes, mean | mean(percent) over graded retakes |

`points = round(percent x max_points / 100, 5)`, displayed with the gradebook's decimals (040).

### Effective time limit

`deadline_at = min(started_at + effective_time_limit, effective_closes_at)`; null if both are null. The server clock decides; the browser countdown is display only.

### Limits and defaults

| Item | Default | Limit |
| --- | --- | --- |
| Pages per lesson | none | 300 |
| Buttons per content page | none | 10 |
| Max tries per question | 1 | 1 to 10 |
| Max points | 100 | 0.01 to 1,000 |
| Min questions | 0 | 0 to 100 |
| Rule score (custom) | 0 or 1 | -100 to 100 |
| Time limit | none | 1 min to 24 h |
| Max retakes | unlimited | 1 to 100 |

### Time zone

Dates are `timestamptz`, entered and shown in `general.timezone` (Asia/Baghdad default), Western digits.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create lesson, edit settings and pages, duplicate, hide pages | teacher; assistant when `assistants_can_edit_content` | course |
| Manage overrides | teacher | course |
| Preview | teacher, assistant, org_manager, viewer, site_admin | course |
| Play and retake | student | own |
| Mark essays | teacher; assistant when `assistants_can_grade` (G) | course |
| View reports and export | teacher, assistant (G), org_manager, org_viewer, viewer, site_admin | course; org unit; site |
| Site defaults | site_admin | site |

New abilities for 002: `lesson.manage` (teacher A, assistant S `assistants_can_edit_content`), `lesson.manage_overrides` (teacher A), `lesson.attempt` (student only, participation ability per 002 FR-006), `lesson.grade` (teacher A, assistant S `assistants_can_grade` G), `lesson.view_reports` (site_admin, registrar, org_manager, org_viewer, teacher, assistant G, viewer).

Moodle: `public/mod/lesson/db/access.php` has 7 capabilities (`addinstance`, `edit`, `grade`, `viewreports`, `manage`, `manageoverrides`, `view` for every authenticated user and guest).

## Data model

```sql
create table lessons (
  content_item_id          bigint primary key,
  type                     text not null default 'lesson' check (type = 'lesson'),
  is_practice              boolean not null default false,
  max_points               numeric(8,3) not null default 100 check (max_points > 0 and max_points <= 1000),
  pass_points              numeric(8,3),
  scoring                  text not null default 'custom' check (scoring in ('simple','custom')),
  max_tries                smallint not null default 1 check (max_tries between 1 and 10),
  min_questions            smallint not null default 0 check (min_questions between 0 and 100),
  retakes_allowed          boolean not null default false,
  max_retakes              smallint check (max_retakes between 1 and 100),
  retake_grade             text not null default 'mean' check (retake_grade in ('highest','mean')),
  show_progress            boolean not null default false,
  show_running_score       boolean not null default false,
  show_default_feedback    boolean not null default false,
  show_menu                boolean not null default false,
  menu_min_percent         smallint not null default 0 check (menu_min_percent between 0 and 100),
  allow_review_on_wrong    boolean not null default false,
  anonymous_essay_marking  boolean not null default false,
  opens_at                 timestamptz,
  closes_at                timestamptz,
  time_limit_seconds       integer check (time_limit_seconds between 60 and 86400),
  password_hash            text,
  password_version         integer not null default 1,
  media_file_id            uuid references files(id) on delete set null,
  validation_errors        integer not null default 0,     -- from FR-011, 0 required to publish
  created_at               timestamptz not null default now(),
  updated_at               timestamptz not null default now(),
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade,
  check (closes_at is null or opens_at is null or closes_at > opens_at),
  check (pass_points is null or pass_points <= max_points),
  check (retakes_allowed or max_retakes is null)
);
create index lessons_closes_at on lessons (closes_at) where closes_at is not null;

create table lesson_pages (
  id                    bigint generated always as identity primary key,
  lesson_id             bigint not null references lessons(content_item_id) on delete cascade,
  position              integer not null,
  kind                  text not null check (kind in ('content','question','cluster_start','cluster_end','branch_end')),
  title                 text not null check (char_length(title) between 1 and 255),
  body                  text,                                   -- content pages, sanitised HTML
  buttons_vertical      boolean not null default false,
  show_in_menu          boolean not null default false,
  question_version_id   bigint references question_versions(id) on delete restrict,
  is_hidden             boolean not null default false,
  created_at            timestamptz not null default now(),
  updated_at            timestamptz not null default now(),
  unique (lesson_id, position) deferrable initially deferred,
  unique (id, lesson_id),
  check ((kind = 'question') = (question_version_id is not null)),
  check (kind = 'content' or body is null)
);
create index on lesson_pages (question_version_id) where question_version_id is not null;

create table lesson_page_buttons (                 -- content pages
  id               bigint generated always as identity primary key,
  page_id          bigint not null references lesson_pages(id) on delete cascade,
  position         smallint not null check (position between 1 and 10),
  label            text not null check (char_length(label) between 1 and 100),
  jump_kind        text not null check (jump_kind in ('this_page','next_page','previous_page','end_of_lesson','page','unseen_in_branch','random_in_branch','cluster_next')),
  jump_page_id     bigint references lesson_pages(id) on delete set null,
  unique (page_id, position),
  check (jump_kind = 'page' or jump_page_id is null)   -- kind 'page' with null target = broken jump after delete (FR-011)
);

create table lesson_answer_rules (                 -- question pages
  id               bigint generated always as identity primary key,
  page_id          bigint not null references lesson_pages(id) on delete cascade,
  answer_key       text not null,                   -- 030 answer id, 'correct', 'incorrect', 'any_other' or 'any'
  score            numeric(6,2) not null default 0 check (score between -100 and 100),
  response         text,                            -- sanitised HTML
  jump_kind        text not null check (jump_kind in ('this_page','next_page','previous_page','end_of_lesson','page','unseen_in_branch','random_in_branch','cluster_next')),
  jump_page_id     bigint references lesson_pages(id) on delete set null,
  unique (page_id, answer_key),
  check (jump_kind = 'page' or jump_page_id is null)
);

create table lesson_retakes (
  id                     bigint generated always as identity primary key,
  lesson_id              bigint not null references lessons(content_item_id) on delete cascade,
  user_id                bigint not null references users(id) on delete restrict,
  number                 smallint not null check (number >= 1),
  status                 text not null default 'in_progress'
                         check (status in ('in_progress','finished','out_of_time','awaiting_marking','graded','ungraded')),
  current_page_id        bigint references lesson_pages(id) on delete set null,
  branch_stack           bigint[] not null default '{}',    -- content page ids for branch_end returns
  started_at             timestamptz not null default now(),
  deadline_at            timestamptz,
  last_activity_at       timestamptz not null default now(),
  ended_at               timestamptz,
  password_version       integer,                           -- unlock (FR-036)
  earned                 numeric(10,5),
  possible               numeric(10,5),
  percent                numeric(8,5) check (percent between 0 and 100),
  pending_manual_points  numeric(10,5) not null default 0,
  unique (lesson_id, user_id, number)
);
create unique index lesson_retakes_one_open on lesson_retakes (lesson_id, user_id) where status = 'in_progress';
create index lesson_retakes_due on lesson_retakes (deadline_at) where status = 'in_progress' and deadline_at is not null;

create table lesson_tries (
  id                bigint generated always as identity primary key,
  retake_id         bigint not null references lesson_retakes(id) on delete cascade,
  page_id           bigint not null references lesson_pages(id) on delete restrict,
  view_token        uuid not null unique,               -- idempotency (FR-016)
  try_number        smallint not null check (try_number between 1 and 10),
  response          jsonb not null,                      -- normalised student answer per 030 type; justified: shape varies by type
  answer_key        text,                                -- matched rule key
  is_correct        boolean not null,
  rule_score        numeric(6,2),
  essay_text        text,
  marked_points     numeric(6,2),
  marker_comment    text,
  marked_by         bigint references users(id) on delete set null,
  marked_at         timestamptz,
  created_at        timestamptz not null default now(),
  unique (retake_id, page_id, try_number)
);
create index lesson_tries_to_mark on lesson_tries (page_id, created_at) where essay_text is not null and marked_at is null;

create table lesson_page_visits (                -- content pages and button presses
  id            bigint generated always as identity primary key,
  retake_id     bigint not null references lesson_retakes(id) on delete cascade,
  page_id       bigint not null references lesson_pages(id) on delete restrict,
  button_id     bigint references lesson_page_buttons(id) on delete set null,
  created_at    timestamptz not null default now()
);
create index on lesson_page_visits (retake_id, created_at);

create table lesson_overrides (
  id                  bigint generated always as identity primary key,
  lesson_id           bigint not null references lessons(content_item_id) on delete cascade,
  user_id             bigint references users(id) on delete cascade,
  group_id            bigint references course_groups(id) on delete cascade,
  opens_at            timestamptz,
  closes_at           timestamptz,
  time_limit_seconds  integer check (time_limit_seconds between 60 and 86400),
  max_tries           smallint check (max_tries between 1 and 10),
  retakes_allowed     boolean,
  max_retakes         smallint check (max_retakes between 1 and 100),
  password_hash       text,
  created_by          bigint references users(id) on delete set null,
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now(),
  check (num_nonnulls(user_id, group_id) = 1),
  check (closes_at is null or opens_at is null or closes_at > opens_at)
);
create unique index lesson_overrides_user on lesson_overrides (lesson_id, user_id) where user_id is not null;
create unique index lesson_overrides_group on lesson_overrides (lesson_id, group_id) where group_id is not null;
```

Notes:
- Time spent comes from retake rows (`ended_at` or `last_activity_at` minus `started_at`); Moodle's separate `lesson_timer` table is not needed.
- `question_versions` FK is RESTRICT, so a version used by a lesson cannot be deleted (matches 030's rule for quizzes); 030's `first_used_at` must be set when a lesson try first uses a version.
- Models and Query Builders: `Lesson`, `LessonPage` (`LessonPageQuery::ordered()`), `LessonRetake` (`LessonRetakeQuery::open()`, `dueForSweep()`), `LessonTry` (`toMark()`). Actions: `CreateLesson`, `SaveLessonPage`, `MoveLessonPage`, `ValidateLesson`, `StartLessonRetake`, `ShowLessonPage`, `SubmitLessonAnswer`, `PressLessonButton`, `ResolveLessonJump`, `EndLessonRetake`, `GradeLessonRetake`, `MarkLessonEssay`, `SaveLessonOverride`, `ResolveLessonAccess`, `SweepExpiredLessonRetakes`. DTOs: `LessonSettingsData`, `LessonPageData`, `AnswerRuleData`, `JumpData`, `LessonAccessData`.

```mermaid
erDiagram
    content_items ||--|| lessons : "type lesson"
    lessons ||--o{ lesson_pages : "ordered by position"
    question_versions ||--o{ lesson_pages : "question page uses"
    lesson_pages ||--o{ lesson_page_buttons : "content buttons"
    lesson_pages ||--o{ lesson_answer_rules : "question rules"
    lessons ||--o{ lesson_retakes : "per student"
    lesson_retakes ||--o{ lesson_tries : answers
    lesson_retakes ||--o{ lesson_page_visits : visits
    lessons ||--o{ lesson_overrides : overrides
```

## Events, notifications and audit

| Domain event | Fired by | Notification (050) | Audit key (060) |
| --- | --- | --- | --- |
| `LessonRetakeStarted` | StartLessonRetake | none | activity log `lesson.retake.started` |
| `LessonAnswerSubmitted` | SubmitLessonAnswer | none | activity log `lesson.try.recorded` (page, key, correct) |
| `LessonRetakeEnded` | EndLessonRetake, sweeper | student in-app when ended by the sweeper ("Time ran out in Chest pain case; your score is 40%") | `lesson.retake.ended` (status, percent) |
| `LessonEssaySubmitted` | SubmitLessonAnswer (essay) | graders: one in-app digest per lesson per hour (`lesson.essays_to_mark`, low) | activity log |
| `LessonEssayMarked` | MarkLessonEssay | student in-app, push, email (`lesson.essay_marked`), subject to grade release (040) | `grade_events` row (040) and `lesson.essay.marked` (points, comment hash) |
| `LessonOverrideSaved` / `Deleted` | SaveLessonOverride | affected student(s) in-app with the new dates | `lesson.override.saved` / `.deleted` |
| `LessonPageChanged` | SaveLessonPage, MoveLessonPage | none | activity log `lesson.page.changed` |

Moodle: 21 events (`lesson_started`, `lesson_ended`, `question_answered`, `essay_assessed`, overrides, page changes) and one message provider, `graded_essay` (`db/messages.php`).

## Interface notes

- Student view: one page at a time in the reading width; progress bar at the top when on; timer chip (server deadline, Western digits) when timed; buttons full width on phones; answer form reuses 033's question renderers so questions look the same as in quizzes.
- Teacher editor: a list of pages with kind icons and indented cluster blocks; each page shows its jumps as chips ("Morphine → Morphine risks"); a "Map" view draws the jump graph (Mermaid-like, read-only) to spot unreachable pages; validation panel lists errors and warnings with links.
- Classic: editor list in the main column and the page menu in the left sidebar. Modern: two-pane editor (list left, page form right in LTR; mirrored in RTL), command palette entries "Add content page" and "Add question page".
- Locales kmr-Arab, ckb, kmr, ar, en; jump chips and arrows mirror in RTL (use logical arrow icons).
- Reports: tables with sticky first column; page statistics as horizontal bars with numbers (not colour only).

## Performance and Octane notes

- Showing a page: at most 4 queries (retake row, page with buttons or rules, question version when a question page, effective access cached per user and lesson for 60 s in Redis); jump resolution for clusters and branches uses one query for the retake's answered page ids.
- Submitting an answer: one transaction with a `select ... for update` on the retake row (serialises double submits and multiple tabs), insert try, update retake position.
- Grading a retake: 2 queries (tries for the retake, rules for those pages), computed in PHP.
- The sweeper runs every minute on the `default` queue, in batches of 500 due retakes; lessons never use the `exam` queue.
- Effective access (overrides) is computed by one query joining user and group overrides for the user, not per group.
- No request state in static properties; the random source for clusters is injected (seedable in Pest).
- Moodle comparison: `get_next_page()` in flash-card mode runs one `count_records` per page in a loop; `calculate_progress()` and `cluster_jump()` reload all pages per request; retake number is re-counted on every request.

## Edge cases

- Teacher edits rules while students are mid-retake: new tries use the new rules; recorded tries keep their stored `answer_key`, `is_correct` and `rule_score`, so finished grades do not change unless the teacher runs "Recalculate grades" (audited, shows a dry-run diff first, like 034's regrade).
- Page hidden while a student is on it: their next jump treats it as `next_page`; the page they are on still accepts the answer.
- Jump target deleted: target becomes null; FR-011 marks the lesson invalid for new retakes; open retakes that hit the broken jump go to `next_page` and the teacher is notified once.
- Cycle without an exit (A jumps to B, B jumps to A, no end): FR-011 warns "Pages 4 and 7 form a loop with no way out"; students can still leave with "Exit lesson" (retake stays in progress until close or deadline).
- Student removed from the course mid-retake: retake stays; the sweeper closes it at the close date.
- Override added after a retake started: the deadline is recomputed on the next request if the override is more generous; never shortened for a running retake.
- Essay re-marked after grades were finalised (041): refused while the course gradebook is finalised, as for other activities.
- Two tabs submitting the same page: row lock and view token make the second a replay.
- Matching question with partial credit in custom scoring: rule `correct` applies only when all pairs are right; otherwise `incorrect` (Moodle parity: `matching.php` checks all pairs for the correct jump).

## Out of scope for v1

Whole feature (not planned). Inside this spec, also out:
- "Allow student review" (`modattempts`: going back through a finished retake and changing answers).
- Flash-card mode, slideshow, popup media window, offline attempts, dependency on another lesson.
- Teacher regular expressions in short-answer pages.
- Importing questions into lesson pages from PowerPoint (`import.php` supports question formats only; Kani uses 031 into the bank first).
- Scale grades.

## Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `lesson` | `content_items` (type lesson) + `lessons`; `practice`, `custom` to `scoring`, `maxattempts` to `max_tries`, `minquestions`, `retake`, `usemaxgrade` 1/0 to `highest`/`mean`, `grade` (scale grades imported as points 0 to 100, flagged), `available`/`deadline`/`timelimit`; plain or MD5 `password` re-hashed (MD5 values cannot be recovered: password cleared and teacher notified); `slideshow`, `mediafile` popup, `nextpagedefault`, `maxpages`, `dependency`, `conditions`, `allowofflineattempts` dropped (reported) |
| `lesson_pages` | `lesson_pages` ordered by walking `prevpageid`/`nextpageid` from the page with `prevpageid = 0` (cycles or orphans reported and appended); `qtype` 20 branchtable to content, 21 endofbranch to branch_end, 30 cluster to cluster_start, 31 endofcluster to cluster_end; question qtypes (1 shortanswer, 2 truefalse, 3 multichoice, 5 matching, 8 numerical, 10 essay) create a question and version in the course bank (030) and a question page |
| `lesson_answers` | for content pages: `lesson_page_buttons` (answer text = label); for question pages: answer becomes a 030 choice or answer, `score` and `response` and `jumpto` become `lesson_answer_rules`; `@#wronganswer#@` becomes `any_other`; `jumpto` 0 / -1 / -40 / -9 / -50 / -60 / -70 / -80 to this_page / next_page / previous_page / end_of_lesson / unseen_in_branch / random_in_branch (also -70) / cluster_next; positive to `page` |
| `lesson_grades` | `lesson_retakes` with status graded, numbered by `completed` order |
| `lesson_attempts` | `lesson_tries` grouped by `retry` into retakes; `useranswer` serialized essay objects parsed into `essay_text`, `marked_points`, `marker_comment` (parsed with a safe parser, never `unserialize`) |
| `lesson_branch` | `lesson_page_visits` |
| `lesson_timer` | used only to set `started_at` and `ended_at` |
| `lesson_overrides` | `lesson_overrides` (passwords re-hashed) |

## Open questions

1. Is there any department that builds branching lessons today (likely medicine or nursing)? If not, keep "not planned" and rely on H5P Branching Scenario.
2. Keep Moodle's simple-scoring formula (every try counts in the denominator), or switch to "1 point per question if right within the allowed tries"? (Guess: keep for import parity, but make the alternative an option if this is ever built.)
3. Should custom scoring's denominator stay "answered questions only" (Moodle) or become "all question pages on the longest path"? (Guess: keep Moodle's, documented.)
4. Is a lesson time limit ever an exam? If yes, it must move to the `exam` queue rules of 033; this spec assumes it is not.

## Changes needed in v1 specs

- **011**: add `lesson` to `content_items.type` CHECK.
- **030**: answers and choices inside `question_versions.content` must carry stable ids (`answer_key`) per version, so lesson rules can reference them; `first_used_at` must also be set by lesson tries; question-type grading must be callable outside a quiz attempt (a `GradeResponse` Action taking a version and a response).
- **033**: question renderers must be reusable outside a quiz attempt (lesson pages).
- **040**: `grade_items.source_type` add `lesson`.
- **002**: add abilities `lesson.manage`, `lesson.manage_overrides`, `lesson.attempt` (participation), `lesson.grade`, `lesson.view_reports`.
- **050**: add types `lesson.essays_to_mark` (low, hourly digest), `lesson.essay_marked`, `lesson.retake_closed`.
- **013**: completion conditions "reached the end" and "time spent at least N minutes" for lessons.
- **012**: copy handler for lessons (pages, rules, referenced question versions).
