# Question import (Moodle XML, GIFT) and export (Moodle XML)

Spec ID: 031 | Status: Draft | Version scope: v1 | Depends on: 030, 011 (files), 050 (notifications), 060 (audit log)

## 1. Summary

Teachers bring their existing Moodle questions into Kani by uploading a Moodle XML or GIFT file. Kani parses the file in the background, shows a preview with every question, its target category, and a clear report of errors, warnings and unsupported types, and writes nothing until the teacher confirms. Images embedded in Moodle XML come across, Arabic and Kurdish text survives (including files saved in old Windows Arabic encoding), and one click can undo an import. Teachers can also export questions to Moodle XML so that nothing is locked in.

## 2. Users and roles

| Role | Scope | What they do |
| --- | --- | --- |
| teacher | course | Upload, preview, adjust, confirm, undo imports into the course bank; export questions |
| assistant | course | None by default (exam questions must not leak). If `assistants_can_edit_questions` is on: import only, never export |
| site_admin | site | Everything in every course; sees all import batches for support |
| org_manager, org_viewer, registrar, student, guest | | No access |

## 3. User stories

### US-1 Import a Moodle XML file with preview (P1)
As a teacher, I want to upload the XML file I exported from our old Moodle and see every question before it is saved so that I do not fill my bank with broken questions.

Acceptance scenarios:
1. Given course "PHYS101" and a file `physics.xml` (UTF-8, 120 questions: 80 multichoice, 20 truefalse, 10 shortanswer, 6 numerical, 4 essay), When the teacher uploads it, Then a batch is created with status `parsing`, and within 30 seconds the preview shows 120 rows, all `ok`, grouped by file category.
2. Given the preview, When the teacher clicks "Import 120 questions", Then 120 questions are created as version 1 with source `import`, status `ready`, in one transaction, and the batch status becomes `completed`.
3. Given the preview, When the teacher closes the page without confirming, Then no question exists in the bank and the batch stays `preview_ready` until it expires after 7 days.

### US-2 See exactly what could not be imported (P1)
As a teacher, I want unsupported and broken questions listed with the reason so that I know what to recreate by hand.

Acceptance scenarios:
1. Given a file with 100 questions including 8 `cloze`, 4 `calculated` and 1 `ddwtos`, When parsing finishes, Then the summary reads "87 ready to import, 13 not supported: 8 Embedded answers (Cloze), 4 Calculated, 1 Drag and drop into text", and the 13 rows show the question name and status `unsupported`.
2. Given a multichoice question with `single` true where no answer has fraction 100, When parsing finishes, Then that row is `error` with message "Single choice: one choice must be worth 100%", the other rows are unaffected, and "Import" imports only the valid rows.
3. Given any batch, When the teacher clicks "Download report", Then an XLSX file lists position, source line or element number, question name, Moodle type, status, and each message.

### US-3 Map file categories to my bank (P1)
As a teacher, I want to choose where questions go, either into one category or following the category tree in the file.

Acceptance scenarios:
1. Given a file with category records `$course$/top/Default for PHYS101/Chapter 1` and `$course$/top/Default for PHYS101/Chapter 2`, and option "Use categories from file" on with target category "Imported", When parsing finishes, Then the category map proposes creating "Imported > Chapter 1" and "Imported > Chapter 2" ("$course$", "top" and "Default for ..." segments are dropped).
2. Given bank category "Chapter 1" already exists under "Imported", When the map is built, Then "Chapter 1" maps to the existing category (name match after trimming, case folding and standard normalisation) and is not created again.
3. Given the map, When the teacher changes file category "Chapter 2" to the existing bank category "Mechanics", Then all questions from "Chapter 2" will be imported into "Mechanics".
4. Given option "Use categories from file" off, When parsing finishes, Then every question targets the chosen category and category records in the file are ignored.

### US-4 Import a GIFT file written in Arabic or Kurdish (P1)
As a teacher who writes questions in Notepad, I want to import a GIFT text file in Arabic or Kurdish so that I do not retype them.

Acceptance scenarios:
1. Given a UTF-8 GIFT file with
   ```
   ::Q1:: پایتەختی هەرێمی کوردستان چییە؟ {=هەولێر ~دهۆک ~سلێمانی}
   ```
   When imported, Then question "Q1" is single_choice with 3 choices, "هەولێر" worth 100%.
2. Given a GIFT file saved in Windows-1256 (Arabic) encoding, When uploaded, Then Kani shows "This file is not UTF-8. It looks like Arabic (Windows-1256)." with the first 5 lines decoded, and buttons "Convert and continue" and "Choose another file".
3. Given a GIFT answer weight written as `%٥٠%` (Arabic-Indic digits) or `%50٪`, When parsed, Then the weight is 50%.
4. Given a GIFT numerical answer `{#٣٫١٤:٠٫٠١}`, When parsed, Then the answer is 3.14 with tolerance 0.01.

### US-5 Images in XML come across (P1)
As a teacher, I want images embedded in my Moodle XML to appear in the imported questions.

Acceptance scenarios:
1. Given a question whose text contains `<img src="@@PLUGINFILE@@/circuit.png">` and a `<file name="circuit.png" path="/" encoding="base64">` element, When imported, Then the image is stored through the media service and the version text references `kani-media:{uuid}`; the preview row shows the image thumbnail.
2. Given a reference `@@PLUGINFILE@@/missing.png` with no matching `<file>`, When parsed, Then the row is `warning` with "Image missing.png not found in the file; it will show as a broken image".
3. Given an embedded file `diagram.svg`, When parsed, Then the row is `warning` with "SVG images are not imported for security; replace with PNG", and the image is dropped.

