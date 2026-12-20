# Roles and permissions

Spec ID: 002 | Status: Draft | Version scope: v1 | Depends on: 001 (accounts). Used by every later spec (courses, enrolment and groups, assignments, quizzes, gradebook, discussions, SIS sync, audit log), which reference abilities from the catalogue defined here.

## 1. Summary

Kani has a fixed set of roles defined in code, not editable permission tables. A role is held at one of three scopes: the whole site, an org unit (university, college, department, centre) and everything under it, or one course. Each role maps to a fixed list of abilities; a few named per-course switches (for example "assistants can grade") adjust the course roles. Teachers can preview their course as a student ("Student view"). Every permission decision needs at most two small lookups, is cached safely under Octane, and can be explained to an admin in one screen.

## 2. Users and roles

| Role | Scope | Typical person | Summary of power |
| --- | --- | --- | --- |
| site_admin | site | University IT | Everything, including settings, site admins, login as. Never "participates" as a student |
| registrar | site | Registration office | Accounts, enrolments and course roles everywhere, org-unit roles below site level, read all courses and grades. No site settings |
| org_manager | org unit subtree | Dean, head of department, department office | Create and manage courses in the subtree, assign course roles there, appoint org roles in strictly lower units, read all content and grades there. Does not edit teaching content or grade |
| org_viewer | org unit subtree | Quality assurance, auditor | Read-only access to courses, participants and grades in the subtree |
| teacher | course | Lecturer | Edit course and content, grade, manage assistants, students and viewers, set course switches |
| assistant | course | Teaching assistant, demonstrator | View, help, grade and grant extensions when switches allow, limited to own groups in separate-groups mode unless allowed |
| student | course | Student | Participate: submit, attempt, post, see own grades |
| viewer | course | External examiner, observer | Read-only course, assessments and grades; student identities hidden unless allowed |
| guest | none | Not signed in | Login pages only in v1 |

## 3. User stories

### US-1 Build the university structure (P1)
As a site admin, I want to create the org unit tree (university, colleges, departments, centres) so that roles and courses can be scoped to it.

Acceptance scenarios:
1. Given an empty install, When the setup wizard finishes, Then exactly one root unit of type `university` exists with the university's name in at least one locale.
2. Given the root "University of Zakho", When I add college "College of Science" (code `SCI`) and under it department "Computer Science" (code `SCI-CS`), Then their paths are `1`, `1.2`, `1.2.3` and the tree shows them nested.
3. Given the code `SCI-CS` exists, When I add another unit with code `sci-cs`, Then I see "This code is already used" (codes compare case-insensitively).
4. Given "Computer Science" sits under "College of Science", When I move it under "College of Engineering", Then its path and every descendant's path are rewritten in one transaction, and a dean of Science immediately loses access to its courses.
5. Given "College of Science", When I try to move it under its own department, Then I see "A unit cannot be moved under itself or its descendants."
6. Given a department with 4 non-archived courses, When I try to archive it, Then I see "Archive or move its 4 active courses first."

### US-2 Appoint staff roles (P1)
As a site admin, I want to give people site and org-unit roles so that registrars, deans and quality staff can work without being admins.

Acceptance scenarios:
1. Given user Hawre, When I assign `org_manager` at "College of Science", Then Hawre gets the in-app and email notice "You are now Org manager of College of Science", and an audit row records actor, role, unit.
2. Given Hawre already holds `org_manager` at "College of Science", When I assign the same again, Then nothing changes and I see "Already assigned."
3. Given I try to assign `registrar` with an org unit, When I save, Then I see "Registrar is a site-wide role" (site roles never have a unit).
4. Given I try to assign `org_viewer` without a unit, When I save, Then I see "Choose an org unit".

### US-3 A dean oversees the whole college (P1)
As an org_manager for a college, I want to see every course, participant list and gradebook in my college and its departments so that I can follow teaching quality.

Acceptance scenarios:
1. Given Hawre is org_manager at "College of Science" (path `1.2`), When he opens course "Algorithms" owned by department `1.2.3`, Then he can view content including hidden items, the participant list with student numbers, and the gradebook.
2. Given the same, When he tries to edit a section or a grade, Then the edit controls are absent and direct requests return 403.
3. Given course "Contract Law" owned by "College of Law" (`1.5`), When Hawre opens it, Then he gets 404 (not 403, to avoid revealing course existence across colleges).
4. Given Hawre's role ends, When he next opens "Algorithms", Then access is denied on that request (no stale cache).

### US-4 Department heads appointed by the dean (P2)
As an org_manager for a college, I want to appoint heads of department as org_managers of their departments so that I don't need IT for every change.

Acceptance scenarios:
1. Given Hawre is org_manager at `1.2`, When he assigns Shilan `org_manager` at department `1.2.3`, Then it succeeds.
2. Given the same, When he tries to assign someone `org_manager` at `1.2` (his own level) or at `1.5` (another college), Then the request returns 403.
3. Given Hawre assigns Shilan `org_viewer` at `1.2.3`, Then it succeeds; assigning `org_viewer` at `1.2` (his own unit) returns 403 (FR-022).

### US-5 Teacher manages course people (P1)
As a teacher, I want to add assistants, students and an external examiner to my course, but not other teachers, so that the department keeps control of who teaches.

Acceptance scenarios:
1. Given I am teacher in "Algorithms", When I add user Rawa as `assistant`, Then Rawa sees the course in "My courses" on the next page load.
2. Given the same, When I try to add Dilan as `teacher`, Then the option is not offered and a direct request returns 403.
3. Given Rawa is `assistant`, When I change her role to `student`, Then her course member row has role `student` (one role per person per course) and an audit row records the change.
4. Given I try to remove the only teacher of the course (myself), When I confirm, Then I see "A course must keep at least one teacher; ask your department office."

