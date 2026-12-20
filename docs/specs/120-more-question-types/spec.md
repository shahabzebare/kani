# More question types

Spec ID: 120 | Status: Draft | Version scope: later | Depends on: 030 (question bank, grader contract, versions, content JSON), 031 (Moodle XML import and export), 032 (quiz slots), 033 (attempt state, `presentation`), 034 (grading, regrade), 011 (files, media, KaTeX), 102 (statistics: random guess score, response classes)

## Summary

Adds ten Moodle question types to Kani's question bank: Cloze (embedded answers), select missing words, drag and drop into text, drag and drop onto image, drag and drop markers, calculated, simple calculated, calculated multichoice, random short-answer matching and ordering. Each type is a content JSON shape in `question_versions.content` with a pure grader class, so no new tables are needed. The specification fixes exact grading rules, validation, phone-friendly interaction (tap to place, never drag-only), right-to-left behaviour and Moodle XML import and export, so that every Moodle XML file a university brings imports without "unsupported" rows.

Why later: kani-mapping.md and features 04 put these types in "later" (030 section 12 and 031 FR-014 list them as unsupported in v1). Cloze is the most urgent because it appears in most Moodle XML exports from the region's universities (features 04: "imported often"); ordering and select missing words are cheap. Suggested order after v1: Cloze, select missing words, ordering, drag into text, calculated family, random short-answer matching, drag onto image, drag markers. Build all of them before full .mbz course import (later item 9).

## Users and roles

| Role | Scope | What they do |
| --- | --- | --- |
| teacher | course | Creates, edits, previews, imports and exports questions of these types (030 permissions apply unchanged) |
| assistant | course | Preview; edit only if `assistants_can_edit_questions` (030) |
| student | own | Answers these questions in attempts (033) on phones and lab computers |
| org_manager, org_viewer | org unit | Read-only preview (030) |
| site_admin | site | Everything; may disable individual types site-wide |
| registrar, guest | none | No access |

## User stories

### US-1 Write a Cloze question (P1)
As a teacher, I want to write a paragraph with embedded gaps of different kinds so that one question tests several facts.

Acceptance scenarios:
1. Given the question text `The capital of the Kurdistan Region is {1:SA:=Erbil#Correct~=أربيل} and its population is about {2:NM:=1500000:100000} people. Choose: {1:MC:Duhok~=Erbil~Zakho}`, When the teacher saves, Then a `cloze` version is stored with 3 sub-questions: k1 short answer (mark 1, answers "Erbil" 100% feedback "Correct", "أربيل" 100%), k2 numerical (mark 2, 1500000 +/- 100000, 100%), k3 single choice dropdown (mark 1, "Erbil" 100%), and default mark 4 (sum of sub-question marks).
2. Given a sub-question `{1:MC:Duhok~Zakho}` with no correct choice, When saving, Then it is rejected with "Gap 1: one choice must be worth 100%".
3. Given `{1:SA:%150%Erbil}`, When saving, Then it is rejected with "Gap 1: percentages must be between -100 and 100".
4. Given text with no gap, Then saving is rejected with "Add at least one gap, for example {1:SA:=answer}".
5. Given the editor, When the teacher opens "Gap builder", Then each gap can be edited in a form (type, mark, answers, fractions, feedback), and the source syntax updates; both views stay in sync.

### US-2 Cloze grading (P1)
As a student, I want each gap marked separately so that partial knowledge earns partial marks.

Acceptance scenarios:
1. Given a Cloze with gaps of marks 1, 2 and 1, When a student answers gap 1 right (fraction 1), gap 2 wrong (0) and gap 3 with a 50% choice, Then the fraction is (1 x 1 + 0 x 2 + 0.5 x 1) / 4 = 0.375.
2. Given a short answer gap with answer "أربيل" and normalisation `standard` (030 section 5.2), When the student types "اربيل", Then the gap is right.
3. Given a numerical gap 1500000 +/- 100000, When the student types "١٥٠٠٠٠٠" (Eastern Arabic digits), Then it parses as 1500000 and is right.
4. Given a student filled only gap 1, Then the question is "partially answered" in the attempt summary and is graded with unanswered gaps as 0.

### US-3 Select missing words and drag into text (P1)
As a teacher, I want gaps filled from lists so that students cannot misspell answers.

Acceptance scenarios:
1. Given select missing words text `Water boils at [[1]] at sea level and freezes at [[2]].` with choices 1 "100 °C" (group A), 2 "0 °C" (group A), 3 "50 °C" (group A), When a student picks "100 °C" for gap 1 and "50 °C" for gap 2, Then the fraction is 1/2 = 0.5.
2. Given drag into text with choice "H2O" marked unlimited and used in two gaps, When saving, Then it is accepted; if "H2O" is not unlimited and used in two gaps, saving is rejected with "Choice 1 is used in more than one gap; mark it as unlimited".
3. Given two choices with the same text "0 °C" in the same group, When saving, Then it is rejected with "Choices 2 and 4 have the same text in group A".
4. Given a phone in drag into text, When the student taps a gap, Then a list of the group's remaining choices opens and tapping one fills the gap; tapping a filled gap offers "Remove".

### US-4 Drag and drop onto an image (P2)
As an anatomy or geography lecturer, I want students to place labels on a picture so that I can test locations.

Acceptance scenarios:
1. Given a background map image 1200 x 800 px and drop zones at (25.00%, 40.00%) "Duhok" and (60.50%, 72.25%) "Sulaymaniyah", When a student places "Duhok" in zone 1 and "Erbil" in zone 2, Then the fraction is 1/2 = 0.5.
2. Given the student uses a 360 px wide phone, Then the image scales to the screen and zones keep their percentage positions.
3. Given an interface language with right-to-left direction, Then the image and zone positions are NOT mirrored; only the label list and controls follow RTL.

### US-5 Drag markers onto regions (P2)
As a teacher, I want students to place markers on regions of a diagram so that I can test where things are, not just names.

