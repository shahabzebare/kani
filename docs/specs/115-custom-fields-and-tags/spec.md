# Custom fields and tags

Spec ID: 115 | Status: Draft | Version scope: later | Depends on: 001 (users), 002 (roles, abilities, `org_units`), 005 (SIS sync), 010 (courses, staff catalogue), 011 (content items, sanitiser), 030 (question tags, text normalisation 5.2), 040 (gradebook export columns), 052 (dashboard course groupings), 060 (audit log), 061 (site settings), 062 (reports framework). Optional links: 105 (content bank items), 113 (book chapters).

## 1. Summary

Two ways for a university to add its own information to Kani without code changes.

- **Custom fields:** the site admin defines extra fields (text, long text, checkbox, date, number, drop-down) on courses first, then on user profiles, and later on content items. Each field has a label in 5 locales, rules (required, unique, locked) and a visibility level. Values appear on course cards and pages, can group and filter the dashboard and staff catalogue, and appear as columns and filters in reports and exports.
- **Tags:** short labels on courses and content items (and book chapters) that teachers add to find and group things, with an optional admin list of standard tags. Question tags stay in the question bank (030), using the same text normalisation.

Why later: kani-mapping lists "custom fields, tags" in "Later" item 10, and features/02 says course and activity tags are rarely used in universities and SIS fields should be real columns. Build custom fields when a pilot asks for course attributes that the SIS does not supply (for example "Delivery mode", "Credit hours" for non-SIS courses, "Language of instruction"), and tags with them because both share the admin area and the filter plumbing. About 2 weeks for course fields and tags, 1 more week for user fields.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Creates, edits, orders, archives and deletes field categories and fields; sets visibility, locked, required, unique; manages standard tags, renames, merges and deletes tags; edits locked field values |
| registrar | Edits locked course and user field values (for example "Credit hours"); sees fields with visibility `nobody` in reports and exports |
| org_manager | Edits unlocked course field values for courses in their unit; sees `staff` fields; edits locked values only if the field allows `org_manager` (P3) |
| org_viewer | Sees `staff` field values in their subtree; filters reports by fields |
| teacher | Edits unlocked course field values of own courses; adds and removes tags on own courses and content items |
| assistant | Sees `staff` values; tags content items only when `assistants_can_edit_content` is on |
| student | Sees `everyone` field values and tags on courses and items they can view; edits own user profile fields marked self-editable |
| viewer | Sees like assistant; no editing |
| guest | No access |

## 3. User stories

### US-1 (P1) Define a course custom field
As a site admin, I want to add a "Delivery mode" field to every course so that students and deans can see it.

Acceptance scenarios:
1. Given Karwan (site_admin) opens Administration > Courses > Custom fields, When he creates category "Academic details" and a drop-down field with key `delivery_mode`, label "Delivery mode" (Sorani "شێوازی وانەوتنەوە", Arabic "طريقة التدريس"), options "On campus", "Online", "Blended", default "On campus", visibility "Everyone", Then the field appears on every course settings form in the category "Academic details".
2. Given he types key `Delivery Mode`, Then he sees "Key may contain only lowercase letters a to z, digits and _" (Moodle rule `^[a-z0-9_]+$`).
3. Given key `delivery_mode` already exists for courses, When he creates another course field with the same key, Then it is refused with "This key is already used"; a user profile field may use the same key.
4. Given a drop-down with one option, Then saving is refused with "Add at least 2 options".
5. Given default "Hybrid" which is not in the options, Then saving is refused with "The default must be one of the options".

### US-2 (P1) Fill custom fields on a course
As a teacher, I want to fill in the course fields so that my course card shows the right information.

Acceptance scenarios:
1. Given the field "Delivery mode" (required, unlocked), When Dr Ahmed edits CS201 settings and leaves it empty, Then saving fails with "Delivery mode is required".
2. Given field "Credit hours" (number, locked, min 1, max 12, 0 decimals), When Dr Ahmed opens CS201 settings, Then he sees "Credit hours: 3" as read-only text with "Set by the registrar".
3. Given Shilan (registrar) edits "Credit hours" to 13, Then she sees "Must be 12 or less".
4. Given field "Course website" (text, link template `https://cs.uoz.edu.krd/courses/$$`, unique), When Dr Ahmed enters `cs201`, Then the course page shows a link to `https://cs.uoz.edu.krd/courses/cs201`; when another course already has `CS201 ` (trailing space, different case), Then saving fails with "This value is already used by another course" (comparison after trim and case folding).
5. Given a course created by SIS sync (005) without a value for the required field "Delivery mode", Then the course is created, the default "On campus" is stored, and if there is no default the course appears in the admin "Courses missing required fields" list instead of failing the sync.

### US-3 (P1) See fields on course cards and pages
As a student, I want to see the course's delivery mode and language on the course card so that I know what to expect.

Acceptance scenarios:
1. Given fields "Delivery mode" (everyone) and "Internal code" (staff), When Hevi (student) opens her dashboard, Then each course card shows "Delivery mode: Online" and not "Internal code".
2. Given Dr Ahmed (teacher of CS201), When he opens CS201 > About, Then he sees both fields, with "Internal code" marked "Visible to staff only".
3. Given field "Audit note" with visibility "Nobody", Then it appears on no card or page, only in the field's admin page counts, reports and exports for site_admin and registrar.
4. Given Hevi's locale is Arabic, Then labels and option labels are shown in Arabic, falling back to English when an Arabic label is missing; numbers and dates use Western digits.

### US-4 (P2) Group and filter by custom field
As a student, I want to group my courses by delivery mode so that I can find online courses quickly.

Acceptance scenarios:
1. Given the admin set "Delivery mode" as `dashboard_grouping = true`, When Hevi opens the "My courses" grouping menu, Then she sees "Delivery mode: On campus", "Online", "Blended" and "Not set", and choosing "Online" shows only her online courses.
2. Given Dr Nasreen (org_manager) opens the staff catalogue, When she filters "Delivery mode = Blended" and "Term = 2026-2027 Semester 2", Then only matching courses in her unit are listed with the count.
3. Given a checkbox field "Has lab", Then the grouping menu offers "Has lab: Yes" and "Has lab: No".

