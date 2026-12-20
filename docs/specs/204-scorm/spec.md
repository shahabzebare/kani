# SCORM packages

Spec ID: 204 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, abilities), 003 (enrolment, `course_members`), 010 (courses, sections, outline cache), 011 (content items, files, uploads), 013 (completion), 040 (gradebook), 050 (notifications), 060 (audit log), 061 (site settings)

## 1. Summary

A teacher uploads a SCORM 1.2 or SCORM 2004 zip package (bought or authored e-learning) as a course item. Students open it in a player inside Kani. The package talks to Kani through the SCORM JavaScript API, and Kani stores each learner's progress, status, score and time per attempt. Kani turns the tracking into one grade item in the gradebook and into completion ticks, and gives teachers a per-student attempts report.

This spec covers SCORM 1.2 and SCORM 2004 (3rd and 4th edition) run-time with a "flow and choice" navigation subset. Full SCORM 2004 sequencing, AICC and remote/auto-updated packages are out of scope.

## 2. Why not planned, and what would change that

- **Little demand from universities.** The brief lists SCORM under "Not in version 1", and research (`features/03-activities.md` section 10) found that regional universities rarely author SCORM; it comes from purchased corporate courses. kani-mapping.md ranks it "later"; the coordinator moved it to "not planned" for the university product.
- **High cost for what it gives.** A correct player needs a client API shim for two standards, a sandboxed content origin (packages run arbitrary JavaScript), server-side validation of every CMI element, attempt and grade rules, and reports. Estimated 5 to 7 weeks for the slice below, more for sequencing.
- **Alternatives:** H5P (later item 4 in kani-mapping) covers most interactive content lecturers make. A package can also be hosted on an external SCORM cloud player and launched by LTI 1.3 (spec 205) with grades returned through AGS, so Kani never runs package code.
- **What would change it:** the "later markets" in the brief (training centres, company training) where buying SCORM courses is normal; or a ministry or accreditation body that distributes mandatory content (for example research ethics or lab safety) only as SCORM. Two paying clients asking for it would justify building this spec.

## 3. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns the SCORM item type on or off, sets the maximum package size and site defaults, sees every report |
| registrar | Reads reports (read-only) for quality audits |
| org_manager / org_viewer | Read reports for courses in their org unit |
| teacher | Uploads and replaces packages, sets attempts and grading rules, previews, reads reports, deletes attempts |
| assistant | Reads reports (own groups when the course uses separate groups); deletes attempts only if `assistants_can_grade` is on |
| student | Opens the package, resumes, starts a new attempt when allowed, sees own attempts and score |
| viewer | Opens the package in preview mode (no tracking saved) |
| guest | No access |

## 4. User stories

### US-1 Upload a SCORM package (P1)
As a teacher, I want to upload a SCORM zip as a course item so that students can take a bought e-learning course inside my course.

Acceptance scenarios:
1. Given course "LAB101" and file `safety-v3.zip` (18 MB) with `imsmanifest.xml` at the zip root declaring `schemaversion` "2004 4th Edition" and 4 SCOs, When I add a "SCORM package" item to section 2 and save, Then the item is created with status "Processing", and within 60 seconds it shows "Ready: SCORM 2004, 4 learning objects".
2. Given a zip whose manifest is at `course/imsmanifest.xml` (not at the root), When I save, Then the upload is refused with "imsmanifest.xml must be at the top level of the zip, not inside a folder".
3. Given a zip with no manifest anywhere, Then the upload is refused with "This is not a SCORM package: no imsmanifest.xml found".
4. Given a 260 MB zip and site maximum 200 MB, Then the upload is refused before processing with "Package is larger than 200 MB".
5. Given a zip containing an entry `../../etc/passwd` or a symlink, Then processing fails with "Package contains unsafe file paths" and nothing is extracted.

### US-2 Launch and resume (P1)
As a student, I want to open the package and continue where I stopped so that I can finish a 2-hour course in several sittings.

Acceptance scenarios:
1. Given I have no attempt, When I press "Start", Then attempt 1 is created and the first launchable SCO opens with `cmi.entry` = "ab-initio" (2004) or `cmi.core.entry` = "ab-initio" (1.2).
2. Given attempt 1 where SCO 2 saved `cmi.exit` = "suspend" and `cmi.location` = "page-7", When I press "Continue", Then SCO 2 opens with `cmi.entry` = "resume" and `cmi.location` = "page-7".
3. Given I close the browser tab while SCO 2 is running, Then the last values committed (auto-commit every 30 seconds and on page hide) are kept; at most the last 30 seconds of interaction are lost.
4. Given the item closes at 2027-04-01 23:59 (Asia/Baghdad), When I open it at 2027-04-02 08:00, Then I see "Closed on 1 April 2027 23:59" and no Start button.

### US-3 Tracking is trusted only after server validation (P1)
As a teacher, I want scores stored only if they are valid so that a student cannot type a score into the browser console.

Acceptance scenarios:
1. Given SCORM 1.2, When the SCO commits `cmi.core.score.raw` = "150", Then the server rejects that element with error 405 (out of range 0 to 100), stores the other valid elements of the same commit, and the response lists the rejected element.
2. Given SCORM 2004, When the SCO commits `cmi.score.scaled` = "1.5", Then it is rejected (range -1 to 1).
3. Given the request names attempt 3 but my current open attempt is 2, Then the whole commit is rejected with HTTP 409 and nothing is saved.
4. Given the item closed at 23:59, When a commit arrives at 00:03, Then it is accepted only if the attempt was started before closing and the commit arrives within the 10-minute grace window; otherwise HTTP 423 "Closed".

### US-4 Grade from the package (P1)
As a teacher, I want the package score to appear in the gradebook so that I don't type it by hand.

