# Database: users, authentication, roles, enrolment, groups and cohorts (Moodle 5.3.2)

## In short

- About 75 tables serve this area: 11 for accounts, 24 for login and security (OAuth 2 client and server, MFA, policies, tokens), 13 for the context/role/capability model, 2 core enrolment tables plus 17 plugin tables (15 of them for LTI), 4 for groups, 2 for cohorts, 2 for user tours.
- The heart is the **context tree** (`context.path` like `/1/3/57/812`) plus **role assignments and role capability rows per context**. It is flexible and slow: every permission check walks the path for every role the user holds, and the results are cached per session with a "dirty contexts" invalidation table.
- Moodle declares foreign keys in `install.xml` but never creates them in the database (`public/lib/ddl/sql_generator.php` line 89: `$foreign_keys = false`). Integrity lives in PHP.
- Kani should replace it with **fixed roles in code**, **four scope levels** (site, organisation unit, course, later activity), one `course_members` table that merges enrolment and course role, and **sources** on each membership so SIS sync, manual and self enrolment can coexist safely.

Paths are relative to `/home/claude/src/moodle/`. Core tables are in `public/lib/db/install.xml`; plugin tables in each plugin's `db/install.xml`. Table names below drop the `mdl_` prefix.

---

## 1. Table list

### 1.1 Accounts and profile (core, `public/lib/db/install.xml`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `user` | One row per person (48 columns) | `auth` (plugin name), `username` (unique with `mnethostid`), `password` (hash), `idnumber` (external ID, not unique), names (`firstname`, `lastname`, `middlename`, `alternatename`, phonetic), `email` (not unique), `confirmed`, `suspended`, `deleted`, `policyagreed`, `lang`, `timezone`, `theme`, mail and forum preferences, `firstaccess`, `lastaccess`, `lastlogin`, `currentlogin`, `lastip`, `picture` |
| `user_preferences` | Name/value preferences | `userid`, `name`, `value` (text); unique (`userid`, `name`) |
| `user_info_category` | Categories of custom profile fields | `name`, `sortorder` |
| `user_info_field` | Custom profile field definitions | `shortname`, `datatype`, `categoryid`, `required`, `locked`, `visible`, `forceunique`, `signup`, `param1`..`param5` |
| `user_info_data` | Custom field values | `userid`, `fieldid`, `data` (text for every type); unique (`userid`, `fieldid`) |
| `user_lastaccess` | Last visit per user per course | `userid`, `courseid`, `timeaccess` |
| `user_password_history` | Old password hashes for reuse limit | `userid`, `hash` |
| `user_password_resets` | Password reset tokens | `userid`, `token`, `timerequested` |
| `user_private_key` | Keys for cookieless URLs (RSS, calendar feed) | `script`, `value`, `userid`, `instance`, `iprestriction`, `validuntil` |
| `user_devices` | Mobile app devices for push | `userid`, `appid`, `pushid`, `uuid`, `platform`, `publickey` |
| `sessions` | Database session store | `sid` (unique), `userid`, `sessdata` (serialized PHP), `firstip`, `lastip` |

### 1.2 Login, external identity and security

| Table | Component | Purpose | Key columns |
| --- | --- | --- | --- |
| `oauth2_issuer` | core | An identity provider (Microsoft, Google, custom OIDC) | `clientid`, `clientsecret` (plain text), `baseurl`, `loginscopes`, `alloweddomains`, `enabled`, `showonloginpage`, `requireconfirmation`, `servicetype` |
| `oauth2_endpoint` | core | Provider URLs (authorize, token, userinfo, discovery) | `issuerid`, `name`, `url` |
| `oauth2_user_field_mapping` | core | Provider claim to Moodle field | `issuerid`, `externalfield`, `internalfield` |
| `oauth2_system_account` | core | Site-wide service account for a provider (for OneDrive, Google Drive repositories) | `issuerid` (unique), `refreshtoken`, `grantedscopes` |
| `oauth2_access_token` | core | Cached system access token | `issuerid`, `token`, `expires` |
| `oauth2_refresh_token` | core | Per-user refresh tokens | `userid`, `issuerid`, `token`, `scopehash` |
| `oauth2_server_*` (7 tables) | core (new in 5.3) | Moodle acting as an OAuth 2 server: clients, secrets, redirect URIs, auth codes, access/refresh tokens, granted scopes | `client_id`, hashed secrets, expiry |
| `auth_oauth2_linked_login` | auth_oauth2 | External logins linked to an account | `userid`, `issuerid`, `username` (provider subject), `email`, `confirmtoken`; unique (`userid`, `issuerid`, `username`) |
| `auth_lti_linked_login` | auth_lti | LTI platform identities linked to an account | `userid`, `issuer`, `sub` (+ SHA-256 copies for indexing) |
| `external_tokens` | core | Web service tokens | `token`, `userid`, `externalserviceid`, `contextid`, `validuntil`, `iprestriction` |
| `external_services_users` | core | Users allowed on restricted services | `externalserviceid`, `userid` |
| `rest_api_tokens` | core (new in 5.3) | Personal access tokens for the REST API | `token` (unique), `userid`, `scopes`, `expirytime`, `revoked` |
| `tool_mfa` | tool_mfa | A user's configured factor | `userid`, `factor` (name), `secret`, `label`, `lastverified`, `revoked`, `lockcounter` |
| `tool_mfa_secrets` | tool_mfa | One-time codes (email, SMS) | `userid`, `factor`, `secret`, `expiry`, `sessionid` |
| `tool_mfa_auth` | tool_mfa | Last successful MFA per user | `userid`, `lastverified` |
| `tool_policy` | tool_policy | A policy document | `sortorder`, `currentversionid` |
| `tool_policy_versions` | tool_policy | Versions of a policy | `policyid`, `type`, `audience`, `optional`, `agreementstyle`, `revision`, `content`, `archived` |
| `tool_policy_acceptances` | tool_policy | Who accepted which version | `policyversionid`, `userid`, `status`, `lang`, `usermodified` (on-behalf acceptance); unique (`policyversionid`, `userid`) |

