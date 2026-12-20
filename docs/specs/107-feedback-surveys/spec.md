# Feedback surveys and course evaluation

Spec ID: 107 | Status: Draft | Version scope: later | Depends on: 002 (roles and permissions), 003 (enrolment), 004 (groups), 010 (courses and sections, `academic_terms`, `org_units`), 011 (content items), 012 (course copy), 013 (completion), 040 (gradebook), 041 (grade finalise), 050 (notifications), 052 (dashboard and deadlines), 060 (audit log), 062 (reports)

## 1. Summary

Two uses, one engine. (a) A **course survey**: a teacher adds a questionnaire to a course ("How is the lab going?"), named or anonymous, and reads the analysis. (b) A **course evaluation campaign**: the quality assurance office runs one questionnaire across every course of a term in a college or the whole university, students answer it once per course (and optionally once per lecturer), the answers are truly anonymous, and results go to each lecturer, head of department and dean only after a minimum number of responses and after the release rule is met. Question types: single and multiple choice, rating scale (Likert with values), numeric, short and long text, headings and page breaks, with simple conditional questions, templates, analysis and Excel export.

Why later: kani-mapping.md section 3, item 6 ("Choice … and Feedback (course evaluation surveys)"); features 03: "Quality-assurance offices in KRG/Iraq run end-of-semester course evaluations; strong v2 candidate (anonymous, site-wide, per-course results)"; community-demand #11 (Questionnaire plugin on 14,492 sites, number 7). It should come one release after the pilot, before the first full semester on Kani ends, so the end-of-term evaluation can run in Kani rather than on paper or Google Forms.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Builds course surveys, uses templates, sees analysis and named responses (named surveys only), exports; sees own course (and own lecturer) results of a campaign when released |
| assistant | Sees course survey analysis (group-limited); cannot edit unless `assistants_can_edit_content` |
| student | Answers surveys and campaign evaluations, resumes a saved draft, sees published analysis when allowed |
| org_manager (dean, head of department) | Creates campaigns for their unit subtree; sees campaign results for every course and lecturer in the subtree after release; sends reminders |
| org_viewer (quality assurance) | Same read access as org_manager for campaign results in their subtree; may be given campaign management (see Permissions) |
| registrar | Read-only campaign results site-wide |
| site_admin | Everything; manages public templates and site settings (minimum responses, retention) |
| viewer | Read-only course survey analysis (no names) |
| guest | No access in this spec (002 FR-042) |

## 3. User stories

### US-1 Teacher builds a course survey (P1)
As a teacher, I want to add a short questionnaire to my course, so that I learn how students find the labs.

Acceptance scenarios:
1. Given course PHY101, When I add a Survey "Lab feedback, week 4" with a rating question "The lab instructions were clear" (scale 1 Strongly disagree … 5 Strongly agree, required), a single choice "Which lab was hardest?" (Lab 1, Lab 2, Lab 3) and a long text "Any suggestions?" (optional), and set Anonymous = yes, Then a content item of type `survey` is created with 3 questions numbered 1, 2, 3.
2. Given I add a page break after question 2, Then students see 2 pages with Next and Previous buttons.
3. Given I add a heading "About the equipment" (no answer), Then it is not numbered and does not count as a question.
4. Given I save a single choice with 1 option, Then save is refused with "Add at least 2 options".

### US-2 Student answers a survey (P1)
As a student, I want to answer on my phone and continue later if my connection drops, so that I do not lose my answers.

Acceptance scenarios:
1. Given a 2-page survey, When Hana fills page 1 and presses Next, Then her page 1 answers are saved as a draft and page 2 opens.
2. Given her connection drops on page 2 and she returns 3 hours later, Then she resumes on page 2 with page 1 answers kept.
3. Given a required rating question is empty, When she presses Submit, Then submission is refused with "Answer this question" next to it and focus moves there.
4. Given a numeric question with range 0 to 40 ("Hours per week on this course"), When she types 55, Then it is refused with "Enter a number from 0 to 40"; When she types "١٢" (Eastern Arabic digits), Then it is accepted and stored as 12.
5. Given she submits, Then she sees the completion message the teacher wrote, the draft is deleted, and completion "on submit" (013) becomes complete.

### US-3 Anonymous really means anonymous (P1)
As a student, I want to be sure no one, not even the site admin through the app, can see which answers are mine, so that I answer honestly.

Acceptance scenarios:
1. Given an anonymous survey, When Hana submits, Then a response row is stored with no user ID and only the submission date (no time), and a separate participation row records that Hana took part.
2. Given the teacher opens Responses, Then they see "Response 1, Response 2 …" in random order, never names, and the list "Not yet answered" (names) is not shown for anonymous surveys unless the survey is a campaign evaluation and the viewer is org_manager (who may send reminders).
3. Given the audit log, Then the event for Hana's submission records "participated in survey X" with no response ID and no answers.
4. Given the survey form, Then students see the notice "Anonymous: your name is not stored with your answers. Your teacher sees only totals and unsigned answers."
5. Given an anonymous survey has answers, When the teacher tries to switch it to named, Then the setting is read-only with "Anonymous surveys cannot be made named after the first response".

### US-4 Minimum responses before results show (P1)
As a quality assurance officer, I want results hidden until enough students answered, so that no one can guess who wrote what.

Acceptance scenarios:
1. Given the site setting `surveys.min_anonymous_responses = 5` and course CS201 has 4 anonymous responses, When the lecturer opens results, Then they see "4 responses. Results are shown from 5 responses to protect anonymity." and no charts or texts.
2. Given a group filter "Lab B" with 3 responses, Then that slice is hidden the same way, even when the whole course has 40.
3. Given a lecturer slice of a campaign (US-9) with 6 responses, Then results show.

### US-5 Named survey with one or many submissions (P2)
As a teacher, I want named surveys where students can update their answers, or submit several times (weekly check-in), so that I can follow individual students.

Acceptance scenarios:
1. Given a named survey with "Multiple submissions" off, When Diyar submits and later opens it again while open, Then he can "Edit my response" and the stored response is replaced (one response per student).
2. Given a named survey with "Multiple submissions" on, When Diyar submits 3 times, Then 3 responses are stored with times, and the teacher sees all 3 under his name.
3. Given an anonymous survey with "Multiple submissions" off, When Hana tries to open it again after submitting, Then she sees "You have already responded. Thank you." (checked through the participation row).
4. Given "Multiple submissions" has responses, Then the setting is read-only.

### US-6 Analysis (P1)
As a teacher, I want charts and averages per question, so that I see the picture in one minute.

Acceptance scenarios:
1. Given 40 responses to "The lab instructions were clear" with counts 1:2, 2:3, 3:5, 4:18, 5:12, Then the analysis shows a bar per option with count and percent (5.0%, 7.5%, 12.5%, 45.0%, 30.0%), mean 3.88, median 4, standard deviation 1.08 (population), and "40 answered, 0 skipped".
2. Given 3 students skipped an optional rating question, Then mean is over the 37 who answered, and "37 answered, 3 skipped" is shown.
3. Given a multiple choice question where students may tick several, Then percentages are over respondents to that question and the note "Students could pick more than one" is shown.
4. Given a long text question, Then answers are listed (random order for anonymous), 20 per page, with a search box.
5. Given a numeric question, Then count, mean, median, minimum and maximum are shown.

### US-7 Templates (P2)
As a teacher, I want to reuse my survey next term or use the university's standard one, so that I do not rebuild it.

