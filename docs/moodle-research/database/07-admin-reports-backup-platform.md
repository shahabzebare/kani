# 07. Database: site administration, reports, backup and platform

Source: Moodle 5.3.2 `public/lib/db/install.xml` plus plugin `db/install.xml` files, and the inventory in `/home/claude/work/moodle-tables.json`.

## In short

- This area owns about 100 of Moodle's 501 tables: config, tasks and locks, backup, sessions and caches, logs and statistics, report builder, blocks and dashboards, search, and the tables of 10 admin tools.
- Configuration is a giant untyped key/value store (`config`, `config_plugins`), with every value in a `text` column. Several platform tables hold base64-encoded serialised PHP objects (`block_instances.configdata`, `backup_controllers.controller`, `sessions.sessdata`).
- Plugin-owned tables mostly declare no foreign keys at all (`tool_monitor_rules`, `tool_cohortroles`, `my_pages`, `user_preferences`, `block_recent_activity` have zero) and link through polymorphic `contextid` or `component` + `itemid`.
- Logs and statistics (`logstore_standard_log`, `task_log`, `stats_*`, `backup_logs`, `config_log`) grow forever by default and are not partitioned.
- Kani: typed settings in code plus one small `settings` table, Laravel scheduler and Redis queues (no task tables except `jobs`/`failed_jobs`), Laravel Cache and sessions on Redis with a per-university prefix, one monthly-partitioned `audit_events` table, real FKs everywhere.

Notation: "declared FK" means a `<KEY TYPE="foreign">` in install.xml. Moodle does not create real database constraints from these keys; they are documentation only. "Implied" means the link exists only by column name.

---

## 1. Table list by sub-area

### 1.1 Configuration and upgrade (14 tables)
| Table | Purpose | Key columns |
| --- | --- | --- |
| config | Core settings | `name` (unique, char 255), `value` (text) |
| config_plugins | Plugin settings | `plugin` (char 100), `name`, `value` (text); unique (plugin, name) |
| config_log | History of settings changes from the UI | `userid` (declared FK user), `plugin`, `name`, `value`, `oldvalue`, `timemodified` |
| upgrade_log | Upgrade steps and errors | `type`, `plugin`, `version`, `targetversion`, `info`, `details`, `backtrace`, `userid` |
| adminpresets | Saved site presets | `name`, `site`, `author`, `moodleversion`, `iscore` |
| adminpresets_it | Settings inside a preset | `adminpresetid` (implied), `plugin`, `name`, `value` |
| adminpresets_it_a | Extra attributes of a preset setting (for example "advanced") | `itemid` (implied), `name`, `value` |
| adminpresets_plug | Plugin enabled state in a preset | `adminpresetid` (implied), `plugin`, `name`, `enabled` |
| adminpresets_app | A preset applied by a user | `adminpresetid` (implied), `userid` (implied), `time` |
| adminpresets_app_it | Settings changed by an applied preset | `adminpresetapplyid`, `configlogid` (implied link to config_log) |
| adminpresets_app_it_a | Attributes changed by an applied preset | `adminpresetapplyid`, `configlogid`, `itemname` |
| adminpresets_app_plug | Plugin states changed by an applied preset | `adminpresetapplyid`, `plugin`, `name`, `value`, `oldvalue` |
| registration_hubs | Site registration with moodle.org | `token`, `huburl`, `secret`, `confirmed` |
| license | Content licences | `shortname`, `fullname`, `source`, `enabled`, `sortorder` |

### 1.2 Tasks, locks and progress (8 tables)
| Table | Purpose | Key columns |
| --- | --- | --- |
| task_scheduled | One row per scheduled task class, with its schedule | `classname` (unique), `component`, `minute`/`hour`/`day`/`month`/`dayofweek` (char, cron syntax), `nextruntime`, `lastruntime`, `faildelay`, `customised`, `disabled`, `timestarted`, `hostname`, `pid` |
| task_adhoc | Queue of one-off jobs | `classname`, `component`, `customdata` (JSON text), `userid` (declared FK), `nextruntime`, `faildelay`, `attemptsavailable`, `firststartingtime`, `identityhash` (unique, de-duplication), `timestarted`, `hostname`, `pid` |
| task_log | Result of every task run | `type` (scheduled/adhoc), `classname`, `timestart`, `timeend` (decimal), `dbreads`, `dbwrites`, `result`, `output` (text), `hostname`, `pid` |
| lock_db | Locks for the DB lock factory | `resourcekey` (unique), `expires`, `owner` (UUID) |
| stored_progress | Progress bars for long jobs | `idnumber`, `percentcompleted`, `message`, `haserrored` |
| events_handlers | Legacy event handlers (pre-2.6 events, kept for upgrade) | `eventname`, `component`, `handlerfile`, `handlerfunction` |
| events_queue | Legacy queued event payloads | `eventdata` (serialised), `stackdump`, `userid` |
| events_queue_handlers | Legacy queue x handler status | `queuedeventid`, `handlerid` (both declared FKs) |

