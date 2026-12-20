# Competencies and learning plans

Spec ID: 112 | Status: Draft | Version scope: later | Depends on: 001 (accounts, `home_org_unit_id`, locale), 002 (roles, `org_units`, ability catalogue), 003 (`course_members`), 004 (groups, for assistant limits), 010 (courses), 011 (content items, files), 012 (course copy hooks), 013 (completion states, `ItemCompletionChanged`), 040 (gradebook, for the "no grade changes" boundary), 041 (finalised results, `CourseResultFinalised`), 050 (notifications), 060 (audit log), 061 (site settings), 062 (reports). Used by: 111 (badge `competency` criterion).

## 1. Summary

A university defines competency frameworks: trees of programme learning outcomes (PLOs), course learning outcomes or professional standards (for example a nursing standard), each rated on an ordered scale such as "Not yet, Developing, Proficient, Excellent". Teachers link competencies to their courses and to activities; completing an activity or passing a course adds evidence and can rate the competency automatically, and teachers rate students by hand. Kani keeps an append-only evidence log, a per-course rating and an overall rating per student. On top of that, learning plans (one per student, usually created from a template for a whole programme) track progress towards a set of competencies, with a review step by an academic advisor. Accreditation reports show attainment per PLO across a department.

Why later: the brief lists competencies under "Not in version 1", and kani-mapping puts them in "Later" item 10. The research notes the real driver is accreditation: quality offices increasingly need PLO attainment reports. Build it when a pilot faculty prepares for accreditation, after rubrics (which give the evidence). The cheapest useful slice is frameworks, course and activity links, rating in course, and the attainment report (US-1 to US-6, US-11): about 3 to 4 weeks. Learning plans, templates, reviews and prior learning (US-7 to US-10, US-12) can follow.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns competencies on, sets defaults, manages site frameworks, scales and templates, sees everything |
| registrar | Reads frameworks, plans and ratings site-wide; runs attainment reports; manages site plan templates |
| org_manager | Manages frameworks and plan templates owned by their org unit subtree; assigns advisors; reads ratings and reports in the subtree |
| org_viewer | Reads frameworks, ratings and attainment reports in the subtree (quality assurance) |
| teacher | Links competencies to own course and its activities, sets outcomes, rates students in the course, reads the course breakdown |
| assistant | Rates students in the course when `assistants_can_grade` is on (own groups when limited); reads the breakdown |
| student | Sees own competencies, ratings, evidence and plans; requests review; adds prior learning evidence; may create own plans when the site allows |
| viewer | Reads the course breakdown (identities per `viewers_see_identities`) |
| advisor (a staff user named on a plan, not a new role) | Reviews, approves and rates the plans and competencies of the students they advise |
| guest | Nothing |

## 3. User stories

### US-1 (P1) Create a framework of programme learning outcomes
As an org manager of the College of Nursing, I want to build the BSN programme learning outcomes as a framework so that courses can map to them.

Acceptance scenarios:
1. Given I manage "College of Nursing", When I open Administration > Competencies > New framework and enter code `NUR-PLO`, name "BSN Programme Learning Outcomes", owner unit "College of Nursing", scale "Four levels" and level labels per depth "Domain, Outcome, Indicator", Then the framework is created with status `draft`.
2. Given scale "Four levels" has levels 1 "Not yet", 2 "Developing", 3 "Proficient", 4 "Excellent", When I set default level "Proficient" and "proficient from" level "Proficient", Then ratings 3 and 4 count as proficient and automatic completion gives level 3.
3. Given I choose "proficient from" level 4 and default level 3, When I save, Then I see "The default level must count as proficient, or automatic completion would never make students proficient" and nothing is saved.
4. Given the code `nur-plo` is used by another framework, When I save, Then I see "This code is already used" (codes compare case-insensitively).
5. Given I am org manager of "College of Science" only, When I try to create a framework owned by "College of Nursing", Then I get 403.

### US-2 (P1) Build the competency tree
As an org manager, I want to add, move and reorder competencies in the tree so that it matches the accreditation document.

Acceptance scenarios:
1. Given framework `NUR-PLO`, When I add domain `D1` "Patient care", under it outcome `PLO1` "Provides safe, evidence-based care" and under that indicator `PLO1.1` "Calculates medication doses correctly", Then the tree shows 3 levels labelled Domain, Outcome, Indicator.
2. Given `PLO1.1` exists in `NUR-PLO`, When I add another competency with code `plo1.1` in the same framework, Then I see "This code is already used in this framework"; the same code in another framework is allowed.
3. Given `PLO2` with 3 children, When I move `PLO2` under `D1`, Then `PLO2` and its 3 children move in one transaction and the sort order of the old siblings closes the gap.
4. Given `PLO1`, When I try to move it under its own child `PLO1.1`, Then I see "A competency cannot be moved under itself or its descendants".
5. Given the framework already has depth 5, When I add a sixth level, Then I see "Frameworks can have at most 5 levels".
6. Given `PLO1.1` is linked to course NUR201, When I try to delete it, Then I see "PLO1.1 is used by 1 course and cannot be deleted. Archive the framework instead."

### US-3 (P1) Activate and import a framework
As an org manager, I want to import a framework from a spreadsheet and activate it so that I do not type 80 outcomes by hand.

Acceptance scenarios:
1. Given a Kani CSV with columns `parent_code, code, name_en, name_ckb, name_ar, description_en, description_ckb, description_ar` and 82 rows, When I upload it into draft framework `NUR-PLO`, Then a preview shows 82 competencies in a tree with 0 errors and I confirm to import.
2. Given row 17 has `parent_code` `PLO9` which does not exist in the file or the framework, When I upload, Then the preview lists "Row 17: parent PLO9 not found" and the import button is disabled.
3. Given a Moodle `tool_lpimportcsv` export file, When I upload it, Then Kani maps it (section 14) and reports rule types it could not map.
4. Given draft `NUR-PLO` with 82 competencies, When I press "Activate", Then status becomes `active` and the framework can be linked to courses; draft frameworks cannot be linked.

### US-4 (P1) Link competencies to my course
As a teacher, I want to link the outcomes my course covers so that students and the quality office can see the mapping.

Acceptance scenarios:
1. Given I teach NUR201 (org unit "Nursing"), When I open Course > Competencies > "Add" and pick `PLO1.1` and `PLO3.2` from active frameworks visible to the course, Then both appear in the course list in the order chosen, each with outcome "None".
2. Given framework `ENG-PLO` is owned by "College of Engineering", When I search in NUR201, Then `ENG-PLO` is not offered; site frameworks and frameworks owned by an ancestor or the course's own unit are offered.
3. Given `PLO1.1` is linked, When I set its course outcome to "Complete when the course is passed", Then the setting is saved and shown as "On course pass: rate Proficient".
4. Given archived framework `OLD-PLO` is already linked to NUR201, Then its competencies still show with an "Archived framework" tag and no new links to it are possible.

### US-5 (P1) Link competencies to an activity
As a teacher, I want to say which outcomes the medication calculation quiz assesses so that passing it counts as evidence.

Acceptance scenarios:
1. Given quiz "Dose calculation" in NUR201 has completion "on pass" (013) and `PLO1.1` is linked to the course, When I edit the quiz and add competency `PLO1.1` with outcome "Rate as default level when completed", Then the link is saved.
2. Given `PLO4.1` is not linked to the course, When I try to add it to the quiz, Then it is not offered and a hint says "Link the competency to the course first".
3. Given the quiz has completion mode `none`, When I add a competency link with outcome "Rate as default level", Then the link is saved as chosen, a warning says "This item has no completion tracking, so this outcome will never trigger", and the link is marked "Inactive" in the list until completion tracking is turned on.
4. Given Hevi passes "Dose calculation" on `2027-04-10 11:20` (completion state `complete_pass`), Then within 1 minute evidence "Completed activity: Dose calculation" is added for `PLO1.1`, her NUR201 rating becomes "Proficient", and because NUR201 pushes ratings to the profile and she had no overall rating, her overall rating also becomes "Proficient".
5. Given Rawa fails it (state `complete_fail`), Then no evidence is added and nothing is rated.
6. Given Karwan was already rated "Excellent" in NUR201 by the teacher, When he later passes the quiz, Then evidence is logged but his rating stays "Excellent" (automatic completion never overwrites an existing rating unless the link has "Override existing rating" on).

### US-6 (P1) Rate students in my course
As a teacher, I want to rate each student on each course competency so that clinical observation counts too.

Acceptance scenarios:
1. Given NUR201 links `PLO1.1` and `PLO3.2` and has 48 active students, When I open Course > Competencies > Rate, Then I see a grid of 48 rows x 2 columns with current course ratings and can filter by group.
2. Given I rate Hevi "Developing" on `PLO3.2` with note "Needs supervision with IV lines", Then her NUR201 rating is "Developing", an evidence row "Rated in course NUR201" with the note, my name and the time is added, and she gets `competency.rated` in-app.
3. Given NUR201 has "push ratings to student profile" on (default) and Hevi's overall `PLO3.2` rating was "Proficient" from another course, When I rate her "Developing", Then her overall rating becomes "Developing" (a manual rating always replaces the overall rating when push is on).
4. Given push is off for NUR201, Then only her NUR201 rating changes; her overall rating stays "Proficient".
5. Given I clear Hevi's rating (choose "No rating"), Then her course rating is removed, evidence "Rating cleared" is logged, and with push on her overall rating is also cleared.
6. Given assistant Sara has `assistants_can_grade` on and the course is in separate groups mode, When she opens the grid, Then she sees only students in her groups and can rate them; with the switch off she sees the grid read-only.
7. Given NUR201 is archived, Then the grid is read-only for everyone (002 FR-039).