Acceptance scenarios:
1. Given grading method "Highest score of learning objects", max points 10, and a single-SCO package where I score `cmi.score.raw` 72 with `score.min` 0 and `score.max` 100, Then my attempt score is 0.72 and the gradebook item shows 7.20 / 10.
2. Given grading method "Average of learning objects" and 3 SCOs scored 80, 0 and 100 (all with max 100), Then the attempt score is 0.60 (the 0 counts), shown as 6.00 / 10.
3. Given grading method "Learning objects completed" and 4 SCOs of which 3 have status completed or passed, Then the attempt score is 0.75, shown as 7.50 / 10.
4. Given 3 attempts scoring 0.40, 0.90, 0.55 and "Attempt that counts" = Highest, Then the grade is 0.90; with Average it is 0.6167 (stored to 4 decimals, shown 6.17 / 10); with First it is 0.40; with Last it is 0.55.

### US-5 Attempts rules (P1)
As a teacher, I want to limit attempts and choose when a new attempt starts so that the course behaves like a test or like practice.

Acceptance scenarios:
1. Given max attempts 2 and both attempts finished, When I open the item, Then I see "You have used 2 of 2 attempts" and can only review.
2. Given "New attempt" = "When the previous one is complete" and attempt 1 has all SCOs completed, When I open the item, Then attempt 2 starts automatically.
3. Given "New attempt" = "Student chooses" and attempt 1 incomplete, Then no "Start new attempt" option is shown (only Continue).
4. Given "Lock after final attempt" is on and I used my last attempt, Then the package does not open at all (not even review).

### US-6 Completion (P1)
As a teacher, I want the item marked done when the package says the learner passed so that course progress is right.

Acceptance scenarios:
1. Given completion rule "Status passed or completed" and SCO 1 reports `cmi.success_status` = "passed", Then the item completion becomes `complete_pass`.
2. Given rule "Minimum score 70%" and my best scaled score is 0.68, Then the item stays incomplete.
3. Given rule "All learning objects completed" and 3 of 4 SCOs completed, Then the item is incomplete; when the 4th reports "completed", it becomes `complete`.

### US-7 Attempts report (P1)
As a teacher, I want to see each student's attempts, status, score and time so that I can follow up.

Acceptance scenarios:
1. Given 120 students, Then the report lists 120 rows with columns: student, attempts used, last access, status (not started / in progress / completed / passed / failed), grade, total time; sortable and filterable by group and status; downloadable as XLSX.
2. When I open one attempt, Then I see each SCO with status, score (raw, min, max, scaled), session count, total time and, for SCORM 2004, interactions (id, type, learner response, result, latency).

### US-8 Delete an attempt (P2)
As a teacher, I want to delete a student's attempt (for example after a technical fault) so that the student can try again.

Acceptance scenarios:
1. Given Rawan has attempts 1 and 2 with max attempts 2, When I delete attempt 2 with reason "Package crashed during power cut", Then attempt 2 is marked deleted (kept for audit), her attempts used becomes 1, the grade is recomputed from attempt 1, and `scorm.attempt_deleted` is audited with the reason.

### US-9 Replace the package (P2)
As a teacher, I want to upload a corrected version of the package without losing students' finished work.

Acceptance scenarios:
1. Given version 1 has 40 attempts (12 in progress), When I upload version 2, Then new attempts use version 2, the 12 in-progress attempts continue on version 1 until finished, and finished attempts keep their scores.
2. Given version 2 removes SCO "quiz-3", Then no tracking from version 1 is deleted.

### US-10 Preview without tracking (P2)
As a teacher or viewer, I want to open the package without creating attempts so that I can check it.

Acceptance scenarios:
1. Given I am a teacher, When I press "Preview", Then the player opens with `cmi.mode` = "browse" (2004) / `cmi.core.lesson_mode` = "browse" (1.2), `credit` = "no-credit", and commits are accepted by the client but nothing is written to the database.

## 5. Functional requirements

### 5.1 Package intake

- **FR-001** The content item type `scorm` MUST exist only when site setting `scorm.enabled` is true (default false). Existing items stay visible read-only if it is later turned off.
  - Kani differs: Moodle has no global switch beyond disabling the module.
- **FR-002** A package MUST be a zip whose `imsmanifest.xml` is at the zip root. A manifest found only in a sub-folder MUST be refused with a specific message.
  - Moodle: `scorm_validate_package()` in `public/mod/scorm/lib.php` returns `badimsmanifestlocation` when the name contains `imsmanifest.xml` but not at the root, `nomanifest` otherwise; it also accepts AICC `.cst` files. Kani differs: AICC refused.
- **FR-003** Package size MUST be at most `scorm.max_package_mb` (default 200, admin range 10 to 1024), checked before processing. Uncompressed total MUST be at most 4 times that and at most 20,000 entries (zip-bomb guard).
- **FR-004** Extraction MUST run on the `default` queue in job `ProcessScormPackage`, reject entries with absolute paths, `..` segments, symlinks or names over 255 bytes, and write files to the content disk under `scorm/{package_version_id}/`.
- **FR-005** The manifest parser MUST read: `schemaversion` (`1.2`, `CAM 1.3`, `2004 3rd Edition`, `2004 4th Edition`), default organization, the item tree (identifier, title, parent, sort order, `isvisible`), resources (`adlcp:scormtype` / `adlcp:scormType` = `sco` or `asset`, `href`, `xml:base`), `adlcp:masteryscore` (1.2), `adlcp:datafromlms` / `adlcp:dataFromLMS`, `adlcp:maxtimeallowed`, `adlcp:timelimitaction`, `adlcp:prerequisites` (1.2), `imsss:completionThreshold` and `imsss:minNormalizedMeasure` of the primary objective (2004).
  - Moodle: `scorm_parse_scorm()` and `scorm_get_manifest()` in `datamodels/scormlib.php`; data stored as key-value rows in `scorm_scoes_data`. Kani differs: typed columns.