### 1.3 Backup and restore (3 tables + 2 temporary)
| Table | Purpose | Key columns |
| --- | --- | --- |
| backup_controllers | One backup or restore operation | `backupid` (char 32, unique), `operation` (backup/restore), `type` (course/section/activity), `itemid` (course, section or cm ID; polymorphic by `type`), `format`, `interactive`, `purpose` (mode), `status`, `execution`, `progress`, `checksum`, `controller` (base64 serialised PHP object), `userid` |
| backup_courses | Automated backup status per course | `courseid` (unique, implied FK), `laststarttime`, `lastendtime`, `laststatus` (char 1), `nextstarttime` |
| backup_logs | Log lines of a backup/restore | `backupid` (declared FK to backup_controllers.backupid, a char key), `loglevel`, `message`, `timecreated` |
| backup_ids_temp (temporary) | Old ID to new ID map during restore | created at run time in `backup/util/dbops/backup_controller_dbops.class.php` |
| backup_files_temp (temporary) | Files to restore | same |

### 1.4 Sessions and caches (4 tables)
| Table | Purpose | Key columns |
| --- | --- | --- |
| sessions | Database session store | `sid` (unique), `userid` (declared FK), `state`, `sessdata` (base64 serialised), `firstip`, `lastip`, `timecreated`, `timemodified` |
| cache_flags | Time-sensitive flags ("this context is dirty") | `flagtype`, `name`, `value`, `expiry` |
| cache_filters | Old text filter output cache | `filter`, `md5key`, `rawtext` |
| context_temp | Scratch table to rebuild context paths | `path`, `depth`, `locked` |

The main cache configuration (stores, mappings) is not in the database: it lives in `muc/config.php` in the data folder.

### 1.5 Logs, statistics, analytics, diagnostics (21 tables)
| Table | Purpose | Key columns |
| --- | --- | --- |
| logstore_standard_log | Every event | `eventname`, `component`, `action`, `target`, `objecttable` + `objectid` (polymorphic), `crud` (c/r/u/d), `edulevel`, `contextid`, `contextlevel`, `contextinstanceid`, `userid`, `courseid`, `relateduserid`, `realuserid`, `anonymous`, `other` (JSON or serialised text), `timecreated`, `origin`, `ip` |
| log | Legacy log (read-only since 2.7) | `time`, `userid`, `course`, `module`, `cmid`, `action`, `url`, `info` |
| log_display | Legacy mapping of log actions to tables | `module`, `action`, `mtable`, `field` |
| log_queries | Logged SQL when DB debugging is on | `sqltext`, `sqlparams`, `exectime`, `backtrace` |
| stats_daily / stats_weekly / stats_monthly | Aggregated counts per course and role | `courseid`, `roleid`, `timeend`, `stattype`, `stat1`, `stat2` |
| stats_user_daily / _weekly / _monthly | Aggregated reads/writes per user per course | `courseid`, `userid`, `roleid`, `timeend`, `statsreads`, `statswrites` |
| profiling | XHProf runs | `runid`, `url`, `data` (serialised), totals |
| infected_files | Files blocked by antivirus | `filename`, `quarantinedfile`, `userid`, `reason` |
| analytics_models | Prediction models | `target` (class name), `indicators` (JSON list of class names), `timesplitting`, `contextids` (JSON list) |
| analytics_predictions | Predictions per sample | `modelid`, `contextid`, `sampleid`, `prediction`, `predictionscore`, `calculations` |
| analytics_indicator_calc | Cached indicator values | `contextid`, `sampleorigin`, `sampleid`, `indicator`, `value` |
| analytics_models_log | Model evaluation history | `modelid`, `score`, `info` |
| analytics_predict_samples / analytics_train_samples | Samples used | `modelid`, `analysableid`, `sampleids` (JSON list of IDs) |
| analytics_prediction_actions | User actions on predictions | `predictionid`, `userid`, `actionname` |
| analytics_used_analysables / analytics_used_files | Bookkeeping | `modelid`, `analysableid` / `fileid` |

### 1.6 Report builder (6 tables)
| Table | Purpose | Key columns |
| --- | --- | --- |
| reportbuilder_report | A custom or system report | `name`, `source` (datasource class name), `type` (custom/system), `uniquerows`, `conditiondata` (JSON), `settingsdata` (JSON), `contextid`, `component` + `area` + `itemid` (polymorphic owner), `usercreated`, `usermodified` |
| reportbuilder_column | Columns of a report | `reportid`, `uniqueidentifier` (string like `user:fullname`), `aggregation`, `heading`, `columnorder`, `sortenabled`, `sortdirection`, `sortorder` |
| reportbuilder_filter | Conditions and filters | `reportid`, `uniqueidentifier`, `iscondition`, `filterorder` |
| reportbuilder_audience | Who can view | `reportid`, `classname` (audience type), `configdata` (JSON, for example list of cohort IDs) |
| reportbuilder_schedule | Emailed schedules | `reportid`, `audiences` (JSON list of audience IDs), `classname`, `configdata` (JSON), `format`, `userviewas`, `timescheduled`, `recurrence`, `timenextsend` |
| reportbuilder_user_filter | A user's saved filter values | `reportid`, `usercreated` (unique pair), `filterdata` (JSON) |

All six declare FKs to `reportbuilder_report` and `user`; this is the best-modelled part of the area.