### 1.3 Access control: contexts, roles, capabilities

| Table | Purpose | Key columns |
| --- | --- | --- |
| `context` | One node per protectable object | `contextlevel` (10 system, 30 user, 40 category, 50 course, 70 module, 80 block), `instanceid` (ID in the table the level implies), `path` (`/1/3/57`), `depth`, `locked`; unique (`contextlevel`, `instanceid`) |
| `context_temp` | Scratch table to rebuild paths and depths | `path`, `depth`, `locked` |
| `capabilities` | Every capability string (768 in 5.3.2) | `name` (unique), `captype` (read/write), `contextlevel`, `component`, `riskbitmask` |
| `role` | Role definitions | `shortname` (unique), `name`, `archetype`, `sortorder` |
| `role_capabilities` | A role's permission for a capability in a context (system context = role definition; other contexts = overrides) | `roleid`, `contextid`, `capability` (string), `permission` (0 inherit, 1 allow, -1 prevent, -1000 prohibit); unique (`roleid`, `contextid`, `capability`) |
| `role_assignments` | User holds role in context | `roleid`, `contextid`, `userid`, `component` + `itemid` (which plugin created it, e.g. `enrol_meta` + enrol instance ID), `modifierid`, `sortorder` |
| `role_context_levels` | Levels where a role may be assigned | `roleid`, `contextlevel` |
| `role_names` | Per-context rename of a role (e.g. "Lecturer" in one course) | `roleid`, `contextid`, `name` |
| `role_allow_assign` | Role A may assign role B | `roleid`, `allowassign` |
| `role_allow_override` | Role A may override role B | `roleid`, `allowoverride` |
| `role_allow_switch` | Role A may switch to role B | `roleid`, `allowswitch` |
| `role_allow_view` | Role A may see role B | `roleid`, `allowview` |
| `cache_flags` | Shared table; holds "dirty contexts" and "dirty users" timestamps that force permission cache reloads | `flagtype`, `name`, `value`, `expiry` |
| `tool_cohortroles` | Assign a user a role over every member of a cohort (in their user contexts) | `cohortid`, `roleid`, `userid` |

Site administrators are not in any table: they are the comma-separated `siteadmins` value in `config` (`public/lib/accesslib.php` line 730).

### 1.4 Enrolment

| Table | Component | Purpose | Key columns |
| --- | --- | --- | --- |
| `enrol` | core | One enrolment method instance in a course | `enrol` (plugin name), `courseid`, `status` (0 enabled, 1 disabled), `roleid`, `enrolperiod`, `enrolstartdate`, `enrolenddate`, `expirynotify`, `password` (plain-text key), `cost` (char), `currency`, generic `customint1..8`, `customchar1..3`, `customdec1..2`, `customtext1..4` |
| `user_enrolments` | core | User enrolled through an instance | `enrolid`, `userid`, `status` (0 active, 1 suspended), `timestart`, `timeend` (0 = no end), `modifierid`; unique (`enrolid`, `userid`) |
| `enrol_flatfile` | enrol_flatfile | Queued future-dated CSV actions | `action`, `roleid`, `userid`, `courseid`, `timestart`, `timeend` |
| `enrol_paypal` | enrol_paypal | PayPal IPN transactions | `courseid`, `userid`, `instanceid`, `txn_id`, `payment_status`, ... (21 columns) |
| `enrol_lti_*` (15 tables) | enrol_lti | Publishing courses as LTI tools: legacy 1.1/2.0 (`lti2_consumer`, `lti2_context`, `lti2_nonce`, `lti2_resource_link`, `lti2_share_key`, `lti2_tool_proxy`, `lti2_user_result`, `tool_consumer_map`) and 1.3 (`app_registration`, `deployment`, `context`, `resource_link`, `user_resource_link`) plus `tools` and `users` | Out of Kani v1 scope; listed for completeness |

Paid enrolment (`enrol_fee`) stores its payments in the core `payments` and `payment_accounts` tables (payment area, not covered here).

### 1.5 Groups and cohorts

