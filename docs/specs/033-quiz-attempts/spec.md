# Quiz attempts

Spec ID: 033 | Status: Draft | Version scope: v1 | Depends on: 032, 034, 030, 050 (notifications), 060 (audit log), 061 (maintenance mode)

## 1. Summary

This spec defines how a student takes a quiz: the attempt state machine, preparing attempts before the quiz opens, starting, the server-side timer and deadline, autosaving answers to Redis with batched writes to PostgreSQL, idempotent submission, automatic submission at the deadline, surviving network loss, and a teacher reopening an attempt after a power cut. It must hold 3,000 students in one exam with no lost answers: about 150 autosaves and 50 submits per second at the deadline, designed and load-tested with k6 for 600 requests per second.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| student | Starts, answers, flags, navigates, submits, resumes after a disconnect, sees the receipt |
| teacher | Previews; monitors live attempts; reopens an auto-submitted or abandoned attempt with extra time; closes an attempt on behalf of a student (P2); deletes attempts |
| assistant | Previews; monitors live attempts (own groups when group mode is separate); cannot reopen, close or delete |
| org_manager | Read-only live monitor in their org unit (P3) |
| site_admin | All teacher actions in any course; sees exam health dashboard (queue depth, Redis, sweeper lag) |
| registrar, guest | No access |

## 3. User stories

### US-1 Start an exam at 09:00 with 3,000 classmates (P1)
As a student, I want the Start button to work instantly at 09:00 so that I do not lose exam time.

Acceptance scenarios:
1. Given the quiz opens at 09:00, has pre-create on with a 15 minute lead time, and I am an active student, When the pre-create job runs at 08:45, Then an attempt exists for me in state `not_started` with my questions and orders already chosen.
2. Given my attempt is `not_started` and the time is 09:00:05, When I press Start and confirm the time-limit notice, Then the server runs one UPDATE (state `in_progress`, `started_at` 09:00:05, `deadline_at` 10:30:05 for a 90 minute limit and close 11:00), writes my attempt to Redis, and the first page renders; the start request takes under 300 ms at p95 with 3,000 starts in 60 seconds.
3. Given the time is 08:59:50, When I press Start, Then I see "This quiz opens at 09:00" and no attempt changes state.
4. Given I enrolled at 08:55 after the pre-create job, When I press Start at 09:01, Then my attempt is created on demand and started in the same request.

### US-2 See an accurate timer (P1)
As a student, I want a countdown that matches the server so that I know exactly how long I have, even if my phone clock is wrong.

Acceptance scenarios:
1. Given my phone clock is 7 minutes fast and my deadline is 10:30:05 server time, When the attempt page loads at server time 09:00:06, Then the timer shows 1:29:59 (computed from server time sent with the page, not from the phone clock).
2. Given the teacher adds a user override giving me 30 more minutes at 09:40, When my next autosave or heartbeat returns (at most 60 seconds later), Then my timer shows the new remaining time and a notice "Your time was extended to 11:00".
3. Given 5 minutes remain, Then the timer turns brick colour and announces "5 minutes left" to screen readers once; at 1 minute it announces again.
4. Given the quiz has no time limit but closes at 11:00, Then the timer appears only in the last 60 minutes before close (Moodle: `QUIZ_SHOW_TIME_BEFORE_DEADLINE` = 3600 in `quizaccess_openclosedate::time_left_display`).

### US-3 Never lose an answer (P1)
As a student, I want every answer saved automatically so that a crash or power cut does not cost me marks.

Acceptance scenarios:
1. Given I select choice C on question 4 at 09:12:03, When 3 seconds pass without another change, Then the client sends an autosave with only question 4 and `seq` 17, the server answers `{"status":"ok","seq":17,"server_now":"...","deadline":"..."}` and the page shows "Saved 09:12:06".
2. Given my network drops at 09:20, When I answer 6 more questions, Then each answer is kept in IndexedDB on my device, the page shows "Offline. Your answers are kept on this device and will be sent when you reconnect.", and when the network returns at 09:24 the client sends a full snapshot of all my answers in one request and shows "Saved 09:24:02".
3. Given the browser tab is closed at 09:30 and I reopen the attempt at 09:33 on the same phone, Then all answers saved before 09:30 are shown, and any unsent answers in IndexedDB are sent first.
4. Given the web server that handled my autosave dies after Redis accepted it, Then the answer is not lost: Redis holds it and the flush job writes it to PostgreSQL within 10 seconds.

### US-4 Submit once and get a receipt (P1)
As a student, I want to submit and receive proof so that I can show the exam office I finished.

Acceptance scenarios:
1. Given 2 of 40 questions are unanswered, When I open the summary page, Then I see "38 answered, 2 not answered, 3 flagged" with links to the unanswered ones (free navigation only) and a Submit button.
2. Given I press Submit and confirm "Submit all and finish? You cannot change your answers after this.", Then within 500 ms (p95) I see "Submitted at 10:12:44. Receipt Q-48213-7F3A" and receive the same receipt in-app and by email.
3. Given I double-tap Submit, or my phone retries the request after a timeout, Then exactly one submission is recorded and both responses show the same receipt.
4. Given my submit request reaches the server at 10:30:09 and my deadline was 10:30:05 with a network allowance of 10 seconds, Then the submission is accepted with my final answers and the official submitted time 10:30:05; a request at 10:30:16 is answered "Time is up. Your answers were submitted automatically at 10:30:05" with that receipt.

### US-5 Automatic submission at the deadline (P1)
As a student, I want my answers submitted automatically when time runs out so that I get marks even if I am offline.

Acceptance scenarios:
1. Given my deadline is 10:30:05 and I am online, When my timer reaches 0, Then the client sends a final snapshot with submit reason `timer`; the server accepts it and I see the receipt.
2. Given I lost connection at 10:25 and never returned, When the sweeper runs at 10:30:20 (deadline plus 10 second allowance, sweep every 5 seconds), Then my attempt is submitted with the answers last saved in Redis, `submitted_by` = `deadline`, official submitted time 10:30:05, and I get "Your answers were submitted automatically" in-app and by email.
3. Given Redis restarted at 10:00 and lost my in-memory answers saved after the last flush, When the PostgreSQL fallback sweep runs, Then my attempt is still submitted with the last flushed answers and the teacher's live monitor marks it "submitted from database copy".

### US-6 Resume on another device (P1)
As a student, I want to continue on a lab PC if my phone battery dies so that I can finish.

Acceptance scenarios:
1. Given my attempt is in progress on my phone, When I log in on a lab PC and open the quiz, Then I see "Continue your attempt" and, if the quiz has a password, I must enter it again.
2. Given I continue on the PC, Then the server issues a new session token, the PC shows all answers saved so far, and any autosave later sent by the phone is refused with `stale_session`; the phone shows "This attempt is open on another device".
3. Given the quiz allows only the exam-lab network, When I continue from home, Then I am refused "This quiz can only be taken from the exam labs".

