# Public API and mobile access

Spec ID: 208 | Status: Draft | Version scope: not planned | Depends on: 001 (accounts, sessions, `account_tokens`), 002 (roles, `Ability` enum), 003 (enrolment, `course_members`), 005 (SIS sync, CSV upload Actions), 010 (courses), 040 (gradebook), 041 (finalised grade snapshots), 050 (notifications), 052 (deadlines, iCal tokens), 060 (audit log), 061 (settings, maintenance, PWA)

## 1. Summary

Moodle exposes almost every feature to other systems through about 760 "external functions" grouped into services, called over REST or SOAP with a token, and it drives the official Moodle App through the same functions. Moodle 5.3 adds a second, newer REST API with scoped personal access tokens and an OAuth 2 server. Kani v1 needs none of this: the interface is Inertia (no public API behind it), the SIS is pulled by Kani (005) and grades are pushed by Kani (041), and phone users get an installable PWA with web push (050, 061). This spec captures a realistic minimal Kani REST API (`/api/v1`, Laravel Sanctum tokens with scopes, a handful of resources for SIS and partner integrations) and the PWA-side mobile features (QR sign-in on a phone) so the decision can be revisited.

## 2. Why not planned, and what would change that

- **No demand in v1.** The only integration partners are BadinanSoft's own SIS systems, and 005 and 041 already cover them with Kani as the client. kani-mapping.md section 4 puts "Moodle mobile app support" in "never" and the research verdict for a public API is "later".
- **Cost.** A public API is a long-term contract: versioning, docs, security review and support for every field. Even the minimal version below is about 3 to 4 weeks, plus ongoing work every time a v1 table changes.
- **Native app.** The brief decides "no Flutter app in phase 1". A native app is the main reason Moodle has its web service layer; without it the API only serves integrations.
- **What would change it:** (1) a university whose SIS cannot be pulled and must push enrolments into Kani; (2) a second integration partner (library system, Microsoft Teams, a ministry reporting tool such as Zanko) asking for data; (3) the decision to build a Flutter app (then add the OAuth 2 part listed in "Out of scope"). Any one of these makes US-1 to US-6 worth building first.
- **Alternatives today:** CSV and XLSX export from 062 and 041; the read-only database role for BI suggested in 060; the private iCal feed in 052 for calendars.

## 3. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns the API on, creates and revokes service clients and their tokens, sets the IP allow-list, sees all tokens and API usage, revokes any token |
| registrar | Creates personal tokens when allowed by `api.personal_token_roles`; uses API scopes up to registrar abilities (users, enrolments, finalised grades) |
| org_manager | May create personal tokens when the setting allows; scopes limited to their org subtree by 002 |
| teacher | May create a personal token only if `api.personal_token_roles` includes `teacher` (default no); reads own courses, members and deadlines |
| assistant, student, viewer | No tokens by default; students may use QR sign-in on the PWA (US-9) |
| guest | Reads `GET /api/v1/status` and the OpenAPI document only |
| Service client (technical account) | A non-human account owned by site_admin that acts for an external system with a fixed staff role and a token |

## 4. User stories

### US-1 (P1) Register an external system as a service client
As a site admin, I want to register the SIS as a service client with its own token, so that it can push enrolments without using a person's account.

Acceptance scenarios:
1. Given the API is enabled (`api.enabled` = true), When I open Administration > Integrations > API clients > "New client", enter name "UoZ SIS", role `registrar`, scopes `users:write`, `enrolments:write`, `courses:read`, allowed networks `10.20.0.0/16`, expiry "1 year", and press Create, Then a service account `svc-uoz-sis` (no password, cannot sign in to the web) is created with a site-level `registrar` staff role, and a token `kani_pat_...` is shown once with "Copy" and the warning "You will not see this token again".
2. Given I close the dialog, When I reopen the client, Then I see the token name, the last 4 characters, scopes, expiry date `2027-12-20 10:15`, "Never used", and no way to show the secret.
3. Given I choose expiry "No expiry", Then that option does not exist: the longest choice is 365 days.
4. Given I enter allowed networks `10.20.0.0/33`, When I save, Then I see "10.20.0.0/33 is not a valid network address" and nothing is saved.

### US-2 (P1) Call the API with a token
As the SIS, I want to call Kani with a bearer token, so that I can read and change data allowed by my scopes.

Acceptance scenarios:
1. Given a valid token with `courses:read`, When the SIS sends `GET /api/v1/courses?term=2026-2027-S1` with `Authorization: Bearer kani_pat_...` from `10.20.4.7`, Then Kani returns 200 with JSON `{"data":[...],"meta":{"next_cursor":"..."}}`, at most 100 items per page by default.
2. Given the same token, When it sends `PUT /api/v1/courses/412/members/9001`, Then Kani returns 403 with a problem document `{"type":"https://kani.dev/problems/insufficient-scope","title":"Insufficient scope","status":403,"detail":"The token is missing the required scope: enrolments:write"}`.
3. Given the request comes from `85.12.1.9` (outside `10.20.0.0/16`), Then Kani returns 401 `invalid_token` and records `api.auth_failed` with reason `ip_not_allowed`.
4. Given a made-up token `kani_pat_999999_...`, Then the response is 401 `invalid_token` after the same server time as a wrong secret for a real token id (no way to tell the two apart).
5. Given a request without `Authorization`, Then the response is 401 with header `WWW-Authenticate: Bearer realm="kani"`, never a redirect to the login page.

