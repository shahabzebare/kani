# 03 Activity modules (Moodle 5.3.2)

## In short

- Moodle 5.3.2 ships 13 activity modules in this area: Assignment, Forum, Workshop, Wiki, Glossary, Database, Choice, Feedback, Lesson, SCORM, External tool (LTI), BigBlueButton and H5P. Chat and Survey were **removed from core in Moodle 5.0** (`public/mod/UPGRADING.md`), so they are not covered here.
- Assignment is the activity Kani must match first. The v1 brief ("file upload, late rules, grading queue") covers the core well, but four things university lecturers use every term are missing from the wording: **online text submissions, extensions/overrides per student, written feedback with feedback files, and group submissions**. See the CONFLICT notes in section 1.
- Moodle 5.x added real late-penalty rules (`public/grade/penalty/duedate/`) and multi-marker grading (`assign_mark`, `assign_allocated_marker`). Kani v1 should copy the penalty rules; multi-marker can wait.
- For "simple discussions", ship one forum type (standard threaded discussions) plus the course announcements board, with subscriptions, attachments, edit window, pin/lock, private reply and unread marks. Skip ratings, whole-forum grading, Q&A, digests and RSS in v1.
- Everything else in this file (Workshop, Wiki, Glossary, Database, Lesson, SCORM, LTI, BigBlueButton, H5P, Choice, Feedback) is **later** or **never** for v1. Choice and Feedback are cheap and commonly asked for, so they are the best "v1.1" candidates.

Moodle source root for all paths: `public/mod/`. Version checked: `public/version.php` = `5.3.2 (Build: 20261207)`.

---

## Which modules exist in 5.3.2

| Module | Path | Status in 5.3.2 | Kani verdict |
| --- | --- | --- | --- |
| Assignment | `public/mod/assign/` | Core, very heavily used | **v1** |
| Forum | `public/mod/forum/` | Core, very heavily used (every course has an Announcements forum) | **v1** (reduced) |
| Choice | `public/mod/choice/` | Core | later (cheap) |
| Feedback | `public/mod/feedback/` | Core | later (course evaluations) |
| Workshop | `public/mod/workshop/` | Core | later (brief: not v1) |
| Wiki | `public/mod/wiki/` | Core | later (brief: not v1) |
| Glossary | `public/mod/glossary/` | Core | later |
| Database | `public/mod/data/` | Core | never (as is) |
| Lesson | `public/mod/lesson/` | Core | later / never |
| SCORM | `public/mod/scorm/` | Core | later (brief: not v1) |
| External tool (LTI) | `public/mod/lti/` | Core | later (brief: not v1) |
| BigBlueButton | `public/mod/bigbluebuttonbn/` | Core; needs a real BBB server configured (test server is flagged invalid) | later |
| H5P | `public/mod/h5pactivity/` | Core | later (brief: not v1) |
| Chat | removed | Removed from core in 5.0, now an add-on plugin | never |
| Survey (COLLES/ATTLS) | removed | Removed from core in 5.0, now an add-on plugin | never |

Not covered here (other research files): Quiz, Question bank, Page, File, Folder, URL, Text and media area (label), Book, IMS content package, Subsection.

---

## 1. Assignment (`mod_assign`)

The workhorse of university courses. A lecturer posts a task with a deadline; students upload files or type text; the lecturer grades each submission and writes feedback; the grade goes to the gradebook.

### 1.1 What a typical university lecturer actually uses

From the settings form (`public/mod/assign/mod_form.php`) and what regional universities run, the real-world core is small:

1. Title, instructions, attached brief (PDF/Word).
2. Due date, often a cut-off date, sometimes "allow submissions from".
3. File submission (1 to 5 files, size limit, sometimes only PDF/DOCX).
4. Submit button required (draft first, then "Submit for grading") with optional academic integrity statement.
5. Grading table: filter "needs grading", open each student, type a grade and a comment, sometimes upload a marked file.
6. Extension for one student (sick note), or override for a group.
7. Download all submissions as a zip.
8. Notify student when grade is saved.

Everything else below is real, but used by fewer lecturers (exam offices, large departments, quality assurance).

### 1.2 Creating an assignment (teacher)

| Feature | What it does | Key options | Path | Kani |
| --- | --- | --- | --- | --- |
| Description and attached files | Instructions plus files shown on the assignment page | `intro`, `introattachments` file area; "Display description on course page" | `mod_form.php` | **v1** |
| Activity instructions | A second text shown only while the student is submitting (for exam-style tasks where the brief is revealed at start) | `activity` field; "Only show files during submission" (`submissionattachments`) | `mod_form.php` | later: rarely used |
| Always show description | Hide the description until "allow submissions from" | `alwaysshowdescription` | same | **v1** (trivial) |
| Submission types | Which submission plugins are on | File, Online text, Submission comments | `submission/*` | **v1** for file and online text |
| No submission | Assignment used only to record an offline mark (e.g. presentation, lab) | All submission types off | same | **v1**: lecturers use this as a "manual grade column" |
| Grade type | Point (max grade), scale, or none | `grade` (positive = points, negative = scale id) | core grading | **v1** points; scale later |
| Advanced grading | Rubric or marking guide instead of a single number | `advancedgradingmethod_submissions`: rubric, guide | `public/grade/grading/form/` | later (rubric is the 2nd most requested grading feature) |
| Grade to pass | Mark below which the attempt fails; used by completion and "reopen until pass" | grade item `gradepass` | core | **v1** (one field) |
| Common module settings | Visibility, ID number, group mode, grouping, restrict access, completion, tags | core | other files | **v1** for visibility and group mode |

### 1.3 Dates and late work

