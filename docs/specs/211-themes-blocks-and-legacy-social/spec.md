# Themes, blocks and legacy social features

Spec ID: 211 | Status: Draft | Version scope: not planned (per-item verdicts in section 3) | Depends on: 001 (accounts, preferences), 002 (roles, abilities), 003 (enrolment), 010 (courses), 011 (rich text), 020 and 021 (assignments), 040 (gradebook), 050 (notifications), 051 (discussions), 052 (dashboard widgets), 060 (audit log), 061 (branding, settings), 062 (fixed reports and export framework)

## 1. Summary

Moodle carries a long tail of subsystems that Kani deliberately does not copy: switchable themes with raw SCSS, a block system that lets anyone place widgets on any page, personal blogs, teacher notes about students, a generic "comment on anything" API, portfolio export, RSS feeds, Moodle Network (MNet), payments and enrolment fees, grade outcomes, ratings, and a custom report builder. This spec reads each one in Moodle 5.3.2, gives a verdict, and, where a realistic Kani version could be wanted later, writes a minimal design (requirements, tables, tests) so the decision can be revisited without new research. Items with "never" get the evidence and the replacement only.

## 2. Why not planned, and what would change that

- **Usage.** kani-mapping section 4 lists MNet, portfolios, RSS, blogs, payments, outcomes and the block system under "never"; teacher notes, external feed widgets and a report builder appear under "later". None appear in community demand for regional universities.
- **Cost and risk.** Each generic subsystem multiplies screens, permissions and privacy duties (blogs and comments attract spam: Moodle ships `public/admin/tool/spamcleaner` for that). Kani's v1 already replaces most of them with specific, simpler features (fixed widgets, branding tokens, announcements, fixed reports).
- **What would change it, per item:** see the "Would change if" column in section 3. The two most likely to move to "later" are teacher notes about students (advisers) and scheduled delivery of fixed reports (deans); payments move only if Kani enters the training-centre market (brief, "Later markets").
- **Alternatives:** branding settings (061) instead of themes; dashboard widgets (052) instead of blocks; announcements and discussions (051) instead of blogs and comments; ZIP download of materials and the privacy export instead of portfolios; iCal and notifications (052, 050) instead of RSS; SSO (100) instead of MNet; 062 exports instead of a report builder.

## 3. Verdicts

| # | Item | Moodle 5.3.2 | Kani verdict | Kani replacement | Would change if |
| --- | --- | --- | --- | --- | --- |
| 3.1 | Themes | Boost only (Classic removed); presets, brand colour, raw SCSS, course/category/user themes | Not planned | 061 branding (accent token, logos), Classic and Modern styles, Paper and Night themes | A university insists on a fully custom look; even then offer more tokens, never raw CSS |
| 3.2 | Blocks | 48 block plugins, any region on any page, per-page instances | Not planned | 052 fixed dashboard widgets; fixed course side panel | Users ask to reorder or hide widgets (minimal US-1) |
| 3.3 | Blogs | On by default, site-level visibility, external RSS blogs | Never | 051 discussions | No realistic trigger |
| 3.4 | Notes about students | Personal, course and site notes in the shared `post` table | Not planned; first candidate for later | None in v1 | Advisers or student affairs ask for it (minimal US-2, US-3) |
| 3.5 | Comments | Generic `comments` table on any context and area | Generic: never. Submission comment thread: later (020 out of scope) | 021 feedback comments | Students ask to reply to feedback (minimal US-4) |
| 3.6 | Portfolio | Off by default; download, Google Docs, Flickr | Never | ZIP downloads (021, 011) and the privacy export (later privacy spec) | No realistic trigger |
| 3.7 | RSS | Off by default; feeds per forum, glossary, data, blog; `rss_client` block | Never (publishing); external feed widget not planned | iCal (052), notifications (050) | A faculty wants a news feed widget on a course |
| 3.8 | MNet | Off by default; XML-RPC between Moodle sites; 11 tables | Never | SSO (100), course copy (012) | No realistic trigger |
| 3.9 | Payments and enrolment fees | PayPal only; `enrol_fee` | Not planned for universities; later for training centres | SIS and finance systems handle fees | Training-centre or short-course market (minimal US-5, US-6) |
| 3.10 | Outcomes | Off by default; extra grade items per outcome | Never | Competencies (later spec) if ever | No realistic trigger |
| 3.11 | Ratings | Rating API (average, count, max, min, sum) feeding grades | Not planned | Graded discussions not in v1; teacher "endorse" mark is the minimal option | Teachers ask to grade participation in discussions (minimal US-7) |
| 3.12 | Report builder | Custom reports from 18 datasources, audiences, schedules | Not planned (custom builder); scheduled delivery of fixed reports: later | 062 fixed reports with Excel export | Deans ask for reports by email every week (minimal US-8) |

## 4. Users and roles