### US-3 (P1) Push enrolments idempotently
As the SIS, I want to add and end course memberships with retries, so that a network cut never creates duplicates.

Acceptance scenarios:
1. Given course 412 and student 9001 (`student_number` `2026-CS-0153`), When the SIS sends `PUT /api/v1/courses/412/members/by-student-number/2026-CS-0153` with `{"role":"student","status":"active"}` and `Idempotency-Key: enr-77812`, Then Kani creates the membership through the same Action as 003 and 005 (source `api`), returns 201, and fires `enrolment.added`.
2. Given the SIS repeats the identical request with the same key within 24 hours, Then Kani returns the stored 201 response and changes nothing.
3. Given the same key with a different body, Then Kani returns 422 `idempotency_key_reused`.
4. Given `{"status":"ended"}` for a student with grades, Then the membership status becomes `ended` and no grade, submission or attempt is deleted (003 rule).
5. Given a batch `POST /api/v1/enrolments:batch` with 501 items, Then Kani returns 413 "At most 500 items per batch".

### US-4 (P1) See and revoke tokens
As a site admin, I want to see every token, where it was last used from, and revoke it at once, so that a leaked token stops working.

Acceptance scenarios:
1. Given 3 tokens exist, When I open Administration > Integrations > Tokens, Then I see for each: owner, name, kind (`personal` or `service`), scopes, created, expires, last used time and IP, status (`active`, `expiring soon`, `expired`, `revoked`).
2. When I press "Revoke" on "UoZ SIS" and give the reason "Key posted in a chat group", Then the next request with that token returns 401 within 1 second, the row stays visible with status `revoked`, and `api.token_revoked` is written to the audit log with the reason.
3. Given a token expires in 2 days, Then its status shows "Expiring soon" (threshold 3 days).

### US-5 (P2) Personal access token for a staff member
As a registrar, I want my own token for a reporting script, so that I can pull finalised grades into a spreadsheet tool.

Acceptance scenarios:
1. Given `api.personal_token_roles` = [`site_admin`, `registrar`], When I open Profile > Security > Access tokens > "New token", choose name "Grades to Excel", scopes `grades:read`, expiry 30 days (default), Then the token is shown once, I receive the in-app and email notification `api.token_created` "A new access token 'Grades to Excel' was created on your account", and `api.token_created` is audited.
2. Given I am a teacher and `teacher` is not in the setting, Then the Access tokens section is not shown and `POST /profile/tokens` returns 403.
3. Given I am viewing as another user (001 login as), Then I cannot create tokens ("Not available while viewing as another user").
4. Given my password is reset by an admin (001 FR-046) or my account is suspended (001 FR-050), Then all my tokens are revoked with reason `password_reset` or `account_suspended`.

### US-6 (P2) Expiry reminders
As a token owner, I want to be told before my token expires, so that the integration does not stop without warning.

Acceptance scenarios:
1. Given a 365-day token created `2026-12-20`, Then reminders `api.token_expiring` are sent on `2027-11-20` (30 days before), `2027-12-13` (7 days) and `2027-12-19` (1 day).
2. Given a 7-day token created `2027-03-01 09:00`, Then only the 1-day reminder is sent (`2027-03-07 09:00`), because the 30-day and 7-day points fall in the first half of its life.
3. Given the scheduler was down from `2027-12-10` to `2027-12-14`, Then only the 7-day reminder is sent on `2027-12-14`, not the missed 30-day one as well.
4. Given the token expired `2027-12-20` and the owner has not been told, Then `api.token_expired` is sent once, but not if more than 7 days have passed.

### US-7 (P2) API documentation
As a partner developer, I want a machine-readable description of the API, so that I can generate a client.

Acceptance scenarios:
1. When I open `GET /api/v1/openapi.json`, Then I get an OpenAPI 3.1 document listing every endpoint, its scopes, parameters, response schemas and problem types, generated from the route and DTO definitions.
2. Given `api.enabled` = false, Then `/api/v1/*` returns 404 except `/api/v1/status`, which returns `{"api":"disabled"}`.

### US-8 (P2) Respect maintenance and exams
As a site admin, I want the API to stop writing during maintenance and never compete with an exam, so that integrations cannot hurt a running exam.

Acceptance scenarios:
1. Given maintenance mode is active (061), When any API request arrives, Then Kani returns 503 with `Retry-After` set to seconds until `expected_end_at` (or 600 when unknown).
2. Given a quiz with 3,000 students is in progress (033 exam window flag), When the SIS sends a batch of 400 enrolment changes, Then the batch is accepted with 202 and a job id, processed on the `imports` queue after the exam window ends, and `GET /api/v1/jobs/{id}` reports `queued_until_exam_ends`.

### US-9 (P2) Sign in on my phone by scanning a QR code
As a student signed in on a lab computer, I want to scan a QR code with my phone, so that the Kani PWA on my phone signs in without typing my password.

Acceptance scenarios:
1. Given I am signed in on the web, When I open Profile > "Sign in on your phone", Then a QR code with a URL `https://kani.uoz.edu.krd/qr/<code>` is shown with a 120-second countdown.
2. When I scan it within 120 seconds, Then my phone opens the PWA signed in as me, the code is used up, the desktop page shows "Signed in on Android phone, Chrome", and `account.new_login` is sent (001) because it is a new device.
3. Given the code is scanned twice, Then the second scan shows "This code was already used. Create a new one".
4. Given I am a site admin, Then the option is not offered (admins type their password; matches Moodle).
5. Given `pwa.qr_login_same_network` = true and my phone is on mobile data with a different public IP, Then the sign-in is refused with "Use the same Wi-Fi as the computer, or sign in with your password".