### US-7 Sequential navigation (P2)
As a student in a sequential quiz, I want to move forward page by page so that I follow the exam rules.

Acceptance scenarios:
1. Given navigation is sequential and I am on page 3, When I press Next, Then page 4 loads and page 3 becomes read-only; an autosave for a question on page 3 is refused with `page_locked`.
2. Given I try to open page 6 directly, Then the server refuses and returns page 4 (current) content (Moodle: `check_page_access` allows current page, next page or summary only).

### US-8 Flag questions (P2)
As a student, I want to flag questions to come back to so that I can manage my time.

Acceptance scenarios:
1. Given I flag question 7, Then the navigation panel shows a flag on 7, the flag is saved with the next autosave and survives a reload.

### US-9 Reopen after a power cut (P1)
As a teacher, I want to reopen a student's auto-submitted attempt with extra minutes so that a power cut in their district does not fail them.

Acceptance scenarios:
1. Given student Rawand's attempt was auto-submitted by the deadline sweeper at 10:30:05 and graded 6.5 / 20, When I choose "Reopen" with 20 extra minutes and reason "Power cut in Semel, confirmed by department", Then the attempt returns to `in_progress` with `deadline_at` = now + 20 minutes, his saved answers are loaded back, his quiz result is cleared from the gradebook until he submits again, and he is notified in-app, by email and by push "Your attempt at Midterm is open again until 11:05".
2. Given an attempt submitted by the student himself, When I look at the row actions, Then "Reopen" is not offered (v1 rule, see open question 1).
3. Given an attempt imported from Moodle in state `abandoned` ("never submitted"), Then "Reopen" is offered with the same form.
4. Given Rawand resubmits at 10:58, Then the attempt is graded again; essay marks he already received are kept only for essays whose text did not change.

### US-10 Monitor the exam live (P2)
As a teacher, I want a live view of who has started, who is offline and who has submitted so that I can act in the hall.

Acceptance scenarios:
1. Given 412 students in the quiz, Then the monitor shows counts: not started 30, in progress 350, submitted 32, and per student: started at, last saved at, answered count, IP changed yes/no, device changes; it refreshes every 15 seconds from Redis, not PostgreSQL.
2. Given a student's last autosave was more than 3 minutes ago while in progress, Then the row shows "No save for 3 min".

### US-11 Close an attempt for a student (P2)
As a teacher, I want to submit a student's attempt now (for example, the student left the hall) so that the record is final.

Acceptance scenarios:
1. Given an in-progress attempt, When I choose "Submit now" with reason "Left the exam hall at 10:05", Then the attempt is submitted with `submitted_by` = `teacher`, the reason is audited and the student is notified.

### US-12 Prove the system can take the load (P1)
As a site_admin, I want a repeatable k6 test that proves 600 requests per second on staging so that we can approve the exam season.

Acceptance scenarios:
1. Given the staging stack and the k6 plan in section 11.4, When the "exam day" scenario runs with 3,000 virtual students, Then autosave p95 < 150 ms, submit p95 < 500 ms, error rate < 0.1%, and the post-run checker finds 0 answers missing or different between k6's log and PostgreSQL.
2. Given the "3x stress" scenario at 600 requests per second for 10 minutes, Then p99 latency stays under 1 second and no request fails with a 5xx.

## 4. Functional requirements

### State machine
- FR-001: Attempt `state` MUST be one of `not_started`, `in_progress`, `overdue`, `submitted`, `needs_grading`, `graded`, `abandoned`, with transitions only as in section 5.1. `overdue` is reserved for a later grace-period mode and MUST NOT be entered in v1. `abandoned` is only produced by Moodle import in v1.
  - Moodle: `quiz_attempt::NOT_STARTED`, `IN_PROGRESS`, `OVERDUE`, `SUBMITTED`, `FINISHED`, `ABANDONED` (`classes/quiz_attempt.php`). Kani splits `finished` into `needs_grading` and `graded` so the essay queue and results can filter without joining question rows.
- FR-002: Every transition MUST happen in one Action with a guarded `UPDATE ... WHERE state = <expected>` and MUST write one `attempt_events` row; a transition that matches 0 rows MUST be treated as "already done" (idempotent) or a conflict, never retried blindly.
- FR-003: A student MUST have at most one open attempt (`not_started` or `in_progress`) per quiz, enforced by a partial unique index.

### Pre-creating attempts
- FR-010: A scheduler entry MUST run every minute and dispatch, on the `exam` queue, one unique `PrecreateQuizAttempts` job per quiz where `precreate_attempts` is true, `opens_at` is set, `opens_at - precreate_lead_minutes <= now < opens_at`, `precreated_at` is NULL and the readiness check (032 FR-040) passes.
  - Moodle: `task\precreate_attempts` (hourly, random minute) selects quizzes with `timeopen` between now and now + `precreateperiod`, with slots and no attempts.
- FR-011: The job MUST create one attempt per active enrolled student who has no attempt at this quiz, with state `not_started`, `number` 1, the layout and question choices of section 5.4, and `layout_version` copied from the quiz.
- FR-012: The job MUST insert in chunks of 500 attempts using multi-row INSERT for `quiz_attempts` (RETURNING id) and `attempt_questions`, one transaction per chunk, and MUST skip students who gained an attempt meanwhile (`ON CONFLICT DO NOTHING` on the open-attempt index).
  - Moodle: one transaction per quiz, `record_exists` check per user, `question_engine::save_questions_usage_by_activity` per attempt (thousands of inserts), `maxruntime` 600 s.
- FR-013: The job MUST set `quizzes.precreated_at` when done and MUST log counts (created, skipped, duration) to `audit_events`.
- FR-014: Students enrolled after the job, or whose pre-created attempt was deleted, MUST get an attempt created on demand when they start (FR-022).
- FR-015: If the quiz layout changes while only `not_started` attempts exist (032 FR-046), the system MUST delete those attempts and reset `precreated_at` so the job rebuilds them.
- FR-016: When a pre-created attempt is started, any fixed slot whose resolved version (latest ready or pinned) differs from the one stored MUST be swapped to the new version before the first page is shown.
  - Moodle: `quiz_attempt_save_started` calls `update_questions_to_new_version_if_changed()` for `NOT_STARTED` attempts.
- FR-017: Pre-created attempts MUST NOT count as "attempts used" and MUST NOT lock the quiz layout (032 FR-042).

### Starting and resuming
- FR-020: `StartOrResumeAttempt` MUST check, in this order: the user is an active student of the course; the quiz is published and visible; access rules `preventAccess` (network); if an open attempt exists, resume it (FR-025); else `preventStart` rules: effective open time reached, effective close time not passed, attempts used < effective attempts allowed, previous attempt not open; then preflight (password, time-limit confirmation).
  - Moodle: `startattempt.php`, `quiz_validate_new_attempt()`, `access_manager::prevent_access()`, `prevent_new_attempt()`, `is_preflight_check_required()`.
