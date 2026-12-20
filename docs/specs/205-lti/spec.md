# LTI 1.3 and LTI Advantage

Spec ID: 205 | Status: Draft | Version scope: not planned | Depends on: 001 (accounts, `users.public_id`), 002 (roles, abilities), 003 (enrolment, `course_members`), 010 (courses), 011 (content items), 013 (completion), 040 (gradebook), 050 (notifications), 060 (audit log), 061 (site settings, encrypted secrets). Related: 100 (SSO login; shares the JWT and key-management code), 204 (SCORM via an external player), 206 (video conferencing tools launched by LTI)

## 1. Summary

LTI lets a course open an outside learning tool (publisher content, coding labs, plagiarism checkers, video platforms) with single sign-on, and lets the tool send grades back. This spec covers two directions:

1. **Kani as platform (consumer):** admins register LTI 1.3 tools; teachers add them as course items, optionally picking content inside the tool (Deep Linking 2.0). Tools can read the class list (Names and Role Provisioning Services 2.0) and post scores into the Kani gradebook (Assignment and Grade Services 2.0).
2. **Kani as tool (provider):** a university publishes a Kani course or item so that another LMS can launch it, with users and grades synced back.

Only LTI 1.3. LTI 1.0/1.1 (OAuth 1 signatures) and LTI 2.0 tool proxies are never built.

## 2. Why not planned, and what would change that

