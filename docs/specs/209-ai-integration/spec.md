# AI integration (provider interface, drafts and teacher approval)

Spec ID: 209 | Status: Draft | Version scope: not planned (as a Moodle-style AI subsystem in core); the core-side contract below is what the paid AI helper plugs into, "later" per kani-mapping | Depends on: 001 (accounts, locale), 002 (roles, abilities, course switches), 011 (rich text editor, files), 021 (assignment grading and feedback), 030 (question bank, `ai_draft` source and approval), 031 (question import), 034 (essay marking, FR-110), 050 (notifications), 060 (audit log), 061 (settings, feature flags)

## 1. Summary

Moodle 4.5+ has an AI subsystem in core: admins add provider instances (OpenAI, Anthropic, Gemini, Azure, Bedrock, DeepSeek, Ollama) with their own API keys, enable "actions" (generate text, generate image, summarise, explain), and "placements" put buttons in the editor and on course pages, for students as well as teachers. The text goes straight to the user or into the editor with no review step. Kani's brief decides differently: the AI helper is BadinanSoft's separate paid service, called with a key per university, never storing or training on student data, and a teacher approves every output. This spec defines the part that lives in the AGPL core: an `AiProvider` interface, the request, draft and approval flow, the course and site switches, policy acceptance, quotas and a local usage log. It deliberately does not copy Moodle's in-core multi-vendor subsystem or its student-facing tools.

## 2. Why not planned, and what would change that

- **Brief decision.** AI is a paid service outside the core (brief, "AI helper": Decided). A Moodle-style subsystem where each university pastes an OpenAI key would undercut the business model and move data-protection risk to universities that cannot manage vendor contracts.
- **Approval rule.** Moodle's placements insert or display generated text with no review (`core_ai\manager::process_action()` returns the text to the caller; `aiplacement_courseassist` shows summaries to students). Kani's rule "AI drafts, a teacher approves" needs a draft store and approval Actions that Moodle does not have, so copying Moodle would not save work.
- **What is still built (later):** the provider interface, the draft and approval flow and the tables in section 8, so the paid helper ships without migrations to v1 tables beyond those listed at the end. kani-mapping puts rubrics first after v1 because essay suggestions need them.
- **What would change the "not planned" part:** many self-hosted universities asking to use their own model (for example an Ollama server on campus). Then ship the `openai_compatible` driver (FR-006) in core; the approval flow stays identical.
- **Student-facing AI** (summarise or explain for students, chat tutors) stays not planned until there is a teacher-controlled design and evidence it helps; Moodle's version sends any client-supplied text to the provider.

## 3. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns the AI helper on (needs a configured driver), accepts the university agreement, sets quotas and which features are offered, sees usage and cost, sets the policy text and version |
| registrar, org_manager, org_viewer | See usage for their scope (org_manager, org_viewer: subtree) in the usage report; no requests |
| teacher | Turns AI on or off for their course, requests drafts (questions from a PDF, essay feedback suggestions, summaries, Kurdish text tools), reviews, edits, approves or rejects |
| assistant | Requests and reviews essay feedback suggestions only when course switches `assistants_can_grade` and `assistants_can_use_ai` are on; never approves question drafts (030 FR-043) |
| student | No AI requests. Sees a disclosure line on feedback that was AI-assisted when `ai.disclose_to_students` is on |
| viewer, guest | Nothing |

## 4. User stories

### US-1 (P1) Turn on the AI helper for the university
As a site admin, I want to connect Kani to the BadinanSoft AI service with our key, so that teachers can use the helper.

Acceptance scenarios:
1. Given `AI_DRIVER=badinansoft` and `AI_SERVICE_KEY` are set in the environment (061 FR-006), When I open Administration > AI helper, Then I see "Connected. Plan: University Pro. Credits left this month: 182,400 of 250,000. Features: question drafts, essay feedback, summaries, Kurdish text tools".
2. Given the key is missing or the service returns 401, Then the page shows "Not connected: the AI service rejected the key (HTTP 401)" and the feature switch `features.ai_helper` cannot be turned on.
3. When I turn on `features.ai_helper`, Then I must first tick "I have read the data processing terms (version 2027-01)" and the acceptance is stored with my name and time.
4. Given I untick "Essay feedback" in "Features offered", Then no teacher sees that tool, and pending essay requests already queued are cancelled with status `cancelled`.

### US-2 (P1) Accept the AI use policy once
As a teacher, I want to read and accept the AI use policy before my first request, so that I know what is sent and what I am responsible for.

Acceptance scenarios:
1. Given I have never accepted policy version 3, When I press any AI button, Then a dialog shows the policy in my locale with "Accept and continue" and "Not now"; only after "Accept" is the request sent.
2. Given I call the request endpoint directly without acceptance, Then the server returns 409 `ai_policy_not_accepted` (the check is on the server, not only in the browser).
3. Given the admin publishes policy version 4, Then my next AI action shows the dialog again.

### US-3 (P1) Draft quiz questions from a PDF
As a teacher, I want the AI to draft questions from my lecture PDF, so that I start from a set of drafts instead of a blank page.