- **FR-006** A package with zero launchable SCOs or assets MUST fail with "No launchable content in this package".
- **FR-007** The SCORM version MUST be detected from the manifest; an unknown `schemaversion` MUST be treated as SCORM 1.2 only if the manifest uses the `adlcp_rootv1p2` namespace, otherwise refused.
  - Moodle: `scorm_version_check()` falls back to SCORM 1.2 when the version is unknown (`scorm_check_mode()`), which silently runs 2004 packages with the wrong API.
- **FR-008** Each upload MUST create a new immutable `scorm_package_versions` row; the activity points to its current version. Replacing a package MUST NOT delete or move any existing attempt or tracking row.
  - Moodle: `scorm_parse_scorm()` matches old SCOs by `identifier`; for SCOs that disappear it calls `scorm_delete_tracks()` and deletes their rows, so a new package version silently deletes students' tracking. Kani differs: attempts are pinned to the version they started on (US-9).
- **FR-009** Package processing failure MUST leave the item in status `failed` with the parser message, notify the uploader in-app, and keep the previous version (if any) live.

### 5.2 Delivery and the player

- **FR-010** Package files MUST be served from a separate content origin (`SCORM_CONTENT_ORIGIN`, for example `content.uni.kani.app`) with a signed, short-lived (2 hours, renewable) path token per attempt, never from the main app origin and never with the session cookie.
  - Moodle: content is served by `scorm_pluginfile()` from the main site origin, so package JavaScript runs with the user's session; `mod/scorm:addinstance` carries `RISK_XSS` in `db/access.php`. Kani differs: a malicious or careless package cannot read Kani pages or cookies.
- **FR-011** The player page MUST host the SCO in an iframe (sandbox `allow-scripts allow-same-origin allow-forms allow-popups` relative to the content origin) and expose `window.API` (1.2) and `window.API_1484_11` (2004) from a small bridge loaded on the content origin, which forwards calls to the player by `postMessage` with origin checks.
- **FR-012** The bridge MUST implement the full run-time API: 1.2 `LMSInitialize`, `LMSFinish`, `LMSGetValue`, `LMSSetValue`, `LMSCommit`, `LMSGetLastError`, `LMSGetErrorString`, `LMSGetDiagnostic`; 2004 `Initialize`, `Terminate`, `GetValue`, `SetValue`, `Commit`, `GetLastError`, `GetErrorString`, `GetDiagnostic`, with the standard error codes (1.2: 0, 101, 201, 202, 203, 301, 401, 402, 403, 404, 405; 2004: 0, 101, 102 to 104, 111 to 113, 122, 123, 132, 133, 142, 143, 201, 301, 351, 391, 401 to 408).
  - Moodle: `datamodels/scorm_12.js` and `scorm_13.js` validate element names, read-only/write-only flags and formats with regular expressions and ranges.
- **FR-013** The bridge MUST commit dirty values: on `Commit`, on `Finish`/`Terminate`, every 30 seconds while dirty, and on `pagehide` using `navigator.sendBeacon`.
  - Moodle: auto-commit is off by default (`scorm/autocommit` = 0, 60-second timer when on); `request.js` uses synchronous XHR and falls back to the Beacon API on unload.
- **FR-014** The player MUST show a table of contents of the organization's items (side panel on wide screens, sheet on phones) with status icons, and Previous / Next / Exit buttons. Navigation MUST follow "flow" (next launchable item in tree order) and "choice" (any visible item unless prerequisites fail).
- **FR-015** For SCORM 1.2, `adlcp:prerequisites` MUST be evaluated (operators `&`, `|`, `~`, `=`, `<>`, `{n}` sets) against item statuses before allowing launch.
  - Moodle: `scorm_eval_prerequisites()` in `locallib.php`.
- **FR-016** Skip-view MAY be configured: `never` (default), `first_time` (open the player directly on the first visit), `always`.
  - Moodle: `skipview` with `SCORM_SKIPVIEW_NEVER/FIRST/ALWAYS`, capability `mod/scorm:skipview`.
- **FR-017** Initial values MUST be provided per SCO: learner id = Kani user public id (not username), learner name "Family, Given" per the standard, `credit`, `entry` ("ab-initio" when no status yet, "resume" when last exit was "suspend", else ""), `mode`, `launch_data`, `mastery_score` / `scaled_passing_score`, `max_time_allowed`, `time_limit_action`, `completion_threshold`, `total_time`, `location`, `suspend_data`, learner preferences.
  - Moodle: `get_scorm_default()` in `datamodels/scorm_12lib.php` and `scorm_13lib.php` uses `$USER->username` for `student_id`. Kani differs: usernames are often student numbers and the id is sent to third-party content; a stable opaque id is safer.

### 5.3 Tracking (server)

- **FR-018** Commit endpoint `POST /scorm/attempts/{attempt}/scos/{sco}/commit` MUST require an authenticated student of the course with an open attempt owned by the caller, and validate every element server-side against the data model of the package version (element name, read-only, data type, vocabulary, range, max length: `suspend_data` 4,096 characters for 1.2 and 64,000 for 2004; interactions and objectives up to 250 each).
  - Moodle: `public/mod/scorm/datamodel.php` stores every posted `cmi*` key through `scorm_insert_track()` with no server-side validation; only the JavaScript validates. It also takes the attempt number from the request without checking it against `maxattempt`. Kani differs: the server is the authority (US-3).
- **FR-019** Invalid elements MUST be rejected individually (others in the same commit saved) and returned in the response as `{element, error_code}`.
- **FR-020** Commits MUST be idempotent: each carries a client sequence number; a sequence number at or below the last stored one for that attempt and SCO MUST be acknowledged without writing.
- **FR-021** A commit MUST be refused (HTTP 423) when the activity is closed, except for attempts started before closing whose commit arrives within `scorm.close_grace_minutes` (default 10).
  - Moodle: `datamodel.php` checks login and `mod/scorm:savetrack` but not `timeclose`, so tracking is accepted after the closing date.