### US-5 (P2) Custom fields in reports and exports
As a dean, I want custom fields as report columns so that I can count courses by delivery mode.

Acceptance scenarios:
1. Given 062 report R4 "Enrolment per org unit", When Dr Nasreen adds the column "Delivery mode" and groups by it, Then the report shows enrolment counts per unit and delivery mode, and the Excel export contains the same columns.
2. Given a `staff` field, When a teacher exports R1 for own course, Then the field is included; a `nobody` field is included only for site_admin and registrar.

### US-6 (P2) Change a drop-down field safely
As a site admin, I want to rename, reorder or retire options without changing what courses already have.

Acceptance scenarios:
1. Given 40 courses have "Blended", When Karwan moves "Blended" to the top of the list and renames "On campus" to "In person", Then those 40 courses still show "Blended" and the courses with the old "On campus" show "In person". (Kani differs: Moodle stores the option's position number, so reordering or deleting a line changes every stored value.)
2. Given 12 courses use "Online", When he archives "Online", Then it is no longer offered for new values, the 12 courses keep it and show it with "(retired)" to staff, and the grouping menu still lists it while any course uses it.
3. Given he deletes an option used by 0 courses, Then it is removed. Given it is used, Then delete is refused with "Used by 12 courses; archive it instead".

### US-7 (P2) Delete or archive a field
As a site admin, I want to remove a field I no longer need without losing data by mistake.

Acceptance scenarios:
1. Given field "Old code" has values on 230 courses, When Karwan archives it, Then it disappears from forms, cards, filters and reports, and its values are kept; un-archiving restores it.
2. Given he chooses "Delete permanently", Then he must type the field key `old_code` to confirm, the field and its 230 values are deleted, and the audit log records `custom_field.deleted` with the value count.

### US-8 (P2) User profile custom fields
As a site admin, I want extra profile fields such as "Graduation year" and "Study mode" so that staff can see them on participant pages.

Acceptance scenarios:
1. Given a user field "Study mode" (drop-down: "Morning", "Evening"; visibility "Staff in shared courses"; source `sis`), When the SIS sync sends `study_mode = evening` for Hevi, Then her profile shows "Study mode: Evening" to her teachers, read-only for everyone in Kani.
2. Given a user field "Emergency contact" (text, visibility "Private"; self-editable), When Hevi edits her profile, Then she can fill it; her teachers cannot see it; site_admin and registrar can.
3. Given a required, self-editable user field is empty for Hevi, Then Kani shows a dismissible banner "Please complete your profile" on her dashboard and does NOT block her from courses. (Kani differs: Moodle `profile_has_required_custom_fields_set()` sends the user to the profile form on every page until filled.)
4. Given field "National ID" with `unique = true`, When a registrar enters a value already used by another account, Then saving fails with "This value is already used by another account".

### US-9 (P1) Tag courses and content
As a teacher, I want to tag my course and items so that I and my colleagues can find related material.

Acceptance scenarios:
1. Given Dr Ahmed edits CS201 settings, When he types tags "Programming", "python" and "Python ", Then two tags are stored on the course: "Programming" and "python" (the first spelling typed is kept as the display name; matching ignores case and extra spaces).
2. Given the tag "كتێب" already exists, When a teacher types "كتيب" (Arabic yeh and kaf instead of Kurdish forms), Then it matches the existing tag (030 `standard` normalisation) and no new tag is created.
3. Given an item has 10 tags, When he adds an 11th, Then he sees "Up to 10 tags per item".
4. Given a tag "<b>x</b>,y", When he saves, Then `<`, `>`, backtick and control characters are removed, the comma splits it into two tags "bx/b" and "y". (Moodle: `clean_param_value_tag()` removes `[[:cntrl:]]|[<>`]`.)
5. Given a tag of 70 characters, Then it is refused with "Tags can be at most 50 characters".

### US-10 (P2) Standard tags and tag modes
As a site admin, I want an official list of tags for courses so that deans can filter consistently.

Acceptance scenarios:
1. Given Karwan adds standard tags "Core", "Elective", "Service course" and sets the course tag mode to "Standard tags only", When Dr Ahmed edits CS201, Then the tag field offers only those three and typing a new tag is not possible.
2. Given mode "Standard tags only", When a request through the API sends tag "Fun", Then it is rejected with 422 "Only standard tags are allowed here". (Kani differs: Moodle enforces `STANDARD_ONLY` only in the form element; `core_tag_tag::set_item_tags()` creates any tag.)
3. Given mode "Free tags, standard suggested" for content items, Then standard tags are suggested first and new tags may be typed.
4. Given mode "Off" for content items, Then no tag field is shown and existing item tags are hidden but kept.

### US-11 (P2) Find by tag
As a teacher, I want to click a tag and see what else has it so that I can find colleagues' related material.

Acceptance scenarios:
1. Given Dr Ahmed clicks the tag "python" on CS201, Then the tag page lists courses with "python" that he can see in the staff catalogue (010 US-12), and content items with "python" in courses he teaches or can view, each with course, section and type.
2. Given Hevi (student) clicks "python" on an item, Then she sees only visible, available items and courses where she is a member.
3. Given the staff catalogue, When Dr Nasreen filters tag "Core", Then only courses with that tag are listed.

### US-12 (P2) Manage tags
As a site admin, I want to rename, merge and delete tags so that the list stays clean.

Acceptance scenarios:
1. Given tags "Programing" (14 links) and "Programming" (30 links), When Karwan merges "Programing" into "Programming", Then all links move to "Programming" (duplicates on the same item collapsed), "Programing" is deleted, and the audit log records the merge.
2. Given he renames "Programing" to "programming", Then rename is refused with "A tag with this name already exists; use Merge". (Moodle: `core_tag_tag::update()` throws `namesalreadybeeingused`.)
3. Given a non-standard tag has no links, When the nightly cleanup runs, Then it is deleted; standard tags are kept.

## 4. Functional requirements

### 4.1 Areas and categories

- **FR-001** Custom fields MUST be defined per area: `course` (P1), `user` (P2), `content_item` (P3), `content_bank_item` (with 105). Each area has its own fields, categories and key namespace.
  - Moodle: one framework (`public/customfield/`) with handlers per area: `core_course\customfield\course_handler`, `core_cohort`, `core_group` (group and grouping), `qbank_customfields` (questions), `core_contentbank`, `core_reportbuilder`; user profile fields are a separate older system (`public/user/profile/`).
- **FR-002** Fields MUST belong to a category (name in 5 locales, position). A category MUST be deletable only when it has no fields (Kani differs: Moodle `handler::delete_category()` deletes the category with all its fields and data).
  - Moodle: `customfield_category` (`component`, `area`, `itemid`, `sortorder`); `handler::create_category()` generates a default name.
- **FR-003** Shared categories across areas are out of scope.
  - Moodle 5.x: `customfield_shared` and `moodle/customfield:configureshared`.

### 4.2 Field definition

- **FR-010** A field MUST have: `key` matching `^[a-z0-9_]{1,100}$`, unique per area; `label` (JSONB, 5 locales, English required, each 1 to 255 characters); optional `help` per locale (plain text, 500 characters); `type`; `required`; `unique`; `locked`; `visibility`; `config` (per type); `position`; `archived_at`.
  - Moodle: `field_config_form.php` requires name (max 1333) and shortname (max 100, `^[a-z0-9_]+$`, unique for the component-area-itemid via `api::is_shortname_unique()`); `configdata[required]`, `configdata[uniquevalues]`; course handler adds `configdata[locked]` and `configdata[visibility]`.
- **FR-011** Field types and their config MUST be:

| Type | Config | Stored in |
| --- | --- | --- |
| `text` | `max_length` (1 to 1000, default 255), `default`, `link_template` (optional, must contain `$$`, must start with `https://` or `http://`), `link_target` (`same_tab` or `new_tab`) | `text_value` |
| `textarea` | `default` (sanitised rich text) | `text_value` (sanitised HTML) |
| `checkbox` | `checked_by_default` | `bool_value` |
| `date` | `include_time`, `min`, `max` (min ≤ max) | `date_value` (date) or `datetime_value` (timestamptz) |
| `number` | `min`, `max`, `decimals` (0 to 5), `default`, `display_template` (must contain `{value}`, default `{value}`), `display_when_zero` (text or empty to hide) | `number_value` numeric(20,5) |
| `select` | options with stable ids (FR-020), `default_option_id` | `option_id` |

  - Moodle: `customfield_text` (`maxlength` 1 to 1333 default 1333, `displaysize`, `ispassword`, `link` with `$$`, `linktarget`), `customfield_textarea`, `customfield_checkbox` (`checkbydefault`; unique not allowed: `errorconfigunique`), `customfield_date` (`includetime`, `mindate`, `maxdate`, `mindateaftermax`), `customfield_number` (`minimumvalue`, `maximumvalue`, `decimalplaces`, `display` with `{value}`, `displaywhenzero`, providers such as `nofactivities`), `customfield_select` (`options` one per line, at least 2, `defaultvalue` must be in the list). Kani differs: no password type (never store secrets in a display field); no auto-calculated number providers.
- **FR-012** `unique` MUST NOT be allowed for `checkbox` and `textarea`; `locked` and `visibility` apply to every type.
- **FR-013** A field's type MUST NOT change after creation; key MUST NOT change once any value exists (it is used in imports, exports and the API).
- **FR-014** Visibility MUST be one of `everyone` (anyone who can view the owner), `staff` (holders of `course.view_hidden` in the course for course fields; holders of `members.view_identity` in a shared course for user fields), `self_and_staff` (user area only), `nobody` (site_admin and registrar in admin screens, reports and exports only). Default `everyone` for courses, `self_and_staff` for users.
  - Moodle course: `VISIBLETOALL = 2` (default), `VISIBLETOTEACHERS = 1` (`moodle/course:update`), `NOTVISIBLE = 0` (`course_handler::can_view()`). User: `PROFILE_VISIBLE_ALL = 2`, `PROFILE_VISIBLE_TEACHERS = 3` (`moodle/site:viewuseridentity`), `PROFILE_VISIBLE_PRIVATE = 1` (self and `moodle/user:viewalldetails`), `PROFILE_VISIBLE_NONE = 0` (`profile_field_base::is_visible()`).
- **FR-015** `locked` MUST make the value editable only by holders of `custom_fields.edit_locked` (site_admin, registrar); others see it read-only with "Set by the registrar".
  - Moodle: `course_handler::can_edit()` allows locked fields only with `moodle/course:changelockedcustomfields` (manager); at course creation in a category it uses `guess_if_creator_will_have_course_capability()`.
- **FR-016** `source` MUST be `manual` (default) or `sis`. `sis` fields MUST be read-only in every Kani form and written only by the SIS sync (005) using `sis_key`.
- **FR-017** Archived fields MUST be hidden from forms, cards, filters, reports and the API, and their values kept. Permanent delete MUST require typing the key and delete values in the same transaction.
  - Moodle: `handler::delete_field_configuration()` deletes the field and all its data immediately (no archive).
- **FR-018** Field changes that would invalidate stored values (lowering `max_length`, narrowing `min`/`max`, changing `decimals`) MUST be allowed only after a preview: "12 courses have values outside the new rule; they will be kept and flagged until edited". Flagged values show a warning to editors.

### 4.3 Select options

- **FR-020** Select options MUST be rows with stable ids, labels in 5 locales, position and `archived_at`. Values store the option id. Reordering or renaming options MUST NOT change stored values.
  - Moodle: `customfield_select` stores `intvalue` = the option's position in the text list (index 0 is the empty choice) (`field_controller::get_options()` returns `array_merge([''], $options)`; `export_value()` reads `$options[$value]`). Reordering, inserting or deleting a line silently changes every course's value. Kani differs (US-6).
- **FR-021** An option used by any value MUST NOT be deleted; it MAY be archived (FR-017 behaviour per option).
- **FR-022** At least 2 non-archived options MUST exist; the default option MUST be non-archived.

### 4.4 Values and validation

- **FR-030** Values MUST be validated in the owning form's Action (course settings, user profile), in the same transaction, with errors keyed by field: required (empty after trim; for checkbox, required means "must be ticked" and SHOULD be avoided, the admin form warns), max length (in characters, after trim), number range and decimals, date range, option id belongs to the field and is not archived (except the value already stored).
  - Moodle: `customfield_text\data_controller::instance_form_validation()` (`errormaxlength`), `customfield_number` (`minimumvalueerror`, `maximumvalueerror`), `customfield_date` (`errormindate`, `errormaxdate`), `customfield_select` required check (`err_required`, "Standard required rule does not work on select element").
- **FR-031** Unique values MUST be enforced by a database unique index on (field_id, value key), where the value key is the 030 `standard` normalisation plus case fold for text, and the plain value for numbers and dates; empty values are not checked.
  - Moodle: `data_controller::is_unique()` runs a `SELECT` before save (no constraint, race-prone; exact, case-sensitive comparison); user fields use `sql_compare_text(data, 255)`, comparing only the first 255 characters.
- **FR-032** When a field has a default and the owner has no stored value, display and filters MUST treat the owner as having the default, and the value MUST be written on the owner's next save.
  - Moodle: `handler::get_instance_fields_data($adddefaults = true)` returns defaults for missing records.
- **FR-033** Text values MUST be plain text (no HTML); `textarea` values MUST go through the 011 sanitiser; link templates MUST URL-encode the value when substituted.
  - Moodle: `customfield_text` link: `str_replace('$$', urlencode($value), $link)`.
- **FR-034** Required fields MUST NOT block automated creation (SIS sync, course copy, CSV upload): the default is used, else the owner is listed in "Missing required fields" for admins (US-2 scenario 5).
- **FR-035** User required self-editable fields MUST show a dismissible dashboard banner, not a login block (US-8 scenario 3).
  - Moodle: `profile_has_required_custom_fields_set()` is checked by `require_login()`, which redirects to the profile edit page.

### 4.5 Display, grouping and filters

- **FR-040** Course fields with visibility allowed for the viewer MUST show on the course card (fields with `show_on_card = true`, max 3 per card), the course About panel (all visible fields, grouped by category) and the staff catalogue table (columns chosen by the user from visible fields).
- **FR-041** Select, checkbox and date fields MAY be marked `dashboard_grouping`; the 052 "My courses" grouping menu MUST then offer one entry per value present in the user's courses plus "Not set"; the choice MUST be saved in the user's preferences.
  - Moodle: `block_myoverview` grouping `customfield` with preference `block_myoverview_user_grouping_customfieldvalue_preference`; `field_controller::supports_course_grouping()` and `course_grouping_format_values()` (select overrides them); `course_filter_courses_by_customfield()` in `public/course/lib.php`.
- **FR-042** The staff catalogue (010) and course reports (062) MUST support filters by select (one or more options), checkbox (yes, no, not set), date (range), number (range) and text (contains, after normalisation).
- **FR-043** Number display MUST apply `display_template` with the value formatted to `decimals` places using Western digits; `0` shows `display_when_zero` or nothing when it is empty.

### 4.6 Reports, exports and API

- **FR-050** The 062 framework MUST let report definitions add custom field columns and filters for the course area (and user area in reports with student rows), respecting FR-014 visibility for the viewer, including in Excel export.
  - Moodle: report builder entities expose custom fields (`core_reportbuilder\local\helpers\custom_fields`, `user_profile_fields`).
- **FR-051** Grade export (041) MAY include user custom fields chosen by the registrar (default none).
  - Moodle: `grade_export_userprofilefields` site setting.
- **FR-052** The CSV course upload (005) MUST accept columns `customfield_{key}` (select by option label in any locale or option id); the CSV user upload accepts `profile_field_{key}`.
  - Moodle: `tool_uploadcourse` columns `customfield_{shortname}`; `tool_uploaduser` `profile_field_{shortname}`.

### 4.7 Tags: model and normalisation

- **FR-060** Tags MUST be site-wide records (one collection) with `name` (display, first spelling kept), `name_key` (normalised) unique, `is_standard`, optional `description` per locale, and timestamps. Question tags stay bank-scoped in 030 and are not merged with these.
  - Moodle: `tag` (`tagcollid`, `name` lower case, `rawname`, `isstandard`, `flag`), unique (`tagcollid`, `name`); collections per area (`tag_coll`), areas (`tag_area`).
- **FR-061** `name_key` MUST be computed as: remove control characters and `<`, `>`, backtick; trim; collapse whitespace; apply 030 section 5.2 `standard` normalisation (Arabic and Kurdish letter forms, digits, invisible characters); Unicode case fold. Names MUST be 1 to 50 characters after cleaning; commas separate tags in input and are never part of a name.
  - Moodle: `clean_param_value_tag()` (`[[:cntrl:]]|[<>`]` removed, whitespace collapsed, cut to `TAG_MAX_LENGTH = 255`) then `core_text::strtolower()` in `core_tag_tag::normalize()`. Kani differs: lower-casing alone treats "كتيب" and "کتێب"-style spelling variants as different tags; 50 characters matches 030.
- **FR-062** Taggable owners in this spec: courses, content items, book chapters (with 113), content bank items (with 105). Each owner type MUST have its own link table with real foreign keys and `ON DELETE CASCADE`.
  - Moodle: one polymorphic `tag_instance` (`component`, `itemtype`, `itemid`, `contextid`) with no foreign keys; `tag_cron_task::cleanup()` finds orphans by joining `{$itemtype}` table names at runtime.
- **FR-063** Each owner MUST have at most 10 tags; tag order MUST be kept (position).
  - Moodle: `tag_instance.ordering` set by `set_item_tags()`.
- **FR-064** Setting an owner's tags MUST be one Action (`SyncTags`) that creates missing tags (subject to FR-070), removes unrequested links, keeps order, and fires one event with added and removed names.
  - Moodle: `core_tag_tag::set_item_tags()` and `create_if_missing()`.

### 4.8 Tag modes and standard tags

- **FR-070** Each tag area (course, content_item, book_chapter, content_bank_item) MUST have a mode: `free` (standard suggested first, new tags allowed), `standard_only`, `off`. Default: `free` for course and content items. The mode MUST be enforced in the Action, not only in the form.
  - Moodle: `core_tag_area::get_showstandard()` with `BOTH_STANDARD_AND_NOT = 0`, `STANDARD_ONLY = 1`, `HIDE_STANDARD = 2`; enforced in `lib/form/tags.php` attributes only.
- **FR-071** With mode `off`, tag fields and tag lists MUST be hidden for that area; links are kept.
  - Moodle: `core_tag_tag::is_enabled()`; `set_item_tags()` does nothing when the area is disabled (except deletes).
- **FR-072** Only `tags.manage` holders MAY create or edit standard tags and their descriptions.
  - Moodle: `moodle/tag:manage` (manager), `moodle/tag:edit` (manager).

### 4.9 Tag pages and search

- **FR-080** `/tags/{name_key}` MUST list owners carrying the tag, grouped by type, filtered to what the viewer can see (010 visibility, 013 availability for students), 20 per group with "More".
  - Moodle: `tag/index.php` with per-area callbacks (`mod_book_get_tagged_chapters()`, `course_get_tagged_courses()`), `exclusivemode`, `fromctx`, `ctx`, `rec` parameters.
- **FR-081** The staff catalogue and course search MUST filter by one or more tags (AND); content item search (when available) MUST support a tag filter.
- **FR-082** Tag clouds, related tags, tag correlations, "interests" on user profiles and flagging inappropriate tags MUST NOT be implemented (students cannot create tags in Kani, so flags have no use).
  - Moodle: `tag_correlation` computed by `tag_cron_task::compute_correlations()` (min 2), `tag_instance` on users (interests), `moodle/tag:flag` (user).

### 4.10 Tag management

- **FR-090** Administration > Tags MUST list tags with name, standard, links count per area, created date; search; bulk "make standard", "make non-standard", delete.
- **FR-091** Rename MUST be refused when the new `name_key` exists; Merge MUST move all links of the source tags to the target in one transaction, drop duplicate links, then delete the sources.
  - Moodle: `core_tag_tag::update()` refuses (`namesalreadybeeingused`); `combine_tags()` merges.
- **FR-092** A nightly job (03:00 university time) MUST delete non-standard tags with no links.
  - Moodle: `tag_cron_task` (hour 3, random minute) → `core_tag_collection::cleanup_unused_tags()` (`isstandard = 0` and no instance).
- **FR-093** Course copy (012) MUST copy course and content item tags; course reset MUST NOT remove tags unless "Remove tags" is ticked.
  - Moodle: `book_reset_userdata()` and other reset options "Remove all ... tags".

## 5. Business rules and calculations

### 5.1 Effective value for display

```
value(owner, field) =
    stored value if a row exists and is non-empty
    else field.default (text, textarea, checkbox, number, select)
    else empty
display only if field not archived and viewer_can_see(field.visibility, owner)
```

### 5.2 Visibility check

| Visibility | Course field | User field (viewer V, user U) |
| --- | --- | --- |
| everyone | anyone who can view the course | anyone who can see U's profile |
| staff | `course.view_hidden` in that course | V has `members.view_identity` in a course shared with U, or `users.view` over U |
| self_and_staff | n/a | V = U, or staff as above |
| nobody | site_admin, registrar (admin, reports, exports) | site_admin, registrar |

### 5.3 Value keys for uniqueness

| Type | value_key |
| --- | --- |
| text | casefold(normalise_standard(trim(value))) |
| number | value rounded to field decimals, as text |
| date | ISO date or UTC timestamp |
| select | option id (unique select is allowed but rare) |

### 5.4 Tag normalisation example

| Input | Cleaned name | name_key |
| --- | --- | --- |
| "  Python   3 " | "Python 3" | "python 3" |
| "كتيب" | "كتيب" | "کتیب" (after yeh and kaf folding) |
| "Data<b>" | "Datab" | "datab" |
| "C++, Java" | two tags "C++" and "Java" | "c++", "java" |

### 5.5 Limits and defaults

| Item | Value |
| --- | --- |
| Fields per area | 50 (non-archived) |
| Options per select | 100 |
| Key | `^[a-z0-9_]{1,100}$` |
| Label | 1 to 255 characters per locale |
| Text max length | 1 to 1000 (default 255) |
| Number | numeric(20,5), decimals 0 to 5 |
| Fields on a card | 3 |
| Tags per owner | 10 |
| Tag length | 1 to 50 characters |
| Unused tag cleanup | daily 03:00 |

## 6. Permissions

New abilities for 002: `custom_fields.configure`, `custom_fields.edit_locked`, `custom_fields.view_restricted` (see `nobody` fields in reports and exports), `tags.manage`.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit, order, archive, delete fields, categories and options | site_admin | site |
| Edit unlocked course field values (`course.edit_settings`) | site_admin, registrar, org_manager, teacher | site / org unit / course |
| Edit locked course field values | site_admin, registrar | site |
| Edit unlocked user field values of others | site_admin, registrar, org_manager (subtree, as 001 `users.manage`) | site / org unit |
| Edit own self-editable user field values | the user | own |
| Edit `sis` source values | nobody (SIS sync only) | n/a |
| See `nobody` fields | site_admin, registrar | site |
| Tag a course | holders of `course.edit_settings` for that course | course |
| Tag content items and chapters | holders of `course.edit_content` | course |
| Create standard tags, rename, merge, delete tags, set tag modes | site_admin | site |
| View tag pages | any signed-in user (results filtered) | own visibility |

Moodle: `moodle/course:configurecustomfields` (RISK_SPAM, manager), `moodle/course:changelockedcustomfields` (RISK_SPAM, manager), similar pairs for cohort, group, contentbank, reportbuilder; `moodle/customfield:configureshared`; `moodle/user:update` and `moodle/user:editownprofile` for profile fields; `moodle/tag:manage`, `moodle/tag:edit` (manager), `moodle/tag:flag` (user), `moodle/tag:editblocks` (teacher, editingteacher, manager).

## 7. Data model

PostgreSQL, one database per university, no `university_id`. Query Builders: `CustomFieldQuery` (`forArea`, `active`, `visibleTo(User, owner)`), `CourseQuery::whereCustomField(key, op, value)`, `TagQuery` (`byKey`, `unused`, `standard`).

Design choice: typed value tables per area with real FKs (not one polymorphic EAV table and not a JSONB column on the owner). Reasons: real FKs and `ON DELETE CASCADE`; database-enforced uniqueness; typed indexes for filters; per-area tables stay small. JSONB on `courses` was considered: simpler reads, but no FK to options, no unique constraint and weaker typed filtering.

### 7.1 `custom_field_categories`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| area | text NOT NULL | CHECK IN ('course','user','content_item','content_bank_item') |
| name | jsonb NOT NULL | per-locale; `en` required (CHECK name ? 'en') |
| position | integer NOT NULL | UNIQUE (area, position) DEFERRABLE INITIALLY DEFERRED |
| created_at, updated_at | timestamptz NOT NULL | |

### 7.2 `custom_fields`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| area | text NOT NULL | same CHECK as categories |
| category_id | bigint NOT NULL FK custom_field_categories(id) ON DELETE RESTRICT | |
| key | text NOT NULL | CHECK (key ~ '^[a-z0-9_]{1,100}$') |
| label | jsonb NOT NULL | CHECK (label ? 'en') |
| help | jsonb NULL | |
| type | text NOT NULL | CHECK IN ('text','textarea','checkbox','date','number','select') |
| is_required | boolean NOT NULL DEFAULT false | |
| is_unique | boolean NOT NULL DEFAULT false | CHECK (NOT is_unique OR type NOT IN ('checkbox','textarea')) |
| is_locked | boolean NOT NULL DEFAULT false | |
| visibility | text NOT NULL | CHECK IN ('everyone','staff','self_and_staff','nobody'); CHECK (visibility <> 'self_and_staff' OR area = 'user') |
| self_editable | boolean NOT NULL DEFAULT false | user area only |
| source | text NOT NULL DEFAULT 'manual' | CHECK IN ('manual','sis') |
| sis_key | text NULL | CHECK ((source = 'sis') = (sis_key IS NOT NULL)) |
| show_on_card | boolean NOT NULL DEFAULT false | course area |
| dashboard_grouping | boolean NOT NULL DEFAULT false | CHECK (NOT dashboard_grouping OR type IN ('select','checkbox','date')) |
| config | jsonb NOT NULL DEFAULT '{}' | per-type settings (FR-011), validated by a laravel-data DTO per type; JSONB justified: shape differs per type |
| position | integer NOT NULL | within category |
| archived_at | timestamptz NULL | |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Constraints: UNIQUE (area, key); UNIQUE (category_id, position) DEFERRABLE INITIALLY DEFERRED; UNIQUE (id, area) (target for value tables); UNIQUE (id, type).

### 7.3 `custom_field_options`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| field_id | bigint NOT NULL | |
| field_type | text NOT NULL DEFAULT 'select' | CHECK (field_type = 'select'); FK (field_id, field_type) → custom_fields(id, type) ON DELETE CASCADE |
| label | jsonb NOT NULL | CHECK (label ? 'en') |
| position | integer NOT NULL | UNIQUE (field_id, position) DEFERRABLE INITIALLY DEFERRED |
| archived_at | timestamptz NULL | |

Constraint: UNIQUE (id, field_id) (target for value rows).

### 7.4 `course_custom_values`

| Column | Type | Notes |
| --- | --- | --- |
| course_id | bigint NOT NULL FK courses(id) ON DELETE CASCADE | |
| field_id | bigint NOT NULL | |
| field_area | text NOT NULL DEFAULT 'course' | CHECK (field_area = 'course'); FK (field_id, field_area) → custom_fields(id, area) ON DELETE CASCADE |
| text_value | text NULL | |
| number_value | numeric(20,5) NULL | |
| bool_value | boolean NULL | |
| date_value | date NULL | |
| datetime_value | timestamptz NULL | |
| option_id | bigint NULL | FK (option_id, field_id) → custom_field_options(id, field_id) ON DELETE RESTRICT |
| value_key | text NULL | FR-031; set only when the field is unique |
| out_of_rule | boolean NOT NULL DEFAULT false | FR-018 |
| updated_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| updated_at | timestamptz NOT NULL | |

PK (course_id, field_id). Constraints: CHECK (num_nonnulls(text_value, number_value, bool_value, date_value, datetime_value, option_id) <= 1). Indexes: UNIQUE (field_id, value_key) WHERE value_key IS NOT NULL; (field_id, option_id) WHERE option_id IS NOT NULL; (field_id, number_value) WHERE number_value IS NOT NULL; (field_id, date_value) WHERE date_value IS NOT NULL; trigram GIN on `text_value`.

### 7.5 `user_custom_values`

Same shape as 7.4 with `user_id bigint NOT NULL FK users(id) ON DELETE CASCADE`, `field_area = 'user'`, PK (user_id, field_id). Anonymising an account (001) deletes its rows for fields not marked `keep_on_anonymise` (config flag; default not kept).

Moodle: `user_info_data` (`userid`, `fieldid`, `data` text) unique (`userid`, `fieldid`); `customfield_data` with `intvalue`, `decvalue`, `shortcharvalue`, `charvalue`, `value`, and unique (`instanceid`, `fieldid`, `component`, `area`, `itemid`).

### 7.6 `content_item_custom_values` (P3)

Same shape with `content_item_id bigint NOT NULL FK content_items(id) ON DELETE CASCADE`.

### 7.7 `tags`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| name | text NOT NULL | CHECK (char_length(name) BETWEEN 1 AND 50 AND name !~ '[,<>`]') |
| name_key | text NOT NULL UNIQUE | FR-061 |
| is_standard | boolean NOT NULL DEFAULT false | |
| description | jsonb NULL | per-locale plain text |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Index: (is_standard) WHERE is_standard; trigram GIN on `name_key` for suggestions.

