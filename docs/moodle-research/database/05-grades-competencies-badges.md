# 05. Database: grades, advanced grading, scales, outcomes, ratings, competencies, badges

## In short

- 58 tables in this area: 14 gradebook core (4 of them `*_history` twins), 2 scale (incl. `scale_history`), 9 advanced grading, 1 rating, 1 penalty, 17 competency, 14 badge (`public/lib/db/install.xml`, plugin `db/install.xml` files). Plus 7 activity-side tables that duplicate grade state (`assign_grades`, `assign_mark`, `assign_user_flags`, `quiz_grades`, `quiz_grade_items`, `forum_grades`, `lesson_grades`).
- The gradebook stores a grade **three times**: inside the activity (`assign_grades`, `quiz_grades`), in an advanced grading record (`grading_instances`), and in `grade_grades`. They are synced by push code, not by the database, and drift is normal.
- History is done by copying the whole row into a `*_history` twin on every change. The twins have already drifted from their live tables (missing `deductedmark`, `aggregationstatus`; keeping a dropped `aggregatesubcats`).
- Many key columns are overloaded: `hidden` is a flag **or** a timestamp, `aggregationcoef` is a weight **or** an extra-credit flag **or** a factor depending on the parent's aggregation, `iteminstance` points to a module **or** a category.
- Kani proposal: one source of raw marks per activity, a gradebook that stores only overrides and computed results, numeric types, real FKs, release and finalise states, and one append-only `grade_events` table with a mandatory reason, made tamper-evident in PostgreSQL.

---

## 1. Table list

### 1.1 Gradebook core (`public/lib/db/install.xml`)

| Table | Purpose | Key columns (plain language) |
| --- | --- | --- |
| `grade_items` | One column in the gradebook: an activity grade, a manual item, a category total or the course total | `courseid`, `categoryid` (parent folder), `itemtype` (`mod`, `manual`, `category`, `course`), `itemmodule` + `iteminstance` + `itemnumber` (which activity, or which category for totals), `idnumber` (code for formulas), `calculation` (formula text), `gradetype` (0 none, 1 value, 2 scale, 3 text), `grademax`, `grademin`, `gradepass`, `scaleid`, `outcomeid`, `multfactor`, `plusfactor`, `aggregationcoef`, `aggregationcoef2`, `weightoverride`, `sortorder`, `display`, `decimals`, `hidden`, `locked`, `locktime`, `needsupdate` |
| `grade_categories` | A folder of grade items with an aggregation rule | `courseid`, `parent`, `depth`, `path` (e.g. `/12/40/`), `fullname`, `aggregation` (method number), `keephigh`, `droplow`, `aggregateonlygraded`, `aggregateoutcomes`, `hidden` |
| `grade_grades` | One student's grade in one item | `itemid`, `userid` (unique pair), `rawgrade` (from activity), `rawgrademax`, `rawgrademin`, `rawscaleid` (range when given), `finalgrade` (after override, factors, aggregation), `overridden` (time or 0), `excluded`, `hidden`, `locked`, `locktime`, `exported`, `feedback`, `information`, `usermodified`, `aggregationstatus` (`used`, `unused`, `dropped`, `novalue`, `extra`), `aggregationweight`, `deductedmark` (late penalty) |
| `grade_settings` | Per-course gradebook settings as key/value | `courseid`, `name`, `value` (unique `courseid`+`name`) |
| `grade_letters` | Letter boundaries for a context | `contextid`, `lowerboundary` (percentage), `letter` |
| `grade_import_values` | Staging rows during an import | `itemid` or `newgradeitem`, `userid`, `finalgrade`, `feedback`, `importcode`, `importer`, `importonlyfeedback` |
| `grade_import_newitem` | Staging for new columns created by an import | `itemname`, `importcode`, `importer` |
| `grade_items_history`, `grade_categories_history`, `grade_grades_history`, `grade_outcomes_history`, `scale_history` | Full copy of the row after each insert/update/delete | `action` (1 insert, 2 update, 3 delete), `oldid` (live row id), `source` (e.g. `mod/assign`, `gradebook`, `import`), `loggeduser`, `timemodified`, then all live columns |

### 1.2 Scales and outcomes

| Table | Purpose | Key columns |
| --- | --- | --- |
| `scale` | Word list used as a grade | `courseid` (0 = site-wide), `userid` (creator), `name`, `scale` (comma-separated values in one text field), `description` |
| `grade_outcomes` | Outcome statement rated by a scale | `courseid` (null = standard/site), `shortname`, `fullname`, `scaleid` (nullable since 5.3) |
| `grade_outcomes_courses` | Which outcomes a course uses | `courseid`, `outcomeid` |
| `grade_outcomes_modules` | Scale-less outcomes linked to activities (new in 5.3) | `outcomecourseid`, `cmid`, `usercreated` |

### 1.3 Advanced grading (`public/lib/db/install.xml` + `public/grade/grading/form/*/db/install.xml`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `grading_areas` | A place in an activity that can use advanced grading | `contextid`, `component` (e.g. `mod_assign`), `areaname` (e.g. `submissions`), `activemethod` (`rubric`, `guide` or null) |
| `grading_definitions` | One rubric or guide form for an area | `areaid`, `method`, `name`, `status` (draft/ready), `copiedfromid`, `options` (JSON text) |
| `grading_instances` | One marker filling in the form for one item | `definitionid`, `raterid`, `itemid` (polymorphic: e.g. `assign_grades.id`), `rawgrade`, `status` (active, needs update, archived...), `feedback` |
| `gradingform_rubric_criteria` / `_levels` / `_fillings` | Rubric rows, columns, and chosen level per criterion | `definitionid`, `criterionid`, `score`, `levelid`, `remark` |
| `gradingform_guide_criteria` / `_fillings` / `_comments` | Guide criteria with max score, the scores given, frequent comments | `maxscore`, `score`, `remark` |

