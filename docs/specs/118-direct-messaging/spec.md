# Direct messaging

Spec ID: 118 | Status: Draft | Version scope: later | Depends on: 001 (accounts, status, login as, locale), 002 (roles, `course_role_settings` switches, abilities), 003 (`course_members`), 004 (`course_groups`, `course_group_members`), 010 (courses, archive), 011 (files, attachments), 050 (notifications, `realtime.driver`, quiet hours), 051 (`post_reports` pattern, announcements as the official channel), 060 (audit log), 061 (site settings).

## 1. Summary

Users send private messages to each other inside Kani: one-to-one conversations (mostly a student asking a teacher or assistant a question), small group conversations created by staff, and a conversation per course group that a teacher can switch on. Who may start a conversation with whom follows the course relationships: students can message the teachers and assistants of their courses, staff can message their students and each other, and students cannot message other students unless the university and the teacher allow it in a course. Users can block, mute, star and delete conversations for themselves, report abusive messages to a moderator, and messages are deleted automatically after a retention period. Messages arrive live (WebSocket or SSE, falling back to polling) and by push, with email only when a message stays unread.

Why later: the brief's v1 has announcements and simple discussions, not chat; the research verdict for Moodle messaging is "later" because private chat brings moderation, harassment and privacy work (blocking, reports, retention) and most students already use WhatsApp or Telegram groups (features 06, section 1). 050 lists private messaging as out of scope for v1. Build it after the pilot if students and teachers ask for a way to contact each other inside Kani without sharing phone numbers, which is the main safeguarding argument for it. The cheapest useful slice is one-to-one messages between students and the staff of their courses, with blocking, reporting and retention (US-1 to US-6, US-9): about 3 weeks.

## 2. Users and roles

| Role | What they do here |
| --- | --- |
| site_admin | Turns messaging on, sets policy, retention and moderation route; moderates reports site-wide; places legal holds |
| registrar | Starts conversations with any student or staff member (for example about registration); moderates when the route says so |
| org_manager | Starts conversations with students and staff in their subtree; moderates reports about users in their subtree (default route) |
| org_viewer | Messages staff only |
| teacher | Messages students, assistants and viewers of own courses and any staff member; creates group conversations; switches course group conversations on; sets the course messaging switches |
| assistant | Messages students of own courses (own groups when limited) and staff; joins course group conversations of their groups |
| student | Messages the teachers and assistants of their active courses; replies in conversations staff started; messages other students only where allowed |
| viewer | Messages the teachers and assistants of the course; never students |
| guest | Nothing |

## 3. User stories

### US-1 (P1) Ask my teacher a question
As a student, I want to send my teacher a private message so that I can ask about my grade without posting in public.

Acceptance scenarios:
1. Given Hevi is an active student in CS201 taught by Dr. Azad, When she opens Messages > New, Then the people picker lists the teachers and assistants of her active courses grouped by course, and Dr. Azad is in the CS201 group.
2. Given she sends "Is the lab report due Sunday or Monday?", Then a direct conversation between Hevi and Dr. Azad is created (or reused if one exists), the message appears at once in her conversation, and Dr. Azad sees it live with an unread badge on Messages.
3. Given Dr. Azad has no Kani tab open, Then he gets a web push "Hevi Ahmed: Is the lab report due Sunday or Monday?" within 10 seconds; if the message is still unread after 15 minutes and his preference for `message.received` email is on, he gets one email for the conversation.
4. Given Hevi sends a message of 4,001 characters (Kurdish text, counted as characters, not bytes), Then she sees "Messages can be at most 4,000 characters".
5. Given Hevi sends 31 messages within one minute, Then the 31st is refused with "You are sending messages too fast. Try again in a minute."

### US-2 (P1) Students cannot message other students by default
As a university, I want students not to message each other through Kani unless a course needs it so that we limit harassment and spam.

