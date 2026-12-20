# 04. Database: question bank, question engine and quiz

Source: `public/lib/db/install.xml` (core question tables), `public/mod/quiz/db/install.xml`, `public/mod/quiz/accessrule/seb/db/install.xml`, `public/mod/quiz/report/*/db/install.xml`, `public/mod/qbank/db/install.xml`, `public/question/type/*/db/install.xml`. Moodle 5.3.2.

## In short

- 54 tables: 15 core question tables (in `public/lib`), 9 quiz tables, 2 quiz report tables, 2 SEB tables, 1 `qbank`, and 25 per-question-type option tables.
- The attempt engine is a three-level step log: `question_attempts` (one per question per attempt) > `question_attempt_steps` (one per action) > `question_attempt_step_data` (one row per key/value). A single exam of 3,000 students x 40 questions produces about 120,000 question attempts, 400,000+ steps and 1 to 2 million step-data rows. This is why Moodle quizzes are write-heavy.
- Quizzes point at questions indirectly: `quiz_slots` row + polymorphic `question_references` (fixed question) or `question_set_references` (random filter as JSON text).
- Kani proposal: one row per question per attempt holding the **final response as JSONB**, answers buffered in **Redis** during the exam, written to PostgreSQL in batches and once at submit; an append-only, partitioned event log for audit. No step/step-data tables.

---

## 1. Table list

