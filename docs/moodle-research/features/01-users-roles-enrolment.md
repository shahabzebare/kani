# Users, authentication, roles, enrolment, groups and cohorts in Moodle 5.3.2

## In short

- Moodle's people model has four layers: **accounts** (one `user` row, one auth plugin each), **roles and capabilities** (768 permission keys, assigned per context and overridable anywhere in the context tree), **enrolment** (14 enrolment methods that put users into courses) and **grouping** (course groups, groupings, site-wide cohorts).
- What universities really use: manual + SIS/database sync enrolment, self-enrolment with a key, LDAP or Microsoft/Google login, CSV user upload, groups with separate-groups mode, and five or six fixed roles. Per-context permission overrides exist but are mostly a source of support tickets.
- Kani v1 should ship fixed roles with scopes (site, faculty, department, course), SIS sync, manual and self (key) enrolment, CSV upload, password + Microsoft/Google login, and basic groups. Everything else is later or never.
- CONFLICT WITH BRIEF: the brief's v1 line "Users and roles" hides four things universities rely on: SSO login (Microsoft 365 / Google), CSV user upload for universities without a supported SIS, course groups, and self-enrolment keys. Details below.

Code paths are relative to `/home/claude/src/moodle/`.

---

## 1. User accounts

### 1.1 User profile (the account record)

- **What:** one record per person: username, password, names, email, ID number, phone, institution, department, city, country, language, timezone, picture, description. Admins and the user (if allowed) edit it.
- **Who:** everyone sees their profile; admins edit any; teachers see profiles of their course participants.
- **Important options:**
  - Name fields: first, last, middle, alternate, phonetic first/last. `fullnamedisplay` and `alternativefullnameformat` decide how names render.
  - `showuseridentity`: which identity fields (email, ID number, phone, department, custom fields) appear in participant lists and reports.
  - `hiddenuserfields`: hide fields from other users.
  - `forceloginforprofiles`, `profilesforenrolledusersonly`, `forceloginforprofileimage`: privacy of profile pages.
  - `enablegravatar`, `disableuserimages`: profile pictures.
  - `emailchangeconfirmation`: email change needs a confirmation link.
  - `allowaccountssameemail`: allow two accounts to share an email (off by default).
  - `extendedusernamechars`: allow characters beyond lowercase a-z 0-9 in usernames.
  - Field locking per auth plugin (`field_lock_*`): lock names/email when they come from LDAP or SSO.
- **Moodle path:** `public/user/edit.php`, `public/user/editadvanced.php`, `public/user/profile.php`, settings in `public/admin/settings/users.php`.
- **Kani verdict:** **v1**. Core of "Users and roles". Iraqi names are usually 3 or 4 parts (own, father, grandfather, family/tribe) and come in Arabic script from the SIS, often with a Latin transliteration. Model names to fit that, not Moodle's first/last pair (see the database file).

### 1.2 Custom user profile fields

