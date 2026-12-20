# 06. Database: communication, notifications, calendar, logging, analytics, AI, web services, payments

Source: Moodle 5.3.2 `install.xml` files (`public/lib/db/install.xml` and plugin `db/install.xml`), via `/home/claude/work/moodle-tables.json`.

## In short

- About 100 tables in this area (97 counted, excluding `user_preferences` and `config_plugins` used for settings). The ones that matter for Kani are `messages`/`message_conversations*`, `notifications`, `event`, `logstore_standard_log`, `ai_*` and `external_tokens`.
- Biggest problem: `logstore_standard_log` grows forever (retention off by default), uses int timestamps, a polymorphic context link and a text `other` blob; deletes run in 1-day chunks for 5 minutes a night.
- Messaging carries dead weight: legacy `message` and `message_read` tables (pre-3.5) and the old `log`, `events_queue*` tables are still created on every install.
- Kani proposal: one `notifications` table plus a `notification_deliveries` table (one row per channel attempt, incl. WhatsApp), user channel preferences, and an `activity_log` table **range-partitioned by month** on `occurred_at` with retention done by dropping partitions.

---

## 1. Table list by sub-area

### 1.1 Messaging (conversations)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `message_conversations` | One row per conversation (private, group, self) | `type` (1 individual, 2 group, 3 self), `name`, `convhash` (sha1 of sorted member ids for 1-to-1 lookup), `component`+`itemtype`+`itemid` (e.g. `core_group/groups/<groupid>`), `contextid`, `enabled` |
| `message_conversation_members` | Who is in a conversation | `conversationid`, `userid` |
| `messages` | Every message sent in any conversation | `conversationid`, `useridfrom`, `subject`, `fullmessage`, `fullmessagehtml`, `smallmessage`, `fullmessageformat`, `fullmessagetrust`, `customdata`, `timecreated` |
| `message_user_actions` | Per-user state of a message: read or deleted | `userid`, `messageid`, `action` (1 read, 2 deleted); unique (userid, messageid, action) |
| `message_conversation_actions` | Per-user state of a conversation: muted (action 1). Starring is stored in the separate `favourites` table (`core_favourites`) | `userid`, `conversationid`, `action` |
| `message_contacts` | Accepted contacts | `userid`, `contactid`; unique pair |
| `message_contact_requests` | Pending contact requests | `userid`, `requesteduserid`; unique pair |
| `message_users_blocked` | Blocked users | `userid`, `blockeduserid`; unique pair |
| `message` (legacy) | Pre-3.5 unread messages and notifications | same as messages + `useridto`, `notification` flag. Kept only for `migrate_message_data` task |
| `message_read` (legacy) | Pre-3.5 read messages | as above + `timeread` |

### 1.2 Notifications and outputs

| Table | Purpose | Key columns |
| --- | --- | --- |
| `notifications` | One row per notification to one user | `useridfrom`, `useridto`, `subject`, `fullmessage`, `fullmessagehtml`, `smallmessage`, `component`, `eventtype`, `contexturl`, `contexturlname`, `timeread` (null = unread), `customdata` (JSON text), `timecreated` |
| `message_providers` | Registry of notification types | `component`, `name`, `capability` (who may receive) |
| `message_processors` | Registry of outputs | `name` (popup, email, airnotifier, sms), `enabled` |
| `message_popup` | Popup read state for legacy `message` rows | `messageid`, `isread` |
| `message_popup_notifications` | Which notifications show in popup | `notificationid` |
| `message_email_messages` | Queue of messages waiting for the email digest | `useridto`, `conversationid`, `messageid` |
| `user_devices` | Registered mobile devices | `userid`, `appid`, `platform`, `pushid`, `uuid`, `publickey` |
| `message_airnotifier_devices` | Push enabled per device | `userdeviceid` (unique), `enable` |
| `messageinbound_handlers` | Reply-by-email handler types | `component`, `classname`, `defaultexpiration` |
| `messageinbound_datakeys` | Secret keys used in reply addresses | `handler`, `datavalue`, `datakey`, `expires` |
| `messageinbound_messagelist` | Pending reply verification | `messageid`, `userid`, `address` |
| `tool_monitor_rules` / `_subscriptions` / `_history` / `_events` | Event monitor rules, subscribers, sent history, matched events | `eventname`, `frequency`, `timewindow`, `ruleid`, `userid`, `cmid` |

User preferences per provider x output are **not** a table: they are rows in `user_preferences` named like `message_provider_mod_assign_assign_notification_enabled` with a comma-separated list of outputs as value. Admin defaults are in `config_plugins` (`message` plugin, names like `mod_assign_assign_notification_locked`).

### 1.3 Calendar, blog, notes, comments

