# Choice: polls and sign-up with limits

Spec ID: 106 | Status: Draft | Version scope: later | Depends on: 002 (roles and permissions), 003 (enrolment), 004 (groups and groupings), 010 (courses and sections), 011 (content items), 012 (course copy), 013 (completion and access rules), 050 (notifications), 052 (dashboard and deadlines), 060 (audit log), 062 (reports)

## 1. Summary

A teacher asks one question with a list of options: a quick poll ("Which revision session suits you?") or a sign-up sheet with limits ("Project topic, max 3 students each"; "Lab group, max 20 each"). Students pick one option (or several, if allowed), may change their pick until the close date, and see results when the teacher allows. Capacity is enforced by the database, so 300 students opening the sheet at 09:00 cannot over-fill an option. After sign-up closes, the teacher can turn each option into a course group in one step.

Why later: kani-mapping.md section 3, item 6 ("Choice (topic or lab group sign-up with limits) and Feedback"); features 03 calls it "later (v1.1), two tables, a day or two of work". It should come in the first release after the pilot, because it is the usual way lecturers in the region hand out project topics and lab slots, and 004 deliberately left group self-selection out of v1.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Creates and edits a choice, sets options and limits, opens and closes it, sees all answers with names, downloads them, removes or moves a student's answer, creates groups from answers |
| assistant | Sees answers and downloads them (group-limited in separate mode, 004 FR-017); removes or moves answers only when `assistants_can_edit_content` is on |
| student | Sees the options, answers, changes or withdraws the answer when allowed, sees results when the settings allow |
| viewer | Read-only: options, counts, answers (identities hidden unless `viewers_see_identities`, 002) |
| org_manager, org_viewer | Read-only counts and answers for courses in their subtree (identities as for `members.view_identity`) |
| registrar, site_admin | Same as org_manager, site-wide; site_admin sets site defaults |
| guest | No access (002 FR-042) |

## 3. User stories

### US-1 Create a topic sign-up with limits (P1)
As a teacher, I want to list project topics with a maximum number of students per topic, so that each topic is taken by at most 3 students.

Acceptance scenarios:
1. Given course CS401 and no choice yet, When I add a Choice "Graduation project topic" with options "Smart irrigation" (limit 3), "Kurdish OCR" (limit 3), "Clinic booking app" (limit 2), "Limit answers" on, opens 2027-03-01 09:00, closes 2027-03-07 23:59 and save, Then a content item of type `choice` is created with 3 options in that order, `limit_answers = true`, and the student view shows "3 places left", "3 places left", "2 places left".
2. Given I leave the second option text blank and save, Then the blank row is ignored and only 2 options are stored.
3. Given "Limit answers" is on and I type limit 0 for an option, When I save, Then save is refused with "Limit must be between 1 and 10000, or turn off Limit answers".
4. Given closes 2027-03-01 08:00 and opens 2027-03-01 09:00, When I save, Then save is refused with "The close time must be after the open time".
5. Given I type option "Kurdish OCR" twice, When I save, Then save is refused with "Each option must be different" (compared after trim and case folding).

### US-2 Student signs up (P1)
As a student, I want to pick a topic and see that I got it, so that I know my place is reserved.

Acceptance scenarios:
1. Given "Kurdish OCR" has 2 of 3 places taken, When Shilan picks it and presses Save at 2027-03-01 09:00:05, Then her answer is stored, the page shows "Your choice: Kurdish OCR" and "0 places left" for that option, and other students now see it disabled with "Full".
2. Given "Clinic booking app" has 2 of 2 places taken, When Diyar submits it from a page loaded before it filled, Then nothing is stored and he sees "This option filled up before you saved. Please pick another." with the current counts.
3. Given the choice opens 2027-03-01 09:00 and "Show options before opening" is off, When Ari opens it at 08:50, Then he sees "Opens Monday 1 March 2027, 09:00" and no options.
4. Given "Show options before opening" is on, When Ari opens it at 08:50, Then he sees the options read-only with the same "Opens …" notice and no Save button.
5. Given the choice closed at 2027-03-07 23:59, When Rawan submits at 2027-03-08 00:00:01, Then the server refuses with "This choice closed on 7 March 2027, 23:59" even if the page was loaded before the close.

### US-3 300 students at the same second (P1)
As a teacher of a 300-student first-year course, I want lab-slot limits to hold when everyone clicks at 09:00, so that no lab is over-filled.

Acceptance scenarios:
1. Given option "Lab Sunday 08:30" with limit 20 and 0 answers, When 60 students submit it within the same second, Then exactly 20 answers are stored, the other 40 get the "filled up" message, and no request waits longer than 2 seconds for the lock.
2. Given a k6 test of 300 concurrent submits across 15 options of limit 20, Then the final count per option is at most 20 and the total stored answers is 300.

### US-4 Change or withdraw (P1)
As a student, I want to change my pick before the close date when the teacher allows it, so that I can swap with a friend.

Acceptance scenarios:
1. Given "Allow changing answer" is on and Shilan holds "Kurdish OCR", When she switches to "Smart irrigation" (1 of 3 taken), Then her old answer is removed and the new one stored in one transaction; "Kurdish OCR" shows one more place.
2. Given she switches to an option that is full, Then the switch is refused and she keeps "Kurdish OCR" (never left with no answer).
3. Given "Allow changing answer" is on, When she presses "Remove my choice", Then her answer is deleted, completion becomes incomplete for her only, and the place is freed.
4. Given "Allow changing answer" is off and she already answered, Then she sees "Your choice: Kurdish OCR" and no form.

