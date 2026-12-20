# Content items, rich text and files

Spec ID: 011 | Status: Draft | Version scope: v1 | Depends on: 010 (courses and sections), 013 (completion and access rules), 002 (roles), 004 (groups), 060 (audit log), 050 (notifications), 051 (discussions), 030/032 (question bank, quiz)

## 1. Summary

Teachers fill sections with content items: Page (rich text), File, Folder, Link (URL), Text and media area (shown inline on the course page) and Video (YouTube embed). Assignments, quizzes and discussions are also content items, specified in their own specs; this spec defines the shared item table they hang from. It also defines the one rich-text editor (TipTap in React) used everywhere, maths with KaTeX, display of Moodle multilang blocks, and file handling: content-addressed storage with SHA-256 dedupe, temporary uploads instead of Moodle draft areas, drag-and-drop upload onto sections, size and type limits, safe serving through signed URLs.

## 2. Users and roles

| Role | What they do |
| --- | --- |
| teacher | Creates, edits, previews items; uploads files; drags files onto sections; sends "new content" notifications |
| assistant | Views all items including hidden; cannot create or edit content in v1 |
| student | Views visible and available items; downloads files; watches videos; previews PDFs |
| viewer | Like student, plus hidden items, read-only |
| org_manager, org_viewer | View items of courses in scope; org_manager can edit when acting in the course |
| site_admin | Sets site upload limits, allowed types, antivirus on/off, zip limits |

## 3. User stories

### US-1 Add a Page (P1)
As a teacher, I want to write a page of lecture notes with headings, images, tables and maths so that students read them in the browser.

Acceptance scenarios:
1. Given I am in edit mode in section 2, when I choose "Add content > Page", enter title "Week 2 notes" and body with a heading, a table and `\(E = mc^2\)`, and save, then the item appears at the end of section 2 and students see the page with the formula rendered by KaTeX.
2. Given I paste an image into the body, then it uploads with a progress indicator, is stored as an embedded file of the page, and the saved HTML contains `<img data-file-id="...">` (no absolute URL).
3. Given I submit an empty body, then I get "Page content is required".
4. Given the body contains `<script>alert(1)</script>` or `onerror=` attributes (pasted HTML), then they are removed on save; the stored HTML contains neither.
5. Given "Show last modified" is on (default), then the page shows "Last modified: 2027-03-02 14:05".

### US-2 Upload a File (P1)
As a teacher, I want to upload my lecture slides so that students can preview or download them.

Acceptance scenarios:
1. Given I add a File item and upload `Lecture_03_Trees.pdf` (4.2 MB), then the title defaults to "Lecture 03 Trees", the item shows "PDF, 4.2 MB", and students open it in an inline PDF viewer.
2. Given I upload `slides.pptx`, then display "auto" offers download (no inline preview in v1), with type and size shown.
3. Given the effective limit is 100 MB and I upload a 140 MB file, then the upload is refused before it starts (client check) and by the server (413) with "This file is 140 MB. The maximum for this course is 100 MB."
4. Given I upload a 0-byte file, then I get "This file is empty".
5. Given the same 4.2 MB PDF already exists anywhere in the university (same SHA-256), then no new bytes are stored; a new file record points to the existing blob.

### US-3 Drag and drop files onto a section (P1)
As a teacher, I want to drag files from my desktop onto a section so that I can publish a week's material in seconds.

Acceptance scenarios:
1. Given edit mode is on, when I drop 5 PDFs onto section 4, then 5 File items are created at the end of section 4 in the order dropped, each named from its filename (extension removed, underscores to spaces), each with its own progress bar.
2. Given I drop `lab-sheets.zip`, then I am asked "Unzip into a Folder" or "Add as a File"; choosing Folder creates a Folder item named "lab-sheets" with the unzipped contents.
3. Given I drop `diagram.png`, then I am asked "Add as a File" or "Show on course page (Text and media area)"; choosing the second creates a Text and media item with the image (alt text required before saving).
4. Given 1 of the 5 files exceeds the limit, then the other 4 are created and the failed one shows an error with its reason.
5. Given I am not in edit mode or I am a student, then dropping files does nothing.

### US-4 Folder of files (P1)
As a teacher, I want a folder of lab sheets with subfolders so that students find all files in one place and can download them as a ZIP.

Acceptance scenarios:
1. Given a Folder with 12 files in 2 subfolders, when a student opens it, then they see a tree (subfolders expanded by default) with name, size and date.
2. Given "Show on course page" is on, then the tree shows inline in the section.
3. Given "Download folder" is on and the total size is 180 MB (below the 500 MB zip limit), when a student clicks it, then a ZIP named `Lab sheets-20270302.zip` streams with the folder structure.
4. Given the total is 650 MB, then the download button is not shown.
5. Given I upload a ZIP containing `../../etc/passwd` or more than 1,000 entries, then the unzip is refused with a clear reason and nothing is created.

### US-5 Link to a website (P1)
As a teacher, I want to add a link to an external article so that students open it from the course.

Acceptance scenarios:
1. Given I enter `www.example.org/article`, then it is saved as `https://www.example.org/article`.
2. Given I enter `javascript:alert(1)` or `data:text/html,...`, then I get "Only http and https links are allowed".
3. Given I enter `https://youtu.be/dQw4w9WgXcQ?t=90`, then the form suggests "This is a YouTube video. Add it as a Video instead?" and converts on confirm.
4. Given display "new tab" (default), then the link opens in a new tab with `rel="noopener noreferrer"`.

### US-6 Embed a YouTube video (P1)
As a teacher, I want to embed a YouTube lecture so that students watch it inside the course.

Acceptance scenarios:
1. Given I add a Video item with `https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s`, then the item stores provider `youtube`, video id `dQw4w9WgXcQ`, start 90 seconds.
2. When a student opens it, then they first see a thumbnail and play button; only after tapping play is the iframe loaded from `https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=90&rel=0`.
3. Given `https://youtube.com/shorts/abc123DEF45` or `https://www.youtube.com/live/abc123DEF45`, then the video id `abc123DEF45` is extracted.
4. Given `https://example.com/video`, then I get "Paste a YouTube link (youtube.com or youtu.be)".
5. Given I paste a YouTube link alone on a line in the editor, then it becomes an embedded video block in the page.