- **FR-022** `total_time` MUST be computed by the server as the sum of committed `session_time` values per SCO session, not taken from the client.
  - Moodle: `TotalTime()` in `scorm_12.js` adds `session_time` to `total_time` in the browser and posts the result, which the server stores as is.
- **FR-023** Core run-time values (status, success, score raw/min/max/scaled, progress measure, location, exit, total time, suspend data) MUST be stored as typed columns per attempt and SCO; interactions and objectives MUST be stored in their own tables; any other element MAY be stored in a `extra jsonb` column.
  - Moodle: EAV tables `scorm_scoes_value` + `scorm_element` (one row per element per attempt per SCO), which makes every report a pivot.
- **FR-024** On SCORM 1.2 `LMSFinish`, if `lesson_status` is still "not attempted" it MUST become "completed"; if `mastery_score` is set, mode is normal and credit is "credit", and a raw score exists, status MUST become "passed" when raw >= mastery score and "failed" otherwise. This MUST be done on the server when the finish commit arrives.
  - Moodle: `StoreData()` in `scorm_12.js` does this in the browser when `masteryoverride` is on (site default 1).
- **FR-025** For SCORM 2004, status MUST be evaluated per the standard: if `completion_threshold` is set and `progress_measure` is present, completion = completed when progress >= threshold else incomplete; if `scaled_passing_score` is set and `score.scaled` is present, success = passed when scaled >= passing score else failed.
- **FR-026** Option "Force completed" (1.2 only) MAY be offered: when on, a status of "incomplete" with a score present is stored as "completed".
  - Moodle: `forcecompleted` in `scorm_insert_track()`.
- **FR-027** Preview (browse / no-credit) sessions MUST NOT write to the database.

### 5.4 Attempts

- **FR-028** An attempt MUST belong to one user, one activity and one package version, numbered from 1 per user and activity.
- **FR-029** Max attempts MUST be 0 (unlimited) or 1 to 10. Default 0.
  - Moodle: `scorm_get_attempts_array()` offers 0 (no limit) to 6.
- **FR-030** "New attempt" policy MUST be one of `student_chooses` (default; offered only when the current attempt is complete), `on_complete` (start automatically when the current attempt is complete), `always` (every launch starts a new attempt).
  - Moodle: `forcenewattempt` (`SCORM_FORCEATTEMPT_NO/ONCOMPLETE/ALWAYS`) evaluated in `scorm_check_mode()`; an attempt is complete when every SCO's completion element is completed, passed or failed.
- **FR-031** A new attempt MUST NOT be created when max attempts is reached; the attempt counter is checked and incremented under a row lock on (activity, user).
- **FR-032** "Lock after final attempt" (default off) MUST block launch, including review, once the last allowed attempt is complete.
  - Moodle: `lastattemptlock` checked in `player.php` and `scorm_print_launch()`.
- **FR-033** An attempt is `in_progress` until every launchable SCO has a completion status of completed (or 1.2 passed/failed), then `complete`. A teacher MAY close an attempt by hand (`closed_by_teacher`).

### 5.5 Grading

- **FR-034** The activity MUST create one Kani grade item (spec 040, `source_type = 'scorm'`) unless grading method is `none`. Max points 1 to 1000, default 100, set by the teacher.
  - Moodle: `scorm_grade_item_update()` uses `maxgrade` (0 to 100 integer, default 100) or, for "learning objects", the count of launchable SCOs as `grademax`.
- **FR-035** Each SCO's score MUST be normalised to a fraction in [0, 1]: `score.scaled` when present and >= 0 (negative clamped to 0); else `(raw - min) / (max - min)` when max > min; else `raw / 100` when 0 <= raw <= 100; else no score.
  - Moodle: `scorm_grade_user_attempt()` sums or averages `score_raw` directly and ignores `score.min`, `score.max` and `score.scaled`; with grademethod Sum over 3 SCOs of 100 the raw grade is 300 against a max of 100. Kani differs: every package grades on the same 0 to 1 scale.
- **FR-036** Attempt score by grading method: `objects_completed` = completed-or-passed SCOs / launchable SCOs; `highest` = max SCO fraction; `average` = mean SCO fraction over SCOs that have a score, counting a score of 0; `sum` is not offered.
  - Moodle: grademethods `GRADESCOES`, `GRADEHIGHEST`, `GRADEAVERAGE`, `GRADESUM`. In `GRADEAVERAGE` a SCO is counted only when `!empty($userdata->score_raw)`, so a score of 0 is left out and the average goes up (US-4 scenario 2 tests this). Kani differs: zero counts; sum dropped because it only works with 1-SCO packages.
- **FR-037** Grade across attempts by "attempt that counts": `highest`, `average`, `first`, `last_complete`. Only attempts that have at least one score (or, for `objects_completed`, at least one SCO status) count. Deleted attempts never count. The result is stored as a fraction with 4 decimals and converted to points as `round(fraction × max_points, 2)`.
  - Moodle: `scorm_grade_user()`. `LASTATTEMPT` uses `scorm_get_last_completed_attempt()`, which matches the value "completed"/"passed" in any element (no element filter) and falls back to attempt 1 when none is complete. `AVERAGEATTEMPT` divides by the number of attempts that stored a score element (`scorm_get_attempt_count(..., true, true)`, kept for MDL-43222) but sums all attempts, and rounds to an integer with `round()`. `HIGHESTATTEMPT` caps at `maxattempt`, average does not. Kani differs: one consistent attempt set and 4-decimal precision.
- **FR-038** Grade recalculation MUST run in job `RecomputeScormGrade` (queue `default`, unique per activity and user, debounced 5 seconds) triggered by a commit that changes a status or a score, and by attempt deletion or a settings change. The job writes the activity result that the gradebook's `grade_marks` view reads; the gradebook recompute follows spec 040.
  - Moodle: `scorm_insert_track()` calls `scorm_update_grades()` synchronously inside the commit request for every score or completed/passed status; task `update_grades` exists as an ad hoc alternative.