### 1.7 Blocks, dashboards and preferences (8 tables)
| Table | Purpose | Key columns |
| --- | --- | --- |
| block | Installed block types | `name` (unique), `visible`, `cron`, `lastcron` |
| block_instances | A block placed on pages | `blockname` (implied link to block.name), `parentcontextid` (declared FK context), `showinsubcontexts`, `pagetypepattern` (for example `course-view-*`, `my-index`), `subpagepattern` (for dashboards: the `my_pages.id` as a string), `defaultregion`, `defaultweight`, `configdata` (base64 serialised PHP) |
| block_positions | Per-page override of a block's region, weight, visibility | `blockinstanceid` (declared FK), `contextid` (declared FK), `pagetype`, `subpage`, `region`, `weight`, `visible` |
| my_pages | A user's copy of Dashboard or My courses (userid NULL = system default) | `userid` (implied), `name`, `private`, `sortorder` |
| user_preferences | Any preference by name | `userid` (implied, no declared FK), `name`, `value` (text); unique (userid, name) |
| block_recent_activity | Cache of course changes for the Recent activity block | `courseid`, `cmid`, `userid`, `action`, `modname` (no FKs) |
| block_recentlyaccesseditems | Last activities a user opened | `userid`, `courseid`, `cmid` (declared FKs) |
| block_rss_client | RSS feeds added by users | `userid` (implied), `url`, `shared`, `skipuntil` |

### 1.8 Global search (2 tables)
| Table | Purpose | Key columns |
| --- | --- | --- |
| search_index_requests | Pending (re)index requests | `contextid` (declared FK), `searcharea`, `partialarea`, `partialtime`, `indexpriority` |
| search_simpledb_index | Simple DB search engine index | `docid` (unique, string `areaid-itemid`), `itemid`, `areaid`, `contextid`, `courseid`, `owneruserid`, `userid`, `title`, `content`, `description1`, `description2`, `modified` (no FKs) |

### 1.9 Admin tool tables (37 tables)
| Tool | Tables | Notes |
| --- | --- | --- |
| recyclebin | `tool_recyclebin_course` (courseid, section, module, name), `tool_recyclebin_category` (categoryid, shortname, fullname) | Content is a backup file in the file store, linked by `files.itemid` = row id |
| monitor | `tool_monitor_rules` (name, courseid, userid, plugin, eventname, template, frequency, timewindow), `tool_monitor_subscriptions` (ruleid, courseid, cmid, userid, lastnotificationsent, inactivedate), `tool_monitor_events` (eventname, contextid, courseid, link), `tool_monitor_history` (sid, userid, timesent) | rules have no FKs; `courseid` 0 means site-wide |
| policy | `tool_policy` (sortorder, currentversionid), `tool_policy_versions` (policyid, name, type, audience, archived, agreementstyle, optional, revision, summary, content), `tool_policy_acceptances` (policyversionid, userid, status, lang, usermodified, note) | circular FK pair policy <-> versions |
| dataprivacy | `tool_dataprivacy_request` (type, userid, requestedby, status, dpo, systemapproved, creationmethod), `_purpose` (name, lawfulbases, sensitivedatareasons, retentionperiod ISO 8601 string), `_category`, `_ctxinstance` (contextid, purposeid, categoryid), `_ctxlevel` (contextlevel, purposeid, categoryid), `_ctxexpired` (contextid, unexpiredroles, expiredroles, status), `_purposerole` (purposeid, roleid, overrides), `_contextlist` (component), `_ctxlst_ctx` (contextid, contextlistid, status), `_rqst_ctxlst` (requestid, contextlistid) | 4 tables still have the comment "Default comment for the table, please edit me" |
| customlang | `tool_customlang` (lang, componentid, stringid, original, master, local, outdated, modified), `tool_customlang_components` (name, version) | a working copy of every string of a language |
| cohortroles | `tool_cohortroles` (cohortid, roleid, userid) | no declared FKs at all |
| usertours | `tool_usertours_tours` (name, pathmatch, enabled, configdata JSON), `tool_usertours_steps` (tourid, title, content, targettype, targetvalue, configdata JSON) | |
| mfa (auth report covers it) | `tool_mfa` (userid, factor, secret, label, lastverified, revoked, lockcounter), `tool_mfa_secrets`, `tool_mfa_auth` | `tool_mfa.userid` has no declared FK |
| brickfield | 10 tables: `tool_brickfield_areas` (polymorphic: contextid, component, tablename, fieldorarea, itemid, reftable, refid), `_content`, `_results`, `_errors`, `_checks`, `_process`, `_schedule`, `_summary` (21 numbered columns `errorschecktype1..7`, `failedchecktype1..7`, `percentchecktype1..7`), `_cache_acts`, `_cache_check` | |

---

## 2. Relationships

### 2.1 How the links work
- **Settings:** `config.name` and `config_plugins.(plugin, name)` are free strings. Nothing in the database ties a key to a component, a type or a default. The meaning lives in PHP `settings.php` files (about 1,500 settings). `config_log.plugin` is NULL for core settings.
- **Tasks:** `task_scheduled.classname` and `task_adhoc.classname` are PHP class names; the database does not know which component owns them except a free `component` string. `task_log` links to tasks only by `classname`, not by ID.
- **Backup:** `backup_logs.backupid` points to `backup_controllers.backupid` (a char 32 key, declared). `backup_controllers.itemid` means a course, section or course module depending on `type` (polymorphic, implied). `backup_courses.courseid` to course is implied only.
- **Logs:** `logstore_standard_log` declares FKs to context, user (3 times) and course, but `objecttable` + `objectid` is a polymorphic pointer to any table, and `contextinstanceid` is a second polymorphic pointer (course, module, user, category, block) depending on `contextlevel`.
- **Report builder:** proper declared FKs to `reportbuilder_report` and `user`; but `source`, `classname` and `uniqueidentifier` are PHP class names and `entity:column` strings, and `reportbuilder_schedule.audiences` is a JSON array of `reportbuilder_audience.id` values (a list in a column instead of a join table). `component` + `area` + `itemid` lets a plugin own a report.
- **Blocks:** `block_instances.blockname` to `block.name` is implied. Page placement is by pattern strings (`pagetypepattern`, `subpagepattern`), and the dashboard link `block_instances.subpagepattern` = `my_pages.id` is an integer stored in a char column.
- **Tools:** each tool links to core tables by `userid`, `courseid`, `contextid`, `cohortid`, `roleid`, often without declaring them (`tool_cohortroles`, `tool_monitor_rules`, `tool_mfa`, `block_recent_activity`, `block_rss_client`, `my_pages`, `user_preferences`, `search_simpledb_index`).