### US-7 Text and media area (P1)
As a teacher, I want short text or an image between items so that I can label parts of a section ("Read before Thursday's lab").

Acceptance scenarios:
1. Given I add a Text and media area with body "Read before Thursday's lab", then students see the text inline on the course page with no link and no separate page.
2. Given the item has no title, then lists such as the recycle bin and audit log show the first 50 characters of its text followed by "...".
3. Given I choose completion for it, then only "manual" is offered (no "on view").

### US-8 Edit an item and notify students (P1)
As a teacher, I want to tell students when I add or change content so that they do not miss it.

Acceptance scenarios:
1. Given I save a new Page with "Notify students" ticked and the course and item are visible, then each active student who can see the item gets an in-app notification "New content in Data Structures: Week 2 notes" and push/email/WhatsApp per their preferences.
2. Given the item is available from 2027-03-05 08:00, then the notification is scheduled for 2027-03-05 08:00, not sent now.
3. Given the item is restricted to group "Lab A", then only Lab A members are notified.
4. Given I untick "Notify students" (the default for edits), then nobody is notified.

### US-9 Rich-text editor in Kurdish and Arabic (P1)
As a teacher writing in Sorani or Arabic, I want right-to-left paragraphs mixed with English code and formulas so that my notes read correctly.

Acceptance scenarios:
1. Given my interface locale is Sorani, then new paragraphs default to `dir="rtl"`; I can switch one paragraph to LTR with the direction button.
2. Given a paragraph mixes Sorani text and the formula `\(a^2 + b^2\)`, then the formula renders left-to-right, isolated, without reversing the surrounding text.
3. Given I paste content from Microsoft Word, then fonts, colours, `mso-` styles and empty spans are removed; headings, bold, italic, lists, tables and links are kept.
4. Given my browser crashes while editing, when I reopen the form, then I am offered "Restore unsaved changes from 2027-03-02 14:03?".

### US-10 Availability and visibility per item (P1)
As a teacher, I want to hide an item or release it on a date so that students see material at the right time. (Rules in spec 013; editor fields here.)

Acceptance scenarios:
1. Given I set "Available from 2027-03-05 08:00" on a Page, then before that time students see "Available from 5 March 08:00" greyed out (or nothing if "hide completely" is chosen).
2. Given I hide the item, then students do not see it regardless of dates.

### US-11 Moodle multilang content (P2)
As a teacher who imported Moodle courses, I want multilang blocks to show in the reader's language so that bilingual notes keep working.

Acceptance scenarios:
1. Given a Page body contains `<span lang="en" class="multilang">Trees</span><span lang="ar" class="multilang">الأشجار</span>` and the student's locale is Arabic, then only "الأشجار" is shown.
2. Given the student's locale is Sorani and no `ckb` block exists, then the fallback chain applies and, if nothing matches, the first block ("Trees") is shown.

## 4. Functional requirements

### 4.1 Shared content item

- **FR-001** Every item MUST be one row in `content_items` with `type` in (`page`, `file`, `folder`, `link`, `video`, `text`, `assignment`, `quiz`, `discussion`, `subsection`), plus exactly one detail row in the type's table whose primary key is the item id (class-table inheritance). `subsection` is reserved (not creatable in v1).
  - Moodle: `course_modules.module` + `course_modules.instance` point to a table chosen at runtime (`modules.name`), so no FK is possible (research database/02, problem 1). Kani differs: composite FK (`content_item_id`, `type`) pins each detail row to the right type.
- **FR-002** Shared fields: title (1 to 255 characters; optional only for `text`), description (optional sanitised rich text), `show_description` (show on course page), `is_visible`, availability dates and group restrictions (spec 013), completion settings (spec 013), `notify_on_save` is not stored (form field only).
  - Moodle: "standard module elements" in `public/course/moodleform_mod.php`; name max 1333 (`page/mod_form.php`: `maximumchars`, 1333).
- **FR-003** For `text` items without a title, the display name MUST be the item's plain text with HTML, file references and repeated whitespace removed, cut to 50 characters plus "...", or "Text and media area" if empty.
  - Moodle: `get_label_name()` in `public/mod/label/lib.php` with `LABEL_MAX_NAME_LENGTH = 50`.
- **FR-004** `text` items MUST render inline on the course page and have no view page; they MUST NOT offer completion "on view".
  - Moodle: `label_supports()` returns `FEATURE_NO_VIEW_LINK => true`, `FEATURE_COMPLETION_TRACKS_VIEWS => false`.
- **FR-005** Creating an item MUST append it to the end of the target section (or before a given item) inside one transaction that bumps `courses.structure_version` (spec 010 FR-038).
- **FR-006** Saving an item MUST reassign all temporary uploads referenced by the form (embedded images, files) to the item in the same transaction (FR-040).
- **FR-007** Each type MUST implement a `ContentTypeHandler` interface with: `validate`, `create`, `update`, `duplicate` (spec 010 FR-040), `copyInto` (spec 012), `viewMarksViewed` (whether opening the item counts as a view for completion), `supportsCompletion` (list of auto conditions), `searchableText`.

### 4.2 Page

- **FR-008** A Page MUST have a non-empty body (after sanitising, at least one text character, image, video or formula).
  - Moodle: `page/mod_form.php` adds a `required` rule on the editor.
- **FR-009** Page body MUST be stored as sanitised HTML (allowlist, FR-030) with a maximum of 2 MB of HTML (embedded files excluded).
  - Moodle: `page_get_editor_options()` sets `'noclean' => 1`, so teacher HTML (scripts included) is stored and served as-is, relying on the `RISK_XSS` capability. Kani differs: always sanitise; a compromised teacher account must not become stored XSS against 3,000 students.
- **FR-010** Page option `show_last_modified` MUST default to true and show the time of the last body or title change.
  - Moodle: `page/printlastmodified` default 1 (`page/settings.php`).
- **FR-011** Opening a Page view MUST count as "viewed" for completion (spec 013) and update "recently accessed".
  - Moodle: `page_view()` triggers `course_module_viewed` and calls `completion_info::set_module_viewed()`.
- **FR-012** Display modes popup and frame MUST NOT be offered; a Page always opens in the app.
  - Moodle: `RESOURCELIB_DISPLAY_POPUP`, `FRAME`, `NEW`, `OPEN` in `public/lib/resourcelib.php`. Kani differs: popups break on phones and PWAs.
