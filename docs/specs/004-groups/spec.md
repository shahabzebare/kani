# Groups and groupings

Spec ID: 004 | Status: Draft | Version scope: v1 | Depends on: 003 (enrolment), 002 (roles and permissions), 010 (courses and sections), 005 (SIS sync and bulk upload), 050 (notifications), 060 (audit log); consumed by 020, 021 (assignments), 032 to 034 (quizzes), 040 (gradebook), 051 (discussions)

## 1. Summary

Teachers split a course into groups (lab groups, tutorial sections, project teams). A grouping is a named set of groups, so one activity can use the lab groups and another the seminar groups. Each course, and each assignment, quiz and discussion, has a group mode: none, separate (people see only their own groups) or visible (people see all groups but act in their own). In separate mode an assistant sees and grades only the students in their own groups. Group self-selection (students choosing a group from a list) comes later.

## 2. Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Create, edit, delete groups and groupings; add and remove members; set group keys; set course and activity group mode; always sees all groups |
| assistant | Member of one or more groups; in separate mode sees and grades only students of their groups (unless the course allows assistants to see all groups); cannot manage groups |
| student | Member of zero or more groups; sees their own groups; in visible mode sees other groups' names and work where the activity shows it; can join a group with a group key (003) |
| viewer | Sees all groups read-only (external examiner) |
| org_manager, org_viewer, registrar, site_admin | See all groups in their scope; org_manager, registrar and site_admin can also manage groups like a teacher |

## 3. User stories

### US-1 Teacher creates groups (P1)
As a teacher, I want to create groups such as "Lab A" and "Lab B", so that I can split a 300-student course for lab work.

Acceptance scenarios:
1. Given course CS101 with no groups, When I create group "Lab A" with description "Sunday 08:30, Lab 3", Then the group exists with 0 members and visibility "visible".
2. Given "Lab A" exists, When I create "lab a", Then I get "A group with this name already exists in this course".
3. Given I enter a group key "LabA-7" that another group in CS101 already uses, Then I get "This key is already used by another group in this course".
4. Given I enter group key "Spring26" equal to the course self-enrolment key, Then I get "A group key must differ from the course enrolment key".

### US-2 Teacher adds and removes members (P1)
As a teacher, I want to add students and assistants to a group, so that each assistant has their own students.

Acceptance scenarios:
1. Given 60 active students not in any group, When I filter "No group", select 30 and add them to "Lab A", Then "Lab A" has 30 members and the message reads "30 people added to Lab A".
2. Given assistant "Hana Rasul" is a course member, When I add her to "Lab A", Then she is listed under "Staff in this group".
3. Given user "Azad Omar" is not a member of CS101, When anything tries to add him to "Lab A", Then the action fails with "Only course members can join a group".
4. Given "Karwan Aziz" is in "Lab B" through the SIS, When I try to remove him from "Lab B", Then the action is disabled with "Managed by the student system".
5. Given a student is in "Lab A", When I move him to "Lab B" with the "Move to" action, Then he is removed from "Lab A" and added to "Lab B" in one transaction.

### US-3 Assistant sees only their groups (P1)
As an assistant, I want the grading queue and participants list to show only my groups' students, so that I mark only my own lab.

Acceptance scenarios:
1. Given assignment "Lab report 1" in separate mode, groups "Lab A" (30 students, assistant Hana) and "Lab B" (28 students, assistant Dilan), When Hana opens the grading queue, Then she sees exactly the 30 Lab A students and the group selector offers only "Lab A".
2. Given Hana requests `/courses/CS101/assignments/12/grading?group={Lab B id}`, Then the server answers 403 and logs nothing in the queue.
3. Given Hana tries to open the grading page of a Lab B student directly by URL, Then the server answers 403.
4. Given Hana is in no group, When she opens the grading queue of a separate-mode assignment, Then she sees no students and the banner "You are not in any group in this course. Ask the teacher to add you to a group."
5. Given the teacher opens the same queue, Then the selector offers "All groups", "Lab A", "Lab B" and "No group", default "All groups".
6. Given the course switch "Assistants can see all groups" is on, When Hana opens the queue, Then she sees all groups like the teacher.

### US-4 Course group mode (P1)
As a teacher, I want to set the group mode for the whole course and optionally force it, so that every activity behaves the same without setting each one.