Acceptance scenarios:
1. Given the site setting `messaging.student_to_student` is `course_opt_in` (default) and CS201's switch `students_can_message_each_other` is off (default), When Hevi opens the people picker, Then no students are offered, and opening `/messages/new?to=<Rawa's id>` returns "You cannot message this person".
2. Given Dr. Azad turns on `students_can_message_each_other` in CS201, Then Hevi can message active students of CS201 (and only them), subject to each student's own privacy choice.
3. Given the site setting is `never`, Then the course switch is hidden and student-to-student messaging is impossible everywhere.
4. Given Hevi and Rawa had a conversation in CS201 while the switch was on, When the switch is turned off, Then the conversation stays readable but neither can send ("Messaging between students is turned off in your shared courses").

### US-3 (P1) Teacher messages a student
As a teacher, I want to message a student privately about missing work so that I can follow up without email.

Acceptance scenarios:
1. Given I teach CS201, When I open the participants page and choose "Message" on Rawa, Then a direct conversation opens.
2. Given I message Rawa, Then she can reply even if her privacy setting is "Only staff of my courses can start conversations".
3. Given I am an assistant limited to my groups (separate groups, `assistants_see_all_groups` off), When I try to message a student outside my groups, Then I see "You cannot message this person".
4. Given Rawa's membership in CS201 ends and we share no other course, Then the conversation stays readable for both, and I can no longer send ("You no longer share a course with Rawa"); an org manager of her unit still can.

### US-4 (P1) Block someone
As a student, I want to block a person so that they cannot message me.

Acceptance scenarios:
1. Given Karwan (a student allowed to message Hevi in a course with the switch on) sends Hevi unwanted messages, When Hevi chooses "Block Karwan", Then Karwan can no longer send to their direct conversation (he sees "You cannot message this person", not that he is blocked), and Hevi gets no notifications from him.
2. Given Hevi blocks her teacher Dr. Azad, Then she sees the notice "Dr. Azad will not be able to send you messages. Course announcements, feedback and grades from your courses still reach you." and the block takes effect.
3. Given Hevi unblocks Karwan, Then he can send again if the policy allows; messages he tried to send while blocked were never stored.
4. Given Hevi blocked Karwan and both are in the course group conversation "Lab A", Then Karwan's messages in that group are collapsed for Hevi as "Message from a blocked person (show)", and Hevi is not notified of them.

### US-5 (P1) Report an abusive message
As a student, I want to report a harassing message so that someone with authority can act.

Acceptance scenarios:
1. Given Karwan sent Hevi an insulting message, When Hevi opens it and chooses Report with reason "Harassment" and note "He keeps insulting me", Then a report is created holding a copy of that message and the 10 messages before it in the conversation, moderators on the route (org managers of Karwan's home unit by default) get `message.reported`, and Hevi sees "Thank you. A moderator will review this." with an offer to block Karwan.
2. Given Hevi already has an open report on that message, When she reports it again, Then she sees "You already reported this message".
3. Given moderator Hawre opens the report, Then he sees only the copied messages in the report, not the rest of the conversation, and the reporter's and reported user's names and units.
4. Given Hawre resolves with "Remove message" and "Suspend messaging for 30 days", Then the message shows "Removed by a moderator" to every member, Karwan cannot send any message until `2027-04-14 10:00` (he sees "Your messaging is suspended until 14/04/2027"), Hevi gets `message.report_resolved`, and the action is audited.
5. Given the reported user is a teacher, Then the report also goes to the org managers of the teacher's home unit, never to the teacher.

### US-6 (P1) Messages are deleted after the retention period
As a site admin, I want old messages deleted automatically so that we do not keep private conversations forever.

Acceptance scenarios:
1. Given `messaging.retention_months = 24` and today is `2027-03-01`, When the monthly retention job runs, Then every message created before `2025-03-01` is deleted, except messages in conversations under legal hold.
2. Given a conversation has a legal hold placed by a site admin with reason "Disciplinary case 2027/14", Then its messages are kept until the hold is removed, and the hold is audited.
3. Given an open report, Then its copied messages are kept until 12 months after the report is resolved (setting `messaging.report_retention_months`, default 12), even if the original messages are deleted.

### US-7 (P2) Group conversation for a course group
As a teacher, I want a chat for my lab group so that I can coordinate with those 25 students without WhatsApp.

Acceptance scenarios:
1. Given CS201 group "Lab A" with 25 students and assistant Sara, When I turn on "Group conversation" for Lab A, Then a conversation named "CS201 Lab A" exists with the 25 students, Sara and the course teachers as members.
2. Given a student is added to Lab A, Then they join the conversation at once and see messages from that moment on; given a student is removed from Lab A, Then they leave it and lose access.
3. Given a student wants to leave, Then "Leave" is not offered for course group conversations; "Mute" is.
4. Given I turn the group conversation off, Then it becomes read-only for everyone; turning it on again makes it writable.
5. Given CS201 is archived, Then the conversation is read-only.
6. Given the student-to-student switch is off, Then students can still post in course group conversations (they are moderated by the teacher, who is always a member).

### US-8 (P2) Staff group conversations
As a head of department, I want a group conversation with the 8 lecturers of my department so that we coordinate exam invigilation.

Acceptance scenarios:
1. Given I am org_manager of Computer Science, When I create group conversation "CS exam committee" with 8 staff members, Then it is created with me as admin.
2. Given I try to add 51 members, Then I see "A group conversation can have at most 50 members".
3. Given I try to add a student who is not in a course I teach or my subtree, Then they are not offered.
4. Given I rename the conversation or add a member, Then a system line "Hawre added Dr. Shilan" appears.

### US-9 (P1) Manage my conversations
As a user, I want to star, mute, search and delete conversations so that my inbox stays usable.

Acceptance scenarios:
1. Given I star the conversation with Dr. Azad, Then it appears under "Starred" at the top.
2. Given I mute "CS201 Lab A" for 8 hours, Then I get no push or email for it until then, and its unread count still shows in the list but not in the Messages badge.
3. Given I choose "Delete conversation for me", Then its messages disappear from my view; the other member still sees them; a new message from them reopens the conversation for me showing only messages after my deletion.
4. Given I search "lab report", Then I see matching messages from my conversations only, newest first, with the words highlighted.
5. Given I sent a message 10 minutes ago, When I choose "Delete for everyone", Then it shows "Message deleted" to all members; after 15 minutes the option is gone and only "Delete for me" remains.
6. Given I edit my message within 15 minutes, Then it shows "edited"; later edits are not allowed.

### US-10 (P2) My messaging privacy
As a student, I want to choose who can start conversations with me so that I control contact.

Acceptance scenarios:
1. Given my setting "Who can start a conversation with me" is "People in my courses" (default), Then staff and (where allowed) students of my courses can start one.
2. Given I change it to "Only staff of my courses", Then students cannot start conversations with me even where the course switch is on; existing conversations with students become read-only for them.
3. Given I am a teacher, Then the options are "My students and staff" (default) and "Staff only"; when I choose "Staff only", students of my courses see "Dr. Azad does not accept new messages from students. Use the course discussions or office hours." and the course switch `students_can_message_staff` shows as overridden for me.

### US-11 (P2) Attachments
As a student, I want to attach a photo of my handwritten answer so that my teacher can see the problem.

Acceptance scenarios:
1. Given I attach a 2.4 MB JPEG and send, Then the image appears as a thumbnail in the conversation and opens full size on tap.
2. Given I attach an 11 MB PDF, Then I see "Each file can be at most 10 MB".
3. Given I attach a `.exe` file, Then I see "This file type is not allowed".

### US-12 (P3) Contacts and notes to self
As a user, I want to save people I message often and keep private notes so that I find them quickly.

Acceptance scenarios:
1. Given I add Dr. Azad to my contacts, Then he appears under Contacts in the people picker; adding a contact does not change who may message whom.
2. Given I open "Notes to self", Then I can write messages only I can see.

## 4. Functional requirements

### 4.1 Settings

- FR-001 Messaging MUST be off by default (`messaging.enabled`). When off, message screens return 404, the Messages icon is hidden, and stored messages are kept and still deleted by retention.
  - Moodle: `$CFG->messaging` (default on); `api::message_search_users()`, `can_create_contact()` and external functions throw `disabled` when off.
- FR-002 Site settings MUST include: `messaging.student_to_student` (`never`, `course_opt_in` default, `always_in_shared_course`), `messaging.retention_months` (default 24, range 3 to 120), `messaging.report_retention_months` (default 12), `messaging.moderation_route` (`org_unit_managers` default, `site_admins`), `messaging.edit_window_minutes` (default 15, range 0 to 60), `messaging.email_delay_minutes` (default 15), `messaging.max_group_members` (default 50, max 200), `messaging.attachments_enabled` (default true).
  - Moodle: `messagingallusers` (default off), `messagingdefaultpressenter`, `messagingallowemailoverride`, and notification cleanup delays only (`public/admin/settings/messaging.php`); no message retention setting exists.
- FR-003 Each course MUST have two new switches in `course_role_settings` (002): `students_can_message_each_other` (default false, visible only when the site setting is `course_opt_in`) and `students_can_message_staff` (default true).

### 4.2 Who may message whom

- FR-004 Starting a direct conversation and sending a direct message MUST be allowed only when the pair passes the policy in section 5.1, evaluated at send time, plus: the sender's account and the recipient's account are active, the sender's messaging is not suspended, and the recipient has not blocked the sender.
  - Moodle: `api::can_send_message_to_conversation()` re-evaluates `can_contact_user()` on every individual message; it also returns false when the other user is no longer a real user.
- FR-005 By default students MUST NOT be able to message other students. Student-to-student messaging MUST require `messaging.student_to_student` = `always_in_shared_course`, or `course_opt_in` with `students_can_message_each_other` on in at least one active course both students belong to.
  - Kani differs: Moodle's default privacy is "My contacts and anyone in my courses" (`MESSAGE_PRIVACY_COURSEMEMBER`, `get_user_privacy_messaging_preference()`), so every student can message every other student of their courses unless a student changes their own preference.
- FR-006 A student MUST be able to reply in a direct conversation started by a staff member while both accounts are active, even when the policy would not let the student start it, unless the staff member blocked the student.
- FR-007 Holding a staff role MUST NOT bypass blocking or the recipient's privacy choice for starting conversations; registrar, org_manager and site_admin MAY start conversations with students in their scope (section 5.1) regardless of course membership.
  - Kani differs: Moodle's `moodle/site:messageanyuser` (teacher, editingteacher, manager) bypasses privacy and blocking entirely (`can_contact_user()` returns true first), and `moodle/site:readallmessages` holders bypass everything in `can_send_message()`.
- FR-008 A user's own privacy choice MUST restrict who may start a conversation with them: students choose `my_courses` (default) or `staff_only`; staff choose `students_and_staff` (default) or `staff_only`. It MUST NOT widen the policy.
  - Moodle: preference `message_blocknoncontacts` with `MESSAGE_PRIVACY_COURSEMEMBER` 0, `ONLYCONTACTS` 1, `SITE` 2 (site option only when `messagingallusers` is on).
- FR-009 The people picker MUST list only people the user may start a conversation with, grouped by course (and "Staff" for staff), searchable by name and, for staff only, student number; it MUST NOT reveal that someone exists outside these lists.
  - Moodle: `api::message_search_users()` returns contacts and non-contacts in shared courses and, with `messagingallusers`, site users.
- FR-010 Viewers (external examiners) MUST NOT message students or be messaged by students.

### 4.3 Conversations

- FR-011 Conversation types MUST be `direct` (exactly 2 members, unique per pair), `group` (3 to `messaging.max_group_members` members, created by staff, named), `course_group` (linked to one course group, created when the teacher switches it on) and `self` (1 member, P3).
  - Moodle: `MESSAGE_CONVERSATION_TYPE_INDIVIDUAL` 1, `GROUP` 2, `SELF` 3 (`api::create_conversation()`); individual and self conversations are unique by `convhash = sha1(sorted ids)`; group conversations are created only for course groups with `enablemessaging` (`group/lib.php`, `moodle/course:creategroupconversations`).
- FR-012 A direct conversation MUST be created lazily with the first message, never empty, and MUST be reused for the same pair (unique key on the ordered pair).
- FR-013 Only staff (teacher, assistant, org_manager, registrar, site_admin, org_viewer) MAY create `group` conversations, and only with people each of them may message under FR-004. The creator is admin; admins may rename, add and remove members and transfer admin; members may leave; the last admin leaving transfers admin to the longest-standing staff member.
  - Kani differs: Moodle has no user-created group conversations.
- FR-014 A `course_group` conversation MUST be switched on or off by holders of `groups.manage` for that course; its members MUST be the group's active members plus the course's active teachers. Membership MUST follow group membership changes in the same transaction as the 004 Action (add on join, remove on leave). Students MUST NOT leave it; they MAY mute it.
  - Moodle: `groups_add_member()` and `groups_remove_member()` call `add_members_to_conversation()` and `remove_members_from_conversation()`; `enable_conversation()`/`disable_conversation()` keep the conversation and its messages.
- FR-015 A member removed from a group or course group conversation MUST lose read access; a member who leaves voluntarily MUST also lose access. A new member MUST see only messages sent after they joined.
  - Moodle: removed members lose the conversation; new members see the whole history.
- FR-016 Course group conversations of an archived course and switched-off course group conversations MUST be read-only.
- FR-017 In `group` and `course_group` conversations blocking MUST NOT stop sending, but the blocker MUST see the blocked person's messages collapsed and MUST NOT be notified of them.
  - Moodle: `can_send_message_to_conversation()` skips privacy and blocking checks for group conversations entirely.

### 4.4 Messages

- FR-018 A message MUST be plain text of 1 to 4,000 Unicode characters (grapheme clusters counted with `mb_strlen` after NFC normalisation), trimmed, stored as written; URLs (`http`, `https`) are linked on display; no HTML or Markdown is rendered.
  - Moodle: `MESSAGE_MAX_LENGTH = 4096` checked with `strlen()` (bytes) in `core_message_external::send_instant_messages()` and `send_messages_to_conversation()`, so Arabic-script text (2 bytes per letter) gets about 2,048 letters; messages may be stored as HTML (`FORMAT_HTML`).
- FR-019 A message MAY have up to 5 attachments (P2), each at most 10 MB, of allowed types (images, PDF, Office documents, plain text, audio `m4a`/`ogg`/`mp3` for voice notes), stored through 011 with virus scanning when configured; images get thumbnails.
- FR-020 Sending MUST be rate limited per user: 30 messages per minute, 500 per day; and new direct conversations per student: 20 per day. Over the limit the server MUST return HTTP 429 with a localised message.
  - Kani differs: Moodle has no message rate limit (`moodle/site:sendmessage` is only flagged `RISK_SPAM`).
- FR-021 The author MAY edit a message within `messaging.edit_window_minutes`; edited messages MUST show "edited"; the previous text MUST be kept in `message_edits` only while a report on that message is open or until retention.
- FR-022 The author MAY "Delete for everyone" within the edit window: the body is erased (set to null) and members see "Message deleted". After the window only "Delete for me" is allowed. Moderators MAY remove any reported message ("Removed by a moderator").
  - Moodle: "delete for everyone" needs `moodle/site:deleteanymessage` (manager) (`can_delete_message_for_all_users()`), and `delete_message_for_all_users()` only inserts a per-member "deleted" flag; the text stays in `messages.fullmessage`.
- FR-023 "Delete for me" on a message MUST hide it for that user only; "Delete conversation for me" MUST hide all current messages with one pointer per member (not one row per message) and reopen the conversation when a new message arrives.
  - Moodle: `delete_conversation_by_id()` inserts one `message_user_actions` row per message for the user.
- FR-024 System lines (member added, removed, left, renamed, conversation switched off) MUST be stored as messages of kind `system` with a structured payload and rendered in the viewer's locale.

### 4.5 Read state, live delivery and notifications

- FR-025 Each member MUST have a `last_read_message_id`; opening a conversation MUST move it to the newest visible message in one statement. Unread count per conversation = visible messages from others with id greater than the pointer.
  - Moodle: one `message_user_actions` row per message per user for "read" (`MESSAGE_ACTION_READ`), and `mark_all_messages_as_read()` inserts rows one by one.
- FR-026 Direct conversations MAY show "Seen" with time to the sender when the recipient's `show_read_receipts` is on (default on; P2). Group conversations MUST NOT show per-member read receipts.
- FR-027 New messages MUST be pushed live to members' open tabs through 050's `realtime.driver` (Reverb, Mercure or polling every 10 seconds while the conversation is open and 60 seconds otherwise).
  - Moodle: the message drawer polls between 10 seconds and 2 minutes (`MESSAGE_DEFAULT_MIN_POLL_IN_SECONDS`, `MESSAGE_DEFAULT_MAX_POLL_IN_SECONDS`).
- FR-028 Each new message MUST raise notification type `message.received` for every other member who is not muted, has not blocked the sender and is not currently viewing the conversation: web push immediately (respecting 050 quiet hours); email only if the message is still unread after `messaging.email_delay_minutes`, at most one email per conversation per hour, with the text of up to 5 unread messages. This type MUST NOT create a bell (inbox) row; the Messages badge is its in-app channel.
  - Moodle: provider `instantmessage` (popup and email on by default); individual messages are emailed immediately and group messages queued for a digest (`message_output_email::send_message()` with `message_email_messages`).
- FR-029 WhatsApp MUST be disallowed for `message.received` (050 capacity and ban risk).
- FR-030 The Messages badge MUST show the number of conversations with unread messages (muted conversations excluded), capped at "99+".
  - Moodle: `api::count_unread_conversations()` and `get_unread_conversation_counts()`.

### 4.6 Blocking, contacts, muting, starring

- FR-031 Any user MAY block any other user, including staff of their courses (FR-007). Blocking MUST be silent to the blocked user (they see "You cannot message this person"). A user MAY have at most 500 blocks.
  - Kani differs: Moodle's `core_message_external::block_user()` returns success without storing anything when the target can message the blocker anyway (`can_send_message(..., true)` true for teachers with `messageanyuser`), so blocking a teacher silently does nothing.
- FR-032 Contacts (P3) MUST be a personal saved list with no effect on permissions and no request flow.
  - Kani differs: Moodle contacts need a request and acceptance (`create_contact_request()`, `confirm_contact_request()`, notification `messagecontactrequests`) and grant messaging when privacy is "contacts only".
- FR-033 Mute MUST take a duration (1 hour, 8 hours, 1 week, until unmuted); star MUST be per member.
  - Moodle: mute is `message_conversation_actions` action 1 (no duration); star uses `core_favourites`.

### 4.7 Reports and moderation

- FR-034 Any member MAY report a message from another member with reason `harassment`, `spam`, `inappropriate`, `threat`, `other` and an optional note (at most 500 characters). The report MUST store a frozen copy of the reported message and up to 10 preceding visible messages of the conversation (sender ids, display names at the time, text, times, attachment file references), so moderators never browse the conversation itself. A reporter MAY have one open report per message.
  - Kani differs: Moodle core messaging has no reporting at all; managers with `moodle/site:readallmessages` can read any conversation instead.
- FR-035 Reports MUST be routed by `messaging.moderation_route`: `org_unit_managers` sends `message.reported` to org managers of the reported user's home unit (and its parent unit if none), never to the reported user; `site_admins` sends to site admins. Site admins MUST always see every report.
- FR-036 Moderator actions MUST be: dismiss; remove the message for everyone; warn the user (sends `message.moderation_warning` with the moderator's text); suspend the user's messaging for 1 to 365 days or until lifted; escalate to site admins. Resolving MUST close every open report on that message and notify reporters with `message.report_resolved` (outcome category only, no details about sanctions).
- FR-037 A suspended user MUST NOT send messages in any conversation (reading stays possible); they MUST see the end date. Suspension MUST be lifted automatically at the end date.
- FR-038 Optional automatic hiding: when `messaging.auto_hide_report_count` (default 0 = off) distinct users report the same message, it MUST be hidden pending review.
  - Same mechanism as 051 FR-036 for discussion posts.

### 4.8 Privacy, access and retention

- FR-039 No role, site_admin included, MAY browse other users' conversations in the interface. Moderators see only report copies (FR-034). A site admin MAY run a legal export of a named conversation only with a reason and a second site admin's approval within 72 hours (P3); both steps MUST be audited with long retention.
  - Kani differs: Moodle's `moodle/site:readallmessages` (manager; editingteacher at system level) lets holders read all messages.
- FR-040 During login as (001), conversation lists MUST show only conversation names and counts, never message text, and sending MUST be refused.
- FR-041 A monthly job MUST delete messages older than `messaging.retention_months` (by message creation time) except in conversations under legal hold, together with their edits, hides and attachments (files deleted through 011). Conversations with no remaining messages MUST be deleted, except course group conversations that are switched on.
  - Kani differs: Moodle never deletes messages; `messaging_cleanup_task` deletes only notifications (`messagingdeleteallnotificationsdelay`, `messagingdeletereadnotificationsdelay`).
- FR-042 Report copies MUST be deleted `messaging.report_retention_months` after the report is resolved.
- FR-043 When an account is archived (001), its messages MUST stay for the other members (shown with the archived display name) until retention; when an account is anonymised (001 erasure), its messages MUST be shown as from "Former user" and its message bodies MUST be erased if the erasure request asks for content removal.
- FR-044 Legal holds MUST be placed and lifted only by site admins with a reason (at least 10 characters) and MUST be audited.

### 4.9 Search

- FR-045 Search (P2) MUST cover only messages visible to the searcher, use a PostgreSQL `pg_trgm` index on the body (works for Arabic script and Latin Kurmanji without a stemmer), and return at most 50 results per page, newest first.
  - Moodle: `api::search_messages()` runs `LIKE` over all of the user's messages, limited by `MESSAGE_SEARCH_MAX_RESULTS = 200`.

## 5. Business rules and calculations

### 5.1 Start policy (who may start a direct conversation with whom)

A = allowed; C = allowed when they share an active course in which the condition holds; N = not allowed. Rows are senders, columns recipients. Then the recipient's privacy choice (FR-008) and blocks apply.

| Sender \ Recipient | Student | Teacher or assistant | Org manager, registrar, site admin, org viewer | Viewer |
| --- | --- | --- | --- | --- |
| Student | C: `students_can_message_each_other` on (or site `always_in_shared_course`); never when site `never` | C: recipient is teacher or assistant there and `students_can_message_staff` on | N (they may start; the student replies, FR-006) | N |
| Teacher | C: recipient is a student there | A | A | C: viewer of the course |
| Assistant | C: recipient is a student there and in the assistant's groups when G-limited (002 FR-033) | A | A | C: viewer of the course |
| Org manager | A when the student's home unit or a course they take is in the subtree | A | A | N |
| Registrar, site_admin | A | A | A | A |
| Org viewer | N | A | A | N |
| Viewer | N | C: teacher or assistant of the course | N | N |

"Staff" for A rules = an active account with any staff role (002 `staff_roles`) or an active teacher or assistant membership in any course.

```
can_send(sender, conversation):
  if not messaging.enabled or sender suspended or sender not active: false
  if conversation.type in (group, course_group): sender is member and conversation writable
  if conversation.type = self: sender is the member
  other = the other member
  if other not active or other.blocked(sender): false
  if start_policy(sender, other) and privacy(other) allows sender: true
  if conversation.started_by = other and other is staff and sender is student: true   # FR-006
  if conversation.started_by = other and start_policy(other, sender): true            # replying keeps working while the starter is still allowed
  false
