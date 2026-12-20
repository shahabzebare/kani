# Kani v1 feature specs

Spec-driven specifications for every Kani version 1 feature, written after a detailed reading of how Moodle 5.3.2 implements the same feature.

## In short

- **24 specs, 279 user stories, about 1,300 functional requirements.** Each requirement is one testable statement. Most have a "Moodle:" note giving the Moodle file and function it comes from, or a "Kani differs:" note saying why Kani does it differently.
- **Format:** close to GitHub Spec Kit. Each spec has user stories with Given/When/Then acceptance scenarios (ready to turn into Pest tests), functional requirements, rules and calculations, permissions, a PostgreSQL data model, events and notifications, interface notes, performance notes, edge cases, out of scope, Moodle import mapping and open questions.
- **Scope:** the brief's v1 plus the "must add" and "small" items from [kani-mapping](../moodle-research/kani-mapping.md). Those additions are not yet approved in the brief.
- **Status:** every spec is a Draft. The open questions at the end of each spec need answers from Shahab or the pilot university.

## Index

| ID | Spec | Stories | FRs |
| --- | --- | --- | --- |
| 001 | [Accounts and login](001-accounts-and-login/spec.md) | 15 | 75 |
| 002 | [Roles and permissions](002-roles-and-permissions/spec.md) | 14 | 49 |
| 003 | [Enrolment](003-enrolment/spec.md) | 12 | 42 |
| 004 | [Groups](004-groups/spec.md) | 10 | 30 |
| 005 | [SIS sync and bulk upload](005-sis-sync-and-bulk-upload/spec.md) | 12 | 55 |
| 010 | [Courses and sections](010-courses-and-sections/spec.md) | 13 | 56 |
| 011 | [Content items, rich text and files](011-content-items/spec.md) | 11 | 64 |
| 012 | [Course copy and reset](012-course-copy/spec.md) | 7 | 33 |
| 013 | [Completion and access rules](013-completion-and-access-rules/spec.md) | 9 | 41 |
| 020 | [Assignment submission](020-assignment-submission/spec.md) | 15 | 49 |
| 021 | [Assignment grading](021-assignment-grading/spec.md) | 12 | 46 |
| 030 | [Question bank and question types](030-question-bank/spec.md) | 13 | 92 |
| 031 | [Question import and export](031-question-import-export/spec.md) | 9 | 62 |
| 032 | [Quiz setup](032-quiz-setup/spec.md) | 14 | 63 |
| 033 | [Quiz attempts](033-quiz-attempts/spec.md) | 12 | 62 |
| 034 | [Quiz grading and results](034-quiz-grading-and-results/spec.md) | 10 | 68 |
| 040 | [Gradebook](040-gradebook/spec.md) | 16 | 56 |
| 041 | [Grade export and finalise](041-grade-export-and-finalise/spec.md) | 11 | 43 |
| 050 | [Notifications](050-notifications/spec.md) | 10 | 45 |
| 051 | [Announcements and discussions](051-announcements-and-discussions/spec.md) | 14 | 47 |
| 052 | [Dashboard and deadlines](052-dashboard-and-deadlines/spec.md) | 11 | 35 |
| 060 | [Activity and audit log](060-audit-log/spec.md) | 9 | 38 |
| 061 | [Site administration](061-site-administration/spec.md) | 12 | 55 |
| 062 | [Fixed reports](062-reports/spec.md) | 8 | 43 |

Suggested build order, matching the roadmap phases:
1. **Foundation:** 001, 002, 061 (settings core), 060, 010, 011, 003, 004, 005, 012, 013, 020, 021.
2. **Assessment:** 030, 032, 033, 034, 040, 041, 050, 051, 052.
3. **Reach:** 031, 062, then k6 load tests from 033.

## Moodle findings that changed the requirements

These came out of reading Moodle's code closely. Each one is behind at least one requirement.

