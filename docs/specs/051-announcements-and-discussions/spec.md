# Announcements and discussions

Spec ID: 051 | Status: Draft | Version scope: v1 | Depends on: 002 (roles), 003 (enrolment), 004 (groups and group mode), 010 (courses, sections, `activities`), 011 (rich text editor, `attachments`), 050 (notifications), 060 (audit log), 061 (site settings). Used by: 052 (recent announcements, unread counts), 062 (reports).

## Summary

Announcements are one-way messages from teachers (course), org managers (faculty or department) and admins or registrars (whole university). Everyone in the audience is notified and cannot unsubscribe; urgent ones are critical and may go to WhatsApp. Discussions are course activities ("boards") where students and staff start threads and reply, with attachments, a 30-minute edit window, private replies from staff, separate groups, follow and mute, unread tracking with one last-read time per user per thread, search, and moderation (pin, lock, hide, reports). This replaces Moodle's six forum types and its forced-subscription "Announcements" forum with two simple models.

## Users and roles

| Role | Announcements | Discussions |
| --- | --- | --- |
| site_admin | Posts site-wide announcements to everyone or to filtered audiences | Full moderation in every course (support) |
| registrar | Posts site-wide announcements (registration, exam timetable) | None |
| org_manager | Posts announcements to an org unit subtree (faculty, department), optionally filtered by stage or role | Reads boards in their unit's courses; moderates when a report concerns a teacher's post |
| org_viewer | Reads announcements addressed to them | Read-only access to boards in their unit (no student identities rule follows 002) |
| teacher | Posts course announcements to all members, groups or selected people; pins | Creates and configures boards; starts threads; replies; private replies; edits and deletes any post; pins, locks, hides; resolves reports |
| assistant | Posts course announcements to the groups they belong to (all groups when `assistants_see_all_groups` is on) | Same as teacher except creating or configuring boards; limited to own groups in separate-groups boards unless `assistants_see_all_groups` is on |
| student | Reads; cannot reply to announcements | Starts threads (when the board allows), replies, edits and deletes own posts within 30 minutes, follows and mutes, reports posts |
| guest | Nothing in v1 | Nothing in v1 |

## User stories

### US-1 (P1) Post a course announcement everyone must see
As a teacher, I want to post an announcement that every student in my course receives so that changes like a room move reach them all.

Acceptance scenarios:
1. Given course CS201 has 180 active students, 1 teacher and 2 assistants, When Dr. Azad publishes "Lab moved to Room B12" with audience "Everyone in the course" at `2027-02-14 10:00`, Then 182 recipients (everyone except the author) get an `announcement.posted` notification 5 minutes later (in-app, email forced, push if enabled), and the announcement appears at the top of the course page.
2. Given the announcement was published at 10:00 with the default 5-minute send delay, When Dr. Azad fixes a typo at 10:03, Then the notifications sent at 10:05 contain the corrected text.
3. Given a student opens Preferences, When she looks at "Course announcements", Then email is shown on and locked ("Required by your university").
4. Given Dr. Azad ticks "Send now", When he publishes, Then notifications are dispatched immediately with no delay.

### US-2 (P1) Target groups or chosen students
As a teacher, I want to send an announcement to specific groups or selected students so that only the affected people are told.

Acceptance scenarios:
1. Given CS201 has groups "Lab A" (30 students) and "Lab B" (28 students), When the teacher publishes to audience "Group: Lab A", Then exactly the 30 Lab A members (plus staff who can see Lab A, except the author) are notified, and Lab B students do not see the announcement in the course list.
2. Given the teacher selects 7 students on the Participants page and chooses "Send announcement", When she publishes, Then only those 7 students are notified and see it, and the course announcement list shows staff a label "To 7 people".
   - Moodle: "Send a message" to selected participants (`moodle/course:bulkmessaging`) creates private messages; Kani makes it a targeted announcement with no replies.
3. Given a student joins Lab A after the announcement was published, When he opens the course, Then he sees the announcement in the list (audience is evaluated at read time) but is not notified.

### US-3 (P1) Schedule an announcement
As a teacher, I want to schedule an announcement for a later time so that it goes out on the morning of the exam.

Acceptance scenarios:
1. Given Dr. Azad schedules "Exam starts at 09:00 in Hall 3" for `2027-05-20 07:00`, When the scheduler runs at 07:00, Then the status changes from `scheduled` to `published`, notifications go out at 07:05 (or 07:00 if "Send now" was ticked), and before 07:00 students cannot see it.
2. Given a scheduled announcement, When the teacher deletes it before 07:00, Then nothing is sent and the audit log records `announcement.deleted`.

### US-4 (P1) Mark an announcement urgent
As a teacher, I want to mark an announcement urgent so that students get it even in quiet hours and on WhatsApp if they opted in.

Acceptance scenarios:
1. Given Rawa has quiet hours 23:00 to 07:00 and WhatsApp connected, When the teacher publishes an urgent announcement "Exam moved to 11:00" at 23:30, Then Rawa gets push and WhatsApp at once (type `announcement.urgent`, critical).
2. Given the teacher already posted 3 urgent announcements in CS201 in the last 7 days, When she tries a fourth, Then the "Urgent" switch is disabled with "Limit reached: 3 urgent announcements per course per 7 days" (setting `announcements.urgent_limit_per_week`, default 3).

### US-5 (P1) Faculty and university announcements
As an org manager (dean of Engineering), I want to post to all students and staff in my faculty so that faculty-wide notices reach everyone.

Acceptance scenarios:
1. Given the College of Engineering subtree has 1,450 active course members (deduplicated users), When the dean publishes to "College of Engineering, students only", Then each of those students is notified once even if enrolled in 6 courses, and the announcement shows on their dashboard (052) under "Recent announcements" with the label "College of Engineering".
2. Given a registrar publishes a site announcement to "All students", When a staff-only user signs in, Then the announcement is not shown to them.

### US-6 (P1) Start and reply to discussions
As a student, I want to ask a question in the course discussion board and get replies so that I learn from classmates and teachers.

Acceptance scenarios:
1. Given board "Questions about the course" (mode `open`) in CS201, When student Hevi posts a thread titled "Is the lab report due Sunday or Monday?" with a 2-paragraph body and 1 PDF attachment of 1.2 MB, Then the thread appears at the top of the unpinned list, Hevi automatically follows it, and followers of the board are notified 30 minutes later.
2. Given the thread exists, When student Karwan replies to Hevi's opening post and teacher Dr. Azad replies to Karwan's reply, Then the page shows the opening post, Karwan's reply, and Dr. Azad's reply indented one level under Karwan's, with a "Replying to Karwan" reference.
3. Given a reply to a reply to a reply (depth 3), When it is shown, Then it is displayed at depth 2 with "Replying to <name>" and a link to the parent, because the interface shows at most 2 levels.
4. Given board mode `single_topic` with the teacher's topic "Introduce yourself", When a student opens the board, Then there is no "New thread" button and the student can only reply.

### US-7 (P1) Fix my post within 30 minutes
As a student, I want to edit or delete my post for 30 minutes so that I can fix mistakes before everyone is notified.