### US-6 Avoid duplicates when importing the same file twice (P2)
As a teacher, I want Kani to notice questions already in my bank so that re-importing a file does not double them.

Acceptance scenarios:
1. Given 120 questions imported yesterday from `physics.xml`, When the teacher uploads the same file again, Then the preview marks 120 rows as `duplicate` (same type, same normalised text and answers as an existing question in the bank) with decision "Skip", and the summary reads "120 already in your bank".
2. Given the same preview, When the teacher switches 3 rows to "Import anyway", Then only those 3 are imported.

### US-7 Undo an import (P2)
As a teacher, I want to undo an import I made by mistake.

Acceptance scenarios:
1. Given batch 41 created 120 questions and none is used in any quiz, When the teacher chooses "Undo import" within 30 days, Then the 120 questions and categories created by the batch (if empty) are deleted and the batch status becomes `undone`.
2. Given 5 of the 120 questions are already used in a quiz slot, When the teacher chooses "Undo import", Then a confirmation reads "115 questions will be deleted; 5 are used in quizzes and will be kept"; after confirming, 115 are deleted and 5 stay.

### US-8 Export questions to Moodle XML (P2)
As a teacher, I want to export a category or selected questions to Moodle XML so that I can share them with a colleague or move them back to Moodle.

Acceptance scenarios:
1. Given category "Chapter 1" with 40 questions (35 ready, 3 draft, 2 hidden), When the teacher exports it with "include subcategories" off, Then a UTF-8 file `PHYS101-Chapter-1-20261220-1430.xml` downloads with 38 questions (hidden ones skipped), draft ones written with `<hidden>1</hidden>`, preceded by a category record `$course$/top/Chapter 1`.
2. Given a multi_choice question with scoring `all_or_nothing`, When exported, Then it is written as Moodle `multichoice` with `single` false and fractions 1/k on correct choices, and the export summary warns "1 question uses all-or-nothing scoring, which Moodle core grades as partial credit".
3. Given an exported file, When it is imported back into Kani, Then every question is recreated with identical type, text, content and mark (round trip), except the documented warnings.

### US-9 Know when a large import is ready (P2)
As a teacher, I want to be told when a large file has finished parsing so that I can do other work meanwhile.

Acceptance scenarios:
1. Given a 40 MB XML file with 3,000 questions, When parsing takes longer than 10 seconds, Then the teacher gets an in-app notification "Your import 'bank.xml' is ready to review (2,950 ok, 50 not supported)" with a link to the preview.
2. Given parsing fails (for example invalid XML), When the job ends, Then the teacher gets in-app and email notification "Import failed: the file is not valid XML (line 1,204: mismatched tag)".

## 4. Functional requirements

### 4.1 Upload and file checks

- FR-001: Import MUST accept one file per batch, with formats `moodle_xml` (extension .xml, root element `<quiz>`) and `gift` (extension .txt or .gift). Format MUST be detected from content when the extension is missing or wrong, and the teacher MAY override it.
- FR-002: Maximum upload size MUST be 50 MB for XML and 5 MB for GIFT (configurable by site_admin up to the site upload limit). Maximum 5,000 questions per file.
- FR-003: The file MUST be stored (files service) with its SHA-256 hash before parsing and deleted when the batch expires or 30 days after completion.
- FR-004: Encoding: a UTF-8 BOM MUST be removed; UTF-16 LE/BE with BOM MUST be converted to UTF-8; any other file that is not valid UTF-8 MUST be checked against Windows-1256, Windows-1252 and ISO-8859-6, and the teacher MUST confirm the detected encoding from a decoded sample before parsing continues. All text MUST be stored as UTF-8 NFC.
- FR-005: Line endings CRLF, LF and CR-only MUST all be accepted.

Moodle: `public/question/format.php` `validate_is_utf8_file()` rejects non-UTF-8 files (`importwrongfileencoding`: "The file you selected does not use UTF-8 character encoding"); `readdata()` strips the UTF-8 BOM and fixes CR-only files; Moodle's own fixture `public/question/format/gift/tests/fixtures/questions_encoding_windows-1252.gift.txt` tests the rejection. Kani differs: converts after confirmation, because Arabic Windows Notepad files are common in the region (guess, confirm with pilot).

### 4.2 Parse and preview

- FR-010: Parsing MUST run as a queued job on the default queue (never the exam queue), at most 2 concurrent import jobs per user and 10 per university.
- FR-011: Parsing MUST NOT write questions, versions or categories to the bank. It MUST write only the batch, its items, the category map and staged media.
- FR-012: Each parsed question MUST become one item with: position (1-based in file), source line (GIFT) or element number (XML), original Moodle type, Kani type (or null), name, status (`ok`, `warning`, `error`, `unsupported`, `duplicate`), messages (code, severity, parameters), file category path, target category, decision (`import` or `skip`), and the parsed version payload.
- FR-013: Every parsed payload MUST be validated with the same content DTOs and rules as manual creation (spec 030 FR-110 to FR-190). A validation failure MUST make that item `error` and MUST NOT affect other items.
- FR-014: Unsupported types MUST be listed as items with status `unsupported` and counted per type in the summary. Supported Moodle types: multichoice, truefalse, shortanswer, numerical, essay, match (also spelled matching), description, and category records. Every other type (cloze/multianswer, calculated, calculatedsimple, calculatedmulti, ddwtos, gapselect, ddimageortext, ddmarker, ordering, randomsamatch, random, and any plugin type) MUST be `unsupported`.
- FR-015: The preview MUST show a summary (counts by status and by type), a category map, and a paginated list (50 per page) filterable by status and type, each row expandable to the rendered question exactly as spec 030 preview shows it.
- FR-016: The teacher MAY change each item's decision and target category, and MAY switch the batch options "Import all as draft" and "Skip duplicates", before confirming.
- FR-017: A preview MUST expire 7 days after parsing; expired batches MUST be marked `expired` and their staged media deleted by a daily job.
- FR-018: The error report MUST be downloadable as XLSX and CSV (UTF-8 with BOM so Excel shows Arabic correctly), in the teacher's locale, with Western digits.

