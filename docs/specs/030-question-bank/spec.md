# Question bank and v1 question types

Spec ID: 030 | Status: Draft | Version scope: v1 | Depends on: 002 (roles, org units), 010 (courses), 011 (files and rich text), 060 (audit log)

## 1. Summary

Every course has one question bank. Teachers organise questions in a tree of categories, write questions of 8 types (single choice, multiple choice, true/false, short answer, numerical, essay, matching, description), preview them as a student would, and keep every change as an immutable version with a status (draft, ready, hidden). Quizzes use either a pinned version or "always latest", and every attempt records the exact version it used, so editing a question never changes a running or finished exam. This spec also fixes the exact grading rule of each type, including Kurdish and Arabic text normalisation for short answers, which Moodle does not have.

## 2. Users and roles

| Role (Kani) | Scope | What they do in the bank |
| --- | --- | --- |
| teacher | course | Full control of the course bank: categories, questions, versions, statuses, tags, preview, approve AI drafts, import and export (spec 031) |
| assistant | course | View and preview questions (read-only). Edit only if the course setting `assistants_can_edit_questions` is on (default off). Never approves AI drafts |
| student | course | No bank access. Meets questions only inside quiz attempts (quiz spec) |
| org_manager | org unit | Read-only view and preview of banks of courses in their unit (quality assurance, exam committees) |
| org_viewer | org unit | Same as org_manager for the bank (read-only) |
| site_admin | site | Everything, in every course |
| registrar | site | No bank access |
| guest | none | No access |

## 3. User stories

### US-1 Create a question in the course bank (P1)
As a teacher, I want to add a question of any v1 type to a category of my course bank so that I can reuse it in quizzes.

Acceptance scenarios:
1. Given course "PHYS101" with an empty bank, When the teacher opens the bank for the first time, Then a root category "Default" exists and is selected.
2. Given category "Chapter 1", When the teacher creates a single choice question named "Gravity" with text "Value of g on Earth?", choices "9.81 m/s²" (100%), "8.9 m/s²" (0%), "10.5 m/s²" (0%), default mark 1 and status Ready, Then question 1 exists with version 1, status `ready`, type `single_choice`, and it appears in the list of "Chapter 1".
3. Given the same form, When the teacher leaves the name empty, Then the name is set to the first 80 characters of the plain question text ("Value of g on Earth?").
4. Given a single choice question where no choice has 100%, When the teacher saves, Then the save is rejected with "One choice must be worth 100%" and nothing is stored.

### US-2 Edit a question safely while it is used (P1)
As a teacher, I want edits to create new versions so that students who already sat or are sitting a quiz keep the exact question they saw.

Acceptance scenarios:
1. Given question 7 at version 3 (`ready`) used by quiz "Midterm" in an "always latest" slot, and 120 attempts already pre-created with version 3, When the teacher changes choice B from 0% to 100% and saves, Then version 4 is created (`ready`), the 120 attempts still reference version 3, and attempts created after the save use version 4.
2. Given the same quiz is open now, When the teacher opens the editor, Then a warning lists "Midterm (open until 2026-12-21 11:00): 120 attempts use version 3; new attempts will use version 4. To change marks of existing attempts, use regrade in the quiz."
3. Given question 9 whose latest version 1 is `draft` and has never been placed in any attempt or quiz slot, When the teacher edits and saves it, Then version 1 is updated in place and no version 2 is created.
4. Given a quiz slot pinned to version 2 of question 7, When version 4 is created, Then the slot still uses version 2.

### US-3 Draft, ready and hidden statuses (P1)
As a teacher, I want to keep unfinished or AI-drafted questions in draft so that they can never appear in a quiz until I approve them.

Acceptance scenarios:
1. Given question 12 with only version 1 in `draft`, When the teacher adds it to a quiz and tries to open the quiz for attempts, Then opening is blocked with "Question 'Ohm's law' has no ready version".
2. Given 30 AI-drafted versions in `draft` with source `ai_draft`, When the teacher selects 25 and chooses "Approve", Then those 25 become `ready` with `approved_by` = the teacher and `approved_at` = now; the other 5 stay `draft`.
3. Given an assistant, When they try to approve an AI draft, Then the request is refused (403) even if `assistants_can_edit_questions` is on.
4. Given a random quiz slot drawing from "Chapter 2", When question 15's latest version is `draft` and version 1 is `ready`, Then version 1 of question 15 is eligible to be drawn.

### US-4 Delete or retire a question (P1)
As a teacher, I want to delete questions; if they were used in attempts, they must be retired instead of destroyed so that old attempts and grades stay intact.

Acceptance scenarios:
1. Given question 20 never used in any quiz slot or attempt, When the teacher deletes it, Then the question, its versions and its tag links are removed.
2. Given question 21 whose version 2 appears in 300 attempts, When the teacher deletes it, Then every version of question 21 gets status `hidden`, the question disappears from the default bank list, and the 300 attempts still render version 2.
3. Given the bank list with filter "Show hidden" on, When the teacher selects hidden question 21 and chooses "Restore", Then its latest version becomes `ready` again.
4. Given question 21 is hidden and a random slot draws from its category, When attempts are created, Then question 21 is never drawn.

### US-5 Organise categories (P1)
As a teacher, I want a tree of categories so that I can group questions by chapter and difficulty and draw random questions from them.

Acceptance scenarios:
1. Given root category "Default", When the teacher creates "Chapter 3" under it and "Hard" under "Chapter 3", Then the tree shows Default > Chapter 3 > Hard.
2. Given "Chapter 3" contains 14 questions, When the teacher deletes it without choosing a destination, Then the deletion is refused with "Move or delete the 14 questions first, or choose a destination category".
3. Given "Chapter 3" contains 14 questions and subcategory "Hard", When the teacher deletes it with destination "Default", Then the 14 questions move to "Default", "Hard" becomes a child of "Default", and "Chapter 3" is removed.
4. Given category ID number "CH3" already exists in this bank, When the teacher sets ID number "CH3" on another category, Then the save is rejected with "ID number already used in this bank".
5. Given "Default" is the only root category, When the teacher tries to delete it, Then the request is refused.

### US-6 Find questions fast (P1)
As a teacher, I want to filter and search the bank so that I find a question among 2,000 in a few seconds, on my phone.

Acceptance scenarios:
1. Given 2,000 questions, When the teacher filters category "Chapter 3" with "include subcategories", type "Short answer", status "Ready", Then only matching questions show, 50 per page, sorted by last modified descending.
2. Given a question with text "عاصمة إقليم كوردستان", When the teacher searches "اقليم كوردستان" (plain alef), Then the question is found (search uses the same standard normalisation as short answers).
3. Given tags "midterm" and "hard" on 40 questions, When the teacher filters by tag "hard", Then only those questions show.

### US-7 Preview a question as a student (P1)
As a teacher, I want to preview and answer a question and see the computed mark so that I can check the answer key before the exam.

Acceptance scenarios:
1. Given a multiple choice question with partial scoring and choices A 50%, B 50%, C -50%, D 0%, When the teacher selects A and C in preview and clicks "Check", Then preview shows fraction 0 (0.5 - 0.5), mark 0.00 out of 1.00, state "Incorrect".
2. Given the same question, When the teacher clicks "Fill in correct response", Then A and B are selected and "Check" shows mark 1.00 out of 1.00.
3. Given any preview, When the teacher closes it, Then no attempt rows exist in the database.
4. Given an essay question with grader information, When the teacher previews and types 120 words, Then preview shows "Word count: 120" and "This question is graded manually", plus the grader information.

### US-8 See history and usage (P1)
As a teacher, I want to see all versions of a question and where it is used so that I know what an edit will affect.

Acceptance scenarios:
1. Given question 7 with versions 1 to 4, When the teacher opens History, Then 4 rows show version number, status, author, date, source (manual, import, ai_draft, copy) and a Preview action for each.
2. Given question 7 is in quiz "Midterm" (always latest) and quiz "Quiz 2" (pinned to version 2), When the teacher opens Usage, Then both quizzes are listed with the version each uses and the attempt count per version (version 3: 120, version 2: 45).

