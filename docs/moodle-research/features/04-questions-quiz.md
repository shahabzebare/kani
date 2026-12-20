# 04. Question bank, question types, behaviours and quiz

Source: Moodle 5.3.2 (Build 20261207), read from `public/question/`, `public/mod/quiz/`, `public/mod/qbank/`.

## In short

- Moodle's quiz is three layers: a **question bank** (versioned questions in categories), a **question engine** (question types + behaviours that store every step of every answer), and the **quiz activity** (timing, attempts, layout, review, access rules, reports).
- Kani v1 can drop most of the 16 question types and 10 behaviours. For real university exams it needs: 6 types plus "description", deferred feedback + manual grading, random-from-category, shuffle, per-student time overrides, auto-submit at deadline, password/IP, manual essay grading, regrade, and an Excel grades export.
- CONFLICT WITH BRIEF: **matching** questions, **reopen a never-submitted attempt**, **regrade**, and **pre-created attempts** are not named in the brief but are needed for exams (and matching will appear in every Moodle XML import). Item statistics (facility, discrimination) should follow soon after v1.
- Moodle 5.x moved shared banks into a course activity (`mod_qbank`). Kani should keep banks simple: a course bank plus an optional shared bank per department, all in the university's own database.

---

## 1. Question bank

### 1.1 Categories
- **What:** Teachers group questions into a tree of categories (e.g. "Chapter 3 > Hard"). Random questions are drawn from a category, optionally including sub-categories.
- **Who:** Teachers, question-bank managers.
- **Options:** name, description, parent, ID number (unique per bank), sort order. Moving questions between categories in bulk.
- **Path:** `public/question/bank/managecategories/`, `public/question/classes/category_manager.php`, table `question_categories`.
- **Kani:** **v1**. Needed as the source for random questions.

### 1.2 Banks and sharing (Moodle 5.x `mod_qbank`)
- **What:** Since Moodle 5.0, questions no longer live in course/category/system contexts. Every bank is an instance of the "Question bank" activity (`mod_qbank`), hidden from students. Types: `standard` (teacher-created), `system` (auto-created per course to hold migrated questions), `preview`. A course can have several banks; a quiz can pull questions from any bank the teacher can access ("shared question banks"). The quiz itself also has a private bank of its own questions.
- **Who:** Teachers, admins.
- **Path:** `public/mod/qbank/`, `public/question/classes/local/bank/question_bank_helper.php` (TYPE_STANDARD / TYPE_SYSTEM / TYPE_PREVIEW), `public/question/banks.php`.
- **Kani:** **v1 (simplified)**: one bank per course plus optional shared banks owned by a department or a group of teachers. No "bank as an activity" trick. **Later**: cross-course bank permissions beyond owner/editors.

### 1.3 Versioning and status
- **What:** Each edit creates a new version; old attempts keep pointing at the version they used. A version has a status: `ready`, `draft` (not usable in quizzes yet) or `hidden` (retired, kept because attempts use it). A quiz slot can use "always latest" or a pinned version. History view lists all versions and lets you preview/compare.
- **Path:** tables `question_bank_entries`, `question_versions`, `question_references`; `public/question/bank/history/`, `public/question/classes/local/bank/question_version_status.php`, `public/question/classes/versions.php`.
- **Kani:** **v1** (in brief). Keep `draft` status: it is exactly where AI-drafted questions wait for teacher approval.

### 1.4 Question bank screen features (qbank plugins)
| Feature | What it does | Path | Kani |
| --- | --- | --- | --- |
| Edit / duplicate | Create, edit, copy questions | `question/bank/editquestion/` | v1 |
| Delete | Delete or hide (hide if in use) | `question/bank/deletequestion/` | v1 (soft-retire when used) |
| Preview | Try a question as a student with chosen behaviour, marks, variant | `question/bank/previewquestion/` | v1 |
| History | List versions, preview older ones | `question/bank/history/` | v1 |
| Usage | Which quizzes use this question | `question/bank/usage/` | v1 (stops accidental edits to live exams) |
| Bulk move | Move many questions to another category/bank | `question/bank/bulkmove/` | v1 |
| Tags | Tag questions, filter and draw random by tag | `question/bank/tagquestion/` | later |
| Comments | Reviewers comment on a question | `question/bank/comment/` | later |
| Custom fields | Admin-defined extra fields (e.g. difficulty, outcome) | `question/bank/customfields/` | later |
| Statistics columns | Facility, discrimination, "needs checking" in the bank list | `question/bank/statistics/` | later (needs 7.3) |
| Column chooser / sort order | Choose and order columns | `question/bank/columnsortorder/`, `viewcreator`, `viewquestionname`, `viewquestiontext`, `viewquestiontype` | v1 as a normal table UI, not plugins |
| Filters | Filter by category, subcategories, type, tag, text, status | `public/question/classes/local/bank/` | v1 (category, type, status, text) |
| Flags | Student flags a question during an attempt for later review | `question/toggleflag.php` | v1 (cheap, students expect it) |