| Table | Purpose | Key columns |
| --- | --- | --- |
| `groups` | A group inside a course | `courseid`, `idnumber` (not unique), `name`, `enrolmentkey` (plain text), `picture`, `visibility` (0 all, 1 members, 2 own, 3 none), `participation` |
| `groups_members` | User in group | `groupid`, `userid`, `component` + `itemid` (plugin that manages the membership), `timeadded`; unique (`userid`, `groupid`) |
| `groupings` | Named set of groups in a course | `courseid`, `name`, `idnumber`, `configdata` (text) |
| `groupings_groups` | Group in grouping | `groupingid`, `groupid` (no unique key) |
| `cohort` | Site or category-level set of users | `contextid` (system or category context), `name`, `idnumber` (not unique), `visible`, `component`, `theme` |
| `cohort_members` | User in cohort | `cohortid`, `userid`; unique |
| `customfield_data` (shared) | Custom field values for groups, groupings and cohorts (5.x) | `fieldid`, `instanceid`, `contextid`, typed value columns |

Group messaging has no column on `groups`: it is a row in `message_conversations` with `component = 'core_group'`, `itemtype = 'groups'`, `itemid = groups.id` (`public/group/lib.php` around line 318).

### 1.6 User tours

| Table | Purpose | Key columns |
| --- | --- | --- |
| `tool_usertours_tours` | A tour matched to a URL pattern | `name`, `pathmatch`, `enabled`, `configdata` (JSON text: roles, themes, filters) |
| `tool_usertours_steps` | Steps of a tour | `tourid`, `targettype`, `targetvalue` (CSS selector), `content`, `configdata` |

---

## 2. Relationships

### 2.1 Declared vs implied keys

| Link | Declared in install.xml? | Enforced in database? |
| --- | --- | --- |
| `role_assignments.userid` -> `user.id`, `.roleid` -> `role.id`, `.contextid` -> `context.id` | Yes | No (index only) |
| `role_capabilities.capability` -> `capabilities.name` | Yes, on a string | No |
| `user_enrolments.enrolid` -> `enrol.id`, `.userid` -> `user.id` | Yes | No |
| `enrol.courseid` -> `course.id`, `enrol.roleid` -> `role.id` | Yes | No |
| `groups_members.groupid`, `.userid`; `cohort_members.*`; `groupings_groups.*` | Yes | No |
| `user_preferences.userid`, `user_info_data.userid` / `.fieldid`, `user_lastaccess.userid` / `.courseid`, `user_info_field.categoryid` | **No** (naming only) | No |
| `tool_mfa.userid`, `tool_cohortroles.cohortid` / `.roleid` / `.userid` | **No** | No |
| `context.instanceid` -> `course.id` / `course_categories.id` / `course_modules.id` / `block_instances.id` / `user.id` depending on `contextlevel` | **No** (polymorphic) | No |
| `role_assignments.component` + `.itemid` -> e.g. `enrol.id` when `component = 'enrol_meta'` | **No** (polymorphic) | No |
| `groups_members.component` + `.itemid` -> enrolment instance that created the membership | **No** | No |
| `cohort.component` -> owning plugin | **No** | No |
| `user.mnethostid` -> `mnet_host.id` | **No** (MNet removed from core in 5.x but column remains in the unique key) | No |

Moodle's DDL generator never creates foreign key constraints (`public/lib/ddl/sql_generator.php` lines 89 and 982); declared foreign keys become plain indexes. Deleting a course or user relies on PHP clean-up code (`delete_user()` in `public/lib/moodlelib.php`, `delete_course()`), so orphans are common after failed upgrades or plugin uninstalls.

### 2.2 How a user ends up teaching or studying in a course

1. `enrol` row: the course has a method (manual, self, cohort, meta, database...).
2. `user_enrolments` row: the user is enrolled through that method, with status and dates.
3. `role_assignments` row in the course's `context` row: the user holds Student or Teacher. Plugins that sync set `component` and `itemid` so they can remove only what they created.
4. Permission comes from `role_capabilities` rows for that role in the system context and in every context on the path down to the activity.

Enrolment and role are independent. A user can be enrolled with no role (invisible in most lists), or have a role with no enrolment ("Other users"). Code must join both every time it lists participants (`get_enrolled_join()` in `public/lib/enrollib.php` line 1575).

### 2.3 Diagram: accounts and login