### US-9 Duplicate and move questions (P2)
As a teacher, I want to duplicate a question or move many questions to another category so that I can build variants and reorganise quickly.

Acceptance scenarios:
1. Given question 7 version 4 named "Gravity", When the teacher duplicates it, Then question 30 is created with version 1 copied from version 4, name "Gravity (copy)", the same status, no ID number, the same tags, and source `copy`.
2. Given 25 selected questions in "Default", When the teacher moves them to "Chapter 3", Then all 25 move in one transaction and no new versions are created.

### US-10 Tag questions (P2)
As a teacher, I want to add short tags to questions so that I can label them (for example "final-2025", "hard") and filter by them.

Acceptance scenarios:
1. Given question 7, When the teacher adds tags "Hard" and "hard ", Then one tag "Hard" is stored (tags are unique per bank after trimming and case folding).
2. Given a question with 10 tags, When the teacher adds an 11th, Then it is rejected with "Up to 10 tags per question".

### US-11 Short answer accepts Kurdish and Arabic spelling variants (P1)
As a teacher in Duhok, I want short answers to ignore keyboard spelling variants so that a student who types "اربيل" is not marked wrong when the key is "أربيل".

Acceptance scenarios:
1. Given a short answer question with answer "أربيل" (100%), normalisation `standard`, When a student answers "اربيل", Then the fraction is 1.
2. Given answer "هەولێر", When a student answers "ھەولێر" (with U+06BE heh doachashmee), Then the fraction is 1.
3. Given answer "ئێوە", When a student answers "یێوە", Then the fraction is 0 (ئ is a distinct letter in Kurdish and is never folded).
4. Given answer "2026" and normalisation `standard`, When a student answers "٢٠٢٦", Then the fraction is 1.
5. Given normalisation `none` (Moodle behaviour), When a student answers "اربيل" for key "أربيل", Then the fraction is 0.

### US-12 Matching, numerical and essay grading behave as documented (P1)
As a teacher, I want each type to grade exactly as the editor explains so that students and I can trust the marks.

Acceptance scenarios:
1. Given a matching question with 4 pairs, When a student matches 3 correctly and leaves 1 empty, Then the fraction is 0.75 and the attempt shows "Answer all parts" during the attempt but still grades at submit.
2. Given a numerical answer 9.81 with tolerance 0.05, When a student answers "9.86", Then the fraction is 1; "9.87" gives 0; "٩٫٨١" gives 1.
3. Given a numerical question with no units, When a student answers "9.81 m", Then the response is invalid with "Enter a number only" (not graded wrong during the attempt; at submit it scores 0).
4. Given an essay with max 300 words, When a student submits 340 words, Then the submission is accepted, the essay goes to manual grading, and the grader sees "Word count: 340 (more than the limit of 300)".

### US-13 Read-only bank review by an org manager (P3)
As an org_manager of the Physics department, I want to view and preview questions of department courses so that the exam committee can review an exam before it runs.

Acceptance scenarios:
1. Given org_manager of "Physics" and course "PHYS101" in "Physics", When they open the PHYS101 bank, Then they can list, preview, see history and usage, and every edit button is absent; edit requests return 403.

## 4. Functional requirements

### 4.1 Banks

- FR-001: The system MUST create exactly one question bank per course, lazily on first access or on first question creation, with one root category named "Default" (localised at display time, stored as the key `default`).
- FR-002: A bank MUST belong to exactly one owner. In v1 the only owner type is `course`. The schema MUST allow a later owner type `org_unit` (shared department bank) without migration of existing rows.
- FR-003: Deleting a course MUST NOT delete its bank while any of its question versions is referenced by an attempt; courses are archived, not deleted (courses spec).

Moodle: since 5.0 banks are `mod_qbank` activity instances with types standard/system/preview (`public/question/classes/local/bank/question_bank_helper.php` TYPE_STANDARD, TYPE_SYSTEM, TYPE_PREVIEW); a course may have several. Kani differs: one plain bank per course, no "bank as an activity", because the 5.0 migration confused users (docs: "banks that look empty", docs-findings.md). Shared banks later.

### 4.2 Categories

- FR-010: A category MUST have a name (1 to 255 characters after trimming), an optional description (rich text), an optional ID number (1 to 100 characters), a parent (null for root) and a position among siblings.
- FR-011: Category ID numbers MUST be unique within a bank. An empty ID number MUST be stored as NULL.
- FR-012: Sibling category names MUST be unique within the same parent (comparison after trimming and case folding).
- FR-013: Category depth MUST NOT exceed 6 levels including the root (guess; see open questions).
- FR-014: The system MUST refuse to delete the last remaining root category of a bank.
- FR-015: Deleting a category that contains questions MUST require a destination category in the same bank; questions MUST move to the destination and child categories MUST move to the deleted category's parent (or to the destination when the deleted category is a root). Without a destination, deletion of a non-empty category MUST be refused.
- FR-016: Moving a category under one of its own descendants MUST be refused.
- FR-017: The system MUST show, per category, the number of non-hidden questions, and with "include subcategories" the recursive count.

Moodle: `public/question/classes/category_manager.php`: `add_category()` rejects blank names (`categorynamecantbeblank`) and duplicate ID numbers per context (`idnumber_is_unique_in_context`, error `idnumbertaken`); `require_can_delete_category()` refuses the top category (`cannotdeletetopcat`) and the only child of top (`cannotdeletecate`); `delete_category()` sends children to the grandparent. Kani differs: no hidden "top" category (a real root instead), sibling names unique (Moodle allows duplicates, which makes category paths in import files ambiguous), and Kani refuses to delete a non-empty category instead of silently deleting/hiding its questions.

### 4.3 Questions and versions

- FR-020: A question (stable identity) MUST belong to one category and carry an optional ID number unique within the bank.
- FR-021: Every question MUST have at least one version. A version MUST hold: type, name, question text, general feedback, default mark, type-specific content (section 5.6), status, source, author and creation time.
- FR-022: Version numbers MUST start at 1 and increase by 1 per question, never reused, even after a version is deleted. Concurrent saves MUST NOT produce duplicate numbers (unique constraint plus row lock on the question).
- FR-023: Saving changes to a version whose status is `ready` or `hidden`, or which is used (referenced by any quiz slot pin or attempt), MUST create a new version and leave the old one unchanged.
- FR-024: Saving changes to a version that is `draft` and unused MUST update that version in place.
- FR-025: The type of a question MUST NOT change between versions. Changing type requires a new question.
- FR-026: Name MUST be 1 to 255 characters; if empty on save, it MUST default to the first 80 characters of the plain-text question text, and if that is also empty, to "Question" plus the question id.
- FR-027: Question text MUST be non-empty for every type.
- FR-028: Default mark MUST be a number with up to 3 decimal places, greater than 0 and at most 1000 for gradable types, and exactly 0 for `description`. Default value 1.
- FR-029: Rich text (question text, feedback, choice text, matching stems, grader information, essay template) MUST be sanitised with an allowlist (paragraphs, lists, tables, b, i, u, sub, sup, span with `dir` and `lang`, img with Kani media sources only, KaTeX delimiters kept as text). Scripts, event handlers, iframes and external images MUST be removed.
- FR-030: Images MUST be stored through the files and media service and referenced by media id, so that a new version can reuse the same image without copying bytes.
- FR-031: Content of a version MUST be validated against the per-type DTO before saving (section 5.6); invalid content MUST be rejected with field-level messages in the user's locale.

Moodle: `public/question/type/questiontypebase.php` `save_question()` "Always creates a new question and version record", gets the number from `public/question/classes/versions.php` `get_next_version()` (uses `question_bank_entries.nextversion` inside a transaction); ID number unique per category (`questiontypebase.php` lines 449 to 474). `edit_question_form.php` validation: default mark must not be negative (`defaultmarkmustbepositive`). `description/questiontype.php` `save_question()` forces `defaultmark = 0`. Kani differs: unused drafts edit in place, because Moodle's "new version on every save" causes the version bloat users complain about (community-demand.md item 17), and ID numbers are unique per bank, not per category, so they work as stable references across moves.