### US-6 Course permission switches (P1)
As a teacher, I want a few clear switches for what assistants and students may do so that I don't need a permissions matrix.

Acceptance scenarios:
1. Given a new course, When I open "Course settings > People and permissions", Then I see: Assistants can grade (on), Assistants can grant extensions (on), Assistants can edit content (off), Assistants see all groups (off), Students see the participant list (on), Viewers see student identities (off).
2. Given I turn "Assistants can grade" off, When assistant Rawa opens the grading queue, Then she sees submissions read-only and the "Save grade" control is absent; a direct grade request returns 403.
3. Given I change any switch, Then the change applies to the next request of every member and an audit row records old and new values.

### US-7 Assistants limited to their groups (P1)
As a teacher of a 400-student first-year course with 8 lab groups, I want each assistant to see only their own groups in separate-groups mode so that grading is divided cleanly.

Acceptance scenarios:
1. Given course group mode `separate`, assistant Rawa is a member of groups "Lab A" and "Lab B", and "Assistants see all groups" is off, When she opens participants or the grading queue, Then she sees only students in Lab A and Lab B.
2. Given Rawa is in no group, When she opens the grading queue, Then she sees no students and the notice "You are not in any group of this course. Ask the teacher to add you to a group."
3. Given I turn "Assistants see all groups" on, When Rawa reloads, Then she sees all 400 students.
4. Given group mode `visible` or `none`, Then Rawa sees all students regardless of the switch.

### US-8 Student view (P1)
As a teacher, I want to see my course exactly as a student does so that I can check content before releasing it.

Acceptance scenarios:
1. Given I am teacher in "Algorithms", When I turn on "Student view", Then hidden sections and teacher-only controls disappear, a banner shows "Student view. Return to teacher view.", and content is filtered as for a student with no group, no progress and no personal overrides.
2. Given Student view is on, When I press "Submit" on an assignment or "Start attempt" on a quiz, Then the buttons are disabled with the hint "Not available in Student view" and direct requests return 403.
3. Given Student view is on in "Algorithms", When I open another course I teach, Then that course shows the normal teacher view (Student view is per course).
4. Given I sign out, When I sign in again, Then Student view is off everywhere.
5. Given a student, When they look for a Student view control, Then there is none.

### US-9 Archived courses are read-only (P1)
As a registrar, I want archived courses to be frozen so that last year's records cannot be changed.

Acceptance scenarios:
1. Given "Algorithms 2025-2026" is archived, When its teacher opens it, Then they can view content, submissions and grades, but every edit, grade, enrolment or settings change returns 403 with "This course is archived and read-only."
2. Given the same, When a site admin tries to edit a grade, Then it is also refused; the only allowed change is "Unarchive" by site_admin, registrar or an org_manager whose subtree contains the course.
3. Given the course is archived, Then students still see it under "Past courses" with their own grades and feedback.

### US-10 Explain a permission decision (P2)
As a site admin, I want to check why a user can or cannot do something in a course so that I can answer support tickets without guessing.

Acceptance scenarios:
1. Given Rawa (assistant in "Algorithms"), When I check ability `assignment.grade` in that course, Then I see "Denied: course switch Assistants can grade is off (changed by Dr Ahmed on 3 Nov 2026)."
2. Given Hawre (org_manager at College of Science), When I check `gradebook.view_all` in "Algorithms", Then I see "Allowed: org_manager at College of Science (ancestor of Computer Science)."
3. Given an archived course and any write ability, Then the first reason listed is "Denied: course archived."

### US-11 Manage site admins safely (P1)
As a site admin, I want to add and remove site admins without ever leaving the site with none.

Acceptance scenarios:
1. Given two site admins, When I remove the other one, Then they lose admin rights on their next request and an audit row is written.
2. Given I am a site admin, When I try to remove my own site_admin role, Then I see "You cannot remove your own site admin role."
3. Given only one active site admin exists, When anyone tries to remove, suspend or archive that account, Then it is refused (001 FR-055).

### US-12 Access ends immediately (P1)
As a registrar, I want role removals, unenrolments and suspensions to take effect at once so that a removed person cannot keep working from an open tab.

Acceptance scenarios:
1. Given Rawa is assistant in "Algorithms" with the grading page open, When the teacher removes her, Then her next save returns 403 and the page reloads to "You no longer have access to this course."
2. Given a student's course membership is set to `suspended`, When they reload the course, Then they get 404 and the course leaves "My courses".
3. Given a user is suspended (001), Then all sessions end and no permission check passes.

### US-13 External examiner (P2)
As a teacher, I want to give an external examiner read-only access with student identities hidden so that marking can be reviewed fairly.

Acceptance scenarios:
1. Given Dr Karwan is `viewer` in "Algorithms" and "Viewers see student identities" is off, When he opens submissions and the gradebook, Then students appear as `Student 1`, `Student 2`... (stable per course) and student numbers, emails and photos are hidden.
2. Given the switch is on, Then names and student numbers are shown.
3. Given any write action, Then it is refused.

### US-14 Not signed in (P1)
As a visitor who is not signed in, I want a clear path to sign in so that I am not shown broken pages.

Acceptance scenarios:
1. Given I am not signed in, When I open `/courses/412`, Then I am redirected to the sign-in page with `return_to=/courses/412`.
2. Given I am not signed in, Then no ability passes except viewing the login, forgot-password and language pages.

## 4. Functional requirements

### 4.1 Roles and scopes