Acceptance scenarios:
1. Given my survey "Lab feedback", When I "Save as template" named "Lab feedback v1" (private), Then it appears in my template list for any course I teach.
2. Given site_admin published the public template "End of course (QA 2027)", When I add a survey from it, Then its questions are copied into my survey (later template changes do not affect mine).
3. Given my survey already has questions, When I apply a template, Then I choose "Add at the end" or "Replace all questions"; "Replace" is refused once the survey has responses.

### US-8 University-wide course evaluation campaign (P1)
As a head of quality assurance in the College of Engineering, I want one evaluation sent to every course of Semester 1, so that every student evaluates every course they took.

Acceptance scenarios:
1. Given org unit "College of Engineering" (42 courses in term "2026-2027 Semester 1", 1,850 students), When I create a campaign from template "End of course (QA 2027)", target = that unit and term, opens 2027-01-10 08:00, closes 2027-01-24 23:59, Then the preview shows "42 courses, 1,850 students, 6,930 expected course evaluations" and lists courses with fewer than 5 active students as "Results will not be shown (fewer than 5 students)".
2. When the campaign opens, Then each of the 42 courses shows an evaluation card for students, students get one notification "Course evaluation is open: 4 courses to evaluate" (in-app, push, email), and "Due soon" lists each course evaluation.
3. Given Hana is a student in 5 of these courses, Then her dashboard shows "Course evaluations: 0 of 5 done" with a link to each.
4. Given a course is excluded from the campaign by the QA head (for example a thesis course), Then its students do not see it.
5. Given a course is added to the term after the campaign opened, Then it is included automatically when it matches the target, unless "Freeze targets at opening" is on.

### US-9 Evaluate each lecturer (P2)
As a QA head, I want students to rate each lecturer of a course separately, so that co-taught courses give fair results.

Acceptance scenarios:
1. Given the campaign template has a section "About the lecturer" marked "Repeat for each lecturer", and course CS301 has 2 teachers (Dr. Azad, Dr. Sara), When Hana answers, Then that section appears twice, headed "Dr. Azad" and "Dr. Sara".
2. Then results show a slice per lecturer; Dr. Azad sees his slice and the course-wide questions, not Dr. Sara's slice.
3. Given an assistant is not a teacher of the course, Then no lecturer section is created for them (only course role `teacher`), unless the campaign option "Include assistants" is on.

### US-10 Results release rules (P1)
As a dean, I want lecturers to see evaluations only after final grades are approved, so that no student fears a lower mark.

Acceptance scenarios:
1. Given release rule "After grades are finalised", campaign closed 2027-01-24 and CS201's grade submission finalised 2027-01-28 (041), Then Dr. Azad gets "Course evaluation results for CS201 are available" on 2027-01-28 and can open them; CS305, not finalised yet, stays hidden from its lecturer.
2. Given release rule "Manual", Then results appear to lecturers only after the QA head presses "Release to lecturers" (all or selected courses).
3. Given any rule, Then org_manager and org_viewer of the unit see results from the campaign close date, subject to the minimum response rule.

### US-11 Dean's comparison view (P2)
As a dean, I want to compare course and lecturer averages across my college, so that I can spot problems and good practice.

Acceptance scenarios:
1. Given 42 courses closed, When I open "Compare", Then I see one row per course (and per lecturer when US-9 is used) with response count, response rate, and the mean of each rating question and an overall mean of all rating questions, sortable, with slices under the minimum shown as "Not enough responses".
2. Given I click a department filter "Software Engineering", Then only its 12 courses show, plus the department mean.
3. When I export, Then an XLSX with the same table downloads (062 export rules).

### US-12 Reminders to non-respondents (P2)
As a QA head, I want to remind students who have not evaluated yet, without learning their answers, so that response rates go up.

Acceptance scenarios:
1. Given the campaign is open with a 38% response rate, When I press "Send reminder", Then each student with at least one course still to evaluate gets one notification listing those courses; students who finished get nothing.
2. Given an automatic reminder setting "3 days before close", Then that reminder is sent once on 2027-01-21 08:00.
3. Given a lecturer views their course, Then they see only the response count and rate, never who has or has not answered an anonymous evaluation.

### US-13 Export (P1)
As a teacher, I want the analysis and raw responses in Excel, so that I can write my course report.

Acceptance scenarios:
1. Given a named survey with 40 responses, When I export "Responses", Then the XLSX has one row per response with student number (text), name, submitted at, and one column per question (multiple choice as option texts joined with ", "; rating as the option value).
2. Given an anonymous survey, Then "Responses" has no identity columns, rows in random order, no times (date only), and the export is refused when there are fewer responses than the minimum.
3. Given "Analysis" export, Then one sheet per question block with counts, percentages and statistics, in the user's locale with Western digits and RTL sheets for `kmr-Arab`, `ckb`, `ar`.

### US-14 Conditional question (P3)
As a teacher, I want "What was the problem?" to show only to students who answered "No" to "Did the equipment work?", so that the survey stays short.

Acceptance scenarios:
1. Given question 4 depends on question 3 = "No" and question 3 is on page 1, question 4 on page 2, When Hana answers "Yes", Then page 2 skips question 4 (and the page if it becomes empty).
2. Given the teacher tries to make question 4 depend on a question on the same page or a later one, Then save is refused with "A question can only depend on a question from an earlier page".
3. Given the teacher renames option "No" to "No, it did not", Then the condition still works (it refers to the option ID).

## 4. Functional requirements

### Survey setup (course surveys)
- FR-001: A course survey MUST be a content item of type `survey` (011) with a 1:1 row in `surveys` where `kind = 'course'`.
- FR-002: Settings and defaults: `is_anonymous` (true), `allow_multiple` (false), `opens_at`, `closes_at` (NULL), `autonumber` (true), `completion_message` (sanitised rich text, NULL), `publish_analysis` (false; students who responded see the analysis), `notify_staff` (false; named surveys only, as a daily digest, FR-047).
- FR-003: `closes_at` MUST be after `opens_at` when both are set.
- FR-004: `is_anonymous` MUST NOT change from true to false once any response exists; false to true MUST be refused too once responses exist (old named responses would be mixed with anonymous ones). `allow_multiple` MUST be read-only once any response exists.

Moodle: `feedback` table defaults `anonymous = 1` (`FEEDBACK_ANONYMOUS_YES`, `FEEDBACK_ANONYMOUS_NO = 2` in `public/mod/feedback/lib.php`), `multiple_submit = 1`, `email_notification = 1`, `autonumbering = 1`. `mod_form.php` freezes `multiple_submit` once `feedback_get_completeds_group_count()` is non-zero, but leaves `anonymous` editable; each response keeps its own `anonymous_response` flag, so `show_entries.php` shows two lists ("Non anonymous entries", "Anonymous entries"). `validation()` only checks `timeclose < timeopen`. Kani differs: anonymity locked once answered, multiple submissions off by default (course evaluations need one per student).