| Feature | What it does | Key options | Path | Kani |
| --- | --- | --- | --- | --- |
| Allow submissions from | Earliest time a student can submit | `allowsubmissionsfromdate` | `mod_form.php` | **v1** |
| Due date | Deadline. After it, submissions are still accepted but flagged late | `duedate` | same | **v1** |
| Cut-off date | Hard stop: no submissions after it without an extension | `cutoffdate` (must be >= due date) | same | **v1** |
| Remind me to grade by | Teacher's own marking deadline; drives dashboard and calendar | `gradingduedate` | same | later (nice, small) |
| Time limit | Countdown from when the student clicks "Begin"; late after expiry | `timelimit`, site switch `assign/enabletimelimit` | same, `classes/output/timelimit_panel.php` | later: a take-home exam feature; quiz covers timed work in v1 |
| Late flag | Grading table shows "submitted 2 hours late" | computed from `assign_submission.timemodified` vs due date or extension | `gradingtable.php` | **v1** |
| Late submission penalties (new in 5.0) | Automatic grade deduction: e.g. "up to 1 day late = 10%, up to 3 days = 30%, later = 100%". Rules are set per site, category or course and inherited down | `gradepenalty` on/off per assignment; rules in `gradepenalty_duedate_rule` (`overdueby` seconds, `penalty` percent); "recalculate penalty" when dates change; stored as `assign_grades.penalty` | `public/grade/penalty/duedate/`, `public/mod/assign/classes/penalty/`, `penalty_recalculator.php` | **v1**: this *is* "late rules". Keep the inherit-down model (university > faculty > course) |
| Extensions | Give one or many students a later personal due date | Batch action "Extend"; stored in `assign_user_flags.extensionduedate`; cap `mod/assign:grantextension` | `extensionform.php` | **v1** |
| User and group overrides | Change open, due, cut-off date and time limit for a student or group, with a reason. Group overrides are ordered by priority | `assign_overrides` (`sortorder`, `reason`); cap `mod/assign:manageoverrides`; new web services in 5.3 | `overrides.php`, `classes/override_manager.php` | **v1** for user overrides (same table can hold extensions); group overrides later |
| Calendar events | Due, extension and "to be graded" dates appear in the calendar and timeline | `calendardue`, `calendarextension`, `calendargradingdue` strings | `lib.php` | **v1** |

CONFLICT WITH BRIEF: "late rules" sounds like a penalty table only. In practice lecturers need three things together: due vs cut-off date, per-student extensions, and automatic penalties. Extensions are the most frequent support request in any LMS (medical notes). Budget them into v1.

### 1.4 Submission settings (student side)

| Feature | What it does | Key options | Path | Kani |
| --- | --- | --- | --- | --- |
| File submission | Upload one or more files | Max files (`maxfilesubmissions`, site max), max size (`maxsubmissionsizebytes`), accepted types list (e.g. `.pdf,.docx`) | `submission/file/` | **v1** |
| Online text | Type into a rich-text editor | Word limit (`wordlimit`) | `submission/onlinetext/` | **v1** (CONFLICT WITH BRIEF: not named, but many humanities and language lecturers use it; it is cheap) |
| Submission comments | Student and teacher comment thread on the submission (uses core comments) | site setting | `submission/comments/` | later: Kani's feedback thread can cover it |
| Require submit button (drafts) | Files stay "Draft" until the student clicks Submit; then locked | `submissiondrafts` | `mod_form.php` | **v1**: default on |
| Submission statement | Student must tick "this is my own work" before submit; separate wording for group submissions | `requiresubmissionstatement`, site text `assign/submissionstatement` | `settings.php` | **v1**: universities want an academic integrity statement, localised in 5 languages |
| Attempts and reopening | Each attempt keeps its own grade and feedback. Reopen: manual, automatic after grading, or automatic until pass | `attemptreopenmethod` (manual, automatic, untilpass), `maxattempts` | `mod_form.php` | later for multi-attempt history; v1 = "revert to draft" only |
| Copy previous attempt | Student starts a new attempt from the files of the last one | `copypreviousattempt` | `locallib.php` | later |
| Submission receipt | Email/notification to the student confirming what was submitted (file list, since 5.0) | site `assign/submissionreceipts` | `lang/en/assign.php` | **v1**: students in the region often ask "did it go through?" |
| Remove submission | Student or teacher deletes the current submission | cap `mod/assign:editothersubmission` for teacher | `locallib.php` | **v1** |
| Teacher submits on behalf | Teacher uploads for a student (paper handed in) | cap `editothersubmission` | same | **v1** (small, very useful) |
| Due-date reminders | "Due soon", "overdue" and "due in 7 days" digest notifications | message providers `assign_due_soon`, `assign_overdue`, `assign_due_digest` | `classes/notification_helper.php`, `classes/task/` | **v1**: Kani has push and WhatsApp channels; this is a high-value use |

### 1.5 Group submissions

| Feature | What it does | Key options | Kani |
| --- | --- | --- | --- |
| Students submit in groups | One submission per group; any member edits it; one grade can be copied to all members or set per member | `teamsubmission`, `teamsubmissiongroupingid` | later (CONFLICT WITH BRIEF: engineering and business faculties use group projects every term; plan the schema for it in v1 even if the UI comes later) |
| Require group to submit | Students with no group cannot submit (else they go to "Default group") | `preventsubmissionnotingroup` | later |
| All members must submit | Every member clicks Submit before it counts | `requireallteammemberssubmit` | later |

### 1.6 Grading and the grading queue (teacher)