### 1.5 Import and export
| Format | What | Path | Kani |
| --- | --- | --- | --- |
| Moodle XML | Full fidelity, all types, images inline (base64) | `question/format/xml/` | **v1 import** (in brief). Export: later (useful for migration out and for sharing). |
| GIFT | Plain-text format teachers write by hand | `question/format/gift/` | **v1 import** (in brief) |
| Aiken | Simplest multiple-choice text format | `question/format/aiken/` | v1 (half a day, very popular with lecturers) |
| Cloze (embedded answers) | Import multianswer text | `question/format/multianswer/` | later |
| Missing word | Old text format | `question/format/missingword/` | never |
| Blackboard 6 | Import from Blackboard packages | `question/format/blackboard_six/` | never (not used in the region) |
| XHTML export | Print-friendly export | `question/format/xhtml/` | never (Kani should print from its own view) |

Import rule to copy from Moodle: unsupported types must not silently disappear. Import should report "12 questions skipped: 8 matching, 4 cloze" so the teacher knows.

---

## 2. Question types

Moodle has 16 types in core (`public/question/type/*`). There is no `random` type folder any more: since 4.3 random slots are stored as `question_set_references` with a filter.

| Type | What the student does | Key options | Kani |
| --- | --- | --- | --- |
| Multiple choice (`multichoice`) | Pick one, or several, answers | single/multi; shuffle choices; numbering (a, A, 1, i, none); fractions per answer incl. negative marks; per-answer feedback; "show standard instruction" | **v1** |
| True/false (`truefalse`) | Pick True or False | feedback each | **v1** |
| Short answer (`shortanswer`) | Type a word or phrase | case sensitive or not; several accepted answers with different fractions; `*` wildcard | **v1**. Note: Arabic/Kurdish normalisation (alef/yeh/kaf forms, Kurdish vs Arabic letters, tatweel, Western vs Eastern digits) is a Kani addition Moodle lacks. |
| Numerical (`numerical`) | Type a number | several answers with tolerance; units with multipliers; unit penalty; units left/right | **v1** (number + tolerance). Units: later. |
| Essay (`essay`) | Write text and/or upload files | response format (HTML editor, editor+files, plain, monospaced, no inline text); required or not; min/max words; attachments count/types/size; response template; grader information | **v1** (online text, word limits, grader info). Attachments: later, but see note. |
| Description (`description`) | Nothing; shows text/images between questions | none | **v1**. Tiny, and used for case-study text above a group of questions. |
| Matching (`match`) | Match each item to an answer from dropdowns | shuffle; at least 2 sub-questions, 3 answers | **CONFLICT WITH BRIEF: v1.** Very common in regional exams and in Moodle XML exports; cheap once multichoice exists. |
| Random short-answer matching (`randomsamatch`) | Matching built from random short-answer questions in a category | number to pick; include subcategories | later |
| Select missing words (`gapselect`) | Dropdowns inside text | groups of choices, shuffle | later |
| Drag and drop into text (`ddwtos`) | Drag words into gaps | groups, unlimited reuse | later |
| Drag and drop onto image (`ddimageortext`) | Drag labels/images onto a background | drop zones by coordinates | later |
| Drag and drop markers (`ddmarker`) | Drag markers onto image regions | circle/rectangle/polygon regions | later |
| Embedded answers / Cloze (`multianswer`) | Mixed sub-questions inside one text | special `{1:MCQ:...}` syntax | later (complex parser, but imported often) |
| Calculated (`calculated`) | Numeric answer from a formula with random values | wildcards, datasets, tolerance types | later |
| Simple calculated (`calculatedsimple`) | Same, simpler editor | | later |
| Calculated multichoice (`calculatedmulti`) | Choices built from formulas | | later |
| Ordering (`ordering`) | Put items in the right order | layout; all or subset of items; 7 grading methods (all-or-nothing, relative position, etc.) | later |
| Missing type (`missingtype`) | Placeholder when a plugin is gone | | never (Kani has no plugins in v1) |

