# Moodle course backup (.mbz) import

Spec ID: 104 | Status: Draft | Version scope: later | Depends on: 010 (courses and sections), 011 (content items, files, sanitising), 012 (course copy pipeline, date shift, report), 013 (completion and access rules), 020 (assignments), 030 (question bank), 031 (question import pipeline), 032 (quiz setup), 040 (gradebook), 051 (discussions), 003 (enrolment), 004 (groups), 001 (accounts), 050 (notifications), 060 (audit log), 061 (site settings). Optional: 114 (course completion criteria).

## 1. Summary

A teacher or manager uploads a Moodle course backup file (`.mbz`) made on Moodle 3.9 to 5.3, and Kani rebuilds the course: sections, pages, files, links, labels, folders, books (as pages), assignments, quizzes with their questions, discussion boards (empty), completion and access rules, and the gradebook structure. Anything Kani cannot represent (SCORM, H5P, workshops, wikis, blocks and so on) is listed in a report and, by default, left as a hidden placeholder in the right place so the teacher sees the gap. The import always offers a dry run first, runs in the background, never trusts the archive, and can be repeated safely. Student data (enrolments, grades) is optional, admin-only and off by default.

Why later: the brief says "Moodle import: Moodle XML and GIFT question files first, full course backups (.mbz) later", and kani-mapping.md lists it as "Later" item 9. It should come right after v1, before the second university signs: BadinanSoft sells "Moodle migration" as a service, and the University of Duhok still runs Moodle 3.9.2, so 3.9 backups are the main input. Build order: US-1 to US-6 first (content only, about 4 to 5 weeks), US-9 bulk migration next, user data (US-8) last.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| teacher | Imports a backup into their own empty course (when the site allows it), runs dry runs, chooses what to import, reads and downloads the report |
| assistant | Reads the report of courses they assist in; cannot import |
| org_manager | Everything a teacher can, for courses in their org unit; creates a new course from a backup in their unit; cancels imports in scope |
| registrar | Creates new courses from backups in any unit (term rollover of legacy courses) |
| site_admin | Everything above, site-wide; turns the feature on or off and sets limits; imports student data; runs bulk migrations; sees all import jobs |
| student, viewer, guest | No access; imported content becomes visible to students only when the teacher shows the course |

## 3. User stories

### US-1 (P1) Import a Moodle backup into my empty course
As a teacher, I want to upload last year's Moodle backup into my new empty Kani course so that I do not rebuild it by hand.

Acceptance scenarios:
1. Given course "CS101-2027S1" is empty (no items, untitled sections) and I am its teacher, When I open "Import from Moodle backup" and upload `backup-moodle2-course-412-cs101-20260610-1022.mbz` (184 MB, tar.gz), Then the upload completes in resumable chunks, the job moves to `inspecting`, and within 30 seconds I see: source "CS101 Programming 1 (cs101-2026)", Moodle release "3.9.2+ (Build: 20201016)", backup date "2026-06-10 10:22", 16 sections, 87 activities, "Includes user data: no", "Includes files: yes".
2. Given the inspection finished, When I choose "Import everything supported" and "Shift dates to this course's start", Then a dry run starts automatically before the real import is offered (FR-030).
3. Given the dry run reports 79 activities importable, 6 converted, 2 not supported, When I press "Import", Then the job runs on the `imports` queue, the course shows the progress banner from spec 012 and editing is locked (423) until it ends.
4. When the job succeeds, Then the course has 16 sections in the same order with the same titles and summaries, 79 items plus 2 hidden placeholders, and I get an in-app and email notification "Moodle import finished: 81 items, 9 need attention".
5. Given the course already has one item, When I open the import page, Then "Into this course" is disabled with "This course is not empty. Ask your department manager to import into a new course, or delete the content first."

### US-2 (P1) See exactly what was and was not imported
As a teacher, I want a clear report so that I know what to fix before students see the course.

Acceptance scenarios:
1. Given the import finished, When I open the report, Then I see tabs "Summary", "Needs attention", "Not imported", "Converted", each line with the Moodle type, title, section, outcome and a link to the Kani item (or to its placeholder).
2. Given the backup had a SCORM package "Lab safety" in section 3, Then "Not imported" lists "SCORM package: Lab safety (section 3)" and section 3 contains a hidden Text item "Not imported from Moodle: Lab safety (SCORM package)" at the same position.
3. Given a quiz used 4 Cloze questions, Then "Needs attention" lists the quiz with "4 questions not supported (multianswer); their slots were removed; quiz total changed from 20 to 16".
4. When I press "Download report", Then I get an XLSX in my locale with Western digits, one row per line.
5. Given I am an assistant in the course, Then I can read the report but not download the source package or start an import.

### US-3 (P1) Dry run before anything is written
As an org_manager, I want to test a backup without changing anything so that I can plan migration work.

Acceptance scenarios:
1. Given an uploaded package, When I run "Dry run only", Then no rows are written to courses, sections, items, files, questions or gradebook tables (verified by row counts), and only the job and its report lines are stored.
2. Then the dry-run report has the same lines and counts as a real import would produce for the same options (a Pest test compares both reports for 5 fixture packages).
3. Given the dry run finished on 2027-01-10, When I press "Import now" on 2027-01-12, Then the import uses the stored package and options without a new upload.
4. Given the package was uploaded more than 7 days ago, Then "Import now" is replaced by "Upload again" (package expired and deleted).

### US-4 (P1) Questions and quizzes come across
As a teacher, I want my quizzes with their question bank so that my exams are ready.

Acceptance scenarios:
1. Given a Moodle 4.1 backup with question categories "Chapter 1" (30 questions) and "Chapter 2" (25), and quiz "Midterm" with 20 fixed slots and 10 random slots from "Chapter 2", When imported, Then the course bank has a top category "Imported from cs101-2026" with children "Chapter 1" and "Chapter 2", 55 questions at version 1 with source `import`, and "Midterm" has 20 fixed slots and 10 random slots drawing from the imported "Chapter 2".
2. Given a Moodle 3.9 backup (questions stored without bank entries, quiz slots with `questionid`, random questions stored as qtype `random`), Then the result is the same as scenario 1.
3. Given a Moodle 5.0+ backup where shared questions live in a `qbank` module, Then those categories are imported into the course bank under "Imported from cs101-2026 / <qbank name>", and no content item is created for the qbank module.
4. Given a question was edited 3 times in Moodle (versions 1 to 3), Then only the latest ready version is imported, and the line says "Older versions not imported (2)".
5. Given a quiz uses a calculated question, Then that slot is removed, the question is listed as unsupported, and the quiz is imported hidden with "Needs attention".

### US-5 (P1) Files and embedded images work
As a teacher, I want images inside pages and attached PDFs to keep working so that students see the same material.

Acceptance scenarios:
1. Given a Page whose HTML contains `<img src="@@PLUGINFILE@@/diagram%201.png">` and files.xml lists `mod_page/content/0/diagram 1.png`, When imported, Then the image is stored once in `file_blobs` (SHA-256), a `files` row with `purpose = 'embedded'` belongs to the page, and the HTML references it by `data-file-id`.
2. Given the same PDF is used in 5 activities, Then exactly one `file_blobs` row exists and 5 `files` rows point to it.
3. Given files.xml lists a file whose pool entry `files/ab/ab12...` is missing, Then the item is imported, the file is listed as "Missing in backup: Week1.pdf", and no broken link is left in HTML (the `<img>` or `<a>` is replaced by its alt text or link text).
4. Given a pool file whose SHA-1 does not equal its name, Then it is treated as missing and the line says "File content does not match its checksum".
5. Given the backup was made with "Include files: no", Then the inspection shows "This backup does not contain files. Items will be imported without their files." and every file is listed as missing.

### US-6 (P1) Links between activities are rewritten
As a teacher, I want "see Week 2 notes" links inside my pages to point to the new items so that navigation works.

Acceptance scenarios:
1. Given a Page contains `$@PAGEVIEWBYID*1208@$` and course module 1208 is imported as item 5531, Then the link becomes `/items/5531`.
2. Given a link `$@COURSEVIEWBYID*412@$`, Then it becomes the target course URL `/courses/{id}`.
3. Given a link to course module 1300, a Workshop that was not imported, Then the link is removed, its text kept, and the report lists "Link to a non-imported activity removed (in page: Week 2 notes)".
4. Given a page contains an absolute link `https://moodle.uod.ac/mod/forum/view.php?id=77` to the old site that was not encoded, Then it is left unchanged and listed under "Links to the old Moodle site (12)".

### US-7 (P1) Create a new course from a backup
As a registrar, I want to create a course directly from a backup so that legacy courses without an SIS record can move to Kani.

Acceptance scenarios:
1. Given I choose "New course from Moodle backup" in org unit "Computer Science", When the inspection shows shortname `cs101-2026`, Then the new-course form is prefilled with code `cs101-2026`, title "CS101 Programming 1", start 2026-02-15 and end 2026-06-30 (from the backup), and I may change them.
2. Given code `cs101-2026` already exists, Then the form shows "This code is used by another course" and suggests `cs101-2026-imported-1`; nothing is renamed silently.
3. Given the import fails, Then the new course is hard-deleted (spec 012 FR-023 rule) and the job keeps the error.
4. Given "Keep me as teacher" (default on), Then I am added as teacher of the new course with source `manual`.

