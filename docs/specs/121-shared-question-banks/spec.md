# Shared question banks

Spec ID: 121 | Status: Draft | Version scope: later | Depends on: 030 (question bank, versions, categories, tags), 031 (import and export), 032 (quiz slots, random slots, readiness), 033 (attempt build), 034 (regrade), 002 (roles, org units), 003 (course members), 050 (notifications), 060 (audit log), 012 (course copy)

## Summary

Lecturers who teach parallel sections, or a whole department that sets a common exam, can keep questions in one shared bank instead of copying them between courses. A shared bank is owned by a department (org unit) or by a course; its owner adds members (individual teachers, or all teachers of an org unit) with a bank role: manager, editor, contributor, user or viewer. Teachers place shared questions in their quizzes as fixed or random slots, move or copy questions and categories between banks they can edit, and see where every question is used across courses. Questions are never silently deleted or moved when a bank or course goes away.

Why later: 030 FR-002 already reserves `question_banks.owner_type = 'org_unit'` and 030 section 12 defers "Shared banks per department or across a teacher's courses". features 04 recommends "a course bank plus an optional shared bank per department"; community-demand.md "must keep" item 2 says keep banks "shareable across a teacher's courses". Build it in the first release after the pilot, when a second department joins and common exams across sections start (pilot gate "approved for a second department").

## Users and roles

Kani course and org roles (002) plus bank roles introduced here:

| Bank role | Can |
| --- | --- |
| manager | Everything below, plus rename, archive and delete the bank, manage members and shares |
| editor | Create, edit, delete, restore and move any question; manage categories and tags |
| contributor | Create questions; edit, delete and tag only questions they created; use all questions |
| user | Use questions in quizzes (fixed and random slots), preview, copy questions into a bank they can edit |
| viewer | Preview and search only |

| Person | Default bank role |
| --- | --- |
| teacher of a course | manager of that course's bank (030) |
| assistant of a course | viewer of the course bank; editor if `assistants_can_edit_questions` (030) |
| org_manager | manager of every org-unit bank owned by their unit or a unit below |
| org_viewer | viewer of org-unit banks in their subtree, and of course banks in their subtree (030) |
| site_admin | manager everywhere |
| student, registrar, guest | none, never assignable |

## User stories

### US-1 Create a department bank (P1)
As a head of department (org_manager), I want a shared bank for my department so that lecturers build a common pool of exam questions.

Acceptance scenarios:
1. Given org unit "Physics Department" (code PHYS), When the org_manager creates bank "Physics common exam bank", Then a bank with `owner_type = 'org_unit'`, `org_unit_id` = PHYS, status `active` and a root category "Default" exists, and the org_manager is its manager by role (no member row needed).
2. Given the bank, When the org_manager shares it with "all teachers of courses in PHYS" as `contributor`, Then every user who is a teacher of a course in PHYS or its sub-units (now or later) can add questions and use all of them.
3. Given a teacher of a course in the Chemistry department, Then the bank does not appear in their bank list.

### US-2 Share my course bank with a colleague (P1)
As a teacher of PHYS101 section A, I want to share my course bank with the teacher of section B so that we use the same questions.

Acceptance scenarios:
1. Given teacher Ahmad (PHYS101-A) and teacher Sara (PHYS101-B), When Ahmad adds Sara as `user` of the PHYS101-A bank, Then Sara sees "PHYS101-A bank (shared by Ahmad)" in her question picker and can add its questions to her quizzes, but cannot edit them.
2. Given Ahmad changes Sara to `editor`, Then Sara can edit questions; each edit creates versions as in 030.
3. Given Sara is a student of another course, Then that has no effect; bank roles never come from student membership.
4. Given Ahmad tries to add a student account as a member, Then it is refused with "Only staff who teach can be bank members" (the user must hold teacher, assistant or an org role somewhere).

### US-3 Use shared questions in my quiz (P1)
As a teacher, I want to add fixed and random questions from a shared bank so that sections sit equivalent exams.

