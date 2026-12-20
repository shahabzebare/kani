# 02. Database: courses, sections, content, completion, access rules, files

## In short

- About 60 tables in this area. The heart is 4 core tables: `course`, `course_sections`, `course_modules`, `modules`, plus one table per content type (`page`, `resource`, `folder`, `url`, `label`...).
- Moodle links them mostly by convention, not constraints: `course_modules` points to its content row through `module` (type id) + `instance` (row id in a table chosen at runtime), and the order of items in a section lives in a **comma-separated text column** (`course_sections.sequence`).
- Files use one big polymorphic table (`files`) keyed by context + component + file area + item id, with content stored once by SHA-1.
- Access rules are a JSON tree in a text column; completion is a handful of integer state codes.
- Kani should replace this with real foreign keys: `courses > course_sections > content_items` with an integer `position` per section, one detail table per content type sharing the content item's id, typed file ownership, and plain columns for v1 access rules.

Source: `public/lib/db/install.xml` and plugin `db/install.xml` files in Moodle 5.3.2. "Declared FK" below means a `<KEY TYPE="foreign">` exists in install.xml. Note that even declared keys are **not** created as database constraints by Moodle's installer; they are documentation only.

---

## 1. Tables by sub-area

### 1.1 Course structure

| Table | Purpose | Key columns |
| --- | --- | --- |
| `course_categories` | Category tree | `parent` (self), `path` ("/1/4/9" materialised path), `depth`, `sortorder`, `coursecount` (denormalised), `visible`, `visibleold`, `idnumber` |
| `course` | One row per course; row id 1 is the site front page | `category`, `fullname`, `shortname`, `idnumber`, `format` (plugin name), `startdate`, `enddate`, `visible`, `enablecompletion`, `cacherev` (modinfo cache version), `marker` (highlighted section number), `groupmode`, `lang`, `theme`, `maxbytes`, `originalcourseid` (copy source), `deletioninprogress` |
| `course_sections` | Sections of a course | `course`, `section` (position number, 0 = General), `name`, `summary`, `sequence` (comma-separated `course_modules.id` list), `visible`, `availability` (JSON text), `component` + `itemid` (owner of a delegated section, e.g. `mod_subsection` + `subsection.id`) |
| `course_modules` | One row per activity/resource placed in a course | `course`, `module` (FK to `modules`), `instance` (id in the plugin's own table), `section` (= `course_sections.id`, not the number), `visible`, `visibleoncoursepage`, `visibleold`, `indent`, `idnumber`, `groupmode`, `groupingid`, `completion`, `completionview`, `completionexpected`, `completionpassgrade`, `completiongradeitemnumber`, `availability` (JSON text), `showdescription`, `deletioninprogress`, `downloadcontent`, `lang`, `enableaitools`, `enabledaiactions` |
| `modules` | Installed activity types | `name` ("page", "assign", "quiz"...), `visible` |
| `course_format_options` | Key/value options per course or per section for the format | `courseid`, `format`, `sectionid` (0 = course-level), `name`, `value` |
| `course_request` | Pending course requests | `fullname`, `shortname`, `category`, `reason`, `requester` |
| `course_published` | Legacy hub publishing | `courseid`, `huburl` |
| `context` | Universal permission scope; one row per system/category/course/module/block/user | `contextlevel` (10 system, 30 user, 40 category, 50 course, 70 module, 80 block), `instanceid` (id in the matching table), `path` ("/1/3/45/120"), `depth`, `locked` |
| `backup_courses` | Automated backup status per course | `courseid`, `laststatus`, `nextstarttime` |
| `tool_recyclebin_course` | Deleted activities waiting for restore | `courseid`, `section`, `module`, `name` (backup file stored in `files`) |
| `tool_recyclebin_category` | Deleted courses waiting for restore | `categoryid`, `shortname`, `fullname` |

### 1.2 Content type tables (one row per instance)

All have `course` (redundant copy of `course_modules.course`), `name`, `intro` + `introformat`, `timemodified`. Format columns (`*format`) say whether text is HTML, Markdown, plain or Moodle auto-format.

| Table | Purpose | Type-specific columns |
| --- | --- | --- |
| `page` | Page | `content`, `contentformat`, `display`, `displayoptions` (PHP-serialized array), `revision`, `legacyfiles` |
| `resource` | File | `display`, `displayoptions` (serialized), `filterfiles`, `revision`, `tobemigrated`, `legacyfiles` (file itself is in `files`, component `mod_resource`, area `content`) |
| `resource_old` | Backup of Moodle 1.9 resources | never cleaned |
| `folder` | Folder | `display` (page / inline), `showexpanded`, `showdownloadfolder`, `forcedownload`, `revision` |
| `url` | URL | `externalurl`, `display`, `displayoptions` (serialized), `parameters` (serialized) |
| `label` | Text and media area | only `intro` |
| `book` | Book | `numbering`, `navstyle`, `customtitles`, `revision` |
| `book_chapters` | Chapters | `bookid`, `pagenum`, `subchapter` (0/1), `title`, `content`, `hidden`, `importsrc` |
| `imscp` | IMS content package | `revision`, `keepold`, `structure` (serialized TOC) |
| `subsection` | Subsection activity; owns a delegated section | `course`, `name` |

### 1.3 Completion

| Table | Purpose | Key columns |
| --- | --- | --- |
| `course_modules_completion` | Per user per activity state | `coursemoduleid`, `userid`, `completionstate` (0 incomplete, 1 complete, 2 pass, 3 fail, 4 fail-hidden), `overrideby` |
| `course_modules_viewed` | "Has viewed" flag (split out of the completion table in Moodle 4.x) | `coursemoduleid`, `userid` |
| `course_completion_defaults` | Default completion settings per activity type per course | `course`, `module`, `completion`, `completionview`, `completionusegrade`, `completionpassgrade`, `customrules` (JSON) |
| `course_completion_criteria` | Course completion rules | `course`, `criteriatype` (1 self, 2 date, 3 unenrol, 4 activity, 5 duration, 6 grade, 7 role, 8 course), `module` (name string), `moduleinstance` (cm id), `courseinstance`, `enrolperiod`, `timeend`, `gradepass`, `role` |
| `course_completion_aggr_methd` | ALL/ANY per criteria type | `course`, `criteriatype`, `method` |
| `course_completion_crit_compl` | Per user per criterion completion | `userid`, `course`, `criteriaid`, `gradefinal`, `timecompleted` |
| `course_completions` | Per user course completion | `userid`, `course`, `timeenrolled`, `timestarted`, `timecompleted`, `reaggregate` |

### 1.4 Files and repositories

| Table | Purpose | Key columns |
| --- | --- | --- |
| `files` | Every stored file and every directory entry | `contenthash` (SHA-1 of bytes; path on disk), `pathnamehash` (SHA-1 of "/contextid/component/filearea/itemid/filepath/filename", unique), `contextid`, `component`, `filearea`, `itemid`, `filepath`, `filename` ("." for directories), `userid`, `filesize`, `mimetype`, `status`, `source` (serialized), `author`, `license` (shortname, not id), `sortorder` (main file = 1), `referencefileid` |
| `files_reference` | Alias to a file in a repository | `repositoryid`, `reference` (opaque text), `referencehash`, `lastsync` |
| `file_conversion` | Format conversions | `sourcefileid`, `destfileid`, `targetformat`, `converter`, `status` |
| `infected_files` | Antivirus quarantine log | `filename`, `quarantinedfile`, `userid`, `reason` |
| `license` | Licence list | `shortname`, `fullname`, `enabled`, `sortorder` |
| `repository` | Enabled repository types | `type`, `visible`, `sortorder` |
| `repository_instances` | Configured repository accounts/instances | `typeid` (implied FK to `repository`), `contextid`, `userid`, `username`, `password` |
| `repository_instance_config` | Key/value config per instance | `instanceid`, `name`, `value` |
| `repository_onedrive_access` | Temporary OneDrive permission grants | `permissionid`, `itemid` |
| `tiny_autosave` | Editor autosave drafts | `elementid`, `contextid`, `pagehash`, `userid`, `drafttext`, `draftid` |

### 1.5 Content bank and H5P (not v1)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `contentbank_content` | Item in a content bank | `contextid`, `contenttype` ("contenttype_h5p"), `instanceid`, `visibility`, `configdata` |
| `h5p` | Deployed H5P content, linked to its file by hash | `pathnamehash`, `contenthash`, `jsoncontent`, `mainlibraryid`, `filtered` |
| `h5p_libraries`, `h5p_library_dependencies`, `h5p_contents_libraries`, `h5p_libraries_cachedassets` | H5P library registry and dependency graph | `machinename` + versions, `semantics` (JSON) |

### 1.6 Tags, custom fields, favourites, filters, dashboard

| Table | Purpose | Key columns |
| --- | --- | --- |
| `tag_coll` | Tag collections | `name`, `isdefault`, `searchable` |
| `tag` | Tags | `tagcollid`, `name` (lower), `rawname`, `isstandard`, `flag` |
| `tag_area` | Which item types can be tagged | `component`, `itemtype`, `tagcollid`, `callback` |
| `tag_instance` | Tag applied to an item (polymorphic) | `tagid`, `component`, `itemtype`, `itemid`, `contextid`, `tiuserid`, `ordering` |
| `tag_correlation` | Cache of related tags | `tagid`, `correlatedtags` (comma-separated ids) |
| `customfield_category` | Field groups per area | `component`, `area`, `itemid`, `contextid`, `shared` |
| `customfield_field` | Field definitions | `categoryid`, `shortname`, `type`, `configdata` (JSON) |
| `customfield_data` | Values (polymorphic, EAV) | `fieldid`, `instanceid` (course id for course fields), `intvalue`, `decvalue`, `shortcharvalue`, `charvalue`, `value`, `contextid`, `component`, `area`, `itemid` |
| `customfield_shared` | Shared category used by several areas (new in 5.x) | `categoryid`, `component`, `area`, `itemid` |
| `favourite` | Starred anything (courses, activity chooser items, conversations) | `component`, `itemtype`, `itemid`, `contextid`, `userid`, `ordering` |
| `filter_active` | Filter on/off per context | `filter`, `contextid`, `active`, `sortorder` |
| `filter_config` | Filter settings per context | `filter`, `contextid`, `name`, `value` |
| `cache_filters` | Old filter output cache | `filter`, `md5key`, `rawtext` |
| `my_pages` | Each user's copy of the dashboard | `userid`, `name`, `private` |
| `user_lastaccess` | Last time a user opened a course | `userid`, `courseid`, `timeaccess` |
| `block_recentlyaccesseditems` | Last time a user opened an activity | `userid`, `courseid`, `cmid`, `timeaccess` |

---

## 2. How the tables link

### 2.1 Declared vs implied keys (core structure)

| Link | Declared in install.xml? |
| --- | --- |
| `course.category` -> `course_categories.id` | No (index only) |
| `course.originalcourseid` -> `course.id` | Yes |
| `course_categories.parent` -> `course_categories.id` | Yes |
| `course_sections.course` -> `course.id` | **No** |
| `course_modules.course` -> `course.id` | **No** |
| `course_modules.module` -> `modules.id` | **No** |
| `course_modules.section` -> `course_sections.id` | **No** |
| `course_modules.instance` -> `{modules.name}.id` | **No, and cannot be**: target table is chosen at runtime by `modules.name` |
| `course_modules.groupingid` -> `groupings.id` | Yes (the only declared key on the table) |
| `course_sections.sequence` -> list of `course_modules.id` | No (text) |
| `course_sections.itemid` -> `{component}` instance (e.g. `subsection.id`) | No (polymorphic) |
| `page.course`, `resource.course`, `url.course`, `label.course`, `folder.course`, `imscp.course` -> `course.id` | No |
| `book.course` -> `course.id`, `subsection.course` -> `course.id` | Yes |
| `book_chapters.bookid` -> `book.id` | No |
| `course_format_options.courseid` -> `course.id` | Yes; `sectionid` -> `course_sections.id` **No** |
| `context.instanceid` -> course/category/cm/user/block id | No (polymorphic by `contextlevel`) |
| `course_modules_completion.coursemoduleid`, `.userid` | **No** |
| `course_completions.userid`, `.course` | **No** |
| `course_completion_criteria.moduleinstance` -> `course_modules.id` | No; type given by a **module name string** |
| `files.contextid` -> `context.id`, `files.userid` -> `user.id`, `files.referencefileid` -> `files_reference.id` | Yes |
| `files.itemid` -> whatever the component/filearea means | No (polymorphic) |
| `files_reference.repositoryid` -> `repository_instances.id` | Yes |
| `repository_instances.typeid` -> `repository.id` | No |
| `tag_instance.itemid` -> any table | No (polymorphic: `component` + `itemtype`) |
| `customfield_data.instanceid` -> course/cohort/group id | No (polymorphic by `component` + `area`) |
| `favourite.itemid` -> any table | No (polymorphic) |

### 2.2 Three polymorphic patterns to understand

1. **Module instance.** To load the Page behind course module 120: read `course_modules` (module = 15, instance = 7), look up `modules.id = 15` -> `name = 'page'`, then `SELECT * FROM page WHERE id = 7`. Nothing stops `instance` pointing at a deleted row.
2. **Context.** Permissions, files, filters, tags, logs, comments and ratings attach to `context.id`. A course module's context is `(contextlevel 70, instanceid = course_modules.id)`. The `path` column gives the ancestor chain for permission inheritance (system > category > ... > course > module).
3. **Component + area + itemid.** Files (`files`), tags, custom fields and favourites identify the owner by strings plus an integer. Examples for files:

| Owner | contextid | component | filearea | itemid |
| --- | --- | --- | --- | --- |
| A Page's embedded images | module context | `mod_page` | `content` | 0 |
| A File resource's file | module context | `mod_resource` | `content` | 0 |
| Course summary images | course context | `course` | `summary` | 0 |
| Course card image | course context | `course` | `overviewfiles` | 0 |
| Section summary images | course context | `course` | `section` | `course_sections.id` |
| A form upload in progress | user context | `user` | `draft` | random draft id |
| An assignment submission | module context | `assignsubmission_file` | `submission_files` | `assign_submission.id` |

### 2.3 Ordering and the modinfo cache

- **Section order:** `course_sections.section` (integer, unique per course). Moving a section renumbers every section in between.
- **Item order inside a section:** `course_sections.sequence`, e.g. `"120,121,135,122"`. The same membership is also stored in `course_modules.section`. The two can disagree; Moodle ships a repair routine for exactly that (`course_integrity_check()` in `public/course/lib.php`, line 295).
- **Delegated sections** (subsections) are real `course_sections` rows with high `section` numbers, owned by `component = 'mod_subsection'`, `itemid = subsection.id`; the subsection's course module sits in the parent section's `sequence`.
- **modinfo cache:** because building the course page from these tables needs many queries plus one callback per module type, Moodle builds a serialised "course modinfo" object (all sections and course modules with names, icons, availability, completion settings) and keeps it in the MUC cache `core/coursemodinfo`. The cache key is validated against `course.cacherev`; any structural edit calls `rebuild_course_cache()` which bumps `cacherev` (`public/lib/modinfolib.php`, lines 247 to 312). Older versions stored this blob in `course.modinfo`; that column no longer exists in 5.3. Partial rebuilds per section/module exist, but a busy course still rebuilds often during editing.

### 2.4 Availability JSON

Stored as text in `course_modules.availability` and `course_sections.availability` (`public/availability/classes/tree.php`). Shape:

```json
{
  "op": "&",
  "showc": [true, false],
  "c": [
    { "type": "date", "d": ">=", "t": 1767225600 },
    { "type": "completion", "cm": 120, "e": 1 },
    { "op": "|", "c": [
        { "type": "group", "id": 12 },
        { "type": "grade", "id": 88, "min": 50 }
    ]}
  ]
}
```

- `op`: `&`, `|`, `!&`, `!|`. `c`: children (conditions or nested trees). `showc` (for AND) or `show` (for OR): whether students who fail see the item greyed out.
- References inside the JSON (`cm`, grade item `id`, group `id`, grouping `id`) are **IDs with no constraint**. Backup/restore and course copy must rewrite them; deleting a referenced activity leaves a dangling rule that shows "(missing activity)".

---

## 3. Diagrams

Solid lines = key declared in install.xml. Dotted lines = link implied by naming only.

### 3.1 Course structure

```mermaid
erDiagram
    course_categories ||--o{ course_categories : "parent"
    course_categories ||..o{ course : "category"
    course ||--o{ course : "originalcourseid"
    course ||..o{ course_sections : "course"
    course ||..o{ course_modules : "course"
    course_sections ||..o{ course_modules : "section (id)"
    modules ||..o{ course_modules : "module"
    course ||--o{ course_format_options : "courseid"
    course_sections ||..o{ course_format_options : "sectionid"
    course_modules }o..|| page : "instance when module=page"
    course_modules }o..|| resource : "instance when module=resource"
    course_modules }o..|| folder : "instance when module=folder"
    course_modules }o..|| url : "instance when module=url"
    course_modules }o..|| label : "instance when module=label"
    course_modules }o..|| book : "instance when module=book"
    course_modules }o..|| subsection : "instance when module=subsection"
    book ||..o{ book_chapters : "bookid"
    subsection ||..|| course_sections : "component+itemid"
    course ||--o{ tool_recyclebin_course : "courseid"
    course_categories ||--o{ tool_recyclebin_category : "categoryid"
    course ||..o{ context : "level 50 instanceid"
    course_modules ||..o{ context : "level 70 instanceid"

    course_categories {
        int id PK
        int parent FK
        string name
        string idnumber
        string path
        int sortorder
        int visible
    }
    course {
        int id PK
        int category
        string shortname
        string fullname
        string idnumber
        string format
        int startdate
        int enddate
        int visible
        int cacherev
        int enablecompletion
    }
    course_sections {
        int id PK
        int course
        int section "position number"
        string name
        text sequence "comma list of cm ids"
        int visible
        text availability "JSON"
        string component
        int itemid
    }
    course_modules {
        int id PK
        int course
        int module
        int instance "id in plugin table"
        int section "course_sections.id"
        int visible
        int indent
        int completion
        text availability "JSON"
    }
    modules {
        int id PK
        string name
        int visible
    }
    context {
        int id PK
        int contextlevel
        int instanceid
        string path
    }
    page {
        int id PK
        int course
        text content
        text displayoptions "serialized"
    }
    url {
        int id PK
        int course
        text externalurl
        text parameters "serialized"
    }
```

### 3.2 Completion

```mermaid
erDiagram
    course ||..o{ course_modules : "course"
    course_modules ||..o{ course_modules_completion : "coursemoduleid"
    course_modules ||..o{ course_modules_viewed : "coursemoduleid"
    user ||..o{ course_modules_completion : "userid"
    user ||..o{ course_modules_viewed : "userid"
    course ||--o{ course_completion_defaults : "course"
    modules ||--o{ course_completion_defaults : "module"
    course ||..o{ course_completion_criteria : "course"
    course_modules ||..o{ course_completion_criteria : "moduleinstance"
    course ||..o{ course_completion_aggr_methd : "course"
    course_completion_criteria ||..o{ course_completion_crit_compl : "criteriaid"
    user ||..o{ course_completion_crit_compl : "userid"
    course ||..o{ course_completions : "course"
    user ||..o{ course_completions : "userid"

    course_modules_completion {
        int id PK
        int coursemoduleid
        int userid
        int completionstate "0-4"
        int overrideby
        int timemodified
    }
    course_modules_viewed {
        int id PK
        int coursemoduleid
        int userid
    }
    course_completion_criteria {
        int id PK
        int course
        int criteriatype "1-8"
        string module "module name"
        int moduleinstance
        int courseinstance
        decimal gradepass
        int role
    }
    course_completion_crit_compl {
        int id PK
        int userid
        int course
        int criteriaid
        int timecompleted
    }
    course_completions {
        int id PK
        int userid
        int course
        int timecompleted
        int reaggregate
    }
    course_completion_defaults {
        int id PK
        int course FK
        int module FK
        int completion
        text customrules "JSON"
    }
```

### 3.3 Files, repositories, content bank

```mermaid
erDiagram
    context ||--o{ files : "contextid"
    user ||--o{ files : "userid"
    files_reference ||--o{ files : "referencefileid"
    repository_instances ||--o{ files_reference : "repositoryid"
    repository ||..o{ repository_instances : "typeid"
    repository_instances ||..o{ repository_instance_config : "instanceid"
    context ||--o{ repository_instances : "contextid"
    files ||--o{ file_conversion : "sourcefileid"
    files ||--o{ file_conversion : "destfileid"
    license ||..o{ files : "license shortname"
    context ||--o{ contentbank_content : "contextid"
    files ||..o| h5p : "pathnamehash"
    h5p_libraries ||--o{ h5p : "mainlibraryid"
    h5p ||--o{ h5p_contents_libraries : "h5pid"
    h5p_libraries ||--o{ h5p_contents_libraries : "libraryid"
    h5p_libraries ||--o{ h5p_library_dependencies : "libraryid"
    context ||..o{ tiny_autosave : "contextid"

    files {
        int id PK
        string contenthash "sha1 of bytes"
        string pathnamehash "unique"
        int contextid FK
        string component
        string filearea
        int itemid "polymorphic"
        string filepath
        string filename
        int filesize
        string mimetype
        string license
        int sortorder
        int referencefileid FK
    }
    files_reference {
        int id PK
        int repositoryid FK
        text reference
        int lastsync
    }
    repository_instances {
        int id PK
        int typeid
        int contextid FK
        int userid FK
        string password
    }
    contentbank_content {
        int id PK
        int contextid FK
        string contenttype
        int visibility
        text configdata
    }
    h5p {
        int id PK
        string pathnamehash
        string contenthash
        text jsoncontent
        int mainlibraryid FK
    }
    h5p_libraries {
        int id PK
        string machinename
        int majorversion
        int minorversion
    }
```

### 3.4 Tags, custom fields, favourites, filters

```mermaid
erDiagram
    tag_coll ||--o{ tag : "tagcollid"
    tag_coll ||--o{ tag_area : "tagcollid"
    tag ||--o{ tag_instance : "tagid"
    context ||--o{ tag_instance : "contextid"
    tag ||--o{ tag_correlation : "tagid"
    customfield_category ||--o{ customfield_field : "categoryid"
    customfield_field ||--o{ customfield_data : "fieldid"
    customfield_category ||--o{ customfield_shared : "categoryid"
    context ||--o{ customfield_data : "contextid"
    course ||..o{ customfield_data : "instanceid"
    context ||--o{ favourite : "contextid"
    user ||--o{ favourite : "userid"
    context ||--o{ filter_active : "contextid"
    context ||--o{ filter_config : "contextid"
    user ||..o{ my_pages : "userid"

    tag_instance {
        int id PK
        int tagid FK
        string component
        string itemtype
        int itemid "polymorphic"
        int contextid FK
    }
    customfield_data {
        int id PK
        int fieldid FK
        int instanceid "polymorphic"
        int intvalue
        decimal decvalue
        string charvalue
        text value
    }
    favourite {
        int id PK
        string component
        string itemtype
        int itemid "polymorphic"
        int userid FK
    }
    filter_active {
        int id PK
        string filter
        int contextid FK
        int active
        int sortorder
    }
```

---

## 4. Design problems

| # | Problem | Evidence | Effect |
| --- | --- | --- | --- |
| 1 | **Polymorphic instance link** | `course_modules.module` + `course_modules.instance` | No FK possible; orphaned rows on failed deletes; every page load needs a type lookup and per-type queries |
| 2 | **Comma-separated ordering** | `course_sections.sequence` (text) duplicates `course_modules.section` | Two sources of truth; drift needs `course_integrity_check()`; reordering rewrites a text blob; no index on membership |
| 3 | **Section number as position** | `course_sections.section`, unique `(course, section)`; `course.marker` stores a section **number** | Moving sections renumbers rows and every reference by number; delegated sections take numbers too |
| 4 | **Core FKs missing** | No declared key on `course_sections.course`, `course_modules.course/module/section`, `course_modules_completion.*`, `course_completions.*` | Cleanup done in PHP; partial deletes leave orphans (hence `deletioninprogress` flags on `course` and `course_modules`) |
| 5 | **Declared keys not enforced** | All `<KEY TYPE="foreign">` are documentation only in Moodle's DDL | Even "real" links can dangle |
| 6 | **Whole-course cache blob** | MUC `core/coursemodinfo` validated by `course.cacherev` | Every edit invalidates the course; large courses rebuild slowly; the structure lives in PHP-serialized objects, not queryable |
| 7 | **JSON rules with unchecked IDs** | `course_modules.availability`, `course_sections.availability` hold cm ids, grade item ids, group ids | Dangling references after deletes; copy/restore must parse and rewrite JSON |
| 8 | **PHP-serialized columns** | `page.displayoptions`, `resource.displayoptions`, `url.displayoptions`, `url.parameters`, `imscp.structure`, `files.source` | Unreadable from SQL or other languages; unsafe to unserialize |
| 9 | **Redundant course column on every instance table** | `page.course`, `url.course`, `label.course`... plus `course_modules.course` | Can disagree with the course module's course after moves |
| 10 | **Universal polymorphic owners** | `files.component/filearea/itemid`, `tag_instance.component/itemtype/itemid`, `customfield_data.instanceid + component/area`, `favourite.component/itemtype/itemid`, `context.contextlevel/instanceid` | Integrity relies on each plugin's delete callbacks; "orphaned files" cleanup is a known chore |
| 11 | **Directory rows inside the file table** | `files.filename = '.'` rows for every folder path | Roughly doubles rows for simple areas; pathnamehash must be computed in PHP |
| 12 | **SHA-1 content hashing** | `files.contenthash` char(40) | Works for dedupe, but SHA-1 collisions are practical today; use SHA-256 |
| 13 | **Licence by string** | `files.license` stores `license.shortname` | Renaming a licence breaks links |
| 14 | **Integer timestamps** | `timecreated`, `timemodified`, `startdate`, `enddate`, `timecompleted`... all `int(10)` | No time zone, no date maths in SQL, 2038 risk on 32-bit ints |
| 15 | **Integer codes without check constraints** | `course_modules.completion` (0/1/2), `course_modules_completion.completionstate` (0 to 4), `course_completion_criteria.criteriatype` (1 to 8), `course_sections.visible` | Any integer accepted; meaning lives in PHP constants (`public/lib/completionlib.php`) |
| 16 | **Type named by string in completion criteria** | `course_completion_criteria.module` holds "quiz", next to `moduleinstance` | Duplicates `course_modules.module` |
| 17 | **"old" state columns** | `course.visibleold`, `course_categories.visibleold`, `course_modules.visibleold` | Remember visibility before a parent was hidden; implicit state machine |
| 18 | **Denormalised counters** | `course_categories.coursecount` | Must be kept in sync by code |
| 19 | **Key/value config tables** | `course_format_options` (name/value text), `repository_instance_config`, `filter_config` | No types, no validation; `course_format_options.sectionid = 0` means "course-level" instead of NULL |
| 20 | **Wide course table with UI toggles** | `course` has 39 columns (`showgrades`, `showreports`, `newsitems`, `pdfexportfont`, `legacyfiles`...) | Mixes identity, schedule and display preferences |
| 21 | **Plaintext repository credentials** | `repository_instances.password` | Secrets in the database |
| 22 | **Legacy leftovers** | `resource_old`, `course_published`, `course.legacyfiles`, `page.legacyfiles` | Dead weight kept for upgrades |
| 23 | **Growing per-user tables** | `course_modules_completion`, `course_modules_viewed`, `block_recentlyaccesseditems`, `user_lastaccess` | One row per user per activity; fine with indexes, but no archiving when courses end |
| 24 | **Front page is course id 1** | `course.id = SITEID` | Special cases throughout ("skip the site course", see `public/mod/subsection/classes/permission.php`) |

---

## 5. How Kani should do it

Principles: one database per university (no tenant column), PostgreSQL, real foreign keys with explicit `ON DELETE`, `timestamptz`, `bigint` identity keys, check constraints for enums, JSONB only for genuinely free-form data. Laravel migrations; models with dedicated Query Builders; Actions do structural changes in one transaction.

### 5.1 Course > section > content item

Design choice: **one `content_items` table for placement and shared settings, plus one detail table per type whose primary key is also the FK to `content_items`** (class-table inheritance). This keeps a real FK from every assignment, quiz, page or file to its placement, and lets the course page load in two indexed queries without type lookups.

```sql
CREATE TABLE course_categories (
  id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  parent_id     bigint REFERENCES course_categories(id) ON DELETE RESTRICT,
  name          text NOT NULL,
  sis_code      text UNIQUE,                 -- College/Department code from SIS
  description   text,
  position      integer NOT NULL DEFAULT 0,
  is_visible    boolean NOT NULL DEFAULT true,
  created_at    timestamptz NOT NULL DEFAULT now(),
  updated_at    timestamptz NOT NULL DEFAULT now()
);
-- Tree reads: recursive CTE (trees are small: tens to a few hundred rows).
-- If needed later: a closure table course_category_paths(ancestor_id, descendant_id, depth).

CREATE TABLE academic_terms (                 -- real column instead of custom fields
  id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  name       text NOT NULL,                   -- "2026-2027 Semester 1"
  sis_code   text UNIQUE,
  starts_on  date NOT NULL,
  ends_on    date NOT NULL CHECK (ends_on >= starts_on)
);

CREATE TABLE courses (
  id                  bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  category_id         bigint NOT NULL REFERENCES course_categories(id) ON DELETE RESTRICT,
  term_id             bigint REFERENCES academic_terms(id) ON DELETE SET NULL,
  copied_from_id      bigint REFERENCES courses(id) ON DELETE SET NULL,
  code                text NOT NULL UNIQUE,    -- Moodle shortname
  sis_code            text UNIQUE,             -- Moodle idnumber
  title               text NOT NULL,
  summary             text,                    -- sanitised HTML
  starts_at           timestamptz,
  ends_at             timestamptz CHECK (ends_at IS NULL OR ends_at >= starts_at),
  is_visible          boolean NOT NULL DEFAULT false,
  layout              text NOT NULL DEFAULT 'all_sections'
                      CHECK (layout IN ('all_sections','one_section')),
  show_week_dates     boolean NOT NULL DEFAULT false,   -- replaces format_weeks
  hidden_sections     text NOT NULL DEFAULT 'collapsed'
                      CHECK (hidden_sections IN ('collapsed','invisible')),
  completion_enabled  boolean NOT NULL DEFAULT true,
  max_upload_bytes    bigint,
  highlighted_section_id bigint,               -- FK added after course_sections exists
  structure_version   integer NOT NULL DEFAULT 1, -- cache key; bump on any structure change
  created_at          timestamptz NOT NULL DEFAULT now(),
  updated_at          timestamptz NOT NULL DEFAULT now(),
  deleted_at          timestamptz               -- course recycle bin
);

CREATE TABLE course_sections (
  id                 bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  course_id          bigint NOT NULL REFERENCES courses(id) ON DELETE CASCADE,
  position           integer,                   -- NULL for subsections (ordered as an item)
  title              text,
  summary            text,
  is_visible         boolean NOT NULL DEFAULT true,
  available_from     timestamptz,
  available_until    timestamptz,
  created_at         timestamptz NOT NULL DEFAULT now(),
  updated_at         timestamptz NOT NULL DEFAULT now(),
  deleted_at         timestamptz,
  CONSTRAINT section_position_unique UNIQUE (course_id, position)
    DEFERRABLE INITIALLY DEFERRED,
  UNIQUE (id, course_id)                        -- target for composite FKs below
);
ALTER TABLE courses ADD FOREIGN KEY (highlighted_section_id)
  REFERENCES course_sections(id) ON DELETE SET NULL;

CREATE TABLE content_items (
  id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  course_id        bigint NOT NULL,
  section_id       bigint NOT NULL,
  position         integer NOT NULL,
  type             text NOT NULL CHECK (type IN
                   ('page','file','folder','link','video','text',
                    'subsection','assignment','quiz','discussion')),
  title            text NOT NULL,
  description      text,
  show_description boolean NOT NULL DEFAULT false,
  is_visible       boolean NOT NULL DEFAULT true,
  available_from   timestamptz,
  available_until  timestamptz,
  completion_mode  text NOT NULL DEFAULT 'none'
                   CHECK (completion_mode IN ('none','manual','auto')),
  complete_on_view boolean NOT NULL DEFAULT false,
  complete_on_submit boolean NOT NULL DEFAULT false,
  complete_on_grade  boolean NOT NULL DEFAULT false,
  sis_code         text,                        -- Moodle cm idnumber, for grade formulas
  created_by       bigint REFERENCES users(id) ON DELETE SET NULL,
  created_at       timestamptz NOT NULL DEFAULT now(),
  updated_at       timestamptz NOT NULL DEFAULT now(),
  deleted_at       timestamptz,                 -- recycle bin
  FOREIGN KEY (section_id, course_id)
    REFERENCES course_sections(id, course_id) ON DELETE CASCADE,  -- item and section always same course
  CONSTRAINT item_position_unique UNIQUE (section_id, position)
    DEFERRABLE INITIALLY DEFERRED,
  UNIQUE (id, type)                             -- target for typed detail FKs
);
CREATE INDEX ON content_items (course_id) WHERE deleted_at IS NULL;
```

Detail tables (one per type, PK = FK, the `type` column pinned so a quiz row can only hang off a quiz item):

```sql
CREATE TABLE content_pages (
  content_item_id bigint PRIMARY KEY,
  type            text NOT NULL DEFAULT 'page' CHECK (type = 'page'),
  body            text NOT NULL,               -- sanitised HTML from the editor
  show_last_modified boolean NOT NULL DEFAULT false,
  FOREIGN KEY (content_item_id, type) REFERENCES content_items(id, type) ON DELETE CASCADE
);

CREATE TABLE content_links (
  content_item_id bigint PRIMARY KEY,
  type            text NOT NULL DEFAULT 'link' CHECK (type = 'link'),
  url             text NOT NULL CHECK (url ~* '^https?://'),
  open_in         text NOT NULL DEFAULT 'new_tab' CHECK (open_in IN ('new_tab','same_tab','embed')),
  FOREIGN KEY (content_item_id, type) REFERENCES content_items(id, type) ON DELETE CASCADE
);

CREATE TABLE content_videos (               -- YouTube/Vimeo embeds
  content_item_id bigint PRIMARY KEY,
  type            text NOT NULL DEFAULT 'video' CHECK (type = 'video'),
  provider        text NOT NULL CHECK (provider IN ('youtube','vimeo')),
  provider_video_id text NOT NULL,
  start_seconds   integer,
  FOREIGN KEY (content_item_id, type) REFERENCES content_items(id, type) ON DELETE CASCADE
);

CREATE TABLE content_texts (                -- Moodle label / "Text and media area"
  content_item_id bigint PRIMARY KEY,
  type            text NOT NULL DEFAULT 'text' CHECK (type = 'text'),
  body            text NOT NULL,
  FOREIGN KEY (content_item_id, type) REFERENCES content_items(id, type) ON DELETE CASCADE
);

CREATE TABLE content_files (                -- File and Folder items share this
  content_item_id bigint PRIMARY KEY,
  type            text NOT NULL CHECK (type IN ('file','folder')),
  display         text NOT NULL DEFAULT 'auto' CHECK (display IN ('auto','preview','download')),
  folder_inline   boolean NOT NULL DEFAULT false,
  allow_zip_download boolean NOT NULL DEFAULT true,
  FOREIGN KEY (content_item_id, type) REFERENCES content_items(id, type) ON DELETE CASCADE
);

CREATE TABLE content_subsections (          -- one level only
  content_item_id bigint PRIMARY KEY,
  type            text NOT NULL DEFAULT 'subsection' CHECK (type = 'subsection'),
  child_section_id bigint NOT NULL UNIQUE REFERENCES course_sections(id) ON DELETE CASCADE,
  FOREIGN KEY (content_item_id, type) REFERENCES content_items(id, type) ON DELETE CASCADE
);
-- assignments / quizzes / discussions (other areas) follow the same pattern:
-- assignments.content_item_id bigint PRIMARY KEY, FK (content_item_id, type) -> content_items.
```

Why this works:
- **Ordering:** sections by `course_sections.position`, items by `content_items.position`, both unique and **deferrable**, so a move is one transaction: `UPDATE ... SET position = CASE id WHEN ... END` without temporary-gap tricks. Positions are always dense (0..n-1); no comma lists, no second source of truth.
- **Subsections:** a subsection is an item in its parent section (so it is ordered with the other items) that owns a child section with `position = NULL`. The Action that adds a subsection refuses if the target section is itself a child (one level, like Moodle). Optional DB guard: a trigger that rejects `content_subsections` rows inserted into a child section.
- **Same-course integrity:** the composite FK `(section_id, course_id)` makes it impossible for an item to sit in another course's section.
- **Concurrency:** structural Actions `SELECT ... FROM courses WHERE id = ? FOR UPDATE`, change positions, and `structure_version = structure_version + 1` in the same transaction. Two teachers dragging at once serialise instead of corrupting order.
- **Deletes:** soft delete (`deleted_at`) for the recycle bin. The delete Action closes the gap (shifts later items up) and moves the deleted row out of the ordering by setting its `position` to a negative value (for example `-id`), so the unique constraint stays valid; restore appends it at the end of its section. A nightly job hard-deletes rows older than the retention period (Moodle default: 7 days), and `ON DELETE CASCADE` cleans detail rows, completions and file links. Add `CHECK (deleted_at IS NOT NULL OR position >= 0)`.

### 5.2 Replacing the modinfo cache

- Course page = 2 queries: sections of the course ordered by position; content items of the course (joined to the small detail tables only for fields the page shows) ordered by `section_id, position`. With the indexes above this is milliseconds even for 300 items.
- Cache the **rendered outline DTO** in Redis under `course:{id}:outline:v{structure_version}`. Bump the version inside the transaction; old keys expire by TTL. No explicit purge, no cross-request static state (Octane-safe).
- Per-user state (completion ticks, availability results, visibility for groups) is **not** in the shared cache; load it with one query per page (`content_item_completions WHERE user_id = ? AND content_item_id IN (...)`).

### 5.3 Access rules (v1 plain, later JSONB)

v1 needs only dates and groups:

```sql
-- dates: content_items.available_from / available_until, course_sections.available_from / available_until
CREATE TABLE content_item_groups (            -- item visible only to these groups
  content_item_id bigint REFERENCES content_items(id) ON DELETE CASCADE,
  group_id        bigint REFERENCES groups(id) ON DELETE CASCADE,
  PRIMARY KEY (content_item_id, group_id)
);
-- same shape: course_section_groups
ALTER TABLE content_items ADD COLUMN hide_when_restricted boolean NOT NULL DEFAULT false;
```

Later, for AND/OR rules: add `availability jsonb` validated against a JSON schema in the Action layer, **plus** a derived table `availability_references (owner_item_id, referenced_item_id FK ON DELETE CASCADE, referenced_grade_item_id FK, referenced_group_id FK)` rebuilt whenever the rule is saved. That keeps the flexible tree while letting the database tell you (and course copy remap) every referenced id. Prerequisites ("finish Quiz 1 first") can arrive as `content_item_prerequisites (item_id, required_item_id, required_state)` with real FKs before the full tree.

### 5.4 Completion

```sql
CREATE TABLE content_item_completions (
  content_item_id bigint REFERENCES content_items(id) ON DELETE CASCADE,
  user_id         bigint REFERENCES users(id) ON DELETE CASCADE,
  state           text NOT NULL CHECK (state IN ('complete','complete_pass','complete_fail')),
  viewed_at       timestamptz,
  completed_at    timestamptz,
  overridden_by   bigint REFERENCES users(id) ON DELETE SET NULL,
  PRIMARY KEY (content_item_id, user_id)
);
CREATE INDEX ON content_item_completions (user_id);
-- No row = incomplete. Course progress % = completed items / items with completion_mode <> 'none'
-- (computed per request or cached per user per course with the structure_version in the key).
```

Course completion criteria: later; when needed, one `course_completion_rules` table with `rule_type` check constraint and typed nullable FK columns (`content_item_id`, `required_course_id`, `role_id`) plus `course_completions (course_id, user_id, completed_at)`.

### 5.5 Files

Split **bytes** from **ownership**, and give ownership real FKs.

```sql
CREATE TABLE file_blobs (                    -- content-addressed, deduplicated
  id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  sha256       bytea NOT NULL UNIQUE,          -- 32 bytes; storage key derived from it
  size_bytes   bigint NOT NULL CHECK (size_bytes >= 0),
  mime_type    text NOT NULL,
  disk         text NOT NULL DEFAULT 'default',-- Laravel filesystem disk (local / s3 bucket of this university)
  scan_status  text NOT NULL DEFAULT 'pending' CHECK (scan_status IN ('pending','clean','infected','skipped')),
  created_at   timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE files (                         -- a named file somewhere in the LMS
  id              uuid PRIMARY KEY DEFAULT gen_random_uuid(),  -- unguessable, used in signed URLs
  blob_id         bigint NOT NULL REFERENCES file_blobs(id) ON DELETE RESTRICT,
  name            text NOT NULL,
  folder_path     text NOT NULL DEFAULT '/',    -- only Folder items use subpaths; no directory rows
  uploaded_by     bigint REFERENCES users(id) ON DELETE SET NULL,
  -- exactly one owner:
  content_item_id bigint REFERENCES content_items(id) ON DELETE CASCADE,
  course_id       bigint REFERENCES courses(id) ON DELETE CASCADE,       -- course image, summary images
  section_id      bigint REFERENCES course_sections(id) ON DELETE CASCADE,
  submission_id   bigint,                       -- FK to assignment_submissions (assignments area)
  temp_owner_id   bigint REFERENCES users(id) ON DELETE CASCADE,         -- upload not yet attached
  purpose         text NOT NULL CHECK (purpose IN
                  ('main','attachment','embedded','course_image','submission','feedback','temporary')),
  position        integer NOT NULL DEFAULT 0,
  expires_at      timestamptz,                  -- set for temporary uploads (replaces draft areas)
  created_at      timestamptz NOT NULL DEFAULT now(),
  CHECK (num_nonnulls(content_item_id, course_id, section_id, submission_id, temp_owner_id) = 1),
  CHECK ((temp_owner_id IS NULL) = (expires_at IS NULL))
);
CREATE INDEX ON files (content_item_id) WHERE content_item_id IS NOT NULL;
CREATE UNIQUE INDEX ON files (content_item_id, folder_path, name) WHERE content_item_id IS NOT NULL;
```

- **Temporary uploads replace draft areas:** the browser uploads to `files` with `temp_owner_id` and a 24-hour `expires_at`; the save Action reassigns ownership in the same transaction. A scheduled job deletes expired rows; another deletes `file_blobs` no longer referenced.
- **Embedded images in rich text** are `files` rows with `purpose = 'embedded'` owned by the item; the HTML stores `data-file-id="<uuid>"` and the renderer swaps in a short-lived signed URL. No `@@PLUGINFILE@@` rewriting.
- **Serving:** one controller checks access through the owner (`content_item` -> course -> enrolment/visibility) and streams or redirects to a signed S3 URL. Cache-friendly, CDN-friendly (brief).
- Adding owners later (forum posts, question media) = one nullable FK column and the check constraint updated in a migration. This is still "one row, one owner" but every link is a real FK with a cascade, unlike `component/filearea/itemid`.

### 5.6 Other tables

| Moodle | Kani |
| --- | --- |
| `favourite` (courses) | `course_favourites (user_id, course_id, created_at)` PK both, cascades |
| `user_lastaccess`, `block_recentlyaccesseditems` | `course_user_access (user_id, course_id, last_accessed_at)`, `content_item_user_access (user_id, content_item_id, last_accessed_at)`; write through Redis and flush every few minutes to avoid a DB write per page view |
| Hide course from my list | `course_user_preferences (user_id, course_id, is_hidden)` |
| `course_format_options` | Real columns on `courses` (layout, show_week_dates, hidden_sections) |
| `tool_recyclebin_*` | `deleted_at` on courses, sections, content_items + purge job |
| `context` | Not here; roles area should scope role assignments to site / category / course explicitly (nullable `category_id` / `course_id` with check constraint) rather than a generic context table |
| `customfield_*`, `tag*` | Later. If custom fields come, use `course_custom_fields` + `course_custom_values` with a typed value column or a JSONB `custom` column on `courses` validated against field definitions |
| `filter_*`, `cache_filters`, `my_pages` | Not needed |
| `tiny_autosave` | Client-side autosave (IndexedDB) for v1; server autosave only for quiz essays (quiz area, Redis) |
| `h5p*`, `contentbank_content`, `repository*`, `files_reference`, `license`, `file_conversion` | Not in v1 |

### 5.7 Proposed Kani diagram

```mermaid
erDiagram
    course_categories ||--o{ course_categories : "parent_id"
    course_categories ||--o{ courses : "category_id"
    academic_terms ||--o{ courses : "term_id"
    courses ||--o{ courses : "copied_from_id"
    courses ||--o{ course_sections : "course_id CASCADE"
    course_sections ||--o{ content_items : "section_id CASCADE"
    content_items ||--o| content_pages : "id = content_item_id"
    content_items ||--o| content_files : "id = content_item_id"
    content_items ||--o| content_links : "id = content_item_id"
    content_items ||--o| content_videos : "id = content_item_id"
    content_items ||--o| content_texts : "id = content_item_id"
    content_items ||--o| content_subsections : "id = content_item_id"
    content_subsections ||--|| course_sections : "child_section_id"
    content_items ||--o| assignments : "id = content_item_id"
    content_items ||--o| quizzes : "id = content_item_id"
    content_items ||--o{ content_item_groups : "restricts"
    content_items ||--o{ content_item_completions : "tracks"
    users ||--o{ content_item_completions : "user_id"
    content_items ||--o{ files : "content_item_id"
    courses ||--o{ files : "course_id"
    file_blobs ||--o{ files : "blob_id"
    users ||--o{ course_favourites : "user_id"
    courses ||--o{ course_favourites : "course_id"

    courses {
        bigint id PK
        bigint category_id FK
        bigint term_id FK
        text code UK
        text sis_code UK
        text title
        timestamptz starts_at
        timestamptz ends_at
        boolean is_visible
        integer structure_version
        timestamptz deleted_at
    }
    course_sections {
        bigint id PK
        bigint course_id FK
        integer position "unique per course, deferrable"
        text title
        boolean is_visible
        timestamptz available_from
        timestamptz available_until
    }
    content_items {
        bigint id PK
        bigint course_id FK
        bigint section_id FK
        integer position "unique per section, deferrable"
        text type "check list"
        text title
        boolean is_visible
        timestamptz available_from
        timestamptz available_until
        text completion_mode
        timestamptz deleted_at
    }
    content_item_completions {
        bigint content_item_id PK
        bigint user_id PK
        text state
        timestamptz completed_at
    }
    files {
        uuid id PK
        bigint blob_id FK
        text name
        bigint content_item_id FK
        bigint course_id FK
        bigint temp_owner_id FK
        text purpose
        timestamptz expires_at
    }
    file_blobs {
        bigint id PK
        bytea sha256 UK
        bigint size_bytes
        text mime_type
        text scan_status
    }
```

### 5.8 Notes for Moodle import (.mbz, later)

- Map `course_modules` + `{module}` row to one `content_items` row + one detail row; drop unsupported types with a report.
- Rebuild positions from `course_sections.sequence` (it is the authoritative order Moodle displays), ignoring ids missing from `course_modules`.
- Convert int timestamps to `timestamptz` using the site's time zone; convert `availability` JSON date conditions to `available_from/until`, group conditions to `content_item_groups`, and log everything else as "not imported".
- Files: read `files.xml` from the backup, re-hash with SHA-256 into `file_blobs`, rewrite `@@PLUGINFILE@@/` links to `data-file-id`.
