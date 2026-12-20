# 05. Gradebook, advanced grading, scales, outcomes, ratings, competencies, badges

## In short

- Moodle's gradebook can do almost anything (9 aggregation methods, formulas, scales, outcomes, letters, 4 export formats), but most universities use about 20% of it: weighted categories, a pass mark, letters, hide until release, overrides and an export to the student system.
- The two features users fight with most are **Natural aggregation** (weights that silently change per student and totals that are not out of 100) and **recalculation** (the `needsupdate` flag that makes totals stale until a full course regrade runs).
- Kani v1 should ship a small, predictable gradebook: weighted categories, overrides with a reason, an append-only grade history, letter bands, a pass mark, release dates, lock/finalise, Excel export and SIS push.
- Rubrics, ratings, outcomes, competencies and badges are **later**. Rubrics are the first one to bring back, because the paid AI essay-grading helper needs them.
- CONFLICT WITH BRIEF: universities in Iraq need a **finalise and submit to SIS** step (exam committee approval, resit round, decision marks). The brief lists "Excel export" and "SIS sync (read)" only. Writing final grades back to the SIS is likely a v1 must for registrars.

Moodle code: `public/grade/`, `public/lib/grade/`, `public/lib/gradelib.php`, `public/grade/grading/`, `public/rating/`, `public/competency/`, `public/admin/tool/lp*`, `public/badges/`. Version read: 5.3.2.

---

## 1. What a university actually needs (answer first)

A lecturer at a Kurdistan or Iraqi university usually builds one shape of gradebook:

| Need | Typical value | Moodle feature that does it |
| --- | --- | --- |
| Coursework / final split | 40 coursework (السعي) + 60 final exam, out of 100. Some colleges use 30/70 or 50/50 | Categories with weights (Weighted mean, or Natural with weight overrides) |
| Coursework breakdown | 2 quizzes, 1 midterm, 1 report, attendance marks | Grade items inside the Coursework category |
| Pass mark | 50 / 100 (usually also a minimum on the final exam in some colleges) | `gradepass` on the course total and items |
| Letters / bands | Excellent 90-100, Very good 80-89, Good 70-79, Fair 60-69, Pass 50-59, Fail below 50. Bologna-track programmes use A-F / ECTS | Grade letters (`public/grade/edit/letter/`) |
| Coursework published before the final | Students must see their coursework mark before sitting the final | Hide / hidden-until per item and per category |
| Final exam marks entered from paper | Lecturer types 60 marks or pastes from Excel | Grader report quick grading, Single view, Import (CSV / paste) |
| Corrections after appeal | Change one mark, keep a record of who and why | Override + grade history (no "reason" field in Moodle) |
| Decision marks (درجات القرار) | Committee lifts a 48 to 50 within a set allowance | Not supported; done by override with no policy check |
| Resit / second round (الدور الثاني) | Second final exam, often capped (e.g. max 50 or a capped letter) | Not supported; lecturers create a second item or a second course |
| Approval and lock | Exam committee approves, then marks are frozen | Lock per item / lock after date; no approval workflow |
| Send to the student system | Registrar imports to SIS | Excel/CSV export, grade publishing URL, web services |

Notes on the values above: the 40/60 split, the 50 pass mark and the Arabic band names are the common pattern in Iraqi public universities; individual colleges vary. Confirm with the pilot department before fixing defaults. (Assumption, based on general knowledge of the region, not on Moodle code.)

**What Kani v1 must have:** items, categories with weights, a course total always shown out of the course maximum (usually 100), pass mark, letter scheme per university and override per course, hide-until / release, override with reason, append-only history, lock and finalise, Excel export in an SIS-ready layout, and SIS push.

**What Kani v1 can skip:** 7 of the 9 aggregation methods, formulas (calculations), outcomes, scales beyond Pass/Fail, ratings, XML import/export, grade publishing keys, competency and badge features.

---

## 2. Gradebook core: grade items

### 2.1 Grade items (the columns)

- **What:** every gradable thing is a grade item: an activity (assignment, quiz, forum), a manual item (typed in by the teacher, e.g. "Attendance" or "Paper final exam"), a category total, and the course total. Teachers manage them in *Gradebook setup* (`public/grade/edit/tree/`).
- **Who:** teachers set up; students see results.
- **Important options** (`public/grade/edit/tree/item_form.php`):
  - *Grade type*: Value (number), Scale (word list), Text (feedback only), None.
  - *Maximum / minimum grade*; *Grade to pass*.
  - *Multiplicator* and *Offset* (`multfactor`, `plusfactor`): change every grade by a factor or add a fixed amount. Used for curving; rarely understood.
  - *Rescale existing grades* when the maximum changes (6/10 becomes 12/20 or stays 6/20).
  - *ID number*: a code used by formulas and by import/export mapping.
  - *Display type* (real, percentage, letter and 6 combinations) and *decimal points*, inherited course to item.
  - *Hidden*, *Hidden until*, *Locked*, *Lock after* date (see section 5).
  - *Item info*: free text note.
  - *Parent category*, *Weight*, *Extra credit* (see section 3).
