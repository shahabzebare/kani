# Grade export and finalise

Spec ID: 041 | Status: Draft | Version scope: v1 | Depends on: 040, 002, 003, 005 (SIS), 050 (notifications), 060 (audit log)

## 1. Summary

When a course's marks are complete, the teacher submits them; an exam committee approves or returns them; on approval the gradebook is finalised: locked, frozen into an immutable snapshot, exported as an Excel file in the registrar's template, released to students and pushed to the student information system (SIS) with retries and later reconciliation. A second round (resit) and committee decision marks are supported as configurable policies, because practice varies between colleges. A finalised course can only be reopened by the registrar with a written reason; the old snapshot is kept forever.

Several regional rules here (resit caps, decision-mark allowance, barred students) are **assumptions to verify with the pilot registrar**; they are marked "(guess)" and built as settings, not hard-coded.

## 2. Users and roles

| Role | What they do |
| --- | --- |
| teacher | Checks readiness, exports a provisional sheet, submits the course for approval, enters resit marks, answers returned submissions |
| assistant | Can export a provisional sheet if they can grade; cannot submit |
| org_manager | Head of department or dean; manages exam committees for their org unit; may approve when listed as a committee member; sees status of all courses in the unit |
| Exam committee member (membership, not a role) | A user listed in `exam_committee_members` for the course's org unit and term; approves or returns submissions; awards decision marks (chair or members with `can_award_decision_marks`) |
| registrar | Manages grading policies and export templates, pushes and reconciles with the SIS, reopens (unlocks) finalised courses with a reason, downloads any snapshot |
| site_admin | Everything the registrar can do, plus SIS driver configuration |
| student | Sees the final result after finalisation; never sees provisional exports |
| guest | No access |

Kani differs from a pure role model here: exam committees change every term and are scoped to an org unit, so they are data (membership rows), not a new role.

## 3. User stories

### US-1 Check readiness before submitting (P1)
As a teacher, I want a checklist of what blocks submission so that I fix problems before the committee sees them.

Acceptance scenarios
1. Given 87 active students, 2 with no Final exam mark and no absent flag, When I open "Finalise", Then the checklist shows blocker "2 students have no Final exam mark" with links to their cells, and the Submit button is disabled.
2. Given 3 assignment submissions are still in the grading queue, Then the checklist shows the warning "3 submissions not graded" and Submit stays enabled.
3. Given the SIS driver is active and 1 student has no student number, Then the blocker "1 student has no student number" is shown.
4. Given totals are being recomputed (040 `results_version < input_version`), Then the blocker "Totals are updating" is shown and clears automatically.
5. Given everything passes, Then Submit is enabled and shows the summary: 87 students, 71 pass, 16 fail, distribution by band.

### US-2 Submit for approval (P1)
As a teacher, I want to submit the course's marks to the exam committee so that they can approve them.

Acceptance scenarios
1. Given readiness passes, When I click Submit with note "Final exam marked twice", Then a submission (round first, version 1, status submitted) is created with a snapshot of all rows, the gradebook status becomes `submitted`, all items are locked, and committee members get an in-app and email notification.
2. Given the gradebook is `submitted`, When anyone tries to change a mark, Then it is rejected with "Marks are with the exam committee".
3. Given no exam committee exists for the course's org unit and term and the policy requires one, Then Submit is blocked with "No exam committee set for Department of Physics, 2026-2027 Semester 1".

### US-3 Committee approves or returns (P1)
As an exam committee member, I want to review a submission and approve it or return it with a reason so that only checked marks become official.

Acceptance scenarios
1. Given a submitted course, When I open it, Then I see the snapshot table (student number, name, coursework, final exam, total, band, pass), the band distribution, the pass rate, and a diff against any earlier version.
2. When I click Approve, Then the submission becomes `approved`, then `finalised` in the same transaction (unless the policy `separate_finalise_step` is on), and the teacher is notified.
3. When I click Return with reason "Check Final exam for students 21004 and 21017", Then the submission becomes `returned`, the gradebook status becomes `open`, items unlock, and the teacher is notified with the reason.
4. Given I am the teacher of the course and also a committee member, When I try to approve my own course, Then it is refused ("You cannot approve your own course") unless the policy `allow_self_approval` is on.

### US-4 Finalise and freeze (P1)
As a registrar, I want an immutable record of exactly what was approved so that later changes cannot alter the official result.

Acceptance scenarios
1. Given a submission is finalised, Then its rows and item details cannot be updated or deleted by anyone (database privilege and trigger), its `content_hash` (SHA-256) is stored, and the Excel file generated from it is stored with its own hash.
2. Given finalisation, Then all course items become `released`, the student view shows "Final result: 69, Medium, Pass", and students get one notification "Your final result for Physics I is available".
3. Given a letter scheme is edited after finalisation, Then the finalised snapshot still shows the band it had at finalisation (letter labels and boundaries are stored in the snapshot).

### US-5 Export the registrar sheet (P1)
As a registrar or teacher, I want an Excel file in the university's template so that it can be signed and filed.

Acceptance scenarios
1. Given a finalised snapshot, When I download the sheet, Then I get `PHYS101_2026-2027_S1_first_v1.xlsx` with the header block (university, college, department, course code and name, academic year, term, round, lecturer, generated at, snapshot ID and hash), one row per student in student-number order, and signature lines for lecturer, head of department and committee chair.
2. Given the user's locale is Arabic, Sorani or Badini, Then the sheet is right-to-left and headers are in that locale; numbers are numeric cells displayed with Western digits; student numbers are text cells (leading zeros kept).
3. Given a course that is not finalised, When the teacher exports, Then the file says "PROVISIONAL - NOT APPROVED" in the header and in the file name, and it is built from live results, not a snapshot.
4. Given the template column "Total in words" (guess: some registrars require it), Then the total is written in words in Arabic ("تسعة وستون") using the template's language setting.

### US-6 Push final grades to the SIS (P1)
As a registrar, I want finalised grades sent to the SIS automatically and reliably so that nobody retypes them.

