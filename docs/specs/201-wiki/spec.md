# Wiki (collaborative and individual)

Spec ID: 201 | Status: Draft | Version scope: not planned | Depends on: 002 (roles, ability catalogue), 003 (enrolment), 004 (groups, group mode, groupings), 010 (courses, sections), 011 (content items, rich text editor, sanitiser, files), 012 (course copy), 013 (completion), 050 (notifications), 060 (audit log), 061 (site settings). Related: 051 (discussions, for the comment pattern).

## Summary

A wiki is a set of linked pages that students write together (one shared wiki, or one per group) or alone (one per student). Every save creates a new version, so anyone can see who changed what, compare two versions and restore an older one. While someone edits a page it is locked for others, and if two people still save at the same time Kani refuses the second save instead of silently overwriting the first. Pages link to each other by title; a link to a page that does not exist yet invites the reader to create it.

## Why not planned, and what would change that

- **The brief excludes wikis** ("Not in version 1: ... workshops, wikis ..."), and features/03 rates regional usage as low.
- **Users find wikis hard.** community-demand.md item 14 cites an LSE study ranking Wiki among the hardest Moodle tools; Kani's answer there is "keep discussions very simple".
- **Cost:** Moodle's module is about 17,000 lines with three markup languages (HTML, Creole, NWiki), its own parser, a diff library and file and comment areas. The minimal Kani version below (rich text only, Redis locks, versions, diff, restore) is still about 3 weeks.
- **Alternatives:** a teacher-written Page (011) for reference material; a discussion (051) for group work; a link to a shared Google Doc or OneDrive document, which students already use and which has real-time co-editing.
- **What would change it:** a pilot department running graded group writing projects that must stay inside the LMS for audit; or a request for a "group page with history" (features/03), which is US-1 to US-6 of this spec with individual mode and links removed, about 1.5 weeks.

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Creates the wiki (mode, first page title), edits any page, deletes pages and old versions, breaks locks, views every group's or student's wiki, restores versions |
| assistant | Views all wikis (own groups in separate mode); edits and breaks locks when `assistants_can_edit_content` is on |
| student | Reads the wikis they may see, creates and edits pages in their own group's or own wiki, views history and diffs, restores versions of pages they may edit, comments (if enabled) |
| org_manager, org_viewer, viewer | Read-only |
| site_admin | Everything; site limits (max versions kept, lock timeout) |
| registrar, guest | No access |

## User stories

### US-1 Create a collaborative wiki (P1)
As a teacher, I want to create a wiki the whole class edits so that students build a shared glossary of case studies.

Acceptance scenarios:
1. Given course LAW301, When I add a Wiki "Case notes" with mode Collaborative and first page title "Index", Then a `content_items` row (type `wiki`) and a `wikis` row exist with `mode = 'collaborative'`, `first_page_title = 'Index'`, and no space or page rows yet.
2. Given the same wiki, When the first student opens it, Then a `wiki_spaces` row (no group, no owner) and an empty page "Index" (version 0) are created in one transaction, and the student sees the editor with "This page is empty. Start writing."
3. Given an existing wiki, When I open settings, Then "Wiki mode" is read-only with the hint "Mode cannot change after creation".
4. Given first page title is blank, When I save, Then I see "First page title is required".

### US-2 Create and link pages (P1)
As a student, I want to link to a new page by its title so that the wiki grows naturally.

Acceptance scenarios:
1. Given I edit "Index" and insert a wiki link "Marbury v Madison" with the page-link button, When I save, Then the link is stored as `[[Marbury v Madison]]` in the version, rendered as a link with the "missing page" style, and a `wiki_links` row (from Index, to_missing_title "Marbury v Madison") exists.
2. Given that link, When I click it, Then I see "Create page Marbury v Madison" with the title prefilled; after saving, the link renders as a normal link on Index without Index being re-saved.
3. Given a page "Contracts" already exists, When another student tries to create "contracts " (case and space differ), Then they are taken to the existing "Contracts" page (titles compare after trim, Unicode NFC and case folding).
4. Given a title longer than 255 characters or containing `[`, `]`, `|` or `#`, When I create the page, Then I see "Page titles cannot contain [ ] | # and must be at most 255 characters".

### US-3 Edit with a lock (P1)
As a student, I want to know when a classmate is editing a page so that we do not overwrite each other.

