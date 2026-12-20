# 07. Site administration, reports, backup and platform

Source: Moodle 5.3.2 (Build 20261207), read from `/home/claude/src/moodle`. All paths below are under `public/` unless they start with `admin/cli`.

## In short

- Moodle's admin area is huge: about 1,500 settings (628 core in `admin/settings/*.php`, 897 more in plugin `settings.php` files), 40 admin tools, 21 report plugins, 40 blocks, 125 scheduled tasks and 71 ad hoc task types. Universities touch maybe 10% of it.
- Kani v1 needs a small, typed Administration area: branding, languages, auth/security basics, user and course CSV upload, maintenance mode, a task/queue health page, an audit log and a few course reports. Everything else is later or never.
- The biggest gaps in the brief from this area: **course reuse between semesters** (import/copy/reset), an **audit log for exam and grade disputes**, a **student dashboard with deadlines**, and **some course reports for teachers**. None are listed in v1, all are used every semester.
- Course backup `.mbz` is a tar.gz (or zip) of XML files plus a content-addressed `files/` folder. A Kani importer is feasible if it targets only v1 content (sections, pages, files, URLs, labels, assignments, quizzes plus question bank, gradebook items) and skips the rest with a report.
- Moodle 5.3 removed the Classic theme from core (`theme/UPGRADING.md`), leaving only Boost. Dark mode exists but is still marked experimental.

## How verdicts are used

- **v1**: needed for the brief's version 1 scope or for running a university safely on day one.
- **later**: useful, but can wait until after the pilot.
- **never**: Moodle-specific plumbing, developer tooling, or out of scope for Kani's design.

---

## 1. Site administration core

### 1.1 Settings tree and admin search
- **What:** one "Site administration" page with 20+ top categories: Users, Courses, Grades, AI, Analytics, Competencies, Badges, H5P, Licence, Location, Login, Language, Messaging, Payments, Plugins, Security, Appearance, Site home, Server, Reports, Development, Unsupported (`admin/settings/top.php`). Each category holds setting pages; a search box finds any setting by name or description.
- **Who:** site admins only (`moodle/site:config`).
- **Options that matter:** settings can be marked "advanced", "locked" (for backup defaults) or forced from `config.php` (`$CFG->forced_plugin_settings`), which greys them out in the UI.
- **Path:** `admin/settings/`, `admin/search.php`, classes renamed to `\core_admin\setting\...` in 5.3 (`UPGRADING.md` core_admin).
- **Kani verdict: v1** (small). One Administration area with about 8 grouped pages and a search box. Each setting is a typed field, not a free key.

### 1.2 Configuration storage and config change log
- **What:** every setting is saved as a key/value row (`config` for core, `config_plugins` for plugins). Every change through the UI is written to `config_log` with old and new value; the "Config changes" report shows who changed what and when.
- **Who:** admins; auditors.
- **Path:** `lib/db/install.xml` (tables), `report/configlog/`.
- **Kani verdict: v1.** Typed settings, plus an audit row for each change (who, when, old, new). Cheap and needed when something breaks.

### 1.3 Admin presets
- **What:** save the whole site configuration as a named preset, export or import as XML, apply a preset and roll it back. Two built-in presets: "Starter" (turns many features off) and "Full".
- **Path:** `admin/tool/admin_presets/`, tables `adminpresets*`.
- **Kani verdict: later.** Useful for BadinanSoft cloud onboarding ("apply the university default"). A seeder class gives the same result in v1.

### 1.4 Notifications page (admin home)
- **What:** the page an admin sees first (`admin/index.php`). Shows pending upgrades, environment problems, cron not running, security warnings, unregistered site, available plugin updates and failed check results.
- **Path:** `admin/index.php`, check API `lib/classes/check/`.
- **Kani verdict: v1.** A "System health" card on the admin dashboard: queue workers alive, scheduler last run, failed jobs, disk, mail, version.

### 1.5 Upgrade process
- **What:** each component has a `version.php`; when files change, the admin is sent to an upgrade screen that runs `db/upgrade.php` steps with "savepoints". Can also run via `admin/cli/upgrade.php`. Steps and errors are written to `upgrade_log`.
- **Path:** `admin/index.php`, `lib/upgradelib.php`, `admin/cli/upgrade.php`.
- **Kani verdict: v1** as standard Laravel migrations run by `php artisan migrate --force` in deploy. On BadinanSoft cloud, a command loops over every university database. No web upgrade wizard.

### 1.6 Environment check
- **What:** checks PHP version and extensions, database type and version, settings like `memory_limit`, opcache, composer setup. For 5.3: PHP 8.3+, PostgreSQL 17+, MySQL 8.4+, MariaDB 11.4+, SQL Server 15+, Aurora MySQL 8.0+ (`admin/environment.xml`).
- **Path:** `admin/environment.php`, `admin/environment.xml`.
- **Kani verdict: v1** as a CLI `kani:doctor` command and an admin health card. Self-hosted universities need it.

### 1.7 Maintenance mode
- **What:** web mode (`maintenance_enabled` plus a message; admins can still log in) and CLI mode (`admin/cli/maintenance.php` writes `climaintenance.html`, nobody can log in).
- **Path:** `admin/settings/server.php` (page `maintenancemode`).
- **Kani verdict: v1.** `php artisan down` with a localised message and an admin bypass secret. Must also block new quiz attempts and show a banner ahead of time.

### 1.8 Plugin management and installer
- **What:** plugin overview (installed, versions, updates, uninstall), enable/disable/order pages per plugin type (activities, blocks, filters, auth, enrol, editors, question types...), installing a plugin by ZIP or from moodle.org/plugins, update notifications.
- **Path:** `admin/plugins.php`, `admin/tool/installaddon/`, `admin/settings/plugins.php`, `admin/settings/server.php` (`updatenotifications`).
- **Kani verdict: never** (plugin system is explicitly not in v1). Keep a "Features" page where admins switch built-in modules on or off (for example discussions, WhatsApp notifications).