Common to all types: question name, text (rich text with images), default mark, general feedback, ID number, tags, hints (used by interactive behaviour), penalty (used by adaptive/interactive). Paths: `public/question/type/questionbase.php`, `questiontypebase.php`.

**Note on essay attachments:** some departments scan handwritten answers (maths, engineering drawings) and upload them as photos. Not in the brief; treat as early "later" and reuse the assignment upload code when it comes.

---

## 3. Question behaviours

A behaviour decides when a student gets feedback and how marks are given (`public/question/behaviour/*`). In the quiz this is the "How questions behave" setting.

| Behaviour | What happens | Kani |
| --- | --- | --- |
| Deferred feedback (`deferredfeedback`) | Answer everything, submit, then get marks. Standard exam mode. | **v1** (default and only exam mode) |
| Manually graded (`manualgraded`) | Used automatically for essays: teacher gives the mark | **v1** |
| Information item (`informationitem`) | Used automatically for description items | **v1** (implicit) |
| Immediate feedback (`immediatefeedback`) | "Check" button per question; one try | later (practice quizzes) |
| Interactive with multiple tries (`interactive`) | Several tries with hints, penalty per try | later |
| Interactive, credit for earlier tries (`interactivecountback`) | Variant for multi-part types | never |
| Adaptive (`adaptive`), Adaptive no penalties (`adaptivenopenalty`) | Repeated tries until correct, with penalty | later, probably never (interactive replaces it) |
| Deferred with CBM (`deferredcbm`), Immediate with CBM (`immediatecbm`) | Certainty-based marking: student states confidence, marks scaled | never (rare outside a few UK universities) |
| Missing (`missing`) | Placeholder | never |

Why this matters for the schema: behaviours are the reason Moodle stores every step of every question attempt. If Kani v1 only has deferred feedback + manual grading, it can store **one final response per question** plus an audit log, not a step machine (see database file).

---

## 4. Quiz activity

Path: `public/mod/quiz/` (settings form `mod_form.php`, site defaults `settings.php`, lang `lang/en/quiz.php`).

### 4.1 Timing
| Setting | What it does | Kani |
| --- | --- | --- |
| Open / close time | Window when attempts can start | **v1** |
| Due date (new in 5.x) | Shown as "due"; attempts still allowed until close | later |
| Time limit | Per-attempt timer, enforced on the server | **v1** (in brief) |
| When time expires (`overduehandling`) | (a) auto-submit open attempts, (b) grace period: may submit but not change answers, (c) not counted unless submitted | **v1: auto-submit only.** Grace period: later. "Not counted": never (it is the main cause of "my exam disappeared" complaints). |
| Grace period | Length of (b) | later |
| Timer display, warnings | Countdown in the navigation panel, red when low | **v1** |

The server deadline is the earliest of: start + time limit, close time (with any override). Moodle computes this in `public/mod/quiz/classes/quiz_attempt.php` and closes overdue attempts in the scheduled task `public/mod/quiz/classes/task/update_overdue_attempts.php`.

### 4.2 Grade
| Setting | Kani |
| --- | --- |
| Attempts allowed (1 to unlimited) | v1 |
| Grading method: highest, average, first, last attempt | v1 (cheap) |
| Maximum grade and sum of marks (quiz rescales) | v1 |
| Decimal places for grades and for question marks | v1 |
| Multiple grade items (4.4+, one quiz gives several grades, `quiz_grade_items`) | later |
| Grade to pass, completion "attempts exhausted" / "min attempts" | later (part of completion tracking) |

