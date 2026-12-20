# 02. Courses, sections, content, completion, access rules and files

## In short

- Moodle's course area is large but the part universities use every day is small: categories, a course page of sections, and a handful of content types (Page, File, Folder, URL, Text and media area).
- Kani v1 should cover that core plus four things the brief does not list but lecturers rely on every term: **copy a course into a new term**, **drag-and-drop file upload**, **date-based access rules**, and **simple activity completion (ticks and progress)**.
- Most of the rest (Book, IMS packages, content bank, H5P, repositories, tags, custom fields, 14 text filters, course requests, social and single-activity formats) is **later** or **never**.
- Biggest hidden cost: the rich-text editor and file handling. Moodle spends thousands of lines on draft areas, embedded files and filters. Kani needs a clean equivalent from day 1 because every content type uses it.
- Source checked: Moodle 5.3.2 (Build 20261207), `public/version.php`.

Verdict key: **v1** = in the first release, **later** = after v1, **never** = do not build.

---

## 1. Course categories

**What it does.** A tree of folders that holds courses (for a university: College > Department > Stage, or Year > Semester). Admins and category managers create, move, hide and sort categories; each category has its own permissions context, so a "Dean" role can be given at the College level.

**Who uses it.** Admin, category manager (e.g. a department head). Students only see it in the course catalogue.

**Important options.**
- Name, ID number (for SIS matching), description, parent, visibility, forced theme.
- Sort courses alphabetically / by short name / by ID number in bulk.
- Move courses between categories in bulk; delete a category (move or delete its contents).
- Category-level role assignment (e.g. "Manager" for one College).

**Where.** `public/course/management.php`, `public/course/editcategory.php`, `public/course/classes/management/`, `public/course/classes/category.php` (`core_course_category`).

**Kani verdict: v1.** Universities organise everything by College/Department; SIS sync needs a place to put courses. Build it as a simple tree with category-scoped roles. Fed by SIS sync in most installs.

## 2. Course catalogue and search

**What it does.** "All courses" page that browses categories and lists courses with summary, teachers, course image and custom fields; a course search box (full name, short name, summary, ID number).

**Who uses it.** Everyone; mostly students looking for a course to self-enrol in, and staff finding a course.

**Where.** `public/course/index.php`, `public/course/search.php`, `public/course/renderer.php`.

**Kani verdict: v1 (simple).** Staff need search; students mostly reach courses from the dashboard because SIS enrols them. A searchable list per category is enough.

## 3. Create and edit a course (course settings)

**What it does.** Form to create a course and change its settings. Used by admins, or by teachers with permission.

**Important options** (`public/course/edit_form.php`):

| Setting | What it changes | Kani |
| --- | --- | --- |
| Full name, short name, category, ID number | Identity; short name and ID number are unique and used by SIS and imports | v1 |
| Visibility (show / hide) | Hidden courses are invisible to students | v1 |
| Start date, end date | Drives the dashboard's "in progress / past / future" grouping, weekly section dates, reports | v1 |
| Relative dates mode | Activity dates shown relative to each student's enrolment start (self-paced) | never (universities run on fixed terms) |
| Summary + course image ("overview files") | Shown in catalogue and dashboard cards | v1 |
| Course format + format options | See section 5 | v1 (one format) |
| Force language, force theme, force calendar type | Per-course language/theme/calendar (e.g. Hijri, Persian) | later (force language is useful for English-taught programmes) |
| Number of announcements | How many items the course Announcements forum shows | v1 (tie to Announcements) |
| Show gradebook to students, Show activity reports, Show activity dates | Student visibility toggles | v1 (grades, dates); reports later |
| Maximum upload size | Caps every upload in the course | v1 |
| Legacy course files | Pre-2.0 file store; off by default | never |
| Download course content | Lets students download a zip of course materials | later |
| PDF export font | Font for generated PDFs | later |
| Enable completion tracking, Show completion conditions | See section 10 | v1 (simple) |
| Group mode, force group mode, default grouping | Course-wide group defaults (covered by the groups area) | v1 (groups area) |
| Tags | Course tags | later |
| Enable AI tools | Per-course switch for AI features | v1 with the AI helper (teacher approval stays mandatory) |
| Custom fields | Admin-defined extra fields (see section 18) | later |