- FR-001: Roles MUST be a fixed PHP enum set in code: `SiteRole` (`site_admin`, `registrar`), `OrgRole` (`org_manager`, `org_viewer`), `CourseRole` (`teacher`, `assistant`, `student`, `viewer`). There MUST be no runtime role creation, capability table or per-context override table in v1.
  Kani differs: Moodle stores roles in `role`, 269 core capabilities in `public/lib/db/access.php` (768 with plugins) and permission values per context in `role_capabilities` (allow, prevent, prohibit, inherit), editable at every context through `public/admin/roles/define.php`, `override.php` and `permissions.php`. Arbitrary overrides are the main source of Moodle permission support tickets.
- FR-002: Scopes MUST be: site, org unit (including all descendants), course. Activity-level scope is out of scope for v1.
  Moodle: context levels system 10, user 30, category 40 (nested), course 50, module 70, block 80 (`public/lib/accesslib.php` constants); a role assigned at a context applies to everything below it.
- FR-003: Site admins MUST be stored as `staff_roles` rows with role `site_admin`, not in configuration.
  Kani differs: Moodle keeps site admins as a comma-separated id list in `$CFG->siteadmins` (`is_siteadmin()`), with no foreign key and only the config log as history.
- FR-004: A person MUST hold at most one course role per course (`course_members` unique on course and user, owned by the enrolment spec).
  Kani differs: Moodle allows several role assignments per user per course (`role_assignments` has no unique key) and unions their capabilities.
- FR-005: The effective ability set MUST be the union of: site role abilities, org role abilities from any assignment on the course's org unit or an ancestor, and course role abilities (after switches). There is no "prohibit" in v1.
  Moodle: `has_capability_in_accessdata()` takes the first non-inherit value per role walking up the path, any `CAP_PROHIBIT` denies, any role ending on `CAP_ALLOW` grants.
- FR-006: Participation abilities (`assignment.submit`, `quiz.attempt`, `gradebook.view_own`, `course.appear_as_student`) MUST come only from an active `student` course role, never from site or org roles. Kani differs: Moodle's `is_siteadmin()` short-circuit in `has_capability()` gives admins every capability, including `mod/assign:submit` and `mod/quiz:attempt`.

### 4.2 Org units

- FR-007: Org units MUST form one tree with exactly one root of type `university`. Allowed types: `university`, `college`, `department`, `centre`, `office`. A `college` MUST have the root as parent; a `department` MUST have a `college` or the root as parent; `centre` and `office` MAY sit anywhere. Maximum depth 6.
  Moodle: course categories nest without types (`course_categories`, context level 40).
- FR-008: Each unit MUST have a `code` (unique, case-insensitive, 1 to 30 characters `A-Z a-z 0-9 . _ -`), an optional unique `sis_code`, a name in at least one locale and optionally in all five, an optional short name, a sort order and a status (`active`, `archived`).
- FR-009: Units MUST store a materialised `ltree` path of ids (for example `1.2.3`). Moving a unit MUST rewrite the subtree paths in one statement inside a transaction and MUST refuse a move under itself or a descendant.
  Moodle: `context.path` varchar like `/1/3/57`; moving a category rewrites every descendant context including courses, activities and blocks, using `context_temp` for rebuilds.
- FR-010: A unit with non-archived courses or active child units MUST NOT be archived. A unit MUST NOT be hard-deleted once any course, staff role or account references it (foreign keys `ON DELETE RESTRICT`).
- FR-011: Unit names MUST be shown in the viewer's locale with fallback order: viewer locale, `ar` for Arabic-script locales or `en` for Latin-script locales, then the first name present.

### 4.3 Staff role assignment

- FR-012: `site_admin` and `registrar` assignments MUST have no org unit; `org_manager` and `org_viewer` MUST have one.
- FR-013: An assignment MUST record `source` (`manual`, `sis`), `assigned_by`, `created_at`. Rows with `source = sis` MUST be read-only in the interface; the SIS sync adds and removes them.
- FR-014: Assigning a role a user already holds at the same unit MUST be a no-op with a clear message. Moodle: `role_assign()` returns the existing id without an event when the row exists.
- FR-015: Removing a staff role MUST take effect on the user's next request (cache invalidation, section 10).
- FR-016: A user MUST NOT remove their own `site_admin` role, and the last active site admin's role MUST NOT be removed. Moodle: `public/admin/roles/admins.php` skips `$USER->id` on removal.
- FR-017: Staff role assignments MUST NOT be possible for accounts that are not `active` or `pending`.

### 4.4 Who may assign which role

- FR-018: The assign matrix MUST be:

| Actor | May assign | Where |
| --- | --- | --- |
| site_admin | any role | anywhere |
| registrar | org_manager, org_viewer; teacher, assistant, student, viewer | any unit; any course |
| org_manager | org_manager, org_viewer | units strictly below their own unit |
| org_manager | teacher, assistant, student, viewer | courses in their subtree |
| teacher | assistant, student, viewer | own course |
| assistant, student, viewer, org_viewer | nothing | |

  Moodle: `get_default_role_archetype_allows('assign', ...)` in `public/lib/accesslib.php`: manager may assign manager, coursecreator, editingteacher, teacher, student; editingteacher may assign teacher and student; everyone else nothing. Stored as rows in `role_allow_assign`, editable at `public/admin/roles/allow.php`.
- FR-019: The same matrix MUST govern removing and changing roles: an actor may change a member's role only if they may assign both the old and the new role.
- FR-020: A course MUST keep at least one active `teacher` unless it is archived; removing or demoting the last teacher MUST be refused for teachers and allowed for site_admin, registrar and org_manager in scope (with a warning).
- FR-021: Only site_admin MAY assign `site_admin` and `registrar`.
- FR-022: An org_manager MUST NOT assign any org role at their own unit or above it, and MUST NOT remove an org role held at their own unit or above.

