# Rubrics and marking guides

Spec ID: 101 | Status: Draft | Version scope: later | Depends on: 002 (roles and permissions), 020 (assignment submission), 021 (assignment grading), 040 (gradebook), 050 (notifications), 060 (audit log), 061 (site administration: `features.ai_helper`), 108 (group submissions), 011 (rich text and files)

## Summary

A teacher can grade an assignment with a **rubric** (criteria as rows, levels with points as columns; the marker picks one level per criterion) or a **marking guide** (criteria with a maximum score each; the marker types a score and a comment per criterion, and can insert frequently used comments). Kani turns the filled form into the assignment mark with one documented formula, shows students the form (before submitting, if the teacher allows, and with the chosen levels after release), and lets teachers reuse forms from their own past courses or from a department template library. The paid AI helper can draft a filled rubric and feedback for an essay, but the draft is only a suggestion inside the grading panel: nothing is saved until the teacher edits or accepts it and presses Save.

Why later: kani-mapping.md "Later" item 2 says "Rubrics and marking guides. The paid AI essay helper needs them, so do them first after v1"; features 05 section 14 and features 03 call the rubric "the 2nd most requested grading feature". It should ship in the first release after the pilot, together with the AI essay helper, and before 116 (advanced marking workflow), which reuses the fillings per marker.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Chooses the grading method of an assignment, builds and edits rubrics and guides, copies from own forms or templates, saves personal templates, grades with the form, asks the AI helper for a draft, accepts or edits it, releases (021) |
| assistant | Grades with the form when `assistants_can_grade` is on (002); edits forms only when `assistants_can_edit_content` is on; uses the AI helper only when the university setting `ai_helper.assistants_can_use` is on |
| student | Sees the rubric or guide on the assignment page before submitting (if "Show to students before grading" is on); after release sees chosen levels, criterion scores and remarks per the form's visibility options |
| org_manager | Publishes and retires templates in the template library of their unit (and units below); read-only view of forms in courses of their unit |
| org_viewer, viewer (course) | Read-only view of forms; viewers see fillings only as 021 allows them to see grades |
| site_admin | Everything; publishes site-wide templates; turns the AI helper on, sets AI quotas |
| registrar, guest | No access |

## User stories

### US-1 Build a rubric for an assignment (P1)
As a teacher, I want to build a rubric with criteria and levels, so that I grade 120 essays consistently and students know what is expected.

Acceptance scenarios:
1. Given assignment "Essay 1" (max 20, no grades yet), When I set Grading method = Rubric and add criteria "Argument" (levels 0 "Missing", 2 "Weak", 4 "Clear", 6 "Convincing"), "Evidence" (0, 2, 4), "Language" (0, 1, 2, 3) and press "Save as ready", Then the rubric is stored with 3 criteria, status `ready`, maximum score 13 and minimum score 0, and the grading panel for "Essay 1" shows the rubric.
2. Given a criterion with only one level, When I press "Save as ready", Then saving is refused with "Each criterion needs at least two levels" on that criterion; "Save as draft" still works.
3. Given a level with empty definition text, When I press "Save as ready", Then it is refused with "Level description cannot be empty".
4. Given levels typed as "٢٫٥" and "2,5", Then both are stored as 2.50 and shown as 2.50 (Western digits).
5. Given all criteria where every level has 0 points, When I press "Save as ready", Then it is refused with "The maximum rubric score must be more than 0".
6. Given the rubric is `draft`, When a marker opens the grading panel, Then the simple grade box is shown with the notice "The rubric is not ready yet; simple grading is used until it is marked ready", and students see no rubric.

### US-2 Grade with a rubric (P1)
As a teacher, I want to click one level per criterion and see the mark computed, so that grading is fast and explainable.

Acceptance scenarios:
1. Given the rubric of US-1 (max score 13, assignment max 20, mapping "proportional"), When I pick Argument 4, Evidence 4, Language 2 and press Save, Then the raw score is 10, the mark is round(10 / 13 × 20, 2) = 15.38, and `assignment_grades.points` = 15.38.
2. Given I picked levels for 2 of 3 criteria, When I press Save, Then it is refused with "Choose a level for every criterion (missing: Language)" and nothing is saved.
3. Given I picked no level and wrote no remark, When I press Save with feedback text only, Then the grade stays "Not graded" (points null) and the feedback is saved (021 FR-009).
4. Given remarks are enabled, When I type the remark "Good use of sources" under Evidence, Then it is saved with the filling and shown to the student after release (if "Show remarks to students" is on).
5. Given the student submitted 26 hours late with the 30% step (020), When the rubric mark is 15.38, Then the panel shows "15.38 − 6.00 late penalty (30% of 20) = 9.38" before saving, and `final_points` = 9.38.
6. Given quick grading is on in the queue (021 FR-017), Then the grade cells of "Essay 1" are read-only with the tooltip "Graded with a rubric: open the grader"; per-row feedback still saves.

### US-3 Build and grade with a marking guide (P1)
As a teacher, I want criteria with a maximum score and free comments, so that I can grade long answers with partial marks.

Acceptance scenarios:
1. Given a guide "Lab report" with criteria "Method" (max 5), "Results" (max 10), "Discussion" (max 5) and assignment max 20, When I enter 4.5, 8 and 3 and press Save, Then the raw score is 15.5 and the mark is round(15.5 / 20 × 20, 2) = 15.50.
2. Given I enter 11 for "Results" (max 10), Then that field shows "Score for Results must be between 0 and 10" and nothing is saved.
3. Given the guide has frequent comments "Units missing" and "Graph axes not labelled", When I press "Insert comment" under "Results" and pick "Units missing", Then the text is appended to the Results remark at the cursor.
4. Given the guide has maximum total 40 and the assignment maximum is 20, Then the editor shows "This guide totals 40 points; marks are scaled to the assignment maximum of 20" and the mark for 30 points is 15.00.
5. Given I leave "Discussion" empty, When I press Save, Then it is refused with "Enter a score for every criterion (missing: Discussion)".

### US-4 Student sees the rubric before and after grading (P1)
As a student, I want to see how I will be graded and then which levels I got, so that I understand my mark.

Acceptance scenarios:
1. Given "Show to students before grading" is on and the rubric is ready, When I open "Essay 1" before submitting, Then I see the rubric with all criteria, level descriptions and (if "Show points to students" is on) level points.
2. Given "Show to students before grading" is off, Then I see no rubric before my grade is released.
3. Given my grade is released, Then I see the rubric with my chosen level highlighted in each criterion (not by colour alone: a check icon and "Selected" text), my remarks, the mark 15.38 / 20 and the late penalty line per 021.
4. Given "Show points to students" is off, Then the level points and criterion scores are hidden but the final mark is still shown (021).
5. Given the grade is not released (021 manual mode), Then no filling, remark or score is visible to me, even though the rubric itself may be visible.
6. Given the teacher changed the rubric after my grade and marked fillings for regrade, Then I see my mark but not the rubric breakdown, with "The marking breakdown is being updated" until the teacher regrades me.

### US-5 Edit a rubric that is already in use (P1)
As a teacher, I want to fix a rubric after I started grading without silently changing students' marks, so that grades stay trustworthy.