### 1.4 Ratings and penalties

| Table | Purpose | Key columns |
| --- | --- | --- |
| `rating` | One user's rating of one item | `contextid`, `component`, `ratingarea`, `itemid` (polymorphic), `scaleid` (negative = scale id, positive = max points), `rating`, `userid` |
| `gradepenalty_duedate_rule` | Late penalty steps per context | `contextid`, `sortorder`, `overdueby` (seconds), `penalty` (percent, float) |

### 1.5 Activity-side grade tables (duplicated state)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `assign_grades` | Assignment mark per student per attempt | `assignment`, `userid`, `attemptnumber`, `grade`, `grader`, `penalty` |
| `assign_mark` | Each marker's mark when multiple markers are used (5.x) | `assignment`, `gradeid`, `marker`, `mark`, `workflowstate` |
| `assign_user_flags` | Workflow and extension state per student | `workflowstate` (`released` etc.), `extensionduedate`, `locked` |
| `quiz_grades` | Best/average/first/last of the student's attempts | `quiz`, `userid`, `grade` |
| `quiz_grade_items` | Named sub-grades inside one quiz (5.x) | `quizid`, `name`, `sortorder` |
| `forum_grades` | Whole-forum grade | `forum`, `itemnumber`, `userid`, `grade` |
| `lesson_grades` | Lesson attempt grades | `lessonid`, `userid`, `grade` (float), `late` |

(`quiz_attempts.sumgrades` and `assign_submission` are in the quiz and assignment files.)

### 1.6 Competencies (`public/lib/db/install.xml`; `tool_lp`, `tool_lpmigrate`, `tool_lpimportcsv` add no tables)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `competency_framework` | A framework (tree root) | `contextid`, `idnumber` (unique), `scaleid`, `scaleconfiguration` (JSON text: default and proficient levels), `taxonomies` (comma-separated per level), `visible` |
| `competency` | A node in the framework tree | `competencyframeworkid`, `parentid`, `path`, `sortorder`, `idnumber`, `ruletype` (PHP class name), `ruleoutcome`, `ruleconfig` (JSON), `scaleid`, `scaleconfiguration` |
| `competency_relatedcomp` | Related competency pairs | `competencyid`, `relatedcompetencyid` |
| `competency_coursecomp` | Competency linked to a course | `courseid`, `competencyid`, `ruleoutcome` |
| `competency_coursecompsetting` | Per-course option | `courseid` (unique), `pushratingstouserplans` |
| `competency_modulecomp` | Competency linked to an activity | `cmid`, `competencyid`, `ruleoutcome`, `overridegrade` |
| `competency_template` | Learning plan template | `contextid`, `shortname`, `duedate`, `visible` |
| `competency_templatecomp` | Competencies in a template | `templateid`, `competencyid` |
| `competency_templatecohort` | Cohorts that get the template | `templateid`, `cohortid` |
| `competency_plan` | A student's learning plan | `userid`, `templateid`, `origtemplateid`, `status`, `duedate`, `reviewerid` |
| `competency_plancomp` | Competencies in a plan not based on a template | `planid`, `competencyid` |
| `competency_usercomp` | A student's current state on a competency | `userid`, `competencyid`, `status` (idle, waiting for review, in review), `reviewerid`, `proficiency`, `grade` |
| `competency_usercompcourse` | Rating of a competency in a course | `userid`, `courseid`, `competencyid`, `proficiency`, `grade` |
| `competency_usercompplan` | Frozen copy of ratings when a plan completes | `userid`, `competencyid`, `planid`, `proficiency`, `grade` |
| `competency_evidence` | Log of evidence and rating actions | `usercompetencyid`, `contextid`, `action` (log, complete, override), `actionuserid`, `descidentifier` + `desccomponent` + `desca` (a language string key and its parameters), `grade`, `note`, `url` |
| `competency_userevidence` | Prior-learning evidence by the student | `userid`, `name`, `description`, `url` |
| `competency_userevidencecomp` | Evidence linked to competencies | `userevidenceid`, `competencyid` |

### 1.7 Badges (`public/lib/db/install.xml`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `badge` | Badge definition | `type` (1 site, 2 course), `courseid`, `name`, `issuername`, `issuerurl`, `expiredate` or `expireperiod`, `status` (0-4), `message`, `messagesubject`, `attachment`, `notification`, `nextcron`, `version`, `language` |
| `badge_criteria` | One criterion type per badge | `badgeid`, `criteriatype`, `method` (all/any) |
| `badge_criteria_param` | Parameters of a criterion as name/value strings | `critid`, `name` (e.g. `module_123`, `role_5`), `value` |
| `badge_issued` | A badge awarded to a user | `badgeid`, `userid` (unique pair), `uniquehash`, `dateissued`, `dateexpire`, `visible` |
| `badge_criteria_met` | Which criteria the user met | `issuedid`, `critid`, `userid`, `datemet` |
| `badge_manual_award` | Manual awards by role | `badgeid`, `recipientid`, `issuerid`, `issuerrole` |
| `badge_endorsement`, `badge_alignment`, `badge_related` | Open Badges metadata | `badgeid`, issuer/target fields |
| `badge_external_backpack` | Site list of backpack providers | `backpackapiurl`, `backpackweburl`, `apiversion`, `oauth2_issuerid` |
| `badge_backpack` | A user's connection to a backpack | `userid`, `email`, `backpackuid`, `password`, `externalbackpackid` |
| `badge_backpack_oauth2` | OAuth tokens for a backpack | `userid`, `issuerid`, `token`, `refreshtoken`, `expires` |
| `badge_external`, `badge_external_identifier` | Collections shown from external backpacks; mapping of local to remote ids | `backpackid`, `collectionid`, `internalid`, `externalid` |