- **Component:** `public/lib/grade/grade_item.php`, `public/grade/edit/tree/`.
- **Kani verdict: v1.** Core of the brief's gradebook. Keep value + Pass/Fail type, max, pass mark, hidden-until, lock. Drop multiplicator/offset (use an explicit "curve" action that writes overrides with a reason instead).

### 2.2 Activity grades flowing in

- **What:** activities push grades into the gradebook through `grade_update()` (`public/lib/gradelib.php`). A quiz pushes the best/average/last attempt grade; an assignment pushes the marker's grade, after marking workflow "Released" if workflow is on. A gradebook override stops the activity from changing the grade.
- **Options:** quiz *Grading method* (highest, average, first, last), assignment *marking workflow*, *blind marking*, *multiple markers* (new in 5.x: `assign.markercount`, `multimarkmethod`).
- **Component:** `public/lib/gradelib.php`, each `mod/*/lib.php` `*_grade_item_update()` and `*_update_grades()`.
- **Kani verdict: v1.** Assignments and quizzes must feed the gradebook. Design it so the activity is the single source of the raw mark and the gradebook stores overrides separately (see the database file).

### 2.3 Multiple grade items per activity

- **What:** one activity can produce several columns: forum "whole forum grade" plus ratings, quiz "multiple grades" (5.x, `quiz_grade_items`: one quiz giving e.g. Listening and Reading marks), workshop submission + assessment.
- **Component:** `itemnumber` on `grade_items`; `public/mod/quiz/` (`quiz_grade_items`).
- **Kani verdict: later.** One grade per activity in v1. The quiz multi-grade feature is useful for language exams; revisit after v1.

### 2.4 Grade display types and decimals

- **What:** show a grade as points (45.00), percentage (75%), letter (B) or two of them, e.g. "B (75%)". Separate settings for column averages and ranges.
- **Component:** `GRADE_DISPLAY_TYPE_*` in `public/lib/grade/constants.php`.
- **Kani verdict: v1, reduced.** Points, percentage, letter, and "points + letter". Decimals fixed per course (0 to 2).

---

## 3. Categories and aggregation

### 3.1 Grade categories

- **What:** folders of grade items, nested to any depth. Each category has its own total, which is itself a grade item. The top category is the course.
- **Options** (`public/grade/edit/tree/category_form.php`): aggregation method, *Exclude empty grades*, *Include outcomes in aggregation*, *Drop the lowest X*, *Keep the highest X*, category total max (Natural only), category hidden/locked, category weight in its parent.
- **Component:** `public/lib/grade/grade_category.php`.
- **Kani verdict: v1.** Limit depth to 2 levels below the course total. Real courses rarely need more, and depth is what makes Moodle totals hard to explain.

### 3.2 The 9 aggregation methods

Constants are in `public/lib/grade/constants.php`. Site default is **Natural**, and by default it is the only method visible (`grade_aggregations_visible`, `public/admin/settings/grades.php`).

| Method | What it does | Example: Quiz 8/10, Report 30/50 | Who needs it | Kani |
| --- | --- | --- | --- | --- |
| **Natural** (`SUM`, 13) | Adds points. Weights default to each item's share of the maximum points and can be overridden. Extra credit items add points without raising the maximum | 38/60. With weights overridden to 50/50: (0.8 x 0.5 + 0.6 x 0.5) = 70%, shown as 42/60 | Default in Moodle since 2.8; most lecturers end up here without choosing | **v1, as the "points" mode** |
| **Weighted mean** (`WEIGHTED_MEAN`, 10) | Converts each item to a percentage, then applies the weights you type (any numbers, normalised) | Weights 1 and 3: (80% x 1 + 60% x 3) / 4 = 65% | The 40/60 coursework/final model. The registrar's mental model | **v1, as the "weighted %" mode** |
| **Simple weighted mean** (`WEIGHTED_MEAN2`, 11) | Weighted mean where the weight is the item's max points | (8 + 30) / 60 = 63.3% | Same result as Natural without overrides; legacy | never (same as Natural) |
| **Mean of grades** (`MEAN`, 0) | Average of percentages, all items equal | (80% + 60%) / 2 = 70% | Small courses where every task counts the same | v1 (equal weights is just weighted with all weights 1) |
| **Mean of grades with extra credits** (`EXTRACREDIT_MEAN`, 12) | Mean, plus items marked extra credit added on top by a factor | | Legacy | never |
| **Median** (`MEDIAN`, 2) | The middle percentage | | Rare | never |
| **Lowest grade** (`MIN`, 4) | The lowest percentage | | Rare (competency-style "all must pass") | later |
| **Highest grade** (`MAX`, 6) | The highest percentage | | "Best of two attempts" columns, e.g. final vs resit | later (useful for resits) |
| **Mode** (`MODE`, 8) | The most frequent percentage | | Almost never | never |

