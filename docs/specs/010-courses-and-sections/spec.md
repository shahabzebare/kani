# Courses and sections

Spec ID: 010 | Status: Draft | Version scope: v1 | Depends on: 001 (accounts), 002 (roles and permissions, `org_units`), 003 (enrolment, `course_members`), 004 (groups), 005 (SIS sync), 061 (site administration), 060 (audit log)

## 1. Summary

A course is the space where one lecturer teaches one subject in one academic term. It belongs to an organisation unit (college or department), has start and end dates, and is laid out as an ordered list of sections, each holding ordered content items (spec 011). Teachers switch on editing mode to add, rename, reorder, hide, duplicate and delete sections and items, one at a time or in bulk. Deleted things go to a recycle bin for 7 days. The course outline is cached per structure version so the course page loads in one Redis read plus one small per-user query.

## 2. Users and roles

| Role | What they do in this spec |
| --- | --- |
| site_admin | Manages academic terms and site defaults; creates, edits, hides, deletes and restores any course; manages the course recycle bin |
| registrar | Creates and edits courses (usually through SIS sync, spec 005); manages academic terms; cannot delete courses |
| org_manager | Creates courses in their org unit and its children; edits settings, hides and deletes (to bin) courses in scope |
| org_viewer | Reads every course in their unit, including hidden ones; changes nothing |
| teacher | Edits the course page (editing mode, sections, items, bulk edit, recycle bin) and most course settings of courses they teach |
| assistant | Sees hidden sections and items; cannot edit structure (v1) |
| student | Sees visible, available sections and items of active courses they are a member of |
| viewer (course role) | Same as student but read-only, sees hidden items like assistant (spec 002) |
| guest | Not in v1 (public courses later) |

## 3. User stories

### US-1 Create a course (P1)
As an org_manager, I want to create a course in my department for a term so that a lecturer can start building it.

Acceptance scenarios:
1. Given I am org_manager of "Computer Science" and term "2026-2027 Semester 2" runs 2027-02-14 to 2027-06-10, when I create course code `CS201-S2-2027` titled "Data Structures" in that unit and term, then the course is saved hidden (`is_visible = false`), `starts_at = 2027-02-14 00:00 Asia/Baghdad`, `ends_at = 2027-06-10 23:59:59 Asia/Baghdad`, and it has the General section plus 4 numbered sections.
2. Given a course with code `CS201-S2-2027` exists, when I try to create another with code `cs201-s2-2027`, then I get the error "This course code is already used by Data Structures" and nothing is saved.
3. Given I am org_manager of "Computer Science" only, when I try to create a course in "Civil Engineering", then the request is refused with 403.
4. Given I enter an end date of 2027-02-01 and a start date of 2027-02-14, when I save, then I get "The end date must be after the start date".
5. Given "Show week dates" is on and start 2027-02-14, end 2027-06-10, when I create the course, then it gets the General section plus 17 sections (ceil(117 days / 7)).

### US-2 Edit course settings (P1)
As a teacher, I want to change my course's title, summary, image, layout and visibility so that students see a clear, current course.

Acceptance scenarios:
1. Given I teach "Data Structures", when I change the title to "Data Structures and Algorithms", then the new title shows on the course page, the dashboard card and the course index, and an audit event `course.updated` records the old and new title.
2. Given the course has `sis_code = ZU-CS-201-2027-2`, when I open settings, then code, SIS code, org unit and term are read-only for me.
3. Given I am a student, when I request the settings page, then I get 403.
4. Given I set "Maximum upload size" to 500 MB and the site maximum is 100 MB, then the choice list offers only values up to 100 MB and the server rejects 500 MB with a validation error.

### US-3 Show or hide a course (P1)
As a teacher, I want to publish my course when it is ready so that students do not see a half-built course.

Acceptance scenarios:
1. Given the course is hidden, when a student member opens the course URL, then they see "This course is not available yet" and no content; the course does not appear on their dashboard.
2. Given I set the course visible, then students see it on their dashboard within one page load, and a `course.visibility_changed` event is fired.
3. Given the org unit "Computer Science" is hidden by a site_admin, when a student opens a visible course in that unit, then the course is treated as hidden; when the unit is shown again the course is visible again without anyone touching the course.

### US-4 Manage sections (P1)
As a teacher, I want to add, rename, reorder, hide and delete sections so that the course follows my syllabus.

Acceptance scenarios:
1. Given the course has General + sections 1 to 4, when I add a section after section 2, then the new section is at position 3 and the old sections 3 and 4 become 4 and 5.
2. Given I drag section 5 to position 1, then the order becomes General, 5, 1, 2, 3, 4 and all positions are dense (0 to 5) with no gaps.
3. Given I try to move or delete the General section, then the action is not offered and the server returns 422 if called directly.
4. Given section 3 is hidden, when a student opens the course with "hidden sections: collapsed", then they see the section title with "Not available" and no items; with "hidden sections: invisible" they do not see it at all.
5. Given a course already has 52 sections (the site maximum), when I add another, then I get "This course already has the maximum of 52 sections".
6. Given I rename section 2 to an empty string, then it shows its default name "Section 2" (or its week dates when week dates are on).

### US-5 Weekly dates (P1)
As a teacher, I want sections to show week dates so that students know what we cover each week.

Acceptance scenarios:
1. Given "Show week dates" is on and the course starts 2027-02-14, then section 1 is labelled "14 February - 20 February", section 2 "21 February - 27 February", and section 3 "28 February - 6 March", in the user's locale with Western digits.
2. Given today is 2027-02-23 in Asia/Baghdad, then section 2 is marked "This week".
3. Given I rename section 2 to "Linked lists", then the title shows "Linked lists" and the dates show as a subtitle.
4. Given "Automatic end date" is on and the course has 16 numbered sections, then `ends_at` is set to 2027-06-06 00:00 Asia/Baghdad (start + 16 weeks, the exclusive end of week 16) whenever sections are added or removed.

### US-6 Highlight the current section (P2)
As a teacher, I want to highlight one section so that students jump to this week's material.

