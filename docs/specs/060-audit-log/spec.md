# Activity and audit log

Spec ID: 060 | Status: Draft | Version scope: v1 | Depends on: 001 (accounts, login-as), 002 (roles, `staff_roles`, `org_units`), 003 (`course_members`), 004 (groups), 020 and 021 (assignments), 033 (quiz attempts), 040 (gradebook, `grade_events`), 050 (notifications), 061 (settings for retention and time zone). Feeds: 062 (reports read the rollups).

## Summary

Kani records who did what, when, from where and to what, for every action that matters in a dispute: logins, content changes, submissions, quiz attempts, grade changes (with before and after values), role and enrolment changes and admin changes. Events go through Redis and a dedicated queue so logging never slows a page or an exam. Data lives in monthly PostgreSQL partitions; ordinary activity is kept 13 months by default, grade and exam events much longer. A daily rollup feeds reports. Admins and teachers search and export the log within their scope; IP address and user agent are shown to site admins only.

## Users and roles

| Role | What they do with the log |
| --- | --- |
| site_admin | Search the whole log, see IP and user agent, export, set retention, see partition health, run the anonymise job for an erased user |
| registrar | Search events about users, enrolments, grades and quiz attempts site-wide (exam office work); no IP or user agent unless a site setting allows it; export |
| org_manager | Search events for courses inside their org unit subtree; no IP or user agent |
| org_viewer | No access to the raw log (reads aggregated reports in 062 only) |
| teacher | Search events of their own course; separate-groups rules apply when the teacher is limited to groups; no IP or user agent; export course log |
| assistant | Same as teacher but only for students in their own groups when the course uses separate groups and `assistants_see_all_groups` is off; export only if `assistants_can_grade` is on (guess, see Open questions) |
| student | Sees "My recent sign-ins" (own login events, last 30 days) and the receipts already shown by assignments and quizzes; no log viewer |
| guest | Nothing |
| system | Scheduler, queue workers, SIS sync and CLI write events with `origin` set and no human actor |

## User stories

### US-1 (P1) Prove a quiz submission happened
As a teacher, I want to see the full timeline of one student's quiz attempt so that I can settle "I submitted but the system lost it" disputes.

Acceptance scenarios:
1. Given student Rawa (ID `S2027-0142`) started attempt 9001 of quiz "Midterm" at `2027-01-15 09:00:04` and submitted at `09:47:31`, When the teacher opens the course log filtered by user Rawa and subject "Midterm", Then the list shows `quiz.attempt.started` at `09:00:04`, `quiz.attempt.autosave_summary` (autosaves: 46, last autosave `09:47:10`) and `quiz.attempt.submitted` at `09:47:31`, newest first, times in the site time zone `Asia/Baghdad`. (The per-attempt detail with every device change stays in 033 `attempt_events`; the audit log links to it.)
2. Given the attempt reached its deadline at `10:00:00` with no submit, When the teacher views the same filter, Then the list shows `quiz.attempt.submitted` with `submitted_by = timer`, `origin = queue` and actor "System", and the autosave summary shows the last autosave time.
3. Given the teacher is not a member of course B, When they request the log URL for course B, Then the response is 403 and nothing is written except an `auth.access_denied` event.

### US-2 (P1) See who changed a grade and from what
As a registrar, I want every grade change to show old value, new value, who and when so that exam committees can verify marks.

Acceptance scenarios:
1. Given teacher Hana overrides student Azad's course total from `48.00` to `50.00` with reason "Committee decision 12/2027", When the registrar searches events for related user Azad, category `grade`, Then one row shows `grade.overridden`, actor Hana, before `48.00`, after `50.00`, reason text, and the grade item name.
2. Given site admin Karwan uses login-as on teacher Hana (read-only per 001) and opens the gradebook of `MATH-101`, When anyone views the resulting `course.viewed` row, Then actor shows "Karwan as Hana" (`real_actor_id` = Karwan, `actor_id` = Hana); a grade change cannot occur in login-as mode (001), so no `grade.*` row can carry a real actor.
3. Given the grade change happened 30 months ago and default retentions apply, When the registrar searches, Then the event is still found (long retention class, 60 months). The authoritative grade record stays in `grade_events` (040), which is never dropped with log partitions.

### US-3 (P1) Logging never slows an exam
As a site admin, I want audit writes to be asynchronous so that 3,000 students in one quiz are not slowed by logging.

Acceptance scenarios:
1. Given a k6 run of 600 requests per second against quiz autosave and submit, When the run finishes, Then p95 autosave latency with logging on is within 5 ms of the same run with logging off, and no request performed a synchronous INSERT into a log table.
2. Given the audit flush worker is stopped for 10 minutes during an exam, When it restarts, Then all buffered events are inserted with their original `occurred_at` and none are lost, and the health check showed a warning for buffer age over 2 minutes during the outage.
3. Given Redis is unreachable for one request, When a domain Action records an event, Then the request still succeeds, the event is appended to the local fallback file, and the next `audit:ingest-fallback` run inserts it.