---

## 2. How the gradebook tables link

### 2.1 `grade_items`: one table, four kinds of row

- `itemtype = 'mod'`: an activity grade. Link to the activity is **by name only**: `itemmodule = 'assign'` + `iteminstance = assign.id` + `itemnumber` (0 = main grade, 1+ = extra grades such as forum ratings vs whole-forum grade, quiz sub-grades). No FK is declared or possible.
- `itemtype = 'manual'`: a teacher-typed column. No external link.
- `itemtype = 'category'`: the total of a category. `iteminstance` holds `grade_categories.id`. Note that `categoryid` on this row is the **parent** category, while `iteminstance` is the category it totals. Easy to confuse.
- `itemtype = 'course'`: the course total. `iteminstance` holds the top `grade_categories.id`. Exactly one per course, enforced only by code.
- `outcomeid` set: the row is an outcome column attached to an activity.

Declared FKs (install.xml): `courseid -> course`, `categoryid -> grade_categories`, `scaleid -> scale`, `outcomeid -> grade_outcomes`. Moodle creates these as metadata; the database does not enforce them by default.

**Overloaded columns.** `aggregationcoef` means: the item's weight (parent uses Weighted mean), an extra-credit flag 0/1 (Natural, Simple weighted mean), an extra-credit factor (Mean with extra credits), or nothing (other methods). `aggregationcoef2` is the normalised weight computed for Natural and stored back on the item. Changing a category's aggregation method silently changes the meaning of every child's `aggregationcoef`.

### 2.2 `grade_categories` and the `path` column

- Adjacency list: `parent` points to the parent category; the top category has `parent = NULL`.
- **`path`** is a materialised path of ids with slashes, e.g. `/12/40/57/`, built by `grade_category::build_path()` (`public/lib/grade/grade_category.php` line 244). `depth` = number of ids in the path. It lets code fetch a subtree with `path LIKE '/12/40/%'` without recursion.
- Problems: no index on `path` or `parent`; `path` and `depth` must be rebuilt in PHP whenever a category moves (it sets `path = null` and recomputes); `path` is a `char(255)`, so depth is limited by string length; consistency is code-only (there is a repair routine at line 2163 for broken top-level paths). The same pattern is repeated in `competency.path` and in `context.path` (core).
- In PostgreSQL, a tree this small (rarely more than 30 nodes per course) does not need a materialised path at all; a recursive CTE over `parent_id` is fast. If a path is wanted, use `ltree` with a GiST index.

### 2.3 `grade_grades`

- Unique (`userid`, `itemid`). Declared FKs: `itemid`, `userid`, `rawscaleid`, `usermodified`.
- **Raw vs final.** `rawgrade` is what the activity sent, stored with the range it was given against (`rawgrademin`, `rawgrademax`, `rawscaleid`). `finalgrade` is what the gradebook shows: raw adjusted by `multfactor`/`plusfactor`, rescaled to the item range, minus `deductedmark` (late penalty), or the override, or for total items the aggregation result.
- **Flags that are timestamps.** `overridden`, `locked`, `hidden` hold 0 or a Unix time. `hidden` additionally means "hidden until" if larger than 1 (`grade_object::is_hidden()`, `public/lib/grade/grade_object.php` line 457). `exported` holds the time of last export for "only updated grades" exports.
- **Cached aggregation details.** `aggregationstatus` and `aggregationweight` record, per student, whether this grade was used, dropped, empty or extra credit in its parent's total, and with what weight. They are written during regrade and read by the user report. This is derived data stored on the source row.
- Totals (category and course items) are also rows here, so one table mixes inputs and computed outputs.

### 2.4 The `*_history` twins

- Written by `grade_object::insert/update/delete()` when `disablegradehistory` is off. Every save copies the full row plus `action`, `oldid`, `source`, `loggeduser`, `timemodified`.
- `grade_grades_history` is the largest table in most Moodle sites: one row per grade change, feedback edit, lock, hide or regrade write. Retention is `gradehistorylifetime` (default: never delete); cleanup runs in a scheduled task.
- **Drift found in 5.3.2:**
  - `grade_grades_history` lacks `aggregationstatus`, `aggregationweight` and **`deductedmark`**, so the history cannot show what late penalty applied at the time.
  - `grade_categories_history` keeps `aggregatesubcats`, a column no longer in `grade_categories`.
  - `grade_items_history` has no `timecreated`.
- Declared FKs on history rows (`oldid -> live table`) cannot hold after deletion, which is exactly when history matters; they are documentation only.
- No "reason" column anywhere. The grade history report (`public/grade/report/history/`) can show who and when, never why.

### 2.5 Duplicated grade state between activities and the gradebook

The same mark lives in several places:

```
assign_mark (each marker)  ->  assign_grades.grade (agreed mark, per attempt)
                                     |  grading_instances.rawgrade (rubric result, itemid = assign_grades.id)
                                     v
                     grade_update()  ->  grade_grades.rawgrade  ->  grade_grades.finalgrade
quiz_attempts.sumgrades  ->  quiz_grades.grade (per grademethod)  ->  grade_grades.rawgrade  ->  finalgrade
forum_grades.grade / rating (aggregated)  ->  grade_grades.rawgrade
```