### US-8 (P2) Import student data (admin only)
As a site_admin, I want to bring enrolments and final grades from a backup that includes user data so that the archive of last term is complete.

Acceptance scenarios:
1. Given a backup with `users = 1` and 120 users in users.xml, When I enable "Import student data", Then a matching preview shows: 112 matched by ID number, 5 by email, 3 unmatched; unmatched users are skipped by default (option "Create pending accounts" is off).
2. When imported, Then 117 students are enrolled with role `student`, source `manual`, `source_ref = 'moodle-import:{job id}'`, and their gradebook values are stored as manual marks on manual items or as overrides with reason "Imported from Moodle" on activity items.
3. Given a teacher (not site_admin) uploads the same backup, Then "Import student data" is not shown and the inspection says "This backup contains user data; it will be ignored".
4. Given the import ran, Then no submission files, quiz attempts, forum posts or logs exist in Kani for those students, and the report lists them as "User data not imported" with counts.

### US-9 (P2) Bulk migration of many courses
As a site_admin, I want to import 300 backups in one batch so that a whole faculty migrates over a weekend.

Acceptance scenarios:
1. Given 300 `.mbz` files in the server folder `/srv/kani/migration/sci`, When I run `php artisan kani:moodle-import:batch /srv/kani/migration/sci --org-unit=SCI --match=code --dry-run`, Then one batch with 300 child jobs is created, each dry-run, and a batch report lists per file: target course (matched by code to an existing empty course or "new course"), counts and errors.
2. When I rerun without `--dry-run`, Then at most `moodle_import.max_concurrent_jobs` (default 2) jobs run at once, a failed child does not stop the others, and the batch summary shows "291 succeeded, 6 with warnings, 3 failed".
3. Given a child job already succeeded for the same package SHA-256 and target, When the batch is rerun, Then that child is skipped as "already imported" (FR-061).

### US-10 (P3) Import an activity or section backup into an existing course
As a teacher, I want to import one quiz backup (`backup-moodle2-activity-...mbz`) into my course so that I can reuse a colleague's exam.

Acceptance scenarios:
1. Given a backup of type `activity` (quiz with 25 questions), When I import it into section 4 of my non-empty course, Then one quiz item is appended at the end of section 4 and its questions go to a new category "Imported from <source course> / <quiz name>".
2. Given a backup of type `section`, Then a new section is appended after the last section with its items.

## 4. Functional requirements

### 4.1 Upload, container and version checks

- **FR-001** The import MUST accept one package per job, uploaded with resumable chunked upload (5 MB chunks), up to `moodle_import.max_package_bytes` (default 2 GB, site_admin may raise to 10 GB). The package MUST be stored on a private disk (never public, never CDN), with its SHA-256 computed while streaming.
  - Moodle: `backup/restorefile.php` uses a filepicker bound to the site upload limit; no separate backup limit. Kani differs: course backups with files are often 1 to 5 GB, larger than the normal upload limit, so the importer has its own limit and chunked upload.
- **FR-002** The container MUST be detected by magic bytes, not by extension: `1f 8b` = gzip (tar.gz), `50 4b 03 04` = zip. Anything else MUST be rejected with "This is not a Moodle backup file".
  - Moodle: `mbz_packer::get_packer_for_read_operation()` calls `tgz_packer::is_tgz_file()` (first two bytes `\x1f\x8b`), otherwise treats the file as zip; archives are written as zip only when `$CFG->usezipbackups` is set.
- **FR-003** A tar.gz package MAY start with `.ARCHIVE_INDEX` ("Moodle archive file index. Count: N" then one line per entry with path, type, size, mtime). When present, the importer MUST use it only as a hint for progress and limits, and MUST still enforce every limit (FR-010) on the real tar headers.
  - Moodle: `tgz_packer::ARCHIVE_INDEX_FILE`, `ARCHIVE_INDEX_COUNT_PREFIX`.
- **FR-004** The inspection step MUST extract only `moodle_backup.xml` first and refuse the package unless its first 200 bytes contain `<?xml version="1.0" encoding="UTF-8"?>` (case-insensitive), `<moodle_backup>` and `<information>`.
  - Moodle: `convert_helper::detect_moodle2_format()` (same three checks); `backup_general_helper::get_backup_information_from_mbz()` extracts only `moodle_backup.xml`.
- **FR-005** The inspection MUST read from `information`: `moodle_version`, `moodle_release`, `backup_version`, `backup_release`, `backup_date`, `original_wwwroot`, `original_site_identifier_hash`, `original_course_id`, `original_course_fullname`, `original_course_shortname`, `original_course_startdate`, `original_course_enddate` (may be absent), `original_course_format` (absent before 2.9), `include_files` (absent before 2.6 means 1), `details/detail[0]` (`type`, `format`, `mode`), `contents` (course, sections, activities with `moduleid`, `sectionid`, `modulename`, `title`, `directory`, `insubsection`; sections with `parentcmid`, `modname`) and `settings` (root, course, section and activity level).
  - Moodle: `backup_general_helper::get_backup_information()`.
- **FR-006** Supported sources MUST be Moodle 3.9 to 5.3: the first 10 digits of `moodle_version` MUST be at least `2020061500` (3.9.0). Older packages MUST be refused with "Backups from Moodle {release} are not supported. Restore it in Moodle 3.9 or later and make a new backup." Packages newer than the newest tested version (`2026100500`, 5.3) MUST be accepted only after the user ticks "This backup comes from a newer Moodle than Kani was tested with; import anyway", and every unknown XML element MUST be reported, not fatal.
  - Moodle: `restore_prechecks_helper::execute_prechecks()` refuses only `backup_version < 2010072300` (2.0) and only warns (`noticenewerbackup`) when the backup is newer than the site. Kani differs: it targets the versions it has fixtures for.
- **FR-007** The importer MUST select the parsing variant by version, as Moodle does: "before 4.0" when `backup_release < 4.0` or the first 8 digits of `moodle_version` are below `20220202`; "4.0 to 4.2" for the old random-question filter format; "4.3+" for the new filter format; "5.0+" for question banks in `qbank` modules; "4.5+" for delegated sections (subsections).
  - Moodle: `restore_create_categories_and_questions::define_structure()` (`$before40`); `restore_plan::backup_version_compare()` compares the leading digits of `moodle_version`; `question_reference_manager::convert_legacy_set_reference_filter_condition()` (pre-4.3 filter); `mod/qbank` restore (5.0).
- **FR-008** `details/detail[0]/format` MUST be `moodle2`. IMS Common Cartridge, Moodle 1.9 zip backups and Blackboard packages MUST be refused with a specific message (not converted).
  - Moodle: converters in `public/backup/converter/` (`moodle1`, `imscc1`, `imscc11`); `backup_general_helper::detect_backup_format()`.
- **FR-009** `details/detail[0]/type` MUST be `course` for US-1, US-7 and US-9. Types `activity` and `section` MUST be accepted only by the US-10 flow (P3). A front-page backup (`original_course_format = 'site'`) MUST be refused.
  - Moodle: `execute_prechecks()` (`errorrestorefrontpagebackup`).

### 4.2 Safe extraction

- **FR-010** Extraction MUST stream entries and stop with status `failed` and code `archive_limits` as soon as any limit is exceeded: total uncompressed bytes above `min(20 × package size, moodle_import.max_uncompressed_bytes)` (default 40 GB); more than 300,000 entries; one entry above 4 GB; an entry above 10 MB with a compression ratio above 200:1; XML files (any `*.xml`) above 512 MB each.
  - Moodle: `tgz_extractor` and `zip_packer` impose no total-size, entry-count or ratio limit. Kani differs: zip-bomb protection is required because teachers can upload.
- **FR-011** Every entry path MUST be normalised and checked before writing: reject absolute paths, `..` segments, backslashes, NUL and control characters, paths longer than 1,024 bytes, and any path that resolves outside the job's temp directory. Tar entries of type symlink, hard link, character or block device, FIFO and any other non-regular, non-directory type MUST be skipped and logged. Zip entries with symlink attributes MUST be skipped.
  - Moodle: `tgz_extractor::process_header()` ignores type flags 1, 2, 3, 4, 6, 7 and passes the path through `clean_param($archivepath, PARAM_PATH)` to strip `..`.