Moodle: `public/question/format.php` `importprocess()` parses (stage 1) and then immediately writes (stage 2) with a transaction per question; `stoponerror` (default yes in `public/question/bank/importquestions/classes/form/import_form.php`) aborts everything if any parse error exists; an unsupported XML type calls `error('xmltypeunsupported')` (`public/question/format/xml/format.php` `import_question()`), which counts as a parse error, so one Cloze question stops the whole import by default. Kani differs: preview first, per-item errors, unsupported types reported but never blocking.

### 4.3 Commit

- FR-020: "Import" MUST create, in one database transaction, all categories marked `create` in the map and one question with version 1 for every item with decision `import` and status `ok`, `warning` or `duplicate` (when switched to import).
- FR-021: Created versions MUST have source `import`, `import_batch_id` = the batch, and status `ready`, except: `draft` when "Import all as draft" is on, or when the XML question has `<hidden>1</hidden>` (Moodle writes this for draft questions).
- FR-022: Question ID numbers from the file MUST be kept when unique in the bank; a duplicate ID number MUST be dropped and recorded as a warning on the item.
- FR-023: Staged media MUST be moved into permanent storage before the transaction and linked inside it; if the transaction fails, moved media MUST be deleted.
- FR-024: Commit MUST be idempotent: a second "Import" request for the same batch MUST return the existing result and create nothing.
- FR-025: After commit, item status MUST become `imported` (with `created_question_id`) or `skipped`, and batch counters MUST be set.

Moodle: `public/question/format.php` `importprocess()` creates `question_bank_entries` with `nextversion = 2`, `question_versions.version = 1`, status always `ready` (ignores `<hidden>`), and silently removes a duplicate ID number ("We cannot have duplicate idnumbers in a category. Just remove it"). Kani keeps version 1 and ready, honours `<hidden>`, and reports the dropped ID number.

### 4.4 Category mapping

- FR-030: With "Use categories from file" on (default on, as in Moodle), each XML `<question type="category">` record or GIFT `$CATEGORY:` line MUST set the category for the questions that follow it, until the next record.
- FR-031: Category paths MUST be split on single `/`; `//` MUST be read as a literal `/` in a name (Moodle `split_category_path()`).
- FR-032: A leading context token (`$course$`, `$system$`, `$module$`, `$cat$`, `$coursecategory$`), a following `top` segment, and a first segment that starts with "Default for " MUST be dropped. The remaining segments MUST be created under the target category chosen by the teacher.
- FR-033: Each path segment MUST map to an existing child category with the same name key (spec 030 FR-012) or be created. The category `<info>` text MUST become the description and `<idnumber>` the category ID number (if unique in the bank; otherwise dropped with a warning) of the last segment of that path.
- FR-034: Paths deeper than the spec 030 depth limit MUST be flattened into the deepest allowed level with a warning.
- FR-035: Questions before any category record MUST go to the target category.

Moodle: `public/question/format.php` `create_category_path()` (context token `/^\$([a-z]+)\$$/`, prepends `top`, finds children by exact name, creates missing ones with `sortorder 999`, adds info and idnumber to the last segment); `public/question/format/xml/format.php` `import_category()`. Kani differs: all categories land under a teacher-chosen target in the course bank, because Kani has one bank per course and no contexts.

### 4.5 Moodle XML parsing

- FR-040: The parser MUST be streaming (XMLReader, one `<question>` element at a time) with external entities and DTDs disabled (no XXE, no entity expansion); a document with a DOCTYPE MUST be rejected.
- FR-041: Common elements MUST map as in section 5.2. Text formats MUST be converted to sanitised HTML: `html` as is, `moodle_auto_format` (paragraphs and line breaks), `plain_text` (escaped, line breaks), `markdown` (CommonMark), `wiki_like` (treated as plain text with a warning). An unknown format MUST be treated as `html` (Moodle `trans_format()` default).
- FR-042: Missing `<name>` MUST produce a name from the first 80 characters of the question text with a warning (Moodle raises `xmlimportnoname` as an error; Kani is lenient).
- FR-043: Each `<file name path encoding="base64">` inside a text element MUST be decoded and staged; `@@PLUGINFILE@@/path/name` references in that element's text MUST be rewritten to `kani-media:{uuid}`. File names MUST be URL-decoded before matching. The legacy `<image>` plus `<image_base64>` pair MUST be supported by appending an image to the question text.
- FR-044: Accepted image types: PNG, JPEG, GIF, WebP (checked by content, not extension), up to 5 MB each and 50 MB per batch. Other embedded files (SVG, audio, video, PDF) MUST be dropped with a warning naming the file.
- FR-045: Numeric character references and entities MUST be decoded; CDATA sections MUST be read as text.
- FR-046: Per-type parsing MUST follow section 5.3, including Moodle defaults when an element is missing.
- FR-047: Moodle elements with no Kani equivalent (`<penalty>`, `<hint>`, `<shownumcorrect>`, `<showstandardinstruction>` when 1 is kept, `<coursetags>` merged into tags) MUST be ignored or merged, and only `<hint>` MUST produce an informational message ("Hints are not used in Kani v1").

### 4.6 GIFT parsing