- Sync is one-way push in PHP (`grade_update()` in `public/lib/gradelib.php` line 64). If the push fails, is skipped (item locked, grade overridden, assignment not "released" in workflow), or a backup restore brings only one side, the copies disagree. Moodle has "regrade" buttons in quiz and assignment, plus `*_update_grades()` callbacks to re-push.
- An override in the gradebook does not flow back: `assign_grades.grade` keeps the old mark and the assignment grading page shows it with an "overridden in gradebook" notice.
- Late penalty is stored twice with different meanings: `assign_grades.penalty` and `grade_grades.deductedmark`. 5.3 had to add a course freeze and a repair path that treats assignment grades as the authoritative source (`public/grade/UPGRADING.md`, MDL-88407 / MDL-89497).
- Scale grades are stored as the scale position number, so their meaning depends on `scale.scale` text not changing.

### 2.6 Other polymorphic links

| Column | Points to | Declared? |
| --- | --- | --- |
| `grade_items.itemmodule` + `iteminstance` | any activity table, or `grade_categories` | No |
| `grade_letters.contextid` | system, category or course context | No FK at all |
| `grading_areas.contextid` + `component` + `areaname` | an activity's gradable area | FK to context only |
| `grading_instances.itemid` | e.g. `assign_grades.id`, `forum_grades.id` | No |
| `rating.contextid` + `component` + `ratingarea` + `itemid` | forum post, glossary entry, data record | FK to context only |
| `rating.scaleid` | negative = scale id, positive = max points | Declared as FK to `scale` (wrong for positive values) |
| `gradepenalty_duedate_rule.contextid` | any context | No |
| `competency_framework.contextid`, `competency_template.contextid`, `competency_evidence.contextid` | any context | Yes (to context) |
| `competency_*.userid`, `competency_usercomp.competencyid`, `competency_plan.templateid` | user, competency, template | **No** (only `usermodified` is declared) |
| `badge_criteria_param.name` | encodes a target id inside the name, e.g. `module_123`, `course_45` | No |

---

## 3. Diagrams

### 3.1 Gradebook core

```mermaid
erDiagram
    course ||--o{ grade_categories : has
    course ||--o{ grade_items : has
    course ||--o{ grade_settings : configures
    grade_categories ||--o{ grade_categories : parent_of
    grade_categories ||--o{ grade_items : contains
    grade_categories ||--|| grade_items : "total item (iteminstance)"
    grade_items ||--o{ grade_grades : has
    user ||--o{ grade_grades : receives
    scale ||--o{ grade_items : grades_with
    grade_outcomes ||--o{ grade_items : outcome_column
    grade_items ||--o{ grade_items_history : copied_to
    grade_categories ||--o{ grade_categories_history : copied_to
    grade_grades ||--o{ grade_grades_history : copied_to
    grade_items ||--o{ grade_import_values : staged_for
    grade_import_newitem ||--o{ grade_import_values : staged_for
    context ||--o{ grade_letters : defines

    grade_categories {
        int id PK
        int courseid FK
        int parent FK
        int depth
        char path
        int aggregation
        int droplow
        int keephigh
        int aggregateonlygraded
        int hidden
    }
    grade_items {
        int id PK
        int courseid FK
        int categoryid FK
        char itemtype
        char itemmodule
        int iteminstance
        int itemnumber
        char idnumber
        text calculation
        int gradetype
        decimal grademax
        decimal grademin
        decimal gradepass
        decimal aggregationcoef
        decimal aggregationcoef2
        int weightoverride
        int hidden
        int locked
        int needsupdate
    }
    grade_grades {
        int id PK
        int itemid FK
        int userid FK
        decimal rawgrade
        decimal rawgrademax
        decimal finalgrade
        int overridden
        int excluded
        int hidden
        int locked
        text feedback
        char aggregationstatus
        decimal aggregationweight
        decimal deductedmark
    }
    grade_grades_history {
        int id PK
        int action
        int oldid
        char source
        int loggeduser
        int timemodified
        int itemid
        int userid
        decimal finalgrade
    }
    grade_letters {
        int id PK
        int contextid
        decimal lowerboundary
        char letter
    }
```

### 3.2 Activity grades, advanced grading, scales, outcomes, ratings, penalties

```mermaid
erDiagram
    assign ||--o{ assign_grades : has
    assign_grades ||--o{ assign_mark : marker_marks
    assign ||--o{ assign_user_flags : workflow
    quiz ||--o{ quiz_grades : has
    quiz ||--o{ quiz_grade_items : subgrades
    forum ||--o{ forum_grades : has
    assign_grades }o..|| grade_grades : "pushed by grade_update"
    quiz_grades }o..|| grade_grades : "pushed by grade_update"
    forum_grades }o..|| grade_grades : "pushed by grade_update"
    context ||--o{ grading_areas : has
    grading_areas ||--o{ grading_definitions : has
    grading_definitions ||--o{ grading_instances : filled_as
    assign_grades ||..o{ grading_instances : "itemid (implied)"
    grading_definitions ||--o{ gradingform_rubric_criteria : rows
    gradingform_rubric_criteria ||--o{ gradingform_rubric_levels : levels
    grading_instances ||--o{ gradingform_rubric_fillings : chosen
    gradingform_rubric_levels ||--o{ gradingform_rubric_fillings : picked
    grading_definitions ||--o{ gradingform_guide_criteria : rows
    grading_instances ||--o{ gradingform_guide_fillings : scored
    grading_definitions ||--o{ gradingform_guide_comments : frequent
    scale ||--o{ grade_outcomes : rated_by
    grade_outcomes ||--o{ grade_outcomes_courses : used_in
    grade_outcomes_courses ||--o{ grade_outcomes_modules : linked_to
    scale ||--o{ rating : uses
    context ||--o{ gradepenalty_duedate_rule : defines

    assign_grades {
        int id PK
        int assignment FK
        int userid
        int attemptnumber
        decimal grade
        int grader
        decimal penalty
    }
    quiz_grades {
        int id PK
        int quiz FK
        int userid
        decimal grade
    }
    grading_instances {
        int id PK
        int definitionid FK
        int raterid FK
        int itemid
        decimal rawgrade
        int status
    }
    rating {
        int id PK
        int contextid FK
        char component
        char ratingarea
        int itemid
        int scaleid
        int rating
        int userid
    }
    scale {
        int id PK
        int courseid
        char name
        text scale
    }
    gradepenalty_duedate_rule {
        int id PK
        int contextid
        int sortorder
        int overdueby
        float penalty
    }
```