Acceptance scenarios:
1. Given I highlight section 4, then section 4 shows a "Current" badge and students' course page opens scrolled to it.
2. Given section 6 was highlighted, when I highlight section 2, then only section 2 is highlighted.
3. Given the highlighted section is deleted, then no section is highlighted.

### US-7 Editing mode (P1)
As a teacher, I want an "Edit mode" switch so that the course page stays clean until I want to change it.

Acceptance scenarios:
1. Given I teach the course, when I switch edit mode on, then each section and item shows drag handles and an actions menu, and the "Add content" button appears under every section.
2. Given I switch it on in course A, then it stays on when I move to course B and back during the same session, and is off after I log in again.
3. Given I am a student, then no edit switch is shown, and `PATCH /session/edit-mode` returns 403.

### US-8 Move, duplicate, hide and delete items (P1)
As a teacher, I want to reorder, duplicate, hide and delete items so that I can fix the course quickly.

Acceptance scenarios:
1. Given section 1 holds items A, B, C, when I drag C between A and B, then the order is A, C, B.
2. Given I move item B from section 1 to the end of section 3, then section 1 is A, C and B is last in section 3.
3. Given I duplicate "Lecture 1 slides", then "Lecture 1 slides (copy)" appears directly below it, hidden if the original is hidden, with its own copy of file links (no bytes copied) and the same completion and availability settings, and no student data.
4. Given I hide item A, then students no longer see it; teachers and assistants see it with a "Hidden from students" badge.
5. Given section 3 is hidden and I move a visible item into it, then the item's own visibility flag stays "visible" but students do not see it; when section 3 is shown the item is visible again.

### US-9 Bulk edit (P1)
As a teacher, I want to select many items or sections at once so that I can reorganise a course in one step.

Acceptance scenarios:
1. Given I select 6 items across sections 2 and 3 and choose "Move to section 5", then all 6 are appended to section 5 in their current course order, in one transaction, with one structure version bump.
2. Given I select 4 items and choose "Hide", then all 4 are hidden; given I choose "Delete", then a confirmation says "Delete 4 items? You can restore them from the recycle bin for 7 days." and on confirm all 4 go to the bin.
3. Given I select 3 items and choose "Set availability", "Available from 2027-03-01 08:00", then all 3 get that `available_from`.
4. Given I select sections 6, 7 and 8 and choose "Delete", then the 3 sections and their items go to the bin and the remaining sections are renumbered densely.

### US-10 Recycle bin (P1)
As a teacher, I want to restore something I deleted by mistake so that I do not lose work or student submissions.

Acceptance scenarios:
1. Given I deleted assignment "HW 2" with 85 submissions on 2027-03-10 10:00, when I open the recycle bin on 2027-03-12, then I see "HW 2", type Assignment, deleted 2027-03-10 10:00 by me, "Will be permanently deleted on 2027-03-17 10:00".
2. When I restore "HW 2", then it returns at the end of its original section with all 85 submissions and grades intact, and its grade item reappears in the gradebook.
3. Given its original section was also deleted, when I restore the item alone, then it is restored to the end of the General section; when I restore the section, its items that were deleted with it come back too.
4. Given an item was deleted 7 days and 1 minute ago, when the purge job runs, then the item, its detail row, its files and its student data are permanently deleted and an audit event `content_item.purged` is written.
5. Given a student, then the recycle bin link is not shown and the page returns 403.

### US-11 Academic terms (P1)
As a registrar, I want to define academic terms so that courses get correct dates and the dashboard groups courses by term.

Acceptance scenarios:
1. Given I create term "2026-2027 Semester 2" with SIS code `2027-2`, 2027-02-14 to 2027-06-10, then it is available in course forms and filters.
2. Given I enter ends_on 2027-02-01 before starts_on 2027-02-14, then I get a validation error.
3. Given 40 courses use the term, when I try to delete it, then I get "This term is used by 40 courses" and it is not deleted.

### US-12 Course catalogue and search for staff (P1)
As an org_manager, I want to browse courses by org unit and search by code or title so that I can find any course in my faculty.

Acceptance scenarios:
1. Given I search "data str", then I see courses whose title, code or SIS code contain the text (case-insensitive, Arabic and Latin), limited to my scope, 25 per page.
2. Given I filter by term "2026-2027 Semester 2" and unit "Computer Science", then only matching courses appear, hidden ones marked "Hidden".

### US-13 Delete and restore a whole course (P2)
As a site_admin, I want deleted courses to stay restorable for a period so that a wrong click by a manager is not a disaster.

Acceptance scenarios:
1. Given an org_manager deletes course `CS201-S2-2027`, then it disappears for everyone except site_admin, who sees it in the course recycle bin with the purge date.
2. Given a teacher of the course, then "Delete course" is not offered.
3. Given I restore it within the retention period, then it returns with all content, members and grades.

## 4. Functional requirements

### Courses

- **FR-001** The system MUST store each course with: org unit, optional term, code (unique, case-insensitive), optional SIS code (unique), title, optional summary (sanitised rich text), optional course image, start and end, visibility, layout, week-dates flag, automatic end date flag, hidden-sections mode, completion flag, maximum upload size.
  - Moodle: `create_course()` and `update_course()` in `public/course/lib.php` reject duplicate `shortname` (`shortnametaken`) and duplicate `idnumber` (`courseidnumbertaken`); Moodle compares case-sensitively. Kani differs: `code` uses `citext` so `CS201` and `cs201` collide, because SIS and CSV imports vary in case.
- **FR-002** Creating a course MUST require `org_unit_id`, `code`, `title` and `starts_at`. `ends_at` MAY be empty. When a term is chosen and dates are not given, the course MUST default to `starts_at = term.starts_on 00:00` and `ends_at = term.ends_on 23:59:59` in the university time zone.
  - Moodle: `edit_form.php` defaults `startdate` to tomorrow midnight and `enddate` to start + `moodlecourse/courseduration` (1 year); Moodle has no terms. Kani differs: terms are first-class (research file database/02, section 5.1).