### US-5 Multiple selections (P2)
As a teacher, I want students to tick every time slot they can attend, so that I can pick the best revision time.

Acceptance scenarios:
1. Given "Allow more than one choice" is on with maximum selections 3 and 6 options, When a student ticks 4, Then save is refused with "Pick at most 3 options".
2. Given minimum selections 2, When a student ticks 1, Then save is refused with "Pick at least 2 options".
3. Given 1 answer exists, When the teacher opens settings, Then "Allow more than one choice" is read-only with "Locked because students have answered".

### US-6 Results for students (P1)
As a teacher, I want to choose when students see results and whether names are shown, so that a sensitive poll stays private.

Acceptance scenarios:
1. Given results "After the choice closes" and privacy "Counts only", When a student opens it before close, Then she sees "Results will be shown after the choice closes" and no counts; after close she sees each option with count and percentage, no names.
2. Given results "After answering" and privacy "Show names", When Diyar has answered, Then he sees each option with the names of students who picked it (display name and photo only, never student number or email).
3. Given results "Never", Then students never see counts (but see "places left" when the teacher turned on "Show places left").
4. Given group mode separate with groups "Lab A" and "Lab B", When a Lab A student sees results, Then counts and names include only Lab A students.

### US-7 Anonymous poll (P2)
As a teacher, I want a truly anonymous poll, so that students answer honestly about the pace of the course.

Acceptance scenarios:
1. Given privacy "Anonymous (no one sees who answered what)", When the teacher opens the responses page, Then it shows counts and percentages per option and the list of students who have and have not answered, but never which option a student picked.
2. Given an anonymous choice with answers, When the teacher tries to switch it to "Show names", Then the setting is read-only with "Anonymous choices cannot be made named after the first answer".
3. Given an anonymous choice, Then the export contains one row per option (option, count, percentage) and no names.

### US-8 Teacher manages answers (P1)
As a teacher, I want to see who chose what, move a student to another option, and remove an answer, so that I can fix mistakes and handle late students.

Acceptance scenarios:
1. Given 74 students, 61 answered, When I open Responses, Then I see one column per option with names and answer time, a "Not answered" column with 13 names, and the counts 61 / 13.
2. Given Shilan is in "Kurdish OCR" and "Smart irrigation" has 3 of 3, When I move Shilan to "Smart irrigation", Then I am asked "This option is full (3 of 3). Add anyway?"; on confirm the move is stored with `assigned_by` = me and the option shows 4 of 3 with an "Over limit" badge.
3. Given Ari never answered, When I select him in "Not answered" and assign "Clinic booking app", Then his answer is stored with `assigned_by` set, he gets an in-app notification "Your teacher put you in Clinic booking app", and completion becomes complete for him.
4. When I remove Rawan's answer, Then it is deleted, her completion becomes incomplete, and the audit log records who removed which answer.

### US-9 Download answers (P1)
As a teacher, I want an Excel file of who chose what, so that I can share topic allocations with the department.

Acceptance scenarios:
1. Given 61 answers, When I download Excel in locale `ckb`, Then the sheet is right-to-left with columns student number (text), name, groups (comma-separated), option, answered at (`yyyy-mm-dd hh:mm`, Asia/Baghdad), assigned by; one row per (student, option); plus "Not answered" rows when "Include students who have not answered" is ticked.
2. Given a student is in groups "Lab A" and "Seminar 2", Then the groups cell reads "Lab A, Seminar 2".

### US-10 Create groups from answers (P2)
As a teacher, I want to turn each topic into a course group with its students, so that I can set up group submissions (108) without retyping.

Acceptance scenarios:
1. Given the choice closed with 3 options and 8 students answered, When I press "Create groups from answers", choose "New grouping: Project teams" and confirm the preview, Then 3 groups named after the options are created, each with the students who chose it (`source = 'choice'`), and grouping "Project teams" contains them.
2. Given a group named "Kurdish OCR" already exists in the course, Then the preview marks it "Will add members to existing group" (or I can rename with a prefix such as "Topic: ").
3. Given an option has 0 answers, Then the preview offers "Skip empty options" (default on).
4. Given groups were created and later Shilan moves from "Kurdish OCR" to "Smart irrigation" (teacher move), When I press "Update groups", Then Shilan is removed from "Kurdish OCR" and added to "Smart irrigation"; members added to those groups by hand are never removed.
5. Given multiple selections are allowed, Then "Create groups from answers" is disabled with "Only available when each student picks one option".

### US-11 Deadline on the dashboard (P2)
As a student, I want an open choice I have not answered to show in "Due soon", so that I do not miss the sign-up.

Acceptance scenarios:
1. Given a choice closing 2027-03-07 23:59 that Ari has not answered, When he opens the dashboard on 2027-03-05, Then "Due soon" shows "Graduation project topic · CS401 · Closes Sun 7 Mar 23:59" with action "Choose".
2. Given Ari answers, Then the item disappears from "Due soon".
3. Given 48 hours before close, Then students who have not answered get a "Choice closes soon" notification (in-app and push; email only if enabled) once.

