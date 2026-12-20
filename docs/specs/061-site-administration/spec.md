# Site administration

Spec ID: 061 | Status: Draft | Version scope: v1 | Depends on: 001 (accounts, password reset, login-as, archive and delete rules), 002 (roles, `staff_roles`, `org_units`, who may grant what), 005 (CSV/XLSX upload), 010 (courses, terms), 050 (notification channels, `push_subscriptions`, `whatsapp_contacts`), 060 (audit log). Used by: every spec that reads a setting.

## Summary

Administration is an area inside the one Kani app, not a separate panel. It gives site admins a small set of typed settings defined in code (about 9 groups instead of Moodle's 1,500 keys), with every change recorded. It covers branding within the design system, enabled locales and default locale, maintenance mode that never cuts off a running exam, user and course management screens, scheduled task status and failed jobs, system health checks, PWA settings, and encrypted credentials for SMTP, WAHA (WhatsApp) and web push (VAPID).

## Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Everything in this spec: settings, branding, locales, maintenance, users, courses, tasks, failed jobs, health, PWA, channel credentials |
| registrar | User management (create, edit, suspend, reset password, assign roles allowed by 002), course management site-wide; no settings, no credentials, cannot grant site_admin |
| org_manager | Course management inside their org unit subtree; user actions that 001 allows in scope (for example password reset for users whose home org unit is in the subtree) |
| org_viewer | Read-only course list in their unit |
| teacher, assistant, student, guest | No access to Administration; they see branding, locale choices, maintenance banners |
| system | Scheduler writes task runs; health checks run on a schedule |

## User stories

### US-1 (P1) Change a setting safely and see its history
As a site admin, I want typed settings with validation and a change history so that a wrong value can be found and undone.

Acceptance scenarios:
1. Given `security.session_timeout_minutes` is at default 480, When the admin sets 120 and saves, Then a `settings` row stores `120` (JSON number), `setting_changes` stores old `480` (default), new `120`, admin id, time, and the audit log gets `admin.setting_changed`.
2. Given the admin enters `5` for session timeout, Then the form rejects it with "Must be between 15 and 1440 minutes" and nothing is saved.
3. Given the admin opens History for that setting, Then they see every change newest first with who, when, old, new, and a "Restore this value" button that creates a new change (it does not delete history).
4. Given the hosting has set `KANI_SESSION_TIMEOUT=60` in the environment, Then the field shows `60`, is read-only, and is labelled "Managed by hosting".

### US-2 (P1) Brand the university within the design system
As a site admin, I want to upload our logo and pick an accent colour so that Kani looks like our university without breaking the design.

Acceptance scenarios:
1. Given a 1,200 x 400 PNG of 180 KB, When the admin uploads it as the main logo, Then it is stored, resized variants (height 48 px and 96 px) are generated, and the top bar shows it in both Classic and Modern styles.
2. Given an SVG file, When uploaded as logo, Then it is rejected with "Use PNG, JPEG or WebP".
3. Given the accent palette, When the admin opens Branding, Then only design-system-approved swatches are offered (no yellow, green, orange or red hues) and each shows its contrast ratio on Paper and Night ink themes; free hex entry is not available.
4. Given the admin uploads a 2.4 MB logo, Then it is rejected with "Maximum 1 MB".

### US-3 (P1) Choose which languages are offered
As a site admin, I want to enable a subset of the 5 locales and set the default so that students see the right language first.

Acceptance scenarios:
1. Given all 5 locales enabled and default `ckb`, When the admin disables `kmr`, Then `kmr` disappears from the language menu and users whose preference is `kmr` see the site in the default locale, while their stored preference stays `kmr`.
2. Given default `ckb`, When the admin tries to disable `ckb`, Then the form shows "Choose another default first".
3. Given only `en` would remain enabled, When the admin tries to disable it, Then the form rejects it: "At least one language must stay enabled".

### US-4 (P1) Plan maintenance without hurting an exam
As a site admin, I want to schedule maintenance with a warning banner, and be stopped if an exam is running, so that no student loses an attempt.

Acceptance scenarios:
1. Given the admin schedules maintenance for `2027-02-01 22:00` with message "Upgrade, back at 23:00", When users browse after `2027-02-01 20:00` (2 hours before, setting `maintenance.warning_minutes = 120`), Then every page shows a banner with a countdown in their locale.
2. Given quiz "Final exam" closes at `2027-02-01 22:30`, When the admin schedules maintenance at `22:00`, Then a blocking warning lists the quiz, its course and 240 students enrolled, and saving needs the admin to type `CONFIRM`.
3. Given maintenance is scheduled at `22:00`, When a student tries to start a timed quiz attempt at `21:40` with a 30-minute limit, Then the start page says "This attempt would overlap planned maintenance at 22:00" and does not start it.
4. Given soft maintenance is on and Rawa's attempt started at `21:10` with deadline `22:10`, Then her autosave and submit requests keep working until `22:10`, while all other pages return the localised maintenance page (HTTP 503).
5. Given soft maintenance is on, When a site admin logs in, Then they can use the whole site and see a red "Maintenance mode is on" bar.

### US-5 (P1) Manage users
As a registrar, I want to find, create, edit, suspend and reset users so that support requests are handled in minutes.

Acceptance scenarios:
1. Given 18,000 users, When the registrar types `0142` in search, Then users whose SIS ID, username, email, phone or name contain `0142` are listed within 300 ms, 25 per page.
2. Given student Azad cannot log in, When the registrar chooses "Reset password > Send link" and WhatsApp, Then the reset link defined in 001 goes to Azad's verified WhatsApp number (email if WhatsApp is unavailable), all his sessions end, and `admin.password_reset_by_admin` is logged.
3. Given the registrar suspends Azad, Then Azad's sessions are ended within 1 minute and his next request redirects to the login page with "Your account is suspended. Contact the registration office."
4. Given the registrar tries to give someone the site_admin role, Then the option is not shown and the API returns 403.
5. Given a user who has grades, When the admin opens the actions menu, Then "Archive" is offered and "Delete permanently" is not (rules in 001 FR-054).

### US-6 (P1) Manage courses
As an org_manager (dean), I want to see and manage all courses in my college so that the term is ready on time.

Acceptance scenarios:
1. Given the College of Science has 3 departments and 214 courses in term `2026-2027 S2`, When the dean filters by term, Then the list shows code, title, department, teachers, student count, last teacher access, and status; sorting by student count works.
2. Given a course in another college, When the dean opens its admin URL, Then 403.
3. Given the dean creates a course with code `PHY-204` that already exists in the same term, Then the form rejects it: "Code already used in this term".
4. Given the dean archives a course, Then it becomes read-only for everyone except site admins and disappears from students' "My courses" current tab.

### US-7 (P1) See scheduled tasks and failed jobs
As a site admin, I want to see every scheduled task's last run and every failed job so that silent failures are caught.

Acceptance scenarios:
1. Given `sis:sync` ran at `03:00` and failed with "Connection refused", When the admin opens Tasks, Then its row shows status Failed, start, duration, the first 500 characters of output, and the next due time `04:00`.
2. Given 37 failed jobs on queue `notifications` of class `SendWhatsAppMessage`, When the admin filters by queue and clicks "Retry all 37", Then 37 jobs are pushed back to their queue and `admin.failed_job_retried` is logged with the count.
3. Given a failed job's payload contains a phone number, Then the detail view shows the job class, queue, attempts, exception class and message, and model ids, but not the raw payload.

### US-8 (P1) Know the system is healthy
As a site admin, I want a health page with clear statuses so that I fix problems before an exam.

Acceptance scenarios:
1. Given the scheduler last ticked 3 minutes ago, Then the "Scheduler" check shows Warning "Last run 3 minutes ago, expected every 1 minute".
2. Given the `exam` queue's oldest job is 45 seconds old, Then the "Exam queue" check shows Error, and site admins get an in-app and email alert once.
3. Given all checks pass, Then the admin dashboard card shows "All systems normal" with the time of the last check.
4. Given a self-hosted admin runs `php artisan kani:doctor`, Then the same checks print as a table and the command exits with code 1 if any check is Error or Critical.

### US-9 (P1) Store channel credentials securely
As a site admin, I want to enter SMTP, WAHA and VAPID credentials once, encrypted, and test them so that notifications work.

Acceptance scenarios:
1. Given the admin enters SMTP host `smtp.uni.edu.krd`, port 587, encryption `tls`, user and password, When they save and click "Send test email", Then a test email goes to the admin's own address and the result (sent or error message) is shown.
2. Given the SMTP password is saved, When any user (including the admin) reloads the form, Then the password field shows "Saved (ends with fingerprint a1b2c3d4)" and the value is never sent to the browser.
3. Given the admin clicks "Generate VAPID keys" when keys already exist, Then a warning says "All 4,312 push subscriptions will stop working and devices must re-subscribe" and needs confirmation.
4. Given 050 has marked WhatsApp unavailable after 3 non-`WORKING` session checks, Then the WhatsApp health check shows Error and links to the notifications delivery log (fallback per 050 FR-034).

### US-10 (P2) Configure the installable app
As a site admin, I want to set the app name and icons so that students install "UoZ Learn" on their phones.

Acceptance scenarios:
1. Given app name "UoZ Learn" (en) and "فێربوونی زانکۆ" (ckb) and short name "UoZ", When a phone with locale `ckb` loads `/manifest.webmanifest`, Then `name` is the `ckb` value, `short_name` is "UoZ", `dir` is `rtl`, `lang` is `ckb`, and icons 192, 512 and maskable 512 are present.
2. Given a short name of 14 characters, Then validation fails: "Maximum 12 characters".

### US-11 (P2) Find any setting fast
As a site admin, I want a search box over all settings so that I do not hunt through pages.

Acceptance scenarios:
1. Given the admin types "timeout" in Administration search (or the Modern command palette), Then results show "Session timeout (Security)" and "Exam autosave grace (Quizzes)" with links to the exact field.

### US-12 (P3) Turn modules on or off
As a site admin, I want to switch built-in features (discussions, WhatsApp notifications, AI helper, self-enrolment) on or off so that we launch gradually.

Acceptance scenarios:
1. Given `features.discussions = false`, Then no course shows Discussions, creating one returns 403, and existing discussions stay in the database untouched.

## Functional requirements

### Settings framework

- FR-001 Every university-editable setting MUST be defined in code as a `SettingDefinition` with: group, key, type (`bool`, `int`, `string`, `text`, `enum`, `list`, `locale_map`, `colour_token`, `file`, `secret`, `duration_minutes`, `email`, `url`), default, validation rules, edit ability (gate), whether it is public (sent to the front end), an optional environment override name, and an optional after-save Action.
  - Moodle: about 1,500 settings defined in PHP `settings.php` files as `admin_setting_*` objects (`public/admin/settings/*.php`); the base class `\core_admin\setting` in `public/admin/classes/setting.php` handles read, write, flags and dependencies; 70 setting classes in `public/admin/classes/setting/setting/`. Values are stored untyped as text in `config` / `config_plugins`.
- FR-002 Only values that differ from the default MUST be stored, as typed JSON in `settings.value`, or as ciphertext in `settings.encrypted_value` for `secret` types; never both.
- FR-003 Saving a value equal to the current effective value MUST be a no-op (no history row, no audit event).
  - Moodle: `config_write()` normalises and returns early when `$oldvalue === $value` (`public/admin/classes/setting.php`).
- FR-004 Every real change MUST insert a `setting_changes` row (old, new, who, when, source `ui`, `cli`, `restore`) and fire `admin.setting_changed` to the audit log (060), with secrets masked as `{"masked": true, "fingerprint": "<8 hex>"}`.
  - Moodle: `add_to_config_log()` writes `config_log` (userid, timemodified, plugin, name, value, oldvalue) and triggers `\core\event\config_log_created` (`public/lib/datalib.php`); `configpasswordunmask` masks as `********` but `encryptedpassword` logs ciphertext. Kani differs: always masked, with a fingerprint so admins can tell whether the secret changed.
- FR-005 A setting with an environment override set MUST be shown read-only with "Managed by hosting" and MUST NOT be writable through the UI or CLI.
  - Moodle: `is_readonly()` returns true when the setting is forced in `config.php` via `$CFG->forced_plugin_settings` or `$CFG->config_php_settings` (`public/admin/classes/setting.php`).
- FR-006 Infrastructure settings (database, Redis, storage, queue connections, `APP_KEY`, AI service key on BadinanSoft cloud) MUST stay in `.env` / `config/*.php` and MUST NOT appear in the settings table.
- FR-007 The effective settings set MUST be cached per university in Redis under `settings:v{version}`; a save MUST increment the version in the same transaction (cache busting on next read). Reads MUST NOT use static properties (Octane).
- FR-008 A "Restore this value" action on a history row MUST write a new change, never edit or delete history.
- FR-009 After-save Actions MUST run after commit (examples: branding change rebuilds CSS variables and manifest; locale change clears translation cache; VAPID change marks subscriptions stale).
  - Moodle: `set_updatedcallback()` and `post_write_settings()` call a function after save (`public/admin/classes/setting.php`).
- FR-010 Administration search MUST match a setting's key, label and help text in the admin's locale and in English, and return the group and a deep link to the field.
  - Moodle: `admin/search.php` and `is_related()` match name, visible name and description.

### Setting groups (v1)

| Group | Settings (type, default, limits) |
| --- | --- |
| general | `site_name` (locale_map, required in default locale, max 80), `site_short_name` (string, max 20), `support_email` (email, required), `support_phone` (string E.164), `support_url` (url), `timezone` (enum of IANA zones, default `Asia/Baghdad`), `default_home` (enum `dashboard`, `my_courses`; default `dashboard`), `footer_links` (list of {label locale_map, url}, max 6) |
| branding | `logo` (file), `logo_compact` (file), `favicon` (file), `login_background` (file, optional), `accent` (colour_token, default `ink-indigo`), `default_theme` (enum `paper`, `night`, `system`; default `system`), `default_interface_style` (enum `classic`, `modern`; default `classic`), `users_can_switch_style` (bool, default true) |
| locales | `enabled` (list of `ckb`, `kmr-Arab`, `kmr`, `ar`, `en`; default all 5), `default` (enum, default `ckb`), `detect_from_browser` (bool, default true) |
| security | `session_timeout_minutes` (15 to 1,440, default 480), `password_min_length` (8 to 64, default 8), `password_require_digit` (bool, true), `password_require_letter` (bool, true), `lockout_threshold` (0 to 50, default 10; 0 = off), `lockout_window_minutes` (default 30), `lockout_duration_minutes` (default 30), `login_rate_per_ip_per_minute` (default 20), `admin_allowed_ips` (list of CIDR, empty = any) |
| mail | `smtp_host`, `smtp_port` (1 to 65,535, default 587), `smtp_encryption` (enum `tls`, `ssl`, `none`; default `tls`), `smtp_username`, `smtp_password` (secret), `from_address` (email), `from_name` (locale_map), `reply_to` (email, optional), `divert_all_to` (email, optional, staging only) |
| whatsapp | `enabled` (bool, false), `waha_base_url` (url, https required unless host is private), `waha_api_key` (secret), `waha_session` (string, default `default`), `sender_number` (E.164), `min_interval_seconds` (default 4) and `daily_cap` (default 1,000) as defined in 050 FR-031 |
| push | `enabled` (bool, false), `vapid_public_key` (string, generated), `vapid_private_key` (secret, generated), `vapid_subject` (`mailto:` or https URL, default `mailto:` + support_email) |
| pwa | `app_name` (locale_map, max 45), `short_name` (locale_map, max 12), `theme_colour` (derived from accent, read-only), `background_colour` (enum `paper`, `night`; default `paper`), `start_path` (enum `/dashboard`, `/courses`; default `/dashboard`), `icons` (generated from favicon source, read-only) |
| maintenance | see FR-030 to FR-038; `warning_minutes` (0 to 1,440, default 120), `message` (locale_map, max 500 plain text), `exam_grace` (bool, default true) |
| features | `discussions` (bool, true), `self_enrolment` (bool, true), `whatsapp_notifications` (mirrors `whatsapp.enabled`), `ai_helper` (bool, false; needs key), `student_view` (bool, true), `login_as` (bool, true) |
| audit | owned by 060: `retention_months_standard`, `retention_months_long`, `archive_before_drop`, `purge_paused`, `registrar_sees_network` |

- Moodle defaults used for comparison (`public/admin/settings/security.php`, `server.php`): `sessiontimeout` 8 hours; `lockoutthreshold` 0 (off), `lockoutwindow` and `lockoutduration` 30 minutes; `minpasswordlength` 8 with 1 digit, 1 lower, 1 upper, 1 non-alphanumeric. Kani differs: lockout on by default (10 failures), plus per-IP rate limit which Moodle core lacks; no upper/lower rule because Arabic script has no case.

### Branding

- FR-011 Logo files MUST be PNG, JPEG or WebP, at most 1 MB, at least 96 px high; SVG MUST be rejected (script risk). The favicon source MUST be a square PNG at least 512 x 512.
  - Moodle: `core_admin/logo` and `logocompact` accept `.jpg`, `.png`, one file; favicon accepts any image (`public/admin/settings/appearance.php`).
- FR-012 The system MUST generate and serve resized variants (logo heights 48 and 96 px; favicon 32, 180, 192, 512, maskable 512 with 10 percent safe padding) with content-hash file names and long cache headers.
- FR-013 Accent colour MUST be chosen from the design system's approved accent tokens; each token MUST pass WCAG AA contrast 4.5:1 for text on Paper `#FAF7F0` and on Night ink backgrounds, checked by a unit test over the token list. Free colour input and raw CSS/SCSS MUST NOT be offered.
  - Moodle: Boost offers a brand colour picker and raw SCSS fields (`public/theme/boost/settings.php`). Kani differs: raw SCSS breaks RTL and the design system; the brief bans yellow and green, and avoids orange and red.
- FR-014 Brick `#A4553A` MUST NOT be selectable as accent (reserved for brand moments and AI per the brief).

### Locales

- FR-015 `locales.enabled` MUST contain at least one locale and MUST contain `locales.default`.
  - Moodle: `admin_setting_langlist::validate()` only checks each code exists and allows an empty list (all installed languages) (`public/admin/classes/setting/setting/langlist.php`); nothing forces the default `lang` into `langlist`. Kani adds this rule.
- FR-016 A user's effective locale MUST be: their preference if enabled; else the browser `Accept-Language` best match among enabled locales if `detect_from_browser`; else the default. Disabling a locale MUST NOT change stored preferences.
  - Moodle: `autolang` (default on) detects from the browser; `langmenu` shows the menu (`public/admin/settings/language.php`).
- FR-017 Text direction MUST follow the effective locale: `rtl` for `ckb`, `kmr-Arab`, `ar`; `ltr` for `kmr`, `en`.

### Users

- FR-018 User list MUST support search over SIS ID, username, email, phone and name (with Arabic-script normalisation of alef, yeh, kaf variants and ZWNJ removed), filters (status, staff role, org unit, has never logged in, last login before date), sort, 25 per page, and bulk actions: suspend, unsuspend, send reset link, force password change, export selected to XLSX.
  - Moodle: "Browse list of users" system report with bulk actions confirm, message, delete, download, force password change, add to cohort, suspend (`public/admin/user.php`, `public/admin/user/user_bulk*.php`).
- FR-019 Create and edit user MUST validate unique username, unique SIS ID, unique active email, phone in E.164; MUST NOT allow setting a password that fails the policy.
- FR-020 Suspending MUST end all the user's sessions (Redis session invalidation by user) within 1 minute and log `admin.user_suspended`.
- FR-021 Archive, anonymise and permanent delete MUST follow 001 (permanent delete only for site_admin and only for accounts with no academic record); this screen only exposes the actions 001 allows.
- FR-022 Staff role assignment MUST follow the grant matrix in 002 (only site_admin grants `site_admin` and `registrar`; registrar grants `org_manager` and `org_viewer` in any unit; org_manager grants them only strictly below their own unit); nobody can remove the last site_admin.
- FR-023 Admin password reset MUST offer exactly the methods in 001 FR-046 (send link, or one-time temporary password that forces a change), end all sessions, and be audited.
- FR-024 "Log in as" MUST be available to site_admin only when `features.login_as` is on, follow 001 (read-only mode, reason required, never for another site_admin), and log start and end (`auth.impersonation_started/ended`).
- FR-025 CSV/XLSX upload of users and enrolments is linked from this screen but specified in the upload spec.

### Courses

- FR-026 Course list MUST support filters (org unit subtree, term, status `draft`, `active`, `archived`, has no teacher, has no students), search on code and title, columns code, title, org unit, teachers, student count, last teacher access (from 060 rollup), and bulk actions: archive, move to org unit, export list.
- FR-027 Course code MUST be unique per term.
- FR-028 Org managers MUST see and act only on courses inside their org unit subtree (ltree `<@`).
- FR-029 Archiving MUST make the course read-only for all but site admins and hide it from students' current courses; unarchive restores it. Delete is soft (`deleted_at`) and purged after 30 days (recycle bin per courses spec).

### Maintenance mode

- FR-030 Maintenance MUST have states `off`, `scheduled`, `soft_on`; deployments use Laravel `artisan down` (`hard`), which is outside the UI.
  - Moodle: web maintenance (`maintenance_enabled` with optional HTML message, admins with `moodle/site:maintenanceaccess` keep access, `public/auth/classes/validate_user.php validate_maintenance_mode_access()`) and CLI maintenance (`climaintenance.html`, nobody gets in, `admin/cli/maintenance.php`).
- FR-031 Scheduling MUST store `starts_at` (and optional `expected_end_at`); from `starts_at - warning_minutes` every page MUST show a countdown banner; at `starts_at` the state MUST become `soft_on` without needing a scheduler tick (middleware compares the time).
  - Moodle: `maintenance_later` set by `admin/cli/maintenance.php --enablelater=MINUTES`; `core_renderer::maintenance_warning()` shows a countdown, red when under 30 seconds; the first request after the time switches to CLI maintenance in `public/lib/setup.php`, with `$USER->id = 0` so the change is not logged as that user.
- FR-032 While `soft_on`, non-admin requests MUST receive HTTP 503 with a localised page showing the message and expected end; site_admins MUST have full access with a persistent banner.
- FR-033 When `exam_grace` is true, autosave and submit endpoints MUST keep working during `soft_on` for quiz attempts that started before `starts_at`, until each attempt's deadline; no new attempt may start.
- FR-034 From `starts_at - warning_minutes`, starting a timed quiz attempt whose deadline would be after `starts_at` MUST be refused with a message naming the maintenance time.
- FR-035 Saving a schedule or turning on maintenance MUST list quizzes whose open window overlaps the maintenance window and assignments due within it, and require typing `CONFIRM` if any exist.
- FR-036 Turning maintenance off MUST be immediate. Every state change MUST log `admin.maintenance_changed` and notify site admins in-app.
- FR-037 Queue workers MUST keep running during `soft_on` (notifications, exam flush).
- FR-038 The maintenance page MUST be served without a database query (state cached in Redis and mirrored to a file for when Redis is down).

### Tasks and failed jobs

- FR-039 Scheduled tasks MUST be declared in code (`routes/console.php`) with `withoutOverlapping()` and `onOneServer()`; the admin page MUST list each with name, description lang key, cron expression shown as plain words, last start, last finish, duration, status (`ok`, `failed`, `running`, `skipped`), next due time, and last 500 characters of output.
  - Moodle: 125 scheduled tasks in `db/tasks.php` files, editable schedules and "run now" in `public/admin/tool/task/scheduledtasks.php`, `schedule_task.php`; task logs in `task_log`. Kani differs: no schedule editing in the UI (code is the single source of truth).
- FR-040 Each scheduled run MUST write `scheduled_task_runs` via the scheduler's `before`, `onSuccess`, `onFailure` hooks; runs older than 30 days or beyond the latest 50 per task MUST be pruned daily.
  - Moodle: `task_logretention` default 28 days and `task_logretainruns` default 20 (`public/admin/settings/server.php`).
- FR-041 Tasks flagged `ui_runnable` (v1: SIS sync, audit partition maintenance, rollup catch-up, health checks) MAY be run now by site_admin; the run is dispatched as a queued job and logged.
- FR-042 Failed jobs page MUST list `failed_jobs` with filters (queue, job class, date), show class, queue, attempts, exception class and first line of message, failed time, related model ids; it MUST NOT display raw payloads. Actions: retry one, retry filtered (max 1,000 per action), delete one, delete filtered. Each action is logged.
- FR-043 Queue overview MUST show, per queue (`exam`, `audit`, `default`, `mail`, `notifications`, `whatsapp`, `imports`, `reports`; the final list is whatever `config/queue.php` declares), pending count, oldest pending job age, and worker count from heartbeats.
- FR-044 When a scheduled task has failed 3 runs in a row, or a job class has more than 50 failures in 1 hour, site admins MUST be notified in-app and by email, at most once per task or class per 24 hours.
  - Moodle: on reaching `MAX_FAIL_DELAY` (24 h) the `after_failed_task_max_delay` hook sends `failedtaskmaxdelay` messages to all admins (`public/lib/classes/task/failed_task_callbacks.php`).

### Health checks

- FR-045 Health checks MUST return one of `ok`, `info`, `warning`, `error`, `critical` with a summary and optional details and action link; the same classes power the health page, the dashboard card and `kani:doctor`.
  - Moodle: check API with `result::NA, OK, INFO, UNKNOWN, WARNING, ERROR, CRITICAL` (`public/lib/classes/check/result.php`); status, security and performance check lists in `public/lib/classes/check/manager.php`, shown by `public/report/status`, `public/report/security`, `public/report/performance`.
- FR-046 v1 checks and thresholds:

| Check | ok | warning | error | critical |
| --- | --- | --- | --- | --- |
| Scheduler heartbeat (last tick) | <= 2 min | > 2 min | > 15 min | > 24 h |
| Queue workers alive (heartbeat per queue) | all queues have >= 1 | `reports` or `imports` has 0 | `default`, `mail`, `notifications`, `whatsapp` (if enabled) or `audit` has 0 | `exam` has 0 |
| Exam queue oldest job | <= 5 s | > 5 s | > 30 s | > 120 s |
| Other queues oldest job | <= 10 min | > 10 min | > 4 h | |
| Failed jobs last 24 h | 0 | 1 to 50 (info) / > 50 warning | > 500 | |
| Scheduled task failing streak | none | any task 1 failure | any task 3 in a row | |
| Audit buffer age (060) | <= 2 min | > 2 min | > 15 min | |
| Audit partitions | next 2 months exist, default empty | next month missing | default partition non-empty | |
| Database | reachable, PostgreSQL >= 16, no pending migrations | | pending migrations | unreachable |
| Redis | reachable, memory < 80 percent of maxmemory | >= 80 percent | >= 95 percent | unreachable |
| Storage | writable, free >= 15 percent | < 15 percent | < 5 percent | not writable |
| Mail | last test or send succeeded within 7 days | never tested | last send failed | |
| WhatsApp (if enabled) | 050 reports channel available (`WORKING`) | 1 or 2 consecutive non-`WORKING` results | channel marked unavailable (3 consecutive, 050 FR-035) | |
| Web push (if enabled) | VAPID keys present | | keys missing | |
| Production safety | `APP_DEBUG=false`, HTTPS, secure cookies, `APP_KEY` set | | debug on or cookies not secure | `APP_KEY` missing |
| Proxy config | IPs varied | > 90 percent of last hour's events from one IP | | |
| Backups (self-hosted) | `storage/app/ops/last-backup` within 26 h | unknown (info) | older than 26 h | older than 7 days |

  - Moodle thresholds used as reference: cron warning when last run is more than expected frequency (60 s) plus 60 s, critical after 1 day (`public/admin/tool/task/classes/check/cronrunning.php`); ad hoc queue warning at 10 minutes, error at 4 hours (`adhocqueue.php`); failed tasks warning when max fail delay > 5 minutes, error > 4 hours (`maxfaildelay.php`). Kani's exam queue is far stricter because an exam lasts minutes.
- FR-047 Checks MUST run every minute on the scheduler (cheap ones, plus the WAHA status that 050 FR-035 already polls each minute, read from Redis `whatsapp:status`) and every 15 minutes (storage, mail), results cached in Redis; the page MUST render from cache and offer "Re-run now".
- FR-048 A check moving to `error` or `critical` MUST notify site admins in-app and by email once per check per 24 hours, and again when it recovers. The WhatsApp check does not alert itself: 050 FR-035 sends `system.whatsapp_unavailable` (at most hourly).

### PWA

- FR-049 `/manifest.webmanifest` MUST be generated per university and per effective locale (`name`, `short_name`, `lang`, `dir`, `start_url`, `scope` `/`, `display` `standalone`, `theme_color` from accent, `background_color`, icons) with an ETag and 1-hour cache.
- FR-050 Changing branding or PWA settings MUST bump the service worker asset version so installed apps pick up new icons on next launch.

### Notification channel credentials

- FR-051 `secret` settings MUST be encrypted with Laravel's encrypter using the university's `APP_KEY` (separate key per university on BadinanSoft cloud, per the brief) and support key rotation through `APP_PREVIOUS_KEYS`.
  - Moodle: `encryptedpassword` uses `\core\encryption::encrypt()` (sodium secretbox) with a key file in `$CFG->secretdataroot` or `dataroot/secret/key` (`public/lib/classes/encryption.php`); SMTP password uses `configpasswordunmask` and is stored in plain text in `config`.
- FR-052 Secret values MUST never be sent to the browser, logged, included in exceptions or in `failed_jobs` payloads; the form shows set or not set plus fingerprint, with Replace and Clear actions.
- FR-053 Test actions MUST exist: "Send test email" (to the acting admin's email), "Send test WhatsApp" (to the acting admin's verified number), "Send test push" (to the acting admin's subscribed devices). Each shows success or the provider's error and is rate-limited to 5 per minute.
- FR-054 "Generate VAPID keys" (same action as the `kani:webpush:keys` command in 050 FR-023) MUST create a P-256 key pair; regenerating when subscriptions exist MUST warn with the count and, after confirmation, mark all `push_subscriptions` stale so clients re-subscribe.
- FR-055 `whatsapp.waha_base_url` MUST be https unless it resolves to a private network address (self-hosted WAHA on the same server).

## Business rules and calculations

- Effective value of a setting: environment override if set, else stored value, else code default.
- Settings cache key: `settings:v{n}` where `n` is the row in `settings_meta` incremented on each save.
- Maintenance overlap test: a quiz overlaps when `quiz.open_at < maintenance_end` and `quiz.close_at > maintenance_start`, using `expected_end_at` or `starts_at + 2 hours` if no end is given.
- Attempt-start guard: refuse when `now >= starts_at - warning_minutes` and `now + time_limit > starts_at` (or the quiz close time is after `starts_at` for untimed quizzes).
- Time zone: all schedules stored as `timestamptz`; entered and shown in `general.timezone` with Western digits.

```mermaid
stateDiagram-v2
    [*] --> off
    off --> scheduled: admin schedules (overlap check)
    scheduled --> off: admin cancels
    scheduled --> soft_on: now >= starts_at
    off --> soft_on: admin turns on now (overlap check)
    soft_on --> off: admin turns off
    soft_on --> off: expected_end_at passed and auto_end = true
```

Failed job retry: retries keep the job's original queue; a retried job that fails again returns to `failed_jobs` with a new id and the old id kept in a log line.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View Administration home | site_admin, registrar, org_manager, org_viewer (sections filtered) | site / org unit |
| Edit settings (all groups) | site_admin | site |
| View settings history | site_admin | site |
| Edit channel credentials, run tests | site_admin | site |
| Maintenance schedule and toggle | site_admin | site |
| Users: list, create, edit, suspend, reset, export | site_admin, registrar | site |
| Users: actions allowed by 001 in scope (for example reset password) | org_manager | users whose home org unit is in their subtree |
| Grant site_admin or registrar | site_admin | site |
| Grant org_manager, org_viewer | site_admin, registrar | site |
| Log in as | site_admin (feature on, target not site_admin) | site |
| Courses: create, edit, archive, move | site_admin, registrar; org_manager | site; org unit subtree |
| Courses: list read-only | org_viewer | org unit subtree |
| Tasks, failed jobs, queues, health | site_admin | site |
| Run a `ui_runnable` task | site_admin | site |
| Purge caches | site_admin | site |

## Data model

```sql
create table settings (
  id              bigint generated always as identity primary key,
  group_key       text not null check (group_key in ('general','branding','locales','security','mail','whatsapp','push','pwa','maintenance','features','audit','reports')),
  name            text not null check (name ~ '^[a-z][a-z0-9_]*$'),
  value           jsonb,
  encrypted_value text,
  updated_by      bigint references users(id) on delete set null,
  updated_at      timestamptz not null default now(),
  unique (group_key, name),
  check ((value is null) <> (encrypted_value is null))
);

create table setting_changes (
  id          bigint generated always as identity primary key,
  group_key   text not null,
  name        text not null,
  old_value   jsonb,            -- NULL when it was the code default; masked object for secrets
  new_value   jsonb,            -- NULL when reset to default; masked object for secrets
  was_default boolean not null default false,
  source      text not null check (source in ('ui','cli','restore','seed')),
  changed_by  bigint references users(id) on delete set null,
  changed_at  timestamptz not null default now()
);
create index on setting_changes (group_key, name, changed_at desc);

create table settings_meta (
  id       smallint primary key default 1 check (id = 1),
  version  bigint not null default 1
);

create table branding_assets (
  id            bigint generated always as identity primary key,
  kind          text not null check (kind in ('logo','logo_compact','favicon','login_background')),
  variant       text not null,                  -- 'original','h48','h96','32','180','192','512','maskable512'
  storage_path  text not null,
  mime          text not null check (mime in ('image/png','image/jpeg','image/webp')),
  width         integer not null check (width > 0),
  height        integer not null check (height > 0),
  bytes         integer not null check (bytes <= 1048576),
  content_hash  char(64) not null,
  is_current    boolean not null default true,
  uploaded_by   bigint references users(id) on delete set null,
  created_at    timestamptz not null default now()
);
create unique index branding_assets_current on branding_assets (kind, variant) where is_current;

create table maintenance_windows (
  id               bigint generated always as identity primary key,
  state            text not null check (state in ('scheduled','active','ended','cancelled')),
  starts_at        timestamptz not null,
  expected_end_at  timestamptz,
  auto_end         boolean not null default false,
  message          jsonb not null default '{}'::jsonb,   -- {"ckb":"...","en":"..."}
  exam_grace       boolean not null default true,
  overlaps_ack     jsonb,                                -- quizzes/assignments listed at confirm time
  created_by       bigint references users(id) on delete set null,
  ended_by         bigint references users(id) on delete set null,
  created_at       timestamptz not null default now(),
  ended_at         timestamptz,
  check (expected_end_at is null or expected_end_at > starts_at)
);
create unique index one_open_maintenance on maintenance_windows ((true)) where state in ('scheduled','active');

create table scheduled_task_runs (
  id           bigint generated always as identity primary key,
  task         text not null,                 -- stable key, e.g. 'sis:sync'
  started_at   timestamptz not null,
  finished_at  timestamptz,
  status       text not null check (status in ('running','ok','failed','skipped')),
  output_tail  text check (length(output_tail) <= 2000),
  host         text,
  triggered_by bigint references users(id) on delete set null   -- set for "run now"
);
create index on scheduled_task_runs (task, started_at desc);

create table health_check_states (
  check_key     text primary key,
  status        text not null check (status in ('ok','info','warning','error','critical','unknown')),
  summary       text not null,
  details       jsonb,
  checked_at    timestamptz not null,
  last_alert_at timestamptz,
  changed_at    timestamptz not null
);

create table worker_heartbeats (                -- optional; Redis keys are primary
  worker_id   text primary key,
  queue       text not null,
  host        text not null,
  last_seen   timestamptz not null
);

-- Laravel standard: failed_jobs, job_batches, jobs (if database queue is used in tests only)
```

Notes:
- No `tenant_id`/`university_id`: each university has its own database (brief).
- Moodle problems avoided: untyped text values (`config.value`), orphaned plugin rows (`config_plugins.plugin`), cron schedules in five char columns (`task_scheduled.minute` …), plain-text SMTP password in `config`.
- Reconciles research names: `database/07` proposes `settings` plus `setting_changes`; `database/06` mentions `settings_audit`; this spec uses `setting_changes`.

## Events, notifications and audit

| Event (audit key) | Notified | Channel |
| --- | --- | --- |
| `admin.setting_changed` | none (history only); security group changes notify all site_admins | in-app |
| `admin.maintenance_changed` (scheduled, started, ended, cancelled) | site_admins; all users see banner | in-app; banner |
| Maintenance scheduled within 24 h | teachers with quizzes or assignments in the window | in-app + email |
| Health check to error/critical and recovery | site_admins | in-app + email (WhatsApp for `critical` if enabled) |
| Task failing streak, job failure burst | site_admins | in-app + email |
| `admin.user_suspended`, `admin.user_created`, `admin.password_reset_by_admin`, `role.staff_assigned`, `role.staff_removed` | affected user (reset link, role change) | email or WhatsApp per preference |
| `admin.failed_job_retried`, `admin.caches_purged` | none | audit only |

## Interface notes

- Administration entry in the user menu and, in Classic style, as the last sidebar section; in Modern style as a top-bar item and command palette group ("Admin: …").
- Admin home: health summary card, maintenance status, failed jobs count, queue overview, quick links to the 9 setting groups.
- Settings pages: one page per group, fields with help text under each, "Advanced" disclosure for rarely used fields, a sticky Save bar with "unsaved changes" warning, per-field History link.
- `locale_map` fields show one input per enabled locale, the default locale first and required; RTL inputs for `ckb`, `kmr-Arab`, `ar`.
- Branding page shows a live preview of top bar and login page in Paper and Night ink, Classic and Modern.
- Maintenance page: state, schedule form, overlap list (quiz, course, students, close time), typed confirmation.
- Tasks and failed jobs as tables on desktop, cards on phones; long output in a monospaced, LTR-forced block (IBM Plex Mono).
- User and course lists: phone-first cards with key fields; filters in a bottom sheet on phones.
- All numbers, ports, dates and counts use Western digits; email, URL, host and phone inputs forced LTR.

## Performance and Octane notes

- Settings resolved once per request from Redis (one GET of a serialized array); a scoped `Settings` service, never static.
- Admin lists: one query per page with eager loading (`with('staffRoles', 'orgUnit')`), counts via `withCount`; no N+1 (Pest test asserts query count <= 6 for user list page).
- Maintenance middleware: one Redis GET per request (state + starts_at), file fallback; no DB query.
- Health checks run in the scheduler, not in the page request.
- Manifest and branding CSS cached by version; CDN cache headers.
- Test-send actions run on the `mail` / `notifications` queue with a 15-second wait for result (polling), never blocking an Octane worker longer.

## Edge cases

- Two admins edit the same setting at once: optimistic check on `updated_at`; the second save gets "Changed by Karwan 1 minute ago, reload".
- Setting key removed from code in a new release: stored row ignored, listed under "Obsolete settings" for deletion; never auto-deleted.
- Default changed in code in a new release: universities with no stored value get the new default; History shows nothing (document in release notes).
- `APP_KEY` rotated without `APP_PREVIOUS_KEYS`: secrets cannot be decrypted; health check `error` "Channel credentials unreadable, re-enter them".
- Maintenance scheduled in the past: rejected.
- Maintenance turned on by mistake during an exam: exam grace keeps in-progress attempts working; admin can turn off immediately.
- Redis down during maintenance: middleware reads the file mirror.
- Last site_admin tries to remove own role or archive self: refused.
- Registrar suspends a teacher with in-progress grading: allowed; course content unaffected.
- Locale disabled while a user is in the middle of a session: next request renders in fallback locale.
- WAHA base URL points to a public host without https: refused.
- Logo with transparent background on Night theme: preview warns if contrast against Night background is below 3:1.

## Out of scope for v1

- Admin presets (Moodle `admin/tool/admin_presets`): seeders instead; later for cloud onboarding.
- Per-university string overrides (`translation_overrides`): later, cheap.
- Plugin management, theme marketplace, raw CSS: never.
- Editing task schedules in the UI: later if asked.
- Site policies and consent tracking: later.
- OAuth / Microsoft / Google login settings: later (auth spec).
- Settings import/export as file: later.
- Multi-factor authentication settings: owned by the auth spec.

## Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `config.sitename` / `fullname` of site course | `general.site_name` (default locale) |
| `config.supportemail`, `supportname`, `supportpage` | `general.support_email`, `support_url` |
| `config.timezone` (99 = server) | `general.timezone` (server zone mapped to `Asia/Baghdad` unless specified) |
| `config.lang`, `langlist` | `locales.default`, `locales.enabled` (only codes among the 5; `ckb` and `kmr` map directly; others dropped with a report) |
| `config.sessiontimeout` (seconds) | `security.session_timeout_minutes` (divide by 60, clamp to 15 to 1,440) |
| `config.lockoutthreshold`, `lockoutwindow`, `lockoutduration`, `minpasswordlength` | security group (seconds to minutes) |
| `config.smtphosts` (`host:port`), `smtpsecure`, `smtpuser`, `smtppass`, `noreplyaddress` | mail group; password re-encrypted |
| `config_plugins` `core_admin/logo`, `logocompact`, `favicon` (files) | branding assets (re-validated; SVG/ICO converted to PNG or skipped) |
| `config.maintenance_message` (HTML) | `maintenance.message` (HTML stripped to text) |
| `course` + `course_categories` | via courses spec importer |
| `config_log` | not imported |

Imported values go through the same validation; failures are listed in the import report, and each applied value writes `setting_changes` with source `restore`.

## Open questions

1. Locale codes follow 001 (`kmr-Arab` for Badini is itself an open question there).
2. Should registrars manage courses site-wide, or only users and enrolments (the users spec says "no settings" but is silent on courses)? This spec says yes (guess).
3. Default `lockout_threshold` 10 failures: confirm with the pilot's IT (shared lab computers can trigger lockouts).
4. Approved accent token list: needs the design system owner to confirm which hues besides indigo ink are allowed.
5. Is "Log in as" acceptable to the pilot university's policy, or should it be off by default?
6. Should BadinanSoft cloud lock the mail, WhatsApp and push groups (managed by hosting) for universities on a managed plan?
