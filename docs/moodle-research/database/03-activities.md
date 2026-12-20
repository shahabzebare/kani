# 03 Activity modules: database (Moodle 5.3.2)

## In short

- The 13 activity modules in this area own **106 tables** (assign 17 incl. sub-plugins, forum 10, workshop 14, wiki 7, glossary 6, data 4, choice 3, feedback 8, lesson 8, SCORM 13, LTI 10, BigBlueButton 3, H5P 3), plus the core late-penalty table `gradepenalty_duedate_rule`.
- Every module repeats the same pattern: one instance table keyed by `course`, child tables keyed by the instance id, links to users, groups, files, ratings and comments that are **implied by naming, not declared**. Instance tables declare zero foreign keys (`assign`, `forum`, `lesson`, `scorm`, `lti`, `bigbluebuttonbn` all show `fks=0`).
- Biggest schema problems: grade state duplicated in 3 places (module table, `grade_grades`, workflow flags), polymorphic file/rating/comment links, generic key-value config (`assign_plugin_config`, `lti_types_config`, `scorm_scoes_data`), EAV (`data_content`, `feedback_value`), int Unix timestamps everywhere, and per-post read rows (`forum_read`) that grow forever.
- For Kani: model assignments as `assignments`, `assignment_submissions` (one row per attempt), `submission_files`, `assignment_grades`, `assignment_overrides`, `late_penalty_rules`; discussions as `discussion_boards`, `discussion_threads`, `discussion_posts`, `discussion_follows`, `discussion_reads`. Real FKs, `timestamptz`, enums as check constraints, attachments through one `attachments` table.

Source: `public/mod/*/db/install.xml` and sub-plugin `db/install.xml` files; inventory in `/home/claude/work/moodle-tables.txt`. Declared FKs below are the `<KEY TYPE="foreign">` entries; Moodle does not create them as database constraints at all (XMLDB keys become plain indexes), so even "declared" links are not enforced.

---

## How activity tables link to the rest of Moodle

Every activity instance is wired into core through links that are mostly implicit:

| Link | How it works | Declared? |
| --- | --- | --- |
| Instance to course | `<module>.course` = `course.id` | Not declared on most modules (only `workshop.course`, `h5pactivity.course`) |
| Instance to course module | `course_modules.module` = `modules.id` (row for "assign") and `course_modules.instance` = `assign.id`. Polymorphic pair "module name + instance id" | Not declared (cannot be: polymorphic) |
| Instance to context | `context.contextlevel = 70` and `context.instanceid = course_modules.id` | Not declared |
| Gradebook | `grade_items.itemtype='mod'`, `itemmodule='assign'`, `iteminstance=assign.id`, `itemnumber` (forum: 0 = ratings, 1 = whole-forum grade) | Not declared |
| Files | `files.contextid` + `component` (`assignsubmission_file`) + `filearea` (`submission_files`) + `itemid` (`assign_submission.id`) | Not declared, polymorphic |
| Ratings | `rating.contextid` + `component='mod_forum'` + `ratingarea='post'` + `itemid=forum_posts.id` | Not declared |
| Comments | `comments.contextid` + `component='assignsubmission_comments'` + `commentarea='submission_comments'` + `itemid=assign_submission.id` | Not declared |
| Calendar | `event.modulename='assign'` + `event.instance=assign.id` + `eventtype` (`due`, `gradingdue`, `extension`) | Not declared |
| Users and groups | `userid`, `groupid` columns | Declared only on some newer tables |

---

## 1. Assignment (`mod_assign`)

Path: `public/mod/assign/db/install.xml`, plus `submission/*/db/install.xml`, `feedback/*/db/install.xml`, and `public/grade/penalty/duedate/db/install.xml`.

### 1.1 Tables

**Core assignment**

| Table | Purpose | Key columns |
| --- | --- | --- |
| `assign` | One assignment (40 columns) | `course`; dates `allowsubmissionsfromdate`, `duedate`, `cutoffdate`, `gradingduedate`, `timelimit`; `grade` (positive = max points, negative = scale id); flags `submissiondrafts`, `requiresubmissionstatement`, `teamsubmission`, `blindmarking`, `revealidentities`, `markingworkflow`, `markingallocation`, `markercount`, `optionalmarkercount`, `multimarkmethod`, `attemptreopenmethod`, `maxattempts`, `gradepenalty` |
| `assign_submission` | One row per student (or group) per attempt; metadata only | `assignment`, `userid` (0 for group submissions), `groupid` (0 for individual), `attemptnumber`, `latest` (1 on newest attempt), `status` (`new`, `draft`, `submitted`, `reopened`), `timestarted` (time limit), `timemodified` (used for lateness) |
| `assign_grades` | One row per student per attempt; the grade and who gave it | `assignment`, `userid`, `attemptnumber`, `grader`, `grade` (decimal, -1 = not graded), `penalty` (percent applied, new in 5.0) |
| `assign_user_flags` | Per-student state that is not per attempt | `userid`, `assignment`, `locked`, `extensionduedate`, `workflowstate`, `mailed` |
| `assign_overrides` | Per-user or per-group date changes | `assignid`, `userid` xor `groupid`, `sortorder` (group priority), `allowsubmissionsfromdate`, `duedate`, `cutoffdate`, `timelimit`, `reason` |
| `assign_user_mapping` | Anonymous participant numbers for blind marking | `assignment`, `userid`; the row `id` is the displayed "Participant N" |
| `assign_plugin_config` | Key-value settings for every sub-plugin per assignment | `assignment`, `plugin` (`file`), `subtype` (`assignsubmission`), `name` (`maxfilesubmissions`), `value` (text) |
| `assign_allocated_marker` | Which markers mark which student (5.x multi-marker) | `assignment`, `student`, `marker`, `optional`, `enabled` |
| `assign_mark` | One marker's mark for one grade row (5.x) | `assignment`, `gradeid`, `marker`, `mark`, `workflowstate` |

**Submission sub-plugins**

| Table | Purpose | Key columns |
| --- | --- | --- |
| `assignsubmission_file` | File count per submission; files themselves live in `files` | `assignment`, `submission`, `numfiles` |
| `assignsubmission_onlinetext` | Typed answer | `assignment`, `submission`, `onlinetext`, `onlineformat` |
| (comments sub-plugin) | No own table; uses core `comments` | |

**Feedback sub-plugins**