### 4.3 Layout and navigation
| Setting | What it does | Kani |
| --- | --- | --- |
| Questions per page / page breaks / repaginate | | **v1** |
| Sections with headings | Named parts of the quiz ("Part A: MCQ") | **v1** |
| Shuffle questions within a section | Each student gets a different order | **v1** (anti-cheating, universities ask for it first) |
| Shuffle within questions | Shuffle MCQ choices (quiz switch + per-question switch) | **v1** |
| Navigation method: free or sequential | Sequential = cannot go back | **v1** (cheap, often requested for exams) |
| Require previous question answered (`quiz_slots.requireprevious`) | Lock a question until the previous one is done | later |
| Custom question numbering (`displaynumber`, 4.2+) | e.g. "1a", "1b" | later |
| Max mark per slot | Question worth 2 marks in this quiz | **v1** |
| Each attempt builds on the last | Next attempt starts with previous answers | never |
| Allow redo within an attempt (`canredoquestions`) | "Try another question like this" | never for v1 (practice only) |

### 4.4 Random questions
- **What:** A slot that draws N questions at attempt start from a category (optionally subcategories, optionally filtered by tag). Each student gets different questions. Moodle avoids repeats across a student's attempts where possible.
- **Path:** `public/mod/quiz/classes/structure.php` (`add_random_questions`), `question_set_references.filtercondition` (JSON).
- **Kani:** **v1**. CONFLICT WITH BRIEF only in wording: the brief says "question banks" but random-from-category is what makes banks useful for exams with 3,000 students sitting at different times. Make sure the bank holds enough "ready" questions or block starting the quiz.

### 4.5 Review options
- **What:** A matrix: what the student sees (attempt, whether correct, max marks, marks, specific feedback, general feedback, right answer, overall feedback) × when (during the attempt, immediately after, later while the quiz is open, after it closes). Stored as bit flags (`quiz.review*`, constants in `public/mod/quiz/classes/question/display_options.php`).
- **Kani:** **v1, simplified**: three presets ("show nothing until grades released", "show marks only after close", "show everything after close") plus "release now" per quiz. Exams usually show nothing until the teacher releases grades; tie release to the gradebook.

### 4.6 Overall feedback
- Text shown by grade band (e.g. 90 to 100%: "Excellent"). Table `quiz_feedback`. **Kani: later.**

### 4.7 Overrides (per user and per group)
- **What:** Change open/close, time limit, attempts, password, due date for one student or a group. Used for disability extra time, illness, make-up exams. Includes a "reason" field (5.x). Capabilities `mod/quiz:manageoverrides`, `mod/quiz:viewoverrides`, `mod/quiz:ignoretimelimits`. Path: `public/mod/quiz/overrides.php`, `classes/local/override_manager.php`.
- **Kani:** **v1 user overrides** (extra time is a legal/fairness requirement). **Group overrides: v1 if groups exist in v1, else later.** Rule to keep: user override wins over group; among groups, the most generous wins.

### 4.8 Access rules (`public/mod/quiz/accessrule/*`)
| Rule | What it does | Kani |
| --- | --- | --- |
| Open/close date (`openclosedate`) | Enforces window | v1 |
| Time limit (`timelimit`) | Enforces timer | v1 |
| Number of attempts (`numattempts`) | Enforces attempt count | v1 |
| Password (`password`) | Proctor reads a password aloud in the exam hall | **v1** (cheap, used a lot) |
| IP address (`ipaddress`) | Only from listed subnets (exam labs) | **v1** (cheap; mind proxies, read the real client IP behind the load balancer) |
| Delay between attempts (`delaybetweenattempts`) | Wait between attempt 1 and 2, and later ones | later |
| Safe Exam Browser (`seb`) | Requires the SEB lockdown browser; config file, quit password, URL filters, browser exam keys; admin templates | later. Flag: some private universities already use SEB; plan the hook (config key check per request) but do not build it in v1. |
| Secure window (`securewindow`) | JavaScript popup that blocks copy/paste | never (gives a false sense of security) |
| Offline attempts (`offlineattempts`) | Mobile app attempts offline then syncs | never in phase 1 (PWA only; revisit with the mobile app) |