### 1.9 Site registration
- **What:** registers the site with moodle.org (or a hub), sending counts of courses, users, activities, and usage statistics. Admins are nagged until done.
- **Path:** `admin/registration/`, `lib/classes/hub/`, table `registration_hubs`.
- **Kani verdict: later.** An opt-in anonymous "phone home" for self-hosted installs would help BadinanSoft count users. Never mandatory.

### 1.10 Server settings group
- **What:** system paths (du, dot, ghostscript, python), support contact (name, email, page), session handling (database sessions, timeout, cookie name/path/domain), statistics, HTTP (slash arguments, reverse proxy, web proxy), maintenance mode, clean-up (delete unconfirmed users, delete incomplete users, grade history lifetime, temp file clean-up), performance (memory and time limits, curl cache), task processing and task logging, outgoing mail (SMTP, no-reply address, allowed domains, divert all mail for staging, DKIM), update notifications, web services.
- **Path:** `admin/settings/server.php`.
- **Kani verdict: v1** for support contact, mail (SMTP/no-reply/divert for staging), session timeout and clean-up retention. The rest lives in `.env`, not in a UI.

### 1.11 Security settings group
- **What:** IP blocker (allowed list and blocked list), site security (protect usernames, force login for profiles, allow indexing by crawlers, max upload size, trusted text, account lockout threshold/window/duration, password policy, password reuse limit, log out after password change, token duration), HTTP security (secure cookies, frame embedding, cURL blocked hosts and allowed ports, referrer policy), notifications (display and email login failures).
- **Path:** `admin/settings/security.php`.
- **Brute-force protection:** `lockoutthreshold`, `lockoutwindow`, `lockoutduration` lock an account after N failed logins. There is no IP-based rate limiting in core; the IP blocker is a manual list.
- **Kani verdict: v1** for password policy, account lockout, login rate limiting (Laravel `RateLimiter`, per account and per IP), allowed/blocked IP lists for the admin area, secure cookies. MFA is covered by the auth report (agent 01/02); here just note `admin/tool/mfa/`.

### 1.12 Development settings
- **What:** debugging level and display, profiling (XHProf runs stored in `profiling`), purge caches page, theme designer mode, web service test client, third-party library list, hooks overview, experimental settings.
- **Path:** `admin/settings/development.php`, `admin/purgecaches.php`.
- **Kani verdict:** purge caches **v1** (one admin button, also a CLI). Profiling and debug **never** in the UI (use Laravel Telescope or Pulse in non-production, Sentry in production).

### 1.13 CLI tools
- **What:** 34 scripts in `admin/cli/`: install, upgrade, cron, run one scheduled or ad hoc task, maintenance, purge caches, backup and restore a course, automated backups, reset password, kill all sessions, uninstall plugins, check DB schema, dashboard reset, delete course, fix scripts.
- **Kani verdict: v1** for a handful of Artisan commands: `kani:install`, `kani:doctor`, `kani:user:reset-password`, `kani:sessions:flush`, `kani:course:export/import` (later), plus Laravel's own `migrate`, `queue:work`, `schedule:work`, `optimize:clear`.

---

## 2. Users and courses in bulk (admin tools)

### 2.1 Upload users (CSV)
- **What:** upload a CSV or Excel-like text file to create, update or both. Columns cover any user field, custom profile fields, password, auth method, suspended, `course1/role1/group1/enrolperiod1...` (enrol into courses), `cohort1...`, `sysrole1...`. Preview, then results table. Can also upload user pictures as a ZIP.
- **Options:** upload type (add new only, add all with renaming, add and update, update only), new password handling (create and email, use field), force password change, prevent email duplicates, standardise usernames, default values.
- **Path:** `admin/tool/uploaduser/`.
- **Kani verdict: v1.** SIS sync covers Zakho and Cihan; every other university will start with a CSV. Support XLSX too (lecturers use Excel). CONFLICT WITH BRIEF: the brief lists SIS sync for two universities but no general CSV import; without it a third university cannot onboard.

### 2.2 Bulk user actions
- **What:** from the "Browse list of users" report (a system report since 4.3), select users and: confirm, send a message, delete, display on a page, download (CSV, Excel, ODS, JSON, HTML, PDF), force password change, add to cohort, suspend/unsuspend.
- **Path:** `admin/user.php`, `admin/user/user_bulk*.php`.
- **Kani verdict: v1** (filter users, select, suspend, reset password, add to group/cohort, export). Delete as soft delete only.

### 2.3 Upload courses (CSV)
- **What:** create, update or delete courses from CSV: shortname, fullname, category, start/end date, format, visibility, summary, enrolment methods (`enrolment_1=manual`...), roles renaming, and either a template course or a backup file to fill content.
- **Options:** mode (create new only, create all with renaming, create or update, update only), update mode (only CSV data, defaults, missing values), allow deletes, allow renames, reset course.
- **Path:** `admin/tool/uploadcourse/`.
- **Kani verdict: v1.** Universities create hundreds of courses each semester from the timetable. Support "copy content from course X" in the same import (see section 6).