- FR-050: Questions MUST be separated by one or more blank lines; lines starting with `//` (after trimming) are comments; a comment containing `[id:...]` sets the ID number and `[tag:...]` adds tags (Moodle `extract_idnumber_and_tags_from_comment()`).
- FR-051: Escapes `\:`, `\#`, `\=`, `\{`, `\}`, `\~`, `\n`, `\\` MUST be honoured (Moodle `escapedchar_pre()` / `escapedchar_post()`).
- FR-052: `::name::` sets the name; `[html]`, `[moodle]`, `[plain]`, `[markdown]` before a text set its format; `####` inside the braces starts general feedback; `$CATEGORY: path` sets the category.
- FR-053: Type detection MUST follow Moodle's order: no braces = description; empty braces `{}` = essay; braces starting with `#` = numerical; containing `~` = multichoice (single if any `=` exists, else multiple); containing `=` and `->` = matching; exactly T, TRUE, F, FALSE (before any `#`) = true/false; anything else = short answer.
- FR-054: True/false keywords MUST be matched case-insensitively (Moodle matches only upper case, so `{true}` becomes a short answer with the answer "true"); when a lower-case keyword is used the item MUST carry the warning "Read as true/false".
- FR-055: Answer weights `%n%` MUST accept a sign, decimals, Arabic-Indic and Extended Arabic-Indic digits and the Arabic percent sign ٪; values outside [-100, 100] MUST be an error.
- FR-056: Numerical answers MUST accept `value`, `value:tolerance` and `min..max`, with digit normalisation; a non-numeric value other than `*` MUST be an error.
- FR-057: A brace opened but not closed (or closed but not opened) MUST be an error "Could not find {...} around answers" with the line number (Moodle `braceerror`).
- FR-058: When text follows the closing brace (missing-word format), the answer block MUST be replaced by "_____" in the question text (Moodle behaviour), and the question imported as its detected type.
- FR-059: Minimum answers: multichoice 2, matching 2 pairs, short answer 1, numerical 1 (Moodle `check_answer_count()`, `importminerror`, `giftnonumericalanswers`).

Moodle: `public/question/format/gift/format.php` `readquestion()`. Kani fixes a Moodle bug: line 543 reads `if (!(is_numeric($ans) || $ans = '*') || !is_numeric($tol))`, an assignment instead of a comparison, so any non-numeric numerical answer (for example `{#abc}` or Arabic-Indic digits `{#٣}`) is silently turned into `*`, which accepts every number as correct. Kani normalises digits first and rejects other non-numeric values (FR-056).

### 4.7 Duplicates

- FR-060: An item MUST be marked `duplicate` when the bank already holds a non-hidden question of the same type whose latest version has the same fingerprint: SHA-256 of type + standard-normalised plain text + canonical JSON of answers/choices/pairs (ids removed, order kept) + default mark.
- FR-061: Two items in the same file with the same fingerprint MUST both be imported but the second MUST carry the warning "Same as question at position n".
- FR-062: Decision for `duplicate` items MUST default to `skip` when "Skip duplicates" is on (default on).

### 4.8 Undo

- FR-070: The teacher who confirmed a batch, or any teacher of the course, MAY undo it within 30 days of commit.
- FR-071: Undo MUST delete questions created by the batch that are unused (spec 030 FR-060), keep used ones, delete categories created by the batch that are then empty, and record counts.
- FR-072: Undo MUST be one transaction and MUST NOT touch questions edited after import (any version above 1); those are kept and counted as "kept: edited".

### 4.9 Export to Moodle XML

- FR-080: Export scope MUST be one of: whole bank, one category (optionally with subcategories), or selected questions (up to 5,000).
- FR-081: Export MUST write the latest version of each question, skip questions whose latest non-draft version is hidden, and write `<hidden>1</hidden>` for questions whose latest version is `draft`, `<hidden>0</hidden>` otherwise.
- FR-082: With "Include categories" on (default), a category record with path `$course$/top/<path from bank root>` MUST precede the first question of each category, and empty parent categories MUST be written too (Moodle `exportprocess()`).
- FR-083: Text containing `<`, `>`, `&` or `"` MUST be wrapped in CDATA, splitting any `]]>` (Moodle `xml_escape()`). Output MUST start with `<?xml version="1.0" encoding="UTF-8"?>` and root `<quiz>`.
- FR-084: Images MUST be embedded as `<file name="..." path="/" encoding="base64">` inside the text element that uses them, and references rewritten to `@@PLUGINFILE@@/name`. Name clashes within one element MUST be resolved by suffixing `-2`, `-3`.
- FR-085: Type mapping MUST follow section 5.4. Any loss of meaning MUST be listed in the export summary shown after download and in a leading XML comment.
- FR-086: Exports of up to 500 questions MUST run synchronously and download directly; larger exports MUST be queued, the file kept for 24 hours, and the teacher notified in-app with a download link.
- FR-087: The file name MUST be `<course short name>-<category or "questions">-<YYYYMMDD-HHmm>.xml` in Western digits, with unsafe characters replaced by `-`; Arabic-script names MUST be kept (UTF-8 file names) with an ASCII fallback in the `Content-Disposition` header.

Moodle: `public/question/format.php` `exportprocess()` (latest versions only, hidden skipped, ready as `status = 0`, others `1`, empty parent categories written as dummy category questions, exception `noquestions` when nothing to export); `public/question/format/xml/format.php` `writequestion()`, `write_answer()` (fraction as percent), `write_files()` (base64), `presave_process()`.

GIFT export is out of scope for v1.

## 5. Business rules and calculations

### 5.1 Batch state machine