### Questions
- FR-005: Question types MUST be: `heading` (rich text, no answer), `page_break`, `single_choice` (display radio or dropdown), `multiple_choice` (checkboxes, optional `min_selected`, `max_selected`), `rating` (ordered options each with an integer value from -100 to 100, display horizontal scale or vertical list), `numeric` (optional min, max, decimals 0 to 4), `short_text` (max length 1 to 255, default 255), `long_text` (max length 1 to 10,000, default 5,000).
- FR-006: Every answerable question MUST have a prompt (1 to 2,000 characters, sanitised rich text), `required` (default false), an optional `label` (code for export, `^[A-Za-z0-9_-]{1,32}$`, unique in the survey) and a `position`.
- FR-007: Choice and rating questions MUST have 2 to 50 options, each 1 to 500 characters, unique within the question after trim and case folding; options MUST have stable IDs, and answers MUST reference option IDs, never positions.
- FR-008: Rating questions MAY use a shared scale (`survey_scales`) so that several consecutive questions with the same scale render as one grid (statements as rows, scale points as columns) on wide screens and as stacked cards on phones.
- FR-009: Once a survey has responses: adding questions MUST be allowed; deleting a question or option MUST require confirmation "N responses answered this. Their answers to it will be deleted." and MUST be audited; changing a question's type MUST be refused; editing option text MUST be allowed (answers keep the option ID) and audited; changing a rating option's value MUST be allowed only with confirmation "Averages will be recalculated with the new value" and MUST be audited.
- FR-010: Question numbering (when `autonumber`) MUST count only answerable questions, in order, ignoring headings and page breaks.
- FR-011: Conditional display: a question MAY depend on one earlier choice or rating question and one of its option IDs; the controlling question MUST be on an earlier page; chains MAY be several levels deep but MUST NOT form cycles; a hidden question is never required and its answer, if any, MUST NOT be stored.

Moodle: question types are sub-plugins under `public/mod/feedback/item/` (captcha, info, label, multichoice, multichoicerated, numeric, textarea, textfield, plus pagebreak). Options and settings are packed in `feedback_item.presentation` (`r>>>>>a|b|c<<<<<1`, constants `FEEDBACK_MULTICHOICE_TYPE_SEP`, `LINE_SEP`, `ADJUST_SEP` in `item/multichoice/lib.php`) and flags in `options` (`i` ignore empty, `h` hide "not selected"). Answers store the **1-based position** of the option (`create_value()`, `get_analysed()` compares `$value->value == $i`), and `edit.php`/`edit_item.php` allow editing options after responses, so inserting or reordering an option silently moves every old answer to a different option. Conditions compare the option **text** (`compare_value()`: `trim($pres) == $dependvalue`), so renaming an option breaks them; `completion::dependency_has_error()` requires a page break between the two items. `textfield` max length defaults to 255 (`item/textfield/lib.php`). Kani differs: stable option IDs for answers and conditions, typed answer columns instead of one text `value`, and guarded edits after responses.