| Table | Purpose | Key columns |
| --- | --- | --- |
| `event` | Every calendar entry (site, category, course, group, user, module events) | `name`, `description`, `eventtype` (site/category/course/group/user/due/open/close...), `type` (0 standard, 1 action), `categoryid`, `courseid`, `groupid`, `userid`, `component`, `modulename`+`instance` (polymorphic link to the activity), `timestart`, `timeduration`, `timesort` (for action events), `repeatid`, `subscriptionid`, `uuid`, `priority` (user overrides), `visible`, `location` |
| `event_subscriptions` | Imported iCal URL subscriptions | `url`, `categoryid`/`courseid`/`groupid`/`userid`, `eventtype`, `pollinterval`, `lastupdated` |
| `post` | Shared table for blog entries and notes | `module` ('blog' or 'notes'), `userid` (author for blog, **subject student for notes**), `courseid`, `groupid`, `moduleid`, `coursemoduleid`, `subject`, `summary`, `content`, `publishstate` (draft/site/public for blogs; personal/course/site for notes), `uniquehash`, `rating`, `attachment` |
| `blog_association` | Link a blog entry to a course or activity context | `contextid`, `blogid` |
| `blog_external` | External RSS blogs imported into a user blog | `userid`, `url`, `filtertags`, `timefetched` |
| `comments` | Generic comments on anything | `contextid`, `component`, `commentarea`, `itemid`, `content`, `userid` |
| `block_rss_client` | External RSS feeds for the RSS block | `userid`, `url`, `shared`, `skipuntil` |
| `user_private_key` | Secret keys for RSS and other cookieless scripts | `script`, `value`, `userid`, `instance`, `iprestriction`, `validuntil` |

### 1.4 Events and logging

| Table | Purpose | Key columns |
| --- | --- | --- |
| `logstore_standard_log` | One row per event (the activity log) | `eventname` (PHP class name), `component`, `action`, `target`, `objecttable`+`objectid`, `crud` (c/r/u/d), `edulevel` (0 other, 1 teaching, 2 participating), `contextid`, `contextlevel`, `contextinstanceid`, `userid`, `courseid`, `relateduserid`, `realuserid` (when "logged in as"), `anonymous`, `other` (JSON or serialized PHP), `origin` (web/cli/ws/restore), `ip`, `timecreated` |
| `log` (legacy) | Pre-2.7 log | `time`, `userid`, `course`, `module`, `cmid`, `action`, `url`, `info` |
| `log_display` (legacy) | How to display legacy log rows | `module`, `action`, `mtable`, `field` |
| `log_queries` | Debug log of DB queries (only when enabled) | `sqltext`, `sqlparams`, `backtrace`, `exectime` |
| `events_handlers` / `events_queue` / `events_queue_handlers` (legacy) | The pre-2.6 event system | `eventname`, `handlerfile`, `eventdata` (serialized) |
| `config_log` | Admin setting changes | `userid`, `plugin`, `name`, `value`, `oldvalue`, `timemodified` |
| `task_log` | Scheduled/adhoc task runs | `classname`, `timestart`, `timeend`, `dbreads`, `dbwrites`, `result`, `output`, `hostname`, `pid` |

### 1.5 Analytics

| Table | Purpose | Key columns |
| --- | --- | --- |
| `analytics_models` | Model definitions | `target` (class name), `indicators` (JSON array of class names, text), `timesplitting`, `predictionsprocessor`, `contextids` (JSON text), `enabled`, `trained` |
| `analytics_models_log` | Evaluation history | `modelid`, `score`, `info`, `dir` |
| `analytics_predictions` | One prediction per sample per time range | `modelid`, `contextid`, `sampleid`, `rangeindex`, `prediction`, `predictionscore`, `calculations` (text) |
| `analytics_prediction_actions` | What a teacher did with a prediction (useful, not useful, fixed) | `predictionid`, `userid`, `actionname` |
| `analytics_indicator_calc` | Cached indicator values | `contextid`, `sampleorigin`, `sampleid`, `indicator`, `value`, `starttime`, `endtime` |
| `analytics_train_samples` / `analytics_predict_samples` | Which samples were used | `modelid`, `analysableid`, `timesplitting`, `sampleids` (**JSON list of ids in text**) |
| `analytics_used_analysables` | Which courses were analysed | `modelid`, `action`, `analysableid` |
| `analytics_used_files` | Exported training files | `modelid`, `fileid`, `action` |

### 1.6 AI

| Table | Purpose | Key columns |
| --- | --- | --- |
| `ai_providers` | Provider instances (OpenAI, Anthropic, ...) | `name`, `provider` (plugin name), `enabled`, `config` (JSON text incl. API key), `actionconfig` (JSON text) |
| `ai_policy_register` | Users who accepted the AI policy | `userid` (unique), `contextid`, `timeaccepted` |
| `ai_action_register` | One row per AI call | `actionname`, `actionid` (row in the action table), `success`, `userid`, `contextid`, `courseid`, `provider`, `model`, `prompttokens`, `completiontokens`, `errorcode`, `errormessage`, `timecreated`, `timecompleted` |
| `ai_action_generate_text` | Details of generate-text calls | `prompt`, `responseid`, `fingerprint`, `generatedcontent`, `finishreason` |
| `ai_action_summarise_text` | Same shape for summaries | same |
| `ai_action_explain_text` | Same shape for explanations | same |
| `ai_action_generate_image` | Image calls | `prompt`, `numberimages`, `quality`, `aspectratio`, `style`, `sourceurl`, `revisedprompt` |

### 1.7 Web services, OAuth server, tokens