Acceptance scenarios
1. Given a finalised submission and an active SIS driver, Then a push job is queued on the `sis` queue with idempotency key `sub-1532-v1`; on success each row is marked accepted and the submission shows "Sent to SIS 2027-01-28 10:42, 87 of 87 accepted".
2. Given the SIS returns HTTP 503, Then the job retries after 1, 5, 15, 60 and 360 minutes; after the 6th failure the status is `failed` and the registrar gets an in-app and email alert.
3. Given the SIS accepts 85 rows and rejects 2 ("student not registered in course"), Then the status is `partially_accepted`, the 2 rows show the SIS error code and message, and the registrar can retry those rows after fixing them in the SIS.
4. Given the same push is sent twice (worker crash after send), Then the SIS receives the same idempotency key and does not duplicate grades.
5. Given no SIS driver is configured (self-hosted university without BadinanSoft SIS), Then the SIS status is "Not applicable" and the Excel sheet is the hand-off.

### US-7 Reconcile with the SIS (P1)
As a registrar, I want Kani to compare what the SIS holds with the finalised snapshot so that silent differences are caught.

Acceptance scenarios
1. Given a nightly reconciliation run, When the SIS has 50 for student 21004 but the snapshot has 52, Then a mismatch is recorded ("21004: SIS 50, Kani 52") and the registrar sees it on the reconciliation screen; Kani never changes its own grades from the SIS.
2. Given all rows match, Then the submission shows "Reconciled 2027-01-29 02:00, 87 match".
3. When the registrar clicks "Re-push mismatched rows", Then only those rows are sent with a new idempotency key `sub-1532-v1-r1`.

### US-8 Reopen a finalised course (P1)
As a registrar, I want to reopen a finalised course with a written reason so that a proven error can be corrected without losing the original record.

Acceptance scenarios
1. Given a finalised submission v1, When I click Reopen with reason "Appeal 2027/114 approved by college council" (at least 10 characters), Then the gradebook status becomes `open`, items unlock, the teacher is notified, and v1 stays finalised with the flag "reopened".
2. Given the teacher corrects one mark and resubmits, Then version 2 goes through approval; on finalisation v1 becomes `superseded`, the export of v2 shows "Version 2 (replaces version 1)", and the SIS push is sent as a correction.
3. Given a teacher or org_manager tries to reopen, Then it is refused.

### US-9 Resit round (P2)
As a teacher, I want to enter second-round exam marks for students who failed so that their new result goes through the same approval.