| Feature | What it does | Key options / path | Kani |
| --- | --- | --- | --- |
| Submissions table | One row per student: status, late, grade, last modified, feedback. Filters: Not submitted, Draft, Submitted, Requires grading, Granted extension; marker filter; group selector; "include suspended" | `gradingtable.php`, `classes/output/grading_actionmenu.php` | **v1** = the "grading queue" |
| Grader page (single-student grading app) | Side-by-side: submission preview (PDF annotator), grade, feedback, next/previous student, "notify student" box | `classes/output/grading_app.php`, `amd/` | **v1**: the key screen. Make keyboard-fast |
| Quick grading | Edit grades and comments inline in the table | `quickgradingform.php` | **v1** (lecturers with 200 students love it) |
| Feedback comments | Rich-text feedback per student; can copy the online-text answer in for inline comments | `feedback/comments/` (`commentinline`) | **v1** |
| Feedback files | Upload a marked file per student; or upload a zip of files for many students at once (matched by participant id in the filename) | `feedback/file/` (`feedbackzip`) | **v1** single file; zip upload later |
| PDF annotation (editpdf) | Draw, highlight, stamp and comment on the student's PDF in the browser; outputs an annotated PDF. Word files are converted to PDF by a document converter (Ghostscript + unoconv or Google Drive) | `feedback/editpdf/`, tables `assignfeedback_editpdf_*` | later (CONFLICT WITH BRIEF: heavily liked but much bigger than it looks: needs a conversion service, PDF rendering, rotation, quick-comment lists. Use pdf.js preview in v1, annotation in v2) |
| Offline grading worksheet | Download a CSV of students, edit grades/comments in Excel, upload back; refuses to overwrite newer grades unless told | `feedback/offline/` (`ignoremodified`) | later (Excel import is popular; gradebook export in v1 covers the reverse direction) |
| Download all submissions | Zip of all (or selected) submissions; option to put each student in its own folder | `classes/downloader.php`, pref `downloadasfolders` | **v1** |
| Batch actions | With selected: Lock, Unlock, Extend, Revert to draft, Delete, Grant attempt, Download, Change marking state, Allocate marker, send message | `gradingbatchoperationsform.php` | **v1** for lock, extend, revert, download |
| Lock submissions | Stop a student changing a submission | `assign_user_flags.locked` | **v1** |
| Notify student | Message on grade/feedback change; default per assignment | `sendstudentnotifications` | **v1** |
| Notify graders | Message to teachers on every submission or only late ones | `sendnotifications`, `sendlatenotifications` | **v1** (only late, default off) |
| Hide grader identity | Students do not see who marked | `hidegrader` | later |
| Grade history | Every change keeps an old row in the gradebook history tables | core grades | **v1** (brief already has grade history) |

### 1.7 Quality-assurance features (exam office use)

| Feature | What it does | Key options | Kani |
| --- | --- | --- | --- |
| Anonymous submissions (blind marking) | Markers see "Participant 123456" instead of names. Locked once anything is submitted. "Reveal identities" is one-way and pushes grades to the gradebook | `blindmarking`, `revealidentities`, `assign_user_mapping`; caps `revealidentities`, `viewblinddetails` | later (some universities require it for final exams; design user mapping early) |
| Marking workflow | Grades go through states: Not marked, In marking, Marking completed, In review, Ready for release, Released. Students see nothing until Released; release all at once | `markingworkflow`; state in `assign_user_flags.workflowstate`; caps `reviewgrades`, `releasegrades` | later, but CONFLICT WITH BRIEF: at least a simple "release grades" switch (hidden until released) is needed in v1, or students see half-marked work |
| Marker allocation | Assign specific markers to specific students | `markingallocation`; `assign_allocated_marker` | later |
| Multiple markers (new in 5.x) | N required + M optional markers per submission; each enters a mark; the agreed grade is average, maximum or manual, with rounding rules; grading restricted until all markers finish | `markercount`, `optionalmarkercount`, `multimarkmethod`, `multimarkrounding`, `multimarkupdate`; table `assign_mark`; feedback and PDF annotations per marker (`mark` columns) | later (UK-style double marking; rare in Iraq/KRG) |
| Partial release while anonymous | Release some grades before revealing identities | `markinganonymous` | never/later |
| Plagiarism hooks | Plugins (Turnitin, Ouriginal, etc.) show a disclosure, receive files and add similarity scores to the grading table | `$CFG->enableplagiarism`, `public/lib/plagiarismlib.php`, `public/plagiarism/` (no plugin shipped) | later: design a "similarity check" event hook; Kani AI must not grade on its own |

### 1.8 Permissions (capabilities)

From `public/mod/assign/db/access.php`: view, submit, grade, exportownsubmission, addinstance, editothersubmission, grantextension, revealidentities, reviewgrades, releasegrades, managegrades, manageallocations, managemarkedallocations, manageoptionalallocations, managerestrictedgrades, viewgrades, viewblinddetails, receivegradernotifications, manageoverrides, showhiddengrader, viewownsubmissionsummary.

Kani v1 needs: view, submit, grade, grant extension/override, edit others' submission, view grades, release grades. The rest map to later features.

### 1.9 Site-level defaults (admin)

`public/mod/assign/settings.php` lets admins set defaults and "locked" values for almost every option above, plus `maxperpage` (grading table page cap), submission statement text, feedback plugin that feeds the gradebook, and the list of enabled submission/feedback plugins. Kani v1: university-level defaults for submission statement, allowed file types and max size; penalty rules.

---

## 2. Forum (`mod_forum`)

Threaded discussions with email notifications. Every Moodle course gets an "Announcements" forum (type `news`) automatically; this is the most-read thing in Moodle.

### 2.1 Forum types

