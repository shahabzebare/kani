# Glossary

Spec ID: 202 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, ability catalogue), 003 (enrolment), 010 (courses, sections), 011 (content items, rich text, sanitiser, files, rendering), 012 (course copy), 013 (completion), 050 (notifications), 060 (audit log), 061 (site settings). Related: 031 (import patterns, error reports).

## Summary

A glossary is a course's list of terms with definitions. Teachers add entries directly; students can add entries that a teacher approves first. Entries can have aliases (other spellings or the same term in Kurdish, Arabic or English), sit in categories, and be browsed by letter, category, author or date. When auto-linking is on, every place in the course where a term appears (pages, assignment instructions, discussion posts) links to its definition. Glossaries can be exported and imported as Moodle-compatible XML or as CSV.

## Why not planned, and what would change that

- **Not in the brief and filed as "later"** in features/03 ("a nice differentiator, not a v1 need"). No pilot request so far.
- **The valuable part is small:** a per-course term list with aliases in 3 languages and auto-linking. Moodle's version adds global glossaries, main/secondary glossaries, 7 display formats, ratings, RSS and print views.
- **Cost of the minimal version below:** about 2 weeks, half of it the auto-linker, which must be Unicode-correct for Kurdish and Arabic and fast on every rendered page.
- **Alternatives:** a Page (011) with a term table; a shared spreadsheet link.
- **What would change it:** language, medicine, law or engineering departments asking for trilingual term lists (likely, given teaching in Kurdish, Arabic and English); or the AI helper offering "extract key terms from this PDF" (draft entries, teacher approves), which needs a glossary to land in. That would make this the cheapest "not planned" spec to promote.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Creates the glossary, adds, edits and deletes any entry, approves or rejects student entries, manages categories, imports and exports, turns auto-linking on |
| assistant | Same as teacher for entries and approval when `assistants_can_edit_content` is on |
| student | Browses and searches entries, adds entries (pending approval unless the glossary auto-approves), edits or deletes own entries within the edit window, comments if enabled |
| org_manager, org_viewer, viewer | Read-only |
| site_admin | Everything; site defaults (auto-link default, approval default, matching options) |
| registrar, guest | No access |

## User stories

### US-1 Create a glossary (P1)
As a teacher, I want to create a glossary for my course so that students have one place for the key terms.

Acceptance scenarios:
1. Given course MED210, When I add Glossary "Anatomy terms" with "Entries need approval: yes", "Auto-link terms: yes", "Duplicate terms: no", Then a `content_items` row (type `glossary`) and a `glossaries` row exist with `requires_approval = true`, `auto_link = true`, `allow_duplicates = false`, `edit_window_minutes = 30`, `entries_per_page = 20`.
2. Given entries per page 0 or 201, When I save, Then I see "Entries per page must be between 1 and 200".

### US-2 Add an entry with aliases in three languages (P1)
As a teacher, I want to add a term with its Kurdish, Arabic and English names so that students find it in any language.

Acceptance scenarios:
1. Given the glossary, When I add concept "Femur", definition "The thigh bone ...", aliases "ئێسکی ران" (ckb), "عظم الفخذ" (ar), "Femur bone" (en), category "Lower limb", auto-link on, Then one `glossary_entries` row (approved, `approved_by` me) and 3 `glossary_entry_aliases` rows with their locale codes exist.
2. Given "Femur" exists and duplicates are off, When a student adds "femur" or " FEMUR ", Then they see "This term already exists in the glossary" (comparison on the normalised key).
3. Given "Femur" exists, When I add a new entry whose alias is "Femur", Then I see "Femur is already used by the entry Femur" (aliases are checked too).
4. Given concept is blank or longer than 255 characters, When I save, Then I see "Term is required and must be at most 255 characters".

### US-3 Student entries and approval (P1)
As a student, I want to suggest a term so that the class glossary grows, and as a teacher I want to check it first.

Acceptance scenarios:
1. Given approval is required, When Rawa adds "Patella", Then the entry is saved with `status = 'pending'`, Rawa sees it with the label "Waiting for approval", other students do not see it, and the teacher gets one in-app notification "1 new glossary entry to approve in Anatomy terms" (batched per 15 minutes).
2. Given the teacher opens "Waiting for approval (1)", When she approves "Patella", Then `status = 'approved'`, `approved_by` and `approved_at` are set, the entry becomes visible and linkable, and Rawa gets "Your entry Patella was approved".
3. Given the teacher rejects "Patella" with the reason "Already covered under Knee", Then `status = 'rejected'` with the reason, Rawa sees the reason on her entry and can edit and resubmit it (back to pending), and it is never shown to other students.
4. Given Rawa edits her approved entry "Tibia" in a glossary that requires approval, When she saves, Then the entry goes back to pending and the last approved version stays visible to others until the edit is approved.

### US-4 Edit window for students (P1)
As a teacher, I want students to edit or delete their own entries only for a short time so that approved content is stable.