### US-10 (P3) Read my own deadlines from another app
As a teacher with a personal token, I want `GET /api/v1/me/deadlines`, so that a desktop widget can show what is due.

Acceptance scenarios:
1. Given a token with `deadlines:read`, When I call it, Then I get the same items as the 052 deadlines page for me (effective dates after extensions and overrides), in UTC ISO 8601 with offset.

## 5. Functional requirements

### 5.1 Switch, routing and versioning

- FR-001 The API MUST be off by default (`api.enabled` = false in setting group `api`). When off, every `/api/v1/*` route except `GET /api/v1/status` MUST return 404.
  - Moodle: `enablewebservices` default 0 (`public/admin/settings/subsystems.php`); each protocol has its own enable switch and `webservice/<protocol>:use` capability (`webservice_server::authenticate_user()` in `public/webservice/lib.php`).
- FR-002 All endpoints MUST live under `/api/v1`, use JSON only (`application/json`; `application/problem+json` for errors), and never set or read session cookies.
  - Moodle: legacy REST defaults to XML unless `moodlewsrestformat=json` (`public/webservice/rest/locallib.php`, `webservice_rest_server::parse_request()`); the new router accepts cookies and tokens on the same routes and then requires `X-Moodle-Sesskey` for cookie writes (`moodle_api_authentication_middleware::process()`). Kani differs: one auth method per route group avoids CSRF questions.
- FR-003 Errors MUST use real HTTP status codes and RFC 9457 problem documents with a stable `type` URI, `title`, `status`, `detail`, optional `errors` (field to messages) and `request_id`.
  - Moodle: legacy REST returns HTTP 200 with an `exception`/`errorcode`/`message` body (`webservice_rest_server::generate_error()`), so clients must parse every body to detect failure. Kani differs.
- FR-004 A breaking change MUST create `/api/v2`; `v1` MUST stay for at least 12 months after `v2` is released, with `Deprecation` and `Sunset` headers on every `v1` response during that time. Adding fields or endpoints is not breaking.
- FR-005 `GET /api/v1/openapi.json` MUST return an OpenAPI 3.1 document generated from route attributes and spatie/laravel-data DTOs, cached until deploy. A test MUST fail when a route has no documented scope.
  - Moodle: `public/webservice/wsdoc.php` lists functions for a token's services; 5.3 adds `core\router\apidocs` and a Swagger page (`public/admin/classes/route/controller/swagger_controller.php`).

### 5.2 Tokens

- FR-006 Tokens MUST be Laravel Sanctum personal access tokens with a custom model; the plaintext format MUST be `kani_pat_` + `{id}|{40 random characters}` (Sanctum format plus the Sanctum `token_prefix` setting), so secret scanners can recognise a leaked Kani token.
  - Moodle 5.3: `token_manager::TOKEN_PREFIX = 'pat_'`, token = prefix + base64("id/secret"), 32 random bytes (`public/lib/classes/api/token_manager.php issue_token()`).
- FR-007 Only a SHA-256 hash of the secret MUST be stored. The plaintext MUST be shown exactly once, in the creation response, and MUST NOT appear in logs, audit properties, exceptions or notification bodies.
  - Moodle: legacy `external_tokens.token` is `md5(uniqid(rand(), true))` stored in plain text and looked up by value (`core_external\util::generate_token_for_current_user()`, `webservice::authenticate_user()`); 5.3 `rest_api_tokens.token` is `password_hash(sha256(secret + checksum))` (`api_token_repository::create_token()`). Kani follows the 5.3 design, with SHA-256 because the secret has 238 bits of entropy (bcrypt adds no value for random secrets and would cost about 50 ms per request).
- FR-008 Lookup MUST be by token id, then a constant-time hash comparison. When the id does not exist, the code MUST still perform one hash comparison against a fixed dummy hash and return the same 401 `invalid_token`.
  - Moodle: `api_token_repository::validate_token()` runs `password_verify()` against `DUMMY_HASH` for a missing id so timing and exception type do not reveal valid ids.
- FR-009 Each token MUST store an integrity tag `HMAC-SHA256(APP_KEY, id | user_id | sorted scopes | expires_at)`; a mismatch MUST be treated as `invalid_token` and raise a health warning ("Token row changed outside Kani").
  - Moodle: appends `userid|scopes|expiry` to the secret before hashing so a database edit of scopes or expiry breaks the token (`calculate_token_checksum()`).
- FR-010 Every token MUST have an expiry. Presets MUST be 7, 30, 60, 90 and 365 days; default 30 for personal tokens and 365 for service tokens; maximum 365 days. Expiry in the past or beyond 365 days MUST be refused.
  - Moodle: `EXPIRY_PRESETS` 7/30/60/90/365, `DEFAULT_EXPIRY_PRESET = 30`, `MAX_LIFETIME = YEARSECS`, `validate_expiry()`. Legacy tokens default to `tokenduration` 12 weeks (`public/admin/settings/security.php`).
- FR-011 A token MUST have a name (1 to 100 characters, unique per owner among active tokens), an optional description (max 500), at least one scope, and a kind (`personal` or `service`).
  - Moodle: `create_token` form, name max 255, at least one scope (`validate_scopes()` throws `apitokennoscopes`).