### 1.1 Question bank and versioning (core, `public/lib/db/install.xml`)
| Table | Purpose | Key columns |
| --- | --- | --- |
| `question_categories` | Category tree inside a bank | `contextid` (the bank's context, i.e. a `mod_qbank` or quiz module), `parent` (self), `name`, `idnumber`, `stamp`, `sortorder` |
| `question_bank_entries` | The stable identity of one question across versions | `questioncategoryid`, `idnumber` (unique per category), `ownerid`, `nextversion` |
| `question_versions` | Links an entry to each version's definition | `questionbankentryid`, `version` (unique per entry), `questionid`, `status` ('ready', 'draft', 'hidden') |
| `question` | The definition of ONE version | `qtype`, `name`, `questiontext`, `generalfeedback`, `defaultmark`, `penalty`, `parent` (sub-questions of cloze/randomsamatch), `length`, `stamp`, `createdby`, `modifiedby` |
| `question_answers` | Answers shared by many types | `question`, `answer` (text), `fraction` (0 to 1, negative allowed), `feedback` |
| `question_hints` | Hints per try (interactive behaviour) | `questionid`, `hint`, `shownumcorrect`, `clearwrong`, `options` |
| `question_references` | "This place uses that question" | `usingcontextid`, `component`, `questionarea`, `itemid` (e.g. `mod_quiz`/`slot`/quiz_slots.id), `questionbankentryid`, `version` (null = always latest) |
| `question_set_references` | "This place draws randomly from a set" | same polymorphic 4 columns, `questionscontextid`, `filtercondition` (JSON in a text column: category, subcategories, tags) |
| `qbank` (`public/mod/qbank`) | Bank as a course activity (5.0+) | `course`, `name`, `type` ('standard', 'system', 'preview') |

### 1.2 Question engine: usages and attempts (core)
| Table | Purpose | Key columns |
| --- | --- | --- |
| `question_usages` | One "bag of question attempts" (one per quiz attempt, preview, lesson...) | `contextid`, `component` (e.g. `mod_quiz`), `preferredbehaviour` |
| `question_attempts` | One question within a usage | `questionusageid`, `slot` (unique together), `behaviour`, `questionid` (exact version), `variant`, `maxmark`, `minfraction`, `maxfraction`, `flagged`, `questionsummary`, `rightanswer`, `responsesummary` (all three denormalised text for reports), `timemodified` |
| `question_attempt_steps` | One action on that question (start, save, submit, finish, manual grade) | `questionattemptid`, `sequencenumber` (unique together; NEGATIVE = the current autosave), `state` (todo, complete, gradedright, mangrpartial... 16 states, `public/question/engine/states.php`), `fraction`, `timecreated`, `userid` |
| `question_attempt_step_data` | Key/value pairs posted in that step | `attemptstepid`, `name` (char 32), `value` (text) |

### 1.3 Question statistics caches (core + report)
| Table | Purpose | Key columns |
| --- | --- | --- |
| `question_statistics` | Per question/slot stats cache | `hashcode` (identifies the calculation run), `questionid`, `slot`, `s`, `facility`, `sd`, `discriminationindex`, `discriminativeefficiency`, `effectiveweight`, `randomguessscore`, `subquestions`/`positions` (comma lists) |
| `question_response_analysis` | Distinct responses per question | `hashcode`, `questionid`, `subqid`, `aid`, `response`, `credit` |
| `question_response_count` | Count per try | `analysisid`, `try`, `rcount` |
| `quiz_statistics` | Quiz-level stats cache | `hashcode`, attempt counts and averages by first/highest/last/all, `median`, `standarddeviation`, `skewness`, `kurtosis`, `cic`, `errorratio`, `standarderror` |

### 1.4 Quiz (`public/mod/quiz/db/install.xml`)
| Table | Purpose | Key columns |
| --- | --- | --- |
| `quiz` | Settings, 44 columns | `course`, `timeopen`, `timeclose`, `timelimit`, `overduehandling`, `graceperiod`, `preferredbehaviour`, `attempts`, `grademethod`, `review*` (8 bitmask columns), `questionsperpage`, `navmethod`, `shuffleanswers`, `sumgrades`, `grade`, `password`, `subnet`, `browsersecurity`, `delay1`, `delay2`, `precreateattempts`, `duedate` |
| `quiz_sections` | Named sections | `quizid`, `firstslot` (unique together), `heading`, `shufflequestions` |
| `quiz_slots` | Positions in the quiz | `quizid`, `slot` (unique together), `page`, `displaynumber`, `requireprevious`, `maxmark`, `quizgradeitemid` |
| `quiz_grade_items` | Several grades from one quiz (4.4+) | `quizid`, `sortorder`, `name` |
| `quiz_feedback` | Overall feedback bands | `quizid`, `feedbacktext`, `mingrade`, `maxgrade` |
| `quiz_overrides` | Per user or group setting changes | `quiz`, `groupid` or `userid`, `timeopen`, `timeclose`, `timelimit`, `attempts`, `password`, `reason`, `duedate` |
| `quiz_attempts` | One student attempt | `quiz`, `userid`, `attempt` (unique together), `uniqueid` (= question_usages.id), `layout` (comma list of slots, 0 = page break), `currentpage`, `preview`, `state` (notstarted, inprogress, overdue, submitted, finished, abandoned), `timestart`, `timefinish`, `timecheckstate`, `sumgrades` |
| `quiz_grades` | Final quiz grade per user | `quiz`, `userid`, `grade` |
| `quiz_overview_regrades` | Pending/dry-run regrades | `questionusageid`, `slot`, `oldfraction`, `newfraction`, `regraded` |
| `quiz_reports` | Installed report plugins | `name`, `displayorder`, `capability` |
| `quizaccess_seb_quizsettings` | SEB settings per quiz, 33 columns | `quizid`, `cmid`, `templateid`, `requiresafeexambrowser`, `quitpassword`, URL filter text columns, `allowedbrowserexamkeys` |
| `quizaccess_seb_template` | Admin SEB templates | `name`, `content` (SEB XML config) |

### 1.5 Question-type option tables (`public/question/type/*/db/install.xml`)
| Type | Tables |
| --- | --- |
| multichoice | `qtype_multichoice_options` (single, shuffle, numbering, 3 combined-feedback texts) |
| truefalse | `question_truefalse` (`trueanswer`, `falseanswer` point at question_answers) |
| shortanswer | `qtype_shortanswer_options` (`usecase`) |
| numerical | `question_numerical` (tolerance per answer), `question_numerical_options`, `question_numerical_units` |
| essay | `qtype_essay_options` (format, word limits, attachments, grader info, template, file types) |
| match | `qtype_match_options`, `qtype_match_subquestions` |
| randomsamatch | `qtype_randomsamatch_options` |
| gapselect / ddwtos | `question_gapselect`, `question_ddwtos` (choice group settings are stuffed into `question_answers.feedback`: a serialized PHP object for ddwtos, a bare group number for gapselect) |
| ddimageortext | `qtype_ddimageortext`, `_drops`, `_drags` |
| ddmarker | `qtype_ddmarker`, `_drops` (shape + coords text), `_drags` |
| multianswer | `question_multianswer` (`sequence` = comma list of child question ids) |
| calculated* | `question_calculated`, `question_calculated_options`, `question_dataset_definitions`, `question_dataset_items`, `question_datasets` |
| ordering | `qtype_ordering_options` |

---

## 2. Relationships

### 2.1 Declared vs implied keys
install.xml declares foreign keys for documentation, but Moodle does not create them as database constraints. All integrity is in PHP.

| Link | Declared in install.xml? |
| --- | --- |
| `question_versions.questionbankentryid` > `question_bank_entries.id`, `.questionid` > `question.id` | yes |
| `question_bank_entries.questioncategoryid` > `question_categories.id` | yes |
| `question_categories.contextid` > `context.id` | **no** (index only) |
| `question_answers.question`, every `qtype_*.questionid` > `question.id` | yes |
| `question_numerical.answer`, `question_calculated.answer` > `question_answers.id` | **no** |
| `question_truefalse.trueanswer/falseanswer` > `question_answers.id` | **no** |
| `question_dataset_items.definition` > `question_dataset_definitions.id` | **no** |
| `question_multianswer.sequence` > child `question.id`s | **no** (comma list) |
| `question_references.(usingcontextid, component, questionarea, itemid)` > `quiz_slots.id` | **no** (polymorphic) |
| `question_usages.(contextid, component)` > owning activity | **no** (polymorphic) |
| `quiz_attempts.uniqueid` > `question_usages.id` | yes |
| `question_attempts.questionusageid`, `.questionid` | yes |
| `question_attempt_steps.questionattemptid`, `.userid` | yes |
| `question_attempt_step_data.attemptstepid` | yes |
| `quiz.course` > `course.id` | **no** (quiz declares no keys at all) |
| `quiz_grades.userid` > `user.id` | **no** |
| `quiz_slots.quizid`, `quiz_sections.quizid`, `quiz_overrides.*` | yes |
| `quiz_overview_regrades.(questionusageid, slot)` > `question_attempts` | yes (composite) |
| `question_statistics` / `quiz_statistics` rows > a quiz | **no** (only by `hashcode`) |

### 2.2 How a quiz finds its questions
1. `quiz_slots` row (quizid, slot number, page, maxmark).
2. `question_references` where `component='mod_quiz'`, `questionarea='slot'`, `itemid=quiz_slots.id` gives a `questionbankentryid` and an optional pinned `version`; if `version` is null, use the latest `ready` version from `question_versions`.
3. Or `question_set_references` with the same 4 columns gives a `filtercondition` JSON; at attempt start Moodle picks a question from the matching category.
4. At attempt start the chosen exact `question.id` is written into `question_attempts.questionid`, so later edits never change an existing attempt.

### 2.3 How an attempt is stored
`quiz_attempts` (1) > `question_usages` (1) > `question_attempts` (one per slot) > `question_attempt_steps` (one per action) > `question_attempt_step_data` (one per posted field).

---

## 3. Diagrams

### 3.1 Question bank and versioning
```mermaid
erDiagram
    qbank ||--|| context : "has module context"
    context ||--o{ question_categories : contains
    question_categories ||--o{ question_categories : parent
    question_categories ||--o{ question_bank_entries : groups
    question_bank_entries ||--o{ question_versions : "has versions"
    question ||--|| question_versions : "is version"
    question ||--o{ question_answers : has
    question ||--o{ question_hints : has
    question ||--o{ question : "parent (subquestions)"
    question_bank_entries ||--o{ question_references : "used by"
    context ||--o{ question_set_references : "random from"

    qbank {
        int id PK
        int course FK
        string name
        string type
    }
    question_categories {
        int id PK
        int contextid
        int parent FK
        string name
        string idnumber
    }
    question_bank_entries {
        int id PK
        int questioncategoryid FK
        string idnumber
        int ownerid FK
        int nextversion
    }
    question_versions {
        int id PK
        int questionbankentryid FK
        int version
        int questionid FK
        string status
    }
    question {
        int id PK
        int parent FK
        string qtype
        string name
        text questiontext
        decimal defaultmark
        decimal penalty
    }
    question_answers {
        int id PK
        int question FK
        text answer
        decimal fraction
        text feedback
    }
    question_hints {
        int id PK
        int questionid FK
        text hint
    }
    question_references {
        int id PK
        int usingcontextid FK
        string component
        string questionarea
        int itemid
        int questionbankentryid FK
        int version
    }
    question_set_references {
        int id PK
        int usingcontextid FK
        string component
        string questionarea
        int itemid
        int questionscontextid FK
        text filtercondition
    }
    context {
        int id PK
        int contextlevel
        int instanceid
    }
```

### 3.2 Quiz structure, overrides and access
```mermaid
erDiagram
    course ||--o{ quiz : has
    quiz ||--o{ quiz_sections : has
    quiz ||--o{ quiz_slots : has
    quiz ||--o{ quiz_grade_items : has
    quiz_grade_items ||--o{ quiz_slots : "grades"
    quiz_slots ||--o| question_references : "itemid (implied)"
    quiz_slots ||--o| question_set_references : "itemid (implied)"
    quiz ||--o{ quiz_feedback : has
    quiz ||--o{ quiz_overrides : has
    user ||--o{ quiz_overrides : "user override"
    groups ||--o{ quiz_overrides : "group override"
    quiz ||--o| quizaccess_seb_quizsettings : has
    quizaccess_seb_template ||--o{ quizaccess_seb_quizsettings : uses
    quiz ||--o{ quiz_grades : has

    quiz {
        int id PK
        int course
        int timeopen
        int timeclose
        int timelimit
        string overduehandling
        string preferredbehaviour
        int attempts
        int grademethod
        int reviewattempt
        string navmethod
        decimal sumgrades
        decimal grade
        string password
        string subnet
    }
    quiz_sections {
        int id PK
        int quizid FK
        int firstslot
        string heading
        int shufflequestions
    }
    quiz_slots {
        int id PK
        int quizid FK
        int slot
        int page
        string displaynumber
        decimal maxmark
        int quizgradeitemid FK
    }
    quiz_grade_items {
        int id PK
        int quizid FK
        string name
    }
    quiz_feedback {
        int id PK
        int quizid FK
        decimal mingrade
        decimal maxgrade
    }
    quiz_overrides {
        int id PK
        int quiz FK
        int groupid FK
        int userid FK
        int timeopen
        int timeclose
        int timelimit
        int attempts
    }
    quiz_grades {
        int id PK
        int quiz FK
        int userid
        decimal grade
    }
    question_references {
        int id PK
        int itemid
        int questionbankentryid FK
    }
    question_set_references {
        int id PK
        int itemid
        text filtercondition
    }
    quizaccess_seb_quizsettings {
        int id PK
        int quizid FK
        int templateid FK
        int requiresafeexambrowser
    }
    quizaccess_seb_template {
        int id PK
        string name
        text content
    }
```

### 3.3 Attempt engine
```mermaid
erDiagram
    quiz ||--o{ quiz_attempts : has
    user ||--o{ quiz_attempts : makes
    quiz_attempts ||--|| question_usages : "uniqueid"
    question_usages ||--o{ question_attempts : contains
    question ||--o{ question_attempts : "exact version"
    question_attempts ||--o{ question_attempt_steps : "has steps"
    question_attempt_steps ||--o{ question_attempt_step_data : "has data"
    question_attempts ||--o{ quiz_overview_regrades : "regrade"

    quiz_attempts {
        int id PK
        int quiz FK
        int userid FK
        int attempt
        int uniqueid FK
        text layout
        int currentpage
        string state
        int timestart
        int timefinish
        int timecheckstate
        decimal sumgrades
    }
    question_usages {
        int id PK
        int contextid FK
        string component
        string preferredbehaviour
    }
    question_attempts {
        int id PK
        int questionusageid FK
        int slot
        string behaviour
        int questionid FK
        int variant
        decimal maxmark
        int flagged
        text questionsummary
        text rightanswer
        text responsesummary
    }
    question_attempt_steps {
        int id PK
        int questionattemptid FK
        int sequencenumber
        string state
        decimal fraction
        int timecreated
        int userid FK
    }
    question_attempt_step_data {
        int id PK
        int attemptstepid FK
        string name
        text value
    }
    quiz_overview_regrades {
        int id PK
        int questionusageid FK
        int slot
        decimal oldfraction
        decimal newfraction
    }
```

### 3.4 Question-type options (the types Kani v1 needs)
```mermaid
erDiagram
    question ||--o| qtype_multichoice_options : has
    question ||--o| question_truefalse : has
    question ||--o| qtype_shortanswer_options : has
    question ||--o{ question_numerical : "tolerance per answer"
    question ||--o| question_numerical_options : has
    question ||--o{ question_numerical_units : has
    question ||--o| qtype_essay_options : has
    question ||--o| qtype_match_options : has
    question ||--o{ qtype_match_subquestions : has
    question ||--o{ question_answers : has
    question_answers ||--o| question_numerical : "answer (implied)"

    question {
        int id PK
        string qtype
    }
    question_answers {
        int id PK
        int question FK
        text answer
        decimal fraction
    }
    qtype_multichoice_options {
        int id PK
        int questionid FK
        int single
        int shuffleanswers
        string answernumbering
    }
    question_truefalse {
        int id PK
        int question FK
        int trueanswer
        int falseanswer
    }
    qtype_shortanswer_options {
        int id PK
        int questionid FK
        int usecase
    }
    question_numerical {
        int id PK
        int question FK
        int answer
        string tolerance
    }
    question_numerical_options {
        int id PK
        int question FK
        int showunits
        decimal unitpenalty
    }
    question_numerical_units {
        int id PK
        int question FK
        decimal multiplier
        string unit
    }
    qtype_essay_options {
        int id PK
        int questionid FK
        string responseformat
        int minwordlimit
        int maxwordlimit
        int attachments
        text graderinfo
    }
    qtype_match_options {
        int id PK
        int questionid FK
        int shuffleanswers
    }
    qtype_match_subquestions {
        int id PK
        int questionid FK
        text questiontext
        string answertext
    }
```

---

## 4. Why quiz attempts are write-heavy: the step-data explosion

Moodle's engine (`public/question/engine/questionattempt.php`, `datalib.php`) never updates an answer in place. Every action appends a step, and every posted field becomes its own row.

What one multiple-choice question in a deferred-feedback quiz writes (field names from `public/question/type/multichoice/question.php` and `questionattempt.php`):

| Moment | `question_attempt_steps` | `question_attempt_step_data` rows |
| --- | --- | --- |
| Attempt start | step 0, state `todo` | `_order` = shuffled answer ids (comma list) |
| Autosave (every 60 s) | one step with NEGATIVE `sequencenumber`, deleted and rewritten on each autosave | `answer` (single) or `choice0`, `choice1`... (one row per option for multi-answer) |
| Page change / save | new step, state `complete` (the autosave step converts into it) | `answer` or `choiceN` |
| Submit | new step, state `gradedright`/`gradedwrong`/`gradedpartial` | `-finish` = 1 |
| Manual grade / override | new step, state `mangr*` | `-comment`, `-commentformat`, `-mark`, `-maxmark` |

Plus, at each save, the `question_attempts` row is updated (`responsesummary`, `timemodified`), and `quiz_attempts` is updated (`currentpage`, `timemodified`). Each autosave runs inside a DB transaction that loads the whole usage (`autosave.ajax.php` > `quiz_attempt::process_auto_save()` > `question_engine::save_questions_usage_by_activity()`).

Estimate for the brief's target exam (3,000 students, 40 questions, a guess of 3 to 4 steps per question and 2 to 3 data rows per step for a mix of single and multi-answer):

| Table | Rows written per exam |
| --- | --- |
| `quiz_attempts` / `question_usages` | 3,000 each |
| `question_attempts` | 120,000 |
| `question_attempt_steps` | 360,000 to 480,000 |
| `question_attempt_step_data` | 1,000,000 to 2,000,000 |

Peaks: when 3,000 students click Start at 09:00, Moodle inserts 120,000 question attempts and 120,000 steps within a minute or two; this is why Moodle 5.x added **pre-created attempts** (`mod/quiz/classes/task/precreate_attempts.php`) and moved grading after submit into an ad hoc task (`classes/task/grade_submission.php`, state `submitted`). At the deadline, 3,000 submits each write 40 new steps and 40+ data rows, then regrade into `quiz_attempts.sumgrades` and `quiz_grades` and the gradebook. Reading an attempt back requires joining 3 tables and picking the latest step per question (`latest_step_for_qa_subquery()` in `datalib.php`), which every report repeats.

The step log exists to support behaviours with several tries (adaptive, interactive, CBM). Kani v1 has only deferred feedback and manual grading, so it does not need it.

---

## 5. Design problems (with evidence)

| # | Problem | Evidence |
| --- | --- | --- |
| 1 | Polymorphic references, no FK possible | `question_references.(usingcontextid, component, questionarea, itemid)`, `question_set_references` same, `question_usages.(contextid, component)` |
| 2 | Declared FKs are not enforced; several links not even declared | `quiz` has no keys (`quiz.course`); `quiz_grades.userid`; `question_numerical.answer`; `question_truefalse.trueanswer`; `question_dataset_items.definition` |
| 3 | Entity-attribute-value step data, no index on (step, name) | `question_attempt_step_data.name/value`, only the FK key on `attemptstepid` |
| 4 | Comma-separated id lists | `quiz_attempts.layout`, `question_multianswer.sequence`, step data `_order`, `question_statistics.subquestions/positions` |
| 5 | JSON stored in plain text | `question_set_references.filtercondition` |
| 6 | Magic sign in a key column | negative `question_attempt_steps.sequencenumber` marks the autosave step |
| 7 | Bitmask settings | `quiz.reviewattempt` ... `reviewoverallfeedback` (8 columns, flags `0x10000`, `0x01000`, `0x00100`, `0x00010` in `display_options.php`) |
| 8 | Enums as free strings / ints with no check | `question_attempt_steps.state` (16 values), `quiz_attempts.state`, `quiz.grademethod` (1..4), `quiz.overduehandling`, `qtype_essay_options.responseformat` |
| 9 | Int Unix timestamps everywhere | `quiz.timeopen`, `quiz_attempts.timestart`, `question_attempt_steps.timecreated` |
| 10 | Either/or columns with no check constraint | `quiz_overrides.groupid` / `userid` (one must be null) |
| 11 | Duplicated grade state | `question_attempt_steps.fraction` > `quiz_attempts.sumgrades` > `quiz_grades.grade` > gradebook `grade_grades`; plus `quiz.sumgrades` cache of slot marks |
| 12 | Denormalised report text on every attempt | `question_attempts.questionsummary`, `rightanswer`, `responsesummary` |
| 13 | 25 per-type option tables with repeated columns | `correctfeedback`, `partiallycorrectfeedback`, `incorrectfeedback`, `shownumcorrect` repeated in 9 tables (multichoice, match, gapselect, ddwtos, ddimageortext, ddmarker, randomsamatch, calculated, ordering) |
| 14 | Inconsistent naming | `question_truefalse.question` vs `qtype_multichoice_options.questionid`; `quiz_overrides.quiz` vs `quiz_slots.quizid` |
| 15 | Secrets in plain text | `quiz.password`, `quiz_overrides.password`, `quizaccess_seb_quizsettings.quitpassword` |
| 16 | Cache tables keyed by hash with no link to the quiz | `quiz_statistics.hashcode`, `question_statistics.hashcode`, `question_response_analysis.hashcode` |
| 17 | Wide settings rows | `quiz` 44 columns, `quizaccess_seb_quizsettings` 33 columns |
| 18 | Ordering by "first slot" instead of membership | `quiz_sections.firstslot`: moving a slot means renumbering sections |
| 19 | Serialized PHP and overloaded columns | `question_answers.feedback` holds a serialized object for ddwtos (`ddwtos/questiontype.php` `unserialize_feedback`) and a group number for gapselect |
| 20 | Attempt tables grow forever, never partitioned | `question_attempt_steps`, `question_attempt_step_data` are often the largest tables on a Moodle site |

---

## 6. How Kani should do it

Laravel 13 + PostgreSQL, one database per university, so no tenant columns. Conventions: `bigint` identity ids, `timestamptz` for every time, real FKs, string enums with CHECK constraints (PHP backed enums in the model), JSONB for type-specific question content and for responses. MySQL fallback: JSONB becomes JSON and partial indexes become generated-column tricks; another reason to settle on PostgreSQL.

### 6.1 Principles
1. **Question content is a JSONB document per version.** One `question_versions.content` column holds choices, fractions, tolerances, accepted short answers, essay options. Validated by a spatie/laravel-data DTO per type. Replaces 25 option tables and `question_answers`. Versions are immutable once used.
2. **Real join instead of polymorphic references.** `quiz_slots` carries either `question_id` (+ optional pinned `question_version_id`) or a `random_filter`; a CHECK enforces exactly one.
3. **One row per question per attempt, holding the final response.** No step tables. Shuffle order and chosen version are fixed at attempt creation.
4. **Redis is the hot store during the exam; PostgreSQL is the record.** Autosaves touch Redis only. A worker flushes changed answers in batches. Submit does one transaction.
5. **Audit is append-only and partitioned**, written off the request path.

### 6.2 Proposed tables

**Bank**
| Table | Columns (main) | Notes |
| --- | --- | --- |
| `question_banks` | id, owner_type ('course', 'department', 'personal') + course_id / department_id (nullable FKs, CHECK exactly one by type), name, created_by, timestamps | No polymorphic id: one nullable FK per owner kind |
| `question_bank_members` | bank_id FK cascade, user_id FK cascade, role ('editor', 'user') | Sharing |
| `question_categories` | id, bank_id FK cascade, parent_id FK self restrict, name, idnumber, position | unique (bank_id, idnumber) |
| `questions` | id, category_id FK restrict, idnumber, current_version_id FK (deferred), created_by, deleted_at | The stable identity (Moodle's bank entry). Soft delete only here. |
| `question_versions` | id, question_id FK cascade, version int, status ('draft', 'ready', 'hidden'), type ('single_choice', 'multi_choice', 'true_false', 'short_answer', 'numeric', 'essay', 'description', 'matching'), name, text (rich text JSON or HTML), content JSONB, default_mark numeric(8,3), general_feedback, source ('manual', 'import', 'ai_draft'), created_by, approved_by, created_at | unique (question_id, version); GIN index on content not needed |

**Quiz**
| Table | Columns (main) | Notes |
| --- | --- | --- |
| `quizzes` | id, activity_id FK cascade (the course activity row), opens_at, closes_at, time_limit_seconds, attempts_allowed, grade_method ('highest', 'average', 'first', 'last'), max_grade, navigation ('free', 'sequential'), shuffle_choices bool, review_preset, released_at, password_hash, allowed_cidrs cidr[], precreate_minutes, timestamps | Few, typed columns; no bitmasks |
| `quiz_sections` | id, quiz_id FK cascade, position, heading, shuffle bool | |
| `quiz_slots` | id, quiz_id FK cascade, section_id FK cascade, position, page, max_mark, question_id FK restrict null, question_version_id FK restrict null, random_category_id FK restrict null, random_include_subcategories bool, random_count | CHECK (question_id IS NOT NULL) <> (random_category_id IS NOT NULL); unique (quiz_id, position) |
| `quiz_overrides` | id, quiz_id FK cascade, user_id FK cascade null, group_id FK cascade null, opens_at, closes_at, time_limit_seconds, attempts_allowed, reason, created_by | CHECK exactly one of user_id/group_id; unique (quiz_id, user_id), unique (quiz_id, group_id) |

**Attempts**
| Table | Columns (main) | Notes |
| --- | --- | --- |
| `quiz_attempts` | id, quiz_id FK restrict, user_id FK restrict, number, state ('pending', 'in_progress', 'submitted', 'graded', 'needs_grading'), is_preview, created_at, started_at, deadline_at, submitted_at, submitted_by ('student', 'deadline', 'teacher'), graded_at, total_mark numeric(10,3), last_flushed_at, flush_seq bigint, reopened_count | unique (quiz_id, user_id, number); partial unique index (quiz_id, user_id) WHERE state IN ('pending', 'in_progress') = one open attempt per student; index (state, deadline_at) for the sweeper |
| `attempt_questions` | id, attempt_id FK cascade, position, page, slot_id FK restrict, question_version_id FK restrict, max_mark, choice_order smallint[] (shuffle), response JSONB null, answered bool, flagged bool, auto_mark numeric null, manual_mark numeric null, mark numeric GENERATED (coalesce(manual, auto)), needs_grading bool, updated_at | unique (attempt_id, position); partial index (question_version_id) WHERE needs_grading for the grading queue |
| `attempt_question_gradings` | id, attempt_question_id FK cascade, mark, comment, graded_by, kind ('manual', 'regrade', 'override'), old_mark, created_at | Append-only history of every mark change (feeds grade history) |
| `attempt_events` | id, attempt_id, occurred_at timestamptz, kind ('start', 'flush', 'page', 'submit', 'auto_submit', 'reopen', 'override', 'ip_change'), ip inet, user_agent, payload JSONB | **Partitioned by month on occurred_at**; no FK (partition-friendly), indexed on attempt_id; dropped after the retention period |
| `quiz_results` | quiz_id, user_id, grade, attempt_id (the counted one), updated_at | PK (quiz_id, user_id). Or write straight into the gradebook table and skip this. |
| `question_statistics` | id, quiz_id FK cascade, question_version_id FK cascade, attempts_count, facility, discrimination, sd, computed_at, option_counts JSONB | Real FK instead of hashcode |

Row counts for the target exam: 3,000 `quiz_attempts`, 120,000 `attempt_questions`, a few thousand `attempt_events` per minute. Compared with 1.5 to 2.5 million rows in Moodle.

### 6.3 Diagram
```mermaid
erDiagram
    question_banks ||--o{ question_categories : has
    question_banks ||--o{ question_bank_members : shares
    question_categories ||--o{ question_categories : parent
    question_categories ||--o{ questions : groups
    questions ||--o{ question_versions : versions
    quizzes ||--o{ quiz_sections : has
    quiz_sections ||--o{ quiz_slots : has
    questions ||--o{ quiz_slots : "fixed question"
    question_versions ||--o{ quiz_slots : "pinned version"
    question_categories ||--o{ quiz_slots : "random from"
    quizzes ||--o{ quiz_overrides : has
    quizzes ||--o{ quiz_attempts : has
    users ||--o{ quiz_attempts : makes
    quiz_attempts ||--o{ attempt_questions : contains
    question_versions ||--o{ attempt_questions : "exact version"
    quiz_slots ||--o{ attempt_questions : "from slot"
    attempt_questions ||--o{ attempt_question_gradings : "mark history"
    quiz_attempts ||--o{ attempt_events : "audit (partitioned)"
    quizzes ||--o{ quiz_results : "final grade"

    question_banks {
        bigint id PK
        string owner_type
        bigint course_id FK
        bigint department_id FK
        string name
    }
    question_bank_members {
        bigint bank_id FK
        bigint user_id FK
        string role
    }
    question_categories {
        bigint id PK
        bigint bank_id FK
        bigint parent_id FK
        string name
    }
    questions {
        bigint id PK
        bigint category_id FK
        bigint current_version_id FK
        string idnumber
    }
    question_versions {
        bigint id PK
        bigint question_id FK
        int version
        string status
        string type
        jsonb content
        numeric default_mark
    }
    quizzes {
        bigint id PK
        bigint activity_id FK
        timestamptz opens_at
        timestamptz closes_at
        int time_limit_seconds
        string grade_method
        string navigation
    }
    quiz_sections {
        bigint id PK
        bigint quiz_id FK
        int position
        bool shuffle
    }
    quiz_slots {
        bigint id PK
        bigint section_id FK
        int position
        numeric max_mark
        bigint question_id FK
        bigint question_version_id FK
        bigint random_category_id FK
    }
    quiz_overrides {
        bigint id PK
        bigint quiz_id FK
        bigint user_id FK
        bigint group_id FK
        int time_limit_seconds
    }
    quiz_attempts {
        bigint id PK
        bigint quiz_id FK
        bigint user_id FK
        int number
        string state
        timestamptz deadline_at
        timestamptz submitted_at
        numeric total_mark
    }
    attempt_questions {
        bigint id PK
        bigint attempt_id FK
        int position
        bigint question_version_id FK
        jsonb response
        numeric auto_mark
        numeric manual_mark
        bool needs_grading
    }
    attempt_question_gradings {
        bigint id PK
        bigint attempt_question_id FK
        numeric mark
        bigint graded_by FK
        string kind
    }
    attempt_events {
        bigint id PK
        bigint attempt_id
        timestamptz occurred_at
        string kind
        jsonb payload
    }
    quiz_results {
        bigint quiz_id FK
        bigint user_id FK
        numeric grade
    }
    users {
        bigint id PK
    }
```

### 6.4 The autosave-to-Redis + final write pattern

**Before the exam (pre-create, copy of Moodle 5.x idea).** A job on the exam queue runs `precreate_minutes` before `opens_at`: for every enrolled student, insert one `quiz_attempts` row (state `pending`) and its 40 `attempt_questions` rows (random picks, shuffle order, exact version ids) using multi-row `INSERT` in chunks of about 500 attempts. 120,000 rows take seconds when nobody is online. The quiz is locked for editing from then on (warn the teacher). Late enrolments get an attempt created on demand.

**Start (09:00 spike).** `UPDATE quiz_attempts SET state='in_progress', started_at=now(), deadline_at=least(now()+limit, closes_at) WHERE id=? AND state='pending'` (one row, no inserts). Write Redis keys:
- `att:{id}:meta` hash: user_id, deadline_at, state, seq.
- `att:{id}:ans` hash: position > response JSON.
- `att:{id}:dirty` set of changed positions.
- Add `{id}` to sorted set `quiz:{quizId}:deadlines` with score = deadline.
The university's Redis prefix (from the brief) isolates universities in cloud hosting.

**Autosave (about 150/s, design for 600/s).** The client sends only changed answers plus a monotonically increasing `seq`. A Lua script, atomically: checks state = in_progress and now <= deadline + small network allowance (for example 5 s), rejects stale `seq`, `HSET`s the answers, `SADD`s the dirty set, returns server time and deadline. No PostgreSQL query at all, so 600/s is trivial for one Redis node. The PWA also keeps answers in IndexedDB and replays them after a network drop, which matters more for "no lost answers" than server speed.

**Flush (write-behind).** A worker on the exam queue, every 30 to 60 s per attempt (or a sweep over all dirty attempts), reads and clears the dirty set and writes one statement per batch:
`UPDATE attempt_questions AS aq SET response = v.response, answered = true, updated_at = now() FROM (VALUES ...) AS v(attempt_id, position, response) WHERE aq.attempt_id = v.attempt_id AND aq.position = v.position`.
With 3,000 active attempts flushed every 60 s that is about 50 attempts per second, a handful of batched statements per second. Store `flush_seq` so a replayed flush never overwrites newer data. Worst-case data loss if Redis dies is one flush interval, and the client copy covers that; run Redis with AOF `everysec`.

**Submit (about 50/s at the deadline).** Request path, one transaction: read `att:{id}:ans` from Redis, bulk-update all `attempt_questions.response` for that attempt with the same `UPDATE ... FROM (VALUES ...)`, set `quiz_attempts.state='submitted', submitted_at=now()`, insert one `attempt_events` row, commit, then delete Redis keys and dispatch a grading job. About 3 statements per submit, 150/s at 3x load: comfortable for PostgreSQL. Make submit idempotent (`WHERE state='in_progress'`), so double clicks and retries are safe.

**Grading (off the request path).** Exam-queue job: compute `auto_mark` per question from `question_versions.content`, set `needs_grading` for essays, update `total_mark`, set state `graded` or `needs_grading`, then update `quiz_results` / gradebook. Regrade re-runs the same function against a new version and writes `attempt_question_gradings` rows with old and new marks.

**Deadline sweeper.** Every few seconds, `ZRANGEBYSCORE quiz:*:deadlines -inf now` and run the same submit action with `submitted_by='deadline'`. A PostgreSQL fallback query on `(state, deadline_at)` catches anything Redis missed (for example after a Redis restart), using the last flushed answers.

**Overrides and reopen.** Changing a student's override recomputes `deadline_at` in both PostgreSQL and Redis. Reopen sets state back to `in_progress` with a new deadline, reloads answers from `attempt_questions` into Redis, increments `reopened_count`, logs an event.

**Reports read only PostgreSQL**, never Redis, and never during the exam window on the primary if a read replica exists.

### 6.5 Constraints and FK rules summary
| Rule | Why |
| --- | --- |
| `question_versions` referenced by `attempt_questions` / `quiz_slots`: ON DELETE RESTRICT | A used version can only be hidden, never deleted |
| `questions.deleted_at` soft delete | Keep history for old attempts |
| `quiz_attempts` > `attempt_questions`: CASCADE | Deleting an attempt (teacher action, logged in `attempt_events` first) removes its answers |
| `quiz_attempts.user_id`: RESTRICT | Never lose exam records when a user is removed; anonymise instead |
| CHECK constraints on every enum column | Replace Moodle's free strings |
| `password_hash` (bcrypt) instead of plain text | Fixes problem 15 |
| `allowed_cidrs cidr[]` with `inet <<= ANY(...)` check in the app | Typed instead of free text `subnet` |
| `attempt_events` monthly partitions, detach after retention | Fixes problem 20 |
| All times `timestamptz`, server clock is the only clock | Deadlines must not depend on client time |