### US-12 Choice in group mode with per-group limits (P3)
As a teacher of 4 lab groups, I want each group to have its own limit per option, so that each lab gets 5 places per experiment.

Acceptance scenarios:
1. Given group mode separate, "Limits apply per group" on, option "Experiment 1" limit 5, When 5 Lab A students and 5 Lab B students choose it, Then all 10 are stored; a 6th Lab A student is refused.
2. Given a student in no group of the activity's grouping, Then the student cannot answer and sees "You are not in a group for this choice. Ask your teacher." (fail closed).
3. Given a student in two groups of the grouping, Then the student cannot answer and sees "You are in more than one group for this choice. Ask your teacher." and the teacher's report flags the student.

## 4. Functional requirements

### Setup
- FR-001: A choice MUST be a content item of type `choice` (011) with a 1:1 detail row in `choices`; it has a title (1 to 255 characters), optional description (011 sanitised rich text) and the settings in this section.
- FR-002: A choice MUST have between 1 and 100 options. Each option text MUST be 1 to 500 characters of plain text (no HTML) after trim; blank rows in the form MUST be ignored; option texts MUST be unique within the choice after trim and case folding (`lower(btrim())`, plus Arabic-script normalisation of 051 FR-047).
- FR-003: Options MUST keep the teacher's order (`position`) and MAY be reordered by drag and drop; reordering MUST NOT change answers.
- FR-004: Settings and defaults: `allow_update` (false), `allow_multiple` (false), `min_selections` (1), `max_selections` (NULL = no maximum, only when `allow_multiple`), `limit_answers` (false), `limit_scope` ('course'), `show_available` (false), `opens_at` (NULL), `closes_at` (NULL), `show_preview` (false), `results_visibility` ('after_answer'), `privacy` ('counts_only'), `show_unanswered` (false), `include_inactive` (false), `display` ('vertical'). Site defaults MAY override each default (061).
- FR-005: When `limit_answers` is true, every option MUST have `max_answers` between 1 and 10,000; when false, `max_answers` MUST be NULL on save.
- FR-006: When both are set, `closes_at` MUST be later than `opens_at`; `show_preview` MUST only be settable when `opens_at` is set.
- FR-007: `allow_multiple` MUST become read-only once any answer exists. `privacy` MUST NOT change from `anonymous` to any other value once any answer exists; changing to `anonymous` MUST be allowed at any time.
- FR-008: Deleting an option that has answers MUST show "N students chose this option. Their answers will be removed." and on confirm delete those answers in the same transaction, recompute completion for those students and notify them in-app ("The option {option} was removed from {choice}. Please choose again.").

Moodle: `choice_add_instance()` and `choice_update_instance()` in `public/mod/choice/lib.php` skip blank option rows and, on update, delete an emptied option together with its answers (`$DB->delete_records("choice_answers", …)`) without telling anyone. `mod_form.php` freezes `allowmultiple` once `choice_answers` has rows, defaults `includeinactive` to 0, hides `showavailable` and limits when `limitanswers` is off, only checks `timeclose < timeopen`, and accepts any integer limit including 0 and negatives. Kani differs: limits 1 to 10,000, unique option texts, min and max selections (Moodle has neither), anonymity locked once answered, and affected students are told when their option disappears.

### Answering
- FR-009: A user MAY answer only if they are an active student member of the course (003, 002 `choice.answer`), the item is visible and accessible to them (010, 013), and `now()` is within [`opens_at`, `closes_at`] (NULL bounds are open). The server MUST check all of these on every submit, regardless of what the page showed.
- FR-010: A submit MUST name 1 or more option IDs of this choice. With `allow_multiple` false exactly 1 MUST be given; with `allow_multiple` true the count MUST be between `min_selections` and `max_selections` (when set).
- FR-011: A submit MUST replace the user's whole answer set in one transaction: options no longer chosen are deleted, new ones inserted, kept ones untouched (their `answered_at` stays).
- FR-012: When the user already has an answer and `allow_update` is false, any submit or removal by the student MUST be refused (403 with "You cannot change your answer").
- FR-013: When `allow_update` is true and the choice is open, the student MUST be able to remove all their answers ("Remove my choice").
- FR-014: Capacity: when `limit_answers` is true, an option the user does not already hold MUST be accepted only if its counted answers are fewer than `max_answers`. Counted answers MUST include only answers of course members whose status is active (and suspended too when `include_inactive` is true); when `limit_scope = 'group'`, only answers of members of the submitter's group (FR-031).
- FR-015: Capacity MUST be enforced under concurrency: the Action MUST lock the choice row (`SELECT … FOR UPDATE` on `choices`) for the duration of the count and insert, with a lock timeout of 2 seconds (`SET LOCAL lock_timeout = '2s'`); on timeout the user gets "Too many people are choosing right now. Try again." (HTTP 409) and nothing is stored.
- FR-016: If any requested new option is full, the whole submit MUST be refused, the user's previous answers MUST stay unchanged, and the response MUST include current counts for every option.
- FR-017: Answers MUST be unique per (choice, user, option), enforced by a database unique constraint.
- FR-018: When the submit is the user's first answer and the item uses auto completion "on submit" (013), completion MUST become complete; when a removal leaves the user with no answer, completion MUST become incomplete for that user only.