| Table | Purpose | Key columns |
| --- | --- | --- |
| `external_functions` | Registry of callable functions | `name`, `classname`, `methodname`, `component`, `capabilities` (comma list), `services` (comma list, up to 1333 chars) |
| `external_services` | Groups of functions | `name`, `shortname`, `enabled`, `restrictedusers`, `requiredcapability`, `downloadfiles`, `uploadfiles` |
| `external_services_functions` | Functions in a service | `externalserviceid`, `functionname` (**by name, not id**) |
| `external_services_users` | Users allowed for restricted services | `externalserviceid`, `userid`, `iprestriction`, `validuntil` |
| `external_tokens` | Web service tokens | `token` (plain text), `privatetoken`, `tokentype` (permanent/embedded), `userid`, `externalserviceid`, `sid` (session id for embedded), `contextid`, `creatorid`, `iprestriction`, `validuntil`, `lastaccess`, `name` |
| `rest_api_tokens` (5.x) | Personal access tokens for the new REST API | `name`, `token` (unique), `userid`, `scopes` (text), `expirytime`, `revoked`, `lastaccessed`, `lastaccessip`, `timeexpirywarned` |
| `oauth2_server_clients` (5.x) | Third-party apps allowed to use Moodle as OAuth server | `clientidentifier` (unique), `isconfidential`, `granttypes` (comma list), `ispkcerequired`, `scopes`, `status` |
| `oauth2_server_client_secrets` | Client secrets with expiry | `clientidentifier`, `secret`, `expirytime`, `revoked` |
| `oauth2_server_client_redirect_uris` | Allowed callback URIs | `clientidentifier`, `uri` |
| `oauth2_server_client_auth_codes` / `_access_tokens` / `_refresh_tokens` / `_granted_scopes` | Issued codes and tokens | `identifier`, `userid`, `scopes`, `expirytime`, `revoked` |

### 1.8 Payments, SMS, communication rooms, portfolios, MNet

| Table | Purpose | Key columns |
| --- | --- | --- |
| `payment_accounts` | Merchant accounts | `name`, `idnumber`, `contextid`, `enabled`, `archived` |
| `payment_gateways` | Gateway config per account | `accountid`, `gateway`, `enabled`, `config` (JSON text with secrets) |
| `payments` | Completed payments | `component`+`paymentarea`+`itemid` (what was paid for, e.g. enrol_fee instance), `userid`, `amount` (**char(20)**), `currency`, `accountid`, `gateway` |
| `paygw_paypal` | PayPal order id per payment | `paymentid` (unique), `pp_orderid` |
| `sms_gateways` | SMS gateway instances | `name`, `gateway`, `enabled`, `config` (JSON text) |
| `sms_messages` | Every SMS sent | `recipientnumber`, `content`, `component`, `messagetype`, `recipientuserid`, `issensitive`, `gatewayid`, `status` |
| `communication` | One chat room per course/group | `contextid`, `instanceid`+`component`+`instancetype`, `provider`, `roomname`, `active` |
| `communication_user` | Members to sync to the room | `commid`, `userid`, `synced`, `deleted` |
| `matrix_room` | Matrix room id | `commid`, `roomid`, `topic` |
| `communication_customlink` | Custom link URL | `commid`, `url` |
| `portfolio_instance` / `_config` / `_user` / `_log` / `_tempdata` | Portfolio plugins, settings (name/value rows), per-user settings, export log, temp export data | `plugin`, `name`, `value`, `caller_class`, `data` |
| `mnet_host`, `mnet_application`, `mnet_service`, `mnet_rpc`, `mnet_remote_rpc`, `mnet_service2rpc`, `mnet_remote_service2rpc`, `mnet_host2service`, `mnet_session`, `mnet_sso_access_control`, `mnet_log` | Moodle Network peers, published RPC functions, SSO sessions, remote logs | `wwwroot`, `public_key`, `functionname`, `xmlrpcpath`, `token` |

---

## 2. Relationships

**Declared in install.xml (as XMLDB "foreign" keys).** Moodle writes these in install.xml but does **not** create real database FK constraints; they are documentation only. Declared examples:

- `messages.conversationid -> message_conversations.id`, `messages.useridfrom -> user.id`
- `message_conversation_members.conversationid -> message_conversations.id`, `.userid -> user.id`
- `message_user_actions.messageid -> messages.id`; `message_conversation_actions.conversationid -> message_conversations.id`
- `message_contacts`, `message_contact_requests`, `message_users_blocked`: both user columns -> `user.id`
- `notifications.useridto -> user.id` (but `useridfrom` is **not** declared; it can be a negative core user id such as noreply)
- `message_email_messages.messageid -> messages.id`, `.conversationid -> message_conversations.id`
- `message_popup_notifications.notificationid -> notifications.id`
- `message_airnotifier_devices.userdeviceid -> user_devices.id` (unique)
- `event.categoryid -> course_categories.id`, `event.subscriptionid -> event_subscriptions.id`
- `logstore_standard_log.contextid/userid/courseid/relateduserid/realuserid` -> `context`/`user`/`course`
- `ai_action_register.userid -> user.id`, `.courseid -> course.id`; `ai_policy_register.userid -> user.id`
- `analytics_*.modelid -> analytics_models.id`; `analytics_predictions.contextid -> context.id`
- `external_tokens.userid/externalserviceid/contextid/creatorid`; `external_services_functions.externalserviceid`
- `payments.accountid -> payment_accounts.id`; `payment_gateways.accountid`; `paygw_paypal.paymentid`
- `oauth2_server_client_*` link by `clientidentifier` (a string) to `oauth2_server_clients.clientidentifier`