Acceptance scenarios:
1. Given 3 regions (circle "50.0,40.0;8.0" for "Heart", rectangle "20.0,10.0;15.0,10.0" for "Lung", polygon for "Liver") and markers each allowed once, When a student places "Heart" inside the circle, "Lung" inside the rectangle and "Liver" outside the polygon, Then the fraction is 2/3 = 0.6667.
2. Given marker "Rib" is allowed 3 times and 2 regions need "Rib", When the student places 3 "Rib" markers, 2 of them in the right regions, Then the fraction is 2 / max(2, 3) = 0.6667 (extra markers reduce the mark).
3. Given two overlapping regions both needing "Rib" and the student places 2 markers in the overlap, Then both regions count as hit (an optimal assignment of markers to regions is used).

### US-6 Calculated question with random values (P1)
As an engineering lecturer, I want each student to get different numbers so that answers cannot be copied.

Acceptance scenarios:
1. Given text "A car travels {d} km in {t} hours. Average speed in km/h?", answer formula `{d}/{t}`, tolerance 0.01 relative, display 2 decimals, wildcards d uniform 100 to 500 with 0 decimals and t uniform 2 to 8 with 1 decimal, 20 generated items, When saving, Then the version stores 20 items such as item 7 = {d: 342, t: 4.5}, each with its computed answer (76.0).
2. Given item 7 is assigned to a student, When the student answers 76.5, Then the accepted interval is [76.0 - 0.76, 76.0 + 0.76] = [75.24, 76.76] and the answer is right.
3. Given the formula `{d}/{t}` and an item with t = 0, When generating, Then the item is rejected and regenerated, and if no valid item is found after 1,000 tries, saving fails with "The formula has no valid value for wildcard ranges".
4. Given the formula `system('ls')`, When saving, Then it is rejected with "Unknown function system".
5. Given display "2 decimals" and nominal tolerance 0.001, Then the editor warns "Students who type the shown answer (rounded to 2 decimals) may be marked wrong: tolerance is smaller than half of 0.01."

### US-7 Calculated multichoice (P2)
As a teacher, I want choices computed from formulas so that the right choice changes per student.

Acceptance scenarios:
1. Given choices `{={a}+{b}}` (100%), `{={a}-{b}}` (0%), `{={a}*{b}}` (0%) and item {a: 3, b: 5}, Then the student sees choices "8", "-2", "15" and choosing "8" gives fraction 1.
2. Given an item where two choices compute to the same value, When generating, Then that item is rejected ("Choices 1 and 3 give the same value 8 for item 12").

### US-8 Ordering (P1)
As a history or programming lecturer, I want students to put items in the right order.

Acceptance scenarios:
1. Given correct order A, B, C, D, E and the student answers B, A, C, D, E, Then the fraction is: all or nothing 0; absolute position 0.6; next item excluding last 0.5; next item including last 0.6; one previous and next 0.5; all previous and next 0.9; longest ordered subset 0.8; longest contiguous subset 0.8; relative to correct position 0.9.
2. Given the student answers E, D, C, B, A, Then absolute position gives 0.2 and relative to correct position gives 0.4; the other methods give 0.
3. Given the student never moved an item, When the attempt is submitted, Then the question is "Not answered" with fraction 0 (not graded on the random starting order).
4. Given "select 4 of 7 items, contiguous", Then each attempt shows 4 consecutive items of the authored order, shuffled, and grading uses those 4 only.
5. Given a phone, Then each item has "Move up" and "Move down" buttons as well as a drag handle.

### US-9 Random short-answer matching (P2)
As a teacher with a category of 40 short-answer questions, I want a matching question that draws 5 of them per student.

Acceptance scenarios:
1. Given category "Vocabulary" with 40 ready short-answer questions and "choose 5", When an attempt is built, Then 5 questions are drawn, their texts become stems and each question's best answer (the first answer with fraction 1) becomes the right choice; the dropdown lists the 5 answers shuffled.
2. Given a short-answer question whose only full-mark answer is "*", Then it is not eligible.
3. Given only 4 eligible questions, Then the quiz readiness check (032) fails with "Random matching 'Vocabulary': needs 5 short-answer questions, 4 available".
4. Given two drawn questions with the same best answer "Erbil", Then the dropdown shows "Erbil" once and both stems accept it.

### US-10 Import from Moodle without losses (P1)
As a teacher moving from Moodle, I want these types imported from Moodle XML so that my old exams work.

Acceptance scenarios:
1. Given a Moodle XML file with 8 multianswer, 4 calculated, 1 ddwtos and 2 ordering questions, When imported (031), Then all 15 are status `ok` or `warning` and none `unsupported`.
2. Given a Moodle `ordering` question without `<selecttype>` in the XML, Then Kani imports it as "select all, absolute position" and adds a warning that Moodle's importer would have used "random 6, relative" defaults.
3. Given a Moodle calculated question with a shared (category-level) dataset, Then it imports with the dataset copied as private items and a warning "Shared wildcard {x} copied into the question".
4. Given export of any of the 10 types to Moodle XML, When re-imported into Moodle 5.3, Then the question has the same grading.

## Functional requirements

### Common
- FR-001: The 030 type list MUST be extended with `cloze`, `select_missing_words`, `drag_text`, `drag_image`, `drag_markers`, `calculated`, `calculated_simple`, `calculated_multi`, `random_sa_matching`, `ordering`. Each MUST have a content DTO, a student-view DTO without answers (033 FR-031), a grader implementing the 030 FR-110 contract plus `randomGuessScore` and `responseClasses` (102), and Moodle XML import and export (031).
- FR-002: Every choice, gap, drop zone, drag item, sub-question and ordering item MUST have a stable 8-character id (030 FR-113) kept across versions, so regrade maps by id.
  - Moodle: drag/gap choices are numbered by position (`[[1]]`, `_choiceorder1`, `p1`), and `validate_can_regrade_with_other_version()` refuses regrade when counts change.