- **FR-003** If both dates are set, `ends_at` MUST be greater than or equal to `starts_at`; `ends_at` MUST NOT be set without `starts_at`.
  - Moodle: `course_validate_dates()` returns `enddatebeforestartdate` and `nostartdatenoenddate`.
- **FR-004** A new course MUST be hidden by default (site setting `courses.default_visible`, default false).
  - Moodle: `moodlecourse/visible` default 1 (shown). Kani differs: courses are created by SIS sync before lecturers prepare them; students should not see empty shells.
- **FR-005** A new course MUST be created with the General section (position 0) plus N numbered sections, where N = `courses.default_sections` (site setting, default 4), or, when `show_week_dates` is on and both dates are set, N = ceil((ends_at − starts_at) / 7 days) capped at the maximum sections.
  - Moodle: `create_course()` creates sections `0..numsections`; `moodlecourse/numsections` default 4.
- **FR-006** Title MUST be 1 to 255 characters after trimming; code 1 to 100 characters matching `^[\p{L}\p{N}._\-/ ]+$`; SIS code up to 100 characters.
  - Moodle: `FULLNAME_MAXIMUM_LENGTH = 1333`, `SHORTNAME_MAXIMUM_LENGTH = 255`, idnumber 100 (`public/course/classes/constants.php`, `edit_form.php`). Kani differs: shorter limits fit cards and exports.
- **FR-007** When a course is linked to SIS (`sis_code` not null), `code`, `sis_code`, `org_unit_id` and `term_id` MUST be editable only by site_admin and registrar; SIS sync (spec 005) remains the owner.
  - Moodle: editing teachers hold `moodle/course:changeshortname`, `changeidnumber`, `changecategory` by default (`public/lib/db/access.php`). Kani differs: teachers renaming an SIS course break the sync.
- **FR-008** The course maximum upload size MUST be less than or equal to the site maximum; the effective limit for any upload MUST be the minimum of site, course and field limits (spec 011).
  - Moodle: `get_max_upload_file_size()` in `public/lib/moodlelib.php` takes the minimum of PHP limits, site, course and module bytes.
- **FR-009** Every course update MUST record which fields changed (old and new values; rich text recorded as "(updated)") in the audit log.
  - Moodle: `update_course()` builds `updatedfields` and puts it in the `course_updated` event, writing `'(updated)'` for the summary.
- **FR-010** A course MUST be effectively hidden to students when `courses.is_visible = false` OR any ancestor org unit has `is_visible = false`. Hiding or showing an org unit MUST NOT rewrite course rows.
  - Moodle: `core_course_category::hide_raw()` copies `visible` into `visibleold` on every course and subcategory and sets them hidden; `show_raw()` copies back. Kani differs: effective visibility is computed, so there is no `visibleold` state to drift.
- **FR-011** Course timeline status for dashboards MUST be: `past` if `ends_at + grace_after < now`; `future` if `starts_at − grace_before > now`; otherwise `in_progress`. `grace_before` and `grace_after` are site settings in days, default 0.
  - Moodle: `course_classify_for_timeline()`, `course_classify_end_date()`, `course_classify_start_date()` with `coursegraceperiodafter/before`. Kani drops "course completed counts as past" because course completion is not in v1.
- **FR-012** Deleting a course MUST be a soft delete (`deleted_at`) allowed for site_admin and org_manager (in scope) only. Teachers MUST NOT delete courses.
  - Moodle: `moodle/course:delete` is manager-only; deleted courses go to the category recycle bin (`tool_recyclebin_pre_course_delete()` in `public/admin/tool/recyclebin/lib.php`).
- **FR-013** A soft-deleted course MUST be invisible to everyone except site_admin, excluded from dashboards, search, notifications, scheduled jobs and SIS sync matching (sync MUST report it as "deleted in Kani" instead of recreating it).
- **FR-014** The system SHOULD support "archive course" (read-only after the term) through `archived_at`; archived courses MUST reject every write in this spec. (Defined fully in spec 002 under "archive"; this spec only enforces it on structure actions.)

### Academic terms

- **FR-015** site_admin and registrar MUST be able to create, edit and delete academic terms with name, optional SIS code (unique), `starts_on`, `ends_on` (`ends_on >= starts_on`).
- **FR-016** A term used by any course (including soft-deleted courses) MUST NOT be deletable.
- **FR-017** Changing a term's dates MUST NOT change existing course dates; the UI MUST offer "Apply new dates to the N courses that still use the old term dates", run as a queued job with an audit entry per course.
  - Moodle: no equivalent. Kani choice, to avoid silent date changes in courses with deadlines.

### Org units as categories

- **FR-018** Courses MUST be placed in the `org_units` tree defined in spec 002. Kani MUST NOT have a separate course category tree.
  - Moodle: `course_categories` is both the catalogue tree and the permission context (`context` level 40). Research database/02 proposed `course_categories`; database/01 proposed `org_units` with `courses.org_unit_id`. Kani differs: one tree, because org_manager scope and the catalogue must match. The extra columns the catalogue needs on `org_units` are listed in section 7.2.
- **FR-019** Moving a course to another org unit MUST require org_manager rights in both source and target units (or site_admin/registrar).
  - Moodle: `core_course_category::can_change_parent()` and `can_move_courses_out_of()` / `can_move_courses_into()` check manage capability on both sides.
- **FR-020** Staff catalogue search MUST match title, code and SIS code, case-insensitive and diacritic-tolerant (Arabic letter forms normalised: alef forms, teh marbuta, Persian/Arabic yeh and kaf), restricted to the user's scope, paginated 25 per page.
  - Moodle: `core_course_category::search_courses()` searches fullname, shortname, idnumber, summary.

### Sections

- **FR-021** Every course MUST have exactly one General section at position 0. It MUST NOT be moved, hidden from the outline, or deleted.
  - Moodle: `sectionactions::move_at()` returns false for section 0; `course_can_delete_section()` refuses section 0.
- **FR-022** Section positions MUST be dense integers 0..n−1 per course, unique (deferrable constraint), and every move MUST renumber in one transaction.
  - Moodle: `sectionactions::move_at()` renumbers via negative positions in two passes inside a transaction (`reorder_sections()`).