Acceptance scenarios:
1. Given Hevi posted at 14:00:00, When she edits at 14:29:59, Then the edit is saved and followers notified at 14:30:00 receive the edited text.
2. Given the same post, When she tries to edit at 14:30:01, Then the Edit button is gone and a direct request returns HTTP 403 with "The 30-minute editing time for this post has passed".
3. Given Hevi deletes her post at 14:10 and it has no replies, When the 14:30 dispatch time arrives, Then nobody is notified and the post is gone for everyone.
4. Given Hevi's post has 1 reply by Karwan, When she tries to delete it at 14:10, Then she sees "You cannot delete a post that has replies; edit it instead."
   - Moodle: `capability::validate_delete_post()` throws `couldnotdeletereplies` unless the user has `mod/forum:deleteanypost`.

### US-8 (P1) Reply privately to a student
As a teacher, I want to answer a student's post privately so that I can correct them without embarrassing them.

Acceptance scenarios:
1. Given Karwan posted a reply with a wrong solution, When assistant Shilan replies with "Reply privately" ticked, Then only Karwan, Shilan and course staff with private-reply access (teachers, assistants) can see that reply; other students see nothing (no placeholder) and the public reply count does not change.
2. Given the private reply exists, When Karwan opens it, Then there is no Reply button on it, because a private reply cannot be replied to.
3. Given the private reply was posted, When Shilan edits it, Then the "Reply privately" box is shown ticked and disabled; privacy cannot be changed after posting.
4. Given Karwan does not follow the thread, When the private reply is dispatched, Then Karwan still receives `discussion.private_reply`.

### US-9 (P1) Moderate a board
As a teacher, I want to pin, lock and hide threads and hide or remove posts so that the board stays useful and safe.

Acceptance scenarios:
1. Given 25 threads, When the teacher pins "Exam FAQ", Then it shows first for everyone, above threads with newer activity.
2. Given the teacher locks "Week 3 questions", When a student opens it, Then the reply box is replaced by "This thread is locked" and a reply request returns 403; teachers and assistants can still reply.
3. Given a student posted an offensive reply, When the teacher hides it, Then other students see "This post was hidden by a moderator", the author sees their post with a "Hidden by a moderator" banner, and staff see the full post with an "Unhide" action.
4. Given a post with 3 replies, When the teacher removes it, Then it shows "This post was removed by a moderator" in place, the 3 replies remain, and the original text is kept in `discussion_post_revisions` for the audit trail.
   - Kani differs: Moodle `forum_delete_post($post, true, ...)` deletes all child posts recursively, destroying other students' work.

### US-10 (P1) Separate groups
As a teacher of a 300-student course with 10 lab groups, I want each group to discuss only within its group so that assistants can run their own groups.

Acceptance scenarios:
1. Given board group mode `separate`, When student Hevi (group Lab A) opens the board, Then she sees only threads of Lab A plus threads posted to "All participants" by staff.
2. Given the same board, When Hevi starts a thread, Then it is assigned to Lab A automatically (or she chooses between her groups if she is in two).
3. Given a staff thread posted to "All participants", When Hevi tries to reply, Then replying is not offered, because replies would cross groups.
   - Moodle: `forum_user_can_post()` returns false for `groupid = -1` discussions in separate groups mode for users without `moodle/site:accessallgroups`.
4. Given a student in no group, When she opens a separate-groups board, Then she sees only "All participants" threads and the "New thread" button shows "You are not in a group; ask your teacher".
5. Given assistant Shilan is a member of Lab A and Lab B and `assistants_see_all_groups` is off, When she opens the board, Then she sees threads from Lab A, Lab B and "All participants" only.

### US-11 (P1) Follow, mute and see what is new
As a student, I want to follow threads I care about, mute noisy ones, and see unread counts so that I keep up without reading everything.

Acceptance scenarios:
1. Given Hevi has never opened thread T (12 posts, all created within the last 14 days), When she views the board list, Then T shows "12 new".
2. Given Hevi opens T at 15:00 and sees all 12 posts, When Karwan replies at 15:20, Then the board list shows T with "1 new" and the course page board link shows a badge `1`.
3. Given Hevi mutes T, When new replies arrive, Then she gets no notifications for T, but the unread count still updates.
4. Given board subscription mode `optional`, When Hevi presses "Follow board", Then she follows every current and future thread unless she mutes one.
5. Given a thread created 40 days ago with no new posts in the last 14 days, When a newly enrolled student views the board, Then the thread shows no "new" badge.
   - Moodle: posts older than `forum_oldpostdays` (default 14) are never counted as unread (`forum_tp_is_post_old()`, `forum_tp_mark_posts_read()` cut-off).

### US-12 (P2) Report a post
As a student, I want to report an abusive post so that a teacher can deal with it.

Acceptance scenarios:
1. Given Karwan's post, When Hevi reports it with reason "Harassment" and note "Insulting a classmate", Then a `post_reports` row is created, course teachers and assistants who can see the post receive `discussion.post_reported`, and Hevi sees "Thank you. A moderator will review this."
2. Given Hevi already has an open report on that post, When she reports it again, Then the form says "You already reported this post".
3. Given the reported post was written by teacher Dr. Azad, When the report is filed, Then it is routed to the course's other teachers and to the org managers of the course's org unit, not to Dr. Azad.
4. Given a teacher resolves a report with action "Hide post", When she confirms, Then the post is hidden, all open reports on it are closed with that resolution, and reporters get `discussion.report_resolved` (in-app).

### US-13 (P2) Search discussions
As a student, I want to search the course's discussions so that I find whether my question was already answered.

Acceptance scenarios:
1. Given CS201 boards contain a post "The deadline for lab report 3 is Sunday 23:59", When Hevi searches "lab report deadline", Then that post appears in results with the matching words highlighted and a link to the post inside its thread.
2. Given a matching private reply addressed to Karwan, When Hevi searches, Then it is not in her results; when Karwan searches, it is.
3. Given text stored as "كوردی" (Arabic kaf and yeh), When a user searches "کوردی" (Persian/Kurdish keheh and yeh), Then the post is found, because both are normalised before indexing and querying.

### US-14 (P2) Read announcements and mark them read
As a student, I want to see which announcements I have not read so that I do not miss any.

Acceptance scenarios:
1. Given 3 unread announcements in CS201, When Hevi opens the course page, Then the announcements block shows the latest 5 with the 3 unread in bold and a badge `3`; opening one marks it read.
2. Given Hevi read the `announcement.posted` notification in the bell, When she opens the course, Then that announcement is already marked read (opening the notification link marks both).

## Functional requirements

### Announcements

- FR-001 An announcement MUST have a scope: `course` (a course id), `org_unit` (an org unit id; includes its subtree) or `site`.
- FR-002 An announcement MUST have title (1 to 200 characters), body (rich text, sanitised with the 011 HTML policy, 1 to 20,000 characters of plain text), optional attachments (default at most 3 files of at most 10 MB each; site settings `announcements.max_attachments`, `announcements.max_attachment_mb`), `is_urgent`, `send_immediately`, `pinned_until` (optional) and `publish_at` (optional; null = now).
  - Moodle: announcement forums default to 1 attachment of 500 KB (`forum_announcementmaxattachments`, `forum_announcementmaxbytes` in `public/mod/forum/settings.php`); subject at most 255 characters (`post_form.php`).