### 2.2 Declared vs implied keys (selected)
| Link | Declared in install.xml? |
| --- | --- |
| config_log.userid -> user | yes |
| task_adhoc.userid -> user, task_log.userid -> user | yes |
| backup_logs.backupid -> backup_controllers.backupid | yes |
| backup_controllers.itemid -> course / course_sections / course_modules | no (polymorphic by type) |
| backup_courses.courseid -> course | no (unique key only) |
| sessions.userid -> user | yes |
| logstore_standard_log.contextid/userid/courseid/relateduserid/realuserid | yes |
| logstore_standard_log.objectid -> objecttable | no (polymorphic) |
| reportbuilder_* .reportid -> reportbuilder_report | yes |
| reportbuilder_schedule.audiences -> reportbuilder_audience | no (JSON list) |
| block_instances.parentcontextid -> context | yes |
| block_instances.blockname -> block.name | no |
| block_instances.subpagepattern -> my_pages.id | no (char column) |
| my_pages.userid, user_preferences.userid -> user | no |
| tool_cohortroles.cohortid/roleid/userid | no |
| tool_monitor_rules.courseid/userid | no |
| tool_monitor_subscriptions.ruleid -> rules | yes |
| tool_policy.currentversionid <-> tool_policy_versions.policyid | yes (circular) |
| tool_dataprivacy_ctxinstance.contextid -> context | yes (foreign-unique) |
| tool_recyclebin_course.courseid -> course | yes |
| adminpresets_*.adminpresetid / adminpresetapplyid / configlogid | no |
| search_simpledb_index.contextid/courseid/userid | no |

### 2.3 Diagrams

Configuration, upgrade and presets:

```mermaid
erDiagram
    user ||--o{ config_log : changes
    user ||--o{ upgrade_log : runs
    config {
        int id PK
        string name UK
        text value
    }
    config_plugins {
        int id PK
        string plugin
        string name
        text value
    }
    config_log {
        int id PK
        int userid FK
        string plugin
        string name
        text value
        text oldvalue
        int timemodified
    }
    upgrade_log {
        int id PK
        int type
        string plugin
        string version
        string targetversion
        text details
        int userid FK
    }
    adminpresets ||--o{ adminpresets_it : contains
    adminpresets_it ||--o{ adminpresets_it_a : has
    adminpresets ||--o{ adminpresets_plug : contains
    adminpresets ||--o{ adminpresets_app : applied_as
    adminpresets_app ||--o{ adminpresets_app_it : changed
    adminpresets_app ||--o{ adminpresets_app_it_a : changed
    adminpresets_app ||--o{ adminpresets_app_plug : changed
    config_log ||--o{ adminpresets_app_it : recorded_by
    adminpresets {
        int id PK
        string name
        string moodleversion
        int iscore
    }
    adminpresets_it {
        int id PK
        int adminpresetid
        string plugin
        string name
        text value
    }
    adminpresets_it_a {
        int id PK
        int itemid
        string name
        text value
    }
    adminpresets_plug {
        int id PK
        int adminpresetid
        string plugin
        string name
        int enabled
    }
    adminpresets_app {
        int id PK
        int adminpresetid
        int userid
        int time
    }
    adminpresets_app_it {
        int id PK
        int adminpresetapplyid
        int configlogid
    }
    adminpresets_app_it_a {
        int id PK
        int adminpresetapplyid
        int configlogid
        string itemname
    }
    adminpresets_app_plug {
        int id PK
        int adminpresetapplyid
        string plugin
        string name
        text value
        text oldvalue
    }
```

Tasks, backup, sessions:

```mermaid
erDiagram
    user ||--o{ task_adhoc : runs_as
    user ||--o{ task_log : runs_as
    user ||--o{ backup_controllers : started
    user ||--o{ sessions : owns
    backup_controllers ||--o{ backup_logs : logs
    course ||--o| backup_courses : automated_status
    course ||--o{ backup_controllers : "itemid when type=course"
    task_scheduled {
        int id PK
        string classname UK
        string component
        string minute
        string hour
        string day
        string month
        string dayofweek
        int nextruntime
        int lastruntime
        int faildelay
        int disabled
        int customised
    }
    task_adhoc {
        int id PK
        string classname
        string component
        text customdata
        int userid FK
        int nextruntime
        int faildelay
        int attemptsavailable
        string identityhash UK
    }
    task_log {
        int id PK
        int type
        string classname
        decimal timestart
        decimal timeend
        int dbreads
        int dbwrites
        int result
        text output
    }
    lock_db {
        int id PK
        string resourcekey UK
        int expires
        string owner
    }
    backup_controllers {
        int id PK
        string backupid UK
        string operation
        string type
        int itemid
        int purpose
        int status
        int execution
        text controller
        int userid FK
    }
    backup_logs {
        int id PK
        string backupid FK
        int loglevel
        text message
        int timecreated
    }
    backup_courses {
        int id PK
        int courseid UK
        int laststarttime
        int lastendtime
        string laststatus
        int nextstarttime
    }
    sessions {
        int id PK
        string sid UK
        int userid FK
        int state
        text sessdata
        string firstip
        string lastip
        int timemodified
    }
    course {
        int id PK
        string shortname
    }
    user {
        int id PK
        string username
    }
```