Acceptance scenarios:
1. Given edit window 30 minutes, When Rawa edits her entry 20 minutes after creating it, Then the edit is allowed.
2. Given the same, When she tries at 45 minutes, Then she sees "You can edit an entry for 30 minutes after creating it" and Edit and Delete are hidden.
3. Given "Students can always edit their entries" is on, When she edits after 3 days, Then it is allowed.
4. Given Karwan tries to edit Rawa's entry, Then he gets 403.

### US-5 Browse and search (P1)
As a student, I want to browse by letter and search so that I find a term quickly on my phone.

Acceptance scenarios:
1. Given 120 approved entries in Sorani, Arabic and English, When I open the glossary in Sorani, Then the letter bar shows the Sorani alphabet (ئ ا ب پ ت ج چ ح خ د ر ڕ ز ژ س ش ع غ ف ڤ ق ک گ ل ڵ م ن ھ ە و ۆ ی ێ), then A to Z, then "Other" and "All".
2. When I tap "ک", Then I see entries whose concept starts with ک (or Arabic ك, see section 6), sorted by the Sorani collation, 20 per page.
3. When I search "ران", Then entries whose concept, alias or definition contains it are listed, concept and alias matches first.
4. When I open the Category tab and choose "Lower limb", Then I see entries in that category; "Not categorised" lists the rest.
5. When I open "By author" or "By date", Then entries are grouped by author name or sorted by last update (newest first).

### US-6 Auto-linking in course content (P1)
As a student, I want terms in course pages to link to their definitions so that I can check a word without leaving the page.

Acceptance scenarios:
1. Given "Femur" (auto-link on, whole-word on) is approved, When I open the page "Week 3: Lower limb" containing "The femur is the longest bone", Then "femur" is a link with a tooltip that shows the definition in a popover (tap on phones), and the page HTML stored in the database is unchanged.
2. Given "Femur" with whole-word on, When the text contains "femurs", Then it is not linked; with whole-word off, the "femur" part of "femurs" is linked.
3. Given alias "ئێسکی ران" with whole-word on, When a Sorani page contains "ئێسکی رانەکە", Then it is not linked; when it contains "ئێسکی ران." it is linked (Unicode letter boundaries, section 6).
4. Given "Femur" appears 9 times on the page and "Link only the first occurrence" is on (default), Then only the first occurrence in each content block is linked.
5. Given the text "Femur" is inside a link, code block or heading, Then it is not linked.
6. Given the entry "Femur" itself is displayed, Then the word "femur" in its own definition is not linked to itself.
7. Given a term "12", When a page contains "12 students", Then it is not linked (numbers below 1000 are never linked).

### US-7 Categories (P2)
As a teacher, I want to group entries in categories so that students can study one topic.

Acceptance scenarios:
1. When I create category "Upper limb", Then it appears in the category list; names are unique per glossary (normalised).
2. Given category "Upper limb" with 12 entries, When I delete it, Then the 12 entries stay and become "Not categorised"; the deletion is audited.
3. Given "Category names link too" is on for "Upper limb", Then occurrences of "Upper limb" in course text link to the category list.

### US-8 Export and import (P2)
As a teacher, I want to export my glossary and import it into next year's course or from Moodle so that I do not retype 300 terms.

Acceptance scenarios:
1. When I press "Export XML", Then I download a Moodle-compatible glossary XML file (GLOSSARY / INFO / ENTRIES / ENTRY with CONCEPT, DEFINITION, FORMAT, USEDYNALINK, CASESENSITIVE, FULLMATCH, TEACHERENTRY, ALIASES, CATEGORIES) with approved entries only and embedded images as base64 files.
2. When I press "Export CSV", Then I download a UTF-8 CSV with BOM: concept, definition (plain text), aliases (separated by `|`, each as `text@locale` when a locale is set), categories (separated by `|`).
3. Given a Moodle XML file with 300 entries of which 4 duplicate existing terms, When I import into "Anatomy terms" with "Include categories: yes", Then 296 entries are created as approved and authored by me, missing categories are created, and the report lists the 4 skipped terms with the reason "Duplicate term".
4. Given an XML file whose definitions contain `<script>` or `javascript:` links, When I import, Then definitions are sanitised by the 011 sanitiser and the report lists "2 definitions were cleaned".
5. Given a 25 MB file, When I upload it, Then I see "File too large (max 20 MB)".

### US-9 Completion (P2)
As a teacher, I want a glossary to count as complete when a student has 3 approved entries so that contributions are tracked.

Acceptance scenarios:
1. Given completion "approved entries: 3", When Rawa's third entry is approved, Then her completion for the glossary becomes complete; if one entry is later rejected or deleted, it becomes incomplete again.

### US-10 Comments on entries (P3)
As a student, I want to comment on an entry so that I can ask for an example.

Acceptance scenarios:
1. Given comments are enabled, When I add "Is this the same as thigh bone?", Then it appears under the entry; the author can edit or delete it within 30 minutes; teachers can delete any comment.

### US-11 Copy an entry to another glossary (P3)
As a teacher, I want to copy an entry from a students' glossary to my course's reference glossary so that good student work is kept.

