# Collections (database activity)

Spec ID: 207 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, abilities), 003 (enrolment), 004 (groups, group mode), 010 (courses, sections), 011 (content items, rich text sanitiser, files), 013 (completion), 040 (gradebook), 050 (notifications), 051 (discussion comments pattern), 060 (audit log), 061 (site settings)

## 1. Summary

A "Collection" is a course item where the teacher designs a simple form (typed fields such as text, number, date, menu, file, picture, URL) and students add entries that the class can browse, search, sort and comment on. Typical uses: a shared bank of project proposals, a gallery of student photos or designs, a class glossary of terms in Kurdish, Arabic and English, a list of useful resources, or a lab sample register. Teachers can require approval before others see an entry, limit how many entries each student adds, open and close the collection by date, and optionally give a mark.

Kani's version uses fixed, accessible list and card layouts instead of Moodle's teacher-written HTML, CSS and JavaScript templates.

## 2. Why not planned, and what would change that

- **kani-mapping.md lists the database activity under "Never (or not for universities)"** and research (`features/03-activities.md` section 6) judged it unsafe and hard to make accessible and right-to-left as a generic module: teacher-authored HTML and JavaScript templates, EAV storage, and templates that break on mobile.
- **Low use in regional universities.** Lecturers who need lists use a discussion (spec 051), a shared spreadsheet link, or an assignment.
- **Cost:** the minimal version below is about 3 to 4 weeks (field builder, typed validation, list/card/detail views, search, approval, import/export). Moodle's full feature set (custom templates, presets with JS, RSS, ratings with aggregation) would be much more.
- **Alternatives:** discussions with attachments (proposals, galleries), Glossary-like use through a Page, assignments with "visible to classmates" (not in v1).
- **What would change it:** repeated requests for one specific pattern (most likely "project proposal bank with approval" for graduation projects, or a multilingual glossary). In that case build this spec's fixed-layout version, or a purpose-made feature for that pattern, never custom templates.

## 3. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns the item type on or off, sets limits, manages site-wide presets |
| registrar | No role here (may read exports for audits) |
| org_manager / org_viewer | Read collections in their unit (read-only) |
| teacher | Creates the collection, designs fields, sets rules, approves entries, edits or deletes any entry, grades, imports and exports |
| assistant | Approves and edits entries (own groups when the course uses separate groups); grades if `assistants_can_grade` |
| student | Adds, edits and deletes own entries within the rules; browses, searches, comments; exports own entries |
| viewer | Browses approved entries; cannot add or comment |
| guest | No access |

## 4. User stories

### US-1 Create a collection from a preset (P1)
As a teacher, I want to start from a ready-made design so that I can set up a proposal bank in two minutes.

Acceptance scenarios:
1. Given course "CE499 Graduation Project", When I add a Collection "Project proposals" from preset "Proposals", Then it is created with fields Title (short text, required), Supervisor (menu), Summary (long text, required), Status (menu: Proposed, Approved, Rejected; teacher-only), Attachment (file, optional), and list layout "table".
2. Given presets "Proposals", "Gallery", "Glossary", "Resources" and "Blank", Then each preview shows its fields and layout before I choose.
3. Given a preset field name that already exists in the collection, When I apply the preset to a non-empty collection, Then I must map or skip each conflicting field; no field is silently replaced.

### US-2 Design fields (P1)
As a teacher, I want to add and order typed fields so that entries hold the data I need.

Acceptance scenarios:
1. Given an empty collection, When I add field "Year" of type number with min 2020, max 2030, 0 decimals, required, Then the add form shows a number input and rejects 2031 with "Year must be between 2020 and 2030".
2. Given a menu field "Department" with options Civil, Electrical, Mechanical, When I rename option "Electrical" to "Electrical and Computer", Then existing entries show the new label (options have stable ids).
3. Given 20 fields, When I try to add the 31st, Then it is refused with "A collection can have at most 30 fields".
4. Given entries exist, When I change field "Year" from number to text, Then the change is refused with "Field type cannot change after entries exist; add a new field instead".
5. Given entries exist, When I delete field "Year", Then I must confirm "Delete field and its values in 46 entries"; the values move to the item's 7-day recycle bin with the field.

### US-3 Add an entry (P1)
As a student, I want to fill the form and submit my entry so that the class can see it.

Acceptance scenarios:
1. Given the collection is open and "Entries per student" is 1, When I submit Title "Solar-powered irrigation", Summary (120 words) and a 3 MB PDF, Then my entry is saved, I see "Waiting for approval" (approval on), and I can still edit it.
2. Given I already have 1 entry and the limit is 1, Then the "Add entry" button is hidden and a direct request is refused with "You have reached the limit of 1 entry".
3. Given two requests to add my first entry arrive at the same moment (double tap), Then only one entry is created.
4. Given the collection closes 2027-05-01 23:59 (Asia/Baghdad), When I submit at 2027-05-02 00:01 (any route: web, API), Then the entry is refused with "This collection closed on 1 May 2027 23:59".

