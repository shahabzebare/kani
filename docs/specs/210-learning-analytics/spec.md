# Learning analytics and early-warning insights

Spec ID: 210 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, abilities, groups), 003 (`course_members`, `last_accessed_at`), 004 (groups), 010 (courses, term dates), 020 (assignment deadlines resolver), 033 (quiz attempts), 040 (gradebook results), 050 (notifications), 052 (deadlines), 060 (activity log and rollups), 061 (settings), 062 (fixed reports R2 and R7), 209 (AI provider interface, only for the optional ML scorer)

## 1. Summary

Moodle's analytics subsystem runs "models": a target (what to predict, such as "student at risk of dropping out"), a set of indicators (features computed from the log and activity data) and a time-splitting method. Models are either trained machine-learning models (through a separate Python backend) or "based on assumptions" (plain rules). Results are "insights" sent to teachers, who can mark them useful, not useful or fixed, or message the student. This spec describes a Kani version built as rules, not machine learning: a nightly job flags students who never opened a course, stopped accessing it, missed deadlines or are failing, and flags courses with no teacher or no students before term; teachers see a short list with actions. A machine-learning scorer is an optional extension through the paid AI service (209).

## 2. Why not planned, and what would change that

- **Moodle's own defaults are rules.** Of the 5 models in `public/lib/db/analytics.php`, the 4 enabled by default (`no_teaching`, `upcoming_activities_due`, `no_access_since_course_start`, `no_recent_accesses`) are "based on assumptions" (`based_on_assumptions()` returns true): no ML. The only ML model (`course_dropout`) is disabled by default, needs finished courses for training, the Python backend (`public/lib/mlbackend/python`) and a score of at least 0.7 (`model::MIN_SCORE`); the subsystem itself is off by default (`enableanalytics` default 0 in `public/admin/settings/subsystems.php`).
- **v1 already covers most of the value.** 062 R2 ("not opened / not submitted") and R7 ("inactive students") answer the same questions on demand; kani-mapping section 4 lists "Moodle's predictive analytics" under "never" and the research verdict is "later, and as rules, not ML".
- **Ethics and data.** Risk labels about students need a clear policy (who sees them, how long they are kept, whether students are told). Regional universities have no such policy yet.
- **What would change it:** a pilot university's quality office or student affairs asking for proactive alerts (not just reports), or measured drop-out in first-year courses. Then build US-1 to US-5 (rules only, about 2 weeks on top of 060 rollups). ML (US-8) needs at least 2 finished terms of Kani data and the AI service.

## 3. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns insights on, enables rules, sets thresholds and retention, sees run status |
| registrar | Sees course-level insights (no teacher, no students) site-wide; no student-level insights unless also an adviser (later) |
| org_manager | Sees course-level insights for the subtree ("courses with no teacher one week before term"); student-level summary counts per course, not names |
| org_viewer | Same counts as org_manager, read-only |
| teacher | Receives the weekly insight digest, sees student-level insights for own courses, acts on them (contacted, useful, not useful, not applicable, resolved) |
| assistant | Sees insights for students in own groups when the course uses separate groups and `assistants_see_all_groups` is off; can mark "contacted" |
| student | Never sees risk flags about themselves or others; receives only normal reminders (052) |
| viewer, guest | Nothing |

## 4. User stories

### US-1 (P1) Students who never opened my course
As a teacher, I want to know which students have not opened my course 7 days after term start, so that I can contact them before they fall behind.

Acceptance scenarios:
1. Given CS201 started `2027-02-14` with 120 active students and 9 have no course access at all, When the nightly run on `2027-02-21` (start + 7 days) finishes, Then 9 insights of rule `never_accessed` are created for CS201, and I receive one `insights.digest` notification "9 students have not opened CS201 since the term started" (in-app, email), not 9 separate notifications.
2. Given a student was enrolled on `2027-02-19` (5 days ago), Then they are not flagged yet: the 7 days count from the later of term start and enrolment start.
3. Given a student is suspended in the course, Then no insight is created for them.
4. Given the course is hidden from students, Then no student-level insights are created for it.