```mermaid
stateDiagram-v2
    [*] --> uploaded: file stored, hash computed
    uploaded --> awaiting_encoding: not UTF-8
    awaiting_encoding --> parsing: teacher confirms encoding
    awaiting_encoding --> cancelled: teacher cancels
    uploaded --> parsing: job started
    parsing --> preview_ready: parsed (any number of item errors)
    parsing --> failed: file-level error (not XML, no questions, too large, timeout 10 min)
    preview_ready --> committing: teacher confirms
    preview_ready --> cancelled: teacher cancels
    preview_ready --> expired: 7 days without action
    committing --> completed: transaction committed
    committing --> preview_ready: transaction failed (error shown, retry allowed)
    completed --> undone: undo within 30 days
```

### 5.2 Moodle XML common elements

| Moodle XML | Kani | Rule |
| --- | --- | --- |
| `<question type="...">` | Kani type (spec 030 section 13) | unsupported types reported |
| `<name><text>` | `question_versions.name` | trimmed, cut to 255 characters; missing: from text with warning |
| `<questiontext format><text>` + `<file>` | `text` | format converted to HTML, files staged |
| `<generalfeedback>` | `general_feedback` | same |
| `<defaultgrade>` | `default_mark` | default 1; rounded to 3 decimals; 0 or negative for gradable types is an error; description forced to 0 |
| `<penalty>` | ignored | |
| `<hidden>` | status | 1 = draft, 0 or missing = ready |
| `<idnumber>` | `questions.idnumber` | dropped with warning if taken |
| `<tags><tag><text>`, `<coursetags>` | tags | merged; over 10 tags: first 10 kept with warning |
| `<answer fraction="n">` | choice/answer fraction | n / 100, rounded to 7 decimals; must be within [-100, 100] (multichoice), [0, 100] (shortanswer, numerical) |
| `<answer><feedback>` | choice/answer feedback | |
| `<correctfeedback>`, `<partiallycorrectfeedback>`, `<incorrectfeedback>` | `content.feedback.correct/partial/incorrect` | multichoice, match |
| `<hint>` | ignored | informational message |

Kani differs on fractions: Moodle checks each fraction against a fixed list (`question_bank::fraction_options_full()`, option `matchgrades` "error" or "nearest", `match_grade_options()` in `public/lib/questionlib.php`); Kani accepts any value in range with 7 decimals, so there is no "matchgrades" option.

### 5.3 Moodle XML per type

| Moodle type | Elements and defaults (Moodle `import_*` in `public/question/format/xml/format.php`) | Kani result |
| --- | --- | --- |
| multichoice | `single` default `true`; `shuffleanswers` default `false`; `answernumbering` default `abc` (empty becomes abc); `showstandardinstruction` default 1; answers are rich text with files | single = true: single_choice; false: multi_choice with scoring `partial`; numbering ABCD to ABC, IIII to III, unknown to abc with warning; more than 20 answers: error |
| truefalse | two `<answer>` with text `true` / `false`; correct = the one with fraction 100; old files with localised text assume order true then false (Moodle warns `truefalseimporterror`) | true_false; old-style files get the same warning |
| shortanswer | `usecase` default 0; answers plain text | short_answer; `case_sensitive` = usecase; normalisation `none` (parity, open question in 030); answers in file order |
| numerical | answers with `<tolerance>` (default 0); `*` allowed; `<units><unit><multiplier><unit_name>`; `unitgradingtype` default 0; `unitpenalty` default 0.1; `showunits` default 3 if no units else 0; `unitsleft` default 0 | numerical; tolerance absolute (abs value); showunits 3 = mode none; units with unitgradingtype 0 = optional; unitgradingtype 1 or 2 = optional with warning "Unit penalty not supported; units are optional"; showunits 1 or 2 (separate unit selector) = optional with warning; unitsleft 1 = position left |
| essay | `responseformat` default `editor`; `responsefieldlines` 15; `responserequired` 1; `minwordlimit`, `maxwordlimit` null; `attachments` 0; `attachmentsrequired` 0; `filetypeslist`; `maxbytes`; `graderinfo`; `responsetemplate` | essay; editor and editorfilepicker = editor; plain and monospaced = plain; noinline = none; attachments -1 = 10 with warning; maxbytes 0 = default 10 MB; empty filetypeslist = default list |
| match / matching | `shuffleanswers` default 1; `<subquestion>` rich text with `<answer><text>` plain | matching; subquestions with empty text = distractors; shuffle_stems = shuffleanswers |
| description | none | description, default mark 0 |
| category | `<category><text>`, `<info format>`, `<idnumber>` | category map entry |

### 5.4 Export mapping (Kani to Moodle XML)

| Kani | Moodle XML written | Loss warning |
| --- | --- | --- |
| single_choice | `multichoice`, `single` true, `shuffleanswers`, `answernumbering` (abc, ABCD, 123, iii, IIII, none; `abjad` written as `abc`), `showstandardinstruction`, answers with fraction percent | "abjad numbering written as abc" |
| multi_choice partial | `multichoice`, `single` false | none |
| multi_choice all_or_nothing | `multichoice`, `single` false, fractions 1/k on correct, 0 on others | "graded as partial credit in Moodle" |
| true_false | `truefalse`, answers `true` and `false` with fraction 100 / 0 and feedback | none |
| short_answer | `shortanswer`, `usecase` | if normalisation is not `none`: "Moodle does not normalise Arabic/Kurdish spelling; some answers marked right in Kani will be wrong in Moodle" |
| numerical | `numerical`, answers with `tolerance`; units list; `unitgradingtype` 0; `showunits` 0 if units else 3; `unitsleft` | none |
| essay | `essay`, editor to `editor`, plain to `plain`, none to `noinline`; limits, attachments, filetypeslist (comma list), maxbytes, graderinfo, responsetemplate | none |
| matching | `matching`, pairs as subquestions, distractors as subquestions with empty text | none |
| description | `description` | none |
| tags | `<tags>` | none |
| idnumber | `<idnumber>` | none |
| status | `<hidden>` 1 for draft | none |