### 4.4 Statuses

- FR-040: Status values MUST be `draft`, `ready`, `hidden`. New questions default to `ready` when created manually, and to `draft` when created by the AI helper.
- FR-041: Status changes MUST apply to one version in place and MUST NOT create a new version.
- FR-042: Allowed transitions: draft to ready (approve), ready to draft, draft to hidden, ready to hidden, hidden to ready (restore), hidden to draft. Transition to `ready` MUST re-validate content.
- FR-043: A version with source `ai_draft` MUST NOT become `ready` without a human approval recorded in `approved_by` and `approved_at`; the approving user MUST be a teacher of the course or a site_admin.
- FR-044: Changing the status of a version used by a quiz whose window is open or which has pre-created attempts MUST show a warning listing those quizzes before the change is applied.

Moodle: `public/question/classes/local/bank/question_version_status.php` (constants `ready`, `draft`, `hidden`); `public/question/bank/editquestion/classes/external/update_question_version_status.php` updates `question_versions.status` in place and fires `question_updated`. Kani adds the AI approval rule (brief: "AI drafts; a teacher approves").

### 4.5 Which version a quiz uses

- FR-050: A quiz slot that references a question without a pinned version ("always latest") MUST resolve, at the moment an attempt is created (including pre-creation), to the highest-numbered version whose status is not `draft`.
- FR-051: If every version of a question in a fixed slot is `draft`, the quiz MUST NOT be opened for attempts and pre-creation MUST fail with an error naming the question.
- FR-052: A pinned slot MUST always use its pinned version, whatever its status.
- FR-053: A random slot MUST draw only questions whose highest non-draft version has status `ready`, and MUST use that version. Questions whose highest non-draft version is `hidden` MUST NOT be drawn. `description` questions MUST NOT be drawn.
- FR-054: An attempt MUST store the exact version id per question; nothing in this spec may change which version an existing attempt uses (regrade with a newer version is a quiz spec action).
- FR-055: A version referenced by any attempt MUST NOT be deleted (database RESTRICT).

Moodle: `public/mod/quiz/classes/question/bank/qbank_helper.php` `get_question_structure()` resolves `COALESCE(qr.version, usableversion, anyversion)` where `usableversion = MAX(version) WHERE status <> 'draft'` (so a hidden latest version is still used); `public/mod/quiz/locallib.php` `quiz_start_new_attempt()` throws `questiondraftonly`. Random: `public/question/engine/bank.php` `get_questions_from_categories()` picks `qv.status = 'ready'` with no later `ready` version, so in Moodle a question whose latest version is hidden can still be drawn through an older ready version. Kani differs on that last point (FR-053): a deleted (hidden) question must never be drawn.

### 4.6 Delete and restore

- FR-060: Deleting a question that is not used anywhere MUST remove the question, all versions, tag links and media links in one transaction.
- FR-061: Deleting a question that is used (any version referenced by a quiz slot or attempt) MUST set every version to `hidden` and keep all rows.
- FR-062: Hidden questions MUST be excluded from the default bank list and from quiz "add question" pickers, and shown with a filter "Show hidden".
- FR-063: Restore MUST set the highest version of a hidden question to `ready` after content validation.
- FR-064: Bulk delete MUST report how many questions were removed and how many were hidden.

Moodle: `public/lib/questionlib.php` `question_delete_question()`: "Do not delete a question if it is used by an activity module. Just mark the version hidden"; usage check `questions_in_use()`. Kani differs: deletion is per question, not per version, and unused versions of a used question are kept for history (simpler for teachers, no gaps in history).

### 4.7 Duplicate, move, tags

- FR-070: Duplicate MUST create a new question in the same category with version 1 copied from the selected version, name suffixed " (copy)" (localised), ID number empty, same tags, source `copy`, same status (except `hidden`, which becomes `draft`).
- FR-071: Move MUST change the category of selected questions within the same bank in one transaction, without creating versions.
- FR-072: Tags MUST be bank-scoped labels of 1 to 50 characters; uniqueness is on the standard-normalised, case-folded name; at most 10 tags per question; tags attach to the question, not to a version.
- FR-073: Unused tags (no links) MAY be removed by a nightly job.

Moodle: tags are per `question` row (that is, per version) via `core_tag`; `question/bank/tagquestion/`. Kani differs: tags on the stable question so that a new version does not need tag copying. Random-by-tag is out of scope for v1.

### 4.8 Bank list, search and filters

- FR-080: The bank list MUST support filters: category (with "include subcategories"), type, status (default: draft and ready), tag, author, "used / unused", and free-text search on name, question text and choice/answer text.
- FR-081: Free-text search MUST apply the `standard` normalisation (section 5.2) to both the query and the indexed text.
- FR-082: The list MUST paginate at 50 rows (selectable 20, 50, 100), sorted by last modified descending by default, with sorting by name, type, created date.
- FR-083: Each row MUST show: name, type icon, status, latest version number, mark, tags, usage count (quizzes), last modified, author.
- FR-084: Bulk actions MUST include: move, change status, delete, add tag, export (spec 031).

### 4.9 Preview

- FR-090: Preview MUST render a chosen version (default latest) exactly as in a quiz attempt, apply the question's own shuffle setting with a fresh random order per preview load, and let the teacher answer, "Check", "Fill in correct response" and "Start again".
- FR-091: "Check" MUST call the same grading function as quiz grading (section 5) and show: fraction, mark = fraction x default mark (or a mark the teacher types for the preview), state, specific feedback, general feedback, right answer summary.
- FR-092: Preview MUST NOT write attempts, responses or events to PostgreSQL. Preview state (shuffle order, current response) MUST live in the browser and be sent with each request.
- FR-093: Preview MUST offer direction and locale switching (RTL/LTR) to check how text renders for students in each of the 5 locales.

Moodle: `public/question/bank/previewquestion/classes/question_preview_options.php` (defaults: behaviour `deferredfeedback`, max mark = default mark); previews are stored as real question usages and deleted after 1 day by `public/lib/classes/task/question_preview_cleanup_task.php` (`time() - DAYSECS`). Kani differs: stateless preview, no cleanup job, no rows.

### 4.10 History and usage

- FR-100: History MUST list all versions of a question with number, status, source, author, created time, approver (if any) and actions Preview and "Compare with previous" (side-by-side of text and content).
- FR-101: Usage MUST list each quiz that references the question (fixed slot, pinned slot, or random slot over its category, shown separately), the version each uses, attempt counts per version, and "last used" (latest attempt start).
- FR-102: The editor MUST show the usage summary above the form when the question is used by a quiz that is open or has pre-created attempts (US-2 scenario 2).

Moodle: `public/question/bank/history/`, `public/question/bank/usage/` (lang `qbank_usage`: "The number of quizzes in which the question is used ... and the number of attempts", "Last used").

### 4.11 Question types and grading

The grading rule for each type is in section 5. These FRs fix the contract.

- FR-110: Each type MUST have a pure, stateless grader class implementing `grade(content, response, attemptState): GradeResult`, `isComplete(content, response)`, `isGradable(content, response)`, `validationMessage(content, response)`, `correctResponse(content, attemptState)`, `summariseResponse(...)` and `startState(content, shuffleAllowed, seed)`. Graders MUST NOT read the database, the clock or request data.
- FR-111: Grading output fractions MUST be rounded to 7 decimal places. State MUST be derived: `incorrect` if fraction < 0.000001, `correct` if fraction > 0.999999, otherwise `partial`; `not_answered` if the response is not gradable; `needs_grading` for essays with a gradable response; `invalid` is a display state during an attempt only and grades as `incorrect` with fraction 0 at submit.
- FR-112: Responses to choice-based types MUST store stable choice ids, never display positions, so shuffling and regrading across versions are safe.
- FR-113: Choice and answer ids MUST be generated once (8-character random base32 strings) and kept when a choice is edited, so that a later version can be mapped to an earlier one by id.
- FR-114: Shuffle of choices (single/multiple choice) and of stems (matching) MUST happen only when both the question setting and the quiz setting allow it; matching choices (the dropdown list) MUST always be shuffled.
- FR-115: The attempt state produced by `startState` (section 5.5) MUST be stored with the attempt question by the quiz spec and passed back to every grader call.