Moodle: `choice_user_submit_response()` (`public/mod/choice/lib.php`) takes a `\core\lock\lock_config` lock named `choiceid:<id>` with a 10 second timeout only when `limitanswers` is set, counts answers per option with an `is_enrolled(..., 'mod/choice:choose')` call per answer, skips options the user already holds ("shouldn't be competing with themself"), and throws `choicefull` if any option is over. In group mode it counts only answers in the user's current active group (`groups_get_activity_group()`), so limits silently become per group. Completion is set only when the user had no previous answer. `choice_delete_responses()` calls `$completion->update_state($cm, COMPLETION_INCOMPLETE)` without a user id, so it acts on the current user (the teacher when a teacher deletes), not on the students whose answers were deleted. `choice_answers` has no unique key (database/03 problem 12). The web service `submit_choice_response()` checks `timeopen` and `timeclose`; `view.php` checks `choice_get_availability_status()`. Kani differs: a database unique key, a row lock in the same PostgreSQL transaction (no separate lock store), per-group limits only when the teacher asks for them, completion updated for the affected students.

### Results
- FR-019: `results_visibility` MUST be one of `never`, `after_answer`, `after_close`, `always`. A student MAY see results when: `always` and the choice has opened (or preview is on); `after_answer` and the student has an answer; `after_close` and `closes_at` is set and in the past. With `after_close` and no `closes_at`, results MUST never show to students and the settings form MUST warn "Results will only show after you set a close date".
- FR-020: `privacy` MUST be one of `counts_only` (students see counts and percentages; staff see names), `names` (students see display names and photos per option), `anonymous` (no one, staff included, sees which option a user picked).
- FR-021: Percentages MUST be `round(option_count / respondents * 100, 1)` where respondents = distinct users with at least one answer in the visible population; with `allow_multiple` the percentages MAY add up to more than 100 and the page MUST say "Students could pick more than one option".
- FR-022: Student-facing results MUST be limited by group mode (004 FR-017/018): in separate mode, only members of the student's groups; in visible mode, a group selector.
- FR-023: When `show_available` and `limit_answers` are both on, students MUST see "N places left" (or "Full") per option at any time the form is shown, independent of `results_visibility`.
- FR-024: Students MUST always see their own answer and its time once answered, even when results are hidden.

Moodle: `choice_can_view_results()` implements the 4 modes (`CHOICE_SHOWRESULTS_NOT`, `AFTER_ANSWER`, `AFTER_CLOSE`, `ALWAYS`); with `timeclose = 0` "after close" can never be true. `CHOICE_PUBLISH_ANONYMOUS` only hides names from students: `report.php` always lists names for holders of `mod/choice:readresponses`. Percentages in `renderer.php` (`display_publish_anonymous`) divide by `numberofuser`, which includes the "not answered" column when `showunanswered` is on. Kani differs: "counts only" keeps Moodle's meaning under an honest name, and a real `anonymous` mode is added (US-7); percentages are over respondents only.

### Staff answer management
- FR-025: Holders of `choice.view_responses` MUST see, per option, the users and answer times (unless `anonymous`), plus "Not answered" users when they ask for it, filtered by the group selector and by member status (`include_inactive`).
- FR-026: Holders of `choice.manage_responses` MUST be able to: remove selected answers; assign an option to selected users who have no answer; move selected users to another option (replacing their answer when `allow_multiple` is false, adding when true). These actions MUST be allowed after close and MUST NOT be possible on `anonymous` choices.
- FR-027: A staff assignment into a full option MUST require an explicit "Add anyway" confirmation and MUST then store the answer even over the limit, with `assigned_by` set. Staff actions MUST NOT be blocked by `allow_update`, `opens_at` or `closes_at`.
- FR-028: The student affected by a staff assignment, move or removal MUST get an in-app notification (050 type `choice.answer_changed_by_staff`).

Moodle: `choice_modify_responses()` lets holders of `mod/choice:deleteresponses` (teacher, editingteacher, manager) add an option for unanswered users and move answered ones, by calling `choice_user_submit_response()`, so the limit still applies and the teacher gets `choicefull`; nothing records who made the change and the student is not told. Kani differs: teacher override with confirmation, `assigned_by`, notification.

### Export
- FR-029: Holders of `choice.export` MUST be able to download XLSX and CSV (UTF-8 with BOM) with the columns of US-9; groups joined with ", " in name order; for `anonymous` choices only the per-option summary. Exports follow 062 FR rules (right-to-left sheet for RTL locales, SIS IDs as text, Asia/Baghdad times, Western digits, "About" sheet).

Moodle: `report.php` writes ODS, XLS and TXT with last name, first name, identity fields, group and option; the group cell concatenates group names with no separator (`$ug2 = $ug2 . $ug->name`). Kani differs: XLSX and CSV only, separator fixed, follows 062.