Acceptance scenarios:
1. Given course CS201 with AI enabled, When I open Question bank > "Draft with AI", upload `Lecture-5.pdf` (4.2 MB, 38 pages), choose 20 questions, types single choice and true/false, language `ckb`, target category "Week 5", and press "Draft", Then a request is created with status `queued`, I see "Drafting 20 questions. You can leave this page; we will notify you", and credits are reserved.
2. When the service returns 20 items of which 2 fail Kani's validation (one single-choice item has two correct answers, one is missing its stem), Then 18 question versions are created in "Week 5" with status `draft`, source `ai_draft`, and the request shows "18 drafts created, 2 discarded (invalid)"; I get `ai.drafts_ready` (in-app, push).
3. Given the 18 drafts, When I open them, Then each shows the AI marker (brick colour, "AI draft: check before use"), and Preview works; none can be added to a quiz until approved (030 FR-043).
4. When I select 15 and press "Approve", Then they become `ready` with `approved_by` = me; the other 3 stay `draft`.
5. Given a PDF of 25 MB or 150 pages, Then I see "PDF must be at most 20 MB and 100 pages" before upload finishes.
6. Given the PDF is a scan with no text layer, Then the request fails with "No text found in this PDF. Upload a PDF with selectable text" and the reserved credits are released.

### US-4 (P1) Get essay feedback suggestions without the AI changing a mark
As a teacher, I want a suggested mark and feedback for an essay answer, so that I mark faster while staying in control.

Acceptance scenarios:
1. Given a submitted quiz essay (034) worth 10 marks with a rubric of 3 criteria, When I press "Suggest with AI" on Hevi's answer, Then within about 20 seconds a panel shows "Suggested: 7 of 10" with per-criterion notes and a feedback draft, clearly marked as AI, and the mark field stays empty.
2. When I press "Use suggestion", Then the mark field is filled with 7 and the feedback editor with the draft, but nothing is saved until I press Save; on Save the grade history row records `kind` = `manual`, grader = me, and `ai_suggested` = true (034 FR-110).
3. Given I change the mark to 8 before saving, Then 8 is saved and the AI request is recorded as `edited_and_approved`.
4. Given I close the panel without using it, Then the request becomes `rejected` after I move to the next answer, and nothing about the student changes.
5. Given the request payload, Then it contains the question text, the rubric, the answer text and the locale, and no student name, student number, email or user id (only a random per-request reference).
6. Given an assistant with `assistants_can_grade` on but `assistants_can_use_ai` off, Then the "Suggest with AI" button is not shown and the endpoint returns 403.

### US-5 (P2) Draft a summary of my page
As a teacher, I want a short summary of a long page I wrote, so that students get an overview at the top.

Acceptance scenarios:
1. Given a page of 3,200 words in the editor (011), When I choose AI > "Draft summary" with length "about 100 words", Then the draft appears in a side panel; "Insert" puts it at the cursor as normal editable content; "Discard" drops it.
2. Given I insert it and save the page, Then the request is `approved`, the page revision records `ai_assisted` = true, and students see the page normally (no AI label unless I add one).

### US-6 (P2) Kurdish text tools
As a teacher, I want to convert Kurdish text between Arabic script and Latin script and fix legacy font text, so that my old notes are readable in every locale.

Acceptance scenarios:
1. Given selected text in Sorani (Arabic script), When I choose AI > Kurdish tools > "Convert to Latin (Kurmanji)", Then a side-by-side preview shows the original and the converted text; "Replace selection" applies it.
2. Given text pasted from a Word file typed with an Ali-K font (Latin letters shown as Kurdish glyphs), When I choose "Fix legacy font text", Then the preview shows proper Unicode Kurdish.
3. Given the selection is longer than 20,000 characters, Then I see "Select at most 20,000 characters".

### US-7 (P1) Course switch
As a teacher, I want to turn AI tools off for my course, so that my course follows my department's policy.

Acceptance scenarios:
1. Given AI is on site-wide and the course default `ai.course_default_enabled` = true, When I open Course settings > AI and switch "AI helper in this course" off, Then no AI buttons appear in CS201 and AI endpoints for CS201 return 403 `ai_disabled_for_course`.
2. Given an org_manager sets "AI helper" off for the College of Law with "Courses cannot override", Then teachers in that college see the switch off and disabled with "Turned off by College of Law".

### US-8 (P1) Quotas
As a site admin, I want per-teacher daily limits and a monthly university budget, so that a few users cannot use all credits.

Acceptance scenarios:
1. Given `ai.user_daily_requests` = 50 and Rawa has made 50 requests since 00:00 site time, When Rawa requests another draft, Then she sees "You have reached today's limit of 50 AI requests. It resets at 00:00" and no request is sent.
2. Given the university has 1,000 credits left and a request is estimated at 1,500 credits, Then the request is refused with "Not enough AI credits this month" and the site admins receive `ai.credits_low` once.
3. Given credits fall below 10% of the monthly plan, Then site admins receive `ai.credits_low` once per month.