- FR-012 Revoking MUST set `revoked_at`, `revoked_by`, `revoke_reason`; revoked and expired tokens MUST be kept for 13 months (for the audit trail) and then deleted by the daily cleanup.
  - Moodle: `rest_api_tokens.revoked` flag keeps the row; legacy tokens are deleted on expiry when used (`authenticate_by_token()` deletes expired rows). Kani differs from legacy: deleting on use loses the evidence of who held the token.
- FR-013 `last_used_at` and `last_used_ip` MUST be updated at most once per 60 seconds per token, through Redis throttle and a queued write, never as a synchronous UPDATE on every request.
  - Moodle: `webservice::TOKEN_LASTACCESS_UPDATE_SECS = 60`; 5.3 `log_token_access()` updates on every request.
- FR-014 Tokens MUST be revoked automatically when the owner's account is suspended, archived or anonymised, or has its password reset (001 FR-037, FR-044, FR-046, FR-050), with `revoke_reason` naming the cause.

### 5.3 Who may hold tokens

- FR-015 Personal tokens MUST be creatable only by users whose staff role is in `api.personal_token_roles` (default [`site_admin`, `registrar`]; allowed values `site_admin`, `registrar`, `org_manager`, `teacher`). Students, assistants and viewers MUST NOT hold tokens.
  - Moodle: `moodle/api:createtoken` is allowed for the authenticated `user` archetype (`public/lib/db/access.php`), so every student can mint tokens; legacy `moodle/webservice:createtoken` excludes site admins from self-creation (`generate_token_for_current_user()` checks `!is_siteadmin($USER)`). Kani differs: a smaller attack surface in a first API.
- FR-016 Service clients MUST be created only by site_admin. Creating a client MUST create a service account (`users.is_service_account` = true, `password` NULL, cannot sign in to the web, excluded from enrolment pickers, reports and counts of active students) with exactly one staff role chosen from `registrar`, `org_manager` (with org unit) or `org_viewer` (with org unit).
  - Moodle: services may require a capability and be limited to "authorised users" with their own IP restriction and expiry (`external_services_users`, `webservice::add_ws_authorised_user()`); the integration still logs in as an ordinary user. Note a Moodle bug: `webservice_server::load_function_info()` selects authorised users with `su.validuntil IS NULL OR su.validuntil < :now`, the inverse of the check in `webservice::authenticate_user()` (`validuntil < time()` means expired), so on the function-call path an authorised user whose access has expired is allowed and one with a future end date is refused. Kani keeps one expiry check in one place (the token).
- FR-017 Tokens MUST NOT be created while impersonating (001 login as) or in Student view (002).
- FR-018 A user MUST hold at most 10 active personal tokens; a service client at most 2 active tokens (to allow rotation).

### 5.4 Scopes and authorisation

- FR-019 Scopes MUST be a PHP enum `ApiScope`: `profile:read`, `users:read`, `users:write`, `org_units:read`, `courses:read`, `enrolments:read`, `enrolments:write`, `grades:read`, `deadlines:read`. A `:write` scope MUST satisfy the matching `:read` scope.
  - Moodle 5.3: scopes are classes with `identifier_attribute`; a parent scope satisfies its children (`abstract_scope::is_satisfied_by()` walks up the class hierarchy, so `core_course:course` covers `core_course:course:content:read`).
- FR-020 Every API route MUST declare its required scope(s); a request MUST pass both the scope check and the 002 ability check for the token owner (scope narrows, never widens). Required mapping:

| Scope | Ability needed (002) |
| --- | --- |
| `users:read` | `users.view` |
| `users:write` | `users.manage` |
| `courses:read` | `course.view` |
| `enrolments:read` | `members.view_identity` |
| `enrolments:write` | `members.manage` |
| `grades:read` | `gradebook.view_all` (finalised snapshots need `gradebook.finalise` or registrar) |
| `deadlines:read`, `profile:read` | none beyond being active |

  - Moodle: legacy checks that the function is in a service the token may use, then each function calls `validate_context()` and `require_capability()` itself (`webservice_server::load_function_info()`, `external_api::validate_context()`).
- FR-021 A missing scope MUST return 403 `insufficient_scope` naming the missing scope(s); a missing ability MUST return 403 `forbidden`; an object outside the owner's scope (for example a course in another college for an org_manager) MUST return 404.
  - Moodle: `get_missing_scope_hint()` names the missing scopes in the error.
- FR-022 Participation abilities (`assignment.submit`, `quiz.attempt`, discussion posting) MUST NOT be reachable through the API in any version covered by this spec.
- FR-023 A token MUST be rejected (401) when the owner is not `active` (001), with reason recorded.
  - Moodle: `validate_user::validate_before_external_login()` rejects deleted, unconfirmed, suspended, `nologin` and expired-password users; each case fires `webservice_login_failed` with a reason.

### 5.5 Network rules and rate limits

- FR-024 A service client MAY have an allowed list of up to 20 CIDR ranges (IPv4 and IPv6); requests from other addresses MUST be refused with 401 and audit reason `ip_not_allowed`. Personal tokens MAY have the same list.
  - Moodle: `external_tokens.iprestriction` and `external_services_users.iprestriction`, checked with `address_in_subnet()`.