1. **Moodle deletes grades** when a student is unenrolled (`grade_user_unenrol()` from `unenrol_user()`) or a user is deleted (`delete_user()`). In Kani, removing a member or archiving a user is a status change, and grades are never deleted (003, 001, 040).
2. **Moodle grades a quiz in the submit request.** Despite the background task, `process_attempt()` grades in the same request. Its autosave also stops for the last 2 minutes, and auto-submit can run about 2 minutes late. Kani grades on the exam queue, autosaves up to the deadline and sweeps every 5 seconds (033).
3. **Assignment deadlines are worked out in four places** that disagree about extensions and overrides. Kani has one table and one resolver (020).
4. **Late penalties** ignore faculty-level rules and store an inconsistent ratio (Moodle 5.3 had to freeze gradebooks, MDL-88407). Kani stores points, percent and rule set on each grade (020).
5. **Letters use the unrounded total**, so 49.996 shows as 50.00 but gets the band below. Out-of-range marks are clamped silently. Kani rounds first and rejects bad input (040).
6. **A GIFT import bug** (`$ans = '*'` in `question/format/gift/format.php`) makes some numerical answers accept any number, Eastern digits included. A single unsupported question also aborts a whole import (031).
7. **Teacher HTML is not cleaned** (`noclean` on pages) and `javascript:` URLs are allowed. Kani cleans on save and allows only http/https (011).
8. **"Login as" and "switch role" allow real actions.** In Kani, login as is read-only and time-limited, and student view blocks submitting (001, 002).
9. **SIS-style sync has weak mass-removal protection** (only an empty source is caught). Kani holds removals above 5% and 50 rows for approval (005).
10. **Lecturers can't use Moodle's Course copy** without `moodle/course:create`; they use Import. Kani's main path is "copy into the empty course the SIS created" (012).

## Cross-spec items still to align

Agents wrote the specs in parallel. These links between specs are agreed in principle but not yet written into every file:

- **010** should define `courses.group_mode`, `group_mode_forced` and `default_grouping_id` (004 and 002 use them). 020, 032 and 051 need `group_mode` and `grouping_id` on their tables.
- **001** should add `users.sis_synced_at` and `users.sis_hash`; **010** should add `courses.sis_synced_at` (005).
- **Course categories** are 002's `org_units` tree; 010 asks for `is_visible` and `description` columns there.
- **033** should emit `quiz.attempt.autosave_summary` for the audit log, follow 061's maintenance rules, and rename `quiz.attempt_reopened` to `quiz.attempt.reopened`.
- **040** reads assignment marks from an `assignment_current_grades` view (020) and quiz marks in batches on the `grades` queue (034).
- **061** should add `general.weekend_days` (default Friday and Saturday) for 012's date warnings.
- **012** relies on copy hooks in 020, 030, 032, 040 and 051 (`ContentTypeHandler::copyInto`, `DateShiftRegistry` and others).
- **Locale codes:** Badini `kmr-Arab`, Kurmanji `kmr`, Sorani `ckb`, Arabic `ar`, English `en` (an assumption to confirm).

## Decisions needed from Shahab

The full lists are in each spec. These matter most:

1. Approve the v1 additions in [kani-mapping](../moodle-research/kani-mapping.md) (course copy, CSV upload, groups, extensions, dashboard, audit log, quiz regrade and reopen, matching questions, grade finalise and SIS write-back, self-enrolment keys).
2. The real SIS APIs for Zakho and Cihan-Duhok: the contract in 005 and 041 is a proposal.
3. Registrar rules: pass mark, grade bands, rounding, resit and decision marks (041 and 040 use settings, with guessed defaults).
4. WhatsApp via WAHA: rate limits, who pays for WAHA Plus, and whether it may be used for password reset.
5. Whether teachers may reopen a quiz attempt the student submitted themselves, and whether assistants may grant extensions or regrade.
6. Retention: 13 months for activity logs, 60 months for grade and exam evidence.