### US-7 (P2) Learning plan templates for a programme
As an org manager, I want a plan template "BSN Year 2 outcomes" given to every second-year nursing student so that each student has a plan without manual work.

Acceptance scenarios:
1. Given I create template "BSN Year 2 outcomes" owned by "College of Nursing" with 12 competencies from `NUR-PLO` and due date `2027-06-30`, When I add audience "students whose home unit is Nursing (with sub-units)" and activate the template, Then within 1 hour every active student whose `home_org_unit_id` is Nursing or below gets a plan with status `active`, named after the template, due `2027-06-30 23:59` site time.
2. Given 3 more students are moved to Nursing by SIS sync next week, Then each gets the plan at the next hourly sync.
3. Given Hevi already has a plan from this template, When the sync runs again, Then no second plan is created.
4. Given I change the template due date to `2027-07-15`, Then every non-completed plan based on it shows `2027-07-15`.
5. Given the template due date has passed, Then the sync creates no new plans from it.
6. Given a student leaves Nursing (home unit changed), Then their existing plan is kept (never deleted automatically).

### US-8 (P2) My learning plan
As a student, I want to see my plan with each competency's rating and evidence so that I know what to work on.

Acceptance scenarios:
1. Given Hevi's plan "BSN Year 2 outcomes" has 12 competencies, 7 rated proficient, When she opens My learning > Plans, Then she sees "7 of 12 proficient" with a progress bar, and each competency with its overall rating, the courses linked to it, and the latest evidence.
2. Given she opens `PLO3.2`, Then she sees the full evidence log newest first: "Rated Developing in course NUR201 by Dr. Azad, 12/04/2027 10:05: Needs supervision with IV lines", "Completed activity: IV lab, 02/04/2027 09:40".
3. Given her plan is not yet `active` (draft), Then she can see it only if the site allows students to see their draft plans (`competencies.students_see_draft_plans`, default true).

### US-9 (P2) Request a review of a competency
As a student, I want to ask my advisor to review a competency so that my extra work is recognised.

Acceptance scenarios:
1. Given Hevi's competency `PLO3.2` has review status `idle`, When she presses "Request review", Then the status becomes `waiting_for_review` and her advisor Dr. Shilan gets `competency.review_requested` (in-app, email).
2. Given Dr. Shilan opens "To review" and presses "Start review", Then the status becomes `in_review` with reviewer Dr. Shilan.
3. Given Dr. Shilan rates `PLO3.2` "Proficient" with a note, Then the overall rating is set, the review ends (status back to `idle`, reviewer cleared), and Hevi gets `competency.rated`.
4. Given Hevi cancels while the status is `waiting_for_review`, Then the status returns to `idle`; once `in_review` she cannot cancel.
5. Given Hevi has no advisor, Then the request goes to org managers of her home unit.

### US-10 (P2) Individual plans and plan review
As a student (when allowed) or advisor, I want to create an individual plan and get it approved so that a student with special needs has their own goals.

Acceptance scenarios:
1. Given `competencies.students_create_plans` is true, When Hevi creates plan "Clinical leadership" with 4 competencies, Then it has status `draft`.
2. Given she presses "Request review", Then status becomes `waiting_for_review` and her advisor is notified (`learning_plan.review_requested`).
3. Given the advisor starts the review and approves, Then status becomes `active` and Hevi gets `learning_plan.approved`.
4. Given the advisor stops the review instead, Then status returns to `draft` with an optional message.
5. Given an active individual plan with due date `2027-05-31 23:59`, When the hourly job runs after that time, Then the plan becomes `completed` and a snapshot of the 4 ratings at that moment is stored.
6. Given Hevi tries to set the due date to 5 minutes from now, Then she sees "The due date must be at least 1 hour in the future".

### US-11 (P1) Attainment report for accreditation
As a quality officer (org_viewer of Nursing), I want PLO attainment per course and cohort so that I can write the accreditation self-study.

Acceptance scenarios:
1. Given framework `NUR-PLO` and term "2026/2027 Semester 2", When I open Reports > Competency attainment and choose unit "Nursing", Then I see one row per PLO with: courses linked (count and codes), students assessed, students proficient, percent proficient (Western digits, 1 decimal), and a matrix "PLO x course" with "I/R/M"-style counts of linked activities.
2. Given `PLO4` is linked to no course in the term, Then its row shows "Not assessed" in brick text with an icon.
3. Given I export, Then I get an XLSX with the same table and a second sheet listing each student's course rating per PLO (student number, not names, when exported by org_viewer unless identities are allowed).
4. Given I open one course, Then I see the course breakdown (US-6 grid read-only) and the "least proficient competencies" list.

### US-12 (P3) Evidence of prior learning
As a student, I want to upload a certificate and link it to competencies so that my advisor can rate them.

Acceptance scenarios:
1. Given Hevi adds evidence "Red Crescent first aid certificate" with a 900 KB PDF and links it to `PLO1.3`, Then evidence "Prior learning linked: Red Crescent first aid certificate" is logged on `PLO1.3`.
2. Given she presses "Request review of linked competencies", Then each linked competency in status `idle` moves to `waiting_for_review` (others are skipped with a message).
3. Given she unlinks it, Then evidence "Prior learning unlinked" is logged; the earlier log row stays.

### US-13 (P3) Comments on plans and competencies
As an advisor, I want to comment on a student's plan so that feedback stays with the plan.

Acceptance scenarios:
1. Given Dr. Shilan comments "Focus on PLO3 this term" on Hevi's plan, Then Hevi gets `competency.comment_added` (in-app, email) and the comment shows under the plan.
2. Given Hevi replies, Then Dr. Shilan is notified.

## 4. Functional requirements

### 4.1 Enabling and settings

- FR-001 Competencies MUST be off by default (`competencies.enabled`). When off, all competency screens return 404, listeners do nothing, no jobs run, and data is kept.
  - Moodle: `core_competency/enabled`; `api::require_enabled()` throws `competenciesarenotenabled`; observers return early when `!is_enabled()` (`public/competency/classes/api.php`).
- FR-002 Site settings MUST include `competencies.push_course_ratings_default` (default true), `competencies.students_create_plans` (default false), `competencies.students_see_draft_plans` (default true), `competencies.max_depth` (default 5, range 2 to 8).
  - Moodle: `core_competency/pushcourseratingstouserplans` default 1 (`public/admin/settings/competency.php`); `moodle/competency:planmanageown` and `planmanageowndraft` have no archetypes, so students cannot create plans unless an admin overrides the role (`public/lib/db/access.php`).

### 4.2 Scales

- FR-003 A scale MUST be an ordered list of 2 to 10 levels, each with a localised label (5 locales, at least one) and a position. Scales MUST be stored one row per level, never as comma-separated text.
  - Moodle: `scale.scale` holds all items in one comma-separated text field; competency frameworks store `scaleconfiguration` as a JSON text array whose first element carries the scale id (`competency_framework::validate_scaleconfiguration()`).
- FR-004 A scale used by any framework with ratings MUST NOT have levels added, removed or reordered; labels MAY change.
- FR-005 Kani MUST seed one scale "Four levels" (Not yet, Developing, Proficient, Excellent) and one "Two levels" (Not yet competent, Competent).

### 4.3 Frameworks

- FR-006 A framework MUST have: code (unique, case-insensitive, `^[A-Za-z0-9._-]{1,40}$`), localised name and description, owner org unit (null = site), scale, default level, "proficient from" level, level labels per depth (from a fixed list), status (`draft`, `active`, `archived`).
  - Moodle: `competency_framework` (`idnumber` unique, `contextid` system or category only, `scaleid`, `scaleconfiguration`, `taxonomies` comma-separated, `visible`) (`competency_framework::validate_contextid()`, `validate_taxonomies()`).
- FR-007 Proficiency MUST be a threshold on the ordered scale: a level is proficient when its position is greater than or equal to the "proficient from" level's position. The default level MUST be proficient (US-1 scenario 3).
  - Moodle: each scale item is flagged `proficient` independently in `scaleconfiguration`; `get_proficiency_of_grade_from_scale_configuration()` returns the flag of the exact item and 0 for any item not listed, so "Excellent" can be non-proficient while "Proficient" is. Validation only requires at least one default and one proficient item. Kani differs: ordered threshold, which is what accreditation reports assume.
- FR-008 The scale, default level and threshold MUST NOT change once any rating exists in the framework.
  - Moodle: `validate_scaleid()` returns `errorscalealreadyused` when `has_user_competencies()`.
- FR-009 The owner org unit MUST NOT change after creation; moving a framework to another unit means duplicate and archive.
  - Moodle: `validate_contextid()` refuses context changes ("The context must never change").