### 7.8 Link tables

| Table | Columns | Keys |
| --- | --- | --- |
| `course_tags` | course_id FK courses ON DELETE CASCADE, tag_id FK tags ON DELETE CASCADE, position smallint NOT NULL, created_by FK users ON DELETE SET NULL, created_at | PK (course_id, tag_id); UNIQUE (course_id, position) DEFERRABLE; index (tag_id) |
| `content_item_tags` | content_item_id FK content_items ON DELETE CASCADE, tag_id, position, created_by, created_at | PK (content_item_id, tag_id); index (tag_id) |
| `book_chapter_tags` (with 113) | book_chapter_id FK book_chapters ON DELETE CASCADE, tag_id, position | PK (book_chapter_id, tag_id); index (tag_id) |
| `content_bank_item_tags` (with 105) | content_bank_item_id FK content_bank_items ON DELETE CASCADE, tag_id, position | PK; index (tag_id) |

The 10-per-owner limit is enforced in `SyncTags` and by CHECK (position BETWEEN 0 AND 9).

### 7.9 `tag_area_settings`

| Column | Type | Notes |
| --- | --- | --- |
| area | text PK | CHECK IN ('course','content_item','book_chapter','content_bank_item') |
| mode | text NOT NULL DEFAULT 'free' | CHECK IN ('free','standard_only','off') |
| updated_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| updated_at | timestamptz NOT NULL | |