| Type (`forum.type`) | What it is | Real use | Kani |
| --- | --- | --- | --- |
| `news` Announcements | Teachers post, students read (and usually cannot reply); forced subscription | Every course | **v1** as "Announcements" (already in brief) |
| `general` Standard forum | Anyone starts discussions and replies | Most common discussion forum | **v1** = "simple discussions" |
| `blog` Standard in blog format | Same as general, but the first post of each discussion is shown in full | Rare | never (a display option at most) |
| `single` One simple discussion | Teacher posts one topic, everyone replies | Common ("introduce yourself", "week 3 question") | **v1** as a mode of general: "discussion with one locked topic" |
| `eachuser` Each person posts one discussion | Each student may start exactly one discussion | Occasional | later |
| `qanda` Q and A | Student must post before seeing others' answers (respects editing delay) | Occasional, popular with language teachers | later |

### 2.2 Posting and reading

| Feature | What it does | Key options | Path | Kani |
| --- | --- | --- | --- | --- |
| Start discussion, reply, nested replies | Posts form a tree (`forum_posts.parent`) | display modes: flat oldest first, flat newest first, threaded, nested | `post.php`, `discuss.php` | **v1**: one level of reply nesting (like Slack/Discourse) is enough |
| Rich text and attachments | Editor, inline images, attachments | `maxattachments`, `maxbytes`; separate limits for announcements | `mod_form.php`, `settings.php` | **v1** |
| Edit window and mail delay | Author can edit for `maxeditingtime` (30 min default); notifications wait until it ends. "Send now" skips the delay (cap `canmailnow`). New 5.x option "Show replies immediately" shows posts before the delay ends | `$CFG->maxeditingtime`, `mailnow`, `showimmediately` | `lib.php` | **v1**: keep edit window; send notifications after a short delay |
| Delete own / any post | Authors delete within window; moderators always | caps `deleteownpost`, `deleteanypost` | | **v1** |
| Pin discussion | Keep at top | `forum_discussions.pinned`, cap `pindiscussions` | | **v1** |
| Lock discussion | Stop replies manually or auto-lock after inactivity | `timelocked`, `lockdiscussionafter` | | **v1** manual lock |
| Private reply | Reply visible only to the parent post's author (and teachers) | `privatereplyto`, caps `postprivatereply`, `readprivatereplies` | | **v1**: teachers use it to answer a student without public shaming |
| Timed posts | Discussion visible only between dates | `timestart`, `timeend`, site `forum_enabletimedposts` | | later (scheduled announcements: v1 for announcements only) |
| Move discussion / split discussion | Move to another forum; split a reply into its own discussion | caps `movediscussions`, `splitdiscussions` | | later |
| Post to all groups | In group mode, teacher posts one copy per group | cap `canposttomygroups` | | later |
| Group mode | Separate or visible groups; students see only their group's discussions | `forum_discussions.groupid` | core groups | **v1** if groups exist in v1 |
| Star (favourite) discussion | Personal bookmark | core favourites, cap `cantogglefavourite` | | later |
| Word count display | Shows word/character count per post | `displaywordcount`; `wordcount`, `charcount` columns | | later (small) |
| Post throttling | Warn after N posts and block after M posts per period | `warnafter`, `blockafter`, `blockperiod` | | never |
| Search | Forum search page and global search | `search.php` | | **v1** with Postgres full-text over discussions |
| Read tracking | Unread counts and highlighting; optional/forced/off per forum; user preference; old read data purged after `forum_oldpostdays` | `trackingtype`, `forum_read`, `forum_track_prefs` | `settracking.php`, `markposts.php` | **v1** simplified: one "last read at" per user per discussion |
| Mark read/unread manually (5.3) | New web service | `mod_forum_set_read_state` | `UPGRADING.md` | later |

### 2.3 Subscriptions and notifications

| Feature | What it does | Key options | Kani |
| --- | --- | --- | --- |
| Subscription modes | Optional, Forced, Auto (subscribed by default, can leave), Disabled | `forcesubscribe` (0..3) | **v1**: forced for announcements, auto for discussions |
| Discussion subscription | Follow or mute a single discussion, overriding forum subscription | `forum_discussion_subs.preference` | **v1** (follow/mute) |
| Digests | Per-forum or per-user choice: each post, daily digest complete, daily digest subjects | `forum_digests.maildigest`, `forum_queue`, `maildigest.php` | later: Kani's notification centre should batch instead |
| Manage subscribers | Teacher views and edits who is subscribed | cap `managesubscriptions`, `subscribers.php` | later |
| RSS feeds | Per-forum RSS of discussions or posts | `rsstype`, `rssarticles`, site `forum_enablerssfeeds` | never |

### 2.4 Assessment of forums

| Feature | What it does | Key options | Kani |
| --- | --- | --- | --- |
| Ratings | Rate each post with a scale or points; aggregate (average, count, max, min, sum) into a grade | `assessed`, `scale`, `assesstimestart/finish`; core `rating` table | later |
| Whole forum grading (3.8+) | One grade per student for all their posts, using a grading panel that shows only that student's posts; can use rubric/guide | `grade_forum`, `grade_forum_notify`, `forum_grades`; cap `mod/forum:grade` | later (CONFLICT WITH BRIEF: if "participation grade" is a common university rule, this beats ratings; ask the pilot faculty) |
| Due date and cut-off date | Calendar due date; cut-off stops posting | `duedate`, `cutoffdate`, cap `canoverridecutoff` | later |
| Completion rules | Must start N discussions / N replies / N posts | `completiondiscussions`, `completionreplies`, `completionposts` | later |
| Summary report | Per-student counts: discussions, replies, attachments, words, characters, earliest/latest post; filter by dates and groups; export | `public/mod/forum/report/summary/` | later (teachers grading participation ask for it) |

