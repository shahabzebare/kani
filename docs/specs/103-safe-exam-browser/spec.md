# Safe Exam Browser integration

Spec ID: 103 | Status: Draft | Version scope: later | Depends on: 032 (quiz setup, access rule interface), 033 (quiz attempts, session token, per-request checks), 002 (roles), 011 (files), 060 (audit log), 061 (settings), 050 (notifications)

## Summary

A teacher can require that a quiz is taken only in Safe Exam Browser (SEB), the free lockdown browser for Windows, macOS and iOS that university computer labs install. Kani generates the SEB configuration file (or uses an admin template or an uploaded file), gives students a "Launch Safe Exam Browser" link, and checks on every attempt request that the request comes from SEB running exactly that configuration (Config Key) and, optionally, an approved SEB build (Browser Exam Key). After submitting, students see an "Exit Safe Exam Browser" button. Site admins manage templates; teachers and assistants previewing are never blocked.

Why later: kani-mapping.md "Later" item 3 ("Quiz item statistics and Safe Exam Browser"); 032 FR-080 and FR-089 already define the access-rule interface and keep SEB columns off `quizzes`; community-demand.md item 18 says some private universities in the region already use SEB for lab exams and will ask in the first pilot. Build it right after statistics (102), before the second exam season, and only if the pilot university runs lab exams on Windows or macOS computers (SEB has no Android client, and most students in the region own Android phones).

## Users and roles

| Role | Scope | What they do |
| --- | --- | --- |
| site_admin | site | Manages SEB templates; sets site SEB options (download link, auto-reconfigure, password required); may turn SEB off on a running quiz in an emergency |
| teacher | course | Turns SEB on for a quiz, picks the mode (Kani-generated, template, upload, client config), sets quit password and quit link, browser exam keys; previews without SEB; downloads the config for lab staff; grants a student an SEB exemption |
| assistant | course | Previews without SEB; downloads the config file; cannot change SEB settings |
| student | own | Opens the quiz in SEB via the launch link; cannot start or continue an attempt outside a valid SEB |
| org_manager, org_viewer | org unit | Read-only: see that a quiz requires SEB, see SEB denial counts |
| registrar, guest | none | No access |

## User stories

### US-1 Require SEB with Kani's settings (P1)
As a teacher, I want to switch on "Require Safe Exam Browser" with sensible defaults so that students cannot browse other sites during a lab exam.

Acceptance scenarios:
1. Given quiz "Final Lab Exam" (id 42) with no attempts, When the teacher sets "Safe Exam Browser" to "Required, Kani settings" and saves with defaults, Then a `quiz_seb_settings` row exists with mode `kani`, `allow_quit` true, `show_taskbar` true, `allow_reload` true, `max_displays` 1, `allow_screen_capture` false, URL filtering off, and a generated config whose `startURL` is the quiz page `https://lms.example.edu.iq/courses/88/quizzes/42`, `sendBrowserExamKey` true, `browserWindowWebView` 3, `examSessionClearCookiesOnStart` false, `allowPreferencesWindow` false.
2. Given the save, Then `config_key` is stored as the 64-character lowercase hex SHA-256 of the SEB-JSON of the config (originatorVersion removed, keys sorted case-insensitively), and the quiz info page tells students "This quiz must be taken in Safe Exam Browser."
3. Given the setup wizard preset "Final exam" (032), Then the SEB section is shown but stays off unless the teacher turns it on.

### US-2 Student starts the exam in SEB (P1)
As a student in a computer lab, I want one button that opens the exam in SEB so that I do not have to configure anything.

Acceptance scenarios:
1. Given student Rawand opens quiz 42 in Chrome, When the quiz page loads, Then the Start button is replaced by "Launch Safe Exam Browser" (a `sebs://` link to a signed config URL valid 10 minutes), "Download configuration file" and "Download Safe Exam Browser" (the site download link), and the message "This quiz must be taken in Safe Exam Browser."
2. Given Rawand clicks "Launch Safe Exam Browser" on a lab PC with SEB 3.8 installed, When SEB opens the quiz URL and sends header `X-SafeExamBrowser-ConfigKeyHash` equal to `sha256(request URL + config_key)`, Then Kani shows the normal start page (with password prompt if the quiz has one) and Rawand can start.
3. Given Rawand's SEB was opened with another quiz's configuration, When the quiz page loads, Then access is refused with "Safe Exam Browser keys could not be validated. Use the configuration of this quiz." and a "Reconfigure" button (if auto-reconfigure is on, SEB is redirected to the config link automatically), and an `seb_denied` attempt event with reason `invalid_config_key` is recorded.
4. Given Rawand is in an attempt in SEB, When he copies the attempt URL into Firefox on the same PC and is logged in, Then every attempt request from Firefox (page, autosave, submit) is refused with code `seb_required` and the attempt continues only in SEB.

### US-3 Every attempt request is checked, not only the first (P1)
As an exam officer, I want the SEB check on every request so that a validated session cannot be reused from a normal browser.