### US-9 (P2) Usage report
As a site admin, I want to see who used AI, for what and at what cost, so that I can report to the university.

Acceptance scenarios:
1. When I open Reports > AI usage for "this term", Then I see totals by feature, by college and by course, and per teacher: requests, approved, edited and approved, rejected, expired, failed, credits; export to Excel works (062 export framework).
2. Given I open one request, Then I see feature, course, requester, time, model reported by the service, input and output token counts, credits, status, reviewer and the applied object link, but not the input text (it is not stored, FR-021).

### US-10 (P3) Drafts expire
As a teacher, I want unreviewed drafts to clear themselves, so that my bank and panels do not fill with old suggestions.

Acceptance scenarios:
1. Given an essay suggestion not used for 7 days, Then the request becomes `expired` and the draft payload is deleted.
2. Given 18 question drafts created 30 days ago and never approved, Then they stay in the bank as `draft` questions (they are now normal bank content), and the AI request record keeps only counts.

## 5. Functional requirements

### 5.1 Provider interface (AGPL core)

- FR-001 The core MUST define an interface `AiProvider` with: `features(): array<AiFeature>`, `health(): AiHealthData` (connected, plan, credits left, features, error), `estimate(AiTaskData): int` (credits), `submit(AiTaskData): AiSubmissionData` (remote task id), `fetch(string $remoteId): AiResultData`, and `cancel(string $remoteId): void`.
  - Moodle: abstract `core_ai\provider` with `get_action_list()`, `is_provider_configured()`, `is_request_allowed()`, and one `process_<action>` class per action that calls the vendor (`public/ai/classes/provider.php`, `public/ai/provider/*/classes/process_generate_text.php`). Kani differs: one coarse feature per teacher task (not low-level "generate text"), and an asynchronous submit and fetch, because PDFs and essays take longer than a web request should.
- FR-002 `AiFeature` MUST be an enum: `question_drafts`, `essay_feedback`, `content_summary`, `kurdish_text_tools`. Each feature declares its input DTO, output DTO, validator, applying Action and maximum input size.
  - Moodle actions: `generate_text`, `generate_image`, `summarise_text`, `explain_text` (`public/ai/classes/aiactions/`); placements `aiplacement_editor` (generate text, generate image) and `aiplacement_courseassist` (summarise, explain).
- FR-003 The driver MUST be chosen by `config/ai.php` (`AI_DRIVER` in `.env`): `null` (default; AI unavailable), `badinansoft`, `fake` (tests and demos, deterministic outputs). The service key and base URL MUST be environment settings, never in the `settings` table (061 FR-006).
  - Moodle: provider instances are rows in `ai_providers` with the API key inside `config` as plain JSON text; several instances are tried in `sortorder` (`manager::get_sorted_providers()`).
- FR-004 Only one driver MUST be active at a time. Kani MUST NOT fail over to another vendor when the driver fails.
  - Moodle: `manager::process_action()` loops through every enabled provider for the action and stops at the first success, so a request refused by one vendor is silently sent to the next one. Kani differs: a university agrees to one data processor; failover would send student text to a vendor it never approved.
- FR-005 Drivers MUST be registered through a Laravel container binding so a self-hosting university can add its own driver package without a plugin system (brief: no plugin system in v1).
- FR-006 The core MAY ship an `openai_compatible` driver (chat completions API, for Ollama or vLLM on campus) when Shahab decides so (open question 1). If shipped, it MUST use the same approval flow and MUST refuse non-https base URLs unless the host is a private address.
  - Moodle ships `aiprovider_ollama` for self-hosted models (`public/ai/provider/ollama/`).

### 5.2 Request and draft flow

- FR-007 Every AI use MUST create one `ai_requests` row through `RequestAiDraftAction`, after checks in this order: site feature on, feature offered, driver healthy (cached 5 minutes), course AI enabled, role and switch allowed, policy accepted (current version), user daily quota, site monthly credits (estimate), input valid. Each failed check MUST return a distinct error code.
- FR-008 Policy acceptance MUST be checked on the server in `RequestAiDraftAction`, not only in the browser.
  - Moodle: `ai_policy_register` is written by `set_policy_status` and read by the TinyMCE plugin and course assist JavaScript (`lib/editor/tiny/plugins/aiplacement/classes/plugininfo.php` `policyagreed`); `manager::process_action()` and the placement external functions (`aiplacement_courseassist\external\summarise_text::execute()`) never check it, so a direct web service call skips the policy.
