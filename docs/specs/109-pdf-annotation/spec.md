# PDF annotation of submissions

Spec ID: 109 | Status: Draft | Version scope: later | Depends on: 020 (assignment submission), 021 (assignment grading), 011 (files), 108 (group submissions), 116 (advanced marking workflow, per-marker annotations), 050 (notifications), 060 (audit log), 061 (site administration: queues, settings)

## Summary

Teachers mark a student's PDF in the browser: sticky comments, highlights, freehand pen, lines, boxes, ovals and stamps, with a personal list of reusable comments. Word, PowerPoint, OpenDocument, images and online text are converted to PDF in the background so they can be marked the same way. When the teacher saves, Kani keeps the annotations as data and, when grades are released, produces one annotated PDF the student can open or download. Annotations are never lost when a student resubmits, and the student sees nothing until release.

Why later: kani-mapping.md "Later" item 8 says PDF annotation is "much bigger than it looks; preview only in v1" (021 FR-019 ships pdf.js preview). It needs a document conversion service, PDF rendering and a PDF writer that handles Kurdish and Arabic text. Build it after group submissions (108), alongside or after rubrics (101), and before the full marking workflow (116) if multi-marker annotations are wanted.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Annotates submissions, manages own quick comments, rotates page view, generates and releases annotated PDFs, discards draft annotations |
| assistant | Same as teacher when `assistants_can_grade` is on, limited to their groups (002 FR-033) |
| student | Views and downloads their annotated PDF after release; sees comments in an accessible list |
| site_admin | Turns the feature on, configures the conversion service URL and limits, uploads university stamps, sees conversion failures |
| org_manager, org_viewer | Read-only view of released annotated PDFs where they can already view grades |
| viewer (course) | Read-only view of released annotated PDFs |
| registrar, guest | No access |

## User stories

### US-1 Annotate a PDF submission (P1)
As a teacher, I want to write comments and draw on the student's PDF next to the grade box, so that my feedback points at the exact line.

Acceptance scenarios:
1. Given S1 submitted `essay.pdf` (12 pages) and annotation is enabled on the assignment, When I open the grader page, Then page 1 renders in the annotator within 2 seconds on a 10 Mbit connection and the toolbar shows Select, Pan, Comment, Highlight, Pen, Line, Rectangle, Oval, Stamp, Colour, Rotate, Search comments.
2. Given I choose Comment and click on page 3 at the second paragraph, When I type "Cite your source here." and click elsewhere, Then a yellow note appears there and the status shows "Draft saved 10:42".
3. Given I choose Highlight and drag across a line on page 3, Then a translucent yellow band covers the line.
4. Given I choose Pen and draw a circle on page 5, Then the stroke is kept as I drew it.
5. Given I select an annotation and press Delete, Then it is removed and the draft is saved.
6. Given I press Ctrl/Cmd+Z, Then my last change on this page is undone (up to 50 steps per session).

### US-2 Annotate Word files, images and online text (P1)
As a teacher, I want Word files and photos of handwritten work to open in the same annotator, so that I do not have to download and convert them myself.

Acceptance scenarios:
1. Given S2 submitted `report.docx` (8 pages), When S2 presses Submit, Then a conversion job starts and, within 60 seconds, the grader page shows the converted PDF with the banner "Converted from report.docx".
2. Given S3 submitted 4 phone photos `page1.jpg` … `page4.jpg`, Then they appear as 4 pages, each rotated upright according to its EXIF orientation.
3. Given S4 submitted online text and one PDF, Then the annotator shows the online text as the first pages ("Online text") followed by the PDF.
4. Given conversion of `slides.pptx` failed, Then the grader page shows "slides.pptx could not be converted. Download it to mark offline." with a Download button, the other files are still annotatable, and the combined document is marked "Partial: 1 file missing".
5. Given the conversion is still running when I open the grader page, Then I see "Preparing pages (2 of 3 files)…" and the page refreshes itself when ready, without a page reload.

### US-3 Quick comments (P1)
As a teacher who marks 150 essays, I want to save comments I use often and insert them with two taps, so that I mark faster and consistently.

Acceptance scenarios:
1. Given I wrote a comment "Referencing format is wrong (see APA guide)", When I choose "Add to quick comments", Then it is saved to my personal list.
2. Given my quick list has 12 comments, When I right-click (or long-press on a tablet) on a page and choose one, Then a note with that text is placed at that point.
3. Given I delete a quick comment from my list, Then notes already placed with that text stay unchanged.
4. Given I type "APA" in the quick comment search, Then only matching comments are listed.

### US-4 Stamps (P2)
As a teacher, I want to place a tick, cross or "Good" stamp, so that marking scanned exam scripts is fast.

Acceptance scenarios:
1. Given the default stamps (tick, cross, question mark, "Good", "See me") and the university stamp "Checked by department", When I choose Stamp and click on page 2, Then the selected stamp is placed at 40 × 40 points and can be resized.
2. Given the site admin replaces the university stamp image later, Then stamps already placed keep the original image (each placed stamp references an immutable stamp version).