Acceptance scenarios:
1. Given 40 students graded with the rubric, When I fix a typo in a level description and save, Then I am asked "Mark existing grades for review?" with options "No (text change only)" and "Yes"; choosing No changes no filling status and no mark.
2. Given 40 graded, When I change level "Convincing" from 6 to 8 points, Then the confirmation says "This change affects how marks are calculated. 40 graded students will be marked for regrade. Their current marks stay unchanged until you regrade them." and there is no "No" option.
3. After confirming 2, Then the 40 fillings get status `needs_regrade`, `assignment_grades.points` is unchanged, the queue filter "Needs rubric regrade" shows 40, and each grader page shows "The rubric changed after this student was graded; review and save to update the mark".
4. Given a level used by 12 fillings, When I delete it, Then the level is retired (hidden from new grading) and the 12 fillings keep their snapshot (level text and points at grading time) until regraded.
5. Given a filling in `needs_regrade`, When I open it, re-pick the levels and press Save, Then the new mark is computed with the current rubric, a `grade_events` `mark_set` row is written with old and new points, and the filling becomes `active`.
6. Given I press "Recalculate all from current rubric" and confirm by typing the assignment title, Then every `needs_regrade` filling whose chosen levels still exist is recomputed in one queued job with a shared `request_id`; fillings whose chosen level was retired stay `needs_regrade` and are listed.

### US-6 Reuse a rubric from my past course or a template (P1)
As a teacher, I want to start from a rubric I used last term or from the department's template, so that I don't rebuild it.

Acceptance scenarios:
1. Given I built "Essay rubric" in MATH101 2026 (ready), When I choose "Copy from…" in "Essay 1" of MATH101 2027, Then the picker lists "My forms" (my ready forms from any course, with course name) and "Templates" (site and my units), each with a preview, and copying creates an independent copy with `copied_from_id` set.
2. Given "Essay 1" already has a rubric with fillings, Then "Copy from…" is not offered; I must first choose "Replace form", which asks to confirm that existing fillings will be archived (marks unchanged).
3. Given I search "argument", Then forms whose name, description, criterion text or level text contain "argument" (case and diacritics insensitive; Arabic letter variants normalised) are listed.
4. Given course copy (012) copies "Essay 1" into a new course, Then its rubric is copied too (structure only, no fillings).

### US-7 Department template library (P2)
As a head of department (org_manager), I want to publish approved rubrics for my department, so that lecturers grade theses the same way.

Acceptance scenarios:
1. Given I am org_manager of "Department of English", When I open a ready rubric in a course of my unit and press "Publish as template" with scope "Department of English", Then a template copy is created, visible in the picker to teachers of courses under that unit.
2. Given I am a teacher, When I press "Save as my template", Then a personal template is created that only I see (my own forms are also listed directly, US-6).
3. Given a template is retired by its publisher or a site_admin, Then it disappears from the picker; copies already made are unaffected.
4. Given a teacher in "College of Science", Then templates scoped to "Department of English" are not listed.

### US-8 AI helper drafts rubric-based feedback (P1 when the AI helper is sold)
As a teacher, I want the AI helper to suggest levels and feedback for an essay against my rubric, so that I grade faster while keeping the decision.

Acceptance scenarios:
1. Given `features.ai_helper` is on, the university has quota, and "Essay 1" uses a ready rubric, When I press "Draft with AI" on S4's online-text essay, Then a request is queued, the panel shows "Drafting… (usually under 30 seconds)", and the rubric controls stay editable.
2. When the draft is ready, Then each criterion shows a suggested level with a brick "AI suggestion" marker and a one-sentence justification, plus a suggested overall feedback paragraph; nothing is selected or saved yet, and the mark field shows "Suggested: 13.85" as text, not as the grade.
3. When I press "Use suggestions", Then the suggested levels are selected in the form and the feedback text is inserted into the editor; the grade is still unsaved ("Unsaved changes").
4. When I change Language from 3 to 2 and press Save, Then the filling is saved with my choices, `ai_draft_id` set and `ai_assisted = true`; the draft record becomes `accepted_with_changes`; the `grade_events` row has `new_value.ai_assisted = true`; the actor is me.
5. Given I press "Dismiss", Then the draft becomes `rejected` and nothing changes in the grade.
6. Given I select 40 submissions in the queue and choose "Draft with AI", Then 40 drafts are queued on the `ai` queue (never `exam`), the batch shows progress "12 of 40 ready", and no grade or feedback is written for any student.
7. Given S5 uploaded a scanned image PDF with no text layer, Then that draft fails with "No readable text in this submission" and no quota is used.
8. Given the AI helper is off or the quota is used up, Then the "Draft with AI" button is hidden (off) or disabled with "AI quota for this month is used up" (quota), and grading works normally.
9. Given a draft is older than 30 days and not used, Then its suggestion text is purged by the nightly job and the record shows `expired`.

### US-9 Switch grading method safely (P2)
As a teacher, I want to change from rubric to simple grading or to a guide without losing information, so that I can fix a wrong setup.

Acceptance scenarios:
1. Given "Essay 1" has a rubric with 0 fillings, When I set Grading method = Simple, Then the rubric is kept (detached, restorable) and the simple grade box is used.
2. Given the rubric has 40 active fillings, When I switch to Simple, Then I must confirm "40 grades were made with the rubric. Their marks stay; the rubric breakdown will no longer show to students." and the fillings become `archived`.
3. Given I switch back to Rubric, Then the archived rubric is offered for restore; restoring makes it the active form again, and archived fillings are shown as history, not as active fillings.

## Functional requirements

### Grading method and forms

- **FR-001** Each assignment MUST have `grading_method` in (`simple`, `rubric`, `guide`), default `simple`, and at most one active form (`grading_form_id`) whose `kind` matches the method.
  Moodle: `grading_areas.activemethod` per (context, component, area), `grading_manager::set_active_method()` in `public/grade/grading/lib.php`; one definition per (area, method) (`uq_area_method` key in `public/lib/db/install.xml`). Kani differs: a typed column on `assignments`, no generic area table, because only assignments use forms in this version.
- **FR-002** A form MUST have status `draft` or `ready`. Markers MUST use simple grading while the form is `draft` and see the "not ready" notice; students MUST NOT see a draft form anywhere.
  Moodle: `gradingform_controller::is_form_available()` requires `DEFINITION_STATUS_READY`; string `gradingformunavailable`. Kani differs: Moodle's assignment page calls `render_preview()` when the form is merely *defined* (`is_form_defined()`, `mod/assign/locallib.php` around line 5935), so a draft rubric with `alwaysshowdefinition` is shown to students.
- **FR-003** Rubric "Save as ready" MUST validate: at least 1 criterion; every criterion has non-empty description and at least 2 levels; every level has non-empty definition and a valid number of points (0 to 1,000, 2 decimals, Eastern digits and `٫`/`,` accepted); the sum of each criterion's maximum points is greater than 0; when mapping is `stretch_min`, the sum of maxima MUST differ from the sum of minima. "Save as draft" MUST skip these checks except number format.
  Moodle: `gradingform_rubriceditor::prepare_data()` errors `err_nocriteria`, `err_nodescription`, `err_mintwolevels`, `err_nodefinition`, `err_scoreformat`, `err_totalscore`, `err_novariations` (`public/grade/grading/form/rubric/rubriceditor.php`, strings in `lang/en/gradingform_rubric.php`).
- **FR-004** Levels within one criterion MUST have distinct points.
  Kani differs: Moodle allows two levels with the same points in one criterion (only `err_novariations` checks the whole rubric when lock-zero is off).