Acceptance scenarios:
1. Given an attempt in progress in SEB with session token T, When an autosave arrives with token T but without a valid SEB key header and without a fresh JS-API validation for T, Then the autosave is rejected with HTTP 403 code `seb_required`, the answers in that request are not stored, and an attempt event `seb_denied` is written (aggregated per attempt per minute).
2. Given SEB uses the modern WebView that does not send headers on background requests, When the attempt page loads, Then the page script reads `SafeExamBrowser.security.configKey` and `browserExamKey` for `location.href`, posts them to the validate endpoint, and on success the server records `seb_validated_until = now + 10 minutes` for token T; each later autosave within that time is accepted and each successful page validation extends it.
3. Given the JS API keys are the empty placeholder ":", When the page loads, Then the script calls `SafeExamBrowser.security.updateKeys(callback)` and validates in the callback.

### US-4 Use an admin template (P1)
As a site admin, I want to publish a lab template so that every teacher uses the configuration the IT office tested.

Acceptance scenarios:
1. Given the admin uploads "Lab Windows 2027" as an unencrypted SEB XML file, When saving, Then a `seb_templates` row is stored with `enabled` true; an encrypted or binary `.seb` file is rejected with "Upload an unencrypted XML configuration (SEB Config Tool: Save as unencrypted)".
2. Given a teacher picks mode "Template" and "Lab Windows 2027", When saving, Then the quiz config is the template content with Kani's required keys set (`startURL`, `sendBrowserExamKey`, `browserWindowWebView` 3), the teacher's `allow_quit` and quit password applied, and the template's `quitURL` copied into the quiz quit link.
3. Given template "Lab Windows 2027" is used by 3 quizzes, When the admin tries to delete it, Then deletion is refused with "Used by 3 quizzes"; the admin may disable it, which hides it from new selections but keeps existing quizzes working.
4. Given the admin edits the template content while quiz 42 (no attempts) uses it, Then quiz 42's config and config key are regenerated, and quizzes with attempts keep their stored config (snapshot) and show "Template changed after this quiz was locked; the quiz keeps the earlier version."

### US-5 Upload my own config file (P2)
As a teacher with an SEB configuration from the lab administrator, I want to upload it so that the exact lab settings apply.

Acceptance scenarios:
1. Given mode "Upload", When the teacher uploads a valid unencrypted XML `.seb` file of 12 KB, Then it is stored through the files service, `startURL`, `sendBrowserExamKey` and `browserWindowWebView` are overwritten, and the config key is computed.
2. Given an upload larger than 1 MB or not a property list, Then it is rejected with a field error.
3. Given mode "Upload" and no browser exam keys, Then a warning says "Without browser exam keys, any SEB build with this configuration is accepted."

### US-6 Client configuration mode (P2)
As a lab administrator who pre-configured SEB on every lab PC, I want the quiz to accept those clients without a per-quiz file.

Acceptance scenarios:
1. Given mode "Client configuration" with browser exam keys K1 and K2 entered, When a request carries header `X-SafeExamBrowser-RequestHash` equal to `sha256(URL + K1)`, Then access is allowed.
2. Given mode "Client configuration" with no browser exam keys, When saving, Then a warning says "Only the browser name is checked; a normal browser can pretend to be SEB. Enter the lab's browser exam keys." and the setting `quiz.seb_client_mode_requires_bek` (default true) blocks saving until at least one key is entered.

### US-7 Quit after submitting (P1)
As a student, I want an "Exit Safe Exam Browser" button after I submit so that I can leave without the quit password.

Acceptance scenarios:
1. Given quit link `https://lms.example.edu.iq/seb-quit-7f3a` is set and Rawand submitted, When the receipt page shows, Then it has an "Exit Safe Exam Browser" button linking to the quit link; SEB recognises `quitURL` and asks for confirmation if `confirm_quit` is on.
2. Given no quit link is set, Then the receipt page says "Ask the invigilator to close Safe Exam Browser."
3. Given Rawand has not finished an attempt, Then no exit button is shown on the quiz page.

### US-8 Preview and lab staff (P1)
As a teacher, I want to preview the quiz in my normal browser and download the config for the lab technician.

Acceptance scenarios:
1. Given the teacher previews quiz 42 in Chrome, Then the preview opens with a notice "Safe Exam Browser is required for students; you are previewing without it."
2. Given the teacher clicks "Download SEB configuration", Then `final-lab-exam.seb` downloads (content type `application/seb`, `Cache-Control: private, max-age=1, no-transform`) and the download is audited.
3. Given a student opens the config download URL after the signed link expired, Then HTTP 403 "This link has expired. Open the quiz page again."

### US-9 Exemption for one student (P2)
As a teacher, I want to exempt a blind student who uses a screen reader that SEB blocks so that they can take the exam in a normal browser in the accessibility room.

Acceptance scenarios:
1. Given a user override for student Lana with "Exempt from Safe Exam Browser" checked and reason "Screen reader (JAWS)", Then Lana can start and continue the attempt in a normal browser, and the attempt events record `seb_exempt`.
2. Given the exemption, Then the results table (034) shows an "SEB exempt" marker on Lana's attempt.

### US-10 Emergency: SEB fails in the lab (P2)
As a site admin, I want to turn SEB off for a running quiz when the lab's SEB installation breaks so that the exam can continue.