```mermaid
erDiagram
    user ||--o{ user_preferences : has
    user ||--o{ user_info_data : has
    user_info_field ||--o{ user_info_data : defines
    user_info_category ||--o{ user_info_field : groups
    user ||--o{ user_lastaccess : visits
    user ||--o{ user_password_history : had
    user ||--o{ user_password_resets : requests
    user ||--o{ user_private_key : owns
    user ||--o{ user_devices : registers
    user ||--o{ sessions : opens
    user ||--o{ auth_oauth2_linked_login : links
    oauth2_issuer ||--o{ auth_oauth2_linked_login : issues
    oauth2_issuer ||--o{ oauth2_endpoint : exposes
    oauth2_issuer ||--o{ oauth2_user_field_mapping : maps
    oauth2_issuer ||--o{ oauth2_refresh_token : grants
    user ||--o{ oauth2_refresh_token : holds
    user ||--o{ external_tokens : holds
    user ||--o{ rest_api_tokens : holds
    user ||--o{ tool_mfa : configures
    user ||--o{ tool_mfa_secrets : receives
    user ||--o| tool_mfa_auth : verified
    tool_policy ||--o{ tool_policy_versions : versions
    tool_policy_versions ||--o{ tool_policy_acceptances : accepted
    user ||--o{ tool_policy_acceptances : accepts

    user {
        int id PK
        string auth
        string username
        string password
        string idnumber
        string firstname
        string lastname
        string email
        int suspended
        int deleted
        int mnethostid
        int lastaccess
    }
    user_preferences {
        int id PK
        int userid
        string name
        text value
    }
    user_info_field {
        int id PK
        string shortname
        string datatype
        int categoryid
        text param1
    }
    user_info_data {
        int id PK
        int userid
        int fieldid
        text data
    }
    oauth2_issuer {
        int id PK
        string name
        text clientid
        text clientsecret
        text alloweddomains
    }
    auth_oauth2_linked_login {
        int id PK
        int userid FK
        int issuerid FK
        string username
    }
    tool_mfa {
        int id PK
        int userid
        string factor
        string secret
        int lockcounter
    }
    tool_policy_acceptances {
        int id PK
        int policyversionid FK
        int userid FK
        int status
        string lang
    }
```

### 2.4 Diagram: contexts, roles and capabilities

```mermaid
erDiagram
    context ||--o{ context : "parent via path"
    context ||--o{ role_assignments : "scope of"
    context ||--o{ role_capabilities : "override in"
    context ||--o{ role_names : "rename in"
    context ||--o{ cohort : owns
    role ||--o{ role_assignments : granted
    role ||--o{ role_capabilities : defines
    role ||--o{ role_context_levels : "assignable at"
    role ||--o{ role_names : renamed
    role ||--o{ role_allow_assign : "may assign"
    role ||--o{ role_allow_override : "may override"
    role ||--o{ role_allow_switch : "may switch"
    role ||--o{ role_allow_view : "may view"
    capabilities ||--o{ role_capabilities : "by name"
    user ||--o{ role_assignments : holds
    course ||--|| context : "level 50"
    course_categories ||--|| context : "level 40"
    course_modules ||--|| context : "level 70"
    cohort ||--o{ tool_cohortroles : "target of"
    role ||--o{ tool_cohortroles : grants
    user ||--o{ tool_cohortroles : receives

    context {
        int id PK
        int contextlevel
        int instanceid
        string path
        int depth
        int locked
    }
    role {
        int id PK
        string shortname
        string archetype
        int sortorder
    }
    capabilities {
        int id PK
        string name
        string captype
        int contextlevel
        int riskbitmask
    }
    role_capabilities {
        int id PK
        int roleid FK
        int contextid FK
        string capability FK
        int permission
    }
    role_assignments {
        int id PK
        int roleid FK
        int contextid FK
        int userid FK
        string component
        int itemid
    }
    role_names {
        int id PK
        int roleid FK
        int contextid FK
        string name
    }
```

### 2.5 Diagram: enrolment, groups, cohorts

```mermaid
erDiagram
    course ||--o{ enrol : "has methods"
    role ||--o{ enrol : "default role"
    enrol ||--o{ user_enrolments : enrols
    user ||--o{ user_enrolments : "enrolled via"
    course ||--o{ groups : contains
    course ||--o{ groupings : contains
    groups ||--o{ groups_members : has
    user ||--o{ groups_members : "member of"
    groupings ||--o{ groupings_groups : bundles
    groups ||--o{ groupings_groups : "in"
    cohort ||--o{ cohort_members : has
    user ||--o{ cohort_members : "member of"
    cohort ||--o{ enrol : "synced by customint1"
    course ||--o{ enrol : "meta source by customint1"
    groups ||--o{ message_conversations : "group chat"

    enrol {
        int id PK
        string enrol
        int courseid FK
        int status
        int roleid FK
        string password
        string cost
        int customint1
        int customint2
        text customtext1
    }
    user_enrolments {
        int id PK
        int enrolid FK
        int userid FK
        int status
        int timestart
        int timeend
    }
    groups {
        int id PK
        int courseid FK
        string idnumber
        string name
        string enrolmentkey
        int visibility
        int participation
    }
    groups_members {
        int id PK
        int groupid FK
        int userid FK
        string component
        int itemid
    }
    groupings {
        int id PK
        int courseid FK
        string name
        text configdata
    }
    cohort {
        int id PK
        int contextid FK
        string name
        string idnumber
        string component
        int visible
    }
    cohort_members {
        int id PK
        int cohortid FK
        int userid FK
    }
```

The `cohort ||--o{ enrol` and `course ||--o{ enrol` lines are implied only: cohort sync and meta link store the cohort ID or source course ID in `enrol.customint1`.

---

## 3. How the permission model works, and what it costs

### 3.1 The algorithm