Acceptance scenarios:
1. Given course group mode "separate" and "Force group mode" on, When I create a quiz, Then its group mode field shows "Separate (set by course)" and cannot be changed.
2. Given course group mode "separate" and force off, When I create an assignment, Then its group mode defaults to "separate" and I may change it to "none".
3. Given force is on and an existing discussion was "visible", Then its effective mode becomes "separate" immediately; its stored value stays "visible" and returns if force is turned off.

### US-5 Activity group mode (P1)
As a teacher, I want each assignment, quiz and discussion to have its own group mode, so that lectures are course-wide while lab work is per group.

Acceptance scenarios:
1. Given discussion "Lab questions" in separate mode, When student "Rawand" (Lab A) opens it, Then he sees only threads posted in Lab A and course-wide threads, and his new thread is posted to Lab A.
2. Given the same discussion in visible mode, Then Rawand sees threads of all groups but can post and reply only in Lab A threads and course-wide threads.
3. Given a student in no group opens a separate-mode discussion, Then he sees only course-wide threads and the notice "You are not in a group, so you can only see posts for everyone".
4. Given quiz "Midterm" in separate mode, When the teacher opens results and chooses "Lab B", Then only Lab B students' attempts are listed and the averages are computed over them.

### US-6 Groupings (P2)
As a teacher, I want to bundle groups into groupings, so that the lab report uses lab groups and the seminar discussion uses seminar groups.

Acceptance scenarios:
1. Given groups "Lab A", "Lab B", "Seminar 1", "Seminar 2", When I create grouping "Labs" with Lab A and Lab B, Then the grouping lists 2 groups.
2. Given assignment "Lab report 1" in separate mode with grouping "Labs", When the teacher opens the grading queue, Then the selector offers "All groups", "Lab A", "Lab B" (not the seminar groups).
3. Given assistant Hana is in "Seminar 1" only and the assignment uses grouping "Labs", Then she sees no students in that assignment (fail closed) and the banner from US-3.4.
4. Given I delete grouping "Labs", Then the groups remain and activities that used it fall back to "all groups of the course", with a warning listing them before I confirm.

### US-7 Group overview (P1)
As a teacher, I want an overview of all groups with member counts and staff, so that I can check balance before the semester.

Acceptance scenarios:
1. Given 6 groups, Then the overview lists each with student count, staff names and grouping names, plus a row "No group: 14 students".
2. Given I export the overview, Then I get an XLSX with one row per (group, member) including student number, name, role and source.

### US-8 Import groups from a file (P2)
As a teacher, I want to upload a list of students and their group names, so that I can reuse the department's lab sheet.

Acceptance scenarios:
1. Given an XLSX with columns `student_number`, `group` and 120 rows across 4 group names, When I upload and check, Then the preview shows "4 groups (2 new), 120 memberships (3 not course members)" and nothing is saved.
2. When I confirm, Then missing groups are created, 117 memberships are added with source `manual`, and the 3 non-members are listed in the result.

### US-9 Auto-create groups (P2)
As a teacher, I want Kani to split all students into groups of a given size, so that I do not assign 300 people by hand.

Acceptance scenarios:
1. Given 103 active students not in a group, When I choose "Groups of 25, alphabetical by family name, naming scheme 'Lab #'", Then the preview shows 4 groups "Lab 1" to "Lab 4" with sizes 26, 26, 26, 25 (the remainder of 3 is spread because a fifth group of 3 would be below 70 percent of 25).
2. Given 103 students and "5 groups, random", Then the preview shows sizes 21, 21, 21, 20, 20.
3. Given a group named "Lab 1" already exists, Then the preview flags "Lab 1 already exists" and "Create" is disabled until I change the scheme.
4. When I confirm, Then groups and memberships are created in one transaction and optionally added to a new grouping I name.

### US-10 Student sees their group (P1)
As a student, I want to see which group I am in and who my assistant is, so that I know whom to ask.

Acceptance scenarios:
1. Given I am in "Lab A" (visibility visible) with assistant Hana, Then my course home shows "Your group: Lab A. Staff: Hana Rasul".
2. Given my group's visibility is "hidden", Then I do not see the group name, but the group still controls what I see in separate-mode activities.

## 4. Functional requirements