- FR-010 Only `active` frameworks MAY be linked to courses, activities and templates. Archiving MUST keep existing links, ratings and evidence readable and stop new links.
  - Moodle: `add_competency_to_course()` and `add_competency_to_template()` throw when the framework is hidden.
- FR-011 A framework MUST be visible to a course when it is a site framework or its owner unit is the course's unit or an ancestor of it.
  - Moodle: `api::get_related_contexts($context, 'parents')` lists frameworks in the category and its parents for the course picker.
- FR-012 "Duplicate framework" MUST copy the tree, levels, rules and rule items into a new `draft` framework with code `{code}_copy` (incremented if taken), without links or ratings.
  - Moodle: `api::duplicate_framework()` with `duplicate_competency_tree()` and `migrate_competency_tree_rules()`, code from `get_unused_idnumber()`.
- FR-013 A framework MAY be deleted only when none of its competencies is linked to a course, activity, template or plan, rated, or used by a badge criterion (111). Otherwise only archiving is allowed.
  - Moodle: `competency::can_all_be_deleted()` checks templates, plans, courses, user competencies, archived plan ratings and badge criteria.

### 4.4 Competencies

- FR-014 A competency MUST have: framework, parent (null = top level), code (unique within the framework, case-insensitive), localised short name (at most 200 characters per locale) and description (rich text, at most 10,000 characters), position among siblings.
  - Moodle: `competency.idnumber` unique per framework (`validate_idnumber()`), `shortname`, `description`, `sortorder`, `path` text maintained in PHP.
- FR-015 Moving a competency MUST keep it in the same framework, refuse a move under itself or a descendant, rewrite the path of its subtree in one statement, and close the position gap among old siblings, all in one transaction.
  - Moodle: `api::set_parent_competency()` (`Can not set a competency as a parent of itself`), `competency::after_update()` rewrites child paths with `REPLACE(path, ...)` and decrements old sibling sort orders; `validate_competencyframeworkid()` refuses cross-framework moves.
- FR-016 Depth MUST NOT exceed `competencies.max_depth`.
  - Kani differs: Moodle has no depth limit; `path` is a text column.
- FR-017 Deleting a competency MUST also delete its descendants, and MUST be refused under the same conditions as FR-013 applied to the subtree. When the parent has a rule that references the deleted competency, the parent's rule items for it MUST be removed and, if no rule items remain, the parent's rule MUST be reset to none.
  - Moodle: `api::delete_competency()` checks `can_all_be_deleted()` for the subtree and calls `$parent->reset_rule()` unconditionally, wiping the parent's whole rule even when other children remain. Kani differs: only the affected items are removed.
- FR-018 A competency MAY override its framework's scale, default level and threshold (P3); when it does, FR-007 and FR-008 apply to the competency.
  - Moodle: `competency.scaleid` and `scaleconfiguration` (`validate_scaleconfiguration()`); null means use the framework's.

### 4.5 Rules (parent from children)

- FR-019 A competency with children MAY have a rule: `all_children` (every child proficient) or `points` (sum of points of proficient listed children is at least the required points, and every child marked required is proficient). The rule MUST have an outcome: `evidence`, `recommend` or `complete`.
  - Moodle: `competency_rule_all::matches()`, `competency_rule_points::matches()`; outcomes `OUTCOME_NONE` 0, `EVIDENCE` 1, `COMPLETE` 2, `RECOMMEND` 3 in `competency.php`, but `NONE` 0, `EVIDENCE` 1, `RECOMMEND` 2, `COMPLETE` 3 in `course_competency.php` and `course_module_competency.php`. Kani differs: one text enum `competency_outcome` (`none`, `evidence`, `recommend`, `complete`) everywhere.
- FR-020 A `points` rule MUST be stored as rows (child, points 0 to 100, required flag) with real FKs; required points MUST be between 1 and the sum of the listed children's points; every listed competency MUST be a direct child; the competency itself MUST NOT be listed; each child at most once.
  - Moodle: `competency_rule_points::validate_config()` checks the same in a JSON text `ruleconfig`; the rule type is a PHP class name stored in `competency.ruletype` and the CSV importer calls `class_exists()` on a class name read from the uploaded file (`framework_importer::set_rules()`). Kani differs: rule type is a text enum, items are rows.
- FR-021 A rule MUST be evaluated only when a child's overall rating changes from not proficient (or none) to proficient, against overall ratings only. When the rule matches: `evidence` adds an evidence row; `recommend` adds an evidence row and moves the parent's review status from `idle` to `waiting_for_review`; `complete` sets the parent's overall rating to the default level if the parent has no rating. Completing a parent MUST cascade upward (one level per step, bounded by depth).
  - Moodle: `api::apply_competency_rules_from_usercompetency()` runs only when `$wascompleted` in `add_evidence()`; recursion happens through `add_evidence()` on the parent. The error path concatenates with `+` (`'Unexpected rule outcome: ' + $ruleoutcome`), a TypeError in PHP 8.
- FR-022 Rules MUST NOT un-rate a parent when a child later becomes not proficient.
  - Moodle: same; nothing reverses rule outcomes.

### 4.6 Course and activity links

- FR-023 A course competency link MUST have: course, competency, position, course outcome (`none` default, `evidence`, `recommend`, `complete`). A competency MUST be linked at most once per course.
  - Moodle: `competency_coursecomp` (`courseid`, `competencyid`, `ruleoutcome`, `sortorder`); `api::add_competency_to_course()`.
- FR-024 An activity link MUST have: content item, competency, position, outcome, `override_rating` (default false). The competency MUST already be linked to the item's course; removing the course link MUST remove that competency's activity links in the course after a confirmation listing them.
  - Moodle: `competency_modulecomp` (`cmid`, `competencyid`, `ruleoutcome`, `overridegrade`); `add_competency_to_course_module()` requires the course link; `remove_competency_from_course()` also deletes module links.
- FR-025 Each course MUST have a setting `push_ratings_to_profile` (default from `competencies.push_course_ratings_default`), editable by the teacher.
  - Moodle: `competency_coursecompsetting.pushratingstouserplans`; changing it needs `moodle/competency:coursecompetencyconfigure`, which only managers have by default. Kani differs: teachers own their course setting.
- FR-026 When 013 fires `ItemCompletionChanged` with new state `complete` or `complete_pass` for a student, Kani MUST queue one job that applies each activity link's outcome: `evidence` logs; `recommend` logs and sets review status `waiting_for_review` when `idle`; `complete` applies the default level per FR-029. State `complete_fail` and changes to incomplete MUST do nothing.
  - Moodle: `api::observe_course_module_completion_updated()` acts only on `COMPLETION_COMPLETE` and `COMPLETION_COMPLETE_PASS`.
- FR-027 When 041 fires `CourseResultFinalised` with a pass for a student, Kani MUST apply each course link's outcome the same way.
  - Kani differs: Moodle triggers on `course_completed` (`observe_course_completed()`); Kani has no course completion (013 out of scope), and a finalised pass is what accreditation counts.
- FR-028 Completion that happened before the link was created MUST NOT be applied retroactively, except by an explicit "Apply to students who already completed" action on the link (P2), which queues the same job for each student with a qualifying state and records the actor.
  - Moodle: no retroactive application exists.

### 4.7 Ratings

- FR-029 Automatic completion (outcome `complete`) in a course MUST: set the course rating to the default level when the student has no course rating or the activity link has `override_rating`; and, when the course pushes to profile, set the overall rating to the default level when the student has no overall rating or `override_rating` is on. Outside a course (rules, prior learning), it sets the overall rating only when there is none.
  - Moodle: `api::add_evidence()` case `ACTION_COMPLETE`: "set the default grade and proficiency in the course ONLY if there is no current grade in the course ... push it only if the user_competency (outside the course) has no grade", with `$overridegrade` from `competency_modulecomp.overridegrade`.
- FR-030 A manual rating in a course MUST set the course rating (or clear it when "No rating" is chosen) and, when the course pushes to profile, MUST also set or clear the overall rating, regardless of an existing value.
  - Moodle: `grade_competency_in_course()` uses `ACTION_OVERRIDE`; the overall rating is overwritten when `pushratingstouserplans` is on.