Acceptance scenarios:
1. Given Hevi opened "Index" for editing at 10:00:00, When Karwan opens edit at 10:00:20, Then Karwan sees "Hevi is editing this page (since 10:00). Try again in a few minutes." and the page in read mode.
2. Given Hevi's browser sends a heartbeat every 30 seconds, When she closes the tab at 10:05:00, Then the lock expires at the latest at 10:07:00 (TTL 120 seconds) and Karwan can edit.
3. Given Hevi holds the lock, When teacher Dr Ahmed presses "Break lock", Then the lock is removed, Hevi's next heartbeat returns "Your editing lock was released by Dr Ahmed. Copy your text before leaving.", and an audit row `wiki.lock_broken` is written.

### US-4 Save conflicts are refused (P1)
As a student, I want Kani to stop me from overwriting a newer version so that no one's work is lost.

Acceptance scenarios:
1. Given I started editing "Index" at version 7 and the lock was broken, and Karwan saved version 8, When I press Save, Then the save is refused with HTTP 409 and I see "This page changed while you were editing (now version 8 by Karwan). Your text is kept below." with a side-by-side diff of my text against version 8.
2. Given the conflict screen, When I press "Save as new version anyway", Then version 9 is created with my text and the history marks it "Saved over version 8".
3. Given no conflict, When I save, Then version 8 is created with `based_on_version = 7` and my lock is released.

### US-5 History, compare and restore (P1)
As a teacher, I want to compare two versions of a page and restore an older one so that I can undo vandalism and see each student's contribution.

Acceptance scenarios:
1. Given "Index" has versions 1 to 12, When I open History, Then I see 12 rows (version, author, time, size change such as +340 / -25 characters) newest first, 20 per page.
2. When I select versions 3 and 9 and press Compare, Then I see a word-level diff with added text marked and removed text struck through, both in the page's direction (RTL for Sorani text).
3. Given version 12 was vandalised, When I press "Restore version 11", Then version 13 is created with version 11's content, author = me, `restored_from_version = 11`, and an audit row `wiki.page_version_restored` is written.
4. Given a student may edit the page, When they restore a version, Then the same happens with them as author.

### US-6 Group wikis (P1)
As a teacher, I want one wiki per group so that each project team writes its own pages.

Acceptance scenarios:
1. Given group mode Separate with groups "Team 1" and "Team 2", When a Team 1 student opens the wiki, Then they see only Team 1's space and can edit it.
2. Given the same, When a Team 1 student tries to open a Team 2 page URL, Then they get 404.
3. Given group mode Visible, When a Team 1 student opens Team 2's space, Then they can read it but the Edit button is hidden.
4. Given a student in no group and group mode Separate, When they open the wiki, Then they see "You are not in a group for this wiki. Ask your teacher." and cannot create pages.
5. Given I am the teacher, When I switch the group selector to "Team 2", Then I see and can edit Team 2's space.

### US-7 Individual wikis (P2)
As a teacher, I want each student to have a private wiki so that they keep a learning journal I can read.

Acceptance scenarios:
1. Given mode Individual and no groups, When Rawa opens the wiki, Then she sees her own space only.
2. Given the teacher opens the wiki, Then a student selector lists enrolled students with page counts (for example "Rawa Ali, 4 pages") and the teacher can read and edit any space.
3. Given mode Individual and group mode Visible, When Rawa opens the selector, Then she can read the journals of students in her groups but not edit them.
4. Given Rawa is in groups "Lab A" and "Lab B", When she opens her wiki, Then she has one space, not one per group.

### US-8 Page map and search (P2)
As a student, I want a list of all pages, missing pages and orphaned pages so that I can find work to do.

