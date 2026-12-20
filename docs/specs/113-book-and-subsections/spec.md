# Book and subsections

Spec ID: 113 | Status: Draft | Version scope: later | Depends on: 002 (abilities), 010 (courses, sections, positions, outline cache, recycle bin), 011 (content items, rich-text editor, sanitiser, files, ContentTypeHandler), 012 (course copy hooks), 013 (completion and access rules), 050 (notifications), 060 (audit log), 061 (site settings). Optional link: 115 (tags on chapters).

## 1. Summary

Two course-structure features that make long courses easier to read and organise.

- **Book:** one content item that holds many chapters (one level of sub-chapters), with a table of contents, previous/next navigation, chapter numbering, a printable view, import from HTML files and export back to HTML. Lecturers use it for lecture notes and lab manuals instead of 20 separate pages.
- **Subsections:** a collapsible group of items inside a section (one level only), for example "Week 3 > Lab", so that a section with 25 items stays readable.

Why later: kani-mapping lists "book, subsections" in "Later" item 10; the brief's v1 content (pages, files, links, videos) covers the pilot. The v1 schema already reserves type `subsection` and `course_sections.position = NULL` for child sections (010 FR-039, 011 FR-001), so subsections are cheap: about 1 week. Book is about 2 weeks. Build both together after H5P (105), when lecturers move full Moodle courses with `.mbz` import (later item 9), because many Moodle courses contain books.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Sets book defaults (numbering options); acts as teacher in any course |
| registrar | No role here |
| org_manager | Acts as teacher in courses of their unit (010 permissions) |
| org_viewer | Reads books and subsections, hidden chapters included |
| teacher | Creates books and chapters, imports, exports, prints; creates, renames, moves, hides and deletes subsections |
| assistant | Reads, including hidden chapters; edits only when `assistants_can_edit_content` is on |
| student | Reads visible chapters, navigates, prints; sees subsections as collapsible groups |
| viewer | Reads like assistant, no editing |
| guest | No access (public courses later) |

## 3. User stories

### US-1 (P1) Create a book with chapters
As a teacher, I want to write a book with chapters so that my lecture notes are in one item with a table of contents.

Acceptance scenarios:
1. Given Dr Ahmed is editing CS201, When he adds a "Book" titled "Data Structures notes" to Section 1 with numbering "Numbers", Then the item is created and he is taken straight to "Add chapter" (a book with no chapters opens the chapter form for editors).
2. Given the book, When he adds chapter "Arrays" with body text and saves, then adds "Linked lists" after it, Then the table of contents shows "1. Arrays" and "2. Linked lists".
3. Given he adds "Singly linked" after "Linked lists" with "Sub-chapter" ticked, Then the table of contents shows "2.1. Singly linked" indented under chapter 2.
4. Given the first chapter of a book, When he opens its edit form, Then the "Sub-chapter" box is disabled with the note "The first chapter cannot be a sub-chapter".
5. Given a chapter title of 300 characters, When he saves, Then he sees "Title must be 255 characters or fewer".
6. Given a chapter body that contains `<script>alert(1)</script>` and an `onclick` attribute, When he saves, Then both are removed by the 011 sanitiser and the chapter saves.

### US-2 (P1) Read a book
As a student, I want to move through chapters with a table of contents and next/previous buttons so that I can read on my phone.

Acceptance scenarios:
1. Given the book has chapters 1, 1.1, 2 and Hevi opens it, Then chapter 1 is shown with "Next: 1.1 ..." and no "Previous".
2. Given Hevi is on chapter 2 (the last visible chapter), Then the page shows "Finish" which returns to the course page.
3. Given a 360 px wide phone, When Hevi taps "Contents", Then the table of contents opens in a drawer with the current chapter marked; in Classic style on desktop it is a sidebar.
4. Given a chapter is hidden, When Hevi requests its URL directly, Then she gets 404 and next/previous skip it.
5. Given the book's "Custom titles" setting is on, Then the chapter title is not printed above the body (the body holds its own heading); the table of contents still shows titles.

### US-3 (P1) Hide and show chapters
As a teacher, I want to hide a chapter until I have covered it in class.

Acceptance scenarios:
1. Given chapter 2 with sub-chapters 2.1 and 2.2, When Dr Ahmed hides chapter 2, Then 2, 2.1 and 2.2 are hidden from students; with numbering "Numbers", editors see them numbered "x", "x.1", "x.2" and dimmed, and student numbering becomes 1, 2 for the remaining visible chapters.
2. Given chapter 2 is hidden, When he shows only sub-chapter 2.1, Then 2.1 stays hidden for students because its parent is hidden, and the editor sees the note "Hidden because its chapter is hidden".
3. Given he shows chapter 2 again, Then 2.1 and 2.2 return to their own visibility (2.2 stays hidden if it was hidden on its own).

### US-4 (P1) Reorder and delete chapters
As a teacher, I want to reorder chapters and delete wrong ones.

Acceptance scenarios:
1. Given chapters 1 (with 1.1, 1.2), 2, 3, When Dr Ahmed drags chapter 1 below chapter 2, Then the order is 2, 1, 1.1, 1.2, 3 and numbering updates to 1 (old 2), 2, 2.1, 2.2, 3.
2. Given he drags sub-chapter 1.2 to the top of the book, Then the move is refused with "A sub-chapter cannot be first in a book".
3. Given he drags sub-chapter 1.1 below chapter 3, Then it becomes sub-chapter 3.1.
4. Given chapter 1 has 2 sub-chapters, When he deletes chapter 1 and confirms, Then the chapter and its 2 sub-chapters are deleted and he sees "Chapter "Arrays" and its 2 sub-chapters were deleted".
5. Given he deletes chapter 1 and chooses "Keep sub-chapters", Then 1.1 becomes chapter 1 (promoted), and 1.2 becomes its sub-chapter. (Kani differs: Moodle always deletes sub-chapters with their chapter.)