### 7.10 Laravel structure

- Actions: `CreateCustomField`, `UpdateCustomField` (with rule-change preview), `ArchiveCustomField`, `DeleteCustomField`, `ReorderCustomFields`, `SaveSelectOptions`, `SaveCustomValues` (called from `UpdateCourseSettings`, `UpdateUserProfile`, SIS sync, CSV upload), `SyncTags`, `MergeTags`, `RenameTag`, `DeleteTags`, `SetTagAreaMode`, `CleanupUnusedTags` (job).
- DTOs: `CustomFieldData`, one config DTO per type (`TextFieldConfig`, `NumberFieldConfig`, ...), `CustomValueData`, `CustomValuesInput` (map key → raw value), `TagListData`.
- A `CustomFieldTypeHandler` interface per type: `validate`, `normalise`, `valueKey`, `display(locale)`, `filterOperators`, `toExcel`.
- Cache: field definitions per area in Redis `cf:{area}:v{definitions_version}` (bumped by every definition Action); no static properties.

## 8. Events, notifications and audit

| Domain event | Fired by | Notification | Audit (060) |
| --- | --- | --- | --- |
| `CustomFieldCreated` / `Updated` / `Archived` / `Restored` / `Deleted` | field Actions | none | `custom_field.created` etc. (key, area, changed config; delete with value count) |
| `CustomFieldOptionsChanged` | SaveSelectOptions | none | `custom_field.options_changed` (added, renamed, archived, deleted) |
| `CourseCustomValuesChanged` | SaveCustomValues | none | inside `course.updated` with field keys and old/new values (textarea as "(updated)") |
| `UserCustomValuesChanged` | SaveCustomValues | none | inside `user.updated` (values of `nobody` or private fields logged as "(changed)") |
| `TagsSynced` | SyncTags | none | not audited for content items (volume); `course.updated` lists added and removed course tags |
| `TagMerged` / `TagRenamed` / `TagsDeleted` / `TagAreaModeChanged` | tag Actions | none | `tag.merged`, `tag.renamed`, `tag.deleted`, `tag.area_mode_changed` |
| `UnusedTagsCleaned` | CleanupUnusedTags | none | job log only (count) |