### Groups
- FR-030: Choice MUST support activity group mode and grouping (004 FR-013 to FR-020) for results, responses and counts.
- FR-031: `limit_scope = 'group'` MUST be allowed only when the effective group mode is not `none`. A student's group for counting MUST be their single group in the activity's group set; a student with zero or more than one such group MUST NOT be able to answer (fail closed) and MUST see the matching message from US-12.
- FR-032: "Create groups from answers" MUST be available to holders of `groups.manage` when `allow_multiple` is false and the choice is not `anonymous`; it MUST show a preview (option, group name, new or existing, member count) and on confirm, in one transaction: create missing groups named `prefix + option text` (truncated to 100 characters), add each answering student with `source = 'choice'` and `source_ref = 'choice:{content_item_id}'`, optionally create or reuse a grouping, and store the option-to-group link in `choice_options.group_id`.
- FR-033: "Update groups" MUST re-apply the links: add members with a current answer who are missing, and remove only memberships with the same `source_ref` whose user no longer holds that option. Memberships with any other source MUST never be removed.
- FR-034: Group creation MUST NOT be automatic on each answer in this spec (a "live sync" option is out of scope, section 13).

Moodle: core Choice has no group creation; the third-party `mod_choicegroup` plugin lets students join groups directly. Kani differs: keeps one activity and adds an explicit, previewed, re-runnable conversion that uses 004's Actions.

### Calendar, dashboard, completion, copy
- FR-035: An open choice with `closes_at` MUST appear in 052 "Due soon" for students without an answer, with kind `choice_close`, and disappear once they answer; an unopened choice with `opens_at` and no `closes_at` MUST appear with kind `choice_open`.
- FR-036: Completion (013) MUST offer `complete_on_view` and `complete_on_submit` for choices; the default for new choices MUST be `auto` with `complete_on_submit`.
- FR-037: Course copy (012) MUST copy the choice and its options (limits included), never answers or `group_id` links; `opens_at` and `closes_at` MUST be registered with `DateShiftRegistry`.
- FR-038: Course reset (012) MUST offer "Remove all choice answers" (default on).

Moodle: `choice_set_events()` in `locallib.php` creates an "open" calendar event (action event only when there is no close date) and a "close" action event; `mod_choice_core_calendar_provide_event_action()` hides the action once the user has answered or completion is complete. `custom_completion.php` supports `completionsubmit` (default on in `add_completion_rules()`). Restore and reset shift `timeopen` and `timeclose` (`shift_course_mod_dates()`), reset deletes all answers when `reset_choice` (default 1).

## 5. Business rules and calculations

### 5.1 State of a choice for a user

```mermaid
stateDiagram-v2
    [*] --> NotOpen: opens_at > now
    [*] --> Open: opens_at null or <= now
    NotOpen --> Open: opens_at reached
    Open --> Closed: closes_at reached
    state Open {
        [*] --> Unanswered
        Unanswered --> Answered: submit (capacity ok)
        Answered --> Answered: change (allow_update)
        Answered --> Unanswered: remove (allow_update) or staff removal
    }
    Closed --> [*]
```

Staff actions (assign, move, remove) are allowed in every state.

### 5.2 Capacity check (inside one transaction)

```
lock choices row FOR UPDATE (lock_timeout 2s)
held      = current option ids of user
requested = submitted option ids
new       = requested - held
population = answers a join course_members cm on (choice.course_id, a.user_id)
             where cm.role = 'student' and cm.status = 'active'
                   (or cm.status in ('active','suspended') when include_inactive)
             and (limit_scope = 'course' or a.user_id in members of submitter's group)
for each o in new: if count(population where option_id = o) >= max_answers(o) -> refuse all
delete held - requested; insert new; commit
```

Removed members never count. Answers of removed members are kept (Kani never deletes on unenrolment, 003) and reappear in counts if the member is restored; if that pushes an option over its limit, the option shows "Over limit" and nobody is removed.

### 5.3 Results population

`population(viewer)` = course students filtered by status (as above), by the viewer's group scope (004 `GroupScope`), and by 013 access (students who cannot access the item are excluded from "Not answered").

- `respondents` = distinct users in population with at least one answer.
- `count(option)` = users in population holding option.
- `percent(option)` = respondents = 0 ? 0 : round(count / respondents * 100, 1), half up.
- "Not answered" = population minus respondents.

### 5.4 Time rules

All times are `timestamptz`, shown in the user's time zone (default Asia/Baghdad). Open check: `opens_at IS NULL OR now() >= opens_at`; close check: `closes_at IS NULL OR now() < closes_at` (the close instant itself is closed). The server clock decides; the page shows a countdown when less than 1 hour is left.

### 5.5 Limits

| Item | Limit |
| --- | --- |
| Options per choice | 1 to 100 |
| Option text | 1 to 500 characters |
| `max_answers` | 1 to 10,000 |
| `max_selections` | 1 to number of options; `min_selections` 1 to `max_selections` |
| Users per staff bulk action | 500 |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit, delete a choice | teacher; assistant when `assistants_can_edit_content` | course |
| View the choice | every course member who can access the item (010, 013) | course |
| Answer, change, remove own answer | student (active) | own |
| See results as a student | student, per FR-019 | own course |
| View responses with names | teacher, assistant (G), viewer (identities per switch), org_manager, org_viewer, registrar, site_admin | course / org unit / site |
| Assign, move, remove others' answers | teacher; assistant when `assistants_can_edit_content` (G) | course |
| Export responses | teacher, assistant (G), org_manager, registrar, site_admin | course / org unit / site |
| Create and update groups from answers | holders of `groups.manage` (teacher, org_manager, registrar, site_admin) | course / org unit / site |
| Set site defaults | site_admin | site |