Logs and statistics:

```mermaid
erDiagram
    context ||--o{ logstore_standard_log : in
    user ||--o{ logstore_standard_log : actor
    course ||--o{ logstore_standard_log : within
    course ||--o{ stats_daily : aggregated
    course ||--o{ stats_user_daily : aggregated
    user ||--o{ stats_user_daily : aggregated
    logstore_standard_log {
        int id PK
        string eventname
        string component
        string action
        string target
        string objecttable
        int objectid
        string crud
        int edulevel
        int contextid FK
        int contextlevel
        int contextinstanceid
        int userid FK
        int courseid FK
        int relateduserid FK
        int realuserid FK
        text other
        int timecreated
        string origin
        string ip
    }
    stats_daily {
        int id PK
        int courseid
        int roleid
        int timeend
        string stattype
        int stat1
        int stat2
    }
    stats_user_daily {
        int id PK
        int courseid
        int userid
        int roleid
        int timeend
        int statsreads
        int statswrites
    }
    context {
        int id PK
        int contextlevel
        int instanceid
        string path
    }
    course {
        int id PK
    }
    user {
        int id PK
    }
```

Report builder:

```mermaid
erDiagram
    context ||--o{ reportbuilder_report : owned_in
    reportbuilder_report ||--o{ reportbuilder_column : has
    reportbuilder_report ||--o{ reportbuilder_filter : has
    reportbuilder_report ||--o{ reportbuilder_audience : shared_with
    reportbuilder_report ||--o{ reportbuilder_schedule : emailed_by
    reportbuilder_report ||--o{ reportbuilder_user_filter : saved_filters
    user ||--o{ reportbuilder_report : created
    user ||--o{ reportbuilder_schedule : view_as
    reportbuilder_audience }o..o{ reportbuilder_schedule : "JSON list audiences"
    reportbuilder_report {
        int id PK
        string name
        string source
        int type
        text conditiondata
        text settingsdata
        int contextid FK
        string component
        string area
        int itemid
        int usercreated FK
    }
    reportbuilder_column {
        int id PK
        int reportid FK
        string uniqueidentifier
        string aggregation
        string heading
        int columnorder
        int sortorder
    }
    reportbuilder_filter {
        int id PK
        int reportid FK
        string uniqueidentifier
        int iscondition
        int filterorder
    }
    reportbuilder_audience {
        int id PK
        int reportid FK
        string classname
        text configdata
    }
    reportbuilder_schedule {
        int id PK
        int reportid FK
        string name
        int enabled
        text audiences
        string format
        int userviewas FK
        int recurrence
        int timenextsend
    }
    reportbuilder_user_filter {
        int id PK
        int reportid FK
        int usercreated FK
        text filterdata
    }
    context {
        int id PK
    }
    user {
        int id PK
    }
```

Blocks, dashboards, search:

```mermaid
erDiagram
    block ||--o{ block_instances : "blockname (implied)"
    context ||--o{ block_instances : parent
    block_instances ||--o{ block_positions : repositioned
    context ||--o{ block_positions : on
    user ||--o{ my_pages : "owns (implied)"
    my_pages ||--o{ block_instances : "subpagepattern (char)"
    user ||--o{ user_preferences : "has (implied)"
    user ||--o{ block_recentlyaccesseditems : visited
    course_modules ||--o{ block_recentlyaccesseditems : item
    context ||--o{ search_index_requests : reindex
    block {
        int id PK
        string name UK
        int visible
    }
    block_instances {
        int id PK
        string blockname
        int parentcontextid FK
        int showinsubcontexts
        string pagetypepattern
        string subpagepattern
        string defaultregion
        int defaultweight
        text configdata
    }
    block_positions {
        int id PK
        int blockinstanceid FK
        int contextid FK
        string pagetype
        string subpage
        string region
        int weight
        int visible
    }
    my_pages {
        int id PK
        int userid
        string name
        int private
        int sortorder
    }
    user_preferences {
        int id PK
        int userid
        string name
        text value
    }
    block_recentlyaccesseditems {
        int id PK
        int userid FK
        int courseid FK
        int cmid FK
        int timeaccess
    }
    search_index_requests {
        int id PK
        int contextid FK
        string searcharea
        int indexpriority
    }
    search_simpledb_index {
        int id PK
        string docid UK
        string areaid
        int itemid
        int contextid
        int courseid
        int owneruserid
        text title
        text content
    }
    context {
        int id PK
    }
    user {
        int id PK
    }
    course_modules {
        int id PK
    }
```

Admin tools (policy, privacy, monitor, recycle bin):