**What matters for universities:** two modes are enough: *weighted percentage* (registrar view: "Coursework 40%, Final 60%") and *points* (lecturer view: "the marks add up to 100"). Kani should let a category pick one and always show both the weight and the points that result.

### 3.3 Extra credit

- **What:** an item whose maximum does not count towards the category maximum (Natural, Simple weighted mean) or that is added after the mean by a factor (Mean with extra credits). Stored in the overloaded `aggregationcoef` column.
- **Kani verdict: later.** Bonus marks are real ("+2 for attendance") but can push totals above 100, which SIS imports reject. If added, cap the course total at its maximum unless the university allows over-max.

### 3.4 Drop lowest / keep highest

- **What:** ignore the X lowest (or keep only the X highest) grades in a category, e.g. "best 3 of 4 quizzes". Moodle warns this only works if all items have the same maximum (`dropxlowestwarning`). You cannot use drop-lowest together with extra credit or calculations.
- **Kani verdict: later.** Common in continuous assessment ("best 3 of 4 quizzes") but not in the brief. Small to build if items share a max.

### 3.5 Exclude empty grades (`aggregateonlygraded`)

- **What:** if on (default), a missing grade is ignored and the total is computed only from graded items. If off, a missing grade counts as zero.
- **Why it matters:** with it on, a student who has done 1 quiz of 4 and got 10/10 sees "Course total 100%". Students and parents read that as a final mark. Weights are also re-normalised per student, so two students can have different effective weights (the "Contribution to course total" column shows it).
- **Kani verdict: v1, with clearer wording.** Show a *running total* ("so far") and a *final total* (missing = 0) side by side, and only release the final total when the course is finalised.

### 3.6 Weight overrides (Natural)

- **What:** in Natural, weights are computed from max points. A teacher can tick "override" on an item and type a weight; the other items' weights are recalculated so the category sums to 100%. Stored as `grade_items.weightoverride` + normalised weight in `aggregationcoef2`.
- **Confusion:** the category total keeps its point maximum (e.g. 150 if items are 50 + 100), even when the weights are 40/60. Lecturers expect "out of 100".
- **Kani verdict: v1, redesigned.** Kani's weighted mode always totals to the category maximum (default 100) and shows the points equivalent of each weight.

### 3.7 Include outcomes in aggregation; include scales in aggregation

- **What:** whether outcome items and scale-graded items count in totals (`aggregateoutcomes`, site setting `grade_includescalesinaggregation`). Scales count by their position number, which gives odd totals.
- **Kani verdict: never.** Pass/Fail items do not enter numeric totals in Kani.

### 3.8 Min and max grade to use (`minmaxtouse`)

- **What:** if a grade was given when the item max was 10 and the max is now 20, should the gradebook use the old range stored on the grade (`rawgrademax`) or the item's new range? A course-level setting; changing it can change many totals. Moodle shows "Resolve inconsistencies" warnings after upgrades (`minmaxupgradewarning`).
- **Kani verdict: never as a setting.** Kani stores each mark with the max it was given against and forces an explicit "rescale / keep" choice when a max changes (logged in history).

---

## 4. Calculations (formulas)

- **What:** a category total or manual item can be a formula instead of an aggregation, e.g. `=min(100, [[quiz1]]*0.2 + [[final]]*0.8)`. Uses item ID numbers in double brackets and functions such as sum, average, max, min, round, mod.
- **Who:** advanced teachers and admins.
- **Gotchas:** a formula disables aggregation settings for that category; broken references leave the item with an error and the course stuck in "needs update"; formulas do not survive renaming ID numbers well.
- **Component:** `public/grade/edit/tree/calculation.php`, `public/lib/mathslib.php`.
- **Kani verdict: later.** Universities use formulas mostly to force the 40/60 split, which Kani's weighted mode does directly. Consider a limited formula feature later for special colleges (e.g. "final must be at least 15/60 to pass").

---

## 5. Visibility, release and locking

### 5.1 Hide and hidden-until (release)