### 2.5 Export and portfolio

| Feature | What it does | Kani |
| --- | --- | --- |
| Export forum | Download selected discussions (date range, users) as CSV, Excel, HTML, JSON, ODS, PDF via core dataformats; cap `exportforum` | later |
| Export to portfolio | Post or discussion to a portfolio plugin; caps `exportpost`, `exportownpost`, `exportdiscussion` | never |

### 2.6 Recommendation: what a "simple discussion" v1 should include

Build **one discussion board per course section or activity**, not six forum types.

Include in v1:

1. Two kinds: **Announcements** (teachers post, forced notification, replies off by default) and **Discussion** (anyone posts).
2. Option "Teacher sets the topic" (equals Moodle `single`): one fixed opening post, students reply only.
3. Threads with replies, one level of visible nesting ("reply to reply" shows quoted reference).
4. Rich text (with RTL), images, up to N attachments with size limit.
5. Edit and delete within an edit window (default 30 min); moderators can always edit/delete with an audit row.
6. Pin, lock, and hide (moderation) by teachers.
7. Private reply (student and teachers only).
8. Group mode: separate groups.
9. Follow/mute per discussion; notifications in-app, email, push, WhatsApp digest via the shared notification system (not a forum-specific mail queue).
10. Unread badge per discussion (store last-read timestamp, not one row per post).
11. Search within course discussions.
12. Reporting/flagging a post to the teacher (not in Moodle core, cheap, useful for moderation).

Leave out of v1: ratings, whole-forum grading, Q&A, each-person-one-discussion, blog layout, digests, RSS, throttling, portfolio export, split/move, timed posts for normal discussions.

### 2.7 Forum permissions

`public/mod/forum/db/access.php`: addinstance, addnews, addquestion, allowforcesubscribe, canmailnow, canoverridecutoff, canoverridediscussionlock, canposttomygroups, cantogglefavourite, createattachment, deleteanypost, deleteownpost, editanypost, exportdiscussion, exportforum, exportownpost, exportpost, grade, managesubscriptions, movediscussions, pindiscussions, postprivatereply, postwithoutthrottling, rate, readprivatereplies, replynews, replypost, splitdiscussions, startdiscussion, viewallratings, viewanyrating, viewdiscussion, viewhiddentimedposts, viewqandawithoutposting, viewrating, viewsubscribers.

---

## 3. Workshop (`mod_workshop`)

Peer assessment in phases. Students submit work, then review a set number of peers' work with a teacher-designed form, and get two grades: one for their work, one for the quality of their reviews.

| Feature | What it does | Key options / path |
| --- | --- | --- |
| Phases | Setup, Submission, Assessment, Grading evaluation, Closed; teacher switches manually or automatically at a date | `workshop.phase`, `phaseswitchassessment`, `switchphase.php` |
| Submissions | Text and/or files, file type and size limits, late submissions allowed | `submissiontypetext`, `submissiontypefile`, `nattachments`, `latesubmissions` |
| Assessment forms (grading strategies) | Accumulative (weighted criteria), Comments only, Number of errors (yes/no assertions mapped to grade), Rubric | `form/accumulative`, `form/comments`, `form/numerrors`, `form/rubric` |
| Allocation | Manual, random (N reviews per submission, within/across groups, self-assessment), scheduled random at submission end | `allocation/manual`, `allocation/random`, `allocation/scheduled` |
| Example submissions | Teacher's examples to practise on: voluntary, before own submission, or before peer review | `useexamples`, `examplesmode`, `exsubmission.php` |
| Self-assessment | Students assess their own work | `useselfassessment` |
| Grading evaluation | Computes "grade for assessment" by comparing each reviewer to the best assessment, with strictness setting | `eval/best`, `workshopeval_best_settings.comparison` |
| Overrides | Teacher overrides submission grade or assessment grade | `gradeover`, `gradinggradeover` |
| Overall feedback | Reviewers give overall comments and files to authors | `overallfeedbackmode`, `overallfeedbackfiles` |
| Publish submissions | Teacher publishes best work at close | `workshop_submissions.published` |
| Two grade items | Submission grade and assessment grade go to the gradebook separately | `grade`, `gradinggrade` |

Kani verdict: **later**. Brief excludes workshops in v1. Useful for writing-heavy departments; the most-used part is "random peer allocation + rubric". When built, reuse Kani's assignment submissions and rubric engine rather than a separate module.

---

## 4. Wiki (`mod_wiki`)

| Feature | What it does | Key options / path |
| --- | --- | --- |
| Modes | Collaborative (one wiki per course or per group) or Individual (one per student, others can view per group mode) | `wikimode`; subwikis by group/user in `wiki_subwikis` |
| Formats | HTML, Creole, NWiki; optionally forced | `defaultformat`, `forceformat` |
| Pages and links | `[[Page name]]` creates linked pages; orphaned and missing pages listed | `wiki_links` |
| History | Every save is a version; diff, restore, view old version | `wiki_versions` |
| Editing locks | Lock a page (or section) while someone edits | `wiki_locks` |
| Comments, tags, files, search | Per-page comments (core comments), tags, attached files, search | core comments/tags |
| Edit window | Allow editing only between dates | `editbegin`, `editend` |
| Admin: prune versions, export as HTML | Delete old versions; print/export | `admin.php` |

Kani verdict: **later**. Brief excludes wikis. Usage is low in regional universities; a "group page with history" could replace it.

---

## 5. Glossary (`mod_glossary`)