New abilities for the 002 enum: `choice.answer` (student), `choice.view_responses` (site_admin, registrar, org_manager, org_viewer, teacher, assistant G, viewer), `choice.manage_responses` (site_admin, teacher, assistant S `assistants_can_edit_content` G), `choice.export` (site_admin, registrar, org_manager, teacher, assistant G). Editing follows `course.edit_content`.

Moodle: `public/mod/choice/db/access.php`: `mod/choice:choose` (student, teacher, editingteacher), `readresponses`, `deleteresponses`, `downloadresponses` (teacher, editingteacher, manager), `addinstance` (editingteacher, manager), `view` (user, guest). Kani differs: staff cannot answer (Moodle gives `choose` to teachers, so teachers appear in counts); non-editing assistants cannot change answers unless they may edit content.

## 7. Data model

### `content_items` (011)

Add `'choice'` to the `type` CHECK.

### `choices`

| Column | Type | Rules |
| --- | --- | --- |
| content_item_id | bigint PK | FK (content_item_id, type) → content_items(id, type) ON DELETE CASCADE |
| type | text NOT NULL DEFAULT 'choice' | CHECK (type = 'choice') |
| course_id | bigint NOT NULL | FK courses(id) ON DELETE CASCADE; equals the item's course (composite FK (content_item_id, course_id) → content_items(id, course_id)) |
| allow_update | boolean NOT NULL DEFAULT false | |
| allow_multiple | boolean NOT NULL DEFAULT false | |
| min_selections | smallint NOT NULL DEFAULT 1 | CHECK (min_selections >= 1) |
| max_selections | smallint NULL | CHECK (max_selections IS NULL OR max_selections >= min_selections) |
| limit_answers | boolean NOT NULL DEFAULT false | |
| limit_scope | text NOT NULL DEFAULT 'course' | CHECK IN ('course','group') |
| show_available | boolean NOT NULL DEFAULT false | |
| opens_at, closes_at | timestamptz NULL | CHECK (closes_at IS NULL OR opens_at IS NULL OR closes_at > opens_at) |
| show_preview | boolean NOT NULL DEFAULT false | CHECK (NOT show_preview OR opens_at IS NOT NULL) |
| results_visibility | text NOT NULL DEFAULT 'after_answer' | CHECK IN ('never','after_answer','after_close','always') |
| privacy | text NOT NULL DEFAULT 'counts_only' | CHECK IN ('counts_only','names','anonymous') |
| show_unanswered | boolean NOT NULL DEFAULT false | |
| include_inactive | boolean NOT NULL DEFAULT false | |
| display | text NOT NULL DEFAULT 'vertical' | CHECK IN ('vertical','horizontal') |
| group_mode | text NOT NULL DEFAULT 'none' | CHECK IN ('none','separate','visible') (004) |
| grouping_id | bigint NULL | FK course_groupings(id) ON DELETE SET NULL |
| close_reminder_sent_at | timestamptz NULL | set by the reminder job |
| created_at, updated_at | timestamptz NOT NULL | |

CHECK (allow_multiple OR (min_selections = 1 AND max_selections IS NULL)); CHECK (limit_scope = 'course' OR group_mode <> 'none').
Indexes: (closes_at) WHERE closes_at IS NOT NULL AND close_reminder_sent_at IS NULL; (course_id).

### `choice_options`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| choice_id | bigint NOT NULL | FK choices(content_item_id) ON DELETE CASCADE |
| text | varchar(500) NOT NULL | CHECK (char_length(btrim(text)) >= 1) |
| text_folded | varchar(500) NOT NULL | normalised copy (Action-computed: lower, trim, Arabic-script normalisation) |
| max_answers | integer NULL | CHECK (max_answers IS NULL OR max_answers BETWEEN 1 AND 10000) |
| position | smallint NOT NULL | UNIQUE (choice_id, position) DEFERRABLE INITIALLY DEFERRED |
| group_id | bigint NULL | FK course_groups(id) ON DELETE SET NULL (set by FR-032) |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE (choice_id, text_folded); UNIQUE (id, choice_id) (composite FK target).
"`max_answers` set when `limit_answers`" is checked in the Action (cross-table).

### `choice_answers`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| choice_id | bigint NOT NULL | part of composite FK (option_id, choice_id) → choice_options(id, choice_id) ON DELETE CASCADE |
| option_id | bigint NOT NULL | |
| user_id | bigint NOT NULL | FK users(id) ON DELETE CASCADE |
| assigned_by | bigint NULL | FK users(id) ON DELETE SET NULL; NULL = the student answered |
| answered_at | timestamptz NOT NULL | |

UNIQUE (choice_id, user_id, option_id). Indexes: (choice_id, option_id) for counts; (user_id, choice_id) for "my answer" and the dashboard.

For `anonymous` choices `choice_answers` still stores `user_id` (needed for "one answer each", "change my answer" and completion). Anonymity is enforced by the read layer: `ChoiceAnswerQuery` exposes only aggregates for anonymous choices, and the export, report, API and audit payloads never include the option for a named user. The privacy note on the form says "Kani stores who answered to prevent double answers, but shows no one which option you chose." (A design that drops the link would also lose "change my answer"; see Open questions.)