Moodle events: `\core_customfield\event\category_created/updated/deleted`, `field_created/updated/deleted`, `shared_category_usage_enabled/disabled`; `\core\event\user_info_field_created/updated/deleted`, `user_info_category_*`; `\core\event\tag_created`, `tag_updated`, `tag_deleted`, `tag_added`, `tag_removed`, `tag_flagged`, `tag_unflagged`, `tag_collection_*`, `tag_area_updated`. Moodle sends no messages for these.

## 9. Interface notes

- **Admin field builder:** one page per area with categories as cards and fields as draggable rows (type icon, label, key, flags: Required, Unique, Locked, visibility chip, SIS chip). "Add field" opens a side panel with type-specific settings and the 5 label inputs (English required, others with "Use English" placeholder). Option editor for select: rows with drag handles, label per locale, archive and delete buttons with usage counts.
- **Course settings form:** custom fields grouped by category after the core settings; locked and SIS fields read-only with the reason; errors inline.
- **Course card:** up to 3 fields as "Label: value" lines under the course name (Modern) or in the info row (Classic).
- **About panel:** a definition list per category.
- **Dashboard grouping:** the 052 grouping menu gains "By {field label}" entries.
- **Tags input:** chips with autocomplete (standard first, then most used), Enter or comma to add, Backspace to remove; RTL chips flow from the right; a counter "7/10".
- **Tag page:** title "#{name}", tabs Courses / Content, cards with course code and section.
- **Admin tags:** table with checkbox bulk actions; Merge opens a dialog to pick the target tag.
- All dates and numbers in Western digits; date fields use the user's time zone for `include_time` fields; plain dates are time-zone free.
- Strings in 5 locales: `custom_fields.*`, `tags.*` (for example `tags.limit` "Up to 10 tags per item", `tags.standard_only` "Only standard tags are allowed here").