**Implied only by naming (not declared).**

- `event.courseid`, `event.groupid`, `event.userid`, `event.repeatid` (points to another `event.id`), `event.modulename + event.instance` (points to a row in `assign`, `quiz`, ... decided at run time)
- `message_popup.messageid` (to legacy `message`), `message_read.*`, `message.*`
- `ai_action_register.actionname + actionid` -> row in `ai_action_<actionname>` (polymorphic)
- `ai_action_register.contextid` (not declared), `ai_action_register.provider` is a plugin name, not a link to `ai_providers.id`
- `comments.contextid + component + commentarea + itemid` -> anything
- `post.userid`, `post.groupid`, `post.moduleid` (`usermodified`, `courseid`, `coursemoduleid` are declared)
- `message_conversations.component + itemtype + itemid` -> a group
- `payments.component + paymentarea + itemid` -> e.g. `enrol` instance
- `external_services_functions.functionname` -> `external_functions.name` (text join)
- `tool_monitor_subscriptions.courseid/cmid/userid`, `tool_monitor_rules.courseid/userid`
- `analytics_*.analysableid` (usually a course id), `sampleid` (meaning depends on the target)
- `mnet_*` tables: almost nothing declared (`mnet_host2service.hostid/serviceid`, `mnet_service2rpc.*`, `mnet_log.hostid`)
- `user_preferences` rows for notification preferences: link by **name string** to `message_providers`

---

## 3. Diagrams

### 3.1 Messaging and notifications

```mermaid
erDiagram
    user ||--o{ message_conversation_members : "is member"
    message_conversations ||--o{ message_conversation_members : has
    message_conversations ||--o{ messages : contains
    user ||--o{ messages : sends
    messages ||--o{ message_user_actions : "read or deleted by"
    user ||--o{ message_user_actions : does
    message_conversations ||--o{ message_conversation_actions : "muted by"
    user ||--o{ message_contacts : has
    user ||--o{ message_contact_requests : requests
    user ||--o{ message_users_blocked : blocks
    message_conversations ||--o{ message_email_messages : "digest queue"
    messages ||--o{ message_email_messages : queued
    user ||--o{ notifications : receives
    notifications ||--o| message_popup_notifications : "shown in popup"
    message_providers ||--o{ notifications : "type (by component+eventtype)"
    user ||--o{ user_devices : registers
    user_devices ||--o| message_airnotifier_devices : "push enabled"
    groups ||--o| message_conversations : "group chat (itemid)"

    message_conversations {
        int id PK
        int type "1 private 2 group 3 self"
        char convhash
        char component
        char itemtype
        int itemid
        int contextid
        int enabled
    }
    messages {
        int id PK
        int conversationid FK
        int useridfrom FK
        text fullmessage
        text fullmessagehtml
        text smallmessage
        text customdata
        int timecreated
    }
    message_user_actions {
        int id PK
        int userid FK
        int messageid FK
        int action "1 read 2 deleted"
    }
    notifications {
        int id PK
        int useridfrom
        int useridto FK
        char component
        char eventtype
        text subject
        text fullmessagehtml
        text contexturl
        int timeread
        int timecreated
    }
    message_providers {
        int id PK
        char component
        char name
        char capability
    }
    user_devices {
        int id PK
        int userid FK
        char platform
        char pushid
        char uuid
    }
```

### 3.2 Calendar, blog, notes, comments

```mermaid
erDiagram
    course ||--o{ event : "course events"
    course_categories ||--o{ event : "category events"
    groups ||--o{ event : "group events"
    user ||--o{ event : "user events"
    event ||--o{ event : "repeatid series"
    event_subscriptions ||--o{ event : imports
    course_modules ||--o{ event : "modulename+instance"
    user ||--o{ post : "writes (blog) or is subject (notes)"
    course ||--o{ post : "notes scope"
    post ||--o{ blog_association : "linked to"
    context ||--o{ blog_association : target
    user ||--o{ blog_external : imports
    context ||--o{ comments : "contextid+component+area+itemid"
    user ||--o{ comments : writes

    event {
        int id PK
        text name
        char eventtype
        int type "0 standard 1 action"
        int categoryid FK
        int courseid
        int groupid
        int userid
        char modulename
        int instance
        int timestart
        int timeduration
        int timesort
        int repeatid
        int subscriptionid FK
        int priority
    }
    event_subscriptions {
        int id PK
        char url
        int courseid FK
        int userid FK
        int pollinterval
        int lastupdated
    }
    post {
        int id PK
        char module "blog or notes"
        int userid
        int courseid FK
        char subject
        text content
        char publishstate
    }
    comments {
        int id PK
        int contextid
        char component
        char commentarea
        int itemid
        text content
        int userid FK
    }
```

### 3.3 Logging and analytics