`has_capability($cap, $context, $user)` (`public/lib/accesslib.php` lines 432 and 788):

1. Site admin? Check the user ID against the `siteadmins` config string. If yes, allow (unless `$doanything = false`).
2. Load the user's **accessdata**: every role assignment of the user, keyed by context path, plus the implicit "Authenticated user" role at system. For the logged-in user this lives in the session (`$USER->access`).
3. Split the target context's path (`/1/3/57/812`) into all ancestors.
4. If the user switched role on any ancestor, use only that role plus the default user role.
5. Otherwise collect every role assigned on any ancestor.
6. Load role definitions (`role_capabilities` rows for those roles on all those paths; cached in MUC).
7. For each role, walk from the target context up to system and take the first non-inherit value. Any Prohibit anywhere denies. Any role ending on Allow grants.

### 3.2 Where it hurts

| Cost | Why | Evidence |
| --- | --- | --- |
| Every check is O(roles x depth) in PHP, and pages do hundreds of checks | Course page, navigation, blocks and every activity check several capabilities each | `has_capability_in_accessdata()` loops roles x paths |
| Session-sized permission cache, rebuilt on any change above you | A change in a category marks that context path dirty in `cache_flags`; every user with an assignment at or below reloads accessdata on the next request. A change at system level reloads everyone | Comment block at `public/lib/accesslib.php` lines 89 to 95; `get_user_accessdata()` line 975 |
| Lists of "who can do X here" are heavy SQL | `get_enrolled_sql()` / `get_with_capability_sql()` join `user`, `user_enrolments`, `enrol`, `role_assignments`, `context` (with `path LIKE` for ancestors) and `role_capabilities`, then subtract Prohibits. Activity time windows are evaluated in the query (`timestart < now AND (timeend = 0 OR timeend > now)`) so results cannot be cached for long | `public/lib/enrollib.php` lines 1489 to 1640 |
| Materialised path maintenance | Moving a category rewrites `path` and `depth` for every descendant context (courses, activities, blocks, user-less); a full rebuild uses `context_temp` | `context_temp` comment in install.xml; `build_context_path()` |
| Context rows for everything | One row per course, category, activity, block and user. A 30,000-student university with 3,000 courses easily has 200,000 to 500,000 context rows, many never used for permissions | `context` table design |
| String-keyed capabilities | `role_capabilities.capability` repeats strings like `mod/assign:viewgrades` in every row; joins are on varchar | install.xml key `capability -> capabilities.name` |
| Two sources of truth for "is a student" | Enrolment (`user_enrolments` + `enrol.status`) and role (`role_assignments`) must both be right | `get_enrolled_join()` |
| Hard to support | Overrides at category, course and activity levels combine invisibly; Moodle needs a "Check permissions" tool to explain a single decision | `public/admin/roles/check.php` |

### 3.3 What universities actually need

From the region's Moodle sites and the brief's role list, a university needs:

| Need | Moodle way | Needed in Kani |
| --- | --- | --- |
| Site admin (IT) | `siteadmins` config | Yes |
| Faculty / college / department managers (dean, head of department, quality assurance) | Manager role on a course category | Yes, scoped to an organisation unit; often read-only (view courses and grades, not edit) |
| Teacher (lecturer) | Editing teacher in course | Yes |
| Non-editing teacher / teaching assistant | Non-editing teacher in course, often limited to own groups | Yes, with a per-course switch "assistants can grade" |
| Student | Student in course | Yes |
| Guest | Guest role + guest enrolment | Yes, read-only for public courses (later) |
| External examiner / observer | Custom role, "Other users" | Useful: read-only course viewer |
| Per-activity custom permissions | Overrides | Rarely; replace with a few named settings |
| Custom roles invented by admins | Define roles | Rarely; later |

---

## 4. Design problems (with evidence)