- FR-009 Requests MUST be processed by a queued job `ProcessAiRequest` on the `ai` queue (never `exam`, `notifications` or `audit`), with `tries` = 5, backoff 10, 30, 60, 120 seconds, retry only on network errors, timeouts, 429 and 5xx; other 4xx MUST mark the request `failed` with the service's error code.
- FR-010 The job MUST submit, then poll `fetch()` every 3 seconds for up to 120 seconds for interactive features (`essay_feedback`, `content_summary`, `kurdish_text_tools`) and every 15 seconds for up to 30 minutes for `question_drafts`; a signed callback from the service (HMAC-SHA256 of the body with the university key, `X-Kani-Signature`, 5-minute timestamp tolerance) MAY end the wait early.
- FR-011 Every result MUST be validated against the feature's output DTO before it is stored as a draft. Invalid items MUST be discarded and counted (`discarded_count`, reasons per item); they MUST NOT be shown or applied.
- FR-012 Results MUST be stored as `ai_drafts` rows (one per item: one question, one feedback suggestion, one summary, one converted text) with status `pending_review`.
- FR-013 Nothing produced by AI MUST change a grade, a submission, a quiz, a page, a question's `ready` status or any student-visible content without a separate human action through the owning spec's Action (030 approve, 021 or 034 save grade, 011 save page). The AI module MUST NOT call those Actions itself.
- FR-014 Applying a draft MUST go through `ApplyAiDraftAction`, which calls the owning feature's applying Action with the reviewer as the actor, records `applied_type`, `applied_id`, `reviewed_by`, `reviewed_at`, and sets the draft to `approved` or `edited_and_approved` (when the reviewer changed the content before applying, detected by comparing a hash of the applied content with the draft).
- FR-015 `question_drafts` MUST create question versions directly as `draft` with source `ai_draft` and `ai_request_id` (030 FR-040, FR-043); approval is 030's approve Action, which updates the AI draft rows to `approved` in the same transaction.
- FR-016 `essay_feedback` suggestions MUST be shown next to the mark field and MUST NOT pre-fill it; "Use suggestion" copies values into the form on the client only. Saving the grade is the grader's action and MUST record `ai_suggested` = true and `ai_draft_id` in grade history metadata (034 FR-110; same rule for assignment text submissions in 021).
- FR-017 `essay_feedback` MUST be available only for submitted answers or submissions (never during an attempt or before the due date of an assignment with no submission) and only to users who may grade that student (002 `quiz.grade_manual` or `assignment.grade`, with group limits).
- FR-018 `content_summary` and `kurdish_text_tools` drafts MUST be inserted into the editor as normal content only when the teacher presses Insert or Replace; saving the page sets `ai_assisted` = true on the content revision.
- FR-019 A teacher MAY cancel a queued or running request; credits reserved MUST be released and the service `cancel()` called.

### 5.3 Data protection

- FR-020 Inputs sent to the service MUST NOT include student names, usernames, student numbers, emails, phone numbers or user ids. A per-request random reference (UUID) MUST be used instead. Essay text MUST be passed through a redaction step that replaces the student's own name and student number if they appear in the text with `[STUDENT]`.
- FR-021 Kani MUST NOT store the raw input sent to the service. It MUST store the SHA-256 of the canonical input, its size in characters and pages, the feature, the locale and source object references (for example the PDF file id, the attempt step id).
  - Moodle: stores the full prompt and the full generated content forever in `ai_action_generate_text`, `ai_action_summarise_text` and `ai_action_explain_text` (`aiactions\generate_text::store()`); there is no retention task (only privacy API deletion per user). With course assist the prompt is the page text or any text the browser sends.
- FR-022 Draft payloads MUST be deleted 30 days after review (approved, edited and approved, rejected) and 7 days after creation when never reviewed for interactive features (status `expired`); the `ai_requests` row (counts, tokens, credits, statuses) MUST be kept for `ai.log_retention_months` (default 24).
- FR-023 The service contract (open question 3) MUST state no storage beyond processing and no training; Kani MUST send `X-Kani-Data-Policy: no-store, no-train` on every call and record the service's echo in `health()`; a missing echo MUST make the driver unhealthy.
- FR-024 Account anonymisation (001) MUST null `requested_by` and `reviewed_by` on AI rows of that user and delete their pending drafts.

### 5.4 Switches, roles and policy

- FR-025 The site switch is 061 `features.ai_helper` (default false). It MUST NOT be turned on while the driver is `null` or unhealthy, or before a site_admin has accepted the data processing terms version (`ai_terms_acceptances`).
- FR-026 Site setting `ai.features_offered` (list of `AiFeature`, default all the driver supports) limits features site-wide.
- FR-027 Course switch `course_ai_settings.enabled` MUST default to `ai.course_default_enabled` (default true when the site switch is on). An org_manager MAY set an org-unit rule `ai_org_rules` (enabled true or false, `locked` boolean) that applies to courses in the subtree; the nearest rule wins; a locked rule MUST override the course switch.
  - Moodle: `course.enableaitools` (default yes, `public/course/edit_form.php`) and per-activity `enableaitools` plus `enabledaiactions` JSON (`public/course/moodleform_mod.php`); no category-level rule. Bug: `manager::is_ai_tools_enabled_in_course()` treats a category context's `instanceid` (a category id) as a course id, so the category check reads an unrelated course's flag.