- FR-025 Requests MUST be rate-limited per token: default 600 per minute for service tokens and 120 per minute for personal tokens (settings `api.rate_service_per_minute`, `api.rate_personal_per_minute`), answering 429 with `Retry-After` and `RateLimit-*` headers.
- FR-026 Failed authentications MUST be rate-limited per IP: after 30 failures in 10 minutes the IP gets 429 for 10 minutes. Moodle has no rate limit on web service or token endpoints (`login/token.php` sends `Access-Control-Allow-Origin: *` and accepts unlimited password guesses subject only to account lockout).
- FR-027 During maintenance (061) every API route MUST return 503 with `Retry-After`. Moodle: `authenticate_user()` throws `sitemaintenance` unless the user has `moodle/site:maintenanceaccess`.

### 5.6 Resources (v1 of the API)

- FR-028 The API MUST offer exactly these endpoints at first; each read returns the same DTO shape used by Inertia pages where one exists:

| Method and path | Scope | Notes |
| --- | --- | --- |
| `GET /api/v1/status` | none | `{"api":"enabled","version":"1.4.2"}`; no auth |
| `GET /api/v1/me` | `profile:read` | id, username, display name, locale, roles |
| `GET /api/v1/org-units` | `org_units:read` | flat list with `parent_id`, `path`, names in all locales |
| `GET /api/v1/users?updated_since=&student_number=&cursor=` | `users:read` | identity fields per 062 FR-009 rules (no phone unless registrar or site_admin) |
| `GET /api/v1/users/{id}` | `users:read` | |
| `PUT /api/v1/users/by-student-number/{number}` | `users:write` | upsert through 005's import Action; `managed_by` = `api` |
| `PATCH /api/v1/users/{id}` | `users:write` | refuses fields locked by `managed_by = sis` |
| `GET /api/v1/courses?term=&org_unit=&updated_since=` | `courses:read` | |
| `GET /api/v1/courses/{id}` | `courses:read` | |
| `GET /api/v1/courses/{id}/members` | `enrolments:read` | role, status, starts_at, ends_at, groups |
| `PUT /api/v1/courses/{id}/members/{user_id}` and `/by-student-number/{number}` | `enrolments:write` | through 003 Actions; source `api` |
| `POST /api/v1/enrolments:batch` | `enrolments:write` | 1 to 500 items; async 202 with job id when more than 50 items or during an exam window |
| `GET /api/v1/jobs/{id}` | owner of the job | `queued`, `queued_until_exam_ends`, `running`, `done` with per-item results, `failed` |
| `GET /api/v1/courses/{id}/grade-submissions` and `/grade-submissions/{id}` | `grades:read` | finalised 041 snapshots only, never live gradebook values |
| `GET /api/v1/me/deadlines?from=&to=` | `deadlines:read` | 052 resolver output |

- FR-029 List endpoints MUST use cursor pagination on a stable key, `limit` 1 to 1,000 (default 100), and support `updated_since` (ISO 8601) where the table has `updated_at`.
- FR-030 Every POST, PUT and PATCH MUST accept an `Idempotency-Key` header (1 to 100 characters). The first response MUST be stored for 24 hours keyed by (token id, key); a repeat with the same body hash returns the stored response; a different body returns 422 `idempotency_key_reused`.
- FR-031 Write endpoints MUST call the same Action classes as the web interface and CSV upload (003, 005) so rules, events, notifications and audit are identical; controllers MUST NOT write models directly.
- FR-032 Removing enrolments in bulk MUST follow 005's mass-removal guard: a batch that would end more than 5% and more than 50 active memberships of one course MUST be held as `needs_approval` and notify the registrar.
- FR-033 Times MUST be returned as ISO 8601 with offset in UTC (`2027-03-04T20:59:00Z`); numbers and codes in Western digits; localised names returned as locale maps (`{"ckb":"...","en":"..."}`), never translated server-side by `Accept-Language`.
- FR-034 Grades MUST be returned as decimal strings with 2 decimal places (`"87.50"`), not floats, matching 040 rounding.

### 5.7 Mobile access through the PWA

- FR-035 Kani MUST NOT implement Moodle's web service protocol or the `moodle_mobile_app` service; the official Moodle App cannot connect to Kani. The supported phone client is the Kani PWA (061 FR-049, 050 push).
  - Moodle: `public/admin/tool/mobile/` (login type, QR login, auto-logout, disabled features, custom menu items, minimum app version, smart app banner manifest `mobile.webmanifest.php` with `prefer_related_applications`).
- FR-036 QR sign-in MUST use a single-use code stored in 001's `account_tokens` with purpose `qr_login` (hash only), valid for `pwa.qr_login_ttl_seconds` (default 120, range 30 to 600), deleted on use.
  - Moodle: `api::get_qrlogin_key()` creates a user key valid `qrkeyttl` (default `LOGIN_QR_KEY_TTL = 600` seconds), optionally bound to the IP (`qrsameipcheck`, default on); `get_tokens_for_qr_login()` validates and deletes the key and refuses site admins (`check_autologin_prerequisites()`); requires HTTPS. In Moodle, QR login is a paid "premium" app feature (`qrcodetypelogin` marked premium in `public/admin/tool/mobile/settings.php`). Kani differs: shorter default TTL; free.
- FR-037 QR sign-in MUST be refused for site_admin accounts, for accounts with `must_change_password`, over plain HTTP, and when `pwa.qr_login_enabled` is false (default true).
- FR-038 When `pwa.qr_login_same_network` is true (default false, because campus Wi-Fi and phone data often have different public IPs), the scanning device's IP MUST match the IP that created the code.
- FR-039 A QR sign-in MUST create a normal web session (001 `user_sessions`) on the phone, not an API token, fire `UserLoggedIn` with method `qr`, and run 001's new-device check.
- FR-040 The desktop page MUST poll (every 2 seconds, stop after expiry) and show "Signed in on {device summary}" when the code is used.