- FR-021: "Attempts used" MUST count all non-preview attempts of the student in states other than `not_started`.
  - Moodle: `quiz_validate_new_attempt` counts every previous attempt including abandoned.
- FR-022: Starting without a pre-created attempt MUST build and insert the attempt and its questions and set it `in_progress` in one transaction.
- FR-023: On start the system MUST set `started_at` = server now, compute `deadline_at` (section 5.2), generate a random 128-bit `session_token`, and initialise the Redis keys (section 5.5) in one pipeline after the database commit.
- FR-024: If the effective close time leaves less time than the time limit, the preflight MUST say so: "The quiz closes at 11:00. You will have 25 minutes, not 1 hour 30 minutes."
- FR-025: Resuming MUST: re-check the network rule; ask for the password again only if the request has no valid session token for this attempt (new device or cleared storage); issue a new `session_token` if the device differs; reload Redis from PostgreSQL if the Redis keys are missing; and return the student to their current page.
  - Moodle: password flag in `$SESSION`; resuming an existing attempt runs `handle_if_time_expired` first.
- FR-026: If at resume time the deadline plus allowance has passed, the system MUST submit the attempt (as the sweeper would) and show the receipt instead of the attempt.
- FR-027: A start or resume request MUST be rate-limited to 10 per student per minute.

### Attempt page delivery
- FR-030: In `free` navigation the attempt page MUST deliver all pages of the attempt in one Inertia response, so page changes need no server request; in `sequential` navigation it MUST deliver only the current page, and "Next" MUST fetch the next page.
  - Moodle: every page change is a POST to `processattempt.php` that saves and renders the next page. Kani differs: removes most of the exam-time page traffic.
- FR-031: Question content sent to the browser during an attempt MUST NOT contain right answers, fractions, tolerances, accepted short answers, feedback or grader information. A per-type "student view" DTO MUST strip them; a Pest test per type MUST assert the payload contains no answer key.
- FR-032: Student-view question content MUST be cached in Redis per question version (`qv:{versionId}:student:{locale}`), shared across students, for 24 hours.
- FR-033: The page payload MUST include `server_now`, `deadline_at`, `session_token`, the attempt's saved answers and flags, `last_seq`, and the autosave interval.

### Server timer and deadline
- FR-040: The deadline MUST be computed only on the server with the formula in section 5.2 and stored in `quiz_attempts.deadline_at` and in Redis.
  - Moodle: `quizaccess_timelimit::end_time` = min(`timestart + timelimit`, `timeclose`), `access_manager::get_end_time` takes the minimum over rules; stored as `quiz_attempts.timecheckstate`.
- FR-041: The client timer MUST display `deadline_at - (client_now + offset)` where `offset = server_now - client_receive_time + rtt/2`, refreshed from every autosave and heartbeat response, and MUST only jump when the drift exceeds 2 seconds.
  - Moodle: `M.mod_quiz.timer` uses time left relative to page load and `updateEndTime` with a 3,000 ms threshold.
- FR-042: Creating, changing or deleting an override, changing the quiz close time or time limit, group membership changes, and reopen MUST recompute `deadline_at` for affected open attempts in one batched UPDATE and update Redis `meta.deadline` and the `exam:deadlines` sorted set in one pipeline.
  - Moodle: `quiz_update_open_attempts()` recomputes `timecheckstate` with `quiz_get_attempt_usertime_sql()`.
- FR-043: When no autosave has been sent for 60 seconds, the client MUST call the heartbeat endpoint, which returns `server_now`, `deadline_at`, and `state` from Redis without touching PostgreSQL.
- FR-044: Preview attempts MUST use the time limit (if any) but ignore the close time; the sweeper MUST NOT auto-submit previews (they expire after 24 hours and are deleted).
  - Moodle: previews get `timecheckstate` NULL and are not processed by `update_overdue_attempts`.

### Autosave
- FR-050: The client MUST autosave after 3 seconds without further changes, and at least every 15 seconds while there are unsaved changes; it MUST send only changed answers and flags, plus `session_token`, a monotonically increasing `seq` per session token, and `current_page`.
  - Moodle: `quiz/autosaveperiod` default 60 s; YUI `autosave.js` posts the whole form after the delay.
- FR-051: The autosave endpoint MUST: authenticate; check ownership; resolve the effective settings from Redis; check the network rule; then run the `autosave` Lua script (section 5.6) atomically. It MUST NOT run any PostgreSQL query on the success path.
  - Moodle: `autosave.ajax.php` opens a DB transaction and loads the whole question usage (`process_auto_save` -> `save_questions_usage_by_activity`).
- FR-052: The Lua script MUST reject: unknown attempt (`not_found`, PHP then rehydrates from PostgreSQL once and retries), wrong session token (`stale_session`), state not `in_progress` (`closed`), server time later than `deadline + network_allowance_seconds` (`deadline_passed`), `seq` <= last accepted seq (`duplicate`, treated as success by the client), and positions on locked pages in sequential mode (`page_locked`).
- FR-053: Each answer value MUST be validated in PHP before the Lua call against the question type's response DTO (for example, a choice key that exists in that attempt question; essay text max 50,000 characters); invalid input MUST be rejected with 422 and not stored.
- FR-054: The client MUST keep every unsaved change in IndexedDB keyed by attempt id, position and seq, delete it when acknowledged, and MUST continue autosaving until the deadline.
  - Moodle: `autosave.js` `is_time_nearly_over()` stops autosaving when less than 2 x the autosave delay remains, so the last 2 minutes rely on the final page submit. Kani differs: saving continues to the end.
- FR-055: After 1 failed autosave the client MUST show the offline banner; it MUST retry with backoff 2, 4, 8, 16, 30, 30... seconds; on reconnect it MUST send a full snapshot (`full: true`) of all answers with a new seq.
  - Moodle: `FAILURES_BEFORE_NOTIFY` 1, `#connection-error` banner.
- FR-056: Autosave MUST be rate-limited to 2 requests per second per attempt with a burst of 5; excess returns 429 with `Retry-After`, and the client coalesces changes.
- FR-057: Exam keys MUST be stored on a dedicated Redis connection (`exam`) whose server has `maxmemory-policy noeviction` and AOF `appendfsync everysec`; the cache connection (allkeys-lru) MUST NOT be used for answers.