- **FR-023** Adding a section MUST insert it at the requested position (default: end) and shift later sections down by one.
  - Moodle: `sectionactions::create()` inserts at the end then calls `move_at()`.
- **FR-024** A course MUST NOT exceed `courses.max_sections` numbered sections (site setting, default 52).
  - Moodle: `moodlecourse/maxsections` default 52 (`public/admin/settings/courses.php`).
- **FR-025** Section title MUST be optional (max 255 characters). When empty, the display name MUST be "Section {n}" where n is the position, or the week date range when `show_week_dates` is on; position 0 displays "General".
  - Moodle: `format_weeks::get_section_name()` / `get_default_section_name()`; `sectionactions::update()` caps names at 1333 characters.
- **FR-026** Section summary MUST be optional sanitised rich text (spec 011 editor).
- **FR-027** Hiding a section MUST hide its items from students without changing each item's own `is_visible`. Effective item visibility for students = `section.is_visible AND item.is_visible`.
  - Moodle: `sectionactions::transfer_visibility_to_cms()` hides every module and stores its previous state in `course_modules.visibleold`; `cmactions::update_visibility_in_section()` rewrites visibility when moving between hidden and visible sections. Kani differs: computed visibility removes the `visibleold` state machine and its bugs.
- **FR-028** Course setting `hidden_sections` MUST control how hidden sections appear to students: `collapsed` (title plus "Not available") or `invisible` (not shown). Default `collapsed`.
  - Moodle: format option `hiddensections` (0 collapsed, 1 invisible), default from `moodlecourse/hiddensections`.
- **FR-029** Course setting `layout` MUST be `all_sections` (one page) or `one_section` (section index, one section per page). Default `all_sections`.
  - Moodle: `coursedisplay` (`COURSE_DISPLAY_SINGLEPAGE` / `COURSE_DISPLAY_MULTIPAGE`).
- **FR-030** Deleting a section MUST soft delete the section and all its non-deleted items in one transaction, close the position gap, and clear `highlighted_section_id` if it pointed to that section.
  - Moodle: `base::delete_section()` moves the section to the end, deletes each module (each goes to the recycle bin individually via `tool_recyclebin_pre_course_module_delete()`), then hard-deletes the section row and its summary files; removes the marker. Kani differs: the section itself is restorable.
- **FR-031** A teacher MAY highlight at most one section (`courses.highlighted_section_id`). Highlighting another replaces it; un-highlighting sets NULL.
  - Moodle: `sectionactions::set_marker()` stores a section number in `course.marker`, and `move_at()` must recompute the marker when sections move. Kani differs: an FK to the section id survives moves.
- **FR-032** Section duplicate SHOULD copy the section (title + " (copy)"), summary, visibility, availability and all its items (via the item duplicate rule FR-040), inserted right after the original. (P2)
  - Moodle: `stateactions::section_duplicate()` → `base::duplicate_section()`.

### Weekly dates

- **FR-033** When `show_week_dates` is on, section k (k ≥ 1) MUST have `week_start = starts_at (local date) + 7 × (k − 1) days` and `week_end = week_start + 7 days` (exclusive), computed in the university time zone. The label MUST show `week_start` to `week_end − 1 day`.
  - Moodle: `format_weeks::get_section_dates()` adds `P7D` per section from the course start in the user's time zone; `get_default_section_name()` subtracts 1 day from the end for display.
- **FR-034** The section whose `[week_start, week_end)` contains now MUST be flagged "This week".
  - Moodle: `format_weeks::is_section_current()`.
- **FR-035** When `auto_end_date` is on (default on when week dates are on), every section add, delete, restore or reorder MUST set `ends_at = week_end` of the last numbered section.
  - Moodle: `format_weeks::update_end_date()` called from `format_weeks\observer` on section created/deleted events; option `automaticenddate` default 1. Kani fires it from the section Actions (no observers).
- **FR-036** Week dates MUST use the university time zone (site setting `general.timezone` of spec 061, default `Asia/Baghdad`) for every user, not the user's own time zone.
  - Moodle: uses `core_date::get_user_timezone_object()` so two students in different time zones see different week labels. Kani differs: one term calendar per university.

### Editing mode and item structure

- **FR-037** Edit mode MUST be a per-session flag available only to users who can edit the current course; it MUST default to off at login.
- **FR-038** Moving an item MUST support "before item X" and "end of section Y", keep positions dense in both source and target sections, and run in one transaction that locks the course row (`SELECT ... FOR UPDATE`) and bumps `structure_version`.
  - Moodle: `cmactions::move_before()` and `move_end_section()` edit the comma-separated `course_sections.sequence` plus `course_modules.section`, then `rebuild_course_cache()`; `course_integrity_check()` exists to repair drift.
- **FR-039** Moving a subsection (later) into another subsection MUST be refused (one level of nesting). In v1 there are no subsections, but the schema MUST allow them (spec 011 type list).
  - Moodle: `stateactions::cm_move()` throws `subsectionmoveerror`.
- **FR-040** Duplicating an item MUST create a new item directly after the original with title + localised " (copy)", the same type settings, visibility, availability, group restrictions and completion settings, new `files` rows pointing at the same blobs, and no user data (no submissions, attempts, completions, grades, posts). Each content type MUST implement the duplicate step (spec 011 and the activity specs).
  - Moodle: `cmactions::duplicate()` backs up and restores one activity (`backup::MODE_IMPORT`), appends `duplicatedmodule` " (copy)" and moves it right after the original.
- **FR-041** Renaming an item inline MUST trim, reject empty, cap at 255 characters, and update dependent names (grade item, calendar/deadline entries) in the same Action.
  - Moodle: `cmactions::rename()` rejects empty names, caps at 1333, then calls `grade_update_mod_grades()` and `course_module_update_calendar_events()`.
- **FR-042** Hiding an item that has a grade item MUST hide that grade item from students' gradebook views; showing it MUST un-hide it (spec 040 owns the column).
  - Moodle: `cmactions::set_visibility()` calls `grade_item::set_hidden(!$visible)` and toggles calendar events.