### 5.8 Observability

- FR-041 Every authenticated API request MUST add to `api_usage_daily` (token, day, requests, errors 4xx, errors 5xx) through a Redis counter flushed every minute.
- FR-042 Every API write MUST appear in the audit log (060) with `origin = 'api'` and `properties.token_id`; reads MUST NOT create per-request audit rows.
- FR-043 Token creation, revocation, expiry notice, scope-insufficient and authentication failures MUST be audited (event keys in section 9).

## 6. Business rules and calculations

### Token state

```mermaid
stateDiagram-v2
    [*] --> active: created (plaintext shown once)
    active --> expiring_soon: now >= expires_at - 3 days
    expiring_soon --> expired: now >= expires_at
    active --> revoked: owner, site_admin, or auto (suspend, reset)
    expiring_soon --> revoked
    expired --> [*]: deleted 13 months after expiry
    revoked --> [*]: deleted 13 months after revocation
```

`expiring_soon` is a display state computed from `expires_at`, not stored.

### Reminder schedule (from Moodle `token_manager::is_reminder_due()`)

- Reminder points R = expires_at minus 30, 7 and 1 days.
- half_life = created_at + (expires_at - created_at) / 2.
- A point counts only if half_life <= point <= now.
- due = the latest counting point. Send when due exists and (`expiry_warned_at` IS NULL or `expiry_warned_at` < due). Then set `expiry_warned_at` = now.
- Expired notice: when expires_at <= now and expires_at > now - 7 days and `expired_notified_at` IS NULL.
- Job `api:token-reminders` runs hourly.

### Request evaluation order

1. API enabled, else 404.
2. Maintenance active, else continue; if active 503.
3. Per-IP failure limiter (429).
4. Parse bearer token; prefix check; id lookup; constant-time hash; integrity tag; revoked; expired; allowed CIDR. Any failure: 401 `invalid_token` (same body for all reasons; reason only in the audit log).
5. Owner account active (401).
6. Per-token rate limit (429).
7. Route scope (403 `insufficient_scope`).
8. 002 ability for the owner, including org scope (403 or 404 per FR-021).
9. Idempotency lookup for writes.
10. Action.

### Idempotency

- Key: (`token_id`, `Idempotency-Key`). Body hash: SHA-256 of the canonical JSON body.
- Stored in Redis for 24 hours: status, headers subset, body. Concurrent requests with the same key: the second waits up to 5 seconds on a lock, then returns 409 `request_in_progress`.

### Defaults and limits

| Setting (group `api`) | Default | Range |
| --- | --- | --- |
| `enabled` | false | |
| `personal_token_roles` | [`site_admin`, `registrar`] | subset of 4 roles |
| `rate_service_per_minute` | 600 | 60 to 6,000 |
| `rate_personal_per_minute` | 120 | 10 to 1,200 |
| `max_batch_items` | 500 | 1 to 1,000 |
| `default_page_size` | 100 | 10 to 1,000 |
| PWA group: `qr_login_enabled` | true | |
| PWA group: `qr_login_ttl_seconds` | 120 | 30 to 600 |
| PWA group: `qr_login_same_network` | false | |

## 7. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn API on or off, change `api` settings | site_admin | site |
| Create, rotate, revoke service clients and their tokens | site_admin | site |
| See all tokens and usage | site_admin | site |
| Create own personal token | roles in `api.personal_token_roles` | own |
| See and revoke own tokens | any token owner | own |
| Call an endpoint | token holder with scope and 002 ability | as 002 scope (site, org subtree, course) |
| Create a QR sign-in code | any active user except site_admin | own |
| Read `/api/v1/status`, `/api/v1/openapi.json` | anyone (openapi only when enabled) | site |

New abilities for 002: `api.manage` (site_admin), `api.personal_tokens` (granted by setting, evaluated per role).

## 8. Data model