Acceptance scenarios:
1. Given course MED210 has glossaries "Student terms" and "Reference terms", When I choose "Copy to Reference terms" on Rawa's entry "Patella", Then a new approved entry is created in "Reference terms" with `copied_from_entry_id` set and Rawa credited as original author; the original stays.

## Functional requirements

### Settings

- FR-001: A glossary MUST be a content item of type `glossary` (011) with a 1:1 `glossaries` row: `requires_approval` (default from site setting `glossary.requires_approval_default`, true), `allow_duplicates` (default false), `students_can_always_edit` (default false), `edit_window_minutes` (default 30, 1 to 1,440), `comments_enabled` (default false), `auto_link` (default from site setting, true), `auto_link_first_only` (default true), `entries_per_page` (default 20, 1 to 200), `default_view` (`letter`, `category`, `date`, `author`).
  Moodle: `mod_form.php`; site settings `glossary_defaultapproval` 1, `glossary_dupentries` 0, `glossary_allowcomments` 0, `glossary_linkbydefault` 1, `glossary_entbypage` 10; `$CFG->maxeditingtime` default 1800 s.
  Kani differs: Moodle's default `defaultapproval = 1` means student entries are published without review; Kani defaults to approval required (teacher approves content, per the brief's AI and content rules).
- FR-002: Kani MUST NOT offer global glossaries, main/secondary glossaries, display formats, RSS or a separate print view; one clean list view with filters replaces the 7 display formats, and the browser's print style covers printing.
  Moodle: `globalglossary`, `mainglossary`, `displayformat` and `glossary_formats` (7 formats), `rsstype`, `allowprintview`.

### Entries

- FR-003: An entry MUST have a concept (1 to 255 characters, trimmed), a definition (sanitised rich text, required, max 64 KB), optional attachments (files per 011, max 10), aliases (0 to 20, each 1 to 255 characters with an optional locale code from `kmr-Arab`, `ckb`, `kmr`, `ar`, `en`), categories (0 or more), and per-entry linking flags `auto_link` (default from site setting `glossary.entry_auto_link_default`, true in Kani, false in Moodle), `case_sensitive` (default false), `whole_word` (default true).
  Moodle: `glossary_entries` (`concept`, `definition`, `usedynalink`, `casesensitive`, `fullmatch`), `glossary_alias`; defaults `glossary_linkentries` 0, `glossary_casesensitive` 0, `glossary_fullmatch` 0.
  Kani differs: whole-word defaults to true because partial matches inside Kurdish and Arabic words produce wrong links (see FR-021); aliases carry a locale.
- FR-004: When duplicates are not allowed, the normalised key of the concept MUST be unique among non-deleted entries in the glossary, and no alias key MAY equal another entry's concept or alias key.
  Moodle: `glossary_concept_exists()` and `mod_glossary_entry_form::validation()` compare `LOWER(concept)` only; aliases are never checked.
- FR-005: A new entry by a user with `glossary.manage` MUST be approved at once; a new entry by a student MUST be `pending` when `requires_approval`, else `approved`.
  Moodle: `glossary_edit_entry()` sets `approved = 1` when `defaultapproval` or `mod/glossary:approve`.
- FR-006: When a student edits an approved entry in a glossary that requires approval, Kani MUST store the edit as a pending revision (`glossary_entry_revisions`) and keep serving the approved content until a teacher approves the revision.
  Kani differs: `glossary_edit_entry()` sets `approved = 0` on every student edit, so the entry disappears for everyone (and from auto-links) until re-approved.
- FR-007: Students MAY edit or delete their own entries only within `edit_window_minutes` of creation unless `students_can_always_edit`; users with `glossary.manage` MAY edit or delete any entry at any time.
  Moodle: `mod_glossary_can_delete_entry()` and the edit form check `time() - timecreated < $CFG->maxeditingtime || editalways`.
- FR-008: Deleting an entry MUST soft-delete it with its aliases, category links and comments (restorable from the course bin for 30 days), update completion, and invalidate the auto-link index.
  Kani differs: `mod_glossary_delete_entry()` hard-deletes and leaves `glossary_entries_categories` rows behind (orphans).
- FR-009: The entry page MUST show concept, aliases grouped by locale, definition, attachments, categories, author (unless hidden for imported entries), and last update.

### Approval

- FR-010: Teachers MUST have a "Waiting for approval" list with count, oldest first, with Approve, Reject (reason required, max 500 characters) and bulk Approve for up to 100 selected entries.
  Moodle: `approve.php` (one at a time, no reason), `glossary_get_entries_to_approve()`.
- FR-011: Approve and reject MUST be idempotent and audited; a rejected entry MUST stay visible to its author with the reason and MAY be edited and resubmitted.
  Moodle: `entry_disapproved` sets `approved = 0`; the author is not told why.
- FR-012: Pending and rejected entries MUST be invisible to other students in lists, search, counts and auto-linking.
  Moodle: `glossary_can_view_entry()`; `concept_cache::fetch_concepts()` uses `approved = 1`.

### Categories

