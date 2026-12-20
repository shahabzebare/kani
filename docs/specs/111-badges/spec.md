# Badges

Spec ID: 111 | Status: Draft | Version scope: later | Depends on: 001 (accounts, email, locale), 002 (roles, ability catalogue), 003 (enrolment, `course_members`), 010 (courses), 011 (files, image upload), 013 (activity completion, progress), 040 (gradebook results), 041 (finalised results), 050 (notifications), 060 (audit log), 061 (site settings). Optional link: 112 (competency criterion).

## 1. Summary

Teachers and the university can design digital badges (an image, a name, what it certifies) and award them to students, either automatically when criteria are met (activity completion, course progress, a course grade, other badges) or by hand. Each award has a public verification page and machine-readable Open Badges 2.0 data (hosted verification and a "baked" PNG), and later an Open Badges 3.0 signed credential, so a student can show it on LinkedIn or in a backpack. Awards can be revoked with a reason, and the revoked state stays verifiable.

Why later: the brief lists badges under "Not in version 1", and kani-mapping puts them in "Later" item 10 with little regional demand. Build after v1 when a client asks for completion certificates or short courses (training-centre market); the cheapest useful slice is "course badge on full completion or pass" (US-1, US-3, US-6) and can ship in about 2 weeks.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns badges on or off, sets issuer defaults, creates and manages site badges, sees all awards, revokes any award, configures the backpack provider |
| registrar | Creates and manages site badges (for example "Dean's list 2026/2027"), awards and revokes site badges |
| org_manager | Views course badges and awards in their subtree; no creation |
| org_viewer | Views course badges and awards in their subtree (read-only) |
| teacher | Creates, edits, activates, awards and revokes course badges in own course |
| assistant | Awards and revokes course badges manually when the badge allows the `assistant` role as awarder and the course switch `assistants_can_grade` is on; views recipients (own groups when limited) |
| student | Earns badges, sees "My badges", sets each badge public or private, downloads, shares, pushes to a backpack |
| viewer | Views course badges and recipients (identities per `viewers_see_identities`) |
| guest (not signed in) | Opens a public verification page or assertion JSON by its URL |

## 3. User stories

### US-1 (P1) Create a course badge
As a teacher, I want to design a badge for my course so that students get recognition they can share.

Acceptance scenarios:
1. Given I teach CS201, When I open Course > Badges > "New badge" and enter name "Python Basics", description "Completed all CS201 labs", upload a 512 x 512 PNG of 180 KB, and press Save, Then the badge is created with status `draft`, issuer name defaulting to the university name ("University of Zakho") and issuer email to the site setting `badges.issuer_email`.
2. Given I upload a 1.2 MB JPEG, When I save, Then I see "The image must be at most 1 MB" (setting `badges.max_image_bytes`, default 1,048,576) and nothing is saved.
3. Given I upload a 200 x 120 PNG, When I save, Then the image is centre-cropped to a square and stored as 3 sizes (512, 100 and 35 pixels), and I see the notice "For best results use a square image of at least 300 x 300 pixels".
4. Given I leave the description empty, When I save, Then I see "Description is required".
5. Given another course badge in CS201 is already called "python basics ", When I save "Python Basics", Then the save succeeds (names need not be unique) but a warning says "Another badge in this course has the same name".

### US-2 (P1) Set criteria
As a teacher, I want to say what a student must do to earn the badge so that awarding is automatic.

Acceptance scenarios:
1. Given draft badge "Python Basics", When I add criterion "Activity completion" with Lab 1, Lab 2 and Lab 3 and method "All of these", Then the criteria list shows "Complete all of: Lab 1, Lab 2, Lab 3".
2. Given Lab 3 has completion mode `none`, Then it is not offered in the picker and a hint says "Only items with completion tracking can be used".
3. Given I add a second criterion "Course grade at least 85%" and set overall aggregation "All criteria", Then a student must meet both.
4. Given I add criterion "Manual award by role" with roles teacher and assistant, method "Any", Then a teacher or an assistant can award it by hand.
5. Given I try to activate a badge with no criteria, Then I see "Add at least one criterion before activating".

### US-3 (P1) Activate and earn automatically
As a student, I want to receive the badge as soon as I meet the criteria so that I do not have to ask.

Acceptance scenarios:
1. Given "Python Basics" is activated on `2027-03-01 10:00` with "complete all of Lab 1 to 3" and Hevi has already completed all three, When activation finishes, Then a background review awards Hevi the badge within 5 minutes, with `issued_at` set to the award time, and she receives notification `badge.awarded` (in-app, email, push).
2. Given Rawa has completed Lab 1 and Lab 2, When the completion state of Lab 3 becomes `complete` for her on `2027-03-04 14:12`, Then she is awarded the badge in the same queued job, `issued_at = 2027-03-04 14:12` (plus processing seconds).
3. Given Lab 3 has "on pass" with pass mark 50 and Rawa scores 42 (state `complete_fail`), Then she is not awarded the badge.
4. Given Lab 3 has only "on grade" (no "on pass") and Rawa scores 42 (state `complete_fail`), Then she is awarded the badge, because she met the teacher's condition (013 FR-012).
5. Given the badge is awarded to anyone, Then its criteria become locked: the criteria editor shows "Criteria are locked because 1 student has earned this badge. Duplicate the badge to change them."
6. Given Lab 3 is later regraded and Rawa's state changes to `incomplete`, Then her badge is NOT removed automatically; the recipients list shows a marker "Criteria no longer met" next to her name for the teacher.

### US-4 (P1) Award by hand
As a teacher, I want to award a badge to selected students so that I can recognise things the system cannot see.

Acceptance scenarios:
1. Given "Best project" has the criterion "Manual award by role: teacher", When I open Recipients > "Award", select Hevi and Karwan and press Award, Then both receive the badge, each award stores `source = manual`, `awarded_by` = me and `award_role = teacher`.
2. Given the criterion needs both teacher and assistant (method "All"), When only I (teacher) award Hevi, Then Hevi shows "1 of 2 roles have awarded" and is not yet issued; When the assistant Dilan also awards, Then Hevi is issued.
3. Given Karwan already has the badge, Then he is not offered in the "Award" list.
4. Given a student whose course membership is suspended, Then they are not offered in the "Award" list.

### US-5 (P1) Revoke an award
As a teacher, I want to revoke a badge given by mistake so that the record is correct.

Acceptance scenarios:
1. Given Karwan holds "Best project", When I press "Revoke", choose reason "Awarded in error" and add note "Wrong student selected", Then the award gets `revoked_at`, `revoked_by` and the reason, it disappears from Karwan's "My badges", and he receives `badge.revoked` in-app.
2. Given the award was revoked, When anyone opens its verification page, Then it shows "This badge was revoked on 05/03/2027" and the hosted assertion JSON returns HTTP 410 with `"revoked": true` and `"revocationReason": "Awarded in error"`.
3. Given the badge awards automatically and Karwan still meets the criteria, When I revoke, Then he is not re-awarded automatically; the award form offers "Award again" for him explicitly.
4. Given an award earned automatically from criteria, When I revoke it, Then revocation works the same way (not only for manual awards).

### US-6 (P1) My badges and public page
As a student, I want to see and share my badges so that employers can trust them.