- FR-031 A manual overall rating (from a plan or the student's competency page) MUST set the overall rating only.
  - Moodle: `grade_competency()` and `grade_competency_in_plan()` use `ACTION_OVERRIDE` on `user_competency`.
- FR-032 Only active `student` members of a course MAY be rated in that course; overall ratings MAY be given to any active student account.
  - Moodle: `grade_competency_in_course()` requires `is_enrolled($context, $userid, 'moodle/competency:coursecompetencygradable')` (student archetype only).
- FR-033 Every rating change MUST store the level, the derived `is_proficient`, `rated_at` and `rated_by` (null for automatic), and MUST write an evidence row in the same transaction. A note of at most 2,000 characters MAY be attached.
- FR-034 A manual rating given while the competency's review status is `in_review` or `waiting_for_review` MUST end the review: status `idle`, reviewer cleared, and an evidence row "Review completed".
  - Kani differs: Moodle leaves the status `in_review` after rating; the reviewer must also press "Stop review" (`api::user_competency_stop_review()`), and a forgotten review stays in the reviewer's list forever.
- FR-035 Ratings MUST never change gradebook marks, and gradebook changes MUST never change ratings, except through the outcomes in FR-026 and FR-027.

### 4.8 Evidence log

- FR-036 Evidence MUST be append-only: one row per event with kind, action (`log`, `complete`, `override`), level (for `complete` and `override`), recommend flag, actor, note, source labels (course code, item title, plan name as text snapshots), source ids without FKs, URL and time. The application role MUST NOT have UPDATE or DELETE on the table.
  - Moodle: `competency_evidence` stores a language string key and component (`descidentifier`, `desccomponent`) and parameters (`desca`) so the text depends on code; `evidence::can_delete_user()` with `moodle/competency:evidencedelete` allows deleting evidence.
- FR-037 Deleting an activity, a course or a user MUST NOT delete evidence or ratings. Course ratings of a removed member MUST stay.
  - Kani differs: `api::hook_course_module_deleted()` deletes every evidence row in the module context, `hook_course_deleted()` and `hook_course_reset_competency_ratings()` delete course ratings, and `hook_user_deleted()` deletes ratings, evidence, plans and prior learning. In Kani, accreditation evidence must survive.
- FR-038 Evidence kinds MUST be a fixed enum: `activity_completed`, `course_passed`, `rule_matched`, `rated_in_course`, `rated_in_plan`, `rated`, `rating_cleared`, `prior_learning_linked`, `prior_learning_unlinked`, `review_requested`, `review_started`, `review_completed`, `review_cancelled`, `imported`. Display text MUST be built from the kind, labels and the viewer's locale.

### 4.9 Review of a competency

- FR-039 Each overall user competency MUST have a review status `idle` (default), `waiting_for_review` or `in_review`, following section 5.3.
  - Moodle: `user_competency::STATUS_IDLE` 0, `WAITING_FOR_REVIEW` 1, `IN_REVIEW` 2; `user_competency_request_review()`, `_cancel_review_request()`, `_start_review()`, `_stop_review()`.
- FR-040 Requesting a review MUST notify the student's advisors (`learning_plans.advisor_id` of the student's active plans containing the competency, else of any active plan), or, when there are none, the org managers of the student's home unit.
  - Kani differs: Moodle sends no notification on a review request (only comments have message providers `competencyplancomment` and `competencyusercompcomment` in `public/lib/db/messages.php`); reviewers must open the "Learning plans" block (`api::list_user_competencies_to_review()`).
- FR-041 A reviewer's "To review" list MUST show competencies and plans `waiting_for_review` for students they may review, plus those `in_review` with themselves as reviewer, oldest request first.
  - Moodle: `list_user_competencies_to_review()` and `list_plans_to_review()` filter `status = waiting OR (status = inreview AND reviewerid = me)`.

### 4.10 Learning plan templates

- FR-042 A template MUST have: localised name and description, owner org unit (null = site), due date (optional), status (`draft`, `active`, `archived`), an ordered list of competencies from active frameworks visible to the owner unit, and zero or more audiences.
  - Moodle: `competency_template` (`shortname`, `contextid`, `duedate`, `visible`), `competency_templatecomp`, `competency_templatecohort`.
- FR-043 An audience MUST be either an org unit (with or without sub-units) matched against `users.home_org_unit_id` of active student accounts, or a course (its active `student` members). Kani MUST NOT use cohorts.
  - Kani differs: Moodle assigns templates to cohorts (`template_cohort`); Kani has no cohorts and uses the SIS-synced home unit and course membership instead.
- FR-044 An hourly job MUST create one plan (status `active`, name and description from the template, due date from the template) for each audience member who has no plan linked to or unlinked from this template, for templates that are `active` and whose due date is null or in the future. Members removed from an audience MUST keep their plan.
  - Moodle: `sync_plans_from_template_cohorts_task` (hourly) with `template_cohort::get_all_missing_plans($lastruntime)` (only templates or members changed since the last run, visible templates, due date 0 or future, `LEFT JOIN` on `templateid` or `origtemplateid`); plans are never removed when a cohort member leaves. Kani differs: the job compares the full audience, not only changes since the last run, so a failed run is caught up.
- FR-045 Creating plans manually from a template for selected students MUST be possible (P2), and MUST skip students who already have one, reporting the count.
  - Moodle: `api::create_plan_from_template()` returns false when a plan exists (after the permission check, "so we don't leak information").
- FR-046 Changing a template's name, description or due date MUST update every non-completed plan based on it, in one statement. Competencies of template-based plans MUST always be read from the template.
  - Moodle: `plan::update_multiple_from_template()` updates name, description and due date where `status != COMPLETE`; `plan::get_competencies()` reads `template_competency` for template plans.
- FR-047 Deleting a template MUST require choosing "Delete its plans" or "Keep plans as individual plans" (unlink); a template with completed plans MUST only be archived or unlinked.
  - Moodle: `api::delete_template($id, $deleteplans = true)`; delete by default, which removes completed plans and their snapshots.

### 4.11 Learning plans

- FR-048 A plan MUST have: student, name (1 to 200 characters), description, status per section 5.2, optional due date, optional advisor (staff account), template link or origin template, and for individual plans an ordered list of competencies.
  - Moodle: `competency_plan` (`userid`, `templateid`, `origtemplateid`, `status`, `duedate`, `reviewerid`) and `competency_plancomp`.
- FR-049 Template-based plans MUST start `active` and MUST NOT have competencies added, removed or reordered on the plan; "Unlink from template" (draft or active plans only) MUST copy the template's competencies into the plan, set `origin_template_id` and clear `template_id`.
  - Moodle: `api::unlink_plan_from_template()`, `add_competency_to_plan()` refuses template plans and completed plans.
- FR-050 Individual plans MUST start `draft`. Competencies MAY be added, removed and reordered while the plan is not `completed`.
- FR-051 A due date set on an active plan MUST be at least 1 hour in the future; drafts and template plans skip this check; an unchanged due date always passes.
  - Moodle: `plan::validate_duedate()` with `DUEDATE_THRESHOLD = 600` seconds (10 minutes). Kani differs: 1 hour, because the completion job runs hourly.
- FR-052 Completing a plan (manually or by the hourly job when `due_at` has passed and the plan is `active`) MUST, in one transaction, store a snapshot row per plan competency (level, `is_proficient`, position) and set status `completed` and `completed_at`.
  - Moodle: `complete_plans_task` (hourly) selects `duedate > 0 AND duedate < now AND status = ACTIVE` and calls `api::complete_plan()`, which calls `archive_user_competencies_in_plan()` to copy ratings into `competency_user_competency_plan`.
- FR-053 Reopening a completed plan MUST delete its snapshot, set status `active`, and clear the due date when it is less than 1 hour in the future.
  - Moodle: `api::reopen_plan()` removes archived ratings and sets `duedate = 0` when within `DUEDATE_THRESHOLD`.
- FR-054 A completed plan MUST show the snapshot ratings, never live ratings.
  - Moodle: `plan::get_competencies()` and `list_plan_competencies()` read `user_competency_plan` when complete.
- FR-055 Plans MUST NOT be deleted when the student's account is archived or the student leaves a unit.
  - Kani differs: Moodle `hook_user_deleted()` deletes plans.

### 4.12 Advisors

- FR-056 Org managers MUST be able to set or change the advisor of plans of students whose home unit is in their subtree, singly or in bulk (by CSV `student_number,advisor_username`, P2). The advisor MUST be an active account holding a staff role or a teacher membership somewhere.
  - Kani differs: Moodle grants plan review through roles assigned in the user context (a "mentor" role with `moodle/competency:planreview`), which few sites configure.
- FR-057 An advisor MUST be able to view, review, approve, rate, comment on and complete the plans they advise and rate the competencies in them, and nothing else about the student.

### 4.13 Prior learning evidence (P3)

- FR-058 A student MAY create prior learning evidence (name at most 200 characters, description, optional URL with http or https only, up to 5 files of at most 10 MB each via 011) and link it to competencies from active frameworks; linking and unlinking MUST add evidence rows.
  - Moodle: `api::create_user_evidence()`, `create_user_evidence_competency()` and `delete_user_evidence_competency()` add `evidence_evidenceofpriorlearninglinked` / `unlinked` log rows.
- FR-059 "Request review of linked competencies" MUST move each linked competency in `idle` to `waiting_for_review` and report how many were skipped.
  - Moodle: `api::request_review_of_user_evidence_linked_competencies()`.

### 4.14 Reports and copy

- FR-060 The course breakdown MUST show, per student, each course competency's course rating, and per competency the counts rated and proficient (P1). It MUST honour group limits for assistants and identity rules for viewers.
  - Moodle: `report_competency` (breakdown per course), `course_competency_statistics`.
- FR-061 The attainment report (062 family) MUST, for a framework, an org unit and an academic term, show per competency: linked courses in the term, students rated in those courses, students proficient, percent proficient = proficient / rated x 100 rounded half up to 1 decimal, and "Not assessed" when no course in scope links it. Export MUST be XLSX.
- FR-062 Course copy (012) MUST copy course links, activity links (remapped to copied items) and the push setting; it MUST NOT copy ratings or evidence.
- FR-063 Frameworks MUST be exportable and importable as Kani CSV (US-3) and importable from Moodle `tool_lpimportcsv` CSV (section 14). Imports MUST validate the whole file first, show a preview and import in one transaction.
  - Moodle: `tool_lpimportcsv\framework_importer` imports into the system context only and creates a new global scale whenever the scale items text does not match an existing one (`get_scale_id()`).