### US-4 Approval (P1)
As a teacher, I want to approve entries before classmates see them so that inappropriate or duplicate proposals stay hidden.

Acceptance scenarios:
1. Given approval is on, Then unapproved entries are visible only to their author and to staff, marked "Pending".
2. When I approve Rawan's entry, Then it becomes visible to the class and Rawan gets "Your entry 'Solar-powered irrigation' was approved".
3. Given "Students can edit approved entries" is off, Then Rawan cannot edit after approval.
4. Given "Students can edit approved entries" is on and "Re-approve after student edit" is on (default), When Rawan edits an approved entry, Then it returns to Pending and staff see "Changed since approval".
5. When I reject an entry with reason "Duplicate of entry 12", Then the author sees the reason and can edit and resubmit.

### US-5 Browse, search and sort (P1)
As a student, I want to search the collection so that I can find a topic quickly.

Acceptance scenarios:
1. Given 240 approved entries, Then the list shows 20 per page (choice 10, 20, 50, 100) with the layout chosen by the teacher (table, cards, or compact list).
2. When I search "solar", Then entries whose text, long text, menu labels or URL titles contain "solar" (case-insensitive, Arabic-script normalised: ي/ی, ك/ک, ە/ه variants) are shown.
3. When I filter Department = Civil and Year between 2026 and 2027, Then only matching entries show; numeric filters compare numbers, so 2026.0 equals 2026.
4. When I sort by Year descending, Then numbers sort numerically and empty values go last.

### US-6 Comments (P2)
As a student, I want to comment on an entry so that I can ask the author a question.

Acceptance scenarios:
1. Given comments are on, When I post "Which pump will you use?" on an approved entry, Then the author gets an in-app notification and the comment appears with my name and time.
2. Given comments are on, Then comments are not allowed on pending entries except by the author and staff.

### US-7 Grade entries (P2)
As a teacher, I want to give each student a mark for their contribution so that it counts in the gradebook.

Acceptance scenarios:
1. Given grading on with max 10, When I open the grading view, Then I see one row per student with their entries and enter 8 for Rawan, Then the gradebook shows 8.00 / 10 for "Project proposals".
2. Given grading is off, Then no gradebook item exists.

### US-8 Import and export (P2)
As a teacher, I want to import entries from a spreadsheet and export everything so that I can move data in and out.

Acceptance scenarios:
1. Given a CSV with headers Title, Supervisor, Summary, username and 45 rows, When I import, Then a preview lists 43 valid rows and 2 errors ("Row 7: Summary is required", "Row 30: user k.aziz not in this course"); on confirm, 43 entries are created in one transaction with authors from the username column.
2. When I export as XLSX, Then I get one row per entry with all field values, author, group, status, created and modified times (Western digits, ISO dates); students' email is included only if I tick "Include email" and I have the export-user-info ability.
3. Given I am a student, When I export, Then only my own entries are exported.

### US-9 Group collections (P2)
As a teacher with separate groups, I want each lab group to see only its own entries.

Acceptance scenarios:
1. Given the item is in separate groups mode and Rawan is in Lab A, Then she sees only Lab A entries and her new entries are tagged Lab A.
2. Given a student in no group, Then they can add entries only if the teacher allows "entries without group" (default off).

### US-10 Completion (P2)
As a teacher, I want the item marked done when a student has added at least 2 approved entries.

Acceptance scenarios:
1. Given completion "At least 2 entries" and "Count only approved entries" on, When Rawan's second entry is approved, Then completion becomes complete.
2. When the teacher later rejects one, Then completion returns to incomplete.

## 5. Functional requirements

### 5.1 Collection settings

- **FR-001** Content item type `collection` MUST exist when `collections.enabled` is true (default false).
- **FR-002** Settings: intro (rich text), opens_at and closes_at for adding entries (timestamptz, optional), view_from and view_until (optional; outside this window students cannot see the collection), entries per student (0 = unlimited, 1 to 100), approval required (default off), students can edit approved entries (default on), re-approve after edit (default on), comments (default off), group handling per spec 004, layout (`table`, `cards`, `list`), default sort field and direction, page size (10, 20, 50, 100; default 20), entries needed before viewing others (0 to 10, default 0).
  - Moodle: `data` table columns `timeavailablefrom/to`, `timeviewfrom/to` (read-only period), `maxentries` (1 to `DATA_MAX_ENTRIES` = 50), `requiredentries` (deprecated; form shows it only if already set), `requiredentriestoview`, `approval`, `manageapproved` (default 1), `comments`, `defaultsort`, `defaultsortdir`.