### 4.5 Ability catalogue

- FR-023: Abilities MUST be a PHP enum `Ability` with string values `area.action`. Laravel Gates MUST be registered from this enum; policies call `Permissions::allows($user, Ability, $scope)`. Later specs add abilities to this enum and to the default map in the same change.
- FR-024: The default map MUST be (A = allowed; S = allowed when the named switch is on; G = limited to own groups in separate-groups mode unless `assistants_see_all_groups`; R = read-only form):

| Ability | site_admin | registrar | org_manager | org_viewer | teacher | assistant | student | viewer |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| site.settings.manage | A | | | | | | | |
| site.admins.manage | A | | | | | | | |
| org_units.manage | A | | | | | | | |
| staff_roles.assign | A | A (FR-018) | A (FR-018) | | | | | |
| users.view | A | A | A (subtree) | A (subtree) | | | | |
| users.manage | A | A | A (subtree, 001) | | | | | |
| users.login_as | A | | | | | | | |
| audit.view | A | A | A (subtree) | | | | | |
| sis.manage | A | A | | | | | | |
| reports.view | A | A | A (subtree) | A (subtree) | A (own course) | | | |
| course.create | A | A | A (subtree) | | | | | |
| course.view | A | A | A | A | A | A | A | A |
| course.view_hidden | A | A | A | A | A | A | | A |
| course.edit_settings | A | A | A | | A | | | |
| course.edit_content | A | | | | A | S `assistants_can_edit_content` | | |
| course.archive | A | A | A | | | | | |
| course.manage_permissions | A | | | | A | | | |
| course.student_view | A | | A | | A | A | | |
| members.view | A | A | A | A | A | A, G | S `students_see_participants` (names and photos only) | A |
| members.view_identity | A | A | A | A | A | A, G | | S `viewers_see_identities` |
| members.manage | A | A | A | | A (FR-018) | | | |
| groups.manage | A | A | A | | A | | | |
| groups.access_all | A | A | A | A | A | S `assistants_see_all_groups` | | A |
| messages.send_to_course | A | | | | A | A, G | | |
| announcements.post | A | | | | A | A | | |
| discussions.participate | | | | | A | A | A | |
| discussions.moderate | A | | | | A | A | | |
| assignment.view_submissions | A | A | A | A | A | A, G | | A |
| assignment.grade | A | | | | A | S `assistants_can_grade`, G | | |
| assignment.grant_extension | A | | | | A | S `assistants_can_grant_extensions`, G | | |
| assignment.release_grades | A | | | | A | | | |
| assignment.submit | | | | | | | A | |
| quiz.preview | A | | A | | A | A | | A |
| quiz.attempt | | | | | | | A | |
| quiz.view_reports | A | A | A | A | A | A, G | | A |
| quiz.grade_manual | A | | | | A | S `assistants_can_grade`, G | | |
| quiz.manage_overrides | A | | | | A | | | |
| quiz.regrade_reopen | A | | | | A | | | |
| question_bank.manage | A | | | | A | S `assistants_can_edit_content` | | |
| gradebook.view_all | A | A | A | A | A | A, G | | A |
| gradebook.edit | A | | | | A | | | |
| gradebook.export | A | A | A | A | A | A, G | | |
| gradebook.view_own | | | | | | | A | |
| gradebook.finalise | A | A | A | | | | | |

  Moodle evidence for the defaults: `moodle/site:accessallgroups` allows editingteacher and manager but not teacher (non-editing); `mod/assign:grade`, `mod/assign:grantextension`, `mod/quiz:grade`, `mod/quiz:viewreports` and `moodle/grade:export` allow teacher (non-editing); `moodle/grade:edit`, `mod/assign:releasegrades`, `mod/quiz:manageoverrides`, `mod/quiz:reopenattempts`, `moodle/course:manageactivities` allow only editingteacher and manager; `moodle/course:viewparticipants` allows student; `moodle/site:viewuseridentity` allows teacher, editingteacher, manager (`public/lib/db/access.php`, `public/mod/assign/db/access.php`, `public/mod/quiz/db/access.php`).
- FR-025: Org role abilities MUST apply only to courses whose org unit is the assigned unit or a descendant (`course_unit.path <@ assigned_unit.path`). Registrar and site_admin abilities apply to every course.
- FR-026: Course role abilities MUST apply only while the member's status is `active` and `now()` is within `starts_at` and `ends_at` (NULL = open). Moodle: `can_access_course()` and `is_enrolled()` check `user_enrolments.status`, `enrol.status` and `timestart < now AND (timeend = 0 OR timeend > now)`.
- FR-027: A hidden course (courses spec) MUST be visible only to holders of `course.view_hidden`. Moodle: `can_access_course()` requires `moodle/course:viewhiddencourses` (coursecreator, teacher, editingteacher, manager) when `course.visible = 0`.
- FR-028: When a user has no ability to view a course, course URLs MUST return 404, not 403. Inside a course the user can view, missing abilities return 403.

### 4.6 Per-course switches

- FR-029: Each course MUST have these switches with defaults: `assistants_can_grade` (true), `assistants_can_grant_extensions` (true), `assistants_can_edit_content` (false), `assistants_see_all_groups` (false), `students_see_participants` (true), `viewers_see_identities` (false).
  Moodle: the same effects need role overrides at the course context on `mod/assign:grade`, `moodle/site:accessallgroups`, `moodle/course:viewparticipants` and others (`public/admin/roles/override.php`).