```mermaid
erDiagram
    tool_policy ||--o{ tool_policy_versions : versions
    tool_policy_versions ||--o| tool_policy : "current version"
    tool_policy_versions ||--o{ tool_policy_acceptances : accepted
    user ||--o{ tool_policy_acceptances : accepts
    user ||--o{ tool_dataprivacy_request : subject
    tool_dataprivacy_request ||--o{ tool_dataprivacy_rqst_ctxlst : covers
    tool_dataprivacy_contextlist ||--o{ tool_dataprivacy_rqst_ctxlst : in
    tool_dataprivacy_contextlist ||--o{ tool_dataprivacy_ctxlst_ctx : contexts
    tool_dataprivacy_purpose ||--o{ tool_dataprivacy_ctxinstance : applied
    tool_dataprivacy_category ||--o{ tool_dataprivacy_ctxinstance : applied
    tool_dataprivacy_purpose ||--o{ tool_dataprivacy_ctxlevel : default_for
    tool_dataprivacy_purpose ||--o{ tool_dataprivacy_purposerole : overrides
    context ||--o| tool_dataprivacy_ctxinstance : classified
    context ||--o| tool_dataprivacy_ctxexpired : expiry
    tool_monitor_rules ||--o{ tool_monitor_subscriptions : subscribed
    tool_monitor_subscriptions ||--o{ tool_monitor_history : sent
    course ||--o{ tool_recyclebin_course : bin
    tool_policy {
        int id PK
        int sortorder
        int currentversionid FK
    }
    tool_policy_versions {
        int id PK
        int policyid FK
        string name
        int type
        int audience
        int agreementstyle
        int optional
        string revision
        text content
    }
    tool_policy_acceptances {
        int id PK
        int policyversionid FK
        int userid FK
        int status
        string lang
        int usermodified FK
    }
    tool_dataprivacy_request {
        int id PK
        int type
        int userid FK
        int requestedby FK
        int status
        int dpo FK
    }
    tool_dataprivacy_purpose {
        int id PK
        string name
        text lawfulbases
        string retentionperiod
    }
    tool_dataprivacy_category {
        int id PK
        string name
    }
    tool_dataprivacy_ctxinstance {
        int id PK
        int contextid FK
        int purposeid FK
        int categoryid FK
    }
    tool_dataprivacy_ctxlevel {
        int id PK
        int contextlevel UK
        int purposeid FK
        int categoryid FK
    }
    tool_dataprivacy_ctxexpired {
        int id PK
        int contextid FK
        text expiredroles
        int status
    }
    tool_dataprivacy_purposerole {
        int id PK
        int purposeid FK
        int roleid FK
        string retentionperiod
    }
    tool_dataprivacy_contextlist {
        int id PK
        string component
    }
    tool_dataprivacy_ctxlst_ctx {
        int id PK
        int contextid
        int contextlistid FK
        int status
    }
    tool_dataprivacy_rqst_ctxlst {
        int id PK
        int requestid FK
        int contextlistid FK
    }
    tool_monitor_rules {
        int id PK
        string name
        int courseid
        string eventname
        int frequency
        int timewindow
    }
    tool_monitor_subscriptions {
        int id PK
        int ruleid FK
        int courseid
        int cmid
        int userid
    }
    tool_monitor_history {
        int id PK
        int sid FK
        int userid
        int timesent
    }
    tool_recyclebin_course {
        int id PK
        int courseid FK
        int section
        int module
        string name
    }
    context {
        int id PK
    }
    course {
        int id PK
    }
    user {
        int id PK
    }
```

---

## 3. Design problems (with evidence)

