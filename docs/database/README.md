# Kani database

The reference schema for Kani v1 on PostgreSQL 16 or newer. It is plain SQL, so it can be read, loaded and measured without the application. Module migrations are written from it.

- 97 tables in the base (`schema/`), 37 more in features that are not approved for v1 (`schema/additions/`).
- Checked on PostgreSQL 16.16 and 18.7. Measured on 18.7 with three years of data for 20,000 students.
- Where this folder and a spec in `docs/specs/` disagree, this folder wins. The differences are listed below.

## Once a module is built

The module's own migrations are then the truth, and this folder is the design they started from. Known differences:

- **Quizzes** adds `quiz_attempts.marks_sent`, `quizzes.marks_released_at` and four partial indexes, so that marking, sending marks to the gradebook and releasing them can all continue after a crash. It leaves out columns that no feature uses yet: `overdue_handling`, `decimal_places`, `question_decimal_places`, `names_revealed_at`, `structure_locked_at`, `password_verified_at` and the pinned question version on a slot.
- **Courses** adds `courses.search_text` with the trigram index `courses_search`, in place of the index on the title, so that one search finds the code and both titles in every spelling.
- **Communication** keeps one audience on the announcement (`audience`) in place of the table `announcement_audiences`, because groups and chosen people are not built. Discussions have no `hidden` state, private replies, reports, revisions of posts, subscriptions to a whole discussion, automatic locking or single-topic mode. `discussion_posts.removed_at` marks a post whose place stays visible, `deleted_at` one that left no trace. New posts count for 14 days (`communication.new_for_days`).
- **Notifications** adds the state `sending` to `email_digests`, stores the activity as `content_item_id`, always requires `dedupe_key`, and has partial indexes for the daily summary, the WhatsApp limits and messages that got stuck.

## Loading it

```bash
createdb kani_ref
for f in schema/[01]*.sql; do psql -d kani_ref -v ON_ERROR_STOP=1 -1 -f "$f"; done
for f in schema/additions/*.sql; do psql -d kani_ref -v ON_ERROR_STOP=1 -1 -f "$f"; done   # optional
psql -d kani_ref -f bench/check.sql     # every query must return no rows
```

## Modules

A foreign key may only point to the same module or to one earlier in this list, so there are no cycles.

| Module | File | Holds |
| --- | --- | --- |
| Users | 01 | Org units, accounts, staff roles, sessions |
| Files | 02 | Stored files and background exports |
| Settings | 03 | Settings and their history, branding, maintenance, health |
| Courses | 04 | Terms, courses, sections, content items, members |
| Grades | 05 | Gradebook, marks, totals, grade history |
| Assignments | 06 | Assignments, submissions, late penalties, marking |
| Questions | 07 | Question banks, versions, imports |
| Quizzes | 08 | Quizzes, attempts, answers, exam evidence |
| Notifications | 09 | Inbox, deliveries, preferences, devices |
| Communication | 10 | Announcements and discussions |
| Sis | 11 | Sync with the student system |
| Audit, Dashboard, Reports | additions | Only exist if their additions are approved. Reports owns no tables |

## Rules for writing migrations

1. One database per university. Never add a tenant or university column.
2. An activity shares its content item's id: `assignments.id`, `quizzes.id` and `discussion_boards.id` are `content_items.id`. Insert the content item first.
3. A new activity type inserts a row in `content_types`. It does not alter `content_items`. New question types do the same in `question_types`.
4. A module links files with its own table (`assignment_submission_files` and so on). When a file is linked, clear `files.expires_at` and set `files.linked_as` in the same transaction.
5. An activity's current mark goes into `grade_entries` through a Grades Action, in the transaction that changes the mark.
6. Raise `gradebooks.input_version` as the last statement of a transaction. It is one row per course, and every marking job of an exam updates it.
7. Every foreign key needs an index unless `bench/check.sql` lists it as reviewed. Without one, deleting the parent scans the whole child table.
8. Do not index a column that changes often (`last_seen_at`, `last_accessed_at`, answers). Without an index the update stays inside its page and leaves nothing to clean up.
9. Use `create or replace` for functions in migrations.
10. Autosave writes to Redis only. PostgreSQL sees answers in batches (one flush covers up to 500 attempts) and at submit.

## Tables that grow without limit

Sizes are for 20,000 students, five courses each per semester, scaled from the measured data unless marked as an estimate.