```sql
-- Sanctum table, extended. Custom model App\Models\PersonalAccessToken.
create table personal_access_tokens (
  id                  bigint generated always as identity primary key,
  tokenable_type      text not null check (tokenable_type = 'user'),   -- morph map; users only
  tokenable_id        bigint not null references users(id) on delete cascade,
  name                text not null check (length(name) between 1 and 100),
  description         text check (length(description) <= 500),
  kind                text not null check (kind in ('personal','service')),
  api_client_id       bigint references api_clients(id) on delete cascade,
  token               char(64) not null unique,          -- sha256 hex of the secret (Sanctum column name)
  token_last4         char(4) not null,
  abilities           text[] not null check (cardinality(abilities) >= 1),   -- ApiScope values; Sanctum reads via cast
  integrity_tag       char(64) not null,                 -- FR-009
  allowed_cidrs       cidr[] not null default '{}' check (cardinality(allowed_cidrs) <= 20),
  expires_at          timestamptz not null,
  last_used_at        timestamptz,
  last_used_ip        inet,
  expiry_warned_at    timestamptz,
  expired_notified_at timestamptz,
  revoked_at          timestamptz,
  revoked_by          bigint references users(id) on delete set null,
  revoke_reason       text check (length(revoke_reason) <= 500),
  created_by          bigint references users(id) on delete set null,
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now(),
  check ((kind = 'service') = (api_client_id is not null)),
  check (expires_at <= created_at + interval '366 days'),
  check (revoked_at is not null or (revoked_by is null and revoke_reason is null))
);
create unique index pat_active_name on personal_access_tokens (tokenable_id, lower(name)) where revoked_at is null;
create index on personal_access_tokens (tokenable_id, created_at desc);
create index on personal_access_tokens (expires_at) where revoked_at is null;

create table api_clients (
  id               bigint generated always as identity primary key,
  name             text not null unique check (length(name) between 1 and 100),
  description      text check (length(description) <= 500),
  service_user_id  bigint not null unique references users(id) on delete restrict,
  status           text not null default 'active' check (status in ('active','disabled')),
  allowed_cidrs    cidr[] not null default '{}' check (cardinality(allowed_cidrs) <= 20),
  created_by       bigint references users(id) on delete set null,
  created_at       timestamptz not null default now(),
  updated_at       timestamptz not null default now()
);

create table api_usage_daily (
  day          date not null,
  token_id     bigint not null references personal_access_tokens(id) on delete cascade,
  requests     integer not null default 0 check (requests >= 0),
  errors_4xx   integer not null default 0,
  errors_5xx   integer not null default 0,
  primary key (day, token_id)
);

create table api_batch_jobs (
  id            uuid primary key,
  token_id      bigint references personal_access_tokens(id) on delete set null,
  kind          text not null check (kind in ('enrolments')),
  status        text not null check (status in ('queued','queued_until_exam_ends','running','done','failed','needs_approval')),
  item_count    integer not null check (item_count between 1 and 1000),
  results       jsonb,           -- per-item outcome list; JSONB because it is written once and read whole
  created_at    timestamptz not null default now(),
  finished_at   timestamptz
);
create index on api_batch_jobs (token_id, created_at desc);
```

Notes:
- Columns `token`, `abilities`, `tokenable_*`, `last_used_at`, `expires_at` keep Sanctum's names so `HasApiTokens` and `Sanctum::actingAs()` in Pest work; `abilities` is `text[]` with a custom cast.
- Idempotency records live in Redis only (24 hours), not in PostgreSQL.
- QR codes reuse `account_tokens` (001) with purpose `qr_login`.
- One token system only (Moodle 5.3 has three overlapping ones: `external_tokens`, `rest_api_tokens`, `oauth2_server_client_access_tokens`).

```mermaid
erDiagram
    users ||--o{ personal_access_tokens : owns
    users ||--o| api_clients : "service account"
    api_clients ||--o{ personal_access_tokens : "service tokens"
    personal_access_tokens ||--o{ api_usage_daily : counted
    personal_access_tokens ||--o{ api_batch_jobs : submits
    users ||--o{ account_tokens : "qr_login codes"
```

Code shape: `IssueApiTokenAction`, `RevokeApiTokenAction`, `CreateApiClientAction`, `RotateServiceTokenAction`, `SendTokenExpiryRemindersAction`, `CreateQrLoginCodeAction`, `ConsumeQrLoginCodeAction`; `PersonalAccessTokenQuery` (`active()`, `expiringBetween()`, `forOwner()`); DTOs `IssueTokenData`, `ApiProblemData`, one DTO per resource; middleware `EnsureApiEnabled`, `AuthenticateApiToken`, `RequireScope`, `ApiRateLimit`, `Idempotency`.

## 9. Events, notifications and audit

| Event (audit key) | Retention class | Notification |
| --- | --- | --- |
| `api.token_created` | long | `api.token_created` to owner: in-app forced, email forced (Moodle sends the email directly via `\core\credential_notice`) |
| `api.token_revoked` (reason) | long | `api.token_revoked` to owner when revoked by someone else: in-app, email |
| `api.token_expiring` | standard | to owner: in-app on, email on |
| `api.token_expired` | standard | to owner: in-app on, email on |
| `api.auth_failed` (reason: `invalid_token`, `expired`, `revoked`, `ip_not_allowed`, `integrity`, `owner_inactive`, `rate_limited`) | long | none; health warning when more than 100 failures per hour |
| `api.scope_denied` | standard | none |
| `api.client_created`, `api.client_disabled` | long | none |
| `auth.login` with method `qr` | long (001) | `account.new_login` per 001 |

New notification types for 050's catalogue: `api.token_created` (Account, critical, email F, push On, WhatsApp X), `api.token_revoked` (Account, critical, email F), `api.token_expiring` and `api.token_expired` (Administration, normal, email On, push Off, WhatsApp X).

Moodle: providers `personalaccesstokencreated` (popup forced, email disallowed because sent separately), `personalaccesstokenexpiry` (popup and email permitted on) in `public/lib/db/messages.php`; task `send_personal_access_token_expiry_notices` runs as the owner so notices use their language.

## 10. Interface notes

- Administration > Integrations: tabs "API clients", "Tokens", "Usage" (requests per day chart, top 10 tokens, error rate). Classic shows them in the admin sidebar; Modern as a card grid plus command palette entries "New API client", "Revoke token".
- Token creation dialog: name, description, scope checklist grouped by resource with plain-language labels in all 5 locales (for example "Read courses" / "خوێندنەوەی کۆرسەکان"), expiry presets as a segmented control, allowed networks textarea (one CIDR per line, `dir="ltr"` input even in RTL locales).
- Plaintext token view: monospace (IBM Plex Mono), `dir="ltr"`, Copy button, warning banner (not brick; brick is reserved for brand and AI).
- Profile > Security > Access tokens for permitted roles; Profile > "Sign in on your phone" for everyone else eligible.
- QR page: the QR code sits in a fixed-size square; countdown in Western digits; works in Paper and Night themes (QR always dark on light for scanners).
- Phone-first: the token list collapses to cards; revoke needs a confirm sheet.
- API error `title` values are English; `detail` is English; a `title_key` lang key is included so clients can localise.