Acceptance scenarios:
1. Given Sara is `user` of the department bank, When she adds 10 questions from category "Mechanics" as fixed slots and 1 random slot "5 from Optics" to her Midterm, Then the slots reference those questions and category (032 `quiz_slots`), and the quiz layout shows a "Shared bank" badge on these slots.
2. Given Sara later loses membership, Then her existing quiz slots keep working (attempts build and grade normally) and she sees "You no longer have access to this bank; you cannot add or change these slots" in the quiz editor.
3. Given the department bank is archived, Then existing slots keep working, and no new slots can be added from it.
4. Given the random slot draws from "Optics" in the shared bank, When a contributor adds a draft question there, Then drafts are never drawn (030 FR-053); a ready question added before attempts are built can be drawn.

### US-4 Edit a shared question used by other courses' exams (P1)
As an editor of a shared bank, I want to know which other courses' exams use a question before I change it.

Acceptance scenarios:
1. Given question "Gravity" in the department bank used by quizzes in PHYS101-A (open now, 120 pre-created attempts) and PHYS101-B (closed, 95 attempts), When the editor opens it, Then a banner lists both quizzes with course codes, states and attempt counts, and says "New attempts in PHYS101-A will use your new version; existing attempts keep version 3."
2. Given the editor saves version 4, Then teachers of PHYS101-A and PHYS101-B get an in-app notice "Ahmad edited 'Gravity' (version 4) in Physics common exam bank, used in your quiz Midterm", and the audit entry is flagged `exam_sensitive` (030).
3. Given a slot in PHYS101-B pinned to version 3, Then it stays on version 3.

### US-5 Move questions between banks (P1)
As an editor of two banks, I want to move questions from my course bank to the department bank without breaking quizzes.

Acceptance scenarios:
1. Given 12 questions in PHYS101-A bank category "Ch1" used by 2 quizzes, When Ahmad (manager of PHYS101-A bank, editor of the department bank) moves them to department category "Mechanics", Then the 12 questions keep their ids and all versions, their `bank_id` and `category_id` change, quiz slots and attempts still reference them, and one audit entry records the move with counts.
2. Given question idnumber "G-01" already exists in the target bank, When moving, Then the move is blocked before any change, listing the conflicts, with options "Clear idnumbers of conflicting questions" or "Cancel".
3. Given tag "exam2025" on the moved questions, Then tags are re-linked to a tag with the same normalised name in the target bank, created if missing.
4. Given Ahmad is only `user` of the target bank, Then the move is refused: moving needs editor (or contributor for own questions) on both banks.
5. Given a moved question is used by a random slot in PHYS101-A over category "Ch1", Then the confirmation warns "This question will no longer be drawn by the random slot 'Ch1' in Midterm (PHYS101-A)", and after the move the readiness check (032) re-runs for affected unlocked quizzes.

### US-6 Copy instead of move (P1)
As a user of a shared bank, I want to copy questions into my own course bank so that I can change them for my section without affecting others.