Acceptance scenarios:
1. Given quiz 42 is open with 80 attempts in progress, When the site admin chooses "Suspend SEB requirement" with reason "SEB crash on lab 3 PCs", Then `suspended_at` is set, all further requests skip the SEB check, teachers of the course get an in-app and email notice, and the action is audited with the reason.
2. Given SEB is suspended, When the admin chooses "Resume SEB requirement", Then checks apply again from the next request.

## Functional requirements

### Settings and modes
- FR-001: SEB MUST be implemented as an access rule class `SafeExamBrowserRule` implementing 032's `QuizAccessRule` (`preventStart`, `preventAccess`, `preflightFields`, `validatePreflight`, `endTime`); the attempt engine MUST NOT contain SEB-specific code.
  - Moodle: `quizaccess_seb` (`public/mod/quiz/accessrule/seb/rule.php`) extends `access_rule_base`; `prevent_access()` returns a message to block.
- FR-002: The SEB setting of a quiz MUST be one of: `off`, `kani` (Kani-generated config from teacher settings), `template`, `upload`, `client` (pre-configured clients, no per-quiz config).
  - Moodle: `settings_provider::USE_SEB_NO` 0, `USE_SEB_CONFIG_MANUALLY` 1, `USE_SEB_TEMPLATE` 2, `USE_SEB_UPLOAD_CONFIG` 3, `USE_SEB_CLIENT_CONFIG` 4.
- FR-003: Mode `template` MUST offer only enabled templates; when no template is enabled, the option MUST NOT be offered.
  - Moodle: `get_requiresafeexambrowser_options()` hides template when `get_template_options()` is empty.
- FR-004: Settings in mode `kani` MUST be (default in brackets): show task bar [on], show Wi-Fi control [off], show reload button [on], show time [on], show keyboard layout [on], allow quit [on], quit password [generated], quit link [generated], confirm quit [on], audio control [off], mute on start [off], allow camera [off], allow microphone [off], allow screen capture [off], maximum displays [1, range 1 to 3], spell checking [off], allow reload [on], URL filtering [off], filter embedded content [off], allowed and blocked expressions and regexes [empty], show SEB download link [on], browser exam keys [empty].
  - Moodle: `seb_quiz_settings::define_properties()` defaults; `validate_alloweddisplaysmaxnumber()` 1 to 3; `get_bool_seb_setting_map()`.
- FR-005: When SEB is turned on in mode `kani` or `template`, Kani MUST pre-fill a random 10-character quit password (letters and digits, no look-alike characters) and a quit link `https://{host}/seb-quit/{random 16 characters}`; the teacher MAY change or clear them.
  - Kani differs: Moodle leaves both empty, so students can quit SEB freely or are stuck after submitting.
- FR-006: The quit password MUST be stored with Laravel's encrypted cast and MUST be at most 64 characters; the generated config MUST contain only `hashedQuitPassword` = lowercase hex SHA-256 of the password (the SEB file format).
  - Moodle: `quitpassword` stored in plain text in `quizaccess_seb_quizsettings` (database research 04 smell 15); `process_quit_password_settings()` hashes with unsalted SHA-256 into the plist.
- FR-007: When a quit password shorter than 8 characters is entered, the form MUST warn "Students can download the configuration file; a short quit password can be guessed from it."
  - Moodle: `config.php` serves the full config (with the unsalted hash) to any logged-in user who can view the quiz; Kani limits download (FR-030) and warns.
- FR-008: URL filter rules MUST be stored as ordered rows (action allow/block, regex yes/no, expression up to 1,000 characters, max 100 rules); regex rules MUST compile as PCRE on save.
  - Moodle: four newline-separated text columns `expressionsallowed`, `regexallowed`, `expressionsblocked`, `regexblocked`, turned into `URLFilterRules` dictionaries (`process_url_filters()`), no regex validation.
- FR-009: Browser exam keys MUST be lowercase 64-character hex strings, distinct, at most 50; input accepts spaces, commas, semicolons and new lines as separators and is lower-cased.
  - Moodle: `validate_allowedbrowserexamkeys()` regex `^[a-f0-9]{64}$`, distinct check; `split_keys()` separators.
- FR-010: Mode `client` MUST require at least one browser exam key unless the site setting `quiz.seb_client_mode_requires_bek` is false.
  - Kani differs: Moodle's client mode with no keys only checks that the User-Agent contains "SEB" (`validate_basic_header()`, `is_using_seb()`), which any browser can fake.
- FR-011: If the site setting `quiz.seb_requires_quiz_password` is true, turning SEB on MUST require a quiz password (032).
  - Moodle: `quizaccess_seb/quizpasswordrequired` (default off), error `passwordnotset`.
- FR-012: SEB settings MUST be locked once the quiz is locked (032 `structure_locked_at` set by the first non-preview attempt); only FR-060 (suspend) and the quit link display text may change after that.
  - Moodle: `settings_provider::is_seb_settings_locked()` = `quiz_has_attempts()`.