- FR-030: Only holders of `course.manage_permissions` MAY change switches; each change MUST be audited with old and new values.
- FR-031: Course copy (courses spec) MUST copy switches; SIS-created courses MUST get the defaults.
- FR-032: When `students_see_participants` is on, students MUST see only display names and photos of active members, never identity fields.

### 4.7 Groups and visibility

- FR-033: In a course or activity with group mode `separate`, a holder of a G-limited ability without `groups.access_all` MUST be limited to students who share at least one group with them. With no groups, they see no students and a notice.
  Moodle: `groups_get_course_groupmode()` with `SEPARATEGROUPS` and `moodle/site:accessallgroups`; `loginas_helper::get_context_user_can_login_as()` applies the same shared-group test.
- FR-034: In `visible` and `none` group modes, G limits MUST NOT apply.

### 4.8 Student view

- FR-035: Holders of `course.student_view` MUST be able to turn Student view on and off per course; the state MUST live in the session only, keyed by course id, and end on sign out.
  Moodle: `role_switch()` in `public/lib/accesslib.php` stores `$USER->access['rsw'][$contextpath]` in the session; `public/course/switchrole.php` lists roles from `get_switchable_roles()` (switch matrix: manager to editingteacher, teacher, student, guest; editingteacher to teacher, student, guest; teacher to student, guest).
- FR-036: While Student view is on in a course, abilities in that course MUST be exactly the `student` set, with participation abilities (`assignment.submit`, `quiz.attempt`, `discussions.participate`) and `gradebook.view_own` evaluating to "visible but disabled". Content filtering MUST behave as for a student with no group memberships, no completion progress and no personal overrides.
  Kani differs: Moodle's switched user keeps their own user id, so a teacher switched to Student can create real submissions and posts under the teacher's account.
- FR-037: Student view MUST NOT change abilities outside that course, and MUST NOT be available to students or viewers.
- FR-038: A banner MUST show while Student view is on, with "Return to teacher view".

### 4.9 Archived courses and guards

- FR-039: In an archived course every ability whose name is not `*.view*`, `*.export`, `quiz.preview` or `gradebook.view_own` MUST be denied for every role, site_admin included. Only `course.archive` (to unarchive) remains for site_admin, registrar and org_manager in scope.
  Moodle: with `contextlocking` on, `has_capability()` denies every `captype = write` capability in a locked context; `contextlockappliestoadmin` (default 1) applies it to admins too; only `moodle/site:managecontextlocks` is exempt.
- FR-040: Accounts that are not `active` MUST fail every ability. Moodle: `has_capability()` returns false for deleted users and `require_login()` blocks suspended ones.
- FR-041: During login as (001), abilities MUST be the target's, limited to read (001 FR-071), and MUST NOT include `users.login_as`. Moodle: `has_capability()` refuses any context outside `$USER->loginascontext`.
- FR-042: Guests (not signed in) MUST have no abilities in v1. Moodle: `has_capability()` never gives write or risky (`RISK_XSS`, `RISK_CONFIG`, `RISK_DATALOSS`) capabilities to the guest user or user id 0.

### 4.10 Check access

- FR-043: Site admins and registrars SHOULD have a "Check access" screen: pick a user, a course or org unit, and an ability; the result MUST list each reason in evaluation order (account status, login as, archived course, participation rule, site role, org roles with the unit that grants them, course role, switch with who changed it and when, group limit).
  Moodle: `public/admin/roles/check.php` and `public/admin/tool/capability/`.
- FR-044: An account page SHOULD show all roles of the user: staff roles with units and source, and course roles (from the enrolment spec). Moodle: `public/admin/roles/usersroles.php`.

### 4.11 Evaluation and caching

- FR-045: Ability evaluation MUST follow the order in section 5.2 and MUST be a pure function of (account status, impersonation state, staff roles, org tree, course facts, membership, switches, student view state, group membership when needed).
- FR-046: A request MUST issue at most 1 database query for permission data when caches are warm (0 typical) and at most 3 when cold, regardless of how many checks the page makes.
- FR-047: Role, membership, switch, org tree and account status changes MUST invalidate the affected caches in the same Action that makes the change, so the next request sees the new state.
  Moodle: `mark_user_dirty()` and `context::mark_dirty()` write `accesslib/dirtyusers` and `accesslib/dirtycontexts` flags in `cache_flags`; `reload_if_dirty()` reloads accessdata on the next check; a system-level change reloads everyone.

## 5. Business rules and calculations

### 5.1 Scope tests

```
inSubtree(course, unit)   = course.org_unit.path <@ unit.path
orgRolesFor(user, course) = { r.role | r in staffRoles(user), r.org_unit_id != null, inSubtree(course, r.org_unit) }
memberActive(m)           = m.status = 'active' and (m.starts_at is null or m.starts_at <= now)
                            and (m.ends_at is null or m.ends_at > now)
```

### 5.2 Evaluation order

```
allows(user, ability, scope):
  1. user is null                         -> deny (guest)
  2. user.status != 'active'              -> deny
  3. impersonating and ability is write   -> deny ; ability = users.login_as -> deny
  4. scope is course and course.archived and ability not in archive_safe -> deny
  5. ability in participation:
        studentView(course)               -> "visible-disabled" (deny for writes)
        membership.role = student and memberActive -> allow else deny
  6. scope is course and studentView(course) -> evaluate with role = student only
  7. 'site_admin' in siteRoles            -> allow
  8. ability in map(siteRoles)            -> allow
  9. ability in map(orgRolesFor(user, course or unit)) -> allow
 10. membership active and ability in map(membership.role):
        if marked S: switch on?           else deny
        if marked G: apply group limit to the returned query scope
        -> allow
 11. deny
```