### Bulk edit

- **FR-043** Bulk edit MUST allow selecting items and sections and applying: move items to a section, show, hide, delete (to bin), duplicate (items only), set availability dates (items and sections). Each bulk action MUST run in one transaction with one `structure_version` bump and one audit event listing the affected ids.
  - Moodle: `core_courseformat\stateactions` (`cm_move`, `cm_hide`, `cm_show`, `cm_delete`, `cm_duplicate`, `section_delete`, `section_hide`...) loop over ids and call the single-item actions, rebuilding the cache per item.
- **FR-044** Bulk move MUST keep the selected items in their current course order (section position, then item position) when appended to the target.
  - Moodle: `stateactions::sort_cm_ids_by_course_position()`.
- **FR-045** A bulk action MUST be all-or-nothing: if the user lacks permission on any selected element, or any element is deleted or in another course, the whole action MUST fail with 422 and a list of the offending ids.
  - Moodle: `stateactions::section_delete()` silently skips sections the user cannot delete (`continue`). Kani differs: partial success confuses teachers.

### Recycle bin

- **FR-046** Deleting an item or section MUST set `deleted_at` and `deleted_by`, move it out of the ordering (position set to −id), close the gap, and bump `structure_version`. Student data (submissions, attempts, grades, completions, files) MUST be kept until purge.
  - Moodle: `tool_recyclebin\course_bin::store_item()` creates an activity backup (`backup::MODE_AUTOMATED`, with users and files forced on) before `cmactions::delete()` hard-deletes; delete is async (`course_delete_modules` ad hoc task) when the bin is enabled. Kani differs: soft delete is instant, lossless and far cheaper.
- **FR-047** Items in the bin MUST be excluded from: student and teacher course pages, course index, search, dashboards and deadlines, notifications, completion progress, gradebook calculations and exports (spec 040 filters on it), and course copy.
- **FR-048** Restoring an item MUST append it to the end of its original section if that section is not deleted, otherwise to the end of the General section. Restoring a section MUST append it at the end of the course and restore the items that were deleted in the same delete operation (`delete_batch_id`); items deleted earlier stay in the bin.
  - Moodle: `course_bin::restore_item()` restores the backup with `TARGET_EXISTING_ADDING`; sections are not restorable.
- **FR-049** Retention MUST be a site setting `recycle_bin.item_days` (default 7; 0 = keep until emptied manually) and `recycle_bin.course_days` (default 7 here, see open question Q4).
  - Moodle: `tool_recyclebin/coursebinexpiry` and `categorybinexpiry` default `WEEKSECS`; cleanup tasks return early when lifetime ≤ 0.
- **FR-050** A scheduled purge job MUST run every 30 minutes and permanently delete items, sections and courses whose `deleted_at <= now − retention`, letting FK cascades remove detail rows, completions, group restrictions, file rows and activity data; orphaned blobs are removed by the file GC (spec 011).
  - Moodle: `tool_recyclebin\task\cleanup_course_bin` runs `*/30`.
- **FR-051** Teachers MUST be able to permanently delete a single bin item or "Delete all" after a confirmation; both MUST be audited.
  - Moodle: `tool/recyclebin:deleteitems` (editingteacher, manager), `deleteallconfirm` string.
- **FR-052** The bin link SHOULD be hidden when the bin is empty.
  - Moodle: `tool_recyclebin/autohide` default 1.

### Course outline cache

- **FR-053** Every structural Action (section or item create, update of displayed fields, move, show/hide, delete, restore, duplicate, bulk) MUST increment `courses.structure_version` inside its transaction.
  - Moodle: `rebuild_course_cache()` in `public/lib/modinfolib.php` bumps `course.cacherev` via `increment_revision_number()`; the MUC cache `core/coursemodinfo` is validated against it and rebuilt under a lock (`modinfo::build_course_cache()`).
- **FR-054** The course outline (sections and items with the fields the course page and index need, no per-user data) MUST be cached in Redis under `course:{id}:outline:v{structure_version}` with a 7-day TTL; a miss MUST rebuild it from two queries under a Redis lock of at most 10 seconds so a stampede of 3,000 students produces one rebuild.
- **FR-055** Per-user overlays (completion state, group-based availability, hidden-from-me) MUST NOT be stored in the shared outline cache.

### Events

- **FR-056** Each Action in this spec MUST dispatch a domain event (section 8) after commit.

## 5. Business rules and calculations

### 5.1 Effective visibility for a student

```
course_visible_to_student =
    course.deleted_at IS NULL
    AND course.is_visible
    AND every ancestor org_unit.is_visible
    AND member.status = 'active' (spec 003)

section_visible_to_student = course_visible_to_student AND section.deleted_at IS NULL AND section.is_visible
item_visible_to_student    = section_visible_to_student AND item.deleted_at IS NULL AND item.is_visible
                              AND availability rules allow showing (spec 013)
```

Teachers, assistants, course viewers, org_viewers and org_managers in scope see hidden courses, sections and items, marked as hidden.

### 5.2 Positions

- Sections: `position` 0..n−1, 0 = General. Deleted sections: `position = −id`.
- Items: `position` 0..m−1 within a section. Deleted items: `position = −id`.
- Moves use `UPDATE ... SET position = CASE id WHEN ... END` with the deferrable unique constraint checked at commit.

### 5.3 Week dates

Given course local start date S (date part of `starts_at` in university time zone):

| Section k | week_start | week_end (exclusive) | Label |
| --- | --- | --- | --- |
| 1 | S | S + 7 | S to S + 6 |
| k | S + 7(k − 1) | S + 7k | S + 7(k − 1) to S + 7k − 1 |

Example: S = 2027-02-14. Section 3: 2027-02-28 to 2027-03-06.

Auto end date: `ends_at = (S + 7 × last_section_position) 00:00 local`.

### 5.4 Default number of sections

`N = show_week_dates && ends_at ? min(ceil((date(ends_at) − date(starts_at) + 1) / 7), max_sections) : default_sections`

Example: 2027-02-14 to 2027-06-10 = 117 days → ceil(117 / 7) = 17.

