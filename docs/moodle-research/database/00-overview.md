# Moodle database: the whole picture

## In short

- Moodle 5.3.2 creates **501 tables with 4,550 columns** from 85 `install.xml` files. 268 of the tables are core (`public/lib/db/install.xml`).
- install.xml declares 625 foreign keys, but Moodle **never creates them** in the database (`public/lib/ddl/sql_generator.php:89`, `$foreign_keys = false`). PHP is the only thing keeping the data consistent.
- The same handful of design habits cause most of the pain. Each one is listed below, with what Kani does instead.
- Kani keeps one database per university, uses PostgreSQL, and enforces every relationship in the database.

## Size by area

| Area | Tables | Detail file |
| --- | --- | --- |
| Users, roles, enrolment, groups, cohorts | about 75 | [01](01-users-roles-enrolment.md) |
| Courses, sections, content, files, completion | about 60 | [02](02-courses-content.md) |
| Activities (assign, forum, workshop, wiki and others) | 106 | [03](03-activities.md) |
| Question bank and quiz | 54 | [04](04-questions-quiz.md) |
| Gradebook, competencies, badges | about 60 | [05](05-grades-competencies-badges.md) |
| Messaging, notifications, calendar, logs, AI, web services | about 50 | [06](06-communication-events-integrations.md) |
| Admin, config, tasks, backup, reports, cache, blocks | about 100 | [07](07-admin-reports-backup-platform.md) |

The counts are approximate where areas overlap. The full inventory comes from parsing every install.xml.

## Problems that show up everywhere

| # | Problem | Evidence | What it costs | Kani instead |
| --- | --- | --- | --- | --- |
| 1 | No enforced foreign keys | `sql_generator.php:89`; 625 declared, 0 created | Orphan rows, repair scripts, slow deletes done in PHP | Real FKs with `ON DELETE` rules on every relation |
| 2 | Polymorphic links | 48 tables have `contextid`; 18 use `component` + `itemid`; `course_modules.module` + `instance`; `logstore_standard_log.objecttable` + `objectid` | The database can't join or check them; every query goes through PHP helpers | One typed FK per owner; a check constraint that exactly one owner is set where needed |
| 3 | Integer Unix timestamps | 454 `time*` columns stored as `bigint` | No time zones, hard reporting, easy bugs with 0 used for "not set" | `timestamptz`, with `NULL` meaning "not set" |
| 4 | Magic values instead of NULL | `0` for "no due date", "no group", "no user" in many tables | Every query must remember the special case | `NULL` plus check constraints |
| 5 | Comma-separated lists | `course_sections.sequence`, site admins in `config.siteadmins`, `context.path` | Lists drift from the real rows (Moodle ships a repair routine) | Join tables and an integer `position` column |
| 6 | Serialized PHP or base64 blobs | `block_instances.configdata`, `backup_controllers.controller`, `sessions.sessdata`, `logstore_standard_log.other` | Can't query, can't migrate safely | Typed columns, or JSONB with a documented shape |
| 7 | Untyped key/value config | `config`, `config_plugins`, `config_log` (about 1,500 settings) | No types or validation, loaded on every request | Settings defined in code, stored in one small JSONB table with a change history |
| 8 | Logs that grow forever | `logstore_standard_log` with `loglifetime = 0` by default; cleanup deletes one day per run | The largest table on every big site | Monthly partitions, retention by dropping whole partitions |
| 9 | The same grade stored in several places | `assign_grades` / `quiz_grades`, `grading_instances`, `grade_grades`, plus `*_history` copies that have drifted | Totals disagree; `needsupdate` recalculation | The activity owns the raw mark; computed totals can always be rebuilt; one append-only audit table |
| 10 | Context and capability complexity | `context`, `role_assignments`, `role_capabilities`, 768 capabilities | Hard for admins to understand and slow to check | Fixed roles in code, four scope levels, a few named course switches |
| 11 | Write-heavy quiz attempts | `question_attempt_steps` + `question_attempt_step_data`, a row per posted field | Millions of rows per big exam | Autosave in Redis, one row per question per attempt, written in batches |
| 12 | EAV and generic storage | `user_info_data`, `customfield_data`, `data_content` | Slow, untyped reporting | Typed columns first; JSONB for truly custom fields |
| 13 | Secrets in plain text | Activity passwords, some tokens and API keys | Leak risk | Hashed or encrypted with Laravel's encrypter |
| 14 | Legacy tables still created | `log`, `message`, `message_read`, `events_queue*` on new installs | Clutter and confusion | Nothing created that isn't used |

## Rules for the Kani schema

1. **One database per university.** No `university_id` column on any table; the tenancy plugin switches the connection.
2. **PostgreSQL first.** The designs here use `timestamptz`, JSONB, partial indexes, `ltree` and partitioning. Supporting MySQL would mean giving those up. The research supports making PostgreSQL the only database (see [docs-findings](../docs-findings.md): Moodle itself dropped Oracle and requires PostgreSQL 17+).
3. **Every relation is a real FK.** Use `cascade` only for true children (a section's items), `restrict` for anything holding grades, and `set null` for authorship.
4. **Soft deletes only where users expect a recycle bin:** courses, sections, content items.
5. **Append-only audit tables** for grades and quiz attempts, partitioned by time.
6. **Caches live in Redis**, never in tables (Moodle's modinfo, capability and session tables go away).
7. **Laravel conventions:** one migration per change, a Query Builder class per model, enum-like columns as `text` with check constraints backed by PHP enums.