- **FR-013** A print view (clean layout, `@media print`) SHOULD be available on every Page.

### 4.3 File

- **FR-014** A File item MUST have exactly one main file. Upload of a second file MUST replace the main file (the old file row is deleted when the item is saved).
  - Moodle: `resource` allows several files with one "main file" (sortorder 1, `resource_set_mainfile()`); additional files serve HTML packages. Kani differs: one file per item; use Folder for many files.
- **FR-015** File display MUST be one of `auto` (default), `preview`, `download`. Auto MUST resolve as: PDF, web images (jpeg, png, gif, webp), web video (mp4, webm) and web audio (mp3, m4a, ogg, wav) → preview; everything else → download.
  - Moodle: `resource_get_final_display_type()`: archives → download; `web_image`, `.htm`, `web_video`, `web_audio` → embed; else open. Kani differs: PDF is previewed inline (the most common lecture file in the region); HTML is never rendered inline (FR-046).
- **FR-016** The item MUST show file type and size on the course page; showing the upload date SHOULD be an option (default off).
  - Moodle: `resource/showtype` default 1, `showsize` default 0, `showdate` default 0. Kani shows size by default because students on mobile data need it.
- **FR-017** When the main file is uploaded and the title is empty, the title MUST default to the file name without extension, with `_` replaced by spaces.
  - Moodle: `dndupload_ajax_processor::display_name_from_file()`.
- **FR-018** Opening the preview or download of the main file MUST count as viewed for completion.
  - Moodle: `resource_view()` via `mod/resource/view.php`.

### 4.4 Folder

- **FR-019** A Folder MUST hold zero or more files with optional subfolder paths (`folder_path`, max depth 5, path segment max 100 characters); no directory rows are stored.
  - Moodle: `files` table stores a row with `filename = '.'` for every directory (research database/02, problem 11).
- **FR-020** Folder options: `display` (`page` default, or `inline` on course page), `show_expanded` (default true), `allow_zip_download` (default true).
  - Moodle: `FOLDER_DISPLAY_PAGE = 0`, `FOLDER_DISPLAY_INLINE = 1` (`mod/folder/lib.php`); `folder/showexpanded` default 1; `showdownloadfolder` default true; `forcedownload` default true.
- **FR-021** "Download folder" MUST be offered only when `allow_zip_download` is on, the folder total size is greater than 0 and at most `uploads.zip_download_max_bytes` (default 500 MB). The ZIP MUST be streamed (no temp file on disk), named `{title}-{YYYYMMDD}.zip` with a sanitised title, and preserve paths.
  - Moodle: `folder_archive_available()` checks `showdownloadfolder`, size > 0 and `folder/maxsizetodownload` (MB, empty = unlimited); `download_folder.php` streams with `archive_writer::get_stream_writer()`.
- **FR-022** Unzipping an uploaded ZIP into a Folder MUST reject: entries with absolute paths or `..` segments, symlinks, more than 1,000 entries, total uncompressed size above `uploads.unzip_max_bytes` (default 1 GB) or above 100 times the compressed size; it MUST skip `__MACOSX/` and `.DS_Store`; file names MUST be decoded as UTF-8 (falling back to CP437 and Windows-1256 for Arabic-script names).
  - Moodle: `folder_dndupload_handle()` uses `extract_to_storage(new zip_packer())`; no explicit entry-count or ratio limit found. Kani adds them (zip bombs, zip slip).
- **FR-023** Downloading a ZIP MUST NOT count as a view; opening the folder view MUST count as viewed.
  - Moodle: `folder_downloaded()` logs a separate event.

### 4.5 Link

- **FR-024** A Link MUST store a URL of at most 2,048 characters with scheme `http` or `https`. Input without a scheme MUST be prefixed with `https://`. Other schemes MUST be rejected.
  - Moodle: `url_fix_submitted_url()` prefixes `http://`; `mod_form::validation()` states "This is not a security validation!! Teachers are allowed to enter `javascript:alert(666)`". Kani differs: only http(s), since links are shown to every student.
- **FR-025** Link display MUST be `new_tab` (default) or `same_tab`; all external links MUST carry `rel="noopener noreferrer"`. URL variables (user id, name in query string) MUST NOT be supported.
  - Moodle: URL parameters and `url_get_variable_values()` in `mod/url/locallib.php`; display modes auto/embed/open/popup/new. Kani differs: variables leak personal data.
- **FR-026** When the URL matches the YouTube patterns (FR-028), the form SHOULD offer converting the item to a Video item.
- **FR-027** Clicking the link from Kani MUST go through `/items/{id}/open` (records the view for completion, then 302 to the URL).
  - Moodle: `url_view()` then redirect in `mod/url/view.php`.

### 4.6 Video (YouTube)

- **FR-028** The system MUST accept YouTube URLs with hosts `youtube.com`, `www.youtube.com`, `m.youtube.com`, `youtube-nocookie.com`, `www.youtube-nocookie.com`, `youtu.be`, and paths `/watch?v=ID`, `/embed/ID`, `/v/ID`, `/shorts/ID`, `/live/ID`, `youtu.be/ID`, where ID matches `^[A-Za-z0-9_-]{11}$`.
  - Moodle: `media_youtube_plugin::get_regex()` accepts `youtube(-nocookie).com/(watch?v=|v/)` and `(youtu|y2u).be/` with key `[a-z0-9\-_]+`; it misses `/shorts/`, `/embed/` and `/live/`. Kani differs: accepts the forms lecturers paste today.
- **FR-029** Start time MUST be read from `t` or `start` in seconds (`90`) or `XhYmZs` form (`1h2m3s`, `1m30s`) and stored as integer seconds.
  - Moodle: `media_youtube_plugin::get_start_time()`.
- **FR-030** Playback MUST use `https://www.youtube-nocookie.com/embed/{id}?start={s}&rel=0`, loaded only after the student taps the thumbnail (click-to-load), with the thumbnail from `https://i.ytimg.com/vi/{id}/hqdefault.jpg` proxied or loaded directly (site setting).
  - Moodle: embeds `youtube-nocookie.com/embed/` immediately via the media filter. Kani differs: click-to-load saves data (research: low bandwidth in the region).