### Groups
- FR-001: A group MUST belong to exactly one course and have a name of 1 to 100 characters, unique within the course after trim and case folding.
- FR-002: A group MAY have a description (at most 1,000 characters), an `sis_code` (unique within the course when not null), and a group key (003 rules: 1 to 50 characters, encrypted, unique within the course case-insensitively, different from the course key).
- FR-003: A group MUST have visibility `visible` or `hidden`. Visible groups show their name and staff to their members; hidden groups are shown only to teachers and staff with all-groups access. Visibility never changes access rules in group modes.
- FR-004: Changing visibility of a group that has members SHOULD show a confirmation ("Members will now see this group") and MUST be audited.
- FR-005: Deleting a group MUST delete its memberships and grouping links, MUST NOT delete any submission, attempt, grade or post, and posts made in that group MUST become course-wide posts only visible to staff ("Group deleted") until a teacher moves them. Deleting a group with an `sis_code` MUST be refused while the SIS still sends it (005).

Moodle: `groups_create_group()` and `groups_update_group()` (`public/group/lib.php` lines 261 and 448) refuse a duplicate `idnumber` in the course; `group_form.php` `validation()` refuses duplicate names and an enrolment key already used by another group in the course, and can apply the password policy to group keys (`groupenrolmentkeypolicy`). Moodle has four visibility levels (`GROUPS_VISIBILITY_ALL`, `MEMBERS`, `OWN`, `NONE`, `public/lib/grouplib.php` line 64) and a separate `participation` flag; groups with OWN or NONE visibility cannot be participation groups, so they do not appear in activity group menus, and the form freezes visibility and participation once a group has members (`group_form.php` line 151). `groups_delete_group()` (line 591) deletes calendar events, grouping links, members, the group conversation and files. Kani differs: two visibility levels, no participation flag (every group takes part in group modes), visibility only hides the group's identity from students, so a hidden group can still scope an assistant.

### Membership
- FR-006: Only course members (003) MAY be group members, enforced by the composite foreign key to `course_members`; new group memberships MAY be added only for members with status active or suspended.
- FR-007: A member MAY belong to any number of groups in the course.
- FR-008: Each group membership MUST record `source` in {manual, self_key, sis, csv}, `source_ref`, `added_by` and `created_at`.
- FR-009: Group memberships with source `sis` MUST NOT be removable through the UI; SIS sync adds and removes only its own rows (005).
- FR-010: Suspending or removing a course member (003) MUST NOT delete group memberships; removed members MUST be excluded from all group counts, lists and scoping.
- FR-011: Bulk add and "Move to" MUST accept up to 500 members per action in one transaction.

Moodle: `groups_add_member()` (`public/group/lib.php` line 41) refuses users who are not enrolled (`is_enrolled()`) and records `component` + `itemid` when an enrol plugin owns the membership; `groups_remove_member_allowed()` asks the owning component (`allow_group_member_remove` callback) before manual removal. Moodle deletes all of a user's group memberships when their last enrolment is removed (`unenrol_user()` calls `groups_delete_group_members()`). Kani differs: removal keeps group memberships so restoring a member restores their groups.

### Group modes
- FR-012: Courses MUST have `group_mode` in {none, separate, visible} (default none) and `group_mode_forced` (default false).
- FR-013: Assignments, quizzes and discussions MUST have `group_mode` in {none, separate, visible} and an optional `grouping_id`. New activities MUST default to the course group mode.
- FR-014: The effective group mode of an activity MUST be the course mode when `group_mode_forced` is true, otherwise the activity's own mode.
- FR-015: The set of groups an activity uses MUST be the groups of its grouping when `grouping_id` is set, otherwise all groups of the course.
- FR-016: A user has **all-groups access** in a course when they are teacher, viewer, or hold an org-unit or site role covering the course, or when they are assistant and the 002 course switch `assistants_see_all_groups` is true (002 ability `groups.access_all`).
- FR-017: In effective mode separate, a user without all-groups access MUST see only students who share at least one of the activity's groups with them; with no such group they MUST see no other students (fail closed), with the banner in US-3.4.
- FR-018: In effective mode visible, any member MAY view all groups' content that the activity shows to others, but MUST be able to create content (post, reply) only in groups they belong to or course-wide where the activity allows it.
- FR-019: In effective mode none, groups MUST NOT restrict anything.
- FR-020: The rules in FR-016 to FR-019 MUST be enforced on the server in a single policy service (`GroupScope`) used by every list, count, export, detail page and API endpoint, not only by hiding UI options.
- FR-021: The group selector MUST offer: for all-groups access "All groups", each group of the activity's set, and "No group"; otherwise only the user's own groups within the set (separate) or all groups of the set plus "All groups" (visible). The chosen group MUST be carried in the URL (`?group=ID`) and remembered per user per course as a preference.
- FR-022: Course-level pages (participants list, course gradebook) MUST apply the course group mode with the same rules; the course gradebook for an assistant in separate course mode MUST list only students of their groups.