### 3.3 Competencies and learning plans

```mermaid
erDiagram
    competency_framework ||--o{ competency : contains
    competency ||--o{ competency : parent_of
    competency ||--o{ competency_relatedcomp : related
    scale ||--o{ competency_framework : rated_by
    course ||--o{ competency_coursecomp : links
    competency ||--o{ competency_coursecomp : linked
    course ||--|| competency_coursecompsetting : settings
    course_modules ||--o{ competency_modulecomp : links
    competency ||--o{ competency_modulecomp : linked
    competency_template ||--o{ competency_templatecomp : includes
    competency ||--o{ competency_templatecomp : included
    competency_template ||--o{ competency_templatecohort : assigned
    cohort ||--o{ competency_templatecohort : gets
    competency_template ||--o{ competency_plan : instantiates
    user ||--o{ competency_plan : owns
    competency_plan ||--o{ competency_plancomp : includes
    competency_plan ||--o{ competency_usercompplan : archives
    user ||--o{ competency_usercomp : holds
    competency ||--o{ competency_usercomp : rated
    competency_usercomp ||--o{ competency_evidence : evidence
    user ||--o{ competency_usercompcourse : rated_in_course
    user ||--o{ competency_userevidence : uploads
    competency_userevidence ||--o{ competency_userevidencecomp : links

    competency_framework {
        int id PK
        int contextid FK
        char idnumber
        int scaleid FK
        text scaleconfiguration
        char taxonomies
    }
    competency {
        int id PK
        int competencyframeworkid
        int parentid
        char path
        char idnumber
        char ruletype
        int ruleoutcome
        text ruleconfig
    }
    competency_plan {
        int id PK
        int userid
        int templateid
        int status
        int duedate
        int reviewerid
    }
    competency_usercomp {
        int id PK
        int userid
        int competencyid
        int status
        int proficiency
        int grade
    }
    competency_evidence {
        int id PK
        int usercompetencyid
        int contextid FK
        int action
        char descidentifier
        text desca
        int grade
    }
```

### 3.4 Badges

```mermaid
erDiagram
    course ||--o{ badge : owns
    badge ||--o{ badge_criteria : has
    badge_criteria ||--o{ badge_criteria_param : params
    badge ||--o{ badge_issued : issued_as
    user ||--o{ badge_issued : earns
    badge_issued ||--o{ badge_criteria_met : proves
    badge_criteria ||--o{ badge_criteria_met : met
    badge ||--o{ badge_manual_award : manual
    role ||--o{ badge_manual_award : by_role
    badge ||--o{ badge_endorsement : endorsed
    badge ||--o{ badge_alignment : aligned
    badge ||--o{ badge_related : related
    badge_external_backpack ||--o{ badge_backpack : provider
    user ||--o{ badge_backpack : connects
    badge_backpack ||--o{ badge_external : shows
    badge_backpack ||--o{ badge_external_identifier : maps
    badge_external_backpack ||--o{ badge_backpack_oauth2 : tokens
    oauth2_issuer ||--o{ badge_external_backpack : auth

    badge {
        int id PK
        int type
        int courseid FK
        char name
        int status
        int expiredate
        int expireperiod
        text message
    }
    badge_criteria {
        int id PK
        int badgeid FK
        int criteriatype
        int method
    }
    badge_criteria_param {
        int id PK
        int critid FK
        char name
        char value
    }
    badge_issued {
        int id PK
        int badgeid FK
        int userid FK
        text uniquehash
        int dateissued
        int dateexpire
    }
    badge_backpack {
        int id PK
        int userid FK
        char email
        char password
        int externalbackpackid FK
    }
```

---

## 4. Design problems