| Table | Purpose | Key columns |
| --- | --- | --- |
| `assignfeedback_comments` | Written feedback | `assignment`, `grade` (assign_grades.id), `mark` (assign_mark.id, per marker), `commenttext` |
| `assignfeedback_file` | Feedback file count; files in `files` | `assignment`, `grade`, `mark`, `numfiles` |
| `assignfeedback_editpdf_annot` | Drawn annotations (lines, boxes, highlights, stamps) | `gradeid`, `markid`, `pageno`, `x`, `y`, `endx`, `endy`, `path`, `type`, `colour`, `draft` |
| `assignfeedback_editpdf_cmnt` | Sticky-note comments on PDF pages | `gradeid`, `markid`, `pageno`, `x`, `y`, `rawtext`, `draft` |
| `assignfeedback_editpdf_quick` | A teacher's reusable quick comments | `userid`, `rawtext`, `colour` |
| `assignfeedback_editpdf_rot` | Page rotation per grade | `gradeid`, `markid`, `pageno`, `degree`, `pathnamehash` |
| (offline sub-plugin) | No table; CSV import/export only | |

**Late penalties (core grades, used by assign)**

| Table | Purpose | Key columns |
| --- | --- | --- |
| `gradepenalty_duedate_rule` | Ordered penalty steps per context (site, category, course, module); child contexts inherit unless they define their own | `contextid`, `sortorder`, `overdueby` (seconds late, upper bound), `penalty` (percent) |

### 1.2 Relationships

- Declared: every child table declares `assignment -> assign.id`; `assign_mark.gradeid -> assign_grades.id`; feedback tables declare `grade -> assign_grades.id` and `mark -> assign_mark.id`; `assign_overrides` declares `userid`, `groupid`; `assign_user_flags`, `assign_user_mapping`, `assign_allocated_marker` declare `userid/student/marker -> user.id`.
- Not declared: `assign.course`; `assign_submission.userid` and `.groupid`; `assign_grades.userid` and `.grader`; `assign_plugin_config` to the plugin; files and comments (polymorphic).
- Submission and grade are **not linked to each other**. They match only by `(assignment, userid, attemptnumber)`. For group submissions, `assign_submission` has `userid=0, groupid=G` while `assign_grades` still has one row per member.
- The final grade is copied to `grade_grades` (via `grade_items` with `itemmodule='assign'`), and the penalty is applied there too.

```mermaid
erDiagram
    course ||--o{ assign : contains
    assign ||--o{ assign_submission : receives
    assign ||--o{ assign_grades : records
    assign ||--o{ assign_user_flags : tracks
    assign ||--o{ assign_overrides : adjusts
    assign ||--o{ assign_user_mapping : anonymises
    assign ||--o{ assign_plugin_config : configures
    assign ||--o{ assign_allocated_marker : allocates
    assign_grades ||--o{ assign_mark : "has marks"
    assign_submission ||--o| assignsubmission_file : "file count"
    assign_submission ||--o| assignsubmission_onlinetext : text
    assign_grades ||--o| assignfeedback_comments : feedback
    assign_grades ||--o| assignfeedback_file : "feedback files"
    assign_grades ||--o{ assignfeedback_editpdf_annot : annotations
    assign_grades ||--o{ assignfeedback_editpdf_cmnt : "pdf comments"
    assign_grades ||--o{ assignfeedback_editpdf_rot : rotations
    assign_mark ||--o{ assignfeedback_comments : "per marker"
    user ||--o{ assign_submission : submits
    user ||--o{ assign_grades : "is graded"
    user ||--o{ assign_mark : marks
    groups ||--o{ assign_submission : "group submits"
    groups ||--o{ assign_overrides : "group override"
    context ||--o{ gradepenalty_duedate_rule : "penalty rules"

    assign {
        int id PK
        int course
        string name
        int allowsubmissionsfromdate
        int duedate
        int cutoffdate
        int gradingduedate
        int timelimit
        int grade
        int submissiondrafts
        int teamsubmission
        int blindmarking
        int markingworkflow
        int markercount
        string attemptreopenmethod
        int maxattempts
        int gradepenalty
    }
    assign_submission {
        int id PK
        int assignment FK
        int userid
        int groupid
        int attemptnumber
        int latest
        string status
        int timestarted
        int timemodified
    }
    assign_grades {
        int id PK
        int assignment FK
        int userid
        int attemptnumber
        int grader
        decimal grade
        decimal penalty
    }
    assign_user_flags {
        int id PK
        int assignment FK
        int userid FK
        int locked
        int extensionduedate
        string workflowstate
    }
    assign_overrides {
        int id PK
        int assignid FK
        int userid FK
        int groupid FK
        int sortorder
        int duedate
        int cutoffdate
        int timelimit
        text reason
    }
    assign_mark {
        int id PK
        int gradeid FK
        int marker FK
        decimal mark
        string workflowstate
    }
    assign_allocated_marker {
        int id PK
        int assignment FK
        int student FK
        int marker FK
        int optional
    }
    assign_plugin_config {
        int id PK
        int assignment FK
        string plugin
        string subtype
        string name
        text value
    }
    assignsubmission_onlinetext {
        int id PK
        int submission FK
        text onlinetext
    }
    assignfeedback_comments {
        int id PK
        int grade FK
        int mark FK
        text commenttext
    }
    gradepenalty_duedate_rule {
        int id PK
        int contextid
        int sortorder
        int overdueby
        float penalty
    }
```

### 1.3 Assignment design problems