- **What:** hide a grade item, a category or one student's grade from students. *Hidden until* releases automatically at a date. Activity visibility also hides grades. Stored as an int in `hidden`: 0 shown, 1 hidden, any larger number is a "hidden until" Unix time.
- **Related site option:** *Show submitted date for hidden grades* (`grade_hiddenasdate`).
- **Totals with hidden items** (`hidetotalifhiddenitems`): hide the total, show total excluding hidden items, or show total including them. Teachers always see the full total, so students and teachers see different numbers.
- **Kani verdict: v1.** Make release explicit: each item has a *release state* (draft, scheduled with date, released). Totals visible to students are computed from released items only, and the screen says so.

### 5.2 Assignment marking workflow "release"

- **What:** in assignments, grades go through Not marked, In marking, Ready for review, In review, Ready for release, Released (`ASSIGN_MARKING_WORKFLOW_STATE_*`, `public/mod/assign/locallib.php`). Only released grades are pushed to the gradebook.
- **Why it matters:** Moodle has two release mechanisms (gradebook hidden, assignment workflow) that do not know about each other; teachers often release in one and forget the other.
- **Kani verdict: v1, merged.** One release concept on the grade item, used by assignments and quizzes alike.

### 5.3 Lock and lock after

- **What:** a locked item or grade cannot be changed by the activity (and grades cannot be edited until unlocked). *Lock after* locks at a date. Capabilities `moodle/grade:lock`, `moodle/grade:unlock`.
- **Kani verdict: v1, extended to "finalise".** Kani needs a course-level *Finalise* action (lecturer submits, head of department or exam committee approves, then everything is locked and a snapshot is sent to SIS). Unlock requires a reason and a role above the lecturer.

---

## 6. Overrides, exclusions and feedback

### 6.1 Override

- **What:** a teacher types a grade in the grader report or single view over an activity grade. The grade is marked `overridden`; the activity can no longer change it until the teacher unticks override.
- **Gaps:** no reason field; the original activity grade stays in `rawgrade` but the UI hides it; overriding a category or course total is allowed (`grade_overridecat`, on by default) and stops that total from updating at all.
- **Kani verdict: v1.** Required by the brief. Add a mandatory reason, always show "activity mark / overridden mark", and do not allow overriding totals (use a "decision mark adjustment" item instead, with a configurable allowance).

### 6.2 Exclude from aggregation

- **What:** mark one student's grade as excluded so it does not count (e.g. medical excuse). `grade_grades.excluded`.
- **Kani verdict: v1.** Needed for excused absences. Record a reason.

### 6.3 Feedback

- **What:** text feedback per grade, with files (`grade/feedback` file area). Activity feedback (assignment comments, feedback files) is separate and also shown.
- **Kani verdict: v1.** Feedback text per grade; files stay in the assignment.

---

## 7. Regrading and the `needsupdate` flag

- **What happens:** almost any change (weight, max, aggregation, calculation, hiding a category, a site setting marked "regrading checkbox") sets `grade_items.needsupdate = 1` on the item and the course total. Totals are not recomputed right away. The next time someone opens a grade report, `grade_regrade_final_grades_if_required()` recalculates the **whole course**. If the course has more than 100 grades it is queued as a background task and the user sees a progress bar or "Recalculating grades" (`public/lib/gradelib.php`, functions at lines 371 to 450 and 1162).
- **Why users hate it:**
  - Students and teachers see stale totals until the regrade runs.
  - A broken formula leaves `needsupdate` set forever, and every page load tries again.
  - One site-wide setting change can trigger a regrade of every course.
  - Large courses (hundreds of students, dozens of items) take minutes.
- **Gradebook "freeze":** when a Moodle upgrade fixes a calculation bug, Moodle freezes affected courses (`gradebook_calculations_freeze_<courseid>` config) so totals do not change silently, and asks a manager to accept the new results. 5.3 did this for late penalties (MDL-88407, `public/grade/classes/penalty_manager.php`).
- **Kani verdict: v1, done differently.** Recompute totals for the affected course in a queued job right after each change, version the calculation rules per course so old courses keep the rules they were graded with, and show "totals updated at 10:42" instead of silent staleness.

---

## 8. Late submission penalties (new in Moodle 5.0+)

- **What:** penalty rules by how late a submission is, e.g. up to 1 day late: minus 10%, up to 3 days: minus 30%, more: minus 100%. Rules are set per context (site, category, course, activity) and inherited downwards. The deducted amount is stored on the grade (`grade_grades.deductedmark`, `assign_grades.penalty`) and shown as "Late penalty applied -X marks".
- **Options:** site list of modules where penalties are enabled (`gradepenalty_enabledmodules`, currently assignments and quizzes with due dates); per-assignment *Grade penalties* on/off (`assign.gradepenalty`); recalculation when a due date or override changes; no penalty on overridden or locked grades.
- **Component:** `public/grade/penalty/duedate/` (table `gradepenalty_duedate_rule`), `public/grade/classes/penalty_manager.php`, `public/mod/assign/classes/penalty/`.
- **Kani verdict: v1.** The brief's "late rules" for assignments. Store the penalty as its own row in the grade calculation, not hidden inside the raw mark. 5.3 had to freeze courses because the penalty was applied inconsistently (see section 7): a warning to keep it explicit.