### Flush to PostgreSQL
- FR-060: A `FlushAttemptAnswers` job on the `exam` queue MUST run every 10 seconds (scheduler `everyTenSeconds`, `withoutOverlapping`) and process up to 500 dirty attempts per batch until the dirty set is empty or 8 seconds have passed.
- FR-061: For each attempt the `snapshot` Lua script MUST return the dirty positions' answers, flags, current page and seq, and clear the dirty set atomically; the job MUST write all attempts of the batch with one `UPDATE attempt_questions ... FROM (VALUES ...)` and one `UPDATE quiz_attempts SET flushed_seq, last_saved_at, current_page ... FROM (VALUES ...)` guarded by `flushed_seq < new_seq`.
- FR-062: If the database write fails, the job MUST re-add the attempt ids and positions to the dirty sets and the failure MUST be reported to the exam health dashboard.
- FR-063: Maximum data at risk on a Redis failure MUST be 1 flush interval (10 seconds) plus the AOF fsync window (1 second), and the client's IndexedDB copy MUST cover it on resume.

### Submit
- FR-070: Submit MUST be idempotent: the client sends `Idempotency-Key` = attempt id + session token + "submit"; the server returns the same receipt for repeats.
- FR-071: Submit MUST follow section 5.7: Lua `submit_lock` (apply final answers, mark `submitting`), one PostgreSQL transaction (write all answers, guarded state change to `submitted`, `attempt_events` row), then Lua `submit_done`, then dispatch `GradeAttempt` on the `exam` queue after commit.
  - Moodle 5.x: `process_submit()` sets `SUBMITTED`, but `process_attempt()` calls `process_grade_submission()` in the same request; the `grade_submission` ad hoc task is only queued by `db/upgrade.php` for attempts left in `submitted` during upgrade. Kani differs: grading is really asynchronous on the exam queue.
- FR-072: A submit received after `deadline + network_allowance_seconds` MUST NOT apply its answers; if the attempt is still open, the server submits it with the answers already saved and returns that receipt with `late: true`; the late answers MUST be stored in `attempt_late_responses` (FR-095).
- FR-073: `submitted_at` (official) MUST be the server receive time for submits by the student within the deadline; the deadline itself for submits within the allowance and for sweeper submits; `submit_received_at` MUST store the actual receive time.
  - Moodle: `process_attempt` records `timeclose` as finish time when the final responses are too late; `handle_if_time_expired` uses `timeclose` when the student is offline.
- FR-074: A receipt code MUST be generated as `Q-{attempt_id}-{first 4 hex chars of HMAC-SHA256(attempt_id|submitted_at, app key)}` in uppercase, stored on the attempt, and shown and sent to the student.
- FR-075: The student MUST receive a submission confirmation (in-app always; email and push by default) containing quiz name, course, official submitted time and receipt code, sent from the `notifications` queue, never inside the request.
  - Moodle: `quiz_send_confirmation`, strings `emailconfirmbody` / `emailconfirmbodyautosubmit`; message provider `confirmation` (popup, email, airnotifier).
- FR-076: The summary page MUST list answered, unanswered and flagged counts from the client state, confirmed by the server on submit.

### Deadline sweeper
- FR-080: A sweeper MUST run every 5 seconds (scheduler `everyFiveSeconds`, `onOneServer`, `withoutOverlapping`): `ZRANGEBYSCORE exam:deadlines -inf (now - allowance) LIMIT 0 500`, and dispatch a unique `AutoSubmitAttempt` job per attempt on the `exam` queue.
  - Moodle: `task\update_overdue_attempts` runs every minute and only processes attempts with `timecheckstate <= now - graceperiodmin` (60 s), so auto-submit can lag up to about 2 minutes.
- FR-081: `AutoSubmitAttempt` MUST reuse the submit Action with `submitted_by = deadline`, `submitted_at = deadline_at`, and answers from Redis (or PostgreSQL if Redis keys are missing, flagging `source = database` on the event).
- FR-082: A PostgreSQL fallback sweep MUST run every minute selecting `state = 'in_progress' AND deadline_at < now() - allowance - interval '60 seconds'` using the `(state, deadline_at)` index, and dispatch the same job.
- FR-083: An attempt stuck in Redis state `submitting` for more than 30 seconds MUST be completed by the sweeper (crash recovery).
- FR-084: Sweeper lag (now minus the oldest due deadline still open) MUST be exposed on the exam health dashboard and alert the site_admin above 60 seconds.

### Network loss, late answers and reopen
- FR-090: The client MUST detect offline state with failed requests (not only `navigator.onLine`) and MUST NOT block answering while offline.
- FR-091: The attempt page MUST be usable after a reload while offline if it was loaded once (service worker caches the attempt page shell and the question payload for that attempt only; cache cleared on submit).
- FR-095: Answers that arrive after `deadline + allowance` MUST be saved in `attempt_late_responses` with receive time, seq and session token, never applied automatically; the teacher MUST see "3 answers arrived after the deadline" on the attempt and MAY accept them (P2), which applies them, regrades and audits the decision.
  - Moodle: answers that arrive too late are discarded (`$toolate` in `process_attempt`). Kani differs: keep them for the teacher's decision; never trust client clocks.
- FR-096: A teacher MUST be able to reopen an attempt whose state is `submitted`, `needs_grading` or `graded` and `submitted_by = 'deadline'`, or whose state is `abandoned`, giving 1 to 600 extra minutes and a reason (required, max 1000 characters).
  - Moodle: `process_reopen_abandoned()` only accepts `ABANDONED`; it sets `IN_PROGRESS` and, if time has expired for the student, immediately submits; extra time needs a separate override. `mod/quiz:reopenattempts` is given to editing teachers only.
- FR-097: Reopen MUST: set state `in_progress`; set `extended_until = now + extra minutes`; recompute `deadline_at` (section 5.2); increment `reopened_count`; clear `submitted_at`, `submitted_by`, `receipt_code` (old values kept in `attempt_events`); clear `auto_mark` on all attempt questions and mark manual marks `needs_review_if_changed`; load answers into Redis with a new session token; recompute the student's quiz result (034) without this attempt; notify the student (in-app, email, push; WhatsApp if enabled); write `audit_events` `quiz.attempt_reopened`.
- FR-098: On resubmission after reopen, an essay manual mark MUST be kept if the response hash is unchanged, else the question returns to the grading queue.
- FR-099: A teacher MUST be able to submit an in-progress attempt on the student's behalf (P2) with a reason; `submitted_by = teacher`.

### Deleting attempts
- FR-100: A teacher MUST be able to delete non-preview attempts (one or many) after typing "DELETE"; the Action MUST first write a full snapshot (attempt, questions, responses, marks) to `audit_events`, then delete (cascade to `attempt_questions`), then recompute the student's quiz result.
  - Moodle: `quiz_delete_attempt()`, `mod/quiz:deleteattempts` (editing teacher), event `attempt_deleted`.

### Exam health
- FR-110: The site_admin MUST have an exam health page showing: open attempts, autosaves per second (last minute), `exam` queue depth and oldest job age, flush lag, sweeper lag, Redis memory and AOF status.

## 5. Business rules and calculations