Moodle: constants `NOGROUPS` 0, `SEPARATEGROUPS` 1, `VISIBLEGROUPS` 2 (`public/lib/grouplib.php` line 29). `groups_get_activity_groupmode()` returns the course mode when `groupmodeforce` is set, else the activity's `groupmode`. `moodle/site:accessallgroups` is given to editingteacher and manager only, so non-editing teachers are limited to their groups by default (`public/lib/db/access.php` around line 398). `groups_get_activity_allowed_groups()` gives all groups in visible mode or with access-all-groups, otherwise only the user's groups, restricted to the activity's grouping. `_group_verify_activegroup()` sets the active group to 0 ("all") when a separate-mode user has no group, leaving each module to block access itself; the participants page blocks it ("notingroup", `public/user/index.php` line 137). The active group is stored in `$SESSION->activegroup`. Kani differs: fail closed in one service everywhere, active group in the URL and a user preference (Octane-safe, shareable links), and a course switch instead of a capability override.

### Groupings
- FR-023: A grouping MUST belong to one course, have a name of 1 to 100 characters unique within the course, and contain zero or more groups of the same course.
- FR-024: A group MAY be in several groupings; (grouping, group) MUST be unique.
- FR-025: Deleting a grouping MUST NOT delete groups; activities using it MUST fall back to all course groups after a confirmation listing them.
- FR-026: Courses MAY have a `default_grouping_id` used for course-level pages; default null.

Moodle: `groupings`, `groupings_groups` (no unique key on the pair), course `defaultgroupingid`, activity `groupingid`. Kani keeps only this "lite" part: no grouping custom fields, no availability conditions by grouping, no grouping descriptions with files.

### Import and auto-create
- FR-027: Group import MUST accept CSV (UTF-8, UTF-8 with BOM, Windows-1256) or XLSX with columns `student_number` or `username` (one required), `group` (required), optional `group_sis_code`, optional `grouping`; at most 5,000 rows; full validation before any write; preview; apply in one transaction.
- FR-028: Import MUST create missing groups and groupings by name, and add memberships with source `manual`; rows for users who are not course members MUST be reported and skipped.
- FR-029: Auto-create MUST support: by number of groups or by members per group; order random, by family name, by given name, by student number; source = all active students, or only students in no group, or members of one existing group or grouping; naming scheme with `#` (1, 2, 3) or `@` (A, B, C); "avoid a small last group" (default on); optional new grouping; preview before create.
- FR-030: Random allocation MUST use a seed shown in the preview, so the same preview gives the same result on "Create".

Moodle: `public/group/import.php` requires `groupname`, optional `groupidnumber`, `description`, `enrolmentkey`, `groupingname`, `coursename`/`idnumber`; imports groups only, not members. `public/group/autogroup.php` allocates by groups or members per group, random (seeded `srand($data->seed)`), first name, last name or ID number; "prevent last small group" uses `AUTOGROUP_MIN_RATIO = 0.7`; `groups_parse_name()` replaces `#` with a number and `@` with a letter. Kani adds members to the import (lecturers have lab sheets with names, not empty group lists).

## 5. Business rules and calculations

### 5.1 Effective mode and visible students

```
effective_mode(activity) = course.group_mode_forced ? course.group_mode : activity.group_mode
activity_groups(activity) = activity.grouping_id ? groups in grouping : all groups of course
my_groups(user, activity) = groups in activity_groups(activity) where user is a member (course member not removed)

visible_students(user, activity):
  if effective_mode = none or all_groups_access(user, course): all students (status filter applies)
  if effective_mode = separate: students with a membership in any of my_groups(user, activity); empty if my_groups is empty
  if effective_mode = visible: all students for reading; write actions only in my_groups or course-wide
```

### 5.2 Selector default

| User | Mode | Default selection |
| --- | --- | --- |
| all-groups access | any | last remembered group, else "All groups" |
| other | separate | last remembered group if still allowed, else first of my_groups by name; none if empty |
| other | visible | last remembered, else first of my_groups, else "All groups" |