- **The brief excludes LTI from v1** ("Not in version 1: SCORM, LTI, H5P..."), and kani-mapping.md section 3 lists it under later integrations; the coordinator placed it in "not planned" for now.
- **Low current demand in the region.** Research found universities mostly use plain links to Zoom, Meet, YouTube and Google Drive (`community-demand.md` #9 and "Integrations" row); publisher LTI tools (Pearson, McGraw Hill, Turnitin) are rare in Kurdistan and Iraq public universities.
- **Cost and risk:** a correct platform needs key management and rotation, OIDC login, three services with OAuth 2 client credentials, a gradebook item source that outside systems write to, and a privacy review of what is sent to third parties. Estimated 6 to 8 weeks for the platform side, 3 to 4 more for the provider side.
- **Alternatives today:** "Link" items (spec 011) for tools that need no grades; manual or spreadsheet grade import (spec 040 US-13) for tools that export marks.
- **What would change it:** a pilot or paying client needing Turnitin or another LTI-only tool; the Ministry's "Zanko" platform or a national e-library offering LTI 1.3; or a SCORM/H5P/video vendor (specs 204, 206) that integrates only by LTI. LTI is also the cleanest way to add plugin-like extensions without a plugin system, which the brief excludes.

## 3. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Registers platform-level tools (manual or dynamic registration), approves pending registrations, sets privacy defaults, rotates keys, publishes Kani content as a tool, registers outside platforms |
| registrar | Reads LTI grade sync logs (read-only) |
| org_manager | Restricts which site tools appear in courses of their org unit; reads usage |
| org_viewer | Reads usage in their unit |
| teacher | Adds tool links to a course, runs Deep Linking, chooses per-link privacy when the tool delegates it, sees tool scores in the gradebook, overrides them |
| assistant | Launches tools as TeachingAssistant; sees scores for own groups |
| student | Launches tools as Learner; sees released scores |
| viewer | Launches tools as Learner in "no-grade" mode (no `lineitem` claim) |
| guest | No access |
| external platform user | (provider side) a learner or instructor arriving from another LMS |

## 4. User stories

### US-1 Register a tool (P1)
As a site admin, I want to register an LTI 1.3 tool once so that every course can use it.

Acceptance scenarios:
1. Given tool details (name "CodeLab", tool URL `https://codelab.example/lti/launch`, initiate login URL `https://codelab.example/lti/login`, redirect URIs `https://codelab.example/lti/launch`, JWKS URL `https://codelab.example/.well-known/jwks.json`), When I save, Then a tool with a generated `client_id` (UUID) and one deployment with `deployment_id` "1" is created, and the screen shows Kani's issuer, OIDC auth URL, token URL and JWKS URL to copy into the tool.
2. Given the JWKS URL returns HTTP 404, When I press "Test keys", Then I see "Could not download the tool's keys (HTTP 404)" and the tool stays saved but marked "Keys not verified".
3. Given a redirect URI with `http://` on a production site, Then save is refused with "Redirect URIs must use https".

### US-2 Dynamic registration (P2)
As a site admin, I want to paste a tool's registration URL so that the tool configures itself.

Acceptance scenarios:
1. Given URL `https://codelab.example/lti/register`, When I press "Register", Then Kani opens it with `openid_configuration` and a one-time `registration_token` (valid 1 hour), the tool posts its configuration, and a tool is created in state "Pending" listing the requested scopes and claims.
2. Given a pending tool, When I approve it, Then it becomes "Active"; until then no course can add it.
3. Given the registration token was already used, Then a second registration post is refused with HTTP 401.

### US-3 Add a tool link to a course (P1)
As a teacher, I want to add a tool to my course section so that students open it with one click and no second login.

Acceptance scenarios:
1. Given active site tool "CodeLab" visible to my course, When I add item "Lab 3 (CodeLab)" to section 4, Then the item stores the tool and a new `resource_link_id` (UUID).
2. Given student Diyar opens "Lab 3", Then Kani performs the OIDC third-party login flow and the tool receives an ID token with `sub` = Diyar's public id, roles `["http://purl.imsglobal.org/vocab/lis/v2/membership#Learner"]`, `context.id` = the course's LTI context id, `resource_link.id` = the item's UUID, and name and email only if the privacy settings allow.
3. Given the tool's launch fails at the tool (it shows an error), Then Diyar can press Back and returns to the course; Kani logs `lti.launch` with status `sent`.

### US-4 Deep linking (P1)
As a teacher, I want to choose a specific exercise inside the tool so that the link opens that exercise.

Acceptance scenarios:
1. Given CodeLab supports deep linking, When I press "Select content", Then a `LtiDeepLinkingRequest` launch opens the tool with `deep_link_return_url`, `accept_types ["ltiResourceLink"]`, `accept_multiple true`, and a signed `data` value.
2. When the tool returns 3 `ltiResourceLink` items, two with `lineItem.scoreMaximum` 10, Then the "Add 3 items" preview lists their titles and grades, and on confirm 3 items are created in the section; 2 get gradebook items with max 10.
3. Given the response JWT has a `nonce` already used, or a `data` value not issued in this session, or a `deployment_id` that does not match, Then it is refused with "This response is not valid. Start the selection again." and nothing is created.

### US-5 Tool sends a score (P1)
As a teacher, I want the tool's score to appear in my gradebook so that I don't copy it.

Acceptance scenarios:
1. Given "Lab 3" has a line item with max 10 and Kani grade item max 20, When the tool posts a score `{userId: "<Diyar's public id>", scoreGiven: 7, scoreMaximum: 10, activityProgress: "Completed", gradingProgress: "FullyGraded", timestamp: "2027-03-02T10:15:00+03:00"}`, Then Diyar's activity mark becomes 14.00 / 20 and the gradebook recomputes.
2. Given a later score with `gradingProgress` "PendingManual" and no `scoreGiven`, Then the stored mark stays 14.00 and the status shows "Pending at tool".
3. Given a score whose timestamp is older than the stored one, Then the tool gets HTTP 409 and the mark is unchanged.
4. Given the score names a user who is not an active student in the course, Then HTTP 422 and nothing is stored.
5. Given I overrode Diyar's mark in the gradebook to 16 with a reason, When the tool posts a new score, Then the activity mark updates to the tool's value but the override stays in force, and I get the spec 040 "activity changed under override" digest.

### US-6 Tool reads the class list (P2)
As a teacher, I want the tool to get my class list so that teams can be set up there.

Acceptance scenarios:
1. Given the tool has NRPS scope and privacy "send names" on, When it calls the memberships URL, Then it gets one entry per active member with `user_id` (public id), `roles`, `status "Active"`, `name`, `given_name`, `family_name`, paged 100 per page with a `Link: rel="next"` header.
2. Given privacy "send email" is off, Then no `email` field appears.
3. Given `?role=Learner`, Then only students are returned.

### US-7 Privacy controls (P1)
As a site admin, I want to decide what personal data each tool receives so that we follow the university's data rules.

Acceptance scenarios:
1. Given tool "CodeLab" with name = Always, email = Never, grades = Delegate to teacher, Then the teacher's form shows only "Accept grades from this tool" (default on) and launches carry names but never emails.
2. Given a tool with email = Delegate, When the teacher turns email on for one link, Then that link's launches include email and the change is audited.

### US-8 Restrict tools by org unit (P2)
As an org manager, I want only approved tools in my college's courses.

Acceptance scenarios:
1. Given tool "CodeLab" restricted to org unit "College of Engineering", Then it appears in the item chooser only for courses in that unit or its children.

### US-9 Publish a Kani course to another LMS (P3)
As a site admin, I want a partner university's Moodle to launch our "Kurdish Language 101" course so that their students study it with grades returned.

Acceptance scenarios:
1. Given I register platform "Partner Moodle" (issuer, client id, auth URL, token URL, JWKS URL) and deployment "7", and publish course KL101 with learner role `student` and instructor role `teacher`, When a partner learner launches it, Then Kani creates a local user with auth source `lti` (email not required), enrols them in KL101 as student, and opens the course in embedded layout.
2. Given grade sync on, When the learner's course total changes and is released, Then within 30 minutes Kani posts it to the partner's line item as `scoreGiven` / `scoreMaximum` with `FullyGraded`.
3. Given the course total is not released to students, Then nothing is posted.

### US-10 Key rotation (P2)
As a site admin, I want to rotate Kani's signing key without breaking tools.

Acceptance scenarios:
1. When I press "Rotate key", Then a new key becomes active for signing, the old key stays in the JWKS for 7 days, and then it is removed automatically.

## 5. Functional requirements

### 5.1 Tool registration (platform side)

- **FR-001** A tool MUST have: name (1 to 100), description, tool URL (https), OIDC initiate login URL (https), one or more redirect URIs (https, exact match), public key as JWKS URL (preferred) or PEM, optional deep linking URL, optional icon URL, custom parameters, privacy settings, service scopes, and status `pending`, `active` or `disabled`.
  - Moodle: `lti_types` plus key-value `lti_types_config` (`lti_clientid`, `lti_initiatelogin`, `lti_redirectionuris`, `publickey`, `publickeyset`, `keytype`, `sendname`, `sendemailaddr`, `acceptgrades`, `ltiservice_*`). Kani differs: typed columns; secrets and keys encrypted with Laravel's encrypter.
- **FR-002** `client_id` MUST be a Kani-generated UUID, unique. Each tool MUST have at least one deployment; additional deployments MAY be created per org unit.
  - Moodle: `lti_sign_jwt()` sets `deployment_id` to the tool type id, so there is exactly one deployment per tool and it cannot be scoped.
- **FR-003** Dynamic registration (LTI Dynamic Registration 1.0) MUST create tools in `pending` with a one-time registration token valid 1 hour; only site_admin can approve.
  - Moodle: `openid-registration.php` and `classes/local/ltiopenid/registration_helper.php` set `state = LTI_TOOL_STATE_PENDING`.
- **FR-004** Course-level tools (added by a teacher) MUST NOT exist. Teachers MAY request a tool; the request goes to site_admins.
  - Moodle: `mod/lti:addcoursetool` lets editing teachers register their own tools (`coursetools.php`) with keys and custom parameters, and `lti.typeid = 0` manual configuration was only deprecated in 4.x (`mod/lti:addmanualinstance`). Kani differs: data-sharing decisions stay with the university.
- **FR-005** A tool MAY be restricted to org units; it is offered in a course only if active and (unrestricted or the course's unit is in a listed subtree). org_manager MAY hide a site tool in their subtree.
  - Moodle: `lti_types_categories` (course categories) and `lti_coursevisible` / `coursevisible` (`LTI_COURSEVISIBLE_NO/PRECONFIGURED/ACTIVITYCHOOSER`).

### 5.2 Launch (platform side)

- **FR-006** Launch MUST use OIDC third-party initiated login: Kani redirects to the tool's login URL with `iss`, `login_hint` (opaque launch token, not the user id), `lti_message_hint` (signed, 5-minute single-use reference to the launch), `target_link_uri`, `client_id`, `lti_deployment_id`.
- **FR-007** The authorization endpoint MUST check: `scope = openid`, `response_type = id_token`, `response_mode = form_post`, `prompt` absent or `none`, `client_id` matches the launch's tool, `redirect_uri` exactly in the tool's list, the `login_hint` belongs to the signed-in user, the message hint is unused and unexpired, and a `nonce` is present. Failures return an OIDC error to the redirect URI only when the URI was validated; otherwise an error page.
  - Moodle: `public/mod/lti/auth.php` does these checks; `login_hint` is the Moodle user id and the launch reference lives in the PHP session.
- **FR-008** The ID token MUST be RS256-signed with Kani's active key (`kid` in header), `exp` = now + 60 s, and contain: `iss` (site URL), `aud` (client_id), `sub` (user `public_id`, never the numeric id or username), `nonce`, `iat`, `deployment_id`, `message_type`, `version "1.3.0"`, `target_link_uri`, `resource_link {id, title, description}`, `roles`, `context {id, label, title, type ["http://purl.imsglobal.org/vocab/lis/v2/course#CourseOffering"]}`, `tool_platform {guid, name, product_family_code "kani", version}`, `launch_presentation {locale, document_target, return_url}`, `custom`, and service claims (AGS endpoint, NRPS) when granted.
  - Moodle: `lti_build_request()` sends `user_id` = `$USER->id`, `lis_person_sourcedid` = `idnumber` always, and `ext_user_username` with the name. Kani differs: stable opaque ids; the student number (`sis_id`) is sent only when the tool's privacy setting "Send student number" is Always.
- **FR-009** Roles MUST map: teacher -> `membership#Instructor`; assistant -> `membership#Instructor` and `membership/Instructor#TeachingAssistant`; student -> `membership#Learner`; viewer -> `membership#Learner` (no line item claim); site_admin -> also `system/person#Administrator`. Student view (spec 002) launches as Learner with no line item claim.
  - Moodle: `lti_get_ims_role()` returns Instructor only with `mod/lti:manage`, so a non-editing teacher has it but an assistant-like role without it becomes Learner; site admins get Administrator roles.
- **FR-010** `launch_presentation.locale` MUST be the user's Kani locale mapped to BCP 47: `kmr-Arab` -> `ku-Arab` with custom `kani_locale=kmr-Arab`, `ckb` -> `ckb`, `kmr` -> `ku-Latn`, `ar` -> `ar`, `en` -> `en`.
- **FR-011** Custom parameters MUST support substitution variables: `$User.id`, `$Person.name.given`, `$Person.name.family`, `$Person.email.primary`, `$Person.sourcedId`, `$CourseSection.sourcedId`, `$Context.id`, `$ResourceLink.id`, `$ResourceLink.available.startDateTime`, `$ResourceLink.available.endDateTime`, `$Context.id.history`; personal variables resolve to empty unless the privacy setting allows them.
  - Moodle: `lti_parse_custom_parameter()` and `lti_get_capabilities()`.
- **FR-012** Presentation MUST be `new_tab` (default) or `iframe` (embedded in a Kani page); popup and "replace window" are not offered. When the iframe is used, Kani sets `document_target = iframe`.
  - Moodle: `launchcontainer` 1 to 5 (`LTI_LAUNCH_CONTAINER_*`).
- **FR-013** A launch MUST be blocked when the item is hidden or restricted for the user (spec 013), the tool is disabled, or the course is archived (archived: read-only launch allowed with no line item claim).
- **FR-014** Each launch MUST be written to `activity_log` as `lti.launch` (tool, item, user, role, message type), not to the audit log.

### 5.3 Deep linking (platform side)

- **FR-015** "Select content" MUST send `LtiDeepLinkingRequest` with `deep_link_return_url`, `accept_types` (`ltiResourceLink`, `link`, `html` off by default), `accept_presentation_document_targets ["iframe","window"]`, `accept_multiple true`, `auto_create false`, and a `data` value bound to (user, course, section, tool, nonce), valid 30 minutes.
  - Moodle: `lti_build_content_item_selection_request()`.
- **FR-016** The response MUST be validated: signature against the tool's key, `iss` = client_id, `aud` = Kani issuer, `deployment_id` matches, `nonce` unused (stored 10 minutes), `exp` in the future, `data` matches an issued request, message type `LtiDeepLinkingResponse`. Max 50 items per response.
  - Moodle: `contentitem_return.php` calls `lti_convert_from_jwt()`, which verifies the signature and maps claims, and relies on `require_sesskey()` from the return URL; it does not check `nonce`, `aud` or the `data` claim.
- **FR-017** Each `ltiResourceLink` item MUST become one content item with title, text (sanitised as rich text, spec 011), target URL (must be on the tool's domain or listed redirect domains), custom parameters, optional icon/thumbnail, `available`/`submission` dates, and, when `lineItem` is present, a grade item (max from `scoreMaximum`, label, `resourceId`, `tag`).
  - Moodle: `lti_tool_configuration_from_content_item()` and `content_item_to_form()`.
- **FR-018** `link` items MAY become Link items (spec 011); `html` items, if enabled, MUST be sanitised as Text items.

### 5.4 Assignment and Grade Services (platform side)

- **FR-019** Token endpoint MUST implement OAuth 2 client credentials with `client_assertion_type = urn:ietf:params:oauth:client-assertion-type:jwt-bearer`: assertion signed by the tool key, `iss` = `sub` = client_id, `aud` = Kani token URL, `exp` within 5 minutes, unique `jti` (stored until `exp`). Granted scopes = requested ∩ allowed for the tool. Token lifetime 3,600 s; tokens are 256-bit random values stored as SHA-256 hashes.
  - Moodle: `public/mod/lti/token.php` verifies the signature (`lti_verify_jwt_signature()`), but does not check `aud` or `jti` replay; `lti_new_access_token()` makes tokens with `md5(uniqid(rand(), 1))` and stores them in plain text in `lti_access_tokens`.
- **FR-020** Line items: `GET/POST {course}/lineitems`, `GET/PUT/DELETE .../lineitems/{id}` with filters `resource_link_id`, `resource_id`, `tag`, paging `limit` (max 100). A line item maps 1:1 to a Kani grade item with `source_type = 'lti'`. Tools MAY create standalone line items only with scope `lineitem` (full); standalone items go into the course's root category with "Not counted" on until the teacher places them.
  - Moodle: `service/gradebookservices` resources `lineitems`, `lineitem`, `results`, `scores`; `GRADEBOOKSERVICES_FULL` allows line item management; `ltiservice_gradebookservices` links items to tools.
- **FR-021** Scores (`POST .../lineitems/{id}/scores`) MUST require `userId`, `timestamp` (ISO 8601 with offset), `activityProgress`, `gradingProgress`; `scoreGiven` requires `scoreMaximum` > 0; both numeric, `scoreGiven` >= 0. The user MUST be an active student of the course.
  - Moodle: `scores::get_json_for_post_request()` validates the same fields and checks `is_user_gradable_in_course()`.
- **FR-022** A score with `gradingProgress = FullyGraded` and `scoreGiven` MUST set the activity mark to `round(scoreGiven / scoreMaximum × grade_item.max_points, 3)`; any other `gradingProgress` MUST store the progress only and keep the existing mark. A score with `scoreGiven` omitted and `FullyGraded` MUST clear the mark (tool reset).
  - Moodle: in `scores.php`, when `gradingProgress != 'FullyGraded'` the code sets `scoreGiven = null` and `save_grade_item()` then writes a null grade, so a "Pending" update clears an existing grade. Kani differs: only an explicit reset clears.
- **FR-023** A score whose timestamp is earlier than or equal to the stored one MUST be refused with HTTP 409.
  - Moodle: same rule (`$grade->timemodified >= strtotime($score->timestamp)` -> 409).
- **FR-024** Tool marks are activity marks: they feed spec 040 through `lti_results` and the `grade_marks` view, obey item release state and overrides, and never write `grade_entries` directly. Teachers MAY override them with a reason (spec 040 FR on overrides).
  - Moodle: `save_grade_item()` writes `grade_grades.rawgrade` via `grade_update()`; for manual items it calls `update_final_grade()`, which bypasses the activity layer.
- **FR-025** Results (`GET .../results`) MUST return the stored score per user (paged, max 100), with `resultScore`, `resultMaximum` and `comment` only for scores received from the same tool.
- **FR-026** A score `comment` MUST be stored as plain text (max 5,000 characters) and shown to the student as tool feedback once the item is released.

### 5.5 Names and Role Provisioning Services (platform side)

- **FR-027** `GET {course}/memberships` MUST return active course members (status active, within dates) with `user_id` (public id), `roles` (FR-009), `status`, and personal fields only as privacy allows; filter by `role` and `rlid` (resource link: only users who can see that item); paging `limit` default 100, max 500, with `Link` headers; query must be paged in SQL.
  - Moodle: `memberships::get_members_json()` loads all enrolled users with `u.*` and pages in PHP (`users_to_json()`), and maps fields per `sendname`/`sendemailaddr`.

### 5.6 Privacy

- **FR-028** Each tool MUST have per-field settings `never`, `always` or `delegate` for: send name, send email, send student number, accept grades, share roster (NRPS). Defaults: name `delegate`, email `never`, student number `never`, grades `delegate`, roster `never`.
  - Moodle: `LTI_SETTING_NEVER/ALWAYS/DELEGATE` for `sendname`, `sendemailaddr`, `acceptgrades`, plus `instructorchoiceallowroster`.
- **FR-029** For `delegate`, the teacher's per-link choice MUST default to off for email and student number, on for name and grades.
- **FR-030** Every change to a tool's privacy settings or a link's delegated choice MUST be audited with old/new values.

### 5.7 Keys

- **FR-031** Kani MUST keep a key set (RSA 2048 or larger) with one `active` key and up to two `retiring` keys, publish all non-expired keys at `/.well-known/jwks.json` (`Cache-Control: max-age=3600`), and support manual rotation (US-10) and automatic rotation every 180 days.
  - Moodle: `jwks_helper::get_private_key()` uses one site key (`mod_lti/privatekey` config) with no rotation UI.
- **FR-032** Tool keys fetched from a JWKS URL MUST be cached 1 hour; on unknown `kid`, refetch at most once per 5 minutes per tool.
  - Moodle: `lti_verify_with_keyset()` refetches the keyset on any decode failure with no rate limit.

### 5.8 Kani as tool (provider side)

- **FR-033** site_admin MUST be able to register outside platforms (issuer, client_id, auth URL, token URL, JWKS URL) with one or more deployment ids, and publish a course or a single content item with: learner role (student or viewer), instructor role (teacher or assistant), provisioning mode for learners (`auto`) and instructors (`auto`, `link_existing_or_new`, `link_existing_only`), grade sync on/off, "sync only when complete", member sync on/off, enrolment end date.
  - Moodle: `enrol_lti_app_registration`, `enrol_lti_deployment`, `enrol_lti_tools` (published resource with `uuid`, `roleinstructor`, `rolelearner`, `provisioningmodeinstructor` default prompt new/existing, `provisioningmodelearner` default auto, `gradesync`, `gradesynccompletion`, `membersync`).
- **FR-034** On launch, Kani MUST validate the ID token (registration found by `iss` + `aud`, deployment found, nonce unused, signature), find the published resource by custom parameter `id` (UUID), create or find the local user by (`platform`, `sub`), enrol them in the course as the mapped role, and record the resource link, context and service endpoints.
  - Moodle: `tool_launch_service::user_launches_tool()`; users are created by `auth_lti`; staff are detected by `Instructor`, `ContentDeveloper`, `TeachingAssistant` roles (`user_is_staff()`).
- **FR-035** Provider users MUST have auth source `lti`, no password, and cannot sign in directly; their email MAY be empty.
- **FR-036** Grade sync job (every 30 minutes, queue `default`) MUST post for each launched user the released grade (course total or item mark, as published), only when changed since last sent, only when released to the student (spec 040 audience `student`), and only when complete if "sync only when complete" is on.
  - Moodle: `local/ltiadvantage/task/sync_tool_grades.php` runs every 30 minutes, uses `grade_get_course_grade()` and checks completion, but does not check whether the grade is hidden from the student, so unreleased marks leave the LMS.
- **FR-037** Member sync job (every 30 minutes) MUST read the platform's NRPS list and suspend (not delete) local enrolments of users no longer listed, subject to the 5%/50-row mass-removal hold from spec 005.
  - Moodle: `local/ltiadvantage/task/sync_members.php` unenrols users missing from the membership list.

## 6. Business rules and calculations

### 6.1 Score conversion

```
if gradingProgress = 'FullyGraded' and scoreGiven present:
    mark = round(scoreGiven / scoreMaximum * item.max_points, 3)
    store mark, progress, timestamp
elif gradingProgress = 'FullyGraded' and scoreGiven absent:
    clear mark (reset), store progress, timestamp
else:
    keep mark, store progress, timestamp
Refuse with 409 when timestamp <= stored timestamp.
mark may exceed max only if gradebook allows over max (spec 040 allow_over_max); otherwise refuse 422.
```

Example: item max 20, score 7/10 -> 14.000.

### 6.2 Tool status

```mermaid
stateDiagram-v2
  [*] --> pending: dynamic registration
  [*] --> active: manual registration by site_admin
  pending --> active: approve
  pending --> [*]: reject (deleted)
  active --> disabled: disable
  disabled --> active: enable
```

Disabled tools: links show "This tool is turned off by the university"; services refuse tokens; existing marks remain.

### 6.3 Launch sequence (platform side)

```mermaid
sequenceDiagram
  participant B as Browser
  participant K as Kani
  participant T as Tool
  B->>K: open item
  K->>B: auto-post to T login URL (iss, login_hint, lti_message_hint, target_link_uri, client_id, deployment_id)
  B->>T: login initiation
  T->>B: redirect to K /lti/auth (scope, response_type, client_id, redirect_uri, login_hint, nonce, state)
  B->>K: authorization request (session cookie, SameSite=None)
  K->>B: form_post id_token + state to redirect_uri
  B->>T: launch
```

### 6.4 Limits and defaults

| Item | Value |
| --- | --- |
| ID token lifetime | 60 s |
| Message hint lifetime | 5 min, single use |
| Deep linking `data` lifetime | 30 min |
| Nonce store | Redis, 10 min (deep linking responses), `jti` until assertion `exp` |
| Access token lifetime | 3,600 s |
| Paging | default 100, max 500 (NRPS), max 100 (AGS) |
| Grade sync (provider) | every 30 min |
| Key rotation | manual, auto every 180 days, retiring keys kept 7 days |

Times in tokens are UTC epoch seconds; score timestamps must carry an offset and are stored as timestamptz.

## 7. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Register, edit, approve, disable tools; privacy defaults; keys | site_admin | site |
| Restrict tools to org units | site_admin | site |
| Hide a site tool in a subtree | org_manager | org unit |
| Add tool link, run deep linking, set delegated privacy | teacher (site_admin, org_manager acting in course) | course |
| Request a new tool | teacher | course |
| Launch | teacher, assistant, student, viewer (active members) | course |
| See tool scores in gradebook | as spec 040 | course |
| Override tool marks | teacher; assistant if `assistants_can_grade` | course |
| Register platforms, publish content (provider) | site_admin | site |
| View LTI logs | site_admin, registrar (grade sync), org_manager (usage) | site / org unit |

New abilities: `lti.manage_tools`, `lti.add_link`, `lti.launch`, `lti.publish`.

Moodle: `mod/lti:view`, `addinstance` (RISK_XSS), `manage`, `admin`, `addcoursetool`, `addpreconfiguredinstance`, `requesttooladd` in `public/mod/lti/db/access.php`.

## 8. Data model

```sql
create table lti_keys (
  id          bigint generated always as identity primary key,
  kid         text not null unique,
  private_pem text not null,                  -- encrypted with APP_KEY (Laravel encrypter)
  public_jwk  jsonb not null,                 -- justified: published as is
  status      text not null check (status in ('active','retiring','expired')),
  created_at  timestamptz not null default now(),
  retire_at   timestamptz,
  expires_at  timestamptz
);
create unique index lti_keys_one_active on lti_keys (status) where status = 'active';

create table lti_tools (
  id                 bigint generated always as identity primary key,
  name               text not null check (char_length(name) between 1 and 100),
  description        text,
  client_id          uuid not null unique default gen_random_uuid(),
  tool_url           text not null check (tool_url ~ '^https://'),
  login_url          text not null check (login_url ~ '^https://'),
  redirect_uris      text[] not null check (cardinality(redirect_uris) between 1 and 20),
  deep_linking_url   text check (deep_linking_url ~ '^https://'),
  jwks_url           text check (jwks_url ~ '^https://'),
  public_key_pem     text,
  icon_url           text,
  custom_params      jsonb not null default '{}',   -- tool-specific key/values (research: jsonb only for tool-specific options)
  privacy_name       text not null default 'delegate' check (privacy_name in ('never','always','delegate')),
  privacy_email      text not null default 'never'    check (privacy_email in ('never','always','delegate')),
  privacy_student_no text not null default 'never'    check (privacy_student_no in ('never','always','delegate')),
  accept_grades      text not null default 'delegate' check (accept_grades in ('never','always','delegate')),
  share_roster       text not null default 'never'    check (share_roster in ('never','always','delegate')),
  ags_scope          text not null default 'none' check (ags_scope in ('none','scores','full')),
  presentation       text not null default 'new_tab' check (presentation in ('new_tab','iframe')),
  status             text not null default 'active' check (status in ('pending','active','disabled')),
  registration_json  jsonb,                          -- raw dynamic registration payload, for review
  keys_verified_at   timestamptz,
  created_by         bigint references users(id) on delete set null,
  created_at         timestamptz not null default now(),
  updated_at         timestamptz not null default now(),
  check (jwks_url is not null or public_key_pem is not null)
);

create table lti_deployments (
  id             bigint generated always as identity primary key,
  tool_id        bigint not null references lti_tools(id) on delete cascade,
  deployment_id  text not null,
  org_unit_id    bigint references org_units(id) on delete cascade,   -- null = whole site
  unique (tool_id, deployment_id)
);

create table lti_tool_org_units (               -- restriction (FR-005)
  tool_id     bigint not null references lti_tools(id) on delete cascade,
  org_unit_id bigint not null references org_units(id) on delete cascade,
  mode        text not null check (mode in ('allow','hide')),
  primary key (tool_id, org_unit_id)
);

create table content_lti_links (                -- detail of content_items, type pinned
  content_item_id   bigint primary key,
  type              text not null default 'lti' check (type = 'lti'),
  tool_id           bigint not null references lti_tools(id) on delete restrict,
  deployment_id     bigint not null references lti_deployments(id) on delete restrict,
  resource_link_id  uuid not null unique default gen_random_uuid(),
  target_url        text check (target_url ~ '^https://'),
  custom_params     jsonb not null default '{}',
  send_name         boolean,    -- delegated choices; null when not delegated
  send_email        boolean,
  send_student_no   boolean,
  accept_grades     boolean,
  share_roster      boolean,
  presentation      text check (presentation in ('new_tab','iframe')),
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade
);

create table lti_line_items (
  id               bigint generated always as identity primary key,
  course_id        bigint not null references courses(id) on delete cascade,
  tool_id          bigint not null references lti_tools(id) on delete restrict,
  grade_item_id    bigint not null unique references grade_items(id) on delete cascade,
  content_item_id  bigint references content_items(id) on delete set null,  -- null = standalone
  label            text not null check (char_length(label) between 1 and 255),
  resource_id      text check (char_length(resource_id) <= 255),
  tag              text check (char_length(tag) <= 255),
  score_maximum    numeric(10,3) not null check (score_maximum > 0),
  start_at         timestamptz,
  end_at           timestamptz,
  created_at       timestamptz not null default now()
);
create index on lti_line_items (course_id, tool_id);

create table lti_results (                      -- activity marks read by grade_marks (spec 040)
  line_item_id      bigint not null references lti_line_items(id) on delete cascade,
  user_id           bigint not null references users(id) on delete restrict,
  points            numeric(8,3) check (points >= 0),
  score_given       numeric(10,3),
  score_maximum     numeric(10,3),
  activity_progress text not null check (activity_progress in ('Initialized','Started','InProgress','Submitted','Completed')),
  grading_progress  text not null check (grading_progress in ('FullyGraded','Pending','PendingManual','Failed','NotReady')),
  comment           text check (length(comment) <= 5000),
  tool_timestamp    timestamptz not null,
  received_at       timestamptz not null default now(),
  primary key (line_item_id, user_id)
);

create table lti_access_tokens (
  token_sha256  bytea primary key check (octet_length(token_sha256) = 32),
  tool_id       bigint not null references lti_tools(id) on delete cascade,
  scopes        text[] not null,
  expires_at    timestamptz not null,
  last_used_at  timestamptz
);
create index on lti_access_tokens (expires_at);

-- Provider side (Kani as tool)
create table lti_platforms (
  id            bigint generated always as identity primary key,
  name          text not null,
  issuer        text not null,
  client_id     text not null,
  auth_url      text not null check (auth_url ~ '^https://'),
  token_url     text not null check (token_url ~ '^https://'),
  jwks_url      text not null check (jwks_url ~ '^https://'),
  status        text not null default 'active' check (status in ('active','disabled')),
  created_at    timestamptz not null default now(),
  unique (issuer, client_id)
);

create table lti_platform_deployments (
  id            bigint generated always as identity primary key,
  platform_id   bigint not null references lti_platforms(id) on delete cascade,
  deployment_id text not null,
  unique (platform_id, deployment_id)
);

create table lti_published_resources (
  id                 bigint generated always as identity primary key,
  uuid               uuid not null unique default gen_random_uuid(),
  course_id          bigint not null references courses(id) on delete cascade,
  content_item_id    bigint references content_items(id) on delete cascade,  -- null = whole course
  learner_role       text not null default 'student' check (learner_role in ('student','viewer')),
  instructor_role    text not null default 'teacher' check (instructor_role in ('teacher','assistant')),
  instructor_provisioning text not null default 'link_existing_or_new'
                       check (instructor_provisioning in ('auto','link_existing_or_new','link_existing_only')),
  grade_sync         boolean not null default true,
  grade_sync_when_complete boolean not null default false,
  member_sync        boolean not null default true,
  enrol_until        timestamptz,
  status             text not null default 'active' check (status in ('active','disabled')),
  created_at         timestamptz not null default now()
);

create table lti_remote_users (
  platform_id   bigint not null references lti_platforms(id) on delete cascade,
  sub           text not null,
  user_id       bigint not null references users(id) on delete restrict,
  primary key (platform_id, sub)
);

create table lti_remote_resource_links (
  id                     bigint generated always as identity primary key,
  deployment_id          bigint not null references lti_platform_deployments(id) on delete cascade,
  published_resource_id  bigint not null references lti_published_resources(id) on delete cascade,
  resource_link_id       text not null,
  context_id             text,
  ags_lineitem_url       text,
  ags_lineitems_url      text,
  ags_scopes             text[],
  nrps_url               text,
  unique (deployment_id, resource_link_id)
);

create table lti_remote_grade_sync (
  resource_link_id   bigint not null references lti_remote_resource_links(id) on delete cascade,
  user_id            bigint not null references users(id) on delete restrict,
  last_sent_points   numeric(10,5),
  last_sent_at       timestamptz,
  last_error         text,
  primary key (resource_link_id, user_id)
);
```

Notes: nonces, message hints and deep-linking `data` live in Redis with TTLs, not tables. `users.auth_source` (spec 001) gains value `lti`. Models with Query Builders: `LtiTool` (`LtiToolQuery::activeFor(Course)`), `LtiLineItem`, `LtiResult`, `LtiPlatform`, `LtiPublishedResource`. Actions: `RegisterLtiToolAction`, `CompleteDynamicRegistrationAction`, `BuildLtiLaunchAction`, `AuthorizeLtiLaunchAction`, `HandleDeepLinkingResponseAction`, `IssueLtiAccessTokenAction`, `UpsertLineItemAction`, `RecordLtiScoreAction`, `ListMembershipsAction`, `RotateLtiKeyAction`, `HandleProviderLaunchAction`, jobs `SyncProviderGrades`, `SyncProviderMembers`. DTOs: `LtiLaunchClaimsData`, `LtiScoreData`, `DeepLinkItemData`. JWT handling uses one shared library service with spec 100.

Moodle comparison: `lti`, `lti_types`, `lti_types_config` (key-value secrets in plain text), `lti_types_categories`, `lti_coursevisible`, `lti_access_tokens` (plain tokens), `lti_submission` (1.1 outcomes, no keys), `ltiservice_gradebookservices`, LTI 2.0 tables `lti_tool_proxies`, `lti_tool_settings`, and 15 `enrol_lti_*` tables including the LTI 2 consumer set. Kani drops LTI 1.1/2.0 tables entirely.

## 9. Events, notifications and audit

| Domain event | Fired by | Notification | Audit (spec 060) |
| --- | --- | --- | --- |
| `LtiToolRegistered` / `LtiToolApproved` / `LtiToolDisabled` | admin Actions | pending registration: site_admins in-app + email | `lti.tool_registered`, `lti.tool_approved`, `lti.tool_disabled` (audit_log) |
| `LtiPrivacyChanged` | UpdateLtiToolAction, link save | none | `lti.privacy_changed` old/new (audit_log) |
| `LtiKeyRotated` | RotateLtiKeyAction | site_admins in-app | `lti.key_rotated` |
| `LtiLaunched` | AuthorizeLtiLaunchAction | none | `lti.launch` (activity_log) |
| `LtiDeepLinkItemsCreated` | HandleDeepLinkingResponseAction | none | `lti.deep_link_created` with count |
| `LtiScoreReceived` | RecordLtiScoreAction | none (grade release notifications come from 040) | `lti.score_received` old/new points (audit_log, since it changes a mark) |
| `LtiScoreRejected` | RecordLtiScoreAction | none | `lti.score_rejected` with reason (activity_log) |
| `LtiTokenRefused` | IssueLtiAccessTokenAction | site_admins in-app if more than 20 per hour per tool | `lti.token_refused` |
| `LtiToolRequested` | RequestLtiToolAction | site_admins in-app + email | `lti.tool_requested` |
| `LtiProviderGradeSyncFailed` | SyncProviderGrades | site_admins daily digest | `lti.provider_sync_failed` |

New notification types: `lti.tool_pending` (site_admin; normal; email On), `lti.tool_requested` (site_admin; normal; email On), `lti.sync_failed` (site_admin; low; digest).

Moodle events: `mod_lti\event\course_module_viewed`, `unknown_service_api_called`; enrol_lti uses standard enrolment events.

## 10. Interface notes

- **Admin, Tools page:** list with status chips (Active, Pending, Disabled), usage count, last launch; "Register tool" (manual form in 3 steps: tool URLs, keys, privacy and services) and "Register by URL". After saving, a "Platform details" card shows issuer, client id, deployment id, auth, token and JWKS URLs with copy buttons (Plex Mono, LTR even in RTL locales).
- **Teacher, add item:** tool cards in the item chooser (Modern) or list (Classic); "Select content" button when deep linking is supported; privacy panel lists exactly what is sent: "This tool will receive: your students' names, their roles, their scores (back to Kani)".
- **Student:** item opens in a new tab by default; an interstitial "Opening CodeLab..." with a manual "Continue" button if the auto-post is blocked; iframe mode shows a "Open in new tab" link (many tools break in iframes on iOS because of third-party cookies).
- **Gradebook:** tool items show a tool icon and "From CodeLab" tag; "Pending at tool" state appears in the cell.
- **RTL and locales:** Kani chrome in all 5 locales; URLs, client ids and JSON shown LTR inside RTL pages with `dir="ltr"` spans. Scores in Western digits.
- **Phone-first:** launch pages are light; new-tab presentation preferred on phones.

## 11. Performance and Octane notes

- Launch: 2 Kani round trips; each under 3 queries (item + tool + membership from cache). The ID token is signed with a cached private key object per worker, keyed by `kid` and rebuilt when the active key changes (no request data in static state).
- Score endpoint: 1 token lookup (hash index), 1 upsert into `lti_results`, then `RecomputeStudentResults` queued (spec 040). Rate limit 600 requests per minute per tool.
- NRPS: SQL paging over `course_members` with keyset pagination on `user_id`; personal fields selected only when allowed.
- Keys: JWKS response cached at the CDN for 1 hour; tool JWKS cached in Redis (FR-032).
- No LTI work runs on the `exam` queue.
- SameSite: the auth endpoint needs the session cookie in a cross-site POST; Kani sets the session cookie `SameSite=None; Secure` only for `/lti/auth` via a dedicated short-lived cookie, keeping `Lax` elsewhere.

## 12. Edge cases

- Tool posts a score for an item the teacher deleted (in recycle bin): HTTP 404; restored item accepts later scores.
- Teacher changes the Kani grade item max from 10 to 20 after scores exist: stored `score_given`/`score_maximum` are kept, so points are recomputed for all users by the max-change Action (spec 040 FR-009 rescale path).
- Student unenrolled: further scores refused (422); existing marks kept (Kani never deletes grades on unenrol).
- Same tool registered twice by mistake: allowed (different client ids); admin can merge links by moving them to one tool before deleting the other.
- Tool returns 20 deep-link items, 3 with URLs on another domain: those 3 are listed as "Not added: URL is outside the tool's domain"; 17 created.
- Third-party cookies blocked in the student's browser: Kani's part works (top-level posts); tool-side failures are the tool's; Kani's interstitial explains "If CodeLab shows a cookie error, use Open in new tab".
- Clock skew at the tool more than 60 s: ID tokens may look expired to the tool; Kani issues `iat` from NTP-synced servers; admin health check warns if the server clock drifts over 5 s.
- Provider side: same person launches from two platforms: two separate local users (no automatic linking by email).
- Course copied (spec 012): links are copied with new `resource_link_id`s; line items are created fresh; no results copied. Tools that use `$Context.id.history` see the previous course's context id.

## 13. Out of scope (not planned)

- LTI 1.0/1.1 and LTI 2.0 (never; Moodle still ships them).
- Basic Outcomes 1.1, Tool Settings service, LTI Proctoring, Asset Processor, Submission Review, Caliper.
- Common Cartridge import of LTI links (Moodle: `cartridge.php`, `lti_load_cartridge()`); could come with a future IMS CC importer.
- Teacher-registered (course-level) tools (FR-004).
- Automatic linking of provider users to existing Kani accounts by email.

## 14. Moodle import mapping

| Moodle (.mbz `activities/lti_<id>/lti.xml`, site tool config is not in course backups) | Kani |
| --- | --- |
| `lti.name`, `intro` | `content_items.title`, `description` |
| `typeid` pointing to an LTI 1.3 site tool | match a Kani tool by tool URL domain (`lti_get_best_tool_by_url()` logic); if found, create `content_lti_links`; if not, import as a Link item to `toolurl` with a warning "Tool not registered in Kani" |
| `typeid` for LTI 1.0/1.1 or 2.0, or `typeid = 0` (manual) | Link item to `toolurl` with warning; never imported as LTI |
| `instructorcustomparameters` | `custom_params` (lines `key=value` to JSON) |
| `instructorchoicesendname`, `instructorchoicesendemailaddr`, `instructorchoiceacceptgrades` | `send_name`, `send_email`, `accept_grades` when the Kani tool delegates them |
| `launchcontainer` 2/3 (embed) | `iframe`; 1, 4, 5 -> `new_tab` |
| `grade` (positive max) with grade item | grade item `source_type = 'lti'`, `max_points` = `grademax`; line item created with `score_maximum` = max |
| `ltiservice_gradebookservices` rows | line items with `resource_id`, `tag` |
| user grades (`grade_grades` for the item) | `lti_results` with `grading_progress = FullyGraded`, `tool_timestamp` = `timemodified` |
| `resourcekey`, `password`, `servicesalt` | dropped (LTI 1.1 secrets) |
| `enrol_lti_tools` (published resources) | not imported; re-publish in Kani |

## 15. Open questions

1. Is there any tool the pilot or clients need that is LTI-only (Turnitin, a ministry e-library)? Guess: Turnitin at private universities.
2. Should Kani ever allow course-level tools for trusted org units? Default: no.
3. Provider side: is publishing Kani courses to other universities' Moodle a real need (joint programmes)? Guess: rare; could be cut from a first build.
4. Which student identifier should go to tools when "student number" is Always: `sis_id` or university email local part? Needs the registrar.
5. Default presentation on phones: new tab (assumed).

## Changes needed in v1 specs

| Spec | Change |
| --- | --- |
| 011 | Add `lti` to `content_items.type` CHECK; detail table `content_lti_links` |
| 040 | Add `lti` to `grade_items.source_type`; add `lti_results` to the `grade_marks` view; allow standalone `lti` items without a content item (`activity_id` null) — relax CHECK `(source_type = 'manual') = (activity_id is null)` to allow `lti` standalone |
| 001 | Add `lti` to `users.auth_source`; provider users with no password and optional email |
| 002 | Add abilities `lti.manage_tools`, `lti.add_link`, `lti.launch`, `lti.publish`; Student view launches without line item claim |
| 050 | Add notification types `lti.tool_pending`, `lti.tool_requested`, `lti.sync_failed` |
| 061 | LTI admin pages; key storage encrypted; a cookie exception for `/lti/auth` |
| 100 | Share JWT signing and key-rotation service (`lti_keys`) with SSO where useful |