### 5.1 State machine
```mermaid
stateDiagram-v2
    [*] --> not_started: pre-create job
    [*] --> in_progress: start (no pre-created attempt)
    not_started --> in_progress: student starts
    not_started --> [*]: rebuilt or student unenrolled (deleted)
    in_progress --> submitted: student submits / timer submit / sweeper at deadline / teacher submits (P2)
    in_progress --> overdue: grace period mode (later, not v1)
    overdue --> submitted: later
    overdue --> abandoned: later
    submitted --> needs_grading: auto-grading done, essays pending (034)
    submitted --> graded: auto-grading done, nothing manual (034)
    needs_grading --> graded: last manual mark saved (034)
    submitted --> in_progress: reopen (only if submitted_by = deadline)
    needs_grading --> in_progress: reopen (only if submitted_by = deadline)
    graded --> in_progress: reopen (only if submitted_by = deadline)
    abandoned --> in_progress: reopen (imported attempts)
```
Moodle equivalent: `notstarted -> inprogress -> (overdue ->) submitted -> finished | abandoned`, `abandoned -> inprogress` (`process_reopen_abandoned`).

### 5.2 Deadline
```
eff            = ResolveEffectiveQuizSettings(quiz, student)        (032 section 5.1)
limit_end      = started_at + eff.time_limit_seconds   if eff has a time limit, else NULL
close_end      = eff.closes_at                          if eff has a close time, else NULL
base_deadline  = least(limit_end, close_end)            NULL if both NULL (no deadline)
deadline_at    = greatest(base_deadline, extended_until) if extended_until is set
                 (a reopened attempt is never shortened by the normal rules)
preview        : deadline_at = limit_end (close time ignored)
accept_until   = deadline_at + quizzes.network_allowance_seconds   (default 10 s, max 60 s)
```
Example: limit 90 minutes, close 11:00, start 09:00:05 gives 10:30:05; start 09:40:00 gives 11:00:00 (close wins); override close 11:30 with start 10:15 gives 11:30:00.

### 5.3 Attempt counting and numbering
- `number` = 1 + the highest `number` of the student's non-preview attempts at this quiz. Pre-created attempts take number 1 (or the next number).
- Attempts used = count of non-preview attempts with state not in (`not_started`).
- New attempt allowed when attempts used < effective attempts allowed (NULL = unlimited) and no attempt is open.

### 5.4 Building an attempt (layout and question choice)
1. Resolve each fixed slot's version: pinned `question_version_id`, else the latest version with status `ready`.
2. For random slots in position order: candidates = latest ready versions of questions in the category (plus subcategories if flagged), excluding questions already chosen in this attempt. Group candidates by how many times the student has seen the question in earlier attempts of this quiz; choose uniformly at random (CSPRNG) from the lowest group. No candidate: fail with `not_enough_random_questions` (readiness should have prevented it).
   - Moodle: `random_question_loader::get_next_filtered_question_id` picks from the lowest usage count, using `qubaids_for_users_attempts` for this user's previous attempts; only `status = ready`.
3. Choice order: for each question whose type supports shuffling, if `quizzes.shuffle_choices` and the question's own shuffle flag are both on, store a random permutation of its stable choice keys (and stem keys for matching) in `attempt_questions.presentation`.
4. Layout: section by section as in 032 section 5.4; store `position` (display order in this attempt), `page` and `slot_id` for each attempt question.
5. Store `max_mark` from the slot at build time.

### 5.5 Redis keys (prefix `kani_{university}_` added by the tenancy plugin; hash tags keep one attempt's keys in one slot)
| Key | Type | Content | TTL |
| --- | --- | --- | --- |
| `{att:ID}:meta` | hash | `state` (in_progress, submitting, submitted), `user_id`, `quiz_id`, `deadline` (epoch ms or empty), `allow_ms`, `token`, `seq`, `page`, `max_page`, `nav` (free, sequential), `positions_per_page` (JSON map position to page) | until 24 h after submit |
| `{att:ID}:ans` | hash | position -> response JSON | same |
| `{att:ID}:flags` | hash | position -> 0 or 1 | same |
| `{att:ID}:dirty` | set | positions changed since last flush, plus `_flags`, `_page` markers | same |
| `exam:dirty` | set | attempt ids with dirty data | none |
| `exam:deadlines` | sorted set | attempt id scored by deadline epoch ms | none |
| `quizeff:{quizId}:{userId}` | string (JSON) | effective settings | 10 min |
| `qv:{versionId}:student:{locale}` | string (JSON) | student-view question content | 24 h |

v1 requires a single Redis primary (with replica) for the `exam` connection; the global sets `exam:dirty` and `exam:deadlines` are updated in the same Lua call, which is not cluster-safe. Redis Cluster support is later.

### 5.6 Autosave Lua (behaviour, atomic)
```
input: KEYS = meta, ans, flags, dirty, exam:dirty
       ARGV = token, seq, now_ms (Redis TIME used, not PHP time), page, answers{pos:json}, flags{pos:0|1}, full
if meta missing                          -> return not_found
if meta.token != token                   -> return stale_session
if meta.state != 'in_progress'           -> return closed
if meta.deadline and now > deadline+allow-> return deadline_passed
if seq <= meta.seq                       -> return duplicate (with meta.seq, deadline)
if nav = sequential: reject any pos whose page < meta.page -> return page_locked
HSET ans ...; HSET flags ...; SADD dirty positions; SADD exam:dirty ID
if nav = sequential and page = meta.page + 1: HSET meta page = page  (else page only recorded)
HSET meta seq = seq
return ok, seq, now_ms, deadline
```
Server time comes from Redis `TIME` inside the script so every web node agrees.

### 5.7 Submit sequence
1. PHP validates request and answers (FR-053).
2. Lua `submit_lock`: if state is `submitted` return `already` with receipt; if `submitting` and younger than 30 s return `in_progress_retry`; if `in_progress` and now <= deadline + allow (or caller is sweeper/teacher): apply final answers when seq is newer, set state `submitting`, return all answers and flags. If now > deadline + allow and caller is student: return `late` (answers not applied).
3. PostgreSQL transaction: `UPDATE attempt_questions SET response, answered, flagged FROM (VALUES ...)` for all positions; `UPDATE quiz_attempts SET state='submitted', submitted_at, submit_received_at, submitted_by, receipt_code, final_seq WHERE id=? AND state='in_progress' RETURNING id`; insert `attempt_events` (`submit` or `auto_submit`); commit. 0 rows returned: read the row; if already submitted, return its receipt.
4. Lua `submit_done`: state `submitted`, store receipt, ZREM from `exam:deadlines`, EXPIRE keys 24 h.
5. After commit: dispatch `GradeAttempt` (exam queue), `SendSubmissionReceipt` (notifications queue); fire `AttemptSubmitted`.
6. On database failure: Lua sets state back to `in_progress` if still `submitting`; respond 503 with `Retry-After: 2`; the client retries with the same idempotency key.