```

### 5.2 Edit and delete window

`can_edit_or_unsend = (now - message.created_at) < edit_window_minutes AND message.sender_id = user AND message.deleted_at IS NULL`. Default 15 minutes; example: sent `10:00:00`, editable until `10:14:59`.

### 5.3 Email delay

At send time a delayed job is scheduled for `created_at + email_delay_minutes`. It sends one email per recipient and conversation when: the message is still unread by that recipient (`last_read_message_id < message.id`), no email for that conversation was sent to them in the last 60 minutes, and their 050 preference for `message.received` email is on. It includes up to 5 newest unread messages.

### 5.4 Retention

Cutoff = first day of the current month minus `retention_months`. Example: retention 24, run on `2027-03-01`: delete messages with `created_at < 2025-03-01`. Messages are partitioned by month; a partition entirely before the cutoff is dropped after copying rows of held conversations into `messages_held`. Moodle comparison: no deletion at all.

### 5.5 Report status

```mermaid
stateDiagram-v2
    [*] --> open
    open --> resolved: dismiss, remove, warn, suspend
    open --> escalated: escalate to site admins
    escalated --> resolved: site admin acts
    resolved --> [*]: deleted after report retention
```

### 5.6 Limits and defaults

| Item | Value |
| --- | --- |
| Message length | 4,000 characters |
| Attachments | 5 per message, 10 MB each |
| Group members | 50 (setting, max 200) |
| Send rate | 30 per minute, 500 per day per user |
| New direct conversations per student | 20 per day |
| Blocks per user | 500 |
| Edit and unsend window | 15 minutes (setting 0 to 60) |
| Email delay | 15 minutes; max 1 email per conversation per hour |
| Report context | reported message + 10 previous |
| Retention | 24 months (setting 3 to 120) |
| Report copy retention | 12 months after resolution |

## 6. Permissions

New abilities added to 002's `Ability` enum: `messages.use`, `messages.create_group`, `messages.manage_course_conversations`, `messages.moderate`, `messages.configure`, `messages.legal_hold`. Who may message whom is the policy in section 5.1, not an ability. 002's existing `messages.send_to_course` (bulk notification to participants) is unchanged and stays in 051/050.

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Turn messaging on, set policy, retention, route | site_admin | site |
| Use messaging (send under the policy, block, mute, star, delete for me, report) | every signed-in active account | own |
| Create staff group conversations | teacher, assistant, org_manager, org_viewer, registrar, site_admin | own |
| Switch course group conversations on or off | teacher; site_admin | course |
| Set the course messaging switches | holders of `course.manage_permissions` (teacher, site_admin) | course |
| Moderate reports | org_manager (reported user's home unit subtree, when route is `org_unit_managers`); site_admin (all) | org unit / site |
| Place or lift legal holds; legal export (P3) | site_admin (export needs a second site_admin) | site |

Moodle: `moodle/site:sendmessage` (user, manager), `moodle/site:messageanyuser` (teacher, editingteacher, manager), `moodle/site:readallmessages` (manager, editingteacher; `RISK_PERSONAL`), `moodle/site:deleteanymessage` (manager), `moodle/site:deleteownmessage` (user), `moodle/site:manageallmessaging`, `moodle/course:creategroupconversations`, `moodle/course:bulkmessaging` (`public/lib/db/access.php`).

## 7. Data model

All tables in the university's own database. No `university_id`.

### 7.1 `conversations`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| type | text NOT NULL | CHECK in (`direct`, `group`, `course_group`, `self`) |
| direct_key | text NULL | `{min_user_id}:{max_user_id}` for `direct`, `{user_id}` for `self`; UNIQUE; CHECK `(type IN ('direct','self')) = (direct_key IS NOT NULL)` |
| title | text NULL | CHECK `char_length(title) <= 100`; required for `group` (CHECK `type <> 'group' OR title IS NOT NULL`) |
| course_id | bigint NULL | for `course_group`; composite FK (`group_id`, `course_id`) → `course_groups(id, course_id)` ON DELETE CASCADE |
| group_id | bigint NULL | UNIQUE where not null; CHECK `(type = 'course_group') = (group_id IS NOT NULL AND course_id IS NOT NULL)` |
| is_enabled | boolean NOT NULL DEFAULT true | false = switched off, read-only |
| started_by | bigint NULL FK `users(id)` ON DELETE SET NULL | used by FR-006 |
| legal_hold_at | timestamptz NULL | |
| legal_hold_reason | text NULL | CHECK `(legal_hold_at IS NULL) = (legal_hold_reason IS NULL)` |
| legal_hold_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| last_message_id | bigint NULL | no FK (partitioned target, retention) |
| last_message_at | timestamptz NULL | index for list ordering via members |
| created_at, updated_at | timestamptz NOT NULL | |

Kani differs from Moodle `message_conversations`: real FK to the group instead of `component` + `itemtype` + `itemid` + `contextid`; readable pair key instead of `sha1` hash.

### 7.2 `conversation_members`

| Column | Type | Rules |
| --- | --- | --- |
| conversation_id | bigint NOT NULL FK `conversations(id)` ON DELETE CASCADE | |
| user_id | bigint NOT NULL FK `users(id)` ON DELETE RESTRICT | users are archived, not deleted |
| role | text NOT NULL DEFAULT 'member' | CHECK in (`member`, `admin`) |
| joined_at | timestamptz NOT NULL | messages before this are not visible (FR-015) |
| first_visible_message_id | bigint NOT NULL DEFAULT 0 | set at join and by "delete conversation for me" |
| last_read_message_id | bigint NOT NULL DEFAULT 0 | |
| last_read_at | timestamptz NULL | |
| muted_until | timestamptz NULL | `infinity` = until unmuted |
| starred_at | timestamptz NULL | |
| last_email_at | timestamptz NULL | for the 1-per-hour email rule |
| PK | (`conversation_id`, `user_id`) | index (`user_id`) INCLUDE (`conversation_id`, `starred_at`, `muted_until`) |

Removed and departed members are deleted from this table (they lose access); the system line records it.

### 7.3 `messages` (partitioned by month on `created_at`)

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint NOT NULL | from a sequence; PK (`id`, `created_at`) |
| conversation_id | bigint NOT NULL FK `conversations(id)` ON DELETE CASCADE | |
| sender_id | bigint NULL FK `users(id)` ON DELETE SET NULL | null for system lines |
| kind | text NOT NULL DEFAULT 'text' | CHECK in (`text`, `system`) |
| body | text NULL | CHECK `body IS NULL OR char_length(body) BETWEEN 1 AND 4000`; null when deleted for everyone or removed |
| system_payload | jsonb NULL | CHECK `(kind = 'system') = (system_payload IS NOT NULL)`; JSONB because each system line type has different small fields (`{"type":"member_added","actor":12,"user":34}`) |
| edited_at | timestamptz NULL | |
| deleted_at | timestamptz NULL | |
| deleted_reason | text NULL | CHECK in (`author`, `moderator`, `auto_hidden`); CHECK `(deleted_at IS NULL) = (deleted_reason IS NULL)` |
| has_attachments | boolean NOT NULL DEFAULT false | |
| created_at | timestamptz NOT NULL DEFAULT now() | partition key |

Indexes per partition: (`conversation_id`, `id` DESC); GIN `body gin_trgm_ops` WHERE `body IS NOT NULL` (P2 search). Partitions created 3 months ahead by a scheduled job. Moodle stores `subject`, `fullmessage`, `fullmessagehtml`, `smallmessage`, `fullmessageformat`, `fullmessagetrust` and `customdata` per message (`messages` table); Kani stores one plain-text body.

`messages_held`: same columns, not partitioned, PK (`id`); receives rows of held conversations before a partition drop.

### 7.4 `message_edits`, `message_user_hides`, `message_attachments`

`message_edits`: message_id bigint NOT NULL, message_created_at timestamptz NOT NULL, composite FK → `messages(id, created_at)` ON DELETE CASCADE; previous_body text NOT NULL; edited_at timestamptz NOT NULL. Rows deleted when no open report references the message (nightly) or with the message.

`message_user_hides` ("delete for me" of single messages): user_id FK `users(id)` ON DELETE CASCADE; message_id bigint; message_created_at timestamptz; composite FK → `messages` ON DELETE CASCADE; PK (`user_id`, `message_id`).

`message_attachments`: message_id, message_created_at (composite FK ON DELETE CASCADE); file_id uuid NOT NULL FK `files(id)` ON DELETE RESTRICT (the retention Action deletes the file through 011); position smallint NOT NULL CHECK `BETWEEN 1 AND 5`; PK (`message_id`, `position`).

### 7.5 `user_blocks`, `user_contacts`, `user_messaging_settings`

`user_blocks`: blocker_id FK `users(id)` ON DELETE CASCADE; blocked_id FK `users(id)` ON DELETE CASCADE; created_at; PK (`blocker_id`, `blocked_id`); CHECK `blocker_id <> blocked_id`; index (`blocked_id`).

`user_contacts` (P3): user_id, contact_id (both FK ON DELETE CASCADE), created_at; PK pair; CHECK not equal.

`user_messaging_settings`:

| Column | Type | Rules |
| --- | --- | --- |
| user_id | bigint PK FK `users(id)` ON DELETE CASCADE | |
| accept_from | text NOT NULL DEFAULT 'default' | CHECK in (`default`, `staff_only`); `default` = `my_courses` for students, `students_and_staff` for staff |
| enter_to_send | boolean NOT NULL DEFAULT true | Moodle `messagingdefaultpressenter` |
| show_read_receipts | boolean NOT NULL DEFAULT true | |
| suspended_until | timestamptz NULL | `infinity` = until lifted |
| suspended_reason | text NULL | |
| suspended_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| updated_at | timestamptz NOT NULL | |

### 7.6 `message_reports`

| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | |
| conversation_id | bigint NULL FK `conversations(id)` ON DELETE SET NULL | |
| message_id | bigint NOT NULL | no FK (the message may be deleted by retention while the report is kept) |
| reporter_id | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| reported_user_id | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| reason | text NOT NULL | CHECK in (`harassment`, `spam`, `inappropriate`, `threat`, `other`) |
| note | text NULL | CHECK length at most 500 |
| snapshot | jsonb NOT NULL | frozen copy of up to 11 messages: `[{"id":..,"sender_id":..,"sender_name":"..","body":"..","created_at":"..","attachments":["file uuid"]}]`; JSONB because it is immutable evidence read whole |
| status | text NOT NULL DEFAULT 'open' | CHECK in (`open`, `escalated`, `resolved`) |
| resolution | text NULL | CHECK in (`dismissed`, `message_removed`, `user_warned`, `messaging_suspended`); CHECK `(status = 'resolved') = (resolution IS NOT NULL)` |
| moderator_note | text NULL | internal |
| resolved_by | bigint NULL FK `users(id)` ON DELETE SET NULL | |
| resolved_at | timestamptz NULL | |
| created_at | timestamptz NOT NULL | |

Partial UNIQUE (`message_id`, `reporter_id`) WHERE `status <> 'resolved'`; index (`status`, `created_at`) WHERE `status <> 'resolved'`; index (`reported_user_id`, `created_at`) for repeat-offender view. Attachments referenced by an open report are protected from deletion until the report copy expires.

### 7.7 Columns this spec adds to other specs' tables

| Table (owner) | Columns |
| --- | --- |
| `course_role_settings` (002) | `students_can_message_each_other` boolean NOT NULL DEFAULT false; `students_can_message_staff` boolean NOT NULL DEFAULT true |
| `course_groups` (004) | `conversation_enabled` boolean NOT NULL DEFAULT false (mirror for the group settings form; the source of truth is `conversations.is_enabled`) |

### 7.8 Diagram

```mermaid
erDiagram
    conversations ||--o{ conversation_members : has
    users ||--o{ conversation_members : "member of"
    conversations ||--o{ messages : contains
    users ||--o{ messages : sends
    messages ||--o{ message_edits : "earlier text"
    messages ||--o{ message_user_hides : "hidden for"
    messages ||--o{ message_attachments : files
    files ||--o{ message_attachments : stored
    course_groups ||--o| conversations : "course group chat"
    users ||--o{ user_blocks : blocks
    users ||--o{ user_contacts : saves
    users ||--o| user_messaging_settings : has
    conversations ||--o{ message_reports : reported_in
    users ||--o{ message_reports : reports
```

### 7.9 Code shape

| Piece | Names |
| --- | --- |
| Actions | `SendMessage`, `EditMessage`, `UnsendMessage`, `HideMessageForMe`, `ClearConversationForMe`, `MarkConversationRead`, `CreateGroupConversation`, `AddConversationMembers`, `RemoveConversationMember`, `LeaveConversation`, `SetCourseGroupConversation`, `SyncCourseGroupConversationMembers` (called from 004 Actions), `BlockUser`, `UnblockUser`, `MuteConversation`, `StarConversation`, `ReportMessage`, `ResolveMessageReport`, `SuspendMessaging`, `PlaceLegalHold`, `LiftLegalHold`, `PurgeExpiredMessages` |
| Policy | `MessagingPolicy::canStart(User $sender, User $recipient): PolicyDecision` (with a reason code for the UI and tests), `canSend(User, Conversation)`; pure, fed by a `MessagingContext` loaded in at most 2 queries |
| Query builders | `ConversationQueryBuilder` (`forUser()`, `withUnreadCounts()`, `starredFirst()`), `MessageQueryBuilder` (`visibleTo(User)`, `before(id)`), `MessageReportQueryBuilder` (`forModerator(User)`) |
| Jobs | `SendDelayedMessageEmail`, `PurgeExpiredMessagesJob` (monthly), `CreateMessagePartitions` (monthly), `LiftExpiredSuspensions` (hourly), `DeleteExpiredReportCopies` (nightly) |
| DTOs | `SendMessageData`, `ConversationListItemData`, `MessageData`, `ReportData`, `PolicyDecision` |

## 8. Events, notifications and audit

| Domain event (fired by Action) | Notified | Channel | Audit (060) |
| --- | --- | --- | --- |
| `MessageSent` | other members (`message.received`) | push On; email On but delayed (FR-028); no bell row; WhatsApp X | no (volume; the message is the record) |
| `MessageEdited`, `MessageUnsent` | nobody (live update only) | realtime | no |
| `ConversationCreated` (group, course group) | added members (`message.added_to_group`, low) | in-app, push On | standard |
| `ConversationMembersChanged` | added members | in-app | standard |
| `CourseGroupConversationToggled` | nobody | none | standard |
| `UserBlocked`, `UserUnblocked` | nobody (silent) | none | standard, visible only to site admins |
| `MessageReported` | moderators (`message.reported`) | in-app, email On | long retention |
| `MessageReportResolved` | reporters (`message.report_resolved`) | in-app | long |
| `MessagingSuspended`, `MessagingSuspensionLifted` | the user (`message.messaging_suspended`) | in-app, email On | long |
| `ModerationWarningSent` | the user (`message.moderation_warning`) | in-app, email On | long |
| `LegalHoldPlaced`, `LegalHoldLifted`, `LegalExportRequested`, `LegalExportApproved` | second site admin for export approval | in-app, email On | long |
| `MessagesPurged` (counts per month) | nobody | none | standard |

New 050 category `messages`; types `message.received` (normal, digestible No, in-app channel = Messages badge, not the bell), `message.added_to_group` (low), `message.reported` (normal), `message.report_resolved` (low), `message.messaging_suspended` (normal), `message.moderation_warning` (normal). None critical.

Moodle: events `message_sent`, `message_viewed`, `message_deleted`, `message_user_blocked`, `message_user_unblocked`, `message_contact_added`, `message_contact_removed`, `group_message_sent`; message providers `instantmessage` and `messagecontactrequests` (`public/lib/db/messages.php`).

## 9. Interface notes

- Messages entry: an icon with badge in the top bar (Modern) or sidebar item (Classic), separate from the notifications bell. Desktop: a two-pane page (conversation list, open conversation) plus an optional slide-over drawer from any page. Phones (primary): full-screen list, then full-screen conversation with a sticky composer; the composer stays above the on-screen keyboard; "Enter to send" off by default on phones.
- Conversation list: avatar, name (course code for course group chats in `<bdi>`), last message preview (1 line, text only), relative time with Western digits, unread count chip, mute icon; sections Starred, Direct, Groups; search box.
- Message bubbles: own messages at the inline-end, others at the inline-start (mirrors in RTL); each message `dir="auto"` so a Kurmanji Latin message inside an Arabic-script interface renders correctly; times `10:05` in Western digits; day separators "Today", "Yesterday", `12/04/2027`.
- States: "edited", "Message deleted", "Removed by a moderator", "Message from a blocked person (show)", read-only banner ("This conversation is read-only because the course is archived"), suspension banner with end date.
- New conversation: people picker grouped by course with role chips (Teacher, Assistant, Student); a hint explains who is missing ("You can message the teachers and assistants of your courses").
- Report dialog: reasons as radio buttons, note field, a clear statement "A moderator will see this message and the 10 messages before it"; then an offer to block.
- Accessibility: new messages announced through an ARIA live region (polite); colour never the only signal for unread (bold plus count); no yellow or green.
- Classic vs Modern: Classic keeps the two-pane page inside the sidebar layout; Modern adds the slide-over drawer and command palette entries "New message", "Go to messages", "Search messages".

## 10. Performance and Octane notes

- Conversation list: one query over `conversation_members` for the user joined to `conversations` ordered by `last_message_at` (keyset pagination, 20 per page), with unread counts computed by a lateral `count(*)` limited to 100 per conversation (UI shows "99+"); total under 30 ms for a user with 300 conversations.
- Open conversation: newest 50 messages by (`conversation_id`, `id` DESC) on the relevant partitions (the query includes `created_at >= joined_at` so pruning applies); older pages by keyset `id < ?`.
- `SendMessage` is one transaction: policy check (cached `MessagingContext` per user pair for 60 seconds, invalidated by membership, block, switch and settings events), insert message, update `conversations.last_message_*`, then after commit broadcast and queue notifications. Target p95 under 80 ms.
- Badge count cached in Redis `msg:unread:{user_id}` (number of conversations with unread), updated on send and read; recomputed on cache miss with one query.
- Realtime: private channels `conversation.{id}` authorised per member; with Reverb or Mercure no PHP worker is held per connection (050 FR-015); polling fallback uses `GET /messages/updates?since={id}` returning only changed conversations.
- Notifications and emails on the `notifications` queue; never on `exam`. During exams nothing here touches the exam queue; messaging MAY be paused site-wide for exam periods by setting `messaging.enabled` off (data kept).
- Retention: partition drop, not `DELETE`; held rows copied first in batches of 5,000.
- Octane: `MessagingPolicy` is stateless; per-request context objects are created in the Action and passed in; no static caches of memberships or blocks.

## 11. Edge cases

- Two people start a direct conversation with each other at the same moment: the unique `direct_key` makes one insert win; the other request retries and reuses it.
- A student messages a teacher who leaves the course mid-conversation: the student can no longer send unless they share another course or the teacher started the conversation (FR-006 keeps replies open only while the teacher still holds a staff role).
- Teacher sets "Staff only" while students have open conversations they started: those conversations become read-only for the students; staff-started ones stay open (FR-006).
- A student is both a student in one course and an assistant in another: the policy uses the most permissive role relationship that applies to the pair (for example assistant to student in the course where they assist).
- Assistant limited to groups messages a student, then the student moves to another group: sending stops (policy evaluated per send); history stays.
- Course group conversation when the group is deleted: the conversation and its messages are deleted with the group after the group delete confirmation lists the message count (004).
- Course copied (012): no conversations are copied; group conversation switches are not copied.
- Account suspended (001): cannot sign in; others see "Account inactive" and cannot send to them; their messages remain.
- Message containing only whitespace: rejected as empty.
- Message containing a `javascript:` link: shown as plain text, not linked (only `http` and `https` are linked).
- Very long word without spaces (URL of 3,000 characters): wraps with `overflow-wrap: anywhere`.
- Edit after the window by a slow network (request sent at 14:58, arrives at 15:01): the server time decides; the edit is refused with "This message can no longer be edited".
- Report on a message later unsent by its author: the report keeps its snapshot; moderators see "The author deleted this message after it was reported".
- Report against a moderator themself: routed to the next unit up and to site admins, never to the reported moderator.
- Legal hold placed on a conversation whose oldest partition is about to be dropped: the copy into `messages_held` runs first in the same job; the job refuses to drop a partition while a hold copy for it failed.
- Retention lowered from 24 to 12 months: the settings screen shows how many messages will be deleted at the next run and requires typing the number of months (same pattern as 060 FR-022).
- Login as (001) a student who has messages: the admin sees conversation names and counts only (FR-040).

## 12. Out of scope for this spec

| Item | Note |
| --- | --- |
| Reply by email | Not planned (Moodle `messageinbound` exists but is rarely configured) |
| Voice and video calls, typing indicators, reactions | Not planned |
| Student-created group chats | Later, if a course allows student-to-student messaging and demand appears |
| End-to-end encryption | Not planned: moderation and legal holds need server-side access to report copies |
| Matrix or other external chat bridges | Not planned (Moodle communication rooms, `core_communication`) |
| AI moderation or toxicity scoring | Later in the paid AI service, as flags for a human moderator only |
| Bulk "message selected participants" | Already v1 as a notification (002 `messages.send_to_course`, 051/050); not a chat feature |
| Delivery to WhatsApp | Never for messages (050 capacity and ban risk) |

## 13. Moodle import mapping

Messaging data is personal and only moves in a full site database migration, never in course backups.

| Moodle | Kani | Rule |
| --- | --- | --- |
| `message_conversations` type 1 (individual) | `conversations` `direct` | only when both users were migrated; `convhash` recomputed as `direct_key` |
| type 2 (group) linked to `core_group/groups/<id>` | `course_group` | only when the course group was migrated; `enabled` to `is_enabled` |
| type 3 (self) | `self` (P3) | |
| `message_conversation_members` | `conversation_members` | `joined_at` = `timecreated` |
| `messages` | `messages` | `fullmessage` (plain text) to `body`; HTML stripped; cut to 4,000 characters (reported); messages older than the Kani retention cutoff not imported |
| `message_user_actions` action 1 (read) | `last_read_message_id` = the highest read message per member | |
| action 2 (deleted) | `message_user_hides`; if every member deleted a message, it is imported with `deleted_reason = 'author'` and null body | |
| `message_conversation_actions` action 1 (muted) | `muted_until = infinity` | |
| `favourites` with `component = 'core_message'` | `starred_at` | |
| `message_users_blocked` | `user_blocks` | |
| `message_contacts` | `user_contacts` (P3), no permission effect | |
| `message_contact_requests` | not imported | |
| user preference `message_blocknoncontacts` | `accept_from` | 0 (course members) and 2 (site) to `default`; 1 (contacts only) to `staff_only` (closest restriction, reported) |
| legacy `message`, `message_read` | not imported | pre-3.5 tables |

## 14. Open questions

1. Does the pilot university want in-app messaging at all, or prefer students to use email and office hours? (Guess: teachers want it to avoid sharing personal WhatsApp numbers, which is the main argument for this spec.)
2. Moderation route: are org managers (deans, heads of department) the right moderators, or should a student affairs office handle reports? A student affairs office would need an org-level role not in 002.
3. Should students be able to block their own teachers (yes in this spec, with official channels unaffected)? Some universities may require teachers to always reach students.
4. Retention of 24 months: is there a legal requirement in the Kurdistan Region or Iraq to keep or delete student communications for a specific time? Needs the university's legal office.
5. Should teachers be able to set "office hours" for messaging (messages outside them queue until the next office hour), beyond 050 quiet hours?
6. Should messaging pause automatically during exam periods (117 `exam_period` events) to reduce cheating channels, or is that pointless given WhatsApp?

## Changes needed in v1 specs

- 002: add the abilities in section 6; add switches `students_can_message_each_other` and `students_can_message_staff` to `course_role_settings` (7.7) and to the switches list in FR-029; course copy copies them.
- 050: allow a notification type to opt out of the bell inbox (`in_app` handled by the feature's own badge) for `message.received`, which conflicts with 050's rule that every notification writes an inbox row; add category `messages` and the types in section 8; expose the realtime channel authorisation for `conversation.{id}`.
- 004: call `SyncCourseGroupConversationMembers` from the add, remove and delete group member Actions in the same transaction; show the conversation switch on the group form; the group delete confirmation lists message counts.
- 001: login as must hide message bodies (FR-040); account anonymisation must handle message bodies (FR-043).
- 011: register `message_attachment` in the files morph map; allow the retention Action to delete those files.
- 060: add the long-retention audit keys in section 8.
- 061: add the `messaging.*` settings group (FR-002).