| Problem | Evidence |
| --- | --- |
| Submission and grade rows are not linked by a key; they join on a 3-column natural key that differs for group work | `assign_submission(assignment, userid, groupid, attemptnumber)` vs `assign_grades(assignment, userid, attemptnumber)` |
| Sentinel values instead of NULL | `assign_submission.userid = 0` for group submissions, `groupid = 0` for individual; `assign_grades.grade = -1` for "not graded"; `assign.grade` negative = scale id |
| Grade state lives in four places | `assign_grades.grade`, `assign_mark.mark`, `assign_user_flags.workflowstate`, `assign_mark.workflowstate`, then copied into `grade_grades.finalgrade` (and penalty into both `assign_grades.penalty` and grade_grades) |
| Extension stored separately from overrides | `assign_user_flags.extensionduedate` and `assign_overrides.duedate` are two mechanisms for "this student has a later deadline" |
| Generic key-value config for sub-plugins | `assign_plugin_config(plugin, subtype, name, value text)` holds file limits, word limits, enabled flags as strings |
| Count-only tables that duplicate the files table | `assignsubmission_file.numfiles`, `assignfeedback_file.numfiles` |
| Wide instance table full of booleans | `assign` has 40 columns, about 20 of them 0/1 flags stored as `int` |
| Denormalised "latest" flag | `assign_submission.latest` must be kept in sync by code |
| Polymorphic file and comment links | `files.component/filearea/itemid` = `assignsubmission_file/submission_files/assign_submission.id` |
| Anonymous id is a table row id | `assign_user_mapping.id` is shown to markers; leaks insert order |
| Mixed naming for the same FK | `assign_overrides.assignid` vs `assignment` everywhere else; `assignfeedback_comments.grade` vs `assignfeedback_editpdf_annot.gradeid` |
| Penalty rules keyed by any context | `gradepenalty_duedate_rule.contextid` (no FK; rules stored as rows with `overdueby` seconds, inheritance resolved in code) |
| Int Unix timestamps | every `time*` and date column |

---

## 2. Forum (`mod_forum`)

Path: `public/mod/forum/db/install.xml`.

### 2.1 Tables

| Table | Purpose | Key columns |
| --- | --- | --- |
| `forum` | One forum (30 columns) | `course`, `type` (`news`, `general`, `single`, `eachuser`, `qanda`, `blog`), `forcesubscribe` (0 optional, 1 forced, 2 auto, 3 disabled), `trackingtype`, `assessed` (rating aggregation), `scale`, `grade_forum`, `maxbytes`, `maxattachments`, `duedate`, `cutoffdate`, `lockdiscussionafter`, `warnafter`, `blockafter`, `blockperiod`, completion counts, `showimmediately` |
| `forum_discussions` | One thread | `forum`, `course` (duplicated), `name`, `firstpost` (id of opening post), `userid`, `groupid` (-1 = all), `pinned`, `timelocked`, `timestart`, `timeend`, `timemodified` (last activity) |
| `forum_posts` | Every post | `discussion`, `parent` (0 for first post), `userid`, `subject`, `message`, `attachment` (flag as char), `mailed`, `mailnow`, `deleted`, `privatereplyto` (user id), `wordcount`, `charcount`, `totalscore` (legacy) |
| `forum_subscriptions` | Forum-level subscription | `userid`, `forum` (unique pair) |
| `forum_discussion_subs` | Per-discussion subscribe/unsubscribe override | `forum`, `discussion`, `userid`, `preference` (timestamp, or -1 = unsubscribed) |
| `forum_digests` | Per-user per-forum digest preference | `userid`, `forum`, `maildigest` |
| `forum_queue` | Posts waiting for the daily digest | `userid`, `discussionid`, `postid` |
| `forum_read` | One row per user per post read | `userid`, `forumid`, `discussionid`, `postid`, `firstread`, `lastread` |
| `forum_track_prefs` | Forums a user has turned read tracking off for | `userid`, `forumid` |
| `forum_grades` | Whole-forum grade per student | `forum`, `itemnumber`, `userid`, `grade` |

Ratings live in core `rating` (`component='mod_forum'`, `ratingarea='post'`, `itemid=forum_posts.id`); attachments and inline images in core `files` (`mod_forum`, filearea `attachment` / `post`, `itemid=forum_posts.id`).

### 2.2 Relationships

- Declared: `forum_discussions.forum`, `forum_posts.discussion`, `forum_posts.parent` (self), `forum_subscriptions.forum`, `forum_discussion_subs.(forum, userid, discussion)`, `forum_digests.(userid, forum)`, `forum_queue.(discussionid, postid)`, `forum_grades.forum`.
- Not declared: `forum.course`, `forum_discussions.firstpost`, `forum_discussions.userid` and `groupid`, `forum_posts.userid`, `forum_posts.privatereplyto`, all of `forum_read` and `forum_track_prefs` (no keys at all), ratings and files.
- Circular link: discussion points to its first post (`firstpost`), first post points back to its discussion.

```mermaid
erDiagram
    course ||--o{ forum : contains
    forum ||--o{ forum_discussions : has
    forum_discussions ||--|{ forum_posts : contains
    forum_posts ||--o{ forum_posts : "replies to"
    forum_discussions ||--|| forum_posts : "firstpost"
    forum ||--o{ forum_subscriptions : subscribers
    forum ||--o{ forum_discussion_subs : "thread prefs"
    forum_discussions ||--o{ forum_discussion_subs : "thread prefs"
    forum ||--o{ forum_digests : "digest prefs"
    forum_posts ||--o{ forum_queue : "queued for digest"
    forum_posts ||--o{ forum_read : "read by"
    forum ||--o{ forum_track_prefs : "tracking off"
    forum ||--o{ forum_grades : "whole forum grade"
    forum_posts ||--o{ rating : "rated (polymorphic)"
    forum_posts ||--o{ files : "attachments (polymorphic)"
    user ||--o{ forum_posts : writes
    user ||--o{ forum_subscriptions : subscribes
    groups ||--o{ forum_discussions : "scoped to"

    forum {
        int id PK
        int course
        string type
        int forcesubscribe
        int trackingtype
        int assessed
        int scale
        int grade_forum
        int maxbytes
        int maxattachments
        int duedate
        int cutoffdate
        int lockdiscussionafter
    }
    forum_discussions {
        int id PK
        int forum FK
        int course
        string name
        int firstpost
        int userid
        int groupid
        int pinned
        int timelocked
        int timestart
        int timeend
        int timemodified
    }
    forum_posts {
        int id PK
        int discussion FK
        int parent FK
        int userid
        string subject
        text message
        string attachment
        int mailed
        int deleted
        int privatereplyto
        int wordcount
        int created
        int modified
    }
    forum_discussion_subs {
        int id PK
        int forum FK
        int discussion FK
        int userid FK
        int preference
    }
    forum_read {
        int id PK
        int userid
        int forumid
        int discussionid
        int postid
        int firstread
        int lastread
    }
    forum_grades {
        int id PK
        int forum FK
        int itemnumber
        int userid
        decimal grade
    }
    rating {
        int id PK
        int contextid
        string component
        string ratingarea
        int itemid
        int rating
        int userid
    }
```

### 2.3 Forum design problems