### 5.8 Load model and capacity budget
| Quantity | Value | Basis |
| --- | --- | --- |
| Concurrent students | 3,000 | brief |
| Autosaves | 150/s steady (each student about every 20 s while answering) | brief; FR-050 cadence |
| Heartbeats | under 20/s (only when no autosave for 60 s) | FR-043 |
| Submits at deadline | 50/s (3,000 within 60 s) | brief |
| Start spike | 3,000 starts in 60 s = 50/s | pre-created attempts make each start 1 UPDATE |
| Design target | 600 requests/s mixed (3x), sustained 10 min | brief |
| Autosave budget | p95 < 150 ms, p99 < 400 ms, 0 SQL queries | FR-051 |
| Submit budget | p95 < 500 ms, at most 4 SQL statements | 5.7 |
| Start budget | p95 < 300 ms, at most 6 SQL statements (pre-created) | FR-023 |
| Flush write rate | about 3,000 attempts / 10 s = 300 attempts/s in batches of 500 = under 1 statement/s per table | FR-061 |
| Rows per exam | 3,000 `quiz_attempts`, 120,000 `attempt_questions` (40 questions), about 15,000 `attempt_events` | vs 1.5 to 2.5 million rows in Moodle's step tables (database research section 4) |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Start, resume, autosave, flag, submit own attempt | student (active enrolment) | own |
| Preview | teacher, assistant, site_admin | course |
| View live monitor | teacher; assistant (own groups if group mode is separate and `assistants_see_all_groups` off); site_admin; org_manager (P3, read-only) | course; org unit |
| Reopen attempt | teacher; site_admin | course |
| Submit on behalf of student (P2) | teacher; site_admin | course |
| Accept late answers (P2) | teacher; site_admin | course |
| Delete attempts | teacher; site_admin | course |
| Exam health dashboard | site_admin | site |

Moodle: `mod/quiz:attempt` (student), `preview`, `reopenattempts` and `deleteattempts` (editing teacher, manager) in `db/access.php`.

## 7. Data model

### quiz_attempts
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quizzes(id) ON DELETE RESTRICT | quizzes are soft-deleted via activities; hard delete removes attempts first in an Action |
| user_id | bigint NOT NULL FK users(id) ON DELETE RESTRICT | users are archived, not deleted |
| number | smallint NOT NULL | 0 for previews |
| state | text NOT NULL CHECK in ('not_started','in_progress','overdue','submitted','needs_grading','graded','abandoned') | |
| is_preview | boolean NOT NULL DEFAULT false | |
| layout_version | integer NOT NULL | copy of `quizzes.layout_version` at build |
| current_page | smallint NOT NULL DEFAULT 1 | flushed from Redis |
| session_token_hash | bytea NULL | SHA-256 of the current session token |
| password_verified_at | timestamptz NULL | for the current session token |
| created_at | timestamptz NOT NULL DEFAULT now() | |
| started_at | timestamptz NULL | CHECK (state = 'not_started' OR started_at IS NOT NULL) |
| deadline_at | timestamptz NULL | NULL = no deadline |
| extended_until | timestamptz NULL | set by reopen |
| submitted_at | timestamptz NULL | official time |
| submit_received_at | timestamptz NULL | actual receive time |
| submitted_by | text NULL CHECK in ('student','timer','deadline','teacher') | `timer` = client submit at 0 |
| receipt_code | text NULL UNIQUE | |
| final_seq | bigint NULL | |
| flushed_seq | bigint NOT NULL DEFAULT 0 | |
| last_saved_at | timestamptz NULL | |
| graded_at | timestamptz NULL | (034) |
| total_mark | numeric(10,5) NULL | raw sum of marks (034); NULL while essays pending |
| reopened_count | smallint NOT NULL DEFAULT 0 | |
| start_ip | inet NULL | |
| updated_at | timestamptz NOT NULL DEFAULT now() | |

CHECKs: `state NOT IN ('submitted','needs_grading','graded') OR (submitted_at IS NOT NULL AND submitted_by IS NOT NULL)`; `is_preview = (number = 0)`.
Indexes:
- UNIQUE `(quiz_id, user_id, number) WHERE NOT is_preview`.
- UNIQUE `(quiz_id, user_id) WHERE NOT is_preview AND state IN ('not_started','in_progress','overdue')` (one open attempt).
- `(state, deadline_at) WHERE state = 'in_progress'` (fallback sweeper).
- `(quiz_id, state)` (monitor counts, reports).
- `(user_id, quiz_id)` (student history).
Moodle `quiz_attempts.layout` comma list and `uniqueid` -> `question_usages` are replaced by `attempt_questions` rows.

### attempt_questions
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| attempt_id | bigint NOT NULL FK quiz_attempts(id) ON DELETE CASCADE | |
| slot_id | bigint NOT NULL FK quiz_slots(id) ON DELETE RESTRICT | |
| question_version_id | bigint NOT NULL FK question_versions(id) ON DELETE RESTRICT | exact version used |
| position | smallint NOT NULL | display order in this attempt; UNIQUE (attempt_id, position) |
| page | smallint NOT NULL | |
| max_mark | numeric(8,3) NOT NULL | copied from slot; changed only by 034 max-mark regrade |
| presentation | jsonb NOT NULL DEFAULT '{}' | e.g. {"choice_order":["c3","c1","c2","c4"]} or {"stem_order":[...],"choice_order":[...]}; JSONB justified: shape varies by type |
| response | jsonb NULL | final response in the type's response DTO shape |
| response_hash | bytea NULL | SHA-256 of canonical response JSON (reopen rule FR-098) |
| answered | boolean NOT NULL DEFAULT false | |
| flagged | boolean NOT NULL DEFAULT false | |
| auto_mark | numeric(10,5) NULL | (034) |
| manual_mark | numeric(10,5) NULL | (034) |
| mark | numeric(10,5) GENERATED ALWAYS AS (coalesce(manual_mark, auto_mark)) STORED | (034) |
| needs_grading | boolean NOT NULL DEFAULT false | (034) |
| updated_at | timestamptz NOT NULL DEFAULT now() | |

Indexes: `(slot_id)`; `(question_version_id)`; partial `(slot_id) WHERE needs_grading` (grading queue, 034).

### attempt_events (append-only, partitioned)
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity | PK (id, occurred_at) |
| attempt_id | bigint NOT NULL | no FK (partition-friendly; survives attempt delete) |
| quiz_id | bigint NOT NULL | |
| user_id | bigint NOT NULL | the student |
| actor_id | bigint NULL | who caused it (student, teacher, NULL for system) |
| occurred_at | timestamptz NOT NULL DEFAULT now() | |
| kind | text NOT NULL CHECK in ('precreate','start','resume','device_change','page','submit','auto_submit','teacher_submit','reopen','late_response','network_denied','password_failed','redis_rehydrate','deadline_changed','delete') | |
| ip | inet NULL | |
| user_agent | text NULL | truncated to 255 |
| payload | jsonb NOT NULL DEFAULT '{}' | e.g. {"old_deadline":...,"new_deadline":...}; JSONB justified: varies by kind |