### 5.5 Course lifecycle

```mermaid
stateDiagram-v2
    [*] --> Hidden: created (default hidden)
    Hidden --> Visible: teacher/manager shows
    Visible --> Hidden: hides
    Hidden --> Archived: term ended, archive (spec 002)
    Visible --> Archived: archive
    Archived --> Visible: site_admin unarchives
    Hidden --> InBin: delete (org_manager/site_admin)
    Visible --> InBin: delete
    Archived --> InBin: delete
    InBin --> Hidden: restore (comes back hidden)
    InBin --> [*]: purge after retention
```

A restored course always comes back hidden so a manager can check it before students see it.

### 5.6 Item and section bin lifecycle

```mermaid
stateDiagram-v2
    [*] --> Active
    Active --> InBin: delete (deleted_at, delete_batch_id)
    InBin --> Active: restore
    InBin --> [*]: purge (now >= deleted_at + item_days) or "delete permanently"
```

### 5.7 Defaults (site settings of spec 061)

| Key | Default |
| --- | --- |
| `general.timezone` (spec 061) | `Asia/Baghdad` |
| `courses.default_visible` | false |
| `courses.default_sections` | 4 |
| `courses.max_sections` | 52 |
| `courses.default_layout` | `all_sections` |
| `courses.default_hidden_sections` | `collapsed` |
| `courses.grace_before_days` / `grace_after_days` | 0 / 0 |
| `recycle_bin.item_days` | 7 |
| `recycle_bin.course_days` | 7 |
| `uploads.site_max_bytes` | 104857600 (100 MB), see spec 011 |

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create course | site_admin, registrar, org_manager | site / org unit (and descendants) |
| Edit course settings (title, summary, image, layout, dates, completion, upload size) | site_admin, registrar, org_manager, teacher | site / org unit / course |
| Edit code, SIS code, org unit, term of SIS-linked course | site_admin, registrar | site |
| Edit code, org unit, term of non-SIS course | site_admin, registrar, org_manager | site / org unit |
| Show or hide course | site_admin, org_manager, teacher | site / org unit / course |
| Delete course (to bin) | site_admin, org_manager | site / org unit |
| View and restore course bin, purge course | site_admin | site |
| Manage academic terms | site_admin, registrar | site |
| Hide or show org unit | site_admin | site |
| Search staff catalogue | site_admin, registrar, org_manager, org_viewer, teacher (own and visible courses) | site / org unit / own |
| View hidden course, sections, items | site_admin, registrar, org_manager, org_viewer, teacher, assistant, viewer | site / org unit / course |
| Edit mode, add, rename, move, hide, duplicate, delete sections and items, bulk edit | teacher (and site_admin, org_manager acting in the course) | course / org unit / site |
| Highlight section | teacher | course |
| View course recycle bin | teacher, assistant | course |
| Restore and permanently delete bin items | teacher | course |

Moodle reference: `moodle/course:update`, `movesections`, `sectionvisibility`, `activityvisibility`, `manageactivities`, `setcurrentsection`, `viewhiddenactivities` (non-editing teacher too), `tool/recyclebin:viewitems` (teacher, editingteacher, manager), `restoreitems`/`deleteitems` (editingteacher, manager), `course:delete` (manager only), `course:create` (coursecreator, manager).

## 7. Data model

PostgreSQL. One database per university; no `university_id`. All times `timestamptz`. Models get a dedicated Query Builder (`CourseQuery`, `CourseSectionQuery`, `AcademicTermQuery`) with scopes such as `visibleTo(User)`, `notDeleted()`, `inScopeOf(User)`.

### 7.1 `academic_terms`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| name | jsonb NOT NULL | per-locale names `{"en": "2026-2027 Semester 2", "ar": "...", "ckb": "..."}`; justified: shown in 5 locales, fixed small set |
| sis_code | text NULL UNIQUE | |
| starts_on | date NOT NULL | |
| ends_on | date NOT NULL | CHECK (ends_on >= starts_on) |
| created_at, updated_at | timestamptz NOT NULL | |

Index: (starts_on DESC).

### 7.2 Additions to `org_units` (table owned by spec 002; it already has `sort_order` and `status`)

| Column | Type | Notes |
| --- | --- | --- |
| is_visible | boolean NOT NULL DEFAULT true | catalogue visibility (FR-010) |
| description | text NULL | sanitised rich text |

### 7.3 `courses`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| org_unit_id | bigint NOT NULL FK org_units(id) ON DELETE RESTRICT | |
| term_id | bigint NULL FK academic_terms(id) ON DELETE RESTRICT | FR-016 |
| copied_from_id | bigint NULL FK courses(id) ON DELETE SET NULL | spec 012 |
| code | citext NOT NULL UNIQUE | Moodle shortname |
| sis_code | text NULL UNIQUE | Moodle idnumber |
| title | text NOT NULL | CHECK (char_length(title) BETWEEN 1 AND 255) |
| alt_title | text NULL | second-language title from SIS, see Q2 |
| summary | text NULL | sanitised HTML |
| starts_at | timestamptz NOT NULL | |
| ends_at | timestamptz NULL | CHECK (ends_at IS NULL OR ends_at >= starts_at) |
| is_visible | boolean NOT NULL DEFAULT false | |
| layout | text NOT NULL DEFAULT 'all_sections' | CHECK IN ('all_sections','one_section') |
| show_week_dates | boolean NOT NULL DEFAULT false | |
| auto_end_date | boolean NOT NULL DEFAULT true | used only when show_week_dates |
| hidden_sections | text NOT NULL DEFAULT 'collapsed' | CHECK IN ('collapsed','invisible') |
| completion_enabled | boolean NOT NULL DEFAULT true | spec 013 |
| max_upload_bytes | bigint NULL | CHECK (max_upload_bytes > 0); NULL = site max |
| highlighted_section_id | bigint NULL FK course_sections(id) ON DELETE SET NULL | added after course_sections |
| structure_version | integer NOT NULL DEFAULT 1 | outline cache key |
| archived_at | timestamptz NULL | spec 002 |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |
| deleted_at | timestamptz NULL | course bin |
| deleted_by | bigint NULL FK users(id) ON DELETE SET NULL | |