Moodle: `public/question/type/multichoice/question.php` `start_attempt()` stores `_order`; `public/question/engine/bank.php` `load_question($questionid, $allowshuffle)` forces `shuffleanswers = false` when the quiz disallows; `public/question/type/match/question.php` `start_attempt()` always shuffles choices and shuffles stems only if `shufflestems`; `public/question/engine/states.php` `graded_state_for_fraction()` thresholds 0.000001 and 0.999999. Kani differs on FR-112: Moodle stores response indexes into `_order` and needs `update_attempt_state_data_for_new_version()` plus an equal-count check (`regradeissuenumchoiceschanged`) to regrade; ids remove that fragility.

### 4.12 Single choice

- FR-120: MUST have 2 to 20 choices; each choice MUST have non-empty text; blank rows in the editor MUST be ignored.
- FR-121: Each choice fraction MUST be in [-1, 1] with up to 7 decimal places; at least one choice MUST have fraction exactly 1.
- FR-122: The student selects at most one choice; selecting none means not answered.
- FR-123: Numbering style MUST be one of `abc`, `ABC`, `123`, `iii`, `III`, `none`, `abjad` (Arabic letters أ ب ج د ...). Default `abc` in English, Kurmanji; `abjad` in Arabic, Badini, Sorani interface defaults (guess; see open questions).
- FR-124: `show_instruction` (show "Select one:") MUST default to false.

Moodle: `public/question/type/multichoice/edit_multichoice_form.php` `validation()`: at least 2 non-blank choices (`notenoughanswers`), single requires max fraction = 1 (`errfractionsnomax`); `questiontype.php` `get_numbering_styles()` = abc, ABCD, 123, iii, IIII, none; `settings.php` defaults `answernumbering = abc`, `shuffleanswers = 1`, `showstandardinstruction = 0`. Kani adds `abjad` and the 20-choice cap (numbering by letter breaks past 26).

### 4.13 Multiple choice

- FR-130: MUST have 2 to 20 choices, and a `scoring` mode: `partial` (default, Moodle behaviour) or `all_or_nothing` (Kani addition).
- FR-131: In `partial` mode, choice fractions MUST be in [-1, 1]; the sum of positive fractions, rounded to 2 decimal places as a fraction (that is, to whole percent), MUST equal 1 (so 3 x 33.33 percent is accepted, 2 x 40 percent is not). Negative fractions are allowed on wrong choices.
- FR-132: In `all_or_nothing` mode, the teacher marks choices correct or incorrect; at least 1 choice MUST be correct; the system stores fraction 1/k on each of the k correct choices and 0 on the others (for export and display), and grading uses "fraction > 0" as the correct set.
- FR-133: `show_num_correct` MAY show "Select 2" style instruction (default off).

### 4.14 True/false

- FR-140: Content MUST hold the correct value (true or false) and optional feedback for each response.
- FR-141: The student sees "True" and "False" (localised labels, True first) as a two-option radio group.

Moodle: `public/question/type/truefalse/question.php` `grade_response()` gives 1 or 0; GIFT import sets `penalty = 1` (`public/question/format/gift/format.php`).

### 4.15 Short answer

- FR-150: MUST have 1 to 20 accepted answers, each with text (1 to 255 characters after trimming), fraction in [0, 1] and optional feedback; at least one answer MUST have fraction exactly 1.
- FR-151: Options: `case_sensitive` (default false) and `normalisation` level `none`, `standard` (default) or `lenient` (section 5.2).
- FR-152: The first answer in the teacher's order that matches the response MUST decide the fraction and feedback (not the highest-scoring match).
- FR-153: `*` in an answer MUST match any sequence of characters, including none; `\*` MUST match a literal asterisk. Matching MUST be against the whole response.
- FR-154: Matching MUST run in linear time in response length (iterative glob matching, no backtracking regular expressions) and the response MUST be limited to 500 characters.
- FR-155: The editor SHOULD warn when an answer can never match because an earlier answer (for example `*`) already matches everything it would, and when two answers are identical after normalisation.

Moodle: `public/question/type/shortanswer/question.php` `compare_string_with_wildcard()` (NFC normalisation via `safe_normalize()`, `preg_split('/(?<!\\\\)\*+/')`, `.*`, flag `i` when case-insensitive, `trim()` on the response only); grading strategy `question_first_matching_answer_grading_strategy` in `public/question/type/questionbase.php`; form `edit_shortanswer_form.php` requires one answer with fraction 1 (`fractionsnomax`). Kani adds normalisation levels, whitespace collapsing and the linear-time matcher.

### 4.16 Numerical

- FR-160: MUST have 1 to 20 answers, each a decimal number (or `*` meaning any number), an absolute tolerance >= 0, a fraction in [0, 1] and optional feedback; at least one answer MUST have fraction exactly 1.
- FR-161: The first answer in order whose interval [value - tolerance, value + tolerance] contains the response decides the fraction. `*` matches any valid number.
- FR-162: Comparison MUST use exact decimal arithmetic (bcmath, scale 12), not floating point.
- FR-163: Unit mode MUST be `none` (default) or `optional`. In `optional` mode the teacher lists units with multipliers (first unit is the base, multiplier 1); a response may carry one listed unit or no unit.
- FR-164: The editor MAY accept a range "9.76..9.86" and convert it to value 9.81, tolerance 0.05.

Moodle: `public/question/type/numerical/question.php` `get_matching_answer()` (first answer within tolerance, scaled then raw value), `qtype_numerical_answer::get_tolerance_interval()` (nominal: tolerance plus epsilon `10^-precision`), `apply_unit_penalty()`; `questiontype.php` `qtype_numerical_answer_processor::apply_units()`. Kani differs: exact decimals instead of epsilon, unknown units are invalid instead of silently graded on the raw number, graded units with penalty are later.

### 4.17 Essay

- FR-170: Response format MUST be `editor` (rich text, default), `plain` or `none` (attachments only).
- FR-171: Options: response required (default true), minimum and maximum words (each null or 1 to 10,000; max >= min), box lines (default 15), response template, grader information (visible to graders only).
- FR-172: Attachments: allowed count 0 to 10 (default 0), required count 0 to allowed, accepted file types (default pdf, jpg, jpeg, png), max bytes per file (default 10 MB, capped by the site upload limit). `none` format MUST require at least 1 attachment.
- FR-173: Word limits MUST NOT block submission. A response outside the limits MUST show a live warning during the attempt, still be accepted at submit and auto-submit, and show the count with the limit to the grader.
- FR-174: An essay with a gradable response MUST get state `needs_grading` and no fraction until a grader enters a mark; an essay with no response MUST get `not_answered` with fraction 0, which a grader MAY still override.

Moodle: `public/question/type/essay/question.php` (`check_input_word_count()`, `get_word_count_message_for_review()`, `make_behaviour()` forces `manualgraded`); `questiontype.php` `response_formats()` (editor, editorfilepicker, plain, monospaced, noinline), `attachment_options()` (0, 1, 2, 3, unlimited); `edit_essay_form.php` validation (`mustattach`, `mustrequire`, `mustrequirefewer`, `err_maxminmismatch`). Kani differs: `editorfilepicker` and `monospaced` are folded into `editor` and `plain`; attachment count is capped at 10 instead of "unlimited".

### 4.18 Matching

- FR-180: MUST have at least 2 pairs (stem with rich text, answer with plain text up to 255 characters) and pairs plus distractors MUST total at least 3; at most 20 pairs and 10 distractors.
- FR-181: Answers with identical text (after trimming) MUST collapse into one choice in the dropdown; a stem's correct choice is that shared choice.
- FR-182: Option `shuffle_stems` (default true). Dropdown choices are always shuffled.

Moodle: `public/question/type/match/edit_match_form.php` `validation()` (2 sub-questions and 3 answers, `notenoughqsandas`; `nomatchinganswerforq`); `questiontype.php` `initialise_question_instance()` deduplicates choices by exact answer text and treats rows with empty stem as distractors.