1. **No enforced foreign keys anywhere.** `public/lib/ddl/sql_generator.php` `$foreign_keys = false`. `role_assignments.userid`, `user_enrolments.enrolid`, `groups_members.groupid` all declared but unenforced. Several links are not even declared: `user_preferences.userid`, `user_info_data.userid`, `user_info_data.fieldid`, `user_lastaccess.courseid`, `tool_mfa.userid`, `tool_cohortroles.*`.
2. **Polymorphic links.** `context.instanceid` points to five different tables depending on `contextlevel`. `role_assignments.component` + `itemid`, `groups_members.component` + `itemid`, `cohort.component`, and group chat via `message_conversations.itemtype = 'groups'` all point to rows that no key describes.
3. **Site admins stored as a comma-separated ID list in config.** `$CFG->siteadmins`, parsed in `is_siteadmin()` (`public/lib/accesslib.php` line 730). No audit trail, no FK, invisible to SQL reports.
4. **Generic "custom" columns with plugin-defined meaning.** `enrol.customint1..8`, `customchar1..3`, `customdec1..2`, `customtext1..4`. For self enrolment `customint1` = use group keys, `customint2` = unenrol after inactivity, `customint3` = max enrolled, `customint4` = send welcome message, `customint5` = cohort restriction, `customint6` = allow new enrolments, `customtext1` = welcome text (`public/enrol/self/lib.php` lines 421 to 426, 895 to 989). For cohort sync and meta link `customint1` is a cohort ID or a course ID: a foreign key hidden in a generic integer.
5. **Generic parameters for custom profile fields.** `user_info_field.param1..param5` mean different things per field type; `user_info_data.data` stores every value (dates, booleans, menu choices) as text.
6. **Wide `user` table mixing concerns.** 48 columns: identity, contact (`phone1`, `phone2`, `address`, `city`), preferences (`mailformat`, `maildigest`, `autosubscribe`, `trackforums`, `theme`, `calendartype`, `lang`), activity (`firstaccess`, `lastaccess`, `lastlogin`, `currentlogin`, `lastip`), and a dead MNet column (`mnethostid`) that is still part of the unique username key.
7. **Soft delete by mangling data.** `user.deleted = 1` and `username` rewritten to `email.timestamp` (`delete_user()`, `public/lib/moodlelib.php` around line 3680). Integer flags without constraints: `user.confirmed`, `suspended`, `deleted`, `policyagreed`, `enrol.status` (where 0 means enabled), `user_enrolments.status`.
8. **Integer Unix timestamps with 0 as "none".** `user_enrolments.timeend = 0` means "no end"; every `time*` column is `int(10)`. No time zone, no NULL semantics, easy to get wrong in reports.
9. **Secrets in plain text.** `enrol.password` (enrolment key), `groups.enrolmentkey`, `oauth2_issuer.clientsecret`, `oauth2_system_account.refreshtoken`, `tool_mfa.secret` (TOTP seed), `enrol_lti_lti2_consumer.secret`.
10. **Wrong types.** `enrol.cost` is `char`; `user.country` free char(2) with no reference table; `user.institution` and `user.department` free text (no link to an organisation structure, so "all students of the Department of Physics" cannot be queried reliably).
11. **Missing uniqueness.** `role_assignments` has no unique key on (`userid`, `roleid`, `contextid`, `component`, `itemid`); `groupings_groups` none on (`groupingid`, `groupid`); `user.idnumber`, `user.email`, `cohort.idnumber` and `groups.idnumber` are not unique, so SIS matching by external ID can hit duplicates.
12. **Duplicated or parallel state.** Enrolment vs role assignment (section 2.2). `user.lastaccess` vs `user_lastaccess` vs the log store. `user.policyagreed` vs `tool_policy_acceptances`. `user.auth` vs `auth_oauth2_linked_login` (one account may log in through several providers, yet has one `auth` value).
13. **Text and serialized blobs.** `sessions.sessdata` (serialized PHP), `groupings.configdata`, `tool_usertours_tours.configdata` and `steps.configdata` (JSON in text), `enrol_lti_lti2_consumer.settings`, `profile`, `toolproxy`.
14. **Materialised path as varchar with LIKE.** `context.path` indexed as text; ancestor/descendant queries use `LIKE '/1/3/%'`; moves rewrite subtrees.
15. **Growth without bounds or with cron clean-up only.** `sessions`, `tool_mfa_secrets`, `user_password_resets`, `enrol_lti_lti2_nonce`, `user_private_key`, `cache_flags` rely on scheduled tasks to purge.
16. **One plugin, fifteen tables.** `enrol_lti_*` keeps both the deprecated LTI 1.1/2.0 schema and the LTI 1.3 schema side by side.

---

## 5. How Kani should do it

All tables live in the university's own database. No `tenant_id` anywhere. PostgreSQL types assumed; MySQL equivalents in brackets where it matters.

### 5.1 Principles

- **Roles are code, not data.** A PHP enum per scope, and an ability map in code (`RoleAbilities::for(CourseRole::Assistant)`). Laravel Gates and Policies read it. No `capabilities` or `role_capabilities` tables in v1.
- **Four scopes:** site, organisation unit (university > college/faculty > department), course, and later activity (for the few named overrides).
- **Enrolment and course role are one row.** `course_members` says who is in a course and in which role.
- **Memberships know their sources.** A child table records every reason a member is in the course (SIS, manual, self, CSV, meta). SIS sync adds and removes only its own sources; a manual enrolment is never wiped by a sync.
- **Real foreign keys** with explicit `ON DELETE`, `timestamptz`, `citext` for usernames and emails, check constraints or native enums, JSONB only for true free-form settings.

### 5.2 Roles

| Scope | Role (enum value) | Typical person | Main abilities |
| --- | --- | --- | --- |
| Site | `site_admin` | University IT | Everything, settings, impersonation |
| Site | `registrar` (optional) | Registration office | Manage users, enrolments, SIS sync, no settings |
| Organisation unit | `org_manager` | Dean, head of department | Create courses in the unit, add teachers, see all courses and grades in the unit |
| Organisation unit | `org_viewer` | Quality assurance, external auditor | Read-only access to courses and grade reports in the unit |
| Course | `teacher` | Lecturer | Edit content, grade, manage members |
| Course | `assistant` | Teaching assistant, non-editing teacher | View, grade if the course allows, limited to own groups if group mode is separate |
| Course | `student` | Student | Participate |
| Course | `viewer` | External examiner, observer | Read-only, sees no student identities unless allowed |
| None | guest | Not logged in | Public courses only (later) |