### 5.3 Auto-create sizes

Inputs: `n` students, mode `by_groups` with `g` groups, or `by_size` with size `s`.

- by_groups: `base = floor(n / g)`, first `n mod g` groups get `base + 1`.
- by_size: `g = ceil(n / s)`. If "avoid small last group" and `n mod s != 0` and `(g * s - n) > s * (1 - 0.7)`, then `g = g - 1`. Then sizes as by_groups with that `g`.
- Example: n = 103, s = 25: g = 5, missing = 22 > 7.5, so g = 4: sizes 26, 26, 26, 25.

### 5.4 Group state

Groups have no workflow states. Group memberships are present or absent; changes are audited.

## 6. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| View group list and overview | teacher, assistant (own groups unless all-groups access), viewer, org_manager, org_viewer, registrar, site_admin | course / org unit / site |
| See own groups | student, assistant | own |
| Create, edit, delete groups and groupings | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Add or remove group members (non-SIS) | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Remove SIS group membership | nobody (SIS only) | none |
| Set or see group keys | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Set course group mode and force | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Set activity group mode and grouping | anyone who may edit the activity (teacher) | course |
| Toggle `assistants_see_all_groups` (002 switch) | holders of `course.manage_permissions`: teacher, site_admin (002 FR-030) | course / site |
| Import groups, auto-create | teacher, org_manager, registrar, site_admin | course / org unit / site |
| Join a group with a key | student | own |

Abilities (from 002): `members.view` (group lists follow the participants rule), `groups.manage` (groups, groupings, members, keys, course group mode, import, auto-create), `groups.access_all`; activity group mode follows `course.edit_content`. New ability added to the 002 enum: `groups.join_with_key` (students, checked against 003 FR-017). The service `GroupScope::for(User, Course, ?Activity)` returns the allowed group IDs or "all", computed once per request.

## 7. Data model

### `course_groups`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL | FK `courses(id)` ON DELETE CASCADE |
| name | varchar(100) NOT NULL | |
| name_folded | varchar(100) NOT NULL | lower-cased, trimmed copy for uniqueness (generated column `lower(btrim(name))`) |
| description | varchar(1000) NULL | |
| sis_code | text NULL | |
| enrol_key | text NULL | encrypted cast |
| enrol_key_hash | char(64) NULL | HMAC-SHA256 of folded key |
| visibility | text NOT NULL DEFAULT 'visible' | CHECK in ('visible','hidden') |
| created_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| created_at, updated_at | timestamptz NOT NULL | |

- UNIQUE (course_id, name_folded)
- UNIQUE (course_id, sis_code) (PostgreSQL treats NULLs as distinct, so many groups without code are fine)
- UNIQUE (course_id, enrol_key_hash)
- INDEX (course_id)

### `course_group_members`

| Column | Type | Rules |
| --- | --- | --- |
| group_id | bigint NOT NULL | FK `course_groups(id)` ON DELETE CASCADE |
| course_member_id | bigint NOT NULL | FK `course_members(id)` ON DELETE CASCADE |
| source | text NOT NULL DEFAULT 'manual' | CHECK in ('manual','self_key','sis','csv') |
| source_ref | text NOT NULL DEFAULT '' | |
| added_by | bigint NULL | FK `users(id)` ON DELETE SET NULL |
| created_at | timestamptz NOT NULL | |

- PRIMARY KEY (group_id, course_member_id)
- INDEX (course_member_id) for "my groups"
- A trigger or Action check MUST ensure the group's `course_id` equals the member's `course_id` (cross-course membership is impossible). Implementation: add `course_id` to both FKs as composite: `FOREIGN KEY (group_id, course_id) REFERENCES course_groups(id, course_id)` and `FOREIGN KEY (course_member_id, course_id) REFERENCES course_members(id, course_id)`, with a `course_id bigint NOT NULL` column and UNIQUE (id, course_id) on both parent tables. This keeps the rule in the database.

### `course_groupings`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| course_id | bigint NOT NULL | FK `courses(id)` ON DELETE CASCADE |
| name | varchar(100) NOT NULL | |
| name_folded | varchar(100) NOT NULL | generated |
| created_at, updated_at | timestamptz NOT NULL | |

- UNIQUE (course_id, name_folded); UNIQUE (id, course_id)