**Where.** `public/course/edit.php`, `public/course/edit_form.php`, `public/course/lib.php` (`create_course`, `update_course`).

**Kani verdict: v1.** Keep about a dozen settings; drop the rest. In practice most courses are created by SIS sync, not by hand.

## 4. Course requests

**What it does.** A teacher without "create course" permission fills a form (name, summary, reason); an admin approves or rejects. Admin settings choose the default category and whether the requester can pick one.

**Where.** `public/course/request.php`, `public/course/pending.php`, `public/course/classes/course_request.php`; table `course_request`.

**Kani verdict: later.** SIS creates official courses. Requests matter only for non-SIS courses (training, workshops).

## 5. Course formats (page layout)

**What it does.** Decides how the course page is built from sections.

| Format | Behaviour | Kani |
| --- | --- | --- |
| Custom sections (`format_topics`, renamed from "Topics") | Named sections the teacher creates | **v1** (the only format) |
| Weekly (`format_weeks`) | Sections dated by week from course start; can auto-calculate end date; highlights the current week | **v1 as an option** on the same format: "show week dates" |
| Single activity (`format_singleactivity`) | The whole course is one activity (e.g. one quiz, one forum) | never |
| Social (`format_social`) | The course is one big forum | never |

**Shared format options** (stored in `course_format_options`):
- Hidden sections: show names only, or hide completely.
- Course layout: all sections on one page, or one section per page.
- Indentation allowed (site setting per format).
- Linear navigation: "Previous / Next activity" buttons on activity pages (new in 5.2/5.3, `public/course/format/classes/local/linearnavigationsettings.php`).
- Weekly: automatic end date.
- Maximum sections per course (site setting `moodlecourse/maxsections`, default 52).

**Where.** `public/course/format/`, base class `public/course/format/classes/base.php`, reactive editor `public/course/format/amd/`.

**Community signal (from general knowledge, not verified here):** third-party formats such as Tiles, Grid and Onetopic are among the most installed Moodle plugins, because the default page is a long scroll. Kani's "Modern" style (cards) answers the same need without a format plugin system.

**Kani verdict: v1, one format** with options: weekly dates on/off, one-page vs one-section-per-page, hidden-section behaviour. No format plugin API in v1 (the brief excludes a plugin system).

## 6. Sections

**What it does.** The course page is a list of sections; each holds an ordered list of activities and resources. Section 0 ("General") is always at the top.

**Teacher actions.**
- Add, rename, move (drag), duplicate, delete a section; add many at once.
- Hide/show a section; restrict access to a section (section 11 rules apply to the whole section).
- Highlight a section (marker, "current").
- Section summary/description (rich text). Since 5.2 delegated sections (subsections) have no description.
- Permalink to a section; a section page that shows only that section.

**Where.** `public/course/section.php`, `public/course/editsection.php`, `public/course/format/classes/local/sectionactions.php`.

**Kani verdict: v1.** Core of course building. Keep: add, rename, reorder, hide, summary, date restriction, highlight.

## 7. Subsections (nested sections)

**What it does.** Since 4.5 a teacher can add a "Subsection" inside a section: a collapsible group of activities. Only **one level** of nesting: a subsection cannot contain another (`public/mod/subsection/classes/permission.php`, `can_add_subsection` refuses delegated sections). It is implemented as an activity (`mod_subsection`) whose instance owns a hidden "delegated" section (`course_sections.component = 'mod_subsection'`, `itemid = subsection.id`).

**Where.** `public/mod/subsection/`, `public/course/format/classes/sectiondelegate*.php`.

**Kani verdict: later, but design the schema for it now.** Lecturers want "Week 3 > Lecture / Lab / Homework" grouping. Kani's schema below supports one level without a fake activity.

## 8. Editing the course page

**What it does.** "Edit mode" toggle turns the course page into an editor.