### 4.9 Attempt flow
| Step | Moodle | Kani |
| --- | --- | --- |
| Start | `startattempt.php`: check rules, ask password, create attempt, pick random questions, fix shuffle order | v1 |
| Pre-create attempts (5.x) | Scheduled task creates attempts N hours before open time so the start spike is cheap (`classes/task/precreate_attempts.php`, setting `quiz/precreateperiod`). Questions cannot change after that. State `notstarted`. | **CONFLICT WITH BRIEF: v1.** This is Moodle's own answer to the 3,000-students-start-at-once problem. Kani should pre-build attempts (question picks + order) in the minutes before open. |
| Answer and navigate | `attempt.php`, `processattempt.php`: each page change saves answers | v1 |
| Autosave | `autosave.ajax.php`, default every 60 s (`quiz/autosaveperiod`). Writes an "autosaved step" to the DB, replaced on each autosave. | v1 (to Redis, per brief) |
| Flag question | | v1 |
| Summary page | List of answered/unanswered before submit | v1 |
| Submit | `process_submit()`; since 5.0 grading runs in an ad hoc task (`classes/task/grade_submission.php`, state `submitted` before `finished`) | v1. Copy the split: accept submit fast, grade on the exam queue. |
| Auto-submit at deadline | Cron task `update_overdue_attempts` | v1 (server deadline sweeper) |
| Never submitted / abandoned | Attempt left `overdue` or `abandoned`; student gets "you never submitted" email | v1: auto-submit means no abandoned state. |
| Reopen attempt (4.2+, `mod/quiz:reopenattempts`) | Teacher reopens a never-submitted or abandoned attempt | **CONFLICT WITH BRIEF: v1.** Power cuts and network drops during exams are common in the region; teachers need to give a student their attempt back with extra time. |
| Submission confirmation email | `mod/quiz:emailconfirmsubmission`; teacher notification `emailnotifysubmission` | v1 (in-app + email receipt with timestamp; students want proof) |
| "Quiz opens soon" notification (5.x) | `queue_quiz_open_notification_tasks` | v1 via Kani notifications (push/WhatsApp) |
| Graded notification after manual grading | `quiz_notify_attempt_manual_grading_completed` | v1 |
| Preview by teacher | Attempts marked `preview`, not graded | v1 |
| Delete attempts | `mod/quiz:deleteattempts` | v1 (with audit log) |
| Show user picture during attempt | Proctor identity check | later |
| Blocks during attempt | | never |