- FR-013: Categories MUST have a name (1 to 100 characters, unique normalised key per glossary) and a `link_name` flag; deleting a category MUST keep its entries.
  Moodle: `glossary_categories` (`name`, `usedynalink`); category concepts are always case-sensitive and whole-word in the filter (`fetch_concepts()` returns `1 AS casesensitive, 1 AS fullmatch`).

### Browsing and search

- FR-014: The letter bar MUST follow the viewer's locale alphabet (section 6) followed by the Latin alphabet (for kmr, ckb, kmr-Arab, ar) and "Other" (concepts starting with a digit or symbol) and "All".
  Moodle: the alphabet comes from the language pack string `alphabet` (`langconfig.php`), and `showspecial`, `showall`.
- FR-015: Sorting MUST use the viewer's locale collation (PostgreSQL ICU collations `ckb-x-icu`, `ar-x-icu`, `en-x-icu`, with `ckb` used for kmr-Arab), not byte order.
- FR-016: Search MUST match the normalised concept, aliases and plain-text definition, ranking concept or alias matches first; it MUST use a trigram index for concepts and aliases and full-text (`simple` config) for definitions.
  Moodle: `glossary_get_entries_by_search()` uses `LIKE` on concept, alias and (optional) definition.
- FR-017: Lists MUST paginate by `entries_per_page` and filter by letter, category (including "Not categorised"), author and date.

### Auto-linking

- FR-018: When the glossary has `auto_link = true`, approved entries with `auto_link = true` (concept and every alias) and categories with `link_name = true` MUST be linked in rich text rendered inside the same course: pages, text items, section summaries, assignment and quiz instructions, discussion posts and announcements.
  Moodle: `filter_glossary\text_filter`, using `concept_cache::get_concepts($courseid)`, plus global glossaries from any course.
- FR-019: Linking MUST happen at render time on sanitised HTML; stored content MUST never change.
- FR-020: Linking MUST skip text inside `a`, `code`, `pre`, `kbd`, `script`, `style`, `textarea`, `button`, headings `h1` to `h6`, and elements with the class `kani-nolink`; it MUST NOT link a term inside the displayed entry's own definition; it MUST NOT link phrases that are whole numbers below 1000.
  Moodle: `filter_phrases()` default ignore tags (`head`, `nolink`, `span.nolink`, `script`, `textarea`, `select`, `a`); `$GLOSSARY_EXCLUDEENTRY`; `filter_prepare_phrases_for_filtering()` skips integers below 1000 (bug 1446).
  Kani differs: headings and code are also skipped.
- FR-021: Whole-word matching MUST use Unicode boundaries: a match counts only when the character before and after is not a letter, mark or digit (`\p{L}`, `\p{M}`, `\p{N}`), and the zero-width non-joiner (U+200C) counts as part of a word.
  Kani differs: `filter_prepare_phrases_for_filtering()` (`public/lib/filterlib.php`) adds `\b` only when `preg_match('~^\w~', ...)` / `preg_match('~\w$~', ...)` succeed; these checks run without the `u` flag, so they are false for any phrase that starts or ends with a Kurdish or Arabic letter. For those terms the whole-word option silently does nothing and "کار" links inside "کارگە".
- FR-022: Matching MUST be case-insensitive (Unicode case fold) unless the entry is case-sensitive, and MUST apply Arabic-script normalisation: remove tatweel (U+0640) and harakat (U+064B to U+0652), and treat Arabic ك as Kurdish ک and Arabic ي and ى as Kurdish ی (setting `glossary.unify_arabic_letters`, default true; see open questions).
  Moodle: case-insensitive patterns use the `iu` flags; case-sensitive ones have no `u` flag; no Arabic normalisation.
- FR-023: When several terms overlap, the longest match MUST win, then the earliest position; each text position MUST be linked at most once.
  Moodle: `sort_entries_by_length()` before filtering.
- FR-024: With `auto_link_first_only = true`, only the first occurrence of each term per content block (one page body, one post) MUST be linked.
  Moodle: site settings `filtermatchoneperpage` and `filtermatchonepertext` (both off by default), so every occurrence is linked.
- FR-025: A link MUST open a popover with concept, aliases and the first 300 characters of the definition, with "Open entry"; on phones it MUST open on tap, not hover.
  Moodle: `filter_glossary/autolinker` AMD module shows the entry in a dialogue.
- FR-026: The linker MUST be built once per course per index version (an automaton over normalised terms, for example Aho-Corasick) and cached in Redis keyed `glossary:links:{course_id}:{index_version}`; any change to an entry, alias, category, approval or glossary visibility MUST bump `index_version`.
  Moodle: `concept_cache` in MUC with `reset_glossary()` on changes, and a per-request cache of the prepared regex list in `text_filter::get_all_concepts()`; one regular expression per concept is run over every text.
- FR-027: Auto-linking MUST respect visibility: entries from a hidden or not-yet-available glossary (013) MUST NOT be linked for users who cannot see that glossary.
  Moodle: `get_course_concepts()` filters by `cm->uservisible`.

### Import and export