```mermaid
erDiagram
    user ||--o{ logstore_standard_log : "actor (userid)"
    user ||--o{ logstore_standard_log : "relateduserid"
    user ||--o{ logstore_standard_log : "realuserid (login as)"
    course ||--o{ logstore_standard_log : courseid
    context ||--o{ logstore_standard_log : contextid
    user ||--o{ config_log : changes
    user ||--o{ task_log : runs
    analytics_models ||--o{ analytics_models_log : evaluated
    analytics_models ||--o{ analytics_predictions : produces
    analytics_predictions ||--o{ analytics_prediction_actions : "teacher acts"
    context ||--o{ analytics_predictions : about
    context ||--o{ analytics_indicator_calc : cached
    analytics_models ||--o{ analytics_train_samples : trains
    analytics_models ||--o{ analytics_predict_samples : predicts
    analytics_models ||--o{ analytics_used_analysables : uses
    tool_monitor_rules ||--o{ tool_monitor_subscriptions : has
    tool_monitor_subscriptions ||--o{ tool_monitor_history : sent

    logstore_standard_log {
        int id PK
        char eventname
        char component
        char action
        char target
        char objecttable
        int objectid
        char crud
        int edulevel
        int contextid FK
        int contextlevel
        int contextinstanceid
        int userid FK
        int courseid FK
        int relateduserid FK
        int realuserid FK
        text other
        char origin
        char ip
        int timecreated
    }
    analytics_models {
        int id PK
        char target
        text indicators
        char timesplitting
        int enabled
        int trained
    }
    analytics_predictions {
        int id PK
        int modelid FK
        int contextid FK
        int sampleid
        int rangeindex
        number prediction
        number predictionscore
    }
    config_log {
        int id PK
        int userid FK
        char plugin
        char name
        text value
        text oldvalue
        int timemodified
    }
```

### 3.4 AI, web services, payments

```mermaid
erDiagram
    user ||--o| ai_policy_register : accepts
    user ||--o{ ai_action_register : requests
    course ||--o{ ai_action_register : "in course"
    ai_action_register ||--o| ai_action_generate_text : "actionname+actionid"
    ai_action_register ||--o| ai_action_summarise_text : "actionname+actionid"
    ai_action_register ||--o| ai_action_explain_text : "actionname+actionid"
    ai_action_register ||--o| ai_action_generate_image : "actionname+actionid"
    external_services ||--o{ external_services_functions : groups
    external_functions ||--o{ external_services_functions : "by name"
    external_services ||--o{ external_services_users : allows
    external_services ||--o{ external_tokens : "token for"
    user ||--o{ external_tokens : owns
    user ||--o{ rest_api_tokens : owns
    oauth2_server_clients ||--o{ oauth2_server_client_secrets : has
    oauth2_server_clients ||--o{ oauth2_server_client_access_tokens : issues
    payment_accounts ||--o{ payment_gateways : configures
    payment_accounts ||--o{ payments : receives
    user ||--o{ payments : pays
    payments ||--o| paygw_paypal : "paypal order"

    ai_providers {
        int id PK
        char name
        char provider
        int enabled
        text config
        text actionconfig
    }
    ai_action_register {
        int id PK
        char actionname
        int actionid
        int success
        int userid FK
        int contextid
        int courseid FK
        char provider
        char model
        int prompttokens
        int completiontokens
        int timecreated
    }
    external_tokens {
        int id PK
        char token
        int tokentype
        int userid FK
        int externalserviceid FK
        char iprestriction
        int validuntil
        int lastaccess
    }
    rest_api_tokens {
        int id PK
        char token
        int userid FK
        text scopes
        int expirytime
        int revoked
    }
    payments {
        int id PK
        char component
        char paymentarea
        int itemid
        int userid FK
        char amount
        char currency
        int accountid FK
    }
```

---

## 4. Design problems