| Problem | Evidence |
| --- | --- |
| Read tracking stores one row per user per post; tables grow to hundreds of millions of rows and need a purge job (`forum_oldpostdays`) | `forum_read` (no keys declared, 4 indexes) |
| Magic numbers in place of enums | `forum.forcesubscribe` 0..3, `forum_discussion_subs.preference` = timestamp or -1, `forum_discussions.groupid = -1` for "all groups", `forum_posts.parent = 0` for first post |
| Duplicated data | `forum_discussions.course` duplicates `forum.course`; `forum_read.forumid` and `discussionid` duplicate what `postid` implies; `forum_discussion_subs.forum` duplicates the discussion's forum |
| Circular reference not declared | `forum_discussions.firstpost` (no key) vs `forum_posts.discussion` |
| Mail state stored on the post | `forum_posts.mailed`, `mailnow`; plus `forum_queue` for digests: notification delivery mixed into content tables |
| Attachment flag as string | `forum_posts.attachment` char, real files in polymorphic `files` |
| Soft delete only by flag, and message text kept | `forum_posts.deleted` |
| Legacy columns kept | `forum_posts.totalscore`, `forum.rsstype`, `forum.rssarticles` |
| Two grading systems in one table | `forum.assessed` + `scale` (ratings to grade item 0) vs `forum.grade_forum` (whole-forum grade item 1) |
| Private reply target is not an FK | `forum_posts.privatereplyto` |
| Int Unix timestamps | `created`, `modified`, `timestart`, `timeend`, `timelocked` |

---

## 3. Workshop (`mod_workshop`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `workshop` | Instance and phase settings (37 columns) | `course` (declared), `phase`, `strategy`, `evaluation`, `grade`, `gradinggrade`, `submissionstart/end`, `assessmentstart/end`, `useexamples`, `useselfassessment` |
| `workshop_submissions` | Student work and its aggregated grade; also example submissions | `workshopid`, `authorid`, `example`, `content`, `grade`, `gradeover`, `gradeoverby`, `published`, `late` |
| `workshop_assessments` | One reviewer assessing one submission | `submissionid`, `reviewerid`, `weight`, `grade`, `gradinggrade`, `gradinggradeover`, `feedbackauthor`, `feedbackreviewer` |
| `workshop_grades` | Per-criterion answers inside an assessment | `assessmentid`, `strategy`, `dimensionid` (points into one of four form tables), `grade`, `peercomment` |
| `workshop_aggregations` | Aggregated "grade for assessment" per reviewer | `workshopid`, `userid`, `gradinggrade` |
| `workshopform_accumulative` | Criteria for accumulative form | `workshopid`, `sort`, `description`, `grade`, `weight` |
| `workshopform_comments` | Criteria for comments-only form | `workshopid`, `sort`, `description` |
| `workshopform_numerrors` | Assertions for number-of-errors form | `workshopid`, `grade0`, `grade1`, `weight` |
| `workshopform_numerrors_map` | Errors count to grade mapping | `workshopid`, `nonegative`, `grade` |
| `workshopform_rubric` | Rubric criteria | `workshopid`, `sort`, `description` |
| `workshopform_rubric_levels` | Rubric levels | `dimensionid`, `grade`, `definition` |
| `workshopform_rubric_config` | Rubric layout | `workshopid`, `layout` |
| `workshopallocation_scheduled` | Scheduled random allocation | `workshopid`, `enabled`, `settings` (serialized), `resultlog` |
| `workshopeval_best_settings` | Strictness of comparison | `workshopid`, `comparison` |

Notable: `workshop_grades.dimensionid` is polymorphic (target table chosen by `strategy`); all grades stored 0 to 100 and rescaled in code; `workshopallocation_scheduled.settings` is a serialized blob.

---

## 4. Wiki (`mod_wiki`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `wiki` | Instance | `course`, `wikimode` (collaborative/individual), `firstpagetitle`, `defaultformat`, `forceformat`, `editbegin`, `editend` |
| `wiki_subwikis` | One wiki space per group and/or user | `wikiid`, `groupid`, `userid` (unique triple; 0 = none) |
| `wiki_pages` | Page with rendered cache | `subwikiid`, `title`, `cachedcontent`, `userid`, `pageviews`, `readonly` |
| `wiki_versions` | Every saved version | `pageid`, `content`, `contentformat`, `version`, `userid` |
| `wiki_links` | Page-to-page links incl. missing targets | `subwikiid`, `frompageid`, `topageid`, `tomissingpage` |
| `wiki_synonyms` | Alternate page titles | `subwikiid`, `pageid`, `pagesynonym` |
| `wiki_locks` | Edit locks | `pageid`, `sectionname`, `userid`, `lockedat` (no keys) |

Notable: `wiki_versions` stores the full text of every save (unbounded growth); `wiki_locks` has no keys; `wiki_pages.pageviews` is a hot counter on a content row.

---

## 5. Glossary (`mod_glossary`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `glossary` | Instance (28 columns) | `course`, `mainglossary`, `globalglossary`, `displayformat`, `defaultapproval`, `usedynalink`, `assessed`, `scale` |
| `glossary_entries` | Concept and definition | `glossaryid`, `userid`, `concept`, `definition`, `approved`, `sourceglossaryid`, `usedynalink`, `casesensitive`, `fullmatch` |
| `glossary_alias` | Keywords per entry | `entryid`, `alias` |
| `glossary_categories` | Categories | `glossaryid`, `name` |
| `glossary_entries_categories` | Entry-category join | `categoryid`, `entryid` |
| `glossary_formats` | Site-wide display format registry | `name`, `visible`, `showtabs` (comma list), `defaultmode` |

Notable: `glossary.displayformat` is a string matching `glossary_formats.name` (no key); `glossary_formats.showtabs` is a comma-separated list.

---

## 6. Database (`mod_data`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `data` | Instance with all templates inline (37 columns) | `course`, `singletemplate`, `listtemplate`, `addtemplate`, `csstemplate`, `jstemplate`, `approval`, `maxentries`, `config` |
| `data_fields` | Field definitions | `dataid`, `type`, `name`, `required`, `param1` to `param10` (meaning depends on type) |
| `data_records` | One entry | `dataid`, `userid`, `groupid`, `approved` |
| `data_content` | One value per record per field | `recordid`, `fieldid`, `content`, `content1` to `content4` |

Notable: textbook EAV; `param1..param10` and `content1..content4` change meaning by field type; HTML/JS templates stored as columns.