- **FR-031** Video items MUST count as viewed when the student taps play (client posts a view) or opens the item page.
- **FR-032** Vimeo SHOULD be supported the same way (`vimeo.com/{digits}`, embed `player.vimeo.com/video/{id}?dnt=1`). (P2)

### 4.7 Rich-text editor

- **FR-033** All rich text in Kani (course and section summaries, item descriptions, Page, Text and media area, assignment instructions and online text, quiz question text and essay answers, discussion posts, announcements) MUST use one React editor component built on TipTap (ProseMirror).
  - Moodle: TinyMCE 7 with plugins under `public/lib/editor/tiny/plugins/` (accessibility checker, AI placement, autosave, equation, H5P, html, link, media, noautolink, premium, recordrtc). Kani differs: TipTap gives a JSON schema we control, RTL per block and a React-native API; TinyMCE is not React-first.
- **FR-034** v1 editor features: paragraphs and headings (H2 to H4), bold, italic, underline, strikethrough, superscript, subscript, bullet and numbered lists, blockquote, horizontal rule, links, tables (insert, add/delete row and column, header row), images (upload or paste; alt text prompt; width small/medium/full), YouTube block, inline and display maths, code inline and code block, per-block text direction (auto, RTL, LTR), alignment start/center/end (logical), undo/redo, paste cleanup, character count, HTML source view for teachers only (input still sanitised).
- **FR-035** The stored format MUST be sanitised HTML using an allowlist: tags `p h2 h3 h4 strong em u s sup sub ul ol li blockquote hr a img table thead tbody tr th td code pre span div br figure figcaption iframe` (iframe only with `src` on `https://www.youtube-nocookie.com/embed/` or `https://player.vimeo.com/video/` and generated by the video block); attributes `href` (http, https, mailto), `target`, `rel`, `dir`, `lang`, `class` (allowlisted values), `colspan`, `rowspan`, `alt`, `width` (from allowlist), `data-file-id`, `data-math`, `data-video-id`, `data-start`. Everything else MUST be removed server-side (symfony/html-sanitizer or equivalent) on every save, regardless of role.
  - Moodle: `clean_text()` / HTML Purifier unless `noclean` or trusted text; Page skips it (FR-009).
- **FR-036** Pasting from Word, Google Docs or web pages MUST strip inline styles, fonts, colours, `mso-*`, comments, `<o:p>`, empty spans and tracking images, and keep structure.
- **FR-037** The editor MUST autosave drafts in IndexedDB every 10 seconds of idle typing, keyed by (user id, form key, entity id or "new"); on reopening it MUST offer restore when the draft is newer than the stored value; drafts MUST be deleted on successful save and after 7 days.
  - Moodle: `tiny_autosave` table server-side; drafts older than 4 days are stale (`autosave_manager`, `4 * DAYSECS`). Kani differs: client-side for content (no write load on the server); quiz essays use server autosave (spec 033).
- **FR-038** New blocks MUST default to `dir="rtl"` when the author's locale is Badini, Sorani or Arabic, and `dir="ltr"` for Kurmanji and English; `dir="auto"` MUST be available.
- **FR-039** AI drafting inside the editor is out of scope for this spec (AI helper spec); if present, its output MUST be inserted as a suggestion the teacher accepts.

### 4.8 Files: uploads and storage

- **FR-040** Uploads MUST create a temporary `files` row owned by the uploader (`temp_owner_id`, `purpose = 'temporary'`, `expires_at = now + 24 h`). Saving the form MUST reassign ownership to the item, course or section in the same transaction and clear `expires_at`. A job every hour MUST delete expired temporary rows.
  - Moodle: draft areas (`component = 'user'`, `filearea = 'draft'`, random `itemid`), copied into the real area by `file_save_draft_area_files()`; stale drafts purged after 4 days by `file_storage::cron()`. Kani differs: no copy step; ownership moves.