### 4.19 Description

- FR-190: A description has text only, default mark 0, is not numbered as a question in quizzes, is never graded and never drawn by random slots.

Moodle: `public/question/type/description/questiontype.php` (`is_real_question_type()` false, `is_usable_by_random()` false, `actual_number_of_questions()` 0, default mark forced to 0).

## 5. Business rules and calculations

### 5.1 Version state machine

```mermaid
stateDiagram-v2
    [*] --> draft: created by AI helper or saved as draft
    [*] --> ready: created manually (default) or imported
    draft --> draft: edit (in place if unused)
    draft --> ready: approve (content valid; AI draft needs approved_by)
    ready --> draft: set to draft (warn if used by open quiz)
    ready --> hidden: delete used question / hide
    draft --> hidden: delete used question / hide
    hidden --> ready: restore (content valid)
    hidden --> draft: set to draft
    ready --> [*]: delete (only if question unused)
    draft --> [*]: delete (only if question unused)
```

Editing a `ready` or `hidden` version, or any used version, never changes it: it creates version n+1 with the status chosen in the form (default `ready`).

"Used" means: referenced by `attempt_questions.question_version_id`, or pinned by `quiz_slots.question_version_id`. The quiz spec sets `question_versions.first_used_at` when a version first enters an attempt.

### 5.2 Text normalisation for short answers and bank search

Applied to both the response and each accepted answer before matching. Steps in order:

| Step | `none` (Moodle parity) | `standard` (default) | `lenient` (Arabic-focused) |
| --- | --- | --- | --- |
| 1. Unicode | NFC | NFC, then NFKC only for characters in U+FB50 to U+FDFF and U+FE70 to U+FEFF (Arabic presentation forms from PDFs) | same as standard |
| 2. Invisible characters removed | no | U+200B ZWSP, U+200C ZWNJ, U+200D ZWJ, U+200E LRM, U+200F RLM, U+061C ALM, U+FEFF BOM, U+202A to U+202E, U+2066 to U+2069 | same |
| 3. Tatweel U+0640 removed | no | yes | yes |
| 4. Arabic diacritics removed | no | U+064B to U+065F, U+0670, U+06D6 to U+06ED | same |
| 5. Alef forms: أ U+0623, إ U+0625, آ U+0622, ٱ U+0671 to ا U+0627 | no | yes | yes |
| 6. Yeh forms: ى U+0649, ي U+064A to ی U+06CC | no | yes | yes |
| 7. Kaf forms: ك U+0643, ڪ U+06AA to ک U+06A9 | no | yes | yes |
| 8. Heh doachashmee ھ U+06BE to ه U+0647 | no | yes | yes |
| 9. Teh marbuta ة U+0629 to ه U+0647; ؤ U+0624 to و U+0648; ئ U+0626 to ی U+06CC; hamza ء U+0621 removed | no | no | yes |
| 10. Digits: ٠-٩ U+0660 to U+0669 and ۰-۹ U+06F0 to U+06F9 to 0-9; ٫ U+066B to "."; ٬ U+066C to ","; ٪ U+066A to "%" | no | yes | yes |
| 11. Punctuation: ، U+060C to ","; ؛ U+061B to ";"; ؟ U+061F to "?" | no | yes | yes |
| 12. Whitespace: trim; runs of whitespace (including U+00A0, U+2009, U+202F) to one space | trim only | yes | yes |
| 13. Case: if not case sensitive, Unicode case folding (`mb_convert_case(MB_CASE_FOLD)`) | yes | yes | yes |

Never folded at any level, because they are distinct Kurdish letters: ێ U+06CE, ۆ U+06C6, ڕ U+0695, ڵ U+06B5, ە U+06D5, ڤ U+06A4, پ, چ, ژ, گ; and at `none`/`standard` also ئ U+0626 (Kurdish vowel carrier). Kurmanji Latin letters ê, î, û, ç, ş are not folded to e, i, u, c, s.