Partitioned by range on `occurred_at`, monthly; indexes per partition on `(attempt_id, occurred_at)` and `(quiz_id, occurred_at)`; retention per university setting (default 5 years for exam records), dropped by partition. Individual autosaves are NOT logged (counts go to metrics).

### attempt_late_responses
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| attempt_id | bigint NOT NULL FK quiz_attempts(id) ON DELETE CASCADE | |
| position | smallint NOT NULL | |
| response | jsonb NOT NULL | |
| seq | bigint NOT NULL | |
| received_at | timestamptz NOT NULL | |
| decision | text NOT NULL DEFAULT 'pending' CHECK in ('pending','accepted','rejected') | |
| decided_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| decided_at | timestamptz NULL | |

Index `(attempt_id) WHERE decision = 'pending'`.

### Classes (conventions)
- Actions: `PrecreateQuizAttempts`, `BuildAttempt`, `StartOrResumeAttempt`, `SaveAutosave`, `FlushAttemptAnswers`, `SubmitAttempt` (used by student, sweeper, teacher), `RecomputeOpenAttemptDeadlines`, `ReopenAttempt`, `AcceptLateResponses`, `DeleteAttempts`, `RehydrateAttemptCache`.
- Services: `ExamRedis` (Lua scripts `autosave`, `snapshot`, `submit_lock`, `submit_done`, loaded with SCRIPT LOAD, called with EVALSHA, NOSCRIPT fallback).
- Query Builders: `QuizAttemptQuery` (`open()`, `dueBefore($t)`, `forQuiz()`, `countedFor($user)`), `AttemptQuestionQuery`.
- DTOs: `AutosaveRequestData`, `AutosaveResultData`, `SubmitRequestData`, `ReceiptData`, `AttemptPayloadData`, `StudentQuestionData` (one per type).
- Jobs on `exam` queue: `PrecreateQuizAttempts`, `FlushAttemptAnswers`, `AutoSubmitAttempt`, `GradeAttempt` (034).
- Console schedule: `exam:sweep` every 5 s, `exam:sweep-db` every minute, `exam:flush` every 10 s, `exam:precreate-scan` every minute.

## 8. Events, notifications and audit

| Domain event | Notified | Channel | Audit |
| --- | --- | --- | --- |
| `QuizAttemptsPrecreated` (counts) | none | | `audit_events` `quiz.attempts_precreated` |
| `AttemptStarted` | none | | `attempt_events` start (ip, UA) |
| `AttemptResumedOnNewDevice` | none | | `attempt_events` device_change |
| `AttemptSubmitted` (by student/timer) | student | in-app, email, push (receipt) | `attempt_events` submit; `audit_events` `quiz.attempt.submitted` |
| `AttemptAutoSubmitted` | student | in-app, email, push ("submitted automatically") | `attempt_events` auto_submit; `audit_events` |
| `AttemptSubmittedByTeacher` (P2) | student | in-app, email | both logs with reason |
| `AttemptDeadlineChanged` | student (only if the attempt is in progress) | in-app (live banner) | `attempt_events` deadline_changed |
| `AttemptReopened` | student | in-app, email, push, WhatsApp if enabled | both logs with reason and extra minutes |
| `LateResponsesReceived` | teacher (daily digest, not per event) | in-app | `attempt_events` late_response |
| `AttemptsDeleted` | none | | `audit_events` with snapshot |
| `ExamHealthDegraded` (sweeper lag > 60 s, flush failures, Redis AOF error) | site_admins | in-app, email | `audit_events` |

- Submission receipts never go by WhatsApp: 3,000 messages in one minute risk a ban of the WAHA number (kani-mapping section 5).
- Teacher "student submitted" notifications are off by default (Moodle: `emailnotifysubmission` has no default role); a teacher may enable a per-quiz digest.

## 9. Interface notes