## 11. Performance and Octane notes

- Auth middleware: 1 indexed query by primary key (token row plus owner status via join), cached in Redis for 60 seconds keyed by token id and invalidated by `RevokeApiTokenAction` and 001 status Actions. Warm path: 0 queries for auth.
- No N+1: list endpoints use one Query Builder query plus eager loads (`members` endpoint: 3 queries per page regardless of size).
- `last_used_*` and usage counters go through Redis and a queued flush (FR-013, FR-041).
- Batches over 50 items run on the `imports` queue; never on `exam`, `notifications` or `audit` workers. During an exam window (033 flag), batch jobs wait (`queued_until_exam_ends`).
- Octane: the authenticated token and scopes live in the request object (`$request->attributes`), never in static properties or singletons; Sanctum's guard is resolved per request.
- Response target: p95 under 150 ms for reads of 100 items on staging; included in the k6 suite as a low-rate background load during the exam test so API traffic cannot hurt the quiz.

## 12. Edge cases

- Token owner loses the registrar role but stays active: token remains but every call fails the 002 ability check (403); the Tokens page flags "Owner no longer has the abilities for these scopes".
- Service account somehow given a password by an admin: refused; service accounts cannot have passwords or sign in to the web.
- Two service tokens during rotation: both work until the old one is revoked; the page suggests revoking the old one after the new one is first used.
- Clock skew on the client: irrelevant; Kani never trusts client times for expiry.
- `updated_since` older than 400 days: allowed but limited to 1,000 items per page; clients should page.
- Deleted (archived) course in a list: returned with `status: "archived"`, never silently dropped, so sync clients can mirror it.
- Membership change for a course whose grades are finalised (041): allowed; the change does not alter finalised snapshots.
- Student number with Eastern Arabic digits in the path (`٢٠٢٦`): normalised to Western digits (001 identifier normalisation) before lookup.
- Token sent as a query parameter (`?token=`): refused with 400 `token_in_query`; tokens are accepted in the header only (Moodle accepts `wstoken` in the query string, so tokens end up in proxy logs).
- QR code scanned on the same desktop browser that created it: allowed but pointless; it simply signs in again.
- QR code opened by a link-preview bot (WhatsApp, Telegram): the GET page shows "Tap to sign in" and consumes the code only on POST, so previews do not burn it.

## 13. Out of scope (even if this spec is built)

- OAuth 2 authorization server (authorization code with PKCE, refresh tokens, client credentials) for a native app or third-party apps: later spec, with Laravel Passport. Moodle 5.3 has one (`oauth2_server_clients` with `ispkcerequired` default 1, `public/admin/classes/route/controller/oauth2/server/client_management.php`).
- Outgoing webhooks (enrolment changed, grades finalised): later; 041 already pushes grades.
- SOAP, XML responses, GraphQL.
- Endpoints for content, assignments, quizzes, submissions and attempts.
- A Flutter or other native app, offline sync API, push through Firebase directly (050 uses web push).
- Moodle App compatibility (FR-035).

## 14. Moodle import mapping

Not imported. Moodle tokens (`external_tokens`, `rest_api_tokens`) are credentials for a different system and must be re-issued; the migration report lists Moodle services and token owners so the university knows which integrations to reconnect:

| Moodle | Kani |
| --- | --- |
| `external_services` with enabled tokens | Row in the migration report "Integrations to recreate" (name, function count, token owners) |
| `external_services_users.iprestriction` | Suggested `allowed_cidrs` in the report |
| `rest_api_tokens` (name, scopes) | Listed only |
| `tool_mobile` settings | Ignored; PWA settings in 061 |

## 15. Open questions

1. Will any university need to push data into Kani, or is pull (005) always possible? Ask the Zakho and Cihan SIS teams. (Guess: pull is enough for both.)
2. Should teachers be allowed personal tokens by default? Guess: no until a real request comes.
3. Is QR sign-in wanted at all, given that most students install the PWA from their own phone? Guess: useful in computer labs; low cost.
4. Should the API be part of the AGPL core or a paid integration module on BadinanSoft cloud? Guess: core, because self-hosters need it most.
5. Does the Ministry (Zanko) publish any API that Kani should call or answer? Unknown.

## Changes needed in v1 specs

- **001:** add `users.is_service_account boolean not null default false` (service accounts cannot sign in to the web, have no password, are excluded from searches and counts); add `api` to `users.managed_by` CHECK; add `qr_login` to `account_tokens.purpose` CHECK; add method `qr` to `UserLoggedIn` and 060 FR-009 methods.
- **002:** add abilities `api.manage` and `api.personal_tokens` to the catalogue.
- **050:** add notification types `api.token_created`, `api.token_revoked`, `api.token_expiring`, `api.token_expired`.
- **060:** add category `api` to the `category` CHECK and the audit keys in section 9; add `api_client` and `token` to `subject_type`.
- **061:** add setting group `api` (section 6) and the 3 PWA settings for QR sign-in; add `api` to `settings.group_key` CHECK.