### Generated configuration and config key
- FR-020: For modes `kani`, `template` and `upload`, Kani MUST build the SEB property-list XML and always set: `startURL` = absolute quiz page URL, `sendBrowserExamKey` = true, `browserWindowWebView` = 3 (prefer modern). Mode `kani` MUST also set `examSessionClearCookiesOnStart` = false, `allowPreferencesWindow` = false, `URLFilterRules`, `hashedQuitPassword` (if set) and `quitURL` (if set).
  - Moodle: `process_required_enforced_settings()`, `process_seb_config_manually()`.
- FR-021: In mode `template`, the template content MUST be the base; Kani MUST apply `allowQuit` and the quit password from the quiz, and copy a template `quitURL` into the quiz quit link. In mode `upload`, only the required keys of FR-020 MUST be changed, and a file `quitURL` MUST be copied into the quiz quit link.
  - Moodle: `process_seb_template()`, `process_seb_upload_config()`, `process_quit_url_from_template_or_config()`.
- FR-022: The config key MUST be computed as: parse the plist; remove `originatorVersion`; convert dates to ISO 8601 UTC, keep data as base64 strings, remove empty dictionaries; sort dictionary keys case-insensitively with natural ordering, recursively; JSON-encode with no whitespace, no Unicode escaping, no slash escaping, backslashes literal; SHA-256; lowercase hex.
  - Moodle: `config_key::generate()`, `property_list::to_json()` and `prepare_plist_for_json_encoding()`; SEB spec "SEB Config Key".
- FR-023: The generated XML and config key MUST be stored on `quiz_seb_settings` when settings are saved (not recomputed per request), and recomputed whenever the quiz URL, template content (for unlocked quizzes) or upload changes.
  - Moodle: computes on save and caches in MUC caches `config`, `configkey`, `quizsettings` (`db/caches.php`).
- FR-024: A Pest test MUST check the config key implementation against at least 3 published SEB example configurations with known keys, and against keys produced by the SEB Config Tool for a Kani-generated file.

### Key checks
- FR-030: The quiz page, start, every attempt page load, autosave, flag, page fetch and submit MUST run `SafeExamBrowserRule::preventAccess` for students (not for preview, not when exempt, not when suspended).
  - Moodle: `prevent_access()` runs on quiz pages, but returns early when `validate_session_access()` finds `$SESSION->quizaccess_seb_access[cmid]` true, so after one valid request no key is checked again in that PHP session. Kani differs: checks every request (US-3), consistent with 033 FR-087 for networks.
- FR-031: A request MUST be accepted when any of these holds: (a) header `X-SafeExamBrowser-ConfigKeyHash` equals `sha256(U + config_key)` (modes kani, template, upload); and, when browser exam keys are set (or mode is client), header `X-SafeExamBrowser-RequestHash` equals `sha256(U + k)` for one allowed key k; or (b) the attempt session token (033) has `seb_validated_until > now` from a JS-API validation (FR-033). U is the absolute request URL as the client saw it, built from `APP_URL` scheme and host plus the request path and query, without fragment.
  - Moodle: `seb_access_manager::check_key()` `hash('sha256', $url . $validkey) === $key` with `$FULLME`; headers `HTTP_X_SAFEEXAMBROWSER_CONFIGKEYHASH`, `HTTP_X_SAFEEXAMBROWSER_REQUESTHASH`.
- FR-032: Hash comparison MUST use `hash_equals` (constant time); header values MUST be trimmed and lower-cased.
  - Moodle: uses `===`.