---

## 9. Grade letters

- **What:** letter bands by lower percentage boundary, set at site level and overridable per course (or category context). Default: A 93, A- 90, B+ 87, B 83, B- 80, C+ 77, C 73, C- 70, D+ 67, D 60, F 0 (`public/lib/gradelib.php` line 980).
- **Options:** up to as many bands as you like; letters are free text (so Arabic or Kurdish band names work); capability `moodle/grade:manageletters`.
- **Component:** `public/grade/edit/letter/`, table `grade_letters`.
- **Kani verdict: v1.** University-wide letter scheme(s) with localised names in all 5 locales, chosen per programme, with course override only if the admin allows it. Store boundaries as numeric percentages with clear rounding rules (does 49.5 round to 50?). Rounding is a policy decision, not a display setting.

---

## 10. Grade reports

| Report | What it shows | Who | Component | Kani |
| --- | --- | --- | --- | --- |
| **Grader report** | Spreadsheet: students x items, with totals, averages, ranges; quick editing; collapse categories; show/hide/lock icons; filter by group | Teacher | `public/grade/report/grader/` | **v1** (the main screen; must handle 300 students x 30 items fast) |
| **User report** | One student's items with grade, range, percentage, letter, weight, contribution to total, feedback, rank (options per column) | Student, teacher | `public/grade/report/user/` | **v1** |
| **Overview report** | One student's course totals across all courses | Student | `public/grade/report/overview/` | **v1** (as "My grades") |
| **My grades** | Entry point for students: overview or an external URL (`gradereport_mygradeurl`) | Student | `public/grade/report/mygrades.php` | v1 (same as overview) |
| **Single view** | All students for one item, or all items for one student; override, exclude, bulk fill empty grades | Teacher | `public/grade/report/singleview/` | **v1** (fastest way to type paper exam marks) |
| **Grade history** | Every change with old and new value, who, when, source; filter by student, item, grader, date, "revised only" | Teacher, admin | `public/grade/report/history/` | **v1** (brief requires history) |
| **Grade summary** | Averages per item for the course, no student names | Teacher | `public/grade/report/summary/` | later (trivial once data exists) |
| **Outcomes report** | Average outcome ratings per course | Teacher | `public/grade/report/outcomes/` | never (outcomes not planned) |

User report options worth copying: show rank, show weight, show contribution to course total, show range, show letter, show feedback, show hidden items as "-" or with date.

---

## 11. Grade import

- **What:** bring grades in from a file.
  - **CSV file** (`public/grade/import/csv/`): choose encoding and separator, map the student by user ID, username, ID number or email; map each column to an existing item, a new item, or feedback; preview; *Force import* even if grades changed after the file was exported.
  - **Paste from spreadsheet** (`public/grade/import/direct/`): paste cells from Excel/LibreOffice, same mapping.
  - **XML file** (`public/grade/import/xml/`): by ID numbers, also by URL with a key (for SIS push into Moodle).
- **Behaviour:** imported values on activity items become overrides. Staging tables `grade_import_values`, `grade_import_newitem`.
- **Kani verdict: v1 for Excel/CSV upload with paste.** Lecturers in the region keep marks in Excel and will upload them. Match students by student number (SIS ID). XML and URL import: never (SIS sync replaces it).

## 12. Grade export and SIS

- **What:** export selected items in **Excel (xlsx)**, **OpenDocument (ods)**, **plain text (CSV/TSV)** or **XML** (`public/grade/export/*`).
- **Options** (`public/grade/export/grade_export_form.php`): items to include, include feedback, only active enrolments, display type (points / percentage / letter, up to 3 at once), decimals, "only new or updated grades" (uses `grade_grades.exported`), user profile fields to include (site setting `grade_export_userprofilefields`).
- **Grade publishing:** a URL with a user key (IP restriction, expiry) that returns the export without logging in, for an SIS to pull (`public/grade/export/key.php`, `gradepublishing` setting, off by default).
- **Web services:** `core_grades_*` and `gradereport_user_get_grade_items` for API pull.
- **Kani verdict: v1 for Excel export; SIS push should be v1 too.** Excel export must have a fixed "registrar template": student number, name in Arabic and Latin script, coursework mark, final mark, total, letter/band, pass/fail, round, with Western digits and right-to-left headers that open correctly in Excel. CONFLICT WITH BRIEF: the roadmap only plans SIS sync *read*. Registrars will expect final grades to be *written* to the UoZ / Cihan SIS after finalisation; without it, the Excel file becomes the integration.

---