Wildcard handling: `*` and `\` are protected before normalisation and restored after it, so normalisation never creates or removes a wildcard.

Test vectors (answer, response, level, expected fraction for an answer worth 1):

| Answer | Response | Level | Fraction |
| --- | --- | --- | --- |
| أربيل | اربيل | standard | 1 |
| أربيل | اربيل | none | 0 |
| هەولێر | ھەولێر | standard | 1 |
| كركوك | کرکوک | standard | 1 |
| مُحَمَّد | محمد | standard | 1 |
| بغداد | بـــغداد | standard | 1 |
| 2026 | ٢٠٢٦ | standard | 1 |
| 2026 | ۲۰۲۶ | standard | 1 |
| علي | على | standard | 1 |
| ئێوە | یێوە | standard | 0 |
| ئێوە | یێوە | lenient | 1 |
| دێ | دی | lenient | 0 |
| مدرسة | مدرسه | standard | 0 |
| مدرسة | مدرسه | lenient | 1 |
| New York | "  new   york " | standard, case-insensitive | 1 |
| New York | "new  york" | none, case-insensitive | 0 (Moodle does not collapse inner spaces) |
| Hewlêr | hewlêr | standard, case-insensitive | 1 |
| Hewlêr | Hewler | standard | 0 |
| photo*synthesis | photosynthesis | standard | 1 |
| 5\* | 5* | standard | 1 |
| 5\* | 55 | standard | 0 |

### 5.3 Grading formulas

Notation: `f(c)` is the fraction of choice c; `S` is the set of selected choice ids; `R` is the response.

| Type | Complete (answered) when | Fraction |
| --- | --- | --- |
| single_choice | exactly one choice id selected | `f(selected)`; may be negative (min = lowest choice fraction); 0 if none selected |
| multi_choice, partial | at least one selected | `clamp(sum of f(c) for c in S, 0, 1)` |
| multi_choice, all_or_nothing | at least one selected | 1 if S equals the correct set exactly, else 0 |
| true_false | true or false chosen | 1 if R equals correct value, else 0 |
| short_answer | normalised response non-empty (the string "0" counts as an answer) | fraction of the first matching answer in order; 0 if none matches |
| numerical | response parses as a number and (unit mode none: no unit text) or (unit mode optional: no unit or a listed unit) | fraction of the first answer in order with `abs(x - value) <= tolerance`, where `x = number / multiplier(unit)` if a unit was given; `*` matches any valid number; 0 if none matches |
| essay | text non-empty (and within type rules) or at least one allowed attachment | null until graded manually; fraction = mark / max mark when graded |
| matching | every stem has a choice | `(stems matched correctly) / (number of stems)`; unanswered stems count as wrong |
| description | never | not graded |

Examples (each answer worth 1 mark unless stated):

| Question | Response | Fraction |
| --- | --- | --- |
| Single: A 1, B 0, C -0.25 | C | -0.25 |
| Multi partial: A 0.5, B 0.5, C -0.5, D -0.5 | A, B, C | 0.5 |
| Multi partial: same | C, D | 0 (clamped) |
| Multi all_or_nothing: correct {A, B} | A | 0 |
| Multi all_or_nothing: correct {A, B} | A, B | 1 |
| Numerical 9.81 +/- 0.05 | 9.76 | 1 (boundary included) |
| Numerical 9.81 +/- 0.05 | 9.7599 | 0 |
| Numerical 2.5 (base m), units m=1, cm=100, optional | "250 cm" | 1 |
| Numerical 2.5, units optional | "2.5 km" (km not listed) | invalid during attempt, 0 at submit |
| Matching 4 stems | 3 correct, 1 empty | 0.75 |

Mark shown in preview = round(fraction x default mark, 2) for display. Quiz marks (slot max mark, decimals, totals, negative totals) belong to the quiz spec.

### 5.4 Numerical response parsing

1. Apply digit and separator mapping of section 5.2 step 10; map U+2212 minus to "-"; remove spaces, U+00A0, U+2009, U+202F.
2. If the response contains "," (after step 1), it MUST be invalid with message "Do not use commas. Use . for decimals" (Moodle in English rejects thousands separators too: `contains_thousands_seaparator()`, string `pleaseenteranswerwithoutthousandssep`).
3. Exponents: `e`, `E`, `x10^`, `×10^`, `*10**` followed by an optional sign and digits are accepted (Moodle `apply_units()` regex).
4. The number is the longest prefix matching `[+-]?(\d+(\.\d*)?|\.\d+)(e[+-]?\d+)?`; the remainder, trimmed, is the unit text (unit text before the number when the unit position is `left`).
5. Unit text must exactly equal (case-sensitive) a listed unit in `optional` mode, or be empty.

### 5.5 Attempt state per type

| Type | State stored per attempt question (JSON) |
| --- | --- |
| single_choice, multi_choice | `{"order": ["k3d9a2f1", "p0x8...", ...]}` (choice ids in display order) |
| matching | `{"stem_order": [pair ids], "choice_order": [choice ids]}` |
| others | `{}` |

Seeded shuffle: the quiz spec passes a seed per attempt question; `startState` uses a Fisher-Yates shuffle with that seed so a re-created state is reproducible in tests.

### 5.6 Content JSON schemas (one per type)

Every `content` document has `"schema": 1`. Rich-text fields are sanitised HTML strings; media appear as `<img src="kani-media:{uuid}">`. Ids are 8-character base32 strings.

single_choice and multi_choice:
```json
{
  "schema": 1,
  "choices": [
    {"id": "k3d9a2f1", "text": "<p>9.81 m/s²</p>", "fraction": "1.0000000", "feedback": ""},
    {"id": "p0x8m4qa", "text": "<p>8.9 m/s²</p>", "fraction": "0.0000000", "feedback": "<p>That is on Mars? No.</p>"}
  ],
  "shuffle": true,
  "numbering": "abc",
  "show_instruction": false,
  "scoring": "partial",
  "show_num_correct": false,
  "feedback": {"correct": "", "partial": "", "incorrect": ""}
}
```
`scoring` and `show_num_correct` are present only for multi_choice. Fractions are decimal strings to avoid float drift.

true_false:
```json
{"schema": 1, "correct": true, "feedback_true": "", "feedback_false": ""}
```

short_answer:
```json
{
  "schema": 1,
  "case_sensitive": false,
  "normalisation": "standard",
  "answers": [
    {"id": "a7c2k9d0", "text": "أربيل", "fraction": "1.0000000", "feedback": ""},
    {"id": "b1m3x8q2", "text": "Erbil", "fraction": "1.0000000", "feedback": ""},
    {"id": "c9q2w4e5", "text": "*", "fraction": "0.0000000", "feedback": "<p>Check the spelling.</p>"}
  ]
}
```

numerical:
```json
{
  "schema": 1,
  "answers": [
    {"id": "n4k2d8s1", "value": "9.81", "tolerance": "0.05", "fraction": "1.0000000", "feedback": ""},
    {"id": "n9x3c7v2", "value": "*", "tolerance": "0", "fraction": "0.0000000", "feedback": "<p>Use g = 9.81.</p>"}
  ],
  "units": {"mode": "optional", "position": "right", "list": [{"unit": "m/s²", "multiplier": "1"}, {"unit": "cm/s²", "multiplier": "100"}]}
}
```

essay:
```json
{
  "schema": 1,
  "response_format": "editor",
  "response_required": true,
  "min_words": null,
  "max_words": 300,
  "lines": 15,
  "template": "",
  "grader_info": "<p>Full marks need both laws.</p>",
  "attachments": {"allowed": 2, "required": 0, "file_types": ["pdf", "jpg", "jpeg", "png"], "max_bytes": 10485760}
}
```

matching:
```json
{
  "schema": 1,
  "shuffle_stems": true,
  "pairs": [
    {"id": "m1a2s3d4", "stem": "<p>Duhok</p>", "answer": "Badini"},
    {"id": "m5f6g7h8", "stem": "<p>Sulaymaniyah</p>", "answer": "Sorani"}
  ],
  "distractors": ["Hawrami"],
  "feedback": {"correct": "", "partial": "", "incorrect": ""}
}
```
Choice ids for the dropdown are derived deterministically: one id per distinct answer text, `sha1(normalised text)` first 8 base32 characters.

description:
```json
{"schema": 1}
```

Response JSON (stored by the quiz spec):

| Type | Response |
| --- | --- |
| single_choice | `{"choice": "k3d9a2f1"}` or `{"choice": null}` |
| multi_choice | `{"choices": ["k3d9a2f1", "p0x8m4qa"]}` |
| true_false | `{"value": true}` or `{"value": null}` |
| short_answer | `{"text": "اربيل"}` (raw, as typed) |
| numerical | `{"text": "9.81", "unit": null}` (raw text; unit only if a separate unit selector is used later) |
| essay | `{"text": "<p>...</p>", "format": "html", "files": [file ids]}` |
| matching | `{"m1a2s3d4": "q8w7e6r5", "m5f6g7h8": null}` |

### 5.7 Defaults and limits

| Item | Default | Limit |
| --- | --- | --- |
| Default mark | 1 | > 0 and <= 1000, 3 decimals; description 0 |
| Choices (single/multi) | 4 blank rows in editor | 2 to 20 |
| Short answer answers | 3 blank rows | 1 to 20; 255 chars each |
| Numerical answers | 2 blank rows | 1 to 20 |
| Matching | 3 pairs | 2 to 20 pairs, 0 to 10 distractors |
| Essay attachments | 0 | 0 to 10; 10 MB each default |
| Question text | | 65,535 characters of HTML |
| Response length short answer | | 500 characters |
| Tags | | 10 per question, 50 characters |
| Category depth | | 6 levels (guess) |
| Bank list page | 50 | 100 |

Time zone: all timestamps are `timestamptz`, displayed in the user's time zone (default Asia/Baghdad), Western digits.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View bank list, search, preview, history, usage | teacher, assistant | course |
| View bank list, preview, history, usage | org_manager, org_viewer | org unit (courses in unit and sub-units) |
| Create, edit, duplicate questions | teacher; assistant only if `assistants_can_edit_questions` | course |
| Change status (except approve AI draft) | teacher; assistant only if `assistants_can_edit_questions` | course |
| Approve AI draft (draft to ready, source ai_draft) | teacher | course |
| Delete, restore, bulk move | teacher | course |
| Manage categories | teacher | course |
| Manage tags | teacher; assistant only if `assistants_can_edit_questions` | course |
| Everything above | site_admin | site |
| Any bank access | student, registrar, guest: none | |

Implemented as a `QuestionBankPolicy` reading the fixed role map (users and roles spec). Moodle equivalent: `public/lib/db/access.php` capabilities `moodle/question:add`, `editmine`, `editall`, `viewall`, `useall`, `moveall`, `managecategory` (editingteacher and manager allowed; non-editing teacher gets only `usemine`/`useall`).

## 7. Data model

PostgreSQL, one database per university, no university_id. Ids `bigint generated always as identity`. All enums are `text` with CHECK constraints mirrored by PHP backed enums.

### 7.1 Tables

`question_banks`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| owner_type | text not null | CHECK in ('course', 'org_unit'); v1 writes only 'course' |
| course_id | bigint null | FK courses(id) ON DELETE RESTRICT |
| org_unit_id | bigint null | FK org_units(id) ON DELETE RESTRICT; unused in v1 |
| name | text not null | |
| created_at, updated_at | timestamptz not null | |
Constraints: CHECK ((owner_type = 'course' AND course_id IS NOT NULL AND org_unit_id IS NULL) OR (owner_type = 'org_unit' AND org_unit_id IS NOT NULL AND course_id IS NULL)); UNIQUE (course_id) WHERE owner_type = 'course'.

`question_categories`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| bank_id | bigint not null | FK question_banks ON DELETE CASCADE |
| parent_id | bigint null | FK question_categories(id) ON DELETE RESTRICT |
| name | varchar(255) not null | |
| name_key | varchar(255) not null | trimmed, case-folded, standard-normalised name (set by Action) |
| description | text not null default '' | |
| idnumber | varchar(100) null | |
| position | integer not null default 0 | |
| depth | smallint not null | 1 for root; CHECK depth between 1 and 6 |
| created_at, updated_at | timestamptz | |
Constraints: UNIQUE (bank_id, idnumber) WHERE idnumber IS NOT NULL; UNIQUE NULLS NOT DISTINCT (bank_id, parent_id, name_key); UNIQUE (id, bank_id) (target of the composite FK below). Index (bank_id, parent_id, position).

`questions`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| bank_id | bigint not null | |
| category_id | bigint not null | composite FK (category_id, bank_id) to question_categories(id, bank_id) ON DELETE RESTRICT |
| idnumber | varchar(100) null | |
| type | text not null | CHECK in ('single_choice', 'multi_choice', 'true_false', 'short_answer', 'numerical', 'essay', 'matching', 'description'); same for all versions |
| latest_version_id | bigint null | FK question_versions(id) DEFERRABLE INITIALLY DEFERRED; maintained by Actions |
| usable_version_id | bigint null | highest non-draft version (FR-050); maintained by Actions |
| is_hidden | boolean not null default false | true when usable version is hidden (FR-053, FR-062) |
| created_by | bigint null | FK users ON DELETE SET NULL |
| created_at, updated_at | timestamptz | updated_at = last version or status change |
Constraints: UNIQUE (bank_id, idnumber) WHERE idnumber IS NOT NULL. Indexes: (category_id, is_hidden, updated_at DESC), (bank_id, type), (created_by).

`question_versions`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| question_id | bigint not null | FK questions ON DELETE CASCADE (blocked in practice by attempt FKs that RESTRICT) |
| version | integer not null | CHECK version >= 1 |
| status | text not null | CHECK in ('draft', 'ready', 'hidden') |
| type | text not null | copy of questions.type, CHECK same list |
| name | varchar(255) not null | |
| text | text not null | sanitised HTML |
| general_feedback | text not null default '' | |
| default_mark | numeric(8,3) not null | CHECK (type = 'description' AND default_mark = 0) OR (type <> 'description' AND default_mark > 0 AND default_mark <= 1000) |
| content | jsonb not null | per-type document (section 5.6); validated by DTO; justified: 8 types with different shapes, read whole, never queried by field |
| content_schema | smallint not null default 1 | |
| search_text | text not null | standard-normalised plain text of name, text, choices, answers, stems |
| source | text not null | CHECK in ('manual', 'import', 'ai_draft', 'copy') |
| import_batch_id | bigint null | FK question_import_batches ON DELETE SET NULL (spec 031) |
| created_by | bigint null | FK users ON DELETE SET NULL |
| approved_by | bigint null | FK users ON DELETE SET NULL |
| approved_at | timestamptz null | |
| status_changed_by | bigint null | FK users ON DELETE SET NULL |
| status_changed_at | timestamptz null | |
| first_used_at | timestamptz null | set by the quiz spec when first placed in an attempt |
| created_at | timestamptz not null | |
| updated_at | timestamptz not null | changes only for in-place draft edits and status changes |
Constraints: UNIQUE (question_id, version); CHECK (source <> 'ai_draft' OR status = 'draft' OR approved_by IS NOT NULL). Indexes: (question_id, version DESC); GIN (search_text gin_trgm_ops) (extension pg_trgm); (import_batch_id).

Trigger `question_versions_immutable` (BEFORE UPDATE): raise an exception if any of type, name, text, general_feedback, default_mark, content changes while OLD.status <> 'draft' OR OLD.first_used_at IS NOT NULL. This backs FR-023 at the database level.

`question_version_media`
| Column | Type | Notes |
| --- | --- | --- |
| question_version_id | bigint not null | FK question_versions ON DELETE CASCADE |
| file_id | bigint not null | FK files ON DELETE RESTRICT |
| media_uuid | uuid not null | the id used in `kani-media:{uuid}` |
PK (question_version_id, media_uuid). Index (file_id).

`question_tags`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| bank_id | bigint not null | FK question_banks ON DELETE CASCADE |
| name | varchar(50) not null | as first typed |
| name_key | varchar(50) not null | normalised, case-folded |
| created_at | timestamptz | |
UNIQUE (bank_id, name_key).

`question_tag_links`
| Column | Type | Notes |
| --- | --- | --- |
| question_id | bigint not null | FK questions ON DELETE CASCADE |
| tag_id | bigint not null | FK question_tags ON DELETE CASCADE |
PK (question_id, tag_id). Index (tag_id).

Course setting (courses spec, `courses.settings` JSONB or column): `assistants_can_edit_questions boolean default false`.

### 7.2 References from the quiz spec (for consistency)

`quiz_slots.question_id` FK questions ON DELETE RESTRICT; `quiz_slots.question_version_id` FK question_versions ON DELETE RESTRICT (pin); `quiz_slots.random_category_id` FK question_categories ON DELETE RESTRICT; `attempt_questions.question_version_id` FK question_versions ON DELETE RESTRICT; `attempt_questions.state` JSONB (section 5.5).

### 7.3 Diagram

```mermaid
erDiagram
    courses ||--o| question_banks : "has (v1)"
    question_banks ||--o{ question_categories : has
    question_categories ||--o{ question_categories : parent
    question_categories ||--o{ questions : groups
    question_banks ||--o{ question_tags : has
    questions ||--o{ question_tag_links : tagged
    question_tags ||--o{ question_tag_links : links
    questions ||--|{ question_versions : versions
    question_versions ||--o{ question_version_media : uses
    files ||--o{ question_version_media : stores
    question_versions ||--o{ attempt_questions : "exact version (quiz spec)"
    questions ||--o{ quiz_slots : "fixed (quiz spec)"
    question_versions ||--o{ quiz_slots : "pinned (quiz spec)"
    question_categories ||--o{ quiz_slots : "random from (quiz spec)"
```

### 7.4 Laravel structure

- Models: `QuestionBank`, `QuestionCategory`, `Question`, `QuestionVersion`, `QuestionTag`, each with a Query Builder (`QuestionQueryBuilder::inCategoryTree()`, `->visible()`, `->search()`, `->withUsageCounts()`).
- DTOs (spatie/laravel-data): `SingleChoiceContent`, `MultiChoiceContent`, `TrueFalseContent`, `ShortAnswerContent`, `NumericalContent`, `EssayContent`, `MatchingContent`, `DescriptionContent`, `QuestionVersionData`, `GradeResult`.
- Actions: `EnsureCourseBank`, `CreateCategory`, `UpdateCategory`, `MoveCategory`, `DeleteCategory`, `CreateQuestion`, `SaveQuestionVersion` (in place or new version), `ChangeVersionStatus`, `ApproveDrafts`, `DeleteQuestions`, `RestoreQuestion`, `DuplicateQuestion`, `MoveQuestions`, `SyncQuestionTags`, `GradePreview`.
- Graders: `App\Domain\Questions\Grading\{SingleChoice,MultiChoice,TrueFalse,ShortAnswer,Numerical,Essay,Matching,Description}Grader`; `TextNormaliser` (levels), `GlobMatcher`, `NumberParser`, `WordCounter`.
- Pest: unit tests per grader with the tables of section 5 as datasets; feature tests per Action and Policy; a migration test that asserts the immutability trigger.

## 8. Events, notifications and audit

| Domain event (fired by Action) | Audit log entry | Notification |
| --- | --- | --- |
| `QuestionCreated` | yes: question id, version 1, type, source | none |
| `QuestionVersionCreated` | yes: from version n to n+1, actor | none |
| `QuestionVersionUpdatedInPlace` (draft) | no (drafts only) | none |
| `QuestionVersionStatusChanged` | yes: old, new status, actor | none |
| `QuestionDraftsApproved` (AI) | yes: version ids, approver | none |
| `QuestionsDeleted` / `QuestionsHidden` | yes: ids, counts | none |
| `QuestionRestored` | yes | none |
| `QuestionsMoved` | yes: from, to category, ids | none |
| `QuestionCategoryCreated` / `Updated` / `Deleted` | yes | none |
| `UsedQuestionEdited` (version created or status changed while used by a quiz that is open or has pre-created attempts) | yes, flagged `exam_sensitive` | in-app to other teachers of the course: "Ahmad edited 'Gravity' used in Midterm (version 4)" |

Moodle fires `\core\event\question_created`, `question_updated`, `question_deleted`, `question_moved`, `question_viewed`, `question_category_created/updated/deleted/moved/viewed` (`public/lib/classes/event/`). Kani does not log views or previews (noise, no dispute value).

Channels: in-app only for this spec. No email, push or WhatsApp.

## 9. Interface notes

- Bank screen. Classic: left sidebar with category tree (collapsible), table on the right. Modern: category picker as a top filter chip, results as cards on phones, table on wide screens; command palette entries "New single choice question", "Import questions", "Find question".
- Phone-first: the editor is one column; choices reorder with a drag handle and with up/down buttons (drag is unreliable on cheap Android phones); fractions chosen from a select of common values (100, 90, 83.33, 80, 75, 70, 66.67, 60, 50, 40, 33.33, 30, 25, 20, 16.67, 14.29, 12.5, 11.11, 10, 5, 0 and the negatives) plus "Other".
- RTL: all layout with logical CSS properties; each rich-text field has a direction toggle (auto, RTL, LTR) stored as `dir` on the paragraph; mixed Arabic-script text with Latin formulas and KaTeX must render correctly; numbering `abjad` renders أ، ب، ج، د.
- Locales: Badini, Sorani, Kurmanji, Arabic, English for all labels, validation messages and type names; True/False labels localised; numbers, marks, ids and times in Western digits in every locale.
- States: empty bank ("Create your first question" and "Import from Moodle"), loading skeletons, validation errors inline per field, usage warning banner (US-2), hidden filter badge, draft badge (brick colour reserved for AI: AI drafts show the AI marker, not plain draft).
- Short answer editor shows the normalisation level with a "Test a response" box that shows the normalised forms and which answer matched.
- Preview opens in a drawer (Modern) or a modal (Classic) with a student-like frame and a locale/direction switch.

## 10. Performance and Octane notes

- Bank list: one query with joins to `latest_version_id` and a lateral count of tags; usage counts from a cached aggregate (Redis, 60 s TTL, key per course) so the list never does per-row queries. Budget: at most 6 queries per page load.
- Search: `search_text` trigram GIN index; queries normalised in PHP before binding.
- Version content is immutable once ready or used: cache decoded DTOs in Redis under `qv:{id}` (university prefix applies) without expiry; drafts are never cached.
- Graders are pure and stateless, safe as Octane singletons; `TextNormaliser` keeps only constant tables (no request data in static properties).
- Bulk actions (move, status, delete of up to 1,000 questions) run in one transaction with set-based `UPDATE ... WHERE id = ANY(?)`; beyond 1,000 they are queued on the default queue (never the exam queue).
- Pre-creation of attempts (quiz spec) resolves versions with one query using `questions.usable_version_id`, which is why it is denormalised.

## 11. Edge cases

- Two teachers save the same ready version at the same time: both get new versions n+1 and n+2 (row lock on `questions`); the second sees "Another teacher saved version 4 while you were editing; your changes are version 5" and a compare link.
- A teacher edits a draft version that a quiz slot pins: a pin counts as use, so a new version is created and the pin stays on the old one.
- Choice deleted in version 4 that a student chose in version 3: the attempt still renders version 3, unaffected. Regrade to version 4 (quiz spec) maps by choice id; a response pointing to a removed id grades as that choice not selected.
- Multi choice partial where positive fractions sum to 99.99 percent because of thirds (3 x 33.33): accepted, because the sum is rounded to whole percent before the check (Moodle `edit_multichoice_form.php`: `round($totalfraction, 2) != 1`). A sum of 99 percent is rejected.
- Short answer key "0": the response "0" is an answer (not empty).
- Short answer response of only invisible characters: after normalisation empty, so not answered.
- Short answer with `*` as the only answer and fraction 1: allowed, every non-empty response is correct; the editor warns.
- Numerical "-0" equals "0"; "1e400" is rejected as out of range (absolute value above 10^100).
- Numerical with Arabic decimal separator "٣٫١٤" parses as 3.14; "3,14" is invalid with the comma message.
- Matching where two pairs share the same answer "Sorani": the dropdown shows "Sorani" once; both stems are right with it.
- Matching with a distractor equal to a pair answer: collapses into one choice (no duplicate in dropdown).
- Essay template unchanged by the student: treated as no response (Moodle `is_same_response()` ignores the template).
- Essay attachment of a type not in the list: rejected at upload with the allowed list shown.
- Category delete chooses a destination inside the category being deleted: refused.
- Moving a question into a category of another bank: refused (composite FK).
- Image used by version 3 removed from version 4: file kept while version 3 exists (RESTRICT on files).
- A teacher loses the teacher role mid-edit: save returns 403; the draft text stays in the browser (local storage) for recovery.
- Description question placed in a random category: never drawn.

## 12. Out of scope for v1

| Item | Later spec (suggested) |
| --- | --- |
| Shared banks per department or across a teacher's courses (`owner_type = org_unit`, bank members) | 03x shared question banks |
| Other types: gap select, drag and drop (3), cloze, calculated (3), ordering, random short-answer matching | later question types spec |
| Hints, penalties, interactive and adaptive behaviours | quiz behaviours spec |
| Numerical graded units with penalty; separate unit selector | later |
| Random selection by tag; tag hierarchy | quiz spec v2 |
| Question comments, custom fields, statistics columns (facility, discrimination) | item statistics spec |
| Aiken import | 031 follow-up |
| Per-question Moodle "penalty" and "hidden" fields beyond status | none |
| Sharing questions with other universities | never (one database per university) |

## 13. Moodle import mapping

Detailed parsing is in spec 031. Type mapping:

| Moodle type | Kani type | Notes |
| --- | --- | --- |
| multichoice, single = 1 | single_choice | fractions copied; numbering ABCD to ABC, IIII to III |
| multichoice, single = 0 | multi_choice, scoring partial | |
| truefalse | true_false | |
| shortanswer | short_answer | `usecase` to `case_sensitive`; normalisation set to `none` on import for exact Moodle parity, teacher may switch (open question) |
| numerical | numerical | tolerance copied; units: showunits 3 to mode none; units with unitgradingtype 0 to optional; graded units become optional with a warning |
| essay | essay | editor and editorfilepicker to editor; plain and monospaced to plain; noinline to none; attachments -1 (unlimited) to 10 |
| match | matching | rows with empty stem to distractors |
| description | description | |
| question status ready / draft / hidden | same | XML export writes `<hidden>1</hidden>` for non-ready |
| question_bank_entries.idnumber | questions.idnumber | per bank; duplicates dropped with warning |
| question_categories tree | question_categories | Moodle "top" dropped |
| tags | question_tags | |

## 14. Open questions

1. Category depth limit of 6: guess. Is any department deeper?
2. Default numbering style per locale (`abjad` for Arabic, Badini and Sorani): guess. Do Kurdish exams use Arabic abjad letters (أ ب ج د) or Kurdish alphabet order (ئا ب پ ت)? Native-speaker check needed.
3. Short answer default normalisation `standard`: confirm with pilot lecturers. Should imported Moodle questions keep `none` (exact parity) or switch to `standard`?
4. Should `lenient` also fold ە (U+06D5) and ه (U+0647) for Kurdish typed on Arabic keyboards? It would break h versus e. Current answer: no.
5. Should legacy Kurdish encodings (ې U+06D0, ؤ used for ۆ) be folded in `standard`? Needs examples from real student input.
6. Negative question marks from single choice: does the pilot want negative totals possible, or quiz totals clamped at 0 (quiz spec decision)?
7. HEIC photos from iPhones for essay attachments: accept and convert to JPEG on the server, or reject? Guess: accept and convert.
8. Should org_manager be able to edit questions during exam-committee review? Current answer: read-only.
9. Spec IDs of the users/roles, courses, files and audit specs this depends on.