- Attempt screen (phone first): top bar with quiz name, timer (role="timer", hideable like Moodle's `quiz_timerhidden` preference), save status ("Saved 09:12:06", "Saving...", "Offline"); one page of questions; bottom bar with Previous / Next and a "Questions" button opening the navigation sheet (grid of numbers: answered, unanswered, flagged, current).
- Classic style: navigation grid in a start-side panel on desktop, like Moodle's quiz navigation block. Modern style: navigation in a bottom sheet and a compact progress bar.
- Summary screen: counts and list; Submit button needs a confirm dialog. Receipt screen: large receipt code, official time, "Download PDF receipt".
- Offline banner: brick-free neutral warning colour (brick is reserved for brand and AI), persistent until a save succeeds.
- Timer warning: at 5 and 1 minutes; colour plus text, never colour alone.
- RTL: navigation grid order follows reading direction; Previous/Next arrows mirror; question numbers, timer and receipt use Western digits in all 5 locales.
- Preview: a ribbon "Preview: not counted" on every page.
- Live monitor (teacher): table with filters (state, group, "no save for 3 min"), auto-refresh 15 s.
- Keyboard: all controls reachable; answers selectable with keyboard; focus moves to the first question on page change.

## 10. Performance and Octane notes

### 10.1 Query and request budgets
| Request | SQL statements | Redis calls |
| --- | --- | --- |
| Quiz info (student) | at most 5 | 1 (effective settings) |
| Start (pre-created) | at most 6 | 1 pipeline |
| Start (on demand, 40 questions) | at most 8 (multi-row inserts) | 1 pipeline |
| Attempt page | at most 4 (attempt, attempt_questions, versions only on cache miss) | 2 + 1 per uncached version (MGET) |
| Autosave | 0 | 1 EVALSHA (+1 GET for effective settings) |
| Heartbeat | 0 | 1 HMGET |
| Submit | at most 4 | 2 EVALSHA |
| Flush batch (500 attempts) | 2 | 500 EVALSHA in a pipeline |

### 10.2 Queues
- Horizon queues: `exam` (dedicated supervisor, minimum 8 processes on exam days, max 32, `balance=auto`), `default`, `notifications`, `reports`. Exam jobs never wait behind report exports or emails.
- Jobs are idempotent and unique (`ShouldBeUnique` keyed by attempt id or quiz id).

### 10.3 Octane safety
- No request data in static properties or singletons; `ExamRedis` holds only script SHAs (immutable after boot).
- Time always from Redis `TIME` (autosave, submit lock) or PostgreSQL `now()` (transactions), never from PHP-FPM worker drift.
- Session token compared with `hash_equals` against `session_token_hash`.
- Must also run on plain PHP-FPM: no reliance on Octane-only features; Lua and queues work the same.

### 10.4 k6 test plan
Run on staging before every exam season (brief gate: 600 requests/s). Test data: 3,000 student accounts, one quiz with 40 questions (30 single choice, 5 multi choice, 3 short answer, 2 essay), pre-create on.

| # | Scenario | Executor and shape | What it checks |
| --- | --- | --- | --- |
| 1 | Login and start spike | `ramping-arrival-rate` 0 to 100 starts/s in 20 s, hold until 3,000 started | start p95 < 300 ms; no 5xx; pre-created path used for 100% |
| 2 | Steady answering | `constant-vus` 3,000 VUs, each answers a question every 15 to 25 s (random), autosave per FR-050, for 30 min | autosave p95 < 150 ms, p99 < 400 ms; flush lag < 15 s; 0 SQL on autosave (pg_stat_statements delta) |
| 3 | Deadline storm | all 3,000 submit uniformly within 60 s; 300 of them send the submit 1 to 9 s after their deadline; 300 never submit | submit p95 < 500 ms; sweeper submits the 300 silent ones within deadline + allowance + 10 s; 0 duplicates |
| 4 | 3x stress | `constant-arrival-rate` 600 req/s mix (75% autosave, 5% heartbeat, 15% submit/start, 5% page) for 10 min | p99 < 1 s; error rate < 0.1%; Redis CPU < 70%; PostgreSQL CPU < 70% |
| 5 | Chaos | during scenario 2: kill one web node; restart one queue worker; fail over Redis to replica once | no answer lost after client replay; sweeper recovers; alerts fire |
| 6 | Bad network | 20% of VUs drop the connection for 60 to 240 s and then replay (full snapshot) | replayed answers present; late ones go to `attempt_late_responses` |

- Every VU logs its last acknowledged answer per question to a k6 output file; a checker script compares it with PostgreSQL `attempt_questions.response` after the run: pass = 0 missing or different.
- Thresholds are encoded in the k6 script (`thresholds` block) so CI fails on regression.
- Report: p50/p95/p99 per endpoint, error codes, queue depth graph, flush lag, sweeper lag, Redis memory; archived with the release.

## 11. Edge cases

- Two tabs on the same device: both share the session token; seq is per tab (tab id in IndexedDB), so the server tracks seq per token plus tab id; the last write per position wins and both tabs refresh from the autosave response's echo. Guess: acceptable for v1.
- Student opens the attempt on a second device: the first device gets `stale_session` and a "Continue here" button that re-takes the session (with password if set); takeovers are audited.
- Clock jump on the server: deadlines use Redis `TIME`; NTP is required on all hosts (deployment checklist).
- Redis restarted with AOF lost: `not_found` on autosave triggers rehydration from PostgreSQL (last flush) and the client's full snapshot replay fills the gap; event `redis_rehydrate` logged.
- Override shortens a deadline into the past: attempt auto-submitted by the next sweep with `submitted_at` = new deadline.
- Override extends time after the attempt was auto-submitted: no effect on the submitted attempt; the teacher must reopen (UI hint on the override form: "2 students were already auto-submitted. Reopen them?").
- Student is unenrolled while in progress: the attempt continues until the deadline (autosaves still accepted) so a mistaken unenrolment does not destroy an exam; it is auto-submitted at the deadline as usual and flagged in the monitor.
- Quiz hidden by the teacher during the exam: open attempts continue; new starts refused.
- Question version edited during the exam: running attempts keep their version (exact `question_version_id`); not-started attempts swap at start (FR-016).
- Submit arrives while the flush job is writing the same attempt: the submit transaction writes all answers with `final_seq`; the flush guard `flushed_seq < new_seq` prevents an older flush overwriting.
- Essay longer than 50,000 characters: rejected client-side with a counter and server-side with 422.
- No time limit and no close time: no deadline; attempt stays open until the student submits; the monitor shows open attempts older than 7 days; a teacher may submit them (P2).
- Pre-create job fails half-way: chunks already committed stay; the next scheduler run continues (only students without attempts are processed).
- Attempts allowed reduced from 3 to 1 after a student used 2: no new attempts; existing ones remain counted per grade method.
- Daylight saving: none in Iraq today; deadlines are UTC so a future change cannot shift running exams.

## 12. Out of scope for v1

- Grace period (`overdue` state in use) and "not counted unless submitted" (never).
- Offline attempts in a native app; Safe Exam Browser checks per request (later SEB spec adds a rule implementing `preventAccess`).
- Redo question within an attempt, each attempt builds on the last, require previous question.
- Webcam proctoring, screen recording, copy/paste blocking (never: false sense of security, Moodle `securewindow`).
- Redis Cluster for the exam connection.
- Live push of deadline changes over WebSockets (v1 uses autosave and heartbeat responses).

## 13. Moodle import mapping

Attempts arrive only with full `.mbz` imports (later). Mapping to apply then:

| Moodle | Kani |
| --- | --- |
| `quiz_attempts.state` notstarted / inprogress / overdue / submitted / finished / abandoned | not imported / imported as `abandoned` (cannot continue in Kani) / `abandoned` / `submitted` then graded by Kani / `graded` or `needs_grading` (by step states) / `abandoned` |
| `attempt`, `preview` | `number`; previews skipped |
| `timestart`, `timefinish`, `timecheckstate` | `started_at`, `submitted_at`, `deadline_at` |
| `layout` (comma list, 0 = page break) | `attempt_questions.position` and `page` |
| `question_attempts` (slot, questionid, maxmark, flagged) | `attempt_questions` (`slot_id` mapped through imported slots, `question_version_id` mapped through imported question versions, `max_mark`, `flagged`) |
| latest `question_attempt_steps` + `question_attempt_step_data` per question (`answer`, `choiceN`, `_order`, `subN`) | `response` JSON (per type mapping in the question types spec) and `presentation.choice_order` from `_order` |
| `submitted_by` | `deadline` if the attempt's `timefinish` equals the deadline and an `attempt_submitted` log shows cron, else `student` (best effort, documented as approximate) |
| `quiz_attempts.sumgrades` | `total_mark` |

## 14. Open questions

1. May a teacher reopen an attempt the student submitted themselves (for example, the student pressed Submit by mistake)? v1 says no to prevent collusion; Moodle allows reopening only "never submitted" attempts. Guess: no in v1, add later with org_manager approval.
2. Network allowance default 10 seconds and maximum 60: confirm with the pilot (slow mobile networks in some districts).
3. Should submission receipts be sent by WhatsApp in small batches after the exam (for example 10 per second)? Risk of WAHA bans. Guess: no.
4. Retention period for `attempt_events` (exam records): 5 years is a guess; confirm the Ministry or university rule.
5. Staging hardware for the k6 gate (CPU, RAM, Redis and PostgreSQL sizing) is not yet defined; it must resemble the production plan of the first cloud customer.
6. Should students see their IP-change or device-change events? Guess: no, teachers only.