---

## 7. Choice (`mod_choice`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `choice` | Instance | `course`, `allowmultiple`, `limitanswers`, `showresults`, `publish`, `allowupdate`, `timeopen`, `timeclose` |
| `choice_options` | Options with capacity | `choiceid`, `text`, `maxanswers` |
| `choice_answers` | A user's pick | `choiceid`, `userid`, `optionid` |

Notable: no unique key on `(choiceid, userid, optionid)`; capacity limit enforced in PHP, so two students can over-fill an option under load.

---

## 8. Feedback (`mod_feedback`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `feedback` | Instance | `course`, `anonymous`, `multiple_submit`, `publish_stats`, `timeopen`, `timeclose`, `page_after_submit` |
| `feedback_item` | Question | `feedback`, `template`, `typ`, `presentation` (encoded options string), `position`, `required`, `dependitem`, `dependvalue` |
| `feedback_template` | Saved question set | `course`, `ispublic`, `name` |
| `feedback_completed` | Submitted response | `feedback`, `userid` (0 when anonymous), `random_response`, `anonymous_response`, `courseid` |
| `feedback_value` | Answer per item | `completed`, `item`, `course_id`, `value` (text) |
| `feedback_completedtmp`, `feedback_valuetmp` | Same shape, in-progress responses | `guestid` |
| `feedback_sitecourse_map` | Site-level feedback mapped to courses | `feedbackid`, `courseid` |

Notable: `feedback_item.presentation` packs options in a delimited string (`r>>>>>a|b|c`); duplicate tmp/final tables; `typ` abbreviation; `courseid` vs `course_id` naming in the same module.

---

## 9. Lesson (`mod_lesson`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `lesson` | Instance (42 columns) | `course`, `practice`, `retake`, `maxattempts`, `timelimit`, `available`, `deadline`, `password`, `dependency`, `conditions` (serialized) |
| `lesson_pages` | Page, doubly linked list | `lessonid`, `prevpageid`, `nextpageid`, `qtype`, `contents` |
| `lesson_answers` | Answers with jumps | `pageid`, `jumpto` (page id, or magic values: -1 next page, -9 end of lesson, 0 this page), `score`, `answer`, `response` |
| `lesson_attempts` | Each answer a user gave | `pageid`, `userid`, `answerid`, `retry`, `correct`, `useranswer` |
| `lesson_branch` | Content-page navigation history | `pageid`, `userid`, `retry`, `nextpageid` |
| `lesson_grades` | Grade per completed attempt | `lessonid`, `userid`, `grade`, `late`, `completed` |
| `lesson_timer` | Time spent | `lessonid`, `userid`, `starttime`, `lessontime` |
| `lesson_overrides` | User/group overrides incl. password | `lessonid`, `userid`, `groupid`, `deadline`, `timelimit`, `password` |

Notable: page order as a linked list (`prevpageid`/`nextpageid`) with no keys; negative magic numbers in `jumpto`; plaintext lesson password; `lesson.conditions` serialized.

---

## 10. SCORM (`mod_scorm`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `scorm` | Instance (41 columns) | `course`, `scormtype`, `reference`, `version`, `grademethod`, `whatgrade`, `maxattempt`, `sha1hash`, `revision`, display options |
| `scorm_scoes` | Each learning object (SCO) from the manifest | `scorm`, `manifest`, `organization`, `parent` (string identifier, not id), `identifier`, `launch`, `sortorder` |
| `scorm_scoes_data` | Extra manifest data per SCO | `scoid`, `name`, `value` |
| `scorm_attempt` | User attempt | `userid`, `scormid`, `attempt` |
| `scorm_element` | Dictionary of CMI element names | `element` (unique) |
| `scorm_scoes_value` | Tracked values per attempt per SCO | `attemptid`, `scoid`, `elementid`, `value` |
| `scorm_seq_objective`, `scorm_seq_mapinfo`, `scorm_seq_ruleconds`, `scorm_seq_rulecond`, `scorm_seq_rolluprule`, `scorm_seq_rolluprulecond` | SCORM 2004 sequencing model | `scoid` plus rule/condition fields |
| `scorm_aicc_session` | AICC HACP sessions | `userid`, `scormid`, `hacpsession`, `lessonstatus` |

Notable: tree stored with string `parent` identifiers; tracking is EAV; one typo in a column name (`scorm_seq_rulecond.refrencedobjective`).

---

## 11. External tool (`mod_lti`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `lti` | Activity instance | `course`, `typeid` (0 = manual config), `toolurl`, `resourcekey`, `password`, `instructorchoice*`, `instructorcustomparameters`, `launchcontainer`, `grade` |
| `lti_types` | Preconfigured tool | `name`, `baseurl`, `tooldomain`, `ltiversion`, `clientid` (unique, LTI 1.3), `course` (1 = site), `coursevisible`, `toolproxyid` |
| `lti_types_config` | Tool key-value config (incl. public key, keyset URL, secrets) | `typeid`, `name`, `value` (no keys declared) |
| `lti_types_categories` | Restrict tool to course categories | `typeid`, `categoryid` |
| `lti_coursevisible` | Per-course show/hide of a site tool | `typeid`, `courseid`, `coursevisible` |
| `lti_tool_proxies` | LTI 2.0 registrations (legacy) | `guid`, `secret`, `toolproxy` (JSON) |
| `lti_tool_settings` | LTI 2.0 tool settings at site/course/link | `toolproxyid`, `typeid`, `course`, `coursemoduleid`, `settings` |
| `lti_submission` | LTI 1.1 outcome submissions | `ltiid`, `userid`, `gradepercent`, `originalgrade` |
| `lti_access_tokens` | OAuth2 tokens for LTI Advantage services | `typeid`, `token`, `scope`, `validuntil` |
| `ltiservice_gradebookservices` | Line items created by AGS | `gradeitemid`, `courseid`, `ltilinkid`, `typeid`, `resourceid`, `tag` |

Notable: secrets in plain text (`lti.password`, `lti_tool_proxies.secret`, `lti_types_config` values); `lti_types.course = 1` means site-level; `lti_submission` has no keys.

---