| # | Problem | Evidence |
| --- | --- | --- |
| 1 | **Activity log grows forever by default.** Retention 0 = never; cleanup deletes 1 day per loop for max 5 minutes per night, so enabling retention late takes weeks and leaves bloat. No partitioning. | `logstore_standard.loglifetime` default 0 (`public/admin/tool/log/store/standard/settings.php` line 50); `cleanup_task.php` loop with `time() > $start + 300` |
| 2 | **Wide, denormalised log rows.** Each row repeats `eventname` (up to 255 chars PHP class name), `component`, `action`, `target`, `objecttable`, plus `contextid` and its `contextlevel` and `contextinstanceid`. Strings repeated hundreds of millions of times. | `logstore_standard_log` 21 fields |
| 3 | **Polymorphic object link in logs.** `objecttable` + `objectid` point to any table; no way to enforce or join cleanly. | `logstore_standard_log.objecttable/objectid` |
| 4 | **Serialized or JSON text in `other`.** Older rows hold PHP `serialize()` output; newer ones JSON only if `jsonformat` is on. Not queryable. | `logstore_standard_log.other`, `logstore_standard/jsonformat` |
| 5 | **Only 3 log indexes**, none on `relateduserid` or `contextid` alone; "all actions on this student" and "all actions in this activity" scan big ranges. The `user-module` index has 6 columns, costly on every insert. | indexes `timecreated`, `course-time`, `user-module` |
| 6 | **Integer Unix timestamps everywhere** (no time zone type, no date functions, Year 2038 at int(10) on some DBs). | every `time*` column, e.g. `event.timestart`, `notifications.timecreated` |
| 7 | **Declared FKs are not enforced.** Orphan rows are normal (e.g. notifications for deleted users). | XMLDB "foreign" keys are not created as constraints |
| 8 | **Legacy tables still installed.** `message`, `message_read`, `message_popup`, `log`, `log_display`, `events_handlers`, `events_queue`, `events_queue_handlers` exist on new 5.3 installs. | `public/lib/db/install.xml`; only used by migration tasks |
| 9 | **Notifications and messages duplicate content columns.** `subject`, `fullmessage`, `fullmessagehtml`, `smallmessage` stored in full per recipient: one forum post to 500 students = 500 copies of the HTML. | `notifications.fullmessagehtml` |
| 10 | **Popup layer is a separate table** just to say "this notification is visible in popup". | `message_popup_notifications` (2 columns) |
| 11 | **No delivery tracking.** No record of whether the email or push for a notification was sent, failed or bounced. | no table; email output sends and forgets |
| 12 | **Notification preferences as string-named user_preferences** with comma lists (`popup,email`). Cannot query "who has email off" cheaply; renaming a provider orphans preferences. | `user_preferences.name = message_provider_<component>_<name>_enabled` |
| 13 | **`event` table mixes five scopes and two kinds** (standard and action events) with nullable scope columns and a polymorphic `modulename`+`instance`. Module events are copies of activity dates that must be kept in sync by each module. | `event.eventtype`, `event.type`, `event.modulename/instance` |
| 14 | **`post` table shared by blogs and notes** with different meaning of `userid` and `publishstate` per module. | `post.module`, `post.publishstate` |
| 15 | **Generic comments with 4-part polymorphic key.** | `comments.contextid/component/commentarea/itemid` |
| 16 | **Comma-separated / JSON id lists in text.** | `analytics_train_samples.sampleids`, `analytics_models.indicators`, `analytics_models.contextids`, `external_functions.capabilities`, `external_functions.services` (char 1333), `oauth2_server_clients.granttypes` |
| 17 | **Secrets stored as plain JSON text.** API keys in provider config, gateway secrets in config. | `ai_providers.config`, `payment_gateways.config`, `sms_gateways.config` |
| 18 | **Tokens stored in plain text** (old web service tokens). Anyone with DB read access can use them. | `external_tokens.token` char(128) |
| 19 | **Polymorphic AI action table split.** `ai_action_register.actionname + actionid` points to one of four near-identical tables (three have the same 6 columns). Full prompts (may contain student text) stored forever. | `ai_action_generate_text`, `ai_action_summarise_text`, `ai_action_explain_text` |
| 20 | **`ai_action_register.provider` is a plugin name**, not the provider instance; if a site has two OpenAI instances you can't tell which was used. | `ai_action_register.provider` char(100) |
| 21 | **Money as text.** | `payments.amount` char(20) |
| 22 | **Text joins.** Service functions joined by function name; OAuth tables joined by `clientidentifier` string. | `external_services_functions.functionname`, `oauth2_server_client_*.clientidentifier` |
| 23 | **Three overlapping API token systems** in 5.x: `external_tokens`, `rest_api_tokens`, OAuth `oauth2_server_client_access_tokens`. | tables above |
| 24 | **Per-plugin name/value config tables.** | `portfolio_instance_config`, `portfolio_instance_user` |
| 25 | **MNet: 11 tables, almost no keys, for an obsolete feature**, still installed. | `mnet_*` |

---

## 5. How Kani should do it