## 5. Business rules and calculations

### 5.1 Proficiency

```
is_proficient(level, framework) = level.position >= framework.proficient_from_level.position
```

With the seeded "Four levels" scale and threshold "Proficient" (position 3): Not yet 1 = false, Developing 2 = false, Proficient 3 = true, Excellent 4 = true.

### 5.2 Plan status

```mermaid
stateDiagram-v2
    [*] --> draft: individual plan created
    [*] --> active: created from template
    draft --> waiting_for_review: request review
    waiting_for_review --> draft: cancel request
    waiting_for_review --> in_review: reviewer starts
    in_review --> draft: reviewer stops (sends back)
    draft --> active: reviewer approves
    waiting_for_review --> active: reviewer approves
    in_review --> active: reviewer approves
    active --> draft: reviewer unapproves (individual plans only)
    active --> completed: complete or due date passed
    completed --> active: reopen
```

Rules: template-based plans never enter `draft`, `waiting_for_review` or `in_review` (Moodle throws "Template plans cannot be reviewed"). Unapprove clears the reviewer (Moodle `unapprove_plan()` leaves `reviewerid` set). A completed plan is read-only except reopen.

### 5.3 Competency review status

```mermaid
stateDiagram-v2
    [*] --> idle
    idle --> waiting_for_review: student requests, or rule or link outcome "recommend"
    waiting_for_review --> idle: student cancels
    waiting_for_review --> in_review: reviewer starts
    in_review --> idle: reviewer stops
    in_review --> idle: reviewer rates (Kani)
    waiting_for_review --> idle: reviewer rates without starting (Kani)
```

### 5.4 Outcome application

| Trigger | Outcome `evidence` | Outcome `recommend` | Outcome `complete` |
| --- | --- | --- | --- |
| Activity completion `complete` or `complete_pass` (FR-026) | log row | log row + review status `waiting_for_review` if `idle` | course rating = default level if none or `override_rating`; overall too when push on and (none or `override_rating`) |
| Course result finalised as pass (FR-027) | log row | as above | as above, `override_rating` always false |
| Rule matched (FR-021) | log row on parent | as above on parent | overall rating of parent = default if none |

Point rule example: parent `PLO1` needs 6 points; children `PLO1.1` (3, required), `PLO1.2` (2), `PLO1.3` (2), `PLO1.4` (1). Hevi proficient in 1.1, 1.3, 1.4: 3 + 2 + 1 = 6, required met: matches. Rawa proficient in 1.2, 1.3, 1.4: 5 points and required 1.1 missing: no match.

### 5.5 Dates and time zone

- Plan and template due dates are entered as a local date and stored as `timestamptz` at 23:59:59 in the site time zone (`Asia/Baghdad` by default).
- The completion job runs hourly at minute 7; a plan due `2027-06-30 23:59:59` is completed by the run at `2027-07-01 00:07`.
- Attainment report term filter: a course belongs to a term by `courses.academic_term_id` (010).

### 5.6 Limits and defaults

| Item | Value |
| --- | --- |
| Framework depth | 5 (setting 2 to 8) |
| Competencies per framework | 2,000 |
| Scale levels | 2 to 10 |
| Competencies per course | 100 |
| Competencies per activity | 20 |
| Competencies per template or individual plan | 200 |
| Rating note | 2,000 characters |
| Points per rule item | 0 to 100 |
| CSV import | 2,000 rows, 2 MB, UTF-8 (BOM allowed) |

## 6. Permissions

New abilities added to 002's `Ability` enum: `competencies.configure`, `competencies.frameworks.view`, `competencies.frameworks.manage`, `competencies.course.manage`, `competencies.rate`, `competencies.ratings.view`, `competencies.reports.view`, `learning_plans.templates.manage`, `learning_plans.manage`, `learning_plans.review`, `learning_plans.view`, `learning_plans.assign_advisor`.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn competencies on, change settings, manage scales | site_admin | site |
| Create, edit, import, activate, archive, delete frameworks | site_admin (site and any unit); org_manager (frameworks owned by a unit in their subtree) | site / org unit |
| View frameworks | every signed-in staff role; students see frameworks linked to their courses or plans | site / org unit / course |
| Link competencies to a course or activity, set outcomes, push setting | teacher; assistant when `assistants_can_edit_content`; site_admin | course |
| Rate in course | teacher; assistant when `assistants_can_grade` (own groups when limited); site_admin | course |
| View course breakdown | teacher, assistant (own groups when limited), viewer (identities per switch), org_manager, org_viewer, registrar, site_admin | course |
| Rate overall, review competencies | advisor of the student's plan; org_manager of the student's home unit subtree; site_admin | own advisees / org unit |
| Manage templates and audiences | site_admin, registrar (site templates); org_manager (templates owned in subtree) | site / org unit |
| Manage a student's plans (create, edit, complete, reopen, unlink, delete) | org_manager (student's home unit subtree); site_admin; advisor (complete, reopen) | org unit / own advisees |
| Approve, unapprove, review plans | advisor; org_manager (subtree); site_admin | own advisees / org unit |
| Create and edit own individual plans | student when `competencies.students_create_plans` | own |
| View own plans, ratings, evidence; request and cancel reviews; prior learning | student | own |
| Assign advisors | org_manager (subtree), registrar, site_admin | org unit / site |
| Attainment reports | org_manager, org_viewer (subtree); registrar, site_admin | org unit / site |

Moodle: `moodle/competency:competencymanage` and `templatemanage` (manager, category context); `competencyview` (user); `competencygrade` (editingteacher, teacher, manager; course and user context); `coursecompetencymanage` (editingteacher, manager); `coursecompetencyconfigure` (manager, module context); `coursecompetencygradable` (student); `planmanage`, `planmanagedraft`, `planview`, `planviewdraft`, `planreview`, `usercompetencyreview` (manager only, user context); `planviewown`, `planrequestreviewown`, `usercompetencyrequestreviewown`, `userevidencemanageown` (user); `planmanageown`, `planmanageowndraft`, `planviewowndraft` (no archetype); `evidencedelete` (no archetype, cloned from `moodle/site:config`) (`public/lib/db/access.php`). Kani differs: no evidence delete at all; advisors replace user-context roles.

## 7. Data model

All tables in the university's own database. No `university_id`. Localised text columns are JSONB objects with optional keys `ckb`, `kmr-Arab`, `kmr`, `ar`, `en` and at least one key (same rule as 002 `org_units.name`).

### 7.1 `grade_scales` and `grade_scale_levels`

Shared with a later scales spec (040 lists scales as later). Created by this spec if it ships first.

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| code | citext NOT NULL UNIQUE | |
| name | jsonb NOT NULL | localised |
| owner_org_unit_id | bigint NULL FK `org_units(id)` ON DELETE RESTRICT | null = site |
| created_at, updated_at | timestamptz NOT NULL | |

`grade_scale_levels`: id bigint identity PK; scale_id bigint NOT NULL FK `grade_scales(id)` ON DELETE CASCADE; position smallint NOT NULL CHECK `position BETWEEN 1 AND 10`; label jsonb NOT NULL; UNIQUE (`scale_id`, `position`); UNIQUE (`id`, `scale_id`) for composite FKs.

### 7.2 `competency_frameworks`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| code | citext NOT NULL UNIQUE | CHECK `code ~ '^[A-Za-z0-9._-]{1,40}$'` |
| name | jsonb NOT NULL | |
| description | jsonb NULL | rich text per locale (cleaned HTML, 011 rules) |
| owner_org_unit_id | bigint NULL FK `org_units(id)` ON DELETE RESTRICT | null = site; immutable (Action) |
| scale_id | bigint NOT NULL FK `grade_scales(id)` ON DELETE RESTRICT | |
| default_level_id | bigint NOT NULL | composite FK (`default_level_id`, `scale_id`) → `grade_scale_levels(id, scale_id)` |
| proficient_from_level_id | bigint NOT NULL | composite FK (`proficient_from_level_id`, `scale_id`) → `grade_scale_levels(id, scale_id)` |
| level_labels | text[] NOT NULL DEFAULT '{}' | CHECK `level_labels <@ ARRAY['domain','outcome','indicator','competency','skill','behaviour','concept','level','practice','proficiency','value']`; index i = depth i+1 |
| status | text NOT NULL DEFAULT 'draft' | CHECK in (`draft`, `active`, `archived`) |
| activated_at, archived_at | timestamptz NULL | |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

The "default level is proficient" rule (FR-007) is checked in the Action (needs positions). Index (`owner_org_unit_id`, `status`).