### US-5 Annotations survive resubmission (P1)
As a teacher, I want my annotations kept when a student resubmits after I reverted to draft, so that I never lose an hour of marking.

Acceptance scenarios:
1. Given I added 23 annotations to S5's attempt 1 version A, When I revert to draft and S5 submits a new `essay.pdf` (version B), Then version A's annotations stay stored and readable, and the annotator opens version B with the notice "The student changed the files. Your 23 annotations on the earlier version are shown in 'Earlier version'."
2. Given version B has the same SHA-256 as version A for every file, Then the annotations are carried to version B automatically (no change of content).
3. Given I choose "Copy annotations from earlier version" on version B, Then annotations are copied page by page where the page exists, and those on pages beyond B's page count are listed as "Not copied: 3 annotations on pages 11 to 12".

### US-6 Students see the annotated PDF only after release (P1)
As a student, I want to open my marked PDF once the teacher releases grades, so that I see exactly where I lost marks.

Acceptance scenarios:
1. Given grades are not released (021 FR-022), When I open my assignment page, Then I see no annotated PDF, and a direct request for its URL returns 404.
2. Given grades are released, Then the feedback area shows "Annotated submission (PDF, 14 pages, 2.1 MB)" with View and Download; View opens it in the browser viewer.
3. Given the annotated PDF contains comments, Then the last pages are a "Comment index" listing each comment as "Page 3, comment 1: Cite your source here." with links between the marker on the page and the index entry.
4. Given a comment was written in Sorani, Then it renders right to left with joined Arabic-script letters in the PDF (IBM Plex Sans Arabic embedded).
5. Given I use a screen reader, Then the assignment page also lists all comments as text in page order, without opening the PDF.

### US-7 Rotate and navigate pages (P2)
As a teacher, I want to rotate a sideways scanned page, so that I can read and annotate it.

Acceptance scenarios:
1. Given page 4 is landscape-scanned sideways, When I press "Rotate right", Then page 4 shows rotated 90 degrees clockwise and annotations I add are placed on the rotated view.
2. Given the annotated PDF is generated, Then page 4 is output rotated the same way and annotations line up.
3. Given I press Alt+PageDown, Then the next page is shown (Alt+PageUp for previous).

### US-8 Discard drafts or regenerate (P2)
As a teacher, I want to discard my unsaved changes or regenerate the annotated PDF, so that I can fix mistakes.

Acceptance scenarios:
1. Given I made 5 draft changes since the last published version, When I choose "Discard draft changes" and confirm, Then the annotations return to the last published version.
2. Given the grade is released and I edit annotations, Then the student keeps seeing the previous annotated PDF until I press "Publish changes", which regenerates it and notifies the student "Your feedback for Essay 1 was updated".

### US-9 Group and multi-marker documents (P2)
As a teacher of group assignments, I want to annotate the group's PDF once, so that every member gets the same marked file.

Acceptance scenarios:
1. Given Lab A (4 members) submitted one PDF (108), When I annotate it, Then one annotation document exists for the group submission and, on release, all 4 members can download the same annotated PDF; storage holds one file, not 4.
2. Given multiple markers (116) with independent marking, When marker 1 and marker 2 annotate, Then each marker has their own annotation layer; the student receives only the layer(s) the release step selects (default: the agreed layer prepared by the lead marker).

### US-10 Admin sets up conversion (P1)
As a site admin, I want to connect a document conversion service and see failures, so that Word submissions can be marked.

Acceptance scenarios:
1. Given I enter the conversion service URL `http://gotenberg:3000` and press "Test", Then Kani converts a built-in 1-page DOCX and shows "Conversion OK in 1.4 s".
2. Given the service is unreachable, Then the test shows "Cannot reach the conversion service" and the annotator falls back to PDF-only with a banner for teachers.
3. Given 12 conversions failed in the last 24 hours, Then the Administration dashboard (061) shows "Document conversion: 12 failures" with the file types and error codes.

## Functional requirements

### Enabling and sources

- **FR-001** The site admin MUST be able to turn PDF annotation on or off for the university; each assignment MUST have `annotation_enabled` (default = university default, initially on when the site feature is on).
  Moodle: `assignfeedback_editpdf/default` (enabled by default) and per-assignment plugin enable; it needs Ghostscript (`pathtogs`) and a document converter (`fileconverter_unoconv` or `fileconverter_googledrive`).
- **FR-002** Annotatable sources MUST be: PDF; images JPEG, PNG, WebP (each image one page, EXIF orientation applied); documents DOC, DOCX, ODT, RTF, PPT, PPTX, ODP, XLS, XLSX, ODS, TXT converted to PDF; online text rendered to PDF with images stripped.
  Moodle: `document_services::list_compatible_submission_files_for_attempt()` accepts PDF directly, JPEG only when the plugin `allow_image_conversion()` (rotated with `rotate_image()`, converted with TCPDF if no converter), any other file through `\core_files\converter::start_conversion()`, and online text as HTML with images stripped (`strip_images()`). Kani differs: PNG and WebP are accepted (phone screenshots), and conversion never depends on Google Drive.