- FR-028: Export MUST produce Moodle glossary XML (round-trip compatible with Moodle 3.9 to 5.3) and CSV, approved entries only, by users with `glossary.export`.
  Moodle: `glossary_generate_export_file()`; `export.php`.
- FR-029: Import MUST accept Moodle glossary XML and Kani CSV up to 20 MB and 5,000 entries, into the current glossary only, and MUST run as a queued job with a report (created, skipped as duplicate, skipped as invalid, cleaned definitions, categories created).
  Moodle: `import.php` can also create a new glossary from the file (`dest = newglossary`).
  Kani differs: import into an existing glossary only; create the glossary first.
- FR-030: Imported entries MUST be approved, authored by the importer with `imported = true`, and their definitions MUST be sanitised by 011 (no `noclean`, no `javascript:` URLs).
  Moodle: imported entries get `approved = 1`, `userid = $USER->id`, `teacherentry = 1`; definitions keep their HTML after `trusttext_strip()`.
- FR-031: The duplicate check on import MUST use one query for all keys of the file, not one query per entry.
  Moodle: `import.php` runs `record_exists_select()` per entry.

### Completion, comments, copy, AI

- FR-032: Completion (013) MUST support "has N approved entries" (1 to 100).
  Moodle: `custom_completion::get_state()` counts entries with `approved = 1`.
- FR-033: Comments, when enabled, follow the rules in 201 FR-029 (same table shape, own table).
- FR-034: Course copy (012) MUST copy the glossary, its categories and teacher-authored approved entries; student entries MUST be copied only when the teacher ticks "Include student entries".
- FR-035: Copying an entry to another glossary in the same course MUST create a new entry (not move it), keep the original author in `original_author_id` and set `copied_from_entry_id`.
  Kani differs: `exportentry.php` moves the entry into the main glossary and sets `sourceglossaryid`; deleting it there moves it back.
- FR-036: If the AI helper is enabled, "Suggest terms from this PDF" MAY create pending entries with `source = 'ai_draft'`; they MUST stay pending until a teacher approves each one, whatever `requires_approval` says.

## Business rules and calculations

### Entry status

```mermaid
stateDiagram-v2
    [*] --> approved: created by teacher, or approval not required
    [*] --> pending: created by student, approval required
    pending --> approved: teacher approves
    pending --> rejected: teacher rejects (reason)
    rejected --> pending: author edits and resubmits
    approved --> approved: teacher edit, or student edit without approval
    approved --> approved_with_pending_revision: student edit, approval required
    approved_with_pending_revision --> approved: revision approved (content replaced) or rejected (content kept)
    approved --> deleted: delete (soft)
    pending --> deleted
    rejected --> deleted
```

`approved_with_pending_revision` is not a stored status; it is `status = 'approved'` plus a row in `glossary_entry_revisions` with `status = 'pending'`.

### Normalised key (uniqueness and matching)

1. Unicode NFC; trim; collapse runs of white space to one space.
2. Remove tatweel U+0640 and harakat U+064B to U+0652.
3. If `glossary.unify_arabic_letters`: ك (U+0643) to ک (U+06A9); ي (U+064A) and ى (U+0649) to ی (U+06CC).
4. Unicode case fold (for uniqueness always; for matching unless the entry is case-sensitive).

Example: "  عظمُ الفخذ " and "عظم الفخذ" have the same key.

### Locale alphabets for the letter bar

| Locale | Letters |
| --- | --- |
| ckb, kmr-Arab | ئ ا ب پ ت ج چ ح خ د ر ڕ ز ژ س ش ع غ ف ڤ ق ک گ ل ڵ م ن ھ ە و ۆ ی ێ |
| ar | ا ب ت ث ج ح خ د ذ ر ز س ش ص ض ط ظ ع غ ف ق ك ل م ن ه و ي |
| kmr | A B C Ç D E Ê F G H I Î J K L M N O P Q R S Ş T U Û V W X Y Z |
| en | A to Z |

The first letter of an entry is taken from its normalised key; أ إ آ map to ا for the bar. The Badini (kmr-Arab) and Sorani lists need native-speaker review (brief: open question).

### Limits and defaults

| Item | Default | Limit |
| --- | --- | --- |
| Edit window | 30 min | 1 to 1,440 min |
| Entries per page | 20 | 1 to 200 |
| Aliases per entry | none | 20 |
| Attachments per entry | none | 10 |
| Definition size | none | 64 KB sanitised HTML |
| Entries per glossary | none | 10,000 |
| Linkable terms per course | none | 20,000 (beyond that, auto-link is refused with a message) |
| Import file | none | 20 MB, 5,000 entries |
| Popover excerpt | 300 characters | fixed |

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit settings, delete glossary | teacher; assistant when `assistants_can_edit_content` | course |
| View approved entries | everyone with `course.view` and the item visible | course |
| Add entries | student, teacher, assistant | course |
| Edit or delete own entry | author (student within edit window) | own |
| Edit or delete any entry, manage categories, approve, reject | teacher; assistant when `assistants_can_edit_content` | course |
| Import | teacher; assistant when `assistants_can_edit_content` | course |
| Export | teacher, assistant, site_admin | course |
| Comment | everyone who can view the entry, when enabled | course |
| Site defaults | site_admin | site |