### 7.3 `competencies`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| framework_id | bigint NOT NULL FK `competency_frameworks(id)` ON DELETE CASCADE | |
| parent_id | bigint NULL | composite FK (`parent_id`, `framework_id`) → `competencies(id, framework_id)` ON DELETE RESTRICT (no cross-framework parent) |
| path | ltree NOT NULL | ids of ancestors and self, for example `12.40.41`; GiST index; CHECK `nlevel(path) <= 8` |
| code | citext NOT NULL | UNIQUE (`framework_id`, `code`) |
| short_name | jsonb NOT NULL | CHECK each value at most 200 characters (DTO) |
| description | jsonb NULL | |
| position | integer NOT NULL | UNIQUE (`framework_id`, `parent_id`, `position`) NULLS NOT DISTINCT DEFERRABLE INITIALLY DEFERRED |
| rule_type | text NOT NULL DEFAULT 'none' | CHECK in (`none`, `all_children`, `points`) |
| rule_outcome | text NOT NULL DEFAULT 'none' | CHECK in (`none`, `evidence`, `recommend`, `complete`); CHECK `(rule_type = 'none') = (rule_outcome = 'none')` |
| rule_points_required | smallint NULL | CHECK `(rule_type = 'points') = (rule_points_required IS NOT NULL)`; CHECK `> 0` |
| scale_id, default_level_id, proficient_from_level_id | bigint NULL | P3 override; all null or all set (CHECK `num_nulls(...) IN (0,3)`); composite FKs as in 7.2 |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE (`id`, `framework_id`). Index (`framework_id`, `parent_id`, `position`).

### 7.4 `competency_rule_items`

| Column | Type | Rules |
| --- | --- | --- |
| competency_id | bigint NOT NULL FK `competencies(id)` ON DELETE CASCADE | the parent with the `points` rule |
| child_id | bigint NOT NULL FK `competencies(id)` ON DELETE CASCADE | must be a direct child (Action) |
| points | smallint NOT NULL | CHECK `points BETWEEN 0 AND 100` |
| is_required | boolean NOT NULL DEFAULT false | |
| PK | (`competency_id`, `child_id`) | CHECK `competency_id <> child_id` |

### 7.5 `course_competencies` and `course_competency_settings`

| Column | Type | Rules |
| --- | --- | --- |
| course_id | bigint NOT NULL FK `courses(id)` ON DELETE CASCADE | |
| competency_id | bigint NOT NULL FK `competencies(id)` ON DELETE RESTRICT | |
| outcome | text NOT NULL DEFAULT 'none' | CHECK in (`none`, `evidence`, `recommend`, `complete`) |
| position | integer NOT NULL | |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at | timestamptz NOT NULL | |
| PK | (`course_id`, `competency_id`) | index (`competency_id`) for "courses using" |

`course_competency_settings`: course_id bigint PK FK `courses(id)` ON DELETE CASCADE; push_ratings_to_profile boolean NOT NULL; updated_by bigint NULL FK `users(id)` ON DELETE SET NULL; updated_at timestamptz NOT NULL. Row created lazily with the site default.

### 7.6 `content_item_competencies`

| Column | Type | Rules |
| --- | --- | --- |
| content_item_id | bigint NOT NULL FK `content_items(id)` ON DELETE CASCADE | |
| course_id | bigint NOT NULL | composite FK (`course_id`, `competency_id`) → `course_competencies(course_id, competency_id)` ON DELETE CASCADE; composite FK (`content_item_id`, `course_id`) → `content_items(id, course_id)` (013 adds that unique key) |
| competency_id | bigint NOT NULL | |
| outcome | text NOT NULL DEFAULT 'none' | CHECK as above |
| override_rating | boolean NOT NULL DEFAULT false | |
| position | integer NOT NULL | |
| PK | (`content_item_id`, `competency_id`) | index (`course_id`, `competency_id`) |

The composite FK makes "competency must be linked to the course first" a database rule. Content items are soft-deleted to the course bin (011), so the cascade only runs on purge; evidence is unaffected (no FK).

### 7.7 `user_competencies`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | |
| competency_id | bigint NOT NULL FK `competencies(id)` ON DELETE RESTRICT | |
| level_id | bigint NULL FK `grade_scale_levels(id)` ON DELETE RESTRICT | null = not rated |
| is_proficient | boolean NULL | CHECK `(level_id IS NULL) = (is_proficient IS NULL)` |
| rated_at | timestamptz NULL | |
| rated_by | bigint NULL FK `users(id)` ON DELETE SET NULL | null = automatic |
| review_status | text NOT NULL DEFAULT 'idle' | CHECK in (`idle`, `waiting_for_review`, `in_review`) |
| reviewer_id | bigint NULL FK `users(id)` ON DELETE SET NULL | CHECK `(review_status = 'in_review') = (reviewer_id IS NOT NULL)` |
| review_requested_at | timestamptz NULL | |
| version | integer NOT NULL DEFAULT 1 | optimistic lock for two reviewers |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE (`user_id`, `competency_id`). Partial index (`review_status`, `review_requested_at`) WHERE `review_status <> 'idle'`. Index (`competency_id`, `is_proficient`) for rules and reports. Rows are created lazily on first evidence.

### 7.8 `user_competency_course_ratings`

| Column | Type | Rules |
| --- | --- | --- |
| course_id | bigint NOT NULL FK `courses(id)` ON DELETE RESTRICT | courses are archived, not deleted |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | |
| competency_id | bigint NOT NULL FK `competencies(id)` ON DELETE RESTRICT | |
| level_id | bigint NOT NULL FK `grade_scale_levels(id)` ON DELETE RESTRICT | clearing deletes the row (and logs evidence) |
| is_proficient | boolean NOT NULL | |
| rated_at | timestamptz NOT NULL | |
| rated_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| PK | (`course_id`, `user_id`, `competency_id`) | index (`competency_id`, `course_id`, `is_proficient`) for attainment |

No FK to `course_competencies`: a rating stays when the link is removed (shown as "no longer linked").

### 7.9 `competency_evidence`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | |
| competency_id | bigint NOT NULL FK `competencies(id)` ON DELETE RESTRICT | |
| kind | text NOT NULL | CHECK in the FR-038 list |
| action | text NOT NULL | CHECK in (`log`, `complete`, `override`) |
| level_id | bigint NULL FK `grade_scale_levels(id)` ON DELETE RESTRICT | CHECK `action <> 'log' OR level_id IS NULL` |
| recommend | boolean NOT NULL DEFAULT false | |
| course_id | bigint NULL | no FK |
| content_item_id | bigint NULL | no FK |
| plan_id | bigint NULL | no FK |
| prior_learning_id | bigint NULL | no FK |
| source_label | text NULL | snapshot: course code, item title or plan name |
| url | text NULL | CHECK `url ~* '^https?://'` |
| note | text NULL | CHECK `char_length(note) <= 2000` |
| actor_id | bigint NULL FK `users(id)` ON DELETE SET NULL | null = automatic |
| request_id | uuid NULL | groups rows of one bulk action |
| created_at | timestamptz NOT NULL DEFAULT now() | |

Index (`user_id`, `competency_id`, `created_at` DESC); index (`course_id`, `created_at`) WHERE `course_id IS NOT NULL`. `REVOKE UPDATE, DELETE, TRUNCATE` from the application role; `BEFORE UPDATE OR DELETE` trigger raises. Not partitioned: about 1 row per student per competency event, for example 20,000 students x 30 events per year = 600,000 rows per year.

### 7.10 Templates and plans

`learning_plan_templates`: id bigint identity PK; name jsonb NOT NULL; description jsonb NULL; owner_org_unit_id bigint NULL FK `org_units(id)` ON DELETE RESTRICT; due_at timestamptz NULL; status text NOT NULL DEFAULT 'draft' CHECK in (`draft`, `active`, `archived`); created_by bigint NULL FK `users(id)` ON DELETE SET NULL; created_at, updated_at timestamptz NOT NULL.

`learning_plan_template_competencies`: template_id bigint FK `learning_plan_templates(id)` ON DELETE CASCADE; competency_id bigint FK `competencies(id)` ON DELETE RESTRICT; position integer NOT NULL; PK (`template_id`, `competency_id`).

`learning_plan_template_audiences`: id bigint identity PK; template_id bigint NOT NULL FK ON DELETE CASCADE; org_unit_id bigint NULL FK `org_units(id)` ON DELETE CASCADE; include_subunits boolean NOT NULL DEFAULT true; course_id bigint NULL FK `courses(id)` ON DELETE CASCADE; CHECK `num_nonnulls(org_unit_id, course_id) = 1`; UNIQUE (`template_id`, `org_unit_id`, `course_id`) NULLS NOT DISTINCT.

`learning_plans`:

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | the student |
| template_id | bigint NULL FK `learning_plan_templates(id)` ON DELETE RESTRICT | |
| origin_template_id | bigint NULL FK `learning_plan_templates(id)` ON DELETE SET NULL | set on unlink |
| name | text NOT NULL | CHECK `char_length(name) BETWEEN 1 AND 200` |
| description | text NULL | |
| status | text NOT NULL | CHECK in (`draft`, `waiting_for_review`, `in_review`, `active`, `completed`); CHECK `template_id IS NULL OR status IN ('active','completed')` |
| due_at | timestamptz NULL | |
| advisor_id | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| reviewer_id | bigint NULL FK `users(id)` ON DELETE SET NULL | CHECK `(status = 'in_review') = (reviewer_id IS NOT NULL)` |
| completed_at | timestamptz NULL | CHECK `(status = 'completed') = (completed_at IS NOT NULL)` |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Partial UNIQUE (`user_id`, `template_id`) WHERE `template_id IS NOT NULL`; partial UNIQUE (`user_id`, `origin_template_id`) WHERE `origin_template_id IS NOT NULL`; partial index (`due_at`) WHERE `status = 'active' AND due_at IS NOT NULL`; index (`advisor_id`, `status`).