| Table | Rows a year | Size a year | How it stays fast |
| --- | --- | --- | --- |
| `quiz_attempt_questions` | 15 million | 4 GB | Primary key (attempt, position). Plain table. Expired years are deleted in batches at night |
| `activity_log` (addition 8) | about 18 million a month | 5.3 GB a month | Monthly partitions, dropped after 13 months (about 69 GB in total). Two indexes only. Rebuild a month's indexes when it ends (`reindex index concurrently`): the larger one shrinks from 2.0 to 1.1 GB |
| `content_item_progress` (addition 11) | 6 million | 0.9 GB | Key order (course, student, item) puts one page's data side by side |
| `notifications` | 8 million (estimate) | 3 GB | Read by (user, newest id). Rows older than a year are deleted daily |
| `notification_deliveries` | 2 to 3 per notification (estimate) | not measured | Deleted after 90 days |
| `grade_events` | 1.6 million | 0.5 GB | Kept forever. Read by student and column, so age does not matter |
| `quiz_attempt_events` | 4 million (estimate) | not measured | Yearly partitions, dropped after 5 years |
| `course_activity_daily` (addition 8) | up to 16 million (estimate) | not measured at full size | Yearly partitions |

Retention periods are the defaults proposed in the specs. They are settings, not part of the schema.

**Partitions are used only where old data is thrown away**, because dropping one is immediate. Every partitioned table has a default partition, so a missed monthly job never makes an insert fail.

## What was measured

PostgreSQL 18.7 in a container on 4 CPU cores and 15 GB of memory, with the load generator on the same machine. 45 million quiz answers, 1.8 million attempts, 18 million progress rows, 17.6 million log rows, 8 million notifications: a 32 GB database, so most of it does not fit in PostgreSQL's 4 GB cache.

### Exam day

Rates are at least three times the target in the brief. Times include waiting in the queue. The test ran twice, the second time on a database rebuilt from zero with the scripts in `bench/`. Every number here is the slower of the two runs.

| Work | Rate | Half are under | 95% are under | 99% are under |
| --- | --- | --- | --- | --- |
| Start an attempt | 225/s | 1.3 ms | 2.9 ms | 84 ms |
| Open the attempt page | 225/s | 0.8 ms | 1.4 ms | 4.2 ms |
| Submit 40 answers | 150/s | 8.3 ms | 18 ms | 110 ms |
| Grade an attempt | 150/s | 3.0 ms | 8.1 ms | 61 ms |
| Save a batch of 500 attempts | 1/s | 42 ms | 83 ms | 228 ms |
| Everyone else's pages, meanwhile | 400/s | 1.6 ms | 4.1 ms | 47 ms |

No transaction failed, and every submitted attempt had all 40 answers. Preparing 3,000 attempts (120,000 rows) took 3 seconds.

### Everyday queries

Database time only, after the server has warmed up. Also the slower of two runs.

| Query | Half are under | 95% are under |
| --- | --- | --- |
| My courses | 0.14 ms | 0.18 ms |
| Ticks on a course page | 0.09 ms | 0.70 ms |
| Notification list | 0.13 ms | 0.36 ms |
| Deadlines for the next two months | 0.45 ms | 0.75 ms |
| My grades in all courses | 1.3 ms | 2.1 ms |
| Whole gradebook of a class (67 students) | 9.4 ms | 16 ms |
| Assignment grading list | 13 ms | 26 ms |
| Review one quiz attempt | 0.58 ms | 3.2 ms |
| Quiz results table with a mark per question | 20 ms | 56 ms |
| Grade history of one student | 0.14 ms | 0.70 ms |
| Search for a person | 1.2 ms | 1.3 ms |
| Course participation report for a month | 16 ms (4 ms after the index rebuild) | 20 ms |
| How often a question was answered correctly | 6.6 ms | 28 ms |
| Courses of a college | 0.48 ms | 0.63 ms |

### What this does not prove

- Laravel, Redis and the network were not part of the test. The k6 test in spec 033 is still needed.
- The hardware was one shared cloud machine. A real server will give different numbers.
- **A cold server is slow.** Straight after a restart with an empty cache, the 400 pages a second fell seconds behind (median 8 seconds) until the cache filled. Never restart PostgreSQL shortly before an exam, and turn on `pg_prewarm` so it reloads its cache by itself.

### Changes the measurements caused

| Tried | Result | Decision |
| --- | --- | --- |
| Quiz answers in partitions of 500,000 attempts | Same speed or slower: 0.12 ms against 0.07 ms for one attempt, equal for one question | Plain table. A missing partition could also have stopped an exam |
| Quiz answers with 15% free space per page | In-place updates rose from 69% to 95% | Kept (`fillfactor = 85`) |
| Six indexes on the activity log (spec 060) | Loading a day took 11.9 s against 4.6 s, and 1.9 times the space | Two indexes. The first was later widened, next row |
| Participation report from the log | 3 s on a cold disk | Three columns added to one index: 4 to 16 ms when warm. Freshly built, the index is 1.1 GB a month instead of 0.5 GB |
| Hash chain per grade event (spec 040) | Releasing 3,000 marks took 187 ms against 17 ms, holding a lock on the course | One seal per day. Sealing 100,000 events takes 0.9 s |
| Foreign keys without an index | Clearing an old upload or deleting an assignment would have scanned whole tables | Indexes added, and `check.sql` finds new cases |