Acceptance scenarios
1. Given first round v1 is finalised with 16 failing students and the policy has resit enabled, When I open "Resit round", Then a resit grade item (role resit, max equal to the Final exam's max, 60) is created and only the 16 eligible students are listed.
2. Given Lana's coursework is 30.00/40 equivalent (75%) and her resit mark is 33/60, Then her resit total is 0.4 x 0.75 + 0.6 x 0.55 = 63.000 -> 63.
3. Given the policy `resit_cap_mode = cap_total` with `resit_cap_percent = 50` (guess), Then Lana's official resit total is 50, band Acceptable, Pass, and the sheet shows both "calculated 63" and "official 50".
4. Given a student barred in the first round (policy `barred_may_resit = false`, guess), Then that student is not eligible.
5. Given a student with an accepted excuse for the first-round final exam (`excused_absent`), Then they sit the resit uncapped (guess: treated as a first attempt).
6. Then the resit round has its own submission (round resit, version 1) with the same submit, approve, finalise and SIS push flow.

### US-10 Decision marks (P2)
As an exam committee member, I want to add the allowed decision marks to a student just below the pass mark, with a reason, so that the college's rule is applied consistently and recorded.

Acceptance scenarios
1. Given the policy `decision_marks_enabled = true`, `decision_max_points = 3` (guess), mode `lift_to_pass`, and Shvan's official total is 48, When I award decision marks with reason "Committee decision 2027/07", Then 2 points are recorded (exactly the gap to 50), the snapshot row shows total 48, decision 2, final 50, Pass.
2. Given Omar's total is 45 (gap 5 > 3), Then the award is refused with "Gap of 5 exceeds the allowance of 3".
3. Given a student who already passed (total 55), Then the award is refused in mode `lift_to_pass`.
4. Given the policy `decision_max_courses_per_term = 2` (guess) and the student already received decision marks in 2 other courses this term, Then the award is refused and the 2 courses are listed.
5. Decision marks can only be awarded while the submission is `submitted` (before approval) and are part of what is approved.

### US-11 SIS-ready export without SIS driver (P3)
As a registrar at a university without the BadinanSoft SIS, I want a CSV in a configurable column layout so that our own SIS can import it.

Acceptance scenarios
1. Given template "SIS CSV" with columns student_number, course_code, term_code, total, letter_code, pass, When I export a finalised snapshot, Then I get UTF-8 CSV (with BOM) using those columns and Western digits.

## 4. Functional requirements

### Readiness and submission
- **FR-001** Readiness checks MUST be computed by one Action (`CheckFinaliseReadinessAction`) returning blockers and warnings; Submit MUST re-run it inside the submit transaction.
- **FR-002** Blockers MUST include: totals not up to date; any active student with no mark, no `absent` flag and no exclusion on an item with role `final_exam`; any active student with an empty course total; missing `users.student_number` when an SIS driver is active; missing `courses.sis_code` when an SIS driver is active; no exam committee when the policy requires one; an item override above its max (040 edge case).
  Moodle: no readiness concept; nearest is the "Recalculating grades" gate (`grade_regrade_final_grades_if_required()`, `public/lib/gradelib.php`).
- **FR-003** Warnings MUST include: ungraded submissions in assignments; items still `hidden` (they will be released on finalise); students with suspended enrolment; items marked "not counted".
- **FR-004** Submitting MUST, in one transaction: create a `grade_submissions` row (status `submitted`), write snapshot rows and item details from the current `staff` results, set `gradebooks.status = 'submitted'`, set `locked_at` on all items, write `grade_events` (`submitted`), and fire `GradeSubmissionSubmitted`.
  Moodle: closest is locking (`grade_item::set_locked()` cascading to grades; `grade_category::set_locked()`); no submission object.
- **FR-005** While the gradebook status is not `open`, every 040 input Action MUST refuse changes (one shared guard in the Actions).

### Approval
- **FR-006** Only members of the exam committee for the course's org unit (or the nearest ancestor unit with a committee) and term MAY approve or return. The course's own teachers MUST NOT approve unless `allow_self_approval` is on.
- **FR-007** Return MUST require a reason (10 to 1,000 characters) and MUST set gradebook status `open` and unlock items locked by submission (items the teacher locked earlier stay locked).
- **FR-008** Approve MUST record approver and time. With policy `approvals_required = 2` (default 1), the submission stays `submitted` until 2 different members approve.
- **FR-009** Approving MUST finalise in the same transaction unless `separate_finalise_step` is on, in which case a registrar finalises.

### Finalise and snapshot
- **FR-010** Finalising MUST, in one transaction: set submission status `finalised`; compute and store `content_hash` = SHA-256 over the canonical JSON of rows and item details (sorted by user_id, item position); store the letter scheme (bands, labels, rounding) and rules_version used; set gradebook status `finalised`; release all items and the course total; mark earlier finalised submissions of the same course and round `superseded`; dispatch `GenerateRegistrarSheet` and (if a driver is active) `PushGradesToSis`.
- **FR-011** Snapshot rows and item details MUST be immutable once the parent submission is finalised: a `BEFORE UPDATE OR DELETE` trigger refuses any change when the parent's status is `finalised` or `superseded`, and the app role has no TRUNCATE. While `submitted` or `returned`, rows may be rewritten (resubmit) or updated (decision marks) only by the Actions in this spec.
- **FR-012** The snapshot MUST store per student: user_id, student number, Arabic full name and Latin name as at finalisation, status (`graded`, `absent`, `excused_absent`, `barred`, `withdrawn`), coursework points, final exam points, resit points, calculated total, cap applied, decision points, official total, letter code and label (all locales), pass flag, resit eligibility; and per item: code, name, max, effective points, flags (override, excluded, absent, late penalty).
- **FR-013** Coursework points in the snapshot MUST be the course-points contribution of everything except items with role `final_exam` and `resit`; final exam points the contribution of `final_exam` items (so coursework + final = calculated total before rounding).
  Kani differs: Moodle has no item roles; its Excel export lists raw item columns only (`grade_export_xls::print_grades()`).
- **FR-014** Finalised snapshots MUST be kept forever and MUST NOT be deletable through the application, including when the course is deleted (course deletion is refused while finalised snapshots exist; archive instead).

### Export
- **FR-015** The registrar sheet MUST be generated from a snapshot for finalised submissions, and from live `staff` results (marked PROVISIONAL) otherwise.
  Moodle: `grade_export_xls::print_grades()` always exports live data, writes "time exported" as a raw Unix integer from `time()`, has no header block, signatures or RTL support (`MoodleExcelWorkbook` in `public/lib/excellib.class.php` has no right-to-left option).
- **FR-016** Templates MUST be defined by registrar or site_admin as an ordered list of columns from a fixed catalogue (section 5.6), a header block, signature lines, sheet direction (auto by locale, LTR, RTL) and number format; one template is the default. A course uses the template set on its org unit (nearest ancestor) or the default.
- **FR-017** Numeric columns MUST be numeric cells with the template's decimals; identifiers (student number, course code) MUST be text cells. All digits MUST be Western, including dates (`2027-01-28 10:42`, ISO order) and the header.
- **FR-018** Generated files MUST be stored as attachments with SHA-256 hash; downloading a finalised sheet twice MUST return the same bytes.
- **FR-019** Export generation MUST run on a queue job (default queue) and notify the requester when ready; files for courses under 500 students SHOULD be ready within 10 seconds.
- **FR-020** (P3) CSV and ODS exports MUST use the same template catalogue; CSV is UTF-8 with BOM, comma-separated, RFC 4180 quoting.
  Moodle: `public/grade/export/txt/`, `public/grade/export/ods/`.
- **FR-021** Every export MUST write an audit row (who, which submission or "provisional", template, file hash).
  Moodle: `\gradeexport_xls\event\grade_exported` fired in `public/grade/export/xls/export.php`.

### SIS write-back
- **FR-022** SIS write-back MUST go through an interface `SisGradeGateway` (section 5.5) with drivers `badinansoft_uoz`, `badinansoft_cihan` and `none`. The driver is a site setting; credentials are stored encrypted.
  Moodle: pull model only: grade publishing URL with a user key, IP restriction and expiry (`public/grade/export/key.php`, `create_user_key('grade/export', ...)`, gated by `$CFG->gradepublishing` in `dump.php`), and the `core_grades_update_grades` web service for pushing **into** Moodle (`public/lib/db/services.php`). Kani differs: Kani pushes out after finalisation.
- **FR-023** A push MUST be a queued job `PushGradesToSis` on the `sis` queue with `tries = 6`, backoff `[60, 300, 900, 3600, 21600]` seconds, retrying on network errors, timeouts, HTTP 408, 429 and 5xx; HTTP 4xx other than 408/429 MUST NOT be retried and MUST mark the push `rejected` with the SIS message.
- **FR-024** Every push MUST carry an idempotency key `sub-{submission_id}-v{version}` (suffix `-r{n}` for row re-pushes). If a driver reports that the SIS does not support idempotency keys, the job MUST first fetch the SIS state and send only rows that differ.
- **FR-025** The push result MUST be stored per row (`accepted`, `rejected` with code and message, `unchanged`) and summarised on the submission (`sis_status`).
- **FR-026** A nightly reconciliation job MUST, for every finalised submission pushed in the last 400 days, fetch SIS grades and compare student number, total, letter code and pass flag with the latest finalised snapshot, storing a reconciliation run with the list of mismatches. Kani MUST NOT change grades from SIS data.
  Moodle analogue: CSV import refuses to overwrite grades changed after export unless "force import" (`load_data.php`, `gradealreadyupdated`), and the export update buffer tracks `new`, `regrade`, `nochange` via `grade_grades.exported` (`grade_export_update_buffer::track()` in `public/grade/export/lib.php`).
- **FR-027** The registrar MAY re-push all rows or only mismatched or rejected rows; each re-push is a new push record.
- **FR-028** Payloads MUST contain only: SIS course code, term code, round, version, and per student: student number, official total, letter code, pass flag, status code, decision points, resit flag. No names, feedback or item marks are sent.

### Reopen (unlock)
- **FR-029** Only registrar and site_admin MAY reopen a finalised course, with a reason of 10 to 1,000 characters. Reopen MUST set gradebook status `open`, unlock submission-locked items, flag the finalised submission `reopened_at`/`reopened_by`/`reopen_reason`, and notify the teachers and committee chair.
  Moodle: `moodle/grade:unlock` is given to editing teachers (`public/lib/db/access.php`), so the person who locked can unlock with no reason. Kani differs: finalised results are institutional records.
- **FR-030** Students MUST keep seeing the last finalised result (labelled "Under review" after reopen) until a new version is finalised.
- **FR-031** The next submission of the same course and round MUST have version n+1, show a diff against version n on approval screens, and be pushed to the SIS as a correction (driver flag `is_correction`).

### Resit round (P2)
- **FR-032** A resit round MAY be opened by the teacher only after the first round is finalised and only when the effective policy has `resit_enabled = true`.
- **FR-033** Eligible students: first-round snapshot rows with `is_pass = false` and status `graded` or `absent`; plus status `excused_absent`; `barred` only if `barred_may_resit` (guess default false); `withdrawn` never.
- **FR-034** Opening the resit round MUST create one grade item with role `resit`, max equal to the sum of `final_exam` items' max, released `hidden`, in the same category and with the same weight as the first `final_exam` item; the gradebook status moves to `open` for resit entry only (only the resit item accepts marks; all other items stay locked).
- **FR-035** A student's resit total MUST be computed by the 040 calculator with `final_exam` items replaced by the resit item for that student; coursework values MUST be taken from the first-round snapshot, not from live data.
- **FR-036** The cap policy MUST be applied after rounding: `none`; `cap_total` (official = min(calculated, resit_cap_percent)); `cap_band` (band = min(calculated band, band at resit_cap_percent), total unchanged). `excused_absent` students are never capped. (All guesses; default `none` until the registrar configures.)
- **FR-037** The resit round MUST use the same submit, approve, finalise, export and SIS flow with `round = 'resit'`.

### Decision marks (P2)
- **FR-038** Decision marks MAY be awarded only by committee members with `can_award_decision_marks` (chair by default), only while the submission is `submitted`, with a reason (10 to 500 characters).
- **FR-039** In mode `lift_to_pass`, the awarded points MUST equal `pass_percent - official_total` (in course points), and the award MUST be refused when the student already passes or the gap exceeds `decision_max_points`. In mode `free` (guess, for colleges that add marks up to the allowance regardless of pass), points MUST be between 0.5 and `decision_max_points` and the final total MUST NOT exceed `gradebook.max_points`.
- **FR-040** When `decision_max_courses_per_term` is set, the Action MUST count the student's decision awards across all courses in the same term (one database per university makes this a single query) and refuse above the limit.
- **FR-041** Awarding or revoking a decision mark MUST update the submission's snapshot row (allowed while `submitted`), write a `grade_events` row (`decision_awarded`, `decision_revoked`) with reason, and recompute pass and band for that row.

### Policies
- **FR-042** Grading policies MUST be resolvable per course by walking up the org unit tree (department, college, university) to the nearest unit with a policy; the university-level policy always exists.
- **FR-043** The effective policy MUST be copied into the submission at submit time (`policy_snapshot`), so later policy edits do not change past submissions.

## 5. Business rules and calculations

### 5.1 Submission state machine

```mermaid
stateDiagram-v2
    [*] --> draft: readiness screen opened (no row yet)
    draft --> submitted: teacher submits (snapshot written, items locked)
    submitted --> returned: committee returns (reason)
    returned --> submitted: teacher resubmits (same version, snapshot rewritten)
    submitted --> approved: committee approves (approvals_required reached)
    approved --> finalised: same transaction, or registrar finalises if separate_finalise_step
    finalised --> superseded: a later version of the same course and round is finalised
    finalised --> finalised: reopened flag set by registrar (reason); gradebook open
    superseded --> [*]
```

Gradebook status (040 `gradebooks.status`) follows: `open` (draft, returned, after reopen) -> `submitted` -> `approved` -> `finalised`.

### 5.2 SIS status per submission

```mermaid
stateDiagram-v2
    [*] --> not_applicable: driver none
    [*] --> queued: finalised with driver active
    queued --> sending
    sending --> accepted: all rows accepted
    sending --> partially_accepted: some rows rejected
    sending --> rejected: request refused (4xx)
    sending --> retrying: network / 5xx / 429
    retrying --> sending: backoff elapsed
    retrying --> failed: 6th attempt failed
    accepted --> mismatch: reconciliation finds differences
    partially_accepted --> mismatch
    mismatch --> sending: registrar re-push
    failed --> sending: registrar retry
    accepted --> reconciled: reconciliation all match
    reconciled --> mismatch
```

### 5.3 Totals in the snapshot

```
calculated_percent = 100 x f_root_final            (040 calculator, staff audience; resit: final_exam replaced)
rounded            = round(calculated_percent, scheme.rounding_decimals, scheme.rounding_mode)
capped             = cap policy applied to rounded (resit only)
decision           = awarded decision points (converted to percent if max_points <> 100)
official           = capped + decision
band               = highest band with min_percent <= official (cap_band may lower it)
is_pass            = official >= pass_percent
coursework_points  = sum of contributions (course points) of items with role normal
final_exam_points  = sum of contributions of items with role final_exam (or resit)
```

Worked example (gradebook max 100, pass 50, scheme half-up 0 decimals, decision allowance 3, `lift_to_pass`):

| Student | Coursework (of 40) | Final (of 60) | Calculated | Rounded | Decision | Official | Band | Pass |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Ahmad | 30.00 | 39.00 | 69.000 | 69 | 0 | 69 | Medium | Yes |
| Shvan | 18.00 | 30.00 | 48.000 | 48 | 2 | 50 | Acceptable | Yes |
| Omar | 15.00 | 30.00 | 45.000 | 45 | refused (gap 5) | 45 | Fail | No |
| Dilan | 19.50 | 30.00 | 49.500 | 50 | 0 | 50 | Acceptable | Yes |

Resit example (cap_total 50): Lana coursework 30.00 + resit 33/60 x 60 = 33.00 -> calculated 63 -> official 50, Acceptable, Pass.

### 5.4 Retry schedule

| Attempt | Delay before attempt |
| --- | --- |
| 1 | immediate |
| 2 | 1 min |
| 3 | 5 min |
| 4 | 15 min |
| 5 | 60 min |
| 6 | 6 h |
| after 6 | status `failed`, alert registrar |

Request timeout 30 s; connect timeout 5 s. Circuit breaker: after 10 consecutive failures across submissions, pause the `sis` queue for 15 minutes and alert site_admin.

### 5.5 SIS gateway interface

```php
interface SisGradeGateway
{
    public function capabilities(): SisCapabilitiesData;                 // supportsIdempotencyKey, supportsCorrections, supportsResit, maxRowsPerRequest
    public function pushGrades(SisGradePushData $payload, string $idempotencyKey): SisPushResultData;
    public function fetchGrades(string $sisCourseCode, string $termCode, GradeRound $round): SisCourseGradesData;
}

final class SisGradePushData extends Data {               // spatie/laravel-data
    public function __construct(
        public string $sisCourseCode, public string $termCode, public GradeRound $round,
        public int $version, public bool $isCorrection,
        /** @var DataCollection<SisGradeRowData> */ public DataCollection $rows,
    ) {}
}
final class SisGradeRowData extends Data {
    public function __construct(
        public string $studentNumber, public string $officialTotal /* decimal string, Western digits */,
        public string $letterCode, public bool $isPass, public string $statusCode /* G, ABS, EXC, BAR, WD */,
        public string $decisionPoints, public bool $isResit,
    ) {}
}
```

Rows above `maxRowsPerRequest` are sent in chunks with keys `{key}-c{n}`. A fake driver (`FakeSisGradeGateway`) with scripted responses (success, 503 then success, partial, 422) is required for Pest tests.

### 5.6 Export column catalogue

| Key | Content | Cell type |
| --- | --- | --- |
| `row_no` | 1, 2, 3 ... | number |
| `student_number` | `users.student_number` | text |
| `name_ar` | full Arabic name (4 parts as from SIS) | text |
| `name_latin` | Latin name | text |
| `status` | localised status, or code (G, ABS, EXC, BAR, WD) per template | text |
| `coursework` | coursework points | number |
| `final_exam` | final exam points | number |
| `resit` | resit points (resit round) | number |
| `calculated_total` | before cap and decision | number |
| `decision` | decision points | number |
| `total` | official total | number |
| `total_words` | official total in words (Arabic or Kurdish, template setting) | text |
| `band_label` | localised band label | text |
| `band_code` | band code | text |
| `pass` | localised Pass / Fail | text |
| `item:<code>` | one gradebook item's points | number |
| `notes` | e.g. "Decision 2027/07", "Excused" | text |

Header fields: university name, college, department, course code, course name, academic year, term, round, lecturer(s), number of students, pass count, generated at (university time zone, ISO format), version, snapshot ID, first 12 hex characters of the content hash. Signature lines: label per locale and a blank line.

### 5.7 Defaults (all configurable in the university policy)

| Policy field | Default | Note |
| --- | --- | --- |
| `require_committee_approval` | true | false = teacher submit finalises directly (small private colleges) |
| `approvals_required` | 1 | 1 or 2 |
| `allow_self_approval` | false | |
| `separate_finalise_step` | false | |
| `release_on_finalise` | true | |
| `resit_enabled` | false | guess; enable per college |
| `resit_cap_mode` / `resit_cap_percent` | `none` / null | guess |
| `barred_may_resit` | false | guess |
| `decision_marks_enabled` | false | guess |
| `decision_mode` | `lift_to_pass` | guess |
| `decision_max_points` | null | guess (often quoted as up to 3 to 5) |
| `decision_max_courses_per_term` | null | guess |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View readiness, export provisional sheet | teacher, assistant (if `assistants_can_grade`) | course |
| Submit / resubmit | teacher | course |
| Approve, return | exam committee member (not own course unless allowed) | org unit + term |
| Award or revoke decision marks | committee chair or member with `can_award_decision_marks` | org unit + term |
| Finalise (when separate step) | registrar, site_admin | site |
| Reopen finalised course | registrar, site_admin | site |
| Open resit round, enter resit marks | teacher | course |
| Download finalised sheet | teacher, org_manager, committee members, registrar, site_admin | course / org unit / site |
| Manage exam committees | org_manager, registrar, site_admin | org unit / site |
| Manage grading policies | registrar, site_admin (org_manager may view) | site / org unit |
| Manage export templates | registrar, site_admin | site |
| Push, re-push, view SIS results and reconciliation | registrar, site_admin | site |
| Configure SIS driver and credentials | site_admin | site |
| View final result | student | own |
| Anything | guest | none |

## 7. Data model

```sql
create table grading_policies (
  id                       bigint generated always as identity primary key,
  org_unit_id              bigint not null unique references org_units(id) on delete cascade,  -- university root unit always has one
  require_committee_approval boolean not null default true,
  approvals_required       smallint not null default 1 check (approvals_required in (1,2)),
  allow_self_approval      boolean not null default false,
  separate_finalise_step   boolean not null default false,
  release_on_finalise      boolean not null default true,
  resit_enabled            boolean not null default false,
  resit_cap_mode           text not null default 'none' check (resit_cap_mode in ('none','cap_total','cap_band')),
  resit_cap_percent        numeric(7,4) check (resit_cap_percent between 0 and 100),
  barred_may_resit         boolean not null default false,
  decision_marks_enabled   boolean not null default false,
  decision_mode            text not null default 'lift_to_pass' check (decision_mode in ('lift_to_pass','free')),
  decision_max_points      numeric(6,3) check (decision_max_points > 0),
  decision_max_courses_per_term smallint check (decision_max_courses_per_term > 0),
  export_template_id       bigint references grade_export_templates(id) on delete set null,
  updated_by               bigint references users(id) on delete set null,
  created_at               timestamptz not null default now(),
  updated_at               timestamptz not null default now(),
  check (resit_cap_mode = 'none' or resit_cap_percent is not null),
  check (not decision_marks_enabled or decision_max_points is not null)
);

create table exam_committees (
  id           bigint generated always as identity primary key,
  org_unit_id  bigint not null references org_units(id) on delete restrict,
  term_id      bigint not null references terms(id) on delete restrict,
  name         jsonb not null,
  created_by   bigint references users(id) on delete set null,
  created_at   timestamptz not null default now(),
  unique (org_unit_id, term_id)
);

create table exam_committee_members (
  exam_committee_id bigint not null references exam_committees(id) on delete cascade,
  user_id           bigint not null references users(id) on delete restrict,
  role              text not null default 'member' check (role in ('chair','member')),
  can_award_decision_marks boolean not null default false,
  primary key (exam_committee_id, user_id)
);
create unique index exam_committee_one_chair on exam_committee_members (exam_committee_id) where role = 'chair';

create table grade_export_templates (
  id          bigint generated always as identity primary key,
  name        jsonb not null,
  format      text not null default 'xlsx' check (format in ('xlsx','csv','ods')),
  layout      jsonb not null,        -- validated by GradeExportLayoutData: ordered columns, header fields, signatures, direction, decimals
  is_default  boolean not null default false,
  updated_by  bigint references users(id) on delete set null,
  created_at  timestamptz not null default now(),
  updated_at  timestamptz not null default now()
);
create unique index grade_export_templates_one_default on grade_export_templates (is_default) where is_default;
-- JSONB justified: an ordered, user-defined layout read as a whole, never queried by field.

create table grade_submissions (
  id              bigint generated always as identity primary key,
  course_id       bigint not null references courses(id) on delete restrict,
  round           text not null default 'first' check (round in ('first','resit')),
  version         smallint not null check (version >= 1),
  status          text not null check (status in ('submitted','returned','approved','finalised','superseded')),
  submitted_by    bigint not null references users(id) on delete restrict,
  submitted_at    timestamptz not null,
  submit_note     text,
  returned_by     bigint references users(id) on delete restrict,
  returned_at     timestamptz,
  return_reason   text,
  finalised_by    bigint references users(id) on delete restrict,
  finalised_at    timestamptz,
  reopened_by     bigint references users(id) on delete restrict,
  reopened_at     timestamptz,
  reopen_reason   text,
  superseded_by_id bigint references grade_submissions(id) on delete restrict,
  policy_snapshot jsonb not null,    -- effective grading policy at submit (immutable copy)
  scheme_snapshot jsonb not null,    -- letter bands, labels, rounding at submit/finalise
  rules_version   smallint not null,
  content_hash    bytea,             -- set at finalise
  sheet_attachment_id bigint references attachments(id) on delete restrict,
  sis_status      text not null default 'not_applicable' check (sis_status in
                  ('not_applicable','queued','sending','retrying','accepted','partially_accepted','rejected','failed','mismatch','reconciled')),
  sis_status_at   timestamptz,
  created_at      timestamptz not null default now(),
  updated_at      timestamptz not null default now(),
  unique (course_id, round, version),
  check (status <> 'returned' or length(btrim(coalesce(return_reason,''))) >= 10),
  check (reopened_at is null or length(btrim(coalesce(reopen_reason,''))) >= 10),
  check (status not in ('finalised','superseded') or (finalised_at is not null and content_hash is not null))
);
create unique index grade_submissions_one_open on grade_submissions (course_id, round)
  where status in ('submitted','returned','approved');
create index on grade_submissions (sis_status) where sis_status in ('queued','retrying','failed','mismatch');

create table grade_submission_approvals (
  grade_submission_id bigint not null references grade_submissions(id) on delete cascade,
  user_id             bigint not null references users(id) on delete restrict,
  approved_at         timestamptz not null default now(),
  primary key (grade_submission_id, user_id)
);

create table grade_submission_rows (
  grade_submission_id bigint not null references grade_submissions(id) on delete restrict,
  user_id            bigint not null references users(id) on delete restrict,
  student_number     text,
  name_ar            text not null,
  name_latin         text,
  student_status     text not null check (student_status in ('graded','absent','excused_absent','barred','withdrawn')),
  coursework_points  numeric(10,5),
  final_exam_points  numeric(10,5),
  resit_points       numeric(10,5),
  calculated_percent numeric(9,5),
  cap_applied        boolean not null default false,
  decision_points    numeric(6,3) not null default 0 check (decision_points >= 0),
  decision_reason    text,
  decision_by        bigint references users(id) on delete restrict,
  official_total     numeric(7,3),
  letter_code        text,
  letter_label       jsonb,
  is_pass            boolean,
  eligible_for_resit boolean not null default false,
  primary key (grade_submission_id, user_id),
  check (decision_points = 0 or (decision_reason is not null and decision_by is not null))
);

create table grade_submission_items (
  grade_submission_id bigint not null references grade_submissions(id) on delete restrict,
  user_id         bigint not null references users(id) on delete restrict,
  grade_item_id   bigint not null references grade_items(id) on delete restrict,
  item_code       text,
  item_name       jsonb not null,
  item_role       text not null,
  max_points      numeric(8,3) not null,
  points          numeric(8,3),
  flags           text[] not null default '{}',   -- override, excluded, absent, late, dropped, not_counted
  primary key (grade_submission_id, user_id, grade_item_id)
);
-- Trigger refuse_change_when_frozen on rows and items: BEFORE UPDATE OR DELETE raise if parent status in ('finalised','superseded').
-- App role: no TRUNCATE; UPDATE/DELETE allowed by privilege but refused by the trigger once the parent is finalised or superseded.

create table sis_grade_pushes (
  id                  bigint generated always as identity primary key,
  grade_submission_id bigint not null references grade_submissions(id) on delete restrict,
  idempotency_key     text not null unique,
  scope               text not null check (scope in ('all','rejected','mismatched')),
  attempts            smallint not null default 0,
  status              text not null check (status in ('queued','sending','retrying','accepted','partially_accepted','rejected','failed')),
  last_http_status    smallint,
  last_error          text,
  request_hash        bytea not null,
  next_attempt_at     timestamptz,
  started_at          timestamptz,
  finished_at         timestamptz,
  created_by          bigint references users(id) on delete set null,   -- null = automatic
  created_at          timestamptz not null default now()
);

create table sis_grade_push_rows (
  sis_grade_push_id bigint not null references sis_grade_pushes(id) on delete cascade,
  user_id           bigint not null references users(id) on delete restrict,
  status            text not null check (status in ('accepted','rejected','unchanged')),
  sis_code          text,
  sis_message       text,
  primary key (sis_grade_push_id, user_id)
);

create table sis_reconciliations (
  id                  bigint generated always as identity primary key,
  grade_submission_id bigint not null references grade_submissions(id) on delete restrict,
  run_at              timestamptz not null default now(),
  run_by              bigint references users(id) on delete set null,   -- null = nightly job
  status              text not null check (status in ('match','mismatch','error')),
  matched_count       integer not null default 0,
  mismatches          jsonb not null default '[]',  -- [{user_id, student_number, field, kani, sis}]; a report, read as a whole
  error               text
);
create index on sis_reconciliations (grade_submission_id, run_at desc);
```

Notes:
- `grade_submissions.course_id` is `ON DELETE RESTRICT`: courses with finalised records are archived, not deleted (FR-014).
- `terms`, `org_units`, `attachments` are owned by the courses and users specs.
- 040 tables used: `gradebooks.status`, `grade_items.role` (`final_exam`, `resit`), `grade_results`, `grade_events` (adds event types `submitted`, `returned`, `approved`, `finalised`, `reopened`, `decision_awarded`, `decision_revoked`, `resit_opened`, `exported`).

Code layout: Actions `CheckFinaliseReadinessAction`, `SubmitGradesAction`, `ReturnSubmissionAction`, `ApproveSubmissionAction`, `FinaliseSubmissionAction`, `ReopenFinalisedCourseAction`, `OpenResitRoundAction`, `AwardDecisionMarkAction`, `RevokeDecisionMarkAction`, `BuildSnapshotAction`, `ResolveGradingPolicyAction`; jobs `GenerateRegistrarSheet`, `PushGradesToSis`, `ReconcileSisGrades` (nightly, chunked); Query Builders `GradeSubmissionQuery`, `SisGradePushQuery`; DTOs `ReadinessReportData`, `SnapshotRowData`, `GradeExportLayoutData`, SIS DTOs in section 5.5.

## 8. Events, notifications and audit

| Domain event | Notified | Channels | Audit |
| --- | --- | --- | --- |
| `GradeSubmissionSubmitted` | Committee members of the unit and term | In-app + email | `grade_events.submitted` |
| `GradeSubmissionReturned` | Course teachers | In-app + email + push | `returned` with reason |
| `GradeSubmissionApproved` | Course teachers | In-app | `approved` |
| `GradeSubmissionFinalised` | Teachers (in-app), students (in-app + push; email if opted in), registrar (daily digest of finalised courses) | as listed | `finalised` with content hash |
| `FinalisedCourseReopened` | Teachers, committee chair, org_manager | In-app + email | `reopened` with reason |
| `DecisionMarkAwarded` / `Revoked` | none (part of approval) | | event with reason |
| `ResitRoundOpened` | Eligible students (in-app + push): "Resit exam registration / date follows from your department" | as listed | `resit_opened` |
| `RegistrarSheetGenerated` | Requester | In-app with download link | `exported` with file hash |
| `SisPushSucceeded` | none (status visible) | | `activity_log` |
| `SisPushPartiallyRejected` / `SisPushFailed` | Registrar(s) | In-app + email | `activity_log` |
| `SisReconciliationMismatch` | Registrar(s) | In-app; email daily digest | `activity_log` |
| `SisCircuitOpened` | site_admin | In-app + email | `activity_log` |

WhatsApp is not used for this feature in v1 (official results must not depend on an unofficial bridge; see kani-mapping section 5).

## 9. Interface notes

- **Finalise tab** in the gradebook: a stepper "Check -> Submit -> Committee -> Final -> SIS" showing the current step, blockers and warnings as a checklist with links, and the band distribution as a small bar chart.
- **Committee inbox** (for committee members): list of submitted courses in their unit and term with filters (department, status), pass rate, number of students; open shows the snapshot table, diff to previous version (changed cells highlighted), Approve / Return, decision marks column (when enabled).
- **Registrar dashboard:** counts by status per college; SIS status column; failed pushes and mismatches at the top; actions Re-push, Reconcile now, Reopen.
- **Classic vs Modern:** Classic puts these under the course sidebar "Grades > Finalise" and an Administration area page for registrars; Modern uses a top-bar "Results" hub with cards per course and command palette ("Approve PHYS101").
- **Phone:** committee approve/return and status views work on phone (approval is often done from a phone); the snapshot table scrolls horizontally with student name frozen; export download only.
- **RTL:** stepper, tables and sheet mirror; numbers in `<bdi dir="ltr">`; Western digits everywhere, including file names and the Excel header.
- **Locales:** all 5 for labels, statuses, band labels, notifications; export headers use the requester's locale unless the template fixes one (registrar sheets are usually Arabic; guess).
- **Excel specifics:** sheet `setRightToLeft(true)` for RTL templates (PhpSpreadsheet); IBM Plex Sans Arabic as font name with Arial fallback; print area set, A4 portrait, header rows repeated on each printed page; freeze panes below the header; numeric cells `0.00` or `0`; no formulas (values only, so the file equals the snapshot). Note: Excel's own digit substitution setting on the reader's computer can show Arabic-Indic digits; cells stay numeric with Western digits in the file.

## 10. Performance and Octane notes

- Submit for 1,000 students x 30 items: snapshot insert via multi-row inserts in chunks of 500; whole transaction under 3 s; advisory lock on the course id to stop double submission.
- Readiness check: at most 8 queries (counts by condition), cached for 30 s per course and invalidated by `input_version`.
- Export: PhpSpreadsheet in a queue job (memory bound about 50 MB for 1,000 rows); never in the web request. Templates cached in Redis by `updated_at`.
- SIS: dedicated `sis` queue with 2 workers; per-host rate limit (default 5 requests/s) using Laravel `RateLimited` middleware; HTTP client created per job (no static clients holding credentials, Octane-safe).
- Reconciliation: nightly, chunked by 50 submissions per job, `WithoutOverlapping`; stops at 06:00 university time and continues the next night.
- No exam-queue use; finalise never competes with quiz traffic.

## 11. Edge cases

- Teacher changes a mark while a submit transaction runs: the advisory lock serialises; the mark save waits and then fails with "Marks are with the exam committee".
- Student enrolled after submission: not in the snapshot; the registrar sees "1 student not in finalised result" on the dashboard; requires reopen.
- Student unenrolled (withdrawn) before submit: included with status `withdrawn` if they have any mark, otherwise left out (guess: confirm with registrar).
- Student without Arabic name in SIS data: `name_ar` falls back to display name and readiness warns.
- Two committee members click Approve at the same time with `approvals_required = 1`: the first wins; the second gets "Already approved".
- Committee member removed from the committee between submit and approval: they can no longer approve (membership checked at action time).
- SIS accepts a push but the response is lost (timeout): retry sends the same idempotency key; the SIS answers "already processed" and Kani marks accepted.
- SIS changes a grade later by hand: reconciliation reports mismatch; Kani does nothing else.
- Policy changed while a submission is `submitted`: the submission keeps its `policy_snapshot`.
- Letter scheme lacks a band for a capped total (cap_band): falls back to the lowest passing band at or below the cap; if none, the cap is ignored and readiness warns.
- Resit mark entered for a student who is not eligible: rejected by the resit item guard.
- Decision marks when `gradebook.max_points` is 50 (not 100): points are in course points; `lift_to_pass` uses pass points = pass_percent x max / 100.
- Reopen requested while an SIS push is `retrying`: the push continues for the finalised version (it is still the official record); the next version is pushed as a correction after it is finalised.
- Excel export for 0 students: file with header and "No students" row; readiness would block submit anyway.
- Course deleted request with finalised snapshots: refused; offer archive.
- Clock: all times stored `timestamptz`; header and file name use the university time zone (default Asia/Baghdad).

## 12. Out of scope for v1

| Item | Later |
| --- | --- |
| Faculty-wide result sheets (all courses of a stage on one sheet, cumulative averages, GPA) | later "results and transcripts" spec |
| Transcript and graduation calculations | later |
| Third round or carry-over (تحميل) courses across years | later |
| Electronic signatures on the sheet | later (printed signatures in v1) |
| Pulling corrections from SIS into Kani | never (Kani is source of course results; SIS changes are reported only) |
| Grade publishing URL for SIS pull | never (push model) |
| Moderation / second marker sampling before submission | later (with multi-marker assignments) |

## 13. Moodle import mapping

Moodle has no submission, approval, resit or decision-mark data, so nothing maps into `grade_submissions`. On import of a past term's course (.mbz, later phase):
- Moodle `grade_items.locked` on all items is read as "finalised outside Kani": Kani creates no snapshot and shows "Imported, not finalised in Kani"; the registrar may finalise it as version 1 after review, with policy `require_committee_approval` bypassed by an explicit registrar action recorded with reason "Historical import".
- Moodle Excel/ODS exports (`grade/export/xls`) are not imported as snapshots.
- Moodle export settings (display types, decimals, profile fields from `grade_export_userprofilefields`) inform the default template only by hand.

## 14. Open questions

1. Who approves at the pilot university: a department exam committee (لجنة امتحانية), the head of department, or the college dean? One or two approvals? (Guess: department committee, one approval by any member.)
2. Resit rules: is the second-round result capped (total at 50, or band capped at "Acceptable"), and does an excused absence give an uncapped attempt? (Guess, configurable.)
3. Decision marks: the exact allowance (points), whether only to lift to pass or also between bands, and the limit per student per term or year. (Guess, configurable; default off.)
4. Barred students (محروم, e.g. absence limit exceeded): does Kani mark them (manual status set by teacher) or does the SIS send this status? Can they sit the resit?
5. The exact registrar template: columns, whether "total in words" is required, which language, signature lines, and paper size. Please share a real sheet from Zakho or Cihan-Duhok.
6. SIS API: does the BadinanSoft SIS for UoZ and Cihan support idempotency keys, corrections (version 2), resit rows, and a read endpoint for reconciliation? Response codes per row?
7. Should finalisation release results to students immediately, or does the college publish on a fixed date (then `release_on_finalise = false` plus a scheduled release)?
8. Should teachers see their own course's approval history and committee members' names?
9. Does withdrawal mid-term appear on the sheet (status W) or not at all?