## 13. Gradebook settings and preferences

- **Course gradebook settings** (`public/grade/edit/settings/`, table `grade_settings`): min/max to use, display type, decimals, aggregation position (totals first or last), hidden-total behaviour, user report columns, overview report options.
- **Report preferences** per teacher: quick grading, show averages, show ranges, show user picture, show activity icons, collapsed categories (stored in user preferences).
- **Site settings** (`public/admin/settings/grades.php`): graded roles (which roles appear in the gradebook), default aggregation and which aggregations are visible, forced category settings, grade history lifetime (`gradehistorylifetime`, default forever), unlimited grades (allow over 100%), point default and maximum, recover grades when a student is re-enrolled (`recovergradesdefault`).
- **Kani verdict: v1, reduced.** Keep: graded roles, letter schemes, decimals, rounding policy, allow over-max (off), history retention (forever, not configurable). Most per-course display settings become fixed sensible defaults.

### Recover grades on re-enrolment

- **What:** if a student is unenrolled and re-enrolled, old grades can be restored from history.
- **Kani verdict: v1, simplified.** Kani should never delete grades on unenrolment; it should end the enrolment and keep grades.

---

## 14. Advanced grading: rubrics and marking guides

- **What:** replace the simple "type a number" box with a structured form when grading assignments (and forum whole-forum grading).
  - **Rubric** (`public/grade/grading/form/rubric/`): rows are criteria, columns are levels with points. The marker clicks one level per criterion; the grade is the sum scaled to the activity max. Options: sort levels ascending/descending, lock zero points (minimum score is the rubric minimum), let students preview the rubric, show level points to markers / students, allow per-criterion remarks, show remarks to students.
  - **Marking guide** (`public/grade/grading/form/guide/`): criteria with a max score each; the marker types a score and comment per criterion, and can insert frequently used comments. Options: show guide to students, show marker / student criterion descriptions, show marks per criterion to students.
- **Lifecycle:** draft or ready; once used for grading, editing asks whether to regrade. Forms can be **published as shared templates** and copied into other activities (`moodle/grade:sharegradingforms`, `managesharedforms`).
- **Who:** teachers build; students view; markers fill in.
- **Component:** `public/grade/grading/` (tables `grading_areas`, `grading_definitions`, `grading_instances`, `gradingform_*`).
- **Kani verdict: later (first post-v1 item).** Not in the brief's v1, and few lecturers in the region use rubrics today. But the paid AI essay-grading helper produces much better, explainable suggestions against a rubric, so plan the data model in v1 and ship rubrics in the release that ships AI grading. Marking guide: later, after rubric.

---

## 15. Scales

- **What:** named word lists used instead of numbers, e.g. "Not yet, Competent, Excellent". Site-wide (standard) or course scales. A scale in use cannot be edited. Default site scale: "Separate and Connected ways of knowing".
- **Used by:** grade items (grade type Scale), ratings, outcomes, competency frameworks.
- **Component:** `public/grade/edit/scale/`, `public/lib/grade/grade_scale.php`, table `scale` (values stored as one comma-separated text field).
- **Kani verdict: later, except a built-in Pass/Fail type in v1.** Iraqi university grading is numeric; Pass/Fail is needed for practicals and graduation projects in some colleges.

## 16. Outcomes

- **What:** learning outcome statements ("Can design a relational schema") rated with a scale for each student on chosen activities. Site-wide (standard) or course outcomes; import/export CSV; each outcome becomes an extra grade item per activity. New in 5.3: outcomes without a scale, attached to activities only as labels (`grade_outcomes_modules`).
- **Who:** teachers, quality assurance staff.
- **Component:** `public/grade/edit/outcome/`, `public/lib/grade/grade_outcome.php`, site setting *Enable outcomes* (off by default).
- **Kani verdict: never in this form.** Little-used and replaced in Moodle by competencies. If programme learning outcome (PLO) mapping for accreditation is needed, build it once as part of a later competencies feature.

## 17. Ratings

- **What:** users rate posts or entries with a scale or points in forums, glossaries and databases. The ratings for a user are combined (average, count, maximum, minimum, sum: `RATING_AGGREGATE_*` in `public/rating/lib.php`) into a grade item.
- **Options:** aggregate type, scale or max points, restrict ratings to items posted in a date range, capabilities (rate, view own, view all, view any).
- **Component:** `public/rating/`, table `rating` (polymorphic: `contextid` + `component` + `ratingarea` + `itemid`).
- **Kani verdict: later.** The brief has "simple discussions"; graded discussions can come later. If built, a single "discussion participation grade" by the teacher is more useful than peer ratings.

---

## 18. Competencies and learning plans

Enabled by default from Moodle 3.1. Core API in `public/competency/`; UI in `public/admin/tool/lp/`; reports in `public/report/competency/`.