Acceptance scenarios:
1. Given Hevi holds 3 badges, When she opens Profile > My badges, Then she sees each badge image, name, issuer, course, issue date and expiry, newest first, with a search box.
2. Given she presses "Share" on "Python Basics", Then she gets the public URL `https://kani.uoz.edu.krd/badges/a/01JQ4Z6Y8K3M2N5P7R9S0T1V2W` and buttons "Copy link", "Add to LinkedIn profile", "Download image (PNG with badge data)".
3. Given she sets the badge to "Private", When a guest opens the public URL, Then the page shows only "This badge is private" (HTTP 200, no name of the earner), and the assertion JSON is still served so already-shared backpack copies keep verifying (Open Badges requires hosted assertions to stay available).
4. Given a guest opens a public badge page, Then it shows the badge image, name, description, criteria narrative, issuer, earner display name (Latin form in `en` and `kmr`, Arabic-script form otherwise), issue date, expiry, and "Verified: issued by University of Zakho via Kani".

### US-7 (P2) Expiry
As a registrar, I want first-aid or lab-safety badges to expire after a period so that students renew them.

Acceptance scenarios:
1. Given site badge "Lab safety" has expiry "365 days after issue", When Hevi is awarded on `2027-03-01 10:00`, Then her award has `expires_at = 2028-02-29 10:00` Asia/Baghdad (365 days; 2028 is a leap year).
2. Given the expiry mode is "fixed date 2027-06-30", When she is awarded on `2027-03-01`, Then `expires_at = 2027-06-30 23:59:59` in the site time zone.
3. Given today is after `expires_at`, Then her badge page shows "Expired on 30/06/2027" and the assertion keeps `expires` set; the badge stays in "My badges" under "Expired".
4. Given a fixed expiry date in the past, When I save, Then I see "The expiry date must be in the future".
5. Given 30 days before expiry, Then Hevi receives `badge.expiring_soon` (in-app, email) once.

### US-8 (P2) Site badges for a set of courses
As a registrar, I want a site badge for students who pass all four first-year programming courses so that the department can recognise a track.

Acceptance scenarios:
1. Given site badge "Programming track" with criterion "Pass all of: CS101, CS102, CS201, CS202", When Hevi's finalised result (041) is a pass in all four, Then she is awarded the badge.
2. Given the criterion is "Earn all of these badges: Python Basics (CS201), Web Basics (CS202)", When Hevi earns the second one, Then the site badge is awarded in the same job.
3. Given a criterion "Course grade at least 70%" on CS201, Then the value used is the course total `official_percent` with `audience = student` (released items only) from 040, not the staff running total.

### US-9 (P2) Award message and creator notices
As a teacher, I want to customise the award message so that students know why they earned it.

Acceptance scenarios:
1. Given I set the message "Well done {first_name}, you earned {badge_name}! {badge_link}", When Hevi is awarded, Then her email and in-app text replace the placeholders; unknown placeholders such as `{grade}` are rejected on save with "Unknown placeholder {grade}".
2. Given "Notify me" is set to "Daily summary", When 12 students earn the badge on one day, Then I receive one `badge.awarded_creator` digest email at my digest hour listing 12 names, not 12 emails.

### US-10 (P2) Duplicate, deactivate and archive
As a teacher, I want to change a locked badge safely so that existing awards keep their meaning.

Acceptance scenarios:
1. Given locked badge "Python Basics" with 40 awards, When I press "Duplicate", Then a new `draft` badge "Copy of Python Basics" is created with the same details, image and criteria, and no awards.
2. Given I press "Deactivate", Then status becomes `paused`, no new awards happen, existing awards stay valid and verifiable.
3. Given I press "Archive", Then the badge is hidden from course and site lists, awards stay valid and verifiable, and students still see it in "My badges".
4. Given a badge with awards, Then there is no "Delete" button; a draft badge with no awards can be deleted.

### US-11 (P2) Open Badges 2.0 data and baked image
As a student, I want my downloaded badge image to carry its proof so that any Open Badges verifier accepts it.

Acceptance scenarios:
1. Given Hevi downloads "Python Basics", Then the PNG contains an `iTXt` chunk with keyword `openbadges` whose text is the hosted assertion URL `https://kani.uoz.edu.krd/badges/a/01JQ4Z6Y8K3M2N5P7R9S0T1V2W.json`.
2. Given a verifier fetches that URL, Then it receives `application/ld+json` with `@context` `https://w3id.org/openbadges/v2`, `type` `Assertion`, `recipient` `{type: email, hashed: true, salt, identity: "sha256$..."}`, `verify` `{type: hosted, url}`, `issuedOn` in ISO 8601 UTC, `badge` (URL of the BadgeClass JSON) and `expires` when set.
3. Given Hevi changes her email after the award, Then the assertion still verifies against the email she had when the badge was issued (the identity hash is stored at issue time).
4. Given Karwan has no email address, Then the recipient is `{type: url, hashed: true, identity: "sha256$..." }` of his Kani profile URL.

### US-12 (P3) Open Badges 3.0 credential
As a student, I want an Open Badges 3.0 credential so that wallets that support Verifiable Credentials accept my badge.

Acceptance scenarios:
1. Given Hevi presses "Download credential (Open Badges 3.0)", Then she receives a `.jwt` file containing a VC-JWT signed with the university's Ed25519 key, whose payload `vc` has `type ["VerifiableCredential","OpenBadgeCredential"]`, `issuer.id` `https://kani.uoz.edu.krd/badges/issuer`, `credentialSubject.achievement` with the badge name, description, criteria narrative and image, `validFrom` = issue time and `validUntil` = expiry when set.
2. Given the award is revoked, Then the status list at `credentialStatus.statusListCredential` marks its index as revoked within 5 minutes.

### US-13 (P3) Push to a backpack
As a student, I want to send a badge to my backpack (for example Canvas Credentials) so that I keep all my badges together.

Acceptance scenarios:
1. Given the site admin configured one backpack provider with Open Badges 2.1 API and OAuth 2.0 client credentials, When Hevi presses "Connect backpack" and signs in there, Then Kani stores her tokens encrypted.
2. Given she presses "Send to backpack" on "Python Basics", Then Kani posts the assertion to the provider's `/assertions` endpoint and shows "Added to your backpack", or "Your backpack refused the badge: {provider message}" on failure.

## 4. Functional requirements

### 4.1 Enabling and settings

- FR-001 Badges MUST be off by default and turned on by the site setting `badges.enabled`. When off, all badge screens return 404, criteria review jobs do not run, and existing public verification URLs and assertion JSON MUST still be served (awards already shared must not break).
  - Moodle: `$CFG->enablebadges`; `badges/json/assertion.php` throws `badgesdisabled` when badges are disabled, so every shared badge stops verifying. Kani differs: verification survives turning the feature off.
- FR-002 Course badges MUST be allowed only when `badges.allow_course_badges` is true (default true).
  - Moodle: `badges_allowcoursebadges` default 1 (`public/admin/settings/badges.php`).
- FR-003 Site settings MUST include `badges.issuer_name` (default: the university name from 061), `badges.issuer_email` (required before any badge can be activated), `badges.issuer_url` (default the site URL), `badges.max_image_bytes` (default 1,048,576), `badges.default_visibility` (`public` default).
  - Moodle: `badges_defaultissuername`, `badges_defaultissuercontact`; image limit `maxbytes 262144` (256 KB) in `public/badges/classes/form/badge.php`. Kani differs: 1 MB, because phone photos are larger and Kani resizes them.