### US-4 (P1) Search and filter the log
As a site admin, I want to filter by date range, user, related user, course, category, event, origin and IP so that I can investigate incidents.

Acceptance scenarios:
1. Given 2,000,000 events in January 2027, When the admin filters course `CS-101` and `2027-01-10` to `2027-01-12`, Then the first page of 50 rows returns in under 500 ms and the page shows a "Next" link (keyset pagination, no total count above 10,000).
2. Given the admin filters IP `185.12.40.0/24`, Then only rows whose IP falls in that range are shown.
3. Given a teacher opens the viewer, Then the IP and user agent columns and the IP filter are not present in the page props at all.

### US-5 (P1) Export the log
As a teacher, I want to export my course log to Excel so that I can attach it to a dispute file.

Acceptance scenarios:
1. Given a filter that matches 1,200 rows, When the teacher clicks "Export Excel", Then an `.xlsx` downloads directly with a header row, Western digits, ISO date-times in `Asia/Baghdad`, and the sheet set right-to-left if the teacher's locale is `ckb`, `kmr-Arab` or `ar`.
2. Given a filter that matches 60,000 rows, When the teacher exports, Then the export runs on the `reports` queue, an in-app notification arrives when ready, and the download link expires after 24 hours.
3. Given a filter that matches more than 500,000 rows, Then the export is refused with the message "Narrow the date range: exports are limited to 500,000 rows".
4. Every view with filters and every export writes `audit.viewed` or `audit.exported` with the filter values.

### US-6 (P1) Old activity is removed automatically, grade and exam history is kept
As a site admin, I want retention by month so that the database does not grow forever.

Acceptance scenarios:
1. Given `audit.retention_months_standard = 13` and today is `2027-03-01`, When the monthly retention job runs, Then partition `activity_log_2026_01` is detached and dropped, and `activity_log_2026_02` remains.
2. Given `audit.archive_before_drop = true`, Then before dropping, the partition is exported to `audit-archive/activity_log_2026_01.csv.gz` in the university's storage bucket and its row count and SHA-256 are written to `audit_partition_archives`.
3. Given `audit.retention_months_long = 60`, Then partitions of `audit_log` are only dropped after 60 full months.
4. Given `audit.purge_paused = true` (legal hold), Then the job drops nothing and writes `audit.retention_skipped`.

### US-7 (P1) Daily rollup for reports
As a teacher, I want "last access" and activity counts per student to load instantly so that I can find inactive students.

Acceptance scenarios:
1. Given student Shilan viewed 7 items and submitted 1 assignment in course `CS-101` on `2027-01-14`, When the nightly rollup for that day finishes, Then `course_activity_daily` has one row (day `2027-01-14`, course CS-101, Shilan) with `views = 7`, `submissions = 1`, `last_seen_at` = time of her last event that day.
2. Given the rollup for a day is run twice, Then the result is identical (idempotent upsert).
3. Given the rollup job failed on `2027-01-14`, When it runs on `2027-01-15`, Then it processes both days (catch-up from `audit_rollup_state.last_completed_day`).

### US-8 (P2) Erase a person's identity from the log
As a site admin, I want to anonymise a deleted user's log entries so that a privacy request can be honoured without losing the course history.

Acceptance scenarios:
1. Given user 5521 is erased, When the anonymise job runs, Then in every live partition `actor_id`, `real_actor_id` and `related_user_id` equal to 5521 become NULL, `ip` and `user_agent_id` on those rows become NULL, and the job writes one `user.log_anonymised` event with the count of rows changed.
2. Given rows in `grade_events` (040) for that user, Then they are not touched by this job (owned by the gradebook spec).

### US-9 (P3) See my recent sign-ins
As a student, I want to see when and from which device my account signed in so that I can spot misuse.

Acceptance scenarios:
1. Given Rawa signed in 3 times in the last 30 days, When she opens Profile > Security, Then she sees 3 rows with date-time, device summary ("Chrome on Android") and approximate network ("Mobile network") but not the raw IP.

## Functional requirements

### Capture

- FR-001 The system MUST record audit events only through one service, `AuditLogger::record(AuditEntryData $entry)`, called from Action classes after the business change commits (`DB::afterCommit`). No Eloquent Observers.
  - Moodle: `core\event\base::trigger()` dispatches through `core\event\manager::dispatch()`; external observers are delayed while a DB transaction is open (`$extbuffer`, `database_transaction_commited()`), and rolled-back transactions drop their events (`database_transaction_rolledback()`) in `public/lib/classes/event/manager.php`.