| Feature | What it does | Who | Kani |
| --- | --- | --- | --- |
| **Competency frameworks** | A tree of competencies (e.g. a national nursing standard). Each level has a taxonomy name (competency, skill, outcome, indicator, domain...). A scale with "proficient" levels and a default level. Frameworks live in a context (site or category) | Admin, QA | later |
| **Competency rules** | A parent becomes complete automatically when all children are complete (`competency_rule_all`) or when children reach enough points (`competency_rule_points`); outcome: attach evidence, recommend, or mark complete | Admin | later |
| **Related competencies, cross-references** | Link competencies across frameworks | Admin | never |
| **Course competencies** | Link competencies to a course; on course completion attach evidence, recommend or complete | Teacher | later |
| **Activity competencies** | Link competencies to activities; on activity completion do the same; optional "override grade" | Teacher | later |
| **Rate competency in course** | Teacher rates each student per competency; optional "push ratings to plans" per course | Teacher | later |
| **Learning plan templates** | A set of competencies with a due date, assigned to cohorts so every student in the cohort gets a plan | Admin | later |
| **Learning plans** | Per-student plan: draft, waiting for review, in review, active, complete; reviewers; due date | Student, tutor | later |
| **User competency review** | Request review, review, rate; evidence log of every action | Tutor | later |
| **Evidence of prior learning** | Student uploads files/links as evidence and links them to competencies | Student | later |
| **Competency breakdown report** | Per course: each student's proficiency per competency | Teacher | later |
| **Migrate frameworks** (`tool_lpmigrate`) | Move course and activity links from an old framework version to a new one | Admin | never |
| **Import/export framework CSV** (`tool_lpimportcsv`) | Load a framework from a CSV file | Admin | later (with frameworks) |
| **Learning plans block** (`block_lp`) | Dashboard list of plans to review | Student, tutor | never |

- **Kani verdict overall: later**, matching the brief's "Not in version 1: competencies". Note: accreditation bodies increasingly ask for programme learning outcome (PLO) attainment reports; that is the use case that would justify a slimmed competency feature (framework + course/activity mapping + attainment report), not personal learning plans.

## 19. Badges

Component: `public/badges/`, `public/lib/badgeslib.php`.

| Feature | What it does | Kani |
| --- | --- | --- |
| **Site and course badges** | Image, name, description, issuer name/URL/contact, version, language, image caption | later |
| **Criteria** | Manual by role, activity completion, course completion, completing a set of courses, profile completion, earning other badges, cohort membership, competencies; combined with ALL or ANY (`BADGE_CRITERIA_TYPE_*`) | later |
| **Expiry** | Fixed date or relative period after issue | later |
| **Status** | Inactive, active, locked (cannot change criteria after issuing), archived | later |
| **Award message** | Email subject/body with placeholders, optional baked badge attachment, notify badge creator (never, always, daily, weekly, monthly digest) | later |
| **Recipients and revoke** | List of earners; manual award and revoke | later |
| **Endorsement, alignment, related badges** | Open Badges 2 metadata: third-party endorsement, alignment to external frameworks, links between badges | never |
| **Open Badges assertion** | Each issued badge has a public verification URL and JSON (OB 2.0/2.1; `achievement_credential` class from 5.2 moves towards OB 3.0) | later |
| **Backpacks** | Connect to an external backpack (e.g. Canvas Credentials/Badgr) with OAuth2, push badges, show external badges on the profile | never (initially) |
| **My badges / profile** | Students see, download and share their badges | later |

- **Kani verdict overall: later**, matching the brief. Low effort to add a simple "course completion certificate badge" later; the backpack/OAuth integration is the expensive part and has little demand in the region.

---

## 20. Features notorious for confusing users

| Problem | Where in Moodle | What Kani should do |
| --- | --- | --- |
| **Natural vs weighted mean.** Natural adds points, so a 10-mark quiz and a 60-mark exam have 1:6 weight unless overridden. Overriding one weight re-balances the others. Totals stay "out of 150" | `GRADE_AGGREGATE_SUM`, `weightoverride`, `aggregationcoef2` | Two clear modes; always show weight % and points; course total out of course max |
| **Weights change per student** when "Exclude empty grades" is on | `aggregateonlygraded`, `grade_grades.aggregationweight` | Running total vs final total, labelled |
| **Stale totals / "Recalculating grades"** | `needsupdate`, `grade_regrade_final_grades()` | Queue recompute on every change; show last computed time |
| **Override sticks forever.** Once overridden, later activity regrades are ignored and nobody notices | `grade_grades.overridden` | Show both values and a warning when the activity mark changes under an override |
| **Two release switches** (gradebook hidden vs assignment workflow) | `grade_items.hidden`, `assign_user_flags.workflowstate` | One release state |
| **Hidden items and totals** differ for teacher and student | `hidetotalifhiddenitems` | Student total = released items only, labelled |
| **Changing max grade** rescales or not; min/max to use setting | `minmaxtouse`, `rawgrademax` | Forced explicit choice, logged |
| **Drop lowest with unequal maxima** gives unexpected results | `droplow` | Only allow when maxima match |
| **Scales in totals** count as position numbers | `grade_includescalesinaggregation` | Pass/Fail never enters numeric totals |
| **Calculation errors** block the whole course | `calculation`, `needsupdate` | Formulas later, validated on save |
| **Category and course total overrides** freeze totals | `grade_overridecat` | Not allowed; use adjustment item |
| **Upgrade "freeze" warnings** (penalties in 5.3) | `gradebook_calculations_freeze_*` | Version calculation rules per course |