- **FR-005** Guide "Save as ready" MUST validate: at least 1 criterion; each criterion has a name of 1 to 255 characters and a maximum score from 0 to 1,000 (2 decimals); the total of maxima is greater than 0. Student description and marker description are optional rich text. Frequent comments with empty text MUST be dropped.
  Moodle: `gradingform_guideeditor::prepare_data()` (`err_noshortname`, `err_shortnametoolong`, `err_nomaxscore`, `err_maxscorenotnumeric`, `err_maxscoreisnegative`); empty comments skipped in `update_or_check_guide()` (`continue 2`). Kani differs: Moodle accepts a guide whose maxima total 0, then `get_grade()` silently returns −1 (no grade).
- **FR-006** Limits: at most 30 criteria per form, 10 levels per rubric criterion, 100 frequent comments per guide; criterion and level texts up to 5,000 characters; form name 1 to 255 characters.
  Kani differs: Moodle has no limits.
- **FR-007** Criteria and levels MUST be reorderable (drag and keyboard: Alt+Up/Down on the focused row); levels MUST be shown in ascending or descending points order per the form option `levels_order` (default ascending).
  Moodle: rubric option `sortlevelsasc` (default 1); levels loaded `ORDER BY rc.sortorder, rl.score` and reversed when descending (`gradingform_rubric_controller::load_definition()`).
- **FR-008** Form texts (description, criterion and level text, guide descriptions and comments) MUST be stored per form in the language the teacher typed (not as locale maps) and sanitised with the 011 rich-text rules; images are allowed in descriptions only (via 011 attachments).
  Moodle: `description_form_field_options()` allows unlimited files in the description; criterion text format "not supported yet" (TODO MDL-31235).

### Rubric and guide options

- **FR-009** A rubric MUST have these options (defaults in brackets): `levels_order` (ascending), `score_mapping` (`proportional`), `show_before_grading` (on), `show_description_to_markers` (on), `show_description_to_students` (on), `show_points_to_markers` (on), `show_points_to_students` (on), `remarks_enabled` (on), `show_remarks_to_students` (on).
  Moodle: `gradingform_rubric_controller::get_default_options()` (`sortlevelsasc`, `lockzeropoints`, `alwaysshowdefinition`, `showdescriptionteacher`, `showdescriptionstudent`, `showscoreteacher`, `showscorestudent`, `enableremarks`, `showremarksstudent`, all 1). Kani differs: typed columns instead of JSON in `grading_definitions.options`; `get_options()` treats a stored JSON without `lockzeropoints` as 0, so old rubrics and new rubrics with the same JSON shape compute differently.
- **FR-010** A guide MUST have options `show_before_grading` (on) and `show_scores_to_students` (on).
  Moodle: `gradingform_guide_controller::get_default_options()` (`alwaysshowdefinition`, `showmarkspercriterionstudents`). Kani differs: Moodle's "show marker / student descriptions" toggles are user preferences changed through URL parameters inside `load_definition()`; Kani keeps them as panel view toggles in the browser only.

### Grading with a form

- **FR-011** When the assignment's method is `rubric` or `guide` and its form is `ready`, the grader page MUST show the form instead of the numeric grade box; the mark MUST be computed from the filling (Business rules) and stored as `assignment_grades.points`; the marker MUST NOT type a different mark in the panel.
  Moodle: `assign::apply_grade_to_user()` sets `$grade->grade = $gradinginstance->submit_and_get_grade(...)` and ignores `formdata->grade` when an instance exists. Kani note: a different final number is done by gradebook override (040), which keeps the reason.
- **FR-012** A rubric filling MUST have exactly one level per criterion before it can be saved as a grade; a guide filling MUST have a score for every criterion between 0 and that criterion's maximum. Partial fillings MUST be refused with a message naming the missing criteria.
  Moodle: `gradingform_rubric_instance::validate_grading_element()` (string `rubricnotcompleted`); `gradingform_guide_instance::validate_grading_element()` (`err_scoreinvalid`, `err_scoreisnegative`).
- **FR-013** An empty filling (no level, no score, no remark) MUST mean "not graded" (points NULL), and feedback text and files MUST still be savable.
  Moodle: `gradingform_instance::submit_and_get_grade()` returns −1 when `is_empty_form()`; `clear_attempt()` deletes fillings.
- **FR-014** The panel MUST autosave an unsaved filling as a browser-local draft every 10 seconds and on blur, restore it when the marker reopens the same student within 24 hours ("Restored your unsaved choices from 10:42"), and discard it on Save or Discard. No server row is created for an unsaved filling.
  Moodle: an `INSTANCE_STATUS_INCOMPLETE` row is inserted in `grading_instances` each time the form is opened (`gradingform_controller::create_instance()`), restored if newer (`gradingform_rubric_controller::get_or_create_instance()`, string `restoredfromdraft`), and never cleaned up. Kani differs: no orphan rows.
- **FR-015** Saving MUST, in one transaction: write the filling and its items with snapshots, archive the previous active filling of the same grade, compute points, call 021's save path (penalty, `final_points`, optimistic lock on `assignment_grades.version`), and write one `grade_events` row whose `new_value` includes `{"points", "raw_score", "max_score", "form_id", "form_version", "filling_id", "ai_assisted"}`.
  Moodle: `gradingform_instance::make_active()` archives the current instance (`INSTANCE_STATUS_ARCHIVE`) and activates the new one; `update_grade()` then pushes to the gradebook.
- **FR-016** Exactly one filling per (grade row, marker slot) MUST be `active` or `needs_regrade`; history MUST be kept as `archived` rows so the grade history can show which levels led to each mark.
  Moodle: `get_current_instance()` filters by status ACTIVE or NEEDUPDATE; the rater filter is disabled (`if (false)` in `gradingform_controller::get_current_instance()`), so the last saver's instance replaces the previous marker's. Kani differs: 116 adds a marker slot (`mark_id`), so per-marker fillings can co-exist.
- **FR-017** Quick grading (021 FR-017) MUST treat grade cells of form-graded assignments as read-only and still save feedback; the worksheet import (021 FR-043, P2) MUST refuse grade values for form-graded assignments and import feedback only.
  Moodle: `assign::view_grading_table()` hides quick grading when an advanced grading controller is active (`$showquickgrading = empty($controller) && ...`); `process_save_quick_grades()` returns `errorquickgradingvsadvancedgrading`.
- **FR-018** The grader page MUST show the computed mark live as levels or scores change ("Score 10 / 13 → 15.38 / 20"), including the late-penalty breakdown from 021 FR-010.
- **FR-019** Guide frequent comments MUST be insertable into any criterion remark or the overall feedback with a chooser that supports type-to-filter; inserted text is plain text.
  Moodle: `gradingform_guide` renderer comment chooser (`insertcomment`, `amd/src/comment_chooser.js`, `html_to_text()` of each comment).
- **FR-020** Group submissions (108): when a group is graded together, the same filling MUST be copied to every member's grade row with the same `group_grade_id`; "Set individual mark" (108) MUST open that member's own filling for editing; "Reset to group grade" MUST re-copy the group filling.
  Moodle: with `applytoall`, `assign::apply_grade_to_user()` runs per member and advanced grading instances are created per member grade id; allocated markers are skipped for team submissions.
- **FR-021** A grade made with a form MUST remain valid if the form is later replaced, deleted or switched off: its `points` never change automatically.
  Moodle: `manageactiondeleteconfirm` ("The calculated result grades stored in the gradebook will not be affected").

### Editing a form in use