Acceptance scenarios:
1. Given Sara is `user` of the department bank, When she copies 5 questions to her course bank, Then 5 new questions are created (version 1 each, copied from the source's latest non-draft version, source `copy`, `copied_from_version_id` set), tags copied, idnumbers empty.
2. Given the source question later gets version 5, Then Sara's copies do not change; her bank list shows "Copied from Physics common exam bank (newer version available)".

### US-7 Move a category with its subcategories (P2)
As an editor, I want to move a whole category tree to another bank.

Acceptance scenarios:
1. Given category "Mechanics" with subcategories "Kinematics" (20 questions) and "Dynamics" (15 questions), When moved under the department bank's root, Then the three categories, 35 questions and their tags move in one transaction; sibling name conflicts are resolved by refusing with a message, not by renaming.
2. Given a quiz random slot references "Kinematics", Then the slot still references the same category id, now in the department bank, and draws from it; the quiz owner must have at least `user` on the target bank or sees "No access" as in US-3 scenario 2 (the slot still works).

### US-8 See where a question is used (P1)
As a manager of a shared bank, I want usage across all courses so that I know what is safe to change or delete.

Acceptance scenarios:
1. Given question "Gravity", When opening Usage, Then rows list each quiz (course code, quiz name, term, state) using it by fixed slot, pinned slot or random slot over its category (with subcategories), the version used, attempt counts per version and last used time.
2. Given a quiz in a course the viewer cannot open, Then the row shows course code, quiz name and counts but no link.
3. Given the bank list, Then each row shows "Used in 4 quizzes (2 courses)" from a cached aggregate.

### US-9 Archive and delete a bank safely (P1)
As a bank manager, I want to retire a bank without losing questions that past exams used.

Acceptance scenarios:
1. Given a bank with 300 questions, 120 of them used in past attempts, When the manager archives it, Then the bank becomes read-only, hidden from pickers, and still usable by existing slots and regrades.
2. Given the manager chooses Delete, Then it is refused while any question is referenced by a slot or attempt: "120 questions are used by quizzes. Move them to another bank or keep the bank archived."
3. Given a bank whose questions are all unused, When the manager types the bank name and confirms, Then the bank, categories, questions and versions are deleted in one transaction and the deletion is audited with counts.
4. Given a course is archived (010), Then its course bank stays readable and usable to its members and sharers; it is never deleted with the course.

### US-10 Choose a bank quickly (P2)
As a teacher with access to many banks, I want the picker to show my most relevant banks first.

Acceptance scenarios:
1. Given Sara has access to 14 banks, When she opens "Add from question bank" in her quiz, Then the list shows her course bank first, then banks she used in the last 30 days, then other banks alphabetically, with a search box.
2. Given she types "phys", Then banks whose name, course code or org unit code contains "phys" (case-insensitive, normalised) appear.

## Functional requirements

### Banks
- FR-001: A bank MUST have owner type `course` (exactly one per course, 030 FR-001) or `org_unit` (zero or more per org unit). Org-unit banks MUST have a name (1 to 255 characters, unique per org unit after normalisation) and optional description.
  - Moodle: `mod_qbank` instances (`public/mod/qbank`), types `standard`, `system`, `preview` (`question_bank_helper::TYPE_*`); a course may have many; category-level and system-level banks were migrated into a new course "Shared teaching resources for category: X" (`mod_qbank\task\transfer_question_categories`, lang `coursecategory`). Kani differs: department banks are first-class objects owned by the org unit, not activities inside a fake course.
- FR-002: Only org_manager (for their unit or below) and site_admin MUST be able to create org-unit banks. Course banks are created as in 030.
  - Moodle: `mod/qbank:addinstance` for editingteacher and manager in the course.
- FR-003: Bank status MUST be `active` or `archived`. Archived banks MUST be read-only (no new questions, versions, categories, members or slots), MUST stay usable by existing slots, attempt builds, regrades and previews, and MAY be unarchived by a manager.
- FR-004: An org-unit bank MUST move with its org unit when the unit moves in the tree (002); if the org unit is deleted, deletion MUST be refused while it owns banks.

### Membership and shares
- FR-010: A bank MUST support member rows (one user, one bank role) and share rows (an org unit plus a bank role, meaning "every teacher of a course in this unit or below"; optionally also assistants).
- FR-011: Effective bank role MUST be the highest of: implicit role (section "Users and roles"), member row, matching share rows. Order: manager > editor > contributor > user > viewer.
- FR-012: Only users who hold teacher or assistant in at least one active course, or any org role, or site_admin, MAY be added as members; students, registrars (unless they hold such a role) and guests MUST NOT.
- FR-013: Managers MUST be able to add, change and remove members and shares; a bank MUST always keep at least one manager (implicit managers count).
- FR-014: Course bank membership from 030 (teachers manager, assistants viewer or editor) MUST stay implicit and cannot be removed from the members screen.
- FR-015: Effective roles MUST be computed by one query per request for the banks on screen and cached per user for 60 seconds (Redis), invalidated on member, share, course-role or org-role change.
  - Moodle: `question_bank_helper::get_bank_instances()` loads every bank module on the site and calls `question_edit_contexts::have_one_cap()` per row in PHP; access to a shared bank comes from the user's role in the bank's course, so sharing means enrolling colleagues as teachers in another course, and non-editing teachers need `moodle/question:useall` granted by hand (docs-findings "Shared question banks").

### Using shared questions
- FR-020: The quiz "add question" and "add random" pickers MUST list banks where the user's effective role is user or higher, ordered as US-10.
  - Moodle: `question_bank_helper::get_banks_for_course()` (capabilities `moodle/question:useall`, `usemine`), recently viewed banks from preference `recently_viewed_open_banks`, `search_shared_banks` external function.
- FR-021: Adding a slot MUST require effective role user or higher on the question's bank at that moment; existing slots MUST NOT be re-checked when access changes.
- FR-022: Version resolution, random drawing and attempt behaviour MUST be exactly as in 030 FR-050 to FR-055 and 033 section 5.4, whatever bank the question lives in.
- FR-023: Random slots MAY draw from a category in any bank the quiz author could use when creating the slot; "include subcategories" MUST stay within that bank.
- FR-024: The 030 "used question edited" warning and notification (030 FR-102, `UsedQuestionEdited`) MUST include quizzes in every course, and notify the teachers of each affected course.
- FR-025: Course copy (012) MUST keep slots that reference shared-bank questions pointing to the same questions (not copy them into the new course bank), and MUST report "12 slots use the shared bank 'Physics common exam bank'"; if the copying teacher has no access to that bank the slots are still copied.

### Moving and copying
- FR-030: Move questions MUST keep question ids, versions, attempt references, slot references and media, and change `bank_id` and `category_id` in one transaction.
  - Moodle: `question_move_questions_to_category()` (`public/lib/questionlib.php`) updates `question_bank_entries.questioncategoryid`, moves files between contexts, fires `question_moved` per question, moves tags (`question_move_question_tags_to_new_context()`), and leaves calculated datasets with a `// TODO Deal with datasets.` comment.
- FR-031: Moving MUST require, on the source bank, editor (or contributor for questions the user created) and, on the target bank, editor or contributor.
  - Moodle: `qbank_bulkmove\helper::bulk_move_questions()` checks `question_require_capability_on($question, 'move')` on the source and `core_question_external\move_questions::execute()` checks `moodle/question:add` on the target.
- FR-032: When an idnumber of a moved question exists in the target bank, the move MUST stop before changes and offer to clear the conflicting idnumbers (on the moved questions) or cancel.
  - Moodle: silently renames the moved idnumber to `idnumber_1`, `_2` (`idnumber_exist_in_question_category()` loop). Kani differs: no silent change to an identifier that imports and exports rely on.
- FR-033: Tags MUST be re-linked by normalised name in the target bank (created if missing); a question MUST NOT exceed 10 tags after the move (030 FR-072).
- FR-034: Before a move the system MUST list random slots that will stop drawing the questions (their category is in the source bank) and quizzes that will gain them (target category used by random slots); after a move, readiness (032) MUST be re-checked for affected quizzes that are not locked, and teachers of locked quizzes MUST be told that existing attempts are unaffected.
- FR-035: Moving questions used by a quiz with attempts in progress MUST be allowed (attempts store exact version ids, 033), but MUST show the exam warning and be flagged `exam_sensitive` in the audit log.
- FR-036: Copy questions MUST create new questions in the target bank with version 1 from the source's latest non-draft version (or a chosen version), source `copy`, `copied_from_version_id` set, tags copied by name, idnumber empty; media MUST be shared by reference (030 FR-030).
- FR-037: Move category MUST move the category, all descendants and all their questions to a parent category in the target bank, keep category ids, refuse sibling name conflicts, refuse depth over 6 (030 FR-013), and keep random slots pointing at the moved categories.
  - Moodle 5.2: "move categories between banks" (`qbank_managecategories\external\move_category`, `transfer_question_categories::move_category_and_its_children()`), which resets duplicate idnumbers to NULL and regenerates stamps.
- FR-038: Bulk move or copy MUST handle up to 1,000 questions synchronously and queue larger batches on the `default` queue, with a progress notification.

### Usage
- FR-040: Usage per question MUST include fixed slots, pinned slots and random slots whose category (with subcategories when flagged) contains the question, across all courses, with attempt counts per version and last attempt time.
  - Moodle: `qbank_usage\helper::question_usage_sql()` unions fixed-slot references (`question_references`) and attempts; random-slot references (`question_set_references`) are not counted, so a question that a random slot can draw shows "0" quizzes until someone attempts it.
- FR-041: Course and quiz names in usage MUST be shown to bank managers and editors; links MUST only appear when the viewer can open the quiz.
- FR-042: The bank list MUST show per bank: questions, categories, members, quizzes using it (cached aggregate, 5 minutes).

### Archive and delete
- FR-050: Deleting a bank MUST be refused while any of its question versions is referenced by a quiz slot or an attempt; otherwise it MUST require typing the bank name and delete everything in one transaction.
  - Moodle: deleting a qbank activity or its course runs `question_delete_context()` and `question_category_delete_safe()`: unused questions are deleted, used ones are moved into an automatically created "system" bank of the course (or of the site front page when the course is being deleted) in a category "Questions rescued from ..." (`question_save_from_deletion()`). Kani differs: explicit refusal; archive instead.
- FR-051: Archiving a course (010) MUST NOT change its bank's status; deleting a course is refused while its bank is used (030 FR-003).

### Search
- FR-060: The bank picker and the "all my banks" question search MUST search across banks the user can view, with the 030 filters plus "bank" and "owner", paginated, using the 030 trigram index; results MUST show the bank name on each row.

### Import and export
- FR-070: Import (031) into a shared bank MUST require editor or contributor; imported questions get the importer as creator.
- FR-071: Export MUST require viewer or higher (Kani differs from 030 only by allowing viewers of shared banks to export, setting `quiz.shared_bank_viewers_can_export`, default false).

## Business rules and calculations

### Effective role

```
implicit = manager   if site_admin
         | manager   if bank.owner = course C and user is teacher of C
         | editor    if bank.owner = course C and user is assistant of C and C.assistants_can_edit_questions
         | viewer    if bank.owner = course C and user is assistant of C
         | manager   if bank.owner = org unit U and user is org_manager of U or an ancestor of U
         | viewer    if user is org_viewer of the owner unit or an ancestor (course bank: of the course's unit)
member   = bank_members.role for (bank, user)
shares   = max role over bank_shares where user is teacher (or assistant if include_assistants) of an active course in share.org_unit subtree
effective = max(implicit, member, shares)        order manager > editor > contributor > user > viewer
```

### Action matrix by bank role

| Action | manager | editor | contributor | user | viewer |
| --- | --- | --- | --- | --- | --- |
| Search, preview, history, usage | yes | yes | yes | yes | yes |
| Use in quiz (fixed, random) | yes | yes | yes | yes | no |
| Copy out to a bank I can edit | yes | yes | yes | yes | no |
| Create question, import | yes | yes | yes | no | no |
| Edit, status change, delete, restore, tag | all | all | own | no | no |
| Approve AI drafts (030 FR-043) | yes | yes | own (teacher only) | no | no |
| Manage categories, move category | yes | yes | no | no | no |
| Move questions out / in | yes | yes | own / yes | no | no |
| Manage members and shares, rename, archive, delete | yes | no | no | no | no |

"Own" = `questions.created_by` = the user. Moodle equivalent: `moodle/question:editmine`/`editall`, `usemine`/`useall`, `movemine`/`moveall`, `tagmine`/`tagall`, `managecategory` (`public/lib/db/access.php`).

### Bank status

```mermaid
stateDiagram-v2
    [*] --> active: created
    active --> archived: manager archives
    archived --> active: manager unarchives
    active --> [*]: delete (no question used; name typed)
    archived --> [*]: delete (no question used; name typed)
```

### Move checks (all must pass before any write)

1. Effective role on source and target (FR-031).
2. Target bank active; source bank active (archived banks are read-only).
3. Idnumber conflicts resolved (FR-032).
4. Tag limit (FR-033).
5. Category depth and sibling names (FR-037).
6. Impact report shown and confirmed (FR-034, FR-035).

### Limits and defaults

| Item | Value |
| --- | --- |
| Org-unit banks per org unit | 50 |
| Members per bank | 500; shares per bank 20 |
| Synchronous bulk move or copy | 1,000 questions |
| Effective-role cache | 60 seconds |
| Usage aggregate cache | 5 minutes |
| "Recently used" window in picker | 30 days |

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create org-unit bank | org_manager, site_admin | org unit subtree; site |
| Manage members, shares, archive, delete | bank manager | bank |
| Edit questions and categories | bank editor; contributor (own questions) | bank |
| Use questions in quizzes | bank user and above, who is also teacher of the quiz's course | bank and course |
| View, preview, search | bank viewer and above | bank |
| Move questions between banks | editor (or contributor, own) on source, editor or contributor on target | both banks |
| Copy questions out | user and above on source; editor or contributor on target | both banks |
| See usage rows of other courses | bank manager, editor | bank |
| Any bank access | student, guest: never; registrar: only through another role | |

Implemented by `QuestionBankPolicy` (030) extended with `BankRoleResolver`. Bank roles are not 002 roles; they live in this spec's tables and never grant course access.

## Data model

### Changes to `question_banks` (030)
| Column | Type | Notes |
| --- | --- | --- |
| name | varchar(255) NOT NULL | 030 has `name`; course banks default to the course short name plus " bank" |
| name_key | varchar(255) NOT NULL | normalised name |
| description | text NOT NULL DEFAULT '' | |
| status | text NOT NULL DEFAULT 'active' CHECK in ('active','archived') | |
| archived_at | timestamptz NULL | |
| archived_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_by | bigint NULL FK users(id) ON DELETE SET NULL | |

Constraints added: UNIQUE (org_unit_id, name_key) WHERE owner_type = 'org_unit'. 030's CHECK on owner columns already allows `org_unit`. `org_unit_id` FK stays ON DELETE RESTRICT (FR-004).

### bank_members
| Column | Type | Notes |
| --- | --- | --- |
| bank_id | bigint NOT NULL FK question_banks(id) ON DELETE CASCADE | PK (bank_id, user_id) |
| user_id | bigint NOT NULL FK users(id) ON DELETE CASCADE | users are archived, not deleted (001), so cascade only applies to purges |
| role | text NOT NULL CHECK in ('manager','editor','contributor','user','viewer') | |
| added_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at, updated_at | timestamptz NOT NULL | |

Index (user_id) for "my banks".

### bank_shares
| Column | Type | Notes |
| --- | --- | --- |
| id | bigint identity PK | |
| bank_id | bigint NOT NULL FK question_banks(id) ON DELETE CASCADE | |
| org_unit_id | bigint NOT NULL FK org_units(id) ON DELETE CASCADE | share target |
| role | text NOT NULL CHECK in ('editor','contributor','user','viewer') | manager cannot be shared to a whole unit |
| include_assistants | boolean NOT NULL DEFAULT false | |
| added_by | bigint NULL FK users(id) ON DELETE SET NULL | |
| created_at | timestamptz NOT NULL | |

UNIQUE (bank_id, org_unit_id). Index (org_unit_id).

### Changes to `question_versions` (030)
| Column | Type | Notes |
| --- | --- | --- |
| copied_from_version_id | bigint NULL FK question_versions(id) ON DELETE SET NULL | FR-036 |

### Usage aggregate (cache table, rebuilt by job)
`question_usage_summary`
| Column | Type | Notes |
| --- | --- | --- |
| question_id | bigint PK FK questions(id) ON DELETE CASCADE | |
| quizzes_count | integer NOT NULL | fixed, pinned and random |
| courses_count | integer NOT NULL | |
| attempts_count | integer NOT NULL | |
| last_used_at | timestamptz NULL | |
| refreshed_at | timestamptz NOT NULL | |

Refreshed for affected questions on slot changes, moves and attempt submission (debounced, `default` queue); the usage detail screen always queries live.

### Diagram
```mermaid
erDiagram
    org_units ||--o{ question_banks : "owns (org_unit banks)"
    courses ||--o| question_banks : "owns (course bank)"
    question_banks ||--o{ bank_members : has
    users ||--o{ bank_members : is
    question_banks ||--o{ bank_shares : "shared to"
    org_units ||--o{ bank_shares : "teachers of"
    question_banks ||--o{ question_categories : has
    question_categories ||--o{ questions : groups
    questions ||--|{ question_versions : versions
    question_versions ||--o{ question_versions : "copied from"
    questions ||--o| question_usage_summary : summary
    questions ||--o{ quiz_slots : "fixed (any course)"
    question_categories ||--o{ quiz_slots : "random (any course)"
```

Replaces Moodle's `qbank` table (`course`, `name`, `type`, `intro`) plus the context and role-assignment machinery used for sharing; no `system` or `preview` bank types are needed (Kani preview is stateless, 030 FR-092, and nothing is rescued into hidden banks).

### Laravel structure
- Models: `BankMember`, `BankShare`, `QuestionUsageSummary`; `QuestionBank` gains scopes. Query Builders: `QuestionBankQuery::accessibleBy($user, $minRole)`, `->forPicker($user, $course)`, `QuestionQuery::usage($question)`.
- Actions: `CreateOrgUnitBank`, `UpdateBank`, `ArchiveBank`, `UnarchiveBank`, `DeleteBank`, `AddBankMember`, `ChangeBankMemberRole`, `RemoveBankMember`, `AddBankShare`, `RemoveBankShare`, `MoveQuestionsToBank`, `CopyQuestionsToBank`, `MoveCategoryToBank`, `PlanQuestionMove` (dry run producing the impact report), `RefreshQuestionUsageSummary` (job).
- Services: `BankRoleResolver` (single SQL with UNION of implicit, member and share sources; cached).
- DTOs: `BankRoleData`, `MovePlanData` (conflicts, random-slot impacts, exam warnings), `BankSummaryData`.
- Pest: role resolution dataset (each source and combination); move plan tests (idnumber conflict, tag limit, random slot impact, exam warning); feature test that a slot keeps working after membership removal; delete refusal test.

## Events, notifications and audit

| Domain event | Notified | Channel | Audit |
| --- | --- | --- | --- |
| `QuestionBankCreated` (org unit) | none | | `audit_log` `question_bank.created` |
| `QuestionBankArchived` / `Unarchived` | bank managers and members | in-app | `audit_log` |
| `QuestionBankDeleted` | none | | `audit_log` with counts |
| `BankMemberAdded` / `RoleChanged` / `Removed` | the member | in-app, email ("Ahmad shared 'PHYS101-A bank' with you as user") | `audit_log` |
| `BankShareAdded` / `Removed` | none (too many recipients) | | `audit_log` |
| `QuestionsMovedBetweenBanks` (ids, from, to, counts) | teachers of courses whose random slots lose or gain questions | in-app | `audit_log`, flagged `exam_sensitive` if any affected quiz is open or has pre-created attempts |
| `QuestionsCopiedBetweenBanks` | none | | `audit_log` |
| `QuestionCategoryMovedBetweenBanks` | as moved | in-app | `audit_log` |
| `UsedQuestionEdited` (030, extended) | teachers of every affected course | in-app | `audit_log` `exam_sensitive` |

Moodle fires `question_moved` per question and `question_category_moved`; Kani aggregates one event per action.

## Interface notes

- Question bank area gains a bank switcher at the top (Classic: drop-down above the category tree; Modern: chip with bank name and a command palette entry "Switch bank"). The switcher groups "This course", "Department banks", "Shared with me".
- "Banks" page (Administration for org managers; course "Question banks" tab for teachers): list with name, owner, status, questions, quizzes using it, my role; actions New bank (org_manager), Members, Archive.
- Members dialog: add people by name or email (staff only), add "teachers of" an org unit with the 5-locale unit name, role select, remove; shows implicit managers greyed.
- Move and copy dialogs: target bank (only banks where allowed) and category tree, then an impact step listing conflicts and affected quizzes, then confirm with counts.
- Quiz editor: slots from shared banks show a small "Shared" badge with the bank name on hover or tap; no-access state as US-3.
- Usage tab per question: table with course code, quiz, term, state, slot kind, version, attempts, last used.
- Phone-first: pickers are full-screen sheets with search; the move impact report is a scrollable list with the confirm button pinned at the bottom.
- Locales en, ar, ckb, kmr, kmr-Arab; RTL; Western digits; bank names are user text (no translation) while org-unit names use the unit's locale map (002).

## Performance and Octane notes

- Picker: one query for accessible banks (resolver SQL joining `course_members`, `staff_roles` with `org_units.path` ltree for subtree checks, `bank_members`, `bank_shares`), one for recent use, then the 030 list query for the chosen bank. Budget 4 queries; no per-bank checks in PHP (Kani differs from Moodle's per-row `have_one_cap`).
- Effective roles cached per user in Redis (`bankroles:{user}`, 60 s); invalidated by events on members, shares and course or org role changes.
- Move: set-based `UPDATE questions SET bank_id = ?, category_id = ? WHERE id = ANY(?)`, tag re-link with one `INSERT ... ON CONFLICT DO NOTHING` and one `UPDATE`; no per-question events.
- Usage detail: one query with three UNIONed branches (fixed, pinned, random via category tree using `question_categories` recursive CTE or a stored path), joined to attempt counts grouped by version.
- Attempt pre-creation (033) is unchanged: it reads slots and categories by id regardless of bank.
- Octane: `BankRoleResolver` holds no per-request state in static properties; results live in Redis.

## Edge cases

- A teacher is both an implicit viewer (assistant) and a member editor: editor wins.
- A share to the Faculty of Science (college) includes all departments below; a teacher who moves to another faculty loses access at their next course-role change (cache invalidated).
- Removing the last explicit manager of an org-unit bank: allowed, because org_managers of the unit are implicit managers; refused if the unit has no org_manager and no site_admin action ("Add another manager first").
- Contributor deletes their own question used by another course's quiz: becomes hidden (030 FR-061), never removed.
- Contributor tries to edit a question created by someone else: 403; the UI shows "Ask an editor".
- Moving a question pinned by a slot in another course: allowed; the pin keeps the same version id.
- Moving questions into an archived bank: refused.
- Copying a question whose latest version is draft: copies the latest non-draft; if all are drafts, copies the draft as draft.
- Two editors move the same questions to different banks at the same time: row locks on `questions`; the second sees "Already moved to X by Ahmad".
- Random slot over a category whose bank was archived: still draws; the readiness check passes.
- Course copy into a new term where the shared bank was deleted meanwhile: impossible (delete refused while slots reference it).
- Org unit merged into another (002 move): banks follow their unit; shares to the old unit keep pointing to its id (unit not deleted).
- Moodle import of a course with 3 `mod_qbank` instances: see mapping.
- Search across 40 banks with 60,000 questions: trigram index plus bank filter; first page under 300 ms.

## Out of scope (later than this spec)

- Sharing banks with other universities (never: one database per university).
- Bank-level approval workflow (questions need a second editor to approve before ready); possible later "exam committee review" spec.
- Per-category permissions inside a bank.
- Synchronised copies (a copy that follows the source's new versions).
- Public "open question bank" for the region (MoodleNet-style sharing).

## Moodle import mapping

| Moodle (5.x `.mbz`, `qbank` activity and question contexts) | Kani |
| --- | --- |
| `qbank` instance of type `standard` in course C (first or only one) | C's course bank; its categories become root categories |
| further `standard` qbank instances in C | root categories named after the qbank ("Bank: Unit tests") inside C's course bank, with a report line; or, if the importer chooses, a new org-unit bank in C's unit |
| `qbank` of type `system` ("Questions rescued from ...") | root category "Rescued from Moodle" in the course bank, flagged in the report |
| "Shared teaching resources for category: X" course (5.0 upgrade) | an org-unit bank owned by the org unit mapped from course category X |
| quiz-context questions (questions private to a quiz) | course bank category "Quiz: {quiz name}" |
| Moodle 4.x category-context or system-context questions in older backups | org-unit bank of the mapped course category, or a site-level "Imported shared questions" bank owned by the university root unit |
| role assignments giving teachers of other courses access to a bank course | not imported; the report lists them so managers can add members |
| `question_references` / `question_set_references` from quizzes to banks in other courses | slots point to the imported questions if they were in the same backup; otherwise the slot is created as an empty placeholder and reported |

## Open questions

1. Should teachers (not only org managers) be allowed to create their own personal banks shared across their courses? Current answer: no; a course bank shared with themselves in other courses covers it (a teacher is manager of each of their course banks and can share one with the others).
2. Should shares include assistants by default? Guess: no.
3. Should shared-bank editors be notified of every new question added by contributors? Guess: daily digest, off by default.
4. Do exam committees need a "locked" bank state (no edits during exam weeks)? Possible later; archive covers retirement only.
5. Should org_viewer (quality office) be able to export shared banks? Current answer: no (setting).

## Changes needed in v1 specs

- 030: `question_banks` gains `name_key`, `description`, `status`, `archived_at`, `archived_by`, `created_by`; `question_versions` gains `copied_from_version_id`; FR-071 "Move MUST change the category ... within the same bank" stays for in-bank moves, with cross-bank moves defined here; `QuestionBankPolicy` delegates to `BankRoleResolver`; `UsedQuestionEdited` notifies teachers of all affected courses; the usage view includes random slots (FR-040 here).
- 032: question pickers list accessible banks; slots show a shared badge; readiness re-check hook after cross-bank moves.
- 012: course copy keeps shared-bank slot references (FR-025).
- 002: role-change events must also invalidate bank-role caches.
- 031: import target may be any bank where the user is editor or contributor.