### US-5 (P2) Print or save as PDF
As a student, I want to print the whole book or one chapter so that I can study offline.

Acceptance scenarios:
1. Given Hevi opens "Print book", Then a print-friendly page shows the book title, description, table of contents and every visible chapter in order with numbering, using print CSS (no navigation, A4 margins), and the browser print dialog can save it as PDF.
2. Given "Print this chapter" on chapter 2, Then only chapter 2 (and not its sub-chapters) is printed with its full title "2. Linked lists".
3. Given a hidden chapter, When a student opens the print URL of that chapter, Then 404; teachers can print it with a "Hidden" marker.
4. Given the book is in Sorani, Then the print page is `dir="rtl"`, uses IBM Plex Sans Arabic and Western digits in numbering.

### US-6 (P2) Import chapters from HTML files
As a teacher, I want to import my existing HTML notes into a book so that I do not paste 30 chapters by hand.

Acceptance scenarios:
1. Given a ZIP with `01-intro.html`, `02-arrays.html`, `03-lists.html` and an `images/` folder, When Dr Ahmed imports with "Each HTML file is a chapter", Then 3 chapters are appended in natural order of file names, titles come from each file's `<title>` (or the file name without extension), images referenced by `src` are attached to the chapter, and links between the files become links between chapters.
2. Given a ZIP with folders `01-intro/index.html` and `02-arrays/index.html`, When he imports with "Each folder is a chapter", Then each folder's `index.html` (else `index.htm`, else `Default.htm`, else the first HTML file) becomes one chapter.
3. Given a file named `02-arrays_sub.html` or a folder `02-arrays_sub/`, Then the chapter is imported as a sub-chapter (unless it would be first).
4. Given one HTML file with `<h1>` and `<h2>` headings, When he imports with "One HTML file, split by headings", Then each `<h1>` starts a chapter and each `<h2>` a sub-chapter. (Kani adds this; Moodle's option is commented out with a TODO in `tool/importhtml`.)
5. Given a file encoded in Windows-1256 with `<meta charset="windows-1256">`, Then the Arabic text is converted to UTF-8 correctly.
6. Given the ZIP contains `notes.php` or a `<script>` tag, Then the PHP file is ignored, the script is removed by the sanitiser, and the import report lists both.

### US-7 (P3) Export a book
As a teacher, I want to download a book as a ZIP of HTML files so that I can reuse it elsewhere or re-import it.

Acceptance scenarios:
1. Given a book with 3 chapters and 1 sub-chapter, When Dr Ahmed exports, Then he downloads `data-structures-notes.zip` with `01-arrays.html`, `02-linked-lists.html`, `02-01-singly-linked_sub.html`, an `index.html` table of contents and a `files/` folder, which imports back into an identical book (US-6 format).

### US-8 (P1) Group items in a subsection
As a teacher, I want to put the lab items of a week into a collapsible subsection so that the week section stays short.

Acceptance scenarios:
1. Given Section "Week 3" with 12 items, When Dr Ahmed chooses Add > "Subsection" and types "Lab", Then a subsection item "Lab" is created at the end of Week 3 with an empty child section, shown expanded to editors.
2. Given the subsection, When he drags "Lab sheet.pdf" and "Lab quiz" into it, Then they move into the child section, keep their settings, and the Week 3 list shows "Lab (2 items)" collapsed for students.
3. Given he opens the Add menu inside the subsection "Lab", Then "Subsection" is not offered (one level only), and a direct API call returns 422 "Subsections cannot contain subsections".
4. Given he drags the subsection "Lab" into another subsection, Then the move is refused with "Cannot move a subsection into another subsection".
5. Given he renames the subsection to "Practical", Then the title changes everywhere it appears (course index, outline, breadcrumbs).

### US-9 (P1) Hide, restrict and delete a subsection
As a teacher, I want to hide or date-restrict a whole subsection so that all its items open together.

Acceptance scenarios:
1. Given the subsection "Lab" with 3 visible items, When Dr Ahmed hides the subsection, Then students see none of the 3 items, and each item keeps its own visibility setting for when it is shown again.
2. Given "Lab" is set "Available from 10 March 2027 08:00" (Asia/Baghdad), When Hevi opens Week 3 on 9 March, Then she sees "Lab" with "Available from 10 March 2027, 08:00" and cannot open its items.
3. Given "Lab" contains 3 items, When he deletes the subsection, Then the confirmation says "This will delete Lab and the 3 items in it", and after confirming, the subsection and its items go to the recycle bin as one entry; restoring it restores all 4.
4. Given "Lab" is hidden but item "Lab quiz" inside is visible, When the course completion progress is computed for Hevi, Then "Lab quiz" is not counted (hidden items are excluded, 013).

### US-10 (P2) Students collapse and expand subsections
As a student, I want subsections to remember whether I opened them so that the course page stays tidy.

Acceptance scenarios:
1. Given Hevi expands "Lab" and reloads the page, Then it stays expanded on that device.
2. Given a subsection contains the highlighted item from a deadline link, When Hevi follows the link, Then the subsection opens and scrolls to the item.

## 4. Functional requirements

### 4.1 Book item

- **FR-001** A Book MUST be a content item of type `book` with a detail row in `content_books`: `numbering` in (`none`, `numbers`, `bullets`, `indented`) and `custom_titles` boolean (default false).
  - Moodle: `book.numbering` (`BOOK_NUM_NONE = 0`, `NUMBERS = 1`, `BULLETS = 2`, `INDENTED = 3` in `public/mod/book/locallib.php`), `book.customtitles` default 0.
- **FR-002** New books MUST default to the site setting `book.default_numbering` (default `numbers`); the select MUST offer only values in `book.numbering_options` (default all four), plus the book's current value if it was removed from the list.
  - Moodle: `book/numbering` default `BOOK_NUM_NUMBERS`, `book/numberingoptions` multiselect (`public/mod/book/settings.php`); `mod_form.php` adds the current value back.
- **FR-003** Book MUST NOT have a grade or group mode. Completion conditions: manual, or on view (FR-030).
  - Moodle: `book_supports()`: `FEATURE_GROUPS => false`, `FEATURE_GRADE_HAS_GRADE => false`, `FEATURE_COMPLETION_TRACKS_VIEWS => true`.
- **FR-004** `navstyle` MUST NOT be implemented. Moodle keeps `book.navstyle` in the table and lang strings but no longer offers it in `mod_form.php`; Kani always uses text previous/next buttons with chapter titles.
- **FR-005** A book MAY have at most `book.max_chapters` chapters (site setting, default 300).

### 4.2 Chapters

- **FR-010** A chapter MUST have title (1 to 255 characters after trim), body (sanitised HTML from the 011 editor, required, same non-empty rule as a Page), `is_subchapter`, `is_visible`, position, `import_source` (nullable), timestamps.
  - Moodle: `edit_form.php`: title required, `maxlength` 1333, content required; `book_chapters` columns. Kani differs: 255 like other titles (011 FR-002); body is cleaned on save (Moodle uses `noclean => true` in `edit.php` and `view.php`).
- **FR-011** "Add chapter" MUST insert after the current chapter (or at the end) and shift later positions by one, in one transaction that locks the book row.
  - Moodle: `edit.php`: `UPDATE {book_chapters} SET pagenum = pagenum + 1 WHERE bookid = ? AND pagenum >= ?` then insert, without a lock.
- **FR-012** The first chapter (position 0) MUST NOT be a sub-chapter. Create, move, import and delete MUST keep this true; the edit form MUST disable the box for position 0.
  - Moodle: `book_preload_chapters()` forces `subchapter = 0` on the first record and writes it back during page view; `edit_form.php` shows `subchapternotice`. Kani differs: enforced in Actions on write, never repaired during reads.
- **FR-013** Positions MUST be dense 0..n−1 per book with a deferrable unique constraint, like 010 positions.
  - Moodle: `book_preload_chapters()` renumbers `pagenum` and updates rows on every view.
- **FR-014** Each chapter body's embedded files MUST use 011 `files` with owner `book_chapter_id`.
  - Moodle: file area `mod_book/chapter`, item id = chapter id, `@@PLUGINFILE@@` rewriting.

### 4.3 Visibility and numbering

- **FR-020** A sub-chapter's effective visibility MUST be `own is_visible AND parent chapter is_visible`. Hiding a chapter MUST NOT write to its sub-chapters' rows.
  - Moodle: `show.php` copies the chapter's `hidden` value onto every following sub-chapter, and `book_preload_chapters()` forces `hidden = 1` on sub-chapters of a hidden chapter and saves it. So showing a chapter again also shows sub-chapters that were hidden on purpose. Kani differs: computed visibility keeps each sub-chapter's own setting (US-3 scenario 3).
- **FR-021** Numbering MUST follow section 5.2. Students MUST see numbers computed over visible chapters only; editors see hidden chapters with "x" (numbers style) or no number.
  - Moodle: `book_preload_chapters()` assigns `$ch->number = 'x'` for hidden chapters with `BOOK_NUM_NUMBERS`, else null; `book_get_chapter_title()` joins parent and own numbers with "." and appends ". ".
- **FR-022** Chapter display title with numbering `numbers` MUST be `"{parent}.{n}. {title}"` for sub-chapters and `"{n}. {title}"` for chapters; `bullets` and `indented` affect only the table of contents style; `none` shows titles only.
- **FR-023** Students MUST receive 404 for hidden chapters (effective), and the default chapter on opening MUST be the first visible chapter. Staff with `course.view_hidden` MUST see hidden chapters dimmed with a "Hidden" badge.
  - Moodle: `view.php` throws `errorchapter` for hidden chapters without `mod/book:viewhiddenchapters` (teacher, editingteacher, manager); chooses the first non-hidden chapter.
- **FR-024** When `custom_titles` is false, the view MUST print the chapter title as a heading (parent title then sub-chapter title for sub-chapters); when true, no title heading is printed.
  - Moodle: `view.php` prints `heading($currtitle)` and for sub-chapters both parent and sub titles.

### 4.4 Navigation and completion

- **FR-030** With `complete_on_view` (013), the book MUST be marked viewed when the student opens the last effectively visible chapter. Opening the book without a chapter, or any other chapter, MUST NOT complete it.
  - Moodle: `book_view()` calls `set_module_viewed()` only when `helper::is_last_visible_chapter()` ("We cheat a bit here in assuming that viewing the last page means the user viewed the whole book").
- **FR-031** Each chapter view MUST record `BookChapterViewed` (feeds 062 views rollup with item type `content`, item id = book item id) and the first open MUST record `ContentItemViewed`.
  - Moodle: events `course_module_viewed` (open without chapter) and `chapter_viewed`.
- **FR-032** Previous and next MUST skip effectively hidden chapters for students; the last visible chapter shows "Finish" back to the course page at the book's section.
- **FR-033** The table of contents MUST be loaded with the chapter in one query (titles, levels, visibility, no bodies) and cached per book under `book:{id}:toc:v{toc_version}`.

### 4.5 Move and delete

- **FR-040** Moving a chapter MUST move it together with its sub-chapters as one block; moving a sub-chapter moves it alone. A move that would put a sub-chapter at position 0 MUST be refused.
  - Moodle: `move.php` swaps the chapter block (chapter plus following sub-chapters) with the previous or next chapter block, or moves a sub-chapter by one place; only up and down by one step. Kani differs: drag and drop to any position, plus keyboard "Move up" and "Move down" buttons with the same results as Moodle for one step.
- **FR-041** A sub-chapter dropped after another chapter's block becomes that chapter's sub-chapter; a chapter dropped inside another chapter's block MUST be placed after that block (it never splits a block).
- **FR-042** Deleting a chapter MUST ask whether to delete its sub-chapters (default) or keep them (first kept sub-chapter is promoted to chapter); then delete files and tags of the deleted rows in one transaction.
  - Moodle: `delete.php` deletes the chapter and every following sub-chapter until the next chapter, their files and tags, fires `chapter_deleted` for each, and shows `chapterandsubchaptersdeleted` with the count.
- **FR-043** Chapter deletes MUST be permanent after confirmation (the book itself uses the 011 bin). The confirmation MUST state the number of sub-chapters affected.

### 4.6 Print

- **FR-050** Print book and print chapter MUST be available to every user who can view the book; output follows US-5, hidden chapters excluded for students.
  - Moodle: `tool/print/index.php`; `booktool/print:print` (guest, student, teacher, editingteacher, manager); `require_capability('mod/book:viewhiddenchapters')` for a hidden chapter; events `book_printed`, `chapter_printed`.
- **FR-051** Server-side PDF generation is out of scope; the print page MUST be designed for the browser's "Save as PDF" (A4, page break before each top-level chapter, links shown as text after the link in print CSS).

### 4.7 Import

- **FR-060** Import MUST accept one ZIP (max `uploads.site_max_bytes`) and three modes: `files` (default), `folders`, `single_file`; it MUST run as a queued job (`default` queue) and report progress and a summary (chapters created, files attached, items skipped with reasons).
  - Moodle: `tool/importhtml/import_form.php` offers types 1 (`typezipdirs`) and 2 (`typezipfiles`, default); type 0 (`typeonefile`) is commented out; `toolbook_importhtml_import_chapters()` has `// TODO: process h1 as main chapter and h2 as subchapters` for type 0. Import runs inside the web request.
- **FR-061** File selection MUST follow Moodle: only HTML files (`.html`, `.htm`, `.xhtml`); mode `files` uses top-level HTML files; mode `folders` uses one file per top-level folder (`index.html`, `index.htm`, `Default.htm`, else first by natural sort); files deeper than one folder are ignored as chapters; ordering is natural sort by path.
  - Moodle: `toolbook_importhtml_get_chapter_files()` with `core_collator::SORT_NATURAL`.
- **FR-062** A path ending in `_sub` (file name before extension or folder name) MUST be imported as a sub-chapter, except when it would be the first chapter of the book.
  - Moodle: `preg_match('/_sub(\/|\.htm)/i', $chapter->importsrc)`.
- **FR-063** Title MUST come from `<title>`, else the first `<h1>`, else the file name without extension, cut to 255 characters. (Moodle uses `<title>` else the path.)
- **FR-064** Encoding MUST be detected from `<meta charset>` or `http-equiv` content type and converted to UTF-8; invalid bytes are dropped.
  - Moodle: `toolbook_importhtml_fix_encoding()`.
- **FR-065** Referenced files (`src`, `href` to non-HTML files) inside the ZIP MUST be attached to the chapter as 011 files and rewritten to `data-file-id`; links to other imported HTML files MUST become links to those chapters (keeping `#anchor`); absolute URLs stay as they are.
  - Moodle: relinking loop over `(src|codebase|name|href)` and chapter relinking by `importsrc`. Kani differs: `<link rel="stylesheet">` from `<head>` is NOT imported (Moodle copies it into the body via `toolbook_importhtml_parse_styles()`); styles are dropped by the sanitiser.
- **FR-066** Imported chapters MUST be appended after the existing chapters (or after the chapter chosen in the import form) and run through the sanitiser.

### 4.8 Export (P3)

- **FR-070** Export MUST produce a ZIP that FR-060 mode `files` re-imports into the same structure (file names `NN-slug.html`, sub-chapters `NN-MM-slug_sub.html`, `index.html` table of contents, `files/` folder), each HTML file with `<meta charset="utf-8">`, `<title>`, `lang` and `dir` set.
  - Moodle: `booktool_exportimscp` builds an IMS content package (`imsmanifest.xml`); `booktool/exportimscp:export` has no default archetypes, so only admins can export by default. Kani differs: IMS packages are "never" in kani-mapping; plain HTML round-trips with import.
- **FR-071** Export MUST be available to staff with `course.edit_content` in the course; hidden chapters are included and marked with `data-hidden="true"`.

### 4.9 Subsections

- **FR-080** A subsection MUST be a content item of type `subsection` whose detail row `content_subsections` points to a child `course_sections` row with `position = NULL` in the same course.
  - Moodle: `mod_subsection` instance owns a delegated section (`course_sections.component = 'mod_subsection'`, `itemid = subsection.id`), created by `formatactions::section()->create_delegated()` in `subsection_add_instance()`.
- **FR-081** Creating a subsection inside a child section, or moving a subsection item into a child section, MUST be refused (one level). A DB trigger on `content_items` MUST also reject a `subsection` item whose `section_id` is a child section.
  - Moodle: `permission::can_add_subsection()` returns false when `$section->is_delegated()`; `stateactions::cm_move()` throws `subsectionmoveerror` ("Cannot move this subsection on another subsection").
- **FR-082** The subsection title MUST be stored once, on `content_items.title` (1 to 255 characters, required); the child section's `title` MUST be NULL and its display name MUST come from the item.
  - Moodle: name is kept in both `subsection.name` and `course_sections.name` and synchronised by hooks (`after_cm_name_edited_handler`, `sectiondelegatemodule::preprocess_section_name()`). Kani differs: one source, nothing to sync.
- **FR-083** A subsection MUST NOT have a description, completion, grade or group mode. Child section `summary` MUST stay NULL.
  - Moodle: `subsection_supports()`: `FEATURE_MOD_INTRO => false`, `FEATURE_COMPLETION => false`, `FEATURE_GROUPS => false`; since 5.2 subsection descriptions are migrated to a "Text and media area" (`migrate_subsection_descriptions_task`) or removed.
- **FR-084** Visibility and availability MUST be set on the subsection item only; for students an item inside a subsection is visible when `parent section visible AND subsection item visible AND item visible` and available when the subsection item's rules and the item's rules both pass (013 order: section, then subsection, then item).
  - Moodle: `sectiondelegatemodule::section_updated()` copies `visible` and `availability` between the cm and the delegated section in both directions, and `subsection_update_instance()` writes availability to the section. Kani differs: rules live on one row and are combined at evaluation.
- **FR-085** The subsection item MUST render inline on the course page as a collapsible group with its title, item count for students (visible items only), availability text when restricted, and its items in order; it MUST have no view page.
  - Moodle: `subsection_cm_info_dynamic()` sets `set_no_view_link()`; `subsection_cm_info_view()` renders the delegated section as the cm content.
- **FR-086** Items MUST move freely between sections and subsections of the same course (010 move rules); moving a subsection moves its child section with all items. A subsection MAY be moved to any top-level section.
- **FR-087** Deleting a subsection MUST soft-delete the item, its child section and every non-deleted item inside with one `delete_batch_id`; restore MUST restore them together; the confirmation MUST show the number of items inside.
  - Moodle: `subsection_delete_instance()` deletes the delegated section through `formatactions::section()->delete()`, which deletes its modules; strings `cmdelete_subsectiontitle`, `cmdelete_info`.
- **FR-088** Deleting a top-level section MUST also delete its subsections and their items in the same batch (010 FR-030 extended).
- **FR-089** Child sections MUST NOT count toward `courses.max_sections`, MUST NOT get week dates, MUST NOT appear in the section list of the course index, and MUST NOT be highlightable.
  - Moodle: `sectionactions::get_last_section_number($includedelegated)` filters `component IS NULL`.
- **FR-090** "Add subsection" MUST be offered in the add menu of every top-level section and between items ("Add here"), and MUST be quick-create (title only, no form).
  - Moodle: `before_activitychooserbutton_exported_handler` adds the action; `FEATURE_QUICKCREATE => true`.
- **FR-091** Duplicating a subsection (010 FR-040) MUST duplicate its items into a new child section, title + " (copy)".
- **FR-092** Completion progress (013) MUST count trackable items inside subsections like any other item, subject to FR-084 visibility.
- **FR-093** Collapse state for students MUST be stored on the device (`localStorage` key `kani:sub:{course}:{item}`), default collapsed for students and expanded for editors in editing mode. A deep link to an item inside MUST expand its subsection.

### 4.10 Copy and reset

- **FR-100** Course copy (012) MUST copy books with all chapters (bodies, files, visibility, positions) and subsections with child sections and items; IDs are remapped and inter-chapter links rewritten to the new chapter ids.
- **FR-101** Course reset has nothing to remove for books or subsections (no user data). Chapter tags (115) are kept.
  - Moodle: `book_reset_userdata()` only offers "Remove all book tags".

## 5. Business rules and calculations

### 5.1 Chapter structure invariants

1. Positions 0..n−1, dense, unique per book.
2. `position = 0` → `is_subchapter = false`.
3. The parent of a sub-chapter is the nearest earlier chapter with `is_subchapter = false` (derived, not stored).
4. `toc_version` on `content_books` increments in every structural transaction (add, move, delete, visibility, title change).

### 5.2 Numbering algorithm (students: over effectively visible chapters; editors: over all)

```
i = 0
for ch in chapters ordered by position:
    if not ch.is_subchapter:
        j = 0
        if visible_for_viewer(ch): i += 1; ch.number = i
        else: ch.number = (numbering == 'numbers') ? 'x' : null
    else:
        if visible_for_viewer(ch): j += 1; ch.number = j
        else: ch.number = (numbering == 'numbers') ? 'x' : null
display = numbering == 'numbers'
          ? join('.', [parent.number?, ch.number?]) + '. ' + title
          : title
```

For students hidden chapters are not listed, so 'x' never appears to them. Example: chapters A, B (hidden), C with sub C1 → students see "1. A", "2. C", "2.1. C1"; editors see "1. A", "x. B", "2. C", "2.1. C1".

Moodle: `book_preload_chapters()` and `book_get_chapter_title()`.

### 5.3 Move algorithm

```
block(ch) = [ch] + following rows while is_subchapter       (ch is a chapter)
block(sub) = [sub]
remove block from list; insert at target index t
  if moved block is a chapter block and t falls inside another chapter's block:
      t = end of that block
if list[0].is_subchapter: reject
renumber positions 0..n-1 in one UPDATE ... CASE
```

### 5.4 Book completion state

```mermaid
stateDiagram-v2
    [*] --> not_viewed
    not_viewed --> viewed: student opens last visible chapter
    viewed --> viewed: further views
    viewed --> not_viewed: teacher resets completion (013 override)
```

If the teacher later adds a chapter after the one the student read last, completion stays (013: completion is not revoked by content changes).

### 5.5 Subsection visibility for students

```
item_in_subsection_visible =
      section_visible(parent_section)
  AND sub_item.deleted_at IS NULL AND sub_item.is_visible
  AND item.deleted_at IS NULL AND item.is_visible
item_in_subsection_available =
      section_rules(parent_section) AND item_rules(sub_item) AND item_rules(item)
```

### 5.6 Defaults and limits

| Setting | Default |
| --- | --- |
| `book.default_numbering` | `numbers` |
| `book.numbering_options` | none, numbers, bullets, indented |
| `book.max_chapters` | 300 |
| Chapter title | 1 to 255 characters |
| Import ZIP | site upload maximum; 1,000 HTML files; 500 MB unzipped |
| Subsection nesting | 1 level |
| Custom titles | off |

## 6. Permissions

No new abilities; everything maps to 002 abilities.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create or edit a book, add, edit, move, hide, delete chapters (`course.edit_content`) | teacher; assistant when `assistants_can_edit_content`; site_admin, org_manager acting in course | course / org unit / site |
| Import chapters | same as above | course |
| Export book | same as above | course |
| Read book, print visible chapters | every course member who can view the item (013) | course |
| Read and print hidden chapters (`course.view_hidden`) | teacher, assistant, viewer, org_manager, org_viewer, registrar, site_admin | course / org unit / site |
| Add, rename, move, hide, restrict, delete subsections (`course.edit_content`) | teacher; assistant when switch on; site_admin, org_manager acting in course | course |
| Change book site defaults | site_admin | site |

Moodle: `mod/book:addinstance` and `mod/book:edit` (RISK_XSS; editingteacher, manager), `mod/book:read` (guest, frontpage, student, teacher, editingteacher, manager), `mod/book:viewhiddenchapters` (teacher, editingteacher, manager), `booktool/importhtml:import` (RISK_XSS; editingteacher, manager), `booktool/print:print` (all), `booktool/exportimscp:export` (no archetypes); `mod/subsection:addinstance` checked in `permission::can_add_subsection()`.

## 7. Data model

PostgreSQL, one database per university, no `university_id`. Query Builders: `BookChapterQuery` (`ofBook`, `visibleFor(User)`, `toc()`), plus 010/011 builders for subsections (`CourseSectionQuery::topLevel()`, `childOf(item)`).

### 7.1 `content_books` (detail table, 011 pattern)

| Column | Type | Notes |
| --- | --- | --- |
| content_item_id | bigint PK | FK (content_item_id, type) → content_items(id, type) ON DELETE CASCADE |
| type | text NOT NULL DEFAULT 'book' | CHECK (type = 'book') |
| numbering | text NOT NULL DEFAULT 'numbers' | CHECK IN ('none','numbers','bullets','indented') |
| custom_titles | boolean NOT NULL DEFAULT false | |
| toc_version | integer NOT NULL DEFAULT 1 | cache key |

### 7.2 `book_chapters`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| book_id | bigint NOT NULL FK content_books(content_item_id) ON DELETE CASCADE | |
| position | integer NOT NULL | CHECK (position >= 0) |
| is_subchapter | boolean NOT NULL DEFAULT false | CHECK (position > 0 OR NOT is_subchapter) |
| title | text NOT NULL | CHECK (char_length(title) BETWEEN 1 AND 255) |
| body | text NOT NULL | sanitised HTML |
| is_visible | boolean NOT NULL DEFAULT true | own setting (FR-020) |
| import_source | text NULL | path inside the imported ZIP; CHECK (char_length(import_source) <= 1024) |
| copied_from_chapter_id | bigint NULL FK book_chapters(id) ON DELETE SET NULL | 012 link rewriting |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Constraints: UNIQUE (book_id, position) DEFERRABLE INITIALLY DEFERRED. Index (book_id, position) covering (id, title, is_subchapter, is_visible) for the TOC query (`INCLUDE`).

The `position > 0 OR NOT is_subchapter` check is DEFERRABLE through a constraint trigger, because a move renumbers rows in one statement.

### 7.3 Change to 011 `files`

Add owner column `book_chapter_id bigint NULL FK book_chapters(id) ON DELETE CASCADE` to the `num_nonnulls(...) = 1` CHECK; purpose `embedded` or `attachment` (imported files that are not referenced inline are discarded).

### 7.4 `book_imports`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| book_id | bigint NOT NULL FK content_books(content_item_id) ON DELETE CASCADE | |
| file_id | uuid NOT NULL FK files(id) ON DELETE CASCADE | the uploaded ZIP (temporary owner kept until done) |
| mode | text NOT NULL | CHECK IN ('files','folders','single_file') |
| insert_after_chapter_id | bigint NULL FK book_chapters(id) ON DELETE SET NULL | |
| status | text NOT NULL DEFAULT 'queued' | CHECK IN ('queued','running','done','failed') |
| report | jsonb NULL | `{"created":3,"files":5,"skipped":[{"path":"notes.php","reason":"not_html"}]}`; JSONB justified: free-form report |
| requested_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at | timestamptz NOT NULL | |
| finished_at | timestamptz NULL | |

### 7.5 `content_subsections` (detail table)

| Column | Type | Notes |
| --- | --- | --- |
| content_item_id | bigint PK | FK (content_item_id, type) → content_items(id, type) ON DELETE CASCADE |
| type | text NOT NULL DEFAULT 'subsection' | CHECK (type = 'subsection') |
| course_id | bigint NOT NULL | |
| child_section_id | bigint NOT NULL UNIQUE | FK (child_section_id, course_id) → course_sections(id, course_id) ON DELETE CASCADE |

Plus a FK (content_item_id, course_id) → content_items(id, course_id) so the item and child section are in the same course.

Triggers (backup to the Actions):
- `content_subsections_child_has_null_position`: child section must have `position IS NULL`.
- `content_items_no_nested_subsection`: on INSERT or UPDATE OF section_id where `type = 'subsection'`, reject when `section_id` belongs to a `content_subsections.child_section_id`.

### 7.6 Changes to 010 `course_sections`

No new columns. Rule: `position IS NULL` ⇔ the section is the child of exactly one `content_subsections` row (checked by a deferred constraint trigger). `title` and `summary` stay NULL for child sections.

### 7.7 Laravel structure

- Actions: `CreateBook`, `UpdateBookSettings`, `AddChapter`, `UpdateChapter`, `MoveChapter`, `SetChapterVisibility`, `DeleteChapter`, `ImportBookChapters` (job), `ExportBook` (job, streamed ZIP), `CreateSubsection`, `MoveItem` (010, extended with nesting rule), `DeleteSubsection` (uses 010 batch delete).
- DTOs: `BookData`, `ChapterData`, `TocEntryData` (id, title, display_number, level, is_visible_effective), `BookImportData`, `SubsectionData`.
- `ContentTypeHandler` for `book` (`viewMarksViewed` = only on last visible chapter, `supportsCompletion = [view]`, `copyInto`, `searchableText` = chapter titles and bodies) and `subsection` (`supportsCompletion = []`, no view page).

## 8. Events, notifications and audit

| Domain event | Fired by | Notification | Audit (060) |
| --- | --- | --- | --- |
| `ContentItemCreated` / `Updated` (book, subsection) | 011 Actions | 011 "Notify students" option | `content_item.created` / `updated` |
| `BookChapterCreated` | AddChapter, import | if "Notify students" ticked on the chapter form: "New chapter in {book}: {title}" (011 `content.updated` template) | `book.chapter.created` |
| `BookChapterUpdated` | UpdateChapter, SetChapterVisibility | same option | `book.chapter.updated` (fields changed; body as "(updated)") |
| `BookChapterMoved` | MoveChapter | none | `book.chapter.moved` (from, to) |
| `BookChapterDeleted` | DeleteChapter | none | `book.chapter.deleted` (title, sub-chapters deleted or promoted) |
| `BookChapterViewed` | view controller | none | not audited; 062 views |
| `BookPrinted` | print controller | none | not audited |
| `BookImported` | ImportBookChapters | in-app to requester: "Import into {book} finished: {n} chapters" or failure | `book.imported` (mode, counts) |
| `BookExported` | ExportBook | none | `book.exported` |
| `SubsectionCreated` / `Deleted` | Actions | none | via `content_item.*` (type subsection, items count on delete) |

Moodle events: `\mod_book\event\chapter_created`, `chapter_updated` (fired for every chapter renumbered by a move), `chapter_deleted`, `chapter_viewed`, `course_module_viewed`; `\booktool_print\event\book_printed`, `chapter_printed`; `\booktool_exportimscp\event\book_exported`. Kani fires one `BookChapterMoved` per move, not one update per renumbered row.

## 9. Interface notes

- **Book reader:** chapter title, body (max line length 72ch), bottom bar with Previous / Next (titles truncated) and a "Contents" button. Classic: TOC in the left sidebar replacing the course index while in the book. Modern: TOC in a drawer from the inline-start edge, command palette entries "Go to chapter ...".
- **Editing:** in editing mode each TOC entry has a drag handle and a kebab menu (Edit, Add chapter after, Add sub-chapter after, Hide/Show, Move up, Move down, Delete). Keyboard: Alt+Up/Down moves the focused entry.
- **Numbering styles:** `bullets` shows a dot, `indented` indents sub-chapters without numbers. Numbers use Western digits in all locales.
- **RTL:** TOC indentation uses `padding-inline-start`; Previous points to the inline-start edge (right in RTL). Print page sets `dir` from the course or user locale.
- **Import wizard:** step 1 choose mode with a small diagram of the expected ZIP layout; step 2 upload; step 3 progress and report.
- **Subsections on the course page:** a bordered group with a chevron, title, "{n} items" for students, availability chip when restricted, "Hidden from students" badge for editors. Editors can drop items onto the group header to append them. Empty subsection shows "Drop items here" in edit mode and is hidden from students.
- **Course index:** subsections appear as nested nodes under their section; items inside are nested one more level.
- Strings in 5 locales: `book.*`, `book.import.*`, `subsection.*` (for example `subsection.nested_refused` "Subsections cannot contain subsections").

## 10. Performance and Octane notes

- Book chapter page: 2 queries (book detail plus chapter by id; TOC from Redis `book:{id}:toc:v{n}`, built with one covering-index query); budget 4 including completion check.
- No writes on read paths (Moodle `book_preload_chapters()` updates rows during views).
- Print book: one query for all bodies ordered by position; stream HTML; for books over 100 chapters, paginate the print view by top-level chapter ranges.
- Import and export run on the `default` queue, streaming ZIP entries; memory limit 256 MB.
- Subsections add no extra query to the course outline: child sections and their items come back in the existing 2-query outline (010 FR outline cache) because items are loaded per course, then grouped by `section_id` in PHP.
- Octane: no static caches of TOC or outline; all caching in Redis with version keys.

## 11. Edge cases

- Book with no chapters: editors are sent to "Add chapter"; students see "This book has no content yet" and completion on view cannot happen.
- All chapters hidden: students see "This book has no visible chapters"; no completion.
- Concurrent edits: two teachers adding chapters at once serialise on the book row lock; positions stay dense.
- Deleting the only chapter that makes a sub-chapter first: with "Keep sub-chapters", the first kept sub-chapter is promoted; with "Delete", the next remaining chapter becomes first.
- Inter-chapter link to a deleted chapter: renders as plain text with a teacher-only warning icon.
- Import ZIP with 0 HTML files: fails with "No HTML files found for mode {mode}".
- Import file name collisions inside one chapter: 011 suffix rule ` (1)`.
- Very long chapter (over 1 MB of HTML): refused with "Chapter is too long (max 1 MB); split it into sub-chapters".
- Subsection with all items hidden: students see nothing (the group is hidden when it has no visible items).
- Moving an item from a hidden subsection to a visible section: it becomes visible to students if its own `is_visible` is true (computed, no `visibleold`).
- Restoring an item whose subsection was purged from the bin: restored to the parent section's end.
- Restoring a subsection whose parent section was deleted: restored with the section, or to the end of the General section if the section was purged.
- Moodle `.mbz` with a subsection whose delegated section is missing (Moodle comment: "Some restorations can produce a situation where the section is not found"): create an empty child section and report it.

## 12. Out of scope for this spec

| Item | Where |
| --- | --- |
| Server-side PDF of a book | Later (needs a PDF renderer; see 109 for PDF tooling) |
| DOCX import into chapters | Later; possibly AI helper ("split this document into chapters", teacher approves) |
| IMS content package export or import | Never (kani-mapping) |
| Chapter-level comments or annotations | Not planned |
| Chapter tags | 115 |
| More than one level of subsections or sub-chapters | Never (matches Moodle) |
| Per-chapter completion or reading time analytics | Later (062 extension) |
| Subsection descriptions | Never (Moodle removed them in 5.2; use a Text and media item) |

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `book` (`name`, `intro`, `numbering` 0/1/2/3, `customtitles`) | `content_items` type `book` + `content_books` (`none`/`numbers`/`bullets`/`indented`, `custom_titles`); `navstyle` and `revision` dropped |
| `book_chapters` (`pagenum`, `subchapter`, `title`, `content`, `hidden`, `importsrc`) | `book_chapters` (`position = pagenum − 1` after sorting and densifying; `is_subchapter`, forced false for the first; `title` cut to 255 with a report line; `body` sanitised; `is_visible = NOT hidden`; `import_source`) |
| Hidden chapter with sub-chapters whose own `hidden = 1` because Moodle copied it | imported as hidden; the importer cannot know the original choice and reports "sub-chapters of hidden chapters imported as hidden" |
| File area `mod_book/chapter` | 011 `files` with `book_chapter_id`; `@@PLUGINFILE@@/x.png` rewritten to `data-file-id` |
| Links `mod/book/view.php?id=CM&chapterid=N` in bodies | rewritten to the new chapter URL when the target is in the same import |
| Tags on `book_chapters` | 115 tag links (or dropped if 115 is not installed) |
| `subsection` + `course_sections` (`component = 'mod_subsection'`, `itemid`) | `content_items` type `subsection` + `content_subsections`; child section created with `position = NULL`; title from `course_sections.name` else `subsection.name`; `visible` and `availability` from the course module (dates and groups only, like 013 import) |
| Subsection `course_sections.summary` (pre-5.2 backups) | imported as a `text` item at the top of the subsection, like Moodle's `migrate_subsection_descriptions_task` |

## 14. Open questions

1. Q1: Should "Keep sub-chapters" (FR-042) be the default instead of "Delete sub-chapters"? Guess: delete stays default to match Moodle habits.
2. Q2: Should book completion offer "Viewed all chapters" in addition to Moodle's "viewed last chapter"? It needs per-chapter view rows. Guess: P3, only if a pilot asks.
3. Q3: Is browser "Save as PDF" enough for students, or do universities need a server PDF with the university header (common for lab manuals)? Guess: browser print first.
4. Q4: Should students see subsections collapsed by default, or should the teacher choose per subsection? Guess: collapsed by default, per-subsection "Start expanded" option P3.

## Changes needed in v1 specs

- 010: allow `content_items` of type `subsection` to be created (remove "reserved" note); extend FR-030 (section delete) and the bin to include subsection children in the same batch; FR-024 counts only `position IS NOT NULL` sections; outline DTO gains nested `children` for subsection items; course index shows nested nodes.
- 011: add `book` to `content_items.type` CHECK and the handler registry; add `files.book_chapter_id` owner column (section 7.3); FR-002 title rule applies to chapters.
- 013: add a `book` row to the conditions table (on view = last visible chapter); availability evaluation adds the subsection item between section and item (FR-084); progress counts items in subsections.
- 012: register `copyInto` for `book` (with chapter link rewriting) and `subsection` (child section copy).
- 061: add settings `book.default_numbering`, `book.numbering_options`, `book.max_chapters`.
- 062: per-item views for books use the book item id (chapter views roll up to it).