- FR-003: A site setting `questions.enabled_types` MUST list enabled types (default all); disabled types MUST NOT be creatable but existing questions keep working and importing them gives a warning.
- FR-004: Interaction MUST never depend on drag alone: every drag type MUST support tap-to-select-then-tap-to-place and keyboard (Tab, Enter, arrow keys), and announce placements to screen readers.
  - Moodle: drag types offer keyboard support but docs advise against drag and drop for big cohorts (docs-findings: "Avoid drag-and-drop ... for big cohorts").
- FR-005: Rich text inside choices and labels MUST follow 030 FR-029 sanitising; drag item labels MUST allow only `b, i, u, sub, sup, span[dir|lang], br` and KaTeX delimiters.
  - Moodle: `edit_ddimageortext_form::validation()` allows `<br><sub><sup><b><i><strong><em><span>` for word drags; gapselect `get_illegal_tag_error()`.

### Cloze
- FR-010: The editor MUST accept Moodle Cloze syntax `{mark:TYPE:alternatives}` where TYPE is one of SHORTANSWER/SA/MW, SHORTANSWER_C/SAC/MWC (case-sensitive), NUMERICAL/NM, MULTICHOICE/MC (dropdown), MULTICHOICE_V/MCV (vertical), MULTICHOICE_H/MCH (horizontal), the shuffled forms MCS/MCVS/MCHS, and MULTIRESPONSE/MR, MRH, MRS, MRHS. Mark defaults to 1. Alternatives are separated by `~`; `=` marks 100%; `%n%` gives n percent (decimal point or comma); `#` starts feedback; `\}`, `\#`, `\~` escape; a `#` directly after `&` is part of an HTML entity, not feedback.
  - Moodle: `qtype_multianswer_extract_question()` and constants `ANSWER_REGEX`, `ANSWER_ALTERNATIVE_REGEX`, `ANSWER_TYPE_DEF_REGEX` (`public/question/type/multianswer/questiontype.php`). Kani differs: Moodle unescapes only `\}` and `\#` and leaves `\~` with its backslash; Kani unescapes all three.
- FR-011: On save the text MUST be parsed into structured sub-questions stored in `content.gaps` with ids, and the question text MUST keep placeholders `{{gap:ID}}`; the editor MUST regenerate the Moodle syntax for display and export.
  - Moodle: replaces each gap with `{#n}` and stores sub-questions as separate `question` rows with `parent` and a comma list in `question_multianswer.sequence` (database research 04 smell 4).
- FR-012: Validation per gap: percent between -100 and 100; at least one alternative; single-choice gaps at least 2 alternatives and one at 100%; short-answer and numerical gaps at least one alternative at 100%; multi-response at least one positive alternative; numerical alternatives MUST parse as numbers (with optional `:tolerance`) or be `*`; gap mark between 0.001 and 100; at most 50 gaps.
  - Moodle: `qtype_multianswer_validate_question()` (`fractionsnomax`, `notenoughanswers`, `answermustbenumberorstar`); no percentage range check, so `%150%` stores fraction 1.5.
- FR-013: Multi-response gaps MUST normalise positive fractions to sum to 1; when no alternative had an explicit `%n%`, each wrong alternative MUST get `-1 / (number of correct alternatives)`.
  - Moodle: the same rule at the end of `qtype_multianswer_extract_question()`.