- **FR-012** The importer MUST extract only paths it will read: `moodle_backup.xml`, `files.xml`, `questions.xml`, `gradebook.xml`, `groups.xml`, `users.xml` (only if FR-080 applies), `scales.xml`, `completion.xml`, `course/course.xml`, `course/inforef.xml`, `sections/*/section.xml`, `sections/*/inforef.xml`, `activities/*/module.xml`, `activities/*/<modname>.xml`, `activities/*/inforef.xml`, `activities/*/grades.xml`, `activities/*/grade_history.xml` (never), and `files/<2 hex>/<40 hex>` entries that files.xml references for imported items. Other entries (logs, blocks, badges, competencies, comments, xAPI state, calendar) MUST be counted for the report and not written to disk.
- **FR-013** Before extraction the worker MUST check free space on the temp volume is at least 1.2 × the planned extracted size (from `.ARCHIVE_INDEX` or a listing pass); otherwise fail with `insufficient_disk`.
- **FR-014** The job's temp directory MUST be deleted when the job ends (success, failure, cancel) and by a cleanup job for any temp directory older than 24 hours.
  - Moodle: `backup_cleanup_task` deletes backup temp directories older than 1 week (`backup_helper::delete_old_backup_dirs(strtotime('-1 week'))`).

### 4.3 Safe XML and content

- **FR-015** All XML MUST be read with a streaming reader (XMLReader) with network access disabled, no DTD loading, no entity substitution; a document containing `<!DOCTYPE` or `<!ENTITY` MUST be refused (`xml_unsafe`). Maximum element depth 256; maximum single text node 64 MB (larger fields are truncated and reported).
  - Moodle: `progressive_parser` uses PHP's expat parser (`xml_parser_create('UTF-8')`) reading 8 KB chunks; it relies on expat defaults for entities. Kani is explicit (same rule as spec 031 FR-040).
- **FR-016** Every `files.xml` record MUST have `contenthash` matching `^[a-f0-9]{40}$`, otherwise the record MUST be skipped with a warning. The pool path MUST be built as `files/<first 2 chars>/<contenthash>` only from a validated hash.
  - Moodle: `restore_load_included_files::process_file()` rejects invalid content hashes "to prevent path traversal"; `backup_file_manager::get_backup_content_file_location()`.
- **FR-017** For each pool file used, the importer MUST compute SHA-1 while streaming and treat the file as missing if it differs from `contenthash`; it MUST compute SHA-256 at the same time and store the file through spec 011's blob service (dedupe by SHA-256, MIME sniffed by content, antivirus scan when enabled, `scan_status`). Infected files MUST NOT be attached (spec 012 FR-015 rule).
  - Moodle: `restore_dbops::send_files_to_pool()` copies `files/<hash>` into the file pool without checking the content against the hash; missing files are logged (`file_missing_in_backup`, `get_missing_file_result()`) and skipped. Kani differs: verifies the checksum and re-hashes to SHA-256 (spec 011 `file_blobs.sha256`).
- **FR-018** Files with `repositoryid` set (references to external repositories) and aliases MUST NOT be followed; they MUST be listed as "External file reference not imported".
  - Moodle: `send_files_to_pool()` handles `repositoryid` and `restore_process_file_aliases_queue`.
- **FR-019** Every imported HTML field MUST be converted from its Moodle text format (`0` auto, `1` HTML, `2` plain, `4` markdown; `3` wiki treated as plain) by spec 031's `MoodleTextFormatConverter`, then sanitised by spec 011's `SanitizeRichText` (only `http`/`https`/`mailto` links, no scripts, no event handlers, no iframes except allowed video embeds).
  - Moodle: restore capabilities carry `RISK_XSS` (`moodle/restore:restorecourse` in `public/lib/db/access.php`) because restored HTML is stored as-is. Kani differs: everything is cleaned on import, which is why teachers may import (section 6).
- **FR-020** PHP-serialised fields (for example `resource.displayoptions`, `url.displayoptions`) MUST be parsed with a safe reader that accepts only scalars and arrays (`unserialize(..., ['allowed_classes' => false])` with a 64 KB limit); failures fall back to defaults with a warning.

### 4.4 Inspection and options

- **FR-021** After inspection the user MUST see: source course names and dates, Moodle release, backup date (university time zone), counts of sections and activities by type with a "supported / converted / not supported" badge each, whether users and files are included, the root settings that excluded content (for example `activities = 0`, `questionbank = 0`), and whether this package's SHA-256 was already imported (FR-061).
  - Moodle: the restore UI's "Confirm" stage lists backup details and settings from `moodle_backup.xml` (`restore_ui_stage_confirm`).
- **FR-022** Options MUST be: selection of sections and activities (tree, all supported ticked by default); date mode `shift` (default), `keep`, `clear` with spec 012 FR-018 calendar-day rules; source time zone (default the university time zone) used to turn Moodle Unix timestamps into local dates for shifting; "Create hidden placeholders for items that cannot be imported" (default on); "Import question categories not used by any quiz" (default on); "Import gradebook structure" (default on); "Import completion settings" (default on); "Import access restrictions" (default on); "Keep visibility from Moodle" (default on; the course itself is always created hidden); "Import student data" (site_admin only, only when `users = 1`, default off).
- **FR-023** Activities listed in `contents` but excluded by settings (`<modname>_<cmid>_included = 0`) MUST be shown as "Excluded in the backup" and not selectable.

### 4.5 Dry run, job and progress

- **FR-030** A dry run MUST be offered and SHOULD run automatically after options are confirmed for the first time. It MUST execute the full parse and mapping inside a transaction that is always rolled back, or with all writers in "plan" mode, so that it produces the same report lines and counts as the real import and writes nothing outside `moodle_imports` and `moodle_import_report_lines`. Files MUST be checksum-verified but not stored.
- **FR-031** The real import MUST be allowed only after a dry run with the same options has succeeded, unless the user is site_admin and ticks "Skip dry run" (bulk jobs use `--no-dry-run`).
- **FR-032** Inspect, dry run and import MUST run as queued jobs on the `imports` queue (never `exams`, never `default`), with `tries = 1`, timeouts 5 minutes (inspect), 60 minutes (dry run and import), and at most `moodle_import.max_concurrent_jobs` (default 2) running per university.
  - Moodle: asynchronous restore runs as the ad hoc task `\core\task\asynchronous_restore_task` when `enableasyncbackup` is on; status values in `backup.class.php` (`STATUS_AWAITING 700`, `STATUS_EXECUTING 800`, `STATUS_FINISHED_ERR 900`, `STATUS_FINISHED_OK 1000`); progress written through `\core\progress\db_updater`.