- **FR-039** Changing grading method, attempt rule or max points MUST recompute all students' grades in one batch job and record the change in the audit log.

### 5.6 Completion and dates

- **FR-040** Completion conditions (spec 013, `completion_mode = 'auto'`) MAY combine: `complete_on_view`; status required (`passed`, `completed`, or either); minimum score percent (1 to 100, compared with the best attempt fraction × 100); all SCOs completed in one attempt.
  - Moodle: `classes/completion/custom_completion.php` rules `completionstatusrequired`, `completionscorerequired`, `completionstatusallscos`. The score rule compares any stored raw score with the integer threshold, across all attempts, so a raw score out of 200 can pass a 70 threshold at 35%. The all-SCOs rule counts statuses across all attempts, so SCO 1 done in attempt 1 and SCO 2 done in attempt 2 completes it. Kani differs: percent of normalised score, and all SCOs in the same attempt.
- **FR-041** `complete_pass` / `complete_fail` MUST follow success status when a status rule is used and the package reports success.
- **FR-042** Open and close dates MAY be set (timestamptz, entered in the university time zone). Close date appears in the dashboard deadlines (spec 052) as "Closes".
  - Moodle: `timeopen`, `timeclose`, calendar events `SCORM_EVENT_TYPE_OPEN/CLOSE` in `scorm_update_calendar()`.

### 5.7 Reports and data

- **FR-043** Teachers MUST get: an attempts overview (US-7), per-attempt detail, and an interactions report (per question id: number of learners, % correct) with XLSX export.
  - Moodle: report sub-plugins `report/basic`, `report/interactions`, `report/objectives`, `report/graphs`.
- **FR-044** Students MUST see their own attempts with status, score as points of max, and time spent, subject to gradebook release (spec 040) for the grade.
- **FR-045** Deleting attempts MUST be a soft delete with a reason (5 to 500 characters), audited, and followed by grade and completion recompute.
  - Moodle: `scorm_delete_attempt()` hard-deletes rows and fires `attempt_deleted`.
- **FR-046** Course copy (spec 012) MUST copy the activity and its current package version (blob shared, not duplicated) but no attempts.
- **FR-047** Tracking tables MUST be range-partitioned by month on `created_at`; tracking of deleted courses follows the course retention policy.

## 6. Business rules and calculations

### 6.1 Normalised SCO score

```
fraction(sco) =
  if scaled is not null:            clamp(scaled, 0, 1)
  elif max is not null and min is not null and max > min and raw is not null:
                                    clamp((raw - min) / (max - min), 0, 1)
  elif raw is not null and 0 <= raw <= 100:  raw / 100
  else: null
```

### 6.2 Attempt score

| Method | Formula | Empty result |
| --- | --- | --- |
| objects_completed (default for multi-SCO) | count(SCO with completion in {completed, passed}) / count(launchable SCO) | 0 if any SCO has a status, else null |
| highest (default for single SCO) | max(fraction) | null if no fraction |
| average | sum(fraction) / count(SCO with non-null fraction) | null if no fraction |

### 6.3 Final grade

```
counted = attempts where deleted_at is null and score is not null
highest       -> max(score)
average       -> round(avg(score), 4)
first         -> score of lowest attempt number in counted
last_complete -> score of highest-numbered attempt with status complete; if none, null
points = round(final_fraction * max_points, 2)
```

Worked example: max points 20, attempts 0.4000, 0.9000, 0.5500; average = 0.6167 -> 12.33 points.

### 6.4 Attempt state machine

```mermaid
stateDiagram-v2
  [*] --> in_progress: launch (no attempt or new attempt allowed)
  in_progress --> in_progress: commit
  in_progress --> complete: every launchable SCO completed
  in_progress --> closed_by_teacher: teacher closes
  complete --> [*]
  in_progress --> deleted: teacher deletes (reason)
  complete --> deleted: teacher deletes (reason)
  closed_by_teacher --> deleted: teacher deletes (reason)
```

### 6.5 Package version state machine

```mermaid
stateDiagram-v2
  [*] --> processing: upload
  processing --> ready: manifest valid, files extracted
  processing --> failed: invalid package
  ready --> superseded: newer version ready
  superseded --> purged: no attempts reference it and 30 days passed
```

### 6.6 Defaults and limits

| Setting | Default | Range |
| --- | --- | --- |
| `scorm.enabled` | false | bool |
| `scorm.max_package_mb` | 200 | 10 to 1024 |
| `scorm.close_grace_minutes` | 10 | 0 to 60 |
| Max attempts | 0 (unlimited) | 0 to 10 |
| Grading method | highest (1 SCO) / objects_completed (more) | objects_completed, highest, average, none |
| Attempt that counts | highest | highest, average, first, last_complete |
| Max points | 100 | 1 to 1000 |
| New attempt | student_chooses | student_chooses, on_complete, always |
| Auto-commit interval | 30 s | fixed |
| Content token lifetime | 2 h | fixed, renewed by player |

Time zone: open/close dates are stored as timestamptz and shown in the university time zone (spec 061); the close check uses server time.

## 7. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn SCORM on/off, site limits | site_admin | site |
| Add, edit, replace package, set grading | teacher (site_admin, org_manager acting in course) | course |
| Preview without tracking | teacher, assistant, viewer | course |
| Launch with tracking | student (active member) | own |
| View own attempts | student | own |
| View reports | teacher, assistant (own groups if separate), org_manager, org_viewer, registrar, site_admin | course / org unit / site |
| Delete or close an attempt | teacher; assistant if `assistants_can_grade` | course |
| Export report | teacher, org_manager, registrar, site_admin | course / org unit / site |