- FR-014: Default mark of the question MUST be the sum of gap marks; the teacher MAY change it (the gap weights stay relative).
- FR-015: Grading: fraction = sum over gaps of (gap fraction x gap mark) / sum of gap marks; an unanswered gap counts 0; gap graders are the 030 graders for short answer (with the question's normalisation level), numerical (030 section 5.4 parsing), single choice and multi choice (partial scoring).
  - Moodle: `qtype_multianswer_question::grade_response()`.
- FR-016: The question is complete when every gap is answered and gradable when at least one gap is answered.
  - Moodle: `is_complete_response()` (all), `is_gradable_response()` (any).
- FR-017: Numerical gaps MUST use Kani's number parser (030 section 5.4: Eastern Arabic and Persian digits, Arabic decimal separator, comma rejected).
  - Kani differs: Moodle's `NUMBER_REGEX` in Cloze accepts "," as a decimal point, unlike the numerical type.
- FR-018: Short-answer gaps in a question MUST use one normalisation level set on the question (default `standard`), and SAC gaps MUST be case-sensitive.

### Select missing words and drag into text
- FR-020: Question text MUST contain gaps `[[n]]` where n is the 1-based number of a choice in the authored list; the choice placed there is the right answer for that gap. Choices have text, group (1 to 8, shown as A to H) and, for drag into text, `unlimited` (may be placed in several gaps).
  - Moodle: `qtype_gapselect`/`qtype_ddwtos`; `get_maximum_choice_group_number()` = 8; slot regex `/\[\[[^]]*?\]\]/`.
- FR-021: Validation: at least one gap; every gap number refers to a non-empty choice; in drag into text a choice used in more than one gap MUST be unlimited; two choices in the same group MUST NOT have the same normalised text; at most 100 choices and 100 gaps.
  - Moodle: `validate_slots()` (`errornoslots`, `errorblankchoice`, `errormissingchoice`), `extra_slot_validation()` (`errorlimitedchoice`). Kani adds the duplicate-text rule because Moodle grades by choice identity (`get_right_choice_for()`), so a student who picks an identical-looking duplicate is marked wrong.
- FR-022: Each gap offers the choices of the right choice's group; with shuffle on, the order of each group's choices is shuffled per attempt (stored in `presentation`).
  - Moodle: `start_attempt()` stores `_choiceorder{group}`.
- FR-023: Grading: fraction = (gaps with the right choice) / (number of gaps). Complete when every gap is filled; gradable when any gap is filled.
  - Moodle: `get_num_parts_right()`, `grade_response()`, `is_complete_response()`, `is_gradable_response()`.
- FR-024: Blank choices in the editor MUST be removed on save and gap numbers renumbered in the text.
  - Moodle: `save_question_options()` renumbers `[[n]]`.
- FR-025: In drag into text a limited choice placed in one gap MUST disappear from the pool until removed.

### Drag and drop onto image
- FR-030: Content MUST hold a background image (media id, natural width and height in pixels, JPEG/PNG/WebP/SVG-sanitised, max 5 MB, max 4,000 px per side), drag items (text label or image, group 1 to 8, unlimited flag) and drop zones (x and y of the zone's top-left corner as percentages of the image, 0 to 100 with 2 decimals, optional label for accessibility, right drag item id).
  - Moodle: `qtype_ddimageortext_drops` stores `xleft`, `ytop` as integer pixels; no size limit on the background (`maxbytes` 0 in `edit_ddtoimage_form_base.php`). Kani differs: percentages, so the image scales on phones.
- FR-031: Validation: background required; at least one drop zone with a drag item; at least one drag item; a limited drag item MUST NOT be the right item of two zones; image drag items need an image; at most 50 zones and 50 drag items.
  - Moodle: `edit_ddimageortext_form::validation()` (`formerror_nobgimage`, `formerror_multipledraginstance`, `formerror_droprequired`, `formerror_dragrequired`).
- FR-032: Grading and completeness MUST be as FR-023 with zones in place of gaps; a zone accepts any item of its right item's group.
- FR-033: Random guess score MUST be mean over zones of 1 / (items in the zone's group), or null if any item in a used group is unlimited.
  - Moodle: `qtype_ddimageortext_question_base::get_random_guess_score()`.

### Drag and drop markers
- FR-040: Content MUST hold a background image (as FR-030), markers (label, number allowed 1 to 6 or unlimited) and regions (shape `circle` "cx,cy;r", `rectangle` "x,y;w,h" or `polygon` "x1,y1;x2,y2;..." with at least 3 distinct points, all in image percentages with up to 2 decimals; and the marker that belongs there). Options: show misplaced markers in review, shuffle markers.
  - Moodle: `qtype_ddmarker_shape_circle`, `_rectangle`, `_polygon` (`shapes.php`) with whole positive pixel numbers; errors `polygonmusthaveatleastthreepoints`, `repeatedpoint`, `onlyusewholepositivenumbers`; `noofdrags` 0 (infinite) or 1 to 6.
- FR-041: A marker position MUST be stored as image percentages with 2 decimals; a hit is inclusive (on the circle edge, the rectangle edge, or a polygon edge counts as inside).
  - Moodle: circle `distance <= radius`; rectangle inclusive bounding box; polygon crossing-number test.
- FR-042: Grading: let H be the largest number of regions that can each be matched to a distinct placed marker of the right label lying inside it (maximum bipartite matching); fraction = H / max(number of regions, number of markers placed).
  - Moodle: `get_num_parts_right()` uses divisor `max(count($this->rightchoices), total_number_of_items_dragged())` but `choose_hits()` assigns hits greedily after sorting by hit count, which can under-count overlapping regions. Kani differs: optimal matching.
- FR-043: Complete and gradable when at least one marker is placed; random guess score null.
  - Moodle: `get_validation_error()` "pleasedragatleastonemarker"; `get_random_guess_score()` returns null.

### Calculated family
- FR-050: Wildcards MUST be written `{name}` where name starts with a letter and contains letters, digits, `_` or `-` (no spaces; Moodle allows spaces); formulas in text MUST be written `{=expression}`.
  - Moodle: `qtype_calculated::PLACEHOLDER_REGEX_PART` `[[:alpha:]][[:alpha:][:digit:]\-_\s]*`, `FORMULAS_IN_TEXT_REGEX`.
- FR-051: Formulas MUST be evaluated by Kani's own expression parser (no `eval`), supporting numbers with `e` exponent, wildcards, `+ - * / %`, `**` and `^` as power, parentheses, unary minus, comparison and `?:`, and the functions abs, acos, acosh, asin, asinh, atan, atanh, atan2, ceil, cos, cosh, deg2rad, exp, expm1, floor, fmod, log (1 or 2 arguments), log10, log1p, max, min, pi, pow, rad2deg, round (1 or 2 arguments), sin, sinh, sqrt, tan, tanh. Unknown names MUST be rejected at save with the function name.
  - Moodle: `qtype_calculated_find_formula_errors()` filters by regex and then runs PHP `eval()` (`qtype_calculated_variable_substituter::calculate_raw()`, MDL-46148). Kani differs: no eval; `^` means power (in Moodle `^` is rejected as bitwise XOR); bindec, decbin, decoct, octdec, is_nan, is_finite, is_infinite are dropped (rare; import warns).
- FR-052: Each wildcard MUST have a distribution (`uniform` or `log_uniform`), minimum, maximum (minimum < maximum; both > 0 for log-uniform) and decimals (0 to 10). Kani MUST generate between 1 and 100 items per question (default 20) at save time with a seeded generator and store them in the version content; items MUST be immutable with the version.
  - Moodle: `generate_dataset_item()` with `mt_rand()`, options string `uniform:min:max:decimals`, `MAX_DATASET_ITEMS` 100; items in `question_dataset_items`.
- FR-053: An item MUST be rejected (and regenerated) when any answer formula is not finite (division by zero, NaN, infinity) or, for calculated multichoice, when two choices give equal displayed values; after 1,000 failed tries the save MUST fail.
- FR-054: Answers: each answer is a formula, fraction, tolerance, tolerance type (`relative`, `nominal`, `geometric`), display format (`decimals` or `significant`) and display length (0 to 9). Grading MUST compare the student's parsed number with the unrounded computed value: relative [v - |v| t, v + |v| t]; nominal [v - t, v + t]; geometric [v / (1 + t), v (1 + t)] (swapped when v < 0). First matching answer wins; `*` matches any number.
  - Moodle: `qtype_numerical_answer::get_tolerance_interval()` (types 1 relative, 2 nominal, 3 geometric, plus a machine-epsilon pad); `calculate_all_expressions()` grades against the unrounded value while showing `qtype_calculated_calculate_answer()` rounding.
- FR-055: The editor MUST warn when an answer's tolerance interval is narrower than half the display rounding step at the first generated item (US-6 scenario 5).
- FR-056: Units MUST follow 030 numerical units (mode none or optional).
- FR-057: At attempt build, the item MUST be chosen so that a student's attempts at the same question use different items while items remain (lowest-use first, then random), and stored in `presentation.item`.
  - Moodle: `get_num_variants()` and the quiz variant selection; `get_variants_selection_seed()` with "synchronised" shared datasets.
- FR-058: `calculated_simple` is the same type with a simpler editor (wildcards found from the answer formula, one form for ranges and items); `calculated_multi` uses choices whose text may contain `{=...}` and grades as single choice or multi choice (030) with the computed texts.
- FR-059: Shared (category-level) wildcards are out of scope; import copies them into each question as private items with a warning.

### Random short-answer matching
- FR-060: Content MUST hold a category id, include subcategories flag and number to choose (2 to 20), plus matching feedback fields; the category MUST be in the same bank.
  - Moodle: `qtype_randomsamatch_options` (`choose`, `subcats`); `save_question_options()` requires `choose >= 2`.
- FR-061: Eligible questions: short-answer questions in the category (and subcategories if set) whose usable version (030 FR-050) has status `ready` and has at least one answer with fraction 1 that is not a pattern containing `*`. The right choice MUST be the first answer with fraction 1.
  - Moodle: `find_right_answer()` takes the first answer that is not "incorrect", so a 50% answer listed first becomes the right choice, and `*` answers can be chosen. Kani differs.
- FR-062: At attempt build, the system MUST draw `choose` eligible questions at random (CSPRNG), and store in `presentation` the drawn question version ids, stem texts snapshot, choice texts and right choice per stem, then grade as matching (030: correct stems / stems). Identical answer texts (after `standard` normalisation) MUST merge into one choice.
  - Moodle: `start_attempt()` stores `_stem_`, `_right_`, `_choice_`; merges only byte-identical answers (`array_search`).
- FR-063: Readiness (032) MUST fail when eligible questions are fewer than `choose`.
  - Moodle: `load_questions()` throws `notenoughtshortanswerquestions` at attempt start.
- FR-064: Random guess score MUST be 1 / (number of distinct choices), computed per attempt and averaged in statistics.
  - Moodle: `get_random_guess_score()` = `1 / choose`.

### Ordering
- FR-070: Content MUST hold 2 to 50 items (rich text, distinct after trimming and normalisation), layout (`vertical` or `horizontal`), selection (`all`, `random_subset`, `contiguous_subset`) with subset size (2 to number of items), grading method (one of 9, default `absolute_position`), show grading details in review (default on), numbering style (`none`, `abc`, `ABC`, `123`, `iii`, `III`, `abjad`).
  - Moodle: `qtype_ordering_question` constants `SELECT_ALL`/`SELECT_RANDOM`/`SELECT_CONTIGUOUS`, `MIN_SUBSET_ITEMS` 2, `GRADING_*`; `edit_ordering_form::validation()` duplicates check (`duplicatesnotallowed`) and minimum 2; an item "0" is ignored there because `if ($answer = trim($answer))` is falsy. Kani accepts "0".
- FR-071: At attempt build: choose the subset (random items keeping authored order, or a random contiguous run), store it as the correct order, and store a shuffled starting order that differs from the correct order when the subset has at least 2 items.
  - Moodle: `start_attempt()` (`array_rand`, `mt_rand` offset, `shuffle`); the shuffle may return the correct order.
- FR-072: The question MUST count as answered only after the student moves at least one item or presses "Keep this order"; an untouched question MUST grade as not answered with fraction 0.
  - Kani differs: Moodle's `is_complete_response()` and `is_gradable_response()` always return true, so an untouched question is graded on its random starting order and can earn marks for doing nothing.
- FR-073: Grading methods (n = subset size, C = correct order, R = response): see "Business rules" for exact formulas: `all_or_nothing`, `absolute_position`, `relative_next_exclude_last`, `relative_next_include_last`, `relative_one_previous_and_next`, `relative_all_previous_and_next`, `longest_ordered_subset`, `longest_contiguous_subset`, `relative_to_correct`.
  - Moodle: `grade_response()`, `get_next_answerids()`, `get_previous_and_next_answerids()`, `get_ordered_subset()`, `get_ordered_subsets()`.

### Statistics and response analysis (102)
- FR-080: Each type MUST implement `responseClasses` as in the table in "Business rules", and `randomGuessScore` as in 102.

### Import and export (031)
- FR-090: Moodle XML import MUST map each type as in "Moodle import mapping"; export MUST write Moodle 5.3-compatible XML (Cloze as syntax text; percentages; pixel coordinates computed from percentages and the image's natural size).
- FR-091: GIFT import of these types is out of scope (GIFT has no syntax for them); Aiken neither.

## Business rules and calculations

### Grading summary

| Type | Complete when | Gradable when | Fraction |
| --- | --- | --- | --- |
| cloze | every gap answered | any gap answered | sum(f_g x m_g) / sum(m_g) |
| select_missing_words, drag_text | every gap filled | any gap filled | right gaps / gaps |
| drag_image | every zone filled | any zone filled | right zones / zones |
| drag_markers | at least one marker placed | same | H / max(regions, markers placed) |
| calculated, calculated_simple | as numerical (030) | as numerical | fraction of first answer whose interval contains the value |
| calculated_multi | as single / multi choice | same | as single / multi choice |
| random_sa_matching | every stem has a choice | any stem | right stems / stems |
| ordering | moved or confirmed | same | per method below |

State thresholds and rounding follow 030 FR-111.

### Ordering formulas

| Method | Score | Max |
| --- | --- | --- |
| all_or_nothing | n if R = C, else 0 | n |
| absolute_position | number of positions i with R[i] = C[i] | n |
| relative_next_exclude_last | items x (not last in C) whose successor in R equals its successor in C | n - 1 |
| relative_next_include_last | as above, with "no successor" counted for the last item | n |
| relative_one_previous_and_next | for each item: 1 if its predecessor in R equals that in C (none counts), plus 1 for successor | 2n |
| relative_all_previous_and_next | for each item: size of (items before it in R intersect items before it in C) plus same for after | n(n - 1) |
| longest_ordered_subset | length of the longest subsequence of R in correct relative order (length 1 counts as 0) | n |
| longest_contiguous_subset | length of the longest run of R that is consecutive in C (length 1 counts as 0) | n |
| relative_to_correct | sum over items of max(0, (n - 1) - abs(position in R - position in C)) | n(n - 1) |

Fraction = score / max. Worked fixture (correct A B C D E):

| Response | AoN | Abs | NextEx | NextIn | 1PN | AllPN | LOS | LCS | Rel |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| A B C D E | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 |
| B A C D E | 0 | 0.6 | 0.5 | 0.6 | 0.5 | 0.9 | 0.8 | 0.8 | 0.9 |
| A C B D E | 0 | 0.6 | 0.25 | 0.4 | 0.4 | 0.9 | 0.8 | 0.6 | 0.9 |
| E D C B A | 0 | 0.2 | 0 | 0 | 0 | 0 | 0 | 0 | 0.4 |

### Calculated examples

| v | Type, t | Interval |
| --- | --- | --- |
| 9.81 | relative 0.01 | [9.7119, 9.9081] |
| 9.81 | nominal 0.05 | [9.76, 9.86] |
| 9.81 | geometric 0.1 | [8.9182, 10.791] |
| -4 | geometric 0.25 | [-5, -3.2] |

Display: decimals format = round to L decimals; significant format = L significant figures, scientific notation when the exponent is below -2 or above 4 (Moodle `qtype_calculated_calculate_answer()`).

### Cloze example
Gaps m = 1, 2, 1; fractions 1, 0, 0.5: (1 + 0 + 0.5) / 4 = 0.375. Random guess for two 4-choice single-choice gaps of mark 2 each with one 100% choice: (0.25 x 2 + 0.25 x 2) / 4 = 0.25 (Moodle computes 0.125, 102).

### Drag markers example
Regions 3, markers placed 4, matched 3: 3 / max(3, 4) = 0.75.

### Response classes (for 102)

| Type | Parts | Classes |
| --- | --- | --- |
| cloze | one per gap | the gap type's classes (030 / 102) |
| select_missing_words, drag_text, drag_image | one per gap or zone | each choice id; no response |
| drag_markers | one per region | hit by right marker; not hit |
| calculated family | one | each answer id; did not match; invalid; no response (texts not grouped, values differ per item) |
| random_sa_matching | one per drawn question version | each choice text; no response |
| ordering | one per item | position placed (1..n); not answered |

### Content JSON (each has `"schema": 1`; ids are 8-character base32)

cloze:
```json
{"schema":1,"normalisation":"standard","source":"The capital is {1:SA:=Erbil~=أربيل} ...",
 "text":"<p>The capital is {{gap:g1a2b3c4}} ...</p>",
 "gaps":[{"id":"g1a2b3c4","kind":"short_answer","mark":"1","case_sensitive":false,
          "answers":[{"id":"a1","text":"Erbil","fraction":"1.0000000","feedback":"Correct"}]},
         {"id":"g5d6e7f8","kind":"numerical","mark":"2","answers":[{"id":"n1","value":"1500000","tolerance":"100000","fraction":"1.0000000","feedback":""}]},
         {"id":"g9h0j1k2","kind":"single_choice","mark":"1","display":"dropdown","shuffle":false,
          "choices":[{"id":"c1","text":"Duhok","fraction":"0.0000000","feedback":""}]}]}
```
`kind` in (`short_answer`, `numerical`, `single_choice`, `multi_choice`); `display` in (`dropdown`, `vertical`, `horizontal`).

select_missing_words and drag_text:
```json
{"schema":1,"text":"<p>Water boils at [[1]] ...</p>","shuffle":true,
 "choices":[{"id":"k1","text":"100 °C","group":1,"unlimited":false}],
 "feedback":{"correct":"","partial":"","incorrect":""},"show_num_correct":false}
```
(`unlimited` only for drag_text.)

drag_image:
```json
{"schema":1,"background":{"media":"uuid","width":1200,"height":800},"shuffle":true,
 "items":[{"id":"d1","kind":"text","label":"Duhok","media":null,"group":1,"unlimited":false}],
 "zones":[{"id":"z1","x":"25.00","y":"40.00","label":"North-west city","item":"d1"}]}
```

drag_markers:
```json
{"schema":1,"background":{"media":"uuid","width":1000,"height":700},"shuffle":false,"show_misplaced":true,
 "markers":[{"id":"m1","label":"Heart","allowed":1}],
 "regions":[{"id":"r1","shape":"circle","coords":"50.00,40.00;8.00","marker":"m1"}]}
```
(`allowed` 1 to 6 or null for unlimited.)

calculated and calculated_simple:
```json
{"schema":1,"wildcards":[{"name":"d","distribution":"uniform","min":"100","max":"500","decimals":0},
                          {"name":"t","distribution":"uniform","min":"2","max":"8","decimals":1}],
 "items":[{"no":7,"values":{"d":"342","t":"4.5"}}],
 "answers":[{"id":"x1","formula":"{d}/{t}","fraction":"1.0000000","tolerance":"0.01","tolerance_type":"relative",
             "display_format":"decimals","display_length":2,"feedback":""}],
 "units":{"mode":"none","position":"right","list":[]},"generator_seed":"8c1f..."}
```

calculated_multi: as calculated plus `"choices"` in the single/multi choice shape with formula texts, `"single": true|false`, `"scoring"`.

random_sa_matching:
```json
{"schema":1,"category_id":123,"include_subcategories":false,"choose":5,"feedback":{"correct":"","partial":"","incorrect":""}}
```

ordering:
```json
{"schema":1,"items":[{"id":"o1","text":"<p>Treaty of Sèvres</p>"}],"layout":"vertical","selection":"all","subset_size":null,
 "grading":"absolute_position","show_grading_details":true,"numbering":"none"}
```

### Attempt `presentation` (033) and response shapes

| Type | presentation | response |
| --- | --- | --- |
| cloze | `{"gaps":{"g9h0j1k2":{"order":["c2","c1"]}}}` | `{"g1a2b3c4":{"text":"Erbil"},"g9h0j1k2":{"choice":"c1"}}` |
| select_missing_words, drag_text | `{"group_orders":{"1":["k3","k1","k2"]}}` | `{"1":"k1","2":null}` (gap number to choice id) |
| drag_image | `{"item_order":["d2","d1"]}` | `{"z1":"d1","z2":null}` |
| drag_markers | `{"marker_order":["m1","m2"]}` | `{"m1":[["50.12","41.00"]],"m2":[]}` |
| calculated family | `{"item":7,"values":{"d":"342","t":"4.5"}}` (+ choice order for multi) | as numerical / choice |
| random_sa_matching | `{"stems":[{"qv":991,"text":"...","right":"h1"}],"choices":[{"id":"h1","text":"Erbil"}],"choice_order":["h1","h2"]}` | `{"0":"h1","1":null}` |
| ordering | `{"correct":["o1","o3","o4"],"start":["o4","o1","o3"]}` | `{"order":["o1","o3","o4"],"touched":true}` |

### Limits

| Item | Limit |
| --- | --- |
| Cloze gaps | 50; 20 alternatives per gap |
| Gap/drag choices | 100; groups 8 |
| Drop zones, regions | 50 |
| Background image | 5 MB, 4,000 px per side |
| Calculated items | 100 (default 20); wildcards 10 |
| Ordering items | 50 |
| Random SA matching choose | 2 to 20 |

## Permissions

Unchanged from 030 (bank) and 033 (attempts). Additional:

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Enable or disable question types site-wide | site_admin | site |
| Regenerate calculated items (creates a new version) | teacher; assistant if `assistants_can_edit_questions` | course |

## Data model

No new tables. Changes:

- `questions.type` and `question_versions.type` CHECK lists (030) MUST add the 10 type keys.
- `question_versions.content` holds the JSON shapes above (validated by DTOs; JSONB already justified in 030).
- `question_version_media` (030) holds background and drag images.
- `question_versions.search_text` includes gap answers, choice texts, item texts and region labels.
- `random_sa_matching` references a category by id inside content; a CHECK cannot cover JSON, so the Action validates it, and a table `question_version_category_refs (question_version_id FK CASCADE, category_id FK question_categories ON DELETE RESTRICT, PK both)` MUST record the reference so that a category in use cannot be deleted and the bank usage view (030 FR-101) can show it.
- Site setting `questions.enabled_types` (061), JSON array of type keys.

Laravel: DTOs `ClozeContent`, `GapSelectContent`, `DragTextContent`, `DragImageContent`, `DragMarkersContent`, `CalculatedContent`, `CalculatedMultiContent`, `RandomSaMatchingContent`, `OrderingContent`; graders `ClozeGrader`, `GapGrader` (shared by select missing words, drag text, drag image), `MarkerGrader`, `CalculatedGrader`, `CalculatedMultiGrader`, `RandomSaMatchingGrader`, `OrderingGrader`; services `ClozeSyntaxParser` and `ClozeSyntaxWriter`, `FormulaParser` (tokeniser plus shunting-yard to an AST, evaluated with float maths), `DatasetGenerator`, `ShapeHitTester`, `BipartiteMatcher`; Actions `RegenerateCalculatedItems`. Pest: datasets from the tables above; a parser fuzz test (random Cloze strings never throw except `ClozeSyntaxError`); a formula security test (no PHP function can be reached).

## Events, notifications and audit

No new events. 030 events (`QuestionCreated`, `QuestionVersionCreated`, ...) cover these types. Import warnings (031) list type-specific mapping notes. `RegenerateCalculatedItems` creates a new version and fires `QuestionVersionCreated` with `reason: items_regenerated`.

## Interface notes

- Editor per type, one column on phones. Cloze: a split view (source syntax on one side, gap builder on the other; stacked on phones) and a "Test" button that previews grading of typed responses per gap.
- Drag image and markers editor: upload background, then tap on the image to place a zone or draw a region (circle by centre and radius, rectangle by two corners, polygon by points with "Close shape"); coordinates also editable as numbers.
- Calculated editor: steps "Formula and answer", "Wildcards" (range, decimals), "Items" (generate 20, regenerate, table of values and answers), "Check" (warnings: tolerance vs rounding, rejected items).
- Student view, phones: gaps show as buttons "Choose..." opening a bottom sheet list; drag types use tap-to-place; ordering shows up/down buttons; markers can be placed by tapping the image after selecting a marker, with a zoom button for small images.
- RTL: gap text flows RTL; drag pools and lists mirror; background images and coordinates never mirror; ordering numbering `abjad` (أ، ب، ج) available; formulas and numbers stay LTR with Western digits in display (students may type Eastern Arabic digits, which are accepted).
- Locales: all labels and errors in en, ar, ckb, kmr, kmr-Arab; type names localised (for example Cloze is called "Embedded answers" in English).
- Accessibility: every zone and region has a text label read by screen readers; drag items are buttons; a "keyboard mode" hint on desktop.
- Review (034, 032 review options): shows right answers per gap/zone, misplaced markers if enabled, ordering grading details (which items were in the right place) if `show_grading_details`.

## Performance and Octane notes

- All graders are pure and stateless (030 FR-110); the marker matcher is O(regions x markers) with a Hopcroft-Karp implementation, under 1 ms for 50 x 50.
- Calculated items are generated at save (not at attempt build): attempt pre-creation (033) only picks an item number, so 3,000 attempts need no formula evaluation at build time; computed answer values are cached in the item array.
- Student-view DTOs (033 FR-032) for calculated questions are cached per version and per item (`qv:{id}:student:{locale}:item:{n}`).
- Background images go through the CDN with responsive sizes (480, 960, 1,600 px); the attempt page reserves the aspect ratio to avoid layout jumps.
- Random short-answer matching build: one query per attempt chunk to load eligible questions of a category (cached in Redis for the pre-create job run).
- Octane: `FormulaParser` holds no static state other than the constant function table.

## Edge cases

- Cloze gap with only "*" and 100%: accepted with a warning (every answer right).
- Cloze text pasted from Word with `{` inside a formula (KaTeX `\frac{a}{b}`): only `{n:TYPE:` starts a gap; KaTeX braces are left alone.
- Cloze multi-response gap where every alternative is wrong: rejected (FR-012).
- Gap text containing `[[` inside a code sample: only `[[digits]]` is a gap.
- Drag text: the student drags a limited choice into a second gap: it moves (the first gap empties).
- Drag image on a very small phone (320 px): zones smaller than 24 px get a tap target of at least 44 px; zone order is also available as a list mode.
- Markers: the student places more markers than allowed: the extra marker is refused by the UI; a tampered request with more is graded with the divisor rule.
- Polygon that crosses itself: rejected at save ("Region edges must not cross").
- Calculated answer far beyond float range (1e400): item rejected.
- Calculated tolerance negative: rejected; tolerance 0 with relative type: allowed with the rounding warning.
- Calculated question regraded after items regenerated: existing attempts keep their stored values in `presentation` and the version they used; regrade to a new version maps the item number when the new version has it, else is refused for that attempt (034 skipped reason `item_missing`).
- Random SA matching: a drawn question is hidden later: the attempt keeps its snapshot; regrade uses the snapshot.
- Ordering with 2 items and contiguous subset of 2: same as all.
- Ordering items that differ only in HTML formatting ("<b>X</b>" vs "X"): duplicates after normalisation, rejected.
- Moodle import of ddimageortext without the background image file in XML: imported as draft with an error "Background image missing".

## Out of scope (later than this spec)

- Shared category datasets and "synchronise" for calculated questions (import copies values).
- Hints, multiple tries and interactive behaviours for these types (quiz behaviours spec).
- Graded units with penalty for calculated (030 out of scope).
- STACK, Formulas, Coderunner and other plugin types (never in core; see plugin system decision).
- Pattern-match or regular-expression short answer (Moodle plugin `regexp`).
- Drag and drop onto image with image drop zones of arbitrary shape (markers cover regions).

## Moodle import mapping

| Moodle XML type | Kani type | Mapping notes |
| --- | --- | --- |
| `multianswer` | cloze | question text parsed with FR-010; child `<question>` elements are ignored (the text is the source); `%n%` with comma decimals accepted; percentages outside -100..100 give an error row |
| `gapselect` | select_missing_words | `<selectoption><text>`, `<group>`; `<shuffleanswers>`; combined feedback |
| `ddwtos` | drag_text | `<dragbox><text>`, `<group>`, `<infinite/>` to unlimited |
| `ddimageortext` | drag_image | `<file>` background (base64) with natural size read from the image; `<drag><no><text><draggroup><infinite/><file>`; `<drop><no><choice><xleft><ytop><text>`: x = 100 x xleft / width, y = 100 x ytop / height |
| `ddmarker` | drag_markers | `<drag><no><text><noofdrags>` (0 to unlimited); `<drop><shape><coords><choice>` converted from pixels to percentages; `<showmisplaced/>` |
| `calculated` | calculated | `<dataset_definitions>`: private ones copied; shared ones copied with warning (FR-059); `<dataset_items>` become items (renumbered 1..n); `<tolerancetype>` 1/2/3 to relative/nominal/geometric; `<correctanswerformat>` 1/2 to decimals/significant; `<correctanswerlength>` |
| `calculatedsimple` | calculated_simple | as above |
| `calculatedmulti` | calculated_multi | `<single>`, answers with `{=...}` texts |
| `randomsamatch` | random_sa_matching | `<choose>`, `<subcats>`; category reference resolved to the imported category path; warning if fewer eligible questions than `choose` |
| `ordering` | ordering | `<layouttype>` VERTICAL/HORIZONTAL; `<selecttype>` ALL/RANDOM/CONTIGUOUS; `<selectcount>`; `<gradingtype>` names to Kani keys; missing elements default to Kani defaults (all, absolute position) with a warning, because Moodle's importer defaults to RANDOM 6 and RELATIVE (`qtype_ordering::import_from_xml()`) while its form defaults to ALL and ABSOLUTE_POSITION |

Export writes the reverse; Cloze exports `source`, drag coordinates are written as rounded integer pixels of the stored natural size. Moodle functions dropped by Kani (FR-051) are exported unchanged only if the question was imported with them (kept in `source` as a warning).

## Open questions

1. Order of delivery after v1 (current guess: Cloze, select missing words, ordering, drag into text, calculated family, random SA matching, drag image, markers). Does the pilot use drag types at all in exams?
2. Should `^` mean power in formulas (Kani) when Moodle rejects it? Guess: yes, lecturers expect it; export converts `^` to `**`.
3. Calculated default of 20 items: enough? Moodle allows 100.
4. Should site admins be able to disable drag types for exam-preset quizzes (load and phone concerns)? Guess: a warning only.
5. Ordering default grading method: absolute position (Moodle form default) or relative to correct (more forgiving)? Guess: absolute position.

## Changes needed in v1 specs

- 030: extend type CHECK lists; extend grader contract with `randomGuessScore` and `responseClasses` (also needed by 102); add `question_version_category_refs`; numbering style `abjad` reused by ordering.
- 031: FR-014 moves these Moodle types from `unsupported` to supported once this spec ships; staging `payload` JSON covers the new shapes; export mapping table gains rows.
- 032: readiness check calls a type hook `readinessIssues(version)` (random SA matching shortage, calculated without items).
- 033: attempt build calls a type hook `startState(content, seed, history)` that can use the student's earlier attempts (calculated item spread); student-view cache key includes the item number.
- 034: regrade skip reason `item_missing` for calculated types.