- **FR-033** The import job MUST write all database rows for the course (sections, items, detail rows, files rows, questions and categories, quiz slots, gradebook, completion and access rules, enrolments if FR-080) in one transaction, after staging file blobs (blobs written before the transaction are content-addressed; unreferenced blobs are removed by spec 011's blob garbage collection). On failure the transaction MUST roll back and, in new-course mode, the course MUST be hard-deleted.
- **FR-034** The target course MUST be locked for structural writes while a job targets it (spec 012 FR-005, 423 with banner), and a course MUST NOT have more than one queued or running copy or import job (partial unique index across both job tables is not possible; the `RequestMoodleImport` Action MUST check `course_copy_jobs` and `moodle_imports` under `SELECT ... FOR UPDATE` on the course row).
- **FR-035** Progress MUST be reported in phases with weights: extract 20%, parse 20%, files 30%, write 25%, report 5%; the course banner and import page poll every 3 seconds (spec 012 FR-025).
- **FR-036** When an import ends, the requester MUST get an in-app notification and email (FR-100). A job stuck in `inspecting`, `dry_running` or `importing` for more than 90 minutes MUST be marked `failed` (`stuck`) by the cleanup job and the course unlocked.
- **FR-037** The requester or a site_admin MAY cancel a job in `uploaded`, `awaiting_options`, `dry_run_ready` or `queued`; a running import MUST NOT be cancellable (it finishes or fails atomically).

### 4.6 Mapping: course and sections

- **FR-040** Course fields MUST map as in spec 010 section 13 (into-empty mode keeps the target's identity: title, code, SIS code, org unit, term, dates; only layout, week-dates flag, hidden-sections mode, completion flag and summary-if-empty are taken from the backup). In new-course mode the form is prefilled from `course.xml`; `idnumber` MUST NOT be copied into `sis_code` (SIS owns it).
  - Moodle: `restore_course_structure_step::process_course()` keeps `idnumber` only on same-site restores where it is unused; names go through `restore_dbops::calculate_course_names()`, which appends " copy N" / "_N" until unique. Kani differs: suggests a code but never renames without the user (US-7).
- **FR-041** Sections MUST be created in `number` order, renumbered densely; section 0 merges into Kani's General section (its title and summary are taken only if General has none). Section `name`, `summary` (files rewritten), `visible` and `availabilityjson` MUST map per specs 010 and 013.
  - Moodle: `restore_section_structure_step::process_section()` reuses an existing section with the same number and only fills empty name or summary; new sections take everything from the backup.
- **FR-042** Delegated sections (Moodle 4.5+ `mod_subsection`, sections with `component` set or `parentcmid` in `contents`) MUST be flattened: their items are placed in the parent section directly after the subsection's position, preceded by a Text item with the subsection name as a heading, and the report lists "Subsection flattened". When spec 010 supports subsections, they map to the `subsection` type instead.
  - Moodle: `restore_plan_builder::build_delegated_section_plan()`; delegated sections are always appended after normal sections (`displace_delegated_sections_after()`).
- **FR-043** Item order within a section MUST follow the section's `sequence` in `section.xml`; activities whose `sectionid` does not map MUST go to the first non-General section (or General if none), as Moodle falls back, and be reported.
  - Moodle: `restore_module_structure_step::process_module()` tries the section mapping, then the section number, then the first section of the course.

### 4.7 Mapping: activities

- **FR-044** Each activity MUST be mapped by `modulename` as follows; "placeholder" means a hidden Text item "Not imported from Moodle: {title} ({type name})" at the activity's position when FR-022 placeholders are on:

| Moodle `modulename` | Kani result | Detail spec |
| --- | --- | --- |
| `page` | Page | 011 section 13 |
| `resource` | File; more than one file in the area → Folder (converted) | 011 section 13 |
| `url` | Link; YouTube or Vimeo URL → Video (converted); non-http(s) scheme → placeholder | 011 section 13 |
| `label` | Text | 011 section 13 |
| `folder` | Folder | 011 section 13 |
| `book` | one Page: chapters in `pagenum` order as `<h2>` (subchapters `<h3>`), each with an anchor `chapter-{n}`; hidden chapters omitted and reported; converted | this spec FR-046 |
| `assign` | Assignment (settings only unless FR-080) | 020 Moodle import mapping |
| `quiz` | Quiz with slots | 032, FR-050 to FR-056 |
| `forum` type `general`, `qanda`, `eachuser`, `blog` | Discussion board `open` (`qanda` → `staff_threads`), empty; converted for `eachuser`/`blog` | 051 FR mapping |
| `forum` type `single` | Discussion board `single_topic`; the first post text becomes the board description when posts are not imported | 051 |
| `forum` type `news` | not created; the target's Announcements board is kept (spec 012 FR-011); its intro is ignored | 051 |
| `qbank` (5.0+) | no item; categories imported (FR-052) | 030 |
| `subsection` (4.5+) | flattened (FR-042) | 010 |
| `imscp` | Folder of the package files with the entry HTML linked first; converted with warning "Interactive navigation lost" | 011 |
| `scorm`, `h5pactivity`, `lti`, `workshop`, `wiki`, `glossary`, `data`, `lesson`, `choice`, `feedback`, `survey`, `chat`, `bigbluebuttonbn`, any plugin (`attendance`, `questionnaire`, `hvp`, `customcert`, ...) | placeholder; the module's intro (description) is kept as the placeholder body | none |

  - Moodle: `restore_plan_builder::build_activity_plan()` silently drops activities whose module is not installed on the target (`set_missing_modules()`), and the restore UI shows only a generic "missing modules" warning.
- **FR-045** For every imported item: `course_modules.visible` → `is_visible` (forced false for items with any unsupported part, FR-057); `showdescription` and the activity `intro` → `show_description` and `description`; `idnumber` → `content_items.sis_code` when unique in the course (else dropped, reported); `groupmode`/`groupingid` → the activity's group mode where the activity spec has one (groupings mapped by name when groups are imported, else dropped); `completion*` fields → spec 013 mapping when FR-022 allows; `availability` JSON → spec 013 mapping; `added` and `timemodified` are not kept (Kani `created_at` = import time).
  - Moodle: `process_module()` resets `idnumber` if not unique (`grade_verify_idnumber()`), converts legacy availability fields (`\core_availability\info::convert_legacy_fields()`) and shifts `completionexpected` with `apply_date_offset()`.
- **FR-046** Book import MUST merge chapters in `pagenum` order into one sanitised Page body; chapter images use the `mod_book`/`chapter`/`<chapter id>` file area; `$@BOOKVIEWBYIDCH*cm*chapter@$` links MUST become `/items/{page id}#chapter-{n}`.
- **FR-047** Assignment settings MUST map per spec 020 "Moodle import mapping"; plugin submission types other than file and online text (for example `comments`, `editpdf` feedback, plugin submission types) MUST be reported; `teamsubmission = 1` → `submission_mode = 'group'` with the 108 caveat; scales (`grade < 0`) imported as points per 020.
- **FR-048** Discussion boards MUST be created with settings only (mode, subscription mapped from `forcesubscribe` 0/1/2/3 → `optional`/`forced`/`auto`/`disabled`, `maxattachments` capped at 10, `maxbytes` → `max_attachment_mb` capped at 100); ratings, grading (`grade_forum`, `assessed`), RSS and word-count options MUST be reported as not imported.

### 4.8 Mapping: questions and quizzes

- **FR-050** Question import MUST reuse spec 031's item pipeline: each `<question>` in `questions.xml` becomes a `ParsedQuestion` DTO through a `MoodleBackupQuestionReader` (reading the `plugin_qtype_<type>_question` children instead of Moodle XML elements), is validated by spec 030 DTOs, and is written through `CommitImportBatch` within the course import transaction. A `question_import_batches` row with format `moodle_backup` MUST be created so 031's undo, duplicate and report logic apply.
- **FR-051** Supported types and per-type rules MUST be those of spec 031 FR-014 and spec 030 section 13; `multianswer`, `calculated*`, `ddwtos`, `gapselect`, `ddimageortext`, `ddmarker`, `ordering`, `randomsamatch` and plugin types MUST be reported as unsupported. Hints, penalty and combined feedback MUST be dropped as in 031.
- **FR-052** Categories MUST be created under a top category "Imported from {original_course_shortname}" in the course bank, preserving the tree; Moodle's `top` categories and "Default for ..." names are dropped (031 FR-032). Categories from a `qbank` module become a child named after the module; categories from system or course-category contexts present in the backup MUST be imported only if a quiz uses them, under a child "Shared bank (from Moodle)".
  - Moodle: `restore_dbops::precheck_categories_and_questions()` and `restore_create_categories_and_questions` decide per category whether to map to an existing category (same site, matching `stamp`) or create; `restore_move_module_questions_categories` handles module-context banks.
- **FR-053** Only the latest version per question bank entry whose status is `ready` MUST be imported (if none is ready, the latest `draft` is imported as draft; `hidden`-only entries are skipped unless a quiz uses them, then imported as hidden). Pre-4.0 questions have one version; `hidden = 1` → hidden.
  - Moodle: pre-4.0 `process_question_legacy_data()` builds version 1 with status hidden or ready from `question.hidden`.
- **FR-054** Quiz slots MUST be built from `question_instances` (pre-4.0: `questionid` or older `question` element; slot and page from `slot`/`page` or, when missing, from the legacy `quiz.questions` layout string, where `0` means page break) or from `question_references` (fixed: `questionbankentryid`, `version` null = always latest) and `question_set_references` (random: category from `filtercondition`, pre-4.3 `questioncategoryid` and `includingsubcategories`, 4.3+ `filter.category.values[0]` and `filteroptions.includesubcategories`). Pre-4.0 `random` questions MUST become random slots on their category (`questiontext = '1'` means include subcategories).
  - Moodle: `restore_quiz_activity_structure_step::process_quiz_question_instance()` (legacy names MDL-43670, layout fallback), `process_quiz_question_legacy_instance()`, `restore_question_set_reference_data_trait::process_question_set_reference()`, `convert_legacy_set_reference_filter_condition()`.
- **FR-055** A pinned version (`question_references.version` not null) MUST pin the imported version only if that version was imported; otherwise the slot uses the latest imported version and the report warns "Pinned version {n} replaced by latest".
- **FR-056** Random slots with tag filters MUST be imported without the tag filter and reported ("Tag filter not supported; drawing from the whole category"). A random slot whose category is missing or has fewer ready questions than slots MUST be imported and flagged by spec 032's existing publish check.
- **FR-057** A quiz with any removed slot (unsupported question) MUST be imported hidden, with `max grade` kept and the report stating old and new total marks; the teacher decides. Quiz settings MUST map: `timeopen`/`timeclose` (shifted), `timelimit`, `attempts`, `grademethod`, `grade`, `sumgrades` (recomputed from slots), `password` (copied, listed as in spec 012 Q3), `subnet` (→ allowed networks if valid CIDR, else reported), `browsersecurity` (reported), `preferredbehaviour` (only `deferredfeedback` supported; others reported), review options bit fields → spec 032 review matrix, `navmethod`, `shuffleanswers`, `questionsperpage`, overall feedback bands (reported if spec 032 has none).
- **FR-058** Quiz overrides, attempts, grades and question usages are user data and MUST NOT be imported (also not under FR-080).

### 4.9 Mapping: gradebook, completion, groups

- **FR-060** With "Import gradebook structure" on, `gradebook.xml` MUST be mapped per spec 040 section 13, including categories, weights, aggregation conversion, pass marks, hidden and locked states, letters (as a new scheme needing registrar review) and manual items. Unlike Moodle, the structure MUST be imported even when some activities were not imported: their grade items become manual items named "{title} (not imported)" holding no marks, and are listed.
  - Moodle: `restore_gradebook_structure_step::execute_condition()` skips the entire `gradebook.xml` when any module is missing on the target (`is_missing_modules()`), when any activity is excluded (`is_excluding_activities()`), or when the target already has grade categories. A single SCORM in a course therefore loses all categories and weights in Moodle.
- **FR-062** Completion settings and availability MUST map per spec 013 section 13; course completion criteria (`course/completion.xml`, root `completion.xml`) MUST map per spec 114 when built, otherwise be reported as not imported. `completionexpected` is shifted and dropped (013 has no expected date).
- **FR-063** Groups and groupings (`groups.xml`) MUST NOT be imported by default (spec 012 FR-008 rationale); option "Import group names" (default off) creates empty groups and groupings with their names and descriptions so group restrictions can be kept. When groups are not imported, group restrictions MUST be removed and the items hidden (spec 012 FR-010).

### 4.10 Links and placeholders

- **FR-064** `@@PLUGINFILE@@/<path>/<name>` in a text field MUST be resolved against the files of that field's own file area (component, file area, item id from the owning record: for example `mod_page`/`content`/0, `mod_assign`/`intro`/0, `course`/`section`/<section id>, `question`/`questiontext`/<question id>, `qtype_multichoice`/`answer`/<answer id>). Names MUST be URL-decoded before matching; the reference MUST be rewritten to Kani's `data-file-id`; an unresolved reference MUST be replaced (images by their `alt` text, links by their text) and reported.
  - Moodle: `restore_structure_step::add_related_files()` plus `restore_dbops::send_files_to_pool()` put files back into the same area so `@@PLUGINFILE@@` keeps working at display time (`file_rewrite_pluginfile_urls()`).
- **FR-065** Encoded links `$@NAME*id[*id2]@$` (regex `/\$@([A-Z0-9]+)((?:\*\d+)+)@\$/`) MUST be rewritten with this table; anything else is "unknown link":

| Encoded name | Kani target |
| --- | --- |
| `COURSEVIEWBYID`, `COURSESECTIONBYID`, `GRADEINDEXBYID`, `GRADEREPORTINDEXBYID`, `USERINDEXVIEWBYID` | target course page, section anchor, grades page, participants page |
| `<MOD>VIEWBYID*cmid` for page, resource, url, folder, book, assign, quiz, forum, label, imscp | `/items/{new item id}` |
| `<MOD>INDEX*courseid` | course page filtered by type, or course page |
| `QUIZVIEWBYQ`, `FORUMVIEWBYF`, `URLVIEWBYU`, `BOOKVIEWBYB`, `ASSIGNVIEWBYID` variants by instance id | `/items/{id}` via the instance-to-item map |
| `BOOKVIEWBYIDCH`, `BOOKVIEWBYBCH`, `BOOKCHAPTER` | `/items/{page id}#chapter-{n}` |
| `FORUMDISCUSSIONVIEW*`, `FORUMDISCUSSIONVIEWPARENT*`, `FORUMDISCUSSIONVIEWINSIDE*` | the board `/items/{id}` (discussions are not imported) |
| `PLUGINFILEBYCONTEXT*ctx/...`, `PLUGINFILEBYCONTEXTURLENCODED` | the Kani file if the context and file were imported; else unresolved |
| `BADGESVIEWBYID` and any other | unresolved |

  An unresolved link (target not imported, or unknown name) MUST be unwrapped (keep the anchor text, drop the `href`) and reported with the page it was in.
  - Moodle: `restore_decode_rule::decode()` and `apply_modifications()`: when a mapping is missing, the link is rebuilt with the source site's `original_wwwroot`, so restored courses keep links into the old Moodle. Kani differs: after migration the old site is usually switched off, so such links would break.
- **FR-066** Absolute links whose host equals the host of `original_wwwroot` (http or https) and that were not encoded MUST be left unchanged and listed in "Links to the old Moodle site".
- **FR-067** Multilang spans and TeX MUST be kept (spec 011 FR-059 and FR-054); `<tex>` and `[tex]` converted as in spec 011 section 13.

### 4.11 Idempotency

- **FR-061** Each job MUST record `package_sha256`. Requesting an import of a package whose SHA-256 already has a succeeded import into the same target course MUST be refused in into-empty mode (the target is no longer empty) and MUST require confirmation in new-course mode ("This backup was imported on 2027-01-12 as course cs101-2026; create another copy?"). Bulk jobs MUST skip such packages unless `--force`.
- **FR-068** The "Import" request MUST be idempotent: repeating it for the same job (double click, retried request with the same `Idempotency-Key`) MUST return the existing job state and MUST NOT queue a second run.
- **FR-069** The id maps of a succeeded import (`moodle_import_id_maps`) MUST be kept for 365 days so that a later "import student data from this backup" (FR-085) and support investigations map the same Moodle ids to the same Kani rows.

### 4.12 Student data (P2, site_admin only)

- **FR-080** "Import student data" MUST be available only to site_admin, only when root setting `users = 1` and `anonymize = 0`, and only in new-course or into-empty mode.
  - Moodle: `moodle/restore:userinfo` (manager only) and `moodle/restore:createuser` (system context, manager only).
- **FR-081** Users in `users.xml` MUST be matched to Kani users in this order, first unique match wins: `idnumber` to the SIS student/staff number (spec 001 SIS identifier), then case-insensitive `email` to an active or pending user, then `username` together with an equal email. A user matching several Kani users MUST be "conflict" and skipped.
  - Moodle: `restore_dbops::precheck_user()` on a different site: 2A1 username + mnethost + (email or non-zero equal `firstaccess`) → match; 2D same username but different email → conflict (restore fails); otherwise the user is created. Kani differs: never fails the whole import on one conflict and never matches on `firstaccess`.
- **FR-082** Unmatched users MUST be skipped by default; option "Create pending accounts" (site_admin) creates users with status `pending`, no password, locale from `lang` if supported, and requires the normal activation path of spec 001. Passwords from Moodle MUST never be imported.
- **FR-083** Imported user data MUST be limited to: enrolments (only users with a `student`, `teacher`, `editingteacher` or `non-editing teacher` role assignment in `course/roles.xml` or an `enrolments.xml` user enrolment; mapped to `student`, `teacher`, `teacher`, `assistant`), group memberships (when groups are imported), and gradebook values per spec 040 section 13 (`grade_grades` final grades, overrides, exclusions, feedback text). Assignment submissions, quiz attempts, forum posts, completion states, logs and grade history MUST NOT be imported and MUST be counted in the report.
- **FR-084** Enrolments MUST be created with source `manual`, `source_ref = 'moodle-import:{job id}'`, status `active` unless the Moodle enrolment was suspended (`status = 1`) or ended (`timeend` in the past) → `suspended` with note "Imported from Moodle".
- **FR-085** Student data MAY be imported in a second job later from the same retained package or a re-uploaded identical package (same SHA-256), using `moodle_import_id_maps`; running it twice MUST NOT duplicate enrolments or overwrite newer Kani grades (existing grade entries with `updated_at` after the import are left and reported).

### 4.13 Report

- **FR-091** Every source object considered MUST produce exactly one report line with outcome `imported`, `converted`, `placeholder`, `skipped` or `failed`, plus zero or more messages `{severity, code, params}`. Counted-only content (logs, blocks, badges, competencies, comments, calendar events, xAPI, content bank, filters, role overrides, enrolment methods) MUST appear as one line per kind with a count.
- **FR-092** The report MUST be shown on the course ("Import report" in the course menu for teachers) and downloadable as XLSX and CSV (UTF-8 with BOM), and MUST be kept for 365 days after the job ends.
- **FR-093** After a successful import the system MUST compute spec 012 FR-021 review lists (dates in the past, after course end, on weekend days, hidden because of removed group restrictions) and add them under "Needs attention".

## 5. Business rules and calculations

### 5.1 Job state machine

```mermaid
stateDiagram-v2
    [*] --> uploading: first chunk
    uploading --> uploaded: last chunk, SHA-256 stored
    uploading --> failed: chunk timeout 24 h / size limit
    uploaded --> inspecting: inspect job queued
    inspecting --> awaiting_options: moodle_backup.xml valid
    inspecting --> failed: not a backup / unsupported version / unsafe XML
    awaiting_options --> dry_running: options confirmed
    dry_running --> dry_run_ready: dry run ok
    dry_running --> failed: limits / parse error
    dry_run_ready --> dry_running: options changed
    dry_run_ready --> queued: Import pressed (target locked)
    awaiting_options --> queued: site_admin skips dry run
    queued --> importing: worker starts
    importing --> succeeded: commit, no warnings
    importing --> succeeded_with_warnings: commit with report warnings
    importing --> failed: rollback (new course deleted, target unlocked)
    uploaded --> cancelled
    awaiting_options --> cancelled
    dry_run_ready --> cancelled
    queued --> cancelled: target unlocked
    awaiting_options --> expired: 7 days
    dry_run_ready --> expired: 7 days
    succeeded --> [*]
    succeeded_with_warnings --> [*]
    failed --> [*]
    cancelled --> [*]
    expired --> [*]
```

The package file is deleted on `expired`, `cancelled`, `failed` (after 7 days, for support), and 7 days after `succeeded*` unless a student-data import is pending.

### 5.2 Import pipeline (inside the import job)

1. Lock course row; re-check emptiness (into-empty) or create the course (new-course).
2. Extract with limits (FR-010 to FR-013) into `storage/app/imports/{job uuid}/`.
3. Parse `files.xml` into an in-job index `(contextid, component, filearea, itemid) → [file records]`.
4. Stage file blobs for selected items: verify SHA-1, compute SHA-256, scan, write blob (outside the transaction).
5. Begin transaction.
6. Sections (FR-041, FR-042), then items per section in `sequence` order with detail rows; fill `item_map[cmid]` and `instance_map[modname][instance id]`.
7. Question categories and questions (FR-050 to FR-053); fill `question_map`, `qbe_map`, `category_map`.
8. Quiz slots (FR-054 to FR-057).
9. Files rows for every owner; fill `file_map`.
10. Rewrite HTML: `@@PLUGINFILE@@` (FR-064), encoded links (FR-065), old-site links scan (FR-066).
11. Gradebook (FR-060), completion and access rules (FR-062, FR-063; prerequisites remapped by `item_map`).
12. Dates (spec 012 FR-018/FR-019 `DateShiftRegistry`).
13. Student data (FR-080 to FR-084) if selected.
14. Write id maps, bump `structure_version`, compute report, commit.
15. Delete temp directory; notify.

Steps 6 to 12 reuse spec 012's `CopyContext` maps, `RewriteCopiedHtml`, `ShiftCopiedDates` and `BuildCopyReport` with a `MoodlePackageSource` in place of a Kani source course (spec 012 section 13).

### 5.3 Date conversion

Moodle stores Unix seconds (UTC instants); `0` means "not set" and maps to NULL.

```
local(ts)       = ts as wall-clock in source_time_zone (default university time zone)
offset_days     = date(target.starts_at in university tz) − date(local(original_course_startdate))
imported(ts)    = mode keep  → to_timestamp(ts)
                  mode clear → NULL
                  mode shift → to_utc(date(local(ts)) + offset_days, time(local(ts)), university tz)
```

Example: backup start 2026-02-15 (Asia/Baghdad), target start 2027-02-14 → offset 364 days; assignment `duedate` 1772398740 (2026-03-01 23:59 Baghdad) → 2027-02-28 23:59 Baghdad. If `original_course_startdate` is 0, mode is forced to `keep` with a warning.

Moodle: `restore_step::apply_date_offset()` adds `course_startdate setting − original_course_startdate` in seconds and returns 0 offset when either is empty.

### 5.4 Version rules

| Check | Rule |
| --- | --- |
| Minimum | first 10 digits of `moodle_version` ≥ 2020061500 (3.9.0) |
| Newest tested | 2026100500 (5.3); newer → confirm (FR-006) |
| Pre-4.0 question layout | `backup_release` < 4.0 or first 8 digits of `moodle_version` < 20220202 |
| Pre-4.3 random filter | `filtercondition` JSON without key `filter` |
| qbank modules | activities with `modulename = qbank` (5.0+) |
| Subsections | sections with `parentcmid` or activities with `insubsection = 1` (4.5+) |

### 5.5 Limits and defaults (site settings, spec 061)

| Key | Default | Range |
| --- | --- | --- |
| `moodle_import.enabled` | true | |
| `moodle_import.teachers_can_import` | true | |
| `moodle_import.max_package_bytes` | 2 GB | 100 MB to 10 GB |
| `moodle_import.max_uncompressed_bytes` | 40 GB | up to 100 GB |
| `moodle_import.max_entries` | 300,000 | |
| `moodle_import.max_ratio` | 200 | 50 to 1,000 |
| `moodle_import.max_items` | 2,000 per course (spec 012 limit) | |
| `moodle_import.max_questions` | 20,000 per package | |
| `moodle_import.max_concurrent_jobs` | 2 | 1 to 8 |
| `moodle_import.package_retention_days` | 7 | 1 to 30 |
| `moodle_import.report_retention_days` | 365 | |
| `moodle_import.placeholders_default` | true | |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Upload, inspect, dry run, import into an empty course | teacher of the course (if `teachers_can_import`), org_manager, site_admin | course / org unit / site |
| Create a new course from a backup | org_manager (in unit), registrar, site_admin | org unit / site |
| Import into a non-empty course (US-10, P3) | teacher, org_manager, site_admin | course / org unit / site |
| Import student data (FR-080) | site_admin | site |
| Create pending accounts for unmatched users | site_admin | site |
| Skip dry run | site_admin | site |
| Bulk migration (CLI and admin page) | site_admin | site |
| View report | requester, teachers and assistants of the target course, org_manager, org_viewer, site_admin | course / org unit / site |
| Download report | requester, teachers of the course, org_manager, site_admin | course / org unit / site |
| Download the uploaded package | requester, site_admin | own / site |
| Cancel a job (FR-037) | requester, site_admin | own / site |
| Change import settings | site_admin | site |

New abilities for spec 002's catalogue: `course.moodle_import`, `course.moodle_import_new_course`, `course.moodle_import_user_data`, `site.moodle_import_bulk`, `course.moodle_import_report_view`.

Moodle: `moodle/restore:restorecourse`, `restore:uploadfile`, `restore:configure`, `restore:restoretargetimport` (editingteacher, manager), `restore:userinfo` (manager), `restore:createuser` (manager, system), `restore:rolldates` (coursecreator, manager), all flagged `RISK_XSS` in `public/lib/db/access.php`.

## 7. Data model

PostgreSQL, one database per university, no `university_id`. All times `timestamptz`.

### 7.1 `moodle_imports`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| uuid | uuid NOT NULL UNIQUE DEFAULT gen_random_uuid() | used in URLs and temp paths |
| batch_id | bigint NULL FK moodle_import_batches(id) ON DELETE SET NULL | US-9 |
| target_course_id | bigint NULL FK courses(id) ON DELETE CASCADE | NULL until created in new-course mode |
| target_org_unit_id | bigint NULL FK org_units(id) ON DELETE RESTRICT | new-course mode |
| target_section_id | bigint NULL FK course_sections(id) ON DELETE SET NULL | US-10 |
| mode | text NOT NULL | CHECK IN ('into_empty','new_course','append','user_data') |
| status | text NOT NULL DEFAULT 'uploading' | CHECK IN ('uploading','uploaded','inspecting','awaiting_options','dry_running','dry_run_ready','queued','importing','succeeded','succeeded_with_warnings','failed','cancelled','expired') |
| package_path | text NULL | private disk path; NULL after deletion |
| package_bytes | bigint NULL | CHECK (package_bytes > 0) |
| package_sha256 | bytea NULL | CHECK (octet_length(package_sha256) = 32) |
| container | text NULL | CHECK IN ('tgz','zip') |
| moodle_version | numeric(12,2) NULL | from `information` |
| moodle_release | text NULL | |
| backup_version | bigint NULL | |
| backup_release | text NULL | |
| backup_type | text NULL | CHECK IN ('course','section','activity') |
| backup_date | timestamptz NULL | |
| source_course | jsonb NULL | original id, shortname, fullname, start, end, format, wwwroot, site hash; justified: display snapshot, read whole |
| includes_users | boolean NULL | root setting `users` |
| includes_files | boolean NULL | `include_files` |
| contents_summary | jsonb NULL | counts by modulename and support status; justified: display only |
| options | jsonb NULL | FR-022 choices; justified: request snapshot |
| options_hash | bytea NULL | SHA-256 of canonical options; dry run validity (FR-031) |
| dry_run_options_hash | bytea NULL | options of the last succeeded dry run |
| progress | smallint NOT NULL DEFAULT 0 | CHECK (progress BETWEEN 0 AND 100) |
| phase | text NULL | CHECK IN ('extract','parse','files','write','report') |
| counts | jsonb NULL | outcome counts by kind |
| error_code | varchar(64) NULL | e.g. 'not_a_backup','unsupported_version','archive_limits','xml_unsafe','insufficient_disk','stuck','timeout','target_not_empty' |
| error_detail | text NULL | |
| idempotency_key | uuid NULL | FR-068 |
| requested_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |
| inspected_at, dry_run_at, queued_at, started_at, finished_at, expires_at | timestamptz NULL | |

Indexes: partial unique (target_course_id) WHERE status IN ('queued','importing'); (package_sha256, target_course_id) WHERE status IN ('succeeded','succeeded_with_warnings') (FR-061); (requested_by, created_at DESC); (status, updated_at) for cleanup; (batch_id); UNIQUE (requested_by, idempotency_key) WHERE idempotency_key IS NOT NULL.

### 7.2 `moodle_import_report_lines`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| import_id | bigint NOT NULL FK moodle_imports(id) ON DELETE CASCADE | |
| run | text NOT NULL | CHECK IN ('dry_run','import'); dry-run lines replaced on each dry run |
| position | integer NOT NULL | display order (section order, then sequence) |
| source_kind | text NOT NULL | CHECK IN ('course','section','activity','question','question_category','file','grade_item','grade_category','user','group','link','counted') |
| source_ref | text NOT NULL | e.g. 'activities/quiz_34', 'files/ab12…', 'question:1029' |
| moodle_type | varchar(64) NULL | modulename or qtype |
| title | text NULL | |
| section_title | text NULL | |
| outcome | text NOT NULL | CHECK IN ('imported','converted','placeholder','skipped','failed','counted') |
| kani_type | text NULL | e.g. 'content_item','question','file' |
| kani_id | bigint NULL | not a FK (polymorphic, display link only; checked at render) |
| item_count | integer NULL | for `counted` lines |
| messages | jsonb NOT NULL DEFAULT '[]' | [{severity: error/warning/info, code, params}]; justified: variable small lists rendered whole |

Indexes: (import_id, run, position); (import_id, run, outcome).

### 7.3 `moodle_import_id_maps`

| Column | Type | Notes |
| --- | --- | --- |
| import_id | bigint NOT NULL FK moodle_imports(id) ON DELETE CASCADE | |
| entity | text NOT NULL | CHECK IN ('course_module','instance','section','question','question_bank_entry','question_category','grade_item','grade_category','file','user','group','grouping','context') |
| old_id | bigint NOT NULL | Moodle id |
| old_scope | text NOT NULL DEFAULT '' | modulename for 'instance', component/filearea for 'file' |
| new_id | bigint NOT NULL | Kani id (or 0 for skipped) |

PK (import_id, entity, old_scope, old_id). Rows older than `report_retention_days` are purged with the report.

Moodle: `backup_ids_temp` (`backupid`, `itemname`, `itemid`, `newitemid`, `parentitemid`, `info`) is a temporary table dropped after each restore (`restore_controller_dbops::drop_restore_temp_tables()`), so nothing links a restored course to its source later.

### 7.4 `moodle_import_batches` (P2)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| name | text NOT NULL | |
| source | text NOT NULL | CHECK IN ('cli_folder','upload') |
| org_unit_id | bigint NULL FK org_units(id) ON DELETE SET NULL | default unit for new courses |
| match_rule | text NOT NULL DEFAULT 'code' | CHECK IN ('code','none') |
| dry_run | boolean NOT NULL | |
| status | text NOT NULL | CHECK IN ('running','finished','cancelled') |
| counts | jsonb NULL | |
| requested_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, finished_at | timestamptz | |

### 7.5 Columns used on other tables

- `question_import_batches.format` gains `'moodle_backup'` and `question_import_batches.moodle_import_id bigint NULL FK moodle_imports(id) ON DELETE SET NULL` (spec 031).
- `course_member_sources.source_ref = 'moodle-import:{id}'` (spec 003, no schema change).
- `courses.copied_from_id` stays NULL; the link to the import is `moodle_imports.target_course_id`.

### 7.6 Code structure

- Actions: `StartMoodleUpload`, `AppendUploadChunk`, `RequestMoodleImport`, `InspectMoodlePackage` (job), `RunMoodleDryRun` (job), `RunMoodleImport` (job), `CancelMoodleImport`, `ImportMoodleUserData` (job), `ExpireMoodleImports` and `CleanupImportTempDirs` (scheduled), `RunMoodleImportBatch` (CLI command `kani:moodle-import:batch`).
- Readers (pure, unit-tested without DB): `MbzContainer` (`TarGzStream`, `ZipStream`, limit guard), `MoodleBackupManifest`, `MoodleFilesIndex`, `MoodleSectionReader`, `MoodleActivityReader` per modulename (`PageReader`, `ResourceReader`, `UrlReader`, `LabelReader`, `FolderReader`, `BookReader`, `AssignReader`, `QuizReader`, `ForumReader`, `UnsupportedModuleReader`), `MoodleBackupQuestionReader`, `MoodleGradebookReader`, `AvailabilityJsonMapper`, `EncodedLinkDecoder`, `PluginfileResolver`, `SafePhpUnserializer`.
- Writers implement spec 012 interfaces (`ContentTypeHandler::importFromMoodle(DTO, Section, CopyContext)`), so each activity spec owns its mapping.
- DTOs: `MoodleManifestData`, `MoodleImportOptionsData`, `MoodleActivityData` (one per type), `ImportReportLineData`.
- Pest: fixture packages built by a test helper from small XML trees (no real student data), plus 5 anonymised real packages (Moodle 3.9, 3.11, 4.1, 4.5, 5.0) collected with consent; golden reports; zip bomb, tar path traversal, symlink entry, XXE and billion-laughs packages that MUST be rejected; dry run vs import report equality test.

## 8. Events, notifications and audit

| Domain event | When | Notification | Audit key |
| --- | --- | --- | --- |
| `MoodleImportRequested` | Import pressed | none | `course.moodle_import_requested` (job, package SHA-256, release, options) |
| `MoodleImportSucceeded` | commit | in-app + email to requester: "Moodle import finished: {n} items, {m} need attention" (type `course.import_finished`) | `course.moodle_imported` (counts, release, SHA-256) |
| `MoodleImportFailed` | rollback or refusal | in-app + email to requester with reason (type `course.import_failed`) | `course.moodle_import_failed` (error code) |
| `MoodleUserDataImported` | user-data commit | in-app to requester | `course.moodle_user_data_imported` (matched, created, skipped, enrolments, grade entries) |
| `MoodleImportBatchFinished` | all children ended | in-app + email to site_admin | `site.moodle_import_batch_finished` |
| `CourseCreated` | new-course mode | none | via spec 010 |

Imported items MUST NOT trigger "new content" notifications (spec 011 FR-062), and imported grades MUST NOT trigger "grade released" notifications. Grade values imported under FR-083 MUST be written to `grade_events` with `source = 'import'` (spec 040) so they are in the hash chain.

## 9. Interface notes

- Entry: empty course card "Start from a previous term" (spec 012) gets a second button "Import a Moodle backup (.mbz)". Course menu: "Import from Moodle". Administration > Courses > "New course from Moodle backup" and "Bulk Moodle migration".
- Step 1 Upload: drop zone, accepted `.mbz` and `.zip`, progress per chunk, resumes after a network drop (common on regional connections); shows "Checking the file..." while inspecting.
- Step 2 Review: source card (names, release, date), counts table with badges Supported / Converted / Not supported (text plus icon, not colour alone), warnings (user data present, no files, newer Moodle).
- Step 3 Options: collapsible section tree with checkboxes; date mode with the spec 012 offset sentence and preview of 5 dated items; switches for placeholders, unused questions, gradebook, completion, restrictions, groups; site_admin-only "Student data" panel with match preview.
- Step 4 Dry run result: summary numbers, then the report tabs; buttons "Change options" and "Import now".
- During import: course banner with phase name and percentage; editing disabled.
- Report: tabs Summary, Needs attention, Not imported, Converted, Links to old site; each row links to the Kani item; filter by section and type; "Download XLSX".
- Classic style: wizard in the main column with the step list in the sidebar. Modern style: full-width stepper with cards.
- Phone: upload works from a phone browser, but the options and report pages show "Best viewed on a larger screen" without blocking.
- RTL: tree indentation and step order use logical properties; Moodle titles in Arabic script are shown as-is; dates and counts in Western digits; all messages in the 5 locales (kmr-Arab, kmr, ckb, ar, en).

## 10. Performance and Octane notes

- The package is never loaded in memory: tar and zip are read as streams; XML with XMLReader one element at a time; worker memory limit 512 MB.
- `files.xml` of large courses (100,000 records) is indexed into a temporary SQLite or PostgreSQL `UNLOGGED` table in the job (not PHP arrays) keyed by (contextid, component, filearea, itemid).
- Blob staging runs with 4 parallel streams per job and dedupes by SHA-256 before writing (one existence query per batch of 500 hashes).
- Database writes are set-based as in spec 012 (multi-row inserts with `RETURNING`, HTML rewrite in batches of 200 with `UPDATE ... FROM (VALUES ...)`). Target: a 300-item, 2,000-file, 1,500-question, 1 GB course imports in under 10 minutes on the reference server.
- Jobs run on the dedicated `imports` queue (Horizon supervisor with `maxProcesses = moodle_import.max_concurrent_jobs`), never the `exams` queue; during an exam window configured in spec 061 maintenance rules, new imports wait (`queued`) rather than start.
- Status polling: `GET /imports/{uuid}/status`, one indexed query, cached 2 seconds in Redis.
- Octane: readers and maps live in the job's `CopyContext` instance; no statics (Moodle's `get_backup_information()` and `apply_date_offset()` use function-level static caches keyed by restore id, which would leak between jobs in a long-running worker).

## 11. Edge cases

- Package uploaded with extension `.zip` but it is tar.gz: accepted by magic bytes.
- Tar entry `../../etc/passwd` or `/var/www/x`: entry refused, job fails `archive_limits` (path rule) with the entry name in the error.
- Tar contains a symlink `files/ab/ab12... -> /etc/passwd`: skipped (FR-011); the file is then missing and reported.
- 30 KB package that expands to 50 GB: stopped at the ratio or total limit within the first entries; temp directory deleted.
- `moodle_backup.xml` with a DOCTYPE: refused `xml_unsafe`.
- Backup made by Moodle 2.9: refused with the "restore in 3.9 and back up again" message.
- Backup made on Moodle 5.4 (newer): confirmation required; unknown elements reported.
- Activity backup uploaded into the course flow: refused with "This file is a backup of one activity. Use Import activity (US-10)".
- Course with 2,300 activities: refused before import with "Select at most 2,000 items".
- Moodle `url` with `javascript:alert(1)`: placeholder, reported "Unsafe URL scheme".
- Page HTML with `<script>` or `onerror=`: removed by sanitising; report counts "HTML cleaned in 3 items".
- `resource` with display "popup": mapped to `auto` (spec 011 section 13).
- A file used in two areas with different names: one blob, two `files` rows with their own names.
- Duplicate file names in one folder after URL-decoding: second gets suffix " (2)".
- Section titles empty in Moodle: Kani `title` NULL (default "Section N" or week dates).
- Section 0 summary and Kani General summary both set (into-empty course from SIS has none): General keeps its own; Moodle text reported.
- Quiz whose questions all are unsupported: quiz imported hidden with 0 slots and "Needs attention".
- Question used by two quizzes: imported once (031 duplicate logic within the package).
- Same question bank entry in `questions.xml` twice (Moodle duplicates across contexts): deduplicated by `(old category, old entry id)`.
- Gradebook category depth 4: flattened per spec 040 section 13 with warning.
- Gradebook item with `calculation`: manual item, "formula not imported" (040).
- Availability with OR tree: item hidden, reported for manual review (013 section 13).
- Completion rule "on pass" for an item whose pass mark did not import: completion set to "on grade" with warning.
- Users included but teacher importing: user data ignored, report line "User data present but not imported (120 users)".
- Same student matched by email to an archived Kani user: treated as unmatched (archived users are not re-enrolled automatically), reported.
- Job worker killed mid-import: transaction rolled back by PostgreSQL; cleanup marks `failed (stuck)` after 90 minutes; temp dir removed after 24 hours; staged blobs without `files` rows removed by blob GC.
- Two teachers of the same course start imports at the same time: the course-row lock lets one queue; the other gets 409.
- Course deleted while its import is queued: job fails "Target course no longer exists".
- Backup date in the future (wrong server clock on old Moodle): shown as-is with a warning; no effect on logic.
- Source time zone differs (backup from a server set to UTC): the user picks "UTC" as source time zone; shifted times keep wall-clock in the chosen zone.

## 12. Out of scope (later than this spec)

| Item | Note |
| --- | --- |
| Exporting Kani courses as `.mbz` | Not planned; Kani-to-Kani uses spec 012 or a future Kani package format |
| Assignment submissions, quiz attempts, forum posts, logs, completion states, grade history | Not planned (attempt and post models differ; legal value of old logs is low); revisit if a university needs a full archive |
| SCORM, H5P, LTI, workshop, wiki, glossary, lesson, choice, feedback, database | Placeholders now; each future content-type spec adds its own reader |
| IMS Common Cartridge, Moodle 1.9, Blackboard, Canvas packages | Not planned |
| Badges, competencies, outcomes, blocks, filters, role overrides, enrolment methods | Not planned; counted in the report |
| Matching existing questions in the bank to avoid duplicates across imports | Later (031 fingerprint across batches) |
| Import into a course with content using merge (Moodle "merge into existing") | P3 append only (US-10) |
| Direct pull from a live Moodle over web services | Later idea; `.mbz` upload covers migration |

## 13. Moodle import mapping

This spec is the mapping for course backups. Summary of where each part is defined:

| `.mbz` part | Kani | Defined in |
| --- | --- | --- |
| `moodle_backup.xml` `information`, `contents`, `settings` | `moodle_imports` inspection fields and options | this spec FR-005 to FR-023 |
| `course/course.xml` | `courses` | 010 section 13, FR-040 |
| `sections/section_*/section.xml` | `course_sections` | 010 section 13, FR-041 to FR-043 |
| `activities/*/module.xml` | `content_items` shared fields, completion, availability | 011, 013, FR-045 |
| `activities/page_*/page.xml` and other resource types | content detail tables | 011 section 13, FR-044 |
| `activities/book_*/book.xml` | one Page | FR-046 |
| `activities/assign_*/assign.xml` | `assignments` | 020 mapping, FR-047 |
| `activities/quiz_*/quiz.xml` | `quizzes`, `quiz_slots` | 032, FR-054 to FR-057 |
| `activities/forum_*/forum.xml` | `discussion_boards` | 051, FR-048 |
| `questions.xml` | `question_categories`, `questions`, `question_versions` | 030 section 13, 031, FR-050 to FR-053 |
| `files.xml` + `files/xx/<sha1>` | `file_blobs` (SHA-256), `files` | 011, FR-016 to FR-018, FR-064 |
| `gradebook.xml`, `activities/*/grades.xml` | `grade_categories`, `grade_items`, `letter_schemes`; values only with FR-080 | 040 section 13, FR-060 |
| `completion.xml`, `course/completion.xml` | spec 114 criteria | 114 section 14 |
| `groups.xml` | `course_groups`, `course_groupings` (option) | 004, FR-063 |
| `users.xml`, `course/enrolments.xml`, `course/roles.xml` | `users` match, `course_members` (site_admin) | 001, 003, FR-080 to FR-085 |
| `scales.xml` | not imported; scale-graded items become points (020, 040) | |
| `outcomes.xml`, `badges.xml`, `course/competencies.xml`, `*/logs.xml`, `*/logstores.xml`, `*/blocks/*`, `*/filters.xml`, `*/comments.xml`, `*/calendar.xml`, `*/xapistate.xml`, `course/contentbank.xml`, `grade_history.xml` | counted only | FR-091 |

## 14. Open questions

| # | Question | Default guess |
| --- | --- | --- |
| Q1 | Can BadinanSoft obtain 5 anonymised real backups (Moodle 3.9 from Duhok, 4.x from Zakho or Cihan) as fixtures, with written consent? | Needed before build (guess: yes for content-only backups) |
| Q2 | Should teachers be allowed to import, or only org_managers (risk: teachers import old exams with answers visible)? | Teachers allowed; setting to turn off (guess) |
| Q3 | Is 2 GB the right default package limit for the pilot's hosting? Largest course backups at Duhok are unknown. | 2 GB (guess) |
| Q4 | Should books become one Page (simple) or one Page per chapter (closer to Moodle navigation)? | One Page (guess) |
| Q5 | Should the old-site links (FR-066) be rewritten to an archive URL if the university keeps a read-only Moodle? | Leave unchanged and report (guess) |
| Q6 | Is importing student enrolments and grades from old terms needed at all, or is the archive kept in the old Moodle or SIS? | Build last; ask the pilot registrar |
| Q7 | Which match key is reliable for students: Moodle `idnumber` = SIS student number at Duhok? | Yes (guess; verify on a sample) |
| Q8 | Should imports be blocked during exam weeks to protect the exam queue's server, or only deprioritised? | Deprioritised via the separate queue (guess) |
| Q9 | Should placeholders be on by default? Some teachers may find them noisy. | On; hidden from students (guess) |

## Changes needed in v1 specs

| Spec | Change |
| --- | --- |
| 002 | Add abilities `course.moodle_import`, `course.moodle_import_new_course`, `course.moodle_import_user_data`, `site.moodle_import_bulk`, `course.moodle_import_report_view` |
| 011 | Blob service must accept a pre-computed SHA-256 and a server-side source path (streaming from the extracted package) and expose blob garbage collection for unreferenced blobs older than 24 hours |
| 012 | Name the shared pipeline interfaces so a non-Kani source can drive them (`CopySource` with `KaniCourseSource` and `MoodlePackageSource`); the "one running job per course" check must cover `moodle_imports` too (FR-034) |
| 020, 032, 040, 051 | Their tables reference `activities(id)` while 011 defines `content_items`; align on one name before the importer is built. Each activity spec must provide `importFromMoodle` beside `copyInto` |
| 031 | `question_import_batches.format` CHECK adds `'moodle_backup'`; add `moodle_import_id`; expose `ParsedQuestion` creation from qtype plugin data (`MoodleBackupQuestionReader`) |
| 040 | Allow creating manual items named "{title} (not imported)" for grade items of non-imported modules, and accept `grade_events.source = 'import'` from this spec |
| 050 | Add notification types `course.import_finished`, `course.import_failed` (category `courses`) |
| 060 | Add audit keys `course.moodle_import_requested`, `course.moodle_imported`, `course.moodle_import_failed`, `course.moodle_user_data_imported`, `site.moodle_import_batch_finished` |
| 061 | Add the `moodle_import.*` settings (section 5.5) and the `imports` queue to the health page |