- FR-003 Audiences MUST be one or more of: `everyone` (in the scope), `role` (student, teacher, assistant; for org_unit and site scopes also staff-only), `group` (course scope only), `user` (selected users, course scope only, at most 500). Multiple entries are combined with OR; the author is always excluded from notifications.
- FR-004 Audience membership MUST be evaluated twice: at dispatch time to choose notification recipients, and at read time to decide visibility in lists. A user is in a `course` audience only while an active member of the course (003).
- FR-005 States MUST follow the state machine in "Business rules". Only `published` announcements are visible to the audience. Drafts and scheduled ones are visible to their author and, for course scope, to course teachers.
- FR-006 On publish, the Action MUST dispatch `announcement.posted` (or `announcement.urgent` when `is_urgent`) through 050 with `dedupe_key = "announcement:{id}"`, delayed by `announcements.send_delay_minutes` (default 5, range 0 to 30) unless `send_immediately` is true.
  - Moodle: forum posts are mailed only after `$CFG->maxeditingtime` (default 1,800 s, `public/admin/settings/security.php`) unless "Send forum post notifications with no editing-time delay" (`mailnow`) is ticked, which requires `moodle/course:manageactivities` (`classes/post_form.php`); the cron selects posts with `created < now - maxeditingtime` or `mailnow = 1` (`classes/task/cron_task.php`).
- FR-007 Announcement notifications MUST NOT be unsubscribable: `announcement.posted` and `announcement.urgent` ship with email `forced` (050 catalogue); course mute does not apply to `announcement.urgent`.
  - Moodle: news forums are created with `forcesubscribe = forum_announcementsubscription` (default `FORUM_FORCESUBSCRIBE`) in `forum_get_course_forum()`; `subscriptions::is_subscribed()` returns true for forced forums when the user has `mod/forum:allowforcesubscribe` (students and teachers by default).
- FR-008 Urgent announcements MUST be limited to `announcements.urgent_limit_per_week` (default 3) per course per rolling 7 days; org_unit and site scopes have no limit but every urgent announcement is audited.
- FR-009 Editing after publish MUST be allowed to the author and to anyone with edit rights on that scope, MUST store the previous version in `announcement_revisions`, MUST show "Edited" with the time, and MUST NOT notify again unless "Notify again" is ticked (`announcement.updated`, low priority).
  - Moodle: the first post of a news discussion is editable without the edit window while the discussion has not started; after that, `mod/forum:editanypost` (teachers) allows editing at any time (`capability::can_edit_post()`).
- FR-010 Deleting a published announcement MUST be a soft delete (`deleted_at`, `deleted_by`) with an audit row; it disappears for the audience; notifications already sent stay in inboxes and link to "This announcement was removed".
- FR-011 Announcements MUST NOT accept replies in v1. The announcement page MAY show a link "Ask about this in discussions" to a board chosen by the teacher.
  - Moodle: `mod/forum:replynews` is granted only to teachers, so students cannot reply in news forums by default.
- FR-012 Course pages MUST show the latest `courses.announcements_shown` (default 5, range 0 to 20) published announcements visible to the user, pinned ones first (while `pinned_until > now`), then by `published_at` desc. 0 hides the block.
  - Moodle: course setting `newsitems` ("Number of announcements", `public/course/edit_form.php`), shown by the Latest announcements block.
- FR-013 Read state MUST be stored per user per announcement in `announcement_reads`. Opening the announcement page or the notification link MUST mark it read (both the announcement and the notification).
- FR-014 Teachers MUST be able to send an announcement from the Participants page to selected users (FR-003 `user` audience), replacing Moodle's bulk message.

### Discussion boards

- FR-015 A discussion board MUST be an activity of type `discussion` in a course section (010) with: title, description, mode (`open`, `single_topic`, `staff_threads`), group mode (`inherit`, `none`, `separate`, `visible`), subscription mode (`optional`, `auto`, `forced`, `disabled`), `max_attachments` (0 to 10, default 5), `max_attachment_mb` (1 to site maximum, default 10), `allow_private_replies` (default true), `lock_after_days_inactive` (null or 1 to 365, default null).
  - Moodle: six types (`news`, `general`, `single`, `eachuser`, `qanda`, `blog` in `forum.type`); defaults `forum_maxattachments = 9`, `forum_maxbytes = 512000`, `forum_subscription = FORUM_CHOOSESUBSCRIBE` (optional) in `public/mod/forum/settings.php`. Kani maps `general` to `open`, `single` to `single_topic`, and adds `staff_threads` (teachers start threads, students reply), which is how lecturers use Q and A boards in practice.
- FR-016 In mode `single_topic` the board MUST be created with one opening thread whose opening post is the board description; only replies are possible; the opening post can be edited by teachers at any time and MUST NOT be deletable.
  - Moodle: `capability::validate_delete_post()` refuses to delete the first post of a `single` forum; editing it updates the forum intro (`forum_update_post()`).
- FR-017 Starting a thread MUST be allowed to students only in mode `open`; to teachers and assistants in every mode except `single_topic`.
- FR-018 A thread MUST have a title (1 to 200 characters) and an opening post. Replies MUST NOT have titles.
  - Kani differs: Moodle stores a subject on every post (`forum_posts.subject`); replies default to "Re: ...".

### Posts, edit window and delayed notifications

- FR-019 Post body MUST be rich text (011 editor, RTL aware), 1 to 20,000 characters of plain text after sanitising; inline images count as attachments toward the post's limit.
- FR-020 The author MUST be able to edit and delete their own post while `now < created_at + edit_window` (setting `discussions.edit_window_minutes`, default 30, range 0 to 120). After that only moderators (teacher, assistant in scope) can edit or delete.
  - Moodle: `capability::can_edit_post()` allows the owner while `post->get_age() < $CFG->maxeditingtime` and the post is not `mailnow`; otherwise `mod/forum:editanypost` is needed. `maxeditingtime` default 1,800 s.
- FR-021 Each post MUST store `notify_at = created_at + edit_window`, or `created_at` when a teacher or assistant ticks "Send now". A scheduler job every minute MUST dispatch notifications for posts with `notify_at <= now()` and `notified_at IS NULL`, set `notified_at`, and skip posts deleted or hidden in the meantime.
  - Moodle: `forum_posts.mailed` and `mailnow` columns; `cron_task::get_unmailed_posts()` picks posts created between `now - maxeditingtime - 2 days` and `now - maxeditingtime`. Kani differs: notification state stays out of the post table except two timestamps, and posts are visible to readers immediately.