- FR-002 Every event key MUST be declared in a PHP enum `AuditEvent` with: category, level (`teaching`, `participating`, `other`), crud (`c`, `r`, `u`, `d`), retention class (`standard`, `long`), subject type, and a lang key for the human description. Recording an undeclared key MUST throw in tests and be dropped with an error log in production.
  - Moodle: every event class must set `crud` and `edulevel` in `init()` or `validate_before_trigger()` throws a coding exception; values are checked against `c/r/u/d` and `LEVEL_OTHER/TEACHING/PARTICIPATING` (`public/lib/classes/event/base.php`). Kani differs: keys are short dotted strings, not PHP class names, so refactors need no data migration.
- FR-003 Each event MUST store: `occurred_at` (taken at record time, not at insert time), event key, actor, real actor when impersonating, related user, course, org unit of the course, subject type and id, origin (`web`, `api`, `cli`, `queue`, `sis`), IP, user agent (deduplicated), request id, and a small JSONB `properties` payload.
  - Moodle: `buffered_writer::write()` adds `origin`, `ip` and `realuserid` (from `session\manager::is_loggedinas()`) to the event data (`public/admin/tool/log/classes/helper/buffered_writer.php`). Kani differs: Moodle stores no user agent and no request id; Kani adds both because device evidence is asked for in exam disputes.
- FR-004 `properties` MUST stay under 4 KB per event and MUST NOT contain submission text, answer text, file contents, passwords, tokens or notification bodies. The logger MUST truncate oversized payloads and record `properties._truncated = true`.
- FR-005 Grade events (`grade.*`) MUST include `changes.before` and `changes.after` with `final_grade`, `raw_grade`, `max_grade`, `overridden`, `hidden`, `locked`, plus `grade_item_id`, `grade_event_id` (040) and the optional `reason`.
  - Moodle: `user_graded::create_from_grade()` stores only the new `finalgrade`, `itemid` and `overridden` in `other`; the class comment says to use `grade_grades_history` for history (`public/lib/classes/event/user_graded.php`). Kani differs: before and after go in the event so the log alone answers the dispute; `grade_events` (040, append-only, hash-chained) remains the authoritative copy, and the audit event carries its id as `grade_event_id`.
- FR-006 Setting changes MUST log `admin.setting_changed` with old and new values; values of secret settings MUST be replaced by `{"masked": true, "fingerprint": "<first 8 hex of SHA-256>"}`.
  - Moodle: `configpasswordunmask::add_to_config_log()` replaces values with `********`, but `encryptedpassword` writes the ciphertext into `config_log` (`public/admin/classes/setting/setting/configpasswordunmask.php`, `encryptedpassword.php`, `public/lib/datalib.php add_to_config_log()`).
- FR-007 Quiz autosaves MUST NOT each produce an event. The quiz module MUST record one `quiz.attempt.autosave_summary` event at submit or time-out with `autosave_count`, `first_autosave_at`, `last_autosave_at`.
  - Moodle: every autosave fires `\mod_quiz\event\attempt_autosaved` (`public/mod/quiz/classes/quiz_attempt.php fire_attempt_autosaved_event()`), one log row per save. Kani differs: at 150 autosaves per second that would be 540,000 rows per exam hour for no dispute value.
- FR-008 Read events (`content.viewed`, `course.viewed`) MUST be de-duplicated per user and subject within 60 seconds using a Redis `SET NX EX 60` key; write events are never de-duplicated.
  - Moodle: `user_accesstime_log()` throttles `lastaccess` updates to `LASTACCESS_UPDATE_SECS = 60` (`public/lib/datalib.php`) but logs every view event.
- FR-009 Failed login events MUST record the reason code (`no_user`, `suspended`, `wrong_password`, `locked_out`, `not_authorised`, `captcha_failed`, `rate_limited`) and the username as typed (max 100 characters). Successful logins record method (`password`, `sis_sso`, `impersonation_start`).
  - Moodle: `user_login_failed` requires `other['reason']` with `AUTH_LOGIN_NOUSER` 1, `SUSPENDED` 2, `FAILED` 3, `LOCKOUT` 4, `UNAUTHORISED` 5, `FAILED_RECAPTCHA` 6 (`public/lib/authlib.php`, `public/lib/classes/event/user_login_failed.php`). Kani adds `rate_limited` because it rate-limits by IP, which Moodle core does not.
- FR-010 Guests and unauthenticated requests MUST be logged only for authentication events (login, failed login, password reset request), never for page views.
  - Moodle: `logstore_standard/logguests` (default 1) controls guest logging (`public/admin/tool/log/store/standard/settings.php`).

### Write path