- FR-012: `info` (Moodle's auto-filled course, category or time) MUST NOT be a question type; the course, term and lecturer of a response are stored as response dimensions (FR-024). `captcha` MUST NOT exist (no guest answering in this spec).

Moodle: `item/info/lib.php` modes `MODE_RESPONSETIME`, `MODE_COURSE`, `MODE_CATEGORY`; response time is hidden for anonymous feedback. `item/captcha/lib.php` is only shown to guests on the site home.

### Answering
- FR-013: A user MAY answer if they are an active student of the course (or of a target course of the campaign, FR-030), the item or campaign is accessible to them (013), the survey is open, and they may submit (FR-015).
- FR-014: Answers MUST be saved as a draft when the student moves between pages and every 30 seconds while typing (debounced), in `survey_drafts` (one per user, survey, target course and, for lecturer sections, kept inside the draft), and MUST be resumable on any device until the survey closes. Drafts MUST be deleted on submit and 7 days after the survey closes.
- FR-015: With `allow_multiple` false a user MUST NOT submit a second response for the same (survey, target course); named surveys MUST offer "Edit my response" instead while open (the response is replaced in place, keeping its ID, `submitted_at` updated, `edited_count` incremented); anonymous surveys MUST show "You have already responded".
- FR-016: Submission MUST validate every visible question: required answered; choice answers are option IDs of that question; multiple choice within min/max; numeric parsed after converting Eastern Arabic (`٠-٩`) and Persian (`۰-۹`) digits and the Arabic decimal separator `٫` to Western form, within range and decimals; text within max length (counted in Unicode characters) and stripped of HTML.
- FR-017: The submit MUST be one transaction: insert the response and answers, insert or update the participation row, delete the draft, fire `SurveyResponseSubmitted`; it MUST be idempotent on a client key (`X-Idempotency-Key`, kept 10 minutes) so a retry after a network drop does not create a second response.
- FR-018: After submit, the student MUST see `completion_message` (or a default "Thank you"), a link back to the course, and the analysis when `publish_analysis` is on and the minimum rule (FR-035) is met.

Moodle: `mod_feedback_completion::save_response_tmp()` writes each page into `feedback_completedtmp`/`feedback_valuetmp`; `save_response()` calls `feedback_save_tmp_values()`, which for a named user with an earlier response deletes all its `feedback_value` rows and reinserts ("only their latest response will be recorded", `multiplesubmit_help`), re-checks dependencies by walking `dependitem` chains, deletes the tmp rows and fires `response_submitted`. `can_submit()` blocks a second response only when `multiple_submit = 0`. `get_resume_page()` returns the first page with unanswered items. Kani keeps the draft-then-submit model with one draft table and adds idempotency and digit normalisation.

### Anonymity
- FR-019: For anonymous surveys, `survey_responses.user_id` MUST be NULL and MUST be enforced by a CHECK constraint (`is_anonymous = (user_id IS NULL)` via a stored copy of the flag).
- FR-020: For anonymous surveys the response MUST store only `submitted_on date` (no time), its primary key MUST be a random UUID (v4), and responses MUST be listed in a stable random order (ordered by the UUID), so that neither the ID nor the time can be matched with participation or audit rows.
- FR-021: Participation (`survey_participations`) MUST record (survey, target course, user, first and last submitted time, count) and MUST NOT reference the response.
- FR-022: Audit and activity log entries for anonymous submissions MUST NOT contain the response ID or any answer; notifications MUST NOT be sent to staff per anonymous submission.
- FR-023: The survey page MUST state the anonymity rule in plain words (US-3.4), and the privacy page (061) MUST say that database administrators with direct server access could in theory correlate rows by physical order or database logs, while no Kani screen, export or API can.

Moodle: anonymous responses keep the real `userid` in `feedback_completed` (needed for `feedback_is_already_submitted()` and group analysis, which joins `fbc.userid = gm.userid` in `feedback_get_group_values()`), keep a precise `timemodified`, and `\mod_feedback\event\response_submitted::create_from_record()` logs `relateduserid` and `objectid` = the response ID, so anyone with log access can link a student to their "anonymous" answers. `feedback_send_email_anonym()` emails teachers on each anonymous submission, which also leaks timing. Anonymous answers are only shuffled for display (`shuffle($values)` and `shuffle_anonym_responses()` assigning `random_response`). Kani differs: identity is never stored with anonymous answers.

### Response dimensions
- FR-024: Each response MUST store `course_id` (the course it was given for), and for campaigns `campaign_target_id`; answers to a lecturer section MUST store `lecturer_user_id`. For course surveys in group mode the response MUST store `group_ids` (the groups of the student in the activity's group set at submit time, as `bigint[]`) only for named surveys; anonymous responses MUST NOT store group IDs when the group has fewer than `min_anonymous_responses` members (the group filter then hides that group, FR-035).

Moodle: `feedback_completed.courseid` and `feedback_value.course_id` record the course for site feedback mapped to courses (`feedback_sitecourse_map`). Group analysis is done live via `groups_members`, so it reflects current membership, not membership at answer time.

### Campaigns (course evaluation)
- FR-025: A campaign MUST be a `surveys` row with `kind = 'campaign'`, owned by an org unit (`owner_unit_id`), with a term (`term_id`), questions (usually from a public template), `opens_at` and `closes_at` (both required), and is always anonymous and single-submission per (student, course).
- FR-026: Targeting MUST select courses by: org unit subtree (`courses.org_unit_id` path under the owner or chosen units), term, optional course code pattern, optional minimum active students; teachers of targeted courses and the QA head MAY see the list; the QA head MAY exclude or add individual courses. The resolved list MUST be stored in `survey_campaign_targets` (one row per course).
- FR-027: With `freeze_targets` false (default), a scheduled job (every hour while open) MUST add newly matching courses and mark targets whose course no longer matches as `withdrawn` (responses kept, no new answers); with `freeze_targets` true, the list is fixed at opening.
- FR-028: The campaign MUST appear inside each target course as a pinned card at the top of the course page for students (not as a content item the teacher can edit or hide), and in 052 "Due soon" as kind `evaluation_close`.
- FR-029: A campaign MAY mark sections (between two headings) as "repeat for each lecturer"; lecturers are course members with role `teacher` and status active at the time the student opens the form (and assistants when `include_assistants`). Each repetition is headed by the lecturer's display name.
- FR-030: A student MAY evaluate a target course if they are an active student member of it at answer time; students who joined the course after `opens_at` MAY answer; suspended or removed members MUST NOT.
- FR-031: Teachers of a target course MUST NOT be able to edit, hide or delete the campaign card or its questions, and MUST NOT see who has answered.
- FR-032: Campaign results release to lecturers MUST follow `release_rule`: `after_close`, `after_grades_finalised` (per course: closed AND the course's 041 grade submission for the main round is `finalised`), or `manual` (QA head releases all or selected targets). Org-level viewers MUST see results after close regardless of the rule.
- FR-033: A campaign MUST NOT be deletable once it has responses; it MAY be archived (hidden from lists, results kept for `surveys.retention_years`, default 5).

Moodle: site-level feedback lives on the front page (`course = SITEID`); `feedback_sitecourse_map` limits which courses it is offered in (no mapping = every course, `check_course_is_mapped()`), `feedback_get_feedbacks_from_sitecourse_map()` lists it in courses (through `block_feedback`), responses carry `courseid`, and `analysis_course.php` shows per-course results. Mapping requires `mod/feedback:mapcourse` (manager only) and is a manual course picker with no term, org unit or rule (`mapcourse.php`, "TODO MDL-53574 add events"). Per-course results are visible to holders of `mod/feedback:viewreports` on the front-page module, or to anyone when `publish_stats` is on; course teachers have no own-course-only view. `analysis_course.php` ranks courses by `SUM(value)/COUNT(value)` of the raw stored value, which for rated multiple choice is the option position, not its rating value. There is no per-lecturer evaluation and no release rule. Kani differs: rule-based targets by term and org unit, per-lecturer sections, release rules linked to grade finalisation, correct averages from option values.

### Analysis and results
- FR-034: Analysis MUST be computed per slice: whole survey, course (campaigns), lecturer (lecturer sections), group (course surveys), org unit (campaigns). For each question: answered count, skipped count (respondents who saw the question but left it empty; hidden-by-condition counts separately as "not shown"), per option count and percent over answered count; rating: mean and standard deviation (population, n) of option values, median, distribution; numeric: count, mean, median, min, max, standard deviation; text: list of answers.
- FR-035: For anonymous surveys, any slice with fewer than `min_anonymous_responses` responses (site setting, default 5, minimum 3, maximum 50) MUST show only the response count and the message of US-4; this applies to every screen, export and API, and to the "Compare" table.
- FR-036: Free-text answers of anonymous surveys MUST be shown in random order, never with times or dimensions other than the slice.
- FR-037: The overall mean of a response set MUST be the mean of all answered rating questions' values on scales with the same value range (questions on other ranges are reported separately); the "Compare" table MUST show response rate = responses / active students of the course at close (or now while open).
- FR-038: Students MAY see the analysis of a course survey only when `publish_analysis` is true, they have responded, and the minimum rule is met; campaign analysis MUST NOT be shown to students.
- FR-039: Named surveys MUST offer a responses list (name, student number, submitted at, edited count) and a per-response view; staff with `survey.manage` MAY delete a response (confirmation, audited); deleting a response MUST make completion incomplete for that student only.

Moodle: `analysis.php` hides group results when an anonymous group has fewer than `FEEDBACK_MIN_ANONYMOUS_COUNT_IN_GROUP` (2) responses, but applies no minimum to the whole activity or to a course slice. `item/multichoicerated/lib.php` `get_analysed()` computes each option's `avg` as `weight * count / count($values)` and sums them; when "ignore empty" is off, empty answers (value 0) are in `count($values)`, lowering the mean. `item/numeric/lib.php` averages numeric values only. `show_nonrespondents.php` works only for named feedback in courses and lets holders of `moodle/course:bulkmessaging` message non-respondents. `show_entries.php` requires `mod/feedback:deletesubmissions` to delete. Kani differs: a minimum of 5 on every slice, skipped answers excluded from means, medians and standard deviations added.

### Templates
- FR-040: A template MUST be a reusable question set with owner scope `private` (owner user), `org_unit` (shared in a unit subtree, created by org_manager or org_viewer with campaign rights) or `public` (site-wide, created by site_admin); name 1 to 255 characters, unique per owner scope.
- FR-041: Applying a template MUST copy its questions, options, scales and conditions into the survey (remapping IDs), appended or replacing (replace only without responses); later template edits MUST NOT change surveys built from it; the survey stores `template_id` and `template_version` for reference.
- FR-042: A template used by a campaign MUST be versioned: editing a template that a campaign used creates a new version; old campaigns keep their own copy anyway (FR-041).
- FR-043: Surveys and templates MUST be exportable and importable as Kani JSON (`kani-survey-v1`), and importable from Moodle Feedback XML (`export.php` format, section 14).

Moodle: `feedback_template` (`course`, `ispublic`, `name`) stores items in `feedback_item` with `template` set; `feedback_save_as_template()` copies items and files and remaps `dependitem`; `feedback_items_from_template()` appends or deletes old items (`delete_old_items`, `append_new_items`); public templates need `mod/feedback:createpublictemplate` at system level. Kani adds org-unit templates (a college's QA form).

### Reminders, notifications and completion
- FR-044: Course survey: when it opens, students MAY be notified (teacher option `notify_on_open`, default false); 48 hours before close, students with no participation get one reminder (type `survey.closing_soon`).
- FR-045: Campaign: at open, each target student gets one aggregated notification listing their courses (type `evaluation.opened`, in-app + push + email); manual reminders (US-12) at most once per 24 hours per campaign; an optional automatic reminder N days before close (default 3).
- FR-046: Reminders MUST be computed from participation rows only and MUST NOT reveal to the sender who has or has not answered an anonymous campaign; the sender sees counts only.
- FR-047: Named course surveys with `notify_staff` MUST send teachers one daily digest ("5 new responses to Lab feedback"), never per submission.
- FR-048: Completion (013) MUST offer `complete_on_view` and `complete_on_submit` for course surveys (default auto, on submit). Campaign cards are not content items and do not affect course progress.
- FR-049: Course copy (012) MUST copy course surveys with questions, never responses, drafts or participations; `opens_at`, `closes_at` registered in `DateShiftRegistry`. Course reset MUST offer "Delete survey responses" (default on) for course surveys only; campaign data is never deleted by a course reset.

Moodle: `feedback_set_events()` creates open/close calendar events; `mod_feedback_core_calendar_provide_event_action()` hides the action after submission; `custom_completion.php` supports `completionsubmit`; `feedback_send_email()` messages holders of `mod/feedback:receivemail` (teacher, editingteacher) for each named submission, limited to their groups in separate mode; `feedback_reset_userdata()` deletes responses.

## 5. Business rules and calculations

### 5.1 Survey state

```mermaid
stateDiagram-v2
    [*] --> Draft: created (no opens_at reached, or hidden)
    Draft --> Open: opens_at reached and visible
    Open --> Closed: closes_at reached
    Closed --> Open: teacher extends closes_at
    Closed --> Archived: campaign archived (campaign only)
    Archived --> [*]
```

Edits to questions follow FR-009 in every state. Campaign targets have their own state: `active`, `excluded` (by QA head), `withdrawn` (no longer matches).

### 5.2 Student response state (per survey, target course)

| State | Condition | What the student sees |
| --- | --- | --- |
| not_started | no draft, no participation | "Start" |
| in_progress | draft exists | "Continue (page 2 of 3)" |
| submitted | participation exists, `allow_multiple` false | "Responded" (+ "Edit my response" for named, open surveys) |
| submitted_multiple | participation count >= 1, `allow_multiple` true | "Respond again" |

### 5.3 Statistics (per question, per slice, n = answered count)

- `percent(option) = round(count(option) / n * 100, 1)`; multiple choice: n = respondents who ticked at least one option.
- Rating: values `v_i` of chosen options. `mean = Σv_i / n`; `sd = sqrt(Σ(v_i - mean)² / n)`; `median` = middle value (mean of the two middle values when n is even). Shown with 2 decimals, Western digits.
- Example (US-6.1): values 1×2, 2×3, 3×5, 4×18, 5×12; n = 40; Σ = 2+6+15+72+60 = 155; mean = 3.875 → 3.88; Σ(v−mean)² = 2(2.875²)+3(1.875²)+5(0.875²)+18(0.125²)+12(1.125²) = 16.531+10.547+3.828+0.281+15.188 = 46.375; sd = sqrt(46.375 / 40) = 1.077 → 1.08 (population standard deviation, `stddev_pop`; the sample value would be 1.09).
- Overall mean (FR-037): mean of the per-response means of answered rating questions on the main value range, then mean over responses.
- Response rate: `responses / expected`, expected = active students of the course at close (campaign target) or at the time of viewing (open).

### 5.4 Minimum response rule

```
visible(slice) = not survey.is_anonymous or count(responses in slice) >= setting('surveys.min_anonymous_responses')
```

Applied before any statistic, list or export of the slice. "Compare" rows that fail show "Not enough responses"; unit means still include all responses of the unit, because the unit slice passes its own count check.

### 5.5 Release (campaign, per target and viewer)

| Viewer | Rule | Visible when |
| --- | --- | --- |
| org_manager, org_viewer, registrar, site_admin in scope | any | `now >= closes_at` and FR-035 |
| course teacher (course-wide part) | after_close | `now >= closes_at` |
| course teacher | after_grades_finalised | `now >= closes_at` and 041 status of the course's main-round grade submission is `finalised` (or `superseded` by a later finalised one) |
| course teacher | manual | `released_at` of the target is set |
| lecturer slice | same as course teacher, own slice only | |

### 5.6 Time rules

`timestamptz` throughout, shown in the user's time zone (default Asia/Baghdad). Open: `opens_at IS NULL OR now() >= opens_at`; closed: `closes_at IS NOT NULL AND now() >= closes_at`. A submit started before close and arriving up to 120 seconds after close MUST be accepted if the draft was saved before close (grace for slow phones), otherwise refused with "This survey closed at 23:59".

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit, delete course survey | teacher; assistant when `assistants_can_edit_content` | course |
| Answer course survey | student (active) | own |
| View course survey analysis | teacher, assistant (G), viewer, org_manager, org_viewer, registrar, site_admin | course / org unit / site |
| View named responses with identities | teacher, assistant (G), org_manager, registrar, site_admin | course / org unit / site |
| Delete a response (named surveys) | teacher, site_admin | course / site |
| Export analysis and responses | teacher, assistant (G), org_manager, org_viewer (analysis only), registrar, site_admin | course / org unit / site |
| Create and manage private templates | teacher | own |
| Create org-unit templates | org_manager; org_viewer with campaign rights | org unit |
| Create public templates | site_admin | site |
| Create, edit, open, close, archive campaigns | org_manager; org_viewer when the unit setting `qa_manages_campaigns` is true; site_admin | org unit / site |
| Answer campaign evaluation | student (active in target course) | own |
| View campaign results, all targets in scope | org_manager, org_viewer, registrar, site_admin | org unit / site |
| View campaign results for own course / own lecturer slice | teacher (after release) | course / own |
| Send campaign reminders | campaign managers | org unit / site |
| Set minimum responses, retention | site_admin | site |

New abilities for 002: `survey.answer` (student), `survey.view_analysis`, `survey.view_identities`, `survey.manage_responses`, `survey.export`, `survey.manage_templates_unit`, `survey.manage_templates_public`, `evaluation.manage` (org_manager, site_admin; org_viewer by unit switch), `evaluation.view_results` (org_manager, org_viewer, registrar, site_admin), `evaluation.view_own_results` (teacher). Course survey editing follows `course.edit_content`.

Moodle: `public/mod/feedback/db/access.php`: `complete` (student, frontpage), `viewanalysepage` (student, editingteacher, manager), `viewreports` (teacher, editingteacher, manager), `deletesubmissions`, `edititems`, `createprivatetemplate`, `createpublictemplate`, `deletetemplate` (editingteacher, manager), `mapcourse` (manager), `receivemail` (teacher, editingteacher). Kani differs: org-level roles run campaigns; course teachers see their own campaign results only after release.

## 7. Data model

### `content_items` (011)

Add `'survey'` to the `type` CHECK.

### `surveys`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| kind | text NOT NULL | CHECK IN ('course','campaign') |
| content_item_id | bigint NULL UNIQUE | FK content_items(id) ON DELETE CASCADE; CHECK ((kind = 'course') = (content_item_id IS NOT NULL)) |
| course_id | bigint NULL | FK courses(id) ON DELETE CASCADE; required for kind course |
| owner_unit_id | bigint NULL | FK org_units(id) ON DELETE RESTRICT; required for kind campaign |
| term_id | bigint NULL | FK academic_terms(id) ON DELETE RESTRICT; required for kind campaign |
| title | jsonb NULL | campaign titles in 5 locales `{"kmr-Arab","ckb","kmr","ar","en"}` (shown to students of many courses); course surveys use `content_items.title` |
| intro | text NULL | sanitised HTML (campaigns) |
| is_anonymous | boolean NOT NULL DEFAULT true | CHECK (kind = 'course' OR is_anonymous) |
| allow_multiple | boolean NOT NULL DEFAULT false | CHECK (kind = 'course' OR NOT allow_multiple) |
| opens_at, closes_at | timestamptz NULL | CHECK (kind = 'course' OR (opens_at IS NOT NULL AND closes_at IS NOT NULL)); CHECK (closes_at IS NULL OR opens_at IS NULL OR closes_at > opens_at) |
| autonumber | boolean NOT NULL DEFAULT true | |
| completion_message | text NULL | sanitised HTML |
| publish_analysis | boolean NOT NULL DEFAULT false | CHECK (kind = 'course' OR NOT publish_analysis) |
| notify_staff | boolean NOT NULL DEFAULT false | CHECK (NOT (notify_staff AND is_anonymous)) |
| notify_on_open | boolean NOT NULL DEFAULT false | |
| group_mode | text NOT NULL DEFAULT 'none' | CHECK IN ('none','separate','visible') |
| grouping_id | bigint NULL | FK course_groupings(id) ON DELETE SET NULL |
| release_rule | text NULL | CHECK IN ('after_close','after_grades_finalised','manual'); required for campaigns |
| freeze_targets | boolean NOT NULL DEFAULT false | |
| include_assistants | boolean NOT NULL DEFAULT false | |
| target_filter | jsonb NULL | campaigns: `{unit_ids:[…], code_pattern:"…", min_students:5}`; JSONB because it is a small filter document read only by the resolver |
| auto_reminder_days | smallint NULL | CHECK BETWEEN 1 AND 14 |
| last_manual_reminder_at | timestamptz NULL | |
| auto_reminder_sent_at, close_reminder_sent_at | timestamptz NULL | |
| template_id | bigint NULL | FK survey_templates(id) ON DELETE SET NULL |
| template_version | integer NULL | |
| response_count | integer NOT NULL DEFAULT 0 | maintained by the submit Action (display only) |
| archived_at | timestamptz NULL | |
| created_by | bigint NULL | FK users(id) ON DELETE SET NULL |
| created_at, updated_at | timestamptz NOT NULL | |

Indexes: (course_id) WHERE kind = 'course'; (owner_unit_id, term_id) WHERE kind = 'campaign'; (closes_at) WHERE archived_at IS NULL.

### `survey_templates`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| scope | text NOT NULL | CHECK IN ('private','org_unit','public') |
| owner_user_id | bigint NULL | FK users(id) ON DELETE CASCADE; required for private |
| owner_unit_id | bigint NULL | FK org_units(id) ON DELETE CASCADE; required for org_unit |
| name | varchar(255) NOT NULL | |
| version | integer NOT NULL DEFAULT 1 | |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE (scope, owner_user_id, owner_unit_id, lower(name)) NULLS NOT DISTINCT. CHECK on owner columns per scope.

### `survey_scales`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| survey_id | bigint NULL | FK surveys(id) ON DELETE CASCADE |
| template_id | bigint NULL | FK survey_templates(id) ON DELETE CASCADE |
| name | varchar(100) NOT NULL | e.g. "Agreement 1-5" |
| points | jsonb NOT NULL | `[{"value":1,"label":{"en":"Strongly disagree","ckb":"…"}}, …]` 2 to 11 points; JSONB because a scale is an ordered list read whole |

CHECK (num_nonnulls(survey_id, template_id) = 1).

### `survey_questions`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| survey_id | bigint NULL | FK surveys(id) ON DELETE CASCADE |
| template_id | bigint NULL | FK survey_templates(id) ON DELETE CASCADE |
| position | integer NOT NULL | UNIQUE (survey_id, position) and UNIQUE (template_id, position), DEFERRABLE INITIALLY DEFERRED |
| type | text NOT NULL | CHECK IN ('heading','page_break','single_choice','multiple_choice','rating','numeric','short_text','long_text') |
| prompt | text NULL | sanitised HTML; CHECK (type = 'page_break' OR prompt IS NOT NULL) |
| label | varchar(32) NULL | UNIQUE (survey_id, label) |
| required | boolean NOT NULL DEFAULT false | CHECK (NOT required OR type NOT IN ('heading','page_break')) |
| display | text NULL | 'radio','dropdown','horizontal','vertical' per type |
| scale_id | bigint NULL | FK survey_scales(id) ON DELETE RESTRICT; rating only |
| min_selected, max_selected | smallint NULL | multiple_choice only |
| num_min, num_max | numeric(14,4) NULL | CHECK (num_min IS NULL OR num_max IS NULL OR num_max >= num_min) |
| num_decimals | smallint NULL | CHECK BETWEEN 0 AND 4 |
| max_length | integer NULL | short_text 1 to 255, long_text 1 to 10000 |
| repeat_per_lecturer | boolean NOT NULL DEFAULT false | campaigns only (Action-checked) |
| depends_on_question_id | bigint NULL | FK survey_questions(id) ON DELETE SET NULL |
| depends_on_option_id | bigint NULL | FK survey_question_options(id) ON DELETE SET NULL |
| created_at, updated_at | timestamptz NOT NULL | |

CHECK (num_nonnulls(survey_id, template_id) = 1); CHECK ((depends_on_question_id IS NULL) = (depends_on_option_id IS NULL)). Earlier-page and acyclic rules are checked in `SaveSurveyQuestion`.

### `survey_question_options`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| question_id | bigint NOT NULL | FK survey_questions(id) ON DELETE CASCADE |
| position | smallint NOT NULL | UNIQUE (question_id, position) DEFERRABLE INITIALLY DEFERRED |
| text | varchar(500) NOT NULL | |
| text_folded | varchar(500) NOT NULL | UNIQUE (question_id, text_folded) |
| value | smallint NULL | rating value, CHECK BETWEEN -100 AND 100 |
| deleted_at | timestamptz NULL | soft delete keeps old answers readable until confirmed purge |

UNIQUE (id, question_id) (composite FK target).

### `survey_campaign_targets`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| survey_id | bigint NOT NULL | FK surveys(id) ON DELETE CASCADE |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE RESTRICT |
| state | text NOT NULL DEFAULT 'active' | CHECK IN ('active','excluded','withdrawn') |
| source | text NOT NULL | CHECK IN ('rule','manual') |
| expected_count | integer NULL | active students at close (frozen by the close job) |
| released_at | timestamptz NULL | manual release |
| released_by | bigint NULL | FK users(id) ON DELETE SET NULL |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE (survey_id, course_id); index (course_id, state).

### `survey_drafts`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| survey_id | bigint NOT NULL | FK surveys(id) ON DELETE CASCADE |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE |
| user_id | bigint NOT NULL | FK users(id) ON DELETE CASCADE |
| answers | jsonb NOT NULL | `{question_id: value, "lecturer:{user_id}": {…}}`; JSONB because a draft is a temporary, schema-free blob replaced whole on each save and deleted on submit |
| current_page | smallint NOT NULL DEFAULT 0 | |
| updated_at | timestamptz NOT NULL | |

UNIQUE (survey_id, course_id, user_id). Index (updated_at) for the purge job.

### `survey_responses`

| Column | Type | Rules |
| --- | --- | --- |
| id | uuid PK DEFAULT gen_random_uuid() | random, never sequential |
| survey_id | bigint NOT NULL | FK surveys(id) ON DELETE CASCADE |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE |
| campaign_target_id | bigint NULL | FK survey_campaign_targets(id) ON DELETE CASCADE |
| is_anonymous | boolean NOT NULL | copy of the survey flag at submit |
| user_id | bigint NULL | FK users(id) ON DELETE CASCADE; CHECK (is_anonymous = (user_id IS NULL)) |
| group_ids | bigint[] NULL | named course surveys only; CHECK (NOT is_anonymous OR group_ids IS NULL) |
| submitted_on | date NOT NULL | |
| submitted_at | timestamptz NULL | CHECK (is_anonymous = (submitted_at IS NULL)) |
| edited_count | smallint NOT NULL DEFAULT 0 | |

| single_submit | boolean NOT NULL | copy of NOT `allow_multiple` at submit |

Indexes: (survey_id, course_id); (survey_id, user_id) WHERE user_id IS NOT NULL; UNIQUE (survey_id, course_id, user_id) WHERE user_id IS NOT NULL AND single_submit (one named response per student and course; anonymous single submission is enforced through `survey_participations` inside the same transaction).

### `survey_answers`

| Column | Type | Rules |
| --- | --- | --- |
| response_id | uuid NOT NULL | FK survey_responses(id) ON DELETE CASCADE |
| question_id | bigint NOT NULL | FK survey_questions(id) ON DELETE CASCADE |
| lecturer_user_id | bigint NULL | FK users(id) ON DELETE RESTRICT (users are archived, not deleted); lecturer sections only |
| lecturer_key | bigint GENERATED ALWAYS AS (coalesce(lecturer_user_id, 0)) STORED | part of the primary key |
| option_ids | bigint[] NULL | choice and rating answers (one element for single choice and rating) |
| rating_value | smallint NULL | value of the chosen rating option at submit (kept for history; recomputed on confirmed value change, FR-009) |
| number_value | numeric(14,4) NULL | |
| text_value | text NULL | CHECK (char_length(text_value) <= 10000) |

PRIMARY KEY (response_id, question_id, lecturer_key). CHECK (num_nonnulls(option_ids, number_value, text_value) = 1). Indexes: (question_id) INCLUDE (rating_value, option_ids) for analysis; GIN (option_ids) not needed (analysis unnests per question).

Typed columns replace Moodle's text `value` (EAV, database/03 problem 4); `option_ids` as an array keeps one row per question for multiple choice and is unnested with `unnest()` in one grouped query.

### `survey_participations`

| Column | Type | Rules |
| --- | --- | --- |
| survey_id | bigint NOT NULL | FK surveys(id) ON DELETE CASCADE |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE |
| user_id | bigint NOT NULL | FK users(id) ON DELETE CASCADE |
| first_submitted_at | timestamptz NOT NULL | |
| last_submitted_at | timestamptz NOT NULL | |
| submit_count | integer NOT NULL DEFAULT 1 | |

PRIMARY KEY (survey_id, course_id, user_id). No column refers to a response.

### Site settings (061)

`surveys.min_anonymous_responses` (5; 3 to 50), `surveys.retention_years` (5; 1 to 20; a yearly job deletes responses of archived campaigns and course surveys of archived courses older than this), `surveys.submit_grace_seconds` (120).

Laravel: models `Survey`, `SurveyTemplate`, `SurveyScale`, `SurveyQuestion`, `SurveyQuestionOption`, `SurveyCampaignTarget`, `SurveyDraft`, `SurveyResponse`, `SurveyAnswer`, `SurveyParticipation`; builders `SurveyQuery` (`openFor(User)`, `campaignsForCourse()`), `SurveyResponseQuery` (`inSlice(SliceData)`), `SurveyAnalysisQuery` (aggregates only); Actions `SaveSurvey`, `SaveSurveyQuestion`, `DeleteSurveyQuestion`, `ApplySurveyTemplate`, `SaveSurveyAsTemplate`, `SaveSurveyDraft`, `SubmitSurveyResponse`, `DeleteSurveyResponse`, `CreateCampaign`, `ResolveCampaignTargets` (job), `OpenCampaign`, `CloseCampaign` (freezes `expected_count`), `ReleaseCampaignResults`, `SendCampaignReminder`, `ComputeSurveyAnalysis`, `ExportSurveyAnalysis`, `ExportSurveyResponses`, `ImportMoodleFeedbackXml`; DTOs `SurveyData`, `QuestionData`, `AnswerInputData`, `SliceData`, `QuestionAnalysisData`, `CampaignTargetFilterData`; policy `SurveyResultsPolicy` implements 5.4 and 5.5 in one place.

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notification (050) | Audit (060) |
| --- | --- | --- |
| `SurveySaved`, `SurveyQuestionChanged` (incl. deletions with affected response counts) | none | yes, old and new |
| `SurveyResponseSubmitted` (survey, course; user only for named) | named + `notify_staff`: daily digest type `survey.responses_digest` (category `courses`, low, digestible) to teachers | named: yes with response ID; anonymous: "participated" with survey and course only, no response ID |
| `SurveyResponseDeleted` | none | yes, long retention |
| `SurveyOpened` (course, `notify_on_open`) | type `survey.opened`: in-app + push to students | no |
| `SurveyClosingSoon` (job) | type `survey.closing_soon` (category `deadlines`): in-app + push, email permitted off | no |
| `CampaignCreated`, `CampaignTargetsChanged` | none | yes |
| `CampaignOpened` | type `evaluation.opened` (category `courses`, normal): one per student listing courses; in-app + push + email; WhatsApp permitted off | yes |
| `CampaignReminderSent` (manual or automatic) | type `evaluation.reminder`: to students with unanswered targets | yes (sender, count; no names) |
| `CampaignClosed` | type `evaluation.closed_summary` to campaign managers: response rates | yes |
| `CampaignResultsReleased` (per target, by rule or manual) | type `evaluation.results_available`: in-app + email to the course teachers | yes |
| `SurveyExported` | none | yes (who, which slice, anonymous flag) |

Listeners for `GradeSubmissionFinalised` (041) MUST run `ReleaseCampaignResults` for campaigns with `after_grades_finalised` that include that course.

## 9. Interface notes

- **Student, phone first:** one page at a time, progress "Page 2 of 3", big tap targets (48 px), rating scales as horizontal segmented buttons with labels at both ends on phones (labels under every point on wide screens), sticky Next / Submit, "Saved" indicator after each autosave, anonymity banner at the top.
- **Evaluation hub:** dashboard card "Course evaluations: 2 of 5 done" opens a list of courses with status chips; each opens the form headed with the course name and, for lecturer sections, the lecturer's photo and name.
- **Builder:** Classic: list of questions with an "Add question" menu and inline editing; Modern: the same list plus a command palette ("Add rating question", "Insert page break"). Drag to reorder; preview as student toggle; warnings shown inline when responses exist (FR-009).
- **Analysis:** one card per question with bar chart (ink palette; no yellow, green or brick), numbers table under it for screen readers, slice selector (course / lecturer / group), "N responses" and the minimum notice. Charts read left to right in LTR and right to left in RTL (bars start at the inline-start edge).
- **Compare (dean):** sortable table with sticky first column, response rate as a small bar, means with 2 decimals; filters by department and lecturer.
- **Locales:** all UI strings in `kmr-Arab`, `ckb`, `kmr`, `ar`, `en`; campaign titles, intros and public templates support per-locale text (falls back to the template's default locale); user answers shown with `dir="auto"`; all numbers, percentages and dates in Western digits; numeric inputs use `inputmode="decimal"` and accept Eastern digits (FR-016).
- **Accessibility:** grid questions use proper `fieldset`/`legend` per statement; charts have text tables.

## 10. Performance and Octane notes

- Campaign scale: one college with 1,850 students and about 7,000 expected evaluations; a university of 20,000 students about 80,000. Submits spread over 2 weeks with peaks at reminders (assume 30 submits per second). Drafts save at most every 30 seconds per user.
- Student evaluation hub: 3 queries (targets for the user's active courses, participations, drafts).
- Analysis: one grouped query per question type per slice (`GROUP BY question_id, unnest(option_ids)` for choices; `avg`, `stddev_pop`, `percentile_cont(0.5)` for rating and numeric), never per response. Results for closed surveys are cached in Redis by (survey, slice, `response_count`) for 24 hours; open surveys cache 60 seconds.
- "Compare" for 42 courses × 20 rating questions: one query with `GROUP BY campaign_target_id, question_id`; for site-wide campaigns over 500 targets, computed by a queued job on `reports` and stored as a JSON result for 24 hours.
- Reminders fan out on the `notifications` queue in chunks of 500 (050 FR-009); target resolution and close jobs on `default`. Never the `exam` queue.
- Exports over 20,000 rows are queued (062 rules).
- Octane: no static state; `SurveyResultsPolicy` and slice resolvers are request-scoped; the anonymous submit Action must not log the request body.

## 11. Edge cases

- Student leaves the course while a draft is open: submit refused ("You are no longer a student of this course"); draft purged with the others.
- Student in a course twice (two campaign targets for cross-listed courses): one response per course; both appear in the hub.
- Lecturer removed from the course during the campaign: their section is no longer shown to new respondents; answers already given stay in their slice.
- A lecturer is also enrolled as a student in another targeted course: they evaluate that course like any student.
- Course has 3 students: the campaign runs, but results for that course are always hidden (fewer than minimum); the course still counts in the unit slice.
- Teacher deletes a question with 120 answers in an anonymous survey: answers deleted after confirmation; audit records the count only.
- Rating option value changed after responses (FR-009): `rating_value` of affected answers is updated in the same transaction; audit records old and new value and affected count.
- Survey hidden (011) while open: students cannot answer; drafts kept; reminders skipped at re-check.
- Two devices submit the same draft: the second is refused for single-submission surveys ("You have already responded"); for named surveys it becomes an edit.
- Campaign closes during a student's last page: grace rule (5.6) applies.
- Release rule `after_grades_finalised` and the course is never finalised (for example a thesis course): QA head can release manually; a weekly digest to campaign managers lists targets still unreleased 30 days after close.
- Student Eastern-digit text in a short text answer: stored as typed (only numeric questions are normalised).
- Template deleted: surveys built from it keep their questions; `template_id` becomes NULL.

## 12. Out of scope for this spec

- Guest or public surveys (Moodle `feedback_allowfullanonymous` on the site home): not planned for universities.
- Blocking grade view until the student completes evaluations: deliberately not built (coercion and privacy concerns); see Open questions.
- Matrix questions with free scales per row, file upload questions, date questions, ranking questions.
- Branching that jumps to a page (Lesson-style); only show/hide conditions.
- Sentiment analysis or summaries of free-text answers by the AI helper: a later AI spec; it would summarise only slices above the minimum, and a person reviews before sharing.
- Exporting results to the Ministry's quality assurance system: open question; CSV export covers manual upload.
- Surveys of staff (teachers evaluating the department): possible later with a `staff` audience.

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `.mbz` `feedback.xml`: `name`, `intro`, `anonymous` (1 yes, 2 no), `multiple_submit`, `autonumbering`, `page_after_submit`, `publish_stats`, `timeopen`, `timeclose`, `email_notification`, `completionsubmit` | course `surveys` row: `is_anonymous`, `allow_multiple`, `autonumber`, `completion_message` (sanitised), `publish_analysis`, `opens_at`, `closes_at` (0 = NULL), `notify_staff` (forced false when anonymous), `complete_on_submit` |
| `site_after_submit` URL | dropped (continue button always returns to the course), with a warning |
| `feedback_item` `typ`: `multichoice` `r`/`d`/`c` | `single_choice` radio / dropdown, `multiple_choice`; options split on `|`, `<<<<<1` = horizontal |
| `multichoicerated` (`value####text` lines) | `rating` with option values; a shared scale is created when consecutive items have identical options |
| `numeric` (`from|to`) | `numeric` with `num_min`, `num_max` |
| `textfield` (`size|maxlength`), `textarea` (`cols|rows`) | `short_text` (max length), `long_text` (default 5,000) |
| `label` | `heading` |
| `pagebreak` | `page_break` |
| `info`, `captcha` | skipped with a warning (Kani stores course and time as dimensions) |
| `dependitem`, `dependvalue` (option text) | `depends_on_question_id`, `depends_on_option_id` found by matching option text; unmatched conditions dropped with a warning |
| `feedback_completed` + `feedback_value` (named) | `survey_responses` (named, `submitted_at` = `timemodified`) + typed `survey_answers` (option position converted to option ID; position 0 = no answer) |
| anonymous responses | imported as anonymous: `user_id` dropped, `submitted_on` = date of `timemodified`; one participation row per user from the Moodle `userid` (so "already responded" still works) |
| Moodle Feedback XML export (`export.php`: `<FEEDBACK><ITEMS><ITEM TYPE="…">`) | `ImportMoodleFeedbackXml` creates questions in a survey or template |
| `feedback_template` (public) | `survey_templates` scope `public` |
| `feedback_sitecourse_map` | not imported as a campaign; the QA office recreates the campaign with rules (log lists the mapped courses) |

## 14. Open questions

1. Who runs campaigns: the dean's office (org_manager) or the quality assurance unit (org_viewer with `qa_manages_campaigns`)? Pilot university to confirm.
2. Does the Ministry (MoHESR KRG) or the university prescribe a standard evaluation form and a reporting format? (Inferred from QA practice in the region; not verified.) If yes, ship it as a public template.
3. Default minimum responses: 5 is proposed; some offices use 3 or 10.
4. Default release rule: `after_grades_finalised` proposed.
5. Should lecturers see free-text comments of campaigns, or only the QA office? (Comments can be abusive; one option is "QA reviews comments before release".)
6. Should students be pushed by WhatsApp for evaluations? Proposed: no (WAHA rate limits, 050), in-app, push and email only.
7. Keep evaluation data for 5 years? Depends on university records policy.
8. Grade-view gating ("complete evaluations to see your grades") is common elsewhere; proposed not to build it. Confirm with the pilot.

## Changes needed in v1 specs

- **011**: add `'survey'` to `content_items.type` CHECK.
- **002**: add abilities listed in section 6 and an org-unit setting `qa_manages_campaigns` (boolean, default false) for org_viewer.
- **010**: course page needs a slot for pinned campaign cards above section 0 for students.
- **013**: allow `complete_on_view`, `complete_on_submit` for type `survey`.
- **052**: add kinds `survey_close` and `evaluation_close` to `DeadlineQuery`, and a dashboard card "Course evaluations: X of Y done".
- **050**: add types `survey.opened`, `survey.closing_soon`, `survey.responses_digest`, `evaluation.opened`, `evaluation.reminder`, `evaluation.closed_summary`, `evaluation.results_available`.
- **041**: `GradeSubmissionFinalised` must carry the course and round so 107 can release results; no change to 041 tables.
- **060**: an "anonymous" flag on audit events so the log viewer never shows response IDs for anonymous survey events (the event payload already omits them).
- **061**: settings `surveys.min_anonymous_responses`, `surveys.retention_years`, `surveys.submit_grace_seconds`; privacy page text (FR-023).
- **062**: add a report "Course evaluation response rates" (per unit and course, counts only) to the fixed reports.
- **012**: copy hook and `DateShiftRegistry` entries for course surveys; reset option.