| Feature | What it does | Key options |
| --- | --- | --- |
| Entries | Concept, definition, attachments, aliases (keywords), categories | `glossary_entries`, `glossary_alias`, `glossary_categories` |
| Main vs secondary glossary | One main glossary per course; entries can be exported from secondary ones into it | `mainglossary`, `sourceglossaryid` |
| Global glossary | Visible across the site | `globalglossary` |
| Auto-linking | Concepts become links wherever they appear in course text (filter `glossary`), with case-sensitive and whole-word options | `usedynalink`, `casesensitive`, `fullmatch` |
| Approval | Student entries need teacher approval | `defaultapproval`, `approved` |
| Display formats | Simple, dictionary, encyclopedia, FAQ, full with/without author, continuous; browse alphabet, category, date, author | `displayformat`, `glossary_formats` |
| Ratings, comments, RSS, print view | Optional | `assessed`, `allowcomments`, `rsstype`, `allowprintview` |
| Import/export XML | Exchange entries between glossaries | `import.php`, `export.php` |
| Completion | Must add N entries | `completionentries` |

Kani verdict: **later**. Language and medical departments like term lists in Kurdish/Arabic/English; a lightweight per-course glossary with auto-linking is a nice differentiator, not a v1 need.

---

## 6. Database (`mod_data`)

A teacher-designed form plus list. Teacher defines fields, students add records, others browse, search, comment and rate.

| Feature | What it does | Key options / path |
| --- | --- | --- |
| Field types | Checkbox, date, file, lat/long, menu, multi-menu, number, picture, radio, text, textarea, URL | `public/mod/data/field/*` |
| Templates | HTML templates for list, single view, add form, advanced search, RSS, CSS, JS | `data.singletemplate`, `listtemplate`, `addtemplate`, `csstemplate`, `jstemplate` |
| Presets | Packaged field+template sets: Image gallery, Journal, Proposals, Resources; save/import your own | `public/mod/data/preset/` |
| Entry rules | Required entries before view, max entries, approval, edit approved entries, editany | `requiredentries`, `maxentries`, `approval`, `manageapproved` |
| Availability | Entry and read windows | `timeavailablefrom/to`, `timeviewfrom/to` |
| Ratings, comments, notifications | Optional | `assessed`, `comments`, `notification` |
| Import/export | CSV and ODS/XLS import/export of records | `import.php`, `export.php` |

Kani verdict: **never** as a generic module (template/JS injection, EAV storage, hard to make accessible and RTL-safe). If a specific use (e.g. project proposals) is requested, build it as a purpose-made feature.

---

## 7. Choice (`mod_choice`)

| Feature | What it does | Key options |
| --- | --- | --- |
| Single question poll | Students pick one option (or several) | `allowmultiple`, `choice_options` |
| Limits per option | "Max 20 students per seminar group" | `limitanswers`, `choice_options.maxanswers` |
| Results visibility | Never, after answer, after close, always; anonymous or with names; show unanswered column | `showresults`, `publish`, `showunanswered` |
| Change answer | Allow updating the answer | `allowupdate` |
| Open/close times, preview | Window and preview before opening | `timeopen`, `timeclose`, `showpreview` |
| Display | Horizontal or vertical | `display` |
| Download responses | CSV/ODS/XLS export | `report.php` |
| Completion | Must make a choice | `completionsubmit` |

Kani verdict: **later (v1.1)**. Two tables, a day or two of work. Very common use: choosing a project topic or lab group with capacity limits. CONFLICT WITH BRIEF (minor): "group self-selection with limits" is a frequent university need; Choice is the usual Moodle workaround.

---

## 8. Feedback (`mod_feedback`)

Custom surveys, including site-wide course evaluations.

| Feature | What it does | Key options |
| --- | --- | --- |
| Question types | Captcha, info (auto-filled course/time/user), label, multiple choice, rated multiple choice (Likert with values), numeric, long text, short text, page break | `public/mod/feedback/item/*` |
| Dependencies | Show a question only if an earlier answer has a value | `feedback_item.dependitem`, `dependvalue` |
| Anonymity | Anonymous or named; anonymous answers get a random response number | `anonymous`, `anonymous_response`, `random_response` |
| Multiple submissions | Allow repeat responses | `multiple_submit` |
| Templates | Save question sets, public templates shared across courses | `feedback_template` |
| Site-level feedback mapped to courses | One evaluation on the front page, answered from many courses, results per course | `feedback_sitecourse_map` |
| Analysis and export | Charts per question, per-response view, Excel export, show analysis to students | `publish_stats` |
| Partial saves | In-progress answers kept in temporary tables until submit | `feedback_completedtmp`, `feedback_valuetmp` |
| After-submit page | Custom thank-you text and redirect URL | `page_after_submit`, `site_after_submit` |
| Notifications | Email teachers on submission (named only) | `email_notification` |

Kani verdict: **later**. Quality-assurance offices in KRG/Iraq run end-of-semester course evaluations; this is a strong v2 candidate (anonymous, site-wide, per-course results). Not in brief; flagging as likely request.

---

## 9. Lesson (`mod_lesson`)