## 12. BigBlueButton (`mod_bigbluebuttonbn`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `bigbluebuttonbn` | Room (46 columns) | `course`, `type`, `meetingid`, `moderatorpass`, `viewerpass`, `participants` (JSON in text), `record`, lock flags, `guestallowed`, `guestpassword`, completion engagement counters, `grade` |
| `bigbluebuttonbn_recordings` | Recording references | `bigbluebuttonbnid`, `courseid`, `groupid`, `recordingid`, `status`, `imported`, `importeddata` |
| `bigbluebuttonbn_logs` | Event log (create, join, leave, summary) | `courseid`, `bigbluebuttonbnid`, `userid`, `log`, `meta` (JSON text) |

Notable: plaintext meeting passwords; JSON in `text` columns; logs table with no keys and unbounded growth.

---

## 13. H5P (`mod_h5pactivity`)

| Table | Purpose | Key columns |
| --- | --- | --- |
| `h5pactivity` | Instance | `course` (declared), `grade`, `grademethod`, `enabletracking`, `reviewmode`, `displayoptions` (bitmask) |
| `h5pactivity_attempts` | xAPI attempt summary | `h5pactivityid`, `userid`, `attempt` (unique triple), `rawscore`, `maxscore`, `scaled`, `duration`, `completion`, `success` |
| `h5pactivity_attempts_results` | xAPI statement per sub-interaction | `attemptid`, `subcontent`, `interactiontype`, `correctpattern`, `response`, `additionals` |

Notable: the cleanest schema of the set (declared keys, unique constraint); `displayoptions` is a bitmask.

---

## Combined diagrams for the smaller modules

The brief caps diagrams at about 25 entities, so the "combined" view is split into three diagrams.

### A. Collaborative content: Wiki, Glossary, Database, Choice

```mermaid
erDiagram
    course ||--o{ wiki : contains
    wiki ||--o{ wiki_subwikis : "per group or user"
    wiki_subwikis ||--o{ wiki_pages : has
    wiki_pages ||--o{ wiki_versions : history
    wiki_pages ||--o{ wiki_links : "links from"
    wiki_pages ||--o{ wiki_synonyms : aliases
    wiki_pages ||--o{ wiki_locks : locks

    course ||--o{ glossary : contains
    glossary ||--o{ glossary_entries : has
    glossary ||--o{ glossary_categories : has
    glossary_entries ||--o{ glossary_alias : keywords
    glossary_entries ||--o{ glossary_entries_categories : tagged
    glossary_categories ||--o{ glossary_entries_categories : groups

    course ||--o{ data : contains
    data ||--o{ data_fields : defines
    data ||--o{ data_records : holds
    data_records ||--o{ data_content : values
    data_fields ||--o{ data_content : "value of"

    course ||--o{ choice : contains
    choice ||--o{ choice_options : offers
    choice_options ||--o{ choice_answers : picked
    user ||--o{ choice_answers : answers

    wiki_subwikis {
        int id PK
        int wikiid FK
        int groupid
        int userid
    }
    wiki_pages {
        int id PK
        int subwikiid FK
        string title
        text cachedcontent
        int pageviews
    }
    wiki_versions {
        int id PK
        int pageid FK
        text content
        int version
        int userid
    }
    glossary_entries {
        int id PK
        int glossaryid FK
        int userid
        string concept
        text definition
        int approved
    }
    data_fields {
        int id PK
        int dataid FK
        string type
        string name
        text param1
    }
    data_content {
        int id PK
        int recordid FK
        int fieldid FK
        text content
    }
    choice_options {
        int id PK
        int choiceid FK
        text optiontext
        int maxanswers
    }
    choice_answers {
        int id PK
        int choiceid FK
        int optionid FK
        int userid
    }
```

### B. Assessment-style modules: Workshop, Lesson, Feedback, H5P

```mermaid
erDiagram
    workshop ||--o{ workshop_submissions : receives
    workshop_submissions ||--o{ workshop_assessments : "reviewed in"
    workshop_assessments ||--o{ workshop_grades : "criterion scores"
    workshop ||--o{ workshop_aggregations : "assessment grades"
    workshop ||--o{ workshopform_rubric : "rubric criteria"
    workshopform_rubric ||--o{ workshopform_rubric_levels : levels
    workshop ||--o{ workshopform_accumulative : "accumulative criteria"
    workshop ||--o{ workshopallocation_scheduled : schedule

    lesson ||--o{ lesson_pages : has
    lesson_pages ||--o{ lesson_answers : "answers and jumps"
    lesson_pages ||--o{ lesson_attempts : "answered in"
    lesson ||--o{ lesson_grades : grades
    lesson ||--o{ lesson_timer : timers
    lesson ||--o{ lesson_overrides : overrides
    lesson_pages ||--o{ lesson_branch : "visited"

    feedback ||--o{ feedback_item : questions
    feedback ||--o{ feedback_completed : responses
    feedback_completed ||--o{ feedback_value : answers
    feedback_item ||--o{ feedback_value : "answer to"
    feedback_template ||--o{ feedback_item : "template items"
    feedback ||--o{ feedback_sitecourse_map : "mapped courses"

    h5pactivity ||--o{ h5pactivity_attempts : attempts
    h5pactivity_attempts ||--o{ h5pactivity_attempts_results : results

    workshop_submissions {
        int id PK
        int workshopid FK
        int authorid FK
        decimal grade
        decimal gradeover
        int example
    }
    workshop_assessments {
        int id PK
        int submissionid FK
        int reviewerid FK
        decimal grade
        decimal gradinggrade
    }
    workshop_grades {
        int id PK
        int assessmentid FK
        string strategy
        int dimensionid
        decimal grade
    }
    lesson_pages {
        int id PK
        int lessonid FK
        int prevpageid
        int nextpageid
        int qtype
    }
    lesson_answers {
        int id PK
        int pageid FK
        int jumpto
        int score
    }
    feedback_item {
        int id PK
        int feedback FK
        string typ
        text presentation
        int dependitem
    }
    feedback_value {
        int id PK
        int completed FK
        int item FK
        text value
    }
    h5pactivity_attempts {
        int id PK
        int h5pactivityid FK
        int userid
        int attempt
        decimal scaled
    }
```

### C. Integrations: SCORM, LTI, BigBlueButton