General rules (all tables in the university's own database; no `tenant_id`):

- `bigint` identity PKs (or ULIDs for public-facing ids), real FKs with explicit `ON DELETE`, `timestamptz` everywhere, PostgreSQL `enum`-like `text` + `CHECK` constraints (easier to migrate than native enums), JSONB only for genuinely variable payloads.
- Secrets in Laravel encrypted casts (or env/vault), never plain JSON. API tokens stored as SHA-256 hashes (Sanctum does this).
- No legacy tables, no generic polymorphic comments. Where polymorphism is needed (notifications pointing at "the thing"), use Laravel morph columns with a **morph map** (short stable names) and accept no FK there.

### 5.1 Notifications design (in-app, email, web push, WhatsApp)

**Idea**: separate *what happened* (notification, one per recipient, small) from *how it was delivered* (one row per channel attempt). Body text is rendered from a type + JSON data at display time in the reader's locale (5 locales, RTL), not stored as HTML per recipient. That fixes problems 9, 10, 11, 12.

```sql
-- Registry is code (an enum/class per type), mirrored in a table for admin defaults.
create table notification_types (
    key            text primary key,               -- 'assignment.graded', 'announcement.posted'
    category       text not null,                  -- 'grades', 'deadlines', 'announcements', 'discussions', 'account'
    priority       text not null default 'normal' check (priority in ('critical','normal','low')),
    default_channels text[] not null,              -- {'database','mail','webpush','whatsapp'}
    locked_channels  text[] not null default '{}', -- admin-forced channels (Moodle "forced")
    disabled_channels text[] not null default '{}' -- admin-disallowed channels
);

create table notification_preferences (            -- only rows where the user differs from default
    user_id     bigint not null references users(id) on delete cascade,
    type_key    text   not null references notification_types(key) on delete cascade,
    channel     text   not null check (channel in ('database','mail','webpush','whatsapp','sms')),
    enabled     boolean not null,
    primary key (user_id, type_key, channel)
);

create table user_notification_settings (
    user_id          bigint primary key references users(id) on delete cascade,
    email_digest     text not null default 'off' check (email_digest in ('off','daily','weekly')),
    quiet_from       time, quiet_to time,               -- local time; critical bypasses
    timezone         text not null default 'Asia/Baghdad',
    whatsapp_number  text,                              -- E.164, verified
    whatsapp_opt_in_at timestamptz,                     -- explicit consent required
    locale           text not null default 'ckb'
);

create table notifications (                        -- Laravel database channel, extended
    id            uuid primary key,
    user_id       bigint not null references users(id) on delete cascade,
    type_key      text   not null references notification_types(key),
    course_id     bigint references courses(id) on delete cascade,  -- for per-course mute and filtering
    actor_id      bigint references users(id) on delete set null,
    subject_type  text, subject_id bigint,          -- morph-mapped: 'assignment', 'announcement' (no FK)
    data          jsonb not null,                   -- params for localized rendering, deep link
    read_at       timestamptz,
    created_at    timestamptz not null default now()
);
create index on notifications (user_id, created_at desc);
create index notifications_unread on notifications (user_id) where read_at is null;

create table notification_deliveries (
    id              bigint generated always as identity primary key,
    notification_id uuid not null references notifications(id) on delete cascade,
    channel         text not null check (channel in ('mail','webpush','whatsapp','sms')),
    status          text not null check (status in ('queued','sent','delivered','read','failed','skipped')),
    skip_reason     text,                           -- 'quiet_hours','pref_off','no_number','rate_limited','digest'
    provider_message_id text,                       -- WAHA message id, SES id, push endpoint response
    attempts        smallint not null default 0,
    last_error      text,
    queued_at timestamptz not null default now(), sent_at timestamptz, delivered_at timestamptz
);
create index on notification_deliveries (status, queued_at) where status in ('queued','failed');

create table push_subscriptions (                   -- PWA web push (replaces user_devices)
    id         bigint generated always as identity primary key,
    user_id    bigint not null references users(id) on delete cascade,
    endpoint   text not null unique,
    p256dh_key text not null, auth_token text not null,
    user_agent text, last_used_at timestamptz,
    created_at timestamptz not null default now()
);

create table course_notification_mutes (            -- missing in Moodle
    user_id bigint references users(id) on delete cascade,
    course_id bigint references courses(id) on delete cascade,
    primary key (user_id, course_id)
);
```

**Flow (Laravel)**: an Action (e.g. `ReleaseGradesAction`) dispatches `AssignmentGraded` notifications to recipients in chunks on the `notifications` queue (never the exam queue). A `ResolveChannels` step applies: type defaults, admin locks, user preferences, course mute, quiet hours (non-critical WhatsApp/push are deferred to quiet_to; in-app always written), digest (mail marked `skipped/digest` and collected by a daily job). Each channel is its own queued job writing to `notification_deliveries`.

**WhatsApp via WAHA specifics**:
- Send only to verified numbers with an explicit opt-in timestamp; store opt-out when the user replies STOP.
- Per-number rate limit (e.g. 1 message per 3 to 5 seconds, daily cap) with a Redis limiter; a big announcement to 3,000 students goes out over a period, so it should default to in-app + push, with WhatsApp for `critical` types only (deadline in 24 hours, exam time change, grades released).
- Templates per type and locale, short text plus deep link, no grades or personal data in the WhatsApp text (phones are shared; WhatsApp previews show on lock screens).
- Record WAHA webhook acks (`sent`, `delivered`, `read`) into `notification_deliveries`.
- Health check: if the WAHA session is logged out or banned, mark channel unavailable and fall back to email/push; show an admin alert.

**Retention**: delete read notifications after 6 months and all after 12 (configurable, like Moodle's `messagingdeletereadnotificationsdelay`); deliveries after 90 days. Volume is modest (a 20,000-student university with ~10 notifications per student per week is about 10 million rows per year), so a plain table with a daily delete is fine; partition only if it passes ~50 million rows.

**Announcements** get their own table (`announcements`: course_id nullable for site-wide, author_id, title, body, audience JSONB (groups/roles), publish_at, pinned_until) and fan out through the pipeline above.

### 5.2 Activity log design (PostgreSQL monthly partitions)

Goals: fast insert (about 200 to 600 writes per second during an exam, batched through a queue), fast "this student in this course" and "this course in this date range" queries, retention by dropping whole months.

```sql
create table activity_log (
    id           bigint generated always as identity,
    occurred_at  timestamptz not null default now(),
    event        text not null,           -- short stable key: 'course.viewed', 'quiz.attempt_submitted'
    actor_id     bigint,                  -- no FK: partitions + user deletion; anonymise instead
    real_actor_id bigint,                 -- set when "log in as" / impersonation
    related_user_id bigint,               -- e.g. the student whose grade changed
    course_id    bigint,
    subject_type text, subject_id bigint, -- morph-mapped short names
    origin       text not null default 'web' check (origin in ('web','api','cli','queue','sis')),
    ip           inet,
    properties   jsonb,                   -- small; never full content
    primary key (id, occurred_at)         -- partition key must be in PK
) partition by range (occurred_at);

-- One partition per month, created ahead by a scheduled job (or pg_partman):
create table activity_log_2027_01 partition of activity_log
    for values from ('2027-01-01') to ('2027-02-01');

create index on activity_log (course_id, occurred_at desc);
create index on activity_log (actor_id, occurred_at desc);
create index on activity_log (related_user_id, occurred_at desc) where related_user_id is not null;
create index on activity_log (subject_type, subject_id, occurred_at desc);
create index on activity_log using brin (occurred_at);   -- cheap for date scans
```

Notes:

- **Why no FKs**: FKs to `users` would block user deletion and slow inserts; instead, on account deletion (privacy request) run an anonymise job: `update activity_log set actor_id = null, ip = null where actor_id = ?` across live partitions.
- **Event names**: short dotted keys (`course.viewed`) instead of PHP class names, saves space and is stable across refactors. Keep a PHP enum `ActivityEvent` as the registry with a "level" (teaching / participating / admin) like Moodle's `edulevel`.
- **Write path**: Actions call `ActivityLogger::record()`, which pushes to a Redis list; a queue worker bulk-inserts every second (Moodle's `buffersize` idea, but out of the request). During exams, autosave requests do **not** log each autosave; only attempt start, submit and time-out are logged (autosaves are in Redis and the attempt table).
- **Retention**: setting `activity_log_retention_months` (default 13; minimum 6). A monthly job does `alter table activity_log detach partition activity_log_2025_11 concurrently;` then optionally exports it to compressed CSV/Parquet in the university's storage bucket for archive, then `drop table`. Instant, no bloat, no VACUUM FULL. Compare Moodle's 5-minute nightly deletes.
- **Rollups for reports**: a nightly job fills `course_user_activity_daily (course_id, user_id, day, views, actions, last_seen_at)`; "last access", inactive-student lists and participation reports read this small table, not the log. Also keeps `course_user.last_accessed_at` on the enrolment row (update at most once per 5 minutes per user via Redis throttle).
- **Separate tables for audit-grade history**: grade changes stay in `grade_history` (gradebook design) and admin setting changes in `settings_audit` (`user_id`, `key`, `old_value jsonb`, `new_value jsonb`, `changed_at`), which are kept for the life of the course/site and not dropped with log partitions.
- **MySQL fallback** (if the brief's database question goes to MySQL): MySQL partitioning needs the partition key in every unique key and does not allow FKs on partitioned tables either; the same design works with `PARTITION BY RANGE (TO_DAYS(occurred_at))`, but no BRIN or partial indexes.

### 5.3 Calendar

- Do not copy dates into an `event` table. Generate the deadline view and iCal feed with a SQL `UNION` over the source tables (`assignments.due_at`, `quizzes.open_at/close_at`, per-student overrides) filtered by the student's enrolments and groups; cache per user in Redis for 5 minutes.
- Later, manual events get their own table: `calendar_events (id, scope check in ('site','course','group','user'), course_id fk, group_id fk, user_id fk, title, description, starts_at timestamptz, ends_at timestamptz, rrule text, location)` with a `CHECK` that the right scope column is set.
- iCal feed: `calendar_feed_tokens (user_id pk fk, token_hash, created_at, last_used_at)`; regenerate on demand.

### 5.4 AI (for when the paid service ships)

```sql
create table ai_requests (
    id            bigint generated always as identity primary key,
    user_id       bigint not null references users(id) on delete cascade,    -- the teacher
    course_id     bigint references courses(id) on delete set null,
    feature       text not null check (feature in ('question_drafts','essay_feedback','summary','kurdish_tools')),
    subject_type  text, subject_id bigint,     -- e.g. 'assignment_submission' 123 (morph map)
    status        text not null check (status in ('pending','completed','failed','approved','rejected','edited_and_approved')),
    service_request_id text,                   -- id at BadinanSoft AI service, for support
    model         text,
    input_tokens  integer, output_tokens integer,
    error         text,
    reviewed_by   bigint references users(id) on delete set null,
    reviewed_at   timestamptz,
    created_at    timestamptz not null default now()
);
create table ai_drafts (                       -- the output waiting for approval
    id            bigint generated always as identity primary key,
    ai_request_id bigint not null references ai_requests(id) on delete cascade,
    kind          text not null,               -- 'question','feedback','summary'
    payload       jsonb not null,              -- structured draft (e.g. question with options)
    applied_to_type text, applied_to_id bigint -- set only when the teacher approves
);
create table ai_policy_acceptances (user_id bigint primary key references users(id) on delete cascade, policy_version int not null, accepted_at timestamptz not null);
create table ai_settings_course (course_id bigint primary key references courses(id) on delete cascade, enabled boolean not null default true, features text[] not null default '{}');
```

Differences from Moodle: one requests table instead of a register plus one table per action; a review step (`approved`/`rejected`, `reviewed_by`) that Moodle doesn't have; drafts are deleted 30 days after review (raw prompts containing student text are not stored at all); quotas come from the service plus a local `ai_requests` count per teacher per day.

### 5.5 API tokens (SIS sync in v1)

- Use Laravel Sanctum `personal_access_tokens` (hashed tokens, `abilities` JSON, `expires_at`, `last_used_at`) for the SIS integration user, with abilities like `sis:read`, `sis:write`, plus IP allow-list in a small `api_clients` table (`name`, `allowed_ips cidr[]`, `token_id fk`, `created_by`).
- One token system only. Add OAuth (Passport) later for the Flutter app and partners.

### 5.6 Things not to build

Legacy tables, MNet, portfolios, RSS keys, blog tables, generic comments, external functions registry, payment tables (until the training-centre market; then `payments.amount numeric(12,2)` or integer minor units, `currency char(3)`, gateway secrets encrypted).