- FR-022 Posts MUST be visible to other readers immediately after saving (only notifications wait).
- FR-023 Deleting own post within the window MUST be refused when the post has replies (visible or private). Moderators MUST be able to remove any post: the post's body is replaced by a placeholder for readers, replies stay, and the original is kept in `discussion_post_revisions`. Removing an opening post MUST remove the whole thread (soft delete), after a confirmation that states the number of replies.
- FR-024 Every edit after the post was notified, and every moderator edit at any time, MUST store the previous body in `discussion_post_revisions` and show "Edited" (author) or "Edited by a moderator" with the time.
- FR-025 Threads MUST track `last_post_at` and `last_post_user_id`, updated only when a new visible, non-private post is created, not when a post is edited.
  - Moodle: `forum_update_post()` comments "Discussion modified time/user are intentionally not updated, to enable them to track the latest new post".
- FR-026 Posting MUST auto-follow the author to the thread (`thread_follows.state = following`) unless the author has muted it.
  - Moodle: `subscriptions::get_user_default_subscription()` subscribes the poster to the discussion when they are subscribed to the forum or have the `autosubscribe` profile preference (default on).

### Private replies

- FR-027 A private reply MUST be addressed to the author of its parent post (`private_to_user_id = parent.author_id`), MUST be creatable only by teachers and assistants and only when the board has `allow_private_replies`, and MUST NOT be creatable on a parent that is itself private.
  - Moodle: `forum_add_new_post()` sets `privatereplyto = parent->userid` when `isprivatereply` is set and `forum_user_can_reply_privately()`; throws if the parent is a private reply. Capability `mod/forum:postprivatereply` (teacher, editingteacher, manager).