```mermaid
erDiagram
    scorm ||--o{ scorm_scoes : "learning objects"
    scorm_scoes ||--o{ scorm_scoes_data : "manifest data"
    scorm ||--o{ scorm_attempt : attempts
    scorm_attempt ||--o{ scorm_scoes_value : "tracked values"
    scorm_element ||--o{ scorm_scoes_value : "element name"
    scorm_scoes ||--o{ scorm_seq_objective : objectives
    scorm_seq_objective ||--o{ scorm_seq_mapinfo : maps
    scorm_scoes ||--o{ scorm_seq_ruleconds : rules
    scorm_seq_ruleconds ||--o{ scorm_seq_rulecond : conditions
    scorm_scoes ||--o{ scorm_seq_rolluprule : rollups
    scorm_seq_rolluprule ||--o{ scorm_seq_rolluprulecond : conditions
    scorm ||--o{ scorm_aicc_session : "AICC sessions"

    lti_types ||--o{ lti : "used by"
    lti_types ||--o{ lti_types_config : config
    lti_types ||--o{ lti_types_categories : "allowed in"
    lti_types ||--o{ lti_coursevisible : "course visibility"
    lti_types ||--o{ lti_access_tokens : tokens
    lti_tool_proxies ||--o{ lti_tool_settings : settings
    lti ||--o{ lti_submission : "outcomes 1.1"
    lti ||--o{ ltiservice_gradebookservices : "AGS line items"

    bigbluebuttonbn ||--o{ bigbluebuttonbn_recordings : recordings
    bigbluebuttonbn ||--o{ bigbluebuttonbn_logs : events

    scorm_scoes {
        int id PK
        int scorm FK
        string identifier
        string parent
        text launch
    }
    scorm_scoes_value {
        int id PK
        int attemptid FK
        int scoid FK
        int elementid FK
        text value
    }
    lti_types {
        int id PK
        string name
        text baseurl
        string ltiversion
        string clientid
        int course
    }
    lti {
        int id PK
        int course
        int typeid
        text toolurl
        int grade
    }
    bigbluebuttonbn {
        int id PK
        int course
        int type
        string meetingid
        text participants
        int record
    }
```

---

## Design problems across all activity modules

| # | Problem | Evidence |
| --- | --- | --- |
| 1 | Instance tables declare no FK to course, and nothing is enforced by the database | `assign`, `forum`, `glossary`, `data`, `choice`, `feedback`, `lesson`, `scorm`, `lti`, `bigbluebuttonbn`, `wiki` all `fks=0` in the inventory; XMLDB foreign keys are not created as constraints |
| 2 | Polymorphic links into core | `course_modules.(module, instance)`, `grade_items.(itemmodule, iteminstance, itemnumber)`, `files.(component, filearea, itemid)`, `rating.(component, ratingarea, itemid)`, `comments.(component, commentarea, itemid)`, `event.(modulename, instance)`; plus `workshop_grades.(strategy, dimensionid)` |
| 3 | Grade state duplicated between module and gradebook | `assign_grades.grade` + `grade_grades`; `forum_grades.grade` + `grade_grades`; `workshop_submissions.grade/gradeover`; `lesson_grades.grade`; `lti_submission.gradepercent`; `h5pactivity_attempts.scaled` |
| 4 | Key-value and EAV storage | `assign_plugin_config`, `lti_types_config`, `scorm_scoes_data`, `scorm_scoes_value`, `data_content`, `feedback_value` |
| 5 | Serialized or packed strings | `workshopallocation_scheduled.settings`, `lesson.conditions`, `feedback_item.presentation`, `glossary_formats.showtabs`, `bigbluebuttonbn.participants`, `bigbluebuttonbn_logs.meta`, `data.config` |
| 6 | Sentinel and magic values instead of NULL or enums | `assign_submission.userid=0`, `assign_grades.grade=-1`, negative `assign.grade` = scale, `forum.forcesubscribe` 0..3, `forum_discussions.groupid=-1`, `lesson_answers.jumpto` negatives, `lti_types.course=1` |
| 7 | Int Unix timestamps, no time zone | every `time*`, `duedate`, `cutoffdate` column |
| 8 | Wide instance tables with many boolean ints | `assign` 40, `lesson` 42, `scorm` 41, `bigbluebuttonbn` 46, `data` 37, `workshop` 37 |
| 9 | Unbounded growth tables with no partitioning | `forum_read`, `wiki_versions`, `bigbluebuttonbn_logs`, `scorm_scoes_value`, `lesson_attempts`, `h5pactivity_attempts_results` |
| 10 | Plaintext secrets | `lesson.password`, `lesson_overrides.password`, `lti.password`, `lti_tool_proxies.secret`, `bigbluebuttonbn.moderatorpass/viewerpass/guestpassword` |
| 11 | Duplicated overrides model per module | `assign_overrides`, `lesson_overrides` (and `quiz_overrides` elsewhere) with near-identical columns |
| 12 | Capacity and uniqueness enforced only in PHP | `choice_answers` (no unique key; `maxanswers` checked in code) |
| 13 | Inconsistent naming | `assignment` vs `assignid`; `grade` vs `gradeid`; `course` vs `courseid` vs `course_id` (feedback); `typ`; typo `refrencedobjective` |
| 14 | Delivery state mixed with content | `forum_posts.mailed`, `mailnow`; `assign_user_flags.mailed`; `forum_queue` |

---

## How Kani should do it

Principles (all inside one university database):