Indexes: (org_unit_id) WHERE deleted_at IS NULL; (term_id) WHERE deleted_at IS NULL; (deleted_at) WHERE deleted_at IS NOT NULL; trigram GIN on `title` and `code` (pg_trgm) for search; the course image is a `files` row with `course_id` and `purpose = 'course_image'` (spec 011).

### 7.4 `course_sections`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL FK courses(id) ON DELETE CASCADE | |
| position | integer NULL | NULL only for future subsections' child sections |
| title | text NULL | CHECK (title IS NULL OR char_length(title) <= 255) |
| summary | text NULL | sanitised HTML |
| is_visible | boolean NOT NULL DEFAULT true | |
| available_from, available_until | timestamptz NULL | spec 013 |
| hide_when_restricted | boolean NOT NULL DEFAULT false | spec 013 |
| created_at, updated_at | timestamptz NOT NULL | |
| deleted_at | timestamptz NULL | |
| deleted_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| delete_batch_id | uuid NULL | FR-048 |

Constraints: UNIQUE (course_id, position) DEFERRABLE INITIALLY DEFERRED; UNIQUE (id, course_id) (target for composite FK from content_items); CHECK (deleted_at IS NOT NULL OR position IS NULL OR position >= 0); partial unique index (course_id) WHERE position = 0 (one General section).

### 7.5 `content_items`

Owned by spec 011; this spec depends on: `course_id`, `section_id` (composite FK (section_id, course_id) → course_sections(id, course_id) ON DELETE CASCADE), `position` (UNIQUE (section_id, position) DEFERRABLE INITIALLY DEFERRED), `is_visible`, `deleted_at`, `deleted_by`, `delete_batch_id`.

### 7.6 Session flag

Edit mode is stored in the Laravel session (`course_edit_mode = true`), not in the database.

## 8. Events, notifications and audit

| Domain event | Fired by Action | Notification | Audit (spec 060) |
| --- | --- | --- | --- |
| `CourseCreated` | CreateCourse | none | `course.created` with all fields |
| `CourseUpdated` | UpdateCourseSettings | none | `course.updated` with changed fields (old/new; rich text "(updated)") |
| `CourseVisibilityChanged` | SetCourseVisibility | in-app to teachers of the course when someone else changes it | `course.visibility_changed` |
| `CourseDeleted` / `CourseRestored` / `CoursePurged` | DeleteCourse / RestoreCourse / PurgeCourses job | email + in-app to the course's teachers on delete and restore | yes |
| `AcademicTermSaved` / `AcademicTermDeleted` | term Actions | none | yes |
| `SectionCreated` / `SectionUpdated` / `SectionMoved` / `SectionVisibilityChanged` / `SectionDeleted` / `SectionRestored` | section Actions | none | `section.*` |
| `ContentItemMoved` / `ContentItemVisibilityChanged` / `ContentItemDuplicated` / `ContentItemDeleted` / `ContentItemRestored` / `ContentItemPurged` | item Actions | none (content notifications are spec 011) | `content_item.*`; delete and purge include the count of student submissions/attempts affected |
| `BulkEditApplied` | BulkEdit | none | one `course.bulk_edit` event with action and id list |
| `CourseEndDateRecalculated` | RecalculateWeeklyEndDate (called inside section Actions) | none | `course.updated` (field ends_at, actor "system") |

Moodle events for reference: `course_created`, `course_updated` (with `updatedfields`), `course_section_created`, `course_section_updated`, `course_section_deleted`, `course_module_updated`, `course_module_deleted`, `course_module_created`, `tool_recyclebin\event\course_bin_item_created/restored/deleted`.

Deleting an item with student data MUST show the counts in the confirmation ("85 submissions will be kept for 7 days, then deleted").

## 9. Interface notes

| Screen | Classic style | Modern style |
| --- | --- | --- |
| Course page | Left course index drawer (sections and items, collapsible), sections stacked in main column | Top bar with section chips; sections as cards; command palette entries "Go to section", "Add content" |
| Edit mode | Toggle in course header | Same toggle; also a floating "Done editing" button |
| Section header actions | Kebab menu: Edit, Highlight, Hide, Duplicate (P2), Delete, Move up/down (keyboard alternative to drag) | Same menu on card |
| Bulk edit | "Bulk edit" button opens checkboxes on every item and section header and a sticky action bar at the bottom | Same |
| Recycle bin | Table: name, type, section, deleted at, deleted by, purge date, Restore / Delete | Card list on phones |
| Course settings | One form, sections: General, Dates, Layout, Files, Completion | Same form in a side sheet |
| Staff catalogue | Org unit tree on the side, list on the right | Search box with filter chips (unit, term, visibility) |

- Empty states: new course "Your course has 4 empty sections. Add content or copy from a previous term" (links to spec 012).
- Drag and drop MUST have a keyboard and screen-reader alternative (Move dialog listing sections and positions), since drag on phones is unreliable.
- All layout uses logical CSS properties (`margin-inline-start`, `inset-inline-end`); drag handles sit on the inline-start side and flip in RTL.
- Dates: formatted with the user's locale month names (Badini, Sorani, Kurmanji, Arabic, English) but Western digits always (`2027-02-14`, `14 February`); times in 24-hour `HH:mm`, university time zone shown once on settings pages ("All times are Baghdad time, UTC+3").
- Phone-first: section actions in a bottom sheet; bulk edit bar fixed to the bottom; touch targets at least 44 px.
- Hidden items show a "Hidden from students" badge (not colour alone).

## 10. Performance and Octane notes

| Page or action | Query budget |
| --- | --- |
| Student course page (warm cache) | 1 Redis GET (outline) + 1 query membership (often cached per request) + 1 query completions for the user's items + 1 query user's group ids = at most 3 SQL queries |
| Course page (cold cache) | +2 queries (sections; items joined to small detail tables) under the rebuild lock |
| Teacher course page in edit mode | Same, plus 1 query for per-item counts badges (submissions needing grading) owned by activity specs |
| Move/hide/delete one item | 1 transaction: lock course row, 1–3 UPDATEs, version bump |
| Bulk edit of 50 items | 1 transaction, set-based UPDATEs (no per-item loop of queries) |
| Staff catalogue search | 1 query (trigram index) + 1 count, paginated |