| # | Problem | Evidence |
| --- | --- | --- |
| 1 | **Grade stored three times**, synced by PHP push; overrides do not flow back | `assign_grades.grade`, `grading_instances.rawgrade`, `grade_grades.rawgrade/finalgrade`; `quiz_grades.grade`; `forum_grades.grade` |
| 2 | **Late penalty stored twice with different meanings**; 5.3 needed a course freeze to repair it | `assign_grades.penalty`, `grade_grades.deductedmark`; `penalty_manager::PENALTY_CALCULATION_FREEZE_VERSION` |
| 3 | **Inputs and computed outputs in one table**: category and course totals are rows in `grade_grades`; per-student aggregation details are cached on source rows | `grade_items.itemtype IN ('category','course')`; `grade_grades.aggregationstatus`, `aggregationweight` |
| 4 | **Dirty flag instead of computation**: totals are stale until a regrade; a broken formula leaves the course permanently dirty | `grade_items.needsupdate`, index `itemtype-needsupdate` |
| 5 | **Overloaded columns** whose meaning depends on another row | `grade_items.aggregationcoef` (weight / extra-credit flag / factor); `grade_items.iteminstance` (activity or category); `grade_grades.hidden` (flag or hidden-until timestamp); `rating.scaleid` (scale id if negative, max points if positive) |
| 6 | **Polymorphic links with no FK** | `grade_items.itemmodule`+`iteminstance`; `grading_instances.itemid`; `rating.component`+`ratingarea`+`itemid`; `grade_letters.contextid` |
| 7 | **History by full-row copy**, and the copies have drifted | `grade_grades_history` lacks `deductedmark`, `aggregationstatus`, `aggregationweight`; `grade_categories_history.aggregatesubcats` no longer exists in the live table |
| 8 | **No reason** for any grade change | No `reason` column in any `grade_*` or `*_history` table |
| 9 | **History grows forever** by default; one row per regrade write, not only per human change | `gradehistorylifetime` default 0 (never); history written for every `grade_grade::update()` |
| 10 | **Integer Unix timestamps** with flag meaning | `grade_grades.overridden`, `locked`, `locktime`, `exported`, `timemodified`; `badge.expiredate`; `competency_plan.duedate` |
| 11 | **Floats for marks and penalties** | `lesson_grades.grade` float; `gradepenalty_duedate_rule.penalty` float; most grades are `number(10,5)` (fine) |
| 12 | **Comma-separated lists in text** | `scale.scale` (all values in one field); `competency_framework.taxonomies`; site config `gradepenalty_enabledmodules` |
| 13 | **Key/value settings tables** with untyped values | `grade_settings(name, value)`; course config such as `minmaxtouse`, `aggregationposition` |
| 14 | **Materialised path maintained in PHP**, no index | `grade_categories.path`, `depth`; `competency.path` |
| 15 | **Course total uniqueness and one-total-per-category only in code** | no unique index on `grade_items(courseid, itemtype)` for `course`, or on (`itemtype`, `iteminstance`) for `category` |
| 16 | **Missing declared FKs** on core user data in competencies | `competency_usercomp.userid`, `.competencyid`; `competency_plan.userid`, `.templateid`; `competency_evidence.usercompetencyid`; `competency.competencyframeworkid`, `.parentid` |
| 17 | **Same constant name, different values per table** | `ruleoutcome` COMPLETE is 2 in `competency` but 3 in `competency_coursecomp` / `competency_modulecomp` (`public/competency/classes/competency.php`, `course_competency.php`) |
| 18 | **PHP class names and language-string keys stored as data** | `competency.ruletype` (class name); `competency_evidence.descidentifier` + `desccomponent` + `desca` |
| 19 | **Target ids encoded inside parameter names** | `badge_criteria_param.name` like `module_123` |
| 20 | **Secrets in plain columns** | `badge_backpack.password`; `badge_backpack_oauth2.token`, `refreshtoken` |
| 21 | **Calculation rules depend on site-wide freeze flags** stored in config by course id | `gradebook_calculations_freeze_<courseid>` (several historical versions: 20150619 in `grade_category.php`, 20260808 in `penalty_manager.php`) |
| 22 | **Wide table** with many rarely used columns | `grade_items` 31 columns (`multfactor`, `plusfactor`, `outcomeid`, `calculation`, `iteminfo` mostly empty) |

---

## 5. How Kani should do it

Principles for Kani (Laravel 13, PostgreSQL, one database per university):

1. **One owner per number.** The activity owns the raw mark (`assignment_grades`, `quiz_attempt_results`). The gradebook owns only manual marks, overrides, exclusions and computed totals. The gradebook reads activity marks through a view, never copies them.
2. **Inputs separate from outputs.** Human/activity inputs in `grade_entries`; computed totals in `grade_results`, fully rebuildable, recomputed in a queued job right after any change.
3. **Every change is an event with a reason**, in one append-only table, written in the same transaction as the change.
4. **Typed columns**: `numeric(8,3)` for marks, `numeric(7,4)` for weights and percentages, `timestamptz`, check constraints instead of magic numbers, real FKs with explicit `ON DELETE`.
5. **Release and finalise are states**, not flags hidden in timestamps.

### 5.1 Proposed tables