- **FR-041** File bytes MUST be stored once per university by SHA-256 in `file_blobs`; upload of bytes whose hash exists MUST reuse the blob and not write to storage. Blob storage key: `blobs/{hex[0..2]}/{hex[2..4]}/{hex}` on the configured disk (local or the university's S3 bucket).
  - Moodle: `files.contenthash` is SHA-1 (`file_storage`), path derived from the hash (research database/02, problem 12). Kani differs: SHA-256.
- **FR-042** A blob MUST be deleted only by the garbage-collection job (daily) when no `files` row references it and it is older than 24 hours.
  - Moodle: deleted files go to a trash directory cleaned by `filesystem->cron()` once per `filescleanupperiod` (default 1 day).
- **FR-043** The effective maximum size for an upload MUST be `min(uploads.site_max_bytes, course.max_upload_bytes, field_max_bytes)`, and the PHP/FrankenPHP and proxy limits MUST be at least the site maximum (the admin health page flags a mismatch). Default site maximum 100 MB.
  - Moodle: `get_max_upload_file_size()` and `get_user_max_upload_file_size()` (users with `moodle/course:ignorefilesizelimits` bypass). Kani has no bypass role in v1.
- **FR-044** Uploads MUST be rejected when: the file is empty (0 bytes); the name is longer than 255 characters after cleaning; the type is not allowed for the field; the user exceeded 100 uploads in 10 minutes (Redis rate limiter; site setting).
  - Moodle: `repository_upload::process_upload()` checks `check_valid_contents()`, `MAX_FILENAME_LENGTH = 255`, accepted types, and a leaky-bucket draft limit `file_is_draft_areas_limit_reached()` (capacity 50, leak 0.2 per second).
- **FR-045** File names MUST be cleaned (strip path, control characters, `\ / : * ? " < > |`, leading dots; NFC normalise; keep Arabic script). A name clash in the same owner and folder path MUST get a suffix ` (1)`, ` (2)` before the extension.
  - Moodle: `clean_param(..., PARAM_FILE)`; `file_storage::get_unused_filename()` produces `name (1).ext`.
- **FR-046** Allowed types for content files MUST be "any type except the site denylist" (default denylist: `exe msi bat cmd com scr ps1 vbs jar dll apk`; source and script files such as `py js php sh pl` are allowed but always served as `text/plain` attachments, FR-050); type detection MUST use content sniffing (finfo) plus extension, and a mismatch between an image/PDF extension and sniffed type MUST be rejected.
  - Moodle: resource and folder accept `'*'`; `file_storage::mimetype()` sniffs content.
- **FR-047** Uploads larger than 20 MB SHOULD use resumable chunked upload (tus or S3 multipart via presigned URLs) so a dropped mobile connection does not restart the upload.
- **FR-048** When antivirus is enabled (site setting, ClamAV), every new blob MUST be scanned in a queued job; blobs with `scan_status = 'pending'` MUST be downloadable only by their uploader and course teachers; `infected` blobs MUST never be served, the uploader and site admins MUST be notified, and the file row is kept with a "Removed: virus found" placeholder. When disabled, `scan_status = 'skipped'`.
  - Moodle: `\core\antivirus\manager::scan_file()` synchronously during upload; `infected_files` table.

### 4.9 Files: serving

- **FR-049** Every file download MUST go through `GET /files/{uuid}` which checks access through the owner (item → section → course visibility and availability for students; course membership) and then streams (local disk) or redirects to a signed URL valid for 5 minutes (S3/CDN).
  - Moodle: `pluginfile.php` with a `*_pluginfile()` callback per component.
- **FR-050** Responses MUST send `X-Content-Type-Options: nosniff`; HTML, SVG and XML files MUST be served with `Content-Disposition: attachment` and `Content-Security-Policy: sandbox`, never inline on the app origin. Images, PDF, audio and video MAY be inline.
- **FR-051** Embedded files in rich text MUST be referenced by `data-file-id`; the renderer MUST replace them with fresh signed URLs at render time. Stored HTML MUST NOT contain absolute file URLs.
  - Moodle: stores `@@PLUGINFILE@@/name.png` and rewrites with `file_rewrite_pluginfile_urls()`.
- **FR-052** Replacing a file MUST produce a new `files` row (new uuid), so caches and CDN never serve stale bytes.
  - Moodle: increments `page.revision` / `resource.revision` and puts it in the URL.
- **FR-053** Range requests MUST be supported for audio, video and PDF.

### 4.10 Maths (KaTeX)

- **FR-054** Maths MUST render with KaTeX at display time in React. Recognised delimiters: `\( ... \)` inline; `\[ ... \]` and `$$ ... $$` display. A single `$` MUST NOT be treated as a delimiter.
  - Moodle: `filter_mathjaxloader\text_filter::filter()` recognises `\(`, `\[`, `$$` and optional extra delimiters; it loads MathJax from a CDN (`httpsurl` default jsdelivr MathJax 4.1.3).
- **FR-055** The editor MUST store maths created with the maths button as `<span data-math="inline">TeX</span>` or `<div data-math="display">TeX</div>`; the renderer MUST also detect delimiters in plain text (imported Moodle content, pasted text).
- **FR-056** Maths MUST render in an LTR-isolated element (`dir="ltr"`, `unicode-bidi: isolate`) inside RTL text.
- **FR-057** A KaTeX parse error MUST show the raw TeX with an error style and never break the page; KaTeX MUST run with `trust: false`, `strict: 'warn'`, `maxExpand: 1000`, `maxSize: 50`.
- **FR-058** KaTeX assets (JS, CSS, fonts) MUST be self-hosted with the app build (no external CDN), so maths works on intranet installs.

### 4.11 Multilang content

- **FR-059** The renderer SHOULD support Moodle multilang blocks: consecutive `<span lang="xx" class="multilang">...</span>` siblings (and the legacy `<lang lang="xx">` form). It MUST show the block whose language matches the reader's locale, else the first match in the fallback chain, else the first block. (P2)
  - Moodle: `filter_multilang\text_filter::filter()` and `process_match()`: normalise `-` to `_`, follow parent languages, default to the first translation.
- **FR-060** Locale codes (as in spec 002) and fallback chains MUST be: `ckb` (Sorani) → `ar` → `en`; `kmr-Arab` (Badini) → `ckb` → `ar` → `en` (see Q3); `kmr` (Kurmanji, Latin) → `en`; `ar` → `en`; `en` → none. Moodle codes `ku` and `ckb` map to `ckb`; `kmr` to `kmr`; `ar_*` to `ar`; `en_*` to `en`.
- **FR-061** Authoring multilang blocks in the editor is out of scope for v1 (Q4).

### 4.12 Content change notifications

- **FR-062** Item create and edit forms MUST have a "Notify students" checkbox (default on for new items, off for edits). On save with it ticked, a `ContentNotificationRequested` job MUST be queued for `max(now, effective available_from)`.
  - Moodle: `coursecontentnotification` in `moodleform_mod.php`; `edit_module_post_actions()` queues `content_notification_task` only if the course and module are visible.
- **FR-063** When the job runs it MUST re-check that course, section and item are still visible and not deleted, then notify each active student member who can currently see and access the item (group restrictions and dates applied), using the channels and preferences of spec 050 (in-app always; push, email, WhatsApp per preference; WhatsApp rate limited).
  - Moodle: `content_notification_task::execute()` re-checks visibility and calls `info_module::is_user_visible()` per user; message name `coursecontentupdated`. Kani differs: notification waits for the release date.
- **FR-064** Several notifications for the same course within 10 minutes MUST be batched into one message per student ("3 new items in Data Structures").

## 5. Business rules and calculations

### 5.1 Effective upload limit

`effective_max = min(site_max_bytes, course.max_upload_bytes ?? site_max_bytes, field_max_bytes ?? site_max_bytes)`

Example: site 100 MB, course 50 MB, assignment field 20 MB → 20 MB.

### 5.2 File display resolution

| Sniffed type | `auto` resolves to |
| --- | --- |
| application/pdf | preview (PDF.js viewer) |
| image/jpeg, image/png, image/gif, image/webp | preview |
| video/mp4, video/webm | preview (HTML5 video) |
| audio/mpeg, audio/mp4, audio/ogg, audio/wav | preview (HTML5 audio) |
| text/html, image/svg+xml, application/xml | download (never inline) |
| archives and everything else | download |

### 5.3 Temporary upload lifecycle

```mermaid
stateDiagram-v2
    [*] --> Temporary: upload (temp_owner_id, expires_at = now + 24h)
    Temporary --> Attached: form saved (owner set, expires_at NULL)
    Temporary --> [*]: expired, hourly cleanup
    Attached --> [*]: owner deleted (cascade) or replaced
```

### 5.4 Blob scan lifecycle (antivirus on)

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> clean: scan ok
    pending --> infected: virus found
    pending --> pending: scanner unavailable, retry with backoff (max 24h)
    [*] --> skipped: antivirus off
```

### 5.5 YouTube start time

`start = h × 3600 + m × 60 + s`; `t=90` → 90; `t=1h2m3s` → 3723; invalid → 0.

### 5.6 Folder ZIP size check

`zip_allowed = allow_zip_download AND total_bytes > 0 AND total_bytes <= zip_download_max_bytes`

### 5.7 Site settings

| Key | Default |
| --- | --- |
| `uploads.site_max_bytes` | 104857600 (100 MB) |
| `uploads.zip_download_max_bytes` | 524288000 (500 MB) |
| `uploads.unzip_max_bytes` | 1073741824 (1 GB) |
| `uploads.unzip_max_entries` | 1000 |
| `uploads.rate_limit` | 100 per 10 minutes per user |
| `uploads.denylist` | see FR-046 |
| `uploads.antivirus` | off |
| `temporary_uploads.ttl_hours` | 24 |
| `content.page_max_html_bytes` | 2097152 |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit, delete items; upload files; drag and drop | teacher; org_manager and site_admin acting in course | course / org unit / site |
| Edit Folder files without other settings | teacher | course |
| Send "Notify students" | teacher | course |
| View visible, available items; download their files | student, viewer, teacher, assistant | course |
| View hidden or restricted items and their files | teacher, assistant, viewer, org_manager, org_viewer, site_admin | course / org unit / site |
| Create temporary uploads | any logged-in user (rate limited; each field checks its own rights on save) | own |
| Download a temporary upload | the uploader only | own |
| Change upload limits, denylist, antivirus | site_admin | site |
| Change a course's max upload size | teacher, org_manager, site_admin (≤ site max) | course |

Moodle reference: `moodle/course:manageactivities`, `mod/folder:managefiles` (RISK_XSS, cloned from manageactivities), `mod/*:view`.

## 7. Data model

### 7.1 `content_items`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL | part of composite FK |
| section_id | bigint NOT NULL | FK (section_id, course_id) → course_sections(id, course_id) ON DELETE CASCADE |
| position | integer NOT NULL | UNIQUE (section_id, position) DEFERRABLE INITIALLY DEFERRED; −id when deleted |
| type | text NOT NULL | CHECK IN ('page','file','folder','link','video','text','assignment','quiz','discussion','subsection') |
| title | text NULL | CHECK (type = 'text' OR (title IS NOT NULL AND char_length(title) BETWEEN 1 AND 255)) |
| description | text NULL | sanitised HTML |
| show_description | boolean NOT NULL DEFAULT false | |
| is_visible | boolean NOT NULL DEFAULT true | |
| available_from, available_until | timestamptz NULL | spec 013; CHECK (available_until IS NULL OR available_from IS NULL OR available_until > available_from) |
| hide_when_restricted | boolean NOT NULL DEFAULT false | spec 013 |
| completion_mode | text NOT NULL DEFAULT 'none' | spec 013 |
| complete_on_view, complete_on_submit, complete_on_grade, complete_on_pass | boolean NOT NULL DEFAULT false | spec 013 |
| sis_code | text NULL | Moodle cm idnumber; UNIQUE (course_id, sis_code) |
| copied_from_item_id | bigint NULL FK content_items(id) ON DELETE SET NULL | spec 012 |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |
| content_updated_at | timestamptz NOT NULL | "last modified" shown to students |
| deleted_at | timestamptz NULL | |
| deleted_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| delete_batch_id | uuid NULL | |

Constraints: UNIQUE (id, type) (typed detail FKs); UNIQUE (id, course_id) (composite FKs from spec 013 tables); CHECK (deleted_at IS NOT NULL OR position >= 0).
Indexes: (course_id, section_id, position) WHERE deleted_at IS NULL; (course_id) WHERE deleted_at IS NOT NULL (bin); (available_from) WHERE available_from IS NOT NULL AND deleted_at IS NULL (notification scheduling).

### 7.2 Detail tables (PK = FK, type pinned)

All have `content_item_id bigint PRIMARY KEY`, `type text NOT NULL DEFAULT '<t>' CHECK (type = '<t>')`, and `FOREIGN KEY (content_item_id, type) REFERENCES content_items(id, type) ON DELETE CASCADE`.

| Table | Extra columns |
| --- | --- |
| `content_pages` | `body text NOT NULL`, `show_last_modified boolean NOT NULL DEFAULT true` |
| `content_files` (type 'file') | `display text NOT NULL DEFAULT 'auto' CHECK IN ('auto','preview','download')`, `show_size boolean NOT NULL DEFAULT true`, `show_type boolean NOT NULL DEFAULT true`, `show_date boolean NOT NULL DEFAULT false` |
| `content_folders` (type 'folder') | `display text NOT NULL DEFAULT 'page' CHECK IN ('page','inline')`, `show_expanded boolean NOT NULL DEFAULT true`, `allow_zip_download boolean NOT NULL DEFAULT true` |
| `content_links` | `url text NOT NULL CHECK (url ~* '^https?://' AND char_length(url) <= 2048)`, `open_in text NOT NULL DEFAULT 'new_tab' CHECK IN ('new_tab','same_tab')` |
| `content_videos` | `provider text NOT NULL CHECK IN ('youtube','vimeo')`, `provider_video_id text NOT NULL`, `start_seconds integer NOT NULL DEFAULT 0 CHECK (start_seconds >= 0)`, `source_url text NOT NULL` |
| `content_texts` | `body text NOT NULL` |

Research database/02 had one `content_files` table for File and Folder; split here so each detail table has one pinned type (simpler checks, clearer DTOs).

### 7.3 `file_blobs`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| sha256 | bytea NOT NULL UNIQUE | CHECK (octet_length(sha256) = 32) |
| size_bytes | bigint NOT NULL | CHECK (size_bytes > 0) |
| mime_type | text NOT NULL | sniffed |
| disk | text NOT NULL DEFAULT 'default' | Laravel disk name |
| scan_status | text NOT NULL DEFAULT 'pending' | CHECK IN ('pending','clean','infected','skipped') |
| scanned_at | timestamptz NULL | |
| created_at | timestamptz NOT NULL | |

### 7.4 `files`

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK DEFAULT gen_random_uuid() | used in URLs |
| blob_id | bigint NOT NULL FK file_blobs(id) ON DELETE RESTRICT | |
| name | text NOT NULL | CHECK (char_length(name) BETWEEN 1 AND 255) |
| folder_path | text NOT NULL DEFAULT '/' | CHECK (folder_path ~ '^/([^/]+/){0,5}$') |
| uploaded_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| content_item_id | bigint NULL FK content_items(id) ON DELETE CASCADE | |
| course_id | bigint NULL FK courses(id) ON DELETE CASCADE | course image, course summary images |
| section_id | bigint NULL FK course_sections(id) ON DELETE CASCADE | section summary images |
| submission_id | bigint NULL | FK added by spec 020 (assignment submissions) ON DELETE CASCADE |
| feedback_id | bigint NULL | FK added by spec 021 |
| question_id | bigint NULL | FK added by spec 030 (question bank) |
| post_id | bigint NULL | FK added by spec 051 (discussions) |
| temp_owner_id | bigint NULL FK users(id) ON DELETE CASCADE | |
| purpose | text NOT NULL | CHECK IN ('main','attachment','embedded','course_image','submission','feedback','temporary') |
| position | integer NOT NULL DEFAULT 0 | order within folder |
| expires_at | timestamptz NULL | |
| created_at | timestamptz NOT NULL | |

Constraints: CHECK (num_nonnulls(content_item_id, course_id, section_id, submission_id, feedback_id, question_id, post_id, temp_owner_id) = 1); CHECK ((temp_owner_id IS NULL) = (expires_at IS NULL)); CHECK ((purpose = 'temporary') = (temp_owner_id IS NOT NULL)).
Indexes: (content_item_id) WHERE content_item_id IS NOT NULL; UNIQUE (content_item_id, folder_path, name) WHERE content_item_id IS NOT NULL AND purpose IN ('main','attachment'); (expires_at) WHERE expires_at IS NOT NULL; (blob_id).

Moodle: one polymorphic `files` table keyed by `contextid` + `component` + `filearea` + `itemid` (research database/02, problem 10). Kani keeps "one row, one owner" with real FKs; a new owner type is one nullable FK column plus an updated CHECK in a migration.

### 7.5 Models, Query Builders, DTOs

- Models: `ContentItem` (with `ContentItemQuery`: `inCourse`, `inSection`, `notDeleted`, `visibleTo(User)`), one model per detail table, `File` (`FileQuery`: `temporaryExpired`, `ownedByItem`), `FileBlob`.
- DTOs (spatie/laravel-data): `PageData`, `FileItemData`, `FolderData`, `LinkData`, `VideoData`, `TextData`, `UploadResult`, `OutlineItemData`.
- Actions: `CreateContentItem`, `UpdateContentItem`, `StoreTemporaryUpload`, `AttachTemporaryUploads`, `ParseYoutubeUrl`, `SanitizeRichText`, `UnzipIntoFolder`, `StreamFolderZip`, `QueueContentNotification`.

## 8. Events, notifications and audit

| Domain event | When | Notification | Audit |
| --- | --- | --- | --- |
| `ContentItemCreated` | item saved first time | if "Notify students": queued notification (FR-062) | `content_item.created` |
| `ContentItemUpdated` | item saved | if ticked: "Updated content in {course}: {title}" | `content_item.updated` with changed fields (bodies as "(updated)") |
| `ContentItemViewed` | page/link/file/video view | none | not audited (feeds completion and recently accessed; written to access table via Redis buffer) |
| `FileUploaded` | temporary upload stored | none | not audited (too frequent); attaching to an item is audited inside `content_item.*` |
| `FileInfected` | scan found a virus | in-app + email to uploader and site_admins | `file.infected` |
| `FolderDownloaded` | ZIP streamed | none | not audited |
| `ContentNotificationSent` | job finished | n/a | count of recipients, in job log |

Notification text keys (5 locales): `content.new` "New content in {course}: {title}", `content.updated` "Updated content in {course}: {title}", `content.batch` "{count} new items in {course}".

## 9. Interface notes

- "Add content" opens a chooser (bottom sheet on phones, dialog on desktop) with 6 resource types plus the activity types from other specs, each with a one-line description; search box at top. No starring in v1.
- Item forms: one column; title first; type-specific field; then collapsible "Availability" (spec 013), "Completion" (spec 013), "Description". Save and "Save and return to course".
- Drag and drop: a dashed drop zone appears on the hovered section with "Drop files to add them to {section}"; per-file progress chips with cancel; choice dialog for ZIP and images.
- File item on course page: icon by type, title, then "PDF, 4.2 MB" in muted text. Tapping a PDF opens a full-screen viewer with download button.
- Video: 16:9 thumbnail with play button and "YouTube" label; data warning text "Plays from YouTube (uses mobile data)".
- Page view: title, last modified, body at a comfortable reading width (about 70 characters), print button.
- Text and media area: rendered inline; in edit mode an outline shows its boundaries.
- Editor toolbar: compact on phones (most-used buttons + "more" menu), full on desktop; direction button shows the current block direction; maths button opens a TeX input with live KaTeX preview.
- Classic vs Modern: same components; Modern shows items as cards with type colour stripe (no yellow or green, brand palette only); Classic shows list rows.
- RTL: toolbar order mirrors; logical properties only; tables in RTL pages are RTL; code blocks and maths always LTR.
- Digits: sizes and dates always Western digits (`4.2 MB`, `2027-03-02`), including in Arabic and Kurdish locales.
- Accessibility: alt text required for images inserted via Text and media drag and drop; editor warns when an image has no alt text; videos have a title for the iframe.

## 10. Performance and Octane notes

- Course page uses the outline cache (spec 010); detail fields needed on the course page (file type and size, folder inline tree, text body, video id) are part of the outline DTO; Page bodies are not (loaded on the Page view).
- Page view: 1 query item + detail, 1 query embedded files by `content_item_id` (signed URLs generated in PHP, no per-image query).
- Folder view: 1 query files of the folder ordered by `folder_path, position, name`.
- Upload endpoint: streams to a temp file while hashing (no full file in memory); dedupe check is one indexed lookup on `sha256`; S3 upload happens before the DB insert of the blob row (insert with `ON CONFLICT (sha256) DO NOTHING` then select).
- Signed URLs: generated per request, no DB writes; CDN in front of S3 for files (brief).
- Sanitising HTML runs only on save, never on render. KaTeX runs in the browser.
- Notification job iterates members in chunks of 500 with one query for visibility inputs per chunk (group memberships), dispatches to the notification queue; never on the exam queue.
- Octane: the sanitizer config and YouTube parser are stateless services; no per-request data in statics; uploaded temp files are deleted at request end even on exceptions.

## 11. Edge cases

- Teacher uploads a file, then abandons the form: temporary row expires after 24 hours and is removed; the blob stays if referenced elsewhere, otherwise GC removes it after 24 more hours.
- Two teachers upload the same file at the same moment: `ON CONFLICT (sha256)` ensures one blob; both get their own `files` row.
- File name in Arabic script with a ZIP from Windows (CP1256 names): decoded per FR-022; undecodable names become `file-{n}.{ext}` with a warning list.
- Same file name uploaded twice into one folder: second becomes `notes (1).pdf`.
- Teacher pastes 30 images from Word: each uploads as a temporary file in parallel (max 4 concurrent); the form cannot be saved until all finish or are removed.
- Page body references a `data-file-id` that belongs to another course (copied HTML): the renderer shows a broken-image placeholder; on save, foreign file ids are copied into the item (new rows, same blob) if the teacher can read them, else removed with a warning.
- YouTube video later made private or deleted: the embed shows YouTube's error; Kani cannot detect it (no API calls in v1).
- URL item to a site that blocks embedding: not an issue, links open in a new tab.
- KaTeX expression that fails: shown raw with error style (FR-057).
- Student on a slow connection opens a 60 MB PDF: PDF.js uses range requests (FR-053) and renders the first page before full download.
- Site maximum lowered from 100 MB to 50 MB: existing files stay; course limits above 50 MB are treated as 50 MB (min rule).
- Antivirus scanner down: blobs stay `pending`; teachers see "Scanning..." and students cannot download until clean (Q2 if this blocks too much).
- Teacher deletes a File item that is linked from a Page body: the Page shows a broken-image/file placeholder; the file row was owned by the File item and is gone after purge.
- Item edited while a notification job is pending for it: the job uses the current title and current visibility at send time.
- Text item with only an image: display name is "Text and media area".

## 12. Out of scope for v1

| Item | Later |
| --- | --- |
| Book (chapters) | Later content spec |
| IMS content package, SCORM, H5P, LTI | Never in v1 (brief) |
| Office document preview (DOCX, PPTX to PDF) | Later (needed with PDF annotation) |
| Private files per user, licences per file | Later |
| Repositories (Google Drive, OneDrive import) | Later |
| File aliases/references to external storage | Never |
| Audio/video recording in the editor | Later |
| Accessibility checker in the editor | Later |
| Authoring multilang blocks | Later (Q4) |
| Vimeo | P2 in this spec |
| YouTube playlists | Later |
| Text filters engine (glossary/activity auto-linking, emoticons) | Never |
| Server-side editor autosave for content | Not planned (client-side only) |

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `page` (`name`, `intro`, `content`, `printlastmodified`) | `content_items` type `page` + `content_pages.body`, `show_last_modified`; `display`/popup options dropped |
| `resource` + `files` (component `mod_resource`, area `content`, sortorder 1 = main) | type `file`; main file only; extra files (HTML packages) → converted to a Folder with a report line |
| `resource.display` 0 auto / 1 embed / 4 download / 2,3,5,6 frame/new/open/popup | `auto` / `preview` / `download` / `auto` |
| `resource` showsize/showtype/showdate (in `displayoptions`, PHP-serialized) | parsed safely (no `unserialize` of objects; allowed classes none) into `show_*` |
| `folder` (`display`, `showexpanded`, `showdownloadfolder`) + files with `filepath` | type `folder` + `content_folders`; `filepath` → `folder_path`; directory rows (`filename = '.'`) skipped |
| `url.externalurl` | type `link`; non-http(s) schemes → not imported, reported; YouTube URLs → type `video` |
| `url.display` | `new_tab` (popup/new/open) or `same_tab` (frame/embed) |
| `url.parameters` | dropped, reported |
| `label.intro` | type `text` body; `name` ignored (derived) |
| `course_modules.showdescription` / `intro` | `show_description` / `description` |
| `course_modules.idnumber` | `content_items.sis_code` |
| `@@PLUGINFILE@@/path/name` in HTML | file re-hashed into `file_blobs` (SHA-256), `files` row `purpose = 'embedded'`, HTML rewritten to `data-file-id` |
| `<span class="multilang" lang="..">` | kept in HTML; rendered by FR-059 |
| TeX in `$$...$$`, `\(...\)`, `\[...\]` | kept as text; rendered by KaTeX (FR-054) |
| `<tex>...</tex>`, `[tex]` (old TeX filter) | converted to `\( ... \)` on import (same as Moodle `texfiltercompatibility`) |
| Media filter links to YouTube inside HTML | converted to the editor's video block |
| `book`, `imscp`, `h5pactivity`, `scorm`, `lti` | not imported; listed in the import report |

## 14. Open questions

| # | Question | Default guess |
| --- | --- | --- |
| Q1 | Site upload maximum: 100 MB enough for recorded lectures, or should video uploads be discouraged in favour of YouTube? | 100 MB, recommend YouTube for video (guess) |
| Q2 | With antivirus on, should students wait for the scan before downloading teacher content, or should teacher uploads be trusted immediately? | Wait (secure default); revisit if scans are slow |
| Q3 | Badini fallback chain: Badini is Northern Kurdish written in Arabic script. Fall back to Sorani (same script) or to Kurmanji (same dialect family, Latin script)? | Sorani, then Arabic (guess; needs native-speaker input) |
| Q4 | Do lecturers need bilingual content blocks (Arabic and English side by side) in v1, or is display of imported multilang enough? | Display only (guess) |
| Q5 | Should YouTube thumbnails be proxied through Kani (privacy, no Google request until play) or loaded from `i.ytimg.com`? | Load directly in v1, proxy later (guess) |
| Q6 | Is the default denylist (Windows executables, installers, APKs) right, or should some universities block more (for example all archives in assignments)? | Default list; per-field allowlists in assignment specs (guess) |