## 10. Performance and Octane notes

- Course card list (dashboard, catalogue): one extra query `SELECT ... FROM course_custom_values WHERE course_id = ANY(?) AND field_id = ANY(card fields)`, plus field definitions from Redis; budget +1 query per page, never per card.
- Grouping and filters use the typed partial indexes; filtering 5,000 courses by one option stays under 20 ms.
- Tags on course page and cards: one query per page for all owners (`WHERE course_id = ANY(?)`), joined to `tags`.
- Tag autocomplete: trigram index on `name_key`, limit 10, debounce 200 ms on the client.
- Report columns: custom field columns are added as LEFT JOINs per selected field (max 10 custom columns per report).
- `CleanupUnusedTags` runs on the `default` queue with `NOT EXISTS` across the 4 link tables, in batches of 1,000.
- Octane: field definitions and tag area modes cached in Redis with version keys, read per request; no static arrays.

## 11. Edge cases

- Field archived while a course form is open: saving ignores the archived field's input and succeeds; no error.
- Option archived while selected in an open form: the stored value is kept; selecting it newly is refused.
- Required field added after 2,000 courses exist: existing courses are not invalid; editors see "Delivery mode is required" the next time they save; the admin list "Missing required fields" shows the count.
- Unique field enabled on a field that already has duplicates: refused with "12 duplicate values exist; fix them first" and a downloadable list.
- Course copy (012): custom values are copied except unique fields (left empty, listed in the copy report) and SIS-sourced fields (left for the next sync).
- SIS sends an option label that does not exist: the sync row is reported as a warning and the value left unchanged (no auto-create).
- User anonymised (001): private user field values deleted; tags created by them keep `created_by = NULL`.
- Tag merged while a teacher is editing tags: their save uses names, so the merged name resolves to the target tag by `name_key`.
- Tag area set to `standard_only` while items have free tags: existing free tags stay visible and are kept, but cannot be added again once removed.
- Two teachers add the same new tag at once: `INSERT ... ON CONFLICT (name_key) DO NOTHING RETURNING` then select, so both get the same tag id.
- Mixed-direction tag text (Latin and Arabic): stored as typed; displayed with `dir="auto"` per chip.