- FR-011 `AuditLogger::record()` MUST push the serialised event to a Redis list `audit:buffer` (one `RPUSH`, no DB call) and return in under 1 ms at p95.
- FR-012 A flush worker on the dedicated `audit` queue MUST pop up to 1,000 events per batch (`LMPOP`) and insert them with one multi-row `INSERT` per target table. It MUST run at least once per second while the buffer is non-empty. It MUST NOT run on `exam` queue workers.
  - Moodle: buffers 50 events in PHP memory per request (`logstore_standard/buffersize` default 50) and flushes at the end of the request via `shutdown_manager::register_function([$this, 'dispose'])` (`public/admin/tool/log/classes/log/manager.php`), so the insert still happens inside the user's request. Kani differs: the insert leaves the request entirely.
- FR-013 If a batch insert fails, the worker MUST push the batch to `audit:retry` and retry with backoff 1, 2, 4, 8 … seconds capped at 5 minutes; after 24 hours of failures the batch MUST go to `audit:dead` and raise a health check error.
  - Moodle: failing tasks back off 60 s doubling to `MAX_FAIL_DELAY` 24 hours and then notify admins (`public/lib/classes/task/manager.php adhoc_task_failed()`, `failed_task_callbacks::send_failed_task_max_delay_message()`).
- FR-014 If Redis is unreachable, the logger MUST append the event as one JSON line to `storage/app/audit-fallback/YYYY-MM-DD.jsonl` and MUST NOT throw. A scheduled `audit:ingest-fallback` command every minute MUST insert and delete those files.
- FR-015 The event's target table MUST be chosen from its retention class: `standard` goes to `activity_log`, `long` goes to `audit_log`.
- FR-016 Health MUST report buffer length and age of the oldest buffered event: warning over 2 minutes, error over 15 minutes.

### Storage and retention

- FR-017 `activity_log` and `audit_log` MUST be range-partitioned by month on `occurred_at` (UTC month boundaries).
- FR-018 A daily job MUST create partitions for the current month and the next 3 months if missing, and a `DEFAULT` partition MUST exist; a health check MUST raise an error if the default partition holds any row.
- FR-019 A monthly job (day 1, 03:30 site time) MUST drop partitions whose whole month is older than the retention setting: `audit.retention_months_standard` (default 13, minimum 6, maximum 60) for `activity_log`, `audit.retention_months_long` (default 60, minimum 24, maximum 240) for `audit_log`. Dropping MUST use `DETACH PARTITION … CONCURRENTLY` then `DROP TABLE`, never `DELETE`.
  - Moodle: `logstore_standard/loglifetime` defaults to 0 (never delete); options 2 to 1,000 days. `\logstore_standard\task\cleanup_task` deletes one day per chunk with `delete_records_select` and stops after 300 seconds (`public/admin/tool/log/store/standard/classes/task/cleanup_task.php`). Grade history has its own `gradehistorylifetime` (`public/admin/settings/server.php`, `public/lib/classes/task/grade_history_cleanup_task.php`). Kani differs: monthly partitions make deletion instant and avoid table bloat.
- FR-020 When `audit.archive_before_drop` is true (default false), the job MUST export the partition to gzip CSV in the university's storage bucket before dropping and record file path, row count and SHA-256 in `audit_partition_archives`.
- FR-021 When `audit.purge_paused` is true, the retention job MUST drop nothing and log `audit.retention_skipped`.
- FR-022 Lowering a retention setting MUST show how many partitions and rows will be dropped at the next run and require typing the number of months to confirm.

### Rollup

- FR-023 A nightly job at 01:15 site time MUST aggregate the previous site-local day into `course_activity_daily`, `user_login_daily`, `login_failures_daily` and `course_item_views_daily` (table defined in 062) with an idempotent upsert, and catch up any missed days recorded in `audit_rollup_state`. The flush worker MUST also maintain `item_first_opens` (062) with `INSERT … ON CONFLICT DO NOTHING`.
- FR-024 `course_members.last_accessed_at` MUST be updated at most once per 5 minutes per member (Redis throttle), by the flush worker, not by the request.
- FR-025 Reports in 062 MUST read rollups for whole past days and MAY add today's live counts from the current partition for a single course.
  - Moodle: participation and outline reports aggregate the raw log on every view (`public/report/participation/index.php`, `public/report/outline/index.php`), and the separate `stats_*` tables need `enablestats` and a heavy cron. Kani differs: one small rollup table, no stats subsystem.

### Viewer and export

- FR-026 The viewer MUST offer filters: date range (required; default last 24 hours), course, user (actor), related user, category, event key, origin, group (course viewer), and for site admins IP or CIDR.
  - Moodle: `report/log/index.php` filters by course, group, user, date (one day), activity, action (`c`, `r`, `u`, `d` mapped via `get_action_sql()`), education level and origin; results ordered `timecreated DESC`, 100 per page (`public/report/log/index.php`, `classes/table_log.php query_db()`).