New abilities for the 002 enum: `scorm.manage`, `scorm.launch`, `scorm.view_reports`, `scorm.delete_attempts`.

Moodle: `mod/scorm:addinstance` (RISK_XSS), `viewreport`, `skipview` (student), `savetrack`, `viewscores`, `deleteresponses`, `deleteownresponses` in `public/mod/scorm/db/access.php`.

## 8. Data model

```sql
create table content_scorm (                      -- detail of content_items, type pinned
  content_item_id       bigint primary key,
  type                  text not null default 'scorm' check (type = 'scorm'),
  current_version_id    bigint,                   -- FK added after scorm_package_versions
  grading_method        text not null default 'highest'
                          check (grading_method in ('objects_completed','highest','average','none')),
  attempt_rule          text not null default 'highest'
                          check (attempt_rule in ('highest','average','first','last_complete')),
  max_points            numeric(8,3) not null default 100 check (max_points > 0 and max_points <= 1000),
  max_attempts          smallint not null default 0 check (max_attempts between 0 and 10),
  new_attempt_policy    text not null default 'student_chooses'
                          check (new_attempt_policy in ('student_chooses','on_complete','always')),
  lock_after_final      boolean not null default false,
  force_completed       boolean not null default false,
  mastery_override      boolean not null default true,
  skip_view             text not null default 'never' check (skip_view in ('never','first_time','always')),
  show_toc              boolean not null default true,
  opens_at              timestamptz,
  closes_at             timestamptz,
  completion_status_required text check (completion_status_required in ('passed','completed','either')),
  completion_min_percent smallint check (completion_min_percent between 1 and 100),
  completion_all_scos   boolean not null default false,
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade,
  check (closes_at is null or opens_at is null or closes_at > opens_at)
);

create table scorm_package_versions (
  id                bigint generated always as identity primary key,
  content_item_id   bigint not null references content_scorm(content_item_id) on delete cascade,
  version_no        integer not null,
  file_id           uuid not null references files(id) on delete restrict,   -- the zip (spec 011)
  standard          text check (standard in ('scorm12','scorm2004_3','scorm2004_4')),
  status            text not null default 'processing' check (status in ('processing','ready','failed','superseded','purged')),
  error_message     text,
  storage_prefix    text,                       -- scorm/{id}/ on the content disk
  uncompressed_bytes bigint,
  manifest_title    text,
  uploaded_by       bigint references users(id) on delete set null,
  created_at        timestamptz not null default now(),
  ready_at          timestamptz,
  unique (content_item_id, version_no)
);
alter table content_scorm add foreign key (current_version_id) references scorm_package_versions(id) on delete restrict;

create table scorm_scos (
  id                   bigint generated always as identity primary key,
  package_version_id   bigint not null references scorm_package_versions(id) on delete cascade,
  parent_id            bigint references scorm_scos(id) on delete cascade,   -- real FK, not identifier string
  identifier           text not null,
  organization         text not null,
  title                text not null,
  kind                 text not null check (kind in ('organization','item','sco','asset')),
  launch_href          text,                  -- relative to storage_prefix, with parameters
  position             integer not null,
  is_visible           boolean not null default true,
  mastery_score        numeric(6,2),          -- 1.2
  scaled_passing_score numeric(5,4),          -- 2004, -1..1
  completion_threshold numeric(5,4),          -- 2004, 0..1
  launch_data          text,
  max_time_allowed     interval,
  time_limit_action    text check (time_limit_action in ('exit,message','exit,no message','continue,message','continue,no message')),
  prerequisites        text,                  -- 1.2 expression
  unique (package_version_id, identifier),
  check ((kind in ('sco','asset')) = (launch_href is not null))
);

create table scorm_attempts (
  id                 bigint generated always as identity primary key,
  content_item_id    bigint not null references content_scorm(content_item_id) on delete cascade,
  user_id            bigint not null references users(id) on delete restrict,
  package_version_id bigint not null references scorm_package_versions(id) on delete restrict,
  attempt_no         smallint not null check (attempt_no >= 1),
  status             text not null default 'in_progress' check (status in ('in_progress','complete','closed_by_teacher')),
  score_fraction     numeric(5,4) check (score_fraction between 0 and 1),
  started_at         timestamptz not null default now(),
  last_commit_at     timestamptz,
  completed_at       timestamptz,
  deleted_at         timestamptz,
  deleted_by         bigint references users(id) on delete set null,
  delete_reason      text check (delete_reason is null or length(btrim(delete_reason)) between 5 and 500),
  unique (content_item_id, user_id, attempt_no),
  check ((deleted_at is null) = (delete_reason is null))
);
create index on scorm_attempts (content_item_id, user_id) where deleted_at is null;

create table scorm_sco_tracks (               -- one row per attempt and SCO, typed core values
  attempt_id        bigint not null references scorm_attempts(id) on delete cascade,
  sco_id            bigint not null references scorm_scos(id) on delete restrict,
  completion_status text check (completion_status in ('not attempted','incomplete','completed','unknown','passed','failed','browsed')),
  success_status    text check (success_status in ('passed','failed','unknown')),
  score_raw         numeric(12,4),
  score_min         numeric(12,4),
  score_max         numeric(12,4),
  score_scaled      numeric(5,4) check (score_scaled between -1 and 1),
  score_fraction    numeric(5,4),            -- computed by 6.1
  progress_measure  numeric(5,4) check (progress_measure between 0 and 1),
  location          text check (length(location) <= 1000),
  exit_mode         text,
  suspend_data      text check (length(suspend_data) <= 64000),
  total_time        interval not null default '0',
  session_count     integer not null default 0,
  last_sequence     bigint not null default 0,  -- idempotency (FR-020)
  extra             jsonb not null default '{}',-- rare elements: comments, learner preferences
  updated_at        timestamptz not null default now(),
  primary key (attempt_id, sco_id)
);

create table scorm_interactions (
  id               bigint generated always as identity,
  attempt_id       bigint not null references scorm_attempts(id) on delete cascade,
  sco_id           bigint not null references scorm_scos(id) on delete restrict,
  n                smallint not null check (n between 0 and 249),
  interaction_id   text not null,
  kind             text,             -- true-false, choice, fill-in, long-fill-in, matching, performance, sequencing, likert, numeric, other
  learner_response text,
  correct_responses jsonb,           -- list of patterns
  result           text,             -- correct, incorrect, unanticipated, neutral, or a number
  weighting        numeric(8,4),
  latency          interval,
  recorded_at      timestamptz,
  created_at       timestamptz not null default now(),
  primary key (id, created_at),
  unique (attempt_id, sco_id, n, created_at)
) partition by range (created_at);

create table scorm_objectives (
  attempt_id     bigint not null references scorm_attempts(id) on delete cascade,
  sco_id         bigint not null references scorm_scos(id) on delete restrict,
  n              smallint not null check (n between 0 and 249),
  objective_id   text not null,
  success_status text, completion_status text,
  score_scaled   numeric(5,4), score_raw numeric(12,4), score_min numeric(12,4), score_max numeric(12,4),
  primary key (attempt_id, sco_id, n)
);

create table scorm_results (                 -- activity result read by grade_marks (spec 040)
  content_item_id  bigint not null references content_scorm(content_item_id) on delete cascade,
  user_id          bigint not null references users(id) on delete restrict,
  final_fraction   numeric(5,4),
  final_points     numeric(8,3),
  attempts_used    smallint not null default 0,
  computed_at      timestamptz not null default now(),
  primary key (content_item_id, user_id)
);
```