**Features.**
- Activity chooser: modal with search, categories (by "purpose": assessment, collaboration, content, communication...), **starred** activities per user, **recommended** activities set by admin, help text per type (`modulename_summary`, `modulename_tip` strings since 5.2). Admin can disable items (5.3).
- Drag and drop to reorder activities and sections; keyboard move dialog.
- **Drag a file from the desktop onto a section** to create a File resource (or Folder for zips, or Text and media area for images) (`public/course/dndupload.php`, `dnduploadlib.php`).
- Inline rename of activities; indent left/right; hide/show; "available but not shown on course page" (stealth).
- Duplicate activity; move to another section; delete (goes to recycle bin if enabled).
- **Bulk edit** (4.2+): select many activities or sections, then move, hide/show, duplicate, delete, or set availability in one action (`lang/en/courseformat.php` "Bulk actions").
- Group mode per activity, assign roles locally, edit settings, "Show description on course page".
- Undo is not available; the recycle bin is the safety net.

**Where.** `public/course/format/amd/src/local/`, `public/course/classes/local/entity/content_item.php`, `public/course/recommendations.php`.

**Kani verdict: v1** for chooser (simple), drag reorder, desktop drag-and-drop upload, hide/show, duplicate, delete with restore, bulk move/hide/delete. **Later:** recommendations, starred types, indentation, stealth mode.

## 9. Content types (resources)

Every activity and resource shares common settings ("standard module elements", `public/course/moodleform_mod.php`): name, description (+ "show on course page"), visibility, ID number (for grade formulas), forced language, group mode/grouping, access restrictions, completion conditions, tags, "include in course download", "send content change notification", AI tools on/off.

### 9.1 Page (`public/mod/page/`)

A web page written in the editor (text, images, embedded video, maths). Options: show name, show description, show last-modified date, display mode (embed / popup), popup size, print button. Completion on view.

**Kani: v1.** The main way lecturers publish notes.

### 9.2 File (`public/mod/resource/`, renamed "File" in the UI)

One file (or a main file plus helper files, e.g. HTML with images). Options:
- Display: automatic, embed (PDF/video/image inline), force download, open, in popup, in frame, new window (`RESOURCELIB_DISPLAY_*` in `public/lib/resourcelib.php`).
- Show size, type, upload/modified date under the link.
- Filter file content (run text filters on HTML/text files).
- Completion on view.

**Kani: v1.** By far the most used content type in regional universities (lecture PDFs and slides). Kani should preview PDF, images, audio, video inline and download everything else. Drop popups and frames.

### 9.3 Folder (`public/mod/folder/`)

A set of files and subfolders. Options: display on a separate page or **inline on the course page**, show subfolders expanded, show "Download folder" (zip) button, force download, site max zip size. Teachers can upload a zip and unzip it.

**Kani: v1.** Cheap once File exists; lecturers upload many lab sheets at once.

### 9.4 URL (`public/mod/url/`)

A link to an external site. Options: display (auto/embed/open/popup/new window), URL parameters (pass user or course data such as user ID, name, course ID into the query string; admin can enable variables and a "secret phrase").