- FR-027 Non-admin users MUST be limited to a 92-day date range per query; site admins to 400 days.
- FR-028 Results MUST use keyset pagination on (`occurred_at`, `id`) descending, 50 rows per page; the total count MUST be shown only when it is 10,000 or less ("more than 10,000" otherwise).
- FR-029 Columns: time, actor (with "X as Y" for impersonation), related user, course, event description in the viewer's locale, subject link, origin; site admins also see IP and user agent summary.
  - Moodle: `table_log` columns time, fullnameuser (with `eventloggedas`), relatedfullnameuser, context, component, eventname, description, origin, ip (`public/report/log/classes/table_log.php`).
- FR-030 IP addresses and user agents MUST be visible only to site_admin, and to registrar only when `audit.registrar_sees_network = true` (default false). They MUST be removed from the server response, not just hidden in the UI.
  - Moodle: `table_log::col_ip()` shows the IP with a lookup link to anyone with `report/log:view`, which teachers have by default (`public/report/log/db/access.php`). Kani differs: student IP is personal data and teachers do not need it.
- FR-031 In a course using separate groups, a teacher or assistant limited to groups MUST see only events whose actor or related user is a member of their groups, plus events with no user (system).
  - Moodle: `report_helper::get_group_filter()` limits to group members when the course is in separate groups and the user lacks `moodle/site:accessallgroups` (`public/lib/classes/report_helper.php`).