Acceptance scenarios:
1. Given a space with 15 pages, When I open "Map", Then tabs show: All pages (A to Z by the locale's collation), Recently updated, Missing pages (linked but not created), Orphaned pages (no page links to them, first page excluded), My contributions.
2. When I search "habeas", Then pages whose title or current text contains it are listed with a highlighted snippet, using PostgreSQL full-text search with a simple config (no stemming) plus trigram match on titles.

### US-9 Delete pages and prune versions (P2)
As a teacher, I want to delete a spam page or remove old versions so that the wiki stays clean.

Acceptance scenarios:
1. Given page "Spam" with 3 versions, When I delete it, Then it is soft-deleted, links to it render as missing, and it can be restored from the course bin (010) for 30 days.
2. Given "Index" has 40 versions, When I delete versions 2 to 30, Then those 29 versions are removed, versions 1, 31 to 40 remain, version numbers do not change, and the audit row lists the range.
3. Given I select every version of a page, When I try to delete them, Then I see "At least the current version must remain".

### US-10 Comments on pages (P3)
As a student, I want to comment on a page so that we can discuss changes without editing the text.

Acceptance scenarios:
1. Given comments are enabled, When I add "Please add the 1803 date", Then the comment shows under the page with my name and time; I can edit or delete it for 30 minutes; teachers can delete any comment.

### US-11 Edit window (P3)
As a teacher, I want editing open only between two dates so that the wiki is frozen for marking.

Acceptance scenarios:
1. Given edit window 2027-04-01 08:00 to 2027-04-20 23:59 (Asia/Baghdad), When a student tries to save at 2027-04-21 00:01, Then the save is refused with "Editing closed on 20 Apr 2027, 23:59"; teachers can still edit.

### US-12 Export (P3)
As a teacher, I want to download a space as one HTML file or a ZIP of pages so that I can archive the group's work for the exam committee.

Acceptance scenarios:
1. When I press "Export space", Then a queued job builds a ZIP with one HTML file per page (current version), an index.html, and attached files, and I get an in-app notification with a download link valid 24 hours.

## Functional requirements

### Wiki settings and spaces

- FR-001: A wiki MUST be a content item of type `wiki` (011) with a 1:1 `wikis` row holding `mode` (`collaborative` or `individual`), `first_page_title`, `comments_enabled`, `edit_opens_at`, `edit_closes_at`.
  Moodle: `wiki` table (`wikimode`, `firstpagetitle`, `defaultformat`, `forceformat`, `editbegin`, `editend`).
- FR-002: The mode MUST NOT change after creation.
  Moodle: `mod_wiki_mod_form::definition()` disables `wikimode` on update.
- FR-003: Page content MUST be rich text from the 011 editor, sanitised on save; Kani MUST NOT support Creole or NWiki markup.
  Kani differs: Moodle offers HTML, Creole and NWiki (`parser/markups/`), with `forceformat`; Creole and NWiki content is converted to HTML on import.
- FR-004: A space MUST be identified by (wiki, group or none, owner or none): collaborative without groups = 1 space; collaborative with groups = 1 space per group; individual = 1 space per student regardless of groups.
  Moodle: `wiki_subwikis` unique (`wikiid`, `groupid`, `userid`); `wiki_get_visible_subwikis()` creates one individual subwiki per (group, user), so a student in two groups gets two journals.
  Kani differs: one individual space per student.
- FR-005: Spaces and the first page MUST be created lazily on first open by a user allowed to edit that space, in one transaction, guarded by the unique constraint (a concurrent creator reuses the existing row).
  Moodle: `wiki_add_subwiki()`, `wiki_create_page()` (check then insert; the unique key includes `userid`, so two users can race and create duplicate titles).
- FR-006: In collaborative mode with groups, users in no group MUST NOT edit; teachers MAY open an "all participants" space only if the teacher enables it (default off).
  Moodle: `wiki_get_visible_subwikis()` adds group id 0 ("all participants") for users with `accessallgroups` or in visible groups mode.

### Access

- FR-007: View rules MUST be: collaborative no groups: anyone with `course.view` and the item visible; separate groups: members of the space's group, or holders of `groups.access_all`; visible groups: everyone who can view the course item; individual: the owner, holders of `wiki.manage`, and in visible groups mode members sharing a group with the owner.
  Moodle: `wiki_user_can_view()`.
- FR-008: Edit rules MUST be: collaborative: members of the space's group (or everyone when no groups) with `wiki.edit`; individual: the owner with `wiki.edit`; holders of `wiki.manage` MAY edit any space (in separate groups only with `groups.access_all`).
  Moodle: `wiki_user_can_edit()`.
- FR-009: When the edit window is set, saves outside it MUST be refused for users without `wiki.manage`.
  Kani differs: Moodle stores `editbegin`/`editend` and shifts them on course reset (`wiki_reset_course_form` in `lib.php`) but never checks them; the form does not even show them (`mod_form.php`).
- FR-010: URLs of spaces and pages the user may not view MUST return 404.

### Pages and links

- FR-011: Page titles MUST be 1 to 255 characters, MUST NOT contain `[ ] | #`, and MUST be unique per space on a normalised key (trim, collapse spaces, Unicode NFC, case fold).
  Moodle: `wiki_pages` unique key (`subwikiid`, `title`, `userid`); `wiki_get_page_by_title()` compares raw titles.
- FR-012: Links MUST be written as `[[Title]]` or `[[Title|label]]` in stored HTML (inserted by an editor button with a page picker) and resolved at render time to a page in the same space by normalised key.
  Moodle: `wiki_parser_link()`; NWiki/Creole syntax `[[...]]`.
- FR-013: On save, Kani MUST replace all `wiki_links` rows from that page in the same transaction: one row per distinct target, with `to_page_id` when it exists, otherwise `to_missing_key`.
  Moodle: `wiki_refresh_page_links()` deletes and reinserts, catching and only logging insert errors.
- FR-014: Creating a page MUST convert matching missing links in the same space (`to_missing_key` = new key) to `to_page_id` and bump the space's `render_version`, so cached renders of linking pages are rebuilt.
  Moodle: `wiki_make_cache_expire()` resets `timerendered` for every page in the whole site whose link has the same missing title (no subwiki filter).
  Kani differs: scoped to the space.
- FR-015: Rendering MUST resolve all links of a page with one query per page view (title keys in one `IN` list) and MUST cache the rendered HTML in Redis keyed by (page id, version, space render_version, locale direction) for 1 hour.
  Moodle: `wiki_refresh_cachedcontent()` stores `cachedcontent` on the row; `wiki_parser_link()` runs 2 queries per link (page by title, then current version).
- FR-016: The first page of a space MUST NOT be deletable or renamable; other pages MAY be renamed by `wiki.manage` holders, which updates the title key and rewrites `[[Old]]` links in the current versions of linking pages as new versions authored by "system on behalf of" the renamer.
  Kani differs: Moodle has no rename (only synonyms in `wiki_synonyms`, which the UI does not manage).

### Versions

- FR-017: Every save MUST create a new `wiki_page_versions` row with `version = previous + 1`, author, `based_on_version`, content, character count and a SHA-256 of the content. A save with content identical to the current version MUST NOT create a version and MUST return "No changes".
  Moodle: `wiki_save_page()` always inserts a version, even unchanged.
- FR-018: The page MUST store `current_version_id`; version 0 (empty) MUST exist from page creation and MUST be hidden in history.
  Moodle: `wiki_create_page()` inserts version 0 with empty content.
- FR-019: Saving MUST require the client's `based_on_version`; if it differs from the current version the save MUST fail with 409 and return the current version and a diff, unless the user confirms "Save as new version anyway" (FR-020).
  Kani differs: Moodle saves anyway and then shows `wrongversionsave` ("you have overwritten his changes, check the page history") in `page_wiki_save::print_save()` (`pagelib.php`).
- FR-020: A forced save MUST create a new version marked `overwrote_version` = the version it replaced, shown in history.
- FR-021: Restoring version N MUST create a new version with N's content, author = the restoring user and `restored_from_version = N`.
  Kani differs: `wiki_restore_page()` saves with `$version->userid`, so the restored version is credited to the original author and the restorer is invisible in history.
- FR-022: Compare MUST show a word-level diff of the sanitised HTML converted to text blocks (paragraph, list item, heading, table cell), with additions and removals marked by both colour and an icon or underline/strike (not colour alone).
  Moodle: `diff/difflib.php` (`ouwiki_diff_words`, from the Open University wiki).
- FR-023: `wiki.manage` holders MAY delete a range of versions; the current version MUST remain; numbers MUST NOT be renumbered.
  Moodle: `admin.php` and `wiki_delete_page_versions()` (refuses deleting all versions).
- FR-024: The site setting `wiki.max_versions_per_page` (default 0 = unlimited) MAY cap versions: when exceeded, the oldest versions except version 1 are pruned by a nightly job, and the history shows "Older versions were pruned".
  Kani differs: Moodle keeps the full text of every save forever (research database/03: "unbounded growth").

### Locks

- FR-025: Opening the editor MUST acquire a page lock in Redis (`wiki:lock:{page_id}` = user id, TTL 120 s, `SET NX`); the editor MUST send a heartbeat every 30 s that extends the TTL only if the lock is still the user's.
  Moodle: `wiki_set_lock()` in the `wiki_locks` table, `LOCK_TIMEOUT = 30` s, renewed by `module.js` every 25 s (`renew_lock_timeout`); expired rows are deleted only when someone next opens an edit page (`wiki_delete_old_locks()` from `pagelib.php`), as there is no scheduled task.
- FR-026: Saving or cancelling MUST release the lock; locks MUST be whole-page only.
  Kani differs: Moodle supports section locks for NWiki/Creole section editing; Kani edits whole pages.
- FR-027: Users with `wiki.manage` MUST be able to break a lock; the holder's next heartbeat or save MUST report who broke it, and the holder's text MUST stay in the editor (never discarded).
  Moodle: `overridelocks.php` with `mod/wiki:overridelock`.
- FR-028: If Redis is unavailable, editing MUST still work with optimistic versioning only (FR-019) and show "Live editing locks are unavailable".

### Comments, files, tags

- FR-029: When `comments_enabled`, users who can view a page MAY comment (max 2,000 characters, plain text with links); authors MAY edit or delete their own comment within 30 minutes; `wiki.manage` holders MAY delete any comment.
  Moodle: core comments with `mod/wiki:viewcomment`, `editcomment`, `managecomment`.
- FR-030: Images and files in pages MUST use 011's file handling with `files.wiki_space_id` ownership (shared by all pages of the space), size limits from the course.
  Moodle: file area `attachments` keyed by subwiki id; `mod/wiki:managefiles` for the separate file manager.
- FR-031: Tags are out of scope (no Kani tag system in v1).

### Map, search, completion, copy

- FR-032: The map MUST offer: all pages, recently updated (last 30 days), missing pages, orphaned pages, and my contributions (pages where the user authored at least 1 version).
  Moodle: `map.php` and `wiki_get_missing_or_empty_pages()`, `wiki_get_orphaned_pages()`, `wiki_get_contributions()`, `wiki_get_updated_pages_by_subwiki()`.
- FR-033: Search MUST cover titles and current content of pages in spaces the user can view, with `tsvector` on a `simple` configuration over a plain-text copy (`search_text`) and trigram on titles.
  Moodle: `wiki_search_title()`, `wiki_search_content()` use `LIKE` on `cachedcontent`.
- FR-034: Completion (013) MAY offer "has created or edited at least N versions".
- FR-035: Course copy (012) MUST copy the wiki settings only, never spaces or pages, unless the teacher ticks "Copy the shared space content" (collaborative, no groups only), which copies current versions as version 1.
- FR-036: A wiki MUST NOT create a grade item; teachers who mark wiki work use a manual gradebook item (040).
  Moodle: wiki has no grading (`wiki_supports(FEATURE_GRADE_HAS_GRADE)` is false).

## Business rules and calculations

### Page edit state

```mermaid
stateDiagram-v2
    [*] --> reading
    reading --> editing: open editor, lock acquired
    reading --> reading: open editor, lock held by other (message)
    editing --> editing: heartbeat every 30 s (TTL 120 s)
    editing --> saved: save, based_on = current
    editing --> conflict: save, based_on < current
    conflict --> saved: save as new version anyway
    conflict --> editing: keep editing (reacquire lock)
    editing --> reading: cancel or lock expired or lock broken
    saved --> reading: lock released
```

### Title key

`title_key = casefold(nfc(collapse_spaces(trim(title))))`. Arabic-script variants are not unified (Kurdish ک and Arabic ك stay different), because the 5 locales use them as different letters; an open question asks Shahab to confirm.

### Size change shown in history

`delta = char_count(version N) - char_count(version N-1)`, displayed as `+340` or `-25` with Western digits.

### Limits and defaults

| Item | Default | Limit |
| --- | --- | --- |
| Lock TTL | 120 s | 60 to 600 s (site setting) |
| Heartbeat | 30 s | fixed |
| Page content | none | 1 MB of sanitised HTML |
| Pages per space | none | 2,000 |
| Versions per page kept | unlimited | site setting, minimum 10 when set |
| Comment length | none | 2,000 characters |
| Comment edit window | 30 min | fixed |

### Time zone

Edit window dates are `timestamptz`, entered and shown in `general.timezone` (Asia/Baghdad default); server clock decides.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit settings, delete wiki | teacher; assistant when `assistants_can_edit_content` | course |
| View space | per FR-007; org_manager, org_viewer, viewer, site_admin read all | course / own group / own space |
| Create and edit pages | student, teacher, assistant per FR-008 | own space or group; course for managers |
| Restore a version | anyone who may edit the page | same as edit |
| Delete page, delete versions, rename page, break lock, delete any comment | teacher; assistant when `assistants_can_edit_content` (G) | course |
| Comment | anyone who may view the page, when enabled | page |
| Export space | teacher, assistant (G), site_admin | course |
| Site limits | site_admin | site |

New abilities for 002: `wiki.edit` (teacher, assistant, student; participation-style for students, so Student view (002 FR-036) shows it disabled) and `wiki.manage` (teacher A, assistant S `assistants_can_edit_content` G, site_admin A).

Moodle: `public/mod/wiki/db/access.php` has 10 capabilities (`viewpage` allowed to guest, `editpage`, `createpage`, `viewcomment`, `editcomment`, `managecomment`, `managefiles`, `overridelock`, `managewiki`, `addinstance`).

## Data model

```sql
create table wikis (
  content_item_id   bigint primary key,
  type              text not null default 'wiki' check (type = 'wiki'),
  mode              text not null check (mode in ('collaborative','individual')),
  first_page_title  text not null check (char_length(first_page_title) between 1 and 255),
  comments_enabled  boolean not null default false,
  allow_all_participants_space boolean not null default false,
  edit_opens_at     timestamptz,
  edit_closes_at    timestamptz,
  created_at        timestamptz not null default now(),
  updated_at        timestamptz not null default now(),
  foreign key (content_item_id, type) references content_items(id, type) on delete cascade,
  check (edit_opens_at is null or edit_closes_at is null or edit_opens_at < edit_closes_at)
);

create table wiki_spaces (
  id               bigint generated always as identity primary key,
  wiki_id          bigint not null references wikis(content_item_id) on delete cascade,
  group_id         bigint references course_groups(id) on delete restrict,   -- group deletion asks to archive the space first
  owner_id         bigint references users(id) on delete restrict,
  render_version   integer not null default 1,
  created_at       timestamptz not null default now(),
  check (group_id is null or owner_id is null)       -- individual spaces never carry a group (FR-004)
);
create unique index wiki_spaces_key on wiki_spaces (wiki_id, coalesce(group_id, 0), coalesce(owner_id, 0));

create table wiki_pages (
  id                  bigint generated always as identity primary key,
  space_id            bigint not null references wiki_spaces(id) on delete cascade,
  title               text not null check (char_length(title) between 1 and 255 and title !~ '[\[\]|#]'),
  title_key           text not null,
  is_first_page       boolean not null default false,
  current_version_id  bigint,          -- FK added after wiki_page_versions, deferrable
  created_by          bigint references users(id) on delete set null,
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now(),   -- time of current version
  search_text         text not null default '',
  search_vector       tsvector generated always as (to_tsvector('simple', title || ' ' || search_text)) stored,
  deleted_at          timestamptz,
  deleted_by          bigint references users(id) on delete set null
);
create unique index wiki_pages_title on wiki_pages (space_id, title_key) where deleted_at is null;
create unique index wiki_pages_first on wiki_pages (space_id) where is_first_page;
create index wiki_pages_search on wiki_pages using gin (search_vector);
create index wiki_pages_title_trgm on wiki_pages using gin (title gin_trgm_ops);
create index on wiki_pages (space_id, updated_at desc) where deleted_at is null;

create table wiki_page_versions (
  id                     bigint generated always as identity primary key,
  page_id                bigint not null references wiki_pages(id) on delete cascade,
  version                integer not null check (version >= 0),
  content                text not null,                       -- sanitised HTML with [[links]]
  content_sha256         bytea not null check (octet_length(content_sha256) = 32),
  char_count             integer not null,
  author_id              bigint references users(id) on delete set null,
  based_on_version       integer,
  overwrote_version      integer,
  restored_from_version  integer,
  created_at             timestamptz not null default now(),
  unique (page_id, version)
);
alter table wiki_pages add foreign key (current_version_id) references wiki_page_versions(id)
  on delete restrict deferrable initially deferred;
create index on wiki_page_versions (author_id, page_id);

create table wiki_links (
  from_page_id     bigint not null references wiki_pages(id) on delete cascade,
  space_id         bigint not null references wiki_spaces(id) on delete cascade,
  to_page_id       bigint references wiki_pages(id) on delete set null,
  to_missing_key   text,
  check (num_nonnulls(to_page_id, to_missing_key) = 1)
);
create unique index wiki_links_page on wiki_links (from_page_id, to_page_id) where to_page_id is not null;
create unique index wiki_links_missing on wiki_links (from_page_id, to_missing_key) where to_missing_key is not null;
create index on wiki_links (space_id, to_missing_key) where to_missing_key is not null;
create index on wiki_links (to_page_id);

create table wiki_page_comments (
  id           bigint generated always as identity primary key,
  page_id      bigint not null references wiki_pages(id) on delete cascade,
  author_id    bigint not null references users(id) on delete restrict,
  body         text not null check (char_length(body) between 1 and 2000),
  edited_at    timestamptz,
  created_at   timestamptz not null default now(),
  deleted_at   timestamptz,
  deleted_by   bigint references users(id) on delete set null
);
create index on wiki_page_comments (page_id, created_at) where deleted_at is null;
```

Notes:
- Locks live only in Redis (FR-025); Moodle's `wiki_locks` table has no keys and is cleaned only on page open.
- Page views are counted in the activity log (060), not on the page row; Moodle's `wiki_pages.pageviews` is a hot counter updated on every view (`wiki_increment_pageviews()`).
- `files` (011) gets `wiki_space_id bigint null references wiki_spaces(id) on delete cascade` and the owner CHECK updated.
- Models and Query Builders: `Wiki`, `WikiSpace` (`WikiSpaceQuery::visibleTo(User)`), `WikiPage` (`WikiPageQuery::inSpace`, `orphaned`, `search(string)`), `WikiPageVersion`. Actions: `ResolveWikiSpace`, `CreateWikiPage`, `SaveWikiPage`, `RestoreWikiPageVersion`, `DeleteWikiPage`, `PruneWikiVersions`, `AcquireWikiLock`, `HeartbeatWikiLock`, `BreakWikiLock`, `RenameWikiPage`, `ExportWikiSpace`. DTOs: `WikiSettingsData`, `WikiSaveData` (content, based_on_version, force), `WikiDiffData`.

```mermaid
erDiagram
    content_items ||--|| wikis : "type wiki"
    wikis ||--o{ wiki_spaces : "per group or owner"
    course_groups ||--o{ wiki_spaces : group
    users ||--o{ wiki_spaces : owner
    wiki_spaces ||--o{ wiki_pages : has
    wiki_pages ||--o{ wiki_page_versions : history
    wiki_pages ||--o{ wiki_links : "links from"
    wiki_pages ||--o{ wiki_page_comments : comments
```

## Events, notifications and audit

| Domain event | Fired by | Notification (050) | Audit key (060) |
| --- | --- | --- | --- |
| `WikiPageCreated` | CreateWikiPage | none | activity log `wiki.page.created` |
| `WikiPageSaved` | SaveWikiPage | optional digest to space members who opted in to "Watch this page" (`wiki.page_changed`, low, digest only) | activity log `wiki.page.saved` (version, char delta, sha256) |
| `WikiPageVersionRestored` | RestoreWikiPageVersion | none | `wiki.page_version_restored` (from, new version) |
| `WikiPageDeleted` / `WikiVersionsDeleted` | DeleteWikiPage / PruneWikiVersions | none | `wiki.page_deleted` / `wiki.versions_deleted` (range, count) |
| `WikiLockBroken` | BreakWikiLock | lock holder in-app | `wiki.lock_broken` |
| `WikiConflictForced` | SaveWikiPage (force) | author of the overwritten version in-app "Hevi saved over your version 8 of Index" | `wiki.page.saved` with `overwrote_version` |
| `WikiCommentAdded` | AddWikiComment | page's last 3 authors in-app (`wiki.comment_added`, low) | activity log |
| `WikiSpaceExported` | ExportWikiSpace job | requester in-app with link | `wiki.space_exported` |

Moodle: 16 events (`page_created`, `page_updated`, `page_version_restored`, `page_locks_deleted`, ...) and no messages. `page_updated` stores the whole new page content in the log's `other` field (`wiki_save_page()`), so every save is duplicated into the log store; Kani's activity log stores only the hash and size.

## Interface notes

- Page view: title, last edited by and when, Edit, History, Map; content in the reading width of the design system.
- Editor: 011 rich text editor plus a "Link to wiki page" button with search-as-you-type over existing titles and "Create new page" for a new title; lock banner at top ("You are editing. Others see this page as locked.").
- Classic: left sidebar with Map tabs and the group or student selector. Modern: top tabs (Page, History, Map), selector in a dropdown, command palette entries "New wiki page" and "Search wiki".
- Diff view: two columns on wide screens, one column with inline marks on phones; marks are mirrored for RTL and also use underline/strike for colour-blind users.
- Missing-page links styled with a dashed underline and an icon, not only red colour.
- Locales kmr-Arab, ckb, kmr, ar, en; page direction follows the content's first strong character (`dir="auto"` on blocks) because one wiki may mix Sorani and English pages.
- Western digits in versions, dates and counts.

## Performance and Octane notes

- Page view: at most 4 queries (page with current version, links resolution in one `IN`, space and permission facts, comments count) and a Redis render cache.
- Save: one transaction (insert version, update page, replace links with one multi-row insert, update `search_text`), target under 150 ms p95.
- Heartbeat: Redis only (Lua script for compare-and-extend), no database call.
- Teacher's individual-wiki selector: one query for students with page counts (`left join` and `group by`), never per-student queries (Moodle calls `groups_get_all_groups()` per user in `wiki_get_visible_subwikis()`).
- Version pruning and export run on the `default` queue; never on `exam`.
- Octane: lock service gets the user from the request, holds no static state.

## Edge cases

- Two students create the same new page at once: the unique index makes the second insert fail; the Action catches it and opens the existing page with "Karwan just created this page".
- Lock expires while the user is still typing (laptop asleep): on wake the heartbeat fails; the editor keeps the text and switches to optimistic mode; save then follows FR-019.
- User loses edit rights mid-edit (removed from group): save returns 403 with the text preserved for copying.
- Group deleted: deletion is refused while the group has a wiki space with pages; the teacher can archive the wiki first (004 FR-005 style message).
- Student unenrolled in individual mode: their space is kept read-only for teachers; it reappears if they return.
- Page renamed while someone edits a linking page: the editor's save resolves links by key at save time, so an `[[Old title]]` saved later becomes a missing link; the conflict hint suggests the new title.
- Very large paste (over 1 MB): refused with "This page is too large (1.4 MB, max 1 MB). Split it into several pages."
- Restoring a version that contains links to deleted pages: links render as missing.
- Content identical to current: no version (FR-017).

## Out of scope for v1

Whole feature (not planned). Inside this spec, also out:
- Creole and NWiki markup, section editing and section locks.
- Real-time co-editing (CRDT/OT); would replace locks in a later design.
- Page synonyms and tags.
- Grading of wiki contributions (use a manual grade item).
- Wiki-to-PDF export (HTML ZIP only).

## Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `wiki` | `content_items` (type wiki) + `wikis`; `wikimode`, `firstpagetitle`; `editbegin`/`editend` (0 = null) to the edit window |
| `wiki_subwikis` | `wiki_spaces`; individual subwikis with the same user in several groups are merged into one space, pages with clashing titles renamed "Title (Group name)" and reported |
| `wiki_pages` | `wiki_pages`; `title_key` computed; duplicate keys in one space get a suffix " (2)" and are reported; `cachedcontent`, `pageviews`, `readonly` dropped |
| `wiki_versions` | `wiki_page_versions`; Creole and NWiki content converted to HTML by an import-only converter, then sanitised; `contentformat` dropped; sha256 and char count computed |
| `wiki_links` | rebuilt from content (not imported) |
| `wiki_synonyms` | dropped (reported count) |
| `wiki_locks` | dropped |
| comments (`comments` with `commentarea = 'wiki_page'`) | `wiki_page_comments` |
| files area `mod_wiki/attachments` | `files` with `wiki_space_id` |

## Open questions

1. Is there any demand at the pilot for in-LMS wikis, or is a "group page with history" enough? (Decides scope if this is ever planned.)
2. Should Arabic ك/ي and Kurdish ک/ی be unified in page title keys? (Guess: no, they are different letters in Kurdish.)
3. Default version cap: unlimited (Moodle parity) or 200 per page? (Guess: unlimited; storage is small for text.)
4. Should teachers see a per-student contribution summary (characters added) for marking? (Guess: yes, P3, from version deltas.)

## Changes needed in v1 specs

- **011**: add `wiki` to `content_items.type` CHECK; add `files.wiki_space_id` with the owner CHECK updated; the editor needs a pluggable "internal link" button so the wiki can add its page picker.
- **002**: add abilities `wiki.edit` (students: participation-style, disabled in Student view) and `wiki.manage`.
- **004**: deleting a group must check for wiki spaces with pages (like submissions) and refuse with a message.
- **050**: add types `wiki.page_changed` (low, digest only), `wiki.comment_added`, `wiki.lock_broken`.
- **012**: copy handler for wikis (settings, optional shared content).
- **013**: completion condition "N versions saved" for wikis.