Group limits (G) do not change the yes/no answer for course-level checks; they add a constraint that query builders apply (`StudentQueryBuilder::visibleTo($user, $course)`), and per-student checks (grading one submission) test shared group membership.

### 5.3 Student view state

```mermaid
stateDiagram-v2
    [*] --> TeacherView
    TeacherView --> StudentView: toggle on (has course.student_view)
    StudentView --> TeacherView: toggle off
    StudentView --> TeacherView: sign out or session expiry
    StudentView --> TeacherView: membership or staff role removed
```

### 5.4 Org unit move

```
move(unit u, new parent p):
  require p.path not <@ u.path
  BEGIN
    UPDATE org_units SET path = p.path || subpath(path, nlevel(u.path) - 1)
     WHERE path <@ u.path;
    UPDATE org_units SET parent_id = p.id WHERE id = u.id;
  COMMIT
  bump org_tree_version
```

Depth after move MUST stay at or below 6.

### 5.5 Anonymous labels for viewers

When `viewers_see_identities` is off, students are labelled `Student N`, where N is the 1-based rank of the course member id among student members of the course, stable for the life of the membership.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, rename, move, archive org units | site_admin | site |
| Assign or remove site_admin, registrar | site_admin | site |
| Assign or remove org_manager, org_viewer | site_admin; registrar | site |
| | org_manager | units strictly below own |
| Assign or change course roles | site_admin, registrar | any course |
| | org_manager | courses in subtree |
| | teacher | own course; assistant, student, viewer only |
| Change course switches | site_admin, teacher | course |
| Use Student view | site_admin, org_manager (subtree), teacher, assistant | course |
| Unarchive a course | site_admin, registrar, org_manager | site / subtree |
| Check access screen | site_admin, registrar | site |
| View a user's roles | site_admin, registrar; org_manager and org_viewer for accounts in subtree | site / subtree |

## 7. Data model

PostgreSQL with `ltree`. One database per university.

### 7.1 `org_units`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| parent_id | bigint NULL FK `org_units(id)` ON DELETE RESTRICT | |
| type | text NOT NULL | CHECK in (`university`, `college`, `department`, `centre`, `office`); CHECK `(parent_id IS NULL) = (type = 'university')` |
| code | citext NOT NULL | UNIQUE; CHECK `code ~ '^[A-Za-z0-9._-]{1,30}$'` |
| sis_code | text NULL | partial UNIQUE where not null |
| name | jsonb NOT NULL | object with optional keys `ckb`, `kmr-Arab`, `kmr`, `ar`, `en`; CHECK `jsonb_typeof(name) = 'object' AND name <> '{}'`. JSONB because it is a fixed small locale map always read whole; columns per locale would be equally valid |
| short_name | jsonb NULL | same shape |
| path | ltree NOT NULL | UNIQUE; GiST index; CHECK `nlevel(path) <= 6` |
| status | text NOT NULL DEFAULT 'active' | CHECK in (`active`, `archived`) |
| sort_order | integer NOT NULL DEFAULT 0 | |
| created_at, updated_at | timestamptz NOT NULL | |

Unique index `org_units_single_root` on `((true))` `WHERE parent_id IS NULL`. Index (`parent_id`, `sort_order`).

### 7.2 `staff_roles`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE CASCADE | index |
| role | text NOT NULL | CHECK in (`site_admin`, `registrar`, `org_manager`, `org_viewer`) |
| org_unit_id | bigint NULL FK `org_units(id)` ON DELETE RESTRICT | index |
| source | text NOT NULL DEFAULT 'manual' | CHECK in (`manual`, `sis`) |
| assigned_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| created_at | timestamptz NOT NULL | |

CHECK `(role IN ('site_admin','registrar')) = (org_unit_id IS NULL)`. UNIQUE (`user_id`, `role`, `org_unit_id`) `NULLS NOT DISTINCT` (PostgreSQL 15+).

Removal deletes the row; history lives in the audit log.

### 7.3 `course_role_settings`

| Column | Type | Rules |
| --- | --- | --- |
| course_id | bigint PK FK `courses(id)` ON DELETE CASCADE | |
| assistants_can_grade | boolean NOT NULL DEFAULT true | |
| assistants_can_grant_extensions | boolean NOT NULL DEFAULT true | |
| assistants_can_edit_content | boolean NOT NULL DEFAULT false | |
| assistants_see_all_groups | boolean NOT NULL DEFAULT false | |
| students_see_participants | boolean NOT NULL DEFAULT true | |
| viewers_see_identities | boolean NOT NULL DEFAULT false | |
| updated_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| updated_at | timestamptz NOT NULL | |

Created in the same Action that creates a course. Typed columns, not JSONB, so each switch has a default, a constraint and a clear migration when a new one is added.

### 7.4 Columns this spec needs from other specs

| Table (owner) | Columns used |
| --- | --- |
| `courses` (courses spec) | `org_unit_id` FK `org_units(id)` ON DELETE RESTRICT; `visible`; `archived_at`; `group_mode` (`none`, `separate`, `visible`) |
| `course_members` (enrolment and groups spec) | `course_id`, `user_id` UNIQUE pair; `role` CHECK in (`teacher`, `assistant`, `student`, `viewer`); `status`; `starts_at`, `ends_at`; index (`user_id`, `status`) |
| `course_group_members` (enrolment and groups spec) | `group_id`, `course_member_id` |
| `users` (001) | `status`, `home_org_unit_id` |

