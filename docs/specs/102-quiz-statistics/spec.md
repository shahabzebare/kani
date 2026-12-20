# Quiz statistics and item analysis

Spec ID: 102 | Status: Draft | Version scope: later | Depends on: 030 (question bank and types), 032 (quiz setup), 033 (quiz attempts), 034 (quiz grading and results), 004 (groups), 002 (roles), 060 (audit log), 061 (settings, queues), 062 (fixed reports)

## Summary

After an exam, a lecturer (or the faculty quality office) opens the Statistics tab of a quiz and sees how the test behaved as a whole (mean, median, standard deviation, skewness, kurtosis, Cronbach's alpha, error ratio, standard error) and how each question behaved (facility, standard deviation, random guess score, intended and effective weight, discrimination index, discriminative efficiency), with plain-language flags such as "Too easy" or "Does not discriminate: check the answer key". A response analysis shows how many students chose each option or typed each answer. Statistics are computed by a background job on the `reports` queue from Kani's final-response table (`attempt_questions`), cached per quiz, group and attempt set, and refreshed after grading changes. The question bank shows each question's facility and discrimination across all quizzes.

Why later: kani-mapping.md lists "Quiz item statistics and Safe Exam Browser" as item 3 of "Later"; 034 section 12 defers item statistics. community-demand.md item 20 says quality-assurance offices ask for item analysis. It should ship in the first release after the pilot exam season, because the pilot's first real midterm produces the data and lecturers will ask "which questions were bad?" straight away. It is cheap: the data already sits in `attempt_questions` with real FKs.

## Users and roles

| Role | Scope | What they do |
| --- | --- | --- |
| teacher | course | Views statistics and response analysis of their quizzes; recalculates now; exports; sees bank-level statistics |
| assistant | course | Views and exports statistics (only for their groups when group mode is separate and `assistants_see_all_groups` is off); cannot recalculate |
| org_manager, org_viewer | org unit | Read-only statistics of quizzes in courses of their unit (quality office); export |
| site_admin | site | Everything; sets the site defaults (debounce delay, minimum sample warning) |
| student | own | No access. Students never see item statistics or other students' responses |
| registrar, guest | none | No access |

## User stories

### US-1 See how each question behaved after an exam (P1)
As a teacher, I want a table of item statistics for every question in my quiz so that I can find questions that were too easy, too hard or misleading.

Acceptance scenarios:
1. Given quiz "Midterm" with 3 slots of max mark 1 and 6 graded attempts with marks (rows = students, columns = Q1, Q2, Q3): S1 1,1,1; S2 1,1,0; S3 1,0,1; S4 0,1,0; S5 1,0,0; S6 0,0,0, When the teacher opens Statistics, Then Q1 shows facility 66.67%, SD 0.5164 (51.64% of max mark), discrimination index 34.30%, discriminative efficiency 40.00%, effective weight 34.89%; Q2 shows facility 50.00%, SD 0.5477, discrimination index 0.00%, discriminative efficiency 0.00%, effective weight 30.22%; Q3 shows facility 33.33%, discrimination index 34.30%, discriminative efficiency 40.00%, effective weight 34.89%.
2. Given the same data, Then intended weight is 33.33% for every slot (1 / 3 marks).
3. Given the same data, Then Q2 carries the flag "Does not discriminate" (discriminative efficiency below 15%) and Q1 and Q3 carry no discrimination flag.
4. Given only 6 attempts, Then a banner says "Only 6 graded attempts. Item statistics are unreliable below 20 attempts."

### US-2 See whole-test reliability (P1)
As a teacher or quality officer, I want the quiz-level statistics so that I can judge whether the test measured consistently.

Acceptance scenarios:
1. Given the data of US-1, Then the quiz panel shows: attempts 6, mean 1.50 / 3 (50.00%), median 1.50, standard deviation 1.0488 (34.96%), skewness 0.0000, kurtosis -0.2479, coefficient of internal consistency (Cronbach's alpha) 36.36%, error ratio 79.77%, standard error 0.8367 (27.89%).
2. Given a quiz with 3 graded attempts, Then skewness is shown and kurtosis shows "Not enough data" (needs at least 4).
3. Given a quiz with 1 slot, Then alpha, error ratio and standard error show "Needs at least 2 questions".
4. Given alpha below 50%, Then the panel shows the hint "Low internal consistency: the questions may measure different things, or the test is short."

### US-3 Choose which attempts count (P1)
As a teacher of a practice quiz with several attempts, I want to compute statistics from first, last, highest or all attempts so that repeated attempts do not distort the picture.

Acceptance scenarios:
1. Given a quiz with grade method "highest" where student S1 has attempts 1 (40%) and 2 (80%), When the teacher opens Statistics, Then the default set is "Highest graded attempt" and only attempt 2 of S1 is used.
2. Given the same, When the teacher switches to "First attempts", Then attempt 1 of S1 is used and the result is cached separately.
3. Given S2 has two attempts with equal totals 70%, When the set is "Highest graded attempt", Then only S2's lower-numbered attempt is used.
4. Given the selector, Then it also shows the count and mean for each of the four sets (first, highest, last, all), computed live.

### US-4 Response analysis for a question (P1)
As a teacher, I want to see how many students chose each option so that I can spot a distractor nobody chose or a wrong key.

Acceptance scenarios:
1. Given single choice question "Gravity" with choices A "9.81" (100%), B "8.9" (0%), C "10.5" (0%) and 120 attempts in the set where 70 chose A, 38 chose B, 2 chose C and 10 did not answer, When the teacher opens its analysis, Then rows show A 70 (58.33%) credit 100%, B 38 (31.67%) credit 0%, C 2 (1.67%) credit 0%, "No response" 10 (8.33%).
2. Given B's count is higher than A's among the top third of students by rest-of-test score, Then B is marked "Chosen more by high scorers: check the key".
3. Given a short answer question with accepted answers "Erbil" and "أربيل", Then rows show each accepted answer with its count, then up to 50 most frequent unmatched responses (after `standard` normalisation, spec 030 section 5.2) with counts, then "Other unmatched (n)".
4. Given a matching question with 4 stems, Then the analysis has 4 parts, one per stem, each listing every chosen answer with count and credit.

### US-5 Statistics stay fresh after grading changes (P1)
As a teacher, I want statistics to update after I mark essays or regrade so that I am not reading stale numbers.

Acceptance scenarios:
1. Given statistics computed at 10:00 with 118 attempts, When 2 more attempts become graded at 10:20, Then the page shows "Calculated 20 minutes ago. 2 attempts graded since then." and a "Recalculate now" button, and a recalculation is queued for 10:35 (debounce 15 minutes after the last change).
2. Given a regrade commit (034) at 11:00, Then all cached statistics of that quiz (every attempt set and group) are marked stale and one recalculation of the default set (all students, quiz grade method) is queued.
3. Given the teacher presses "Recalculate now", Then a job is dispatched at once, the button shows "Calculating..." with progress, and pressing it again while running does nothing.
4. Given the quiz layout changes (a slot is added after attempts exist, which 032 allows only in limited ways), Then all cached statistics of the quiz are deleted.

### US-6 Filter by group (P2)
As a teacher of 4 lab groups, I want statistics for one group so that I can compare sections.

Acceptance scenarios:
1. Given group "Lab B" with 25 students, 24 with graded attempts, When the teacher selects "Lab B", Then statistics use only those 24 students' attempts and are cached under that group.
2. Given an assistant in separate group mode who teaches only "Lab B", Then the group selector offers only "Lab B" and there is no "All participants" option.
3. Given a group with 3 graded attempts, Then the response analysis hides free-text responses and shows "Too few students to show typed responses (minimum 5)".

### US-7 Export the full statistics (P1)
As a quality officer, I want to download all statistics as Excel so that I can include them in the course report.

Acceptance scenarios:
1. Given computed statistics, When the officer chooses "Export Excel", Then a file `PHYS101-midterm-statistics-20261220-1430.xlsx` downloads with sheets "Quiz", "Questions" and "Responses", numbers as numeric cells, Western digits, right-to-left sheets when the user locale is ar, ckb or kmr-Arab.
2. Given statistics are stale or missing, When the officer exports, Then the export uses the last computed statistics and the "Quiz" sheet states "Calculated at 2026-12-20 10:00 (Asia/Baghdad), 118 attempts; 2 attempts graded since then".

### US-8 See question quality in the bank (P2)
As a teacher reusing questions next term, I want facility and discrimination in the bank list so that I can drop weak questions.

Acceptance scenarios:
1. Given question version 12 used in Midterm (120 attempts, facility 0.80, discrimination 45%) and Quiz 2 (30 attempts, facility 0.60, discrimination 25%), Then the bank shows facility 76.00% ((0.80 x 120 + 0.60 x 30) / 150) and discrimination 41.00%, labelled "150 attempts in 2 quizzes".
2. Given discrimination 41%, Then the "Needs checking" column shows "Possibly" (30 to 49.99); below 30 "Likely"; 50 and above "Unlikely"; no data "-".
3. Given a newer version 13 of the same question, Then the bank row (latest version) shows statistics of version 13 only, with a link "Version 12: 150 attempts" in history.

### US-9 Random slots (P2)
As a teacher using random questions, I want statistics per drawn question as well as per slot so that I can judge each pool question.

Acceptance scenarios:
1. Given slot 4 is random from category "Ch3" and students drew questions Q31 (40 times), Q32 (42) and Q33 (38), Then the slot row shows slot-level statistics over all 120, and an expandable list shows one row per drawn question with its own statistics and the range "Facility 45.00% to 82.50%".
2. Given Q31 was also drawn in slot 5 for some students, Then Q31's row says "Positions 4, 5" and its statistics combine both positions.

## Functional requirements

### Which attempts are used
- FR-001: Statistics MUST use only non-preview attempts in state `graded` (033 state machine) whose `total_mark` is not NULL. Attempts in `submitted` (grading queued) or `needs_grading` MUST be excluded and counted in a separate "excluded, not yet fully graded: n" line.
  - Moodle: `quiz_statistics_attempts_sql()` (`mod/quiz/report/statistics/statisticslib.php`) uses `state = finished` and `sumgrades IS NOT NULL`; lang `nogradedattempts`. Kani differs: shows the excluded count, because Moodle silently drops every attempt with one ungraded essay, which can remove most of a cohort.
- FR-002: The attempt set MUST be one of `first`, `highest`, `last`, `all`. The default MUST be the quiz grade method (032 `grade_method`), with `average` mapping to `all`.
- FR-003: `highest` MUST pick per student the graded attempt with the greatest `total_mark`, ties to the lowest `number`. `first` and `last` MUST pick the lowest and highest `number` among the student's graded attempts. `all` MUST take every graded attempt.
  - Moodle: `quiz_report_grade_method_sql()` (`mod/quiz/report/reportlib.php`). Moodle's `first`/`last` look across `finished` and `submitted` attempts and then filter on `sumgrades IS NOT NULL`, so a student whose first attempt still needs grading drops out of "first attempts" entirely. Kani differs: picks among graded attempts only, and lists that student in the excluded count.
- FR-004: The set MAY be narrowed to one group (`course_groups`); only students who are members of the group at calculation time count.
- FR-005: The selector MUST show, live, attempt count and mean total for all four sets with one aggregate query (not cached).
  - Moodle: `calculator::attempt_counts_and_averages()` stores the four counts in `quiz_statistics` columns.

### Item statistics (per slot and per drawn question version)
- FR-010: For each slot that holds a gradable question (not `description`, not max mark 0), the system MUST compute: `s` (number of attempts in the set with this slot), mean mark, facility, SD, random guess score, intended weight, effective weight, negative-covariance flag, discrimination index, discriminative efficiency, using the formulas in section "Business rules and calculations".
  - Moodle: `core_question\statistics\questions\calculator::calculate()` and its walkers `initial_steps_walker`, `initial_question_walker`, `secondary_steps_walker`, `secondary_question_walker` (`public/question/classes/statistics/questions/calculator.php`).
- FR-011: An unanswered question MUST count as mark 0 in item statistics.
  - Moodle: the latest step of a `gaveup` question has NULL fraction, which PHP sums as 0.
- FR-012: The item mark MUST be `attempt_questions.mark` (manual mark when present, else automatic, 034) and the attempt total MUST be the sum of `mark` over that attempt's questions, so manual overrides count.
- FR-013: For random slots the system MUST compute statistics both per slot (all drawn questions together) and per drawn question version (all positions where it was drawn), and MUST show min to max ranges of each drawn-question statistic on the slot row.
  - Moodle: `all_calculated_for_qubaid_condition` keeps `questionstats` per slot and `subquestionstats` per drawn question; `calculated_question_summary` gives min/max.
- FR-014: Discrimination for a drawn question MUST compare its mark with the rest of the attempt (total minus its own mark), exactly like the slot statistic.
  - Kani differs: Moodle's `initial_steps_walker()` with `$positionstat = false` and `secondary_steps_walker()` (`if ($stats->subquestion)`) use the full total including the question's own mark for drawn questions, which inflates their discrimination index compared with the slot row.
- FR-015: When the same drawn question appears in attempts with different slot max marks, its row MUST be flagged "Different weights" and facility MUST still be computed per attempt as mark / max mark, then averaged.
  - Moodle: `differentweights` flag; Moodle computes facility as mean mark / the first max mark seen, which is wrong when weights differ. Kani averages fractions.
- FR-016: Question versions MUST be kept apart: if an always-latest slot served version 3 to some students and version 4 to others (030 FR-050), the slot row MUST say "2 versions" and per-version rows MUST be shown as for random slots.
  - Moodle: `question_statistics.questionid` is a version id; slot stats mix versions silently.
- FR-017: Random guess score MUST come from each type's grader (`randomGuessScore(content): ?float`) as in the table in "Business rules"; types that cannot define it MUST return null and show "-".

### Quiz-level statistics
- FR-020: The system MUST compute for the attempt set: count, mean, median, SD, skewness (needs s >= 3), kurtosis (needs s >= 4), coefficient of internal consistency (Cronbach's alpha; needs s >= 3 and p >= 2), error ratio and standard error, with formulas in "Business rules". Totals are raw marks (`total_mark`); display also as percent of `quizzes.sum_marks`.
  - Moodle: `quiz_statistics\calculator::calculate()` (`mod/quiz/report/statistics/classes/calculator.php`), `median()`, `sum_of_powers_of_difference_to_mean()`.
- FR-021: `p` for alpha MUST be the number of gradable slots in the quiz layout (description slots excluded).
  - Moodle: `count($questions)` from `quiz_report_get_significant_questions()`, which skips slots with `length = 0`.
- FR-022: When alpha is computed as greater than 100% or less than 0, the system MUST show the value with the note "Unusual value: check for negative marks or very few attempts", and error ratio MUST be null when alpha > 100%.
  - Moodle: stores NaN as NULL (`calculated::cache()` checks `is_nan` for errorratio and standarderror).

### Response analysis
- FR-030: For every gradable question version in the set, the system MUST count responses per part and response class as defined per type in "Business rules", including "No response".
  - Moodle: `core_question\statistics\responses\analyser::calculate()` uses each qtype's `get_possible_responses()` and `question_attempt::classify_response()`.
- FR-031: Each response row MUST show the response text (summary), credit (fraction 0 to 100%, negative allowed), count and percent of `s` for that part.
- FR-032: Free-text types (short answer, numerical) MUST list matched answers first, then the 50 most frequent unmatched normalised responses, then a single "Other unmatched" row with the remaining count.
  - Kani differs: Moodle stores every distinct response (`question_response_analysis.response`), which grows without bound for free text.
- FR-033: Each response class MUST also show the count among the top third and bottom third of students ranked by rest-of-test score (total minus this question's mark), so that a distractor chosen more by high scorers is flagged (US-4 scenario 2).
  - Kani adds: Moodle has no upper/lower group analysis.
- FR-034: Essay questions MUST show only "Answered" and "No response" counts plus the mean manual mark; no text is analysed.
- FR-035: Only the last try is analysed (Kani v1 has deferred feedback only, one try per question). The schema MUST keep a `try` dimension out; a later interactive-behaviour spec adds it.
  - Moodle: `whichtries` (`first`, `last`, `all`), `analyser::MAX_TRY_COUNTED = 5`.
- FR-036: When the set is narrowed to a group with fewer than 5 students, typed responses (short answer, numerical text) MUST be hidden and only class counts shown.

### Flags and interpretation
- FR-040: Each slot row MUST carry zero or more flags computed by the rules in "Business rules": `too_easy`, `too_hard`, `low_discrimination`, `negative_discrimination`, `not_discriminating` (DE < 15%), `below_guess` (facility below random guess score), `distractor_unused`, `key_suspect`, `few_attempts`.
  - Moodle: `statistics_table::is_dubious_question()` marks a row when discriminative efficiency < 15; `qbank_statistics\helper` thresholds 30 and 50 for discrimination; `negcovar` help text.
- FR-041: Flags MUST be advisory text with an icon and a plain-language explanation; they MUST NOT change marks, versions or statuses.
- FR-042: Flags MUST be stored with the statistics row so that bank filters can use them.

### Calculation, caching and freshness
- FR-050: Calculation MUST run as job `CalculateQuizStatistics(quiz_id, set, group_id)` on the `reports` queue, never on the `exam` queue and never in a web request.
- FR-051: A result MUST be stored per (quiz, attempt set, group) with `computed_at`, the attempt count, `layout_version` and `grading_watermark` (the greatest `quiz_attempts.graded_at` included). Only the latest result per key is kept.
  - Moodle: caches keyed by `hashcode` of the SQL condition (`qubaid_condition::get_hash_code()`), several rows per hash distinguished by `timemodified`. Kani differs: real FK to the quiz and one row per key.
- FR-052: A result MUST be `stale` when any graded attempt of the quiz has `graded_at` greater than its watermark, an included attempt was deleted or reopened, or a regrade committed after `computed_at`. Stale results MUST still be shown with the freshness line of US-5.
- FR-053: The following events MUST schedule a debounced recalculation of the default key (all students, quiz grade method): `AttemptGradingCompleted`, `AttemptGraded` (auto, no essays), `QuizRegraded`, `SlotMaxMarkRescaled`, `AttemptsDeleted`, `AttemptReopened`, `QuizResultChanged` from grade method change. The job MUST be unique per quiz and its run time pushed to `now + quiz.statistics_debounce_minutes` (default 15) on each new event.
  - Moodle: `hook_callbacks::quiz_attempt_submitted_or_deleted()` and `task\recalculate::queue_future_run()` with `manager::reschedule_or_queue_adhoc_task()`; setting `quiz_statistics/recalculatedebounce` default `HOURSECS` (1 hour), 0 disables auto recalculation. Moodle's task recalculates only the grade-method set for all students, and nothing clears group or other-set caches after a new submission, so those stay stale until someone presses Recalculate. Kani marks all keys stale (FR-052).
- FR-054: While the quiz has attempts `in_progress` and its effective close time has not passed, automatic recalculation MUST wait until the close time plus 5 minutes; manual "Recalculate now" MUST still work.
- FR-055: A layout change (032 `layout_version` incremented) MUST delete all stored statistics of the quiz.
  - Moodle: `hook_callbacks::quiz_structure_modified()` calls `clear_cached_data()`.
- FR-056: Only one calculation per (quiz, set, group) MAY run at a time (Redis lock with a 15-minute timeout); a second request while one runs MUST return the running state, not start a new job.
  - Moodle: `lock_config::get_lock_factory('quiz_statistics_get_stats')`, timeout setting `getstatslocktimeout` default 15 minutes.
- FR-057: Opening the Statistics page for a key with no stored result MUST dispatch the job and show a progress state; the page MUST poll every 3 seconds (Inertia partial reload) and render when done.
  - Moodle: computes inline in the page request with a progress bar, which times out on large quizzes.
- FR-058: The job MUST read data in one streamed query (chunked by attempt id, 1,000 attempts per chunk) and MUST compute in PHP with a pure, stateless calculator class.

### Bank-level statistics
- FR-060: After each default-key calculation, the system MUST upsert per question version an aggregate over all quizzes whose latest default-key result includes it: total `s`, quizzes count, facility and discrimination index and discriminative efficiency as `s`-weighted means.
  - Moodle: `statistics_bulk_loader::load_aggregate_statistics()` takes the unweighted mean over places (each quiz counts once, a 10-attempt quiz equals a 300-attempt one), and only reads cached results (`mod_quiz_calculate_question_stats()` calls `calculate_questions_stats_for_question_bank($cm->instance, false, false)`). Kani differs: weights by attempts.
- FR-061: The bank list (030 FR-083) MUST offer optional columns Facility, Discrimination, "Needs checking" and a filter "Needs checking: likely / possibly".
- FR-062: Bank statistics MUST be shown only to roles that can view the bank (030 permissions).

### Export
- FR-070: Export MUST produce XLSX (OpenSpout, streamed) with sheets Quiz, Questions, Responses, and MAY produce CSV of the Questions sheet. File name `{course_short_name}-{quiz_slug}-statistics-{YYYYMMDD-HHmm}.xlsx`.
  - Moodle: `quiz_statistics_report::download_quiz_info_table()` and table downloads; file name base `completestats` / `questionstats`.
- FR-071: Exports MUST be audited (`quiz.statistics_exported`: who, quiz, set, group).

### AI boundary
- FR-080: The paid AI helper MAY later suggest edits for flagged questions; any suggestion MUST become an `ai_draft` version (030 FR-043) and never change a ready version or any mark.

## Business rules and calculations

Notation for one attempt set: `n` attempts; for slot `i`, `x_i` = mark of the attempt on slot i, `m_i` = max mark, `T` = attempt total (sum of marks of all slots), `r_i = T - x_i` (rest of test). Means are over the `s_i` attempts that have slot i. Variances and covariances use the sample form (divide by `s - 1`).

### Item statistics

| Statistic | Formula | Null when |
| --- | --- | --- |
| Facility F_i | mean over attempts of `x_i / m_i` (Kani); equals `mean(x_i) / m_i` when weights are equal | `m_i = 0` |
| SD_i | `sqrt( sum (x_i - mean x_i)^2 / (s_i - 1) )`; shown also as percent of `m_i` | `s_i < 2` |
| Random guess score G_i | from the type grader, table below | type returns null |
| Intended weight IW_i | `100 * m_i / sum_marks` | `sum_marks = 0` |
| cov_i | `sum (x_i - mean x_i)(r_i - mean r_i) / (s_i - 1)` | `s_i < 2` |
| covmax_i | same as cov_i but with `x_i` and `r_i` each sorted ascending and paired by rank | `s_i < 2` |
| Discrimination index D_i | `100 * cov_i / sqrt( var(x_i) * var(r_i) )` (Pearson correlation of item with rest of test, in percent) | product of variances = 0 |
| Discriminative efficiency DE_i | `100 * cov_i / covmax_i` | `covmax_i = 0` |
| covT_i | `sum (x_i - mean x_i)(T - mean T) / (s_i - 1)` | `s_i < 2` |
| negcovar_i | `covT_i < 0` | |
| Effective weight EW_i | `100 * sqrt(covT_i) / sum_j sqrt(covT_j)` over slots with covT_j >= 0 | negcovar_i, or the sum is 0 |

Moodle source: `calculator.php` `secondary_question_walker()` (D, DE, SD), `calculate()` lines computing `effectiveweight`; `statistics_table::col_intended_weight()` uses `quiz_report_scale_summarks_as_percentage($maxmark, $quiz)`.

### Quiz statistics

```
mean     = sum T / n
median   = middle value of sorted T; mean of the two middle values when n is even
SD       = sqrt( sum (T - mean)^2 / (n - 1) )                         n >= 2
m2, m3, m4 = sum (T - mean)^k / n  for k = 2, 3, 4
k2       = n * m2 / (n - 1)
k3       = n^2 * m3 / ((n - 1)(n - 2))                                n >= 3
k4       = n^2 * ((n + 1) m4 - 3 (n - 1) m2^2) / ((n - 1)(n - 2)(n - 3))   n >= 4
skewness = k3 / k2^(3/2)                                              k2 > 0
kurtosis = k4 / k2^2  (excess kurtosis)                               k2 > 0
alpha    = 100 * p / (p - 1) * (1 - sum_i var(x_i) / k2)              n >= 3, p >= 2, k2 > 0
error ratio ER = 100 * sqrt(1 - alpha / 100)                          alpha <= 100
standard error SE = ER * SD / 100  (in marks; shown also as percent of sum_marks)
```
Moodle source: `quiz_statistics\calculator::calculate()`; Moodle computes alpha only inside the `s > 2` branch, Kani keeps that.

### Worked fixture (Pest dataset, values to 4 decimals)

Marks (S1 to S6 by Q1, Q2, Q3, max mark 1 each): 1,1,1 / 1,1,0 / 1,0,1 / 0,1,0 / 1,0,0 / 0,0,0.

| Item | Facility | SD | D (%) | DE (%) | covT | EW (%) |
| --- | --- | --- | --- | --- | --- | --- |
| Q1 | 0.6667 | 0.5164 | 34.2997 | 40.0000 | 0.4000 | 34.8915 |
| Q2 | 0.5000 | 0.5477 | 0.0000 | 0.0000 | 0.3000 | 30.2169 |
| Q3 | 0.3333 | 0.5164 | 34.2997 | 40.0000 | 0.4000 | 34.8915 |

Quiz: n 6, mean 1.5000, median 1.5000, SD 1.0488, k2 1.1000, sum of item variances 0.8333, skewness 0.0000, kurtosis -0.2479, alpha 36.3636, ER 79.7724, SE 0.8367.

### Random guess score per type

| Kani type (030 and 120) | Random guess score | Moodle source |
| --- | --- | --- |
| single_choice | mean of all choice fractions | `qtype_multichoice::get_random_guess_score()` (single) |
| multi_choice | null | same, returns null for multi |
| true_false | 0.5 | `qtype_truefalse` |
| short_answer | fraction of a `*` answer, else 0 | `qtype_shortanswer` |
| numerical | fraction of a `*` answer, else 0 | `qtype_numerical` (minus unit penalty) |
| matching | 1 / number of distinct choices | `qtype_match` |
| essay, description | 0 / not shown | base class returns 0 |
| select missing words, drag into text (120) | mean over gaps of 1 / choices in the gap's group | `qtype_gapselect_question_base::get_random_guess_score()` |
| drag onto image (120) | as above; null if any drag item is unlimited | `qtype_ddimageortext_question_base` |
| drag markers (120) | null | `qtype_ddmarker` |
| cloze (120) | `sum_k(G_k * mark_k) / sum_k mark_k` over sub-questions | Kani differs: `qtype_multianswer::get_random_guess_score()` sums unweighted sub-question fractions and divides by the sum of sub-question marks, so a cloze with two 4-choice sub-questions of mark 2 gets 0.125 instead of 0.25 |
| calculated types (120) | as numerical / single choice | `qtype_calculated` |
| ordering (120) | null (depends on grading method) | not overridden in Moodle (0) |

### Flag rules (defaults; site settings may change thresholds)

| Flag | Rule | Text |
| --- | --- | --- |
| too_easy | F >= 0.90 | "Very easy: almost everyone got it" |
| too_hard | F < 0.20 | "Very hard: check the question and key" |
| below_guess | G not null and F < G | "Scored below random guessing" |
| negative_discrimination | D < 0 or negcovar | "Stronger students did worse: check the answer key" |
| low_discrimination | 0 <= D < 30 | "Weak discrimination" (bank "Needs checking: likely") |
| (bank possibly) | 30 <= D < 50 | "Needs checking: possibly" |
| not_discriminating | DE < 15 | "Does not discriminate" (Moodle `is_dubious_question`) |
| distractor_unused | a choice with credit <= 0 chosen by 0 students when s >= 20 | "Distractor C was never chosen" |
| key_suspect | a choice with credit <= 0 chosen by more top-third students than the credit-1 choice | "High scorers preferred a wrong choice" |
| few_attempts | s < `quiz.statistics_min_attempts` (default 20) | "Too few attempts" |

### Response classes per type

| Type | Parts | Classes |
| --- | --- | --- |
| single_choice | one | each choice id; no response |
| multi_choice | one per choice | selected / not selected (credit = choice fraction) |
| true_false | one | true; false; no response |
| short_answer, numerical | one | each answer id (matched first in order); top 50 unmatched normalised texts; other unmatched; invalid (numerical); no response |
| matching | one per stem | each choice id; no response |
| essay | one | answered; no response |
| 120 types | as defined in spec 120 section "Response analysis" | |

### Freshness state machine

```mermaid
stateDiagram-v2
    [*] --> missing
    missing --> calculating: page opened / event debounce fired / recalculate now
    calculating --> ready: job done
    calculating --> failed: job error
    failed --> calculating: recalculate now / next event
    ready --> stale: attempt graded, deleted, reopened, regrade, max mark change
    stale --> calculating: debounce fired (default key) / recalculate now
    ready --> [*]: layout_version changed (rows deleted)
    stale --> [*]: layout_version changed
```

### Settings (061 settings table)

| Key | Default | Limits |
| --- | --- | --- |
| `quiz.statistics_debounce_minutes` | 15 | 0 (no automatic recalculation) to 1440 |
| `quiz.statistics_min_attempts` | 20 | 1 to 1000 |
| `quiz.statistics_lock_timeout_seconds` | 900 | 60 to 3600 |
| `quiz.statistics_unmatched_responses_shown` | 50 | 10 to 500 |

Time zone: `computed_at` is `timestamptz`, shown in the viewer's time zone (default Asia/Baghdad), Western digits.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View quiz statistics and response analysis | teacher, assistant (own groups when separate and not `assistants_see_all_groups`), site_admin | course |
| View quiz statistics | org_manager, org_viewer (read-only) | org unit |
| Recalculate now | teacher, site_admin | course |
| Export | teacher, assistant (groups they can see), org_manager, org_viewer, site_admin | course; org unit |
| View bank statistics columns | as 030 bank view | course; org unit |
| Change statistics site settings | site_admin | site |
| Any access | student, registrar, guest: none | |

Implemented in `QuizStatisticsPolicy`. Moodle: `quiz/statistics:view` (`mod/quiz/report/statistics/db/access.php`) for teacher, editingteacher, manager, cloned from `mod/quiz:viewreports`; any viewer can trigger recalculation. Kani differs: only teachers recalculate.

## Data model

PostgreSQL, the university's own database. Replaces Moodle's `quiz_statistics`, `question_statistics`, `question_response_analysis`, `question_response_count` (keyed by `hashcode`, no FKs, database research 04 smells 16 and 4) and refines the research proposal `question_statistics (quiz_id, question_version_id, ..., option_counts JSONB)`: response counts get their own rows because the top/bottom-third split and bank filtering need SQL access.

### quiz_statistics
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE CASCADE | |
| attempt_set | text NOT NULL CHECK in ('first','highest','last','all') | |
| group_id | bigint NULL FK course_groups(id) ON DELETE CASCADE | NULL = all participants |
| status | text NOT NULL CHECK in ('calculating','ready','failed') | stale is derived (FR-052), not stored |
| layout_version | integer NOT NULL | copy of `quizzes.layout_version` |
| grading_watermark | timestamptz NULL | max `graded_at` included |
| computed_at | timestamptz NULL | |
| attempts_count | integer NOT NULL DEFAULT 0 | n |
| excluded_ungraded_count | integer NOT NULL DEFAULT 0 | FR-001 |
| gradable_slots | smallint NOT NULL DEFAULT 0 | p |
| sum_marks | numeric(10,3) NOT NULL | copy of `quizzes.sum_marks` |
| mean_total, median_total, sd_total | numeric(14,7) NULL | raw marks |
| skewness, kurtosis | numeric(14,7) NULL | |
| alpha, error_ratio | numeric(10,5) NULL | percent |
| standard_error | numeric(14,7) NULL | marks |
| duration_ms | integer NULL | |
| error_code | text NULL | when failed |
| requested_by | bigint NULL FK users(id) ON DELETE SET NULL | NULL = automatic |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE NULLS NOT DISTINCT (quiz_id, attempt_set, group_id). Index (quiz_id).

### quiz_item_statistics
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_statistics_id | bigint NOT NULL FK quiz_statistics(id) ON DELETE CASCADE | |
| kind | text NOT NULL CHECK in ('slot','version') | slot row, or per question version (random slots, mixed versions, FR-013, FR-016) |
| slot_id | bigint NULL FK quiz_slots(id) ON DELETE CASCADE | set for kind slot |
| question_version_id | bigint NULL FK question_versions(id) ON DELETE CASCADE | set for kind version; for a slot row with a single version also set |
| positions | smallint[] NOT NULL DEFAULT '{}' | slot positions where the version appeared |
| s | integer NOT NULL | |
| max_mark | numeric(8,3) NOT NULL | |
| different_weights | boolean NOT NULL DEFAULT false | |
| version_count | smallint NOT NULL DEFAULT 1 | |
| mean_mark, facility, sd, random_guess_score | numeric(14,7) NULL | facility as fraction (may be negative) |
| intended_weight, effective_weight | numeric(10,5) NULL | percent |
| negative_covariance | boolean NOT NULL DEFAULT false | |
| discrimination_index, discriminative_efficiency | numeric(10,5) NULL | percent |
| flags | text[] NOT NULL DEFAULT '{}' | CHECK flags <@ ARRAY[the flag list] |

CHECKs: `(kind = 'slot' AND slot_id IS NOT NULL) OR (kind = 'version' AND question_version_id IS NOT NULL)`. UNIQUE NULLS NOT DISTINCT (quiz_statistics_id, kind, slot_id, question_version_id). Index (question_version_id) for bank aggregation.

### quiz_response_counts
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_statistics_id | bigint NOT NULL FK quiz_statistics(id) ON DELETE CASCADE | |
| question_version_id | bigint NOT NULL FK question_versions(id) ON DELETE CASCADE | |
| part_key | text NOT NULL DEFAULT '' | stem id, choice id (multi), gap number, sub-question key |
| class_key | text NOT NULL | choice or answer id, `selected`, `not_selected`, `unmatched:<sha1-8>`, `other_unmatched`, `invalid`, `no_response`, `answered` |
| response_text | text NULL | summary; normalised typed text for unmatched; max 500 characters |
| credit | numeric(10,7) NULL | fraction |
| count | integer NOT NULL CHECK (count >= 0) | |
| count_top_third | integer NOT NULL DEFAULT 0 | |
| count_bottom_third | integer NOT NULL DEFAULT 0 | |
| sort_order | smallint NOT NULL | |

UNIQUE (quiz_statistics_id, question_version_id, part_key, class_key). Expected size: about 40 questions x 6 classes = 240 rows per result.

### question_version_statistics (bank aggregate)
| Column | Type | Notes |
| --- | --- | --- |
| question_version_id | bigint PK FK question_versions(id) ON DELETE CASCADE | |
| total_s | integer NOT NULL | |
| quizzes_count | integer NOT NULL | |
| facility, discrimination_index, discriminative_efficiency | numeric(14,7) NULL | s-weighted |
| needs_checking | text NULL CHECK in ('likely','possibly','unlikely') | from discrimination thresholds |
| updated_at | timestamptz NOT NULL | |

Index (needs_checking) for bank filter.

### Diagram
```mermaid
erDiagram
    quizzes ||--o{ quiz_statistics : "cached results"
    course_groups ||--o{ quiz_statistics : "optional group"
    quiz_statistics ||--o{ quiz_item_statistics : has
    quiz_statistics ||--o{ quiz_response_counts : has
    quiz_slots ||--o{ quiz_item_statistics : "slot rows"
    question_versions ||--o{ quiz_item_statistics : "version rows"
    question_versions ||--o{ quiz_response_counts : analysed
    question_versions ||--o| question_version_statistics : "bank aggregate"
```

### Laravel structure
- Models with Query Builders: `QuizStatistic` (`QuizStatisticQuery::forKey($quiz, $set, $group)`, `->stale()`), `QuizItemStatistic`, `QuizResponseCount`, `QuestionVersionStatistic`.
- Actions: `RequestQuizStatistics` (find or dispatch), `CalculateQuizStatistics` (job body), `MarkQuizStatisticsStale`, `ScheduleStatisticsRecalculation` (debounce), `PurgeQuizStatistics` (layout change), `AggregateQuestionVersionStatistics`, `ExportQuizStatistics`.
- Pure classes: `ItemAnalysisCalculator` (input: list of attempts with per-slot marks and max marks; output DTOs), `QuizSummaryCalculator`, `ResponseClassifier` per type (`classify(content, response, presentation): list<ResponsePart>`), `StatisticFlagger`.
- Grader contract addition (030 FR-110): `randomGuessScore(content): ?float`, `responseClasses(content, response): list<ResponsePart>`.
- DTOs: `QuizSummaryData`, `ItemStatisticData`, `ResponseCountData`, `StatisticsKeyData`.
- Pest: unit tests of `ItemAnalysisCalculator` and `QuizSummaryCalculator` with the worked fixture as a dataset (tolerance 0.0001), with n = 1, 2, 3 edge datasets, and a dataset of a random slot; feature tests per Action; a test that the job never runs on the exam queue.

## Events, notifications and audit

| Domain event | Fired by | Notified | Audit |
| --- | --- | --- | --- |
| `QuizStatisticsRequested` | `RequestQuizStatistics` | none | no |
| `QuizStatisticsCalculated` (quiz, key, n, duration) | job | requesting teacher if manual: in-app "Statistics for Midterm are ready" | activity log (short retention) |
| `QuizStatisticsFailed` | job | requesting teacher and site_admins: in-app | `audit_log` `quiz.statistics_failed` with error code |
| `QuizStatisticsPurged` | layout change | none | activity log |
| `QuizStatisticsExported` | `ExportQuizStatistics` | none | `audit_log` `quiz.statistics_exported` |

Listens to (034/033): `AttemptGraded`, `AttemptGradingCompleted`, `QuizRegraded`, `SlotMaxMarkRescaled`, `AttemptsDeleted`, `AttemptReopened`, `QuizResultChanged`. No email, push or WhatsApp. Viewing statistics is not audited.

## Interface notes

- Location: a "Statistics" tab next to "Results" on the quiz page (034). Classic: tab inside the course layout, dense tables like Moodle's report. Modern: summary cards on top (Attempts, Mean, Alpha, Flags count), then the question table; command palette "Quiz statistics".
- Controls: attempt set select (with live counts), group select, freshness line ("Calculated 20 minutes ago. 2 attempts graded since then."), "Recalculate now", "Export".
- Question table: number, name, type icon, facility (bar plus percent), SD, guess, intended weight, effective weight, discrimination, DE, flags as chips with text. Rows sort by any column; a filter "Show flagged only". Random-slot rows expand to drawn questions.
- Question detail drawer: question text (student view), statistics, response analysis table with horizontal bars, counts, credit and top/bottom third counts, "Edit question" (opens 030 editor, which creates a new version) and "Regrade" link (034).
- Charts: a bar chart of facility and discrimination per position (Moodle `output_statistics_graph`); colours never alone (pattern plus label); avoid yellow and green brand colours, use the design system's chart palette.
- Help: each statistic has a short help popover in all 5 locales (en, ar, ckb, kmr, kmr-Arab) with the formula and a plain reading ("Facility 66.67% means the average student scored two thirds of the marks").
- Phone-first: the question table becomes cards (name, facility, discrimination, flags) with a "Details" button; summary cards stack.
- RTL: tables mirror; numbers, percentages and formulas stay left-to-right with Western digits in every locale.
- States: no graded attempts ("No graded attempts yet. Essays waiting: 14"), calculating (progress bar from job progress), failed (error with "Try again"), stale banner, few-attempts banner.

## Performance and Octane notes

- Input query: one SELECT joining `quiz_attempts` (filtered set, via a CTE with `row_number() over (partition by user_id order by total_mark desc, number)` for highest) with `attempt_questions` (attempt_id, slot_id, question_version_id, mark, max_mark, response, presentation), streamed with a cursor in chunks of 1,000 attempts. No per-attempt queries.
- Memory: 3,000 attempts x 40 slots = 120,000 marks, about 10 MB in PHP arrays; sorting for covmax is O(s log s) per slot. Target under 20 seconds for 3,000 x 40 including response analysis.
- Writes: one transaction; delete old child rows of the key, multi-row INSERT for item rows and response rows (chunks of 500), then UPDATE `quiz_statistics`.
- Queues: `reports` queue only; job unique per key (`ShouldBeUnique`, key `qstats:{quiz}:{set}:{group}`), timeout 600 s, 2 tries. Debounced dispatch uses a delayed unique job; a new event re-dispatches with a later delay and the older job exits early if `scheduled_for` in a Redis key is in the future.
- Page load: at most 5 queries (statistics row, item rows, live set counts, freshness count of attempts graded after watermark, slots); response rows load only in the detail drawer (1 query).
- Bank list columns: join `question_version_statistics` on `latest_version_id`; no extra query per row.
- Octane: calculators are stateless and hold no static data; locks in Redis with the tenant prefix.

## Edge cases

- All students get the same mark on a question (variance 0): D, DE null ("-"), flag `too_easy` or `too_hard` as facility says; alpha still computed from the other items.
- All totals equal (k2 = 0): skewness, kurtosis, alpha, ER, SE null with "No spread in scores".
- One attempt: mean and median only; everything else "Not enough data".
- Negative marks (single choice with negative fractions): facility may be negative and is shown as such; alpha may exceed 100% or go negative (FR-022).
- Slot max mark 0: excluded from item statistics and from p.
- A question version deleted (hidden) after the exam: statistics keep it (FK to version is RESTRICT from attempts, so the version exists).
- Student unenrolled after the exam: their attempts still count in "all participants" (results are kept, 034); a group filter uses current membership, so they drop out of group views.
- Attempt reopened (033) after statistics: the attempt leaves the `graded` state, so the next calculation excludes it; results are stale until then.
- Essay marked after calculation: attempt becomes `graded` with a newer `graded_at`, so the result is stale and a debounced recalculation runs.
- Max mark of a slot rescaled (034): stale; new run uses new `max_mark` stored on `attempt_questions`.
- Two teachers press Recalculate within a second: one job (unique); both see "Calculating...".
- Quiz with 3,000 attempts and a group filter of 2 students: allowed; typed responses hidden (FR-036); few-attempts banner.
- Short answer responses in mixed scripts ("Erbil", "أربيل", "ئەربیل"): grouped after `standard` normalisation; the shown text is the most frequent raw form.
- Pre-created `not_started` attempts: never counted (not graded).
- Preview attempts: never counted.
- Imported Moodle attempts (state `abandoned`): not counted.

## Out of scope (later than this spec)

- First-try / all-tries analysis and per-try counts (needs interactive behaviours; later quiz behaviours spec).
- Item response theory (Rasch, 2PL), point-biserial for each distractor, KR-20 separate from alpha (alpha equals KR-20 for 0/1 items).
- Statistics across quizzes of different courses beyond the bank aggregate (a later report builder).
- Statistics of calculated-question variants (Moodle `variant` breakdown) beyond grouping by version; spec 120 decides if variants matter.
- Automatic actions on flags (never: teacher decides).

## Moodle import mapping

Moodle `quiz_statistics`, `question_statistics`, `question_response_analysis` and `question_response_count` are caches and are not imported (034 section 13). After importing Moodle attempts with marks (034 mapping), a calculation of the default key is queued per imported quiz, so imported exams get Kani statistics computed by Kani's formulas. Differences against Moodle's report for the same data are expected only where Kani differs (drawn-question discrimination FR-014, weighted facility FR-015, cloze random guess score).

## Open questions

1. Flag thresholds (facility 0.90 / 0.20, discrimination 30 / 50, DE 15, minimum 20 attempts): Moodle values plus guesses. Does the pilot quality office use other bands (some Iraqi QA guides use difficulty 0.30 to 0.70 as "acceptable")?
2. Should org_manager see response analysis with typed student text, or only numbers? Current answer: numbers and typed text (no names).
3. Debounce 15 minutes (Moodle 1 hour): confirm.
4. Should statistics be visible to the teacher before grades are released to students? Current answer: yes.
5. Should the bank aggregate include practice quizzes, or only quizzes with preset midterm/final? Guess: all.

## Changes needed in v1 specs

- 030: add `randomGuessScore(content): ?float` and `responseClasses(content, response, presentation)` to the grader contract (FR-110); add bank list optional columns and filter (FR-061 here).
- 033: `quiz_attempts.graded_at` must be set on every transition to `graded`, including after reopen and regrade, so the freshness watermark works; emit `AttemptReopened` and `AttemptsDeleted` with quiz id (already listed).
- 034: emit `AttemptGraded` with `quiz_id` and `graded_at`; mention statistics in the results tab navigation; section 12 "Item statistics" now points to 102.
- 061: add the four `quiz.statistics_*` settings; the `reports` queue must have a worker in production (health check already lists it).