New abilities for 002: `glossary.add_entry` (teacher, assistant, student; Student view shows it disabled), `glossary.manage` (teacher A, assistant S `assistants_can_edit_content`, site_admin A), `glossary.export` (teacher, assistant, site_admin).

Moodle: `public/mod/glossary/db/access.php` has 16 capabilities (`view` allowed to guest, `write`, `manageentries`, `managecategories`, `comment`, `managecomments`, `import`, `export`, `approve`, `rate`, `viewrating`, `viewanyrating`, `viewallratings`, `exportentry`, `exportownentry`, `addinstance`).

## Data model

```sql
create table glossaries (
  content_item_id            bigint primary key,
  type                       text not null default 'glossary' check (type = 'glossary'),
  requires_approval          boolean not null default true,
  allow_duplicates           boolean not null default false,
  students_can_always_edit   boolean not null default false,
  edit_window_minutes        smallint not null default 30 check (edit_window_minutes between 1 and 1440),
  comments_enabled           boolean not null default false,
  auto_link                  boolean not null default true,
  auto_link_first_only       boolean not null default true,
  entries_per_page           smallint not null default 20 check (entries_per_page between 1 and 200),
  default_view               text not null default 'letter' check (default_view in ('letter','category','date','author')),
  index_version              integer not null default 1,
  created_at                 timestamptz not null default now(),
  updated_at                 timestamptz not null default now(),
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade
);

create table glossary_entries (
  id                    bigint generated always as identity primary key,
  glossary_id           bigint not null references glossaries(content_item_id) on delete cascade,
  concept               text not null check (char_length(concept) between 1 and 255),
  concept_key           text not null,
  first_letter          text not null,                  -- from concept_key, for the letter bar
  definition            text not null,                  -- sanitised HTML
  definition_text       text not null,                  -- plain text for search and popover
  status                text not null default 'approved' check (status in ('pending','approved','rejected')),
  rejection_reason      text check (char_length(rejection_reason) <= 500),
  auto_link             boolean not null default true,    -- Action fills it from glossary.entry_auto_link_default
  case_sensitive        boolean not null default false,
  whole_word            boolean not null default true,
  source                text not null default 'manual' check (source in ('manual','import','copy','ai_draft')),
  author_id             bigint references users(id) on delete set null,
  original_author_id    bigint references users(id) on delete set null,
  copied_from_entry_id  bigint references glossary_entries(id) on delete set null,
  approved_by           bigint references users(id) on delete set null,
  approved_at           timestamptz,
  version               integer not null default 1,
  search_vector         tsvector generated always as (to_tsvector('simple', concept || ' ' || definition_text)) stored,
  created_at            timestamptz not null default now(),
  updated_at            timestamptz not null default now(),
  deleted_at            timestamptz,
  deleted_by            bigint references users(id) on delete set null,
  check ((status = 'approved') = (approved_at is not null)),
  check (status <> 'rejected' or rejection_reason is not null),
  check (source <> 'ai_draft' or status <> 'approved' or approved_by is not null)
);
create index on glossary_entries (glossary_id, status, first_letter, concept_key) where deleted_at is null;
create index on glossary_entries (glossary_id, updated_at desc) where deleted_at is null;
create index on glossary_entries (author_id, glossary_id) where deleted_at is null;
create index glossary_entries_trgm on glossary_entries using gin (concept_key gin_trgm_ops);
create index glossary_entries_fts on glossary_entries using gin (search_vector);
-- uniqueness when duplicates are off is enforced in the Action under an advisory lock per glossary
-- (a partial unique index cannot read the per-glossary setting)

create table glossary_entry_aliases (
  id          bigint generated always as identity primary key,
  entry_id    bigint not null references glossary_entries(id) on delete cascade,
  alias       text not null check (char_length(alias) between 1 and 255),
  alias_key   text not null,
  locale      text check (locale in ('kmr-Arab','ckb','kmr','ar','en')),
  unique (entry_id, alias_key)
);
create index glossary_aliases_trgm on glossary_entry_aliases using gin (alias_key gin_trgm_ops);

create table glossary_entry_revisions (            -- pending student edits of approved entries
  id            bigint generated always as identity primary key,
  entry_id      bigint not null references glossary_entries(id) on delete cascade,
  concept       text not null,
  definition    text not null,
  aliases       jsonb not null default '[]',      -- [{alias, locale}]; justified: snapshot read whole
  category_ids  bigint[] not null default '{}',
  status        text not null default 'pending' check (status in ('pending','approved','rejected')),
  decided_by    bigint references users(id) on delete set null,
  decided_at    timestamptz,
  reason        text,
  created_by    bigint references users(id) on delete set null,
  created_at    timestamptz not null default now()
);
create unique index glossary_revisions_one_pending on glossary_entry_revisions (entry_id) where status = 'pending';

create table glossary_categories (
  id           bigint generated always as identity primary key,
  glossary_id  bigint not null references glossaries(content_item_id) on delete cascade,
  name         text not null check (char_length(name) between 1 and 100),
  name_key     text not null,
  link_name    boolean not null default false,
  unique (glossary_id, name_key)
);

create table glossary_entry_categories (
  entry_id     bigint not null references glossary_entries(id) on delete cascade,
  category_id  bigint not null references glossary_categories(id) on delete cascade,
  primary key (entry_id, category_id)
);
create index on glossary_entry_categories (category_id);

create table glossary_entry_comments (
  id          bigint generated always as identity primary key,
  entry_id    bigint not null references glossary_entries(id) on delete cascade,
  author_id   bigint not null references users(id) on delete restrict,
  body        text not null check (char_length(body) between 1 and 2000),
  edited_at   timestamptz,
  created_at  timestamptz not null default now(),
  deleted_at  timestamptz,
  deleted_by  bigint references users(id) on delete set null
);

create table glossary_import_batches (
  id               bigint generated always as identity primary key,
  glossary_id      bigint not null references glossaries(content_item_id) on delete cascade,
  format           text not null check (format in ('moodle_xml','csv')),
  file_id          uuid references files(id) on delete set null,
  status           text not null check (status in ('queued','running','done','failed')),
  include_categories boolean not null default true,
  created_count    integer not null default 0,
  skipped_count    integer not null default 0,
  cleaned_count    integer not null default 0,
  report           jsonb not null default '[]',   -- [{row, concept, reason_key}]
  started_by       bigint references users(id) on delete set null,
  created_at       timestamptz not null default now(),
  finished_at      timestamptz
);
```