## 12. Out of scope for this spec

| Item | Where |
| --- | --- |
| Custom fields on groups, groupings, cohorts, questions, reports | Not planned (030 question custom fields later if requested) |
| Shared categories across areas | Not planned |
| Auto-calculated number fields (Moodle providers such as number of activities) | Not planned |
| Password-type text fields | Never |
| Multi-select fields | Later if requested |
| Social profile fields (Moodle `profilefield_social`) | Not planned |
| Self-signup with profile fields | Not in Kani (accounts come from SIS or admins) |
| Availability rules by user field (Moodle `availability_profile`) | Later (013 extension) |
| Tag collections, tag clouds, related tags, correlations, user interests, flags | Not planned |
| Report builder with arbitrary custom field reports | Later report builder spec |

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `customfield_category` / `customfield_field` (`component = 'core_course'`, `area = 'course'`) | `custom_field_categories` / `custom_fields` (area `course`); `shortname` → `key` (lower-cased, invalid characters replaced by `_`, collisions suffixed `_2` with a report line); `name` → `label.en` (and other locales if the name uses Moodle multilang spans); `configdata` mapped per type; `ispassword` text fields skipped with a warning; number fields with a provider skipped |
| `customfield_field` select `options` (text lines) | `custom_field_options` in line order |
| `customfield_data` (`instanceid` = course id) | `course_custom_values`; select `intvalue` N → the N-th option line (1-based) at export time; checkbox `intvalue` → `bool_value`; date `intvalue` (Unix time, source site time zone) → `date_value` or `datetime_value`; number `decvalue` → `number_value`; text `charvalue` / textarea `value` (sanitised) → `text_value` |
| `user_info_category` / `user_info_field` (`datatype` text, textarea, checkbox, datetime, menu) | `custom_field_categories` / `custom_fields` (area `user`); `visible` 2 → `everyone`, 3 → `staff`, 1 → `self_and_staff`, 0 → `nobody`; `forceunique` → `is_unique`; `locked` → `is_locked`; `required` kept; `signup` dropped; menu `param1` lines → options; `social` skipped |
| `user_info_data.data` | `user_custom_values` (menu stores the label text in Moodle, matched to the option by label) |
| `tag` + `tag_instance` (`component = 'core'`, `itemtype = 'course'`) | `tags` (`rawname` → `name`, re-normalised; collisions merge) + `course_tags` |
| `tag_instance` (`itemtype = 'course_modules'`) | `content_item_tags` |
| `tag_instance` (`mod_book`, `book_chapters`) | `book_chapter_tags` (with 113) |
| `tag_instance` (`core_question`, `question`) | 030 `question_tags` of the target bank (031 import) |
| `tag_instance` (`core`, `user`) interests, blog tags | dropped |
| `tag.isstandard` | `is_standard`; `tag_area.showstandard` 0/1/2 → `free` / `standard_only` / `free` with suggestions hidden (treated as `free`) |
| `.mbz` course backup custom fields (`course/customfields`) | course values matched by `shortname` and `type`, as Moodle `course_handler::restore_instance_data_from_backup()` does; unknown fields reported |