### 4.2 Badge definition

- FR-004 A badge MUST have: scope (`site` or `course`), course (for course scope), name (1 to 255 characters), description (1 to 1,000 characters, plain text), criteria narrative (optional Markdown, at most 5,000 characters, generated from criteria when empty), image, optional image caption (at most 255), issuer name, issuer email, issuer URL, optional version label (at most 50), language (one of the 5 locales), tags (at most 10, each at most 50 characters).
  - Moodle: `public/badges/classes/form/badge.php` (name max 1,333, description `PARAM_NOTAGS` required, image required, `imagecaption`, `version`, `language`, tags; issuer name required, contact must be an email, `issuerurl` hidden from the site URL).
- FR-005 The uploaded image MUST be PNG, JPEG, WebP or SVG (SVG rasterised server-side), at most `badges.max_image_bytes`. Kani MUST store it as PNG at 512, 100 and 35 pixels (centre-cropped square) in the files store (011) and use the 512 pixel version for baking.
  - Moodle: `badges_process_badge_image()` calls `process_new_icon()` which makes `f1` (100), `f2` (35) and `f3` (512) PNGs; baking uses `f3.png` (`badges_bake()` in `public/lib/badgeslib.php`).
- FR-006 Name and description MUST be stored as written (one language per badge, declared by `language`); they are not translated by Kani.
- FR-007 Saving a fixed expiry date MUST fail when the date is not in the future; saving a relative expiry MUST require 1 to 3,650 days.
  - Moodle: `form\badge::validation()` (`error:invalidexpiredate`, `error:invalidexpireperiod`); relative period in seconds (`expireperiod`).

### 4.3 Status and locking

- FR-008 A badge MUST have status `draft`, `active`, `paused` or `archived`, following the state machine in section 5.1. Only `active` badges can be earned or awarded.
  - Moodle: `BADGE_STATUS_INACTIVE` 0, `ACTIVE` 1, `INACTIVE_LOCKED` 2, `ACTIVE_LOCKED` 3, `ARCHIVED` 4 (`public/lib/badgeslib.php`); `badge::is_active()`. Kani differs: "locked" is a separate `criteria_locked_at` timestamp, not two extra statuses.
- FR-009 The first award of a badge MUST set `criteria_locked_at`. After that, criteria MUST NOT be added, changed or removed; the expiry rule MUST NOT change; details (name, description, image, caption, narrative, tags, message) MAY change and each change MUST create a new badge version (FR-031), so existing awards keep showing the version they were issued with.
  - Moodle: `badge::issue()` sets `BADGE_STATUS_ACTIVE_LOCKED` on first award; `award_criteria::config_form_criteria()` hides edit actions when locked; details remain editable and every existing assertion silently shows the new name and image. Kani differs: awards point to a version.
- FR-010 A badge with at least one award (revoked included) MUST NOT be deleted, only archived. A `draft` badge with no awards MAY be deleted.
  - Moodle: `badge::delete($archive = true)` archives by default; full delete removes every `badge_issued` row and baked image, breaking all shared assertions.
- FR-011 "Duplicate" MUST copy details, image, criteria (with targets), message settings and tags into a new `draft` badge named "Copy of {name}" in the same scope, without awards.
  - Moodle: `badge::make_clone()` (status inactive, name `copyof`, copies tags, image and criteria).
- FR-012 Archiving a badge MUST hide it from lists for staff and students who have not earned it, keep all awards verifiable, and stop criteria review.

### 4.4 Criteria

- FR-013 Criterion types and where they are allowed:

| Type | Course badge | Site badge | Parameters |
| --- | --- | --- | --- |
| `manual` | yes | yes | roles allowed to award: course badges `teacher`, `assistant`; site badges `site_admin`, `registrar`; method `all` or `any` |
| `activity_completion` | yes | no | 1 to 50 content items of the course with completion tracking; optional "completed by" date per item; method |
| `course_progress` | yes | no | course progress (013) = 100% |
| `course_grade` | yes | no | minimum course total percent (0 to 100, 2 decimals); optional "by" date |
| `courses` | no | yes | 1 to 30 courses; per course: "finalised pass" (041) or "course total at least X%"; method |
| `badges` | yes (badges of the same course or site badges) | yes | 1 to 20 other active or archived badges; method |
| `competency` | yes | yes | needs spec 112: competencies that must be rated proficient; method |

  - Moodle: `BADGE_CRITERIA_TYPE_*` (`public/badges/criteria/award_criteria.php`): overall 0, activity 1, manual 2, social 3 (unused), course 4, courseset 5, profile 6, badge 7, cohort 8, competency 9; `badge::get_accepted_criteria()` allows course badges overall, manual, course, badge, activity, competency and site badges overall, manual, courseset, badge, profile, cohort, competency. Kani differs: no `profile` (profile completion is not meaningful for SIS-made accounts) and no `cohort` (Kani has no cohorts in v1); `course_progress` replaces Moodle's course completion, which Kani does not have (013 out of scope).
- FR-014 A badge MUST have at most one criterion of each type, and an overall aggregation `all` (default) or `any` across its criteria.
  - Moodle: `badge_criteria` holds one row per type per badge (`get_criteria()` indexes by `criteriatype`); the overall criterion row's `method` holds the aggregation; `award_criteria::save()` defaults to ALL while the constructor defaults to ANY.
- FR-015 Each criterion with several targets MUST have its own method `all` (default) or `any`.
- FR-016 `activity_completion` MUST count completion states `complete` and `complete_pass` always, and `complete_fail` only when the item does not have "on pass" set (013). A "completed by" date MUST compare against the completion row's `completed_at`.
  - Moodle: `award_criteria_activity::review()` uses `[COMPLETE, COMPLETE_PASS]` when `passgrade` is set, else also `COMPLETE_FAIL`; compares `bydate` with `course_modules_completion.timemodified` (the last change, not the completion time). Kani differs: uses `completed_at`, so a later unrelated update does not push the date past the limit.
- FR-017 `activity_completion`, `course_progress` and `course_grade` MUST NOT award before the course start date (`courses.starts_at`).
  - Moodle: `award_criteria_activity::review()` and `award_criteria_course::review()` return false when `course->startdate > time()`.
- FR-018 `course_grade` MUST read `grade_results.official_percent` for the course root category with `audience = 'student'` (released items only) and compare with `>=` after the 040 rounding rule. A student with no result does not meet it.
  - Moodle: `award_criteria_course::review()` compares `grade_get_course_grade()->grade` (raw points, not percent) with `$param['grade']`, and only after `is_course_complete()`.
- FR-019 `courses` with "finalised pass" MUST read the finalised result of 041 for each course; a course that is not finalised does not count yet.
- FR-020 `manual` MUST be met when the roles listed have awarded the student per the method (any one role, or every listed role). The awarder's role is their role in the course (course badges) or their staff role (site badges) at the moment of awarding.
  - Moodle: `award_criteria_manual::review()` looks up `badge_manual_award` rows by `issuerrole`; `award_manager::process_manual_award()` inserts them; a user with several roles chooses one on `award.php`.
- FR-021 Only students with an active `student` membership (003) in the course MAY earn or be awarded a course badge; any active account MAY earn a site badge, except that `manual` site badges list only accounts with status `active`.
  - Moodle: course review uses `get_enrolled_sql($context, 'moodle/badges:earnbadge', 0, true)` (active enrolments with the capability, which `user` archetype has, so teachers can earn course badges). Kani differs: staff do not earn course badges.

