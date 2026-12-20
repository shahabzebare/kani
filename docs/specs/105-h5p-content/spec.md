# H5P interactive content and content bank

Spec ID: 105 | Status: Draft | Version scope: later | Depends on: 002 (roles, `Ability` enum), 003 (`course_members`), 004 (groups), 010 (courses, sections, outline cache), 011 (content items, `files`, `file_blobs`, uploads, sanitiser), 012 (course copy hooks), 013 (completion and access rules), 040 (gradebook `grade_items`), 050 (notifications), 060 (audit log), 061 (site settings), 062 (reports framework)

## 1. Summary

Teachers add interactive H5P content (interactive video, course presentation, drag and drop, flashcards, question sets and about 50 other types) to a course, either by uploading an `.h5p` file or by building it in the browser. Students play it inside a sandboxed frame; when the content reports a score, Kani records attempts and can send a grade to the gradebook. A content bank per course, org unit and site lets teachers keep, reuse and share H5P content between courses. Site admins control which H5P libraries (the JavaScript that runs the content) are installed and enabled.

Why later: the brief lists H5P under "Not in version 1". kani-mapping puts it at "Later" item 4 and says it is heavily used and should be "the first later content type" (it was Moodle's most-installed plugin before moving into core). Build it right after rubrics (later item 2) and quiz statistics (item 3), once the v1 content and gradebook specs are stable. The smallest useful slice is US-1, US-2, US-3, US-5 and US-9 (upload, play, track, grade, admin library control), about 3 to 4 weeks; the content bank and editor follow.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns H5P on or off; installs, updates, enables, disables and deletes libraries; sets limits (package size, save-state frequency); manages the site content bank; sees all content |
| registrar | No H5P role beyond reading reports through 062 |
| org_manager | Manages the content bank of their org unit and its children; reads H5P reports in their subtree |
| org_viewer | Reads org unit content banks and H5P reports in their subtree |
| teacher | Adds H5P items to own course (upload, pick from a content bank, or create with the editor); manages the course content bank; sets grading and review options; views every attempt; resets attempts |
| assistant | Views attempts and reports (own groups when limited); adds or edits H5P items only when `assistants_can_edit_content` is on (002) |
| student | Plays H5P content; their attempts and scores are recorded; reviews own attempts when the item allows it |
| viewer | Plays content without recording (preview); sees reports like assistant |
| guest | No access (public courses are later) |

## 3. User stories

### US-1 (P1) Add an H5P item by uploading a file
As a teacher, I want to upload an `.h5p` file to a section so that my students can use interactive content I built elsewhere (for example on h5p.org or Lumi).

Acceptance scenarios:
1. Given site libraries include `H5P.MultiChoice 1.16` and its dependencies, When Dr Ahmed adds "H5P content" to Section 2 of CS201, uploads `week2-quiz.h5p` (2.4 MB) and saves with title "Week 2 check", Then a content item of type `h5p` is created at the end of Section 2, the package status becomes `ready` within 30 seconds, and the course page shows the item with the H5P content type icon.
2. Given the upload needs library `H5P.InteractiveVideo 1.27` that is not installed, When Dr Ahmed saves, Then the item is saved with package status `failed` and the message "This file needs H5P content types that are not installed on this site: Interactive Video 1.27. Ask your site administrator." and students do not see the item.
3. Given the main library `H5P.Flashcards` is installed but disabled by the site admin, When Dr Ahmed uploads a Flashcards file, Then validation fails with "The content type Flashcards is disabled on this site".
4. Given a 120 MB `.h5p` file and the site limit `h5p.max_package_bytes` = 100 MB, When he uploads it, Then the upload is refused before storage with "The file is larger than 100 MB".
5. Given a file whose ZIP contains `content/images/run.php`, When validation runs, Then it fails with "File run.php is not allowed in H5P content" and no file from the package is stored.
6. Given Dr Ahmed drags `flashcards.h5p` from his desktop onto Section 3 in editing mode, Then an `h5p` item titled from the package metadata ("Kurdish verbs") is created there, as with spec 011 drag and drop.

### US-2 (P1) Play H5P content
As a student, I want the H5P activity to open quickly on my phone so that I can learn with it anywhere.

Acceptance scenarios:
1. Given the item "Week 2 check" is visible and available, When Hevi (student) opens it on a 360 px wide phone, Then the content loads inside a sandboxed iframe from the H5P content origin, resizes to its height, and the page shows no horizontal scroll.
2. Given Hevi's interface language is Sorani (`ckb`), When the content loads, Then the H5P interface strings use the library's `ckb` translation if it has one, else the site fallback chain (section 5.6), and the frame has `dir="rtl"`.
3. Given the item is hidden or restricted for Hevi (spec 013), When she requests the player URL directly, Then she gets 404 and no launch token.
4. Given the content's library was disabled after the item was created, When Hevi opens it, Then she sees "This content is not available at the moment" and teachers see "Content type Flashcards is disabled by the site administrator".

### US-3 (P1) Track attempts
As a teacher, I want Kani to record each student's attempts and scores so that I can see who practised and how they did.

Acceptance scenarios:
1. Given tracking is on for "Week 2 check" (a multiple choice with 4 points), When Hevi answers and the content sends an xAPI `answered` statement with score 3 of 4 and no sub-content id, Then attempt 1 is stored for Hevi with raw 3, max 4, scaled 0.75000, success as reported, and one result row with the interaction type `choice`, her response and the correct pattern.
2. Given a Question Set with 5 questions, When Hevi finishes, Then the sub-content statements (each with `subContentId`) are stored as result rows of the same attempt, and the final `completed` statement without a sub-content id opens the next attempt only if it arrives after a previous final statement.
3. Given tracking is off, When statements arrive, Then nothing is stored and the endpoint replies 204.
4. Given Hevi opens the item in the student view of a teacher account or as a viewer, When statements arrive, Then nothing is stored (only `h5p.attempt` holders are tracked).
5. Given a statement with verb `experienced` or `interacted`, Then it is ignored (only `answered` and `completed` are processed).

### US-4 (P2) Resume where I left off
As a student, I want the content to remember my progress so that a 40-minute interactive video does not start again after my connection drops.

Acceptance scenarios:
1. Given save-state is on (site default) and the frequency is 60 seconds, When Hevi stops at minute 12 of an interactive video and reopens it 2 hours later, Then the player restores her state.
2. Given Hevi finishes an attempt (final statement received), When she opens the item again, Then the saved state is cleared and a fresh run starts.
3. Given no save for 8 weeks, When the nightly cleanup runs, Then the state row is deleted.

### US-5 (P1) Send a grade to the gradebook
As a teacher, I want the H5P score to become a gradebook mark so that practice activities can count for a small part of the course total.

Acceptance scenarios:
1. Given "Week 2 check" has maximum 10 points and grading method "Highest attempt", When Hevi has completed attempts with scaled 0.50 and 0.75, Then her H5P mark is 7.50 out of 10 and the gradebook (040) shows 7.50 in that column.
2. Given grading method "Average of attempts" and completed attempts scaled 0.50, 0.75 and 1.00, Then the mark is 7.50 (average of completed attempts only; attempts without `completion = true` are ignored).
3. Given grading method "Last attempt" and attempts 1 (0.90) and 2 (0.40), Then the mark is 4.00; "First attempt" gives 9.00.
4. Given grading method "Do not grade (practice)", Then no mark is written and the grade item shows "-" for every student.
5. Given the teacher changes the method from "Highest" to "Average", When he saves, Then every student's mark is recalculated on the `grades` queue within 2 minutes and each change is recorded in grade history (040) with reason "H5P grading method changed".
6. Given content reports raw 5 of max 4 (a broken content type), Then scaled is stored as 1.25 for the record but the mark used is clamped to 1.00 (10 of 10) and the attempt is flagged `score_clamped`.
7. Given a teacher tries to set the grade item's role to `final_exam`, Then it is refused with "H5P scores are reported by the browser and cannot be used for a final exam".

### US-6 (P1) Review attempts
As a teacher, I want to see every student's attempts and answers so that I can find what the class misunderstood.

Acceptance scenarios:
1. Given 42 students and 118 attempts, When Dr Ahmed opens Reports for "Week 2 check", Then he sees one row per student with attempts count, mark used for grading, last attempt time, and students with no attempt listed at the end, 50 rows per page.
2. Given he opens Hevi's attempt 2, Then he sees each result row: question text (first available language), her response, the correct answer when the content reported it, score and success.
3. Given the course is in separate groups mode and Rawa (assistant) teaches group A only, When Rawa opens the report, Then only group A students appear.
4. Given review mode is "Students can review their own attempts", When Hevi opens the item, Then she sees an "Attempts (2)" link with her own attempts only; with "No review", the link is absent and the attempts URL returns 403.

### US-7 (P2) Reset attempts
As a teacher, I want to delete attempts of one student or the whole class so that a practice run before the real deadline does not count.

Acceptance scenarios:
1. Given Hevi has 3 attempts, When Dr Ahmed chooses "Delete attempts" for Hevi and confirms, Then her attempts, results and saved state are deleted, her H5P mark becomes empty, and the audit log records `h5p.attempts_deleted` with count 3 and the reason typed.
2. Given the course result is finalised (041), When he tries to delete attempts, Then the action is refused with "Results are finalised".

### US-8 (P2) Replace the package of an item with attempts
As a teacher, I want to fix a mistake in the content without losing students' work silently.

Acceptance scenarios:
1. Given "Week 2 check" has 118 attempts, When Dr Ahmed uploads a new `.h5p` file, Then he must choose "Keep existing attempts and marks" or "Delete existing attempts and marks" before saving.
2. Given he keeps them, Then new attempts record the new package version and old attempts stay linked to the old version, which is kept read-only for the report.

### US-9 (P1) Manage H5P libraries
As a site admin, I want to control which H5P content types are installed and enabled so that only trusted JavaScript runs for our students.

Acceptance scenarios:
1. Given H5P is enabled, When Karwan (site_admin) opens Administration > H5P > Content types and uploads `h5p-libraries-2026-12.h5p` with `skip content`, Then each library in the file is validated and installed or updated, and the list shows machine name, version, enabled, number of contents using it.
2. Given `H5P.Flashcards 1.7` is used by 12 items, When Karwan disables it, Then new uploads of Flashcards are refused and existing items show the "not available" message (US-2 scenario 4); nothing is deleted.
3. Given `H5P.Flashcards 1.5` is used by no package, When Karwan deletes it, Then the library, its files and its dependency rows are removed. Given it is used by 12 packages, Then delete is refused with "Used by 12 contents" (Kani differs: Moodle deletes the content data and libraries that depend on it).
4. Given a teacher uploads a package that contains a newer patch version `H5P.MultiChoice 1.16.9` while 1.16.4 is installed, Then the library is NOT updated (only site_admin uploads update libraries) and the content plays with 1.16.4.
5. Given the admin enabled "Fetch content types from the H5P hub" (default off), When the monthly job runs, Then new versions are downloaded, validated and added disabled, and the admin is notified in-app to review and enable them.

### US-10 (P2) Use the course content bank
As a teacher, I want a content bank in my course so that I can keep H5P content and use it in several sections or later terms.

Acceptance scenarios:
1. Given Dr Ahmed opens CS201 > Content bank, When he uploads `kurdish-verbs.h5p`, Then a bank item "Kurdish verbs" is created with visibility `public` (his default) and is listed with type, size, last modified, author and "Used in: 0".
2. Given the bank item, When he adds an H5P item to Section 4 and picks it from the bank as "Link (updates follow the bank)", Then the item plays the bank's current package; editing the bank item later updates the Section 4 item. "Copy" creates an independent package.
3. Given the bank item is used in 2 places by link, When he deletes the bank item and confirms, Then both items are converted to copies (they keep playing) and the bank item is deleted. Moodle: `deletecontentconfirmlinked`.
4. Given he sets the bank item to `unlisted`, Then other teachers in courses that can see the org unit bank do not see it in lists, but it still plays where it is already used.
5. Given he renames it to a 300-character name, Then it is cut to 255 characters after trimming.

### US-11 (P2) Share content through an org unit bank
As an org manager, I want a department content bank so that lecturers in the department share common H5P content.

Acceptance scenarios:
1. Given Dr Nasreen (org_manager, Department of Computer Science) uploads "Lab safety" to the department bank, When Dr Ahmed (teacher in a CS course) opens the bank picker, Then he sees course, department, college and site banks he may read, with "Lab safety" under the department bank.
2. Given Dr Ahmed picks it as "Link", When Dr Nasreen edits it, Then his course item updates. When he picks "Copy", Then a copy is made into his course bank first and linked from there.
3. Given Dr Ahmed is not an org_manager, When he tries to upload to the department bank, Then the upload button is absent and the API returns 403.

### US-12 (P3) Create and edit content in the browser
As a teacher, I want to build an H5P activity inside Kani so that I do not need another tool.

Acceptance scenarios:
1. Given the H5P editor is enabled, When Dr Ahmed chooses "Create" > "Drag the Words" in his course bank, writes the text and saves with title "Verbs drag", Then a package is built server-side, validated like an upload, and saved as a bank item.
2. Given he edits a bank item linked from 2 course items, When he saves, Then a new package version is created and both items show the new version; attempts already made keep their old version reference.
3. Given he edits and the title is empty, Then the title "Untitled" is used (Moodle `editor::save_content`), and Kani shows a warning before save.

## 4. Functional requirements

### 4.1 Switches and limits

- **FR-001** H5P MUST be off by default; site_admin turns it on in Administration > H5P (`h5p.enabled`). When off, the "H5P content" type, the content bank pages and the player return 404, and existing items are hidden from students with a teacher-only notice.
- **FR-002** Site settings MUST include: `h5p.max_package_bytes` (default 104,857,600), `h5p.max_unzipped_bytes` (default 524,288,000), `h5p.max_files_per_package` (default 5,000), `h5p.save_state_enabled` (default true), `h5p.save_state_seconds` (default 60, min 10, max 3,600), `h5p.state_retention_days` (default 56), `h5p.hub_fetch_enabled` (default false), `h5p.editor_enabled` (default false), `h5p.locale_fallbacks` (section 5.6), `h5p.content_origin` (URL of the sandbox origin, section 5.5).
  - Moodle: `mod_h5pactivity/enablesavestate` (default 1), `mod_h5pactivity/savestatefreq` (default 60) in `public/mod/h5pactivity/settings.php`; `xapicleanupperiod` default `WEEKSECS * 8` (`public/admin/settings/server.php`).

### 4.2 Upload and validation

- **FR-010** The H5P item form MUST accept exactly one file with extension `.h5p` (MIME sniffed as ZIP), using the 011 temporary upload flow, limited by `min(h5p.max_package_bytes, course.max_upload_bytes)`.
  - Moodle: `mod_form.php` filemanager with `accepted_types = ['.h5p']`, `maxfiles = 1`, required.
- **FR-011** Validation MUST run in a queued job (`ValidateH5pPackage`, `default` queue, timeout 120 s), never inside the web request, and MUST: open the ZIP without extracting to the web root; reject entries with absolute paths, `..`, symlinks or names longer than 255 bytes; stop when the uncompressed total exceeds `h5p.max_unzipped_bytes` or the entry count exceeds `h5p.max_files_per_package` (zip-bomb guard); require a valid `h5p.json` with `title`, `mainLibrary`, `preloadedDependencies`; require `content/content.json` to be valid JSON.
  - Moodle: `api::is_valid_package()` copies the file to a temporary path and runs `H5PValidator::isValidPackage()`; Moodle deploys lazily on first view (`api::create_content_from_pluginfile_url()`), under a 10-second lock (`lock_config`, key `core_h5p_<pathnamehash>`). Kani differs: validate and deploy at save time so the teacher sees errors in the form, not students at view time.
- **FR-012** Content files MUST be limited to the allowlist `json png jpg jpeg gif bmp tif tiff eot ttf woff woff2 otf webm mp4 ogg mp3 m4a wav txt pdf rtf doc docx xls xlsx ppt pptx odt ods odp csv md vtt webvtt gltf glb`; library folders MAY also contain `js css svg xml`. Any other extension MUST fail validation with the file name.
  - Moodle: `H5PCore::$defaultContentWhitelist` and `$defaultLibraryWhitelistExtras` (`public/h5p/h5plib/v128/joubel/core/h5p.classes.php` line 2118), used by `framework::getWhitelist()`. Kani differs: drops `swf`, `diff`, `patch`, `textile` (no player support, Flash is dead).
- **FR-013** A package uploaded by a user without `h5p.libraries.manage` MUST deploy only when every library it needs (main and dependencies, exact major.minor) is already installed; libraries inside the package MUST be ignored, never installed or updated. A package uploaded by a site_admin MAY install new libraries and patch-update existing ones.
  - Moodle: `helper::can_deploy_package()` checks `moodle/h5p:deploy` (RISK_XSS; manager, editingteacher) and `helper::can_update_library()` checks `moodle/h5p:updatelibraries` (manager only); `$onlyupdatelibs = !can_update_library($file)`. Note Moodle checks the capability of the file's author, not the viewer.
- **FR-014** The main library of the package MUST be enabled; otherwise validation fails ("The content type X is disabled on this site").
  - Moodle: `api::is_valid_package()` → `is_library_enabled()`; error `mainlibrarydisabled`.
- **FR-015** On success the job MUST store one immutable `h5p_packages` row (blob, sha256, main library, JSON content, metadata, library list with weights) and set status `ready`; on failure set status `failed` with a list of error codes and localised messages, and notify the uploader in-app.
- **FR-016** Uploading bytes whose sha256 matches an existing `ready` package in the same owner scope MUST reuse that package (no second validation).
  - Moodle: `h5p.contenthash` compare in `create_content_from_pluginfile_url()`; a changed hash deletes and redeploys.
- **FR-017** Metadata fields kept from `h5p.json`: `title`, `a11yTitle`, `authors`, `source`, `license`, `licenseVersion`, `licenseExtras`, `yearFrom`, `yearTo`, `changes`, `authorComments`, `defaultLanguage`.
  - Moodle: `helper::save_h5p()` metadata field list.
- **FR-018** When an item is saved, its title MUST default to the package `title` if the teacher left it empty; drag-and-drop of a `.h5p` file onto a section MUST create an `h5p` item (011 FR on drag and drop).
  - Moodle: `h5pactivity_dndupload_register()` registers extension `h5p`.

### 4.3 Player and security

- **FR-020** H5P content MUST run only inside an `<iframe sandbox="allow-scripts allow-same-origin allow-popups allow-fullscreen">` whose `src` is on the separate content origin (`h5p.content_origin`, for example `https://h5p-content.uni.example`), never on the Kani app origin, so library JavaScript cannot read Kani cookies, CSRF tokens or the DOM.
  - Moodle: `player::display()` renders `core_h5p/h5piframe` from `/h5p/embed.php` on the same origin as Moodle; libraries' JS therefore runs with the user's Moodle session. Kani differs for security (H5P library JS carries RISK_XSS in Moodle).
- **FR-021** The parent page MUST issue a launch token (signed, 12 hours, bound to user id, content item id, package id, and `tracked` flag) when the student opens the item; the content origin MUST accept only requests carrying a valid token and MUST serve assets with `Cache-Control: private` for content files and `public, max-age=31536000, immutable` for versioned library files.
- **FR-022** The parent and the frame MUST communicate only by `postMessage` with origin checks for: resize (height), xAPI statements, state save and load, fullscreen request. No cookies of the app origin are sent to the content origin.
  - Moodle: `h5p-resizer.js` and `H5P.externalDispatcher` xAPI events posted to `core_xapi_statement_post` web service.
- **FR-023** Display options per item: show frame (title bar) yes or no, allow download of the `.h5p` file yes or no (default no), show copyright button yes or no (default yes). Embed code MUST NOT be offered (no public embedding).
  - Moodle: `helper::get_display_options()`: frame forced on when export, embed or copyright is on; `moodle/h5p:setdisplayoptions` (editingteacher). Kani differs: embed removed (no public player).
- **FR-024** The player MUST show the "not available" state (US-2 scenario 4) when the item's package status is not `ready` or its main library is disabled.
- **FR-025** Opening the player MUST count as a view for completion (013) and record `ContentItemViewed`.
  - Moodle: `manager::set_module_viewed()` triggers `course_module_viewed` and `completion_info::set_module_viewed()`; `FEATURE_COMPLETION_TRACKS_VIEWS => true`.

### 4.4 Tracking (xAPI)

- **FR-030** `POST /h5p/xapi` MUST accept statements with a valid launch token and MUST process only verbs `http://adlnet.gov/expapi/verbs/answered` and `http://adlnet.gov/expapi/verbs/completed` that contain a `result`; others MUST be ignored with 204.
  - Moodle: `mod_h5pactivity\xapi\handler::statement_to_event()` valid verbs list; statements without result return null.
- **FR-031** Statements MUST be stored only when: tracking is on for the item, the user holds `h5p.attempt` in the course (active student membership), the item is visible and available to the user (013), and the course is not archived.
  - Moodle: `has_capability('mod/h5pactivity:view')`, `manager::is_tracking_enabled() && can_submit($user)` (`mod/h5pactivity:submit`, student archetype only).
- **FR-032** The statement's object id MUST identify the content item (Kani uses `kani:h5p:{content_item_id}` plus optional `?subContentId=...`); a mismatch with the token's item MUST be rejected (400).
  - Moodle: object id is the context id, split on `?`, `subContentId=` stripped.
- **FR-033** A statement without `subContentId` MUST start a new attempt (number = existing attempts + 1) and close it with its result; a statement with `subContentId` MUST attach to the user's latest attempt (creating attempt 1 if none). Starting a new attempt MUST delete the user's saved state for the item.
  - Moodle: `attempt::new_attempt()` (count + 1, wipes xAPI states) and `attempt::last_attempt()`.
- **FR-034** Each processed statement MUST insert one result row with: sub-content id, interaction type (default `other`), description (preferring the user's locale, then `en-US`, then the first available), correct responses pattern (only when an array), response, additional data by type (`choices` for choice and sequencing, `source`/`target` for matching, `scale` for likert, `steps` for performance, extensions), raw score, max score, duration in seconds, completion, success.
  - Moodle: `attempt::save_statement()`, `get_additionals()`, `get_description_from_definition()` (uses only `en-US`). Kani differs: prefers the user's locale.
- **FR-035** For the main statement, the attempt MUST take duration, completion and success from it, and if `max > 0` set raw, max and `scaled = raw / max` (5 decimals); `max = 0` leaves the score unset.
  - Moodle: `attempt::save()`; `set_score()` only when `maxscore` is not empty.
- **FR-036** The endpoint MUST be rate limited to 60 statements per user per item per minute and reject bodies over 64 KB; it MUST answer within 150 ms p95 by writing the result rows synchronously and dispatching grade recalculation after commit.
- **FR-037** Attempt numbers MUST be unique per (item, user) and concurrent statements MUST not create duplicate numbers (advisory lock on (item, user) or unique constraint with retry).
  - Moodle: unique key `uq_activityuserattempt (h5pactivityid, userid, attempt)`; numbering by `count_records() + 1` without a lock, so two fast statements can collide and one is lost.

### 4.5 Saved state

- **FR-040** When save-state is on, the player MUST save the content's state to `h5p_states` every `h5p.save_state_seconds` and on page hide, and load it on open, keyed by (item, user, package).
  - Moodle: `core_xapi` state store (`xapi_states`: component, userid, itemid, stateid, statedata, registration); `handler::validate_state()` requires tracking on and `can_submit`.
- **FR-041** A nightly job MUST delete states not updated for `h5p.state_retention_days`.
  - Moodle: `state_store::cleanup()` with `xapicleanupperiod`.
- **FR-042** States MUST be deleted when a new attempt starts (FR-033), when the item's package changes, and when attempts are reset.

### 4.6 Grading

- **FR-050** Each H5P item MUST have `grading_method` in (`highest`, `average`, `last`, `first`, `none`), default `highest`, and `max_points` (default 100, 0 < max ≤ 1000) when graded. With `none`, or with tracking off, no grade item mark is written and existing H5P marks MUST be set to empty.
  - Moodle: `manager::GRADEHIGHESTATTEMPT = 1` (default in install.xml), `AVERAGE = 2`, `LAST = 3`, `FIRST = 4`, `GRADEMANUAL = 0`; `grader::get_user_grades_for_deletion()` writes `rawgrade = null` when manual or tracking off.
- **FR-051** Only attempts with `completion = true` MUST count. The mark is `max_points × S`, where S follows section 5.1, clamped to [0, 1], rounded to 3 decimals for storage.
  - Moodle: `manager::get_users_scaled_score()` filters `a.completion = 1`; `grader::get_user_grades_for_gradebook()` sends `rawgrade = grade × scaled` with no clamp (the gradebook clamps silently). Kani clamps explicitly and flags the attempt.
- **FR-052** A graded H5P item MUST create one 040 grade item with `source_type = 'h5p'` linked to the content item; the H5P module MUST expose current marks through a view `h5p_current_marks (content_item_id, user_id, points, attempt_id, graded_at)` that 040 reads, like `assignment_current_grades` (020).
- **FR-053** Recalculation MUST run on the `grades` queue: per student after each main statement that changed a score, and for the whole item after grading method, max points or tracking changes, or attempt deletion. Each changed mark MUST produce a 040 history row with source `h5p` and a reason.
  - Moodle: `handler::statement_to_event()` calls `grader::update_grades($user->id)` when `get_scoreupdated()`; `h5pactivity_update_instance()` calls `h5pactivity_update_grades()` when method or tracking changes.
- **FR-054** An H5P grade item MUST NOT have role `final_exam` or `resit` (040), and the item form MUST show "Scores come from the student's browser. Use H5P for practice and low-stakes marks." Kani differs: Moodle accepts browser-reported scores for any grade item without warning.
- **FR-055** Teacher overrides and exclusions in 040 MUST apply on top of H5P marks unchanged.

### 4.7 Reports and review

- **FR-060** The item report MUST list, per student with `h5p.attempt` (staff excluded), attempts count, mark used, the attempt used ("highest", "average", attempt number), last attempt time; it MUST support group filter, 50 rows per page, sorting by name, attempts, mark, and Excel export (062 framework).
  - Moodle: `local/report/participants.php`; `manager::get_active_users_join()` excludes users with `reviewattempts`; `get_selected_attempt()`.
- **FR-061** The attempts view per student MUST list attempt number, start, duration, score `raw out of max`, completion and success ("Pass", "Fail", "Not reported"); the result view MUST list result rows in order.
  - Moodle: strings `score_out_of`, `attempt_success_pass/fail/unknown`; `output/reportresults.php`.
- **FR-062** `review_mode` MUST be `own_attempts` (default) or `none`. Staff with `h5p.view_attempts` always see all; students see their own only with `own_attempts`. Both require tracking on.
  - Moodle: `REVIEWCOMPLETION = 1` (default), `REVIEWNONE = 0`; `can_view_own_attempts()`; `can_view_all_attempts()` returns false when tracking is off.
- **FR-063** Separate-groups limits (002 FR-033) MUST apply to the report and to opening another student's attempt.
  - Moodle: `get_report()` checks `groups_user_groups_visible()`.

### 4.8 Attempt deletion and package replacement

- **FR-070** Teachers MUST be able to delete attempts of one student or all students of an item with a typed reason; this deletes results and states, recalculates marks and writes an audit entry. Refused when the gradebook status is `finalised` (041) or the course is archived.
  - Moodle: `attempt::delete_all_attempts()`, course reset `h5pactivity_reset_userdata()` (no reason, no audit beyond the reset log).
- **FR-071** Replacing the package of an item that has attempts MUST require the choice in US-8; attempts store `package_id`, and old packages stay while any attempt references them.
  - Moodle: `h5pactivity_set_mainfile()` deletes the old file and saves the new one; attempts are kept with no link to the content version and no warning.
- **FR-072** Deleting an H5P item (011 bin) MUST keep attempts until the bin purge; the purge deletes attempts, results, states and the grade item through 040's rules.
  - Moodle: `h5pactivity_delete_instance()` deletes attempts, results, states and calls `grade_item_delete()`.

### 4.9 Content bank

- **FR-080** Content banks MUST exist at three scopes: course, org unit and site. A bank item has name (1 to 255 characters after trim; longer is cut), owner scope, visibility (`public` or `unlisted`), current package, author, and timestamps. Only H5P is a bank content type in this spec.
  - Moodle: `contentbank::ALLOWED_CONTEXT_LEVELS = [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE]`; `content::set_name()` trims, cleans and cuts to 255; `VISIBILITY_PUBLIC = 1`, `VISIBILITY_UNLISTED = 2`.
- **FR-081** A user MUST see a bank's `public` items when they can read the bank (section 6); `unlisted` items MUST be listed only to their author and to bank managers.
  - Moodle: `content::is_view_allowed()`: author, public, or `moodle/contentbank:viewunlistedcontent` (manager, coursecreator).
- **FR-082** Each user MUST have a default visibility preference for new bank items (default `public`).
  - Moodle: user preference `core_contentbank_visibility`, admin default `defaultpreference_core_contentbank_visibility`.
- **FR-083** Bank actions: upload, rename, set visibility, replace file, download (`.h5p`), copy ("Copy of {name}"), delete, and "Used in" list. Authors MAY rename, delete and change visibility of their own items; bank managers of any item.
  - Moodle: `contenttype::can_delete()` (any/own), `can_manage()`, `can_copy()`, `can_download()`; string `copyof`.
- **FR-084** Using a bank item in a course MUST offer `link` (the course item follows the bank item's current package) or `copy` (a new package reference owned by the course item). Linking to a bank outside the course MUST be allowed only from banks the teacher can read.
  - Moodle: file picker `repository_contentbank` offers copy or alias (file reference); `content::get_uses()` counts references.
- **FR-085** Deleting a bank item that is linked MUST convert every link to a copy in the same transaction, then delete the bank item.
  - Moodle: string `deletecontentconfirmlinked`.
- **FR-086** The bank list MUST support search by name, filter by content type and author, sort by name and modified date, and show "Used in N".
  - Moodle: `contentbank::search_contents()`.

### 4.10 Libraries

- **FR-090** Administration > H5P > Content types MUST list libraries with title, machine name, version (major.minor.patch), runnable, enabled, contents using it, dependants; and offer upload, enable, disable, delete.
  - Moodle: `public/h5p/libraries.php`, `api::set_library_enabled()` (only runnable libraries can be toggled).
- **FR-091** Disabling MUST apply to runnable libraries only and to all versions with the same machine name.
  - Moodle: `api::is_library_enabled()` returns false if any version with that machine name is disabled.
- **FR-092** Delete MUST be refused while any package or another library depends on it. Kani differs: Moodle's `api::delete_library()` deletes content data of every package using it and recursively deletes dependent libraries.
- **FR-093** Optional hub fetch (`h5p.hub_fetch_enabled`) MUST run monthly (day 1, random minute), add new libraries as disabled, and notify site admins; a failure MUST be logged and retried next month, not alert every user.
  - Moodle: `h5p_get_content_types_task` (day 1, random hour), installs and enables directly via `fetch_latest_content_types()`.
- **FR-094** Library assets MUST be aggregated per package into one JS and one CSS bundle stored by hash on the content origin, rebuilt when any library of the package changes.
  - Moodle: `h5p_libraries_cachedassets` and `framework::deleteCachedAssets()`.

### 4.11 Editor (P3)

- **FR-100** When `h5p.editor_enabled`, teachers with bank rights MUST be able to create content from enabled runnable libraries and edit existing packages; the editor runs on the content origin; saving builds a new package server-side and validates it like an upload (FR-011 to FR-015).
  - Moodle: `core_h5p\editor::save_content()` sets metadata title "Untitled" when empty, keeps display options, `processParameters()` moves uploaded media, `update_h5p_file()` rewrites the file; capability `moodle/contentbank:useeditor` plus `contenttype/h5p:useeditor`.
- **FR-101** Editing a package MUST create a new `h5p_packages` row; bank links and course links move to it; old rows stay while attempts reference them.

### 4.12 Copy, reset and archive

- **FR-110** Course copy (012) MUST copy H5P items with settings and package reference (packages are immutable and shared); course-bank items are copied to the target course bank and links remapped; attempts and states are not copied.
- **FR-111** Course reset (012) MUST offer "Delete H5P attempts" and clear H5P marks.
  - Moodle: `h5pactivity_reset_userdata()` and `h5pactivity_reset_gradebook()`.

## 5. Business rules and calculations

### 5.1 Grading formula

Let A be the student's attempts on the item with `completion = true` and a set score (`max_score > 0`). If A is empty the mark is empty.

| Method | S |
| --- | --- |
| highest | max(scaled) over A |
| average | arithmetic mean of scaled over A |
| last | scaled of the attempt in A with the highest attempt number |
| first | scaled of the attempt in A with the lowest attempt number |
| none | no mark |

mark = round(max_points × min(1, max(0, S)), 3). Example: max 10, highest, scaled {0.5, 0.75} → 7.500. Average {0.5, 0.75, 1.0} → 7.500.

Moodle: `get_users_scaled_score()`: average uses `AVG(a.scaled)` over `completion = 1`; others use an anti-join (`a.scaled < b.scaled`, `a.attempt < b.attempt`, `a.attempt > b.attempt`). Ties on highest return one row per (user, scaled) with `MAX(a.id)`.

### 5.2 Package status

```mermaid
stateDiagram-v2
    [*] --> uploaded: file stored
    uploaded --> validating: job picked
    validating --> ready: valid and libraries present and enabled
    validating --> failed: any error
    failed --> uploaded: teacher uploads a new file
    ready --> [*]
```

A `ready` package is immutable. Items reference a package; changing content creates a new package.

### 5.3 Attempt lifecycle

| Event | Effect |
| --- | --- |
| main statement (no `subContentId`) | new attempt N+1 created with result; state wiped |
| sub-content statement | result added to latest attempt (or attempt 1 created) |
| main statement with `completion = true` and score | attempt counts for grading; recalc dispatched |
| teacher deletes attempts | attempts, results, states removed; recalc |

Note (from Moodle): because the main statement is usually sent last, sub-content results of a Question Set are attached to the previous attempt and the main statement then opens a new attempt with only one result row. Kani MUST instead buffer sub-content statements in the open "run" (identified by the launch token's `run_id`) and attach them to the attempt that the main statement closes. Acceptance: a 5-question set yields one attempt with 6 result rows.

### 5.4 Limits and defaults

| Item | Value |
| --- | --- |
| Package size | 100 MB (setting) |
| Unzipped size, entry count | 500 MB, 5,000 |
| Statement body | 64 KB |
| Statements per user per item | 60 per minute |
| Launch token lifetime | 12 hours |
| Save-state frequency | 60 s (10 to 3,600) |
| State retention | 56 days |
| max_points | default 100, 0 < x ≤ 1000 |
| Bank item name | 255 characters |
| Default visibility | public |
| Default grading method | highest |
| Default review mode | own_attempts |
| Tracking default | on |

### 5.5 Content origin

- Production: a separate host name under a different registrable domain where possible (for example `kani-h5p.net` subdomain per university) or at least a different subdomain with no shared cookies (`h5p.uni.example` while the app uses `lms.uni.example` and cookies are host-only).
- Self-hosted installs without a second host name MUST be able to run H5P only after the admin confirms "Run H5P on the same origin (less secure)"; the health page then shows a warning.

### 5.6 Locale mapping for H5P libraries

H5P libraries ship `language/{code}.json`. Kani passes a locale chain to the player:

| Kani locale | Chain (first file found wins) |
| --- | --- |
| `kmr-Arab` (Badini) | `kmr-Arab`, `ckb`, `ar`, `en` (guess; see Q3) |
| `ckb` (Sorani) | `ckb`, `ar`, `en` |
| `kmr` (Kurmanji) | `kmr`, `ku`, `tr`, `en` (guess) |
| `ar` | `ar`, `en` |
| `en` | `en` |

Moodle: `framework::get_language()` passes only the current language (`no` mapped to `nb`).

### 5.7 Time

All times `timestamptz`, shown in the user's time zone with Western digits. Durations from xAPI ISO 8601 (`PT1M30S`) are stored as integer seconds.

## 6. Permissions

New abilities for 002's `Ability` enum: `h5p.libraries.manage`, `h5p.content.manage` (add, edit, replace H5P items; course scope, follows `course.edit_content`), `h5p.attempt` (participation; student only), `h5p.view_attempts`, `h5p.delete_attempts`, `content_bank.view`, `content_bank.manage`.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn H5P on or off, set limits, content origin | site_admin | site |
| Install, update, enable, disable, delete libraries | site_admin | site |
| Add, edit, replace H5P items; set display options | teacher; assistant when `assistants_can_edit_content`; site_admin, org_manager acting in course | course / org unit / site |
| Play content | student, teacher, assistant, viewer (only student attempts are tracked) | course |
| Record attempts (`h5p.attempt`) | student (active membership) | course |
| View all attempts and reports | teacher, assistant (G), viewer, org_manager, org_viewer, site_admin | course / org unit / site |
| View own attempts | student when `review_mode = own_attempts` | own |
| Delete attempts | teacher, site_admin | course / site |
| View course bank | teacher, assistant | course |
| Manage course bank (upload, edit, delete any item) | teacher; assistant when `assistants_can_edit_content` (own items only) | course |
| View org unit bank | teachers of courses in the unit or its descendants; org_manager, org_viewer | org unit |
| Manage org unit bank | org_manager | org unit (and descendants) |
| View site bank | every teacher, org_manager, org_viewer | site |
| Manage site bank | site_admin | site |
| Use the editor | holders of manage rights on the target bank or item, when `h5p.editor_enabled` | per bank |

Moodle: `mod/h5pactivity:view` (guest, student, teacher, editingteacher, manager), `addinstance` (editingteacher, manager), `submit` (student), `reviewattempts` (teacher, editingteacher, manager) in `public/mod/h5pactivity/db/access.php`; `moodle/h5p:deploy` (RISK_XSS; manager, editingteacher), `moodle/h5p:updatelibraries` (RISK_XSS; manager), `moodle/h5p:setdisplayoptions` (editingteacher); `moodle/contentbank:access`, `upload`, `useeditor`, `downloadcontent`, `copycontent`, `manageowncontent` (manager, coursecreator, editingteacher), `deleteanycontent`, `manageanycontent`, `copyanycontent`, `viewunlistedcontent` (manager, coursecreator), `deleteowncontent` (user) in `public/lib/db/access.php`. Kani differs: teachers cannot install libraries even indirectly; guests have no access.

## 7. Data model

PostgreSQL, one database per university, no `university_id`. Models with Query Builders: `H5pLibraryQuery`, `H5pPackageQuery`, `ContentBankItemQuery` (`readableBy(User)`, `inScope()`), `H5pAttemptQuery` (`countedFor(method)`).

### 7.1 `h5p_libraries`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| machine_name | text NOT NULL | CHECK (machine_name ~ '^[A-Za-z0-9._-]{1,255}$') |
| title | text NOT NULL | |
| major_version, minor_version, patch_version | smallint NOT NULL | CHECK (>= 0) |
| runnable | boolean NOT NULL | |
| enabled | boolean NOT NULL DEFAULT true | meaningful for runnable only |
| fullscreen | boolean NOT NULL DEFAULT false | |
| embed_types | text[] NOT NULL | ('iframe','div') |
| preloaded_js, preloaded_css, drop_library_css | text[] NOT NULL DEFAULT '{}' | file paths |
| semantics | jsonb NULL | editor schema; JSONB justified (third-party schema) |
| metadata_settings | jsonb NULL | |
| language_codes | text[] NOT NULL DEFAULT '{}' | available translations |
| core_api | text NULL | "1.24" |
| storage_path | text NOT NULL | content-origin path, e.g. `libraries/H5P.MultiChoice-1.16` |
| installed_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| source | text NOT NULL | CHECK IN ('upload','hub','bundled') |
| created_at, updated_at | timestamptz NOT NULL | |

Constraints: UNIQUE (machine_name, major_version, minor_version) (one patch level kept per minor, like H5P core). Index (machine_name) WHERE runnable.

### 7.2 `h5p_library_dependencies`

| Column | Type | Notes |
| --- | --- | --- |
| library_id | bigint NOT NULL FK h5p_libraries(id) ON DELETE CASCADE | |
| required_library_id | bigint NOT NULL FK h5p_libraries(id) ON DELETE RESTRICT | |
| dependency_type | text NOT NULL | CHECK IN ('preloaded','dynamic','editor') |

PK (library_id, required_library_id, dependency_type). Index (required_library_id).

### 7.3 `h5p_packages`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| file_id | uuid NOT NULL FK files(id) ON DELETE RESTRICT | the `.h5p` file (011 `files`, new purpose `h5p_package`) |
| sha256 | bytea NOT NULL | copy of blob hash for reuse lookup |
| status | text NOT NULL DEFAULT 'uploaded' | CHECK IN ('uploaded','validating','ready','failed') |
| errors | jsonb NULL | `[{"code":"missing-required-library","params":{...}}]` |
| main_library_id | bigint NULL FK h5p_libraries(id) ON DELETE RESTRICT | set when ready |
| title | text NULL | from `h5p.json` |
| metadata | jsonb NULL | FR-017 fields |
| content_json | jsonb NULL | `content/content.json` (parameters) |
| extracted_path | text NULL | content-origin path of extracted content files |
| asset_bundle_hash | text NULL | FR-094 |
| uploaded_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| previous_package_id | bigint NULL FK h5p_packages(id) ON DELETE SET NULL | edit history |
| created_at | timestamptz NOT NULL | |
| validated_at | timestamptz NULL | |

Constraints: CHECK (status <> 'ready' OR main_library_id IS NOT NULL). Index (sha256) WHERE status = 'ready'; (status) WHERE status IN ('uploaded','validating').

### 7.4 `h5p_package_libraries`

| Column | Type | Notes |
| --- | --- | --- |
| package_id | bigint NOT NULL FK h5p_packages(id) ON DELETE CASCADE | |
| library_id | bigint NOT NULL FK h5p_libraries(id) ON DELETE RESTRICT | blocks library delete (FR-092) |
| dependency_type | text NOT NULL | CHECK IN ('preloaded','dynamic','editor') |
| drop_css | boolean NOT NULL DEFAULT false | |
| weight | integer NOT NULL | load order |

PK (package_id, library_id, dependency_type). Index (library_id).

### 7.5 `content_bank_items`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| scope | text NOT NULL | CHECK IN ('course','org_unit','site') |
| course_id | bigint NULL FK courses(id) ON DELETE CASCADE | |
| org_unit_id | bigint NULL FK org_units(id) ON DELETE RESTRICT | |
| content_type | text NOT NULL DEFAULT 'h5p' | CHECK IN ('h5p') |
| name | text NOT NULL | CHECK (char_length(name) BETWEEN 1 AND 255) |
| visibility | text NOT NULL DEFAULT 'public' | CHECK IN ('public','unlisted') |
| package_id | bigint NOT NULL FK h5p_packages(id) ON DELETE RESTRICT | |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| updated_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Constraints: CHECK ((scope = 'course') = (course_id IS NOT NULL)); CHECK ((scope = 'org_unit') = (org_unit_id IS NOT NULL)). Indexes: (course_id) WHERE course_id IS NOT NULL; (org_unit_id) WHERE org_unit_id IS NOT NULL; trigram GIN on `name`.

### 7.6 `content_h5p` (detail table, PK = FK, type pinned, 011 pattern)

| Column | Type | Notes |
| --- | --- | --- |
| content_item_id | bigint PK | FK (content_item_id, type) → content_items(id, type) ON DELETE CASCADE |
| type | text NOT NULL DEFAULT 'h5p' | CHECK (type = 'h5p') |
| package_id | bigint NOT NULL FK h5p_packages(id) ON DELETE RESTRICT | current package (copy mode, or snapshot of bank's current when linked) |
| bank_item_id | bigint NULL FK content_bank_items(id) ON DELETE SET NULL | set when linked |
| tracking_enabled | boolean NOT NULL DEFAULT true | |
| grading_method | text NOT NULL DEFAULT 'highest' | CHECK IN ('highest','average','last','first','none') |
| max_points | numeric(8,3) NULL | CHECK (max_points IS NULL OR (max_points > 0 AND max_points <= 1000)) |
| review_mode | text NOT NULL DEFAULT 'own_attempts' | CHECK IN ('own_attempts','none') |
| show_frame | boolean NOT NULL DEFAULT true | |
| allow_download | boolean NOT NULL DEFAULT false | |
| show_copyright | boolean NOT NULL DEFAULT true | |

Constraints: CHECK (grading_method = 'none' OR max_points IS NOT NULL). Indexes: (bank_item_id) WHERE bank_item_id IS NOT NULL; (package_id). When linked, `package_id` is updated in the same transaction as the bank item (one UPDATE by `bank_item_id`).

### 7.7 `h5p_attempts`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| content_item_id | bigint NOT NULL FK content_items(id) ON DELETE CASCADE | |
| user_id | bigint NOT NULL FK users(id) ON DELETE RESTRICT | |
| package_id | bigint NOT NULL FK h5p_packages(id) ON DELETE RESTRICT | |
| attempt_number | integer NOT NULL | CHECK (attempt_number >= 1) |
| run_id | uuid NOT NULL | from launch token (5.3) |
| raw_score | numeric(10,3) NULL | |
| max_score | numeric(10,3) NULL | CHECK (max_score IS NULL OR max_score > 0) |
| scaled | numeric(8,5) NULL | raw / max, unclamped |
| score_clamped | boolean NOT NULL DEFAULT false | |
| duration_seconds | integer NULL | CHECK (>= 0) |
| completion | boolean NULL | |
| success | boolean NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Constraints: UNIQUE (content_item_id, user_id, attempt_number); UNIQUE (run_id). Indexes: (content_item_id, user_id) WHERE completion; (content_item_id, created_at).

### 7.8 `h5p_attempt_results`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| attempt_id | bigint NOT NULL FK h5p_attempts(id) ON DELETE CASCADE | |
| sub_content_id | text NULL | CHECK (char_length(sub_content_id) <= 128) |
| interaction_type | text NOT NULL DEFAULT 'other' | CHECK IN ('choice','true-false','fill-in','long-fill-in','matching','sequencing','likert','numeric','performance','compound','other') |
| description | text NULL | |
| correct_pattern | jsonb NULL | |
| response | text NOT NULL DEFAULT '' | |
| additionals | jsonb NULL | choices, source, target, scale, steps, extensions |
| raw_score, max_score | numeric(10,3) NOT NULL DEFAULT 0 | |
| duration_seconds | integer NULL | |
| completion, success | boolean NULL | |
| created_at | timestamptz NOT NULL | |

Index (attempt_id, id).

### 7.9 `h5p_states`

| Column | Type | Notes |
| --- | --- | --- |
| content_item_id | bigint NOT NULL FK content_items(id) ON DELETE CASCADE | |
| user_id | bigint NOT NULL FK users(id) ON DELETE CASCADE | |
| package_id | bigint NOT NULL FK h5p_packages(id) ON DELETE CASCADE | |
| state_key | text NOT NULL DEFAULT 'state' | |
| data | text NOT NULL | CHECK (octet_length(data) <= 262144); opaque to Kani |
| updated_at | timestamptz NOT NULL | |

PK (content_item_id, user_id, state_key). Index (updated_at).

### 7.10 View for the gradebook

`h5p_current_marks (content_item_id, user_id, points, attempt_id, graded_at)` is a materialised table `h5p_marks` written by `RecalculateH5pMarks` (not a SQL view, because the method changes per item): PK (content_item_id, user_id); `points numeric(8,3) NULL`; `attempt_id bigint NULL FK h5p_attempts(id) ON DELETE SET NULL`; `graded_at timestamptz NOT NULL`.

### 7.11 Laravel structure

- Actions: `StoreH5pPackage`, `ValidateH5pPackage` (job), `CreateH5pItem`, `UpdateH5pItem`, `ReplaceH5pPackage`, `IssueH5pLaunchToken`, `RecordXapiStatement`, `SaveH5pState`, `RecalculateH5pMarks` (job), `DeleteH5pAttempts`, `InstallH5pLibraries`, `SetH5pLibraryEnabled`, `DeleteH5pLibrary`, `CreateBankItem`, `LinkBankItem`, `CopyBankItem`, `DeleteBankItem`, `SaveH5pEditorContent`.
- DTOs: `H5pItemData`, `XapiStatementData` (validated subset of xAPI 1.0.3), `H5pPackageValidationResult`, `BankItemData`.
- `ContentTypeHandler` for type `h5p` (011 FR-007): `viewMarksViewed = true`, `supportsCompletion = [view, grade, pass]`, `copyInto` per FR-110.

## 8. Events, notifications and audit

| Domain event | Fired by | Notification | Audit (060) |
| --- | --- | --- | --- |
| `H5pPackageValidated` | ValidateH5pPackage | none | no |
| `H5pPackageFailed` | ValidateH5pPackage | in-app to uploader: "Your H5P file {name} could not be used: {first error}" | no |
| `H5pAttemptRecorded` | RecordXapiStatement (main statement) | none | no (volume); kept in attempts table |
| `H5pMarksRecalculated` | RecalculateH5pMarks | none | grade history rows in 040 |
| `H5pAttemptsDeleted` | DeleteH5pAttempts | in-app to affected student: "Your attempts on {item} were reset by {teacher}" | `h5p.attempts_deleted` (item, users, count, reason) |
| `H5pPackageReplaced` | ReplaceH5pPackage | none | `h5p.package_replaced` (item, old, new, attempts kept or deleted) |
| `H5pLibraryInstalled` / `Updated` / `Enabled` / `Disabled` / `Deleted` | library Actions | `Installed` via hub: in-app to site admins | `h5p.library.*` with machine name and version |
| `ContentBankItemCreated` / `Updated` / `Deleted` / `VisibilityChanged` | bank Actions | none | `content_bank.item.*` |
| `H5pReportViewed` | report controller | none | `report.viewed` (062 FR-003) |

New notification types for 050, category `courses`: `h5p.package_failed`, `h5p.attempts_reset`; category `administration`: `h5p.libraries_fetched`.

Moodle events: `\mod_h5pactivity\event\statement_received`, `course_module_viewed`, `report_viewed`; `\core_h5p\event\h5p_viewed`, `h5p_deleted`; `\core\event\contentbank_content_created`, `_updated`, `_deleted`, `_uploaded`, `_viewed`. Moodle sends no messages for H5P.

## 9. Interface notes

- **Add item:** the activity chooser gets "H5P content" with three tabs: Upload, From content bank, Create (P3). After upload the form shows "Checking file..." with a spinner and polls status (Inertia partial reload every 2 s, max 60 s), then the package title, main content type, size and licence.
- **Player page:** title, description (when `show_description`), the frame full width on phone, "Attempts" link for students when review allowed, "Reports" for staff. In Classic the course sidebar stays; in Modern the player gets full width with a back chip.
- **Reports:** table per 062 patterns; attempt detail as a list of cards on phone.
- **Content bank:** grid of cards (Modern) or table (Classic) with type icon, name, "Unlisted" chip, used-in count; actions in a kebab menu; bank switcher for course, department, college, site banks.
- **Libraries admin:** table with enable switch; usage count links to a list of items.
- **RTL:** the frame's `dir` follows the user locale; H5P content authored LTR stays LTR inside its own markup. Labels and score strings use Western digits ("3 out of 4", "7.50 / 10").
- **Accessibility:** frame has `title` = item title; keyboard focus moves into the frame on "Start".
- Strings in 5 locales: `h5p.add`, `h5p.not_available`, `h5p.browser_score_warning`, `h5p.attempts`, `h5p.score_out_of`, `content_bank.*`.

## 10. Performance and Octane notes

- Player launch: 3 queries (item with detail and package, availability via 013 cached outline, library list for package from Redis `h5p:pkg:{id}:libs`, immutable so cached forever).
- xAPI endpoint: token verify (no DB), 1 insert for result, 1 upsert for attempt, 1 job dispatch; under 150 ms p95; no session start on the content origin. Not on the exam queue; recalculation on `grades` queue with `ShouldBeUnique` per (item, user) with 10 s debounce.
- Validation and asset bundling on `default` queue with memory limit 512 MB; extraction streams entries (no full ZIP in memory).
- Library and content files served from the content origin via CDN; Kani PHP never streams library JS.
- Reports: one query with lateral join to the counted attempt per student; budget 4 queries per page.
- Octane: the H5P core adapter (if Joubel's `H5PCore` PHP classes are used for validation) holds static state; run validation only inside queue workers with `--max-jobs` and never in Octane request workers. No request data in singletons.

## 11. Edge cases

- Student loses connection mid-attempt: statements fail; the player retries with exponential backoff up to 5 times from `localStorage` queue keyed by `run_id`; duplicates are ignored by `(run_id, sub_content_id, statement id)` uniqueness (statement id from xAPI `id` when present).
- Two tabs open: each gets its own `run_id`; both attempts are recorded.
- Content reports `max = 0` with `raw > 0`: score unset; attempt does not count for grading.
- Content reports negative raw: scaled clamped to 0 for the mark; flagged.
- Student unenrolled (status change in 003): attempts and marks kept; not shown in default report filter.
- Item moved to another course is impossible (items do not move between courses in v1); copy instead.
- Library deleted while a package in the bin uses it: delete refused until the bin purge.
- Linked bank item replaced with a package of a different content type: allowed, but warn "2 course items with 118 attempts will change content type".
- Bank in a course that is deleted (course purge): course bank items cascade; links from other courses to them are converted to copies first by the purge job.
- Package uploaded by a teacher who later becomes site_admin: no re-deploy; libraries are installed only on new upload.
- Time limit or deadlines: H5P items have none; use availability dates (013).
- Archived course: player works read-only; no statements stored; reports readable.

## 12. Out of scope for this spec

| Item | Where |
| --- | --- |
| Public embedding of H5P on external sites, LTI provider | Not planned |
| H5P inside rich text (editor "Insert H5P" button, filter `displayh5p`) | Later, after this spec (needs the same launch flow) |
| xAPI LRS forwarding to an external Learning Record Store | Not planned |
| Scale (non-numeric) grades | Not in 040 |
| Attempt limits and time limits for H5P | Later if pilots ask (Moodle has none) |
| Content types other than H5P in the content bank | Later |
| Custom fields on bank items | 115 (later) |
| AI-generated H5P content | AI helper spec; would follow "teacher approves" |

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `h5pactivity` (`name`, `intro`, `grade`, `displayoptions`, `enabletracking`, `grademethod`, `reviewmode`) | `content_items` (type `h5p`) + `content_h5p`; `grademethod` 0→`none`, 1→`highest`, 2→`average`, 3→`last`, 4→`first`; `reviewmode` 1→`own_attempts`, 0→`none`; `grade` > 0 → `max_points`; `grade` < 0 (scale) → `none` with an import warning; `displayoptions` bitmask decoded with H5P core `DISPLAY_OPTION_*` |
| `.mbz` file area `mod_h5pactivity/package` | uploaded as a new package and validated (libraries must exist on Kani; the importer reports missing ones) |
| `h5pactivity_attempts` / `_results` (only when "include user data") | `h5p_attempts` / `h5p_attempt_results`; `package_id` = imported package; `run_id` generated |
| `contentbank_content` (context system / category / course) | `content_bank_items` with scope site / org unit (category mapped by the importer) / course; `visibility` 1→`public`, 2→`unlisted` |
| `h5p_libraries` | not imported; libraries come from the packages (site admin import) or the hub |
| `xapi_states` | not imported |

## 14. Open questions

1. Q1: Is a second host name per university acceptable for the H5P content origin in BadinanSoft cloud (for example `{uni}.kani-h5p.net`)? Guess: yes; self-hosters get the same-origin warning option.
2. Q2: Should Kani ship a bundled starter set of libraries (MultiChoice, TrueFalse, DragText, Blanks, InteractiveVideo, CoursePresentation, QuestionSet, Flashcards), so admins need no hub access? Guess: yes, as an Artisan command `kani:h5p:install-bundle`.
3. Q3: H5P translation codes for Badini and Kurmanji: are there community `ku`/`ckb` translations, and should BadinanSoft fund translations of the 8 bundled libraries? Locale chain in 5.6 is a guess.
4. Q4: Should H5P marks be allowed to count toward the course total at all by default, or should a site setting `h5p.allow_in_total` (default true) exist for universities that forbid browser-scored marks?
5. Q5: Hub fetch requires outbound internet to h5p.org; is that allowed for university servers? Default off assumed.

## Changes needed in v1 specs

- 002: add abilities `h5p.libraries.manage`, `h5p.content.manage`, `h5p.attempt` (participation list, FR-006), `h5p.view_attempts`, `h5p.delete_attempts`, `content_bank.view`, `content_bank.manage` with the default map in section 6.
- 011: add `h5p` to `content_items.type` CHECK and to the `ContentTypeHandler` registry; add `files.purpose` value `h5p_package`. Because `h5p_packages.file_id` points at the file (not the reverse), a package file has none of the owner FKs that 011's `num_nonnulls(...) = 1` CHECK requires. Proposed change: the CHECK becomes `purpose = 'h5p_package' OR num_nonnulls(...) = 1`, and the 011 garbage collector treats `h5p_package` files as owned while any `h5p_packages` row references them.
- 013: add an `h5p` row to the completion conditions table (on view yes, on submit no, on grade yes, on pass yes when a pass mark is set).
- 040: add `'h5p'` to `grade_items.source_type`; read marks from `h5p_marks`; forbid `role in ('final_exam','resit')` when `source_type = 'h5p'`; accept history source `h5p`.
- 050: add the three notification types in section 8.
- 012: register the `h5p` `copyInto` handler and course-bank copier; add "Delete H5P attempts" to reset options.
- 061: add the `h5p` settings group (FR-002) and the health check for the content origin.
- 062: allow the H5P item report to use the framework (course reports menu).