- **FR-003** The add-entry window (opens_at, closes_at) MUST be enforced in the Action that creates or edits entries, for every route (web, API, import by a student).
  - Moodle: `edit.php` checks `data_user_can_add_entry()`, which tests `maxentries` and the read-only period (`timeviewfrom/to`) but not `timeavailablefrom/to`; only `view.php` and the web service functions in `classes/external.php` call `data_require_time_available()`. A student who opens `edit.php?d=<id>` after the closing date can still add an entry.
- **FR-004** "View window" semantics MUST be: outside view_from..view_until students cannot open the collection; inside it they can view, and add only if also inside opens_at..closes_at.
  - Moodle: `data_in_readonly_period()` treats `timeviewfrom/to` as a "read-only period" (view but no add), which teachers often confuse with the availability window.

### 5.2 Fields

- **FR-005** Field types MUST be: `short_text` (max length 1 to 1,000, default 255), `long_text` (plain or rich; rich is sanitised by spec 011's sanitiser), `number` (min, max, decimals 0 to 6), `date` (date only, optional min/max), `checkbox` (multi-select from options), `radio` (single select), `menu` (single select dropdown), `multi_menu`, `url` (http/https only, optional link text), `file` (1 file, max size within course limit), `picture` (image jpeg/png/webp, max size, thumbnail generated), `lat_long` (two numbers, -90..90 and -180..180).
  - Moodle: `public/mod/data/field/*` (checkbox, date, file, latlong, menu, multimenu, number, picture, radiobutton, text, textarea, url); settings stored in `data_fields.param1` to `param10` whose meaning depends on type.
- **FR-006** Each field MUST have: name (1 to 100, unique in the collection, case-insensitive), description (max 500), required flag, visibility (`everyone`, `staff_only`: values hidden from students other than staff, `staff_edit_only`: visible to all but only staff can set it, for example "Status"), position.
- **FR-007** Option-based fields MUST store options with stable ids and labels; renaming an option MUST NOT change stored values; deleting an option in use MUST be refused unless the teacher chooses a replacement option or "clear".
  - Moodle: menu values are stored as the option text in `data_content.content`, so renaming an option orphans old entries.
- **FR-008** A collection MUST have at most 30 fields. A field's type MUST NOT change once any entry has a value for it.
- **FR-009** Entries MUST be validated server-side against the field definitions through a DTO built from them (required, type, length, range, option ids, URL scheme, file type and size). Validation errors are returned per field.
  - Moodle: `data_process_submission()` calls each field's `field_validation()` and `notemptyfield()` for the add form.

### 5.3 Entries

- **FR-010** An entry MUST belong to one collection, one author (user), optionally one group, and store all values; status `pending`, `approved`, `rejected` (rejected carries a reason, 5 to 500 characters).
  - Moodle: `data_records` (`userid`, `groupid`, `approved` 0/1) and `data_content` (one row per field, `content`, `content1` to `content4`).
- **FR-011** When approval is off, new entries MUST be `approved`. When on, entries by students MUST be `pending`; entries by staff MAY be created approved.
  - Moodle: `data_add_record()` sets `approved` from the caller only when the user has `mod/data:approve`, else 0, whether or not approval is on; views ignore the flag when approval is off.
- **FR-012** The entries-per-student limit MUST be enforced inside a transaction that locks the (collection, author) pair (advisory lock), so parallel requests cannot exceed it. Staff are not limited.
  - Moodle: `data_atmaxentries()` counts with `data_numentries()` before insert, with no lock.
- **FR-013** Authors MAY edit and delete their own entries while the add window is open, unless the entry is approved and "students can edit approved entries" is off. With "re-approve after edit" on, a student edit of an approved entry MUST set it back to `pending`.
  - Moodle: `data_user_can_manage_entry()`; locallib resets `approved = 0` after edit when the user lacks `mod/data:approve`.
- **FR-014** Deleting an entry MUST be a soft delete (recycle bin 7 days, spec 010 pattern), with its files and comments.
- **FR-015** "Entries needed before viewing others" MUST hide other students' entries until the student has that many entries (approved or pending); staff are exempt.
  - Moodle: `requiredentriestoview` with `data_get_entries_left_to_view()` in `locallib.php`.
- **FR-016** Group mode MUST follow spec 004: separate groups show only the viewer's groups' entries; visible groups show all with a group filter; entries are tagged with the author's group chosen at creation.
  - Moodle: `data_user_can_add_entry()` group checks and `groupid` on `data_records`.

### 5.4 Viewing and search

- **FR-017** Layouts MUST be fixed components: `table` (one column per field marked "show in list", max 8), `cards` (title field, picture field as image, 2 more fields), `list` (title plus 1 line). The detail view shows all fields in order. No teacher-written HTML, CSS or JavaScript templates.
  - Moodle: `singletemplate`, `listtemplate`, `listtemplateheader/footer`, `addtemplate`, `asearchtemplate`, `rsstemplate`, `csstemplate`, `jstemplate` stored on the `data` row; `js.php` and `css.php` serve teacher JavaScript and CSS on student pages; `mod/data:managetemplates` carries `RISK_XSS`. Kani differs: no stored XSS path and consistent RTL and mobile behaviour.
- **FR-018** Simple search MUST match across text, long text, URL, menu labels and author name, using PostgreSQL full-text search with a custom `simple` + unaccent configuration and Arabic-script normalisation (ي/ی, ك/ک, ة/ە variants folded) applied at index and query time.
- **FR-019** Advanced filters MUST be type-aware: text contains, number range, date range, option equals/any-of, has file, author, group, status (staff).
  - Moodle: field classes' `generate_sql()`; the number field compares the stored text exactly (`sql_compare_text(content) = :value`), so "2026" does not match "2026.0".
- **FR-020** Sorting MUST be type-aware (numbers numeric, dates chronological, text by collation `und-u-ks-level2`), empty values last, then by created time.
  - Moodle: `get_sort_sql()` casts text to real for numbers (`sql_cast_char2real`).

### 5.5 Comments, grading, completion

- **FR-021** Comments MUST reuse the discussion comment component (spec 051 reply model: plain text up to 2,000 characters, edit within 30 minutes, staff delete with reason). Notify the entry author on new comments (digestible).
  - Moodle: core comments API with `data_comment_permissions()` / `data_comment_validate()`; capabilities `mod/data:comment` and `managecomments` are deprecated in 5.3.
- **FR-022** Grading MAY be on: one manual grade item (spec 040, `source_type = 'collection'`, max 1 to 1000) graded per student in a grading view listing each student's entries. Ratings by students and rating aggregation are not offered.
  - Moodle: grades come from the ratings API (`data_get_user_grades()` with `aggregationmethod = assessed`, scale or points), so the gradebook value is an aggregate (average, count, max, min, sum) of ratings on entries.
- **FR-023** Completion (spec 013 auto) MAY require at least N entries (1 to 100), counting approved entries only when "Count only approved" is on (default on when approval is on).
  - Moodle: `custom_completion::get_state()` counts all `data_records` of the user regardless of approval.

### 5.6 Presets, import, export

- **FR-024** Built-in presets MUST be: Proposals, Gallery, Glossary (term, language variants in ckb, kmr-Arab, kmr, ar, en, definition, example), Resources (title, URL, type menu, description), Blank. Teachers MAY save a collection's fields and layout as a personal preset and share it with the site (site_admin approves shared presets). Presets contain fields and layout only, never code.
  - Moodle: `public/mod/data/preset/` (imagegallery, journal, proposals, resources), each with HTML/CSS/JS templates; user presets saved per user (`mod/data:manageuserpresets`, RISK_XSS).
- **FR-025** CSV and XLSX import MUST: match headers to field names (case-insensitive), accept optional `username`, `group`, `status`, `tags` columns, validate every row with FR-009 before writing, show a preview with row-level errors, and insert valid rows in one transaction (all or nothing for the confirmed set). Max 5,000 rows per import. Files for file/picture fields MAY come in a ZIP alongside the CSV.
  - Moodle: `classes/local/importer/csv_entries_importer.php` maps headers, takes the author from `username` (falls back to the importer), reads an `approved` column, and writes each row with `data_add_record()` and per-field `update_content_import()` without a preview, without the add form's required-field validation, and without one transaction.
- **FR-026** Export MUST produce CSV or XLSX of entries the exporter can see; staff MAY include author email and student number only with ability `collection.export_user_info`; students export only their own entries.
  - Moodle: `export.php` with capabilities `exportentry`, `exportownentry`, `exportallentries`, `exportuserinfo`.

## 6. Business rules and calculations

### 6.1 Entry visibility for a viewer

```
can_see(entry, viewer) =
  viewer is staff in course
  or entry.author = viewer
  or ( entry.status = 'approved'
       and now within view window (or no window)
       and group rule allows (separate groups: shares a group with entry.group_id)
       and viewer_entry_count >= entries_needed_to_view )
```

### 6.2 Can add

```
can_add(viewer) =
  staff
  or ( active student
       and (opens_at is null or now >= opens_at) and (closes_at is null or now <= closes_at)
       and (entries_per_student = 0 or own_entries_not_deleted < entries_per_student)   -- under advisory lock
       and group rule allows )
```

### 6.3 Entry state machine

```mermaid
stateDiagram-v2
  [*] --> approved: create (approval off, or staff creates)
  [*] --> pending: create (approval on, student)
  pending --> approved: staff approves
  pending --> rejected: staff rejects (reason)
  rejected --> pending: author edits and resubmits
  approved --> pending: student edits and re-approve on
  approved --> approved: edit (approval off, or staff edit)
  pending --> deleted: author or staff deletes
  approved --> deleted: author (if allowed) or staff deletes
  rejected --> deleted: author or staff deletes
  deleted --> pending: restore within 7 days (status before delete is restored)
```

### 6.4 Defaults and limits

| Setting | Default | Range |
| --- | --- | --- |
| `collections.enabled` | false | bool |
| Fields per collection | | max 30 |
| Entries per student | 0 (unlimited) | 0 to 100 |
| Entries needed to view | 0 | 0 to 10 |
| Page size | 20 | 10, 20, 50, 100 |
| Approval | off | |
| Students can edit approved | on | |
| Re-approve after edit | on | |
| Comments | off | |
| Short text max length | 255 | 1 to 1,000 |
| Long text max | 20,000 characters | fixed |
| Import rows | | max 5,000 |
| Grade max | 10 | 1 to 1000 |

Dates are stored as timestamptz and shown in the university time zone; `date` field values are calendar dates (no time zone).

## 7. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn on the type, site presets | site_admin | site |
| Create collection, design fields, settings, apply presets | teacher (site_admin, org_manager acting in course) | course |
| View collection | student, viewer, teacher, assistant, org_manager, org_viewer, site_admin | course / org unit / site |
| Add entry | student (rules 6.2), teacher, assistant | course |
| Edit or delete own entry | student (rules FR-013) | own |
| Edit or delete any entry | teacher; assistant (own groups) | course |
| Approve or reject | teacher, assistant (own groups) | course |
| Comment | student, teacher, assistant (if comments on) | course |
| Delete any comment | teacher, assistant | course |
| Grade | teacher; assistant if `assistants_can_grade` | course |
| Import | teacher | course |
| Export all entries | teacher, assistant, org_manager | course / org unit |
| Export with user info | teacher, org_manager | course / org unit |
| Export own entries | student | own |
| Save personal preset | teacher | own |
| Share preset site-wide | teacher proposes, site_admin approves | site |

New abilities: `collection.manage`, `collection.add_entry`, `collection.approve`, `collection.manage_entries`, `collection.export`, `collection.export_user_info`, `collection.import`.

Moodle: `mod/data:addinstance` (RISK_XSS), `viewentry` (also guest and frontpage), `writeentry`, `rate`, `viewrating`, `viewanyrating`, `viewallratings`, `approve` (non-editing teacher too), `manageentries`, `managetemplates` (RISK_XSS), `viewalluserpresets`, `manageuserpresets`, `exportentry`, `exportownentry`, `exportallentries`, `exportuserinfo`, `view` in `db/access.php`.

## 8. Data model

```sql
create table content_collections (               -- detail of content_items, type pinned
  content_item_id        bigint primary key,
  type                   text not null default 'collection' check (type = 'collection'),
  opens_at               timestamptz,
  closes_at              timestamptz,
  view_from              timestamptz,
  view_until             timestamptz,
  entries_per_student    smallint not null default 0 check (entries_per_student between 0 and 100),
  entries_to_view        smallint not null default 0 check (entries_to_view between 0 and 10),
  approval_required      boolean not null default false,
  students_edit_approved boolean not null default true,
  reapprove_after_edit   boolean not null default true,
  comments_enabled       boolean not null default false,
  entries_without_group  boolean not null default false,
  layout                 text not null default 'table' check (layout in ('table','cards','list')),
  default_sort_field_id  bigint,                  -- FK added after collection_fields
  default_sort_desc      boolean not null default true,
  page_size              smallint not null default 20 check (page_size in (10,20,50,100)),
  completion_min_entries smallint check (completion_min_entries between 1 and 100),
  completion_approved_only boolean not null default true,
  preset_key             text,                    -- which preset it started from, informational
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade,
  check (closes_at is null or opens_at is null or closes_at > opens_at),
  check (view_until is null or view_from is null or view_until > view_from)
);

create table collection_fields (
  id               bigint generated always as identity primary key,
  content_item_id  bigint not null references content_collections(content_item_id) on delete cascade,
  key              text not null check (key ~ '^[a-z][a-z0-9_]{0,39}$'),  -- stable key used in values jsonb
  name             text not null check (char_length(name) between 1 and 100),
  description      text check (char_length(description) <= 500),
  field_type       text not null check (field_type in ('short_text','long_text','number','date','checkbox','radio',
                                                       'menu','multi_menu','url','file','picture','lat_long')),
  is_required      boolean not null default false,
  visibility       text not null default 'everyone' check (visibility in ('everyone','staff_only','staff_edit_only')),
  show_in_list     boolean not null default true,
  position         smallint not null,
  -- typed configuration (only the columns for the field's type are used; checked in Action + CHECKs)
  max_length       integer check (max_length between 1 and 1000),
  rich_text        boolean,
  number_min       numeric, number_max numeric,
  number_decimals  smallint check (number_decimals between 0 and 6),
  date_min         date, date_max date,
  max_file_bytes   bigint check (max_file_bytes > 0),
  link_text        text,
  created_at       timestamptz not null default now(),
  deleted_at       timestamptz,
  unique (content_item_id, key),
  check (number_min is null or number_max is null or number_max >= number_min)
);
create unique index collection_fields_name on collection_fields (content_item_id, lower(name)) where deleted_at is null;
create unique index collection_fields_pos on collection_fields (content_item_id, position) where deleted_at is null;
alter table content_collections add foreign key (default_sort_field_id) references collection_fields(id) on delete set null;

create table collection_field_options (
  id         bigint generated always as identity primary key,
  field_id   bigint not null references collection_fields(id) on delete cascade,
  label      text not null check (char_length(label) between 1 and 200),
  position   smallint not null,
  retired_at timestamptz,
  unique (field_id, position)
);

create table collection_entries (
  id               bigint generated always as identity primary key,
  content_item_id  bigint not null references content_collections(content_item_id) on delete cascade,
  author_id        bigint not null references users(id) on delete restrict,
  group_id         bigint references groups(id) on delete set null,
  status           text not null check (status in ('pending','approved','rejected')),
  rejected_reason  text check (rejected_reason is null or length(btrim(rejected_reason)) between 5 and 500),
  "values"         jsonb not null default '{}',   -- {field_key: value}; see justification
  search_tsv       tsvector not null,             -- maintained by the Action from text-like values + option labels
  approved_by      bigint references users(id) on delete set null,
  approved_at      timestamptz,
  changed_since_approval boolean not null default false,
  created_at       timestamptz not null default now(),
  updated_at       timestamptz not null default now(),
  deleted_at       timestamptz,
  deleted_by       bigint references users(id) on delete set null,
  check ((status = 'rejected') = (rejected_reason is not null))
);
create index on collection_entries (content_item_id, status, created_at desc) where deleted_at is null;
create index on collection_entries (content_item_id, author_id) where deleted_at is null;
create index collection_entries_values on collection_entries using gin ("values" jsonb_path_ops);
create index collection_entries_search on collection_entries using gin (search_tsv);

create table collection_entry_files (            -- real FK for file/picture values
  entry_id  bigint not null references collection_entries(id) on delete cascade,
  field_id  bigint not null references collection_fields(id) on delete cascade,
  file_id   uuid not null references files(id) on delete cascade,
  primary key (entry_id, field_id)
);

create table collection_comments (
  id          bigint generated always as identity primary key,
  entry_id    bigint not null references collection_entries(id) on delete cascade,
  author_id   bigint not null references users(id) on delete restrict,
  body        text not null check (char_length(body) between 1 and 2000),
  created_at  timestamptz not null default now(),
  edited_at   timestamptz,
  deleted_at  timestamptz,
  deleted_by  bigint references users(id) on delete set null,
  delete_reason text
);
create index on collection_comments (entry_id, created_at);

create table collection_grades (                 -- activity marks read by grade_marks (spec 040)
  content_item_id bigint not null references content_collections(content_item_id) on delete cascade,
  user_id         bigint not null references users(id) on delete restrict,
  points          numeric(8,3) check (points >= 0),
  feedback        text check (char_length(feedback) <= 5000),
  graded_by       bigint not null references users(id) on delete restrict,
  graded_at       timestamptz not null default now(),
  primary key (content_item_id, user_id)
);

create table collection_presets (
  id          bigint generated always as identity primary key,
  key         text unique,                      -- built-in presets have a key
  name        jsonb not null,                   -- per-locale names
  owner_id    bigint references users(id) on delete cascade,   -- null for built-in
  scope       text not null check (scope in ('builtin','personal','site')),
  definition  jsonb not null,                   -- fields, options, layout; no code
  approved_by bigint references users(id) on delete set null,
  created_at  timestamptz not null default now()
);
```

**Why JSONB for values.** Moodle's `data_content` (one row per field per entry, `content` to `content4`) makes every list a pivot and every filter a self-join. The field set here is teacher-defined at runtime, so typed columns are impossible; one `values` jsonb per entry keeps a list page to one query, and the GIN index plus expression filters (`("values"->>'year')::numeric between ...`) serve type-aware search. Integrity comes from the server-side DTO validation (FR-009), and file values use a real join table (`collection_entry_files`). Field keys are stable, so renaming a field never rewrites values.

Models: `Collection`, `CollectionField`, `CollectionEntry` (`CollectionEntryQuery::visibleTo(User)`, `search(string)`, `filter(FilterData)`), `CollectionComment`. Actions: `CreateCollectionAction`, `ApplyCollectionPresetAction`, `SaveCollectionFieldAction`, `DeleteCollectionFieldAction`, `CreateCollectionEntryAction`, `UpdateCollectionEntryAction`, `ApproveCollectionEntryAction`, `RejectCollectionEntryAction`, `DeleteCollectionEntryAction`, `ImportCollectionEntriesAction`, `ExportCollectionEntries` (job for large exports), `GradeCollectionAction`. DTOs: `CollectionFieldData`, `CollectionEntryValuesData` (built per collection from field definitions), `CollectionFilterData`, `ImportPreviewData`.

## 9. Events, notifications and audit

| Domain event | Fired by | Notified | Channel | Audit (spec 060) |
| --- | --- | --- | --- | --- |
| `CollectionEntryCreated` | CreateCollectionEntryAction | staff, only when approval is on (digest) | in-app, email digest | activity_log |
| `CollectionEntryApproved` | ApproveCollectionEntryAction | author | in-app, push | `collection.entry_approved` (activity_log) |
| `CollectionEntryRejected` | RejectCollectionEntryAction | author | in-app, push, email | `collection.entry_rejected` with reason |
| `CollectionEntryUpdated` | UpdateCollectionEntryAction | staff if it went back to pending (digest) | in-app | activity_log |
| `CollectionEntryDeleted` | DeleteCollectionEntryAction | author if deleted by staff | in-app | `collection.entry_deleted` (audit_log when by staff) |
| `CollectionCommentPosted` | PostCollectionCommentAction | entry author | in-app, push (digestible) | activity_log |
| `CollectionFieldDeleted` | DeleteCollectionFieldAction | none | | `collection.field_deleted` with values count (audit_log) |
| `CollectionEntriesImported` | ImportCollectionEntriesAction | importer | in-app | `collection.imported` with row count |
| `CollectionGraded` | GradeCollectionAction | none (release per spec 040) | | grade events per spec 040 |

New notification types: `collection.entry_pending` (staff; low; digest; email Off), `collection.entry_approved` (student; normal; email Off, push On), `collection.entry_rejected` (student; normal; email On, push On), `collection.comment` (author; low; digest).

Moodle: events `record_created`, `record_updated`, `record_deleted`, `field_created`, `field_updated`, `field_deleted`, `template_viewed`, `template_updated`, `comment_created`, `comment_deleted`; the `data.notification` column is still in the schema and defaulted in `data_update_instance()` but nothing reads it, so Moodle sends no notification when an entry is added or approved.

## 10. Interface notes

- **Teacher, field builder:** drag-to-reorder list of fields with type icons; a live preview of the add form beside it on wide screens, below it on phones. Changing type is disabled with a tooltip once values exist.
- **List views:** table (sticky first column, horizontal scroll on phones), cards (2 columns on phones, 4 on desktop; picture field as image with alt text from the title field), list. Filters in a side panel (inline-start) on desktop and a bottom sheet on phones. Status chips for staff (Pending, Approved, Rejected).
- **Add form:** generated from field definitions using design-system inputs; required marks; errors per field; autosave draft to local storage (not server) for long text.
- **Classic vs Modern:** Classic shows the collection inline in the course page column with tabs (View, Add, Approve, Fields, Import/Export); Modern uses a full page with a primary "Add entry" button and a command-palette action "Search collection".
- **RTL and locales:** all chrome in the 5 locales (Badini `kmr-Arab`, Sorani `ckb`, Arabic `ar` RTL; Kurmanji `kmr`, English `en` LTR). Each text value renders with `dir="auto"` so mixed Kurdish/English entries display correctly. Numbers, dates and counts in Western digits. The Glossary preset shows language columns in a fixed order regardless of UI direction.
- **Accessibility:** no custom templates means every view meets the design system's contrast and keyboard rules.

## 11. Performance and Octane notes

- List page: 2 queries (entries page with `count(*) over ()` + one batch for authors and files); no per-entry field queries (values are in the row).
- Search uses `search_tsv` GIN; type-aware filters use expression predicates on `values`; collections over 20,000 entries are not expected (limit not enforced, but a warning at 10,000).
- Field definitions cached in Redis per collection version (bumped on field save); `CollectionEntryValuesData` rules built from the cache, never stored in static properties (Octane).
- Exports over 2,000 rows run as a queued job on `default` and notify the requester with a download link (expires 24 h).
- Entry limit check uses `pg_advisory_xact_lock(hashtext('collection:' || item_id || ':' || user_id))`.

## 12. Edge cases

- Teacher lowers "entries per student" from 3 to 1 while students have 2: existing entries stay; those students cannot add more.
- Field marked required added after entries exist: old entries stay valid; the requirement applies on next edit (the edit form demands the value).
- Menu option retired: still shown on old entries with "(retired)"; not offered for new entries.
- Student unenrolled: entries stay visible to staff with "(no longer in course)"; hidden from students (setting "Hide entries of former members", default on).
- Author deleted from Kani (archived account): entries kept, author shown as archived name (never deleted with the user).
- Picture upload of a 12 MB HEIC from an iPhone: refused with "Use JPEG, PNG or WebP"; Kani's uploader converts HEIC client-side where the browser supports it.
- Two staff approve and reject the same entry at once: optimistic lock on `updated_at`; the second gets "This entry was changed by Dr Ahmed a moment ago".
- Import file in Windows-1256 (Arabic) encoding: detected and converted to UTF-8; preview shows decoded text before confirm.
- Course copy (spec 012): collection, fields, options and settings are copied; entries, comments and grades are never copied (they belong to last term's students).
- Group deleted: entries keep `group_id = null` and show "(group deleted)" to staff.

## 13. Out of scope (not planned)

- Teacher-authored HTML, CSS and JavaScript templates (never, see FR-017).
- RSS feeds of entries (Moodle `rsstemplate`, `rssarticles`).
- Student ratings of entries and rating aggregation into grades.
- Tags on entries (Moodle `core_tag`), unless a later tags spec adds them site-wide.
- Map view for lat/long fields (values shown as coordinates with an external map link).
- Moodle preset ZIP import with templates (only the field list is read, see mapping).

## 14. Moodle import mapping

| Moodle (.mbz `activities/data_<id>/data.xml`) | Kani |
| --- | --- |
| `name`, `intro` | `content_items.title`, `description` |
| `timeavailablefrom/to` | `opens_at`, `closes_at` |
| `timeviewfrom/to` (read-only period) | `view_from`, `view_until` and, if no availability dates, `closes_at = timeviewfrom` (Moodle's read-only period means "view but not add"); import report explains the change |
| `maxentries`, `requiredentriestoview`, `approval`, `manageapproved`, `comments`, `defaultsort`, `defaultsortdir` | `entries_per_student`, `entries_to_view`, `approval_required`, `students_edit_approved`, `comments_enabled`, `default_sort_field_id` (by field id map; special values −1 first name, −2 last name, −3 approved, 0 time added, −4 time modified map to created/updated time), `default_sort_desc` |
| `requiredentries` (deprecated) | dropped |
| `assessed`, `scale`, `scaletype` (ratings) | if `assessed > 0` and a points scale: create a grade item with max = `scale` and import the gradebook final grades as `collection_grades`; scales: not imported, warning |
| `completionentries` | `completion_min_entries`, `completion_approved_only = false` (Moodle counts all) |
| `singletemplate`, `listtemplate`, `addtemplate`, `csstemplate`, `jstemplate`, `asearchtemplate`, `rsstemplate` | dropped; layout set to `table`; import report lists "Custom templates not imported" |
| `data_fields` (`type`, `name`, `description`, `required`, `param1..param10`) | `collection_fields` with type map: text -> short_text (`param1` autolink ignored), textarea -> long_text (rich), number -> number (`param1` decimals), date -> date, checkbox -> checkbox, radiobutton -> radio, menu -> menu, multimenu -> multi_menu (options from `param1`, one per line), url -> url (`param2` link text), file -> file (`param3` max bytes), picture -> picture (`param3` max bytes), latlong -> lat_long |
| `data_records` (`userid`, `groupid`, `approved`, `timecreated`, `timemodified`) | `collection_entries` (`status = approved` if `approved = 1` or approval off, else `pending`) |
| `data_content` (`fieldid`, `content`, `content1..4`) | `values` jsonb: menu/radio text -> option id by label match (unmatched labels become retired options); checkbox/multimenu `##` separated -> option id list; date Unix seconds -> date in university time zone; latlong `content`/`content1` -> {lat, long}; files via file areas -> `files` + `collection_entry_files` |
| comments (`comments` table, area `database_entry`) | `collection_comments` |
| ratings | dropped |
| tags | dropped |

## 15. Open questions

1. Is there a concrete use case at the pilot (for example graduation project proposals per department) that would justify building this, or a purpose-made "Proposals" feature instead? Guess: the latter, if anything.
2. Should the Glossary preset be promoted to a separate multilingual glossary feature (Kurdish, Arabic, English terms are a real need in STEM courses)? Guess: yes, if any collection-like feature is built.
3. Should students' entries be visible to students in other groups when the course uses visible groups? Default here: yes, per spec 004.
4. Export of student email by teachers: allowed by university data rules? Default: off unless the teacher has the ability.

## Changes needed in v1 specs

| Spec | Change |
| --- | --- |
| 011 | Add `collection` to `content_items.type` CHECK; detail table `content_collections`; `files` owner for entry files via `collection_entry_files` (files row owned by `content_item_id`, purpose `attachment`) |
| 040 | Add `collection` to `grade_items.source_type`; add `collection_grades` to the `grade_marks` view |
| 013 | Add completion condition "at least N entries (approved only)" |
| 002 | Add abilities `collection.manage`, `add_entry`, `approve`, `manage_entries`, `export`, `export_user_info`, `import` |
| 050 | Add notification types `collection.entry_pending`, `collection.entry_approved`, `collection.entry_rejected`, `collection.comment` |
| 051 | Make the comment component reusable outside discussions (entry comments) |
| 061 | Setting `collections.enabled`; site preset approval screen |