- Real foreign keys with explicit `ON DELETE` rules; no polymorphic `component + itemid` links.
- `timestamptz` for every time; `NULL` means "not set".
- Small enums as `text` with `CHECK` constraints (easier migrations than Postgres enum types).
- One `activities` table (Kani's course module) holding shared fields; each activity type has a 1:1 detail table keyed by `activity_id`.
- One `attachments` table (file metadata, storage key, checksum, mime, size) referenced through explicit join tables per owner, so every file has a real FK.
- Grades: the activity owns raw marks; the gradebook owns `grade_entries` with history. Write through an Action class, never two independent copies.
- Notifications are a shared subsystem (`notifications`, `notification_deliveries`), not columns on posts.

### Assignments (v1)

```text
activities                (id, course_id FK, section_id FK, type CHECK in ('assignment','quiz','page','discussion',...),
                           title, visible, available_from, available_until, position, created_at, updated_at, deleted_at)

assignments               (activity_id PK FK -> activities ON DELETE CASCADE,
                           instructions jsonb/text, opens_at, due_at, cutoff_at NULL, grade_by_at NULL,
                           max_points numeric(8,2) NULL, pass_points numeric NULL,
                           accepts_text bool, accepts_files bool, max_files smallint, max_file_bytes bigint,
                           allowed_extensions text[], word_limit int NULL,
                           require_submit bool default true, require_statement bool,
                           late_penalty_enabled bool, grades_released_at NULL,   -- v1 minimal workflow
                           group_mode text CHECK in ('none','group') default 'none',  -- schema ready, UI later
                           anonymous bool default false)

assignment_submissions    (id, assignment_id FK CASCADE, student_id FK users NULL, group_id FK groups NULL,
                           attempt smallint, is_latest bool,
                           status text CHECK in ('draft','submitted','reopened'),
                           online_text text NULL, submitted_at NULL, statement_accepted_at NULL,
                           submitted_by FK users,  -- teacher on behalf
                           CHECK ((student_id IS NULL) <> (group_id IS NULL)),
                           UNIQUE (assignment_id, student_id, attempt), UNIQUE (assignment_id, group_id, attempt),
                           partial UNIQUE index (assignment_id, student_id) WHERE is_latest)

submission_attachments    (submission_id FK CASCADE, attachment_id FK RESTRICT, position)

assignment_grades         (id, submission_id FK CASCADE, student_id FK,   -- one per member for group work
                           points numeric(8,2) NULL, penalty_percent numeric(5,2) default 0,
                           final_points numeric GENERATED or written by Action,
                           feedback text NULL, graded_by FK users, graded_at, notified_at NULL,
                           UNIQUE (submission_id, student_id))
grade_feedback_attachments(grade_id FK CASCADE, attachment_id FK)

assignment_overrides      (id, assignment_id FK CASCADE, student_id FK NULL, group_id FK NULL, priority smallint,
                           opens_at NULL, due_at NULL, cutoff_at NULL, reason text, created_by FK,
                           CHECK ((student_id IS NULL) <> (group_id IS NULL)),
                           UNIQUE (assignment_id, student_id), UNIQUE (assignment_id, group_id))
                           -- one mechanism for extensions and overrides (Moodle has two)

submission_locks          or a locked_at column on the latest submission

late_penalty_rules        (id, scope_type CHECK in ('university','faculty','department','course','activity'),
                           faculty_id/department_id/course_id/activity_id FK NULL (exactly one set, CHECK),
                           late_up_to interval NULL (NULL = final rule), penalty_percent numeric(5,2), position)
                           -- resolve nearest scope at grading time; store the applied percent on the grade
```

Grading queue query: latest submissions where `status='submitted'` and no grade, ordered by `submitted_at`; index `(assignment_id, status, submitted_at) WHERE is_latest`. Effective due date = `COALESCE(user override, highest-priority group override, assignment.due_at)`; compute once in a SQL view or a Query Builder scope, not per row in PHP.

Later-ready columns, not v1 UI: `anonymous` plus an `assignment_anonymous_ids (assignment_id, student_id, code)` table with random codes (not row ids); `assignment_marks (grade_id, marker_id, points, state)` for multi-marker; `assignment_marker_allocations`; `assignment_grade_states` if a full workflow is needed.

PDF annotations later: `annotation_sets (grade_id, attachment_id, marker_id)` with one `jsonb` document per page set, instead of three row-per-shape tables.

### Discussions (v1)

```text
discussion_boards   (activity_id PK FK -> activities CASCADE,
                     kind text CHECK in ('announcements','discussion'),
                     single_topic bool default false, students_can_start bool,
                     max_attachments smallint, max_attachment_bytes bigint,
                     subscription text CHECK in ('forced','auto','optional') ,
                     group_mode text CHECK in ('none','separate','visible'))

discussion_threads  (id, board_id FK CASCADE, group_id FK NULL, author_id FK users,
                     title, pinned_at NULL, locked_at NULL, hidden_at NULL,
                     last_post_at timestamptz, reply_count int,   -- maintained by Action, used for lists
                     created_at, updated_at, deleted_at)

discussion_posts    (id, thread_id FK CASCADE, parent_id FK discussion_posts NULL ON DELETE SET NULL,
                     author_id FK users, body text, body_format, private_to_user_id FK users NULL,
                     editable_until timestamptz, edited_at NULL, deleted_at NULL, deleted_by FK NULL,
                     search tsvector GENERATED, created_at)
                     -- index (thread_id, created_at); GIN on search
                     -- first post = MIN(created_at) or is_opening bool; no circular FK

post_attachments    (post_id FK CASCADE, attachment_id FK)

discussion_follows  (user_id FK, thread_id FK, state text CHECK in ('following','muted'), PRIMARY KEY (user_id, thread_id))
board_subscriptions (user_id FK, board_id FK, PRIMARY KEY (user_id, board_id))   -- only for 'optional'/'auto' opt-outs

discussion_reads    (user_id FK, thread_id FK, last_read_at timestamptz, PRIMARY KEY (user_id, thread_id))
                     -- one row per user per thread, not per post; unread = posts newer than last_read_at

post_reports        (id, post_id FK CASCADE, reporter_id FK, reason, resolved_by FK NULL, resolved_at NULL)
```

Notifications for new posts go through the shared notification tables after the edit window ends (a delayed queued job), so `mailed`/`mailnow` columns are not needed.

### Smaller modules (when built)

- Choice: `polls`, `poll_options (capacity int)`, `poll_answers` with `UNIQUE (poll_id, user_id, option_id)` and capacity enforced in a transaction with `SELECT ... FOR UPDATE` on the option row (or a counter with a `CHECK (taken <= capacity)`).
- Feedback/surveys: `surveys`, `survey_questions (type CHECK, options jsonb, depends_on_question_id FK, depends_on_value)`, `survey_responses (respondent_id NULL when anonymous, anonymous_code)`, `survey_answers (response_id, question_id, value jsonb)`; drafts as `status='draft'` on the same response row, not twin tables.
- Overrides: one generic pattern reused by assignments, quizzes and lessons (same column set), not copy-pasted tables with different names.
- LTI 1.3: `lti_tools (client_id UNIQUE, deployment_id, jwks_url, ...)` with secrets encrypted by Laravel's encrypter; external grade items as ordinary Kani grade items with `source='lti'`.
- Logs and tracking (`h5p results`, `scorm values`, meeting logs): range-partition by month on `created_at`, with a retention policy.
- Rich config: typed columns for anything that changes behaviour; `jsonb` only for display-only or tool-specific options (`lti_tools.custom_params`, `h5p.display_options`).