`learning_plan_competencies` (individual plans): plan_id FK `learning_plans(id)` ON DELETE CASCADE; competency_id FK `competencies(id)` ON DELETE RESTRICT; position integer NOT NULL; PK (`plan_id`, `competency_id`).

`learning_plan_snapshots`: plan_id FK ON DELETE CASCADE; competency_id FK ON DELETE RESTRICT; level_id bigint NULL FK `grade_scale_levels(id)` ON DELETE RESTRICT; is_proficient boolean NULL; position integer NOT NULL; PK (`plan_id`, `competency_id`).

### 7.11 Prior learning and comments (P3)

`prior_learning_evidence`: id bigint identity PK; user_id FK `users(id)` ON DELETE RESTRICT; name text NOT NULL (at most 200); description text NULL; url text NULL CHECK `url ~* '^https?://'`; created_at, updated_at. Files are `files` rows (011) owned by this record (morph alias `prior_learning`).

`prior_learning_competencies`: prior_learning_id FK ON DELETE CASCADE; competency_id FK ON DELETE RESTRICT; PK pair.

`competency_comments`: id bigint identity PK; plan_id bigint NULL FK `learning_plans(id)` ON DELETE CASCADE; user_competency_id bigint NULL FK `user_competencies(id)` ON DELETE CASCADE; CHECK `num_nonnulls(plan_id, user_competency_id) = 1`; author_id FK `users(id)` ON DELETE SET NULL; body text NOT NULL (at most 2,000); created_at; deleted_at NULL (author may delete within 30 minutes).

### 7.12 Diagram

```mermaid
erDiagram
    grade_scales ||--o{ grade_scale_levels : has
    org_units ||--o{ competency_frameworks : owns
    grade_scales ||--o{ competency_frameworks : rates
    competency_frameworks ||--o{ competencies : contains
    competencies ||--o{ competencies : parent_of
    competencies ||--o{ competency_rule_items : "points rule"
    courses ||--o{ course_competencies : links
    competencies ||--o{ course_competencies : linked
    courses ||--o| course_competency_settings : has
    course_competencies ||--o{ content_item_competencies : "per activity"
    content_items ||--o{ content_item_competencies : assesses
    users ||--o{ user_competencies : holds
    competencies ||--o{ user_competencies : rated
    users ||--o{ user_competency_course_ratings : "rated in course"
    users ||--o{ competency_evidence : evidence
    competencies ||--o{ competency_evidence : about
    learning_plan_templates ||--o{ learning_plan_template_competencies : includes
    learning_plan_templates ||--o{ learning_plan_template_audiences : "given to"
    learning_plan_templates ||--o{ learning_plans : instantiates
    users ||--o{ learning_plans : owns
    learning_plans ||--o{ learning_plan_competencies : "individual list"
    learning_plans ||--o{ learning_plan_snapshots : "frozen on completion"
    users ||--o{ prior_learning_evidence : uploads
    prior_learning_evidence ||--o{ prior_learning_competencies : links
```

### 7.13 Code shape

| Piece | Names |
| --- | --- |
| Actions | `CreateFramework`, `UpdateFramework`, `ActivateFramework`, `ArchiveFramework`, `DuplicateFramework`, `DeleteFramework`, `ImportFrameworkCsv`, `CreateCompetency`, `MoveCompetency`, `DeleteCompetency`, `SaveCompetencyRule`, `LinkCompetencyToCourse`, `UnlinkCompetencyFromCourse`, `LinkCompetencyToItem`, `RecordCompetencyEvidence` (the single writer of ratings and evidence), `RateCompetencyInCourse`, `RateCompetency`, `ApplyLinkOutcome`, `ApplyCompetencyRules`, `RequestCompetencyReview`, `StartCompetencyReview`, `StopCompetencyReview`, `CreatePlanTemplate`, `SyncTemplatePlans`, `CreatePlan`, `RequestPlanReview`, `ApprovePlan`, `CompletePlan`, `ReopenPlan`, `UnlinkPlanFromTemplate`, `AssignAdvisor` |
| Jobs | `ApplyCompletionOutcomes` (queue `competencies`), `SyncTemplatePlansJob` (hourly), `CompleteDuePlansJob` (hourly), `ApplyLinkToPastCompletions` |
| Query builders | `CompetencyQueryBuilder` (`inFramework()`, `subtreeOf()`, `visibleToCourse()`), `UserCompetencyQueryBuilder` (`toReviewBy()`), `LearningPlanQueryBuilder` (`dueAndActive()`, `advisedBy()`), `AttainmentQuery` |
| DTOs | `FrameworkData`, `CompetencyData`, `RuleData`, `RatingData`, `EvidenceData`, `PlanData`, `TemplateAudienceData`, `FrameworkCsvRowData` |

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notified | Channel | Audit (060) |
| --- | --- | --- | --- |
| `FrameworkCreated`, `FrameworkUpdated`, `FrameworkActivated`, `FrameworkArchived`, `FrameworkDeleted`, `FrameworkImported` | nobody | none | yes, standard |
| `CompetencyCreated`, `CompetencyMoved`, `CompetencyDeleted`, `CompetencyRuleSaved` | nobody | none | yes, standard |
| `CourseCompetencyLinked`, `Unlinked`, `ItemCompetencyLinked`, `Unlinked` | nobody | none | yes, standard |
| `UserCompetencyRated` (user, competency, course or null, old and new level, proficient changed) | student (`competency.rated`, only for manual ratings) | in-app, email Off, push Off | `competency.rated`, long retention (with note) |
| `CompetencyEvidenceRecorded` | nobody | none | no (the evidence table is the record) |
| `CompetencyReviewRequested` | advisors or org managers (`competency.review_requested`) | in-app, email On | standard |
| `CompetencyReviewStarted`, `Stopped`, `Cancelled` | student on stop (`competency.review_stopped`, low) | in-app | standard |
| `PlanCreated` (from template, batched) | student (`learning_plan.assigned`, low, digestible) | in-app, email Off | standard |
| `PlanReviewRequested` | advisor (`learning_plan.review_requested`) | in-app, email On | standard |
| `PlanApproved`, `PlanUnapproved` | student (`learning_plan.approved`, `learning_plan.sent_back`) | in-app, email On | standard |
| `PlanCompleted`, `PlanReopened` | student (`learning_plan.completed`) | in-app, email Off | standard |
| Plan due in 14 days (daily job) | student and advisor (`learning_plan.due_soon`, low, digestible) | in-app, email digest | no |
| `CompetencyCommentAdded` | the other party (`competency.comment_added`) | in-app, email On | no |
| `AdvisorAssigned` | advisor and student (`learning_plan.advisor_assigned`) | in-app | standard |

New 050 category `competencies`; new types as listed (all `normal` priority except where marked low; WhatsApp disallowed for all). 111 listens to `UserCompetencyRated` when `proficient changed` to review badge criteria of type `competency`.

Moodle: 42 `competency_*` events in `public/lib/classes/event/` (for example `competency_evidence_created`, `competency_user_competency_rated_in_course`, `competency_plan_completed`, `competency_user_competency_review_requested`); message providers only for comments; the badge observer listens to `competency_evidence_created` (`public/lib/db/events.php`).

## 9. Interface notes

- Administration > Competencies: frameworks list (code, name, owner unit, status chip, competency count, courses using); framework page with a tree editor (drag to reorder and move on desktop; "Move to..." sheet on phones), level label shown before each node ("Outcome PLO1.1"), side panel with details, rule editor and "Used by" (courses, templates, plans counts).
- Course > Competencies (tab in course settings area): linked list with outcome dropdowns and a "Rate" grid. The grid is phone-first: on phones one student per card with a level chip selector per competency; on desktop a sticky first column. Level chips show the label and position number ("3 Proficient"); proficient levels carry a check icon, never colour alone, never green or yellow.
- Activity settings: a "Competencies" section listing course competencies with checkboxes and outcome selects.
- Student: My learning > Competencies and Plans; competency page with rating, courses, evidence timeline, "Request review" button and status chip.
- Advisor: "To review" list on the dashboard (052 tile, P2) and on /competencies/review.
- Attainment report: table plus heatmap of percent proficient using the indigo ink scale; numbers always shown in cells (accessibility); export button.
- Classic style: pages inside the sidebar layout, tabs under the course header. Modern style: cards, command palette entries "Rate competencies", "Add competency to course", "Open my learning plan".
- RTL and locales: names render from the viewer's locale with fallback order viewer locale, site default, `en`, any; codes in `dir="ltr"` `<bdi>`; tree indentation with logical properties (`padding-inline-start`); Western digits for points, percentages and dates (`12/04/2027 10:05`).

## 10. Performance and Octane notes