### 4.10 Reports (`public/mod/quiz/report/*`)
| Report | What it shows | Kani |
| --- | --- | --- |
| Grades / overview (`overview`) | One row per attempt: start, finish, duration, total, marks per question. Filter by group, state; show only best attempt. Download CSV/Excel/ODS. **Regrade** selected or all attempts, with **dry run**. Delete attempts. | **v1** (table + Excel export + regrade + dry run). Regrade is needed when an answer key was wrong: Kani regrades against the new version and logs old/new marks. |
| Responses (`responses`) | What each student answered, per question, downloadable | later (v1 can include responses in the Excel export) |
| Statistics (`statistics`) | Quiz: average, median, SD, skewness, kurtosis, Cronbach-style coefficient of internal consistency, error ratio, standard error. Per question: facility, SD, random guess score, intended vs effective weight, discrimination index, discriminative efficiency. Response analysis: how many chose each option. Cached and recalculated in background. | later, but early: quality-assurance offices increasingly ask for item analysis, and it is a cheap batch job on Kani's final-response table. |
| Manual grading (`grading`) | Queue of questions needing grading, grouped by question; grade all ungraded, next N; order by date/name/ID; hide auto-graded; anonymous option | **v1** (essays). Kani should grade "question by question across students" (Moodle's model) with anonymous marking. |
| Per-attempt review and comment | Teacher opens one attempt, overrides any mark, adds a comment (`comment.php`) | v1 |

### 4.11 Capabilities worth copying
`mod/quiz:attempt`, `view`, `preview`, `manage`, `grade`, `regrade`, `viewreports`, `deleteattempts`, `manageoverrides`, `viewoverrides`, `ignoretimelimits`, `reopenattempts`, `reviewmyattempts`; question bank `moodle/question:add`, `editmine/editall`, `usemine/useall`, `viewmine/viewall`, `movemine/moveall`, `managecategory`. Kani v1 can collapse these into roles (teacher, non-editing teacher, student, admin) with a few checks: edit question, use question, grade, manage overrides, view reports.

---

## 5. What universities really need for exams in v1

Priority list for the "Assessment" phase, in build order:

1. Question bank with categories, versions, draft/ready status, usage view.
2. Types: single/multi choice, true/false, short answer (with Arabic/Kurdish normalisation), numeric with tolerance, essay (text), description, matching.
3. Quiz: open/close, time limit, attempts, grading method, pages, sections, shuffle questions and choices, sequential navigation, random from category.
4. Access: password, IP subnet, per-student overrides (time, dates, attempts).
5. Attempt engine: pre-created attempts, server deadline, autosave to Redis, auto-submit at deadline, fast submit + queued grading, reopen attempt, submission receipt.
6. Grading: manual essay grading queue (anonymous), mark override with comment, regrade with dry run.
7. Reports: grades table with Excel export (including responses), simple per-question facility; full statistics shortly after.

Can wait: other 9 types, immediate/interactive behaviours, SEB, delays, overall feedback, tags, comments, custom fields, multiple grade items, require-previous, grace period, essay attachments, Moodle XML export.

Never: CBM, secure window, "attempts not counted unless submitted", builds-on-last, Blackboard/XHTML/missing-word formats, behaviour/type plugins.

---

## 6. Summary table

| Feature | Verdict | Note |
| --- | --- | --- |
| Question categories | v1 | Source for random questions |
| Shared banks (`mod_qbank`) | v1 (simple) | Course bank + department shared bank; no bank-as-activity |
| Versioning + ready/draft/hidden | v1 | Draft = AI drafts waiting for approval |
| Preview, history, usage, bulk move | v1 | |
| Tags, comments, custom fields | later | |
| Question flags in attempt | v1 | Cheap |
| Moodle XML import | v1 | In brief; report skipped types |
| GIFT import | v1 | In brief |
| Aiken import | v1 | Tiny, popular |
| Moodle XML export | later | Migration out / sharing |
| Cloze, missing word, Blackboard, XHTML formats | later / never | |
| Multiple choice (single, multi) | v1 | |
| True/false | v1 | |
| Short answer | v1 | Add Arabic/Kurdish normalisation |
| Numerical | v1 | Units later |
| Essay (text) | v1 | Attachments later |
| Description | v1 | Tiny, needed for case-study text |
| Matching | v1 | CONFLICT WITH BRIEF: not listed, but common and in imports |
| Gap select, drag-drop (3 types), cloze, calculated (3), ordering, random SA matching | later | |
| Deferred feedback | v1 | Only exam behaviour |
| Manual graded | v1 | Essays |
| Immediate, interactive | later | Practice quizzes |
| Adaptive, CBM | never | |
| Open/close, time limit | v1 | |
| Due date | later | |
| Auto-submit at deadline | v1 | |
| Grace period | later | |
| "Not counted unless submitted" | never | Causes lost exams |
| Attempts, grading method, decimals | v1 | |
| Multiple grade items | later | |
| Pages, sections, max mark per slot | v1 | |
| Shuffle questions / choices | v1 | |
| Sequential navigation | v1 | |
| Require previous, custom numbering | later | |
| Random from category | v1 | |
| Review options | v1 (presets) | Tie to grade release |
| Overall feedback | later | |
| User overrides | v1 | Extra time |
| Group overrides | v1 if groups in v1 | |
| Password, IP subnet | v1 | |
| Delay between attempts | later | |
| Safe Exam Browser | later | Plan the hook |
| Secure window, offline attempts | never | |
| Pre-create attempts | v1 | CONFLICT WITH BRIEF: needed for the 3,000-start spike |
| Autosave | v1 | Redis |
| Fast submit + queued grading | v1 | Same split as Moodle 5.0 |
| Reopen attempt | v1 | CONFLICT WITH BRIEF: power/network cuts |
| Submission receipt, open-soon and graded notifications | v1 | Through Kani notifications |
| Grades report + Excel | v1 | |
| Regrade + dry run | v1 | CONFLICT WITH BRIEF: needed when a key is wrong |
| Responses report | later | Responses in Excel export for v1 |
| Statistics report | later (early) | Facility/discrimination for QA offices |
| Manual grading queue | v1 | Anonymous, by question |