```sql
-- Letter schemes: university-wide, chosen per programme or course.
create table letter_schemes (
  id            bigint generated always as identity primary key,
  name          jsonb not null,                -- {"en": "...", "ar": "...", "ckb": "...", "kmr": "...", "bdn": "..."}
  rounding_mode text  not null default 'half_up'
                check (rounding_mode in ('half_up','floor','none')),
  rounding_decimals smallint not null default 0 check (rounding_decimals between 0 and 2),
  is_default    boolean not null default false,
  created_at    timestamptz not null default now(),
  updated_at    timestamptz not null default now()
);
create unique index on letter_schemes (is_default) where is_default;

create table letter_bands (
  id              bigint generated always as identity primary key,
  letter_scheme_id bigint not null references letter_schemes(id) on delete cascade,
  min_percent     numeric(7,4) not null check (min_percent between 0 and 100),
  code            text not null,               -- 'A', 'EXC', 'PASS' (stable for SIS)
  label           jsonb not null,              -- localised name
  is_pass         boolean not null,
  unique (letter_scheme_id, min_percent),
  unique (letter_scheme_id, code)
);

-- Gradebook per course (one row; replaces grade_settings key/value).
create table gradebooks (
  course_id        bigint primary key references courses(id) on delete cascade,
  letter_scheme_id bigint references letter_schemes(id) on delete restrict,
  max_points       numeric(8,3) not null default 100,
  pass_percent     numeric(7,4) not null default 50,
  decimals         smallint not null default 2 check (decimals between 0 and 3),
  rules_version    smallint not null default 1,   -- calculation rules this course is graded with
  status           text not null default 'open'
                   check (status in ('open','submitted','approved','finalised')),
  finalised_at     timestamptz,
  results_computed_at timestamptz,               -- shown as "totals updated at"
  updated_at       timestamptz not null default now()
);

create table grade_categories (
  id          bigint generated always as identity primary key,
  course_id   bigint not null references gradebooks(course_id) on delete cascade,
  parent_id   bigint references grade_categories(id) on delete restrict,
  name        jsonb not null,
  aggregation text not null default 'weighted'
              check (aggregation in ('weighted','points','mean','highest','lowest')),
  weight      numeric(7,4) check (weight >= 0),          -- weight in parent (null at root)
  exclude_empty boolean not null default true,
  drop_lowest smallint not null default 0 check (drop_lowest >= 0),
  position    integer not null default 0,
  created_at  timestamptz not null default now(),
  updated_at  timestamptz not null default now(),
  deleted_at  timestamptz                                   -- soft delete: categories referenced by history
);
create unique index one_root_per_course on grade_categories (course_id) where parent_id is null and deleted_at is null;
create index on grade_categories (parent_id);
-- Depth (max 2 under root) enforced in the Action class; trees are tiny, use a recursive CTE, no path column.

create table grade_items (
  id            bigint generated always as identity primary key,
  course_id     bigint not null references gradebooks(course_id) on delete cascade,
  category_id   bigint not null references grade_categories(id) on delete restrict,
  source_type   text not null check (source_type in ('assignment','quiz','manual')),
  assignment_id bigint references assignments(id) on delete restrict,
  quiz_id       bigint references quizzes(id) on delete restrict,
  name          jsonb not null,
  code          text,                                       -- short code for export and SIS mapping
  grade_type    text not null default 'points' check (grade_type in ('points','pass_fail','feedback')),
  max_points    numeric(8,3) not null default 100 check (max_points > 0),
  pass_points   numeric(8,3) check (pass_points >= 0),
  weight        numeric(7,4) check (weight >= 0),           -- only meaningful when parent is 'weighted'
  role          text not null default 'normal' check (role in ('normal','final_exam','resit','adjustment')),
  release_state text not null default 'draft' check (release_state in ('draft','scheduled','released')),
  release_at    timestamptz,
  locked_at     timestamptz,
  position      integer not null default 0,
  created_at    timestamptz not null default now(),
  updated_at    timestamptz not null default now(),
  deleted_at    timestamptz,
  -- exactly one source link, matching source_type: real FKs instead of itemmodule + iteminstance
  check ( (source_type = 'assignment' and assignment_id is not null and quiz_id is null)
       or (source_type = 'quiz'       and quiz_id is not null and assignment_id is null)
       or (source_type = 'manual'     and assignment_id is null and quiz_id is null) ),
  check (release_state <> 'scheduled' or release_at is not null),
  unique (course_id, code)
);
create unique index on grade_items (assignment_id) where assignment_id is not null;
create unique index on grade_items (quiz_id)       where quiz_id is not null;

-- Inputs only: manual marks, overrides, exclusions, feedback. Activity marks are NOT copied here.
create table grade_entries (
  id             bigint generated always as identity primary key,
  grade_item_id  bigint not null references grade_items(id) on delete cascade,
  user_id        bigint not null references users(id) on delete restrict,
  manual_points  numeric(8,3),                 -- for manual items
  override_points numeric(8,3),                -- overrides an activity or manual mark
  is_excluded    boolean not null default false,
  feedback       text,
  version        integer not null default 1,   -- optimistic locking for concurrent graders
  updated_by     bigint not null references users(id) on delete restrict,
  updated_at     timestamptz not null default now(),
  unique (grade_item_id, user_id),
  check (manual_points   is null or manual_points   >= 0),
  check (override_points is null or override_points >= 0)
);

-- Single read model for "the mark of this student in this item", combining sources.
-- (create view grade_marks as select item, user, coalesce(override_points, activity mark, manual_points), penalty ...)
-- The activity mark comes from assignment_grades.final_points (after late penalty, stored there as its own column)
-- and quiz_results.points. No copy, no sync.

-- Outputs only: computed totals per category/course, rebuildable at any time.
create table grade_results (
  course_id        bigint not null references gradebooks(course_id) on delete cascade,
  user_id          bigint not null references users(id) on delete cascade,
  category_id      bigint not null references grade_categories(id) on delete cascade,
  running_percent  numeric(7,4),               -- empty grades excluded
  final_percent    numeric(7,4),               -- empty grades count as zero
  points           numeric(8,3),
  letter_band_id   bigint references letter_bands(id) on delete set null,
  is_pass          boolean,
  breakdown        jsonb not null default '[]', -- per child: weight used, dropped, excluded (replaces aggregationstatus)
  rules_version    smallint not null,
  computed_at      timestamptz not null default now(),
  primary key (course_id, user_id, category_id)
);

-- Late penalty rules (replaces gradepenalty_duedate_rule's float and context polymorphism).
create table late_penalty_rules (
  id            bigint generated always as identity primary key,
  scope_type    text not null check (scope_type in ('site','course','assignment')),
  course_id     bigint references courses(id) on delete cascade,
  assignment_id bigint references assignments(id) on delete cascade,
  overdue_up_to interval,                      -- null = final rule
  penalty_percent numeric(7,4) not null check (penalty_percent between 0 and 100),
  position      smallint not null
);

-- Finalisation and SIS submission: immutable snapshot of what was sent.
create table grade_submissions (
  id           bigint generated always as identity primary key,
  course_id    bigint not null references gradebooks(course_id) on delete restrict,
  round        text not null default 'first' check (round in ('first','resit')),
  status       text not null check (status in ('submitted','approved','rejected','sent_to_sis','sis_failed')),
  submitted_by bigint not null references users(id) on delete restrict,
  approved_by  bigint references users(id) on delete restrict,
  sis_reference text,
  created_at   timestamptz not null default now()
);
create table grade_submission_rows (
  grade_submission_id bigint not null references grade_submissions(id) on delete cascade,
  user_id        bigint not null references users(id) on delete restrict,
  student_number text not null,
  coursework_points numeric(8,3),
  final_exam_points numeric(8,3),
  total_points   numeric(8,3) not null,
  letter_code    text,
  is_pass        boolean not null,
  primary key (grade_submission_id, user_id)
);
```