- Completion listener: one indexed lookup `content_item_competencies` by `content_item_id` (cached per course in Redis `comp:links:course:{id}:v{n}`, bumped on link changes); jobs on a `competencies` queue, never on `exam`. A quiz closing with 3,000 passes creates at most 3,000 small jobs, chunked by 200 users per job.
- `RecordCompetencyEvidence` uses one transaction with `SELECT ... FOR UPDATE` on the `user_competencies` row (created with `INSERT ... ON CONFLICT DO NOTHING` first) so concurrent outcomes for the same student and competency serialise.
- Rule evaluation: one query per parent (`SELECT count(*) FILTER (WHERE is_proficient) ... WHERE user_id = ? AND competency_id = ANY(children)`); cascade depth bounded by `max_depth`.
- Rating grid: 2 queries (members with groups; course ratings for the course) plus 1 for links; at most 5 queries for 300 students x 30 competencies; saving one cell is one Action call (no full-grid post).
- Attainment report: one SQL aggregate over `user_competency_course_ratings` joined to courses in term and to the framework subtree via `path <@`; cached 10 minutes per (framework, unit, term); export streamed with a queued job above 5,000 rows.
- Template sync: one set-based `INSERT ... SELECT ... WHERE NOT EXISTS` per template audience, then events batched (one `PlanCreated` batch event per template run) to avoid 3,000 single notifications at once; notifications fan out on the `notifications` queue.
- Tree reads: one query per framework ordered by `path`; tree built in PHP; cached per framework version.
- Octane: Actions and evaluators are stateless; the current user and clock are passed in; no static caches of framework trees.

## 11. Edge cases

- Student unenrolled after being rated in a course: course rating and evidence stay; the student disappears from the grid (active members only) but appears in the attainment export for that term with status "left".
- Activity deleted to the course bin: links stay until purge; evidence that names it keeps the title snapshot.
- Completion overridden by a teacher to complete (013): treated like any completion (`ItemCompletionChanged`), so outcomes apply.
- Completion toggled off and on again: a second `complete` adds another log row; `complete` outcome does nothing more if a rating exists.
- Two teachers rate the same student and competency at the same moment in the same course: last write wins on the course rating (both evidence rows kept); the grid shows a "changed by Dr. X just now" toast via the version check.
- Push on in two courses with different ratings: the overall rating is the most recent manual course rating; the student page lists every course rating so reviewers see disagreement.
- Framework archived while templates use it: templates keep working; the template editor shows a warning; new links blocked.
- Rule references a child that is later moved to another parent: the rule item is removed by `MoveCompetency` and the parent's required points are revalidated; if they exceed the remaining total the rule is set to `none` and the org manager is shown a notice.
- Points rule where all items have 0 points and required points 1: rejected at save (FR-020).
- Student with no home unit (staff created by hand): org-unit audiences never match; course audiences still work.
- Advisor account archived: plans keep `advisor_id`; review requests go to org managers until a new advisor is set; a notice appears in the org manager's list "12 plans have an inactive advisor".
- Plan due date passes while the plan is `in_review` (individual plans): not completed (only `active` plans complete); a daily notice reminds the advisor.
- Template due date in the past and a new student joins the audience: no plan (FR-044); the org manager sees "Template expired, 3 students without a plan".
- CSV import with duplicate codes within the file: rejected in preview with both row numbers.
- CSV containing HTML in descriptions: cleaned with the 011 HTML sanitiser; `javascript:` links removed.
- Competencies turned off with jobs queued: jobs exit without writing.
- Course copied into a new term: links copied, ratings not; the new course starts with an empty grid.

## 12. Out of scope for this spec

| Item | Note |
| --- | --- |
| Related competencies and cross-framework mapping | Never unless an accreditor asks (research verdict "never"; Moodle `competency_relatedcomp`) |
| Moodle's `tool_lpmigrate` (migrate frameworks between courses) | Not planned; course copy covers the common case |
| Learning plans dashboard block | Replaced by a 052 tile (P2) |
| Cohort audiences | No cohorts in Kani |
| Competency-based grading that writes gradebook marks | Never automatic; a later "rubric to competency" mapping may suggest ratings that a teacher approves |
| AI suggestions of competency mappings from syllabi | Later, in the paid AI service, as drafts a teacher approves |
| Programme-level curriculum mapping of "Introduced / Reinforced / Mastered" levels per link | Later (P3 extension of `course_competencies` with a `coverage_level` column) |

## 13. Moodle import mapping

| Moodle | Kani | Rule |
| --- | --- | --- |
| `scale` used by frameworks | `grade_scales` + `grade_scale_levels` | items split on commas, one level each, in order; duplicates by item text reuse one scale |
| `competency_framework` | `competency_frameworks` | `idnumber` to `code` (invalid characters replaced by `_`, reported); `shortname` to `name[site default locale]`; `contextid` system to null owner, category to the mapped org unit; `visible` 1 to `active`, 0 to `draft`; `taxonomies` comma list to `level_labels` |
| `scaleconfiguration` JSON | `default_level_id`, `proficient_from_level_id` | default item maps directly; threshold = lowest flagged proficient item; if flagged items are not contiguous to the top, the import reports "proficiency set changed" for the framework |
| `competency` | `competencies` | `path` rebuilt from `parentid`; `sortorder` to `position` |
| `ruletype` `core_competency\competency_rule_all` / `_points` | `rule_type` `all_children` / `points` | `ruleconfig` JSON to `competency_rule_items`; `ruleoutcome` 0, 1, 2, 3 to `none`, `evidence`, `complete`, `recommend` (competency table numbering) |
| `competency_coursecomp`, `competency_modulecomp` | `course_competencies`, `content_item_competencies` | `ruleoutcome` 0, 1, 2, 3 to `none`, `evidence`, `recommend`, `complete` (course and module numbering); `overridegrade` to `override_rating` |
| `competency_coursecompsetting` | `course_competency_settings` | |
| `competency_usercomp` | `user_competencies` | `grade` (scale item index, 1-based) to `level_id`; `proficiency` recomputed with the Kani threshold and differences reported; `status` 0, 1, 2 to review status |
| `competency_usercompcourse` | `user_competency_course_ratings` | rows with null grade skipped |
| `competency_evidence` | `competency_evidence` with `kind = 'imported'` | `descidentifier` mapped to kind where known (`evidence_coursemodulecompleted` to `activity_completed`, `evidence_manualoverrideincourse` to `rated_in_course`, ...); `desca` to `source_label`; `action` 0, 2, 3 to `log`, `complete`, `override` |
| `competency_template`, `competency_templatecomp` | templates | `visible` to `active` or `draft`; `duedate` 0 to null |
| `competency_templatecohort` | not imported | reported with cohort names, so org managers can add unit audiences |
| `competency_plan`, `competency_plancomp`, `competency_usercompplan` | plans, plan competencies, snapshots | `status` 0 to 4 mapped by name; `reviewerid` dropped |
| `competency_userevidence`, `competency_userevidencecomp` | prior learning | files from the `userevidence` file area |
| `tool_lpimportcsv` CSV (14 columns: parent id number, id number, short name, description, description format, scale values, scale configuration, rule type, rule outcome, rule config, related id numbers, export id, is framework, taxonomy) | Kani framework import | rule type matched against the two known class names only (never loaded as a class); related id numbers ignored and reported |

Source: `.mbz` course backups carry course and module competency links by competency `idnumber` (`competencies.xml`); a site database migration carries frameworks, plans and ratings.

## 14. Open questions

1. Who owns frameworks in practice: the college (org_manager), a central quality office (needs a site-level quality role, not in 002), or the registrar? Guess: college, with a read-only quality office as org_viewer at the university root.
2. Do accreditors in the region (national programme accreditation, or international ones such as ABET for engineering) need "percent proficient" or "average level" per PLO? This spec does percent proficient; average level is easy to add.
3. Plan template audiences: is `home_org_unit_id` enough, or do we need the student's stage (year of study) from the SIS? If stage is needed, 005 must sync it (guess: yes, "Year 2" templates are common).
4. Should students see their course ratings while the course is running, or only after grades are released? This spec shows them immediately.
5. Is an "advisor" a known role at the pilot university (academic advisor or supervisor), and should advisors be synced from the SIS?
6. Should assistants be able to rate competencies (this spec ties it to `assistants_can_grade`)?

## Changes needed in v1 specs

- 002: add the abilities in section 6 to the `Ability` enum and default map; add the advisor relationship to the permission evaluation ("advisor of a plan of this student" as a scope, like a course scope but per student).
- 013: confirm `content_items` has UNIQUE (`id`, `course_id`) (013 already adds it) and that `ItemCompletionChanged` carries old and new state.
- 041: fire `CourseResultFinalised` per student with the pass flag (also requested by 111).
- 050: add category `competencies` to the `notification_types.category` CHECK and the types in section 8.
- 011: register `prior_learning` in the files morph map; the content item purge must not touch `competency_evidence`.
- 012: register a copy hook for `course_competencies`, `content_item_competencies` and `course_competency_settings`.
- 052: optional "To review" tile for advisors (P2).
- 061: add the `competencies` settings group (FR-002).
- 062: add the "Competency attainment" report to the report list.