### 4.5 Review and issuing

- FR-022 Criteria review MUST be event-driven: Actions in other specs fire events, and listeners queue `ReviewBadgeCriteriaForUser(user, badge)` jobs on the `badges` queue for each active badge whose criteria reference the changed object. Events: `ItemCompletionChanged` (013), `CourseProgressChanged` (013), `GradebookResultsRecomputed` (040, per changed student), `CourseResultFinalised` (041), `BadgeAwarded` (this spec), `BadgeManualAwardRecorded` (this spec), `UserCompetencyRated` (112).
  - Moodle: `core_badges\event\observer` handles `course_module_completion_updated`, `course_completed`, `badge_awarded`, `cohort_member_added`, `competency_evidence_created`, `user_updated`, looking up `badge_criteria_param` by name strings such as `module_123`.
- FR-023 Activating a badge MUST queue a full review job (`ReviewBadgeCriteria(badge)`) that finds every eligible user who meets the criteria using set-based SQL (one query per criterion type, then intersection or union per the overall aggregation), in chunks of 500 users.
  - Moodle: `badge::review_all_criteria()` raises time and memory limits and loops users per criterion in PHP; `badges_cron_task` queues an adhoc review for every active badge every 5 minutes (`public/lib/db/tasks.php` `*/5`). Kani differs: no periodic full sweep; a nightly safety sweep (FR-024) only.
- FR-024 A nightly job (02:30 site time) MUST re-run the full review for active badges whose criteria include `course_grade`, `course_progress` or `courses`, to catch missed events.
- FR-025 Issuing MUST be idempotent: a unique index on (`badge_id`, `user_id`) where `revoked_at IS NULL` prevents duplicates; a job that finds an existing current award does nothing.
- FR-026 An award MUST store: a public id (ULID, 26 characters, used in URLs), the badge version at issue time, `issued_at`, `expires_at` (from FR-029), `source` (`criteria` or `manual`), `awarded_by` (manual), the recipient identity type, salt and SHA-256 hash (FR-033), and visibility from the user's default (FR-040).
  - Moodle: `badge::issue()` stores `uniquehash = sha1(rand() . $userid . $this->id . $now)` (40 hex characters from a non-cryptographic `rand()`), `dateissued`, `dateexpire`, `visible` from preference `badgeprivacysetting` (default 1). Kani differs: ULID from a cryptographic random source.
- FR-027 Once issued, an award MUST NOT be removed automatically when the criteria stop being met (grade changed, completion reset, enrolment ended). The recipients list MUST show "Criteria no longer met" for such awards, computed on display.
  - Moodle: same behaviour: nothing re-checks issued badges; `process_criteria_completion()` returns early when `is_issued()`.
- FR-028 After issuing, Kani MUST: write the award and the met criteria in one transaction, fire `BadgeAwarded`, send `badge.awarded` to the recipient, handle the creator notice (FR-037), and render the baked PNG lazily on first download (not in the issuing transaction).
  - Moodle: `badge::issue()` bakes the image synchronously (`badges_bake()`) and sends the message in the same request.

### 4.6 Expiry

- FR-029 `expires_at` MUST be: null for `never`; the fixed date at 23:59:59 in the site time zone for `fixed_date`; `issued_at + N days` (calendar days in the site time zone, same local time) for `after_period`.
  - Moodle: `badge::calculate_expiry()` returns `expiredate` if set, else `timestamp + expireperiod` (seconds).
- FR-030 A daily job MUST send `badge.expiring_soon` 30 days before `expires_at` (dedupe key `badge_expiring:{award_id}`), and nothing at expiry itself. Expired awards stay listed under "Expired".

### 4.7 Versions and verification

- FR-031 Every activation and every detail change after locking MUST create an immutable `badge_versions` row holding the BadgeClass snapshot (name, description, criteria narrative, image hash, issuer, tags, language, version label). Hosted BadgeClass JSON MUST be served per version at `/badges/v/{version_public_id}.json`.
- FR-032 Kani MUST serve, without session or cookies: the public page `/badges/a/{award_public_id}`, the assertion `/badges/a/{award_public_id}.json`, the BadgeClass `/badges/v/{version_public_id}.json`, the issuer profile `/badges/issuer.json` and the image `/badges/v/{version_public_id}.png`. Responses MUST carry `Cache-Control: public, max-age=300` except revoked assertions.
  - Moodle: `public/badges/json/assertion.php`, `badge_json.php`, `issuer_json.php` define `NO_MOODLE_COOKIES`.