- **FR-022** On saving a ready form that has active fillings, the system MUST compute a change level by comparing old and new structure:
  - 0 none; 1 text only (descriptions, names, options other than `score_mapping`); 2 a level added whose points are not above the criterion's current maximum; 3 points changed, criterion retired, `score_mapping` changed, or a level added above the current maximum; 4 a level retired; 5 a criterion added. For guides: any change to a criterion maximum or to the set of criteria is level 3 or more.
  The highest level wins.
  Moodle: `gradingform_rubric_controller::update_or_check_rubric()` returns 0 to 5 (`$haschanges[1..5]`). Kani differs: in Moodle's guide, `update_or_check_guide()` treats a changed `maxscore` as level 1 (text change), so changing a criterion's maximum can be saved with "Do not mark for regrade".
- **FR-023** Change level 1 or 2 MUST ask "Mark existing grades for review?" (No / Yes, default No). Level 3 to 5 MUST mark every active filling `needs_regrade` without a No option. Marking for regrade MUST NOT change `assignment_grades.points`.
  Moodle: `gradingform_rubric_renderer::display_regrade_confirmation()` (select for `$changelevel <= 2`, forced hidden `regrade=1` otherwise; strings `regrademessage1`, `regrademessage5`); `mark_for_regrade()` sets `INSTANCE_STATUS_NEEDUPDATE`.
- **FR-024** Criteria and levels referenced by any filling MUST be retired (`retired_at`), never deleted; retired items MUST NOT appear for new grading but MUST still render inside old fillings using the stored snapshot.
  Kani differs: Moodle deletes levels and criteria (`$DB->delete_records('gradingform_rubric_levels', ...)` in `update_or_check_rubric()`) while fillings still reference them; `get_grade()` then reads an undefined level score and the old breakdown is lost.
- **FR-025** A filling in `needs_regrade` MUST be hidden from the student (mark still shown per 021) and MUST be flagged in the queue ("Needs rubric regrade" filter and a badge on the grader page).
  Moodle: student view uses `get_active_instances()` (status ACTIVE only), so NEEDUPDATE fillings disappear (`needregrademessage`).
- **FR-026** "Recalculate all from current rubric" MUST be a queued job (`grades` queue) that, for each `needs_regrade` filling whose chosen levels are all current, recomputes points with the current form, writes the grade change through 021's save path, and writes `grade_events` with a shared `request_id`; the teacher MUST confirm by typing the assignment title. Fillings with retired levels stay `needs_regrade` and are reported.
  Kani differs: Moodle has no bulk regrade; each student must be reopened.

### Reuse and templates

- **FR-027** "Copy from…" MUST list (a) the actor's own `ready` forms of the same kind from any course where the actor is still or was a teacher, and (b) `ready` templates of the same kind visible to the actor (personal, any org unit on the path of the target course's unit, site). Copying MUST create a new form with new criteria and level ids, `copied_from_id` set, status `ready`, and no fillings.
  Moodle: `public/grade/grading/pick.php` lists shared templates (`core_grading` area at system context) and, with "include own forms", definitions where `usercreated = $USER->id` and status ready; `gradingform_rubric_controller::get_definition_copy()` renumbers to `NEWID` ids. Kani differs: templates can be scoped to org units, not only the whole site.
- **FR-028** Copy MUST only be offered when the target assignment has no form, or after "Replace form" archives the current form and its fillings (marks unchanged).
  Moodle: `pick.php` redirects away when `$targetcontroller->is_form_defined()`.
- **FR-029** Template search MUST match form name, description, criterion and level text (tokens of 2 or more characters, AND across tokens, OR across fields; exact phrase when quoted), case and diacritics insensitive with Arabic letter normalisation (ي/ی, ك/ک, ه/ە), using PostgreSQL full-text or trigram search.
  Moodle: `grading_manager::tokenize()` (drops 1-character tokens, quoted phrase), `sql_search_where()` per method (LIKE on `rc.description`, `rl.definition`), joined with OR in `pick.php`.
- **FR-030** Publishing a template MUST create a copy (never a link) with `template_scope` in (`personal`, `org_unit`, `site`); personal templates by any teacher; `org_unit` by org_manager of that unit or above, or site_admin; `site` by site_admin. Publishing MUST be refused for draft forms and when an identical template (same content hash) already exists in that scope.
  Moodle: `manage.php` `shareform` (cap `moodle/grade:sharegradingforms`, manager at system level) creates a copy in a new shared area and sets `timecopied`; re-sharing is offered only when the form changed since (`timemodified > timecopied`).
- **FR-031** Retiring a template MUST be allowed for its publisher and for anyone who could publish in that scope; retired templates are hidden from pickers and kept for history. Hard delete MUST NOT be offered.
  Moodle: `pick.php` `remove` deletes the template (`managesharedforms`, or `sharegradingforms` for the creator).
- **FR-032** Course copy (012) and course reset MUST copy the assignment's active form (structure and options, status kept) through 012's `ContentTypeHandler::copyInto` hook; fillings MUST NOT be copied.
  Moodle: `backup_activity_grading_structure_step` backs up areas and definitions always, instances only with user data.

### Student view

- **FR-033** Before the student's grade is released, the student MUST see the form (description, criteria, level text, and level points if `show_points_to_students`) only when the form is `ready` and `show_before_grading` is on.
  Moodle: `gradingform_rubric_controller::render_preview()` shows nothing to non-managers unless `alwaysshowdefinition`; uses `showdescriptionstudent` and `DISPLAY_PREVIEW_GRADED` (scores hidden by `showscorestudent`).
- **FR-034** After release (021 FR-026 visibility rule), the student MUST see their active filling: chosen level per criterion (with icon and text, not colour alone), criterion scores when `show_points_to_students` / `show_scores_to_students`, remarks when `remarks_enabled` and `show_remarks_to_students`, and the mark breakdown from 021.
  Moodle: `gradingform_rubric_renderer::display_rubric()` with `DISPLAY_VIEW`; `$displayremark = enableremarks && (mode != DISPLAY_VIEW || showremarksstudent)`; guide `showmarkspercriterionstudents`.
- **FR-035** Marker descriptions of guide criteria MUST never be sent to students (not in HTML, not in Inertia props, not in API responses).
  Moodle: `descriptionmarkers` shown only in marker modes of `gradingform_guide_renderer`.

### AI helper drafts (paid service)

- **FR-036** "Draft with AI" MUST be available only when `features.ai_helper` is on (061), an AI key is configured, the assignment uses a ready rubric or guide, the actor holds `ai_helper.use` in the course, and the university's monthly quota is not used up.
- **FR-037** A draft request MUST send to the AI service only: the form (criteria, levels, points, descriptions, guide maxima; never marker descriptions marked private), the assignment instructions text, `max_points`, the target locale, and the submission's text (online text, plus text extracted from PDF and DOCX files, at most 60,000 characters, truncated with a note). It MUST NOT send student name, email, student number, user ids, group names, course participants, or file metadata; the request id MUST be a random UUID.
- **FR-038** The AI response MUST be stored as a draft (`ai_feedback_drafts`) with, per criterion, a suggested level id (rubric) or score (guide), a justification of at most 500 characters, a confidence value, and an overall feedback text of at most 5,000 characters; the draft MUST be validated against the form version it was made for (unknown level ids or out-of-range scores make the draft `failed: invalid_response`).
- **FR-039** A draft MUST NOT write to `grading_form_fillings`, `assignment_grades`, `grade_events` or any student-visible field. Only the marker's own Save, after "Use suggestions" or manual edits, writes a grade; the saved filling MUST record `ai_draft_id` and `ai_assisted = true`, and the draft MUST become `accepted` (no changes) or `accepted_with_changes`.
  Kani differs: Moodle's AI subsystem (`public/ai/`, actions `generate_text`, `summarise_text`, `explain_text`) calls providers directly with no grading placement and no approval step; there is no AI rubric feedback in Moodle 5.3.2 core.