Notes:
- `files` (011) gets `glossary_entry_id bigint null references glossary_entries(id) on delete cascade` and the owner CHECK updated.
- Course-level link index version: `courses.glossary_link_version` is not added; the Redis key uses the max `index_version` of the course's glossaries plus the course `structure_version` (010), read in one query.
- Models and Query Builders: `Glossary`, `GlossaryEntry` (`GlossaryEntryQuery::approved()`, `visibleTo(User)`, `byLetter(string, locale)`, `search(string)`), `GlossaryCategory`. Actions: `CreateGlossaryEntry`, `UpdateGlossaryEntry`, `ApproveGlossaryEntry`, `RejectGlossaryEntry`, `DecideGlossaryRevision`, `DeleteGlossaryEntry`, `ImportGlossary`, `ExportGlossary`, `CopyGlossaryEntry`, `BuildGlossaryLinker`, `NormaliseGlossaryTerm`. DTOs: `GlossaryEntryData`, `GlossaryAliasData`, `GlossaryImportReportData`. Rendering hook: `GlossaryLinkTransformer` registered with 011's rich-text render pipeline.

```mermaid
erDiagram
    content_items ||--|| glossaries : "type glossary"
    glossaries ||--o{ glossary_entries : has
    glossaries ||--o{ glossary_categories : has
    glossary_entries ||--o{ glossary_entry_aliases : aliases
    glossary_entries ||--o{ glossary_entry_categories : in
    glossary_categories ||--o{ glossary_entry_categories : groups
    glossary_entries ||--o{ glossary_entry_revisions : "pending edits"
    glossary_entries ||--o{ glossary_entry_comments : comments
    glossaries ||--o{ glossary_import_batches : imports
```

## Events, notifications and audit

| Domain event | Fired by | Notification (050) | Audit key (060) |
| --- | --- | --- | --- |
| `GlossaryEntryCreated` | CreateGlossaryEntry | if pending: teachers of the course, in-app, batched every 15 min (`glossary.entries_awaiting_approval`, low) | activity log `glossary.entry.created` |
| `GlossaryEntryUpdated` | UpdateGlossaryEntry | if a revision is pending: as above | activity log `glossary.entry.updated` |
| `GlossaryEntryApproved` / `GlossaryRevisionApproved` | Approve / DecideGlossaryRevision | author in-app and push (`glossary.entry_decided`) | `glossary.entry.approved` |
| `GlossaryEntryRejected` / `GlossaryRevisionRejected` | Reject / DecideGlossaryRevision | author in-app and push with reason | `glossary.entry.rejected` (reason) |
| `GlossaryEntryDeleted` | DeleteGlossaryEntry | author in-app when deleted by someone else | `glossary.entry.deleted` |
| `GlossaryImported` | ImportGlossary job | importer in-app with the report link | `glossary.imported` (counts, file sha256) |
| `GlossaryLinkIndexChanged` | any of the above, category or settings change | none | none (cache bump only) |

Moodle: 13 events (`entry_created`, `entry_approved`, `entry_disapproved`, `category_created`, ...) and no `db/messages.php`: teachers are not told about entries to approve and students are not told about decisions.

## Interface notes