Per-course switches (columns or a small JSONB `settings` on `courses`): `assistants_can_grade`, `assistants_see_all_groups`, `students_see_participants`. These cover the overrides universities actually use.

Later, if a university needs it: a `role_ability_overrides (role, ability, allowed)` table at site level only, read into a cached map.

### 5.3 Proposed tables

| Table | Purpose | Key columns and constraints |
| --- | --- | --- |
| `users` | Person | `id` bigint identity; `sis_id` text unique nullable (student or staff number from SIS); `username` citext unique; `email` citext, partial unique `WHERE deleted_at IS NULL`; `password` nullable (SSO-only users); name parts `given_name`, `father_name`, `grandfather_name`, `family_name` (Arabic script, as SIS gives them); `name_latin` nullable; `display_name` generated or cached; `phone` (E.164); `locale` enum check (`ckb`, `ku-badini`, `kmr`, `ar`, `en`; exact codes to agree); `status` enum (`active`, `suspended`, `archived`); `preferences` JSONB (theme, interface style, notification channels); `last_login_at` timestamptz; `created_at`, `updated_at`, `deleted_at` (anonymise on delete, keep row for grades) |
| `user_identities` | External logins (Microsoft, Google, LDAP, SAML) | `user_id` FK cascade; `provider` enum; `subject` text; `email_at_link`; unique (`provider`, `subject`) |
| `org_units` | University structure | `id`; `parent_id` FK restrict; `type` enum (`university`, `college`, `department`, `centre`); `code` unique (SIS code); `name` JSONB per locale; `path` ltree (with GiST index) [MySQL: `path` varchar + closure table] |
| `staff_roles` | Site and org-unit role assignments | `user_id` FK cascade; `role` enum (`site_admin`, `registrar`, `org_manager`, `org_viewer`); `org_unit_id` FK cascade, NULL means whole university; check: `site_admin`/`registrar` require NULL; `source` enum (`manual`, `sis`); `assigned_by` FK set null; unique (`user_id`, `role`, `org_unit_id`) with `NULLS NOT DISTINCT` |
| `courses` (owned by the courses area) | Needs `org_unit_id` FK restrict, `sis_code` unique nullable, `term_id`, `group_mode` enum, `archived_at` | |
| `course_members` | Enrolment plus course role | `id`; `course_id` FK cascade; `user_id` FK restrict (users are archived, not deleted); `role` enum (`teacher`, `assistant`, `student`, `viewer`); `status` enum (`active`, `suspended`, `completed`); `starts_at`, `ends_at` timestamptz nullable (NULL = open); `last_accessed_at`; unique (`course_id`, `user_id`); indexes (`user_id`, `status`) for "my courses" and (`course_id`, `role`, `status`) for lists |
| `course_member_sources` | Why a member is in the course | `course_member_id` FK cascade; `source` enum (`manual`, `self`, `sis`, `csv`, `meta`, `cohort`); `source_ref` text (SIS enrolment ID, CSV batch ID, parent course ID); `added_by` FK set null; `created_at`; unique (`course_member_id`, `source`, `source_ref`) |
| `course_enrolment_options` | Self and guest enrolment settings | `course_id` FK cascade; `type` enum (`self`, `guest`); `enabled`; `key` encrypted (Laravel encrypted cast, teachers must see it); `opens_at`, `closes_at`; `max_members`; `default_role`; unique (`course_id`, `type`) |
| `course_groups` | Groups in a course | `course_id` FK cascade; `name`; `sis_code` nullable, unique (`course_id`, `sis_code`); `enrol_key` encrypted nullable; `visibility` enum |
| `course_group_members` | Membership | `group_id` FK cascade; `course_member_id` FK cascade (guarantees the user is in the course, and removes group memberships on unenrol); primary key (`group_id`, `course_member_id`) |
| `student_sets` (later: manual cohorts) | Org-level student groups from SIS (department + stage + study shift + section) | `org_unit_id` FK; `code` unique; `stage` smallint; `shift` enum (`morning`, `evening`; confirm with SIS); `academic_year` |
| `student_set_members` | Members | `student_set_id` FK cascade; `user_id` FK cascade; primary key pair |
| `course_student_set_links` | Auto-enrol a set into a course | `course_id` FK cascade; `student_set_id` FK cascade; `role`; creates `course_member_sources` rows with `source = 'cohort'` |
| `password_reset_tokens`, `personal_access_tokens` | Laravel standard (Fortify, Sanctum) | |
| `two_factor_*` columns on `users` | Fortify TOTP for admins (optional v1) | Encrypted secret and recovery codes |
| `policy_versions`, `policy_acceptances` (later) | One versioned site policy | `policy_acceptances` unique (`policy_version_id`, `user_id`) |
| `audit_events` | Role changes, impersonation, enrolment changes, SIS sync actions | `occurred_at` timestamptz; `actor_id`; `real_actor_id` (impersonation); `subject_type` enum + `subject_id`; `action`; `changes` JSONB; partitioned by month |
| `sis_sync_runs` | One row per sync | `started_at`, `finished_at`, `status`, counts JSONB, `error` |