### `course_grouping_groups`

| Column | Type | Rules |
| --- | --- | --- |
| grouping_id | bigint NOT NULL | part of composite FK (grouping_id, course_id) -> `course_groupings(id, course_id)` ON DELETE CASCADE |
| group_id | bigint NOT NULL | part of composite FK (group_id, course_id) -> `course_groups(id, course_id)` ON DELETE CASCADE |
| course_id | bigint NOT NULL | |
| created_at | timestamptz NOT NULL | |

- PRIMARY KEY (grouping_id, group_id)

### Columns requested from other specs

| Table (owner) | Column | Type |
| --- | --- | --- |
| `courses` (010) | `group_mode` | text NOT NULL DEFAULT 'none' CHECK in ('none','separate','visible') |
| `courses` | `group_mode_forced` | boolean NOT NULL DEFAULT false |
| `courses` | `default_grouping_id` | bigint NULL FK `course_groupings(id)` ON DELETE SET NULL |
| assignments (020), quizzes (032), discussions (051) | `group_mode` | same check, NOT NULL DEFAULT copied from course |
| same | `grouping_id` | bigint NULL FK `course_groupings(id)` ON DELETE SET NULL |
| discussion threads and posts (051) | `group_id` | bigint NULL FK `course_groups(id)` ON DELETE SET NULL (NULL = course-wide) |

`course_members` (003) needs UNIQUE (id, course_id) for the composite FK.

Laravel: models `CourseGroup`, `CourseGrouping`; builders `CourseGroupQueryBuilder` (`forUser()`, `inGrouping()`), Actions `CreateGroup`, `UpdateGroup`, `DeleteGroup`, `AddGroupMembers`, `RemoveGroupMembers`, `MoveGroupMembers`, `CreateGrouping`, `SetGroupingGroups`, `ImportGroups`, `AutoCreateGroups`, `SetCourseGroupMode`; service `GroupScope` (request-scoped binding); DTOs `GroupData`, `AutoCreateGroupsData`, `GroupImportRowData`.

## 8. Events, notifications and audit

| Domain event | Notification | Audit (060) |
| --- | --- | --- |
| `GroupCreated`, `GroupUpdated` (incl. visibility, key changed flag) | none | yes; key value never logged |
| `GroupDeleted` (member count snapshot) | none | yes |
| `GroupMembersAdded` (group, members, source) | in-app to each added student and assistant for visible groups: "You were added to group {group} in {course}"; none for hidden groups; none for SIS/CSV adds | yes (one event per action with member IDs) |
| `GroupMembersRemoved` | none | yes |
| `GroupingCreated`, `GroupingUpdated`, `GroupingDeleted` | none | yes |
| `CourseGroupModeChanged` (from, to, forced) | none | yes |
| `ActivityGroupModeChanged` | none | yes (by the activity spec) |

Listeners that invalidate caches run synchronously after commit; notifications go to the `default` queue.

Moodle: events `group_created`, `group_updated`, `group_deleted`, `group_member_added`, `group_member_removed`, `grouping_created`, `grouping_updated`, `grouping_deleted`, `grouping_group_assigned`, `grouping_group_unassigned` (`public/lib/classes/event/`); Moodle sends no notification when someone is added to a group (it only adds them to the group conversation if group messaging is on).

## 9. Interface notes

- Course > Groups page with tabs "Groups", "Groupings", "Overview". Phone: list of group cards (name, student count, staff avatars); tap opens the member list with "Add members" and bulk "Move to" / "Remove".
- Add members picker: left list "Course members" filterable by role, "No group", search; right list "In this group". On phones, a single list with checkboxes and a sticky "Add 12" button.
- Group selector: a compact select at the top of grading queues, results, participants and discussions, labelled "Group"; shows "All groups" only when allowed. Classic: inside the page header under the title. Modern: a chip in the filter bar.
- SIS-managed groups and memberships show a lock icon and the text "Managed by the student system".
- Auto-create wizard: 3 steps (who, how, naming) and a preview table with sizes; "Create" disabled when names clash.
- Banner when an assistant has no group in separate mode (US-3.4), using the design system warning style (not yellow).
- RTL: group names render with `dir="auto"`; the naming scheme `#` produces Western digits ("Lab 1"), `@` Latin letters (A, B, C); a locale option for Arabic letters is not in v1.

## 10. Performance and Octane notes