## 14. Open questions

1. Q1: Which course attributes does each pilot university need that the SIS does not provide? These decide whether custom fields are needed at all, or whether real columns on `courses` (like `term_id`, `sis_code`) are better (features/02 recommends real columns for SIS fields).
2. Q2: Should org_managers be able to define fields for their own unit (for example a college-only field)? Guess: no; site-wide only, keeps reports consistent.
3. Q3: Should course tags be visible to students at all, or staff-only by default? Guess: visible (Moodle shows them); a tag area setting `visible_to_students` could be added.
4. Q4: Is 10 tags per course enough? It matches 030 for questions.
5. Q5: For user fields from SIS (study mode, stage, shift), should they be real columns on `users` instead (they drive groups and reports)? Guess: real columns for anything used in rules; custom fields only for display.

## Changes needed in v1 specs

- 002: add abilities `custom_fields.configure`, `custom_fields.edit_locked`, `custom_fields.view_restricted`, `tags.manage` to the enum and default map (section 6).
- 010: course settings form includes custom fields (validation in `UpdateCourseSettings` via `SaveCustomValues`); staff catalogue gains custom field columns and filters and tag filters; course About panel; 010 section 12 "Course custom fields, tags" moves to this spec.
- 011: content item form includes tags (and custom fields in P3); `ContentTypeHandler::copyInto` copies tags.
- 001: profile page shows user custom fields per visibility; profile edit validates them; anonymisation deletes private values.
- 005: SIS mapping can target custom fields with `source = 'sis'` by `sis_key`; CSV upload accepts `customfield_{key}` and `profile_field_{key}` columns; required fields never fail a sync row (FR-034).
- 012: copy course custom values (FR edge case rules) and tags.
- 030: expose the section 5.2 normaliser as a shared service (`TextNormaliser::standard()`) so 115 tags use the same rules; question tags stay in 030.
- 052: "My courses" grouping menu accepts custom field groupings (FR-041).
- 062: report framework supports custom field columns and filters (FR-050); R4 may group by a course field.
- 060: add the audit actions in section 8.
- 061: Administration area gains "Custom fields" (per area) and "Tags" pages.