- FR-028 Course switch `assistants_can_use_ai` (default false) MUST be added to 002's `course_role_settings`; assistants additionally need the grading switch for `essay_feedback` and never get `question_drafts`, `content_summary` or `kurdish_text_tools` unless `assistants_can_edit_content` is also on.
- FR-029 Students, viewers and guests MUST NOT be able to create AI requests in any feature covered by this spec.
  - Moodle: `aiplacement/courseassist:summarise_text`, `:explain_text` and `aiplacement/editor:generate_text` are allowed for the `student` archetype; `summarise_text::execute()` takes `prompttext` as `PARAM_RAW` from the browser, so a student can send any text (it works as a general chatbot on the university's key, bounded only by rate limits).
- FR-030 The AI use policy MUST be a locale map setting `ai.policy_text` with an integer `ai.policy_version`; accepting stores (user, version, time). Raising the version MUST require re-acceptance.
  - Moodle: `ai_policy_register` stores one acceptance per user with no version; a changed policy is never re-shown (`manager::user_policy_accepted()`, cache `ai_policy`).
- FR-031 When `ai.disclose_to_students` is true (default true), released feedback saved with `ai_suggested` = true MUST show the line "Feedback prepared with AI help and reviewed by {grader}" to the student.

### 5.5 Quotas and credits

- FR-032 Per-user limit `ai.user_daily_requests` (default 50, 0 = unlimited) MUST count requests created since 00:00 site time, using a Redis counter with a key per user per day (`ai:quota:{user}:{yyyymmdd}`, 48-hour TTL), incremented only when a request is accepted.
  - Moodle: fixed one-hour window starting at the first request (`rate_limiter::check_limit()`, `TIME_WINDOW = HOURSECS`); keys use the provider plugin name (`user_aiprovider_openai_{userid}`), so two instances of the same vendor share one counter; the user counter is incremented before the global check, so a request refused by the global limit still uses the user's allowance.
- FR-033 Site budget: before submit, the estimated credits MUST be reserved against the driver's credits left (cached, refreshed every 5 minutes and after each request); the actual credits reported by the service MUST replace the estimate when the request finishes. Requests that would exceed credits left MUST be refused.
- FR-034 Per-site concurrency MUST be limited to `ai.max_concurrent_jobs` (default 10) running jobs; extra requests stay `queued`.

### 5.6 Usage log and report

- FR-035 `ai_requests` MUST record: feature, course, requester, status history timestamps, model name reported by the service, input tokens, output tokens, credits, service task id, error code, item counts (created, discarded, approved, rejected).
  - Moodle: `ai_action_register` (actionname, success, userid, contextid, courseid, provider plugin name, model, prompttokens, completiontokens, errorcode, timecreated, timecompleted); `provider` is the plugin name, so two instances cannot be told apart.
- FR-036 The usage report MUST be a 062 `FixedReport` (`ai_usage`) with filters period, org unit, course, feature, status; separate-groups rules do not apply (no student data). org_manager and org_viewer see their subtree.
- FR-037 Approving, rejecting, applying and cancelling MUST be audited (060) with request and draft ids and the applied object; creation and completion MUST be audited at `standard` retention.

## 6. Business rules and calculations

### Request and draft states

```mermaid
stateDiagram-v2
    [*] --> queued: RequestAiDraftAction (checks passed, credits reserved)
    queued --> running: job submitted to service
    queued --> cancelled: teacher or admin cancels
    running --> completed: result valid (drafts created)
    running --> failed: 4xx, retries exhausted, no text in PDF
    running --> cancelled
    completed --> reviewed: every draft approved, edited, rejected or expired
    failed --> [*]
    cancelled --> [*]
    reviewed --> [*]
```

```mermaid
stateDiagram-v2
    [*] --> pending_review
    pending_review --> approved: applied unchanged
    pending_review --> edited_and_approved: applied after edits
    pending_review --> rejected: reviewer discards or moves on (essay)
    pending_review --> expired: 7 days (interactive) with no review
    approved --> [*]
    edited_and_approved --> [*]
    rejected --> [*]
    expired --> [*]
```

For `question_drafts`, a draft row is `approved` when its question version becomes `ready` (030), `rejected` when the version is deleted or hidden while still `draft`; otherwise it stays `pending_review` and its payload is dropped at 30 days because the question itself holds the content.

### Limits

| Item | Value |
| --- | --- |
| PDF for question drafts | at most 20 MB, 100 pages, text layer required |
| Questions per request | 1 to 50 |
| Question types | `single_choice`, `multiple_choice`, `true_false`, `short_answer`, `numeric`, `matching`, `essay` (030 types) |
| Essay feedback input | answer at most 10,000 words; rubric optional (later rubrics spec) |
| Summary input | page at most 30,000 characters; target 50, 100 or 200 words |
| Kurdish tools input | at most 20,000 characters |
| Interactive timeout | 120 seconds, then `failed` with "The AI helper took too long. Try again" |
| Draft retention | payload 30 days after review; 7 days unreviewed (interactive) |
| Log retention | `ai.log_retention_months` default 24 (12 to 60) |

### Daily quota reset

Reset at 00:00 in the site time zone (061 `general.timezone`, default `Asia/Baghdad`), not the user's zone, so everyone shares one reset time.

### Credits

`credits_reserved = estimate(task)`; on completion `credits_used = reported`; on failure or cancel before the service started work, `credits_used = 0`. The monthly budget belongs to the service account; Kani only mirrors it.

## 7. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn AI helper on, accept data terms, set features, quotas, policy | site_admin | site |
| Set org-unit AI rule | org_manager (own subtree, strictly below or at own unit), site_admin | org unit |
| Turn AI on or off for a course | teacher, site_admin; org_manager in scope | course |
| Request `question_drafts`, `content_summary`, `kurdish_text_tools` | teacher; assistant only with `assistants_can_use_ai` and `assistants_can_edit_content` | course |
| Request `essay_feedback` | teacher; assistant with `assistants_can_use_ai` and `assistants_can_grade` (own groups) | course |
| Approve question drafts | teacher, site_admin (030 FR-043) | course |
| Apply essay suggestion (save grade) | whoever may grade (021, 034) | course |
| View AI usage report | site_admin, registrar; org_manager, org_viewer (subtree); teacher (own course, own requests) | per row |
| Accept policy | any user who may request | own |

New abilities for 002: `ai.manage` (site_admin), `ai.use` (teacher; assistant by switches), `ai.course_toggle` (teacher, org_manager, site_admin), `ai.view_usage` (site_admin, registrar, org_manager, org_viewer).

## 8. Data model

```sql
create table ai_terms_acceptances (            -- university-level data processing terms
  id            bigint generated always as identity primary key,
  terms_version text not null,                 -- e.g. '2027-01'
  accepted_by   bigint references users(id) on delete set null,
  accepted_at   timestamptz not null default now(),
  unique (terms_version)
);

create table ai_policy_acceptances (           -- per-user AI use policy
  user_id        bigint not null references users(id) on delete cascade,
  policy_version integer not null check (policy_version >= 1),
  accepted_at    timestamptz not null default now(),
  primary key (user_id, policy_version)
);

create table course_ai_settings (
  course_id   bigint primary key references courses(id) on delete cascade,
  enabled     boolean not null,
  updated_by  bigint references users(id) on delete set null,
  updated_at  timestamptz not null default now()
);

create table ai_org_rules (
  org_unit_id bigint primary key references org_units(id) on delete cascade,
  enabled     boolean not null,
  locked      boolean not null default false,
  updated_by  bigint references users(id) on delete set null,
  updated_at  timestamptz not null default now()
);

create table ai_requests (
  id                 bigint generated always as identity primary key,
  public_ref         uuid not null unique default gen_random_uuid(),   -- sent to the service instead of user ids
  feature            text not null check (feature in ('question_drafts','essay_feedback','content_summary','kurdish_text_tools')),
  course_id          bigint references courses(id) on delete set null,
  requested_by       bigint references users(id) on delete set null,
  status             text not null check (status in ('queued','running','completed','failed','cancelled','reviewed')),
  subject_type       text check (subject_type in ('file','quiz_attempt_step','assignment_submission','content_revision','editor_selection')),
  subject_id         bigint,                    -- morph-mapped, no FK (subject may be deleted)
  locale             text not null check (locale in ('ckb','kmr-Arab','kmr','ar','en')),
  options            jsonb not null default '{}',   -- validated feature options DTO (count, types, length); small, read whole
  input_sha256       char(64) not null,
  input_chars        integer not null check (input_chars >= 0),
  input_pages        smallint,
  driver             text not null check (driver in ('badinansoft','openai_compatible','fake')),
  service_task_id    text,
  model              text,
  input_tokens       integer check (input_tokens >= 0),
  output_tokens      integer check (output_tokens >= 0),
  credits_reserved   integer not null default 0 check (credits_reserved >= 0),
  credits_used       integer check (credits_used >= 0),
  items_created      smallint not null default 0,
  items_discarded    smallint not null default 0,
  error_code         text,
  queued_at          timestamptz not null default now(),
  started_at         timestamptz,
  completed_at       timestamptz,
  reviewed_at        timestamptz
);
create index on ai_requests (course_id, queued_at desc);
create index on ai_requests (requested_by, queued_at desc);
create index on ai_requests (status) where status in ('queued','running');
create index on ai_requests (feature, queued_at);

create table ai_drafts (
  id              bigint generated always as identity primary key,
  ai_request_id   bigint not null references ai_requests(id) on delete cascade,
  position        smallint not null check (position >= 1),
  status          text not null default 'pending_review'
                    check (status in ('pending_review','approved','edited_and_approved','rejected','expired')),
  payload         jsonb,                      -- validated output DTO; NULL after retention purge. JSONB: shape differs per feature, always read whole
  payload_sha256  char(64) not null,
  applied_type    text check (applied_type in ('question_version','quiz_step_grade','assignment_grade','content_revision')),
  applied_id      bigint,
  reviewed_by     bigint references users(id) on delete set null,
  reviewed_at     timestamptz,
  purge_after     timestamptz,
  created_at      timestamptz not null default now(),
  unique (ai_request_id, position),
  check ((status in ('pending_review','expired')) = (reviewed_at is null))
);
create index on ai_drafts (purge_after) where payload is not null;
create index on ai_drafts (applied_type, applied_id) where applied_id is not null;
```

```mermaid
erDiagram
    users ||--o{ ai_requests : requests
    courses ||--o{ ai_requests : "in course"
    ai_requests ||--o{ ai_drafts : produces
    users ||--o{ ai_policy_acceptances : accepts
    courses ||--o| course_ai_settings : switch
    org_units ||--o| ai_org_rules : rule
    ai_drafts ||--o| question_versions : "applied as (030)"
```

Notes:
- Differences from Moodle: one requests table plus one drafts table instead of `ai_action_register` plus one table per action type; a review state Moodle does not have; no stored prompts; provider is a driver name, not a plugin name pointing at nothing.
- Reconciles research `database/06` 5.4: `ai_settings_course` renamed `course_ai_settings` to match 002's `course_role_settings`; status `pending`/`completed`/`approved` split into request and draft states.
- Quota counters live in Redis only.

Code shape: `RequestAiDraftAction`, `ProcessAiRequest` (job), `ApplyAiDraftAction`, `RejectAiDraftAction`, `CancelAiRequestAction`, `AcceptAiPolicyAction`, `AcceptAiTermsAction`, `PurgeAiDraftsAction` (daily); `AiRequestQuery` (`pending()`, `forCourse()`, `usageBetween()`), `AiDraftQuery`; DTOs `AiTaskData`, `AiResultData`, `QuestionDraftData`, `EssayFeedbackDraftData`, `SummaryDraftData`, `KurdishTextDraftData`; `AiEligibility` service returning the first failing check (used by both the UI to hide buttons and the Action to refuse).

## 9. Events, notifications and audit

| Event | Audit (retention) | Notification |
| --- | --- | --- |
| `ai.request_created` | standard | none |
| `ai.request_completed` | standard | `ai.drafts_ready` to requester for `question_drafts` only (in-app on, push on, email off, WhatsApp X) |
| `ai.request_failed` | standard | `ai.request_failed` to requester for `question_drafts` (in-app, push) |
| `ai.draft_applied` (approved or edited) | long (it touches content or grades) | none |
| `ai.draft_rejected` | standard | none |
| `ai.policy_accepted` | long | none |
| `ai.terms_accepted`, `ai.settings_changed`, `ai.org_rule_changed`, `ai.course_toggled` | long | none |
| `ai.credits_low` | standard | `ai.credits_low` to site admins (in-app, email F) once per month at 10% |
| `ai.driver_unhealthy` | standard | `system.ai_unavailable` to site admins (in-app, email) when health fails 3 checks in a row |

Interactive features show results in place and send no notification.

## 10. Interface notes

- AI marker: brick `#A4553A` (reserved for brand moments and AI by the brief) on the AI button, the draft panel border and the "AI draft" badge; nothing else uses brick, so the colour itself tells the user "this came from AI". Text label always present (colour is not the only signal).
- Question bank: "Draft with AI" button next to "Create" and "Import"; a drafts filter "AI drafts awaiting approval (18)". Classic: inside the bank toolbar. Modern: a card at the top of the bank and command palette "Draft questions with AI".
- Essay marking (034) and assignment grader (021): "Suggest with AI" next to the mark field; the suggestion panel never overlaps the student's answer; on phones it opens as a bottom sheet.
- Editor (011): an AI menu in the toolbar with "Draft summary" and "Kurdish tools"; previews are side by side on desktop and stacked on phones; RTL and LTR text keep their own direction inside the preview (`dir="auto"` per block).
- Locales: the policy text and all AI labels exist in `ckb`, `kmr-Arab`, `kmr`, `ar`, `en`; drafts are produced in the locale chosen in the request (default: course language, else the teacher's locale).
- States: queued (spinner and "You can leave this page"), running, completed with counts, failed with a plain reason and "Try again", quota reached, credits low, AI off for this course (button hidden, not disabled, for students; disabled with reason for teachers).
- Numbers: credits and counts in Western digits in every locale.

## 11. Performance and Octane notes

- No AI call ever happens inside a web request; the request endpoint returns within 100 ms after the eligibility checks (2 queries: course AI settings with org rule via one ltree query, policy acceptance; quota from Redis).
- `ai` queue workers: default 2, separate supervisor group; never shared with `exam`. During an exam window (033 flag) the `ai` queue keeps running because it uses external capacity, but `essay_feedback` is refused for a quiz whose attempts are still open.
- Driver HTTP client: timeouts 10 seconds connect, 30 seconds per call, retries handled by the job, not the client.
- Health and credits cached in Redis for 5 minutes; eligibility per (user, course) cached for 60 seconds and invalidated by switch and policy Actions.
- Octane: drivers are resolved per job or request from the container (no static state, no shared HTTP client holding a user context); the university key comes from config, which differs per tenant on BadinanSoft cloud through the tenancy plugin.
- Payload purge runs daily in chunks of 1,000 rows.

## 12. Edge cases

- Teacher loses the teacher role while a request runs: the job finishes and stores drafts; applying them later is refused (403) and the drafts expire.
- Question drafts target category deleted while running: drafts go to the bank's default category and the result says so.
- The service returns text in a different language than requested: a language check (script detection: Arabic vs Latin script, plus a simple language-identification model for `ar` vs `ckb`) flags it; drafts are still shown with a warning "This draft may not be in Sorani".
- The service returns HTML or script tags in text fields: all text goes through the same sanitiser as teacher HTML (011) before storage; only plain text and the allowed rich-text subset survive.
- Numeric question drafts with Eastern Arabic digits in answers: normalised to Western digits by 030 validation; drafts with non-numeric answers are discarded.
- Essay answer is empty or under 20 words: `essay_feedback` refused with "This answer is too short for a useful suggestion".
- Two graders request suggestions for the same answer: both get their own request; the second shows "Another suggestion was requested 2 minutes ago by Shivan" with a link to view it.
- Grade already saved, then a suggestion arrives: shown as "Suggestion arrived after you saved"; using it requires re-saving, which is a normal regrade with history.
- Driver changed from `badinansoft` to `fake` in production: health check fails ("fake driver in production") and the site switch turns off with an admin alert.
- Course copy (012): `course_ai_settings` copied; AI requests and drafts are not copied; approved questions are copied as normal questions (keeping source `ai_draft` and approver).
- University's month of credits ends mid-request: the service decides; a 402 from the service marks the request `failed` with "AI credits ran out" and releases the reservation.

## 13. Out of scope

- Student-facing AI (summarise or explain for students, tutor chat, AI hints in quizzes): not planned (section 2).
- Image generation (Moodle `generate_image`): not planned.
- AI-based plagiarism or AI-writing detection: not planned (unreliable; separate decision).
- Predictive analytics with AI: see 210.
- Rubrics and marking guides: later rubrics spec (essay suggestions use them when present).
- Automatic grading of any kind without review: never.
- Translation of whole courses between locales: later (would use the same draft flow).
- Moodle-style multi-provider configuration UI with per-action model settings and admin-editable system prompts (`actionconfig` in `ai_providers`): not planned; prompts are the service's responsibility.

## 14. Moodle import mapping

Nothing from Moodle's AI tables is imported:

| Moodle | Kani |
| --- | --- |
| `ai_providers` (API keys in JSON) | Not imported; listed in the migration report as "AI providers configured in Moodle" without keys |
| `ai_action_register`, `ai_action_*` (prompts and outputs) | Not imported (contains student text; no approval record) |
| `ai_policy_register` | Not imported; users accept Kani's policy on first use |
| `course.enableaitools = 0` | `course_ai_settings.enabled = false` for the matching course, so a teacher's earlier "off" choice survives migration |
| Questions created in Moodle with AI help | Imported as normal questions by 031; Moodle does not record AI provenance |

## 15. Open questions

1. Should the AGPL core ship an `openai_compatible` driver so self-hosters can use their own model (kani-mapping section 5 asks this)? Guess: yes, but only after the paid service launches, to protect the business model while answering the openness concern.
2. Should course AI default to on when the site switch is on? Guess: yes, because only teachers can use it and every output is reviewed.
3. The written data processing terms of the BadinanSoft AI service (no storage, no training, where it runs, which sub-processors). Shahab to provide; FR-023 depends on it.
4. Should students be told when feedback was AI-assisted (FR-031 default on)? Ask the pilot university's quality office.
5. Credit pricing per feature and whether quotas are per university only or also per college. Shahab.
6. Is a rubric required before essay suggestions are offered? Guess: no, but suggestions are better with one.

## Changes needed in v1 specs

- **002:** add abilities `ai.manage`, `ai.use`, `ai.course_toggle`, `ai.view_usage`; add course switch `assistants_can_use_ai` (default false) to `course_role_settings`.
- **011:** add `ai_assisted boolean not null default false` to the content revision table; FR-039 then points to this spec.
- **021:** grade history metadata accepts `ai_suggested` and `ai_draft_id` (same as 034 FR-110); show the student disclosure line (FR-031).
- **030:** add `question_versions.ai_request_id bigint null references ai_requests(id) on delete set null`; the approve Action updates matching `ai_drafts` rows.
- **034:** FR-110 metadata adds `ai_draft_id`.
- **050:** add notification types `ai.drafts_ready`, `ai.request_failed`, `ai.credits_low`, `system.ai_unavailable`.
- **060:** add category `ai` and the audit keys in section 9.
- **061:** add setting group `ai` (`features_offered`, `course_default_enabled`, `user_daily_requests`, `max_concurrent_jobs`, `policy_text`, `policy_version`, `disclose_to_students`, `log_retention_months`); `features.ai_helper` cannot turn on without a healthy driver and accepted terms.
- **062:** add report key `ai_usage` to `report_exports.report_key`.