- Glossary page: search box at the top, letter bar (scrolls horizontally on phones), tabs Letter / Category / Author / Date, entries as compact cards (concept, aliases as small chips with locale codes, first lines of the definition).
- Classic: tabs under the title as in Moodle. Modern: segmented control, entry details in a side sheet; command palette entry "Look up term".
- Approval queue: list with checkboxes, Approve and Reject buttons, reject dialog with reason; badge count in the course navigation for teachers.
- Auto-links: dotted underline plus a small icon, keyboard focusable, popover with `role="dialog"`; hidden from print.
- Locales kmr-Arab, ckb, kmr, ar, en; `dir="auto"` on concepts and aliases so mixed-script terms display correctly; Western digits in counts and dates.

## Performance and Octane notes

- Glossary list: 2 queries (entries page with author names, aliases and categories for those ids) plus 1 count; no N+1.
- Auto-linker: built at most once per course per index version (one query for all linkable terms of visible glossaries), serialised to Redis; per request it is loaded once into a request-scoped service (never a static property), and linking a 20 KB page with 2,000 terms runs in under 5 ms.
- Rendered-with-links HTML is not cached per user; the transform is fast enough and visibility can differ per user.
- Import runs on the `default` queue in chunks of 500 entries per transaction; one duplicate-check query per chunk.
- Search: trigram plus full-text indexes; target under 50 ms for 10,000 entries.

## Edge cases

- Two students add the same term at the same moment with duplicates off: the advisory lock serialises the check; the second gets "This term already exists".
- Teacher turns duplicates off when duplicates already exist: allowed; existing duplicates are listed with a warning, new ones are refused.
- Term equals a common word ("the", "و"): teachers can turn auto-link off per entry; Kani warns when a linkable term is shorter than 3 characters.
- Two glossaries in a course define the same term: both are linkable; the popover shows both definitions with their glossary names.
- Glossary hidden from students: its terms stop linking for students at once (index version bump), and still link for teachers.
- Entry with attachments deleted: files follow the soft delete and are purged with it after 30 days.
- Student unenrolled: their approved entries stay with their name; pending entries stay pending for the teacher.
- Imported XML with `FORMAT` other than HTML (Moodle auto-format or Markdown): converted to HTML before sanitising.
- Concept with mixed scripts ("CT scan / سکانی CT"): first letter is taken from the first character; sorted under "C".
- Concepts containing regex characters (`C++`, `(a)`): matching uses literal automata, no regex, so no escaping bugs.

## Out of scope for v1

Whole feature (not planned). Inside this spec, also out:
- Ratings of entries and a glossary grade item (Moodle `assessed`, `scale`, rating aggregation).
- Global (site-wide) and org-unit glossaries; a later spec could add `owner_type = 'org_unit'` as 030 does for question banks.
- RSS, print view, display-format plugins, tags.
- Linking terms outside the glossary's own course.

## Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `glossary` | `content_items` (type glossary) + `glossaries`; `defaultapproval` 1 to `requires_approval = false`; `allowduplicatedentries`, `editalways`, `allowcomments`, `usedynalink`, `entbypage` mapped; `globalglossary`, `mainglossary`, `displayformat`, `rss*`, `allowprintview`, `showalphabet/showall/showspecial` dropped (reported) |
| `glossary_entries` | `glossary_entries`; `approved` 1/0 to approved/pending; `usedynalink`, `casesensitive`, `fullmatch` to `auto_link`, `case_sensitive`, `whole_word`; `definitionformat` converted to HTML then sanitised; `sourceglossaryid` set: entry stays in its current glossary with `copied_from_entry_id` null and a report line |
| `glossary_alias` | `glossary_entry_aliases` (locale null; teacher may tag later) |
| `glossary_categories`, `glossary_entries_categories` | `glossary_categories`, `glossary_entry_categories` (orphan links dropped) |
| comments with `commentarea = 'glossary_entry'` | `glossary_entry_comments` |
| ratings (`rating` with component `mod_glossary`) | dropped (reported count) |
| `glossary_formats` | dropped |
| Glossary XML file (export.php format) | US-8 import |

## Open questions

1. Is there a department asking for trilingual term lists? (Strongest case for promoting this spec.)
2. Should ك/ک and ي/ی/ى be unified for matching and uniqueness by default? (Guess: yes for matching; native-speaker check needed.)
3. Should the Badini letter bar differ from Sorani? (Needs native-speaker review.)
4. Should students see the author of each entry? (Guess: yes, as Moodle, with a per-glossary switch.)

## Changes needed in v1 specs

- **011**: add `glossary` to `content_items.type` CHECK; add `files.glossary_entry_id` with the owner CHECK updated; the rich-text render pipeline needs a registered transformer hook (`RichTextTransformer` interface) that receives the course id and viewer, so auto-linking can run without changing stored HTML.
- **002**: add abilities `glossary.add_entry`, `glossary.manage`, `glossary.export`.
- **050**: add types `glossary.entries_awaiting_approval` (low, batched) and `glossary.entry_decided`.
- **013**: completion condition "N approved glossary entries".
- **012**: copy handler for glossaries (teacher entries, optional student entries).
- **061**: site settings `glossary.requires_approval_default`, `glossary.auto_link_default`, `glossary.entry_auto_link_default`, `glossary.unify_arabic_letters`.