| Feature | What it does | Key options |
| --- | --- | --- |
| Pages | Content pages (branch tables with jump buttons) and question pages | `pagetypes/`: branchtable, essay, matching, multichoice, numerical, shortanswer, truefalse, cluster, endofbranch, endofcluster |
| Branching | Each answer jumps to a page (next, previous, end, specific page, random unseen) | `lesson_answers.jumpto` |
| Clusters | Random question from a group | cluster/endofcluster |
| Grading | Practice (ungraded) or graded; custom scoring per answer; max grade; retakes, highest or mean | `practice`, `custom`, `retake`, `usemaxgrade` |
| Flow control | Max attempts per question, minimum questions, review button, show feedback, progress bar, left menu after a grade, slideshow, media file popup | `maxattempts`, `minquestions`, `review`, `progressbar`, `displayleft`, `slideshow`, `mediafile` |
| Access | Password, depends on another lesson, open/close dates, time limit, overrides | `usepassword`, `dependency`, `available`, `deadline`, `timelimit`, `lesson_overrides` |
| Essay grading | Teacher grades essay answers manually | `essay.php` |
| Offline attempts | Mobile app offline mode | `allowofflineattempts` |
| Reports | Overview and detailed statistics | `report.php` |

Kani verdict: **later / never**. Lecturers rarely build branching lessons; quizzes plus content pages cover most uses.

---

## 10. SCORM package (`mod_scorm`)

| Feature | What it does | Key options |
| --- | --- | --- |
| Package types | Uploaded zip, external imsmanifest URL, AICC, local file repository with auto-update | `scormtype`, `reference`, `updatefreq` |
| Standards | SCORM 1.2, SCORM 2004 (with sequencing and rollup rules), AICC HACP | `scorm_seq_*`, `scorm_aicc_session` |
| Player | Current window or popup, size, table of contents placement, navigation buttons, course structure display | `popup`, `width`, `height`, `hidetoc`, `nav` |
| Attempts and grading | Max attempts, grading method (learning objects, highest, average, sum), which attempt counts (highest, average, first, last), force new attempt, lock after final attempt, mastery override | `maxattempt`, `grademethod`, `whatgrade`, `forcenewattempt`, `lastattemptlock`, `masteryoverride` |
| Completion | By status (passed/completed), min score, all SCOs | `completionstatusrequired`, `completionscorerequired`, `completionstatusallscos` |
| Tracking | Every CMI element value per attempt | `scorm_scoes_value`, `scorm_element` |
| Reports | Basic, graphs, interactions, objectives | `public/mod/scorm/report/*` |

Kani verdict: **later** (brief: not in v1). Universities rarely author SCORM; demand comes from purchased corporate content, which matches Kani's "later markets".

---

## 11. External tool (`mod_lti`)

| Feature | What it does | Key options |
| --- | --- | --- |
| Launch external tools | Student opens a publisher or tool site with single sign-on and course context | `lti.typeid`, `toolurl`, `launchcontainer` |
| Tool registration | Admin preconfigures tools (site, category, course); LTI 1.0/1.1, LTI 1.3 with client id/keys/JWKS, LTI 2.0 tool proxies (legacy) | `lti_types`, `lti_types_config`, `lti_tool_proxies`, `lti_types_categories` |
| Dynamic registration | Paste a registration URL, tool registers itself (LTI Advantage) | `openid-registration.php`, `startltiadvregistration.php` |
| Course tools | Teachers add tools in a course, show/hide site tools in the activity chooser | `coursetools.php`, `lti_coursevisible` |
| Deep linking (Content-Item) | Teacher picks content in the tool; one or many activities created, optionally graded | `contentitem.php`, `contentitem_return.php` |
| Privacy options | Share name, email, accept grades from tool, custom parameters | `instructorchoicesendname`, `instructorchoicesendemailaddr`, `instructorchoiceacceptgrades`, `instructorcustomparameters` |
| Services (LTI Advantage) | Assignment and Grade Services (line items and scores), Names and Role Provisioning (roster), Basic Outcomes (1.1 grades), tool settings, profile | `public/mod/lti/service/*`, `ltiservice_gradebookservices`, `lti_access_tokens` |
| Moodle as a tool provider | Publish a Moodle course/activity to other LMSs (LTI 1.3) | `public/enrol/lti/`, `public/auth/lti/` (not part of mod_lti) |

Kani verdict: **later** (brief: not v1). Design the gradebook so external grade items can be added later (LTI AGS line items map cleanly to Kani grade items). LTI 1.3 only; never implement LTI 1.1 or 2.0 tool proxies.

---

## 12. BigBlueButton (`mod_bigbluebuttonbn`)

| Feature | What it does | Key options |
| --- | --- | --- |
| Instance types | Room with recordings, room only, recordings only | `bigbluebuttonbn.type` |
| Join rules | Wait for moderator, opening/closing times, user limit, guests with link and password, approve guests | `wait`, `openingtime`, `closingtime`, `userlimit`, `guestallowed`, `mustapproveuser` |
| Roles | Participant list maps users/roles to moderator or viewer | `participants` (JSON in text column) |
| Lock settings | Mute on start, disable camera, mic, private/public chat, notes, hide user list | `muteonstart`, `disablecam`, `disablemic`, ... |
| Recording | Record, record from start, hide button, list/import/delete/preview recordings, per-group recordings | `record`, `bigbluebuttonbn_recordings` |
| Presentation | Preloaded slides | `presentation` |
| Attendance-based completion | Minutes attended, chats, talks, raised hands, poll votes, emojis | `completionattendance`, `completionengagement*` |
| Grade | Optional grade item (new in 4.x/5.x) | `grade` |
| Extensions | Sub-plugin API (`bbbext_*`) | `classes/extension.php` |
| Logs | Join/leave/create events and summaries | `bigbluebuttonbn_logs` |

Requires your own (or a hosted) BigBlueButton server: the bundled Blindside test-server URL is only for trials and is flagged as invalid credentials (`public/mod/bigbluebuttonbn/classes/local/config.php`, `server_credentials_invalid()`). Kani verdict: **later**. Lectures in the region mostly moved to Google Meet/Zoom links; a "live session" link activity (URL with start time, plus optional BBB/Jitsi/Meet integration) is a better v2 starting point.