1. **Untyped key/value config bloat.** `config.value` and `config_plugins.value` are `text` for every setting: booleans are `"0"`/`"1"`, lists are comma-separated (`langlist`, `tool_dataprivacy/dporoles`), multi-line strings hold structured data (`custommenuitems`), some are JSON. About 1,500 settings, typically several thousand rows. No type, default, owner or validation in the database; the whole table is loaded into `$CFG` on every request, so it must stay in cache.
2. **Per-plugin config in a shared bag.** `config_plugins.plugin` is a free char(100). Uninstalled plugins leave orphan rows; nothing ties `plugin` to an installed component.
3. **Serialised PHP in columns.** `block_instances.configdata` is `base64_encode(serialize($data))` (`blocks/moodleblock.class.php` line 518); `backup_controllers.controller` is a serialised controller object (`backup/util/dbops/backup_controller_dbops.class.php` line 85); `sessions.sessdata` is base64 session data; `profiling.data` is serialised; `events_queue.eventdata` is serialised. Unqueryable, unsafe to unserialize, version-fragile.
4. **Lists in columns instead of join tables.** `reportbuilder_schedule.audiences` (JSON list of audience IDs), `analytics_models.contextids` and `indicators`, `analytics_*_samples.sampleids`, `tool_dataprivacy_ctxexpired.expiredroles` / `unexpiredroles`, `tool_dataprivacy_purpose.lawfulbases` (comma list).
5. **Polymorphic pointers.** `logstore_standard_log.objecttable` + `objectid`; `contextinstanceid` by `contextlevel`; `backup_controllers.itemid` by `type`; `reportbuilder_report.component` + `area` + `itemid`; `tool_brickfield_areas.tablename` + `itemid` + `reftable` + `refid`; `block_instances.subpagepattern` (an ID stored as char 16).
6. **Missing FKs on plugin tables.** Zero declared keys on `tool_cohortroles`, `tool_monitor_rules`, `tool_mfa`, `my_pages`, `user_preferences`, `block_recent_activity`, `block_rss_client`, `search_simpledb_index`, `task_scheduled`, all `adminpresets*`. And declared keys are never enforced as database constraints anyway, so deleting a user or course can leave orphans; Moodle relies on PHP delete hooks in every plugin.
7. **Logs that grow forever.** `logstore_standard_log` (default lifetime: never delete), `config_log`, `upgrade_log`, `task_log` (retention setting exists), `backup_logs`, `stats_*` (six tables duplicating aggregates of the log), `tool_monitor_events`. No partitioning; deletes by `timecreated` on a huge table are slow and bloat the table.
8. **Integer Unix timestamps everywhere.** `timecreated`, `timemodified`, `nextruntime`, `timestart` are `int(10)`; `task_log.timestart` is a decimal(20). No time zone, no date functions without conversion, 2038 limit on signed 32-bit on some engines.
9. **Status codes as magic integers.** `backup_controllers.status` (100 to 1000), `purpose` (10 to 80), `tool_dataprivacy_request.status`/`type`, `tool_policy_versions.type`/`audience`/`agreementstyle`, `task_log.result`, `sessions.state`. No check constraints.
10. **Cron schedule as five char columns.** `task_scheduled.minute` (char 200), `hour` (char 70), `day`, `month`, `dayofweek`; plus a `customised` flag to know if the DB overrides code. Two sources of truth.
11. **Wide numbered-column tables.** `tool_brickfield_summary` has 21 columns `errorschecktype1..7`, `failedchecktype1..7`, `percentchecktype1..7`, a pivot frozen into the schema.
12. **Legacy tables kept forever.** `log`, `log_display`, `events_handlers`, `events_queue`, `events_queue_handlers`, `cache_filters`, `registration_hubs` (hub concept largely retired), `block.cron`/`lastcron`.
13. **Code class names as data.** `task_*.classname`, `reportbuilder_report.source`, `reportbuilder_audience.classname`, `reportbuilder_column.uniqueidentifier`, `analytics_models.target`. Renaming a PHP class needs a data migration (Moodle has rename lists for this).
14. **Leftover placeholder comments.** `tool_dataprivacy_ctxexpired`, `_ctxinstance`, `_ctxlevel`, `badge_backpack_oauth2` still say "Default comment for the table, please edit me": a sign of how little schema review plugin tables get.
15. **Cache configuration outside the DB.** MUC stores its config in `muc/config.php` on disk, so clustered sites must share the data folder or rebuild it; this is a recurring source of "cache config differs between web nodes" problems.
16. **Session table under load.** `sessions` is written on every request with a new `timemodified`; with database sessions this is a hot row per user and a lock source during exams.

---

## 4. How Kani should do it

All inside one database per university; no `tenant_id` anywhere. The BadinanSoft cloud tenancy plugin swaps the connection, Redis prefix, storage bucket and keys per university.

### 4.1 Settings: typed in code, small table for overrides
- Define settings as typed classes in code (spatie/laravel-settings style, or a home-grown `Setting` registry): name, type, default, validation, group, who can edit. Code is the single source of truth for type and default.
- Store only overridden values:

```sql
create table settings (
  id          bigint generated always as identity primary key,
  group_key   text not null,           -- 'branding', 'security', 'mail'...
  name        text not null,
  value       jsonb not null,          -- typed JSON: true, 30, "ckb", ["en","ar"]
  updated_by  bigint references users(id) on delete set null,
  updated_at  timestamptz not null default now(),
  unique (group_key, name)
);
create table setting_changes (
  id          bigint generated always as identity primary key,
  setting_id  bigint not null references settings(id) on delete cascade,
  old_value   jsonb,
  new_value   jsonb not null,
  changed_by  bigint references users(id) on delete set null,
  changed_at  timestamptz not null default now()
);
```
- Infrastructure settings (DB, Redis, mail transport, storage, AI service key) stay in `.env` / Laravel `config/*.php`, never in the table. University-editable settings (branding, locales, password policy, lockout, session timeout, late rules defaults) go in the table.
- Cache the whole settings set per university in Redis (`settings:v{n}`), bust on save. Octane-safe: resolve per request from the container, never in static properties.
- Per-user preferences: a typed `user_preferences` table with FK to `users` and `on delete cascade`, or a `preferences jsonb` column on `users` validated by a DTO. No free key bag.

### 4.2 Tasks and queues: Laravel scheduler and Redis queues
- Scheduled jobs are declared in code (`routes/console.php`) with `->withoutOverlapping()->onOneServer()`; no `task_scheduled` table, no UI editing in v1.
- Queues on Redis with named queues: `exam` (autosave flush, submit finalisation; dedicated workers, never blocked), `default`, `mail`, `notifications` (push, WhatsApp via WAHA), `imports` (CSV, Moodle XML/GIFT, later `.mbz`), `reports`.
- Keep Laravel's `failed_jobs` table and `job_batches` (progress bars for imports and course copy, replacing `stored_progress`).
- A `scheduled_task_runs` table only if the health page needs history: `task`, `started_at timestamptz`, `finished_at`, `status` check constraint (`ok`,`failed`,`skipped`), `output text`; partition or prune after 30 days.
- Locks: `Cache::lock()` on Redis; no `lock_db`.

### 4.3 Cache and sessions: Redis with a per-university prefix
- `CACHE_STORE=redis`, `REDIS_PREFIX=kani_{university}_` set by the tenancy plugin; cache tags per course (`course:{id}`) for targeted clearing.
- Sessions on Redis (`SESSION_DRIVER=redis`) with the same prefix; no `sessions` table. The "log out other devices" feature uses Laravel's session invalidation by user.
- Quiz autosave buffers in Redis (brief) under the same prefix, flushed to PostgreSQL by the `exam` queue.