Sessions, login throttling and permission caches live in Redis, not tables.

### 5.4 Kani diagram

```mermaid
erDiagram
    users ||--o{ user_identities : "logs in with"
    users ||--o{ staff_roles : holds
    org_units ||--o{ org_units : parent
    org_units ||--o{ staff_roles : "scope of"
    org_units ||--o{ courses : owns
    courses ||--o{ course_members : has
    users ||--o{ course_members : "member as"
    course_members ||--o{ course_member_sources : "because of"
    courses ||--o{ course_enrolment_options : offers
    courses ||--o{ course_groups : contains
    course_groups ||--o{ course_group_members : has
    course_members ||--o{ course_group_members : "in"
    org_units ||--o{ student_sets : groups
    student_sets ||--o{ student_set_members : has
    users ||--o{ student_set_members : "in"
    student_sets ||--o{ course_student_set_links : "auto-enrols"
    courses ||--o{ course_student_set_links : "filled by"
    users ||--o{ audit_events : acts

    users {
        bigint id PK
        text sis_id UK
        citext username UK
        citext email
        text given_name
        text father_name
        text family_name
        text name_latin
        enum status
        jsonb preferences
        timestamptz deleted_at
    }
    user_identities {
        bigint id PK
        bigint user_id FK
        enum provider
        text subject
    }
    org_units {
        bigint id PK
        bigint parent_id FK
        enum type
        text code UK
        jsonb name
        ltree path
    }
    staff_roles {
        bigint id PK
        bigint user_id FK
        enum role
        bigint org_unit_id FK
        enum source
    }
    courses {
        bigint id PK
        bigint org_unit_id FK
        text sis_code UK
        enum group_mode
        timestamptz archived_at
    }
    course_members {
        bigint id PK
        bigint course_id FK
        bigint user_id FK
        enum role
        enum status
        timestamptz starts_at
        timestamptz ends_at
    }
    course_member_sources {
        bigint id PK
        bigint course_member_id FK
        enum source
        text source_ref
    }
    course_groups {
        bigint id PK
        bigint course_id FK
        text name
        text sis_code
    }
    course_group_members {
        bigint group_id PK
        bigint course_member_id PK
    }
```

### 5.5 Permission check in Kani

1. `users.status` must be `active` (middleware).
2. Load the user's `staff_roles` once per request (a handful of rows; cache in Redis keyed by user, bust on change).
3. Course action: one indexed lookup on `course_members (course_id, user_id)` (or load all the user's memberships for the dashboard in one query). Map role to abilities from the code map, then apply the course's switches.
4. Org-unit action: allowed if any `staff_roles.org_unit_id` is an ancestor of the course's org unit. With ltree: `course_unit.path <@ staff_unit.path`. The `org_units` table has hundreds of rows, so cache the whole tree in memory per worker (Octane-safe: keyed by university and version, never request data in statics).
5. Lists ("courses a dean sees", "students in my groups") are plain joins with real indexes, not capability SQL.

Result: at most two indexed lookups per request instead of a session-wide access cache with dirty-context invalidation. Every decision is explainable by reading two rows.

### 5.6 SIS sync rules (fits the brief's "SIS sync (read)")

- Match on stable external IDs only: `users.sis_id`, `org_units.code`, `courses.sis_code`, `course_groups.sis_code`, SIS enrolment ID in `course_member_sources.source_ref`. Never match on name or email.
- Idempotent upserts in a queued job, one transaction per course, logged in `sis_sync_runs` and `audit_events`.
- Adding: upsert user, upsert `course_members` (role from SIS: lecturer -> `teacher`, student -> `student`), insert the `sis` source row.
- Removing: delete only the `sis` source row. If no sources remain, set `course_members.status = 'suspended'` (never delete: grades and submissions point at the membership).
- SIS-owned fields (names, `sis_id`, org unit) are read-only in the UI for synced users, like Moodle's auth field locking.
- Staff roles from SIS (head of department) use `staff_roles.source = 'sis'` the same way.

### 5.7 Migration from Moodle (notes for the importer)

- `user` -> `users`: keep `password` hash (SHA-512 crypt verifies with `password_verify()`; peppered sites need the pepper); `idnumber` -> `sis_id` after de-duplication; skip `deleted = 1` rows or import as archived.
- Course categories -> `org_units` (admin maps categories to colleges and departments).
- `user_enrolments` + `role_assignments` in course contexts -> `course_members` (editingteacher -> `teacher`, teacher -> `assistant`, student -> `student`), one `course_member_sources` row per Moodle enrolment instance (`manual`, `self`, `database` -> `sis`, `meta`, `cohort`).
- Manager role assignments on categories -> `staff_roles` with `org_manager`.
- Permission overrides: report them to the admin; do not migrate.
- `groups` / `groups_members` -> `course_groups` / `course_group_members`; groupings dropped in v1.