- No N+1: item lists are always loaded per course, never per section.
- The outline DTO (spatie/laravel-data) is serialised to Redis; Redis key prefix is per university (tenancy plugin).
- Octane: no request or course data in static properties or singletons; the org unit tree cache is keyed by `org_units` version, not stored in a static.
- The purge job and term date propagation run on the `default` queue, never on the exam queue.
- Locking: structural Actions lock the course row only (not the table); keep transactions under 200 ms.

## 11. Edge cases

- Two teachers drag items at the same time: the second transaction waits on the course row lock and applies to the new order; the UI receives the new outline version and re-renders. No duplicates or gaps.
- Client sends a move based on an old `structure_version`: the server applies it by ids (not positions) and returns the fresh outline; if a referenced item was deleted meanwhile, return 409 with the current outline.
- Moving an item to a section of another course: rejected by the composite FK and by validation (422).
- Deleting a section that holds an assignment with grades: allowed; confirmation shows counts; gradebook excludes it while in the bin.
- Restoring an item whose group restriction refers to a group that was deleted meanwhile: the group link was cascaded away; the item is restored without that group and the teacher sees a notice "1 group restriction was removed".
- Restoring an item after the course's term ended and the course was archived: refused with "Unarchive the course first".
- Changing the course start date when week dates are on: week labels move; item availability and deadline dates do NOT move (the UI offers "Shift all dates by N days" which uses the date-shift engine of spec 012).
- Course with `show_week_dates` on and no end date: N = default sections (4); auto end date then sets the end date.
- Turning week dates off: titles stay; default names switch to "Section n".
- Section title equal to the generated week label: stored as NULL (avoid freezing stale dates). Rule: on save, if title equals the current default label, store NULL.
- Org unit deleted: blocked by `ON DELETE RESTRICT` while it holds courses.
- A student opens a deep link to a hidden item: 404 (not 403) so hidden titles do not leak.
- Item deleted while a student has it open: next navigation returns 404; autosaving submissions on an item in the bin are rejected with "This activity was removed by your teacher".
- Course soft-deleted while a copy job targets it: the copy job fails cleanly (spec 012).
- Very large course (300 items, 52 sections): outline under 200 KB JSON; course page must still render within the performance budget; the client virtualises long section lists.

## 12. Out of scope for v1

| Item | Later spec |
| --- | --- |
| Subsections (one nesting level) | Later content spec (schema already supports it) |
| Course requests by teachers | Later |
| Course custom fields, tags | Later |
| Force language, theme or calendar type per course | Later |
| Relative dates (self-paced) | Never |
| Single-activity and social formats, format plugin API | Never |
| Automatic show at start date / hide at end date (Moodle `show_started_courses_task`, `hide_ended_courses_task`, disabled by default) | P3, later |
| Stealth items (available but not on course page), indentation | Later |
| Activity chooser starring and admin recommendations | Later |
| Download all course content as ZIP | Later (listed "small, add if cheap" in kani-mapping) |
| Public catalogue for guests | Later |

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `course.fullname` / `shortname` / `idnumber` | `title` / `code` / `sis_code` (collisions reported, code suffixed `-imported-N` only with confirmation) |
| `course.category` | `org_unit_id` chosen by the importer (category tree is not imported in v1) |
| `course.startdate` / `enddate` (int, site time zone) | `starts_at` / `ends_at` timestamptz (converted with the source site's time zone) |
| `course.visible` | `is_visible` (imported courses forced hidden first) |
| `course_format_options` `hiddensections` (0/1) | `hidden_sections` ('collapsed'/'invisible') |
| `coursedisplay` (0/1) | `layout` ('all_sections'/'one_section') |
| format `weeks` | `show_week_dates = true`; `automaticenddate` → `auto_end_date` |
| format `topics` | `show_week_dates = false` |
| `course.marker` (section number) | `highlighted_section_id` (resolved after sections are created) |
| `course_sections.section` | `position` (renumbered densely; delegated sections skipped in v1 and their items moved to the parent with a report line) |
| `course_sections.name` (NULL or '') | `title` NULL |
| `course_sections.summary` | `summary` (files rewritten, spec 011) |
| `course_sections.visible` | `is_visible` |
| `course_sections.sequence` | item `position` order (authoritative order; ids missing from `course_modules` ignored) |
| `course_modules.visible` | `content_items.is_visible`; `visibleold` ignored |
| `course.maxbytes` | `max_upload_bytes` (capped at site max) |
| `course.enablecompletion` | `completion_enabled` |

.mbz import is "later" per brief; this table fixes the mapping so the importer and spec 012 agree.

## 14. Open questions

| # | Question | Default guess |
| --- | --- | --- |
| Q1 | Should teachers be allowed to create their own non-SIS courses (training, workshops) in v1? | No; org_manager creates them (guess) |
| Q2 | Do SIS course names come in two languages (Arabic and English)? If yes, keep `alt_title` and show it under the title. | Yes, keep `alt_title` (guess) |
| Q3 | University time zone: is `Asia/Baghdad` correct for every pilot (Kurdistan Region uses the same, UTC+3, no DST)? | Yes |
| Q4 | Retention for deleted whole courses: 7 days like Moodle, or 30 days because deletions are rarer and costlier? | 30 days (recommended) |
| Q5 | Should hidden-from-students content be visible to the `viewer` role (external examiner)? | Yes, read-only (guess; confirm with quality office) |
| Q6 | Week start day: courses start on the term start date; should week labels align to Saturday or Sunday (regional week starts Saturday or Sunday)? | Align to course start date as Moodle does (guess) |
| Q7 | Default number of sections: 4 (Moodle) or 16 (a typical semester)? | 16 when a term is chosen and week dates off (pilot to confirm) |