### 5.5 Text and encoding rules

- All imported text is stored as UTF-8 NFC (not NFKC: content must stay faithful; normalisation for grading happens at grading time, spec 030 section 5.2).
- Bidi control characters inside question text are kept (they may be intentional), but stripped from names and category names.
- GIFT special characters (`~ = # { } :`) are recognised only in their ASCII forms; full-width or Arabic look-alikes are text.
- Digits inside question text are never converted (a question may be about Eastern digits); only answer weights, numerical answers and tolerances are digit-normalised.

### 5.6 Limits

| Item | Limit |
| --- | --- |
| XML file | 50 MB (configurable) |
| GIFT file | 5 MB |
| Questions per file | 5,000 |
| Image size | 5 MB each, 50 MB per batch |
| Parse timeout | 10 minutes |
| Preview lifetime | 7 days |
| Undo window | 30 days |
| Uploaded file retention | 30 days after completion |
| Synchronous export | up to 500 questions |
| Queued export file retention | 24 hours |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Upload, preview, confirm, cancel import | teacher; assistant if `assistants_can_edit_questions` | course |
| Undo import | teacher | course |
| Download error report | teacher; the assistant who uploaded | course |
| Export to Moodle XML | teacher | course |
| View all batches and exports, any course | site_admin | site |

Moodle equivalent: import needs `moodle/question:add` plus `managecategory` to create categories (`create_category_path()` calls `require_capability('moodle/question:managecategory')`); export checks `question_has_capability_on($question, 'view')` per question (`format.php` `exportprocess()`). Kani is stricter on export because exam questions leaking is the main risk.

## 7. Data model

PostgreSQL, one database per university, no university_id. Enums as `text` with CHECK constraints.

`question_import_batches`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| bank_id | bigint not null | FK question_banks ON DELETE CASCADE |
| target_category_id | bigint null | FK question_categories ON DELETE SET NULL |
| uploaded_by | bigint null | FK users ON DELETE SET NULL |
| committed_by | bigint null | FK users ON DELETE SET NULL |
| format | text not null | CHECK in ('moodle_xml', 'gift') |
| original_filename | varchar(255) not null | |
| file_id | bigint null | FK files ON DELETE SET NULL |
| file_sha256 | char(64) not null | |
| file_bytes | bigint not null | |
| detected_encoding | varchar(32) not null | e.g. 'UTF-8', 'windows-1256' |
| encoding_confirmed_by | bigint null | FK users ON DELETE SET NULL |
| status | text not null | CHECK in ('uploaded', 'awaiting_encoding', 'parsing', 'preview_ready', 'committing', 'completed', 'failed', 'cancelled', 'expired', 'undone') |
| use_file_categories | boolean not null default true | |
| import_as_draft | boolean not null default false | |
| skip_duplicates | boolean not null default true | |
| total_items | integer not null default 0 | |
| ok_count, warning_count, error_count, unsupported_count, duplicate_count | integer not null default 0 | |
| imported_count, skipped_count | integer not null default 0 | |
| undo_deleted_count, undo_kept_count | integer null | |
| failure_code | varchar(64) null | e.g. 'invalid_xml', 'no_questions', 'too_many_questions', 'timeout' |
| failure_detail | text null | |
| created_at, parsed_at, committed_at, undone_at, expires_at | timestamptz | expires_at = parsed_at + 7 days |
Indexes: (bank_id, created_at DESC); (status, expires_at) for the expiry job; (file_sha256, bank_id) to hint "already imported".

`question_import_items`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| batch_id | bigint not null | FK question_import_batches ON DELETE CASCADE |
| position | integer not null | 1-based |
| source_line | integer null | GIFT line of the question start |
| source_element | integer null | XML `<question>` ordinal |
| moodle_type | varchar(40) not null | as in the file |
| kani_type | text null | CHECK in spec 030 type list |
| name | varchar(255) not null | |
| file_category_path | text null | raw path |
| target_category_map_id | bigint null | FK question_import_category_maps ON DELETE SET NULL |
| status | text not null | CHECK in ('ok', 'warning', 'error', 'unsupported', 'duplicate', 'imported', 'skipped') |
| decision | text not null | CHECK in ('import', 'skip') |
| payload | jsonb null | parsed version data (name, text, general_feedback, default_mark, content, tags, idnumber, media refs); null for unsupported and file-level errors. JSONB justified: staging data of 8 shapes, read whole, deleted with the batch |
| messages | jsonb not null default '[]' | array of {severity: error/warning/info, code, params} |
| fingerprint | char(64) null | FR-060 |
| duplicate_of_question_id | bigint null | FK questions ON DELETE SET NULL |
| created_question_id | bigint null | FK questions ON DELETE SET NULL |
Constraints: UNIQUE (batch_id, position). Indexes: (batch_id, status), (batch_id, moodle_type), (fingerprint).

`question_import_category_maps`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| batch_id | bigint not null | FK question_import_batches ON DELETE CASCADE |
| file_path | text not null | cleaned path (tokens dropped) |
| action | text not null | CHECK in ('create', 'existing', 'target') |
| existing_category_id | bigint null | FK question_categories ON DELETE SET NULL |
| parent_map_id | bigint null | FK question_import_category_maps ON DELETE CASCADE (for nested creates) |
| name | varchar(255) not null | last segment |
| description | text not null default '' | from `<info>` |
| idnumber | varchar(100) null | |
| created_category_id | bigint null | FK question_categories ON DELETE SET NULL |
Constraints: UNIQUE (batch_id, file_path); CHECK (action <> 'existing' OR existing_category_id IS NOT NULL).