- FR-028 A private reply MUST be visible only to its author, its addressee and users with "read private replies" (teachers and assistants with access to the thread's group). Other users MUST NOT see it, its placeholder, its attachments, or it in counts, search or notifications.
  - Moodle: `capability::can_view_post_shell()`; vault SQL `privatereplyto = :user OR userid = :user OR privatereplyto = 0` (`classes/local/vaults/post.php get_private_reply_sql()`); reply counts are computed per viewer with the same filter.
- FR-029 No one MUST be able to reply to a private reply, and the private flag MUST NOT change after posting.
  - Moodle: `can_reply_to_post()` and `can_reply_privately_to_post()` return false for private replies; the post form freezes `isprivatereply` when editing (`classes/post_form.php`).
- FR-030 `discussion_threads.reply_count` MUST count only visible, non-private, non-removed replies; staff views compute private counts on the fly.

### Moderation

- FR-031 Teachers and assistants (in scope) MUST be able to pin and unpin threads; lists sort pinned first.
  - Moodle: `mod/forum:pindiscussions`; `discussion_list` vault sorts `pinned DESC` before the chosen key (`get_sort_order()`).
- FR-032 Moderators MUST be able to lock and unlock threads. Locked threads accept replies only from moderators. When `lock_after_days_inactive` is set, a thread whose `last_post_at` is older than that many days MUST be treated as locked (computed, not stored), except in `single_topic` boards.
  - Moodle: `forum_discussions.timelocked`, `forum.lockdiscussionafter`; `forum_entity::is_discussion_time_locked()` returns false for `single` forums; override capability `mod/forum:canoverridediscussionlock`.
- FR-033 Moderators MUST be able to hide and unhide threads and posts. Hidden content is invisible to students except its own author (who sees a banner), excluded from search and counts for students, and generates no notifications.
  - Kani differs: Moodle has no hide action (only timed posts and delete).
- FR-034 Any participant who can see a post (except its author) MUST be able to report it with reason `spam`, `harassment`, `inappropriate`, `off_topic` or `other`, plus an optional note of at most 500 characters. A user can have at most one open report per post.
- FR-035 Reports MUST be routed to moderators of the thread's scope (teachers; assistants with access to the group) excluding the post's author; when the author is a teacher, also to org managers of the course's org unit. Moderators see a "Reports" tab with open reports, the post in context and actions: dismiss, hide post, remove post, lock thread. Resolving closes every open report on that post.
- FR-036 When `discussions.auto_hide_report_count` (default 0 = off) is greater than 0, a post reaching that number of distinct open reports MUST be hidden automatically pending review, and moderators notified.

### Groups

- FR-037 Group mode `inherit` MUST use the course's group mode (004). Thread visibility and posting rules MUST follow the table in "Business rules > Group rules". Users who can access all groups (teachers; assistants with `assistants_see_all_groups`; site_admin) are not limited.
- FR-038 When a thread starter belongs to several groups in a separate or visible board, the form MUST require choosing one; staff can choose "All participants" or any group; staff MAY tick "Post a copy to each of my groups" (one thread per group).
  - Moodle: `groupinfo` select with "All participants" (`-1`) and `posttomygroups` (`mod/forum:canposttomygroups`) in `classes/post_form.php`.

### Following and notifications

- FR-039 Effective following of a thread for a user MUST be computed as in "Business rules > Who is notified". Muting is impossible in `forced` boards.
  - Moodle: `subscriptions::is_subscribed()` checks forced subscription first (so discussion-level unsubscribe has no effect), then `forum_discussion_subs.preference` (`-1` = unsubscribed, a timestamp = subscribed), then `forum_subscriptions`.
- FR-040 On dispatch (FR-021), the post MUST notify: every effective follower who can see the post, except the author; for a private reply, only its addressee and staff followers who can read private replies. Users who started following after the post's `created_at` MUST NOT be notified for it.
  - Moodle: `cron_task::fetch_posts_for_user()` skips posts created before the user's discussion subscription time (`subscribedafter`).
- FR-041 Notifications MUST be type `discussion.post_created` or `discussion.private_reply` with `dedupe_key = "post:{id}"`; email contains the post text (sanitised, at most 2,000 characters, then "Read more"), push contains the thread title and at most 120 characters of plain text. Discussion posts are never sent by WhatsApp.

### Unread tracking

- FR-042 Read state MUST be one row per user per thread in `discussion_reads` with `last_read_at`. Opening a thread MUST set `last_read_at` to the greatest `created_at` among the posts loaded for that user (not `now()`), so posts created while the page was loading stay unread.
  - Kani differs: Moodle stores one `forum_read` row per user per post and purges old rows nightly (`forum_tp_clean_read_records()`); the table becomes one of the largest on a site.
- FR-043 A post counts as unread for user U when: U can see it; its author is not U; it is not hidden or removed; and `created_at > GREATEST(COALESCE(last_read_at, '-infinity'), now() - unread_window)` where `unread_window = discussions.unread_window_days` (default 14). Edits do not make a post unread.
  - Moodle: `forum_oldpostdays` default 14; Moodle compares `p.modified`, so an edited old post can become unread again.
- FR-044 "Mark all as read" on a board MUST upsert `discussion_reads` for every thread of the board visible to the user with `last_read_at = now()` in one statement.
- FR-045 Board lists and the course page MUST show an unread count per board and per thread, computed for all boards on the page in one query.

### Search

- FR-046 Search MUST cover thread titles and post bodies of all boards in one course that the user can see, applying group, hidden and private-reply rules in SQL, with filters: board, author, date range; ordered by relevance then newest; 20 results per page; highlights with `ts_headline`.
- FR-047 Search text MUST be normalised before indexing and querying by `KurdishTextNormalizer`: Arabic kaf `ك` to keheh `ک`; Arabic yeh `ي` and alef maksura `ى` to Farsi yeh `ی`; heh with Kurdish meanings handled by mapping `ة` to `ە` only for Kurdish locales (rule to confirm); remove tatweel and Arabic diacritics; Arabic-Indic and Extended digits to Western digits; lower-case Latin. The normalised document is stored in `search_vector` (tsvector, `simple` configuration) by the Action that saves the post.
  - Moodle: `forum_search_posts()` uses SQL `LIKE` or global search (Solr); no Kurdish normalisation.

## Business rules and calculations

### Announcement states

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> scheduled: publish with publish_at in the future
    draft --> published: publish now
    scheduled --> published: scheduler at publish_at
    scheduled --> draft: unschedule
    published --> published: edit (revision stored)
    draft --> deleted
    scheduled --> deleted
    published --> deleted: soft delete
```

- `published_at` is set when the state becomes `published`. Notifications dispatch at `published_at + send_delay` (or immediately), once (dedupe).
- `pinned_until` must be later than `publish_at` (or now); at most 3 pinned announcements per course at a time (oldest pin is released when a fourth is pinned).

### Announcement audience resolution

```text
recipients(announcement) =
  UNION over audience rows of:
    everyone + course      -> active course_members of the course
    role + course          -> active course_members with that role
    group + course         -> active course_members in course_group_members of that group,
                              plus staff who can see that group
    user + course          -> those users if still active members
    everyone + org_unit    -> distinct users with an active course_member row in any course whose org unit
                              is in the subtree (org_units.path <@ unit.path), plus staff_roles in the subtree
    role + org_unit        -> as above filtered by course role (student / teacher / assistant / staff)
    everyone + site        -> all users with status active
    role + site            -> active users who hold that role in at least one active course membership,
                              or staff_roles for staff
  MINUS the author
```

### Board group rules

| Group mode | Thread group | Student in the group sees | Student in the group can reply | Student can start threads in |
| --- | --- | --- | --- | --- |
| `none` | always null | all threads | yes | the board |
| `separate` | group G | only if member of G | only if member of G | own groups only |
| `separate` | null (All participants, staff only) | yes | no | n/a |
| `visible` | group G | yes | only if member of G | own groups only |
| `visible` | null (All participants) | yes | yes | n/a (staff only) |

Moodle: `forum_user_can_post()` (visible groups: `groupid == -1` allowed, else member; separate: `groupid == -1` refused, else member); `forum_user_can_see_group_discussion()`.

### Who is notified of a new post

```text
board_level(U, board) =
  forced    -> true
  disabled  -> false
  auto      -> NOT exists board_subscriptions(U, board, state = 'unsubscribed')
  optional  -> exists board_subscriptions(U, board, state = 'subscribed')

follows(U, thread) =
  if board.subscription = forced             -> true
  if board.subscription = disabled           -> thread_follows(U, thread).state = 'following'   (author auto-follow still works)
  if thread_follows(U, thread) exists        -> state = 'following'
  else                                       -> board_level(U, board)

notify(U, post) = follows(U, post.thread)
                  AND can_see(U, post)
                  AND U <> post.author
                  AND (follow_since(U, thread) IS NULL OR follow_since <= post.created_at)
                  AND post not hidden, not removed
private reply: notify(addressee) always; staff only if follows(...) AND can read private replies
```

`follow_since` = `thread_follows.updated_at` when state is `following`, else `board_subscriptions.updated_at` for `subscribed`; null for `auto` and `forced`.

### Post permissions over time

```mermaid
stateDiagram-v2
    [*] --> editable: created
    editable --> notified: notify_at reached (edit window ends or Send now)
    editable --> deleted: author deletes (no replies)
    editable --> removed: moderator removes
    notified --> removed: moderator removes
    editable --> hidden: moderator hides
    notified --> hidden: moderator hides
    hidden --> notified: moderator unhides (no new notification)
```

In `editable`, the author may edit or delete; in every state moderators may edit (revision stored), hide or remove.

### Unread count (per user, per board, one query)

```sql
select t.board_id, count(p.id) as unread
from discussion_threads t
join discussion_posts p on p.thread_id = t.id
left join discussion_reads r on r.thread_id = t.id and r.user_id = :u
where t.board_id = any(:board_ids)
  and t.deleted_at is null
  and p.deleted_at is null and p.hidden_at is null and p.removed_at is null
  and p.author_id <> :u
  and p.created_at > greatest(coalesce(r.last_read_at, '-infinity'), now() - make_interval(days => :window))
  and (p.private_to_user_id is null or p.private_to_user_id = :u or :can_read_private)
  and (<group visibility predicate for :u>)
group by t.board_id;
```

### Defaults and limits

| Setting | Default | Range | Moodle equivalent |
| --- | --- | --- | --- |
| `announcements.send_delay_minutes` | 5 | 0 to 30 | `maxeditingtime` 1,800 s |
| `announcements.max_attachments` / `max_attachment_mb` | 3 / 10 | 0 to 10 / 1 to 100 | 1 / 500 KB |
| `announcements.urgent_limit_per_week` | 3 per course | 0 to 20 | none |
| `courses.announcements_shown` | 5 | 0 to 20 | `newsitems` 5 |
| `discussions.edit_window_minutes` | 30 | 0 to 120 | `maxeditingtime` 1,800 s |
| `discussions.unread_window_days` | 14 | 1 to 90 | `forum_oldpostdays` 14 |
| Board `max_attachments` / `max_attachment_mb` | 5 / 10 | 0 to 10 / 1 to site max | 9 / 500 KB |
| `discussions.auto_hide_report_count` | 0 (off) | 0 to 20 | none |
| Thread list page size | 25 | fixed | `forum_manydiscussions` 100 |
| Title length | 200 | fixed | subject 255 |

All times are stored as `timestamptz` (UTC) and shown in the viewer's time zone (default `Asia/Baghdad`).

## Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Create, edit, delete course announcement | teacher; assistant (own groups audience unless `assistants_see_all_groups`) | course |
| Mark announcement urgent | teacher; org_manager; registrar; site_admin | course / org unit / site |
| Create org unit announcement | org_manager | org unit subtree |
| Create site announcement | site_admin, registrar | site |
| Read announcement | audience members; course teachers (course scope); author | per audience |
| Create, configure, delete board | teacher | course |
| Start thread | student (mode `open`); teacher, assistant (all modes except `single_topic`) | course, group rules |
| Reply | student, teacher, assistant | course, group rules, not locked (moderators exempt) |
| Reply privately; read private replies | teacher, assistant (if board allows) | course, own groups for limited assistants |
| Edit or delete own post within edit window | post author | own |
| Edit, hide, remove any post; pin, lock, hide thread | teacher, assistant | course, own groups for limited assistants |
| Report a post | any participant who can see it, except its author | course |
| View and resolve reports | teacher, assistant (scope); org_manager for reports on teachers' posts | course / org unit |
| Search discussions | course members; org_viewer (read-only) | course |
| Read boards | course members; org_manager, org_viewer of the unit | course / org unit |
| Moderate anywhere (support) | site_admin | site (audited) |

Moodle evidence: `public/mod/forum/db/access.php` grants `addnews`, `replynews`, `postprivatereply`, `readprivatereplies`, `deleteanypost`, `editanypost`, `pindiscussions`, `canoverridediscussionlock` to `teacher` (non-editing), `editingteacher` and `manager`; `startdiscussion`, `replypost`, `deleteownpost`, `createattachment` also to `student`.

## Data model

All tables live in the university's own database. No `university_id`. `attachments` (id, storage key, name, mime, size, checksum) is defined in 011.

### `announcements`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `scope` | text not null | check in (`course`, `org_unit`, `site`) |
| `course_id` | bigint FK `courses.id` ON DELETE CASCADE | required iff scope = `course` (check) |
| `org_unit_id` | bigint FK `org_units.id` ON DELETE CASCADE | required iff scope = `org_unit` (check) |
| `author_id` | bigint FK `users.id` ON DELETE RESTRICT | users are archived, not deleted |
| `title` | text not null | check `char_length(title) between 1 and 200` |
| `body_html` | text not null | sanitised |
| `body_text` | text not null | plain text for email, push, search |
| `status` | text not null default `draft` | check in (`draft`, `scheduled`, `published`) |
| `is_urgent` | boolean not null default false | |
| `send_immediately` | boolean not null default false | |
| `publish_at` | timestamptz null | |
| `published_at` | timestamptz null | check status = `published` implies not null |
| `notify_at` | timestamptz null | |
| `notified_at` | timestamptz null | |
| `pinned_until` | timestamptz null | |
| `discussion_board_id` | bigint FK `discussion_boards.activity_id` ON DELETE SET NULL | "Ask about this" link |
| `edited_at` | timestamptz null | |
| `deleted_at` | timestamptz null | |
| `deleted_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `created_at`, `updated_at` | timestamptz not null | |

Indexes: (`course_id`, `published_at` desc) where `status = 'published' AND deleted_at IS NULL`; (`org_unit_id`, `published_at` desc) where same; (`scope`, `published_at` desc) where `scope = 'site'`; (`status`, `publish_at`) where `status = 'scheduled'`; (`notify_at`) where `notified_at IS NULL AND status = 'published'`.

### `announcement_audiences`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `announcement_id` | bigint FK `announcements.id` ON DELETE CASCADE | |
| `kind` | text not null | check in (`everyone`, `role`, `group`, `user`) |
| `role` | text null | check in (`student`, `teacher`, `assistant`, `staff`); required iff kind = `role` |
| `group_id` | bigint FK `course_groups.id` ON DELETE CASCADE | required iff kind = `group` |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | required iff kind = `user` |

Unique (`announcement_id`, `kind`, `role`, `group_id`, `user_id`) NULLS NOT DISTINCT. Indexes: (`group_id`), (`user_id`).

### `announcement_attachments`

| Column | Type | Notes |
| --- | --- | --- |
| `announcement_id` | bigint FK `announcements.id` ON DELETE CASCADE | |
| `attachment_id` | bigint FK `attachments.id` ON DELETE RESTRICT | |
| `position` | smallint not null | |
| PK | (`announcement_id`, `attachment_id`) | |

### `announcement_revisions`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `announcement_id` | bigint FK ON DELETE CASCADE | |
| `title`, `body_html` | text not null | previous version |
| `edited_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `edited_at` | timestamptz not null | |

### `announcement_reads`

| Column | Type | Notes |
| --- | --- | --- |
| `announcement_id` | bigint FK ON DELETE CASCADE | |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `read_at` | timestamptz not null | |
| PK | (`user_id`, `announcement_id`) | |

### `discussion_boards`

| Column | Type | Notes |
| --- | --- | --- |
| `activity_id` | bigint PK FK `content_items.id` ON DELETE CASCADE | 1:1 with the activity (010); course comes from the activity |
| `mode` | text not null default `open` | check in (`open`, `single_topic`, `staff_threads`) |
| `group_mode` | text not null default `inherit` | check in (`inherit`, `none`, `separate`, `visible`) |
| `subscription` | text not null default `optional` | check in (`optional`, `auto`, `forced`, `disabled`) |
| `max_attachments` | smallint not null default 5 | check between 0 and 10 |
| `max_attachment_mb` | smallint not null default 10 | check between 1 and 100 |
| `allow_private_replies` | boolean not null default true | |
| `lock_after_days_inactive` | smallint null | check between 1 and 365 |

### `discussion_threads`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `board_id` | bigint FK `discussion_boards.activity_id` ON DELETE CASCADE | |
| `group_id` | bigint FK `course_groups.id` ON DELETE CASCADE | null = all participants |
| `author_id` | bigint FK `users.id` ON DELETE RESTRICT | |
| `title` | text not null | check length 1 to 200 |
| `pinned_at` | timestamptz null | |
| `pinned_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `locked_at` | timestamptz null | |
| `locked_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `hidden_at` | timestamptz null | |
| `hidden_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `reply_count` | integer not null default 0 | public replies only (FR-030), maintained by Actions |
| `last_post_at` | timestamptz not null | |
| `last_post_user_id` | bigint FK `users.id` ON DELETE SET NULL | |
| `deleted_at` | timestamptz null | |
| `deleted_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `created_at`, `updated_at` | timestamptz not null | |

Indexes: (`board_id`, (`pinned_at` IS NOT NULL) desc, `last_post_at` desc, `id` desc) where `deleted_at IS NULL` for the default list; (`board_id`, `group_id`); (`author_id`).

### `discussion_posts`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `thread_id` | bigint FK `discussion_threads.id` ON DELETE CASCADE | |
| `parent_id` | bigint FK `discussion_posts.id` ON DELETE RESTRICT | null only for the opening post |
| `is_opening` | boolean not null default false | partial unique (`thread_id`) where `is_opening` |
| `depth` | smallint not null default 0 | 0 opening, 1 reply, 2+ deeper (UI shows max 2) |
| `author_id` | bigint FK `users.id` ON DELETE RESTRICT | |
| `private_to_user_id` | bigint FK `users.id` ON DELETE RESTRICT | null = public |
| `body_html` | text not null | sanitised |
| `body_text` | text not null | plain text |
| `search_vector` | tsvector not null | built from normalised title (opening post) and body |
| `notify_at` | timestamptz not null | |
| `notified_at` | timestamptz null | |
| `edited_at` | timestamptz null | |
| `edited_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `hidden_at` | timestamptz null | |
| `hidden_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `removed_at` | timestamptz null | moderator removal: body shown as placeholder |
| `removed_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `deleted_at` | timestamptz null | author deletion within window (no replies) |
| `created_at`, `updated_at` | timestamptz not null | |

Checks: `is_opening = (parent_id IS NULL)`; `NOT (is_opening AND private_to_user_id IS NOT NULL)`. Indexes: (`thread_id`, `created_at`); (`author_id`, `created_at` desc); GIN (`search_vector`); partial (`notify_at`) where `notified_at IS NULL AND deleted_at IS NULL`; (`private_to_user_id`) where not null.

No circular FK: the thread does not point to its opening post (Moodle `forum_discussions.firstpost` vs `forum_posts.discussion`).

### `discussion_post_attachments`

| Column | Type | Notes |
| --- | --- | --- |
| `post_id` | bigint FK `discussion_posts.id` ON DELETE CASCADE | |
| `attachment_id` | bigint FK `attachments.id` ON DELETE RESTRICT | |
| `position` | smallint not null | |
| PK | (`post_id`, `attachment_id`) | |

### `discussion_post_revisions`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `post_id` | bigint FK `discussion_posts.id` ON DELETE CASCADE | |
| `body_html` | text not null | previous body |
| `reason` | text not null | check in (`author_edit`, `moderator_edit`, `moderator_removal`) |
| `edited_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `created_at` | timestamptz not null | |

### `board_subscriptions`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `board_id` | bigint FK `discussion_boards.activity_id` ON DELETE CASCADE | |
| `state` | text not null | check in (`subscribed`, `unsubscribed`) |
| `updated_at` | timestamptz not null | used as follow-since |
| PK | (`user_id`, `board_id`) | index (`board_id`, `state`) |

### `thread_follows`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `thread_id` | bigint FK `discussion_threads.id` ON DELETE CASCADE | |
| `state` | text not null | check in (`following`, `muted`) |
| `updated_at` | timestamptz not null | |
| PK | (`user_id`, `thread_id`) | index (`thread_id`, `state`) |

Kani differs: replaces Moodle's `forum_discussion_subs.preference` magic values (timestamp or `-1`).

### `discussion_reads`

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `thread_id` | bigint FK `discussion_threads.id` ON DELETE CASCADE | |
| `last_read_at` | timestamptz not null | |
| PK | (`user_id`, `thread_id`) | |

### `post_reports`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint identity PK | |
| `post_id` | bigint FK `discussion_posts.id` ON DELETE CASCADE | |
| `reporter_id` | bigint FK `users.id` ON DELETE CASCADE | |
| `reason` | text not null | check in (`spam`, `harassment`, `inappropriate`, `off_topic`, `other`) |
| `note` | text null | check length at most 500 |
| `status` | text not null default `open` | check in (`open`, `resolved`) |
| `resolution` | text null | check in (`dismissed`, `hidden`, `removed`, `locked`) |
| `resolved_by` | bigint FK `users.id` ON DELETE SET NULL | |
| `resolved_at` | timestamptz null | |
| `created_at` | timestamptz not null | |

Partial unique (`post_id`, `reporter_id`) where `status = 'open'`. Index (`status`, `created_at`) where `status = 'open'`.

```mermaid
erDiagram
    courses ||--o{ announcements : "course scope"
    org_units ||--o{ announcements : "org unit scope"
    users ||--o{ announcements : writes
    announcements ||--o{ announcement_audiences : "sent to"
    course_groups ||--o{ announcement_audiences : group
    announcements ||--o{ announcement_attachments : has
    attachments ||--o{ announcement_attachments : file
    announcements ||--o{ announcement_revisions : history
    announcements ||--o{ announcement_reads : "read by"
    activities ||--|| discussion_boards : "is a"
    discussion_boards ||--o{ discussion_threads : contains
    course_groups ||--o{ discussion_threads : "group thread"
    discussion_threads ||--o{ discussion_posts : contains
    discussion_posts ||--o{ discussion_posts : "replies to"
    discussion_posts ||--o{ discussion_post_attachments : has
    attachments ||--o{ discussion_post_attachments : file
    discussion_posts ||--o{ discussion_post_revisions : history
    discussion_posts ||--o{ post_reports : reported
    users ||--o{ board_subscriptions : subscribes
    discussion_boards ||--o{ board_subscriptions : "board level"
    users ||--o{ thread_follows : "follows or mutes"
    discussion_threads ||--o{ thread_follows : "thread level"
    users ||--o{ discussion_reads : "last read"
    discussion_threads ||--o{ discussion_reads : "read state"
```

## Events, notifications and audit

| Domain event (fired from Action) | Notification (050) | Audit log (060) |
| --- | --- | --- |
| `AnnouncementPublished` | `announcement.posted` or `announcement.urgent` to the audience at `notify_at` | Yes (scope, audience summary, urgent flag) |
| `AnnouncementScheduled` / `Unscheduled` | none | Yes |
| `AnnouncementEdited` (notify again?) | `announcement.updated` only if ticked | Yes (revision id) |
| `AnnouncementDeleted` | none | Yes |
| `DiscussionBoardCreated` / `Updated` / `Deleted` | none | Yes |
| `ThreadCreated` | via its opening post | No (activity log only: `discussion.thread_created`) |
| `PostCreated` | at `notify_at`: `discussion.post_created` / `discussion.private_reply` | No (activity log) |
| `PostEdited` (by author within window) | none | No |
| `PostEditedByModerator` | none | Yes (post id, revision id) |
| `PostDeletedByAuthor` | none | Yes |
| `PostHidden` / `Unhidden` / `Removed` | none | Yes |
| `ThreadPinned` / `Locked` / `Hidden` / `Deleted` (and reverse) | none | Yes |
| `PostReported` | `discussion.post_reported` to moderators | Yes |
| `ReportResolved` | `discussion.report_resolved` to reporters | Yes |
| `BoardSubscriptionChanged`, `ThreadFollowChanged`, `ThreadRead` | none | No |

Activity log (060) also records views: `announcement.viewed`, `discussion.thread_viewed` (throttled to one per user per thread per 5 minutes).

## Interface notes

- Course page: "Announcements" block at the top of the course (Classic: first block in the main column; Modern: a card above sections) with the latest 5, unread bold, pinned icon, "View all". Teachers see "New announcement".
- Announcement composer: title, editor, attachments, audience picker (Everyone / Groups / Roles / Selected people with search), schedule (date and time picker, Western digits), Urgent switch with the remaining weekly count, "Send now" switch, preview of recipient count ("182 people will be notified").
- Board page: thread list with pinned section, columns (title, author, replies, last post, unread badge). Phones: one card per thread. Filters: unread only, my threads, following. Sort: last activity (default), newest, most replies.
- Thread page: opening post, replies with one level of indentation; deeper replies show "Replying to <name>" with a jump link. Private replies have a lock badge "Private: only you and teachers can see this". Hidden and removed placeholders use muted text, never red.
- Edit window: a small countdown "You can edit for 24 more minutes" under the author's own new post.
- Moderation menu (kebab) on posts and threads; Reports tab with a count badge for moderators.
- RTL: Badini, Sorani, Arabic posts render `dir="auto"` per paragraph so mixed Kurdish and English text displays correctly; indentation uses `margin-inline-start`. Names and course codes in `<bdi>`.
- All dates and counts use Western digits in all 5 locales; relative times ("5 min ago") localised.
- Phone-first: composer opens full screen on phones; attachments from camera or files; drafts autosaved locally (IndexedDB) every 5 seconds so a weak connection does not lose a long post.

## Performance and Octane notes

- Board list page: at most 4 queries: board and permission context (cached per request), threads page (keyset by `pinned, last_post_at, id`, 25 rows, eager authors), unread counts for those 25 threads (one grouped query), follow states for those threads (one query).
- Thread page: at most 5 queries: thread, posts with authors and attachments (eager loaded, ordered by `created_at`), revisions flags, follow state, upsert of `discussion_reads`. Threads above 500 posts paginate by 100.
- Course page unread badges for all boards: one query (Business rules).
- Announcement fan-out uses 050 chunked jobs; org_unit and site audiences are resolved with a single `SELECT DISTINCT user_id` query streamed with `lazyById` in chunks of 500.
- Scheduler jobs (`PublishScheduledAnnouncements`, `DispatchDuePostNotifications`, `DispatchDueAnnouncementNotifications`) run every minute with `withoutOverlapping()` and process at most 1,000 rows per run.
- Search: GIN index on `search_vector`; queries restricted by `course_id` through a join on boards and activities; target p95 under 300 ms for a course with 50,000 posts.
- Caching: latest announcements per course cached in Redis for 60 seconds (`course:{id}:announcements:v{n}`), version bumped on publish, edit and delete; per-user filtering applied after cache read.
- Octane: Actions and query builders are stateless; the current user and group memberships are passed explicitly; no static caches of permissions (Moodle's `capability` manager caches per object; Kani uses request-scoped bindings).
- Discussions never use the `exam` queue.

## Edge cases

- Teacher posts an announcement to a group that is deleted before dispatch: audience row cascades; if no audience remains, the announcement stays published but notifies nobody, and the teacher sees a warning.
- Scheduled announcement whose author is unenrolled before `publish_at`: it still publishes (the university decided); author name shows as stored.
- Student removed from course: their posts stay with their name; they lose access; their follows and reads remain until purge (003).
- User archived (001): posts show the archived name; new notifications are not sent to them.
- Edit window set to 0: notifications are dispatched immediately and the author can never edit after saving (moderators still can).
- A post edited by its author at 14:29:59 and the dispatch job runs at 14:30:00: the job reads the latest committed body; the edit and dispatch are serialised by a row lock on the post (`SELECT ... FOR UPDATE SKIP LOCKED` in the dispatcher).
- Reply to a post that becomes hidden while the reply form is open: the reply is saved (parent stays as hidden placeholder for students).
- Private reply whose addressee leaves the course: the reply stays visible to staff only.
- Thread moved between groups by a teacher (edit thread group): visibility changes immediately; no notifications are re-sent.
- Two students in the same group post at the same second: ordering by (`created_at`, `id`) keeps it stable.
- Search query only stop-words or one character: return "Type at least 2 characters"; no query run.
- Very long words or URLs: wrapped with `overflow-wrap: anywhere`.
- Attachment over the limit: rejected client-side before upload and server-side with a 422 and the limit in MB (Western digits).
- Course copied to a new term (012): boards and their settings are copied without threads; announcements are not copied unless the teacher ticks "Copy announcements as drafts".
- Group mode changed from `none` to `separate` with existing threads: old threads have `group_id = null` and become "All participants" threads (students can read, not reply); the teacher is warned before saving.

## Out of scope for v1

- Ratings of posts and whole-board grading (Moodle `assessed`, `grade_forum`); later with rubrics.
- Q and A mode (post before seeing others), each-person-one-thread, blog layout.
- Timed visibility of threads (only announcements are schedulable).
- Moving threads between boards or splitting threads (Moodle `movediscussions`, `splitdiscussions`).
- Post throttling (Moodle `warnafter`, `blockafter`).
- Favourite (star) threads, word counts, participation summary report (later, 062).
- Board export (CSV, PDF) and portfolio export.
- Email digests specific to boards (050 daily digest covers it).
- Reply by email.
- @mentions and reactions.
- Replies to announcements.
- Anonymous posting.

## Moodle import mapping

Discussions and announcements come only from full course backups (`.mbz`), which are a later import (07 research). Mapping for when it ships:

| Moodle (`.mbz` `activities/forum_<id>/forum.xml`) | Kani |
| --- | --- |
| `forum.type = news` (one per course) | `announcements` (scope `course`, status `published`, `published_at = forum_posts.created`); discussion replies by teachers appended to the body as "Update" sections; student replies dropped with an import warning |
| `forum.type = general` | `discussion_boards.mode = open` |
| `forum.type = single` | `mode = single_topic` |
| `forum.type = qanda`, `eachuser`, `blog` | `mode = open` with an import warning listing the lost behaviour |
| `forum.forcesubscribe` 0, 1, 2, 3 | `subscription` `optional`, `forced`, `auto`, `disabled` |
| `forum.maxattachments`, `maxbytes` | `max_attachments` (capped at 10), `max_attachment_mb` (rounded up) |
| `forum.lockdiscussionafter` (seconds) | `lock_after_days_inactive` (rounded up to days) |
| `forum_discussions.groupid` (-1 = all) | `discussion_threads.group_id` (null) |
| `forum_discussions.pinned`, `timelocked` | `pinned_at` = import time, `locked_at` = `timelocked` |
| `forum_discussions.name` | `discussion_threads.title` (truncated to 200) |
| `forum_posts.parent = 0` | opening post; others keep the tree via `parent_id`, `depth` computed |
| `forum_posts.subject` of replies | dropped unless different from "Re: <title>", then prepended in bold |
| `forum_posts.privatereplyto` | `private_to_user_id` |
| `forum_posts.mailed = 1` | `notified_at = created` (never re-notify imported posts) |
| `forum_posts.deleted = 1` | `removed_at` |
| `forum_subscriptions` | `board_subscriptions.state = subscribed` |
| `forum_discussion_subs.preference = -1` / timestamp | `thread_follows.state = muted` / `following` |
| `forum_read` | not imported (all imported posts start read: `discussion_reads.last_read_at` = import time for enrolled users) |
| `forum_digests`, `forum_queue`, `forum_track_prefs`, ratings, `forum_grades` | not imported (warning for ratings and grades) |
| files area `mod_forum/attachment`, `mod_forum/post` | `attachments` + `discussion_post_attachments`; inline images rewritten to Kani URLs |

## Open questions

1. Should assistants be allowed to post course announcements at all? Moodle allows it by default (`addnews` for `teacher`). Current spec: yes, limited to their groups. Pilot faculty.
2. Urgent limit of 3 per course per week is a guess to protect the WhatsApp number and students' attention. Shahab.
3. Are org_unit announcements by deans expected in v1, or is site-wide enough for the pilot? Current spec includes them (P1). Pilot university.
4. Should students be able to reply to announcements (some lecturers use the Moodle news forum as a Q and A)? Current spec: no; use a linked board. Pilot teacher.
5. Kurdish text normalisation rules (FR-047), especially `ة` and `ە`, and `ه`/`ھ`: need a native-speaker linguist. Shahab.
6. Auto-hide on reports is off by default; universities may want it on for large first-year courses. Pilot university.
7. Is a participation grade for discussions (Moodle whole-forum grading) common in the pilot faculty? If yes, it moves up the "later" list. Pilot faculty.