---

## 13. H5P (`mod_h5pactivity`)

| Feature | What it does | Key options |
| --- | --- | --- |
| Interactive content | Upload or create H5P content (interactive video, drag and drop, course presentation, etc.) using the core H5P content bank | core `public/h5p/`, `contentbank` |
| Display options | Show download, embed, copyright buttons | `displayoptions` |
| Tracking (xAPI) | Attempts with score, duration, completion, success; per-interaction results | `enabletracking`, `h5pactivity_attempts`, `h5pactivity_attempts_results` |
| Grading | Max grade; method: highest, average, last, first, manual (no grade) | `grade`, `grademethod` |
| Review | Students can or cannot review their own attempts | `reviewmode` |
| Reports | Attempts report per user | `report.php` |

Kani verdict: **later** (brief: not v1).

---

## 14. Shared features every module uses

These come from core and are covered in other files, but every activity depends on them:

| Shared feature | Used by | Kani note |
| --- | --- | --- |
| Course module record, visibility, availability, completion | all | Kani's activity base table |
| Gradebook grade items | assign, forum, workshop, glossary, data, lesson, scorm, lti, h5p, bbb | one polymorphic-free link: each gradable activity has a `grade_item_id` |
| Groups and groupings | assign, forum, wiki, data, choice, workshop | needed for group submissions and forum group mode |
| Files (`files` table, component+filearea+itemid) | all | Kani: real attachments table with FK |
| Ratings (`rating` table) | forum, glossary, data | later |
| Comments (`comments` table) | assign submission comments, glossary, data, wiki | later |
| Calendar events | assign, forum, choice, feedback, lesson, workshop, scorm, bbb | v1 for assignment and quiz |
| Notifications | all | v1 shared notification system |
| Backup/restore, privacy API, events/logs, mobile web services | all | backup later (.mbz import is a later brief item) |

---

## Summary table

| Feature | Verdict | Note |
| --- | --- | --- |
| Assignment: description, files, visibility | v1 | Core |
| Assignment: allow-from, due, cut-off dates | v1 | Core of "late rules" |
| Assignment: late flag in grading table | v1 | |
| Assignment: late penalty rules (inherited university > faculty > course) | v1 | Moodle 5.0 model, `gradepenalty_duedate_rule` |
| Assignment: per-student extensions / user overrides | v1 | CONFLICT WITH BRIEF: not named but essential |
| Assignment: group overrides | later | |
| Assignment: file submission with type/size/count limits | v1 | |
| Assignment: online text submission with word limit | v1 | CONFLICT WITH BRIEF: not named, cheap, widely used |
| Assignment: no-submission (offline mark) | v1 | |
| Assignment: draft + submit button, integrity statement | v1 | Localise statement in 5 languages |
| Assignment: submission receipt, due-soon/overdue reminders | v1 | Uses WhatsApp/push |
| Assignment: teacher submits for student, remove submission | v1 | |
| Assignment: multiple attempts and reopen rules | later | v1: revert to draft only |
| Assignment: time limit | later | Quiz covers timed work |
| Assignment: grading table (queue) with filters | v1 | |
| Assignment: grader page, quick grading | v1 | Key screen |
| Assignment: feedback comments | v1 | CONFLICT WITH BRIEF: say it explicitly |
| Assignment: single feedback file | v1 | |
| Assignment: feedback zip upload | later | |
| Assignment: PDF annotation | later | CONFLICT WITH BRIEF: much bigger than it looks; preview only in v1 |
| Assignment: offline CSV worksheet | later | |
| Assignment: download all (zip, folders) | v1 | |
| Assignment: batch lock/extend/revert/download | v1 | |
| Assignment: "release grades" switch | v1 | Minimal marking workflow; CONFLICT WITH BRIEF |
| Assignment: full marking workflow, allocation | later | |
| Assignment: multiple markers / agreed grade | later | New in 5.x |
| Assignment: anonymous submissions | later | Design user mapping early |
| Assignment: group submissions | later | CONFLICT WITH BRIEF: plan schema in v1 |
| Assignment: rubric / marking guide | later | Top grading request |
| Assignment: plagiarism hook | later | Event hook only |
| Assignment: hide grader identity | later | |
| Forum: Announcements | v1 | Already in brief |
| Forum: standard discussion + single-topic mode | v1 | "Simple discussions" |
| Forum: attachments, rich text, edit window | v1 | |
| Forum: pin, lock, moderate | v1 | |
| Forum: private reply | v1 | |
| Forum: group mode | v1 | If groups in v1 |
| Forum: follow/mute, notifications via shared system | v1 | |
| Forum: unread tracking (simplified) | v1 | |
| Forum: search | v1 | Postgres full text |
| Forum: Q&A, each-user, blog types | later / never | |
| Forum: ratings, whole-forum grading, summary report | later | Ask pilot about participation grades |
| Forum: digests, RSS, throttling, portfolio | never | Shared notifications replace digests |
| Forum: export, move/split, timed posts | later | |
| Choice | later (v1.1) | Cheap; group/topic sign-up with limits |
| Feedback (surveys, course evaluations) | later | QA offices will ask |
| Workshop | later | Brief excludes |
| Wiki | later | Brief excludes |
| Glossary | later | Nice for multilingual terms |
| Database | never | Build purpose-made features instead |
| Lesson | later / never | Low use |
| SCORM | later | Brief excludes; corporate market |
| LTI 1.3 | later | Brief excludes; never LTI 1.1/2.0 |
| BigBlueButton | later | Start with a live-session link activity |
| H5P | later | Brief excludes |
| Chat, Survey | never | Removed from Moodle core in 5.0 |