- **What:** admins add extra fields grouped into categories. Types: checkbox, date/time, drop-down menu, social (a profile link), text, text area.
- **Options per field:** required, locked (user can't edit), unique, shown on signup page, visibility (not visible / visible to user / visible to everyone / visible to teachers), default value, five generic parameters (`param1`..`param5`).
- **Who:** admin defines; users fill; used in reports, identity columns, MFA and availability rules.
- **Moodle path:** `public/user/profile/`, field types in `public/user/profile/field/{checkbox,datetime,menu,social,text,textarea}`.
- **Kani verdict:** **later**. SIS sync delivers the fields universities need (student number, college, department, stage, study type). Add a small typed custom-field feature once a university asks.

### 1.3 User preferences

- **What:** per-user settings: interface language, forum preferences (digest, auto-subscribe, tracking), email format, text editor, calendar (time format, first day of week, lookahead), message and notification preferences, default home page (Dashboard / My courses / Home), content bank visibility, colour mode (5.3 adds dark mode).
- **Who:** every user; admins set defaults (`defaultpreference_*`).
- **Moodle path:** `public/user/preferences.php`, `public/user/language.php`, `public/user/forum.php`, `public/user/editor.php`, `public/user/calendar.php`, `public/user/defaulthomepage.php`; stored as name/value strings in `user_preferences`.
- **Kani verdict:** **v1** for language, theme (Paper / Night ink), interface style (Classic / Modern) and notification channels; the rest later.

### 1.4 Browse users and bulk user actions (admin)

- **What:** site admins list all users with filters (name, email, auth method, role, cohort, last access, custom fields, suspended, confirmed) and act in bulk: confirm, message, delete, display, download (CSV/Excel/ODS/JSON/HTML/PDF), force password change, add to cohort, suspend.
- **Moodle path:** `public/admin/user.php` (a Report builder system report), bulk actions `public/admin/user/user_bulk_*.php`.
- **Kani verdict:** **v1** (list, filter, suspend, reset password, export). Bulk messaging can wait.

### 1.5 CSV user upload

- **What:** admins create or update thousands of accounts from a CSV file. Columns: any profile field, `password`, `auth`, `cohort1..n`, `course1..n` + `role1..n` + `group1..n` + `enrolperiod1..n` (enrol while uploading), `sysrole1..n`, `suspended`, `deleted`, `oldusername`.
- **Options:** upload type (add new only / add and update / update only), match on email, password handling (create, generate and email, force change), allow renames, allow deletes, allow suspends, default values with templates (`%f` first name, `%l` last name, `%u` username), preview rows. A sister tool uploads user pictures as a zip matched on username/ID number. CLI version exists.
- **Moodle path:** `public/admin/tool/uploaduser/` (also `cli/uploaduser.php`).
- **Kani verdict:** **v1**. CONFLICT WITH BRIEF: SIS sync only covers two universities (Zakho and Cihan-Duhok). Every other pilot will need CSV upload of students, staff and enrolments on day one. Keep it small: users + course memberships in one file, with a dry-run preview.

### 1.6 Delete, suspend, anonymise

- **What:** suspend blocks login but keeps data. Delete marks the account deleted, scrambles username to `email.timestamp`, removes password, picture, tokens, sessions, preferences, roles and enrolments, but keeps grades/posts linked to the row. Full erasure goes through the Data privacy tool.
- **Moodle path:** `delete_user()` in `public/lib/moodlelib.php` (around line 3560), `public/admin/tool/dataprivacy/`.
- **Kani verdict:** **v1** for suspend and archive-with-anonymise. Students graduate; their transcripts and grades must stay.

### 1.7 Login as (impersonation)

- **What:** a user with `moodle/user:loginas` (admins, managers) logs in as another user to see exactly what they see. Logged; ends with logout. Course-level login as is limited to that course.
- **Moodle path:** `public/course/loginas.php`, `\core\session\manager::loginas()`.
- **Kani verdict:** **v1** for site admins only, with a banner and an audit log entry. Cheap to build, saves hours of support.

### 1.8 Contact site support, user tours

- **Contact site support:** a form that emails the support contact (`public/user/contactsitesupport.php`). **Kani: later** (a support link is enough).
- **User tours:** admin-defined step-by-step overlays matched on a URL pattern, with role and theme filters, export/import as JSON (`public/admin/tool/usertours/`). **Kani: later**. A built-in first-run walkthrough for teachers is more useful than an editor.

---

## 2. Authentication (login)

### 2.1 Login page and account security

- **What:** the login form, "remember username", forgot password (by username or email, link valid for `pwresettime`), change password, logout, CSRF login token, optional guest login button.
- **Account policy settings (Site admin > Security > Site security):**
  - Password policy: minimum length, digits, lower case, upper case, symbols, max repeated characters, check on login (`passwordpolicycheckonlogin`), reuse limit (`passwordreuselimit`, stored in `user_password_history`), log out other sessions on change, delete web service tokens on change.
  - Lockout: `lockoutthreshold` failed attempts in `lockoutwindow` locks for `lockoutduration`; unlock link by email (`public/login/unlock_account.php`).
  - `limitconcurrentlogins`, `authpreventaccountcreation`, `allowemailaddresses` / `denyemailaddresses` (domain allow/deny lists for self-registration and email change), `notifyloginfailures`, `displayloginfailures`.
  - `protectusernames` (forgot-password page does not reveal whether an account exists).
  - Passwords are hashed with SHA-512 crypt, optional site "peppers" (`public/lib/classes/authentication/password.php`).
- **Moodle path:** `public/login/`, `public/admin/settings/security.php`, `public/lib/authlib.php`.
- **Kani verdict:** **v1** (Laravel Fortify covers it). Note for Moodle migration: SHA-512 crypt hashes verify with PHP's `password_verify()`, so imported users can keep their passwords unless the site used peppers.
- CONFLICT WITH BRIEF (minor, a guess to verify): many students in the region do not read university email. Offer password reset by WhatsApp (WAHA is already in v1 for notifications) or by a department admin, not only by email.

### 2.2 Authentication plugins (11 in core)

Each user row names one auth plugin (`user.auth`). Admins enable and order them on Manage authentication.

| Plugin | What it does | Who uses it | Kani verdict |
| --- | --- | --- | --- |
| Manual accounts (`public/auth/manual`) | Accounts created by admins or CSV; password in Moodle; optional password expiry | Every site | **v1** |
| No login (`public/auth/nologin`) | Account exists but cannot log in (used to freeze people) | Admins | **v1** as the "suspended" status, not a plugin |
| Email-based self-registration (`public/auth/email`) | Public signup form, email confirmation link, optional reCAPTCHA, optional age/location check for digital minors (`public/login/verify_age_location.php`, `digital_minor.php`) | Open sites | **never** for universities (accounts come from the SIS); **later** for the training-centre market |
| LDAP server (`public/auth/ldap`) | Login against Active Directory / OpenLDAP; scheduled user sync (create, update, suspend removed users); field mapping and locking; password expiry warnings; NTLM single sign-on; course creator / system role mapping from LDAP groups | Universities with AD on premises | **later**; CONFLICT WITH BRIEF to check: if the pilot university runs on-premises AD without Microsoft 365, LDAP moves up |
| OAuth 2 (`public/auth/oauth2`, issuers in `public/admin/tool/oauth2`) | "Log in with Microsoft / Google / Facebook / LinkedIn / Nextcloud / Clever / custom OpenID Connect"; field mapping; links several external logins to one account (`auth_oauth2_linked_login`); optional email confirmation of the link; allowed domains | Universities on Microsoft 365 or Google Workspace | **v1** for Microsoft and Google via Laravel Socialite. CONFLICT WITH BRIEF: not listed, but most universities in the region issue Microsoft 365 or Google accounts and lecturers expect one-click login |
| Shibboleth (`public/auth/shibboleth`) | SAML login through an Apache Shibboleth service provider; attribute mapping; WAYF list | European federations | **later** (as generic SAML 2) |
| External database (`public/auth/db`) | Checks passwords against a table in another database (any ADOdb driver), plain or hashed; user sync task | Sites with a home-made SIS | **later**; Kani's SIS sync replaces it |
| LTI (`public/auth/lti`) | Accounts created by LTI 1.3 launches from another platform (`auth_lti_linked_login`) | Sites publishing tools over LTI | **never in v1** (LTI is out of scope) |
| Web services (`public/auth/webservice`) | Accounts that only call the API with a token | Integrations | **v1** as API tokens on a service user (Laravel Sanctum), not an auth type |
| No authentication (`public/auth/none`) | Anyone logs in with any password; test only | Developers | **never** |
| CAS, MNet | Removed from core in 5.x (CAS moved to a separate plugin; MNet deprecated and removed) | | **never** |

### 2.3 Multi-factor authentication (MFA)

- **What:** an extra login step built on weighted "factors": a user passes when the factors they satisfy add up to 100 points.
- **Factors in core (`public/admin/tool/mfa/factor/`):** authenticator app (TOTP), security key / fingerprint (WebAuthn), email code, SMS code (via the SMS gateway subsystem), "trust this device" token, IP range, grace period (lets users log in while they set up), non-administrator, role, cohort, capability, authentication type, optional MFA (passes if no other factor is set up).
- **Options:** weight per factor, lockout after N failed codes (`lockcounter`), redirect exemptions, user-facing setup page, admin reset of a user's factors.
- **Moodle path:** `public/admin/tool/mfa/`.
- **Kani verdict:** **later** for everyone; consider **v1** TOTP for site admins only (Fortify gives it almost free). A single weighted-factor engine is overkill.

### 2.4 Site policies and consent

- **What:** admins publish versioned policy documents (site policy, privacy policy, third-party, other), each compulsory or optional, for all users / authenticated / guests. Users must accept before using the site; acceptance is recorded per version and language; parents or managers can accept on behalf of minors; users can withdraw optional consent; admins see an acceptance report.
- **Simple alternative:** core setting `sitepolicy` (one URL, a yes/no flag `user.policyagreed`).
- **Moodle path:** `public/admin/tool/policy/`, `public/user/policy.php`.
- **Kani verdict:** **later**. Iraq has no GDPR-style law yet, but universities will want "accept the academic integrity policy". Start with one versioned policy + acceptance log.

### 2.5 Sessions, tokens, devices

- **What:** database or Redis/Memcached sessions (`sessions` table), concurrent login limit, private keys for cookieless feeds (RSS, calendar export, `user_private_key`), web service tokens (`external_tokens`), and new in 5.3 **personal access tokens** for the REST API that users manage at `public/user/personalaccesstokens.php` (`rest_api_tokens`), plus an **OAuth 2 server** for third-party clients (`oauth2_server_*` tables, `public/lib/classes/oauth2/server/`). Mobile devices registered for push (`user_devices`).
- **Kani verdict:** **v1** sessions in Redis, Sanctum tokens for the API, web-push subscriptions for the PWA. OAuth 2 server: **later**.

---

## 3. Roles, capabilities and contexts

### 3.1 Contexts (where a permission applies)

- **What:** every object that can hold permissions has a context, arranged in a tree: System (10) > Course category (40, nested) > Course (50) > Activity module (70) > Block (80). User contexts (30) hang off System. A role assigned at a context applies to everything below it.
- **Example:** a "Manager" assigned on the "College of Engineering" category manages every course in it and its sub-categories.
- **Moodle path:** `public/lib/classes/context/*.php`, `public/lib/accesslib.php`.
- **Kani verdict:** **v1**, but only four scope levels: site, organisation unit (college/faculty, department), course, and (for overrides later) activity.

### 3.2 Roles and archetypes

- **What:** a role is a named bundle of capability values. Standard roles: Manager, Course creator, Teacher (editing), Non-editing teacher, Student, Guest, Authenticated user, Authenticated user on frontpage. Each custom role copies an archetype. Roles can be renamed per course (`role_names`), limited to context levels (`role_context_levels`), reset to archetype, exported and imported as XML (`public/admin/roles/role_schema.xml`).
- **Site admins** are not a role: they are a comma-separated user ID list in config (`$CFG->siteadmins`) and bypass all checks (`is_siteadmin()`, `public/lib/accesslib.php` line 723).
- **Default role settings:** `defaultuserroleid` (everyone logged in), `guestroleid`, `notloggedinroleid`, `creatornewroleid` (role a course creator gets in the new course), `restorernewroleid`.
- **Moodle path:** `public/admin/roles/manage.php`, `define.php`, `admins.php`.
- **Kani verdict:** **v1** with a fixed set of roles defined in code (see below). Custom roles: **later**, as "copy a role and toggle abilities" at site level only.

### 3.3 Capabilities and permissions

- **What:** 768 capability strings across core and plugins (e.g. `mod/assign:grade`, `moodle/course:update`), each with a risk mask (XSS, config, personal data, spam, data loss, manage trust). Each role gives each capability one of: Not set (inherit), Allow, Prevent, Prohibit. Prohibit wins over everything; Allow in any of a user's roles wins over Prevent in another.
- **Moodle path:** definitions in every `db/access.php`; evaluation in `has_capability()` / `has_capability_in_accessdata()` in `public/lib/accesslib.php` (lines 432 and 788).
- **Kani verdict:** **v1** as abilities checked by Laravel policies, keyed on a short list (around 40 to 60), not 768.

### 3.4 Permission overrides

- **What:** at any context (category, course, activity, block) a teacher or manager can change what a role may do there, e.g. let students rate posts in one forum, or stop non-editing teachers seeing grades in one course. Stored as extra `role_capabilities` rows with that context.
- **Related tools:** Check permissions (why can user X do Y here, `public/admin/roles/check.php`), Capability overview (`public/admin/tool/capability/`), Unsupported role assignments cleanup (`public/admin/tool/unsuproles/`), permissions page per context (`public/admin/roles/permissions.php`).
- **Moodle path:** `public/admin/roles/override.php`, `permissions.php`.
- **Kani verdict:** **later**, and only as a few per-course switches (e.g. "teaching assistants can grade", "students see each other's names"). Arbitrary overrides are the main reason Moodle permissions are hard to support.

### 3.5 Role assignment rules

- **What:** four matrices say which roles may assign, override, switch to, and view which other roles (`role_allow_assign`, `role_allow_override`, `role_allow_switch`, `role_allow_view`). Example: Teachers may assign Non-editing teacher and Student but not Manager.
- **Moodle path:** `public/admin/roles/allow.php`.
- **Kani verdict:** **v1** as fixed rules in code (teachers add assistants and students; department managers add teachers; site admins anything).

### 3.6 Assigning roles

- **What:** assign users to roles at any context (system, category, course, activity, block, user). "Other users" in a course are people with a role but no enrolment (e.g. an external examiner). A role in a *user* context gives rights over that one person (parent/mentor pattern); the Cohort roles tool assigns one person a role over every member of a cohort (`public/admin/tool/cohortroles/`).
- **Moodle path:** `public/admin/roles/assign.php`, `public/enrol/otherusers.php`, `public/admin/roles/usersroles.php` (all roles of one user).
- **Kani verdict:** **v1** for site, org-unit and course scopes. Parent/mentor roles: **later** (school market).

### 3.7 Switch role to... (view as student)

- **What:** a teacher temporarily acts as Student (or another allowed role) in a course to check what students see. Allowed targets come from `role_allow_switch`.
- **Moodle path:** `public/course/switchrole.php`, `role_switch()` in `public/lib/accesslib.php`.
- **Kani verdict:** **v1** as a simple "Student view" toggle. Lecturers rely on it before releasing content.

### 3.8 Context freezing (read-only courses)

- **What:** an experimental setting (`contextlocking`) lets admins freeze a category, course or activity so nothing can be changed; uses `context.locked`.
- **Moodle path:** `public/admin/settings/development.php`, `public/admin/lock.php`.
- **Kani verdict:** **v1** as "archive course" (read-only after the term ends). Universities must keep last year's courses unchanged.

---

## 4. Enrolment

### 4.1 Common enrolment behaviour

- **What:** a course has one or more enrolment method instances (`enrol` rows). Each user enrolment (`user_enrolments`) has status (active/suspended), start and end time. Enrolment gives participation; the role comes from a separate role assignment, often created by the same method.
- **Shared options:** enable/disable instance, custom instance name, default role, enrolment duration, start and end dates, expiry notification (to enroller and/or user, threshold in days), expiry action (keep, suspend, unenrol), send course welcome message (from course contact or key holder, custom text).
- **Course participants page:** filter by role, group, enrolment method, status, inactive period, keyword; bulk edit enrolments (status, dates), bulk unenrol, send message, add to group, download. Recover old grades on re-enrolment (`recovergradesdefault`).
- **Moodle path:** `public/enrol/`, `public/lib/enrollib.php`, `public/user/index.php` (participants).
- **Kani verdict:** **v1** for status, dates, participants list with filters and bulk actions.

### 4.2 Enrolment methods (14 in core)

| Method | What it does | Important options | Moodle path | Kani verdict |
| --- | --- | --- | --- | --- |
| Manual enrolments | Teacher or admin enrols chosen users or whole cohorts | Default role, default start (now/today/course start), default duration, expiry notify/action | `public/enrol/manual` | **v1** |
| Self enrolment | Students click "Enrol me", optionally with an enrolment key or a group key that also puts them in a group | Key, group keys, cohort-only, max enrolled, allow new enrolments, unenrol if inactive for N days, enrolment window, welcome message | `public/enrol/self` | **v1** (key + group key + window). CONFLICT WITH BRIEF: not named, but it is how most lecturers in the region fill courses when the SIS is not linked |
| Guest access | Lets non-enrolled or not-logged-in users view the course read-only, optionally with a password | Password, show hint | `public/enrol/guest` | **later** (useful for public "open courses"; brief lists guest as a role) |
| Cohort sync | Enrols every member of a cohort; keeps in sync as cohort changes; optional add-to-group | Cohort, role, group | `public/enrol/cohort` | **later**; SIS sync covers it in v1 |
| Course meta link | Enrols everyone from a source course (e.g. section courses into a combined course) | Linked course, roles not to sync, sync all users, add to group | `public/enrol/meta` | **later**; needed for "parent course with several SIS sections" |
| Category enrolments | Turns role assignments in a category into course enrolments (rarely used, off by default) | None | `public/enrol/category` | **never** |
| External database | Reads enrolments (and optionally creates courses and categories) from a table in another database on a schedule | DB driver, table and field mapping, default role, ignore hidden courses, unenrol action, auto-create courses | `public/enrol/database` | **never** as a generic plugin; Kani's **v1** SIS sync is the purpose-built replacement |
| LDAP enrolments | Enrols from LDAP group membership; can auto-create courses | LDAP contexts, member attribute, role mapping | `public/enrol/ldap` | **later** |
| Flat file (CSV) | Cron picks up a CSV of add/delete enrolments from a server path | File location, role mapping, notifications | `public/enrol/flatfile` | **never** (use CSV upload UI or SIS sync) |
| IMS Enterprise file | Same idea with IMS Enterprise XML; can create users, courses, categories | Many mapping options | `public/enrol/imsenterprise` | **never** |
| Publish as LTI tool | Exposes a course or activity to other platforms over LTI 1.3 (legacy 1.1/2.0 deprecated), with grade and member sync | Roles, provisioning mode, grade sync | `public/enrol/lti` | **never in v1** (LTI out of scope) |
| Enrolment on payment | Paid courses through the Payment subsystem (PayPal and other gateways) | Fee, currency, payment account, role, duration | `public/enrol/fee`, `public/payment/` | **later** for training-centre market; **never** for universities |
| PayPal (legacy) | Older direct PayPal integration | Business email, cost | `public/enrol/paypal` | **never** |

### 4.3 Course creation defaults tied to enrolment

- `enroladminnewcourse` (admin who creates a course becomes teacher), `creatornewroleid`, enrolment defaults per plugin applied to new courses.
- **Kani verdict:** **v1** (course creator becomes teacher, unless created by SIS sync).

---

## 5. Groups

### 5.1 Groups and groupings

- **What:** inside a course, teachers split participants into groups (lab sections, tutorial groups, project teams). Groupings bundle groups so an activity can use only some of them.
- **Options per group:** name, ID number (for sync), description, picture, enrolment key (self-enrol straight into the group), membership visibility (visible to all / only members / only own membership / hidden), participation (selectable in activities), group messaging (a group conversation), custom fields (5.x).
- **Tools:** auto-create groups (by number of groups or members per group, random or alphabetical, from a role or cohort, into a new grouping), import groups from CSV, overview page, members page.
- **Group modes:** per course and per activity: No groups, Separate groups (students see only their group; teachers without `accessallgroups` see only their groups), Visible groups (see others' work but act in own group). Course setting "force group mode". Activity access can be restricted by group or grouping (availability conditions).
- **Moodle path:** `public/group/`, `public/lib/grouplib.php`, constants at the top of `grouplib.php`.
- **Kani verdict:** **v1** for groups, group mode per course and per assignment/quiz/discussion, separate-groups grading filter, and "TA sees only their groups". CONFLICT WITH BRIEF: groups are not in the v1 list, but big first-year courses (hundreds of students, several lab groups, several TAs) need them for the grading queue. Groupings and auto-create: **later**.

### 5.2 Communication rooms

- **What:** optional Matrix chat room per course and per group, kept in sync with membership (`public/communication/provider/matrix`).
- **Kani verdict:** **never** (WhatsApp via WAHA and in-app discussions cover this).

---

## 6. Cohorts (site-wide groups)

- **What:** sets of users defined at site or category level, independent of courses: e.g. "Engineering, Stage 2, morning study". Used to enrol in bulk (cohort sync, manual enrol of a cohort), as MFA factors, in reports and in the Cohort roles tool.
- **Options:** name, ID number, description, context (system or category), visible, custom fields, theme per cohort (if `allowcohortthemes`), owning component (cohorts created by a plugin cannot be edited by hand).
- **Tools:** CSV upload of cohorts, assign members, bulk add users to cohort from the user list.
- **Moodle path:** `public/cohort/`, `public/admin/tool/cohortroles/`.
- **Kani verdict:** **later** as a manual feature. In v1, the SIS sync should create the equivalent structure (department, stage, study type, section) as **student groups at organisation level** so courses can be filled automatically. Iraqi universities split students by department, stage (year), and often morning vs evening study; confirm the exact attributes with each SIS.

---

## 7. Multi-tenancy

- **What:** core Moodle has no tenants. Separation inside one site is done with categories + category managers + cohorts. Real multi-tenancy exists only in the commercial Moodle Workplace.
- **Kani verdict:** **never** inside one database. The brief already decides one database per university; inside it, use organisation units (colleges, departments) for scoping.

---

## Summary

| Feature | Verdict | Note |
| --- | --- | --- |
| User profile and account record | v1 | Model Iraqi multi-part names and two scripts |
| Custom profile fields | later | SIS provides most fields |
| User preferences (language, theme, style, notifications) | v1 | Others later |
| Browse users, filters, export, suspend | v1 | Bulk messaging later |
| CSV user + enrolment upload | v1 | CONFLICT WITH BRIEF: needed by any university without supported SIS |
| Suspend, archive, anonymise | v1 | Keep grades of graduates |
| Login as (impersonation) | v1 | Site admins only, audited |
| Contact site support form | later | A link suffices |
| User tours editor | later | Ship a built-in first-run tour instead |
| Login, password policy, lockout, reset | v1 | Fortify; Moodle hashes import as-is unless peppered |
| Password reset by WhatsApp or admin | v1 | CONFLICT WITH BRIEF (guess): email is unreliable for students |
| Manual accounts | v1 | Default |
| Email self-registration | never / later | Never for universities; later for training centres |
| LDAP / Active Directory | later | Moves up if pilot uses on-premises AD only |
| Microsoft / Google login (OAuth 2, OIDC) | v1 | CONFLICT WITH BRIEF: expected by lecturers and students |
| SAML / Shibboleth | later | Generic SAML 2 if asked |
| External DB auth | later | SIS sync replaces it |
| LTI auth | never in v1 | LTI out of scope |
| API tokens / service accounts | v1 | Sanctum |
| OAuth 2 server | later | |
| MFA | later | TOTP for admins could be v1 cheaply |
| Site policies and consent | later | Start with one versioned policy |
| Contexts (scope tree) | v1 | Four levels: site, org unit, course, activity |
| Fixed roles (admin, org manager, teacher, assistant, student, guest) | v1 | Defined in code |
| Custom roles | later | Copy-and-toggle at site level |
| Capabilities (abilities) | v1 | About 40 to 60, not 768 |
| Per-context permission overrides | later | Only as a few named course switches |
| Role assignment rules (who can assign whom) | v1 | Fixed in code |
| Other users (role without enrolment) | v1 | E.g. external examiner as course viewer |
| Parent/mentor roles, cohort roles | later | School market |
| Switch role / student view | v1 | Simple toggle |
| Context freezing / archived courses | v1 | Read-only after term |
| Enrolment status, dates, participants page | v1 | |
| Manual enrolment | v1 | |
| Self enrolment with key and group key | v1 | CONFLICT WITH BRIEF: main way lecturers fill courses today |
| Guest access to courses | later | Public open courses |
| Cohort sync | later | SIS sync covers v1 |
| Course meta link | later | Needed for combined sections |
| Category enrolments | never | Rarely used |
| External database enrolment | never | Replaced by purpose-built SIS sync (v1) |
| LDAP enrolment | later | |
| Flat file and IMS Enterprise | never | |
| Publish as LTI tool | never in v1 | |
| Paid enrolment | later / never | Training centres only |
| Groups and group modes | v1 | CONFLICT WITH BRIEF: needed for large courses and TA grading |
| Groupings, auto-create groups | later | |
| Matrix communication rooms | never | WhatsApp and discussions instead |
| Cohorts (manual) | later | SIS creates org-level student groups in v1 |
| Multi-tenancy inside one site | never | One database per university |