- **FR-040** If the form version changes after a draft was made, "Use suggestions" MUST apply only suggestions whose criterion and level still exist and show "2 suggestions no longer match the rubric and were skipped".
- **FR-041** Batch drafting MUST be limited to 200 submissions per request and run on a dedicated `ai` queue with a per-university concurrency of 4 and the service's rate limit; it MUST NEVER run on the `exam` queue.
- **FR-042** Drafts MUST expire after 30 days: a nightly job MUST null `suggestion` and `overall_feedback` of drafts not accepted, set status `expired`, and keep only metadata (who, when, form version, token usage) for billing and audit. Accepted drafts keep their content as long as the filling exists (the grade's explanation).
- **FR-043** A submission with no extractable text (image-only PDF, unsupported type) MUST fail before calling the service with code `no_text` and use no quota. OCR is out of scope.
- **FR-044** The student view MUST show "Feedback prepared with AI assistance and reviewed by your teacher" under the feedback when the saved filling has `ai_assisted = true` and the university setting `ai_helper.disclose_to_students` is on (default on).

### Method switching

- **FR-045** Switching method with no active fillings MUST detach the current form (kept, restorable) without confirmation. With active fillings it MUST require confirmation stating the count; on confirm fillings become `archived`, marks unchanged, and the student no longer sees a breakdown.
  Moodle: `manage.php` `setmethod` switches `activemethod` with no confirmation and keeps the definition; switching back shows the old instances again as active. Kani differs: explicit confirmation and archive.

## Business rules and calculations

### Mark from a rubric

Let a rubric have criteria c = 1..n. For each criterion, `min_c` and `max_c` are the lowest and highest points of its current (not retired) levels; `chosen_c` is the points of the chosen level (from the snapshot). `M` is the assignment's `max_points`.

```
S    = sum(chosen_c)
Smin = sum(min_c)
Smax = sum(max_c)

score_mapping = 'proportional' (default):
    points = round_half_up( max(0, S) / Smax * M , 2 )
score_mapping = 'stretch_min':
    points = round_half_up( (S - Smin) / (Smax - Smin) * M , 2 )
```

- Computed with BCMath (scale 10) per 040; never floats.
- `proportional` equals Moodle's `lockzeropoints = 1` with activity minimum 0: `max($mingrade, $curscore / $scores['maxscore'] * $maxgrade)` in `gradingform_rubric_instance::get_grade()`. `stretch_min` equals `lockzeropoints = 0`: `($curscore - minscore) / (maxscore - minscore) * (maxgrade - mingrade)`.
- Moodle rounds to a whole number when the activity does not allow decimals (`round($grade, 0)` when `get_allow_grade_decimals()` is false; true only when `assign.grade > 0`) and otherwise stores the unrounded float (for example 15.38461). Kani always rounds half-up to 2 decimals, matching 021's `numeric(8,2)`.
- When a rubric has `Smin > 0` and mapping is `proportional`, the editor MUST warn "The lowest possible score is 3, so the lowest possible mark is 4.62, not 0. Add a 0-point level to each criterion, or choose 'Stretch lowest score to 0'." Moodle: string `zerolevelsabsent`, `display_rubric_mapping_explained()`.
- Worked example: Smax 13, Smin 0, S 10, M 20 → 15.38. With levels starting at 1 (Smin 3, Smax 13), S 10, `stretch_min` → (10 − 3) / 10 × 20 = 14.00; `proportional` → 15.38.

### Mark from a marking guide

```
S    = sum(score_c)            -- each 0 <= score_c <= max_c, 2 decimals
Smax = sum(max_c)
points = round_half_up( S / Smax * M , 2 )
```
Moodle: `gradingform_guide_instance::get_grade()` with `minscore = 0`; the editor warns when `Smax != M` (`guidemappingexplained`).

### Then the assignment rules apply

`points` feeds 021 unchanged: late penalty (020 FR-032 to FR-039) on `points`, `final_points`, release, gradebook read model (021 FR-028). The rubric never sees the penalty.

### Filling states

```mermaid
stateDiagram-v2
    [*] --> active : Save (valid, non-empty)
    active --> archived : Save again (new filling replaces it)
    active --> needs_regrade : form changed (level 3-5, or level 1-2 with Yes)
    needs_regrade --> archived : marker saves a new filling
    needs_regrade --> archived : bulk recalculate (new active filling written)
    active --> archived : method switched / form replaced
    needs_regrade --> archived : method switched / form replaced
    archived --> [*]
```

### AI draft states

```mermaid
stateDiagram-v2
    [*] --> queued
    queued --> running
    queued --> failed : no_text / quota / feature off
    running --> ready
    running --> failed : timeout 120 s, invalid_response, service_error (2 retries)
    ready --> accepted : saved without changes
    ready --> accepted_with_changes : saved after edits
    ready --> rejected : Dismiss
    ready --> superseded : a newer draft for the same submission is requested
    ready --> expired : 30 days, content purged
    failed --> [*]
```

### Defaults and limits

| Item | Value |
| --- | --- |
| Grading method default | simple |
| Criteria per form | 1 to 30 |
| Levels per rubric criterion | 2 to 10 |
| Level points / guide maximum | 0 to 1,000, 2 decimals |
| Frequent comments per guide | 100 |
| Remark length | 5,000 characters |
| Local autosave of unsaved filling | every 10 s, kept 24 h in the browser |
| AI submission text sent | 60,000 characters |
| AI batch size | 200 submissions |
| AI timeout | 120 s, 2 retries with back-off 30 s, 120 s |
| AI draft retention (not accepted) | 30 days |
| Bulk recalculation | queued on `grades`, chunks of 200 fillings |

## Permissions

New abilities for 002's `Ability` enum: `grading_forms.manage`, `grading_templates.publish_unit`, `grading_templates.publish_site`, `ai_helper.use`.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Choose grading method, build and edit forms, copy from own forms or templates, replace or switch | teacher; assistant when `assistants_can_edit_content`; site_admin | course |
| Grade with a form | as 021 `assignment.grade` (teacher; assistant when `assistants_can_grade`, group-limited) | course |
| Bulk recalculate from current form | teacher; site_admin | course |
| Save personal template | teacher | own |
| Publish or retire unit template | org_manager (`grading_templates.publish_unit`); site_admin | org unit subtree |
| Publish or retire site template | site_admin (`grading_templates.publish_site`) | site |
| Use AI helper (draft, batch draft) | teacher; assistant when `assistants_can_grade` and university setting `ai_helper.assistants_can_use`; never students | course (assistant: own groups) |
| View form before grading | student (when `show_before_grading`), all course staff | course |
| View own filling after release | student | own |
| View forms and fillings read-only | org_manager, org_viewer (no remarks for org_viewer), viewer (course, per 021) | org unit / course |

Moodle: `moodle/grade:managegradingforms` (editingteacher, manager; course), `moodle/grade:sharegradingforms` and `moodle/grade:managesharedforms` (manager; system) in `public/lib/db/access.php`. Kani differs: Moodle lets any user with `managegradingforms` copy their own forms from any course even after losing access to it (`is_own_form()` checks only `usercreated`); Kani requires that the actor was a teacher of that course.

## Data model

All tables in the university's own database. Laravel migrations, PostgreSQL.

```sql
-- 020 assignments: new columns
alter table assignments
  add column grading_method  text not null default 'simple'
                             check (grading_method in ('simple','rubric','guide')),
  add column grading_form_id bigint;        -- FK added below (circular)

create table grading_forms (
  id                    bigint generated always as identity primary key,
  kind                  text not null check (kind in ('rubric','guide')),
  name                  text not null check (length(trim(name)) between 1 and 255),
  description_html      text check (length(description_html) <= 65535),
  status                text not null default 'draft' check (status in ('draft','ready')),
  -- owner: exactly one of assignment (in use) or template scope
  assignment_id         bigint references assignments(activity_id) on delete cascade,
  template_scope        text check (template_scope in ('personal','org_unit','site')),
  template_org_unit_id  bigint references org_units(id) on delete cascade,
  template_retired_at   timestamptz,
  detached_at           timestamptz,           -- kept after method switch / replace (restorable)
  copied_from_id        bigint references grading_forms(id) on delete set null,
  content_hash          bytea not null,        -- sha256 of canonical structure, for duplicate checks
  version               integer not null default 1,   -- bumped on every structural change (change level >= 2)
  -- rubric options
  levels_order          text not null default 'asc' check (levels_order in ('asc','desc')),
  score_mapping         text not null default 'proportional' check (score_mapping in ('proportional','stretch_min')),
  show_before_grading   boolean not null default true,
  show_description_to_markers  boolean not null default true,
  show_description_to_students boolean not null default true,
  show_points_to_markers  boolean not null default true,
  show_points_to_students boolean not null default true,   -- guide: "show scores to students"
  remarks_enabled       boolean not null default true,
  show_remarks_to_students boolean not null default true,
  created_by            bigint not null references users(id) on delete restrict,
  updated_by            bigint not null references users(id) on delete restrict,
  created_at            timestamptz not null default now(),
  updated_at            timestamptz not null default now(),
  check ((assignment_id is null) <> (template_scope is null)),
  check ((template_scope = 'org_unit') = (template_org_unit_id is not null)),
  check (template_scope is not null or template_retired_at is null)
);
create unique index grading_forms_one_attached on grading_forms (assignment_id, kind)
  where assignment_id is not null and detached_at is null;
create index grading_forms_templates on grading_forms (kind, template_scope, template_org_unit_id)
  where template_scope is not null and template_retired_at is null and status = 'ready';
create index grading_forms_creator on grading_forms (created_by, kind) where status = 'ready';
create index grading_forms_search on grading_forms using gin (to_tsvector('simple', name || ' ' || coalesce(description_html,'')));
-- criterion and level text search: trigram index on grading_form_criteria.description and rubric_levels.definition

alter table assignments
  add constraint assignments_grading_form_fk foreign key (grading_form_id)
      references grading_forms(id) on delete set null;
-- method/kind consistency (grading_method = form.kind, form attached to this assignment) checked in the Action + Pest test

create table grading_form_criteria (
  id                    bigint generated always as identity primary key,
  form_id               bigint not null references grading_forms(id) on delete cascade,
  position              smallint not null check (position between 1 and 30),
  description           text not null check (length(description) <= 5000),  -- rubric: criterion text; guide: student description (may be '')
  guide_name            text check (guide_name is null or length(trim(guide_name)) between 1 and 255),
  guide_marker_description text check (length(guide_marker_description) <= 5000),
  guide_max_score       numeric(8,2) check (guide_max_score between 0 and 1000),
  retired_at            timestamptz,
  created_at            timestamptz not null default now()
);
create unique index grading_form_criteria_position on grading_form_criteria (form_id, position) where retired_at is null;
-- kind-specific nullability (guide_name and guide_max_score required for guides, null for rubrics) checked in the Action;
-- a trigger would need the parent kind, so a Pest test covers it

create table rubric_levels (
  id            bigint generated always as identity primary key,
  criterion_id  bigint not null references grading_form_criteria(id) on delete cascade,
  points        numeric(8,2) not null check (points between 0 and 1000),
  definition    text not null check (length(definition) <= 5000),
  retired_at    timestamptz,
  created_at    timestamptz not null default now()
);
create unique index rubric_levels_points on rubric_levels (criterion_id, points) where retired_at is null;

create table guide_frequent_comments (
  id          bigint generated always as identity primary key,
  form_id     bigint not null references grading_forms(id) on delete cascade,
  position    smallint not null check (position between 1 and 100),
  body        text not null check (length(trim(body)) between 1 and 2000),
  unique (form_id, position) deferrable initially deferred
);

-- One marker's completed use of a form for one grade row
create table grading_form_fillings (
  id              bigint generated always as identity primary key,
  form_id         bigint not null references grading_forms(id) on delete restrict,
  form_version    integer not null,
  grade_id        bigint not null references assignment_grades(id) on delete cascade,
  mark_id         bigint,                     -- 116: per-marker filling; FK added by 116
  rater_id        bigint references users(id) on delete set null,
  status          text not null check (status in ('active','needs_regrade','archived')),
  raw_score       numeric(10,2) not null,
  min_score       numeric(10,2) not null,     -- Smin at save time
  max_score       numeric(10,2) not null,     -- Smax at save time
  computed_points numeric(8,2) not null,      -- mark this filling produced (before late penalty)
  score_mapping   text not null check (score_mapping in ('proportional','stretch_min')),
  ai_draft_id     uuid,                       -- FK below
  ai_assisted     boolean not null default false,
  archived_at     timestamptz,
  created_at      timestamptz not null default now(),
  check ((status = 'archived') = (archived_at is not null)),
  check (not ai_assisted or ai_draft_id is not null),
  check (max_score > 0)
);
create unique index grading_form_fillings_current on grading_form_fillings (grade_id)
  where mark_id is null and status in ('active','needs_regrade');
create index grading_form_fillings_form_status on grading_form_fillings (form_id, status);
create index grading_form_fillings_grade on grading_form_fillings (grade_id, created_at desc);

create table grading_form_filling_items (
  filling_id             bigint not null references grading_form_fillings(id) on delete cascade,
  criterion_id           bigint not null references grading_form_criteria(id) on delete restrict,
  level_id               bigint references rubric_levels(id) on delete restrict,   -- rubric
  score                  numeric(8,2) not null,          -- rubric: level points snapshot; guide: typed score
  remark                 text check (length(remark) <= 5000),
  criterion_text_snapshot text not null,                 -- shown if the criterion is later edited or retired
  level_text_snapshot    text,
  criterion_max_snapshot numeric(8,2) not null,
  primary key (filling_id, criterion_id),
  check (score >= 0 and score <= criterion_max_snapshot)
);

create table ai_feedback_drafts (
  id                uuid primary key,              -- also the request id sent to the service
  assignment_id     bigint not null references assignments(activity_id) on delete cascade,
  submission_id     bigint not null references assignment_submissions(id) on delete cascade,
  form_id           bigint not null references grading_forms(id) on delete cascade,
  form_version      integer not null,
  batch_id          uuid,                          -- set for batch requests
  requested_by      bigint not null references users(id) on delete restrict,
  locale            text not null check (locale in ('kmr-Arab','ckb','kmr','ar','en')),
  status            text not null default 'queued' check (status in
                    ('queued','running','ready','failed','accepted','accepted_with_changes','rejected','superseded','expired')),
  failure_code      text check (failure_code in ('no_text','quota','feature_off','timeout','invalid_response','service_error')),
  input_sha256      bytea,                         -- hash of what was sent (no copy of the text kept)
  input_chars       integer,
  suggestion        jsonb,                         -- [{criterion_id, level_id|score, justification, confidence}]; justified: service-shaped,
                                                   -- validated by a DTO, purged after 30 days unless accepted
  overall_feedback  text check (length(overall_feedback) <= 5000),
  model_label       text,                          -- returned by the service, for audit
  usage_units       integer,                       -- billing units reported by the service
  decided_by        bigint references users(id) on delete set null,
  decided_at        timestamptz,
  created_at        timestamptz not null default now(),
  completed_at      timestamptz,
  expires_at        timestamptz not null,
  check (status <> 'failed' or failure_code is not null)
);
create index ai_feedback_drafts_submission on ai_feedback_drafts (submission_id, created_at desc);
create index ai_feedback_drafts_batch on ai_feedback_drafts (batch_id) where batch_id is not null;
create index ai_feedback_drafts_expiry on ai_feedback_drafts (expires_at) where status in ('ready','rejected','superseded','failed');

alter table grading_form_fillings
  add constraint grading_form_fillings_ai_draft_fk foreign key (ai_draft_id)
      references ai_feedback_drafts(id) on delete restrict;

-- Monthly AI usage per university database (quota)
create table ai_usage_months (
  month        date primary key check (extract(day from month) = 1),
  units_used   integer not null default 0,
  units_quota  integer not null,                    -- copied from the service contract on first use each month
  updated_at   timestamptz not null default now()
);
```

Notes:
- Moodle's generic `grading_areas` / `grading_definitions` / `grading_instances` with polymorphic `itemid` (`assign_grades.id` for assignments, other ids for forum) become real FKs to `assignment_grades`. If another activity needs forms later (forum grading), it adds its own filling FK column with an XOR check, not a polymorphic id.
- Moodle stores options as JSON text (`grading_definitions.options`); Kani uses typed columns.
- `grading_instances.rawgrade` exists in Moodle but is never written (`TODO MDL-31087` in `gradingform_instance::update()`); Kani stores `raw_score`, `min_score`, `max_score` and `computed_points` so a grade's explanation survives later form edits.
- Actions: `SetGradingMethod`, `SaveGradingForm` (computes change level and content hash, bumps `version`), `ConfirmFormChange` (marks for regrade), `CopyGradingForm`, `ReplaceGradingForm`, `PublishGradingTemplate`, `RetireGradingTemplate`, `SaveFormFilling` (calls 021 `SaveAssignmentGrade` inside its transaction), `RecalculateFillingsFromForm` (queued), `RequestAiFeedbackDraft`, `RequestAiFeedbackDraftBatch`, `RunAiFeedbackDraft` (job), `DismissAiFeedbackDraft`, `PurgeExpiredAiDrafts` (scheduled), `CalculateRubricPoints` and `CalculateGuidePoints` (pure). Query Builders: `GradingFormQueryBuilder` (`attachedTo()`, `visibleTemplatesFor(User, Course)`, `ownReadyForms(User)`, `search(string)`), `GradingFormFillingQueryBuilder` (`current()`, `needsRegrade()`). DTOs: `GradingFormData`, `RubricCriterionData`, `RubricLevelData`, `GuideCriterionData`, `FillingInputData`, `AiDraftSuggestionData`.
- AI client: an `AiHelperClient` interface in the AGPL core with the BadinanSoft HTTP implementation in the paid package; the core ships a `NullAiHelperClient` (feature unavailable). Calls carry the university's key from `.env` (061 FR-006).

## Events, notifications and audit

| Domain event | Fired by | Notification | Audit (060 key) |
| --- | --- | --- | --- |
| `GradingMethodChanged` | SetGradingMethod | none | `assignment.grading_method_changed` (old, new, fillings archived count) |
| `GradingFormSaved` | SaveGradingForm | none | `grading_form.saved` (form id, version, change level, status) |
| `GradingFormMarkedForRegrade` | ConfirmFormChange | teacher who saved: in-app summary "40 grades marked for rubric review" | `grading_form.marked_for_regrade` (count) |
| `GradingFormCopied` | CopyGradingForm | none | `grading_form.copied` (source, target) |
| `GradingTemplatePublished` / `Retired` | Publish / Retire | none | `grading_template.published` / `.retired` (scope, unit) |
| `FormFillingSaved` | SaveFormFilling | via 021 `AssignmentGradeSaved` rules only | `grade_events` `mark_set` (source `assignment`, `new_value` per FR-015) |
| `FillingsRecalculated` | RecalculateFillingsFromForm | requesting teacher: in-app "38 recalculated, 2 need manual regrade" | `grade_events` per student with shared `request_id` |
| `AiFeedbackDraftRequested` | RequestAiFeedbackDraft(Batch) | none | `ai.draft_requested` (draft id, submission id, input chars, no content) |
| `AiFeedbackDraftReady` / `Failed` | RunAiFeedbackDraft | requester: in-app (batch: one message when the batch finishes) | `ai.draft_completed` / `ai.draft_failed` (code, usage units) |
| `AiFeedbackDraftDecided` | SaveFormFilling, DismissAiFeedbackDraft | none | `ai.draft_accepted` / `.accepted_with_changes` / `.rejected` (actor) |

Students are never notified by this feature directly; release notifications stay in 021 (debounced, no grade in push or WhatsApp).

Moodle: no grading-form events in `public/grade/grading/` (only privacy providers); assignment events `submission_graded`, `workflow_state_updated`.

## Interface notes

- **Form editor** — one page per form. Classic: table editor (criteria rows, levels as columns) close to Moodle's; Modern: card per criterion with level chips, add-level button at the end side. Both: inline validation messages next to the field; sticky footer "Save as draft" / "Save as ready"; preview toggle "See as student". RTL: levels flow from the start side; "ascending" means lowest points at the start side in both directions. Points input accepts Eastern digits and shows Western digits.
- **Grader panel (021 grader page)** — the rubric replaces the grade box: each criterion is a radio group (levels as large tap targets, at least 44 px), keyboard 1–9 selects the n-th level of the focused criterion, Tab moves to the next criterion. Live score line "Score 10 / 13 → 15.38 / 20". On phones (tabs Submission / Grade) the rubric shows one criterion per card with a sticky score bar. Guide: number input per criterion with "/ 10" suffix, remark box, "Insert comment" chooser.
- **AI suggestion** — brick colour is reserved for AI (brief): suggested level outlined in brick with "AI" label and a justification below; "Use suggestions" and "Dismiss" buttons; never pre-selected; suggested mark shown as text "Suggested: 13.85". Batch progress in the queue header ("AI drafts: 12 of 40 ready").
- **Student view** — read-only rubric with the chosen level marked by a check icon and the word "Selected" (accessible name), remarks under the criterion, scores per options. Before grading: "How this will be graded" collapsible section on the assignment page.
- **Template picker** — tabs "My forms" and "Templates", search box, preview drawer, "Use this" button with a confirmation sheet.
- **Locales** — all interface strings in kmr-Arab, ckb, kmr, ar, en; form content is shown as typed (no auto translation); AI drafts are requested in the teacher's current locale, with a selector to request another of the 5 locales.

## Performance and Octane notes

- Grader page with a rubric: +2 queries over 021 (form with criteria and levels in one query ordered by position and points; current filling with items in one query). Form structure cached in Redis by `(form_id, version)` for 24 hours; cache key includes the university prefix; invalidated by version bump.
- Grading queue: the "Needs rubric regrade" filter and badge use one `EXISTS` subquery on `grading_form_fillings_current`; no per-row queries.
- Student view: one query for filling plus items, form from cache.
- Bulk recalculation and form-change marking: single `UPDATE … WHERE form_id = ? AND status = 'active'` for marking; recalculation on the `grades` queue in chunks of 200 with one `RecomputeCourseResults` dispatch per chunk (deduplicated per course).
- AI: `ai` queue, separate Horizon supervisor with max 4 processes per university, `timeout` 150 s; never on `exam`. Text extraction (PDF via pdftotext, DOCX via a zip/XML reader) runs inside the job, limited to 20 MB input and 60,000 output characters.
- Octane: no static caches of forms or users; the AI client is resolved per job; quotas read with `SELECT … FOR UPDATE` on `ai_usage_months` when reserving units.

## Edge cases

- **Assignment max points changed after grading (021 FR-031)**: rubric marks follow 040's keep/rescale choice; fillings keep their `computed_points` history; a "Recalculate all" is offered to recompute from fillings with the new max.
- **Grade type `none`**: grading method is forced to `simple`; forms cannot be attached.
- **Marker opens a student, another marker saves first**: 021's optimistic lock on `assignment_grades.version` refuses the second save; the local draft of the filling is kept so the marker can review and re-save.
- **Level retired while a marker has it selected locally**: Save is refused with "This level was removed from the rubric; choose another" for that criterion.
- **Form switched to draft while in use**: not allowed; a ready form with fillings cannot go back to draft (edits are saved with change levels instead).
- **Teacher deletes the assignment**: forms attached to it cascade; templates copied from it are independent.
- **Org unit deleted**: unit templates cascade (they are copies; forms in courses unaffected).
- **Copying a form whose kind differs from the assignment's method**: picker lists only the matching kind.
- **Rubric with Smin > 0 and proportional mapping**: allowed with warning; the lowest mark is not 0.
- **Group grade with individual override (108)**: the member's own filling is edited; "Reset to group grade" re-copies the group filling and archives the member's.
- **AI service down**: drafts fail after retries with `service_error`; no quota used; grading unaffected.
- **AI suggests a level for a criterion that was retired after the request**: skipped (FR-040).
- **Student text contains the student's own name**: it is sent (it is part of the work); the contract with the AI service (no storage, no training) covers it; noted for the privacy notice.
- **Two teachers request AI drafts for the same submission**: the newer draft supersedes the older one (`superseded`).
- **Submission resubmitted after an AI draft**: the draft shows "Made for an earlier version of this submission" and "Use suggestions" asks for confirmation.
- **Very long rubric on a phone**: criteria collapse to one open card at a time; the score bar stays visible.

## Out of scope for this spec

- Rubrics in quizzes (essay questions), discussions or workshops – later; the form tables allow an extra filling FK.
- Scales and outcomes – scales spec (later); outcomes never.
- Per-marker fillings and agreed grades – 116.
- Checklist and "points per level range" rubrics, weighted criteria – not planned; Moodle core has neither.
- Rubric import and export as a file (CSV/XLSX) – P3 follow-up; Moodle core has none (only backup).
- OCR of handwritten or scanned work for the AI helper – later AI spec.
- AI suggesting changes to the rubric itself – later AI spec.

## Moodle import mapping

Source: `.mbz` activity folder `activities/assign_N/grading.xml` (structure from `backup_activity_grading_structure_step` in `public/backup/moodle2/backup_stepslib.php`) and the gradingform plugin elements (spec 104 reads the archive).

| Moodle | Kani |
| --- | --- |
| `area` (`areaname = submissions`, `activemethod`) | `assignments.grading_method` = `rubric` / `guide` / `simple` (null) |
| `definition` (`method`, `name`, `description`, `status` 10/20, `options` JSON) | `grading_forms` (`status` 10 → draft, 20 → ready; description re-sanitised; options mapped: `sortlevelsasc` → `levels_order`, `lockzeropoints` 1 → `proportional`, 0 or missing → `stretch_min`, `alwaysshowdefinition` → `show_before_grading`, `showdescriptionteacher/student`, `showscoreteacher/student`, `enableremarks`, `showremarksstudent`, guide `showmarkspercriterionstudents` → `show_points_to_students`) |
| rubric `criterion` (`sortorder`, `description`) and `level` (`score`, `definition`) | `grading_form_criteria` + `rubric_levels`; duplicate scores within a criterion get +0.01 and a warning in the import report (FR-004) |
| guide `guidecriterion` (`shortname`, `description`, `descriptionmarkers`, `maxscore`, `sortorder`), `guidecomment` | `grading_form_criteria` (guide columns) + `guide_frequent_comments` |
| `instance` (`raterid`, `itemid` = `assign_grades.id`, `status`, `timemodified`) with `filling` (`criterionid`, `levelid`, `remark`, `score`) | status 1 (active) → `active`, 2 (needs update) → `needs_regrade`, 3 (archive) → `archived`, 0 (incomplete) → skipped; `computed_points` recomputed with Kani rules and compared with the imported `assign_grades.grade`; differences over 0.01 are listed and the imported grade is kept as `points` |
| Shared templates (`core_grading` areas at system context) | not in course backups; optional site import as `site` templates is out of scope |

## Open questions

1. Should AI-assisted feedback be disclosed to students by default (proposed `ai_helper.disclose_to_students` on)? Shahab and the pilot university's quality office.
2. May assistants use the AI helper (cost per call)? Guess: off by default, university setting.
3. AI quota model: per university per month (proposed) or per teacher? Depends on BadinanSoft pricing.
4. Default `score_mapping`: `proportional` (Moodle's current default for new rubrics) or `stretch_min` (Moodle's behaviour for older rubrics)? Guess: `proportional`, with the warning when Smin > 0.
5. Should unit templates need approval by a quality office before they appear? Guess: no in this version.
6. Should "Show to students before grading" default to on? Guess: on (Moodle default), since students in pilot surveys ask for clearer criteria (to confirm).
7. Which AI submission formats must be supported at launch: online text, PDF with text, DOCX (proposed)? Image OCR later.

## Changes needed in v1 specs

- **002**: add abilities `grading_forms.manage`, `grading_templates.publish_unit`, `grading_templates.publish_site`, `ai_helper.use` to the enum and default map (teacher; assistant via `assistants_can_edit_content` / `assistants_can_grade`; org_manager subtree for `publish_unit`; site_admin).
- **020**: `assignments.grading_method` and `grading_form_id` columns (this spec's migration), and grade type `none` forces `simple`.
- **021**: grader page must accept a form panel in place of the grade box; quick grading and worksheet import must treat grade cells as read-only for form-graded assignments; `SaveAssignmentGrade` must accept a `computed_points` source and extra `grade_events.new_value` keys; queue filter "Needs rubric regrade".
- **040**: `grade_events.new_value` documents the optional keys `raw_score`, `max_score`, `form_id`, `form_version`, `filling_id`, `ai_assisted`.
- **012**: register a copy hook for `grading_forms` (structure only).
- **061**: add settings `ai_helper.assistants_can_use` (bool, false) and `ai_helper.disclose_to_students` (bool, true) to the `features` or a new `ai_helper` group; queue `ai` in the queue list and health checks.
- **060**: add audit keys `assignment.grading_method_changed`, `grading_form.*`, `grading_template.*`, `ai.*`.