### 7.5 Diagram

```mermaid
erDiagram
    org_units ||--o{ org_units : parent
    org_units ||--o{ staff_roles : "scope of"
    org_units ||--o{ courses : owns
    org_units ||--o{ users : "home of"
    users ||--o{ staff_roles : holds
    users ||--o{ course_members : "member as"
    courses ||--o{ course_members : has
    courses ||--|| course_role_settings : "switches"
    org_units {
        bigint id PK
        bigint parent_id FK
        text type
        citext code UK
        jsonb name
        ltree path UK
        text status
    }
    staff_roles {
        bigint id PK
        bigint user_id FK
        text role
        bigint org_unit_id FK
        text source
    }
    courses {
        bigint id PK
        bigint org_unit_id FK
        text group_mode
        timestamptz archived_at
    }
    course_members {
        bigint id PK
        bigint course_id FK
        bigint user_id FK
        text role
        text status
    }
    course_role_settings {
        bigint course_id PK
        boolean assistants_can_grade
        boolean assistants_see_all_groups
        boolean students_see_participants
    }
```

### 7.6 Code shape

| Piece | Name |
| --- | --- |
| Enums | `SiteRole`, `OrgRole`, `CourseRole`, `Ability`, `CourseSwitch` |
| Map | `RoleAbilities::for(role): AbilitySet` (static, immutable data only) |
| Service | `Permissions` (request-scoped): `allows()`, `explain()`, `visibleStudentsScope()` |
| Loaders | `PermissionDataLoader` (Redis then DB), `OrgTree` (per-worker immutable snapshot with version) |
| Actions | `CreateOrgUnit`, `UpdateOrgUnit`, `MoveOrgUnit`, `ArchiveOrgUnit`, `AssignStaffRole`, `RemoveStaffRole`, `UpdateCourseSwitches`, `ToggleStudentView` |
| Query builders | `OrgUnitQueryBuilder` (`subtreeOf()`, `ancestorsOf()`), `StaffRoleQueryBuilder` (`forUser()`, `atOrAbove()`) |
| DTOs | `OrgUnitData`, `StaffRoleData`, `CourseSwitchesData`, `AccessExplanationData` |

## 8. Events, notifications and audit

| Domain event | Notified | Channel | Audit row |
| --- | --- | --- | --- |
| `OrgUnitCreated`, `OrgUnitUpdated` | nobody | none | Yes (before/after) |
| `OrgUnitMoved` | holders of org roles at the moved unit | in-app | Yes (old and new path) |
| `OrgUnitArchived` | nobody | none | Yes |
| `StaffRoleAssigned` | the user | in-app, email | Yes (actor, user, role, unit, source) |
| `StaffRoleRemoved` | the user | in-app | Yes |
| `SiteAdminGranted`, `SiteAdminRevoked` | all other site admins | in-app, email | Yes (high importance) |
| `CourseSwitchesChanged` | course teachers other than the actor | in-app | Yes (old and new values) |
| `StudentViewToggled` | nobody | none | No (application log only) |
| `AccessDenied` (only for writes refused by archive or login-as rules) | nobody | none | No; metrics counter |

Course role changes fire `CourseMemberRoleChanged` from the enrolment spec's Actions; that spec owns its notifications and audit.

Moodle equivalents: `\core\event\role_assigned`, `role_unassigned`, `role_allow_*_updated`, `role_capabilities_updated` (`public/lib/classes/event/`); site admin changes only go to `add_to_config_log('siteadmins', ...)`.

## 9. Interface notes

| Screen | Notes |
| --- | --- |
| Administration > Organisation | Tree with expand and collapse, drag to move (with confirm dialog listing affected courses and role holders), add child, rename (5 locale tabs), archive. Classic: tree in the main area with details pane. Modern: collapsible cards with breadcrumb. Phone: drill-down list. |
| Administration > Staff roles | Table: person, role, unit, source, assigned by, date. Filters by role and unit. "Assign role" dialog: person picker (search from 001), role, unit picker restricted to what the actor may assign. |
| Account > Roles tab | Staff roles and course roles of one user. |
| Course > People and permissions | The six switches as labelled toggles with one-line explanations; who changed each and when. |
| Course header | "Student view" toggle for allowed roles; banner while on, using the design system's info banner (brick is reserved for brand and AI). |
| Check access | Three pickers and a result card with an ordered reason list (allowed in ink, denied with a clear icon and text, never colour alone). |
| Role names | Translated in all 5 locales via language files (for example assistant: "یاریدەدەر" in Sorani pending proofreading). |

RTL: tree indentation and drag handles use logical properties. Org unit codes and paths displayed `dir="ltr"`. Western digits everywhere, including counts ("4 active courses").

## 10. Performance and Octane notes

- Per request the `Permissions` service (scoped binding, created fresh per request) loads once:
  1. Staff roles of the user: Redis key `perm:staff:{user_id}:{user_perm_version}`, TTL 1 hour; cold path one query on `staff_roles` by `user_id`.
  2. Course facts for the course in scope (`org_unit_id`, `archived_at`, `visible`, `group_mode`, switches): Redis key `perm:course:{course_id}:{course_perm_version}`; cold path one query joining `courses` and `course_role_settings`.
  3. The user's membership in that course: from the "my courses" map cached as `perm:members:{user_id}:{user_perm_version}` (all active memberships of the user, typically 5 to 30 rows); cold path one indexed query on `course_members (user_id, status)`.