### US-2 (P1) Students who stopped accessing
As a teacher, I want to see students with no access in the last 14 days, so that I notice disengagement mid-term.

Acceptance scenarios:
1. Given `insights.rule.no_recent_access.days` = 14 and Rawa last accessed CS201 on `2027-03-01 09:12`, When the run on `2027-03-16` finishes (more than 14 full days later), Then an insight `no_recent_access` is created for Rawa with evidence "Last access 2027-03-01 09:12 (15 days ago)".
2. Given Rawa opens the course on `2027-03-17`, Then the next run marks her insight `auto_resolved` with reason "Accessed again on 2027-03-17".
3. Given the term ended `2027-06-10`, Then the rule does not run for CS201 after that date.

### US-3 (P1) Missed deadlines
As a teacher, I want to see students who missed 2 or more deadlines in my course this term, so that I can follow up.

Acceptance scenarios:
1. Given 3 assignments and 1 quiz with effective due or close times passed (after extensions and overrides from 020 and 032), and Shivan submitted none of 2 assignments and did not attempt the quiz, When the run finishes, Then an insight `missed_deadlines` is created with evidence listing the 3 missed items and their effective due times.
2. Given Shivan has an extension on one assignment until next week, Then that assignment is not counted as missed.
3. Given an assignment with "no submission required" (offline), Then it is never counted.

### US-4 (P2) Failing course total
As a teacher, I want to see students whose released course total is below the pass mark while 40% or more of the weight is already graded, so that I can advise them.

Acceptance scenarios:
1. Given pass mark 50 (040), graded weight 55% of the course, and Hevi's current total is 38.40, Then an insight `below_pass_mark` is created with evidence "Current total 38.40 from 55% of the weight graded; pass mark 50".
2. Given only 30% of the weight is graded, Then no insight is created (too early to judge).
3. Given Hevi's mark rises to 52.00 after a regrade, Then the insight becomes `auto_resolved`.

### US-5 (P1) Act on an insight
As a teacher, I want to record what I did about each insight, so that I and the department know who was followed up.

Acceptance scenarios:
1. Given 9 `never_accessed` insights in CS201, When I open Course > Insights, select 6 and choose "Send a message", Then a compose sheet opens with a localised template ("Dear {first name}, you have not opened CS201 yet ..."), the message is sent through 050 as `course.direct_message` to those 6, and each insight gets action `contacted` by me with the time.
2. When I mark one insight "Not applicable" with the note "Student moved to section B", Then it leaves the open list and the action is stored with the note.
3. When I mark an insight "Not useful", Then it is closed and counts towards the rule's "not useful" rate shown to the site admin.
4. Given an assistant limited to group G2, Then they see only G2 students' insights and can mark "Contacted" but not "Not applicable".

### US-6 (P2) Courses not ready before term
As an org manager, I want to know which courses in my college have no teacher or no students one week before term, so that the department fixes them before day one.