| Role | Relevance |
| --- | --- |
| site_admin | Branding (061), enables any minimal item below, configures payment gateways (3.9) |
| registrar | Notes at unit level (3.4), report schedules (3.12), fee reconciliation (3.9) |
| org_manager, org_viewer | Report schedules for their subtree (3.12); unit notes when allowed (3.4) |
| teacher | Course notes (3.4), submission comments (3.5), endorse posts (3.11), course fee (3.9, training centres only) |
| assistant | Submission comments within grading rights (3.5); course notes read when the course switch allows |
| student | Reorders dashboard widgets (3.2), replies on submission comments (3.5), pays a course fee (3.9) |
| guest | Nothing (Moodle lets guests read comments by default; Kani does not) |

## 5. User stories (minimal versions only)

### US-1 (P3) Reorder and hide my dashboard widgets (3.2)
As a student, I want to hide the "Recent announcements" widget and put "Deadlines" first, so that my dashboard fits how I work.

Acceptance scenarios:
1. Given the 052 dashboard with widgets `deadlines`, `announcements`, `courses`, When I choose "Customise", drag `courses` above `announcements` and switch `announcements` off, Then my order is saved in `users.preferences.dashboard` as `["deadlines","courses"]` with `hidden: ["announcements"]`.
2. Given a widget is marked required by the site (`deadlines` by default), Then it cannot be hidden ("This section is required by your university").
3. Given a new widget is added in a later release, Then it appears at the end of my list without resetting my order.

### US-2 (P3) Private note about a student (3.4)
As a teacher, I want to write a private note about a student, so that I remember a conversation without telling anyone else.

Acceptance scenarios:
1. Given I teach CS201 and Rawa is a student, When I open Rawa's course profile > Notes > "Add note", write "Asked for extension, family illness, 2027-03-04" and choose visibility "Only me", Then the note is saved with visibility `private` and only I see it.
2. Given another teacher of CS201 opens Rawa's notes, Then they do not see my private note.

### US-3 (P3) Course note shared with co-teachers (3.4)
As a teacher, I want a course note visible to the other teachers and assistants of the course, so that we act consistently.