### 5.2 The audit trail: one append-only `grade_events` table

```sql
create table grade_events (
  id             bigint generated always as identity,
  occurred_at    timestamptz not null default now(),
  course_id      bigint not null,               -- no FK: history must outlive deletes
  grade_item_id  bigint,
  user_id        bigint,                         -- the student (null for item/category events)
  actor_id       bigint not null,                -- who did it (or a system user id for jobs)
  actor_role     text not null,                  -- role at the time (lecturer, committee, registrar)
  source         text not null check (source in
                 ('assignment','quiz','gradebook','import','sis','late_penalty','system')),
  event_type     text not null check (event_type in
                 ('mark_set','override_set','override_cleared','excluded','included','feedback_set',
                  'item_created','item_changed','item_deleted','category_changed','max_rescaled',
                  'released','hidden','locked','unlocked','submitted','approved','finalised','reopened')),
  old_value      jsonb,                          -- e.g. {"points": 48}
  new_value      jsonb,                          -- e.g. {"points": 50}
  reason         text,                           -- required for override, unlock, reopen (check below)
  request_id     uuid,                           -- groups the events of one bulk action / import
  prev_hash      bytea,
  row_hash       bytea not null,                 -- sha256(prev_hash || canonical row): tamper evidence
  primary key (id, occurred_at),
  check (event_type not in ('override_set','override_cleared','unlocked','reopened','excluded')
         or (reason is not null and length(trim(reason)) >= 5))
) partition by range (occurred_at);
-- One partition per academic year; old years can move to cheaper storage but are never deleted.
create index on grade_events (course_id, occurred_at);
create index on grade_events (grade_item_id, user_id, occurred_at);
create index on grade_events (actor_id, occurred_at);
```

How it is protected:

- **Written in the same DB transaction** as the change, by the Action class (e.g. `OverrideGradeAction`), not by an Eloquent observer (BadinanSoft convention). A failed audit write rolls back the grade change.
- **Append-only at the database level:** the application role gets `INSERT, SELECT` only; `REVOKE UPDATE, DELETE, TRUNCATE ON grade_events FROM kani_app`. A `BEFORE UPDATE OR DELETE` trigger raises an exception as a second guard.
- **Tamper evidence:** each row stores a hash chained to the previous row's hash per course (computed in the Action under an advisory lock on the course id). A nightly job verifies the chain and alerts the admin if broken.
- **Only meaningful events:** a recompute of totals is not a grade event (totals are derived; `grade_results` can be rebuilt). This keeps the table at roughly one row per human or activity change, unlike Moodle's `grade_grades_history`, which logs every regrade write.
- **No schema drift:** values are JSONB keyed by event type, so adding a column to `grade_entries` never breaks history. A Pest test asserts that every Action that writes grades writes a matching event.
- **History report** = a query on `grade_events` filtered by course, student, item, actor and date; "revised only" = `event_type in ('override_set','mark_set') and old_value is not null`.

### 5.3 Recalculation without `needsupdate`

- Each grade-changing Action dispatches `RecomputeCourseResults(course_id)` on a normal queue (not the exam queue), deduplicated per course with a unique job lock. A course of 300 students x 30 items computes in well under a second in PHP; no progress bar needed.
- `gradebooks.results_computed_at` is shown on screen ("totals updated 10:42"). The grader report computes the visible student's totals on the fly for instant feedback while the job runs.
- `gradebooks.rules_version` replaces Moodle's freeze flags: if Kani changes a calculation rule, old courses keep their version until an admin upgrades them, and the change is logged as a `category_changed` event.

### 5.4 Other recommendations

| Area | Recommendation |
| --- | --- |
| Category tree | Adjacency list (`parent_id`) + recursive CTE. No `path`. If ever needed, `ltree` with GiST. Same for competency frameworks later |
| Release | `release_state` + `release_at` on items; a scheduled job flips `scheduled` to `released` and writes a `released` event; student queries filter on released items only |
| Students leaving | Never delete grade rows on unenrolment (`on delete restrict` on `user_id`); end the enrolment instead. This replaces Moodle's "recover grades" |
| Concurrency | `grade_entries.version` for optimistic locking so two markers editing the same cell get a conflict, not a silent overwrite |
| Scales later | `grade_scales` + `grade_scale_levels` rows (one row per level, with localised label and optional points), never a comma-separated text |
| Rubrics later | `rubrics`, `rubric_criteria`, `rubric_levels`, `rubric_assessments`, `rubric_assessment_items` with real FKs to `assignment_grades`; AI suggestions stored in a separate `ai_grade_suggestions` table with `status` (draft, accepted, rejected) so an AI never writes a grade directly |
| Ratings later | Per-feature tables (`discussion_post_ratings`) with real FKs, not a polymorphic `rating` table |
| Competencies later | Real FKs on every `user_id`, `competency_id`, `plan_id`; rule types as a text enum with JSONB config validated by a DTO, not a PHP class name; evidence descriptions as stored text plus a structured `kind` |
| Badges later | `badges`, `badge_criteria` (JSONB config validated by DTO), `badge_awards`; store any OAuth tokens encrypted with Laravel's encrypter; no password column |
| Timestamps | `timestamptz` everywhere; flags as booleans or states, never "0 or a timestamp" |
| Localised names | `jsonb` with the 5 locale keys for item, category and letter names; Western digits enforced in exports |
| Size | `grade_entries` stays small (inputs only); `grade_results` is (students x categories), e.g. 20,000 students x 6 courses x 3 categories = 360,000 rows per term, trivial for PostgreSQL |