- FR-033: The endpoint `POST /quizzes/{quiz}/seb/validate` MUST accept `{url, config_key_hash, browser_exam_key_hash, session_token}`, require that `url` has the same host as `APP_URL` and a path of the quiz or attempt pages, check the hashes as in FR-031 with U = `url`, and on success set `seb_validated_until = now + quiz.seb_validation_ttl_seconds` (default 600) on the attempt session (or on the user's quiz-page session before an attempt exists). It MUST be rate-limited to 20 calls per user per minute.
  - Moodle: external function `quizaccess_seb_validate_quiz_keys` (`classes/external/validate_quiz_keys.php`) called by `amd/src/validate_quiz_access.js`; sets the session flag forever.
- FR-034: The attempt page MUST re-run the JS-API validation on every page load and every 5 minutes while open, so the validation never lapses during a long exam.
- FR-035: A refused request MUST return the localised message, the action buttons (launch, download config, download SEB, reconfigure) where they apply, and HTTP 403 with code `seb_required` or `seb_invalid_keys` for JSON (autosave) requests.
- FR-036: When `quiz.seb_auto_reconfigure` is on (default on) and a request comes from SEB (User-Agent contains "SEB") with a config key header that does not match, the quiz page MUST redirect SEB to the `sebs://` config link.
  - Moodle: `should_redirect_to_seb_config_link()`, setting `autoreconfigureseb` default 1.
- FR-037: Teachers, assistants and site_admins MUST bypass SEB in preview; students MUST bypass only with an exemption override (FR-050) or while suspended (FR-060).
  - Moodle: capability `quizaccess/seb:bypassseb` for editingteacher and manager (non-editing teachers are blocked); no per-student exemption except role overrides.

### Config download and launch links
- FR-040: The quiz page MUST give students a launch link `sebs://{host}/seb/config/{quiz}?expires=...&signature=...` and an `https://` download link with the same signed query, valid `quiz.seb_config_link_minutes` (default 10), bound to the user id. The download MUST work without a session cookie (SEB fetches it itself) but only within the signature's life.
  - Moodle: `link_generator::get_link()` returns `sebs://.../mod/quiz/accessrule/seb/config.php?cmid=`; `helper::get_seb_config_content()` calls `require_login()`, which depends on SEB sharing the session; Kani uses signed URLs instead.
- FR-041: The config response MUST have headers `Content-Type: application/seb`, `Content-Disposition: attachment; filename={quiz-slug}.seb`, `Cache-Control: private, max-age=1, no-transform`, `Pragma: no-cache`.
  - Moodle: `helper::get_seb_file_headers()` (file name always `config.seb`).
- FR-042: Students MUST get a signed link only while the quiz is visible to them and the effective close time (032 resolver) has not passed; teachers and assistants MAY download at any time (audited).
- FR-043: Which links show MUST follow site setting `quiz.seb_links` (any of `seb`, `http`; default both) and the quiz "show SEB download link" setting with site setting `quiz.seb_download_url` (default `https://safeexambrowser.org/download_en.html`).
  - Moodle: `showseblinks`, `downloadlink`, `showsebdownloadlink`.
- FR-044: The exit button with the quit link MUST appear on the receipt page and the quiz page only after the student has at least one submitted attempt.
  - Moodle: `get_quit_button()` requires finished attempts.

### Exemptions and suspension
- FR-050: A user override (032 `quiz_overrides`) MUST be able to carry `seb_exempt` with a mandatory reason; group overrides MUST NOT exempt.
- FR-051: Every attempt started or continued under an exemption MUST write attempt event `seb_exempt` once per attempt.
- FR-060: A site_admin (and a teacher, if site setting `quiz.seb_teacher_can_suspend` is true, default false) MUST be able to suspend and resume the SEB requirement of a locked quiz with a reason; both actions MUST be audited and notify the course teachers.

### Templates
- FR-070: Templates MUST have name (1 to 255, unique case-insensitive), description, content (valid unencrypted SEB plist XML, at most 1 MB), enabled flag and position.
  - Moodle: `quizaccess_seb\template` persistent (`name`, `description`, `content`, `enabled`, `sortorder`), `validate_content()` uses `helper::is_valid_seb_config()`.
- FR-071: A template used by any quiz MUST NOT be deleted; it MAY be disabled.
  - Moodle: `template::can_delete()`; lang `cantdelete`.
- FR-072: Editing a template's content MUST regenerate config and key of every unlocked quiz using it, in one queued job on the `default` queue; locked quizzes keep their stored config.
  - Kani differs: Moodle regenerates via caches on read, which changes the key of quizzes already running.
- FR-073: Template XML MUST be parsed with external entities disabled (no XXE) and a size limit; DOCTYPE declarations MUST be rejected.

### Import and copy
- FR-080: Course copy (012) MUST copy SEB settings, URL rules, browser exam keys and template link, MUST generate a new quit password and quit link, and MUST NOT copy suspensions or exemptions.

## Business rules and calculations

### Key formulas

| Name | Formula | Header |
| --- | --- | --- |
| Config Key (CK) | `sha256(SEB-JSON(config))`, lowercase hex | not sent itself |
| Config key hash | `sha256(U + CK)` | `X-SafeExamBrowser-ConfigKeyHash` |
| Browser Exam Key (BEK) | from SEB build + config (entered by admin from the SEB client) | not sent itself |
| Request hash | `sha256(U + BEK)` | `X-SafeExamBrowser-RequestHash` |
| JS API | `SafeExamBrowser.security.configKey` = `sha256(location.href + CK)`; `.browserExamKey` = `sha256(location.href + BEK)`; ":" = not yet available | posted to FR-033 |

Example: U = `https://lms.example.edu.iq/courses/88/quizzes/42`, CK = 64 hex characters; the server computes `hash('sha256', U . CK)` and compares with the header using `hash_equals`.

### Which checks apply per mode

| Mode | Config key checked | BEK checked | User-Agent "SEB" needed |
| --- | --- | --- | --- |
| off | no | no | no |
| kani, template | yes | only if keys entered | no |
| upload | yes | only if keys entered | no |
| client | no | yes (required, FR-010) | yes |

Moodle: `should_validate_config_key()` (manual, template, upload), `should_validate_browser_exam_key()` (upload, client only: BEKs entered in manual or template mode are ignored), `should_validate_basic_header()` (client). Kani differs: browser exam keys are checked in every mode where entered.

### Access decision per request

```mermaid
stateDiagram-v2
    [*] --> required: rule active
    required --> allowed: preview / exempt / suspended
    required --> header_check
    header_check --> allowed: valid header hashes
    header_check --> token_check: no or invalid headers
    token_check --> allowed: seb_validated_until > now
    token_check --> denied: otherwise
    denied --> reconfigure: SEB user agent, wrong config key, auto-reconfigure on
    denied --> [*]: 403 seb_required / seb_invalid_keys, event seb_denied
    allowed --> [*]
```

### Settings (061)

| Key | Default | Notes |
| --- | --- | --- |
| `quiz.seb_enabled` | false | site switch; when false the SEB option is hidden |
| `quiz.seb_auto_reconfigure` | true | FR-036 |
| `quiz.seb_links` | ["seb","http"] | FR-043 |
| `quiz.seb_download_url` | `https://safeexambrowser.org/download_en.html` | |
| `quiz.seb_requires_quiz_password` | false | FR-011 |
| `quiz.seb_client_mode_requires_bek` | true | FR-010 |
| `quiz.seb_validation_ttl_seconds` | 600 | 60 to 3600 |
| `quiz.seb_config_link_minutes` | 10 | 1 to 120 |
| `quiz.seb_teacher_can_suspend` | false | FR-060 |
| Minimum client versions note | macOS 2.1.5pre2, Windows 3.0, iOS 2.1.14 | shown to admins (Moodle `setting:supportedversions`) |

### Limits

Quit password 64 characters; URL rules 100, 1,000 characters each; browser exam keys 50; template or upload 1 MB; template name 255.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn SEB on/off, edit SEB settings (unlocked quiz) | teacher, site_admin | course |
| View SEB settings (quit password hidden) | teacher, assistant, org_manager, org_viewer | course; org unit |
| Reveal quit password | teacher, site_admin | course |
| Download config file any time | teacher, assistant, site_admin | course |
| Get signed launch link | student (enrolled, quiz visible, before close) | own |
| Preview without SEB | teacher, assistant, site_admin | course |
| Grant SEB exemption (override) | teacher, site_admin | course |
| Suspend / resume SEB on a locked quiz | site_admin; teacher if `quiz.seb_teacher_can_suspend` | site; course |
| Manage templates | site_admin | site |
| Change SEB site settings | site_admin | site |

Moodle splits SEB into 30 capabilities (`db/access.php`: one per setting, `managetemplates` for manager, `bypassseb` for editingteacher and manager); a teacher who lacks one per-setting capability gets "conflicting permissions" and cannot save the quiz form's SEB section (`is_conflicting_permissions()`). Kani uses the fixed role map: one policy, `QuizSebPolicy`.

## Data model

### quiz_seb_settings
| Column | Type | Notes |
| --- | --- | --- |
| quiz_id | bigint PK FK quizzes(id) ON DELETE CASCADE | row exists only when mode is not off |
| mode | text NOT NULL CHECK in ('kani','template','upload','client') | |
| template_id | bigint NULL FK seb_templates(id) ON DELETE RESTRICT | |
| upload_file_id | bigint NULL FK files(id) ON DELETE RESTRICT | |
| options | jsonb NOT NULL DEFAULT '{}' | the 17 boolean/number options of FR-004 as {"show_taskbar": true, "max_displays": 1, ...}; JSONB justified: SEB option set changes between SEB versions, read whole, validated by a DTO, never queried by field (replaces 17 columns of Moodle's 33-column row) |
| quit_password | text NULL | encrypted cast |
| quit_url | text NULL | CHECK (quit_url ~ '^https://') |
| allowed_browser_exam_keys | text[] NOT NULL DEFAULT '{}' | CHECK (cardinality <= 50); each matches `^[a-f0-9]{64}$` (Action plus CHECK via `array_position` helper function) |
| show_download_link | boolean NOT NULL DEFAULT true | |
| config_xml | text NULL | generated; NULL in client mode |
| config_key | char(64) NULL | |
| config_generated_at | timestamptz NULL | |
| template_version_hash | char(64) NULL | sha256 of template content used (detect template change) |
| suspended_at | timestamptz NULL | FR-060 |
| suspended_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| suspend_reason | text NULL | |
| created_by, updated_by | bigint NOT NULL FK users(id) ON DELETE RESTRICT | |
| created_at, updated_at | timestamptz NOT NULL | |

CHECKs: `(mode = 'template') = (template_id IS NOT NULL)`; `(mode = 'upload') = (upload_file_id IS NOT NULL)`; `mode = 'client' OR (config_xml IS NOT NULL AND config_key IS NOT NULL)`. The at-least-one-key rule for client mode (FR-010) is enforced in the Action because it depends on a site setting. Index (template_id).

### quiz_seb_url_rules
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| quiz_id | bigint NOT NULL FK quiz_seb_settings(quiz_id) ON DELETE CASCADE | |
| position | smallint NOT NULL | UNIQUE (quiz_id, position) |
| action | text NOT NULL CHECK in ('allow','block') | |
| is_regex | boolean NOT NULL | |
| expression | text NOT NULL CHECK (char_length(expression) BETWEEN 1 AND 1000) | |

### seb_templates
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| name | varchar(255) NOT NULL | UNIQUE (lower(name)) |
| description | text NOT NULL DEFAULT '' | |
| content | text NOT NULL | unencrypted plist XML |
| content_hash | char(64) NOT NULL | |
| enabled | boolean NOT NULL DEFAULT true | |
| position | integer NOT NULL DEFAULT 0 | |
| created_by, updated_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

### Additions to v1 tables
| Table | Column | Type | Notes |
| --- | --- | --- | --- |
| quiz_overrides (032) | seb_exempt | boolean NOT NULL DEFAULT false | CHECK (NOT seb_exempt OR user_id IS NOT NULL); reason required by Action |
| quiz_attempts (033) | seb_validated_until | timestamptz NULL | per current session token |
| quiz_attempts (033) | seb_exempt | boolean NOT NULL DEFAULT false | snapshot at start |
| attempt_events.kind (033) | add 'seb_denied', 'seb_validated', 'seb_exempt' | | |

Before an attempt exists, the quiz-page validation is stored in Redis `seb:{quiz}:{user}` with TTL `seb_validation_ttl_seconds`.

### Diagram
```mermaid
erDiagram
    quizzes ||--o| quiz_seb_settings : "SEB on"
    seb_templates ||--o{ quiz_seb_settings : "template mode"
    files ||--o{ quiz_seb_settings : "upload mode"
    quiz_seb_settings ||--o{ quiz_seb_url_rules : "URL filter"
    quiz_overrides }o--|| quizzes : "seb_exempt"
```

Replaces Moodle `quizaccess_seb_quizsettings` (33 columns, plain-text quit password, 4 newline text columns for rules, keys as free text) and `quizaccess_seb_template`.

### Laravel structure
- Models: `QuizSebSettings`, `QuizSebUrlRule`, `SebTemplate` with Query Builders (`SebTemplateQuery::enabled()`, `->usedCount()`).
- Actions: `SaveQuizSebSettings`, `GenerateSebConfig`, `ComputeSebConfigKey`, `ValidateSebRequest`, `ValidateSebJsKeys`, `IssueSebConfigLink`, `DownloadSebConfig`, `SuspendQuizSeb`, `ResumeQuizSeb`, `SaveSebTemplate`, `DeleteSebTemplate`, `RegenerateTemplateQuizzes` (job).
- Services: `SebPlist` (parse with libxml `LIBXML_NONET`, no entity loading; write XML), `SebJson` (canonical JSON per FR-022).
- DTOs: `SebOptionsData`, `SebSettingsData`, `SebValidationResultData`.
- Pest: `SebJson` and `ComputeSebConfigKey` against fixtures (FR-024); `ValidateSebRequest` dataset per mode x headers x token; feature tests that autosave without SEB is refused and answers are not stored; XXE test.

## Events, notifications and audit

| Domain event | Notified | Channel | Audit |
| --- | --- | --- | --- |
| `QuizSebSettingsSaved` (mode, key changed yes/no) | none | | `audit_log` `quiz.seb_settings_changed` (no password) |
| `SebAccessDenied` (reason: not_seb, invalid_config_key, invalid_browser_key; received hashes) | none | | `attempt_events` `seb_denied` (aggregated per attempt per minute) or activity log before an attempt; payload keeps the expected config key and received hashes (Moodle `access_prevented` does the same) |
| `SebValidated` (JS API) | none | | `attempt_events` `seb_validated` first time per attempt only |
| `SebConfigDownloaded` (by staff) | none | | activity log |
| `SebExemptionGranted` | none | | `audit_log` with reason |
| `QuizSebSuspended` / `QuizSebResumed` | course teachers | in-app, email | `audit_log` with reason |
| `SebTemplateCreated` / `Updated` / `Disabled` / `Enabled` / `Deleted` | none | | `audit_log` |
| `SebDenialSpike` (more than 20 denials in 5 minutes on one quiz) | course teachers | in-app | activity log |

Moodle events: `access_prevented`, `template_created`, `template_updated`, `template_deleted`, `template_enabled`, `template_disabled` (`classes/event/`).

## Interface notes

- Quiz settings (032) gain a "Safe Exam Browser" section in the security step of the wizard: a select (Off, Required with Kani settings, Required with template, Required with uploaded file, Required with lab-configured browsers), then only the fields of the chosen mode; advanced options folded under "More SEB options". Classic: form section like Moodle; Modern: a card with a summary line "SEB required, quit password set, 0 URL rules".
- Quit password field with show/hide and "Generate"; quit link with copy button.
- Student quiz page states: not in SEB (launch, download config, download SEB, short help "Ask the invigilator if Safe Exam Browser does not open"); in SEB validating ("Checking Safe Exam Browser..."); denied (message plus reconfigure); allowed (normal start).
- The attempt page inside SEB uses the normal layout without the global navigation and notifications (Moodle sets page layout `secure` and disables popup notifications in `setup_attempt_page()`).
- Admin: "Safe Exam Browser templates" page under Administration > Quizzes: list with name, enabled toggle, used-by count, upload or paste XML, download.
- All texts in en, ar, ckb, kmr, kmr-Arab; RTL layout; Western digits; key strings and URLs always LTR.
- Phone-first note: SEB has no Android client; on an Android phone the student page says "This quiz must be taken on a lab computer with Safe Exam Browser" instead of a launch button.

## Performance and Octane notes

- Per request cost: one Redis read of the quiz's SEB summary (`seb:conf:{quiz}` = mode, config key, BEK list, suspended flag; invalidated on save), 1 or 2 SHA-256 computations, no database query. Autosave budget in 033 stays unchanged (under 5 ms added p95).
- The session-token validation timestamp is kept in the attempt's Redis hash (033 key layout) and flushed with other attempt fields; the check reads Redis only.
- 3,000 students validating via the JS API at 09:00: 3,000 small POSTs over about 1 minute, Redis only; rate limiter per user.
- Config generation and template regeneration run on the `default` queue, never the `exam` queue.
- Octane: `SebPlist` and `SebJson` are stateless; the trusted host for U comes from config, not from request headers.

## Edge cases

- Reverse proxy terminates TLS and the app sees `http://`: U is built from `APP_URL`, so hashes still match; a test covers it.
- Query string order: U uses the query exactly as requested (raw `REQUEST_URI`), not a re-encoded one; SEB hashes the exact URL it requested.
- URL with a fragment (`#q5`): SEB excludes fragments; Kani strips them.
- Inertia partial reload (`X-Inertia` requests): treated as attempt requests and checked.
- Student uses SEB on iOS with the modern WebView: headers may be missing on XHR; JS-API validation (FR-033) covers it.
- Student's SEB too old for the config key feature: denied as `invalid_config_key`; the message mentions minimum versions.
- Teacher changes the quiz URL slug (course moved): config regenerated if unlocked; if locked, the old config still points to the old URL, which redirects; a warning tells the teacher before the change.
- SEB requirement added to a quiz with pre-created `not_started` attempts: allowed (not locked); pre-created attempts are unaffected.
- Network rule (032) and SEB together: both must pass; the network rule is checked first.
- Exempt student also has extra time: both from the same override row.
- Template disabled while quizzes use it: existing quizzes keep working; editing such a quiz keeps the template selected but warns.
- Uploaded file with `startURL` of another site: overwritten (FR-020); warning shown.
- Uploaded file containing `hashedQuitPassword`: kept; the quiz quit password field shows "Set by uploaded file".
- SEB suspended while attempts run: the next autosave passes; students see no change; denial counter stops.
- Clock: validation TTL uses server time only.

## Out of scope (later than this spec)

- Encrypted `.seb` files (password or certificate encrypted), SEB Server integration, live proctoring with SEB Server (later, if universities run SEB Server).
- Lockdown on Android (no SEB client); other lockdown browsers (Respondus LockDown Browser is commercial: never in core).
- Generating browser exam keys automatically (they come from the lab's SEB build).
- Per-section or per-page SEB rules; SEB for assignments.

## Moodle import mapping

| Moodle (`.mbz` quiz backup, `quizaccess_seb_quizsettings`) | Kani |
| --- | --- |
| `requiresafeexambrowser` 0/1/2/3/4 | no row / `kani` / `template` / `upload` / `client` |
| boolean columns (`showsebtaskbar`, `allowuserquitseb`, ...) and `alloweddisplaysmaxnumber`, `allowscreencapture` | `options` JSON |
| `quitpassword` (plain text) | `quit_password` (encrypted) |
| `linkquitseb` | `quit_url` (only https kept) |
| `expressionsallowed`, `regexallowed`, `expressionsblocked`, `regexblocked` (newline lists) | `quiz_seb_url_rules`, one row per line in that order |
| `allowedbrowserexamkeys` | `allowed_browser_exam_keys` |
| `templateid` + `quizaccess_seb_template` | matched by name to an existing Kani template, else imported as a disabled template and flagged for the admin |
| uploaded config file (file area `filemanager_sebconfigfile`) | `upload_file_id` |
| config key | recomputed (start URL changes to Kani's URL, so the key always differs) |

The import report says "SEB settings imported; the configuration file changed because the quiz URL changed. Lab computers that use the old Moodle configuration must download the new file."

## Open questions

1. Does the pilot university run lab exams on Windows or macOS PCs with SEB, or on student phones? If phones, this spec waits.
2. Should teachers be able to suspend SEB in an emergency, or only site admins? Current answer: admins only (setting).
3. Default quit password generation (FR-005): do invigilators prefer one shared password per exam session? Guess: yes, the teacher can type one.
4. Is the 10-minute signed config link long enough for slow lab logins? Guess: yes.
5. Are BEKs known for the lab's SEB builds, so that client mode can be used? Needs the lab IT office.

## Changes needed in v1 specs

- 032: add `quiz_overrides.seb_exempt` (and reason requirement); the security step of the wizard gets an SEB section; FR-089 ("quiz table MUST NOT carry SEB columns") stays true because SEB lives in `quiz_seb_settings`.
- 033: add `seb_validated_until` and `seb_exempt` to `quiz_attempts`, kinds `seb_denied`, `seb_validated`, `seb_exempt` to `attempt_events`; access rules must run on page fetch, flag and Inertia partial reloads, not only page load, autosave and submit.
- 012: course copy must call the SEB copy hook (FR-080).
- 061: add the `quiz.seb_*` settings and the SEB templates admin page.