- `GroupScope` computes allowed group IDs with 1 query per request per course (user's group memberships for the course joined with the activity's grouping), held in a request-scoped binding; never a static.
- Course group structure (groups, groupings, links) cached in Redis per course (`groups:{course_id}:v{version}`), invalidated by any group event; a 300-group course loads in 1 cache read.
- Student list filtering by groups is a SQL join (`EXISTS (SELECT 1 FROM course_group_members ...)`), never a PHP loop over IDs; index on `course_group_members (course_member_id)` and the PK cover it.
- Grading queue for an assistant: at most 3 queries for scoping plus the queue's own budget (021).
- Bulk add/move of 500: one `INSERT ... ON CONFLICT DO NOTHING` and one `DELETE ... WHERE (group_id, course_member_id) IN (...)` per action.
- Auto-create of 3,000 students: one transaction, chunked inserts of 1,000 rows.

## 11. Edge cases

- Student in two groups of the same activity set, both with different assistants: both assistants see the student; the first grade saved wins and later edits follow the gradebook rules (021); the grading queue shows "Also in Lab B".
- Assistant is also a member of a group as student? Impossible: one role per course (003).
- Group deleted while an assistant has it selected: next request falls back to the default selection; no error page.
- Course switched from separate to none: assistants immediately see all students; no data changes.
- Activity uses a grouping that has no groups: in separate mode nobody without all-groups access sees students; teachers see a warning "This grouping has no groups".
- Removed member still listed in a group: excluded from counts and lists; restored when the member is restored.
- SIS sends a section code that matches a manual group's name but no `sis_code`: the sync creates a new group with that code; it does not adopt the manual group (005 conflict `group_name_clash` is raised so the teacher can merge by hand).
- Group key equals another course's key: allowed (uniqueness is per course).
- Name with mixed scripts ("Lab ئ"): stored as typed; uniqueness uses simple lower-casing, which leaves Arabic script unchanged.

## 12. Out of scope for v1

- Group self-selection with limits (students pick a group from a list; Moodle Group choice plugin or Choice activity) - later, with the Choice feature.
- Group submissions in assignments (one submission per group) - later; the schema above is ready (020 plans the columns).
- Availability restrictions by group or grouping ("only Lab A sees this file") - later, with access rules.
- Group pictures, group custom fields, group conversations (Moodle Matrix rooms) - never or later.
- Four visibility levels and the participation flag - replaced by two levels.
- Group calendar events - later.
- Auto-create by cohort or role other than student - later.

## 13. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| `groups` (`name`, `idnumber`, `description`, `enrolmentkey`) | `course_groups` (name, sis_code from idnumber when not empty, description as plain text, enrol_key) |
| `groups.visibility` 0 / 1 | visible |
| `groups.visibility` 2 / 3 | hidden |
| `groups.participation` | dropped (reported when false) |
| `groups_members` (`component` empty) | `course_group_members` source manual |
| `groups_members` (`component` = `enrol_database` or another enrol plugin) | source sis (database) or csv (others) |
| `groupings`, `groupings_groups` | `course_groupings`, `course_grouping_groups` (duplicate pairs ignored) |
| `course.groupmode`, `groupmodeforce`, `defaultgroupingid` | `courses.group_mode`, `group_mode_forced`, `default_grouping_id` |
| `course_modules.groupmode`, `groupingid` for assign, quiz, forum | activity `group_mode`, `grouping_id` |
| Capability overrides of `moodle/site:accessallgroups` for non-editing teachers in a course | `course_role_settings.assistants_see_all_groups` = true (002; reported) |

Source: `.mbz` `groups.xml` (later); groups CSV from Moodle's group import format is accepted by FR-027 when it has the extra `student_number`/`group` columns.

## 14. Open questions

1. Should assistants in visible mode be allowed to grade other groups' students, or only view them? Guess: view and grade (same as Moodle).
2. Should a student be told the names of other members of their group (visible groups)? Guess: yes for visible groups, controlled by `students_see_participants` (003).
3. Do pilot departments need group self-selection in term 1 (for example project teams)? If yes, it moves from later to v1 P2.
4. Should SIS sections always become groups automatically, or only when the teacher enables it per course? Guess: always, because TA scoping depends on it (005).
5. Arabic-letter naming scheme (أ، ب، ت) for auto-create: wanted? Guess: not in v1.