**Kani: v1 without URL variables.** Detect YouTube/Vimeo links and embed them (brief's "YouTube embeds"). Variables leak personal data in URLs; skip.

### 9.5 Text and media area (`public/mod/label/`, formerly "Label")

Text, images or video shown directly on the course page between other items. Used for headings, instructions and embedded videos. Renamed "Text and media area" in recent versions (`mod/label/lang/en/label.php`).

**Kani: v1.** Needed for course-page structure. Store as a content item with rich text.

### 9.6 Book (`public/mod/book/`)

Multi-chapter document with one level of sub-chapters, table of contents, numbering style (none/numbers/bullets/indented), navigation style, custom chapter titles. Sub-tools: print book/chapter, import HTML files as chapters, export as IMS content package (`public/mod/book/tool/`).

**Kani: later.** Useful for structured lecture notes, but Page + sections cover v1.

### 9.7 IMS content package (`public/mod/imscp/`)

Shows a zipped IMS CP (exported from authoring tools) with its own table of contents; can keep previous package versions.

**Kani: never.** Rare in the region; same family as SCORM which the brief excludes.

### 9.8 YouTube and media embeds

Not a separate type in Moodle. Videos are embedded through the editor's "Insert media" button or by pasting a link; the **media plugins filter** (`public/filter/mediaplugin/`) turns links into players using `public/media/player/` (YouTube, Vimeo, VideoJS, HTML5 audio/video).

**Kani: v1.** Brief lists YouTube embeds. Build: paste a YouTube link in the editor or as a "Video" item, render a privacy-enhanced embed (`youtube-nocookie.com`); uploaded MP4/MP3 play in native HTML5 players. No filter engine needed; do it at render time in React.

## 10. Activity and course completion

### 10.1 Activity completion

**What it does.** A tick next to each activity. Teacher chooses per activity:
- None, **manual** (student ticks it), or **automatic** with conditions: view, receive a grade, receive a passing grade, plus activity-specific rules (e.g. submit, post N times, finish quiz attempts).
- "Expect completed on" date (shows in the Timeline as a reminder).
- States: incomplete, complete, complete-pass, complete-fail (`COMPLETION_*` in `public/lib/completionlib.php`).
- Teachers can override a student's state; bulk edit completion settings across activities; **default completion per activity type** per course and site (`course_completion_defaults`).
- Students see a progress percentage on dashboard cards; teachers see the "Activity completion" report (`public/report/progress/`).

**Kani verdict: v1, small.** Manual tick + auto on view + auto on submit/grade for assignments and quizzes, and a progress bar. **CONFLICT WITH BRIEF:** the brief's v1 scope does not mention completion, but the dashboard progress bar, the "completion" access rule and teacher progress checks all depend on it; adding it later means migrating every content item. It is small if planned now.

### 10.2 Course completion

**What it does.** Rules for when the whole course counts as complete: activities done (all or any), other courses completed, date reached, enrolment duration, unenrolment, course grade at least X, manual completion by a role (e.g. "Teacher marks complete"), student self-completion. Aggregation all/any per criterion type. Records the completion date; triggers badges and certificates.

**Where.** `public/completion/`, `public/completion/criteria/`, `public/course/completion.php`, `public/report/completion/`, `public/blocks/completionstatus/`, `public/blocks/selfcompletion/`.

**Kani verdict: later.** Universities pass a course by grade in SIS, not by Moodle completion. Matters later for training-centre markets and certificates.

## 11. Access restrictions ("Restrict access", availability)

**What it does.** Show or hide an activity or a whole section until conditions are met. Conditions can be combined with AND / OR, negated ("must not"), and nested in groups. For each condition the teacher chooses whether students who do not meet it see it greyed out with an explanation, or do not see it at all.

| Condition | Plugin | Typical use | Kani |
| --- | --- | --- | --- |
| Date from / until | `public/availability/condition/date/` | Release lecture notes weekly; close a page after the exam | **v1** |
| Activity completion | `.../completion/` | "Do Quiz 1 before Lab 2" | later (needs completion; v1 can store it) |
| Grade (min/max % on a grade item) | `.../grade/` | Unlock remedial material for low scores | later |
| Group | `.../group/` | Material for one lab group or one language stream | **v1** (common for split classes) |
| Grouping | `.../grouping/` | Same, for sets of groups | later |
| User profile field (e.g. department = X) | `.../profile/` | Rare in universities | never |

Rules are stored as a JSON tree in `course_modules.availability` and `course_sections.availability` (format in the database file). Admin can enable/disable condition types (`public/admin/tool/availabilityconditions/`).

**Kani verdict: v1 for "available from / until" dates and group restriction**, stored as plain columns and a join table; full AND/OR rule builder later. Universities use date release heavily.

## 12. Course page for students

- Course index (left drawer) listing sections and activities with completion ticks; collapsible sections; "jump to" section.
- Previous/next activity buttons (linear navigation).
- **Course activities overview page** (5.0+, `public/course/overview.php`): one table per activity type showing due dates, submission status, grades, and for teachers "needs grading" counts.
- Restricted items show their unlock conditions.
- "Recent activity" (what changed since last visit) (`public/course/recent.php`, block `recent_activity`).

**Kani verdict: v1** for the course index, completion ticks and previous/next. **Later:** overview page (the brief's grading queue covers the teacher half), recent activity.

## 13. Dashboard, My courses and starred courses

**What it does.**
- **My courses** page (`public/my/courses.php`) with the Course overview block (`public/blocks/myoverview/`): cards/list/summary views, filter in progress / future / past / starred / hidden / all, sort by name or last accessed, progress bar per course, hide a course from your own list.
- **Starred courses** ("favourites", `favourite` table, component `core_course`).
- **Dashboard** (`public/my/index.php`): user-customisable page of blocks; default blocks Timeline (upcoming deadlines), Calendar, Recently accessed courses, Recently accessed items. Admin can reset everyone's dashboard. `my_pages` stores each user's copy.

**Kani verdict: v1** for My courses (in progress/past/future, starred, hide, progress), upcoming deadlines and recently accessed. **Never** for user-customisable block dashboards; Kani has fixed, well-designed pages in two styles.

## 14. Recycle bin

**What it does.** Deleted activities go to a course recycle bin; deleted courses go to a category recycle bin. Items can be restored for a set time (admin setting, default 7 days for activities), then purged by a scheduled task. Implemented as a backup of the item, restored on demand (`public/admin/tool/recyclebin/`).

**Kani verdict: v1** as soft delete (`deleted_at`) with a restore button and a purge job after N days. Much cheaper than Moodle's backup-based approach, and lecturers delete things by mistake.

## 15. Course reuse: copy, import, reset, backup

| Feature | What it does | Where | Kani |
| --- | --- | --- | --- |
| Course copy | Make a new course from an existing one, with or without user data, as a background job | `public/backup/copy.php` | **v1** |
| Import | Bring selected sections/activities from another course into this one | `public/backup/import.php` | **v1** (same engine as copy) |
| Reset | Empty a course of user data (submissions, grades, forum posts, groups, completion, events...) to reuse it next term; dozens of checkboxes (`public/course/reset_form.php`) | `public/course/reset.php` | later (prefer a fresh course per term) |
| Backup / restore (.mbz) | Full course archive | `public/backup/` | later, per brief (".mbz later") |
| Bulk course upload (CSV) | Create/update courses from CSV (`public/admin/tool/uploadcourse/`) | | later (SIS sync replaces it) |

**CONFLICT WITH BRIEF:** course copy/import is not listed in v1, but every semester each lecturer rebuilds the same course for a new SIS course instance. Without "copy from last term" the pilot will fail its "teacher builds a course without help" gate in the second term. It is a structured copy of sections, content items and files inside one database, so it is moderate work if the schema is clean.

## 16. Files and the file picker

**What it does.**
- One file system for everything: every file belongs to a context, a component, a file area and an item (e.g. "assignment submission 77 of user X"). Identical files are stored once (content-addressed by SHA-1) (`public/lib/filestorage/`).
- **Draft areas:** while a form is open, uploads go to a temporary per-user draft area; on save they are copied into the real area. Stale drafts are purged after 4 days (`file_storage.php` line ~2264).
- **Embedded files in rich text** are stored with the text and referenced as `@@PLUGINFILE@@/name.png`, rewritten to real URLs on display (`public/lib/filelib.php`).
- **File picker / file manager** widgets: upload, drag-and-drop, choose from repositories, recent files, private files; rename, move, unzip, set author and licence.
- Per-site, per-course and per-activity maximum upload sizes; accepted file types per field (`public/admin/tool/filetypes/` manages MIME types).
- **Private files** for each user (block `private_files`), with quota.
- **Licences** per file (`license` table, `public/admin/tool/licensemanager/`).
- **Antivirus** scanning on upload (ClamAV plugin, `public/lib/antivirus/`), quarantine and an "infected files" report (`infected_files`).
- **Document conversion** (e.g. DOCX to PDF for assignment annotation) via converters (`file_conversion`).
- File serving through `pluginfile.php` with a permission callback per component.

**Kani verdict.**
- **v1:** content-addressed storage on Laravel disks (local or S3-compatible, per brief one bucket per university), upload with progress, temporary uploads, max sizes, allowed types, inline previews, signed URLs, embedded images in rich text.
- **Later:** private files, licences, document conversion (needed when annotated PDF grading arrives), antivirus (recommend optional ClamAV early: students upload files that teachers open).
- **Never:** legacy course files, file references/aliases to repositories.

## 17. Repositories (where the file picker can pull files from)

Core ships: Upload, Server files, Recent files, Private files, Content bank, Embedded files, URL downloader, Wikimedia, YouTube search, Flickr, Dropbox, Google Drive, OneDrive, Nextcloud, WebDAV, S3, Equella, MERLOT, File system (`public/repository/`). Repositories can create **aliases/shortcuts** that stay synced with the source (`files_reference`).

**Kani verdict: later for Google Drive / OneDrive import** (many lecturers keep slides there); **never** for the rest. No aliases: always copy the file in.

## 18. Course custom fields

**What it does.** Admin defines extra course fields grouped in categories: text, textarea, checkbox, date, number, select (`public/customfield/field/`). Per field: required, unique, locked (only admins edit), visible to everyone/teachers/nobody. Shown on course cards and usable as dashboard filters and in reports. Same framework is reused for other areas (cohorts, groups, SQL reports).

**Kani verdict: later.** For v1, put the fields universities actually need (SIS code, academic year, term, credits, language of instruction) as **real columns** on `courses`/`academic_terms`, fed by SIS.

## 19. Tags

**What it does.** Free or "standard" tags on courses, activities, questions, users, blog posts; tag collections, tag pages, tag cloud block, related tags, flagging inappropriate tags (`public/tag/`).

**Kani verdict: later** (question bank tags belong to the quiz area and may be needed earlier there). Course and activity tags are rarely used in universities.

## 20. Text editor (TinyMCE)

**What it does.** TinyMCE 7 with Moodle plugins: accessibility checker, AI placement (generate text/image), autosave (server-side drafts, `tiny_autosave` table), equation editor (TeX), Insert H5P, HTML source view, link (to files and course content), insert media (image/audio/video with alt text), no-auto-link, RecordRTC (record audio/video in the browser), TinyMCE Premium (paid add-ons) (`public/lib/editor/tiny/plugins/`). Plain textarea editor as fallback.

**Kani verdict: v1, but a different editor.** Recommend TipTap/ProseMirror or Lexical in React with: RTL and mixed-direction paragraphs, headings, lists, tables, links, images (uploaded), YouTube embed, maths (KaTeX), code blocks, paste from Word cleanup, client autosave. **Later:** audio/video recording, accessibility checker, AI "draft this" (teacher approves). The editor is shared by Page, Text area, assignments, quizzes and forums, so it is a v1 foundation item.

## 21. Text filters

Filters rewrite text at display time, per context, cached in `cache_filters`; each can be on/off per site, course or activity (`filter_active`, `filter_config`).

| Filter | Does | Kani |
| --- | --- | --- |
| Multi-language content (`multilang`) | Shows the `<span lang="ku">` block that matches the user's language | later (better: translated fields; see note) |
| MathJax (`mathjaxloader`) | Renders TeX/MathML | **v1 as KaTeX at render time** |
| TeX notation, Algebra notation (`tex`, `algebra`) | Server-side images for maths | never |
| Media plugins (`mediaplugin`) | Turns media links into players | v1 (as an editor node, not a filter) |
| Convert URLs into links (`urltolink`) | Auto-links URLs | v1 (editor autolink) |
| Activity names auto-linking (`activitynames`) | Links any text matching an activity name | never (surprising, slow) |
| Glossary auto-linking, Database auto-linking (`glossary`, `data`) | Links glossary/db entries | never |
| Display H5P (`displayh5p`) | Embeds H5P | never in v1 (brief) |
| Email protection (`emailprotect`) | Obfuscates emails | never |
| Emoticon to image (`emoticon`) | Smileys | never |
| Code highlighter (`codehighlighter`) | Syntax highlight | later (CS departments) |

**CONFLICT WITH BRIEF (minor):** maths rendering is not in the brief, but the quiz scope (numeric questions) and science/engineering courses need it from day 1. KaTeX in the editor and renderer is a small task if done early.

Note on multilang: Kani's interface has 5 locales, but course content is written by one lecturer in one language. Do not build a filter engine; if bilingual content is needed later, store per-locale variants of a field.

## 22. Content bank and H5P

**What it does.** A per-course / per-category / site store of reusable H5P content, created in the browser or uploaded, with visibility public/unlisted (`public/contentbank/`, only content type `h5p`). H5P core with library management (`public/h5p/`), H5P activity with attempts tracking (`public/mod/h5pactivity/`).

**Kani verdict: never in v1** (brief: "Not in version 1: H5P"). Revisit later; it is a large subsystem (5 tables, library updates, xAPI tracking).

## 23. Other small course features

| Feature | Where | Kani |
| --- | --- | --- |
| Switch role to ... (teacher previews as student) | `public/course/switchrole.php` | **v1** ("View as student") |
| Download course content (zip) | `public/course/downloadcontent.php` | later |
| Course participation / outline / log reports | `public/report/outline/`, `public/report/participation/`, `public/report/log/` | later (another area) |
| Learning outcomes page (5.3, grade outcomes) | `public/course/learningoutcomes.php` | never in v1 (competencies excluded) |
| Course content change notifications ("send notification" checkbox) | `moodleform_mod.php` `coursecontentnotification` | **v1** (fits brief's notifications) |
| Recently accessed items | `block_recentlyaccesseditems` | v1 (dashboard) |
| Course end-date automatic from weeks | `format_weeks` | v1 (if weekly option) |
| Accessibility toolkit (Brickfield) | `public/admin/tool/brickfield/` | later |
| Publish course to a hub | `course_published` | never (legacy) |

---

## Summary table

| Feature | Verdict | Note |
| --- | --- | --- |
| Course categories tree | v1 | College > Department; category-scoped roles; SIS-fed |
| Course catalogue and search | v1 | Simple list + search |
| Course settings | v1 | About a dozen settings; SIS creates most courses |
| Relative dates | never | Fixed university terms |
| Force language / theme / calendar per course | later | Force language useful for English-taught programmes |
| Course requests | later | Non-SIS courses only |
| Format: custom sections (+ weekly dates option) | v1 | One format, options instead of plugins |
| Formats: single activity, social | never | Not used in universities |
| Sections (add, order, hide, highlight, summary) | v1 | Core |
| Subsections (one level) | later | Schema ready in v1 |
| Activity chooser | v1 | Simple; no recommendations/starring yet |
| Drag-and-drop reorder | v1 | |
| Drag files from desktop to create items | v1 | Big time saver for lecturers |
| Bulk edit (move, hide, delete) | v1 | |
| Indentation, stealth activities | later | |
| Page | v1 | |
| File | v1 | Inline PDF/image/video preview |
| Folder (incl. inline display, zip download) | v1 | |
| URL (no variables) | v1 | Auto-embed YouTube |
| Text and media area (label) | v1 | |
| YouTube / media embeds | v1 | Render-time, privacy-enhanced embed |
| Book | later | |
| IMS content package | never | SCORM family |
| Activity completion (manual, view, submit/grade) + progress | v1 (small) | CONFLICT WITH BRIEF: not listed, but needed for progress and rules |
| Course completion criteria | later | Universities pass via SIS grade |
| Restrict access: dates | v1 | Weekly release is common |
| Restrict access: group | v1 | Split lab/language groups |
| Restrict access: completion, grade, grouping, AND/OR tree | later | |
| Restrict access: profile field | never | |
| Course index, prev/next navigation | v1 | |
| Activities overview page | later | Grading queue covers teachers |
| My courses (in progress/past/future, starred, hide, progress) | v1 | |
| Customisable block dashboard | never | Fixed designed pages |
| Recycle bin | v1 | Soft delete + purge job |
| Course copy and import from another course | v1 | CONFLICT WITH BRIEF: needed every term |
| Course reset | later | Prefer new course per term |
| .mbz backup/restore | later | Per brief |
| CSV course upload | later | SIS sync replaces it |
| File storage (dedupe, temp uploads, max size, types, signed URLs) | v1 | Foundation for all content |
| Private files, licences, conversion | later | |
| Antivirus scanning | later | Recommend optional ClamAV early |
| Repositories (Google Drive, OneDrive import) | later | Copy-in only, no aliases |
| Other repositories, file aliases | never | |
| Course custom fields | later | Use real columns for SIS fields |
| Tags (courses, activities) | later | |
| Rich text editor | v1 | New editor; RTL, images, YouTube, KaTeX |
| Editor audio/video recording, a11y checker | later | |
| Maths rendering | v1 | CONFLICT WITH BRIEF (minor): needed by quizzes and STEM |
| Multi-language filter | later | Per-locale fields if ever needed |
| Other text filters | never | |
| Content bank, H5P | never in v1 | Per brief |
| Switch role / view as student | v1 | |
| Content change notifications | v1 | Uses notifications area |
| Download course content zip | later | |
