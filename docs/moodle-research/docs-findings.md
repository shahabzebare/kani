# Moodle documentation findings (what the code alone does not tell you)

## In short

- Moodle ships two releases a year (April, October). LTS releases are 4.1, 4.5 and 5.3, with 3 years of security fixes. 5.3 (5 Oct 2026) is the current LTS. 6.0 is due 19 Apr 2027.
- Since 4.0 Moodle has been fixing its own interface, not adding big new features. The changes were a new course index and navigation, a visual refresh, subsections, a course overview page and linear navigation. It has also been removing old parts: Chat, Survey, Atto, Oracle, MNet and the Classic theme are gone. On top of that came AI (4.5+), shared question banks (5.0) and the `public/` web root (5.1).
- Moodle 5.3 needs PHP 8.3+ and PostgreSQL 17+ (or MySQL 8.4 / MariaDB 11.4). Moodle's own scaling docs are old and vague. Advice for large quiz exams comes from universities and forums, not from Moodle HQ: stagger start times, use fewer pages and keep questions light.
- Kurdish packs on lang.moodle.org are thin: Sorani (ckb) is 37% translated and Kurmanji (kmr) 1%. Arabic is 100%. Doing Kurdish well is a real gap Kani can fill.
- Paid or separate products hold multi-tenancy, dynamic rules, programs, certifications and certificates (Moodle Workplace), plus app branding and unlimited push (Moodle app Premium).
- In the region, the University of Duhok (Moodle 3.9.2 seen) and the University of Zakho (en/ckb/ar) run old Moodle versions. The KRG Ministry's "Zanko" LMS is a separate, non-Moodle system aimed at Bologna-process records.