Acceptance scenarios:
1. Given visibility "Course staff", Then teachers of CS201 see the note, assistants see it only if `assistants_see_student_notes` is on (default off), and students never see it.
2. Given Rawa's membership in CS201 ends, Then the note stays readable to course staff for `notes.retention_days_after_course_end` (default 365), then is deleted.
3. Given Rawa requests a copy of her personal data (later privacy spec), Then course and unit notes about her are included; private notes are included too (Kani rule: a note about a person is that person's data).

### US-4 (P3) Reply to feedback on my submission (3.5)
As a student, I want to ask a question under my assignment feedback, so that I can understand the grade without email.

Acceptance scenarios:
1. Given my grade and feedback for Essay 1 are released, When I write "Could you explain the citation issue in paragraph 2?" under the feedback, Then a submission comment is saved and the grader gets `assignment.comment_added` (in-app, email on).
2. Given the grade is not released, Then the comment box is hidden.
3. Given the teacher replies, Then I get `assignment.comment_added` and the thread shows both messages with times in my time zone.
4. Given 7 days have passed since my comment, Then I can no longer edit it; I can still delete it (shown as "Comment deleted").

### US-5 (P3) Pay a course fee (3.9, training centres)
As a learner at a training centre, I want to pay the course fee online with ZainCash, so that I am enrolled at once.

Acceptance scenarios:
1. Given course "Excel for Accountants" with fee 75,000 IQD and enrolment period 60 days, When I press "Enrol: 75,000 IQD", choose ZainCash and complete payment, Then the gateway's signed callback marks the payment `paid`, I am enrolled as student from now for 60 days, and I receive `payment.receipt` with the receipt number `KNI-2027-000154`.
2. Given I close the browser after paying but before returning to Kani, Then the gateway callback still enrols me within 1 minute.
3. Given the callback amount is 7,500 IQD instead of 75,000 IQD, Then the payment is marked `amount_mismatch`, I am not enrolled, and the registrar is alerted.
4. Given the payment succeeds but enrolment fails (course archived meanwhile), Then the payment is `paid_not_delivered`, the registrar gets an alert with "Refund or enrol manually", and I see "Your payment was received; the centre will contact you".

### US-6 (P3) Reconcile payments (3.9)
As a registrar at a training centre, I want a payment list I can match with the gateway statement, so that no money is lost.

Acceptance scenarios:
1. When I open Administration > Payments for March 2027, Then I see each payment with receipt number, learner, course, amount in IQD, gateway, gateway reference, status and time, totals per status, and Excel export.

### US-7 (P3) Endorse a helpful reply (3.11)
As a teacher, I want to mark a student's discussion reply as endorsed, so that others find the good answer.

Acceptance scenarios:
1. Given a reply by Hevi in "Week 3 questions", When I press "Endorse", Then the reply shows "Endorsed by Dr Shivan" and moves to the top of the thread for everyone, and Hevi gets `discussion.post_endorsed` (in-app).
2. Given a student, Then the Endorse button is not shown.

### US-8 (P3) Weekly report by email (3.12)
As a dean (org_manager), I want R4 "Enrolment per org unit" for my college sent as Excel every Sunday at 08:00, so that I see the numbers without logging in.

Acceptance scenarios:
1. Given I open R4 with filter "College of Science, this term" and press "Schedule", choose weekly, Sunday, 08:00, format XLSX, recipients "me", Then a schedule is saved and runs next on Sunday 08:00 site time.
2. When it runs, Then the report is generated with my permissions at run time (never another user's), stored as a 062 export, and I receive `report.scheduled_ready` with a download link valid 7 days (no attachment with student data in the email).
3. Given I lose the org_manager role, Then the schedule is paused with reason "Owner no longer has access" and nothing is sent.
4. Given I add another dean as recipient, Then I see "Recipients receive a link and must sign in; they see only what their own role allows".

## 6. Functional requirements by item

### 6.1 Themes (verdict: not planned)

Moodle behaviour (evidence):
- 5.3 ships only `theme/boost` (Classic was removed, `theme/UPGRADING.md`). Boost settings: preset SCSS files, `brandcolor`, `backgroundimage`, `loginbackgroundimage`, raw `scsspre` and `scss`, `unaddableblocks` (default `navigation,settings,course_list`) (`public/theme/boost/settings.php`).
- Site settings allow per-user, per-course, per-category and per-cohort themes (`allowuserthemes`, `allowcoursethemes`, `allowcategorythemes`, `allowcohortthemes`) and `themedesignermode` (`public/admin/settings/appearance.php`).

Kani:
- FR-001 Kani MUST NOT offer theme switching, theme upload, raw CSS or SCSS fields, or per-course themes. Kani differs: raw SCSS breaks right-to-left layouts and the design system (061 FR-013 already forbids free colours).
- FR-002 Visual customisation MUST stay within 061 branding (logos, favicon, login background, accent token), the two interface styles (Classic, Modern) and the two colour themes (Paper, Night). Any new customisation MUST be a design-system token with an AA contrast test.
- FR-003 If per-college branding is ever wanted, it MUST be a logo and accent token per top-level org unit (`org_unit_branding`), applied on course pages of that college only, never a different layout.

### 6.2 Blocks (verdict: not planned; minimal widget preferences)

Moodle behaviour:
- 48 block plugins (`public/blocks/`), placed per page through `block_instances` (`blockname`, `parentcontextid`, `showinsubcontexts`, `requiredbytheme`, `pagetypepattern`, `subpagepattern`, `defaultregion`, `defaultweight`, `configdata`) and `block_positions`; `configdata` is `base64_encode(serialize($data))` (`block_base::instance_config_save()` in `public/blocks/moodleblock.class.php`), read with `unserialize_object()`.
- Teachers add blocks such as HTML, Comments, Online users, Recent activity to courses; the dashboard is built from blocks (`myoverview`, `timeline`, `calendar_month`, `recentlyaccessedcourses`).

Kani:
- FR-004 Kani MUST NOT have a block system: no runtime placement of widgets on arbitrary pages, no per-page instances, no serialised configuration.
- FR-005 Dashboard widgets MUST be a fixed code-defined set (052). A user MAY reorder and hide widgets (US-1), stored in `users.preferences.dashboard` (001's JSONB preferences, validated by a DTO): `order` (list of widget keys), `hidden` (list). Site setting `dashboard.required_widgets` (default [`deadlines`]) MUST prevent hiding.
- FR-006 Unknown widget keys in a stored preference MUST be ignored; new widgets MUST be appended at the end.
- FR-007 The course page MUST have a fixed side panel (Classic) or summary cards (Modern): course announcements (051), upcoming deadlines in the course (052), teachers and contact. Teachers MAY hide the panel sections per course; they MUST NOT add custom HTML widgets (use a page or the course description, 011).

### 6.3 Blogs (verdict: never)

Moodle behaviour: `enableblogs` default on (`public/admin/settings/subsystems.php`); `bloglevel` default 4 (`BLOG_SITE_LEVEL`, all signed-in users see entries; 5 = `BLOG_GLOBAL_LEVEL` makes them public on the web, `public/lib/moodlelib.php`); `useexternalblogs` default on, importing external RSS blogs into a user's blog (`maxexternalblogsperuser` 1); entries in the shared `post` table with `module = 'blog'`, linked to courses through `blog_association` (`public/blog/lib.php`, `public/admin/settings/appearance.php`).

Kani:
- FR-008 Kani MUST NOT provide personal blogs. Reflective writing tasks MUST use assignments with online text (020); public sharing MUST use course discussions (051).

### 6.4 Notes about students (verdict: not planned; first candidate for later)

Moodle behaviour:
- States `draft` (personal), `public` (course) and `site` (`NOTES_STATE_*` in `public/notes/lib.php`), stored in `post` with `module = 'notes'`, where `userid` is the student the note is about and `usermodified` the author.
- `moodle/notes:view` and `moodle/notes:manage` allow teacher, editingteacher and manager (`public/lib/db/access.php`); students cannot see notes about themselves; `enablenotes` default on.
- Course reset with "Delete notes" calls `note_delete_all()`, which deletes every note of the course, including site-level notes attached to it (`public/lib/moodlelib.php reset_course_userdata()`).

Kani (minimal version):
- FR-009 Notes MUST be off by default (`features.student_notes` = false).
- FR-010 A note MUST have: student, author, visibility (`private`, `course`, `unit`), a course (required for `private` and `course`), an org unit (required for `unit`), plain text body 1 to 2,000 characters, created and updated times.
- FR-011 `private` notes MUST be visible to the author only; `course` notes to active teachers of the course and, when `assistants_see_student_notes` is on, to assistants (group limits apply); `unit` notes to org_managers of that unit and above and to registrars.
- FR-012 Students MUST NOT see notes in the interface, but notes MUST be included in their personal data export and erased by anonymisation (001).
- FR-013 Authors MAY edit their notes for 24 hours; after that, changes create a new version (old text kept in `student_note_versions`) so a note cannot be silently rewritten.
- FR-014 Course reset or copy (012) MUST NOT delete or copy notes. Notes MUST be deleted `notes.retention_days_after_course_end` (default 365) after the course's end date (course and private notes) or after the student's last active membership in the unit (unit notes).
- FR-015 Creating, editing and deleting notes MUST be audited (long retention); viewing a student's notes MUST be audited at standard retention.

### 6.5 Comments (verdict: generic never; submission comment thread later)

Moodle behaviour: a generic API (`public/comment/lib.php`) and table `comments` keyed by `contextid + component + commentarea + itemid`; used by the Comments block, blogs, assignment submission comments, glossary and database entries, learning plans. `usecomments` default on. `moodle/comment:view` is allowed for `guest` and `frontpage` archetypes, `moodle/comment:post` for user, student, teacher; `moodle/comment:delete` for editingteacher and manager (`public/lib/db/access.php`).

Kani (minimal version, submission comments only):
- FR-016 Kani MUST NOT provide a generic polymorphic comment table.
- FR-017 A submission comment thread MAY be added to assignments (020 lists it as later): a student MAY comment only on their own submission (or their group's, 108) after the grade is released, or before release when the assignment setting `comments_before_release` is on (default off); graders of that student MAY comment at any time.
- FR-018 Comments MUST be plain text 1 to 2,000 characters, editable by the author for 15 minutes, deletable by the author at any time (soft delete: "Comment deleted"); teachers MAY hide a comment with a reason.
- FR-019 Each new comment MUST notify the other side: the student when a grader comments; the graders who graded the submission (or all graders when none) when the student comments (050 type `assignment.comment_added`, in-app and email, digestible).
- FR-020 Comments MUST NOT be visible to guests or other students.

### 6.6 Portfolio (verdict: never)

Moodle behaviour: `enableportfolios` default off; plugins `download`, `googledocs`, `flickr` (`public/portfolio/`); exports forum posts, assignment submissions and glossary entries; Mahara export relied on MNet.

Kani:
- FR-021 Kani MUST NOT provide portfolio export. Students download their own submissions and feedback files (021) and course materials as ZIP (kani-mapping "small" item); a full personal export belongs to the later privacy spec.

### 6.7 RSS (verdict: never for publishing; external feed widget not planned)

Moodle behaviour: `enablerssfeeds` default off; feeds per forum, glossary, database and blog, protected by a per-user secret key in `user_private_key` (script `rss`); the `rss_client` block fetches external feeds on a scheduled task with retry backoff (`public/blocks/rss_client/classes/task/refreshfeeds.php`).

Kani:
- FR-022 Kani MUST NOT publish RSS feeds. Deadlines are published by the private iCal feed (052); new content and announcements reach users by notifications (050).
- FR-023 If an external feed widget is ever added, it MUST fetch server-side on a schedule (never from the browser), allow only http and https, cap at 20 items, strip HTML to plain text and links, and block private network addresses (SSRF protection).

### 6.8 MNet (verdict: never)

Moodle behaviour: `mnet_dispatcher_mode` default `off` (`public/admin/settings/subsystems.php`); XML-RPC between Moodle and Mahara sites for roaming single sign-on and remote enrolment (`public/mnet/`, `public/mnet/xmlrpc/`); 11 `mnet_*` tables with almost no keys.

Kani:
- FR-024 Kani MUST NOT implement MNet. Cross-site sign-in uses SSO (100); moving courses between universities uses course backup import (later .mbz spec).

### 6.9 Payments and enrolment fees (verdict: not planned for universities; later for training centres)

Moodle behaviour:
- Payment accounts per context with gateways per account; core gateway PayPal only (`public/payment/gateway/paypal/`); supported currencies are the union of enabled gateways' lists (`helper::get_supported_currencies()`), and PayPal's list has no IQD.
- `enrol_fee` stores cost, currency and account (`customint1`) on the enrolment instance; `deliver_order()` enrols with `enrolperiod` from now (`public/enrol/fee/classes/payment/service_provider.php`).
- `payments.amount` is `char(20)` and there is no status column: a row is written only after a successful capture (`helper::save_payment()`, `public/lib/db/install.xml`).
- The PayPal flow is driven by the browser: `transaction_complete::execute()` checks the order, compares `$item['amount']['value'] == $amount` (loose comparison of a string with a float), captures the money, then saves the payment and delivers the enrolment inside a `try`; an exception after capture only calls `debugging()` and returns "internal error", leaving a charged user without enrolment or payment row.
- `helper::get_rounded_cost()` applies the gateway surcharge percent, formats the amount with the current language's CLDR locale and parses it back, so rounding depends on the viewer's language.

Kani (minimal version, training-centre market only):
- FR-025 Payments MUST be off by default and MUST NOT be offered on university installs unless `features.payments` is turned on by site_admin.
- FR-026 Gateways MUST implement a `PaymentGateway` interface (`createCheckout`, `verifyCallback`, `fetchStatus`, `refund`) with drivers for gateways usable in Iraq (candidates: FIB, ZainCash, Qi Card or FastPay; to confirm) and `fake` for tests. Gateway secrets MUST be encrypted settings (061 FR-051).
- FR-027 Amounts MUST be stored as integer minor units with an ISO 4217 currency (`IQD` default, `USD` allowed). IQD amounts MUST be whole dinars (minor unit 0 in practice, although ISO lists 3); display uses Western digits with thousands separators (`75,000 IQD`).
- FR-028 A payment MUST be created as `pending` before redirecting to the gateway, with a unique receipt number `KNI-{year}-{6-digit sequence}`; the result MUST be confirmed by the gateway's signed server callback or by polling `fetchStatus`, never by the browser return alone.
- FR-029 Confirmation MUST compare the paid amount and currency exactly (integers) with the payment row; a mismatch MUST set `amount_mismatch` and alert the registrar.
- FR-030 Marking `paid` and enrolling MUST happen in one database transaction through 003's enrol Action (source `payment`); if enrolment fails, the payment MUST become `paid_not_delivered` and alert the registrar. Duplicate callbacks MUST be idempotent (unique gateway reference).
- FR-031 Refunds MUST be recorded as `refunded` with amount, reason and actor; a refund MUST NOT end the enrolment automatically (the registrar chooses).
- FR-032 A scheduled job MUST poll `pending` payments older than 15 minutes and expire them after 24 hours.

### 6.10 Outcomes (verdict: never)

Moodle behaviour: `enableoutcomes` default off; `grade_outcomes` (course or site, `scaleid`) create extra grade items per activity linked to a scale (`public/lib/grade/grade_outcome.php`, `public/grade/edit/outcome/`); largely superseded by competencies.

Kani:
- FR-033 Kani MUST NOT implement outcomes. Learning-outcome tracking, if ever needed for accreditation, belongs to a competencies spec.

### 6.11 Ratings (verdict: not planned; endorse mark as minimal option)

Moodle behaviour: a rating API (`public/rating/lib.php`) used by forum, glossary and database; aggregation `RATING_AGGREGATE_NONE` 0, `AVERAGE` 1, `COUNT` 2, `MAXIMUM` 3, `MINIMUM` 4, `SUM` 5; a time window `assesstimestart` and `assesstimefinish` limits which items may be rated by item creation time; aggregated ratings become the forum grade through `rating_manager::get_user_grades()` (`public/mod/forum/lib.php forum_update_grades()`).

Kani:
- FR-034 Kani MUST NOT provide peer or teacher ratings that feed grades. Participation marks, if needed, are entered as a manual gradebook item (040).
- FR-035 Teachers and assistants MAY "endorse" a discussion reply (051): one flag per post with endorser and time; endorsed replies sort first; endorsement MUST NOT affect grades.

### 6.12 Report builder (verdict: custom builder not planned; scheduled fixed reports later)

Moodle behaviour:
- Custom reports built from datasources (18 `datasource` classes in core), with columns, conditions, filters, audiences and schedules (`public/reportbuilder/`); `enablecustomreports` default on; `customreportslimit` default 0 (no limit); capabilities `moodle/reportbuilder:view`, `viewall`, `edit`, `editall`, `scheduleviewas`.
- Schedules recur none, hourly, daily, weekdays, weekly, monthly or annually and can run "as the creator", "as the recipient" or "as a chosen user" (`REPORT_VIEWAS_CREATOR`, `REPORT_VIEWAS_RECIPIENT`, `REPORT_VIEWAS_USER` in `public/reportbuilder/classes/local/models/schedule.php`), so recipients can receive data with someone else's permissions, and the report file is emailed as an attachment.

Kani (minimal version):
- FR-036 Kani MUST NOT provide a custom report designer in this scope; reports stay the fixed set in 062.
- FR-037 An owner MAY schedule any 062 report they can view, with saved filters, format XLSX or CSV, recurrence `daily`, `weekly` (weekday) or `monthly` (day 1 to 28), and a time in the site time zone.
- FR-038 A scheduled run MUST execute with the owner's permissions at run time; if the owner can no longer view the report, the schedule MUST pause with a reason. There MUST be no "run as another user".
- FR-039 Recipients MUST be signed-in Kani users; they receive `report.scheduled_ready` with a link to the stored export, and opening it MUST check their own permission to view that report and filters (a recipient without permission sees "You do not have access to this report"). Files MUST NOT be attached to emails.
- FR-040 Runs MUST use the 062 export pipeline on the `reports` queue, never during an exam window (wait up to 6 hours), with at most 20 active schedules per owner.

## 7. Business rules and calculations

### Payment states (3.9)

```mermaid
stateDiagram-v2
    [*] --> pending: checkout created
    pending --> paid: signed callback or poll, exact amount
    pending --> amount_mismatch: amount or currency differs
    pending --> failed: gateway declined
    pending --> expired: 24 hours without result
    paid --> paid_not_delivered: enrolment failed in same transaction (rolled back separately)
    paid_not_delivered --> paid: registrar enrols manually
    paid --> refunded: registrar refund
    paid_not_delivered --> refunded
    amount_mismatch --> refunded
```

### Receipt number

`KNI-` + 4-digit year of `paid_at` in site time zone + `-` + a 6-digit per-year sequence (PostgreSQL sequence reset by year via a `payment_receipt_counters` row locked `FOR UPDATE`).

### Report schedule next run (3.12)

- daily: next occurrence of `time` after now.
- weekly: next `weekday` at `time` after now.
- monthly: next `day_of_month` (1 to 28) at `time` after now.
All in the site time zone (061, default `Asia/Baghdad`, no daylight saving), stored as `timestamptz`.

### Notes retention (3.4)

`delete_after = course.end_date + notes.retention_days_after_course_end` for `private` and `course`; for `unit`, `last_active_membership_end_in_unit + retention`. Daily purge job.

## 8. Permissions

| Action | Roles allowed | Scope |
| --- | --- | --- |
| Change branding | site_admin | site (061) |
| Reorder and hide own dashboard widgets | every signed-in user | own |
| Set required widgets | site_admin | site |
| Write private or course note | teacher | course |
| Read course notes | teacher; assistant when `assistants_see_student_notes` | course |
| Write and read unit notes | org_manager (own unit and below), registrar, site_admin | org unit |
| Comment on a submission | the student (own or group submission); graders of that student | course |
| Hide a submission comment | teacher | course |
| Configure payment gateways, refund | site_admin (gateways); registrar (refund, reconcile) | site |
| Set a course fee | site_admin, registrar | course |
| Pay a fee | any signed-in user (self) | own |
| Endorse a reply | teacher, assistant | course |
| Schedule a fixed report | anyone who may view that report (062) | per 062 |

New abilities for 002 (only if the matching item is built): `notes.write_course`, `notes.read_course`, `notes.manage_unit`, `submission_comments.post`, `submission_comments.moderate`, `payments.manage`, `payments.reconcile`, `discussions.endorse`, `reports.schedule`.

## 9. Data model (minimal versions only)

```sql
-- 3.4 Notes about students
create table student_notes (
  id           bigint generated always as identity primary key,
  student_id   bigint not null references users(id) on delete cascade,
  author_id    bigint references users(id) on delete set null,
  visibility   text not null check (visibility in ('private','course','unit')),
  course_id    bigint references courses(id) on delete cascade,
  org_unit_id  bigint references org_units(id) on delete cascade,
  body         text not null check (length(body) between 1 and 2000),
  delete_after timestamptz,
  created_at   timestamptz not null default now(),
  updated_at   timestamptz not null default now(),
  check ((visibility in ('private','course')) = (course_id is not null)),
  check ((visibility = 'unit') = (org_unit_id is not null))
);
create index on student_notes (student_id, course_id);
create index on student_notes (org_unit_id) where org_unit_id is not null;
create index on student_notes (delete_after) where delete_after is not null;

create table student_note_versions (
  id         bigint generated always as identity primary key,
  note_id    bigint not null references student_notes(id) on delete cascade,
  body       text not null,
  edited_by  bigint references users(id) on delete set null,
  created_at timestamptz not null default now()
);

-- 3.5 Submission comments
create table submission_comments (
  id             bigint generated always as identity primary key,
  submission_id  bigint not null references assignment_submissions(id) on delete cascade,
  author_id      bigint references users(id) on delete set null,
  body           text not null check (length(body) between 1 and 2000),
  edited_at      timestamptz,
  deleted_at     timestamptz,
  hidden_by      bigint references users(id) on delete set null,
  hidden_reason  text check (length(hidden_reason) <= 500),
  created_at     timestamptz not null default now()
);
create index on submission_comments (submission_id, created_at);

-- 3.9 Payments (training centres)
create table course_fees (
  course_id          bigint primary key references courses(id) on delete cascade,
  amount_minor       bigint not null check (amount_minor > 0),
  currency           char(3) not null default 'IQD' check (currency in ('IQD','USD')),
  enrol_period_days  integer check (enrol_period_days between 1 and 3650),
  active             boolean not null default true,
  updated_by         bigint references users(id) on delete set null,
  updated_at         timestamptz not null default now()
);

create table payments (
  id                bigint generated always as identity primary key,
  receipt_number    text unique,                          -- set when paid
  user_id           bigint not null references users(id) on delete restrict,
  course_id         bigint not null references courses(id) on delete restrict,
  amount_minor      bigint not null check (amount_minor > 0),
  currency          char(3) not null check (currency in ('IQD','USD')),
  paid_amount_minor bigint,
  gateway           text not null check (gateway in ('fib','zaincash','qicard','fake')),
  gateway_reference text,
  status            text not null check (status in ('pending','paid','paid_not_delivered','amount_mismatch','failed','expired','refunded')),
  course_member_id  bigint references course_members(id) on delete set null,
  refunded_minor    bigint check (refunded_minor > 0),
  refund_reason     text,
  refunded_by       bigint references users(id) on delete set null,
  created_at        timestamptz not null default now(),
  paid_at           timestamptz,
  updated_at        timestamptz not null default now(),
  unique (gateway, gateway_reference)
);
create index on payments (status, created_at);
create index on payments (user_id, created_at desc);

create table payment_receipt_counters (
  year      smallint primary key,
  last_seq  integer not null default 0
);

-- 3.11 Endorse: two columns on 051's discussion posts table
-- alter table discussion_posts add endorsed_by bigint references users(id) on delete set null, add endorsed_at timestamptz;

-- 3.12 Scheduled fixed reports
create table report_schedules (
  id            bigint generated always as identity primary key,
  owner_id      bigint not null references users(id) on delete cascade,
  report_key    text not null check (report_key in ('participation','not_submitted','grade_distribution','enrolment_by_unit','quiz_attempts','login_activity','inactive_students')),
  filters       jsonb not null,               -- validated 062 filter DTO, same as report_exports.filters
  format        text not null check (format in ('xlsx','csv')),
  recurrence    text not null check (recurrence in ('daily','weekly','monthly')),
  weekday       smallint check (weekday between 0 and 6),
  day_of_month  smallint check (day_of_month between 1 and 28),
  run_time      time not null,
  status        text not null default 'active' check (status in ('active','paused')),
  paused_reason text,
  next_run_at   timestamptz not null,
  last_run_at   timestamptz,
  last_export_id bigint references report_exports(id) on delete set null,
  created_at    timestamptz not null default now(),
  check ((recurrence = 'weekly') = (weekday is not null)),
  check ((recurrence = 'monthly') = (day_of_month is not null))
);
create index on report_schedules (next_run_at) where status = 'active';

create table report_schedule_recipients (
  schedule_id  bigint not null references report_schedules(id) on delete cascade,
  user_id      bigint not null references users(id) on delete cascade,
  primary key (schedule_id, user_id)
);
```

Dashboard widget preferences (3.2) use `users.preferences` (001), no table.

```mermaid
erDiagram
    users ||--o{ student_notes : "is subject"
    courses ||--o{ student_notes : "course notes"
    student_notes ||--o{ student_note_versions : history
    assignment_submissions ||--o{ submission_comments : thread
    courses ||--o| course_fees : fee
    users ||--o{ payments : pays
    courses ||--o{ payments : "paid for"
    users ||--o{ report_schedules : owns
    report_schedules ||--o{ report_schedule_recipients : sends
```

Compared with Moodle: no shared `post` table for blogs and notes (where `userid` means author for blogs but subject for notes), no polymorphic `comments`, money as integers not `char(20)`, payment status recorded from the start, no `block_instances` with serialised PHP.

## 10. Events, notifications and audit

| Event | Audit | Notification |
| --- | --- | --- |
| `notes.created`, `notes.updated`, `notes.deleted` | long | none |
| `notes.viewed` | standard | none |
| `submission_comment.created`, `.deleted`, `.hidden` | standard | `assignment.comment_added` (Assignments, normal, email On, push On, WhatsApp X, digestible) |
| `payment.created` | long | none |
| `payment.paid` | long | `payment.receipt` to the learner (email F, in-app) |
| `payment.amount_mismatch`, `payment.paid_not_delivered` | long | `payment.needs_attention` to registrars (email F, in-app) |
| `payment.refunded` | long | `payment.refunded` to the learner |
| `discussion.post_endorsed` | standard | `discussion.post_endorsed` to the author (in-app only) |
| `report.schedule_created`, `.paused`, `.run` | standard | `report.scheduled_ready` to recipients (in-app, email On, link only) |
| `dashboard.preferences_changed` | none | none |

## 11. Interface notes

- Dashboard customise mode (3.2): an explicit "Customise" button toggles drag handles and visibility switches; keyboard reordering with Up and Down buttons (no drag-only interaction); works in RTL (handles on the inline-end side).
- Notes (3.4): a "Notes" tab on the student's course profile, visible only to permitted staff; each note shows a visibility badge (Only me, Course staff, Department); a privacy hint "Students can request a copy of notes about them".
- Submission comments (3.5): a thread under the feedback box in the student view and in the grader page (021), newest last; plain text with `dir="auto"` per comment so Kurdish, Arabic and English mix correctly.
- Payments (3.9): price button "Enrol: 75,000 IQD" with Western digits in every locale; gateway choice as large buttons with gateway logos (logos are third-party marks used only to identify the payment method); a receipt page printable on A4 and phone.
- Endorse (3.11): an "Endorsed" label with the teacher's name in indigo (not brick).
- Report schedules (3.12): a "Schedule" button on each 062 report toolbar; Administration > Reports > "My schedules" list with next run, last run, pause and delete.
- Classic vs Modern: no differences beyond 052's existing layouts.

## 12. Performance and Octane notes

- Dashboard preferences are part of the user row already loaded on every request: 0 extra queries.
- Notes tab: 1 query per student page (notes with author names, filtered by visibility rules in SQL).
- Submission comments: loaded with the submission in the grader page (1 extra query), counts per submission for the grading queue in one grouped query.
- Payments: callbacks handled synchronously but short (signature check, one transaction); polling job on the `default` queue; never on `exam`.
- Report schedules: a minute scheduler selects due schedules with `FOR UPDATE SKIP LOCKED` and dispatches 062 export jobs on `reports`.
- Octane: gateway drivers and widget registries are stateless; no request data in static properties.

## 13. Edge cases

- A user's stored dashboard order references a widget removed in a later release: ignored silently (FR-006).
- A note's author is anonymised: the note stays with author "Former staff member" until its retention ends.
- A student comments on a group submission (108): every group member sees the thread; notifications go to graders and the other group members.
- A payment callback arrives before the browser returns: normal; the return page shows the final status.
- Two callbacks for the same gateway reference: the second is a no-op (unique constraint) and returns 200 to the gateway.
- A course fee changes while a payment is pending: the pending payment keeps its original amount; the new price applies to new checkouts.
- A scheduled report's filters reference an org unit that was archived: the run continues with the archived unit (data still exists); the email states "Unit archived".
- Report schedule owner changes time zone: schedules use the site time zone, not the owner's, so nothing moves.

## 14. Out of scope

- Theme plugins, theme marketplace, per-user themes, custom CSS.
- Block plugins and custom HTML widgets on course pages.
- Blogs, portfolio, RSS publishing, MNet, outcomes: never.
- Peer rating and rating-based grades.
- A drag-and-drop custom report designer (would be its own later spec, building on 062 datasources).
- Subscriptions, coupons, invoices with VAT, instalments (payments).

## 15. Moodle import mapping

| Moodle | Kani |
| --- | --- |
| Theme and Boost settings (`brandcolor`, logos) | Logos imported into 061 branding if present; brand colour mapped to the nearest approved accent token and reported; raw SCSS reported as "not imported" |
| `block_instances` (HTML blocks on courses) | Content of course HTML blocks offered as a page in the course's first section (011), marked "Imported from a Moodle block"; other blocks not imported |
| Blog entries (`post` with `module = 'blog'`) | Not imported; count reported |
| Notes (`post` with `module = 'notes'`) | If 3.4 is built: `draft` to `private`, `public` to `course`, `site` to `unit` at the university root; author from `usermodified`, student from `userid`. Otherwise not imported, count reported |
| `comments` with `commentarea = 'submission_comments'` (assign) | If 3.5 is built: imported to `submission_comments`; otherwise reported. Other comment areas not imported |
| `portfolio_*`, `mnet_*`, `grade_outcomes*` | Not imported |
| `enrol` instances of type `fee`, `payments` | Not imported for universities; for training centres: fee to `course_fees`, past payments listed in the migration report only (no money records rewritten) |
| `rating` | Not imported (warning in 051 import already) |
| `reportbuilder_report` custom reports, schedules | Not imported; listed with names, datasources and schedule owners so the university can ask for matching fixed reports |

## 16. Open questions

1. Is per-college branding (logo per college) wanted by any university? Guess: no for the pilot.
2. Do advisers or student affairs want notes about students (3.4)? This decides whether 3.4 moves to "later". Ask the pilot university.
3. Should students be able to reply to feedback (3.5) or will lecturers see it as extra workload? Guess: wanted by students, mixed for lecturers; make it a course setting.
4. Which Iraqi payment gateways have usable APIs and merchant terms for BadinanSoft (FIB, ZainCash, Qi Card, FastPay)? Shahab, when the training-centre market starts.
5. Should scheduled reports (3.12) be part of the AGPL core or the paid cloud? Guess: core.

## Changes needed in v1 specs

None are required while every item stays not planned. If a minimal version is built:
- **001:** `users.preferences.dashboard` DTO keys `order` and `hidden` (3.2); anonymisation deletes `student_notes` about the user (3.4).
- **002:** add the abilities listed in section 8 and course switch `assistants_see_student_notes` (default false).
- **003:** enrolment source `payment` (3.9).
- **020:** move "Submission comments thread" from out of scope to this spec's 3.5; add assignment setting `comments_before_release` (default false).
- **050:** add types `assignment.comment_added`, `payment.receipt`, `payment.needs_attention`, `payment.refunded`, `discussion.post_endorsed`, `report.scheduled_ready`.
- **051:** add `endorsed_by`, `endorsed_at` to discussion posts and sort endorsed replies first (3.11).
- **052:** honour `users.preferences.dashboard` and `dashboard.required_widgets` (3.2).
- **060:** add categories `notes`, `payment` and the audit keys in section 10.
- **061:** add `features.student_notes`, `features.payments`, `dashboard.required_widgets`, `notes.retention_days_after_course_end`, and encrypted gateway credentials.
- **062:** add schedules (3.12) to the reports toolbar and allow `report_exports` rows created by a schedule (`requested_by` = owner).