## 21. What the community keeps asking for

From long-running Moodle tracker and forum themes (general knowledge, not measured here; verify before quoting numbers):

- Late penalties built in (finally delivered in 5.0 after years of plugins).
- Multiple markers / double marking with agreed grade (delivered in 5.x for assignments).
- A simpler gradebook setup screen and plain-language weights.
- Faster grader report for large courses.
- Grade release per item with a date for all activity types, consistent with assignment workflow.
- Bulk actions: release all, lock all, export for SIS in a fixed format.
- Reason field and approval workflow for grade changes.
- Better mobile view of grades for students.

Each of these is a Kani v1 opportunity except multiple markers (later).

---

## 22. Summary table

| Feature | Verdict | Note |
| --- | --- | --- |
| Grade items (value, max, pass mark) | v1 | Core |
| Manual grade items | v1 | Paper exams, attendance |
| Activity grades flowing in (assign, quiz) | v1 | Single source of raw mark |
| Multiple grade items per activity | later | Quiz multi-grade, forum |
| Multiplicator / offset | never | Replace with logged "curve" action |
| Display types and decimals | v1 | Reduced set |
| Categories (max 2 levels) | v1 | |
| Weighted percentage aggregation | v1 | 40/60 model |
| Natural (points) aggregation | v1 | With always-visible weights |
| Mean (equal weights) | v1 | Special case of weighted |
| Simple weighted mean, mean with extra credit, median, mode | never | Rare, confusing |
| Lowest / highest grade | later | Highest helps resits |
| Extra credit | later | Cap at max |
| Drop lowest / keep highest | later | Equal maxima only |
| Exclude empty grades | v1 | As running vs final total |
| Weight overrides | v1 | Redesigned |
| Min/max to use setting | never | Explicit rescale choice |
| Calculations (formulas) | later | Validated, limited |
| Hide / hidden until (release) | v1 | One release state |
| Assignment marking workflow release | v1 | Merged with gradebook release |
| Lock / lock after | v1 | Plus finalise and approval |
| Finalise, committee approval, resit round, decision marks | v1 | CONFLICT WITH BRIEF: not listed but registrars need it |
| Override | v1 | Mandatory reason |
| Exclude grade | v1 | With reason |
| Category/course total override | never | Use adjustment item |
| Grade feedback | v1 | Text |
| Regrade / needsupdate | v1 | Queued recompute, versioned rules |
| Late penalties | v1 | Explicit penalty row |
| Grade letters | v1 | University schemes, localised names, rounding policy |
| Grader report | v1 | Performance critical |
| User report, overview / my grades | v1 | |
| Single view | v1 | |
| Grade history report | v1 | From append-only audit |
| Grade summary report | later | |
| Outcomes report | never | |
| Import CSV / paste / Excel | v1 | Match by student number |
| Import XML / by URL | never | SIS sync instead |
| Export Excel | v1 | Registrar template |
| Export ODS / CSV | v1 | Cheap once Excel exists |
| Export XML, grade publishing keys | never | SIS push instead |
| SIS grade write-back | v1 | CONFLICT WITH BRIEF: roadmap says read only |
| Gradebook settings, report preferences | v1 | Reduced |
| Recover grades on re-enrol | v1 | Never delete grades |
| Rubrics | later | First after v1; needed by AI grading |
| Marking guide | later | After rubric |
| Shared grading form templates | later | With rubrics |
| Scales | later | Built-in Pass/Fail only in v1 |
| Outcomes | never | Use competencies later |
| Ratings | later | With graded discussions |
| Competency frameworks, course/activity competencies | later | PLO attainment for accreditation |
| Learning plans, templates, evidence of prior learning | later | Low demand |
| tool_lpmigrate, block_lp, related competencies | never | |
| Badges (site/course, criteria, expiry, award) | later | |
| Open Badges assertions | later | |
| Backpacks, endorsements, alignments | never | |