Note: the brief for this task said the `public/` directory move came in 5.0. The docs say **5.1** ([5.1 notes](https://moodledev.io/general/releases/5.1), [Installing Moodle](https://docs.moodle.org/503/en/Installing_Moodle)). The source tree here (5.3.2, `public/version.php`) has it.

---

## 1. Release history 4.0 to 5.3 and where Moodle is heading

### Support calendar

Source: [moodledev.io/general/releases](https://moodledev.io/general/releases).

| Version | Released | LTS | Bug fixes until | Security until | Min PHP | Min PostgreSQL / MySQL / MariaDB |
|---|---|---|---|---|---|---|
| 4.0 | 19 Apr 2022 | no | 12 Jun 2023 | 11 Dec 2023 | 7.3 | PG 10 / 5.7 / 10.2.29 |
| 4.1 | 28 Nov 2022 | yes | 11 Dec 2023 | 8 Dec 2025 | 7.4 | PG 12 / 5.7 / 10.4 |
| 4.2 | 24 Apr 2023 | no | 22 Apr 2024 | 7 Oct 2024 | 8.0 | PG 13 / 8.0 / 10.6.7 |
| 4.3 | 9 Oct 2023 | no | 7 Oct 2024 | 21 Apr 2025 | 8.0 | PG 13 / 8.0 / 10.6.7 |
| 4.4 | 22 Apr 2024 | no | 21 Apr 2025 | 8 Dec 2025 | 8.1 | PG 13 / 8.0 / 10.6.7 |
| 4.5 | 7 Oct 2024 | yes | 6 Oct 2025 | 4 Oct 2027 | 8.1 | PG 13 / 8.0 / 10.6.7 |
| 5.0 | 14 Apr 2025 | no | 20 Apr 2026 | 5 Oct 2026 | 8.2 | PG 14 / 8.4 / 10.11 |
| 5.1 | 6 Oct 2025 | no | 5 Oct 2026 | 19 Apr 2027 | 8.2 | PG 15 / 8.4 / 10.11 |
| 5.2 | 20 Apr 2026 | no | 19 Apr 2027 | 4 Oct 2027 | 8.3 | PG 16 / 8.4 / 10.11 |
| 5.3 | 5 Oct 2026 | yes | 4 Oct 2027 | 1 Oct 2029 | 8.3 | PG 17 / 8.4 / 11.4 |
| 6.0 (planned) | 19 Apr 2027 | no | 18 Apr 2028 | 18 Oct 2028 | unverified | unverified |
| 6.1 (planned) | 4 Oct 2027 | unverified | 3 Oct 2028 | 3 Apr 2029 | unverified | unverified |

PHP and database minimums come from each release's notes ([4.0](https://moodledev.io/general/releases/4.0), [4.1](https://moodledev.io/general/releases/4.1), [4.2](https://moodledev.io/general/releases/4.2), [4.3](https://moodledev.io/general/releases/4.3), [4.4](https://moodledev.io/general/releases/4.4), [4.5](https://moodledev.io/general/releases/4.5), [5.0](https://moodledev.io/general/releases/5.0), [5.1](https://moodledev.io/general/releases/5.1), [5.2](https://moodledev.io/general/releases/5.2), [5.3](https://moodledev.io/general/releases/5.3)).

**LTS policy.** Standard releases get 12 months of bug fixes and 6 more months of security fixes. LTS releases keep 12 months of bug fixes but get 3 years of security fixes ([Catalyst explainer](https://www.catalyst-au.net/blog/long-term-support-software-why-choose-it)). From the table, an LTS has come every 4 releases, roughly every 2 years (4.1, 4.5, 5.3). I found no official statement of that cadence (unverified as a policy).

**Upgrade jumps are limited.** 5.0 and 5.1 upgrade only from 4.2.3 or later. 5.2 and 5.3 need 4.4 or later. The Kurdistan sites still on 3.9 (see Local context) need two or three hops to reach current Moodle. That is a migration pitch for Kani.

### Headline features by release

| Release | Added (headline) | Removed / deprecated |
|---|---|---|
| **4.0** (Apr 2022) | New primary/secondary/tertiary navigation; **course index** sidebar with drag-and-drop; collapsible sections; new activity UI; My Courses page; **question versions**, question history, qbank plugin type, custom fields on questions; **Report builder** (ported from Workplace); BigBlueButton in core; LTI 1.3; admin presets. | Jabber, Picasa, Box.net, Flash media player, Word censorship filter, Quiz results block, WebCT/Examview question import. |
| **4.1 LTS** (Nov 2022) | Gradebook: user, single-view and grade summary reports reworked; Database activity presets; TinyMCE 6 integration; BBB guest access; question bank "last used" and in-place rename; XOAUTH2 for mail. | XML-RPC web service removed; IE11 dropped. |
| **4.2** (Apr 2023) | **Revamped Grader report** (search, collapsible columns, group selector); course indentation; TinyMCE 6 default; **bulk activity editing**; MoodleNet sharing; custom quiz question numbers. | Old Assignment 2.2 module, MongoDB/Memcached cache stores, legacy TinyMCE. Legacy log store deprecated. |
| **4.3** (Oct 2023) | Gradebook modal forms and better weight overrides; **activity card redesign**; **Matrix chat** integration (Communication API); **MFA in core**; central LTI tool page; quiz "hide grades" option; content bank copy. | Legacy (web) cron removed; legacy theme selector; MD5 password hashes in backups deprecated. |
| **4.4** (Apr 2024) | **One section per page** layout; Matrix group rooms; welcome messages and inactivity warnings; **Ordering question type in core**; **quiz multiple grades** (e.g. one per section); Boost on **Bootstrap 5**; MFA by SMS; async backups on by default for new sites ([Course backup](https://docs.moodle.org/503/en/Course_backup)). | **Chat and Survey disabled by default** for new installs (MDL-80866). |
| **4.5 LTS** (Oct 2024) | **Subsections** (`mod_subsection`); assignment submissions page revamp; **AI subsystem MVP** (editor text and image generation, course summarise; OpenAI and Azure providers); **SMS subsystem** (AWS gateway); Open Badges 3.0 groundwork; due-soon and overdue notifications; Font Awesome 6. | Many final deprecations; MyISAM code removed. |
| **5.0** (Apr 2025) | **Shared question banks** (`mod_qbank`: questions now live in bank activities, see below); new **course overview page** (replaces per-activity index pages); Open Badges 3.0; SMS notifications; AI: Ollama provider, "Explain" placement, AI usage and policy reports; report builder duplicate. | **Atto editor, Oracle DB, Chat and Survey removed from core**, CAS auth, all **MNet** plugins, PHP ML backend. |
| **5.1** (Oct 2025) | **`public/` web root** (document root must point there; plugins must be moved manually); new **routing engine** for clean URLs; **activity chooser** reorganised by purpose; more index pages moved into course overview; AI access control per course/activity, DeepSeek provider; CAPTCHA on forgot-password. | Course "max sections" setting deprecated. |
| **5.2** (Apr 2026) | New **login and MFA page designs**; new-install defaults (email login, forced login, Course Overview on dashboard); **multiple markers** in assignment; **linear course navigation** redesign; question bank: collapsible categories, move categories between banks; **React base integration, design-system tokens, Composer install, OpenTelemetry**; AI: AWS Bedrock and Gemini providers. | Activities block, subsection pages, MimeTeX, old 2.x-4.4 deprecations removed. |
| **5.3 LTS** (Oct 2026) | **Visual refresh** (new fonts, inline global search, dynamic drawers); **experimental dark mode**; **linear navigation for all courses** (Previous/Next footer); marking workflow with sample marking for multiple markers; **learning outcomes MVP**; **quiz due dates**, Safe Exam Browser screen-capture options, configurable statistics delay; **async course deletion**; AI: **Anthropic Claude provider**, AI user reporting. | **Classic theme removed**; old `\external_*` classes and `FEATURE_GROUPMEMBERSONLY` deprecated. |

The code here agrees with the table. `public/mod/` has no `chat` or `survey` but does have `qbank` and `subsection`. `public/theme/` holds only `boost`. `public/ai/provider/` holds `anthropic, awsbedrock, azureai, deepseek, gemini, ollama, openai`.

### Shared question banks (5.0): what changed and what is confusing

Source: [Question banks in upgraded sites](https://docs.moodle.org/en/Question_banks_in_upgraded_sites), [Sharing question banks](https://docs.moodle.org/503/en/Sharing_question_banks).

- Questions no longer sit in a course, category or system context. They live inside **Question bank activities** (`mod_qbank`), and a course can have several.
- On upgrade, course questions move to "[Course] shared question bank". Category-level questions move into a new course called "Shared teaching resources for category: X". System questions move to the site home page.
- The docs list several migration bugs and confusing results: banks that look empty, questions turning up in courses nobody created, and non-editing teachers who need new capabilities ("Use all questions") granted by hand.
- **For Kani:** a bank as a first-class object, shareable across courses inside one university database, is the model Moodle moved to after 20 years. Kani can start there.

### Direction (where Moodle is heading)

- The roadmap has three strategy areas aimed at FY29 ([LMS roadmap](https://moodledev.io/general/community/roadmap/lmsroadmap)):
  - **Unlocking creativity:** visual refresh, outcomes-first course design.
  - **Facilitating collaboration:** LTI into core, "open AI integrations without vendor lock-in".
  - **Optimising outcomes:** premium marking workflows, a leaner platform, aligning activities with outcomes.
- The roadmap says it is "not, strictly speaking, a delivery plan" ([roadmap](https://moodledev.io/general/community/roadmap)). The product vision page has the same three themes ([product vision](https://moodle.org/product-vision)).
- Technical direction: React islands and design tokens (5.2), a routing engine (5.1), Composer installs, OpenTelemetry, async heavy jobs (course delete, backups). Old JavaScript (YUI, Atto) is being retired.
- **What this means for Kani:** Moodle's recent direction matches Kani's pitch: modern UI, linear navigation, marking workflows, outcomes, many AI providers. Kani's lead has to come from a cleaner product built from scratch, from Kurdish and Arabic, and from exam reliability. Moodle is closing the "dated UI" gap release by release.

---

## 2. System requirements and scaling guidance

### Moodle 5.3 requirements

- **PHP 8.3 minimum, 8.4 supported**, 64-bit only. The `sodium` extension is required and `max_input_vars` must be at least 5000 ([5.3 notes](https://moodledev.io/general/releases/5.3)).
- **Databases:** PostgreSQL 17, MySQL 8.4, MariaDB 11.4, Aurora MySQL 8.0, SQL Server 2019. Oracle was dropped in 5.0.
- **Hardware (docs):** 5 GB disk is a realistic minimum. 2 GHz dual core recommended. 1 GB+ RAM, and 8 GB+ for large production servers. Run separate web and database servers. There is **no per-user sizing rule**; the docs say to run a pilot instead ([Installing Moodle](https://docs.moodle.org/503/en/Installing_Moodle)).
- **Web root:** from 5.1 the web server must serve `public/`. `moodledata` must not be web-reachable.

### Cron

Source: [Cron](https://docs.moodle.org/503/en/Cron).

- Run `admin/cli/cron.php` **every minute**. Web cron is deprecated.
- Ad hoc tasks can run in extra keep-alive runners (`admin/cli/adhoc_task.php --execute --keep-alive=59`).
- By default only **3 scheduled and 3 ad hoc tasks run at once** (`$CFG->task_scheduled_concurrency_limit`, `$CFG->task_adhoc_concurrency_limit`).
- Locks let cron run from several web nodes.
- Many user-visible results depend on cron. Course completion, for example, is calculated by a scheduled task, not instantly ([Course completion FAQ](https://docs.moodle.org/503/en/Course_completion_FAQ)).

### Performance and caching

Source: [Performance recommendations](https://docs.moodle.org/503/en/Performance_recommendations).

- **Caching:** use Redis (recommended over Memcached, which has no security). This matters most when `moodledata` is on slow or NFS storage.
- **PHP:** turn on OpCache and use PHP-FPM. Plan about 100 MB per PHP process (Apache MaxRequestWorkers = available MB / 100).
- **Database:**
  - MySQL: innodb_buffer_pool about 80% of RAM, max connections under 200.
  - PostgreSQL: autovacuum on, work_mem about 10 MB per connection.
  - **Read replicas** (since 3.9) can take 80 to 90% of database load on very large sites.
- **Files:** use X-Sendfile for large file delivery.
- The page was last edited Jan 2024 and much of it dates from the Moodle 1.x/2.x era. It has **no quiz capacity figures**; its only quiz data point is a 2007 case study with 300 users. Moodle's own docs give no modern numbers.

### Clustering

Source: [Server cluster](https://docs.moodle.org/503/en/Server_cluster).

- **Shared across nodes:** `dataroot`, `tempdir`, `cachedir`, `backuptempdir`. tempdir and cachedir need file locking.
- **Local on each node:** `localcachedir` and `localrequestdir`.
- Sessions go in shared Redis. Shared MUC caches go in a central Redis or Memcached.
- Upgrades need the load balancer turned off, a CLI upgrade, then a cache reset on every node. That means downtime.
- This shared-filesystem dependency is a known Moodle pain point. Kani's S3-style storage avoids it.

### Large quiz exams (what institutions actually do)

Moodle HQ has no official "exam at scale" guide (unverified that one exists; none found). Institutions publish their own:

| Practice | Source |
|---|---|
| Stagger start times (e.g. 10:10 / 10:15 / 10:20) using groups and quiz overrides above 200 students | [City, University of London](https://city-uk-ett.libguides.com/staff/moodle/quiz/summative/performance-concurrent) |
| Split cohorts over 500 into separate course copies | same |
| Use an open window of 4 to 6 hours instead of a fixed start | same |
| Don't edit the quiz in the hour before it starts; avoid starting on the hour (logins and dashboard loads spike) | same |
| At least 5 questions per page to cut page loads | [Ajman University](https://it.ajman.ac.ae/docs/guidelines-for-creating-final-exams-in-moodle) |
| Turn review and feedback options off during the attempt | same |
| Avoid drag-and-drop, large matching, essays and embedded media for big cohorts; prefer MCQ, T/F, short answer, numeric | same |
| Real case: about 1,200 concurrent users of 2,500 takers. Users were logged out above about 1,000 until open-file limits, PHP-FPM timeouts and X-Sendfile were fixed | [moodle.org forum](https://moodle.org/mod/forum/discuss.php?d=404539) |

**The autosave trade-off in code:** `quiz/autosaveperiod` defaults to **60 seconds** (`public/mod/quiz/settings.php`). Its help text warns that "a shorter delay increases the server load" (`public/mod/quiz/lang/en/quiz.php`).

**For Kani:** Kani's target of 3,000 students with Redis autosave is well beyond what Moodle documents or what regional Moodle sites report. It is a credible selling point if proven with k6. Institutions currently work around Moodle with staggered starts and split courses.

---

## 3. How the docs explain the hardest concepts (plain language)

### Roles, contexts, permissions

- **Role:** a named set of permissions, defined once for the site ([Roles and permissions](https://docs.moodle.org/503/en/Roles_and_permissions)).
- **Context:** where a role is given. Contexts form a tree: system > user / course category > course > activity > block ([Access API](https://moodledev.io/docs/apis/subsystems/access)).
- **Capability:** one action, e.g. `mod/quiz:attempt`, declared in each plugin's `db/access.php`.
- **Permission values** ([Override permissions](https://docs.moodle.org/503/en/Override_permissions)):
  - **Not set / Inherit:** take whatever the higher context says.
  - **Allow:** grants here and below.
  - **Prevent:** removes it for this role here. A user still has the capability if another of their roles allows it.
  - **Prohibit:** a hard deny no lower context or other role can override. The docs say it is "rarely needed".
- **Conflict rules:** the lower context usually wins. With two roles in the same context, Allow beats Prevent. Prohibit always wins.
- **What the docs admit:** the main pages are thin. "Roles and permissions" is a one-paragraph stub, and "Permissions" never explains how values resolve. The real rules are spread over several pages. Developer docs tell coders to check capabilities, never role names.
- **For Kani:** a fixed set of university roles (student, teacher, non-editing teacher, department admin, registrar, admin) is far easier to understand. Allow only limited per-course overrides.

### Gradebook aggregation

Source: [Grade aggregation](https://docs.moodle.org/503/en/Grade_aggregation).

- Nine methods: Mean, Weighted mean, Simple weighted mean, Mean with extra credits (unsupported legacy), Median, Lowest, Highest, Mode, and **Natural**.
- **Natural** is the default and the only one enabled out of the box. It adds up points, and each item's weight equals its share of the points. If you override one weight, the others rescale to keep 100% ([Natural weighting](https://docs.moodle.org/503/en/Natural_weighting)).
- Moodle "plans to phase out" the other methods, timing unclear.
- **Known confusions**, from [Grades FAQ](https://docs.moodle.org/503/en/Grades_FAQ) unless noted:
  - Editing a grade in the gradebook sets an **"overridden"** flag. After that the activity can no longer update the grade.
  - Typing into a category total and then clearing it blanks the total.
  - **"Exclude empty grades"** is on by default, so missing work does not count as 0 and totals look too high.
  - Empty grades can mean "not submitted", "not graded" or "deleted" ([Grade aggregation](https://docs.moodle.org/503/en/Grade_aggregation)).
  - Restoring a course built with a weighted method can **rescale weights or mark items as extra credit** because of a known bug ([Natural weighting](https://docs.moodle.org/503/en/Natural_weighting)).
- **For Kani:** offer two methods only: points (natural) and weighted categories. Make the "missing = 0 or excluded" rule visible on screen. Show a clear "overridden" badge and an undo, and keep grade history.

### Course completion vs activity completion

Sources: [Course completion](https://docs.moodle.org/503/en/Course_completion), [FAQ](https://docs.moodle.org/503/en/Course_completion_FAQ).

- **Activity completion** is a tick per activity (viewed, submitted, passing grade, manual). It can gate other activities through restrict access.
- **Course completion** is a roll-up of criteria (activities, grade, other courses, manual sign-off). The docs call it "best thought of as a report": it has no access-restricting function.
- **Admitted pain points:**
  - It is calculated by cron, so reports lag.
  - After changing criteria you must unset and reset them to force a recalculation.
  - Course prerequisites do **not** block entry to the next course.

### Restrict access

Source: [Restrict access settings](https://docs.moodle.org/503/en/Restrict_access_settings).

- **Conditions:** date, grade, group or grouping, user profile field, activity completion, and nested "restriction sets".
- Conditions combine with ALL or ANY, and sets can be negated ("must not").
- An **eye icon** decides whether students who don't qualify see the item greyed out with a reason or don't see it at all.
- **Docs admit:**
  - The grade maximum is exclusive (use 7.01 to include 7).
  - Wording calls grade values "percentage".
  - A shut-eye condition mixed with an open-eye one confuses users.
  - Options disappear when completion or groups are off.

### Groups

Source: [Groups](https://docs.moodle.org/503/en/Groups).

- **Groups** are sub-sets of a course. **Groupings** are sets of groups.
- **Group mode:** none, **separate** (see only your group) or **visible** (see others read-only). It is set per course and can be **forced** onto all activities.
- **Membership visibility** (4.2+) has four levels and is **locked once members exist**. Hidden groups cannot be used in restrictions.
- The docs page itself has an unfinished sentence and a muddled 70% "last small group" rule example.
- **For Kani:** university sections and lab groups map to groups. Keep two modes (separate, visible) and drop groupings in v1.

---

## 4. Moodle app, Workplace and MoodleCloud (paid / separate features)

### Moodle app plans

Source: [Moodle app plans](https://docs.moodle.org/503/en/Moodle_app_plans).

| Plan | Push notifications | Offline courses | Branding and extras |
|---|---|---|---|
| Free | **50 active devices / month** | 2 per device | 1 custom menu item, 10 custom strings |
| Premium (paid) | unlimited | unlimited | basic branding, QR login, biometric login, Matomo |
| Branded Moodle App (paid) | unlimited | unlimited | own store listing, Firebase analytics, custom notifications |

Prices are not shown on the docs page (unverified).

- **Push matters here.** A university on the free plan gets push for only 50 devices a month. That is why many regional sites rely on email. Kani's PWA push (free, self-hosted) is a direct advantage.
- **Offline quiz** in the app works only with no time limit, deferred feedback and sequential navigation. Offline actions sync with the time of sync, not the time of the action ([Offline features](https://docs.moodle.org/en/Moodle_app_offline_features)). Exam use is therefore not really offline.

### Moodle Workplace (sold only through Moodle partners)

Source: [Moodle Workplace](https://docs.moodle.org/405/en/Moodle_Workplace). Features not in open-source Moodle LMS:

- **Multi-tenancy** (separate branded sites per division in one install)
- **Programs** (learning paths) and **Certifications** (recurring, with expiry)
- **Organisation structure** (positions, departments, reporting lines, manager rights)
- **Dynamic rules** ("if this then that" automation for enrolment, allocation, messages)
- **Certificates** designer with verification
- **Appointments** (face-to-face sessions)
- Custom pages, learning catalogue, Workplace migrations tool, Workplace app, enhanced user upload

Report builder started in Workplace and was ported to core in 4.0 ([4.0 notes](https://moodledev.io/general/releases/4.0)). There is a separate `ar_wp` "Arabic for Workplace" language pack ([lang packs](https://download.moodle.org/langpack/5.3/)).

**Competitive angle for Kani:**
- Department and faculty hierarchy, rule-based enrolment from the SIS, and certificates are things universities want. Moodle sells them separately.
- Kani's one-database-per-university model plus faculty/department scoping in core covers much of what "multi-tenancy" means to a university. No cross-university tenancy is needed.
- Dynamic rules and certificates are good "later" candidates.

### MoodleCloud

Source: [MoodleCloud plans overview](https://support.moodle.com/support/solutions/articles/80000833221-moodlecloud-plans-overview).

- Plans run from **50 to 750 active users** and 2 to 100 GB storage, billed yearly in AUD.
- MoodleCloud is aimed at small organisations, not universities. Universities in the region self-host or use partners.
- Plan prices and plugin limits are not stated on the support page (unverified).

---

## 5. Localisation: Kurdish and Arabic

Language pack status, read from [download.moodle.org/langpack/5.3](https://download.moodle.org/langpack/5.3/) (Dec 2026):

| Code | Language | Translated strings | Completion |
|---|---|---|---|
| `ckb` | Kurdish (Sorani), سۆرانی | 11,993 / 32,855 | **37%** |
| `kmr` | Kurmanji | 313 / 32,855 | **1%** |
| `ar` | Arabic, العربية | 32,744 / 32,855 | **100%** |
| `ar_wp` | Arabic for Workplace | child pack, 1,508 changes | n/a |
| `fa` | Persian | 19,956 / 32,855 | 61% |
| `tr` | Turkish | 31,377 / 32,855 | 96% |

On 5.0 the figures were ckb 38% and kmr 1% ([5.0 packs](https://download.moodle.org/langpack/5.0/)). **Sorani coverage is slowly falling as Moodle adds strings.** No Badini (Northern Kurdish in Arabic script) pack exists. Kurmanji is Latin-script only.

What this means:

- A Sorani-language Moodle shows English for about 63% of the interface. Kurmanji is effectively English.
- Kani shipping full ckb and kmr (and possibly Badini, Arabic script) is a clear, checkable advantage.
- Packs fall back to a parent pack, then English. Admins can override strings locally with the Language customisation tool ([Language packs](https://docs.moodle.org/500/en/Language_packs)).
- New packs and translations are contributed through AMOS ([Starting a new language pack](https://docs.moodle.org/503/en/Starting_a_new_language_pack)).

RTL in Moodle:

- Direction comes from the language pack's `thisdirection` string (`public/lang/en/langconfig.php`). Moodle builds a separate RTL stylesheet (`all-rtl_*`) with an RTLCSS port (`public/lib/classes/rtlcss.php`, `public/lib/outputlib.php`).
- Dev docs warn that RTL control comments often don't work inside SCSS. Fields holding URLs, emails, numbers and code should be forced LTR with `.text-ltr` ([RTL SCSS instructions](https://docs.moodle.org/dev/RTL_SCSS_suggested_instructions)).
- **For Kani:** use CSS logical properties from day one instead of a flipped stylesheet. Plan explicit LTR islands for code, math, URLs and student IDs.

---

## 6. Import and export formats for Kani's importer

| Format | What it carries | Moodle path | Notes for Kani |
|---|---|---|---|
| **Moodle XML** (questions) | All core question types, feedback, hints, categories, images as base64 | `public/question/format/xml/` | Recommended by the docs as the richest format ([Import questions](https://docs.moodle.org/503/en/Import_questions)). Import first. |
| **GIFT** (questions) | MCQ, T/F, short answer, matching, missing word, numeric, essay, description. `$CATEGORY:` lines, `#feedback`, `%50%` weights, `\` escapes | `public/question/format/gift/` | Must be **UTF-8** (UTF-16 fails; a BOM breaks the first question). No media without a plugin ([GIFT format](https://docs.moodle.org/503/en/GIFT_format)). |
| Aiken | MCQ only | `public/question/format/aiken/` | Trivial to support; teachers use it. |
| Missing word, Blackboard 6, Cloze (multianswer), XHTML (export only) | various | `public/question/format/*` | Lower priority. |
| Grade fractions | Imported grades must match Moodle's fixed list (100, 50, 33.333...) or be rounded | docs | Accept any fraction in Kani; map on export. |
| **.mbz course backup** | gzip tar by default (zip if `$CFG->usezipbackups`) ([Backup FAQ](https://docs.moodle.org/503/en/Backup_and_restore_FAQ)). Contents listed below. | `public/backup/moodle2/` | Restoring into an older version is unsupported. Expect backups from Moodle 3.9 to 5.3. Users restored from backup get password "restored". |
| IMS Common Cartridge | Import 1.0 and 1.1 only; export 1.1 (forum, label, LTI, page, URL, partial quiz) | `public/backup/cc/` | Supporting 1.1 to 1.3 import would help with Canvas and Blackboard content ([IMS CC](https://docs.moodle.org/503/en/IMS_Common_Cartridge_import_and_export)). |
| **Upload users CSV** | Columns listed below | `public/admin/tool/uploaduser/` (`example.csv`) | Matching these headers lets universities reuse existing files ([Upload users](https://docs.moodle.org/503/en/Upload_users)). |
| **Upload courses CSV** | Columns listed below | `public/admin/tool/uploadcourse/` | [Upload courses](https://docs.moodle.org/503/en/Upload_courses) |
| Grades | Import CSV / XML / direct paste; export ODS, TXT (CSV), XLS, XML | `public/grade/import/*`, `public/grade/export/*` | Brief requires Excel export; also accept CSV import. |
| Enrolment feeds | flat file, IMS Enterprise, external DB, LDAP, cohort, meta | `public/enrol/*` | Kani's SIS sync replaces these. |

**What is inside an .mbz.** Checked against the backup code: the XML file names in `public/backup/moodle2/*.php` and the folder paths in `backup_section_task.class.php` and `backup_activity_task.class.php`.

- **Top level:** `moodle_backup.xml` (manifest and settings), `files.xml` plus `files/` (content-hashed blobs), `users.xml`, `roles.xml`, `groups.xml`, `scales.xml`, `outcomes.xml`, `questions.xml`, `gradebook.xml`, `grade_history.xml`, `completion.xml`, `badges.xml`, `calendar.xml`, `competencies.xml`.
- **Course:** `course/course.xml`, plus enrolments, roles, logs and filters.
- **Sections:** `sections/section_<id>/section.xml`.
- **Activities:** `activities/<modname>_<cmid>/` holding `<modname>.xml`, `module.xml`, `grades.xml`, `inforef.xml`, and so on.
- Each `inforef.xml` lists the shared items (users, files, groups) that part uses.
- The architecture page on docs.moodle.org/dev is marked outdated ([Backup 2.0 architecture](https://docs.moodle.org/dev/Backup_2.0_general_architecture)). Treat the code as the source of truth.

**Upload users CSV columns:**
- Required: `username, firstname, lastname, email`.
- Optional:
  - `password` (`changeme` forces a reset), `auth`, `idnumber`, `country` (ISO-2), `lang`.
  - `profile_field_<shortname>`.
  - `course1/role1/group1/enrolperiod1...`, `cohort1`, `sysrole1`.
  - `suspended`, `deleted`, `oldusername`.
- Pitfalls the docs list: trailing spaces; Excel turning `+`/`-` passwords into 0; non-UTF-8 files.

**Upload courses CSV columns:**
- `shortname, fullname, category | category_idnumber | category_path`, `format`, `startdate`, `enddate`, `customfield_*`.
- `enrolment_N` and `enrolment_N_role`, `templatecourse`, `backupfile`.

---

## Local context: Iraq and Kurdistan Region

| Finding | Confidence | Source |
|---|---|---|
| University of Duhok runs "UoD Moodle", footer showing **Moodle 3.9.2** with the third-party "lambda" theme. Categories cover about 20 colleges (Engineering, Medicine, Akre and Amedy branches, etc.). | Verified (page snapshot from Sep 2026) | [moodle.uod.ac](https://moodle.uod.ac/course/index.php) |
| UoD has trained college-level Moodle managers (Erasmus+ OPATEL project). | Verified | [uod.ac workshop](https://uod.ac/int-relations/erasmusplus/opatel-project/activities/a-workshop-for-uod-moodle-e-learning-managers-at-uod), [UoD Moodle data page](https://uod.ac/facilities/it-services/moodleuod/data-for-uod-moodle-system/) |
| University of Zakho runs Moodle with **English, Sorani (ckb) and Arabic** interfaces; footer "© 2020". Version not stated. | Verified languages; version unverified | [moodle.uoz.edu.krd](https://moodle.uoz.edu.krd/local/staticpage/view.php?page=issue), [UoZ 2019 Moodle workshop](https://www.web.uoz.edu.krd/news/1222/2019-10-17%2000:00:00/) |
| **Zanko LMS** is designed and developed by the KRG Ministry of Higher Education and Scientific Research for Kurdistan universities. Hosted at lms.uoz.edu.krd; **not Moodle-based** as far as the page shows. | Verified that it exists and is a Ministry system; non-Moodle status is inferred | [lms.uoz.edu.krd](https://lms.uoz.edu.krd) |
| Zanko focuses on Bologna-process records: course module descriptions, weekly plans, attendance, assessment and "effort marks". Rolled out with workshops in public universities (e.g. Hawler Medical University, 4 Nov 2025). | Verified | [HMU news](https://www.hmu.edu.krd/nursing-news/2100-workshop-on-implementation-of-the-zanko-system-at-the-college-of-nursing-hawler-medical-university) |
| Salahaddin University and DPU on Moodle (as stated in the Kani brief) | **Unverified**: no Moodle site found in searches | n/a |
| Federal Iraq: COVID pushed universities online in 2020. The Ministry allowed electronic final exams. A national platform was "promised for years" but did not appear. Universities used Zoom, YouTube, Google Classroom and Moodle in a mix. | Partly verified (platform mix is a general claim) | [Times Higher Education, Oct 2020](https://www.timeshighereducation.com/opinion/covid-19-has-jolted-iraqi-universities-digital-era), [Kurdistan24 on online finals](https://www.kurdistan24.net/en/story/382492), [UNDP Iraq e-learning](https://www.undp.org/iraq/stories/e-learning-iraq-embracing-modern-technologies-overcome-covid-19) |
| `zankolms.uoh.edu.iq` (University of Halabja) is a library catalogue, not an LMS, despite the name | Verified | [zankolms.uoh.edu.iq](https://zankolms.uoh.edu.iq) |

**What this means for Kani:**

1. Regional Moodle sites run versions years past end of support. UoD's 3.9 lost security fixes years ago, and current Moodle needs two or three upgrade hops. A "Moodle import plus managed hosting" offer meets a real need. The importer must handle **3.9-era .mbz files**.
2. Sorani is used even with a 37% pack, so universities are tolerating a half-English interface.
3. Zanko covers Ministry reporting (Bologna module descriptors, attendance, effort marks), not teaching and assessment. Kani should **complement Zanko** (export or sync of marks and attendance), not compete with it. Check whether Zanko has an API (unverified; nothing public found).

---

## Sources

Release notes and policy
- https://moodledev.io/general/releases
- https://moodledev.io/general/releases/4.0
- https://moodledev.io/general/releases/4.1
- https://moodledev.io/general/releases/4.2
- https://moodledev.io/general/releases/4.3
- https://moodledev.io/general/releases/4.4
- https://moodledev.io/general/releases/4.5
- https://moodledev.io/general/releases/5.0
- https://moodledev.io/general/releases/5.1
- https://moodledev.io/general/releases/5.2
- https://moodledev.io/general/releases/5.3
- https://moodledev.io/general/community/roadmap
- https://moodledev.io/general/community/roadmap/lmsroadmap
- https://moodle.org/product-vision
- https://www.catalyst-au.net/blog/long-term-support-software-why-choose-it

Requirements and scaling
- https://docs.moodle.org/503/en/Installing_Moodle
- https://docs.moodle.org/503/en/Performance_recommendations
- https://docs.moodle.org/503/en/Server_cluster
- https://docs.moodle.org/503/en/Cron
- https://city-uk-ett.libguides.com/staff/moodle/quiz/summative/performance-concurrent
- https://it.ajman.ac.ae/docs/guidelines-for-creating-final-exams-in-moodle
- https://moodle.org/mod/forum/discuss.php?d=404539

Concepts
- https://docs.moodle.org/503/en/Roles_and_permissions
- https://docs.moodle.org/503/en/Permissions
- https://docs.moodle.org/503/en/Override_permissions
- https://moodledev.io/docs/apis/subsystems/access
- https://docs.moodle.org/503/en/Grade_aggregation
- https://docs.moodle.org/503/en/Natural_weighting
- https://docs.moodle.org/503/en/Grades_FAQ
- https://docs.moodle.org/503/en/Course_completion
- https://docs.moodle.org/503/en/Course_completion_FAQ
- https://docs.moodle.org/503/en/Restrict_access_settings
- https://docs.moodle.org/503/en/Groups
- https://docs.moodle.org/en/Question_banks_in_upgraded_sites
- https://docs.moodle.org/503/en/Sharing_question_banks
- https://docs.moodle.org/503/en/AI_subsystem

Products
- https://docs.moodle.org/503/en/Moodle_app_plans
- https://docs.moodle.org/en/Moodle_app_offline_features
- https://docs.moodle.org/405/en/Moodle_Workplace
- https://support.moodle.com/support/solutions/articles/80000833221-moodlecloud-plans-overview

Localisation
- https://download.moodle.org/langpack/5.3/
- https://download.moodle.org/langpack/5.0/
- https://docs.moodle.org/500/en/Language_packs
- https://docs.moodle.org/503/en/Starting_a_new_language_pack
- https://docs.moodle.org/dev/RTL_SCSS_suggested_instructions

Import / export
- https://docs.moodle.org/503/en/Import_questions
- https://docs.moodle.org/503/en/GIFT_format
- https://docs.moodle.org/503/en/Course_backup
- https://docs.moodle.org/503/en/Backup_and_restore_FAQ
- https://docs.moodle.org/dev/Backup_2.0_general_architecture
- https://docs.moodle.org/503/en/IMS_Common_Cartridge_import_and_export
- https://docs.moodle.org/503/en/Upload_users
- https://docs.moodle.org/503/en/Upload_courses

Local context
- https://moodle.uod.ac/course/index.php
- https://uod.ac/facilities/it-services/moodleuod/data-for-uod-moodle-system/
- https://uod.ac/int-relations/erasmusplus/opatel-project/activities/a-workshop-for-uod-moodle-e-learning-managers-at-uod
- https://moodle.uoz.edu.krd/local/staticpage/view.php?page=issue
- https://www.web.uoz.edu.krd/news/1222/2019-10-17%2000:00:00/
- https://lms.uoz.edu.krd
- https://www.hmu.edu.krd/nursing-news/2100-workshop-on-implementation-of-the-zanko-system-at-the-college-of-nursing-hawler-medical-university
- https://zankolms.uoh.edu.iq
- https://www.timeshighereducation.com/opinion/covid-19-has-jolted-iraqi-universities-digital-era
- https://www.kurdistan24.net/en/story/382492
- https://www.undp.org/iraq/stories/e-learning-iraq-embracing-modern-technologies-overcome-covid-19