Laravel: models `Choice`, `ChoiceOption`, `ChoiceAnswer`; builders `ChoiceQuery` (`openAt(now)`, `closingBetween()`), `ChoiceAnswerQuery` (`countsByOption(choice, population)`, `forUser()`); Actions `SaveChoice`, `SubmitChoiceAnswer`, `RemoveOwnChoiceAnswer`, `StaffAssignChoiceAnswers`, `StaffRemoveChoiceAnswers`, `DeleteChoiceOption`, `CreateGroupsFromChoice`, `UpdateGroupsFromChoice`, `ExportChoiceResponses`, `SendChoiceCloseReminders` (scheduled every 15 minutes); DTOs `ChoiceData`, `ChoiceOptionData`, `ChoiceSubmitData`, `ChoiceResultsData`, `GroupsFromChoicePreviewData`; `ChoiceContentTypeHandler` implements 012 `ContentTypeHandler::copyInto`.

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notification (050) | Audit (060) |
| --- | --- | --- |
| `ChoiceSaved` (created or updated, changed settings) | none | yes, standard class, old and new settings |
| `ChoiceAnswerSubmitted` (choice, user, added and removed option IDs) | none to others; the student sees an on-page confirmation | yes, standard; for `anonymous` choices the option IDs are omitted |
| `ChoiceAnswerRemoved` (by self) | none | yes (same anonymity rule) |
| `ChoiceAnswersChangedByStaff` (users, from, to, over-limit flag) | type `choice.answer_changed_by_staff` (category `courses`, normal): in-app + push to each affected student | yes, long retention class |
| `ChoiceOptionDeleted` (answers removed count) | type `choice.option_removed`: in-app to affected students | yes |
| `ChoiceCloseReminderDue` (job) | type `choice.closing_soon` (category `deadlines`, normal, digestible): in-app + push; email permitted off; WhatsApp disallowed; to active students without an answer, 48 hours before `closes_at` (only if opened at least 48 hours before close; otherwise 24 hours, otherwise none) | no |
| `ChoiceGroupsCreated` / `ChoiceGroupsUpdated` | through 004 `GroupMembersAdded` (no notification for `choice` source adds, like SIS/CSV) | yes, via 004 events |
| `ChoiceResponsesExported` | none | yes |

The close reminder is re-checked at send time (050 FR on re-check): the student still has no answer, is still active, can access the item, and the close time has not moved.

## 9. Interface notes

- **Student view (phone first):** title, description, a status chip ("Open until Sun 7 Mar 23:59", "Opens Mon 1 Mar 09:00", "Closed"), the publish note ("Results will be shown after the choice closes"), options as large radio or checkbox rows (min 48 px high) with "N places left" or "Full" badges, a sticky Save button at the bottom. After saving: "Your choice: Kurdish OCR · saved 09:00" with "Change" and "Remove my choice" when allowed.
- **Results:** horizontal bars with count and percentage; names as avatar lists when `names`; bars use the ink palette, never yellow or green; the "Over limit" badge on staff screens uses the design system's standard warning token, not brick (brick is reserved for brand moments and AI).
- **Responses page (staff):** Classic: a table with one column per option (Moodle-like); Modern: one card per option with avatars and a search box. Checkboxes and a bulk bar: "Move to…", "Remove answer", "Assign to…". Group selector per 004. Over-limit options show "4 of 3".
- **Settings form:** sections "Options", "Availability", "Results", "Groups", "Completion"; the options list is a repeater with drag handles, "Add 3 more", and a limit field per row shown only when "Limit answers" is on.
- **Create groups wizard:** 2 steps: preview table, then confirm; shows existing-group conflicts.
- **RTL and locales:** all strings in `kmr-Arab`, `ckb`, `kmr`, `ar`, `en`; option text is user content shown with `dir="auto"`; counts, percentages, limits and times in Western digits (`Intl.NumberFormat` with `numberingSystem: 'latn'`); bars grow from the inline-start edge (logical properties).
- **Live counts:** "places left" refresh every 15 seconds while the page is open and on focus (Inertia partial reload of `options` only), not by websocket.

## 10. Performance and Octane notes