To repeat it: `bench/run-seed.sh kani` (14 minutes), then `bench/run-pages.sh` and `bench/run-exam.sh`. The `alt-*.sql` files hold the designs that lost. The partition comparison was run when the partitioned table was still the main one, and `compare-tables.sh` was turned around afterwards and not run again in that form.

## Where this differs from the specs

| Spec | Spec says | Here | Why |
| --- | --- | --- | --- |
| 020, 051, 040 | `activities`, `attachments` and `terms` tables | `content_items`, `files` and `academic_terms` | Those tables were never defined |
| 032 | A quiz has its own id plus `activity_id` | One shared id | 040 joined the two ids by mistake. With one id that cannot happen |
| 040 FR-010 | Activity marks are never copied; a view joins every activity type | `grade_entries.activity_points`, written in the same transaction | A view would have to change for every new activity type, and Grades would depend on all of them |
| 034 | `quiz_results` | Removed. The mark is in `grade_entries`, the counted attempt has `is_counted` | The same mark was stored twice |
| 040 | `grade_item_lock_values` | `grade_entries.locked_points` | Same key, one join less |
| 020, 032, 040 | Maximum and pass marks on the activity and on the grade item | Only on `grade_items` | One place to change them |
| 011 | `files` has one owner column per kind of owner | A link table per module | A new module would have to alter a shared table with millions of rows |
| 034 | A history row for every automatic mark | `quiz_mark_changes` stores later changes only | About 15 million rows a year that repeat the answer row |
| 033 | An `id` on each answer row | Key (attempt, position) | One index less on the largest table |
| 013, 062 | Views, completions and first opens in three tables | One table, `content_item_progress` | Same key in all three |
| 062 | Daily views per item and student | Read from the activity log | An estimated 30 million rows a year for one report |
| 001, 050 | Phone, verification and time zone stored twice | On `users` only. WhatsApp consent is in `user_notification_settings` | Two copies can disagree |
| 004 | Group mode on each activity table | On `content_items` | Every activity type gets it at once |
| 051 | Read state and follow state in two tables | `discussion_thread_states` | Same key |
| 021, 031, 062 | Three tables for background downloads | `exports` | The same job three times |
| 012 | Separate tables for copy and reset jobs | `course_copy_jobs` | Same job shape |
| 041 | A row per student per column in a finalised sheet | A JSON list on the student's row | Always read whole, never searched |
| 060 | `level` and `crud` on every log row | Left to the event list in code | They follow from the event name |
| 061 | `settings_meta`, `worker_heartbeats` | Redis | Short-lived values |
| 012, 013, 020, 030, 032 and others | Lists of allowed types in a CHECK | Lookup tables, or a format check with the list in code | A module can add its own without altering another's table |

Group submissions (spec 108) are not prepared. They would add a nullable `group_id` to `assignment_submissions` and make `student_id` optional.

## Additions that are not approved

Each file only adds tables, columns, indexes or wider checks. Applied to the filled three-year database, each took less than 0.3 seconds, so any can be added later without a rewrite or a long lock. Do not build one before it is approved.

| File | Feature | If it is not approved |
| --- | --- | --- |
| A01 | Course copy from an earlier term | Nothing else is affected |
| A02 | Upload users from CSV or Excel | Nothing else is affected |
| A03 | Groups and group mode | A12 goes too |
| A04 | Extensions and personal exam times | Approved on 25 December 2026 and built, together with extensions per group from A12, as `assignment_extensions` and `quiz_extensions`. The migrations count, not this file |
| A05 | Prepared attempts, reopening, regrading | Attempts are built when a student starts |
| A06 | Matching questions | Imports skip them |
| A07 | Student dashboard settings and calendar feed | Deadlines can still be listed |
| A08 | Activity and audit log, participation report | Grade history and exam evidence stay: they are in the base |
| A09 | Finalise grades and send them to the student system | The gradebook has no approval step |
| A10 | Self-enrolment with a key | Nothing else is affected |
| A11 | Completion ticks and opening dates | A12 goes too |
| A12 | Extensions and access per group | Needs A03, A04 and A11 |

A few small, unapproved options are plain columns in the base, because they cost nothing when unused: online text answers and word limit, and the quiz password and allowed networks.