Staged media: stored under `imports/{batch_id}/{sha256}` on the files disk, referenced from `payload` by sha256; no table. Moved to permanent `files` rows at commit.

`question_exports`
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| bank_id | bigint not null | FK question_banks ON DELETE CASCADE |
| requested_by | bigint null | FK users ON DELETE SET NULL |
| scope | text not null | CHECK in ('bank', 'category', 'selection') |
| category_id | bigint null | FK question_categories ON DELETE SET NULL |
| include_subcategories | boolean not null default false |  |
| include_categories | boolean not null default true | |
| question_ids | bigint[] null | for scope 'selection' |
| status | text not null | CHECK in ('queued', 'running', 'completed', 'failed', 'expired') |
| question_count | integer not null default 0 | |
| warnings | jsonb not null default '[]' | loss warnings with counts |
| file_id | bigint null | FK files ON DELETE SET NULL |
| created_at, completed_at, expires_at | timestamptz | |
Index: (bank_id, created_at DESC). Synchronous exports also write a row (for audit), with status `completed`.

Spec 030 adds `question_versions.import_batch_id` FK to `question_import_batches` ON DELETE SET NULL.

```mermaid
erDiagram
    question_banks ||--o{ question_import_batches : receives
    question_import_batches ||--o{ question_import_items : contains
    question_import_batches ||--o{ question_import_category_maps : maps
    question_import_category_maps ||--o{ question_import_items : targets
    question_import_category_maps ||--o{ question_import_category_maps : parent
    question_import_items }o--o| questions : "created / duplicate of"
    question_import_batches ||--o{ question_versions : "import_batch_id"
    question_banks ||--o{ question_exports : exports
    files ||--o| question_import_batches : "uploaded file"
    files ||--o| question_exports : "export file"
```

Laravel structure:
- Actions: `UploadQuestionFile`, `ConfirmImportEncoding`, `ParseImportBatch` (job body), `UpdateImportItemDecisions`, `CommitImportBatch`, `CancelImportBatch`, `UndoImportBatch`, `ExportQuestionsToMoodleXml`, `ExpireImportBatches` (scheduled).
- Parsers: `MoodleXmlReader` (streaming), `GiftParser` (pure, line-aware), both returning `ParsedQuestion` DTOs; `EncodingDetector`; `MoodleTextFormatConverter`; `MoodleXmlWriter`.
- Jobs: `ParseImportBatchJob`, `CommitImportBatchJob` (only for batches above 1,000 items), `ExportQuestionsJob` on the default queue with `ShouldBeUnique` per batch.
- Pest: golden-file tests with self-written XML and GIFT fixtures covering every row of sections 5.2 to 5.4, plus Arabic and Kurdish samples, Windows-1256 and UTF-16 files, XXE and billion-laughs files (must be rejected), the GIFT numerical bug case, and a round-trip test (export then import gives equal content). Moodle's fixtures in `public/question/format/xml/tests/fixtures/` and `public/question/format/gift/tests/fixtures/` are a useful checklist of cases; write Kani's own fixtures rather than copying them (licence check needed).

## 8. Events, notifications and audit

| Domain event | Audit log | Notification |
| --- | --- | --- |
| `QuestionImportUploaded` | yes: batch id, file name, sha256, bytes, format | none |
| `QuestionImportParsed` | no | in-app to uploader if parsing took more than 10 s: "Your import is ready to review" with counts |
| `QuestionImportFailed` | yes: failure code | in-app and email to uploader |
| `QuestionImportCommitted` | yes: counts by type, categories created, actor | none (the teacher is on the page) |
| `QuestionImportUndone` | yes: deleted and kept counts | in-app to the uploader if someone else undid it |
| `QuestionsExported` | yes, flagged `exam_sensitive`: scope, question count, actor, file sha256 | in-app to other teachers of the course: "Ahmad exported 40 questions from PHYS101" |
| `QuestionExportReady` (queued) | no | in-app with download link to requester |

Moodle fires `\core\event\questions_imported` and `\core\event\questions_exported` (`public/lib/classes/event/`) and `question_created` per imported question (`format.php` `importprocess()`). Kani does not fire `QuestionCreated` per imported question (one batch event instead) to keep audit volume sane.

No push or WhatsApp for this spec.

## 9. Interface notes

- Entry points: bank empty state "Import from Moodle", bank toolbar "Import", bulk action "Export", command palette (Modern) "Import questions".
- Step 1 Upload: drag-and-drop area plus file button (phones: file picker), format auto-detected and shown, target category picker, options (use categories from file, import as draft, skip duplicates), short help with a GIFT example in the user's locale.
- Step 1b Encoding (only when needed): decoded sample of 5 lines in a box with `dir="auto"`, detected encoding name, Convert / Choose another file.
- Step 2 Preview: summary cards (ok, warnings, errors, not supported, duplicates) that act as filters; category map as a tree with "create" / "existing" badges and a change button; question list with status icons and expandable rendered preview; sticky footer "Import 87 questions" with the count updating as decisions change.
- Step 3 Result: "87 imported into PHYS101" with links to the categories, "Undo import", "Download report".
- Export dialog: scope, include subcategories, include categories, then download or "We'll notify you" for large exports, then the loss-warning summary.
- RTL: all screens mirror; code-like GIFT snippets and file names shown in LTR isolates (`<bdi>`); messages localised in 5 locales with Western digits for counts, line numbers and sizes.
- Classic: steps as a single page with sections in the main column, sidebar shows the bank tree. Modern: full-screen stepper with cards; on phones the preview list is one card per question.

## 10. Performance and Octane notes