Notes: no `university_id` (one database per university). `scorm_interactions` is the only partitioned table (monthly), because it is the one that grows per question per attempt. Models and Query Builders: `ScormPackageVersion` (`ScormPackageVersionQuery::ready()`), `ScormAttempt` (`ScormAttemptQuery::forLearner()`, `notDeleted()`), `ScormScoTrack`. Actions: `UploadScormPackageAction`, `ProcessScormPackage` (job), `StartScormAttemptAction`, `CommitScormTrackingAction`, `CloseScormAttemptAction`, `DeleteScormAttemptAction`, `RecomputeScormGrade` (job). DTOs: `ScormCommitData`, `ScormElementErrorData`, `ScormAttemptSummaryData`.

## 9. Events, notifications and audit

| Domain event | Fired by | Notification | Audit (spec 060) |
| --- | --- | --- | --- |
| `ScormPackageUploaded` | UploadScormPackageAction | none | `scorm.package_uploaded` (version, size, sha256) |
| `ScormPackageReady` / `ScormPackageFailed` | ProcessScormPackage | uploader: in-app (failed also email) | `scorm.package_failed` with message |
| `ScormAttemptStarted` | StartScormAttemptAction | none | `scorm.attempt_started` (activity_log) |
| `ScormStatusChanged` | CommitScormTrackingAction | none | `scorm.status_changed` (activity_log, old/new) |
| `ScormScoreSubmitted` | CommitScormTrackingAction | none | `scorm.score_submitted` (activity_log) |
| `ScormAttemptDeleted` | DeleteScormAttemptAction | student: in-app "Your attempt 2 at {title} was reset by {teacher}" | `scorm.attempt_deleted` with reason (audit_log) |
| `ScormGradingChanged` | UpdateScormSettingsAction | none | `scorm.grading_changed` old/new (audit_log) |
| `ScormTrackingRejected` | CommitScormTrackingAction | none | `scorm.tracking_rejected` with element and value, rate-limited to 1 per attempt per minute (helps detect tampering) |

New notification types (spec 050 catalogue): `scorm.package_failed` (normal; teacher; email On, push On, WhatsApp X) and `scorm.attempt_reset` (normal; student; email Off, push On, WhatsApp X). Grade release notifications come from spec 040.

Moodle: events `sco_launched`, `scoreraw_submitted`, `status_submitted`, `cmielement_submitted`, `attempt_deleted`, `report_viewed`, `interactions_viewed`, `tracks_viewed` in `classes/event/`. Moodle sends no notifications for SCORM.

## 10. Interface notes

- **Item page:** title, description, "Attempts: 1 of 2", last score, "Start" / "Continue" / "Start new attempt" / "Review". Classic: inline in course page column; Modern: card with primary button.
- **Player:** full-screen route; content iframe fills the space; a slim top bar (back to course, item title, TOC toggle, Exit). TOC is a side panel at 1024 px and wider (inline-start side, so on the right in RTL), a bottom sheet on phones. Previous/Next in the bar's inline-end. "Saving..." indicator when a commit is pending, "Saved 14:32" after.
- **RTL:** Kani's chrome follows the user's locale (Badini `kmr-Arab`, Sorani `ckb`, Arabic `ar` are RTL; Kurmanji `kmr` and English `en` LTR); the package content keeps its own direction (no `dir` injected). Arrows for Previous/Next mirror in RTL.
- **Digits:** scores, attempt numbers and times in Western digits in every locale.
- **Phone-first:** many packages are fixed 1024×768 Flash-era HTML; the player offers "Rotate your phone" and pinch-zoom, and warns teachers on upload when the manifest or launch page declares a fixed width over 800 px (best effort).
- **Report:** standard Kani data table with sticky first column, group filter, status chips, XLSX export.

## 11. Performance and Octane notes

- Commit endpoint budget: 3 queries (attempt + lock, upsert track, insert interactions batch) and p95 under 80 ms. No grade computation in the request (FR-038).
- Load: 500 learners committing every 30 s = about 17 commits per second, far below the quiz targets; commits run on the main web pool, never the `exam` queue or exam Redis.
- Package files are served by the web server / CDN from the content origin with long cache headers keyed by version id; PHP only checks the token (or a signed URL validated at the edge).
- Report: one query with window functions over `scorm_attempts` + `scorm_results`; interactions report from a nightly aggregate for packages over 50,000 interaction rows.
- Octane: the manifest parser and validator are stateless services; per-package data-model rules cached in Redis by version id, never in static properties.

