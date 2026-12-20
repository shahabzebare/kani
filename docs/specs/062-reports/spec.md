# Fixed reports with Excel export

Spec ID: 062 | Status: Draft | Version scope: v1 | Depends on: 060 (rollups `course_activity_daily`, `user_login_daily`, audit events), 061 (settings, Administration area), 002 (`staff_roles`, `org_units`), 003 (`course_members`), 004 (groups), 010 (courses, terms), 020 and 021 (submissions, extensions), 033 (quiz attempt states, overrides), 040 and 041 (course total, released and finalised states), 050 (message students, `report.export_ready`).

## Summary

Kani v1 ships 7 fixed reports, not a report builder: course participation, not opened / not submitted, grade distribution, enrolment per org unit, quiz attempt overview for the exam office, login activity, and inactive students. Each report has a fixed set of filters, a clear permission rule, an on-screen table and chart, and Excel (XLSX) and CSV export that works in right-to-left locales. Reports read small rollup tables and domain tables, never the raw log for more than one day.

## Users and roles

| Role | Reports used |
| --- | --- |
| site_admin | All 7, site-wide |
| registrar (acts as exam office) | R4 Enrolment, R5 Quiz attempts, R6 Login activity, R7 Inactive students, R3 Grade distribution; site-wide |
| org_manager (dean, head of department) | R1, R2, R3, R4, R5, R7 for courses in their org unit subtree |
| org_viewer (quality assurance) | R3 and R4 in aggregate form only (no student names) for their unit |
| teacher | R1, R2, R3, R5, R7 for own courses |
| assistant | R1, R2, R7 for own courses (group-limited); R3 and R5 only if `assistants_can_grade` |
| student, guest | None |

## User stories

### US-1 (P1) See how each student participates in my course
As a teacher, I want one table of every student with last access, views, submissions and quiz attempts so that I can spot who is falling behind.

Acceptance scenarios:
1. Given course `CS-101` with 120 active students and the period "Last 4 weeks" (`2027-01-18` to `2027-02-14`), When the teacher opens R1, Then each row shows SIS ID, name, group, last access (date-time), active days, item views, submissions, quiz attempts, and the table is sorted by last access ascending (least active first).
2. Given student Dilan never opened the course, Then her last access shows "Never" and she appears first.
3. Given the course uses separate groups and assistant Shivan is in group "A" only, When Shivan opens R1, Then only group A students appear and the group filter offers only "A".
4. Given today is `2027-02-14 11:00`, Then counts include today's activity up to the latest flushed event, and the footer says "Data up to 2027-02-14 10:59".

### US-2 (P1) Find who has not opened or not submitted an activity
As a teacher, I want a list of students who did not open or did not submit an assignment or quiz so that I can message them before the deadline.