- Parsing is streaming: memory bounded by the largest single `<question>` (images decoded and written to staging one at a time). Target: 3,000 questions (40 MB with images) parsed in under 60 s on one worker.
- Items are inserted in chunks of 500 with multi-row INSERT; payload JSON is built once per item.
- Duplicate detection: one query per chunk `WHERE fingerprint = ANY(?)` against a fingerprint computed for existing latest versions; fingerprints of existing questions are computed on the fly for the bank (one pass, cached in Redis for the batch lifetime) rather than stored on versions.
- Commit: categories first (one INSERT per depth level), then questions and versions with multi-row INSERT ... RETURNING, then media links and tags; one transaction; up to 5,000 questions in under 20 s. Batches above 1,000 items commit in a queued job with a progress bar.
- Preview pages: at most 4 queries per page (batch, counts, items page, category map).
- Octane: parsers are created per job (no static state); `EncodingDetector` keeps only constant tables. Nothing runs on the exam queue. Imports are allowed while a quiz of the course is open, because they never change existing questions or quizzes; during university-wide exam windows site_admin MAY pause the import queue.

## 11. Edge cases

- XML file with 0 questions (only category records): batch `failed` with "No questions found in the file" (Moodle `noquestionsinfile`).
- XML that is not well formed: `failed` with the parser line and message; no items.
- XML with a DOCTYPE or external entity: `failed` with "This file contains features Kani does not accept for security reasons (DTD/entities)".
- Truncated XML (upload cut off): `failed` with "File ends unexpectedly"; questions before the cut are not offered (whole-file integrity).
- GIFT file with Windows line endings and a trailing question without a blank line: parsed (Moodle handles the final question too).
- GIFT question with `::name::` but no closing `::`: name taken from text (Moodle sets name false then derives it).
- GIFT multichoice with no `=` and no positive weight: error "No correct answer" (Moodle would create a multiple-answer question whose fractions sum to 0 and fail at save).
- GIFT short answer containing `*`: kept as a wildcard (same meaning as Moodle).
- GIFT numerical `{#*}` alone: error "Numerical question needs at least one answer worth 100%".
- GIFT `{=A ~B}` where A is Arabic and the line is RTL in the editor: the parser works on logical order, so visual order in Notepad does not matter.
- Moodle multichoice answers with fraction 33.33333 and 33.33333 and 33.33334: accepted (whole-percent rounding check, spec 030 FR-131).
- Shortanswer with fraction 100 on none of the answers (for example 90 max): error "One answer must be worth 100%" (Moodle `fractionsnomax`).
- Match with only 1 subquestion: error (spec 030 FR-180).
- Same image file name used in question text and in an answer: both get their own staged file (scoped per element) even if identical bytes; identical bytes are stored once (content hash).
- Question name longer than 255 characters: cut on a word boundary with a warning.
- ID number used twice in the same file: first keeps it, second loses it with a warning.
- Category path with more than 6 levels: flattened (FR-034).
- Teacher loses the teacher role between preview and commit: commit refused with 403; batch stays `preview_ready`.
- Two teachers commit the same batch at once: one wins (row lock on the batch, status check); the other sees the completed result (FR-024).
- Bank category chosen as target is deleted before commit: commit falls back to the bank root category with a warning shown before confirming.
- Undo after a question was moved to another category: still deleted if unused and not edited.
- Export of a selection that includes hidden questions: hidden ones skipped and counted in the summary.
- Export with zero exportable questions: refused with "Nothing to export" (Moodle `noquestions`).
- Legacy Kurdish text typed with Latin-mapped fonts (for example "Ali-K" fonts) looks garbled after import: not detected in v1; see open questions.

## 12. Out of scope for v1

| Item | Later spec (suggested) |
| --- | --- |
| Aiken import (research rated it half a day and popular) | 031 follow-up, early after v1 |
| GIFT export | 031 follow-up |
| Cloze (multianswer) import as a Kani type | later question types spec |
| Calculated, drag and drop, gap select, ordering import | later question types spec |
| Full course backup (.mbz) import, including quizzes and attempts | .mbz import spec |
| Importing quiz structure (slots, random questions) from XML | .mbz import spec |
| Blackboard, missing word, XHTML formats | never |
| Conversion of legacy Kurdish font encodings (Ali-K and similar) | Kurdish text tools (paid AI helper or separate tool) |
| Importing into a shared department bank | shared banks spec |

## 13. Moodle import mapping

This whole spec is the mapping for questions. Summary:

| Source | Kani |
| --- | --- |
| Moodle XML `<question type="category">` | `question_categories` under the chosen target (tokens, `top`, "Default for ..." dropped) |
| Moodle XML question of supported type | `questions` + `question_versions` (version 1, source import) + `question_version_media` + tags |
| Moodle XML unsupported type | report row only |
| GIFT `$CATEGORY:` | same as XML category |
| GIFT question | same as XML question; type by Moodle's detection rules (FR-053) |
| `.mbz` question bank (`questions.xml` inside a backup) | not in v1; the same item and payload pipeline is reused later |

## 14. Open questions

1. How common are non-UTF-8 GIFT files (Windows-1256) among pilot lecturers? Guess: common enough to support conversion.
2. Should imported short answer questions keep normalisation `none` (Moodle parity) or default to `standard`? Current choice `none`, with a batch option "Use Kani spelling normalisation for short answers" (off).
3. Should GIFT true/false also accept Arabic and Kurdish keywords (صح, خطأ, ڕاست, هەڵە) behind an option? Risk: legitimate short answers with those words.
4. Upload limits of 50 MB / 5,000 questions: enough for the largest pilot banks?
5. Should assistants ever be allowed to export? Current answer: never.
6. Should the 30-day undo window be longer for the first semester of migration?
7. Licence check before using any Moodle test fixture content in Kani's AGPL test suite.
8. Is there a Ministry (Zanko) question format that pilot universities also need to import? Unknown.