- FR-032 Exports MUST be offered as XLSX and CSV (UTF-8 with BOM), using the export framework and `report_exports` table of 062 (report key `audit_log`). Up to 5,000 rows stream directly (lower than 062's 20,000 because log rows are wider and span partitions); 5,001 to 500,000 rows run on the `reports` queue and notify in-app; more than 500,000 rows MUST be refused.
- FR-033 Every viewer search and every export MUST record `audit.viewed` / `audit.exported` with the filters.
  - Moodle: `\report_log\event\report_viewed` is triggered with the filter values when the report is shown (`public/report/log/index.php`).
- FR-034 Students MUST be able to see their own successful and failed sign-ins for the last 30 days, with device summary and network type, without raw IP.

### Privacy

- FR-035 The log MUST NOT have foreign keys to `users` or `courses`; deleting or anonymising those rows MUST NOT fail because of the log.
- FR-036 An `AnonymiseUserInLogAction` MUST null `actor_id`, `real_actor_id`, `related_user_id`, `ip`, `user_agent_id` for the user in all live partitions, one partition per transaction, and record `user.log_anonymised` with the row count.
- FR-037 The privacy register (later privacy spec) MUST list the log as storing: user ids, IP, user agent, course ids, event metadata; purpose "security and academic integrity"; retention per FR-019.

## Business rules and calculations

| Rule | Value |
| --- | --- |
| Time stored | `timestamptz`, UTC; partition boundaries are UTC month starts |
| Time shown | Site time zone setting (default `Asia/Baghdad`, UTC+3, no DST), format `YYYY-MM-DD HH:mm:ss`, Western digits |
| Rollup day | Site-local calendar day: `[day 00:00 Asia/Baghdad, day+1 00:00)` converted to UTC |
| Standard retention | `audit.retention_months_standard` default 13, min 6, max 60 |
| Long retention | `audit.retention_months_long` default 60, min 24, max 240 |
| Drop rule | Drop the partition for month M when `first_of(M) < first_of(current month) - retention months`. Example: retention 13, run on 2027-03-01: cutoff 2026-02-01, so 2026-01 is dropped and 2026-02 is kept. Tests MUST use this exact form |
| View de-dup window | 60 seconds per (user, event, subject) |
| `last_accessed_at` throttle | 5 minutes per course member |
| Buffer health | Oldest buffered event age: warning > 120 s, error > 900 s |
| Viewer page size | 50 |
| Export limits | 5,000 direct; 500,000 maximum queued; link expires 24 h |
| Properties size | 4,096 bytes after JSON encoding |

Retention classes by category:

| Category | Example keys | Class |
| --- | --- | --- |
| auth | `auth.login`, `auth.login_failed`, `auth.logout`, `auth.password_reset_requested`, `auth.password_changed`, `auth.access_denied` | standard |
| impersonation | `auth.impersonation_started`, `auth.impersonation_ended` | long |
| course | `course.created`, `course.updated`, `course.archived`, `course.deleted`, `course.copied`, `course.viewed` | standard (`course.deleted`, `course.copied`: long) |
| content | `content.created`, `content.updated`, `content.deleted`, `content.viewed`, `section.*` | standard |
| assignment | `assignment.submission_created`, `assignment.submission_updated`, `assignment.submitted`, `assignment.submission_reverted_to_draft`, `assignment.extension_granted`, `assignment.feedback_released` | long |
| quiz | `quiz.attempts_precreated`, `quiz.attempt.started`, `quiz.attempt.submitted` (property `submitted_by`: `student`, `timer`, `teacher`), `quiz.attempt.autosave_summary`, `quiz.attempt_reopened`, `quiz.attempts_deleted` (with snapshot, 033 FR-100), `quiz.regraded`, `quiz.override_created`, `quiz.override_deleted`, `quiz.question_manually_graded` | long |
| grade | `grade.changed`, `grade.overridden`, `grade.override_removed`, `grade.released`, `grade.finalised`, `grade.unlocked`, `grade.exported_to_sis`, `grade.item_weight_changed` | long |
| enrolment | `enrolment.created`, `enrolment.suspended`, `enrolment.removed`, `group.member_added`, `group.member_removed` | long |
| role | `role.staff_assigned`, `role.staff_removed`, `role.course_role_changed` | long |
| admin | `admin.setting_changed`, `admin.maintenance_changed`, `admin.user_suspended`, `admin.user_created`, `admin.password_reset_by_admin`, `admin.failed_job_retried`, `admin.caches_purged` | long |
| sis | `sis.sync_started`, `sis.sync_finished`, `sis.sync_failed` | standard |
| audit | `audit.viewed`, `audit.exported`, `audit.retention_run`, `audit.retention_skipped`, `user.log_anonymised` | long |
| report | `report.viewed`, `report.exported` (062) | standard |

Write path state for one event:

```mermaid
stateDiagram-v2
    [*] --> Buffered: RPUSH to the audit buffer list
    [*] --> Fallback: Redis down, append JSONL
    Fallback --> Buffered: ingest-fallback job
    Buffered --> Stored: batch INSERT ok
    Buffered --> Retrying: INSERT failed
    Retrying --> Stored: retry ok
    Retrying --> Dead: failing 24 h
    Dead --> Stored: admin replays from health page
    Stored --> Archived: partition exported (optional)
    Stored --> Dropped: retention
    Archived --> Dropped
```

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View site log | site_admin; registrar (categories auth, enrolment, grade, quiz, assignment, role only) | site |
| View IP and user agent | site_admin; registrar if `audit.registrar_sees_network` | site |
| View unit log | org_manager | org unit subtree |
| View course log | teacher; assistant (group-limited per FR-031) | course |
| Export log | site_admin, registrar, org_manager, teacher; assistant only if `assistants_can_grade` | same as view |
| See own sign-ins | any authenticated user | own |
| Change retention, archive, legal hold | site_admin | site |
| Replay dead batches, run anonymise | site_admin | site |

## Data model

```sql
create table log_user_agents (
  id         bigint generated always as identity primary key,
  ua_hash    bytea not null unique,          -- sha256(user agent)
  user_agent text  not null check (length(user_agent) <= 512),
  summary    text  not null,                 -- 'Chrome 131 on Android 14'
  created_at timestamptz not null default now()
);

-- Same shape for activity_log (standard) and audit_log (long).
create table activity_log (
  id               bigint generated always as identity,
  occurred_at      timestamptz not null,
  event            text not null check (event ~ '^[a-z_]+(\.[a-z_]+)+$'),
  category         text not null check (category in ('auth','impersonation','course','content','assignment','quiz','grade','enrolment','role','admin','sis','audit','report')),
  level            text not null check (level in ('teaching','participating','other')),
  crud             char(1) not null check (crud in ('c','r','u','d')),
  actor_id         bigint,          -- no FK (FR-035); NULL = system or anonymised
  real_actor_id    bigint,          -- impersonator
  related_user_id  bigint,
  course_id        bigint,
  org_unit_id      bigint,          -- copied from course at write time for dean scope
  subject_type     text check (subject_type in ('course','section','content','assignment','submission','quiz','quiz_attempt','grade','grade_item','user','enrolment','group','setting','report','job','partition')),
  subject_id       bigint,
  origin           text not null check (origin in ('web','api','cli','queue','sis')),
  ip               inet,
  user_agent_id    bigint,          -- refers to log_user_agents.id, no FK (partitioned, insert speed)
  request_id       uuid,
  properties       jsonb not null default '{}'::jsonb,
  primary key (id, occurred_at)
) partition by range (occurred_at);

create table audit_log (like activity_log including defaults including constraints including identity)
  partition by range (occurred_at);
alter table audit_log add primary key (id, occurred_at);

-- Indexes declared on the parent (propagate to partitions):
create index on activity_log (course_id, occurred_at desc) where course_id is not null;
create index on activity_log (actor_id, occurred_at desc) where actor_id is not null;
create index on activity_log (related_user_id, occurred_at desc) where related_user_id is not null;
create index on activity_log (subject_type, subject_id, occurred_at desc);
create index on activity_log (org_unit_id, occurred_at desc) where org_unit_id is not null;
create index on activity_log using brin (occurred_at);
-- same six on audit_log, plus:
create index on audit_log (event, occurred_at desc);

create table activity_log_default partition of activity_log default;
create table audit_log_default    partition of audit_log default;
-- monthly: create table activity_log_2027_01 partition of activity_log
--          for values from ('2027-01-01 00:00+00') to ('2027-02-01 00:00+00');

create table course_activity_daily (
  day            date   not null,
  course_id      bigint not null references courses(id) on delete cascade,
  user_id        bigint not null references users(id) on delete cascade,
  views          integer not null default 0 check (views >= 0),
  actions        integer not null default 0 check (actions >= 0),   -- c/u/d events
  submissions    integer not null default 0,
  quiz_attempts  integer not null default 0,
  last_seen_at   timestamptz not null,
  primary key (day, course_id, user_id)
);
create index on course_activity_daily (course_id, user_id, day desc);

create table user_login_daily (
  day            date   not null,
  user_id        bigint not null references users(id) on delete cascade,
  logins         integer not null default 0,
  failed_logins  integer not null default 0,
  last_login_at  timestamptz,
  primary key (day, user_id)
);

create table login_failures_daily (            -- failures without a known user
  day     date not null,
  reason  text not null check (reason in ('no_user','suspended','wrong_password','locked_out','not_authorised','captcha_failed','rate_limited')),
  count   integer not null,
  primary key (day, reason)
);

create table audit_rollup_state (
  name                text primary key,            -- 'daily'
  last_completed_day  date not null,
  updated_at          timestamptz not null default now()
);

create table audit_partition_archives (
  id            bigint generated always as identity primary key,
  table_name    text not null check (table_name in ('activity_log','audit_log')),
  month         date not null check (extract(day from month) = 1),
  storage_path  text not null,
  row_count     bigint not null,
  sha256        char(64) not null,
  archived_at   timestamptz not null default now(),
  unique (table_name, month)
);
```

Notes:
- Naming: other specs write "`audit_events`" for this log. That name refers to the `AuditLogger` API and the `AuditEvent` key registry; the physical tables are `activity_log` and `audit_log`, chosen by retention class. Event keys proposed by owning specs (for example 033's `quiz.attempt_reopened`) are adopted as-is in the registry.
- Domain history tables stay with their owners and are not replaced by this log: `grade_events` (040), `attempt_events` (033), `setting_changes` (061).
- Rollups keep FKs with `on delete cascade` because they are derived data and small; retention 5 years via a yearly delete (setting `audit.rollup_retention_years`, default 5).
- `subject_type` + `subject_id` is a deliberate polymorphic pointer: the log must outlive its subject. The check constraint limits it to known names (morph map).
- Reconciles research proposals: `database/06` (`activity_log`, no FKs) and `database/07` (`audit_events` with FKs). Kani uses no FKs on log tables (insert speed, partition drop, user anonymisation) and splits by retention class into two tables.
- Estimated size: a 20,000-student university, about 40 events per student per day in term: 800,000 rows per day, about 300 bytes per row with indexes, about 7 GB per month in `activity_log`; `audit_log` about 5 percent of that.

## Events, notifications and audit

| Trigger | Notification |
| --- | --- |
| Flush batch moved to `audit:dead` | Site admins: in-app + email, once per 24 h |
| Default partition non-empty, or next month's partition missing on day 25 | Site admins: in-app + email |
| Retention job dropped partitions | Site admins: in-app summary (table, month, rows) |
| Export ready | Requesting user: in-app (+ push if enabled) with signed link |

The log records its own administration: `audit.viewed`, `audit.exported`, `audit.retention_run`, `audit.retention_skipped`, `user.log_anonymised`, and setting changes to `audit.*` via 061.

## Interface notes

- Viewer page (Administration > Logs, Course > Reports > Logs): filter bar on top (Modern) or in the side panel (Classic); results as a table on desktop and as stacked cards on phones (time, actor, description, subject on one card).
- Event descriptions are lang strings with placeholders, rendered in the viewer's locale; names keep their original script. Mixed-direction text uses `<bdi>` so Latin course codes render correctly in RTL.
- Date range picker shows Gregorian dates with Western digits in all 5 locales.
- Grade change rows show "48.00 → 50.00" with the arrow mirrored in RTL (use logical icon).
- Impersonation shown as a badge "Karwan as Hana".
- Export button shows row estimate; queued exports appear in the notifications tray.
- Student "My recent sign-ins" in Profile > Security, phone-first list.
- Empty state: "No events match these filters" with a hint to widen the date range.

## Performance and Octane notes

- Request path cost: one `RPUSH` (plus one `SET NX` for read events). No DB query.
- `AuditLogger` is a stateless singleton; request data (user, IP, request id, user agent) comes from a per-request `AuditContext` resolved from the container (scoped binding), never static properties.
- Flush worker: `audit` queue, 1 to 2 dedicated processes; multi-row INSERT of up to 1,000 rows; user agent ids resolved by a per-batch `INSERT … ON CONFLICT (ua_hash) DO NOTHING RETURNING` plus a Redis hash cache `ua:{sha}`.
- Exam peak: start spike 3,000 `quiz.attempt.started` in about 60 s (50 per second) and 3,000 submits near deadline; views de-duplicated. Budget: flush keeps up at 2,000 events per second on staging; prove with k6 alongside the quiz test.
- Viewer queries always carry a date range so partition pruning applies; one query per page plus one batched user-name lookup (`whereIn` on the ids in the page): no N+1.
- Rollup job reads one day's partition range with `GROUP BY course_id, actor_id`; runs on the `reports` queue, never `exam`.
- Redis memory: buffer bounded by alerting; at 300 events per second and 600 bytes each, 10 minutes of outage is about 108 MB. Redis must use AOF `everysec` (documented in self-hosting guide); up to 1 second of events may be lost on a Redis crash, accepted because primary records (attempts, submissions, `grade_events`) are transactional in PostgreSQL.

## Edge cases

- Business transaction rolls back: event is never pushed (afterCommit).
- Event recorded inside a queued job: `origin = queue`, actor = the user who caused the job if passed in the job payload, else NULL.
- Clock: `occurred_at` is taken from the app server clock at record time; insert order may differ; viewer sorts by `occurred_at`, then `id`.
- Event arrives for a month whose partition was already dropped (very late fallback file): row goes to default partition, health error raised, admin decides.
- User renamed: viewer shows current name (looked up at read time); the log stores ids only.
- User anonymised: actor shows "Deleted user".
- Course deleted: course filter by id still works for site admins; course name shows "Deleted course #123".
- Teacher removed from a course: loses access to that course log immediately.
- Impersonation of a site admin by another site admin is not allowed (owned by users spec); if it happens through CLI, both ids are logged.
- SIS sync creates 20,000 enrolments: events go through the buffer in batches; sync must call `recordMany()` to push in chunks of 500.
- Retention setting lowered from 13 to 6: next monthly run drops 7 months; confirmation required (FR-022).
- IPv6 and IPv4-mapped addresses: stored as `inet`, displayed normalised; CIDR filter works for both.
- Proxy and CDN: IP comes from Laravel `TrustProxies` configured per deployment; if not configured, the health page warns that all IPs equal the proxy address (more than 90 percent of last hour's events from one IP).
- Mobile carrier NAT: many students share one IP; the viewer must not label shared IPs as suspicious.

## Out of scope for v1

- Live log with auto-refresh (Moodle `report/loglive`, 60 s refresh, last 3,600 s): later as an exam invigilation view.
- Event monitor rules (Moodle `admin/tool/monitor`): later, fixed alerts only in v1.
- External log stores and SIEM forwarding (syslog, OpenSearch): later.
- Anonymous events (Moodle `anonymous` flag for anonymous feedback): not needed until surveys exist.
- Per-activity outline report for a single user (Moodle `report/outline/user.php`): partly covered by 062.
- Tamper-evident hash chain over log rows: later, if a university's auditors require it.

## Moodle import mapping

- Moodle `logstore_standard_log` is not imported by default. Optional CLI `kani:moodle:import-logs --since=YYYY-MM-DD` MAY map: `timecreated` to `occurred_at`; `eventname` via a mapping table to Kani keys (for example `\mod_quiz\event\attempt_submitted` to `quiz.attempt.submitted`, `\core\event\user_graded` to `grade.changed`, `\core\event\user_loggedin` to `auth.login`); unmapped events skipped and counted; `userid`, `relateduserid`, `realuserid`, `courseid` mapped through the import id map; `ip` and `origin` copied; `other` stored as `properties.moodle_other` (truncated per FR-004). All imported rows go to `audit_log` with `properties.imported = true`.
- `.mbz` backups with `logs.xml` (only when "include logs" was chosen): same mapping, later with the .mbz importer.

## Open questions

1. Long retention default: 60 months is a guess. Iraqi universities may need grade evidence kept for the life of a student record (often 10 years or more). Confirm with the pilot registrar.
2. Should registrar see IP addresses by default for exam disputes? Default here: no.
3. Should assistants be able to export the course log? Guess: only when they can grade.
4. Is `audit.archive_before_drop` wanted by default on BadinanSoft cloud (storage cost) and self-hosted (disk)?
5. Should network data (IP, user agent) be cleared from `audit_log` rows older than the standard retention to reduce personal data, while keeping the events? Not done by default.
6. Locale codes follow 001 (`ckb`, `kmr-Arab`, `kmr`, `ar`, `en`); RTL detection in exports depends on them.