Acceptance scenarios:
1. Given assignment "Lab 3" due `2027-02-20 23:59` with 120 students, 84 submitted, 21 opened but did not submit, 15 never opened, When the teacher opens R2 for "Lab 3" with status "Not submitted", Then 36 rows show, each with status "Opened, not submitted" or "Not opened", last view time, and extension due date if any.
2. Given student Hawre has an extension to `2027-02-25`, Then his row shows "Extension until 2027-02-25 23:59" and he is still listed as not submitted.
3. When the teacher selects all 15 "Not opened" students and clicks "Send message", Then a message composer opens with those 15 recipients and the message goes through the notifications pipeline (in-app plus each student's chosen channels).
4. Given a quiz, Then statuses are "Not opened", "Not started", "In progress", "Submitted" and "Auto-submitted"; the "Not submitted" filter shows the first three.

### US-3 (P1) See the grade distribution of a course
As a head of department, I want the distribution of course totals in the university's grade bands so that I can compare sections before the exam committee.

Acceptance scenarios:
1. Given 80 graded students in `MATH-101` with course totals as percentages, and default bands Fail 0 to < 50, Pass 50 to < 60, Medium 60 to < 70, Good 70 to < 80, Very good 80 to < 90, Excellent 90 to 100, When the dean opens R3, Then a bar chart and a table show the count and percent per band, plus mean, median, standard deviation, minimum, maximum and pass rate, all with 2 decimals.
2. Given a student with exactly `100.00`, Then they count in Excellent; given `49.995` rounded display `50.00` but stored `49.995`, Then they count in Fail (bands use the stored value, not the rounded display).
3. Given 5 students without a course total, Then they are excluded from statistics and shown as "Not graded: 5".
4. Given the dean selects "Compare groups", Then one row per group shows count, mean, median and pass rate.
5. Given an org_viewer opens R3, Then they see bands and statistics but no student list and no export of names.

### US-4 (P1) Count enrolments per department
As a registrar, I want students, teachers and courses per college and department for a term so that I can report to the presidency.

Acceptance scenarios:
1. Given term `2026-2027 S2`, When the registrar opens R4, Then a tree table shows each college with its departments: active courses, distinct students, distinct teachers, students active in the last 14 days, and percent active; college rows sum their departments without double counting a student enrolled in two departments.
2. Given a student enrolled in 6 courses of the same department, Then the department's distinct student count includes her once.
3. Given an org_manager of the College of Engineering, Then only that college and its departments appear.

### US-5 (P1) Exam office overview of a quiz
As a registrar (exam office), I want every enrolled student's attempt status and times for an exam so that I can handle complaints and reopen requests quickly.

Acceptance scenarios:
1. Given quiz "Final exam" with 240 enrolled students: 231 submitted by the student, 4 auto-submitted at the deadline (`submitted_by = timer`), 2 in progress, 3 not started, When the registrar opens R5, Then the summary shows these 4 counts plus average duration of submitted attempts (`41 min 12 s`) and the table lists 240 rows.
2. Given Rawa's attempt started `09:00:04`, submitted `09:47:31`, with 46 autosaves, Then her row shows start, finish, duration `47 min 27 s`, state "Submitted", autosaves 46, last autosave `09:47:10`, grade (if released or if the viewer can see unreleased grades), and a link to the attempt timeline in the audit log (060).
3. Given the attempt's start IP differs from its submit IP, When a site admin views R5, Then the row shows an "IP changed" marker with both addresses; a teacher sees no marker and no IPs.
4. Given attempt 9001 was reopened by teacher Hana, Then the row shows "Reopened by Hana at 2027-01-15 10:20" from the audit log.
5. Given 3,000 enrolled students, Then the first page renders in under 800 ms and the XLSX export of all rows completes in under 30 seconds.

### US-6 (P1) Watch login activity
As a site admin, I want daily logins, unique users by role and failed logins so that I see adoption and attacks.

Acceptance scenarios:
1. Given the range `2027-01-01` to `2027-01-31`, When the admin opens R6, Then a line chart shows per day: successful logins, unique users, failed logins; a table shows the same per day, and a breakdown of unique users by role (student, teacher, staff).
2. Given 1,420 failed logins on `2027-01-12`, Then a breakdown shows them by reason (wrong password 1,103, no such user 290, locked out 27).
3. Given the filter "Never logged in" and role student, Then a list of active students with no login ever is shown with SIS ID, name, org unit and account creation date, exportable.

### US-7 (P2) Find inactive students across my unit
As a head of department, I want students who have not been active in any of their courses for 14 days so that advisers can contact them.

Acceptance scenarios:
1. Given threshold 14 days and today `2027-03-01`, When the dean opens R7, Then every active student enrolled in at least one active course of the department whose last activity in any such course is before `2027-02-15 00:00` (or never) is listed with last activity, number of courses, and courses with zero activity.
2. Given a teacher opens R7 inside course `CS-101`, Then the same rule applies to that course only.
3. Given the threshold is changed to 7, Then the list updates and the export file name contains `inactive-7d`.

### US-8 (P1) Export any report to Excel
As any report user, I want an Excel file I can open on my phone or laptop so that I can share it with the committee.

Acceptance scenarios:
1. Given R1 with 120 rows and the user's locale `ckb`, When they click "Excel", Then an `.xlsx` downloads immediately with: sheet right-to-left, frozen header row, column headers in `ckb`, SIS IDs as text (leading zeros kept), date-times as real Excel date cells formatted `yyyy-mm-dd hh:mm` in `Asia/Baghdad`, numbers with Western digits, and a second sheet "About" listing report name, filters, generated by, generated at and "data up to".
2. Given R5 with 3,000 rows, Then the export streams directly (limit 20,000 rows for direct download).
3. Given R6 "Never logged in" with 45,000 rows, Then the export is queued on `reports`, the user gets an in-app notification with a link valid for 24 hours, and only the requesting user can download it.
4. Given the user chooses CSV, Then the file is UTF-8 with BOM and comma separator, so Excel shows Kurdish and Arabic text correctly.

## Functional requirements

### Framework

- FR-001 Each report MUST be a class implementing `FixedReport` with: key (`participation`, `not_submitted`, `grade_distribution`, `enrolment_by_unit`, `quiz_attempts`, `login_activity`, `inactive_students`), title lang key, a spatie/laravel-data filter DTO with validation, `authorize(User, FilterData)`, a dedicated Query Builder method that returns rows, column definitions (key, lang key, type `text`, `id_text`, `int`, `decimal2`, `percent2`, `datetime`, `date`, `duration`), optional summary and chart data.
  - Moodle: report plugins each hand-build their SQL and `flexible_table` (`public/report/participation/index.php`, `public/report/outline/index.php`, `public/report/progress/index.php`); the report builder defines datasources with entities, columns and filters (`public/reportbuilder/classes/local/report/`, datasources in `*/classes/reportbuilder/datasource/`). Kani takes the builder's idea of typed columns and filters but keeps the set fixed.
- FR-002 Reports MUST be reachable from: Course > Reports (R1, R2, R3, R5, R7), Administration > Reports (all permitted), and the dean's unit page (R1 to R5, R7 with unit filter).
- FR-003 Every report view with filters MUST record `report.viewed` and every export `report.exported` in the audit log (060) with report key and filters.
  - Moodle: `\report_participation\event\report_viewed`, `\report_log\event\report_viewed`, `\report_outline\event\report_viewed` are triggered with the filter values.
- FR-004 Reports MUST page on screen at 50 rows (keyset or offset on a stable sort), and show totals from the same filtered query.
- FR-005 Period filters MUST offer: last 7 days, last 4 weeks, this term, custom range; custom range max 400 days; the default is "this term" when a current term exists, else last 4 weeks.
  - Moodle: participation report offers 1 to 6 days, 1 to 9 weeks, 2 to 11 months and last year, limited to dates after the course's creation (`report_participation_get_time_options()` in `public/report/participation/locallib.php`).
- FR-006 Activity-based numbers MUST come from `course_activity_daily` for complete past days plus, for today, a live count from the current `activity_log` partition for the selected course(s) only; the page MUST state "Data up to <time of latest flushed event>".
- FR-007 Suspended course members MUST be excluded by default with a filter "Include suspended"; members whose enrolment ended before the period MUST be excluded.
- FR-008 Separate-groups rules MUST apply: a teacher or assistant limited to groups sees only their groups' students, and group filters list only their groups.
  - Moodle: participation report uses `groups_allgroups_course_menu()` and stops with "notingroup" when the user has no visible group; progress report requires `moodle/site:accessallgroups` to see all groups in separate mode (`public/report/progress/index.php`).
- FR-009 Student identity columns MUST be SIS ID and display name; email and phone MUST NOT appear in any report except R6 "Never logged in" for site_admin and registrar (needed to contact them).

### R1 Course participation

- FR-010 One row per student (role `student`, status active) with: SIS ID, name, groups, last access in course (max `last_seen_at`; "Never" if none ever), active days in period (count of days with any row), item views, actions, submissions, quiz attempts started, in the selected period.
- FR-011 Default sort: last access ascending, "Never" first; all columns sortable.
- FR-012 A second view "By item" MUST list each visible content item and activity with views and distinct students in the period, plus "students who never opened".
  - Moodle: `report/outline` counts `COUNT('x')` views, `COUNT(DISTINCT userid)` and `MAX(timecreated)` per course module where `crud = 'r'` and `anonymous = 0`, for all users, including teachers (`public/report/outline/index.php`). Kani differs: counts students only, so teacher previews do not inflate the numbers.

### R2 Not opened / not submitted

- FR-013 Input: one assignment or quiz in the course. Output: one row per student with status from this fixed list: assignment `not_opened`, `opened_not_submitted`, `draft`, `submitted`, `submitted_late`; quiz `not_opened`, `not_started`, `in_progress`, `submitted`, `auto_submitted`. Quiz statuses derive from 033 attempt `state` (`not_started`, `in_progress`; `submitted`, `needs_grading`, `graded` all count as submitted) and `submitted_by` (`timer` gives `auto_submitted`); a pre-created `not_started` attempt with no view event is `not_opened`.
- FR-014 "Opened" MUST mean at least one `content.viewed` (or `assignment.viewed`, `quiz.viewed`) event for that activity by that student since the activity became visible, read from `audit`/`activity` data via rollup per item (see Data model `course_item_views`).
- FR-015 Rows MUST show the student's effective due date (extension or override, else activity due date) and whether it has passed.
- FR-016 Filter presets: "Not submitted" (all statuses except submitted ones), "Not opened", "All".
- FR-017 Users with the right to message students MUST be able to select rows and send a message via the notifications pipeline; the report MUST NOT send anything automatically.
  - Moodle: participation report counts events per user for one activity, role and period, action `view` (`crud = 'r'`) or `post` (`c`, `u`, `d`), only `edulevel = LEVEL_PARTICIPATING` and origin `web` or `ws`, shows "Yes (n)" or "No", and offers "Select all No" plus "Send a message" (`public/report/participation/index.php`, `locallib.php report_participation_get_crud_sql()`). It counts `COUNT(DISTINCT l.timecreated)`, so two events in the same second count once. Kani differs: status is taken from submission and attempt tables, not inferred from log action letters.

### R3 Grade distribution

- FR-018 Input: course (or several courses of one unit for org roles), grade item (default course total), grade state filter: `all`, `released`, `finalised` (default `released` for org roles, `all` for teachers).
- FR-019 Percentage per student: `pct = final_grade / max_grade * 100` using stored numeric values (`numeric(10,5)`), not rounded display values. Students with no final grade or with the grade item excluded are counted as "Not graded" and left out of statistics.
- FR-020 Band membership: band i contains `lower_i <= pct < upper_i`, except the top band which contains `pct = 100` (and above, for extra credit). Negative percentages count in the lowest band.
  - Moodle: `quiz_report_grade_bands()` uses `FLOOR(grade / bandwidth)`, moves the perfect grade into the last band and adds negative bands into band 0 (`public/mod/quiz/report/reportlib.php`); band count is chosen automatically between 11 and 20 (`get_bands_count_and_width()` in `public/mod/quiz/report/overview/report.php`). Kani differs: bands follow the university's grading scale, set by `reports.grade_bands`.
- FR-021 Default bands (`reports.grade_bands`): `[0, 50, 60, 70, 80, 90, 100]` with labels Fail, Pass, Medium, Good, Very good, Excellent (lang keys), and pass threshold `reports.pass_mark_percent = 50`. Site admins MAY change both; bands MUST be strictly increasing, start at 0 and end at 100.
- FR-022 Statistics: n, mean (arithmetic), median (`percentile_cont(0.5)`), population standard deviation (`stddev_pop`), min, max, pass rate (`count(pct >= pass_mark) / n * 100`). All shown with 2 decimals, half-up rounding.
- FR-023 "Compare groups" and, for org roles, "Compare courses" MUST show one row per group or course with n, mean, median, pass rate.
- FR-024 For org_viewer, the report MUST return only aggregates; any band with fewer than 5 students MUST show "fewer than 5" instead of the count when the viewer is org_viewer (small-cell protection).

### R4 Enrolment per org unit

- FR-025 Input: term (required), org unit (default: viewer's top unit or university). Output: a tree of org units with, per unit including its subtree: active courses (status `active` in the term), distinct students with an active `student` membership in those courses, distinct teachers (`teacher` role), distinct students active in the last 14 days (any rollup row), percent active (`active / students * 100`, 2 decimals; 0 when students = 0).
- FR-026 Distinct counts MUST be computed per unit over the subtree (ltree `<@`), never by summing child rows.
- FR-027 Unit names MUST show in the viewer's locale from `org_units.name` JSONB, falling back to the default locale.

### R5 Quiz attempt overview (exam office)

- FR-028 Input: one quiz. Summary: enrolled students, not opened, not started, in progress, submitted, auto-submitted, reopened count, average and median duration of submitted attempts, earliest start, latest finish.
- FR-029 One row per enrolled student (latest attempt by default; option "All attempts"): SIS ID, name, group, attempt number, state, started at, submitted at, submitted by (`student`, `timer`, `teacher`), duration (`submitted_at - started_at`), effective deadline (with overrides and extensions from 033), autosave count and last autosave time (from 033's attempt data, or the `quiz.attempt.autosave_summary` audit event, 060 FR-007), device changes (from 033 `attempt_events` `device_change`), grade (only when released, or when the viewer can grade), reopen history (who, when, reason, extra minutes, from `attempt_events`).
  - Moodle: attempt states `notstarted`, `inprogress`, `overdue`, `submitted`, `finished`, `abandoned` (`public/mod/quiz/classes/quiz_attempt.php`); the attempts report can show "enrolled users with attempts", "without attempts" or "all" (`attempts_report::ENROLLED_WITH`, `ENROLLED_WITHOUT`, `ENROLLED_ALL` in `public/mod/quiz/classes/local/reports/attempts_report.php`). Kani maps states from the quiz spec; this report adds the exam-office columns (autosaves, reopen history) that Moodle spreads over the logs.
- FR-030 Site admins (and registrar when `audit.registrar_sees_network` is on) MUST see start IP, submit IP (from 033 `attempt_events`) and an "IP changed" marker; the marker MUST be described as informational ("mobile networks change addresses") and MUST NOT change any status.
- FR-031 The report MUST NOT allow reopening or regrading from its rows; it links to the quiz's own actions (quiz spec) where the viewer has permission.

### R6 Login activity

- FR-032 Input: date range (max 400 days), role filter (`student`, `teacher`, `staff`, all), org unit (by course membership or staff role). Output per day: successful logins, unique users, failed logins with known user, failed logins without known user; per role unique users.
- FR-033 Failed login breakdown by reason uses the reason codes from 060 FR-009.
- FR-034 Sub-views: "Never logged in" (active users with `last_login_at` NULL) and "Not logged in since <date>"; both list SIS ID, name, role, org unit, created date, and for site_admin and registrar email and phone.
- FR-035 Data MUST come from `user_login_daily` and `login_failures_daily` (060); today's numbers from the live partition.

### R7 Inactive students

- FR-036 Input: threshold days N (default 14, allowed 3 to 120), scope (course, org unit, site), term. A student is inactive when they have an active `student` membership in at least one active course in scope and `max(last_seen_at)` over those courses is before `today_start - N days` (site time zone), or they have no activity in scope at all.
- FR-037 Rows: SIS ID, name, org unit, courses in scope, last activity (date-time or "Never"), courses with no activity ever.

### Export

- FR-038 Every report table MUST export to XLSX and CSV with the filters on screen. Direct streaming up to 20,000 rows; 20,001 to 500,000 queued on `reports`; more than 500,000 refused with a message to narrow filters.
- FR-039 XLSX MUST be written with a streaming writer (OpenSpout) with: header row frozen and bold, column types per FR-001 (`id_text` as text; `datetime` as Excel date in site time zone, format `yyyy-mm-dd hh:mm`; `decimal2` format `0.00`; `percent2` as number with `0.00"%"` format, not multiplied), sheet right-to-left when the user's locale is RTL, column widths set from header length (min 10, max 50), and an "About" sheet with report title, filter values in words, generated by, generated at, data up to, Kani version.
- FR-040 CSV MUST be UTF-8 with BOM, comma separator, CRLF line endings, values quoted when needed, dates `yyyy-mm-dd hh:mm`.
- FR-041 File names MUST be `<report-key>_<scope-code>_<yyyymmdd-hhmm>.xlsx` using Latin characters only (course or unit code, never translated names), e.g. `quiz_attempts_CS-101_20270115-1030.xlsx`.
- FR-042 Queued export files MUST be stored privately, downloadable only by the requester through a signed URL valid 24 hours, and deleted after 24 hours by a scheduled job.
- FR-043 Exports MUST apply exactly the same authorization and column rules as the screen (no extra columns such as IP unless the viewer can see them).
  - Moodle: report downloads use the `dataformat` plugins (CSV, Excel, ODS, JSON, HTML, PDF) through `flexible_table::is_downloading()`; the log report closes the session and streams (`\core\session\manager::write_close()` in `public/report/log/index.php`).

## Business rules and calculations

| Item | Rule |
| --- | --- |
| Day boundary | Site time zone (`general.timezone`, default `Asia/Baghdad`) |
| Period "this term" | From the current term's start date 00:00 to now; term from courses spec |
| Active day | A day with at least one `course_activity_daily` row for that student and course |
| Last access | `max(last_seen_at)` over rollup rows plus today's live events |
| Percent | `part / whole * 100`, 2 decimals half-up; 0.00 when whole = 0 |
| Duration display | `H h M min S s` (omit zero hours), Western digits; export as seconds in a numeric column plus a text column |
| Grade bands | FR-020, FR-021 |
| Median | `percentile_cont(0.5)` over percentages |
| Standard deviation | Population (`stddev_pop`) |
| Inactive | FR-036 |
| Export limits | 20,000 direct; 500,000 queued; 24-hour link |

Report R2 assignment status:

```mermaid
stateDiagram-v2
    [*] --> not_opened
    not_opened --> opened_not_submitted: first view
    opened_not_submitted --> draft: file or text saved
    draft --> submitted: submit before effective due
    draft --> submitted_late: submit after effective due
    opened_not_submitted --> submitted: submit before effective due
    opened_not_submitted --> submitted_late: submit after effective due
    submitted --> draft: teacher reverts to draft
```

## Permissions

| Report | Roles allowed | Scope |
| --- | --- | --- |
| R1 Course participation | site_admin; org_manager; teacher; assistant (group-limited) | site; unit subtree; own course |
| R2 Not opened / not submitted | site_admin; org_manager; teacher; assistant (group-limited) | site; unit subtree; own course |
| R2 Send message to selected | teacher; assistant; org_manager | own course; unit subtree |
| R3 Grade distribution | site_admin, registrar; org_manager; org_viewer (aggregate only, FR-024); teacher; assistant if `assistants_can_grade` | site; unit subtree; own course |
| R4 Enrolment per unit | site_admin, registrar; org_manager; org_viewer | site; unit subtree |
| R5 Quiz attempts | site_admin, registrar; org_manager; teacher; assistant if `assistants_can_grade` | site; unit subtree; own course |
| R5 IP columns | site_admin; registrar if `audit.registrar_sees_network` | site |
| R6 Login activity | site_admin, registrar | site |
| R6 email and phone columns | site_admin, registrar | site |
| R7 Inactive students | site_admin, registrar; org_manager; teacher; assistant (group-limited) | site; unit subtree; own course |
| Export | anyone who can view the report | same as view |
| Change grade bands, pass mark | site_admin | site |

## Data model

Reports mostly read tables owned by other specs. New tables:

```sql
-- Per-item views rollup (built by the 060 nightly job, extended here).
create table course_item_views_daily (
  day          date   not null,
  course_id    bigint not null references courses(id) on delete cascade,
  item_type    text   not null check (item_type in ('content','assignment','quiz','discussion')),
  item_id      bigint not null,                 -- morph-mapped id, no FK (item may be deleted)
  user_id      bigint not null references users(id) on delete cascade,
  views        integer not null check (views > 0),
  first_view_at timestamptz not null,
  last_view_at  timestamptz not null,
  primary key (day, course_id, item_type, item_id, user_id)
);
create index on course_item_views_daily (item_type, item_id, user_id);

-- First-open marker per student and item, for R2 "opened" without scanning days.
create table item_first_opens (
  item_type    text   not null check (item_type in ('content','assignment','quiz','discussion')),
  item_id      bigint not null,
  user_id      bigint not null references users(id) on delete cascade,
  course_id    bigint not null references courses(id) on delete cascade,
  first_opened_at timestamptz not null,
  primary key (item_type, item_id, user_id)
);
-- Written by the audit flush worker with INSERT ... ON CONFLICT DO NOTHING (no request-time cost).

create table report_exports (
  id            bigint generated always as identity primary key,
  report_key    text not null check (report_key in ('participation','not_submitted','grade_distribution','enrolment_by_unit','quiz_attempts','login_activity','inactive_students','audit_log')),
  requested_by  bigint not null references users(id) on delete cascade,
  filters       jsonb not null,                 -- validated filter DTO
  format        text not null check (format in ('xlsx','csv')),
  status        text not null check (status in ('queued','running','ready','failed','expired')),
  row_count     integer,
  storage_path  text,
  error         text,
  created_at    timestamptz not null default now(),
  finished_at   timestamptz,
  expires_at    timestamptz
);
create index on report_exports (requested_by, created_at desc);
create index on report_exports (status, expires_at) where status = 'ready';
```

Read sources per report:

| Report | Tables read |
| --- | --- |
| R1 | `course_members`, `course_group_members`, `course_activity_daily`, `course_item_views_daily`, today's `activity_log` partition (one course) |
| R2 | `course_members`, `item_first_opens`, assignment submissions and extensions (assignments spec), quiz attempts and overrides (quiz spec) |
| R3 | gradebook course total / grade item grades (gradebook spec), `course_members`, groups |
| R4 | `org_units` (ltree), `courses`, `course_members`, `course_activity_daily` |
| R5 | 033 attempts and `attempt_events` (start, submit, auto_submit, device_change, reopen, with IP and user agent), overrides, `course_members`, `item_first_opens` |
| R6 | `user_login_daily`, `login_failures_daily`, `users`, `staff_roles` |
| R7 | `course_members`, `courses`, `course_activity_daily` |

Settings added to 061 (group `reports`): `grade_bands` (list of numbers, default `[0,50,60,70,80,90,100]`), `grade_band_labels` (list of lang keys or locale maps), `pass_mark_percent` (default 50), `inactive_days_default` (default 14).

## Events, notifications and audit

| Event | Notification |
| --- | --- |
| `report.viewed` | none (audit, standard class) |
| `report.exported` | none (audit) |
| Queued export ready | requester: in-app (+ push if enabled) with link |
| Queued export failed | requester: in-app with "Try a smaller range" |
| Message sent from R2 | recipients via notifications spec; audit `message.sent_bulk` owned by notifications spec |

## Interface notes

- Report pages: filter bar (Modern: chips on top; Classic: form in side panel), summary cards, chart, table. On phones the table becomes cards with the 3 most important fields and a "More" toggle; filters open in a bottom sheet.
- Charts use the design system chart palette (no yellow or green as categorical "good/bad"; bands use a sequential indigo scale, Fail in brick only if the design system approves; otherwise neutral ink). Every chart has a table equivalent for screen readers.
- RTL: tables mirror, chart axes mirror (category axis starts at the right), numbers and dates stay LTR inside `<bdi>`.
- All 5 locales; band labels translated; numbers with Western digits; dates `2027-01-15 09:30`.
- Export buttons "Excel" and "CSV" with the row count; when above 20,000 the button says "Prepare file" and explains the notification.
- Empty states: "No students match" with the active filters listed; R5 before the quiz opens shows counts of enrolled and "not opened" only.
- Data freshness line under the title.

## Performance and Octane notes

- Query budgets per page (asserted in Pest with `DB::getQueryLog()` counts): R1 <= 5 queries, R2 <= 6, R3 <= 4, R4 <= 3, R5 <= 6, R6 <= 4, R7 <= 4. No N+1: names, groups and units loaded with `whereIn` on the page's ids.
- R4 distinct counts in one SQL per term using `org_units.path` joins; cached in Redis per (term, unit) for 10 minutes, tagged `reports:term:{id}`.
- R3 statistics computed in PostgreSQL (`percentile_cont`, `stddev_pop`, `width_bucket` over the band array), not in PHP.
- R5 for 3,000 students: one query for members, one for attempts, one for `attempt_events` of the quiz's attempts (aggregated in SQL), one for overrides.
- Reports never run on `exam` workers; queued exports on `reports` with `timeout` 600 s and memory-safe streaming (chunks of 2,000 rows with `lazyById`).
- During an active exam window (quiz with in-progress attempts above 500), R5 auto-refresh is disabled and manual refresh is rate-limited to once per 30 s per user to protect the database.
- Octane: report classes are stateless; filters passed as DTOs; no request data in static properties.

## Edge cases

- Student enrolled after the period started: counted only from enrolment; R1 shows enrolment date in a tooltip.
- Student moved between groups: group filter uses current membership.
- Course with no students: reports show the empty state; percentages 0.00.
- Deleted content item: excluded from R1 "By item"; its past views stay in the rollup but are not shown.
- Quiz with multiple attempts allowed: R5 defaults to the latest attempt; "All attempts" shows every attempt; R2 counts submitted if any attempt is submitted.
- Grade item max grade 0 (bad setup): those rows are excluded and a warning shows "Grade item has maximum 0".
- Extra credit above 100 percent: counted in the top band; statistics use the real value.
- Org unit moved to another college mid-term: R4 uses the current tree.
- Time zone change in settings: day boundaries follow the new zone from the next rollup; past rollups are not recomputed (documented).
- Rollup missing for yesterday (job failed): page shows a warning "Activity data for 2027-02-13 is still being processed" and counts exclude that day.
- Export requested twice with the same filters within 5 minutes: second request returns the first export.
- Viewer loses permission between queueing and download: download refused.
- Very long names: truncated in cards, full in export.

## Out of scope for v1

- Custom report builder, saved reports, audiences and scheduled emails (Moodle `reportbuilder`): later.
- Activity completion grid (Moodle `report/progress`) and course completion (Moodle `report/completion`): later, with completion tracking.
- Live log and statistics reports (Moodle `report/loglive`, `report/stats`): later or never.
- Quiz item analysis and statistics: later (quiz statistics spec).
- Teacher activity / course readiness report (courses with no content or no teacher login at term start): candidate for v1.1.
- PDF export: later.
- Cross-term trend charts: later.

## Moodle import mapping

- Reports have no data of their own to import. After a Moodle course import, R1 and R7 show no history until Kani activity accumulates; optional log import (060) can backfill `course_activity_daily` by running the rollup over imported `audit_log` rows marked `properties.imported = true`.
- Moodle custom reports (`reportbuilder_report` and children) are not imported.

## Open questions

1. Grade bands and labels: the default `[0, 50, 60, 70, 80, 90, 100]` follows the common Iraqi scale (guess); confirm names and boundaries with the pilot registrar, including whether 50 is the pass mark for all programmes.
2. Is "exam office" the registrar role, or does the pilot need a separate `exam_office` staff role scoped to colleges?
3. Should org_viewer see student-level data in R3 and R4, or aggregates only (this spec: aggregates only)?
4. Should R6 be visible to org_managers for their unit's students?
5. Which 1 or 2 extra reports would the dean's office use weekly (candidates: course readiness, teacher grading backlog)? Mapping allows up to 8.
6. Excel date cells versus text: some offices paste into other systems; confirm that real date cells are preferred.