### 4.4 Audit log instead of logstore + stats
```sql
create table audit_events (
  id            bigint generated always as identity,
  occurred_at   timestamptz not null default now(),
  event         text not null,                -- 'quiz.attempt.submitted'
  actor_id      bigint references users(id) on delete set null,
  real_actor_id bigint references users(id) on delete set null, -- "logged in as"
  course_id     bigint references courses(id) on delete set null,
  subject_type  text,                         -- 'quiz_attempt', 'grade', 'course'
  subject_id    bigint,
  related_user_id bigint references users(id) on delete set null,
  ip            inet,
  origin        text check (origin in ('web','cli','api','queue')),
  data          jsonb not null default '{}',
  primary key (id, occurred_at)
) partition by range (occurred_at);
-- monthly partitions created by a scheduled job; indexes per partition on
-- (course_id, occurred_at), (actor_id, occurred_at), (subject_type, subject_id)
```
- `subject_type` + `subject_id` is a deliberate, documented polymorphic pointer: a log must survive deletion of its subject. Restrict `subject_type` with a check constraint to a known list.
- Retention per university setting (for example 3 years), applied by dropping old partitions, not by `DELETE`.
- Reports ("who has not opened", "views per item", "course activity") read from this table, with materialised views refreshed nightly for heavy aggregates. No `stats_*` tables.
- Settings changes, role changes and grade overrides write both their own history table (grade history is in the gradebook design) and an audit event.

### 4.5 Reports
- v1: fixed reports as Query Builder classes with Excel export (Laravel Excel or OpenSpout streamed for large files on the `reports` queue).
- Later, if a builder is added: `reports` (id, name, source enum/check, settings jsonb, owner FK), `report_columns` (report_id FK cascade, column_key, position, aggregation check), `report_filters`, `report_audiences` (report_id FK, audience_type check, role_id / cohort_id / user_id nullable FKs with a check that exactly one is set), `report_schedules` and a real join table `report_schedule_audiences` instead of a JSON list.

### 4.6 Course copy, import and backup
- Course copy and "import from another course" are database operations in an Action class run on the `imports` queue, wrapped in a transaction per section, recorded in `course_copies` (source_course_id FK, target_course_id FK, options jsonb, status check, started_at, finished_at, requested_by FK, report jsonb). Files are copied by reference (content hash), not duplicated.
- Moodle `.mbz` import (later): `moodle_imports` (id, course_id FK nullable, uploaded_file_id FK, moodle_release text, status check (`uploaded`,`analysed`,`importing`,`done`,`failed`), summary jsonb (counts of imported/skipped by type), id_map stored in a temporary table or Redis during the run, created_by FK, timestamps). No serialised controller objects.
- Whole-site backup is an operations task: `pg_dump` per university database plus object-storage versioning, documented for self-hosted installs.

### 4.7 Dashboard, navigation, blocks
- No block tables. Dashboard widgets are React components chosen by the product. If users may hide or reorder widgets later, store it in `user_preferences` as a typed `dashboard_layout` value.
- "Recently accessed" and "starred courses": `course_user_stars` (user_id FK cascade, course_id FK cascade, primary key (user_id, course_id), created_at) and `recent_course_visits` (user_id, course_id, visited_at; keep last 10 per user).

### 4.8 Search
- v1: PostgreSQL full-text search with generated `tsvector` columns on `courses` and `questions`, a `simple` configuration plus an `unaccent`-like normalisation function for Arabic-script letter variants. GIN indexes.
- Later: Laravel Scout + Meilisearch with one index per university (prefix), fed by model events through the queue (not Eloquent Observers, per BadinanSoft convention: dispatch from Actions).

### 4.9 Privacy, policies, recycle bin, language overrides
- Recycle bin: `deleted_at timestamptz` soft deletes only on `courses`, `course_sections`, `activities`, `quizzes`, `assignments`, `questions`; a nightly job hard-deletes after 30 days with FK `on delete cascade` doing the cleanup. No separate bin tables.
- Policies (later): `policies` (id, slug unique), `policy_versions` (policy_id FK cascade, version int, title jsonb per locale, body jsonb per locale, published_at, optional bool), `policy_acceptances` (policy_version_id FK, user_id FK cascade, accepted_at timestamptz, on_behalf_of_user_id nullable FK, unique (policy_version_id, user_id)).
- Privacy (later): each module implements a `PersonalDataProvider` interface (export, delete per user); `privacy_requests` (user_id FK, type check (`export`,`delete`), status check, approved_by FK, timestamps, export_file_id FK).
- Language overrides: `translation_overrides` (locale check in 5 locales, key text, value text, updated_by FK, unique (locale, key)), merged over shipped JSON at cache-build time.

### 4.10 General rules for this area
- `bigint` identity keys, real FKs with explicit `on delete` (`cascade` for owned children, `set null` for actors in logs, `restrict` for courses with grades).
- `timestamptz` for every time; `jsonb` only for truly variable data (audit `data`, report `settings`), validated by spatie/laravel-data DTOs.
- Status columns as text with check constraints (or PostgreSQL enums for very stable sets).
- No serialised PHP anywhere. No lists in columns where a join table fits.
- Logs partitioned by month with retention by dropping partitions.
- No plugin-owned tables in v1. If a plugin system comes later, require plugins to ship Laravel migrations with real FKs to core tables and a declared uninstall path.