- FR-033 The recipient MUST be hashed at issue time: identity type `email` when the account has an email, else `url` (the account's public profile URL); salt = 16 random bytes hex per award; identity = `sha256$` + hex(SHA-256(identity value + salt)). The stored hash MUST NOT change when the user later changes their email.
  - Moodle: `local\backpack\ob\v2p0\recipient_exporter::export()` hashes the user's current email with the single site salt `badges_badgesalt` on every request, so an email change breaks verification of every badge the user already shared.
- FR-034 A revoked award's assertion MUST return HTTP 410 with `{"@context": "https://w3id.org/openbadges/v2", "id": ..., "type": "Assertion", "revoked": true, "revocationReason": ...}`. An unknown id MUST return HTTP 404.
  - Moodle: `ob_factory::create_assertion_exporter_from_hash()` returns `revoked_assertion_exporter` for any hash that is not in `badge_issued`, so random or mistyped hashes are reported as "revoked" with 410; revocation itself deletes the `badge_issued` row (`award_manager::process_manual_revoke()`), so no reason or date survives.
- FR-035 Baked PNGs MUST contain one `iTXt` chunk with keyword `openbadges` holding the hosted assertion URL (Open Badges 2.0 baking), placed before `IEND`, and MUST be regenerated if the badge version image changes (keyed by award id and version id).
  - Moodle: `badges_bake()` adds the full assertion JSON (not the URL) to an `iTXt` chunk via `png_metadata_handler::add_chunks()`, only if no `openbadges` chunk exists.

### 4.8 Manual awards and revocation

- FR-036 The award screen MUST list eligible recipients (FR-021) who do not hold a current award, searchable by name and student number, with group filter, 50 per page, multi-select. Each award MUST record the awarder and their role; when the criterion needs several roles, partial awards MUST be shown as "1 of 2 roles have awarded".
  - Moodle: `public/badges/award.php` with `potential_award_selector` and `existing_award_selector`.
- FR-037 Revocation MUST be allowed for any current award (manual or criteria), by holders of `badges.revoke` in scope, with a required reason from (`awarded_in_error`, `misconduct`, `criteria_changed`, `requested_by_recipient`, `other`) and an optional note (at most 500 characters, staff-only). It MUST set `revoked_at`, `revoked_by`, `revocation_reason`, `revocation_note`; delete pending manual role awards for that badge and user; fire `BadgeRevoked`; and notify the recipient (`badge.revoked`, in-app and email, reason shown, note not shown).
  - Moodle: `award_manager::process_manual_revoke()` requires a `badge_manual_award` row (criteria-earned badges cannot be revoked: `error:badgenotfound`), then deletes both rows; capability `moodle/badges:revokebadge` (manager, teacher, editingteacher). No notification to the student.
- FR-038 After revocation the student MUST NOT be re-awarded automatically by criteria review; a staff member MAY award again explicitly, which creates a new award row with a new public id.

### 4.9 Messages and notices

- FR-039 Each badge MUST have an award message subject (at most 255) and body (at most 2,000, plain text with line breaks) with placeholders `{first_name}`, `{full_name}`, `{badge_name}`, `{badge_link}`, `{course_name}`, `{issuer_name}`; unknown placeholders MUST be rejected on save. Default texts come from lang strings in the recipient's locale when the teacher leaves them empty.
  - Moodle: `badge_message_from_template()` replaces `%badgename%`, `%username%`, `%badgelink%` and user name placeholders with plain `str_replace`; unknown placeholders stay in the text.
- FR-040 Each user MUST have `default_badge_visibility` (`public` or `private`, default from `badges.default_visibility`) applied to new awards, and MAY change visibility per award.
  - Moodle: user preference `badgeprivacysetting` (default 1 = public) copied to `badge_issued.visible`.
- FR-041 The badge creator notice MUST be one of `never` (default), `each` (in-app per award) or `daily` (a 050 digestible type `badge.awarded_creator`, grouped into the creator's daily digest).
  - Moodle: `notification` 0 never, 1 always, 2 daily, 3 weekly, 4 monthly; `badges_message_task` every 5 minutes sends digests when `nextcron` has passed (`badges_calculate_message_schedule()`). Kani differs: reuses the 050 daily digest; weekly and monthly dropped.
- FR-042 The award email MAY attach the baked PNG when the badge's `attach_image` is on (default on) and the file is at most 1 MB.

### 4.10 Open Badges 3.0 (P3)

- FR-043 Kani SHOULD issue Open Badges 3.0 credentials as VC-JWT (`alg: EdDSA`) signed with a per-university Ed25519 key generated by `kani:badges:keys` and stored encrypted (061); the issuer profile MUST publish the public key as a JWK in `/badges/issuer.json` (`verificationMethod`).
  - Moodle: 5.2 added `core_badges\achievement_credential` ("assertion, also known as achievement credential from OBv3.0 onwards") but 5.3.2 has exporters only for `v2p0` and `v2p1` (`public/badges/classes/local/backpack/ob/`); `helper::convert_apiversion('3.0')` returns `v3p0` for which no exporter class exists. There is no OB 3.0 signing in core.
- FR-044 Revocation for OB 3.0 SHOULD use a status list credential (`1EdTechRevocationList`) at `/badges/status/1.jwt`, one bit per award (`status_index` assigned at issue), regenerated within 5 minutes of a revocation.

### 4.11 Backpacks (P3)

- FR-045 Site admins MAY configure exactly one backpack provider (name, API base URL, Open Badges version `2.1`, OAuth 2.0 client id and secret stored encrypted). Users MAY connect one backpack; tokens MUST be stored encrypted and refreshed when expired; "Disconnect" deletes the tokens.
  - Moodle: `badge_external_backpack`, `badge_backpack` (with a plain `password` column), `badge_backpack_oauth2` (plain `token`, `refreshtoken`); `backpack_api2p1::put_assertions()`; default Badgr URL constants `BADGRIO_BACKPACKAPIURL`.
- FR-046 "Send to backpack" MUST POST the assertion to the provider and record the remote id; showing external badges from the backpack on the Kani profile is out of scope.

## 5. Business rules and calculations

### 5.1 Badge status

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> active: activate (criteria present, issuer email set)
    active --> paused: deactivate
    paused --> active: activate
    draft --> [*]: delete (no awards)
    active --> archived: archive
    paused --> archived: archive
    draft --> archived: archive
    archived --> paused: restore
```

`criteria_locked_at` is set on the first award, in any status that allows awards (only `active`). A badge in `draft` never has awards.

### 5.2 Award status (derived, per award)

| Status | Condition |
| --- | --- |
| `revoked` | `revoked_at IS NOT NULL` |
| `expired` | not revoked and `expires_at IS NOT NULL` and `expires_at <= now` |
| `valid` | otherwise |

### 5.3 Criteria evaluation

```
met(criterion, user) =
  method = all: every target satisfied
  method = any: at least one target satisfied

eligible(badge, user) =
  course badge: active student membership in badge.course and now >= course.starts_at (for completion and grade types)
  site badge: users.status = 'active'

earned(badge, user) =
  eligible and no current award and no revoked award since the last explicit re-award
  and (aggregation = all: every criterion met; any: at least one met)
```

Target satisfaction:

| Type | Satisfied when |
| --- | --- |
| `activity_completion` | completion state in (`complete`, `complete_pass`) or (`complete_fail` and the item lacks "on pass"); and (`by_date` is null or `completed_at <= by_date`) |
| `course_progress` | `progress(user, course) = 100` (013 FR-020) |
| `course_grade` | `official_percent >= min_percent` (student audience) and (`by_date` is null or `results_computed_at <= by_date`) |
| `courses` | `finalised_pass`: the 041 finalised result `is_pass = true`; or `min_percent`: student-audience `official_percent >= min_percent` |
| `badges` | the user holds a current (not revoked) award of the target badge; expired awards count |
| `manual` | an award row exists from a person acting in the listed role |
| `competency` | the user's competency is rated proficient (112) |

### 5.4 Expiry examples (site time zone Asia/Baghdad)

| Rule | Issued | expires_at |
| --- | --- | --- |
| `after_period` 365 days | 2027-03-01 10:00 | 2028-02-29 10:00 |
| `after_period` 30 days | 2027-01-31 23:30 | 2027-03-02 23:30 |
| `fixed_date` 2027-06-30 | any day before | 2027-06-30 23:59:59 |

### 5.5 Limits and defaults

| Item | Value |
| --- | --- |
| Badges per course | at most 50 non-archived |
| Targets per criterion | activity 50, courses 30, badges 20, competencies 50 |
| Manual award batch | at most 200 recipients per action |
| Award public id | ULID, 26 characters Crockford base32 |
| Review job chunk | 500 users |
| Expiring-soon lead | 30 days |

## 6. Permissions

New abilities added to 002's `Ability` enum: `badges.view`, `badges.manage_course`, `badges.manage_site`, `badges.award`, `badges.revoke`, `badges.view_recipients`, `badges.configure`.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Configure badges settings, issuer, keys, backpack provider | site_admin | site |
| Create, edit, activate, pause, archive, duplicate site badges | site_admin, registrar | site |
| Create, edit, activate, pause, archive, duplicate course badges | teacher; site_admin | course |
| Award or revoke site badges | site_admin, registrar | site |
| Award or revoke course badges | teacher; assistant when listed as awarder role and `assistants_can_grade` is on (own groups when limited); site_admin | course |
| View course badges list | every course member; org_manager, org_viewer (subtree); registrar | course |
| View recipients of a course badge | teacher, assistant (own groups when limited), viewer (identities per switch), org_manager, org_viewer, registrar, site_admin | course |
| View own badges, set visibility, download, share, push to backpack | every signed-in user | own |
| View a public badge page or JSON | anyone, including not signed in | public URL |

Moodle: `moodle/badges:createbadge`, `configuredetails`, `configurecriteria`, `configuremessages`, `deletebadge` (manager, editingteacher); `awardbadge`, `revokebadge`, `viewawarded` (manager, teacher, editingteacher); `earnbadge`, `viewbadges` (user) (`public/lib/db/access.php`).

## 7. Data model

All tables in the university's own database. No `university_id`.

### 7.1 `badges`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| scope | text NOT NULL | CHECK in (`site`, `course`) |
| course_id | bigint NULL FK `courses(id)` ON DELETE SET NULL | CHECK `scope = 'site' OR course_id IS NOT NULL OR archived_at IS NOT NULL` (a purged course leaves an archived badge) |
| course_code_snapshot | text NULL | copied at creation, shown when the course is gone |
| name | text NOT NULL | CHECK `char_length(name) BETWEEN 1 AND 255` |
| description | text NOT NULL | CHECK `char_length(description) BETWEEN 1 AND 1000` |
| criteria_narrative | text NULL | at most 5,000 |
| image_file_id | uuid NOT NULL FK `files(id)` ON DELETE RESTRICT | 512 pixel PNG |
| image_caption | text NULL | |
| issuer_name | text NOT NULL | |
| issuer_email | citext NOT NULL | |
| issuer_url | text NOT NULL | CHECK `issuer_url ~* '^https://'` |
| version_label | text NULL | |
| language | text NOT NULL | CHECK in (`ckb`, `kmr-Arab`, `kmr`, `ar`, `en`) |
| status | text NOT NULL DEFAULT 'draft' | CHECK in (`draft`, `active`, `paused`, `archived`) |
| criteria_aggregation | text NOT NULL DEFAULT 'all' | CHECK in (`all`, `any`) |
| expiry_mode | text NOT NULL DEFAULT 'never' | CHECK in (`never`, `fixed_date`, `after_period`) |
| expires_on | date NULL | CHECK `(expiry_mode = 'fixed_date') = (expires_on IS NOT NULL)` |
| expiry_days | integer NULL | CHECK `(expiry_mode = 'after_period') = (expiry_days IS NOT NULL)`; CHECK `expiry_days BETWEEN 1 AND 3650` |
| message_subject | text NULL | |
| message_body | text NULL | |
| attach_image | boolean NOT NULL DEFAULT true | |
| creator_notice | text NOT NULL DEFAULT 'never' | CHECK in (`never`, `each`, `daily`) |
| criteria_locked_at | timestamptz NULL | |
| current_version_id | bigint NULL FK `badge_versions(id)` ON DELETE RESTRICT | added after `badge_versions` |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| updated_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |
| archived_at | timestamptz NULL | CHECK `(status = 'archived') = (archived_at IS NOT NULL)` |

Indexes: (`course_id`, `status`); (`scope`, `status`) WHERE `scope = 'site'`.

### 7.2 `badge_tags`

| Column | Type | Rules |
| --- | --- | --- |
| badge_id | bigint FK `badges(id)` ON DELETE CASCADE | |
| tag | text NOT NULL | CHECK `char_length(tag) BETWEEN 1 AND 50` |
| PK | (`badge_id`, `tag`) | |

### 7.3 `badge_versions`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| public_id | char(26) NOT NULL UNIQUE | ULID |
| badge_id | bigint NOT NULL FK `badges(id)` ON DELETE RESTRICT | |
| version_no | integer NOT NULL | UNIQUE (`badge_id`, `version_no`) |
| badge_class | jsonb NOT NULL | immutable OB BadgeClass snapshot; JSONB justified: published verbatim to verifiers, never queried by field |
| image_file_id | uuid NOT NULL FK `files(id)` ON DELETE RESTRICT | |
| created_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at | timestamptz NOT NULL | |

Rows are never updated (application role has no UPDATE grant on this table).

### 7.4 `badge_criteria`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| badge_id | bigint NOT NULL FK `badges(id)` ON DELETE CASCADE | |
| type | text NOT NULL | CHECK in (`manual`, `activity_completion`, `course_progress`, `course_grade`, `courses`, `badges`, `competency`) |
| method | text NOT NULL DEFAULT 'all' | CHECK in (`all`, `any`) |
| description | text NULL | at most 1,000 |
| created_at, updated_at | timestamptz NOT NULL | |

UNIQUE (`badge_id`, `type`).

### 7.5 `badge_criterion_targets`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| criterion_id | bigint NOT NULL FK `badge_criteria(id)` ON DELETE CASCADE | |
| content_item_id | bigint NULL FK `content_items(id)` ON DELETE RESTRICT | `activity_completion` |
| course_id | bigint NULL FK `courses(id)` ON DELETE RESTRICT | `courses`, `course_grade` |
| required_badge_id | bigint NULL FK `badges(id)` ON DELETE RESTRICT | `badges` |
| competency_id | bigint NULL | FK `competencies(id)` ON DELETE RESTRICT added by 112 |
| award_role | text NULL | CHECK in (`teacher`, `assistant`, `site_admin`, `registrar`) |
| course_rule | text NULL | CHECK in (`finalised_pass`, `min_percent`) |
| min_percent | numeric(7,4) NULL | CHECK `min_percent BETWEEN 0 AND 100` |
| by_date | timestamptz NULL | |

CHECK `num_nonnulls(content_item_id, course_id, required_badge_id, competency_id, award_role) <= 1` (none for `course_progress`); type-specific shape validated by the `BadgeCriterionData` DTO and a constraint trigger. Indexes on each FK column (reverse lookup "which badges use Lab 3").

Kani differs: Moodle stores targets as name/value strings (`badge_criteria_param.name = 'module_123'`) with no FK, so deleting an activity leaves dangling criteria. Here deleting a referenced item is refused while the badge is not archived (the item delete Action in 011 shows "Used by badge Python Basics").

### 7.6 `badge_awards`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| public_id | char(26) NOT NULL UNIQUE | ULID |
| badge_id | bigint NOT NULL FK `badges(id)` ON DELETE RESTRICT | |
| badge_version_id | bigint NOT NULL FK `badge_versions(id)` ON DELETE RESTRICT | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | users are archived, not deleted (001) |
| source | text NOT NULL | CHECK in (`criteria`, `manual`) |
| awarded_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| issued_at | timestamptz NOT NULL | |
| expires_at | timestamptz NULL | |
| recipient_type | text NOT NULL | CHECK in (`email`, `url`) |
| recipient_salt | char(32) NOT NULL | |
| recipient_hash | char(64) NOT NULL | hex SHA-256 |
| visibility | text NOT NULL | CHECK in (`public`, `private`) |
| status_index | integer NULL UNIQUE | OB 3.0 status list bit (P3) |
| revoked_at | timestamptz NULL | |
| revoked_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| revocation_reason | text NULL | CHECK in (`awarded_in_error`, `misconduct`, `criteria_changed`, `requested_by_recipient`, `other`); CHECK `(revoked_at IS NULL) = (revocation_reason IS NULL)` |
| revocation_note | text NULL | at most 500 |
| created_at | timestamptz NOT NULL | |

Indexes: UNIQUE (`badge_id`, `user_id`) WHERE `revoked_at IS NULL`; (`user_id`, `issued_at` DESC); (`badge_id`, `issued_at` DESC); (`expires_at`) WHERE `revoked_at IS NULL AND expires_at IS NOT NULL`.

### 7.7 `badge_award_criteria_met`

| Column | Type | Rules |
| --- | --- | --- |
| award_id | bigint FK `badge_awards(id)` ON DELETE CASCADE | |
| criterion_id | bigint FK `badge_criteria(id)` ON DELETE RESTRICT | |
| met_at | timestamptz NOT NULL | |
| PK | (`award_id`, `criterion_id`) | |

### 7.8 `badge_manual_role_awards` (pending and recorded role awards)

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| badge_id | bigint NOT NULL FK `badges(id)` ON DELETE CASCADE | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | recipient |
| awarded_by | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | |
| award_role | text NOT NULL | CHECK in (`teacher`, `assistant`, `site_admin`, `registrar`) |
| award_id | bigint NULL FK `badge_awards(id)` ON DELETE SET NULL | set when the award is issued |
| created_at | timestamptz NOT NULL | |

UNIQUE (`badge_id`, `user_id`, `award_role`) WHERE `award_id IS NULL`.

### 7.9 `user_badge_settings`, `badge_backpack_providers`, `badge_backpack_connections` (P3)

| Table | Columns |
| --- | --- |
| `user_badge_settings` | `user_id` bigint PK FK `users` ON DELETE CASCADE; `default_visibility` text NOT NULL CHECK in (`public`, `private`); `updated_at` |
| `badge_backpack_providers` | `id`; `name`; `api_base_url` (https); `ob_version` CHECK in (`2.1`); `client_id`; `client_secret` (encrypted cast); `enabled`; timestamps. At most one enabled row (partial unique index) |
| `badge_backpack_connections` | `user_id` PK FK `users` ON DELETE CASCADE; `provider_id` FK ON DELETE CASCADE; `access_token`, `refresh_token` (encrypted casts); `expires_at`; `remote_account` text; `connected_at` |
| `badge_backpack_pushes` | `award_id` FK ON DELETE CASCADE; `provider_id` FK ON DELETE CASCADE; `remote_id` text; `pushed_at`; PK (`award_id`, `provider_id`) |

### 7.10 Diagram

```mermaid
erDiagram
    courses ||--o{ badges : "course badges"
    badges ||--o{ badge_versions : "published as"
    badges ||--o{ badge_criteria : has
    badge_criteria ||--o{ badge_criterion_targets : targets
    content_items ||--o{ badge_criterion_targets : "activity target"
    badges ||--o{ badge_awards : awarded
    badge_versions ||--o{ badge_awards : "issued as"
    users ||--o{ badge_awards : earns
    badge_awards ||--o{ badge_award_criteria_met : "met"
    badges ||--o{ badge_manual_role_awards : "role awards"
    users ||--o| user_badge_settings : has
    badge_awards ||--o{ badge_backpack_pushes : "sent to"
```

### 7.11 Code shape

| Piece | Names |
| --- | --- |
| Actions | `CreateBadge`, `UpdateBadgeDetails`, `SaveBadgeCriteria`, `ActivateBadge`, `PauseBadge`, `ArchiveBadge`, `DuplicateBadge`, `DeleteDraftBadge`, `IssueBadge`, `RecordManualRoleAward`, `RevokeBadgeAward`, `SetAwardVisibility`, `PublishBadgeVersion`, `BakeBadgeImage`, `PushAwardToBackpack` |
| Evaluators | `CriterionEvaluator` interface with one class per type, each offering `isMetFor(User)` and `metUsersQuery(Badge): Builder` (set-based) |
| Jobs | `ReviewBadgeCriteria` (whole badge, chunked), `ReviewBadgeCriteriaForUser`, `SendBadgeExpiringNotices`, `RebuildBadgeStatusList` |
| Query builders | `BadgeQueryBuilder` (`forCourse()`, `active()`, `referencingItem()`), `BadgeAwardQueryBuilder` (`current()`, `forUser()`, `expiringBetween()`) |
| DTOs | `BadgeData`, `BadgeCriterionData`, `AwardData`, `OpenBadgesAssertionData`, `BadgeClassData`, `IssuerProfileData` |

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notified | Channel | Audit (060) |
| --- | --- | --- | --- |
| `BadgeCreated`, `BadgeDetailsUpdated` | nobody | none | `badge.created`, `badge.updated` (old and new fields), standard |
| `BadgeCriteriaSaved` | nobody | none | `badge.criteria_saved`, standard |
| `BadgeActivated`, `BadgePaused`, `BadgeArchived`, `BadgeDuplicated`, `BadgeDeleted` | nobody | none | yes, standard |
| `BadgeAwarded` | recipient (`badge.awarded`); creator per `creator_notice` (`badge.awarded_creator`) | recipient: in-app, email (On), push (On), WhatsApp X; creator: in-app, email digest | `badge.awarded` (badge, user, source, awarder), long retention |
| `BadgeManualRoleAwardRecorded` | nobody | none | `badge.role_award_recorded`, long |
| `BadgeRevoked` | recipient (`badge.revoked`) | in-app, email (On) | `badge.revoked` with reason and note, long |
| `BadgeAwardVisibilityChanged` | nobody | none | no (activity log only) |
| Expiry job | recipient (`badge.expiring_soon`) | in-app, email (On) | no |
| `BadgePushedToBackpack` | nobody | none | activity log |

New 050 notification types: `badge.awarded` (category `achievements`, normal, Email On, Push On, WhatsApp X, not digestible), `badge.awarded_creator` (achievements, low, Email On, Push Off, digestible), `badge.revoked` (achievements, normal, Email On, Push Off), `badge.expiring_soon` (achievements, low, Email On, Push Off, digestible).

Moodle: events `badge_created`, `badge_updated`, `badge_enabled`, `badge_disabled`, `badge_archived`, `badge_deleted`, `badge_duplicated`, `badge_awarded`, `badge_revoked`, `badge_criteria_created/updated/deleted`; message providers `badgerecipientnotice` (popup, email, airnotifier on) and `badgecreatornotice` (`public/lib/db/messages.php`).

## 9. Interface notes

- Course > Badges: list with image, name, status chip, recipients count; actions New, Duplicate, Activate or Pause, Archive. Badge page tabs: Overview, Criteria, Recipients, Message. Classic: tabs under the course header; Modern: card with segmented control and command palette entries "New badge" and "Award badge".
- Criteria editor: one card per criterion type with a plain-language sentence ("Complete all of: Lab 1, Lab 2"), a toggle for "All" or "Any", and a top-level "Earn when all criteria are met / any criterion is met". Locked state shows a lock icon and the "Duplicate" call to action.
- Award dialog: searchable list with checkboxes, group filter, count of selected; phone layout as full-screen sheet.
- My badges: grid of badge images (2 columns on phones), filter Valid, Expired; each card shows course code in `<bdi>`, issue date `05/03/2027` (Western digits), a public/private toggle and a share menu.
- Public page: light page in the design system (ivory paper, indigo ink), badge image 256 pixels, issuer block, verification line, "Revoked" or "Expired" banner in brick accent text with an icon (never colour alone; no yellow or green). Page language follows the viewer's browser language among the 5 locales, falling back to the badge language.
- RTL: logical properties; badge names render in the direction of their own text (`dir="auto"`); URLs and ids in `dir="ltr"` spans.
- Image upload shows a live square crop preview.

## 10. Performance and Octane notes

- Review jobs run on a dedicated `badges` queue, never on `exam`; `ReviewBadgeCriteria` uses one set-based query per criterion (for example completion: `SELECT user_id FROM content_item_completions WHERE content_item_id = ANY(?) AND state IN (...) GROUP BY user_id HAVING count(*) = ?`), then inserts awards in batches of 500 with `INSERT ... ON CONFLICT DO NOTHING`.
- Event listeners map an event to candidate badges with one indexed lookup on `badge_criterion_targets` (by `content_item_id` or `course_id`), cached per course in Redis (`badges:targets:course:{id}:v{n}`, bumped by `BadgeCriteriaSaved`, `BadgeActivated`, `BadgePaused`, `BadgeArchived`).
- A grade recompute for 300 students fires at most one `ReviewBadgeCriteriaForUser` per (badge, user), debounced 60 seconds with a Redis key.
- Public JSON endpoints: no session, served from Redis cache for 5 minutes (`badge:assertion:{public_id}:v{award_version}`), purged on revoke; rate limit 120 requests per minute per IP.
- My badges: one query with joins to versions and courses, keyset pagination by (`issued_at`, `id`).
- Baking happens on first download, stored in files (011) and reused; stateless `PngBaker` service.
- Octane: evaluators and bakers are stateless; the signing key is read per request from the encrypted settings cache, never kept in static properties.

## 11. Edge cases

- Activity used in criteria is deleted to the course bin: delete is refused while an active or paused badge references it (message names the badge); archived badges keep the reference to a soft-deleted item.
- Course copied (012): course badges are copied as `draft` with criteria remapped to the copied items; awards are never copied.
- Course archived: badges stay; no new awards because memberships are read-only; verification unaffected.
- Course purged after the bin period: `badges.course_id` becomes null, `course_code_snapshot` shows on the public page.
- Student unenrolled after earning: award remains valid.
- Account archived (001): awards remain verifiable; the public page shows the stored display name of the recipient at issue time if the account is anonymised (`recipient_name_snapshot` is not stored; the page shows "Recipient" only after anonymisation).
- Two jobs try to issue the same badge to the same user at the same moment: the partial unique index makes one insert win; the other does nothing.
- A badge with criterion `badges` referencing itself or forming a cycle (A needs B, B needs A): rejected on save with "Badges cannot depend on each other in a loop".
- Criterion `badges` referencing a badge that is later archived: awards of the archived badge still count.
- Grade released later than the `by_date`: `course_grade` with `by_date` uses `results_computed_at`; a student whose result arrives after the date does not earn the badge (shown in the teacher hint).
- Pass mark removed from an item used with "on pass": 013 treats any grade as pass; badges follow 013 states.
- Badges turned off while review jobs are queued: jobs exit without issuing.
- Badge image replaced after awards: a new version is published; existing awards keep the old image in JSON and baked PNG.
- Recipient sets badge private and a verifier fetches the JSON: JSON is served (required for verification); the HTML page hides details.
- Two awarders act in the same role on a "teacher and assistant" criterion: the second teacher award is a no-op with "Already awarded by a teacher".
- Clock: `issued_at` uses the application `Clock` service; tests freeze time.

## 12. Out of scope for this spec

| Item | Note |
| --- | --- |
| Endorsements, alignments, related badges (OB 2.0 extras) | Never, unless an accreditation body asks; Moodle `badge_endorsement`, `badge_alignment`, `badge_related` |
| Showing external backpack collections on the profile | Not planned (Moodle `badge_external`) |
| Profile completion and cohort criteria | Not planned (no cohorts) |
| Org unit badges (faculty level) | Later; site badges with a `courses` criterion cover most cases |
| Signed OB 2.0 assertions (`verify.type = signed`) | Not planned; hosted verification is enough (Moodle also only hosted) |
| Printable PDF certificates | Separate later spec (a certificate generator) |
| Badge leaderboards | Never |

## 13. Moodle import mapping

From `.mbz` `badges.xml` (course badges) and a site database migration (site badges). Course badges come with course import (later full `.mbz` import).

| Moodle | Kani | Rule |
| --- | --- | --- |
| `badge` (type 1 site, 2 course) | `badges` (scope) | status 0 to `draft`, 1 to `active`, 2 to `paused` + locked, 3 to `active` + locked, 4 to `archived`; `expiredate` to `fixed_date`, `expireperiod` seconds to `after_period` days rounded up |
| `badge.name`, `description`, `issuername`, `issuercontact`, `version`, `language`, `imagecaption` | same columns | language `ku` to `kmr`, unknown to site default |
| badge image `f3.png` | `image_file_id` | resized per FR-005 |
| `badge.message`, `messagesubject` | `message_body`, `message_subject` | `%badgename%` to `{badge_name}`, `%badgelink%` to `{badge_link}`, `%username%` to `{full_name}`; HTML stripped to text |
| `badge.notification` 0, 1, 2 to 4 | `creator_notice` `never`, `each`, `daily` | weekly and monthly become `daily` (reported) |
| `badge_criteria` type 0 (overall) | `badges.criteria_aggregation` | method 1 to `all`, 2 to `any` |
| type 1 activity, params `module_{cmid}`, `bydate` | `activity_completion` targets | cm mapped to imported content item |
| type 2 manual, params `role_{roleid}` | `manual` targets | editingteacher to `teacher`, teacher to `assistant`, manager to `site_admin` (site badges) or `teacher` (course badges, reported) |
| type 4 course (completion, `grade`, `bydate`) | `course_progress` (completion) plus `course_grade` (grade points converted to percent of course max) | reported for review |
| type 5 courseset | `courses` with `finalised_pass` | reported |
| type 7 badge | `badges` | |
| type 9 competency | `competency` | only when 112 is installed, else dropped and reported |
| types 6 profile, 8 cohort | not imported | reported |
| `badge_issued` | `badge_awards` | `uniquehash` kept in a lookup table `badge_legacy_hashes (hash, award_id)` so old Moodle assertion URLs can redirect (301) to Kani; recipient hash recomputed from the email at import time; `visible` to `visibility` |
| `badge_manual_award` | `badge_manual_role_awards` | |
| `badge_endorsement`, `badge_alignment`, `badge_related`, backpack tables | not imported | reported |

## 14. Open questions

1. Is there any demand from the pilot university for badges, or only from training centres? (guess: training centres first)
2. Should org managers be able to create badges for their college ("Dean's list")? This spec says registrar and site_admin only.
3. Should staff be able to earn course badges in staff-training courses (they are enrolled as students there, so yes in this spec)?
4. Do employers in the region use LinkedIn certifications or Open Badges wallets at all? If not, OB 3.0 and backpacks (P3) can wait longer.
5. Is "Criteria no longer met" enough, or should a teacher get an automatic review task when a grade drops after an award?
6. Badge names and descriptions are single-language: is that acceptable, or must badges carry Kurdish and English text side by side?

## Changes needed in v1 specs

- 002: add abilities `badges.view`, `badges.manage_course`, `badges.manage_site`, `badges.award`, `badges.revoke`, `badges.view_recipients`, `badges.configure` to the `Ability` enum and default map (section 6 above).
- 050: add category `achievements` to `notification_types.category` CHECK and the four types in section 8.
- 011: the content item delete Action must call a `ContentItemReferenceGuard` that badges (and 112) register, and refuse deletion while an active or paused badge references the item.
- 012: register a copy hook for course badges (copy as draft, remap targets).
- 013: fire `CourseProgressChanged` (user, course, old and new progress) from the progress recalculation, not only `ItemCompletionChanged`.
- 041: fire `CourseResultFinalised` per student (or per course with student ids) when results are finalised.
- 061: add the `badges` settings group (FR-003) and the encrypted Ed25519 key.