- Student page: at most 4 queries (choice with options, counts by option for the population, my answers, completion state). Counts come from one grouped query `SELECT option_id, count(*) … GROUP BY option_id` joined to `course_members`, never per option or per user (Moodle's `view.php` itself notes "approx 6 SQL calls per user").
- Responses page: one query for population (members with groups via `array_agg`), one for answers; paginated at 200 users per option column with "Show all".
- Submit: one transaction, the row lock is held only for the count and the write (target under 20 ms). k6 scenario in US-3.2 runs before release; acceptance: p95 under 300 ms at 300 submits in 5 seconds, zero over-fills.
- Counts per option MAY be cached in Redis for 10 seconds per (choice, group) for student pages; the submit path never reads the cache.
- Runs on the `default` queue (reminders on `notifications`); never on the `exam` queue.
- Octane: no static caches of choices or counts; the `GroupScope` is request-scoped (004).

## 11. Edge cases

- Student suspended after answering: the answer stays; it stops counting toward limits unless `include_inactive`; the student cannot change it while suspended.
- Student removed and later restored: the old answer is still there and counts again; may push an option over the limit (shown as "Over limit", nobody is moved).
- Teacher lowers `max_answers` below the current count: allowed with warning "Kurdish OCR already has 3 answers, more than the new limit of 2. Existing answers are kept."; new answers are refused until the count drops.
- Teacher turns `limit_answers` on after answers exist: same warning per option over the new limit.
- Teacher changes `closes_at` to the past: the choice closes immediately; reminders already queued are dropped at re-check.
- Teacher moves `closes_at` later after the reminder was sent: `close_reminder_sent_at` is reset so a new reminder is sent for the new time.
- Option text edited after answers: allowed; answers keep pointing to the option ID; an audit entry records the old text.
- Item hidden or access-restricted (013) after answers: answers stay; students who cannot access it are excluded from "Not answered" and from reminders.
- `allow_multiple` with `limit_answers`: each option is checked separately; a submit that adds one full option fails as a whole.
- Group deleted after "Create groups from answers": `choice_options.group_id` becomes NULL; "Update groups" offers to recreate.
- Two teachers move the same student at once: last write wins inside the lock; both actions are audited.
- Anonymous choice and course copy: copied as anonymous with no answers.
- Student opens two tabs and submits different options: the second submit replaces the first (with `allow_update`) or is refused (without it).
- Network drop during submit: the client retries with an idempotency key (`X-Idempotency-Key`, kept 10 minutes in Redis) so a retry never doubles the work.

## 12. Out of scope for this spec

- Live group sync on every answer (student joins a group directly, like `mod_choicegroup`): possible follow-up.
- Ranked preferences with automatic allocation ("rank your top 3 topics, the system allocates fairly"): a separate later spec (Moodle plugin `mod_ratingallocate`); worth considering if pilots ask.
- Options with descriptions, images or files: plain text only.
- Guest or public polls, polls outside courses (site-wide polls): use 107 Feedback.
- Live classroom polling with a projector view: not planned.
- Grades for choices: Choice has no grade (Moodle `FEATURE_GRADE_HAS_GRADE => false`).

## 13. Moodle import mapping

| Moodle (.mbz `choice.xml`) | Kani |
| --- | --- |
| `choice.name`, `intro` | `content_items.title`, `description` (sanitised) |
| `allowupdate`, `allowmultiple`, `limitanswers`, `showavailable`, `showpreview`, `showunanswered`, `includeinactive` | same-named booleans |
| `display` 0 / 1 | `horizontal` / `vertical` |
| `showresults` 0, 1, 2, 3 | `never`, `after_answer`, `after_close`, `always` |
| `publish` 0 (anonymous) / 1 (names) | `counts_only` / `names` (Moodle "anonymous" is not anonymous to staff) |
| `timeopen`, `timeclose` (0 = none, Unix seconds) | `opens_at`, `closes_at` (NULL when 0; converted to timestamptz UTC) |
| `completionsubmit` | `complete_on_submit` |
| `choice_options.text`, `maxanswers` | `choice_options.text` (HTML stripped, trimmed, truncated to 500 with a warning), `max_answers` (NULL when `limitanswers` = 0; values < 1 become 1 with a warning) |
| duplicate option texts | suffixed " (2)", " (3)" with a warning |
| `choice_answers` (user info included) | `choice_answers` with `assigned_by` NULL, `answered_at` = `timemodified`; duplicate (user, option) rows collapsed |
| Course module `groupmode`, `groupingid` | `group_mode`, `grouping_id` (limits become `limit_scope = 'group'` when group mode was on and `limitanswers` = 1, matching Moodle's actual counting) |

Full .mbz import itself is a later feature (kani-mapping section 3, item 9); this table is its Choice part.

## 14. Open questions

1. Is per-group capacity (`limit_scope = 'group'`) needed, or is one course-wide limit enough? (Guess: course-wide covers most uses; keep group scope P3.)
2. Should anonymous choices store no user link at all (stronger privacy, but no "change my answer" and no completion)? Proposed: store the link, hide it everywhere.
3. Should students be able to see who else chose a topic before choosing ("names" with "always")? Some departments may find this unfair for topic allocation.
4. Close reminder timing: 48 hours fixed, or teacher-chosen? (Guess: fixed for now.)
5. Should teachers be allowed to answer for testing? Proposed: no; they use Student view (002), which disables submit.

## Changes needed in v1 specs

- **011**: add `'choice'` to `content_items.type` CHECK.
- **002**: add abilities `choice.answer`, `choice.view_responses`, `choice.manage_responses`, `choice.export` to the `Ability` enum and default map.
- **004**: add `'choice'` to `course_group_members.source` CHECK; FR-009-style protection: memberships with source `choice` are removable in the UI (unlike `sis`), but "Update groups" only touches its own `source_ref`.
- **013**: allow `complete_on_view` and `complete_on_submit` for type `choice`; add `choice` to the FR-002 default table (auto, on submit).
- **052**: add kinds `choice_open` and `choice_close` to `DeadlineQuery` (FR-001, FR-002), with "done" = the user has an answer.
- **050**: register types `choice.closing_soon`, `choice.answer_changed_by_staff`, `choice.option_removed`.
- **012**: register `choices.opens_at`, `choices.closes_at` in `DateShiftRegistry`; `ChoiceContentTypeHandler` copy hook; reset option "Remove all choice answers".
