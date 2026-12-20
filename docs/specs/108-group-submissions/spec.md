# Group submissions in assignments

Spec ID: 108 | Status: Draft | Version scope: later | Depends on: 004 (groups and groupings), 020 (assignment submission), 021 (assignment grading), 040 (gradebook), 050 (notifications), 060 (audit log), 002 (roles and permissions), 013 (completion)

## Summary

A teacher can set an assignment so that students hand in one piece of work per group (a lab team, a project team). Any member can upload and edit the shared submission; the teacher chooses whether one member's Submit is enough or every member must confirm. The teacher grades once and the mark and feedback go to every member, with the option to adjust one member's mark. Students in no group (or in two groups of the assignment's grouping) are handled by an explicit rule, never by a hidden shared "default group".

Why later: kani-mapping.md lists group submissions as item 5 of "Later" ("plan the schema in v1"); features 03 notes engineering and business faculties run group projects every term. v1 (020) already ships `assignments.submission_mode` and `assignment_submissions.group_id`, so this can ship in the first release after the pilot, before PDF annotation (109) and the full marking workflow (116).

## Users and roles

| Role | What they do in this feature |
| --- | --- |
| teacher | Turns group submission on, picks the grouping, sets "all members must confirm" and the ungrouped rule, fixes group membership problems, grades per group or per member, reverts, locks, reopens per group |
| assistant | Same grading actions as in 021 when `assistants_can_grade` is on; in separate mode only for groups they belong to (004 FR-033) |
| student | Uploads and edits the group's submission, presses Submit (or confirms), sees who has confirmed, sees the group's grade and feedback once released |
| org_manager, org_viewer | Read-only view of group submission status in their unit |
| site_admin | Everything; university texts for the two group statements |
| viewer (course) | Read-only; identities per 002 `viewers_see_identities` |
| registrar, guest | No access |

## User stories

### US-1 Turn on group submission (P1)
As a teacher, I want to set an assignment to "Students submit in groups" using my lab grouping, so that each lab team hands in one report.

Acceptance scenarios:
1. Given course CE301 with grouping "Labs" (groups "Lab A" 4 students, "Lab B" 5 students) and no submissions yet on "Lab report 2", When I set Submission mode = Group, Grouping = "Labs" and save, Then the assignment stores `submission_mode = 'group'`, `submission_grouping_id` = Labs, and the grading queue shows 2 rows (one per group).
2. Given "Lab report 2" already has 1 draft by any student, When I open settings, Then Submission mode and Grouping are read-only with the note "Locked because work has already been submitted".
3. Given I choose Grouping = "None (all course groups)", When I save, Then every course group counts as a submission group.
4. Given the course has no groups at all, When I choose Group mode, Then save is refused with "This course has no groups. Create groups first." and a link to Groups.

### US-2 One member edits, others see the same work (P1)
As a student in a team, I want to see and edit the files my teammates uploaded, so that we build one submission together.

Acceptance scenarios:
1. Given Lab A members Rawan, Diyar, Shilan and Ari, When Rawan uploads `report-v1.pdf` and saves a draft, Then Diyar opens the assignment and sees `report-v1.pdf` with "Uploaded by Rawan Ahmed, 3 March 2027 14:10".
2. Given Diyar loaded the page at 14:00 and Rawan saved at 14:10, When Diyar saves at 14:12, Then Diyar's save is refused with "Your group's submission was changed by Rawan Ahmed at 14:10. Reload to see the latest version." and nothing is overwritten.
3. Given the assignment allows 3 files, When Rawan has uploaded 2 and Diyar uploads 2 more, Then the second of Diyar's files is refused with "Your group can upload at most 3 files".
4. Given online text with a word limit of 1,500, Then the limit applies to the group's one text, not per member.

### US-3 Any member submits for the group (P1)
As a student, I want to press Submit once for my whole group, so that we hand in on time even if a teammate is offline.

Acceptance scenarios:
1. Given "All members must confirm" is off and the group statement is required, When Shilan ticks "This submission is the work of my group…" and presses Submit at 2027-03-10 22:40, Then the group submission status becomes Submitted with `submitted_at` = 2027-03-10 22:40+03, `submitted_by` = Shilan, and all 4 members get a receipt naming Shilan as the submitter.
2. Given the group submission is Submitted and drafts are required, When Ari opens the page, Then Ari sees "Submitted for grading by Shilan Hasan" and cannot edit.
3. Given the group statement is required, When Shilan submits, Then only Shilan's acceptance is stored (statement text, locale, SHA-256), and the receipt says "Statement accepted by Shilan Hasan for the group".

### US-4 Every member must confirm (P1)
As a teacher, I want every member to confirm the final version, so that no one can later say they did not agree.

Acceptance scenarios:
1. Given "All members must confirm" is on for Lab A (4 active members), When Rawan presses Submit, Then Rawan's confirmation is stored, the group status stays Draft, and every member sees "Confirmed 1 of 4: Rawan Ahmed. Waiting for Diyar, Shilan, Ari."
2. Given 3 of 4 have confirmed, When Ari confirms at 2027-03-10 23:20, Then the status becomes Submitted with `submitted_at` = 2027-03-10 23:20+03 (time of the last confirmation) and all members get a receipt.
3. Given Rawan and Diyar confirmed, When Shilan edits the files, Then every confirmation is cleared, all members are notified "Your group's submission changed; confirm again", and the count goes back to 0 of 4.
4. Given Ari is suspended in the course, When the other 3 confirm, Then the submission becomes Submitted (suspended and unenrolled members are not counted), and the teacher's row shows "Ari Salim (suspended) did not confirm".
5. Given due 2027-03-10 23:59 and only 3 of 4 confirmed by the cut-off, Then the submission stays Draft, the teacher sees "Not submitted: 3 of 4 confirmed" and can use "Submit for group" (US-10).

### US-5 Grade once for the whole group (P1)
As a teacher, I want to enter one mark and one feedback for the group, so that I mark 40 team reports instead of 160 scripts.

Acceptance scenarios:
1. Given Lab A's submission (4 members) and max 20, When I enter 16 and feedback "Clear method; weak discussion." with "Apply to all members" ticked (default) and save, Then 4 `assignment_grades` rows exist with points 16.00, the same feedback, and the same `group_grade_id`.
2. Given the same, When I untick "Apply to all members" for Ari and set Ari to 12 with reason "Did not take part in the lab (attendance sheet)", Then Ari's row stores 12.00 with `is_individual_override = true` and the reason; the other 3 keep 16.00.
3. Given Ari has an individual mark, When I later change the group mark to 17, Then Rawan, Diyar and Shilan become 17.00 and Ari stays 12.00, and the grader page shows "1 member has an individual mark".
4. Given Lab A submitted 26 hours late and penalties are on (≤ 1 day 10%, ≤ 3 days 30%), and Diyar has a personal extension to 2027-03-12 23:59, When I enter 16, Then Rawan, Shilan and Ari get 16.00 − 6.00 = 10.00, and Diyar gets 16.00 (not late for Diyar).

### US-6 Students who are in no group (P1)
As a teacher, I want to decide what happens to students who are not in a team, so that nobody silently shares work with strangers.

Acceptance scenarios:
1. Given the ungrouped rule is "Submit individually" (default) and student Hevi is in no Labs group, When Hevi opens the assignment, Then Hevi sees a normal individual submission area and the queue shows Hevi as a one-person row labelled "No group (individual)".
2. Given the ungrouped rule is "Cannot submit", When Hevi opens the assignment, Then Hevi sees "This assignment is submitted in groups and you are not in a group. Ask your teacher to add you to a group." and no upload area; the teacher's queue header shows "1 student in no group" with a link to fix it.
3. Given student Karwan is in both "Lab A" and "Lab B" of the grouping, When Karwan opens the assignment, Then Karwan cannot submit and sees "You are in more than one group for this assignment (Lab A, Lab B). Ask your teacher to fix this.", whatever the ungrouped rule.
4. Given two students Hevi and Sara are both ungrouped, Then they never see each other's work (no shared "default group").

### US-7 Membership changes after work starts (P1)
As a teacher, I want the record of who handed in what to stay correct when I move a student between groups, so that grades go to the right people.

Acceptance scenarios:
1. Given Lab A submitted with members Rawan, Diyar, Shilan, Ari, When I move Ari to Lab B on 2027-03-12, Then Lab A's submission still lists Ari as a member who submitted, Ari's grade comes from Lab A's submission, and Ari's page shows "Your group submission: Lab A (you have since moved to Lab B)".
2. Given Lab A is still a Draft, When I move Ari to Lab B, Then Ari is removed from Lab A's draft membership, joins Lab B's submission, and any confirmation Ari gave for Lab A is cleared (with a note in the audit log).
3. Given I add a new student Lana to Lab A after Lab A submitted, Then Lana is not a member of the submitted work; the queue shows "Lana Omer joined after submission" and offers "Add to Lab A's submission" (teacher only, audited) or leave Lana to submit nothing.

### US-8 Group view in the grading queue (P1)
As a teacher, I want the queue to show one row per group with its members, so that I can see team progress at a glance.

Acceptance scenarios:
1. Given 40 groups and 3 ungrouped individuals, When I open the queue, Then I see 43 rows; the header shows "Groups 40 · Individuals 3 · Submitted 31 · Needs grading 25 · Drafts 6 · Not submitted 6".
2. Given I expand Lab A, Then I see each member with their confirmation state, extension, individual mark (if any) and released flag.
3. Given "All members must confirm" is on, Then the Status column shows "Draft (3 of 4 confirmed)".
4. Given I switch to "Show members", Then the queue shows one row per student with a Group column, for quick grading per member.

### US-9 Extensions and overrides for a group (P1)
As a teacher, I want to extend the deadline for a whole team when their lab was cancelled, so that the team can still hand in together.

Acceptance scenarios:
1. Given Lab B's lab was cancelled, When I choose "Extend" on Lab B's row and set 2027-03-14 23:59 with reason "Lab cancelled 9 March", Then a group override (020, `group_id` = Lab B) is created and all 5 members see the extended deadline.
2. Given I select one member, Diyar, and choose "Extend", Then the dialog warns "Diyar shares a submission with Lab A. An extension for Diyar alone lets the whole group's submission stay open for Diyar to edit." with choices "Extend Lab A" (default) or "Extend Diyar only".
3. Given Diyar alone is extended to 2027-03-12 23:59 and the cut-off 2027-03-11 23:59 passed, When Rawan tries to save, Then Rawan is refused ("Submissions closed"), and Diyar can still save for the group.

### US-10 Teacher actions on a group (P1)
As a teacher, I want revert, lock, reopen and "submit for group" to act on the group, so that the team is treated as one.

Acceptance scenarios:
1. Given Lab A is Submitted, When I choose "Revert to draft" on Lab A, Then the group submission becomes Draft, all confirmations are cleared, and all 4 members are notified.
2. Given I lock Lab A, Then none of its members can save, submit or confirm, and each sees "Your group's submission is locked by your teacher".
3. Given max attempts 2 and Lab A's attempt 1 is graded, When I choose "Allow another attempt" on Lab A, Then exactly one attempt 2 is created for the group (not one per member).
4. Given Lab C handed in on paper, When I upload a scan on Lab C's row and choose "Submit for group", Then the submission is Submitted with `submitted_by` = me, no statement or confirmations needed, and all members get "Submitted for your group by Dr Ahmed".

### US-11 Student sees the group result (P1)
As a student, I want to see the group mark, my own mark if different, and the feedback, so that I understand my result.

Acceptance scenarios:
1. Given Lab A's grade is released and I have the group mark, Then I see "Group grade: 16.00 / 20" and the feedback.
2. Given my mark was individually adjusted, Then I see "Your grade: 12.00 / 20 (your teacher set an individual grade)" and the reason only if the teacher ticked "Show reason to student".
3. Given my teammate has an individual mark, Then I do not see my teammate's mark.

### US-12 Download group submissions (P2)
As a teacher, I want the ZIP to contain one folder per group, so that I do not get 4 copies of the same files.

Acceptance scenarios:
1. Given 40 submitted groups, When I choose "Download all", Then the ZIP has 40 folders named `Lab A_<group id>` with each group's files once, plus a `members.csv` listing group, student number, name and confirmation time.
2. Given anonymous marking is on (021 P2), Then folders are named `Group_<anonymous group code>` and `members.csv` is omitted.

## Functional requirements

### Settings

- **FR-001** An assignment MUST have `submission_mode` in {individual, group} (exists in 020), default individual.
- **FR-002** When `submission_mode = group`, the teacher MUST choose `submission_grouping_id` (a grouping of the same course) or none (all course groups).
- **FR-003** `submission_mode` and `submission_grouping_id` MUST become read-only once any submission row with status other than `new`, or any grade, exists.
  Moodle: `mod_form.php` freezes `teamsubmission` and `teamsubmissiongroupingid` when `has_submissions_or_grades()`.
- **FR-004** Saving group mode MUST be refused when the chosen grouping has no groups, or the course has no groups and no grouping is chosen.
  Kani differs: Moodle allows it and puts every student into one shared "Default group".
- **FR-005** The teacher MUST choose `require_all_confirm` (default off). It MUST be available only when `require_submit` (020 FR-007) is on.
  Moodle: `requireallteammemberssubmit`, `disabledIf(... 'submissiondrafts', 'eq', 0)` in `mod_form.php`; help text says it "must be used together with" drafts.
- **FR-006** The teacher MUST choose `ungrouped_policy` in {individual, blocked}, default individual.
  Moodle: `preventsubmissionnotingroup` (default off). With it off, all ungrouped students and students in several groups share one submission row with `groupid = 0` ("Default group"): `get_group_submission()` looks up `groupid = 0, userid = 0`, so these students see and overwrite each other's work. Kani differs: ungrouped students submit alone or not at all; a shared bucket of unrelated students is never created.
- **FR-007** Group-mode statements MUST use two university texts per locale: "group" (one member submits for all) and "group, each member" (all must confirm).
  Moodle: settings `assign/submissionstatementteamsubmission` ("This submission is the work of my group, except where we have acknowledged the use of the works of other people.") and `assign/submissionstatementteamsubmissionallsubmit` ("This submission is my own work as a group member, except where I have acknowledged the use of the works of other people."); `get_submissionstatement()`.

### Who belongs to which submission group

- **FR-008** A student's submission group MUST be resolved by one Action `ResolveSubmissionGroup(assignment, student)`: the set of groups the student is a member of, restricted to the assignment's grouping (if any). Exactly one group gives that group; zero gives "ungrouped"; two or more gives "conflict".
  Moodle: `get_submission_group()` returns false when `count($groups) != 1`, so conflict and ungrouped are treated the same (both go to the Default group).
- **FR-009** A student in "conflict" MUST NOT be able to save, submit or confirm, regardless of `ungrouped_policy`; they see the group names and a message to contact the teacher.
  Moodle: string `multipleteams_desc` exists, but with `preventsubmissionnotingroup` off the student can still submit into the Default group.
- **FR-010** An "ungrouped" student MUST get an individual submission (`student_id` set, `group_id` null) when `ungrouped_policy = individual`, and MUST NOT be able to submit when `blocked`.
- **FR-011** Only active student members of the course (003) count as members of a submission group; assistants and teachers who are in the group MUST NOT be counted or notified as members.
  Moodle: `get_submission_group_members()` uses `list_participants()` (users with `mod/assign:submit`), but `update_activity_completion_records()` uses `groups_get_members()` (every member, staff included).
- **FR-012** The grading queue header MUST warn about students in "ungrouped" (with `blocked`) or "conflict" state, with counts and a link to fix memberships.
  Moodle: `assign_grading_summary::WARN_GROUPS_REQUIRED` / `WARN_GROUPS_OPTIONAL`, strings `ungroupedusers`, `ungroupedusersoptional`.

### The shared submission

- **FR-013** A group submission MUST be one `assignment_submissions` row per (assignment, group, attempt) with `group_id` set and `student_id` null (schema from 020), created on the first save by any member.
  Moodle: `get_group_submission($userid, $groupid, $create)` creates `userid = 0, groupid = X` with status `new`.
- **FR-014** Membership of a group submission MUST be stored in `assignment_submission_members` and kept in sync with group membership while the submission is not Submitted; at Submit the member list MUST be frozen.
  Kani differs: Moodle has no member snapshot; members are recomputed from live group membership each time (`get_submission_group_members()`), so moving a student after submission changes which submission and grade they see.
- **FR-015** Any member whose own effective dates (020 FR-013, including member and group overrides) allow saving MAY save, upload, remove files and edit online text. File count, size and word limits MUST apply to the group's one submission.
  Moodle: `save_submission()` → `submissions_open($userid)` is evaluated for the acting user only; extensions are per user (`assign_user_flags.extensionduedate`).
- **FR-016** Every save MUST record the acting member on each file (`uploaded_by` on the attachment) and on the submission (`last_saved_by`).
- **FR-017** Saves MUST use the optimistic `version` of the group submission (020 FR-024); the conflict message MUST name the member who saved last and the time.
  Moodle: `save_submission()` compares `lastmodified` and shows `submissionmodifiedgroup` ("The submission has been modified by somebody else.") without naming anyone.
- **FR-018** Removing the group submission (020 FR-027) MUST be allowed for any member while Draft and saving is allowed, and MUST notify the other members.

### Submit and confirm

- **FR-019** With `require_all_confirm` off, Submit by any member MUST set the group submission to Submitted, `submitted_at` = now, `submitted_by` = that member, and store that member's statement acceptance on the submission (020 FR-023).
  Moodle: `update_team_submission()` sets the group row to submitted when any member row is submitted.
- **FR-020** With `require_all_confirm` on, Submit by a member MUST set that member's `confirmed_at` (and their statement acceptance on the member row). When every counted member (FR-021) has confirmed, the group submission MUST become Submitted with `submitted_at` = the last confirmation time.
  Moodle: `update_team_submission()` loops members and sets `submitted` only when all have a per-user row with status submitted.
- **FR-021** Counted members for "all confirmed" MUST be the current members with an active course membership. Suspended or unenrolled members MUST be skipped and listed.
  Moodle: the check is `!$membersubmission || $membersubmission->status != SUBMITTED && $this->is_active_user($member->id)`. By PHP precedence (`&&` before `||`) a suspended member with no per-user row at all still counts as "not submitted" and blocks the group forever. Kani differs: suspended members never block.
- **FR-022** Any change to files or text of a group submission while some members have confirmed MUST clear all confirmations and notify the members who had confirmed.
  Kani differs: Moodle keeps confirmations after a teammate edits (the per-user rows stay `submitted` while the shared content changes), so a member "agrees" to content they never saw.
- **FR-023** A member who has confirmed MAY withdraw their confirmation while the group is not Submitted.
- **FR-024** A teacher MAY "Submit for group" (020 FR-028); this MUST set Submitted without confirmations or statement and record `submitted_by` = teacher.
- **FR-025** All counted members MUST receive the submission receipt (020 FR-025) naming who submitted (or that all confirmed).
  Kani differs: `notify_student_submission_receipt()` sends only to `$USER` for group rows (`userid = 0`); the other members get nothing, and when a teacher submits for a group the teacher receives the receipt.
- **FR-026** Grader notifications (020 FR-026) MUST be sent once per group submission, not once per member.

### Dates, lateness, locks and attempts

- **FR-027** Lateness and penalty MUST be computed per member: `is_late` compares the group submission's `submitted_at` with each member's effective due date (020 FR-013), so members with a personal extension may be on time while others are late.
  Moodle: penalties apply per user grade (`penalty\helper::apply_penalty_to_user()` with that user's dates); the grading table uses the group row's `timemodified` against the row user's extension or override.
- **FR-028** "Grant extension" on a group row MUST create a group override (020 FR-043, group target). Granting an extension to one member of a group submission MUST show the warning in US-9.2 and default to extending the group.
- **FR-029** Lock and unlock MUST act on the group: the lock is stored for the submission group (`assignment_participant_states` rows for every member, written in one transaction) and every member is refused while locked.
  Kani differs: Moodle locks per user (`assign_user_flags.locked`), so other members can keep editing the shared submission after one member is locked.
- **FR-030** Revert to draft MUST act on the group submission, clear confirmations and notify all members.
  Moodle: `revert_to_draft()` → `update_submission()` → `update_team_submission()` sets the group row to draft.
- **FR-031** "Allow another attempt" MUST create exactly one new group submission attempt, copying the member snapshot of the previous attempt as the starting member list, then re-syncing with current group membership.
  Moodle: `add_attempt()` uses `mostrecentteamsubmission` to avoid one attempt per member; the batch operation `addattempt` calls `process_add_attempt_group()`.
- **FR-032** Completion (013) for "submitted" MUST be set for every frozen member when the group submission becomes Submitted, and cleared for all when it is reverted or removed.
  Moodle: `update_activity_completion_records()`.

### Membership changes

- **FR-033** When a student leaves a group while that group's submission is New or Draft, the student MUST be removed from the submission members and their confirmation deleted; if they join another group of the grouping they join that group's submission.
- **FR-034** When a student leaves a group after its submission is Submitted, they MUST stay a frozen member of that submission (and receive its grade); they MUST NOT become a member of their new group's submitted work.
- **FR-035** A student who joins a group after its submission is Submitted MUST NOT become a member automatically; the teacher MAY add them with "Add to this submission" (audited, reason required).
- **FR-036** Deleting a group (004 FR-005) MUST NOT delete group submissions or grades; the submission keeps its frozen members and shows the deleted group's name from a stored `group_name_snapshot`.

### Grading

- **FR-037** The grader page for a group row MUST show the submission once, the member list, and one grade input with "Apply to all members" ticked by default.
  Moodle: `applytoall` select in the grade form, default 1 (`locallib.php` around line 9260); `save_grade()` loops `get_submission_group_members()` and calls `apply_grade_to_user()` per member.
- **FR-038** Saving with "Apply to all members" MUST create or update one `assignment_grades` row per frozen member (021 data model: `unique (submission_id, student_id)`) with the same points and feedback, linked by `group_grade_id`, in one transaction; members with `is_individual_override = true` MUST keep their own points and feedback.
  Kani differs: Moodle's "apply to all" overwrites every member each time, so an individual adjustment is lost if the teacher later saves the group again.
- **FR-039** The teacher MAY set an individual mark for one member; this MUST require a reason (5–500 chars) and set `is_individual_override = true`. "Reset to group grade" MUST clear it.
- **FR-040** Penalty fields (020 FR-039) MUST be computed per member row from that member's lateness (FR-027).
- **FR-041** Release (021 FR-021 to FR-027) MUST release all member rows of a group together; "Release selected" on a group row releases all its members.
- **FR-042** Quick grading MUST support both views: on a group row it applies to all non-overridden members; in "Show members" view it edits one member and sets `is_individual_override`.
- **FR-043** A student MUST see only their own grade row; the "group grade" label is shown when their row is not an individual override.

### Visibility and groups mode

- **FR-044** In separate group mode (004), an assistant MUST see a group submission when they belong to that submission group; ungrouped individual rows follow the normal 021 rule.
- **FR-045** Students MUST NOT see other groups' submissions in either group mode.

### Download

- **FR-046** (P2) "Download all" in group mode MUST write one folder per group submission plus `members.csv`; individual rows use the 021 FR-036 naming.
  Moodle: `classes/downloader.php` prefixes group submissions with the group name.

## Business rules and calculations

### Submission group resolution

```
groups(student) = student's groups ∩ (grouping groups if submission_grouping_id else all course groups)
if count = 1     -> that group
if count = 0     -> ungrouped  -> individual submission (policy individual) or blocked
if count >= 2    -> conflict   -> blocked
```

### Group submission state machine

```mermaid
stateDiagram-v2
    [*] --> New : first save by any member
    New --> Draft : save (require_submit on)
    New --> Submitted : save (require_submit off)
    Draft --> Draft : save (clears confirmations)
    Draft --> Confirming : member confirms (require_all_confirm on)
    Confirming --> Confirming : another member confirms / withdraws
    Confirming --> Draft : content edited (all confirmations cleared) or last confirmation withdrawn
    Confirming --> Submitted : all counted members confirmed
    Draft --> Submitted : any member Submit (require_all_confirm off) or teacher Submit for group
    Submitted --> Draft : teacher reverts (confirmations cleared)
    Submitted --> Reopened : teacher allows another attempt (new row, one per group)
    Reopened --> Draft : save
```

"Confirming" is not a stored status: the row stays `draft` and the confirmation count comes from `assignment_submission_members.confirmed_at`.

### Derived values

| Value | Rule |
| --- | --- |
| counted_members | frozen or current members with active course membership |
| confirmed_count | count(members where confirmed_at is not null and counted) |
| all_confirmed | confirmed_count = count(counted_members) and count(counted_members) ≥ 1 |
| member_is_late | group.submitted_at > member.eff_due (020 resolver, member's own overrides and the group override) |
| member_final_points | 020 penalty formula with member_is_late and member's late_by_seconds |
| group row status in queue | Submitted / "Draft (k of n confirmed)" / Draft / Not submitted |

### Defaults and limits

| Setting | Default | Limit |
| --- | --- | --- |
| submission_mode | individual | frozen after first submission or grade |
| require_all_confirm | off | needs require_submit on |
| ungrouped_policy | individual | individual / blocked |
| Members per group submission | none | 1–50 (warning above 15: "Large group") |
| Individual mark reason | required | 5–500 chars |

### Time zone

As 020: `timestamptz`, displayed in the university time zone; `submitted_at` with all-confirm = the last confirmation's server time.

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Set group submission settings | teacher, site_admin | course; site |
| Save, upload, remove draft for the group | student (member of the submission group) | own group |
| Submit / confirm / withdraw confirmation | student (member) | own group |
| Submit for group, add late joiner to submission | teacher, site_admin | course; site |
| Revert, lock, unlock, allow another attempt (group) | teacher; assistant when `assistants_can_grade` | course (assistant: own groups) |
| Grant group extension | teacher; assistant when `assistants_can_grant_extensions` | course (assistant: own groups) |
| Grade group, set individual mark | teacher; assistant when `assistants_can_grade` | course (assistant: own groups) |
| Release group grades | teacher, site_admin | course; site |
| View group submission | teacher, assistant (G), org_manager, org_viewer, viewer, site_admin; student (own group) | course; org unit; site; own |
| Edit group statement texts | site_admin | site |

Abilities: reuse 002 `assignment.submit`, `assignment.grade`, `assignment.grant_extension`, `assignment.release_grades`, `assignment.view_submissions`; no new ability. Membership in the submission group is checked by `ResolveSubmissionGroup`, not by an ability.

Moodle: `mod/assign:submit` for members; `editothersubmission` for submit on behalf; `grade` for revert, lock, attempts.

## Data model

Extends 020 and 021 tables; one database per university.

```sql
-- 020 assignments: new columns
alter table assignments
  add column submission_grouping_id bigint references course_groupings(id) on delete restrict,
  add column require_all_confirm    boolean not null default false,
  add column ungrouped_policy       text not null default 'individual'
                                    check (ungrouped_policy in ('individual','blocked')),
  add constraint assignments_group_mode_ck
      check (submission_mode = 'group' or (submission_grouping_id is null and require_all_confirm = false)),
  add constraint assignments_all_confirm_needs_submit_ck
      check (not require_all_confirm or require_submit);
-- on delete restrict: a grouping in use by a group-mode assignment cannot be deleted (004 FR-025 falls back
-- only for group *mode*; changing the submission grouping after submissions would reassign work).

-- 020 assignment_submissions: new columns
alter table assignment_submissions
  add column group_name_snapshot text,                 -- set at first save; kept if the group is deleted
  add column last_saved_by bigint references users(id) on delete set null;
-- 020 already has: group_id, student_id (xor), attempt, is_latest, status, submitted_at, submitted_by, version,
-- statement_* (used when one member submits for all)
-- change in 020: group_id FK must be ON DELETE SET NULL with group_name_snapshot, not RESTRICT (see "Changes needed")

create table assignment_submission_members (
  submission_id          bigint not null references assignment_submissions(id) on delete cascade,
  student_id             bigint not null references users(id) on delete restrict,
  assignment_id          bigint not null references assignments(activity_id) on delete cascade, -- denormalised
  joined_at              timestamptz not null default now(),
  frozen_at              timestamptz,               -- set for all members when the submission becomes Submitted
  added_by_teacher       bigint references users(id) on delete set null,   -- late joiner added (FR-035)
  added_reason           text check (added_reason is null or length(trim(added_reason)) between 5 and 500),
  confirmed_at           timestamptz,               -- require_all_confirm
  statement_accepted_at  timestamptz,
  statement_locale       text,
  statement_sha256       bytea,
  primary key (submission_id, student_id),
  check (confirmed_at is null or statement_accepted_at is not null or statement_sha256 is null)
);
create index assignment_submission_members_student on assignment_submission_members (assignment_id, student_id);
-- A student may be a member of at most one *latest* group submission per assignment:
-- enforced in the Action (needs is_latest from the parent row); Pest test covers it.

-- 021 assignment_grades: new columns
alter table assignment_grades
  add column group_grade_id          uuid,             -- same value on every member row graded together
  add column is_individual_override  boolean not null default false,
  add column individual_reason       text check (individual_reason is null or length(trim(individual_reason)) between 5 and 500),
  add column individual_reason_visible boolean not null default false,
  add constraint assignment_grades_individual_reason_ck
      check (not is_individual_override or individual_reason is not null);
create index assignment_grades_group_grade on assignment_grades (group_grade_id) where group_grade_id is not null;
```

Notes:
- 020's `unique (assignment_id, group_id, attempt)` and the partial unique "latest per group" index stay.
- Group locks reuse `assignment_participant_states.locked_at` per member, written together by `LockGroupSubmission`.
- Group extensions reuse `assignment_overrides` with `group_id` (020 P2 schema).
- Actions: `ResolveSubmissionGroup`, `SaveGroupSubmissionDraft`, `ConfirmGroupSubmission`, `WithdrawGroupConfirmation`, `SubmitGroupSubmission`, `SubmitForGroup` (teacher), `SyncGroupSubmissionMembers` (listener on 004 `GroupMembersAdded` / `GroupMembersRemoved`, called from those Actions' events, not observers), `AddLateJoinerToSubmission`, `LockGroupSubmission`, `UnlockGroupSubmission`, `RevertGroupSubmission`, `AllowGroupAttempt`, `SaveGroupGrade`, `SetIndividualMark`, `ResetToGroupGrade`. Query Builder: `AssignmentSubmissionQueryBuilder::forGroupQueue()` (one row per group with member counts via `LEFT JOIN LATERAL`). DTOs: `GroupSubmissionData`, `GroupGradeInputData`, `SubmissionGroupResolution` (enum result: group, ungrouped, conflict).

## Events, notifications and audit

| Domain event | Fired by | Notification | Audit key (060) |
| --- | --- | --- | --- |
| `GroupSubmissionDraftSaved` | SaveGroupSubmissionDraft | none (members see "changed by" on next visit) | `assignment.group_submission.draft_saved` (actor, file ids, sha256) |
| `GroupSubmissionConfirmationsCleared` | SaveGroupSubmissionDraft | members who had confirmed: in-app, push "Your group's submission changed; confirm again" | `assignment.group_submission.confirmations_cleared` |
| `GroupSubmissionConfirmed` / `ConfirmationWithdrawn` | Confirm / Withdraw | other members: in-app "Rawan confirmed (2 of 4)" | `assignment.group_submission.confirmed` / `.confirmation_withdrawn` |
| `GroupSubmissionSubmitted` | SubmitGroupSubmission, ConfirmGroupSubmission (last), SubmitForGroup | every counted member: receipt (in-app, push, email; WhatsApp if opted in); graders per `notify_graders`, once | `assignment.group_submission.submitted` (submitter or "all confirmed", member list, statement hash) |
| `GroupSubmissionMembersChanged` | SyncGroupSubmissionMembers, AddLateJoinerToSubmission | added or removed student: in-app | `assignment.group_submission.members_changed` |
| `GroupSubmissionLocked` / `Unlocked` / `RevertedToDraft` / `AttemptReopened` | respective Actions | all members | matching keys |
| `GroupGradeSaved` | SaveGroupGrade | per 021 FR-033, per member, debounced | one `grade_events` row per member (040), shared `request_id` |
| `IndividualMarkSet` / `ResetToGroupGrade` | SetIndividualMark / ResetToGroupGrade | that member (only on release rules of 021) | `grade_events` with reason |

Moodle: no group-specific events; `submission_status_updated`, `assessable_submitted`, `submission_graded` per member; receipts only to the acting user.

## Interface notes

- **Settings**: section "Group submission" under Submission types: Submission mode (Individual / Group), Grouping (select, with member counts), "Every member must confirm" (disabled with hint when "Require students to press Submit" is off), "Students in no group" (Submit individually / Cannot submit). Live check under the form: "40 groups · 3 students in no group · 1 student in two groups (fix)".
- **Student page** (phone first): group card at top "Group: Lab A · Rawan, Diyar, Shilan, Ari" (names `dir="auto"`); file list shows "by <name>" per file; with all-confirm, a progress row "Confirmed 2 of 4" with avatars and ticks, and buttons "Confirm" / "Withdraw confirmation". Blocking states: "Not in a group", "In two groups".
- **Grading queue**: Classic: table with expandable group rows; Modern: cards per group with member chips; toggle "Groups / Members". Group row actions: Grade, Extend group, Lock, Revert, Allow another attempt, Submit for group, Download.
- **Grader page**: member list panel with each member's late badge, extension, confirmation time and an "Individual mark" switch per member; the grade input says "Applies to 3 of 4 members".
- **RTL and locales**: all five locales; logical CSS; counts with Western digits ("2 of 4" localised as words, digits Western).

## Performance and Octane notes

- Group queue: ≤ 6 queries per page: groups with latest submission and member aggregates in one SQL (`LEFT JOIN LATERAL` counting members and confirmations), effective dates per member only on expand (one query for all members of the visible groups), counts in one `FILTER` aggregate. Target p95 < 300 ms for 300 groups.
- `SaveGroupGrade` for a 6-member group: one transaction, one `INSERT … ON CONFLICT (submission_id, student_id) DO UPDATE` for all non-overridden members, one batch insert of `grade_events`; penalty per member computed in PHP from one effective-dates query.
- `SyncGroupSubmissionMembers` runs inside the 004 membership Action's transaction (small), touching only latest New/Draft submissions of group-mode assignments in that course (indexed by `assignment_id`, `group_id`).
- Notifications to members are queued on `notifications`; never the exam queue.
- Octane: `ResolveSubmissionGroup` caches per request in a request-scoped binding, never in static properties (Moodle caches `usersubmissiongroups` on the `assign` object, which is per request in PHP-FPM but would leak across requests in a long-lived worker).

## Edge cases

- **Group with one member**: valid; behaves like an individual submission but labelled with the group name.
- **All members suspended**: the group submission cannot be submitted by members; teacher can "Submit for group".
- **Member confirmed, then unenrolled**: their confirmation no longer counts; if the remaining members have all confirmed, the submission becomes Submitted at that moment (re-check runs on the membership change).
- **Teacher switches grouping before any submission**: allowed; nothing to migrate.
- **Grouping deleted while assignment is in group mode**: refused (FK `restrict`) with a list of assignments using it.
- **Two members save at the same second**: optimistic lock; one wins, the other sees the conflict message.
- **Member moves groups between two confirmations**: confirmations of the old group are cleared for that member only; others' confirmations stay unless content changes.
- **Group override and a member override both exist**: 020 FR-014 (member override wins per field).
- **Individual mark higher than max**: refused as in 021 FR-008.
- **Anonymous marking (021 P2) with groups**: queue shows "Group 482913" (random code per group per assignment) and hides member names; reveal is the same one-way action.
- **Student number missing for members.csv**: column empty, name still present.
- **Gradebook entry locked for one member**: that member's row is skipped with a notice; others are saved.

## Out of scope (later than this spec)

- Peer assessment of contribution within a group (WebPA-style weighting) – a later spec; FR-039 individual marks cover the manual case.
- Students forming or choosing their own groups (004 lists self-selection as later; Choice activity, kani-mapping "Later" item 6).
- Marker allocation per group (116 allocates per student; Moodle also skips allocations for team submissions in `apply_grade_to_user()`).
- Group-level PDF annotation storage is defined in 109 (one document per group submission).

## Moodle import mapping

| Moodle (.mbz) | Kani |
| --- | --- |
| `assign.teamsubmission = 1` | `submission_mode = 'group'` |
| `assign.teamsubmissiongroupingid` | `submission_grouping_id` (mapped grouping id; 0 → null) |
| `assign.requireallteammemberssubmit` | `require_all_confirm` (forced false if `submissiondrafts = 0`) |
| `assign.preventsubmissionnotingroup` 1 / 0 | `ungrouped_policy` 'blocked' / 'individual' |
| `assign_submission` with `userid = 0, groupid > 0` | group submission row; members = group members at import time, frozen if status `submitted`; `group_name_snapshot` from the group name |
| `assign_submission` with `userid = 0, groupid = 0` (Default group) | split: one individual submission per student whose own per-user row exists, files copied to each; import report lists them as "Moodle default group, split into individual submissions" |
| per-user `assign_submission` rows (`userid > 0`) in team mode with status `submitted` | `assignment_submission_members.confirmed_at = timemodified` when `requireallteammemberssubmit = 1`; ignored otherwise |
| `assign_grades` per member | `assignment_grades` per member; rows with equal grade and feedback within a group get one shared `group_grade_id`; differing rows get `is_individual_override = true`, reason "Imported from Moodle" |

## Open questions

1. Should "Every member must confirm" default to on for final-year projects? Guess: off by default, as Moodle; pilot faculties decide.
2. Is a frozen member list at Submit acceptable to registrars (a student who moves keeps the old team's grade)? Guess: yes, it matches who did the work.
3. Should students see each teammate's individual mark when the teacher allows it (transparency)? Guess: no.
4. Maximum group size warning (15) – confirm with engineering and business faculties.
5. Should the ungrouped default be "Cannot submit" for courses synced from the SIS where every student is in a section group? Guess: keep "individual".

## Changes needed in v1 specs

- **020**: `assignment_submissions.group_id` FK should be `on delete set null` plus `group_name_snapshot`, since 004 FR-005 says deleting a group must not delete submissions, and `restrict` would block group deletion. Add `last_saved_by`.
- **020**: the effective-dates resolver must accept a group submission and a member, and group overrides (P2 in 020) become required when this spec ships.
- **021**: grading queue must support group rows (one row per submission, not per student) and the `group_grade_id` / `is_individual_override` columns.
- **004**: `GroupMembersAdded` / `GroupMembersRemoved` must carry enough data (course, group, member ids) for `SyncGroupSubmissionMembers`, and deleting a grouping used as `submission_grouping_id` must be refused, not fall back.
- **013**: completion "submitted" must accept a list of students from one submission.