### 2.4 Cohorts and cohort roles
- **What:** cohorts are site-wide or category-wide groups of users (for example "Computer Science year 2"). Cohort roles assign one user a role over every member of a cohort (for example an academic adviser who can view their students' profiles and plans).
- **Path:** `cohort/` (not this report), `admin/tool/cohortroles/`, table `tool_cohortroles`.
- **Kani verdict: later.** Cohorts come from SIS (department, stage, group). "Adviser sees advisees" is a real university need (block "Mentees" shows them) but not v1.

### 2.5 Capability overview and unsupported roles
- **What:** capability overview shows, for one or more capabilities, the permission each role has and where it is overridden. Unsupported role assignments lists role assignments in contexts where the role is not allowed and lets admins delete them.
- **Path:** `admin/tool/capability/`, `admin/tool/unsuproles/`.
- **Kani verdict: never** in this form. Kani should have a fixed role set with a readable permission matrix page (read-only) instead of free capability overrides.

### 2.6 Spam cleaner
- **What:** searches user profiles (description, blogs, forum posts, comments) for keywords or "auto-detect" common spam and deletes the accounts.
- **Path:** `admin/tool/spamcleaner/`.
- **Kani verdict: never.** Kani has no self-registration in v1 (accounts come from SIS/CSV), so profile spam does not happen.

---

## 3. Privacy and site policies

### 3.1 Site policies (policy tool)
- **What:** versioned policy documents (site, privacy, third-party, other), each with audience (all, authenticated, guests), "agreement style" (on the consent page before using the site, or on its own page), optional or compulsory. Users must accept new versions at next login. Admins and parents can accept on behalf of minors. Acceptance report with download.
- **Options:** `sitepolicyhandler` (core simple URL policy vs tool_policy), digital age of consent check (`agedigitalconsentverification`).
- **Path:** `admin/tool/policy/`, tables `tool_policy`, `tool_policy_versions`, `tool_policy_acceptances`.
- **Kani verdict: later.** A single "terms of use" acceptance with a version number is enough for v1 if a university asks. Iraq has no GDPR-like law that forces more today (guess; check with a lawyer).

### 3.2 Data privacy (data registry, requests, retention)
- **What:**
  - Data registry: define purposes (lawful basis, retention period) and categories, and assign them to context levels (site, user, category, course, activity, block) or single contexts.
  - Data requests: users ask for an export of all their data or for deletion; a Data Protection Officer (DPO role) approves; export is a ZIP of JSON and files generated by every plugin's privacy provider.
  - Expired contexts: when a course's end date plus retention passes, contexts are flagged, reviewed and user data deleted.
  - Plugin privacy registry: lists every component and what personal data it stores.
- **Options:** automatic approval of export and deletion requests, DPO roles, request expiry, contact DPO link on profile.
- **Path:** `admin/tool/dataprivacy/` (10 tables), `privacy/` (Privacy API: 162 providers implement `metadata\provider`).
- **Kani verdict: later.** Build the habit now: every Kani module registers "what personal data I store" and a delete/export hook (Laravel interface), so a GDPR-style export is a weekend later, not a rewrite. AI rule in the brief ("never stores student data") makes this easier.

---

## 4. Admin tools catalogue (all 40 in `admin/tool/`)

| Tool | What it does | Kani |
| --- | --- | --- |
| admin_presets | Save, export, apply site config presets (Starter/Full) | later |
| analytics | Manage prediction models (students at risk, no teaching) | never |
| availabilityconditions | Enable/disable/order "restrict access" condition plugins | never (fixed set) |
| behat | Acceptance test runner (developer) | never (Pest + Playwright) |
| brickfield | Accessibility toolkit: scans course content for issues, per-course reports | later |
| capability | Capability overview across roles | never |
| cohortroles | Assign a user a role over all members of a cohort | later |
| componentlibrary | UI component docs (developer) | never (Kani design system) |
| customlang | Edit any interface string per language, export as pack | later (cheap, see 12.2) |
| dataprivacy | Data registry, export/delete requests, retention | later |
| dbtransfer | Move a whole site from one database type to another | never |
| filetypes | Add or change MIME types and icons | never (config file) |
| generator | Create test courses and users of set sizes (S to XL) | v1 as seeders for k6 load tests |
| httpsreplace | Find and rewrite http:// links to https:// in content | never |
| installaddon | Install plugin from ZIP or plugins directory | never |
| langimport | Download and update language packs | never (packs ship with Kani) |
| licensemanager | Manage content licences (CC variants, custom) | later |
| log | Enable and order log stores (standard DB, external DB) | v1 as one audit log table |
| lp | Learning plans and competencies UI | never (competencies out of scope) |
| lpimportcsv | Import competency frameworks | never |
| lpmigrate | Migrate competency frameworks | never |
| messageinbound | Reply to forum posts by email (IMAP mailbox) | later |
| mfa | Multi-factor auth (TOTP, email, SMS, WebAuthn, IP range) | covered by auth report |
| mobile | Moodle app settings (QR login, branding, features off) | never (PWA) |
| monitor | Event monitoring rules: notify when an event happens N times in a window | later |
| multilangupgrade | Converts old multilang syntax | never |
| oauth2 | Configure OAuth 2 issuers (Google, Microsoft, custom) for login and repositories | covered by auth report |
| phpunit | PHPUnit test runner (developer) | never |
| policy | Versioned site policies and acceptance tracking | later |
| profiling | View XHProf profiling runs | never |
| recyclebin | Keep deleted activities and courses for N days and restore them | v1 (simple) |
| replace | Database-wide search and replace (dangerous, "Unsupported" menu) | never |
| spamcleaner | Find and delete spam accounts | never |
| task | View and edit scheduled tasks, run now, see ad hoc queue and logs | v1 (read-only health page) |
| templatelibrary | Mustache template browser (developer) | never |
| unsuproles | Remove role assignments in wrong contexts | never |
| uploadcourse | Create/update/delete courses from CSV | v1 |
| uploaduser | Create/update users from CSV, enrol, add to cohorts | v1 |
| usertours | Guided step-by-step tours on pages, matched by URL | later (onboarding for lecturers) |
| xmldb | Edit `install.xml` schemas and generate upgrade code | never (Laravel migrations) |

### Recycle bin details
- Course bin keeps deleted activities (`coursebinenable`, `coursebinexpiry`), category bin keeps deleted courses (`categorybinenable`, `categorybinexpiry`), option to hide the bin when empty. Items are stored as backups in the file system, rows in `tool_recyclebin_course` / `tool_recyclebin_category`.
- Kani: soft delete with `deleted_at` on courses, sections, activities, quizzes and assignments, plus a "Recently deleted" list for teachers and a purge job after 30 days. No backup files needed.

### Event monitor details
- Admins enable it; managers or teachers create rules ("notify me when assignment submissions are created 10 times in 1 hour" or "when a course is deleted"), users subscribe per course or activity, notifications go through the messaging system.
- Kani: later. Admin alerts for "course deleted", "grade overridden in bulk", "many failed logins" are worth having as fixed alerts, not a rule builder.

---

## 5. Logging and reports

### 5.1 Logging (events and log stores)
- **What:** every action fires an event (about 637 event classes, `classes/event/`). Log stores save them: "Standard log" writes to `logstore_standard_log` (who, what, which context, course, related user, IP, origin web/cli/ws, real user when "logged in as"); "External database log" writes to another DB; the legacy `log` table is read-only.
- **Options:** log lifetime (`logstore_standard/loglifetime`, default never delete), log guests, which edu levels to keep.
- **Path:** `admin/tool/log/`, `admin/tool/log/store/standard/`, `lib/classes/event/`.
- **Kani verdict: v1.** CONFLICT WITH BRIEF: no audit log is listed, yet exam disputes ("I submitted, the system lost it"), grade change disputes and "who deleted my course" are daily university life. Log quiz attempt events, autosaves (sampled), submissions, grade changes, role changes, logins and admin changes. Partition by month in PostgreSQL.

### 5.2 Report catalogue (all 21 in `report/`)

| Report | Who | What it shows | Kani |
| --- | --- | --- | --- |
| Logs (`report/log`) | teacher, admin | Filter log by course, user, date, activity, action (create/view/update/delete), education level, origin; download | v1 (filtered audit log) |
| Live logs (`report/loglive`) | teacher, admin | Last hour of activity, auto refresh | later (exam invigilation view instead) |
| Activity report (`report/outline`) | teacher | Views and last access per activity in a course; per-user "outline" and "complete" reports | v1 (simple "views per item") |
| Course participation (`report/participation`) | teacher | For one activity, role and period: who did / did not view or post; message the non-participants | v1 (who has not opened / submitted) |
| Activity completion (`report/progress`) | teacher | Grid of students x activities with completion ticks | later (completion tracking is not in v1 scope) |
| Course completion (`report/completion`) | teacher | Course completion criteria status per student | later |
| Statistics (`report/stats`) | admin, teacher | Daily/weekly/monthly views and posts per course and role (needs `enablestats`, heavy cron) | never (derive from audit log) |
| Course overview (`report/courseoverview`) | admin | Most active courses, most participatory courses (uses stats) | later as a simple dashboard |
| Competency breakdown (`report/competency`) | teacher | Competency ratings per student | never |
| Question instances (`report/questioninstances`) | admin | Where each question type is used | never |
| Events list (`report/eventlist`) | admin, dev | All event classes with descriptions | never |
| Config changes (`report/configlog`) | admin | Settings change history | v1 (part of audit log) |
| Security checks (`report/security`) | admin | 19 core checks: open profiles, crawlers, password policy, embed, email change confirmation, web cron, guest/frontpage/default roles, XSS and backup risks, cookies, data root exposed, display errors | v1 lite (in health page) |
| Performance overview (`report/performance`) | admin | Checks: theme designer mode, JS caching, debugging, backups automated, stats, DB schema | v1 lite (in health page) |
| System status (`report/status`) | admin | All "status" checks: cron running, ad hoc queue, tasks failing, etc. | v1 (health page) |
| Backups report (`report/backups`) | admin | Status of the last automated backup per course | later |
| Infected files (`report/infectedfiles`) | admin | Files blocked by the antivirus with reason and user | later (needs antivirus first) |
| Insights (`report/insights`) | teacher | Machine learning predictions (students at risk of dropping out, no teaching) with actions | never (AI helper is separate and teacher-approved) |
| Theme usage (`report/themeusage`) | admin | Which courses/users/categories/cohorts override the theme | never |
| User sessions (`report/usersessions`) | user | Your own active sessions, log out of other devices | v1 (cheap, security) |
| AI usage (`report/aiusage`) | admin | AI actions per user, provider and type | later, inside the paid AI service dashboard |

### 5.3 Analytics (prediction models)
- **What:** `analytics_*` tables (9) and `admin/tool/analytics/`: models "students at risk of dropping out", "no teaching", "upcoming activities due", trained on log data with PHP-ML or Python backend.
- **Kani verdict: never** in core. A simple "students who have not logged in for 14 days / missed 2 submissions" list is a better v2 feature and needs no ML.

---

## 6. Custom reports (Report builder)

- **What:** admins (and users with `moodle/reportbuilder:edit`) build their own tabular reports in the browser.
  - Pick a report source (18 in 5.3): Users, Courses, Course categories, Course participants, Cohorts, Groups, Roles, Badges, Badge recipients, Blogs, Comments, Competencies, Files, Forums, Messages, Notes, Tags, Task logs.
  - Add columns (with aggregation: count, distinct count, sum, average, min, max, group concat, percent), sort, conditions (fixed filters) and filters (user-changeable), card view on mobile.
  - Audiences decide who can view: all users, site admins, users with a system role, cohort members, manually chosen users.
  - Schedules email the report as CSV/Excel/ODS/PDF to audiences on a recurrence (daily, weekdays, weekly, monthly, annually), run as a chosen user.
- **Options:** `enablecustomreports`, `customreportslimit`, `customreportsliveediting`.
- **System reports:** 23 built-in admin pages (users list, task logs, schedules, badges, course participants...) are built on the same engine (`extends system_report`), so they all have the same filters and download.
- **Path:** `reportbuilder/`, datasources in `*/classes/reportbuilder/datasource/`, tables `reportbuilder_*`.
- **Notable gap:** no grades source and no activity/quiz attempt source in core; this is one of the most requested report builder improvements in the community (from general knowledge of the tracker and forums, not verified here).
- **Kani verdict: later**, but CONFLICT WITH BRIEF (small): deans and quality-assurance offices ask for exports (enrolled per department, grade distributions per course). v1 should ship 5 to 8 fixed reports with Excel export (the gradebook already needs Excel export) rather than a builder.

---

## 7. Backup, restore, import and course copy

### 7.1 Features
| Feature | Who | What | Kani |
| --- | --- | --- | --- |
| Course backup | teacher, admin | Wizard: choose root settings (users, anonymise, role assignments, activities, blocks, files, filters, comments, badges, calendar events, completion, logs, grade history, groups, competencies, custom fields, content bank, xAPI state, legacy files), then pick sections/activities, then file name | later |
| Activity / section backup | teacher | Same wizard for one activity or section | later |
| Restore | teacher, admin | Upload `.mbz` (or IMS Common Cartridge, or Moodle 1.9 zip via converters), choose target: new course, merge into this course, delete this course's content first, merge into or replace another course | later (import of Moodle `.mbz` planned later) |
| Import | teacher | Copy activities from another course you teach into this one (backup + restore with no user data) | **v1** (see conflict) |
| Course copy | teacher, admin | Create a new course from an existing one in the background, optionally keep user data/enrolments; progress page | **v1** (see conflict) |
| Async backup and restore | admin | Run backup/restore as ad hoc tasks with progress bar and an email when done (`enableasyncbackup`) | later (Kani does it on a queue by default) |
| Automated backups | admin | Nightly scheduled backups of all courses: days of week, time, storage (course backup area, a server folder, or both), keep N, delete after D days, min kept, skip hidden courses, skip courses not modified in D days or since last backup, per-item include settings | never as `.mbz`; use database and storage snapshots instead |
| Backup defaults and locks | admin | Default and locked values for general, import and automated backups (`backup/backup_general_*`, `backup_import_*`, `backup_auto_*`) | later |
| Backup file name template | admin | Mustache template for file names (5.3) | never |
| Backup file areas | teacher, user | Course backup area, user private backup area, activity backups, automated backups; manage files | later |
| Backups report | admin | Last automated backup status per course | never |
| Course reset | teacher | Remove user data (submissions, attempts, posts, grades, enrolments) but keep content, for the next semester | **v1** (see conflict) |

CONFLICT WITH BRIEF: the brief has no way to reuse a course next semester. Moodle universities do one of: reset the course, import from last year's course, or copy the course. Kani v1 needs at least "Copy course content into a new or empty course" (sections, pages, files, links, assignments without submissions, quizzes linked to the same question bank entries, gradebook setup). This is a native Kani operation (database to database), not `.mbz`.

Path: `backup/` (controllers, `moodle2/` steps, `util/` UI and helpers, `cc/` and `converter/`), `backup/copy.php`, `backup/import.php`, settings in `admin/settings/courses.php`.

### 7.2 How Moodle runs a backup
- A **backup controller** holds the plan (tasks, steps, settings), is serialised into `backup_controllers.controller` between wizard pages and for async runs. Status goes 100 created, 300 planned, 400 configured, 700 awaiting, 800 executing, 1000 finished OK or 900 error (`backup/backup.class.php`).
- Modes: general 10, import 20, same-site 40, automated 50, converted 60, async 70, copy 80.
- Restore targets: 0 current deleting, 1 current adding, 2 new course, 3 existing deleting, 4 existing adding.
- Logs go to `backup_logs` and a file; `backup_cleanup_task` deletes old controllers and logs.
- Restore remaps every old ID to a new one through temporary tables `backup_ids_temp` and `backup_files_temp` (created at run time in `backup/util/dbops/backup_controller_dbops.class.php`).

### 7.3 The `.mbz` file, for a Kani importer
**Container.** `.mbz` is a tar.gz by default (with a `.ARCHIVE_INDEX` file at the root) or a zip if `$CFG->usezipbackups` is set; restore accepts both (`lib/filestorage/mbz_packer.php`, `tgz_packer.php`). Detect by magic bytes, not extension.

**Layout** (built by `backup/moodle2/backup_*_task.class.php`):

```
moodle_backup.xml        main manifest (read first)
files.xml                every file record in the package
files/ab/ab12...ef       file contents, named by SHA-1 contenthash, folder = first 2 chars
users.xml  groups.xml  roles.xml  questions.xml  scales.xml  outcomes.xml
gradebook.xml  grade_history.xml  completion.xml  badges.xml
course/
  course.xml  enrolments.xml  roles.xml  inforef.xml  filters.xml  comments.xml
  calendar.xml  logs.xml  logstores.xml  loglastaccess.xml  competencies.xml
  completiondefaults.xml  contentbank.xml
  blocks/<blockname>_<id>/block.xml, roles.xml, inforef.xml
sections/section_<sectionid>/
  section.xml  inforef.xml
activities/<modname>_<cmid>/
  module.xml       course module settings (section, visibility, group mode, completion, availability JSON)
  <modname>.xml    the activity's own data (for example page.xml, assign.xml, quiz.xml)
  inforef.xml      IDs of files, users, groups, grade items, question categories it uses
  grades.xml  grading.xml  grade_history.xml  roles.xml  filters.xml  comments.xml
  completion.xml  calendar.xml  logs.xml  logstores.xml  competencies.xml  xapistate.xml
  blocks/...
```

**`moodle_backup.xml`** (`backup_main_structure_step` in `backup/moodle2/backup_stepslib.php`):
- `information`: name, `moodle_version`, `moodle_release`, `backup_version`, `backup_release`, `backup_date` (Unix time), `include_files`, `original_wwwroot`, `original_site_identifier_hash`, `original_course_id`, `original_course_format`, `original_course_fullname`, `original_course_shortname`, start and end dates, original course and system context IDs.
- `details/detail`: type (course, section, activity), format (`moodle2`), interactive, mode, execution.
- `contents`: `activities/activity` (moduleid, sectionid, modulename, title, directory, insubsection), `sections/section` (sectionid, title, directory, parentcmid, modname for subsections), `course` (courseid, title, directory).
- `settings/setting`: level (root, section, activity), name, value, for example `users=0`, `anonymize=0`, `quiz_12_included=1`, `quiz_12_userinfo=0`. Use these to know what the package actually contains.

**`files.xml`**: one `file` per stored file with contenthash, contextid, component, filearea, itemid, filepath, filename, userid, filesize, mimetype, timecreated, author, license, sortorder, plus repository reference fields. The content is at `files/<first 2 chars>/<contenthash>`. Directory entries have filename ".".

**Text fields** keep Moodle placeholders:
- `@@PLUGINFILE@@/image.png` inside HTML means "a file in this item's file area"; resolve it with component + filearea + itemid from `files.xml`.
- Cross links are encoded like `$@PAGEVIEWBYID*12@$` or `$@QUIZVIEWBYID*34@$` (old course module ID), declared per module in `restore_<mod>_activity_task::define_decode_rules()`. A Kani importer must rewrite them to new Kani URLs or strip them.

**`questions.xml`** (5.x): `question_categories/question_category` (name, contextid, contextlevel, contextinstanceid, info) > `question_bank_entries/question_bank_entry` (idnumber, ownerid, nextversion) > `question_version/question_versions` (version, status) > `questions/question` (name, questiontext, format, generalfeedback, defaultmark, penalty, qtype...) with a `plugin_qtype_<type>_question` child for answers and type options. Since 5.0 shared course question banks are `mod_qbank` activities, so categories may sit in a module context. Quizzes point at questions through `question_references` / `question_set_references` inside `quiz.xml`.

**Users** are in `users.xml` only if the backup included user data; IDs referenced elsewhere (`userid`, `usermodified`) must map through it, or be mapped to the importing teacher.

**Importer plan for Kani (later phase):**
1. Unpack to a temp folder in a queued job (exam queue excluded), stream XML with `XMLReader`, never load whole files into memory.
2. Read `moodle_backup.xml`; refuse `backup_version` older than Moodle 3.x; list the contents and settings to the teacher.
3. Map course > sections > activities: `page`, `resource` (file), `url`, `label`, `folder`, `book` (as pages), `assign`, `quiz`, `forum` (structure only) to Kani types; list everything else (`scorm`, `h5pactivity`, `lti`, `workshop`, `wiki`, `glossary`, `data`, `lesson`, `choice`, `feedback`...) as "not imported" with a count.
4. Import question bank from `questions.xml` with the same code as the Moodle XML importer (types: multichoice, truefalse, shortanswer, numerical, essay; others reported as skipped).
5. Copy files by contenthash into Kani storage (dedupe by hash), rewrite `@@PLUGINFILE@@` and `$@...@$` links.
6. Gradebook: import categories and items (`gradebook.xml`) but no grades unless user data is included and the teacher confirms.
7. Write an import report (imported, skipped, warnings) and keep it on the course.
8. Fixtures: collect real `.mbz` files from Zakho and Cihan (with consent, without user data) as Pest test fixtures.

---

## 8. Scheduled tasks, ad hoc tasks and cron

- **What:** Moodle needs `admin/cli/cron.php` every minute (or keep-alive mode). Each run executes due scheduled tasks and queued ad hoc tasks, with locks so only one runner runs a task.
  - Scheduled tasks: 125 defined (`db/tasks.php` in core and plugins), each with a cron-like schedule (minute, hour, day, month, day of week; `R` for random), can be edited in the UI (marked "customised"), disabled, "run now", automatic fail delay that doubles after each failure.
  - Ad hoc tasks: 71 task classes queued by code (send report schedules, async backups, course copy, recalculate grades, delete course modules...). Fields: next run time, fail delay, custom data JSON, run-as user, attempts available, identity hash to avoid duplicates. 5.3 adds soft retry with exponential backoff capped at 24 hours (`UPGRADING.md`, MDL-79763).
  - Settings: cron enabled, keep-alive, ad hoc and scheduled concurrency limits and max runtime, failed ad hoc retention, task logging mode (all, failures only, none), log retention days and runs, log to stdout, CLI-only cron and web cron password.
  - Task logs in `task_log` (time, DB reads/writes, result, output), shown in "Task logs" (a report builder source).
  - Locks: `lock_db` table, file locks, PostgreSQL advisory locks, or Redis (via plugin).
- **Path:** `lib/classes/task/`, `admin/tool/task/`, `admin/settings/server.php`, `admin/cli/cron.php`, `admin/cli/scheduled_task.php`, `admin/cli/adhoc_task.php`.
- **Kani verdict: v1** with Laravel: scheduler (`routes/console.php`, one `schedule:run` per minute or `schedule:work`), queues on Redis with Horizon-like monitoring, separate `exam` queue (brief), `->withoutOverlapping()` and `->onOneServer()` instead of lock tables, failed jobs table. Admin UI: read-only list of scheduled jobs with last run and status, failed jobs with retry. No per-task schedule editing in v1.

---

## 9. Caching, sessions and performance plumbing

### 9.1 Moodle Universal Cache (MUC)
- **What:** 81 core cache definitions (`lib/db/caches.php`) plus plugin ones (24 `caches.php` files). Each definition has a mode: application (shared), session (per user session) or request (per page load). Store plugins: File (default), Redis, APCu, Session, Static. Admins add store instances, map definitions to stores, set default stores per mode, and purge.
- **Config:** stored in a PHP file in the data folder (`muc/config.php`), not in the database. The DB still has two legacy caches: `cache_flags` (time-sensitive flags like "course contexts dirty") and `cache_filters` (old filter output cache).
- **Path:** `cache/`, `cache/stores/`, `admin/settings/plugins.php` (`cache`), `admin/purgecaches.php`.
- **Kani verdict: v1** as Laravel Cache on Redis with a per-university prefix (brief), tags per course for clearing, and short TTLs. No cache admin UI except "Purge caches".

### 9.2 Sessions
- **What:** session handlers: database (`sessions` table, recommended by Moodle for small sites), file, Redis, Memcached. Timeout, warning before timeout, cookie settings, "kill all sessions" CLI, user sessions report.
- **Kani verdict: v1** with Laravel sessions on Redis (prefix per university), `session_timeout` setting, "log out other devices" (Laravel has `logoutOtherDevices`), and a separate long-lived session during quiz attempts so a timeout never loses answers.

### 9.3 Statistics
- **What:** `enablestats` turns on a daily stats job that aggregates logs into `stats_*` tables (6 tables) for the Statistics and Course overview reports. Known to be slow on large sites (performance check `stats`).
- **Kani verdict: never** as separate tables; use materialised views or simple aggregates on the partitioned audit log.

---

## 10. Global search

- **What:** one search box for everything the user can access: courses, activities, forum posts, pages, files, glossary entries, users, tags... Each component defines "search areas"; an indexing scheduled task pushes changed documents to a search engine; access checks are applied at query time. Filters by course, area and modified date. Block "Global search".
- **Engines:** "Simple search" (database full-text, `search_simpledb_index` table) and Solr (external server, can index file contents). Settings: enable global search, engine, index in real time vs cron, max results, which areas are enabled, re-index requests (`search_index_requests`).
- **Path:** `search/`, `search/engine/simpledb/`, `search/engine/solr/`, `admin/searchareas.php`.
- **Kani verdict: later.** v1 needs only course search (title, code, lecturer) and question bank search using PostgreSQL full-text search, with Kurdish/Arabic normalisation (alef/yeh/kaf variants, ZWNJ). Laravel Scout with Meilisearch is the later step for full global search.

---

## 11. Appearance, navigation, site home and dashboard

### 11.1 Themes
- **What:** core ships only **Boost** in 5.3 (Classic removed, `theme/UPGRADING.md`). Boost settings: preset (default or plain, or uploaded SCSS presets), brand colour, background image, login background image, raw initial SCSS and raw SCSS, blocks that cannot be added, colour modes (light/dark, experimental) and default colour mode. Site-wide: logo, compact logo, favicon, course card colours, theme selector, allow user/course/category/cohort themes, theme designer mode, custom menu items, additional HTML in head, top of body, footer.
- **Path:** `theme/boost/`, `admin/settings/appearance.php`.
- **Kani verdict: v1** for university branding only: logo, compact logo, favicon, login background, accent colour picked from a safe list (brief bans yellow, green, orange, red as brand colours), light/dark, and the Classic/Modern style switch. No raw SCSS (breaks RTL and the design system). Per-course themes: never.

### 11.2 Navigation
- **What:** primary navigation (Home, Dashboard, My courses, Site administration), secondary navigation tabs inside a course (Course, Settings, Participants, Grades, Reports, More), breadcrumbs, course index drawer, block drawer, user menu, custom menu items (multi-language), navigation block (old tree), settings like `defaulthomepage` (site, dashboard, my courses, user's choice), `navshowcategories`, `navcourselimit`.
- **Path:** `lib/navigationlib.php`, `lib/classes/navigation/`, `admin/settings/appearance.php` (`navigation`).
- **Kani verdict: v1** as fixed navigation in both interface styles plus "Default home page" and admin-defined footer/menu links.

### 11.3 Site home (front page)
- **What:** the public home page: site name and summary, news (site announcements forum), list of courses, enrolled courses, categories, course search, combo list; a site-level "Additional activities" area; front page settings (`frontpage`, `frontpageloggedin`, `frontpagecourselimit`, number of news items).
- **Path:** `index.php`, `admin/settings/frontpage.php`.
- **Kani verdict: v1** (simple): public landing with university logo, login, site announcements. No course catalogue for guests in v1.

### 11.4 Dashboard and My courses
- **What:** Dashboard (`my/index.php`) is a page of blocks each user can rearrange: Timeline (upcoming due items, filter by 7/30 days, overdue), Calendar, Recently accessed items, Recently accessed courses, Starred courses, Online users, etc. Admins set the default dashboard and can reset all users (`my/indexsys.php`, `admin/cli/dashboard_reset.php`); `forcedefaultmymoodle` forbids customising. "My courses" (`my/courses.php`) shows the Course overview block: cards/list/summary view, filter (in progress, future, past, starred, hidden), sort, search, progress bar.
- **Tables:** `my_pages` (one row per user dashboard copy), `block_instances` with page type `my-index`.
- **Kani verdict: v1.** CONFLICT WITH BRIEF: no dashboard is listed, yet students' first question is "what is due this week". v1 needs a fixed dashboard: deadlines (assignments, quizzes) across courses, recent announcements, my courses cards with search and filter. No user-arranged widgets.

---

## 12. Blocks and languages

### 12.1 Blocks (all 40 in `blocks/`)
Blocks are side panels added to pages (course, dashboard, site home, activity) with per-instance config, visibility per role, and "sticky" placement on sub-pages.

| Block | Shows | Kani |
| --- | --- | --- |
| accessreview | Accessibility issues summary for a course (Brickfield) | later |
| activity_results | Top/bottom grades of one activity | never |
| admin_bookmarks | Admin's bookmarked settings pages | never |
| badges | User's latest badges | never |
| blog_menu | Blog links | never |
| blog_recent | Recent blog entries | never |
| blog_tags | Blog tag cloud | never |
| calendar_month | Month calendar | later |
| calendar_upcoming | Upcoming events list | v1 (as dashboard deadlines) |
| comments | Free comment box on a page | never |
| completionstatus | Course completion status for the student | later |
| course_list | List of courses or categories | v1 (as My courses) |
| course_summary | Course or site summary text | never |
| feedback | Links to feedback activities | never |
| globalsearch | Global search box | later |
| glossary_random | Random glossary entry | never |
| html (Text) | Free HTML/text content | never (use a page or announcement) |
| login | Login form on a page | never |
| lp | Learning plans | never |
| mentees | Users the current user is mentor/parent of | later (advisers) |
| myoverview (Course overview) | Course cards with progress, filters | v1 |
| myprofile (Logged in user) | Current user's picture and details | never |
| navigation | Site navigation tree | never |
| news_items (Latest announcements) | Recent announcements forum posts | v1 (dashboard widget) |
| online_users | Users active in last N minutes | never (privacy, cost) |
| private_files | User's private files | later |
| recent_activity | What changed in the course since your last visit | later |
| recentlyaccessedcourses | Last courses visited | v1 (dashboard) |
| recentlyaccesseditems | Last activities visited | later |
| rss_client | External RSS feeds | never |
| search_forums | Search inside course forums | never (course search) |
| selfcompletion | "Mark course complete" button | never |
| settings (Administration) | Old settings tree | never |
| site_main_menu (Additional activities) | Activities on site home | never |
| social_activities | Activities for the "social" course format | never |
| starredcourses | Courses the user starred | v1 (star filter in My courses) |
| tag_flickr | Flickr photos for a tag | never |
| tag_youtube | YouTube videos for a tag | never |
| tags | Tag cloud | never |
| timeline | Upcoming and overdue activities across courses | v1 (dashboard deadlines) |

Kani approach: no block system. Fixed, well-designed widgets on Dashboard and course pages, chosen by the product, not stored per page in the database.

### 12.2 Languages and language packs
- **What:** language packs are downloaded from moodle.org by the Language packs tool and installed in the data folder; settings for default language, auto-detect from browser, language menu, list of offered languages, language string cache. Language customisation lets admins override any string per language and export the result. A "multilang" filter shows content in the user's language (`<span lang="ku" class="multilang">`).
- **Kurdish status:** Moodle language packs exist for Sorani (`ckb`) and Kurmanji (`kmr`) at varying completeness; Badini as a separate pack does not appear in AMOS as far as known (guess, verify on lang.moodle.org).
- **Path:** `lang/en/` (81 core string files), `admin/tool/langimport/`, `admin/tool/customlang/`, `admin/settings/language.php`.
- **Kani verdict:** languages **v1** (5 locales shipped in code, JSON files, RTL). String overrides per university **later but cheap**: a `translation_overrides` table read into cache; it lets a university fix a Badini word without a release, which matters while native-speaker proofreading is open (brief, Open questions). Multi-language content (course title in Kurdish and Arabic): later.

---

## 13. Database abstraction (DML/DDL)

- **What:** Moodle's own DB layer (`$DB->get_record`, `insert_record`, recordsets, transactions, cross-DB SQL helpers), schema defined in XMLDB `install.xml` per component, DDL by `database_manager`, table prefix `mdl_`. Drivers in 5.3: PostgreSQL, MySQL (mysqli), MariaDB, Aurora MySQL, SQL Server (`lib/dml/*_native_moodle_database.php`). Oracle is gone. Supporting all of them is why Moodle avoids real FKs, check constraints, JSON columns, enums and timestamps (portability lowest common denominator).
- **Related tools:** XMLDB editor, database transfer between engines (`admin/tool/dbtransfer/`), DB search and replace (`admin/tool/replace/`), `admin/cli/check_database_schema.php`.
- **Kani verdict: v1** as Laravel's query builder and Eloquent with migrations. Recommend committing to PostgreSQL only for production (open question in the brief): real FKs, `jsonb`, `timestamptz`, partitioning, full-text search. Supporting MySQL too would push Kani into Moodle's lowest-common-denominator trap.

---

## 14. Conflicts with the brief (collected)

1. **Course reuse each semester** (copy, import from another course, reset) is not in v1, but every university uses it every semester. Make "copy course content" v1.
2. **Audit log** is not in v1, but exam and grade disputes need it from the pilot. Make a partitioned event log v1.
3. **Student dashboard with deadlines** is not listed. Make a fixed dashboard v1.
4. **General CSV/XLSX user and course upload** is not listed; SIS sync covers only two universities.
5. **Teacher course reports** (who has not opened or submitted, views per item) and a few admin exports are not listed; they are the most used "reports" in practice.
6. **Self-hosted operations** (environment check, health page, maintenance mode, backups guidance) are needed for the AGPL self-hosted edition, even if small.
7. **PostgreSQL only** would simplify everything in this area; MySQL support keeps the Moodle portability tax.

## 15. Summary table

| Feature | Verdict | Note |
| --- | --- | --- |
| Settings tree and search | v1 | About 8 typed pages, not 1,500 keys |
| Config storage and change log | v1 | Typed settings + audit rows |
| Admin presets | later | Seeder in v1 |
| Admin notifications / health page | v1 | Queue, scheduler, mail, disk, version |
| Upgrade process | v1 | Laravel migrations per university DB |
| Environment check | v1 | `kani:doctor` CLI and health card |
| Maintenance mode | v1 | `artisan down`, localised, block new attempts |
| Plugin management and installer | never | No plugin system |
| Site registration | later | Opt-in anonymous ping |
| Server settings (mail, support, sessions, clean-up) | v1 | Rest in `.env` |
| Security settings (password policy, lockout, IP lists) | v1 | Add per-IP rate limiting Moodle lacks |
| Debugging and profiling UI | never | Telescope/Pulse/Sentry |
| Purge caches | v1 | Button + CLI |
| CLI tools | v1 | A few Artisan commands |
| Upload users CSV | v1 | CONFLICT: needed beyond SIS |
| Bulk user actions | v1 | Suspend, reset, export, group |
| Upload courses CSV | v1 | Semester setup |
| Cohort roles / mentees | later | Advisers |
| Capability overview, unsupported roles | never | Fixed roles |
| Spam cleaner | never | No self-registration |
| Site policies | later | Single terms acceptance if asked |
| Data privacy (export/delete/retention) | later | Design privacy hooks now |
| Recycle bin | v1 | Soft deletes + 30-day purge |
| Event monitor | later | Fixed admin alerts |
| User tours | later | Lecturer onboarding |
| Accessibility toolkit | later | |
| Generator | v1 | Seeders for k6 tests |
| Other developer tools (behat, phpunit, xmldb, templates) | never | |
| Audit log (log stores) | v1 | CONFLICT: disputes |
| Logs report | v1 | Filtered audit log |
| Live logs | later | Exam invigilation view instead |
| Activity report, participation | v1 | CONFLICT: teacher reports |
| Activity / course completion reports | later | Completion not in v1 |
| Statistics, course overview | never / later | From audit log |
| Security, performance, status checks | v1 lite | In health page |
| Insights / analytics | never | |
| User sessions report | v1 | Log out other devices |
| Custom report builder | later | 5 to 8 fixed reports in v1 |
| Report schedules | later | |
| Course backup / restore (.mbz) | later | Importer plan in 7.3 |
| Import from another course, course copy, reset | v1 | CONFLICT: semester reuse |
| Async backup | later | Queue by default |
| Automated backups | never | DB and storage snapshots |
| Scheduled and ad hoc tasks | v1 | Laravel scheduler + queues, exam queue |
| Task admin UI | v1 | Read-only + retry failed |
| MUC cache | v1 | Laravel Cache on Redis, prefix per university |
| Sessions | v1 | Redis, timeout, quiz-safe |
| Global search | later | Postgres FTS for courses/questions in v1 |
| Themes and branding | v1 | Logo, colours from safe list, light/dark |
| Navigation | v1 | Fixed, two styles |
| Site home | v1 | Simple landing |
| Dashboard and My courses | v1 | CONFLICT: deadlines widget |
| Blocks system | never | Fixed widgets |
| Language packs (5 locales) | v1 | Shipped in code |
| String overrides per university | later | Cheap, helps proofreading |
| Multi-language content | later | |
| DB abstraction (multi-engine) | never | PostgreSQL-first |