- **FR-003** The combined document MUST list files in the order the student uploaded them (020 `submission_files.position`), with online text first.
- **FR-004** Files that cannot be converted, are encrypted, or exceed limits (FR-008) MUST be excluded from the combined document and listed by name with the reason; the document MUST be marked `partial`.
  Kani differs: Moodle drops files silently when `pdf::ensure_pdf_compatible()` fails (Ghostscript rewrite to PDF 1.4 fails) and only flags "partial" for converter failures (`combined_document::STATUS_READY_PARTIAL`), so a teacher can mark without knowing a file is missing.

### Conversion pipeline

- **FR-005** Conversion MUST start when a submission becomes Submitted (020 FR-022), not on draft saves, as a queued job on a dedicated `documents` queue; the grader page MUST also start it on demand if missing.
  Moodle: observer on `submission_created` and `submission_updated` queues `convert_submission` for every save, drafts included (`classes/event/observer.php`). Kani differs: drafts change often and would waste conversions.
- **FR-006** Conversion of office documents MUST use an external conversion service over HTTP (LibreOffice-based, for example Gotenberg), with a 60-second timeout per file and up to 3 retries with back-off (30 s, 2 min, 10 min).
  Moodle: `fileconverter_unoconv\converter::start_document_conversion()` runs `unoconv` synchronously with `exec()` and no timeout; `pollconversions` in `ajax.php` can even combine files inside the teacher's web request. Kani differs: never in a web request; Octane and FPM workers must not block.
- **FR-007** Conversions MUST be cached by source SHA-256 and target format: the same file content is converted once per university, whoever submitted it.
  Moodle: `file_conversion` rows keyed by `sourcefileid` and `targetformat`; old records are deleted after one week (`conversion::remove_old_conversion_records()`), and `bump_submission_for_stale_conversions` patches `assign_submission.timemodified` to force reconversion.
- **FR-008** Limits (university settings, defaults): max source file 50 MB; max combined pages 300; max conversion time 60 s per file; image max 40 megapixels. Exceeding a limit excludes the file per FR-004.
- **FR-009** The combined PDF MUST be stored once per submission version (FR-012) and the page count recorded; page images MUST NOT be generated on the server.
  Kani differs: Moodle renders every page to PNG at 100 dpi with Ghostscript or pdftoppm (`pdf::get_images()`), stores them per grade, and copies them again to a `readonlypages` area after annotation (`copy_pages_to_readonly_area()`); Kani renders pages in the browser with pdf.js from the one combined PDF.
- **FR-010** A conversion status MUST be visible to teachers: queued, converting, ready, partial, failed; the grader page MUST update by polling every 5 seconds (stopping after 5 minutes) or by a broadcast event, never by reloading.
  Moodle: `ajax.php?action=pollconversions` with a lock per user/attempt; statuses `STATUS_PENDING_INPUT`, `STATUS_READY`, `STATUS_READY_PARTIAL`, `STATUS_COMPLETE`, `STATUS_FAILED`.
- **FR-011** Group submissions (108) MUST have one combined document per group submission version, shared by all member grades.
  Kani differs: `convert_submission::execute()` loops `get_submission_group_members()` and builds pages per member grade, and "apply to all" copies annotations to each member (`page_editor::copy_drafts_from_to()`) and generates one PDF per member; a 6-person group stores 6 copies.

### Versions and resubmission

- **FR-012** An annotation document MUST belong to one submission version, identified by the ordered list of source file SHA-256 values plus the online-text hash (`source_fingerprint`).
- **FR-013** When a submission's content changes (new fingerprint), the system MUST create a new document version and MUST keep earlier versions and their annotations read-only.
  Kani differs: Moodle deletes the teacher's draft annotations when page images are stale (`document_services::get_page_images_for_attempt()` calls `page_editor::delete_draft_content()` when `$pagemodified < $submission->timemodified`), so a revert-and-resubmit silently wipes unpublished marking.
- **FR-014** When the new fingerprint equals the previous one, the annotations MUST carry over to the new version automatically.
- **FR-015** "Copy annotations from earlier version" MUST copy by page number, skip pages that no longer exist, and report what was skipped.

### Annotation editing

- **FR-016** Annotation kinds MUST be: comment (text note with width), highlight, pen (freehand polyline), line, rectangle, oval, stamp.
  Moodle: `TOOLSELECTOR` in `yui/src/editor/js/globals.js` (comment, pen, line, rectangle, oval, stamp, select, drag, highlight); render rules in `pdf::add_annotation()`.