## 12. Edge cases

- Package calls `LMSFinish` twice: second call returns "false" with error 101 (1.2) / 113 (2004); nothing stored.
- Package never calls `Initialize` but sets values: bridge returns 301/132; nothing stored.
- Two tabs on the same attempt: last-writer-wins per element; sequence numbers per tab are scoped by a tab id, so neither is dropped as a duplicate; the TOC shows "Open in another tab" warning.
- Student unenrolled mid-attempt: commits refused (403); attempt and grade kept (Kani never deletes grades on unenrol, spec 003).
- Teacher changes max attempts from 3 to 1 while students have 2 attempts: no attempts deleted; those students cannot start more; grades unchanged except by the attempt rule.
- Score reported only as raw 8 with max 10 and no min: min treated as 0 -> 0.80.
- Package reports `score.raw` = "85.5abc": rejected (error 405 / 406).
- Clock skew in `session_time` (for example "PT99999H"): values over 24 hours per session are clamped to 24 hours and flagged in the attempt detail.
- Network drop for 10 minutes: bridge queues commits in memory and IndexedDB and replays them in order when online; the player shows "Offline, progress will be saved when you reconnect".
- Package with external links to `http://`: shown as mixed content blocked; teacher warned at upload.
- Very large `suspend_data` above the limit: rejected with 405/406 and the package shows its own error; teacher sees the rejection count in the report.

## 13. Out of scope (not planned)

- Full SCORM 2004 sequencing and navigation (rollup rules, global objectives, `adl.nav.request` beyond continue/previous/choice). Moodle stores the model in 6 `scorm_seq_*` tables and evaluates it in `datamodels/sequencinglib.php`, but `datamodel.php` overwrites the result of `scorm_seq_overall()` with `'true'`, so in practice it is not enforced either.
- AICC HACP and AICC packages; external manifest URLs; "local sync" auto-updating packages (`updatefreq`).
- xAPI / cmi5 (a better modern standard; would be its own spec).
- Popup window mode and custom popup sizes (Moodle `popup`, `width`, `height`, `winopt*`).
- Per-group recordings of attempts or group-based attempts.
- AI analysis of interactions.

## 14. Moodle import mapping

| Moodle (.mbz `activities/scorm_<id>/`) | Kani |
| --- | --- |
| `scorm.xml`: `name`, `intro` | `content_items.title`, `description` |
| `scormtype` = local + `package` file area zip | new `scorm_package_versions` (version 1) processed through FR-002 to FR-007 |
| `scormtype` = external, localsync, aiccurl | not imported; listed in the import report |
| `version` AICC | not imported |
| `grademethod` 0/1/2/3 | `objects_completed` / `highest` / `average` / sum -> `highest` with warning |
| `whatgrade` 0/1/2/3 | `highest` / `average` / `first` / `last_complete` |
| `maxgrade` | `max_points` (gradebook item max from `grade_items.grademax` wins when different) |
| `maxattempt`, `forcenewattempt` 0/1/2, `lastattemptlock`, `forcecompleted`, `masteryoverride`, `skipview` | same-named Kani fields |
| `timeopen`, `timeclose` (Unix seconds) | `opens_at`, `closes_at` (timestamptz) |
| `completionstatusrequired` bitmask (2 passed, 4 completed, 6 either), `completionscorerequired`, `completionstatusallscos` | `completion_status_required`, `completion_min_percent` (as is, with warning that Kani uses percent), `completion_all_scos` |
| `scorm_scoes` tree (`parent` string identifiers) | `scorm_scos` rebuilt from the package manifest, not from the backup rows |
| user data `scorm_attempt` + `scorm_scoes_value` | optional: imported into `scorm_attempts` / `scorm_sco_tracks` by pivoting elements (`cmi.core.lesson_status` / `cmi.completion_status`, `cmi.success_status`, `*.score.*`, `*.total_time`, `cmi.suspend_data`, `cmi.location` / `cmi.core.lesson_location`); interactions `cmi.interactions_N.*` to `scorm_interactions`; then grades recomputed with Kani rules and differences listed |

## 15. Open questions

1. Is there any pilot or client with SCORM content today (for example ministry-mandated safety courses)? Guess: no for universities, yes for training centres.
2. Should Kani prefer xAPI/cmi5 over SCORM if this is ever built? Guess: build SCORM 1.2 and 2004 first because purchased catalogues still ship SCORM.
3. Content origin: is a second subdomain per university acceptable for self-hosted installs (needs DNS and TLS)? Fallback: a path on the main origin with a strict CSP sandbox, weaker isolation.
4. Should a student's learner name be sent to third-party packages at all? Default here: yes ("Family, Given") with a site switch to send the public id only.

## Changes needed in v1 specs

| Spec | Change |
| --- | --- |
| 011 | Add `scorm` to the `content_items.type` CHECK and a `content_scorm` detail table; allow a `files` owner for package zips (purpose `scorm_package`) |
| 040 | Add `scorm` to `grade_items.source_type`; add `scorm_results` to the `grade_marks` view |
| 013 | Register SCORM completion conditions (status required, minimum percent, all SCOs) as type-specific auto conditions |
| 002 | Add abilities `scorm.manage`, `scorm.launch`, `scorm.view_reports`, `scorm.delete_attempts` |
| 050 | Add notification types `scorm.package_failed`, `scorm.attempt_reset` |
| 061 | Add settings `scorm.enabled`, `scorm.max_package_mb`, `scorm.close_grace_minutes`; config `SCORM_CONTENT_ORIGIN` in `.env` |