Acceptance scenarios:
1. Given term starts `2027-02-14` and courses MATH101 (no teacher) and PHYS210 (no students) are in my college, When the run on `2027-02-07` finishes, Then 2 course-level insights `course_not_ready` are created and I receive `insights.course_digest` listing both with "Assign a teacher" and "Check enrolment" links.
2. Given a course starts more than 7 days from now or started more than 7 days ago, Then it is not checked (same window as Moodle's `no_teaching`).

### US-7 (P2) Configure rules
As a site admin, I want to turn rules on or off and change thresholds, so that the alerts match our university.

Acceptance scenarios:
1. When I open Administration > Insights, Then I see each rule with on/off, thresholds, who is notified, and last-term statistics (flagged, contacted, resolved, not useful rate).
2. Given I set `no_recent_access.days` to 2, Then I see "Minimum is 3 days" and nothing is saved.
3. Given `insights.enabled` is false (default), Then no run happens and the Insights pages are not shown.

### US-8 (P3) Optional risk score through the AI service
As a site admin, I want an optional risk score from the AI service, trained on our own past terms, so that teachers see who is most at risk first.

Acceptance scenarios:
1. Given 2 finished terms of data and the AI driver offers `risk_scoring`, When I enable it, Then Kani sends pseudonymous feature vectors (no names or ids) for training and receives a model id and evaluation score; if the score is below 0.70 the scorer stays off with "Not accurate enough yet (0.64)".
2. Given the scorer is on, Then insights are only ordered by score; the score never creates an insight by itself, never appears to students, and the teacher sees "Ordered by estimated risk (AI)" with the brick AI marker.

## 5. Functional requirements

### 5.1 Rules and runs

- FR-001 Insights MUST be off by default (`insights.enabled` = false); when off, no job runs and no page or notification exists.
  - Moodle: `enableanalytics` default 0; models also run only from CLI by default (`analytics/onlycli` default 1, `public/admin/settings/analytics.php`).
- FR-002 Rules MUST be a PHP enum `InsightRule` with: `never_accessed`, `no_recent_access`, `missed_deadlines`, `below_pass_mark` (student level) and `course_not_ready` (course level). Each rule declares its level, thresholds with defaults and limits, evidence DTO and resolution check. There MUST be no runtime rule editor.
  - Moodle: targets and indicators are PHP classes listed per model in `analytics_models.indicators` (JSON array of class names in text); admins can create models from any target and indicator set in `public/admin/tool/analytics/` (create, evaluate, train, export, import).
- FR-003 A run MUST execute nightly at 02:30 site time on the `reports` queue, after the 060 rollup (01:15), in chunks of 1 course per job, reading only rollups (`course_activity_daily`, `course_members.last_accessed_at`), the 020 and 032 deadline resolver, 040 `grade_results` and course and membership tables. It MUST NOT scan `activity_log` partitions.
  - Moodle: `any_course_access::calculate_sample()` reads `user_lastaccess` first and falls back to counting `logstore_standard_log` rows; `course_dropout::calculate_sample()` counts log rows in the last quarter of the course per student; a run is capped by `modeltimelimit` (default 20 minutes).
- FR-004 A run MUST NOT start while an exam window is active (033 flag); it waits up to 6 hours, then skips the night with `insights.run_skipped`.
- FR-005 Rules MUST evaluate only: courses that are visible, not archived, with a start date, within their term dates (start <= today <= end), and students with an active `student` membership that is not suspended and whose membership started at least the rule's grace period ago.
  - Moodle: `course_enrolments::is_valid_analysable()` rejects courses not started, hidden (for prediction), without students, without an end date, longer than 1 year plus 4 weeks, or finished; `is_valid_sample()` drops enrolments ending before course start, starting more than 1 year plus 4 weeks before course start, or starting in the future; `enrolment_active_during_analysis_time()` requires 70% overlap (`ENROL_ACTIVE_PERCENT_REQUIRED = 0.7`).
- FR-006 Each (rule, course, student) MUST have at most one open insight; a new run updates its evidence instead of creating another.
- FR-007 An open insight whose condition no longer holds MUST become `auto_resolved` with a reason on the next run.

### 5.2 Rule definitions

- FR-008 `never_accessed`: student has no course access at all (`last_accessed_at` IS NULL) and today >= max(course start, membership start) + `days` (default 7, range 3 to 30).
  - Moodle: `no_access_since_course_start` target, time splitting `one_month_after_start` (one month, not configurable without a new model).
- FR-009 `no_recent_access`: student accessed the course before, and last access < today_start - `days` (default 14, range 3 to 60); not evaluated in the first `days` of term.
  - Moodle: `no_recent_accesses` target with `past_month` time splitting (`P1M`).
- FR-010 `missed_deadlines`: count of assignments and quizzes in the course, visible to the student, whose effective due or close time (after extensions and overrides) passed before now, that require a submission or attempt, and that the student did not submit or attempt, is >= `count` (default 2, range 1 to 10).
- FR-011 `below_pass_mark`: the student's current course total (040, excluding ungraded items) is below the course pass mark and the graded weight is >= `min_graded_weight_percent` (default 40, range 20 to 90). Only released grades count, so the insight never reveals an unreleased mark through the digest.
- FR-012 `course_not_ready`: course start is within 7 days before or after today and the course has no active teacher or no active student.
  - Moodle: `no_teaching::is_valid_sample()` checks only courses with start date within one week before or after now; `calculate_sample()` returns 1 when the `no_teacher` or `no_student` indicator is at its minimum.
- FR-013 Evidence MUST be stored per insight as a small DTO (for example last access time, list of missed item ids with due times, current total and graded weight), shown to the teacher in plain language.

### 5.3 Visibility and actions

- FR-014 Student-level insights MUST be visible only to holders of a new ability `insights.view_course` in that course (teacher; assistant with group limits) and site_admin. Separate-groups limits (002 FR-033) MUST apply.
  - Moodle: `moodle/analytics:listinsights` (teacher, editingteacher, manager) at course level; insight users come from `get_enrolled_users($context, 'moodle/analytics:listinsights')` (`local\target\base::get_insights_users()`); neither the model nor the insights report filters by group, so a non-editing teacher in separate-groups mode sees every student's prediction. Kani differs.
- FR-015 org_manager, org_viewer and registrar MUST see student-level insights only as counts per course and rule, never names, unless they also hold a course role.
- FR-016 Students MUST NOT see insights about themselves or anyone; insight data MUST NOT appear in any student-facing page, export or API.
  - Moodle: the `upcoming_activities_due` model sends insights to the student (`moodle/analytics:listowninsights`); Kani covers that need with 052's "week ahead" digest, not with insights.
- FR-017 Actions on a student-level insight MUST be: `contacted` (optionally with a message sent through 050), `useful`, `not_useful`, `not_applicable` (note required, 1 to 500 characters), `resolved`. Assistants MAY only use `contacted` and `useful`.
  - Moodle: `prediction::ACTION_USEFUL`, `ACTION_NOT_USEFUL`, `ACTION_FIXED`, `ACTION_NOT_APPLICABLE`, `ACTION_INCORRECTLY_FLAGGED`, plus target actions `studentmessage` and `viewupcoming` (`public/analytics/classes/prediction.php`, `course_enrolments::prediction_actions()`), stored in `analytics_prediction_actions`.
- FR-018 "Send a message" MUST use a new 050 type `course.direct_message` (teacher to selected students, in-app and email, push on), with the sender's name, and MUST be limited to 200 recipients per send and 5 sends per teacher per course per day.
- FR-019 Closed insights (`not_useful`, `not_applicable`, `resolved`, `auto_resolved`) for the same rule, course and student MUST NOT be re-opened by the next run for `insights.snooze_days` (default 14) unless the condition worsens (for example missed deadlines go from 2 to 4).

### 5.4 Notifications

- FR-020 Teachers MUST receive at most one `insights.digest` per course per week (Sunday 08:00 site time) listing counts per rule and a link, and only when there are new open insights since the last digest. No per-student notifications.
  - Moodle: `insights_generator::generate()` sends one `insights` message per user per context (or per prediction for one-sample-per-analysable targets) on each prediction run (`public/analytics/classes/insights_generator.php`).
- FR-021 org_managers MUST receive `insights.course_digest` for `course_not_ready` at most once per day per org unit.

### 5.5 Optional ML scorer (later)

- FR-022 The scorer MUST be a feature of the 209 provider interface (`risk_scoring`), off by default, and MUST require at least 2 finished terms and 500 finished enrolments of data.
  - Moodle: training uses only finished courses (`is_valid_analysable()` with `$fortraining`), needs `MIN_SCORE = 0.7` after `EVALUATION_ITERATIONS = 10` evaluations, and prediction scores below `PREDICTION_MIN_SCORE = 0.6` are not shown (`public/analytics/classes/model.php`).
- FR-023 Features sent for scoring MUST be pseudonymous aggregates (weekly access counts, submissions on time, late, missed, grade ratio) with a random per-run sample id; no names, user ids, course names or free text.
- FR-024 A score MUST only order insights already created by rules; it MUST NOT create, hide or close insights, and MUST NOT be stored beyond the current open insight.

### 5.6 Retention and privacy

- FR-025 Insights and their actions MUST be deleted `insights.retention_days` after closing (default 365, range 90 to 730); open insights are closed as `expired` when the course term ends.
  - Moodle: `analytics_cleanup_task` deletes indicator calculations after `calclifetime` (default 35 days) but predictions and actions stay until the model or context is deleted.
- FR-026 Account anonymisation (001) MUST delete all insights about the user and null them as actor on actions.
- FR-027 Every action and every rule setting change MUST be audited (060); viewing the insights list MUST be audited as `insights.viewed` (standard retention).

## 6. Business rules and calculations

### Insight states

```mermaid
stateDiagram-v2
    [*] --> open: rule matched in nightly run
    open --> open: evidence updated by later run
    open --> contacted: teacher or assistant action
    contacted --> resolved: teacher marks resolved
    open --> resolved
    open --> not_useful
    open --> not_applicable
    open --> auto_resolved: condition no longer holds
    contacted --> auto_resolved
    open --> expired: term ended
    contacted --> expired
    resolved --> [*]
    not_useful --> [*]
    not_applicable --> [*]
    auto_resolved --> [*]
    expired --> [*]
```

`contacted` keeps the insight visible in an "In progress" tab.

### Time rules

- "Today" and day boundaries use the site time zone (061, default `Asia/Baghdad`).
- `no_recent_access`: days_since = floor((today_start - date(last_accessed_at in site zone)) / 1 day); flagged when days_since > `days`.
- Grace: rules start counting from max(course start, membership `starts_at` or created date).
- Weekend days (061 `general.weekend_days`, Friday and Saturday by default) are counted like other days; thresholds are calendar days.

### Course total rule

graded_weight_percent = sum of normalised weights of items with a released mark for the student / sum of normalised weights of all items in the course total x 100, using 040's aggregation (excluded items removed from both sums). Flag when graded_weight_percent >= threshold and current_total < pass_mark (both rounded to 2 decimals per 040 before comparing).

### Defaults

| Setting (group `insights`) | Default | Range |
| --- | --- | --- |
| `enabled` | false | |
| `rule.never_accessed.enabled`, `.days` | true, 7 | 3 to 30 |
| `rule.no_recent_access.enabled`, `.days` | true, 14 | 3 to 60 |
| `rule.missed_deadlines.enabled`, `.count` | true, 2 | 1 to 10 |
| `rule.below_pass_mark.enabled`, `.min_graded_weight_percent` | false, 40 | 20 to 90 |
| `rule.course_not_ready.enabled` | true | |
| `snooze_days` | 14 | 0 to 60 |
| `retention_days` | 365 | 90 to 730 |
| `digest_weekday`, `digest_time` | Sunday, 08:00 | |

## 7. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn insights on, configure rules | site_admin | site |
| See student-level insights and act | teacher; assistant (groups, limited actions) | course |
| See course-level insights | org_manager, org_viewer (subtree), registrar, site_admin | org unit / site |
| See counts per course | org_manager, org_viewer, registrar, site_admin | org unit / site |
| Send a message from insights | teacher, assistant (own groups) | course |
| Enable ML scorer | site_admin | site |

New abilities for 002: `insights.manage` (site_admin), `insights.view_course` (teacher; assistant G), `insights.view_unit` (org_manager, org_viewer, registrar, site_admin).

## 8. Data model

```sql
create table insights (
  id            bigint generated always as identity primary key,
  rule          text not null check (rule in ('never_accessed','no_recent_access','missed_deadlines','below_pass_mark','course_not_ready')),
  course_id     bigint not null references courses(id) on delete cascade,
  user_id       bigint references users(id) on delete cascade,      -- NULL for course-level rules
  status        text not null default 'open'
                  check (status in ('open','contacted','resolved','not_useful','not_applicable','auto_resolved','expired')),
  severity      smallint not null default 1 check (severity between 1 and 3),   -- e.g. missed 2 = 1, 3 = 2, 4+ = 3
  evidence      jsonb not null,             -- rule evidence DTO; small, rule-specific shape, always read whole
  risk_score    numeric(4,3) check (risk_score between 0 and 1),   -- optional ML ordering (FR-024)
  first_flagged_at timestamptz not null default now(),
  last_evaluated_at timestamptz not null default now(),
  closed_at     timestamptz,
  closed_reason text check (length(closed_reason) <= 500),
  check ((rule = 'course_not_ready') = (user_id is null)),
  check ((status in ('open','contacted')) = (closed_at is null))
);
create unique index insights_one_open on insights (rule, course_id, coalesce(user_id, 0)) where status in ('open','contacted');
create index on insights (course_id, status);
create index on insights (user_id) where user_id is not null;
create index on insights (closed_at) where closed_at is not null;

create table insight_actions (
  id          bigint generated always as identity primary key,
  insight_id  bigint not null references insights(id) on delete cascade,
  action      text not null check (action in ('contacted','useful','not_useful','not_applicable','resolved')),
  note        text check (length(note) <= 500),
  notification_id bigint,                  -- 050 notifications row for a sent message; no FK (inbox pruned separately)
  actor_id    bigint references users(id) on delete set null,
  created_at  timestamptz not null default now(),
  check (action <> 'not_applicable' or note is not null)
);
create index on insight_actions (insight_id, created_at);

create table insight_runs (
  id           bigint generated always as identity primary key,
  run_date     date not null unique,
  status       text not null check (status in ('running','ok','failed','skipped')),
  courses      integer not null default 0,
  opened       integer not null default 0,
  updated      integer not null default 0,
  auto_resolved integer not null default 0,
  started_at   timestamptz not null default now(),
  finished_at  timestamptz,
  error        text
);
```

```mermaid
erDiagram
    courses ||--o{ insights : about
    users ||--o{ insights : "about (student)"
    insights ||--o{ insight_actions : "acted on"
    users ||--o{ insight_actions : acts
```

Notes:
- Rule settings live in 061 settings (group `insights`), not in a table.
- Compared with Moodle's 9 analytics tables (`analytics_models`, `_models_log`, `_predictions`, `_prediction_actions`, `_indicator_calc`, `_train_samples`, `_predict_samples`, `_used_analysables`, `_used_files`, with sample id lists in text columns), Kani needs 3.
- Weekly digest state is a Redis key per (teacher, course, ISO week), not a table.

Code shape: `RunInsightRulesJob` (per course), `EvaluateInsightRuleAction`, `RecordInsightAction`, `SendInsightMessageAction`, `SendInsightDigestsAction`, `PurgeInsightsAction`; `InsightQuery` (`openForCourse()`, `visibleTo(User)`, `countsByUnit()`); one evaluator class per `InsightRule` returning `InsightEvidenceData|null`.

## 9. Events, notifications and audit

| Event | Audit | Notification |
| --- | --- | --- |
| `insights.run_completed`, `insights.run_skipped` | standard | `system.queue_failures` to site admins only on failure |
| `insights.action_recorded` | standard | none |
| `insights.message_sent` | standard | `course.direct_message` to selected students (in-app, email On, push On, WhatsApp X) |
| `insights.viewed` | standard | none |
| `insights.settings_changed` | long | none |
| weekly digest | none | `insights.digest` to teachers (in-app, email On, push Off, WhatsApp X; digestible) |
| course readiness | none | `insights.course_digest` to org managers (in-app, email On) |

## 10. Interface notes

- Course > Insights (teachers): tabs "Open", "In progress", "Closed"; grouped by rule with counts; each row shows student, evidence in one line, first flagged date, and actions; bulk select for "Send a message". Classic: a page under course administration. Modern: a card on the course home "4 students need attention" linking to the page.
- Dean view: a table of courses with counts per rule (no names), sortable; "Courses not ready" list with action links.
- Language: neutral wording ("has not opened the course", "missed 3 deadlines"), never "at risk" or "likely to fail" for rule results. ML ordering is labelled as an estimate with the AI marker (brick, per brief).
- Dates and counts in Western digits; evidence dates in the viewer's time zone.
- RTL: lists mirror; the evidence line keeps item names in their own direction (`dir="auto"`).
- Phone: rows become cards with a swipe-free action menu (buttons, not gestures).

## 11. Performance and Octane notes

- Nightly cost per course: 4 queries (members with `last_accessed_at`; deadlines via the 052 resolver batch for all students; released grade totals from `grade_results`; existing open insights), then one bulk upsert. A 20,000-student university with 1,500 courses runs in under 10 minutes with 2 workers.
- The Insights page: 2 queries (insights with student names via join, latest action per insight via `DISTINCT ON`), keyset pagination at 50.
- Counts for deans come from one grouped query on `insights` (index on `course_id, status`) joined to `courses` by ltree path.
- Runs on the `reports` queue, never `exam`; skipped during exam windows (FR-004).
- Octane: evaluators are stateless services resolved per job; thresholds are read from the settings cache each job.

## 12. Edge cases

- Course with no end date: rules run until `term.end` of the course's term; if no term either, until start + 20 weeks.
- Student enrolled in two sections (two courses) of the same subject: insights per course; the digest counts them separately.
- Student who accesses only through the iCal feed or notifications: not counted as access (only course page views count, per 060 `course.viewed` and content events).
- Teacher also a student in another course: insights are only shown in courses where they hold the teacher role.
- Course reset or copied (012): insights are not copied; open insights of the source course stay with it and expire at its term end.
- Quiz with all attempts pre-created but never started (033): counts as missed after close.
- Late submission accepted after the due date: removes the item from `missed_deadlines` on the next run (it is no longer "not submitted").
- Extension granted after an insight was created: the next run recomputes and may auto-resolve.
- Teacher changes the pass mark: `below_pass_mark` uses the value at run time; existing insights are re-evaluated next run.
- Insights turned off mid-term: open insights stay readable for 30 days with a banner "Insights are turned off", then expire.

## 13. Out of scope

- Admin-defined models, indicators or time-splitting methods (Moodle `tool_analytics` create, evaluate, export, import).
- Student-facing analytics dashboards or self-comparison with peers.
- Adviser or mentor views across all of a student's courses (needs an adviser role; later spec with cohorts).
- Predictions of grades or exam results.
- Automatic messages to students without a teacher action (never).
- External BI connectors (use 062 exports or the read-only database role).

## 14. Moodle import mapping

Not imported. Moodle predictions are about past terms and depend on Moodle models; `analytics_prediction_actions` contain teacher judgements tied to them. The migration report states how many models were enabled and how many insights existed, so the university knows whether teachers relied on them.

| Moodle | Kani |
| --- | --- |
| `analytics_models` enabled list | Migration report line: suggests enabling the matching Kani rule (`no_recent_accesses` to `no_recent_access`, `no_access_since_course_start` to `never_accessed`, `no_teaching` to `course_not_ready`) |
| `analytics_predictions`, `_prediction_actions`, `_indicator_calc` | Not imported |
| `user_lastaccess` | Already imported into `course_members.last_accessed_at` by 003's import, which gives the rules history from day one |

## 15. Open questions

1. Does the pilot university want proactive alerts at all, and who should see them (teachers only, or also department heads by name)? Guess: teachers only by name; heads see counts.
2. Should `below_pass_mark` be on by default? Guess: off, because marks are sensitive and teachers already see them.
3. Is a weekly digest the right rhythm during a 15-week term? Guess: yes, Sunday morning (first working day in the region).
4. Should students be told that such rules exist (privacy notice)? Guess: yes, a line in the site privacy notice; Shahab and the university's legal office decide.
5. Adviser role for student affairs: wanted? It would turn this into a cross-course view and needs its own spec.

## Changes needed in v1 specs

- **002:** add abilities `insights.manage`, `insights.view_course` (teacher A; assistant G), `insights.view_unit`.
- **050:** add types `insights.digest` (Courses, low, digestible), `insights.course_digest` (Administration, normal), `course.direct_message` (Courses, normal; teacher to selected students; also useful for 062 R2 FR-017, which needs a type for "send a message").
- **060:** add category `insights` and the audit keys in section 9; add `insight` to `subject_type`.
- **061:** add setting group `insights` (section 6).