- Version keys (`perm:user:{id}:v`, `perm:course:{id}:v`, `perm:orgtree:v`) are integers in Redis, incremented by the Actions in FR-047, so stale entries simply stop being read. Each request reads the versions with one `MGET`.
- The org tree (hundreds of rows) is held per worker as an immutable array of id to path, rebuilt when `perm:orgtree:v` changes. It is not request data, so it is Octane-safe; it never stores user data.
- No permission data in static properties or singletons; `RoleAbilities` holds only constant maps.
- List queries (courses a dean sees, students an assistant may grade) are single joins: `courses JOIN org_units ON path <@ :unit_path` using the GiST index; group-limited lists join `course_group_members` twice. No per-row `allows()` calls in loops; Inertia props carry precomputed `can` flags for the page.
- Exam load: quiz autosave and submit endpoints check `quiz.attempt` from cached data only (zero database queries for permissions), so they add nothing to the 600 requests per second budget beyond Redis `MGET` and `GET`.
- Moodle comparison: accessdata lives in the session and is rebuilt after any change above the user (`get_user_accessdata()`); a system-level change reloads every user; `get_with_capability_sql()` joins five tables with `path LIKE` per list.

## 11. Edge cases

| Case | Expected behaviour |
| --- | --- |
| Person is org_manager of a college and teacher in one of its courses | Union: teacher abilities plus org_manager read abilities; Student view available. |
| Teacher who is also a student in another course | Separate memberships, no conflict. |
| Same person needs to be assistant and student in one course | Not supported (one role per course); report to admin. |
| Assistant in separate-groups course with no group | Sees no students, gets the notice (US-7). |
| Course moved to another department | Old department's org_managers lose access on next request; audit via course update (courses spec). |
| Org unit archived while it still has org role holders | Allowed if no active courses; roles stay but grant nothing new (no active courses); UI lists them for clean-up. |
| Org_manager tries to grant org_viewer at own unit | Refused (FR-022). |
| Removing the last teacher via SIS sync | Allowed for the sync (system actor); course flagged "No teacher" on the org dashboard. |
| Student view while a quiz is open in another tab | That tab's next write is refused; the teacher sees the Student view message. |
| User with staff role is suspended | Staff role rows stay; no ability passes while suspended. |
| Switch changed while assistant is mid-grading | Next save refused if the switch now denies; unsaved text kept in the browser form. |
| Archived course with pending SIS enrolments | SIS sync skips archived courses and reports them. |
| Site admin in Student view | Gets student abilities in that course only (Moodle also applies role switch to admins). |
| Deleting a course (courses spec) | `course_role_settings` cascades; `course_members` handled by its owner. |
| Two site admins remove each other at the same time | Transaction with a row lock on site_admin rows; second request fails the "last site admin" check if it would leave none. |

## 12. Out of scope for v1

| Item | Later |
| --- | --- |
| Custom roles, copy-and-toggle role editor | Later; if added, a site-level `role_ability_overrides (role, ability, allowed)` table read into the cached map |
| Per-activity overrides | Later, as named activity switches |
| Per-course role renaming (Moodle `role_names`) | Later; site-level label overrides per locale may come first |
| Parent or mentor roles, cohort roles (`public/admin/tool/cohortroles/`) | School market |
| Guest access to public courses | Later (guest enrolment) |
| Course-level login as | Later |
| Previewing as a specific group or a specific student | Later (Student view previews a student with no group) |
| Role import and export (Moodle `public/admin/roles/role_schema.xml`) | Not planned |
| Time-limited staff roles (start and end dates) | Later if the pilot asks |

## 13. Moodle import mapping

| Moodle | Kani | Rule |
| --- | --- | --- |
| `course_categories` tree | `org_units` | Import wizard shows the category tree; admin maps each category to an existing unit, a new unit of a chosen type, or "merge into parent". Category `idnumber` to `sis_code` when unique |
| `$CFG->siteadmins` | `staff_roles` `site_admin` | Only for accounts that were imported |
| Role `manager` at system context | `registrar` | Listed for admin confirmation (some sites use manager for IT staff, who should be site_admin) |
| Role `manager` at category context | `org_manager` at the mapped unit | |
| Role `coursecreator` at category | not imported | Reported; org_managers create courses in Kani |
| `editingteacher` in course | `teacher` | |
| `teacher` (non-editing) in course | `assistant` | |
| `student` in course | `student` | |
| `guest`, `user`, `frontpage` assignments | not imported | |
| Custom roles | mapped by `archetype` (as above) | Reported with name and count |
| Role overrides (`role_capabilities` outside system context) | not imported | Report lists course, role, capability, value; where the override matches a switch (for example `moodle/site:accessallgroups` allowed for teacher, `mod/assign:grade` prevented for teacher, `moodle/course:viewparticipants` prevented for student), the importer sets the switch |
| Several roles for one user in one course | highest of teacher > assistant > viewer > student | Reported |
| `role_names` | not imported | Reported |
| Course `groupmode`, `groupmodeforce` | `courses.group_mode` | Courses spec |

## 14. Open questions

1. May teachers add other teachers to their own course? This spec says no (Moodle default); the department office does it. Confirm with the pilot department.
2. Default for "Students see the participant list": on (Moodle default). Some universities may prefer off for privacy of female students. Confirm.
3. Should org_manager be allowed to edit course settings (names, dates) by default? This spec says yes, but not content.
4. Should registrar be able to grade or override grades (for corrections after the exam committee)? This spec says no; gradebook spec decides corrections.
5. Is `office` needed as an org unit type (for example the registration office), or are four types enough? (guess)
6. Should "Students see the participant list" also hide photos? Photos are shown in this spec.
7. Role display names in Badini, Sorani, Kurmanji and Arabic need native-speaker choices (for example "assistant" versus "demonstrator").