- **FR-017** Geometry MUST be stored in PDF user-space points relative to the unrotated page (origin top-left after Kani's normalisation, 1 point = 1/72 inch), so output is resolution-independent.
  Kani differs: Moodle stores integer pixels at a fixed 100 dpi image resolution (`install.xml` field comments) and scales by 72/100 at output (`pdf::load_pdf()` `scale`); integer pixels lose precision and tie data to the rendering resolution.
- **FR-018** Colours MUST be from a fixed palette: for comments white, yellow, red, blue, clear; for strokes red, blue, black, white, brick (Kani accent). Default comment yellow, stroke red.
  Moodle: `COMMENTCOLOUR` white, yellow, red, green, blue, clear; `ANNOTATIONCOLOUR` white, yellow, red, green, blue, black. Kani differs: no green (brand rule: never yellow or green as brand colours; yellow stays only as the classic highlight and note colour, which is a marking convention, not branding). See Open questions.
- **FR-019** Each annotation MUST have a client-generated UUID; saves MUST be incremental (upsert and delete by id) per page, debounced 1.5 seconds after the last change and on page change, with an optimistic `version` per document.
  Kani differs: Moodle `savepage` deletes and re-inserts every draft row of the page (`page_editor::set_comments()` / `set_annotations()`), with no concurrency check; two graders on the same student overwrite each other.
- **FR-020** The server MUST validate every annotation: page number within the document's page count; kind in the enum; colour in the palette; coordinates within the page box plus a 10-point margin; pen paths at most 5,000 points; comment text 1–2,000 characters (plain text, no HTML); stamp id referencing an existing stamp version; at most 2,000 annotations per document.
  Kani differs: Moodle accepts the JSON as posted (`ajax.php` `savepage` uses `PARAM_RAW`, then `new annotation($record)` copies any field), with no page, colour or size checks.
- **FR-021** Empty comments (only whitespace) MUST be discarded on save.
  Moodle: `set_comments()` skips `trim($comment->rawtext) === ''`.
- **FR-022** Undo and redo MUST work per session for up to 50 steps (client side).
- **FR-023** "Discard draft changes" MUST restore the last published annotation set of the same document version.
  Kani differs: Moodle's `page_editor::revert_drafts()` deletes drafts, then re-inserts the published rows with `draft = 0` instead of 1 and inserts comment rows into the annotations table (`$DB->insert_record('assignfeedback_editpdf_annot', $record)` in the comments loop), so "revert" duplicates published annotations and corrupts comments.
- **FR-024** Page rotation MUST be stored per document page (0, 90, 180, 270) and applied in the viewer and the output; it MUST NOT re-render or modify the source.
  Moodle: `document_services::rotate_page()` rotates the PNG image and stores `assignfeedback_editpdf_rot` with a `pathnamehash`; output then replaces the PDF page with the rotated raster image (`pdf::add_image_page()`), losing text and vector quality.

### Quick comments and stamps

- **FR-025** Each user MUST have a personal quick comment list (max 500 entries, 1–2,000 characters each, colour), usable in every course.
  Moodle: `assignfeedback_editpdf_quick` (`userid`, `rawtext`, `width`, `colour`), `comments_quick_list`.
- **FR-026** (P2) Stamps MUST come from a system set (tick, cross, question, "Good", "See me", with localised text stamps in 5 locales) plus university stamps uploaded by site_admin (PNG or SVG, max 200 KB, square, at least 40 × 40 px). Each upload creates an immutable stamp version.
  Moodle: system stamps in the `stamps` file area set in `settings.php`; per-grade copies in the stamps area; `stampsdesc` recommends 40 × 40.
- **FR-027** Stamps MUST be placed at 40 × 40 points by default and be resizable from 16 to 200 points.

### Publishing and output

- **FR-028** An annotation document MUST have a draft set (what the teacher is editing) and a published set (what the student will get). "Publish" MUST copy draft to published and generate the annotated PDF in a queued job on `documents`.
  Moodle: `generate_feedback_document()` runs synchronously in the grade save (`assign_feedback_editpdf::save()`), calls `page_editor::release_drafts()` (copies draft rows to `draft = 0` rows) and writes the PDF to the `download` area.
- **FR-029** Publishing MUST happen automatically when the teacher saves the grade with annotation changes, and again when the grade is released if the draft changed since the last publish; the student MUST see the annotated PDF only when the grade is visible (021 FR-026).
  Kani differs: Moodle serves the annotated PDF and the "readonly" annotations to the student whenever `can_view_submission()` is true (always for one's own submission), without checking the marking workflow (`assignfeedback_editpdf_pluginfile()`; `ajax.php` `pollconversions` with `draft = false`). Under marking workflow the feedback panel is hidden, but the file URL and the AJAX data are not.
- **FR-030** The annotated PDF MUST keep the original page content as vector (import pages with FPDI or an equivalent), draw annotations on top, and append a "Comment index" with numbered markers linked both ways.
  Moodle: `pdf::append_comments()` and `pdf::add_comment_marker()` (label "Page {pnum} comment {cnum}", links via `AddLink()`).
- **FR-031** Comment text in the output MUST support Arabic-script shaping and bidirectional text: Kani MUST embed IBM Plex Sans Arabic and IBM Plex Sans, choose direction per comment from its first strong character, and align right for RTL text.
  Kani differs: Moodle writes comments with `MultiCell(..., 'L')` in `freesans` (or `pdfexportfont`) with no direction handling (`pdf::add_comment()`, `append_comments()`), so Kurdish and Arabic comments come out left-aligned and, depending on the font, unshaped. (From code reading; to confirm with a rendering test.)
- **FR-032** The annotated PDF file name MUST be `<assignment short name>_<student number or anonymous code>_annotated.pdf` in UTF-8; for groups `<assignment>_<group name>_annotated.pdf`.
  Moodle: `get_downloadable_feedback_filename()`.
- **FR-033** One current annotated PDF MUST be kept per (document version, layer); regenerating replaces it, and earlier generated files MUST be kept 30 days for appeals, then purged.
  Moodle: "Only keep one current version of the generated pdf" (`delete_area_files()` before `create_file_from_pathname()`).
- **FR-034** The student page MUST list all published comments as accessible text (page number, comment number, text) in addition to the PDF.

### Access control

- **FR-035** Every annotation endpoint MUST check, for the specific student or group: the actor may grade them under 021 rules (assistant group limits from 002 FR-033, marker allocation from 116 when on).
  Kani differs: Moodle's `can_view_submission()` returns true for anyone with `mod/assign:grade` or `viewgrades` in the module, without checking separate groups, so a non-editing teacher can open and annotate any student's PDF through `ajax.php`.
- **FR-036** Source, combined and annotated PDFs MUST be served through short-lived signed URLs (5 minutes) with `Content-Disposition` per 021 FR-020; the combined (unannotated) PDF is staff-only.
- **FR-037** (116) With multiple markers, each marker's annotations MUST be a separate layer (`marker_id`); a marker MUST NOT see other markers' layers while their own mark is not completed, when the assignment uses independent marking.
  Moodle: `markid` column on all editpdf tables and `*_marker` file areas (`document_services::get_file_area_and_id()`).

## Business rules and calculations

### Document lifecycle

```mermaid
stateDiagram-v2
    [*] --> Queued : submission Submitted (or grader opens and none exists)
    Queued --> Converting : worker picks job
    Converting --> Ready : all files converted and combined
    Converting --> Partial : some files excluded (listed)
    Converting --> Failed : no file usable or service down after 3 retries
    Failed --> Queued : admin or teacher presses Retry
    Ready --> Superseded : new submission fingerprint
    Partial --> Superseded : new submission fingerprint
```

### Annotation set lifecycle (per document version and layer)

```mermaid
stateDiagram-v2
    [*] --> Draft : first annotation
    Draft --> Draft : edit (autosave)
    Draft --> Published : grade saved with changes / Publish
    Published --> Draft : teacher edits again (published copy kept)
    Published --> Visible : grade released (021 FR-026)
    Visible --> Visible : Publish changes (student notified)
```

### Coordinates

```
stored point (x, y) in PDF points, unrotated page, origin top-left
viewer pixel = stored point × zoom × devicePixelRatio, then rotate by page rotation
output: FPDI page in points; rotation applied to page /Rotate and annotations transformed by the same matrix
```

### Defaults and limits

| Item | Default | Limit |
| --- | --- | --- |
| Source file for conversion | – | 50 MB |
| Combined pages | – | 300 |
| Conversion timeout | 60 s per file | 3 retries |
| Annotations per document | – | 2,000 |
| Pen points per stroke | – | 5,000 |
| Comment text | – | 2,000 chars, plain |
| Quick comments per user | – | 500 |
| Stamp size | 40 × 40 pt | 16–200 pt |
| Autosave debounce | 1.5 s | – |
| Undo depth | 50 | per session |
| Generated PDF retention (old versions) | 30 days | – |

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Open annotator, annotate, publish | teacher; assistant when `assistants_can_grade` | course (assistant: own groups; marker allocation if 116 on) |
| Discard draft changes | same as annotate | same |
| Manage own quick comments | teacher, assistant | own |
| View released annotated PDF | student | own (or own group submission) |
| View any annotated PDF | teacher, assistant (G), org_manager, org_viewer, viewer, site_admin | course; org unit; site |
| Upload university stamps, configure conversion | site_admin | site |
| Retry failed conversion | teacher (own course), site_admin | course; site |

Abilities: reuse 002 `assignment.grade` and `assignment.view_submissions`; add `site.manage_document_conversion` to the 002 enum for site_admin (or fold into existing site settings ability).

Moodle: `mod/assign:grade` for every write action in `ajax.php`; students need `mod/assign:submit` for the read-only view.

## Data model

```sql
-- Conversion cache, keyed by content (FR-007)
create table document_conversions (
  id               bigint generated always as identity primary key,
  source_sha256    bytea not null,
  source_mime      text not null,
  target_format    text not null default 'pdf' check (target_format in ('pdf')),
  status           text not null check (status in ('queued','converting','complete','failed')),
  attempts         smallint not null default 0,
  error_code       text,                      -- 'timeout','unsupported','encrypted','too_large','service_down','corrupt'
  output_attachment_id bigint references attachments(id) on delete set null,
  page_count       integer check (page_count >= 0),
  converter        text,                      -- 'gotenberg', 'image', 'html', 'passthrough'
  duration_ms      integer,
  created_at       timestamptz not null default now(),
  updated_at       timestamptz not null default now(),
  unique (source_sha256, target_format)
);
create index document_conversions_status on document_conversions (status) where status in ('queued','converting','failed');

-- One combined document per submission version
create table annotation_documents (
  id                  bigint generated always as identity primary key,
  submission_id       bigint not null references assignment_submissions(id) on delete cascade,
  source_fingerprint  bytea not null,         -- sha256 over ordered file hashes + online text hash
  version_no          smallint not null check (version_no >= 1),
  status              text not null check (status in ('queued','converting','ready','partial','failed','superseded')),
  combined_attachment_id bigint references attachments(id) on delete set null,
  page_count          integer check (page_count between 0 and 300),
  page_rotations      smallint[] not null default '{}',   -- index = page - 1, values 0/90/180/270; small fixed array
  excluded_files      jsonb not null default '[]',        -- [{attachment_id, name, reason}] justified: short, read whole, never queried by field
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now(),
  unique (submission_id, version_no),
  unique (submission_id, source_fingerprint)
);

-- Layer = whose annotations (one per grader set; per marker with 116)
create table annotation_layers (
  id                 bigint generated always as identity primary key,
  document_id        bigint not null references annotation_documents(id) on delete cascade,
  marker_id          bigint references users(id) on delete set null,   -- null = the main (agreed) layer
  draft_version      integer not null default 0,     -- optimistic lock for saves
  published_version  integer,                        -- draft_version value at last publish
  published_at       timestamptz,
  published_by       bigint references users(id) on delete set null,
  output_attachment_id bigint references attachments(id) on delete set null,  -- current annotated PDF
  output_status      text check (output_status in ('queued','generating','ready','failed')),
  created_at         timestamptz not null default now(),
  updated_at         timestamptz not null default now()
);
create unique index annotation_layers_main on annotation_layers (document_id) where marker_id is null;
create unique index annotation_layers_marker on annotation_layers (document_id, marker_id) where marker_id is not null;

create table annotations (
  id             uuid primary key,                 -- client generated
  layer_id       bigint not null references annotation_layers(id) on delete cascade,
  page_no        integer not null check (page_no >= 1),
  kind           text not null check (kind in ('comment','highlight','pen','line','rectangle','oval','stamp')),
  colour         text not null check (colour in ('white','yellow','red','blue','black','brick','clear')),
  x1             numeric(8,2) not null,
  y1             numeric(8,2) not null,
  x2             numeric(8,2),
  y2             numeric(8,2),
  width          numeric(8,2),                     -- comment box width
  points         jsonb,                            -- pen only: [[x,y],...] justified: variable-length polyline read whole
  body           text check (body is null or length(body) between 1 and 2000),
  stamp_version_id bigint references annotation_stamp_versions(id) on delete restrict,
  is_published   boolean not null default false,   -- false = draft row, true = row in the published snapshot
  created_by     bigint references users(id) on delete set null,
  created_at     timestamptz not null default now(),
  updated_at     timestamptz not null default now(),
  check ((kind = 'comment') = (body is not null)),
  check ((kind = 'pen') = (points is not null)),
  check ((kind = 'stamp') = (stamp_version_id is not null))
);
create index annotations_layer_page on annotations (layer_id, is_published, page_no);
-- Publishing: delete published rows of the layer, insert copies of draft rows with new uuids and is_published = true,
-- in one transaction (draft ids stay stable for the editor).

create table annotation_stamps (
  id            bigint generated always as identity primary key,
  scope         text not null check (scope in ('system','university')),
  code          text not null unique,              -- 'tick','cross','question','good','see_me', or admin code
  label         jsonb not null,                    -- per locale; justified: 5 fixed locale keys
  is_active     boolean not null default true,
  created_at    timestamptz not null default now()
);
create table annotation_stamp_versions (
  id            bigint generated always as identity primary key,
  stamp_id      bigint not null references annotation_stamps(id) on delete restrict,
  attachment_id bigint not null references attachments(id) on delete restrict,
  created_at    timestamptz not null default now()
);

create table annotation_quick_comments (
  id          bigint generated always as identity primary key,
  user_id     bigint not null references users(id) on delete cascade,
  body        text not null check (length(body) between 1 and 2000),
  colour      text not null default 'yellow' check (colour in ('white','yellow','red','blue','clear')),
  position    integer not null default 0,
  created_at  timestamptz not null default now()
);
create index annotation_quick_comments_user on annotation_quick_comments (user_id, position);

-- 020 assignments
alter table assignments add column annotation_enabled boolean not null default true;
```

Notes:
- Group submissions: `annotation_documents.submission_id` points at the group submission row, so one document serves all members (FR-011). The student download checks membership through 108's `assignment_submission_members`.
- Grades link to layers implicitly: main layer = feedback for the submission's grade rows; 021 `assignment_grades` needs no FK.
- Moodle's 4 tables (`_annot`, `_cmnt`, `_quick`, `_rot`) and 12 file areas reduce to 6 tables and 3 stored files (combined PDF, annotated PDF, stamps).
- Actions: `QueueDocumentConversion`, `ConvertSourceFile` (job), `BuildCombinedDocument` (job), `SaveAnnotationChanges` (upserts and deletes with version check), `DiscardAnnotationDraft`, `PublishAnnotationLayer`, `GenerateAnnotatedPdf` (job), `CopyAnnotationsFromVersion`, `RotateDocumentPage`, `SaveQuickComment`, `DeleteQuickComment`, `UploadStamp`. Services: `ConversionClient` (HTTP, Gotenberg API), `AnnotatedPdfWriter` (FPDI + TCPDF or equivalent with Plex fonts). Query Builders: `AnnotationDocumentQueryBuilder` (`currentForSubmission()`), `AnnotationQueryBuilder` (`draftForPage()`, `publishedForLayer()`). DTOs: `AnnotationData`, `AnnotationChangesData` (upserts[], deletes[], base_version), `ConversionResultData`.

## Events, notifications and audit

| Domain event | Fired by | Notification | Audit key (060) |
| --- | --- | --- | --- |
| `DocumentConversionFailed` | ConvertSourceFile (after last retry) | in-app to the course's teachers once per submission: "report.docx could not be converted"; admin dashboard counter | `assignment.document.conversion_failed` (standard) |
| `AnnotationDocumentReady` | BuildCombinedDocument | broadcast to open grader pages (no user notification) | none |
| `AnnotationsSaved` | SaveAnnotationChanges | none | not logged per save (noise); counted daily |
| `AnnotationLayerPublished` | PublishAnnotationLayer | none until visible | `assignment.annotations.published` (layer, count, version) |
| `AnnotatedPdfGenerated` | GenerateAnnotatedPdf | none; if the grade is already visible: student "Your feedback for Essay 1 was updated" (021 FR-033 debounce) | `assignment.annotations.pdf_generated` |
| `AnnotationDraftDiscarded` | DiscardAnnotationDraft | none | `assignment.annotations.draft_discarded` |
| `AnnotationStampUploaded` | UploadStamp | none | `site.annotation_stamp.uploaded` |

Student "feedback available" is the 021 notification; annotation adds a line "Your marked PDF is ready" when a published layer exists.

Moodle: no editpdf events beyond the assign events; feedback messages from `assign::cron()`.

## Interface notes

- **Grader page** (desktop): annotator replaces the 021 preview on the start side; toolbar at the top of the preview, page thumbnails in a collapsible rail; status pill "Draft saved 10:42" / "Saving…" / "Offline: changes kept on this device". Tablet: full-width annotator, grade panel as slide-over; pen and highlight work with stylus, palm rejection by pointer type. Phone: read-only preview with comments list; annotation not offered below 600 px width.
- **Classic and Modern**: same annotator; Classic shows text labels under toolbar icons, Modern shows icons with tooltips and a command palette entry "Add quick comment".
- **RTL**: the toolbar and thumbnail rail mirror; the PDF page never mirrors; comment boxes use `dir="auto"`; keyboard: Alt+PageDown next page in every direction (page order is document order, not visual).
- **Student page**: "Annotated submission" card with View (opens browser viewer) and Download, plus an expandable "Comments (14)" list.
- **Admin**: Settings > Assignments > PDF annotation: on/off, conversion service URL, Test button, limits, stamps manager.
- **Accessibility**: every annotation reachable by Tab in the select tool; comments readable as a list; colour never the only cue (shapes and labels).

## Performance and Octane notes

- Conversion and PDF generation run only on the `documents` queue with its own workers (memory limit 1 GB, timeout 180 s), never on `exam`, `default` or in a web request. The conversion service runs as a separate container; Kani streams files to it from object storage.
- Deadline spike: 3,000 Submits in 10 minutes with 40% DOCX = 1,200 conversions; at 2 s each and 4 workers, the backlog clears in about 10 minutes. Grading starts later, so this is acceptable; the queue is visible in 061.
- Cache hits (FR-007) make reconversion of resubmitted identical files free.
- Grader page: pdf.js loads the combined PDF by HTTP range requests from the CDN-signed URL; annotations for a page come with one query (`annotations_layer_page` index), ≤ 4 queries per page load; next student's document metadata prefetched.
- Save annotation: one transaction, upserts by UUID, p95 < 100 ms; debounced client side.
- Storage: one combined PDF per submission version plus one annotated PDF per published layer; no page images (Moodle stores per grade: page PNGs, read-only PNG copies, combined, partial and download PDFs, per member in groups).
- Octane: PDF writer instantiated per job, fonts loaded from disk per job (no static font cache holding request data); the HTTP client has a per-request timeout.

## Edge cases

- **Encrypted or password-protected PDF**: excluded with reason "Protected PDF"; teacher downloads it.
- **Scanned PDF with no text layer**: annotatable; search in the viewer finds nothing (no OCR in this spec).
- **PDF with 400 pages**: exceeds 300; excluded with "Too many pages (400, limit 300)"; teacher may raise the limit per university.
- **Student uploads a 0-page or corrupt PDF**: excluded with "Cannot read this PDF".
- **Teacher annotates while conversion of a second file is still running**: annotations are on the current version; when the full document is ready, it is a new fingerprint only if files changed; otherwise the partial document is replaced in place only if no annotations exist yet, else a new version is created and annotations are copied by page.
- **Two teachers annotate the same student**: per-layer optimistic lock; the second save gets "Changed by Dr Lana at 10:42; reload".
- **Network drop during annotating**: unsaved changes kept in IndexedDB keyed by document and layer, retried when online; warning before leaving the page.
- **Grade released, then teacher edits annotations**: student keeps the old PDF until Publish (US-8.2).
- **Student unenrolled**: annotated PDF retained with the grade; not visible to the student.
- **Image larger than 40 megapixels**: excluded.
- **Online text with right-to-left content**: rendered to PDF with Plex Sans Arabic and correct direction before combining.
- **Comment marker near the page edge**: clamped inside the page box in output.
- **Assignment annotation turned off after annotations exist**: annotations kept and still shown to students if published; the annotator becomes read-only.

## Out of scope

- OCR of scanned work and text search in images – later.
- Handwriting recognition, AI-suggested comments (would follow the AI rule: draft only, teacher approves) – AI helper spec.
- Students annotating their own work or peer annotation – not planned.
- Annotating non-assignment files (forum attachments, quiz essay uploads) – a later extension of 033 manual grading could reuse this engine.
- Real-time co-annotation by two markers on one layer – not planned.

## Moodle import mapping

| Moodle (.mbz `assignfeedback_editpdf` subplugin) | Kani |
| --- | --- |
| `assignfeedback_editpdf_annot` (`gradeid`, `pageno`, `x`, `y`, `endx`, `endy`, `path`, `type`, `colour`, `draft = 0`) | `annotations` in the main layer of a new document for the graded attempt; points = pixel × 0.72; `pageno + 1`; `path` "x1,y1:x2,y2" → `points`; colour green → yellow for highlight, blue otherwise; `draft = 1` rows skipped |
| `assignfeedback_editpdf_cmnt` (`rawtext`, `width`, `colour`) | comment annotations; `width × 0.72`; `&lt;`/`&gt;` decoded |
| `assignfeedback_editpdf_rot` (`degree`) | `annotation_documents.page_rotations` |
| `assignfeedback_editpdf_quick` | `annotation_quick_comments` for the mapped user |
| `markid` rows (multi-marker) | per-marker layers when 116 is enabled, else skipped with a note |
| file area `download` (annotated PDF) | imported as the layer's `output_attachment_id` only if Kani cannot regenerate (missing source); otherwise regenerated |
| system stamps | not imported; stamp annotations map to the closest system stamp by file name or a generic "Imported stamp" |

## Open questions

1. Yellow and green: the brand forbids yellow and green as brand colours. Are yellow sticky notes and yellow highlights acceptable as a marking convention? Guess: yes for yellow (universal highlighter), no green. Shahab to decide.
2. Conversion service: self-hosted Gotenberg (LibreOffice) is the proposal; is a Docker sidecar acceptable for self-hosted universities on plain PHP-FPM? If not, PDF-only annotation with download for other formats.
3. Should the student also get the original combined PDF, or only the annotated one? Guess: only annotated plus their own original files (they have them).
4. Page limit 300 and file limit 50 MB: confirm with engineering faculties (large drawings).
5. Should teachers be allowed to annotate drafts (before Submit) to give formative feedback? Guess: no in this spec.
6. Rendering of Kurdish text in TCPDF must be verified with real Badini and Sorani comments before choosing the PDF writer.

## Changes needed in v1 specs

- **020**: `attachments` must store `sha256` (already required) and image EXIF orientation is applied only at conversion, not on upload; `SubmissionSubmitted` must carry the submission version fingerprint or enough to compute it.
- **021**: FR-019 preview component must be replaceable by the annotator; FR-026 visibility rule must also gate the annotated PDF and the comments list; download ZIP (FR-036) MAY include annotated PDFs when "Include feedback" is ticked.
- **061**: add the `documents` queue to the queue overview (FR-043) and health checks; add the conversion service health check.
- **002**: add an ability for site document conversion settings, or confirm it is covered by site settings management.
