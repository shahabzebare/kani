# Moodle community demand: what users ask for, complain about, leave over, and love

## In short

- Most common complaint everywhere: Moodle looks old, is hard to navigate and has too many settings. The gradebook and quizzes are a close second, and so are quizzes failing when a whole class sits an exam at once. Kani's v1 is aimed at exactly these points.
- The largest gap in the brief is **attendance**. It is the most-installed teaching plugin after H5P, video conferencing, themes and certificates (20,538 sites in June 2025), and the brief does not mention it at all.
- Other demand the brief leaves out or postpones: course copy and rollover, grade write-back to the SIS, exam integrity (Safe Exam Browser, review control), offline-friendly content, H5P, video meetings, certificates and course-evaluation surveys.
- Universities that left Moodle (Alberta, UMass Amherst, Elon, Montana, NC State, William Jewell) gave three main reasons: outages and maintenance cost, a dated interface, and weak mobile support. Most moved to Canvas, which they bought as a hosted service with support included.
- Must keep: a powerful quiz engine and question bank, free self-hosting with control of the data, the flexibility to extend it, and "everything in one place".
- Limit of this research: the Moodle Tracker (Jira) was **not reachable** from this environment (tracker.moodle.org and moodle.atlassian.net were blocked by the network proxy), so I have no ranked vote list. Instead I used MUA funding history, plugin install counts, surveys, reviews and university announcements. Every vote count below comes from a fetched page.

---

## How to read this

- **Evidence** names the sources. Numbers in brackets point to the Sources list at the end.
- **Verdict** uses the brief's scope: **v1** (in or belongs in version 1), **later**, **never**.
- **CONFLICT WITH BRIEF:** marks items where the demand suggests changing the brief.
- "inferred" marks my own reasoning that no source states directly.

### Evidence strength by source

| Source | What it gives | Strength |
| --- | --- | --- |
| Montana University System faculty survey (724 responses) [9] | Percentages of pain points and wanted features, Moodle and D2L users | Strong, quantitative |
| LSU faculty survey (658 responses) [10] | 51% satisfied, 49% dissatisfied with Moodle | Strong, quantitative |
| Moodle HQ benchmark survey for 4.0 (770+ responses), 12 workshops, 50 hours of testing [5] | Top daily challenges | Strong, from Moodle itself |
| Plugin install counts [18][19][20] | What sites add on top of core | Strong signal of real need |
| MUA funded projects [4] | What paying members voted to fund | Strong; ranks are not public |
| G2 (470 reviews, 4.1/5) [6], Capterra (3,396 reviews, 4.3/5) [7], TrustRadius (247, 8.4/10) [8], Trustpilot (36, 2.0/5) [17] | Pros and cons themes | Medium, qualitative |
| moodle.org forums [11][12][13][14] | Detailed problems from admins and teachers | Medium |
| University announcements [21]-[28] | Reasons for leaving | Medium; official wording is diplomatic |
| Moodle Tracker votes | Ranked demand | **Not fetched (blocked).** Only single issue pages: MDL-80888 AI subsystem, 30 votes and 62 watchers [29]; MDL-66567 MUA grading workflow proposal, 8 votes and 16 watchers [30]; a 2016 forum post says MDL-41922 was the second most-voted issue with 117 votes [31] |

---

## 1. Top 20 most-requested features and improvements

Ranked by how many independent sources ask for each item, weighted by how strong each source is (see the table above).

| # | Request | Evidence | Kani implication | Verdict |
| --- | --- | --- | --- | --- |
| 1 | **Simpler, modern interface and clearer navigation** | MUS: top wanted feature, "more user-friendly" (32%) [9]. Moodle 4.0 survey: students struggle to navigate [5]. G2 asks for "clearer navigation and fewer steps" [6]. Cornell faculty want "clean, intuitive, modern" [23]. Forum thread "Moodle needs to start again", 78 replies [11] | This is Kani's main selling point. Measure it, for example clicks to create an assignment compared with Moodle | v1 |
| 2 | **A gradebook teachers can understand** (clear overrides, totals that make sense, a usable grader table) | MUS: 24% want better quiz/gradebook; 37% of faculty name gradebook and quiz as their main pain [9]. Forum list of gradebook problems [12]. TrustRadius: weighted setup is hard [8]. MUA proposal MDL-66567 [30] | Offer fewer aggregation methods. Show every override clearly and make it easy to undo. Show the formula behind each total | v1 |
| 3 | **Quizzes that survive a full class at once** | LSU 4.5 known issues tell staff to avoid in-class concurrent quizzes [13]. City University guide: stagger starts above 200 students, split groups above 500 [14]. Forum: a 2,000-user quiz broke past about 1,000 users [15]. U Alberta outages [22] | Matches the brief's 3,000-student target exactly. Publish the k6 results as marketing | v1 |
| 4 | **Attendance tracking** | Attendance plugin on 20,538 sites (June 2025) [18]; 16,240 in 2021, ranked number 6 of all plugins [19]. Admins debated moving it into core [11]. City University mentions students loading Moodle "for Attendance" every hour [14] | Universities in the region track attendance for exam eligibility (inferred). A session list with present/absent/late/excused and a percentage per student is small to build. **CONFLICT WITH BRIEF:** the brief does not mention attendance. Add a basic version to v1 or to the pilot phase | v1 (recommended) |
| 5 | **Good mobile experience** | Capterra: "on mobile, navigation can turn into a real labyrinth" [7]. Cornell students: the mobile app was the most criticised feature [23]. UMass chose Canvas partly as "mobile-first" [24]. iOS app reviews: quizzes do not work in the app, slowness [32] | A responsive PWA with push covers this if quizzes work fully on phones. Test exams on cheap Android phones | v1 (PWA) |
| 6 | **Reliable, personal notifications and due-date reminders** | G2: wants better reminders for due and unfinished work [6]. Capterra: "the notifications system fails most of the time" [7]. Trustpilot: delayed or missing [17]. Cornell students want personal notification settings [23]. MUS students 10% [9] | The brief already has in-app, email, push and WhatsApp. Add per-user settings and a "due soon" digest | v1 |
| 7 | **Easy content reuse: copy, move, duplicate, roll over each semester** | Moodle 4.0 survey's top educator theme: creating, duplicating, reusing and moving content [5]. MUA funded course copy (3.9) and bulk edit (4.2) [4]. r/moodle: "course copy woes with Moodle 4.5" [16] | Every semester, teachers rebuild courses. Course copy into a new term is needed in v1 (inferred). The brief lists only .mbz import, and only for later. **CONFLICT WITH BRIEF:** add "copy course / import from my previous course" to v1 | v1 (recommended) |
| 8 | **Interactive content (H5P)** | H5P was the number 1 plugin, on 24,344 sites, before it moved into Moodle core [19]. G2 lists H5P among key integrations [6] | Sites install it more than any other plugin, yet the brief excludes it from v1. **CONFLICT WITH BRIEF (mild):** keep it out of v1, but plan an H5P player (viewing only) for the release after v1 | later |
| 9 | **Live classes (video meetings)** | BigBlueButton on 20,939 sites and Zoom on 11,569 [19]. TrustRadius: live features weak [8]. MUS: native video and lecture capture [9]. LSU: video streaming problems [10]. Moodle 5.3 turns BBB on by default [33] | In v1, a "meeting link" content type (Zoom, Meet, Teams, BBB URL with a time) is enough. Deep integration comes later | v1 (link only); later (integration) |
| 10 | **Certificates** | Custom certificate plugin on 19,329 sites, number 4 [19]. mod_certificate on 4,681 sites [20] | Mostly for short courses and training centres (a later market). Universities issue official transcripts elsewhere (inferred) | later |
| 11 | **Surveys and course evaluations** | Questionnaire plugin on 14,492 sites, number 7 [19]. Admins asked to move Survey/Questionnaire into core [11] | Universities run student course evaluations for quality assurance (inferred). An anonymous end-of-course survey is a strong fit for phase 2 | later |
| 12 | **Reports a non-developer can build** | Configurable reports plugin on 13,745 sites, number 8 [19]. G2 wants "more accessible reporting" [6]. Moodle 5.3 added grouping by week, month or year to reports [33] | v1 needs fixed reports: course activity, inactive students, grade distribution. A custom report builder comes later | v1 (fixed reports); later (builder) |
| 13 | **Send grades back to the student system** | MUS: the 24% asking for better gradebook explicitly includes "a direct link to the student information system" [9]. LSU: posting grades to Workday fails with mixed grade types [13] | The brief has SIS sync for reading only. Final-grade export to the SIS is the step registrars care about most (inferred). **CONFLICT WITH BRIEF:** add write-back, or at least an export in the SIS import format, for the BadinanSoft SIS | v1 (recommended) |
| 14 | **One calendar or timeline of everything due** | Cornell students want a due-date calendar [23]. MUA funded calendar improvements (3.4) and activity overview pages (5.0) [4]. MUS: calendar, discussion and messaging 14% [9] | Use a single "To do" view per student across courses. It costs little because the data already exists | v1 |
| 15 | **Bulk actions** (edit, hide, delete or move many items at once) | MUA bulk edit activities (4.2) [4]. Wish list: bulk delete in file areas (MDL-36008, MDL-33671, MDL-36121) [34] | Design list views with multi-select from day one | v1 |
| 16 | **Download all materials and use them offline** | MUA "download all resources" (3.10) [4]. Erbil study: only 24.4% of students had good internet [35]. iOS reviews: downloaded content slow [32] | Very relevant to the region. Add a ZIP download per course and PWA offline caching of files. **CONFLICT WITH BRIEF (mild):** add offline caching of course files to PWA scope | v1 (ZIP); later (offline) |
| 17 | **Better marking workflows**: group assignments, several markers, anonymous marking, staged release | MUA group assignments (4.1) [4]. Moodle 5.3 added multiple graders [33]. Bath made anonymous marking the default, with staged release [36]. MDL-66567 [30] | Put a "hide student names" switch and "release grades" control in v1, which costs little. Second marker and moderation come later | v1 (anonymous + release); later (multi-marker) |
| 18 | **Exam integrity**: lockdown browser, control over what students see in quiz review | MUA project "understand and control exam reviews" (5.x) [4]. r/moodle threads on Safe Exam Browser and cheating [16]. LSU sends exams to external tools [13] | For on-campus exams, support Safe Exam Browser config keys, quiz password, IP range and review options (inferred as a need). Universities will ask about this in the first pilot | v1 (password, IP, review options); later (SEB) |
| 19 | **AI helpers** | MDL-80888 "Add AI subsystem", 30 votes and 62 watchers [29]. Moodle shipped AI in 4.5 and added an AI usage report in 5.3 [33] | Matches the brief's paid AI helper. Copy Moodle's AI usage report idea so teachers and students can see what AI produced | later (paid service; per brief) |
| 20 | **A stronger question bank and more question types** | MUA funded expanded question bank (3.5), question statistics (3.6) and Ordering type (4.4) [4]. r/moodle: question bank bloat in 4.5 [16] | v1 types match the brief. Add question statistics (difficulty, discrimination) early, since lecturers value them (inferred). Ordering and matching are cheap to add | v1 (brief types); later (more types) |

Also mentioned, below the top 20: plagiarism checking (G2 lists Turnitin [6]; LSE found Turnitin hard to use [37]); dark mode (added to Moodle 5.3 [33], already in Kani as "Night ink"); learning outcomes (Moodle 5.3 [33]; Kani excludes competencies from v1, which is fine).

---

## 2. Top 20 most-complained-about problems

| # | Problem | Evidence | Kani implication | Verdict |
| --- | --- | --- | --- | --- |
| 1 | **Dated, cluttered interface** | Capterra "outdated" [7]; TrustRadius "outdated, especially on mobile" [8]; Trustpilot "extremely bad UI/UX" [17]; MUS faculty 31% "outdated or unintuitive" [9]; forum [11] | Both Kani interface styles (Classic and Modern) must look current | v1 |
| 2 | **Hard to navigate; courses structured differently by each teacher** | LSE: most common complaint is hard navigation and illogical sections [37]; MUS students 27% layout/navigation, 9% inconsistent course design [9]; Cornell students [23] | Add course templates and a fixed course skeleton (Overview, Content, Assessments, Grades) set by the department (inferred) | v1 |
| 3 | **Confusing gradebook** | Forum: overrides, Sum of grades, max grade, grader table [12]; LSU: divide-by-zero errors with Natural aggregation and a zero max grade [13]; students "can't tell their current grade" [26]; tracker titles MDL-25620 (blank instead of 0 after deadline) and MDL-18770 (ungraded items show in gradebook) [38] | Show students one running total, labelled clearly (for example "so far" or "final"). Define how empty grades and zeros are treated | v1 |
| 4 | **Quizzes and servers fail at exam time** | LSU [13], City University [14], forum on 2,000 users [15], U Alberta outages [22] | The brief's performance design and k6 gate address this directly | v1 |
| 5 | **Slow, crashes, outages** | Trustpilot "crashes every day" [17]; Jewell student: crashes "4 times out of 10" [26]; U Alberta: support needs exceeded resources after outages [21] | Publish status and uptime figures for the cloud edition | v1 |
| 6 | **Too many settings; steep learning curve** | TrustRadius "difficult to find specific settings" [8]; UBC blog: "age and too many choices" [39]; Moodle itself worked to reduce gradebook settings (MDL-18049) [40]; Cornell wants opt-in features [23] | Use sensible defaults and progressive disclosure: show an "Advanced" section only when asked for | v1 |
| 7 | **Poor mobile; quizzes unusable in the app** | Capterra [7], Cornell [23], iOS reviews [32] | A single responsive web app avoids keeping a separate app at parity | v1 |
| 8 | **Notifications unreliable** | Capterra [7], Trustpilot [17], G2 [6] | Give each notification a delivery log and status; retry through the queue | v1 |
| 9 | **Uploads fail; embedding video is hard** | Jewell: files deleted or not uploaded with no warning [26]; Capterra: hard to embed videos [7]; UBC: uploading/embedding hard [39] | Use resumable uploads with a clear receipt for assignment submissions. YouTube embed by pasting a link (already in brief) | v1 |
| 10 | **Admin burden: upgrades, plugin compatibility, hosting cost** | G2: simpler upgrades and plugin checks [6]; U Alberta: maintenance out of balance with free licensing [22]; r/moodle: PHP modules before upgrade, failing tasks [16] | One-command upgrades and no plugin system in v1 (per brief) reduce this. Sell the hosted cloud on it | v1 |
| 11 | **Creating and reusing content is tedious** | Moodle 4.0 survey [5]; forum: deleting unused sections is tedious [11] | Use drag-and-drop ordering, duplication, and course copy (see request 7) | v1 |
| 12 | **Quiz and assignment setup is hard** | Moodle 4.0 survey: setup and workflow difficult [5]; MUS [9] | Give quiz creation a short wizard with presets (practice, midterm, final) | v1 |
| 13 | **Weak communication between students and staff** | LSE [37]; MUS 12% calendar, discussion, messaging [9] | v1 has announcements and simple discussions. Consider teacher-student direct messages later | v1 (announce/discuss); later (DM) |
| 14 | **Forums, wikis and blogs are hard to use** | LSE: Wiki, Blogs, Forums, Turnitin hardest [37] | Kani excludes wikis. Keep discussions very simple | v1 (simple discussions) |
| 15 | **Lack of training; documentation sparse** | LSU: teachers never learn it, hand tasks to TAs or calculate grades by hand [10]; TrustRadius [8]; r/moodle asks for training [16] | Add in-app help in Kurdish and Arabic, plus short videos. Training is also a paid service in the brief | v1 |
| 16 | **Enrolling and finding users is confusing for admins** | Forum: user search and enrolment confusing; filters stay on [11]. MUA funded participants filter (3.9) [4] | SIS sync handles most enrolment; give admins one clear user search page | v1 |
| 17 | **Background jobs fail silently; database bloat** | r/moodle: failing tasks clog cron, question bank bloat [16] | Add a queue dashboard (Horizon-style) for admins, and limits on question versions | v1 |
| 18 | **Reporting is weak** | G2 [6] | See request 12 | v1 (fixed) |
| 19 | **Optional or ungraded items show as fail or zero** | Jewell: an optional undone item shows as "F" [26]; MDL-18770, MDL-25620 titles [38] | Allow an item to be "not counted" and make it visible to students | v1 |
| 20 | **Right-to-left layout glitches** | Open RTL bugs: MDL-81544 (hint display in RTL), MDL-78983 (help icon direction) [41][42] | Small bugs, but they show RTL is an afterthought in Moodle. Kani's RTL-first design is a real advantage in the region | v1 |

---

## 3. Why universities left Moodle, and where they went

| University | Moved to | When | Stated reasons | Source |
| --- | --- | --- | --- | --- |
| University of Alberta (eClass, Moodle-based) | Canvas | Selected Feb 2024; full by Fall 2025 | Outages and delayed updates; support needs exceeded resources; limited features; maintenance cost "out of balance with free licensing"; "not aligned with industry standards"; last English U15 school to modernise | [21][22][25] |
| UMass Amherst (ran Moodle and Blackboard) | Canvas | 2023 to 2025 | One system instead of two; mobile-first; fewer resources to support; 24-hour phone and chat support in the contract; pilot with over 200 students | [24] |
| Elon University | Canvas | Announced Feb 2026 | Wanted "reliable and flexible"; "modern, user-friendly"; input from 125+ staff and 400+ students | [27] |
| University of Montana (Montana University System) | Canvas | From 2024 | State system chose Canvas. Its faculty survey found minorities dissatisfied with the Moodle gradebook, quizzes, course page layout and integrations | [9][28] |
| NC State University | Canvas | Early access Fall 2026; general from summer 2027 | Reasons not given on the fetched page | [43] |
| William Jewell College | D2L Brightspace | About 2022 (inferred from article) | Student view: crashes, lost uploads, unreliable gradebook | [26] |
| LSU | Undecided (Canvas or Blackboard) | Survey 2023 | 49% of 658 faculty dissatisfied; hard to use; no training; gradebook and video problems; faculty from other schools see Moodle as a step down | [10] |
| Cornell University | Did not consider Moodle | Evaluation report | Moodle "would not scale to meet Cornell's need for centralized LMS" | [23] |

Market trend: Edutechnica's 14th annual LMS data update (September 2026) says Moodle's decline in US higher education "has begun to accelerate", with "a growing cohort of institutions migrating away from Moodle to Instructure Canvas" [44].

**Pattern.** Features are rarely the main reason. Universities leave for three reasons: reliability, a modern interface, and someone else running the service with support included. **Kani implication:** a hosted cloud with an uptime commitment, local support in Kurdish and Arabic, and Moodle migration services, as the brief already plans, answers the real reasons universities leave. Migration effort is the biggest fear (35% in the MUS survey [9]), so dependable Moodle import (question files first, then .mbz) is a sales necessity, not a nice-to-have.

---

## 4. What users love about Moodle and Kani must not lose

| # | Strength | Evidence | Kani implication | Verdict |
| --- | --- | --- | --- | --- |
| 1 | **A powerful quiz engine and many question types** | Capterra praises its variety of assignment and quiz options [7]; UBC: rapid feedback, reliable multiple choice [39]; MUA keeps funding question features [4] | Match Moodle's core quiz options: timing, attempts, shuffling, feedback timing, review options, overrides per student and group | v1 |
| 2 | **Question bank with categories, reuse and versioning** | MUA expanded question bank (3.5) [4] | The brief has banks with versioning. Keep them shareable across a teacher's courses | v1 |
| 3 | **Free, open source, self-hosted, control of data** | Capterra "good and free" [7]; G2 lower cost [6]; TrustRadius values the open-source model [8] | AGPL core and self-hosting match this. Never make the free edition feel crippled | v1 |
| 4 | **Flexible and extendable** | G2 [6], TrustRadius [8], forum [11] | No plugin system in v1 (brief). Keep a clean internal module boundary and an API so it can be added later | later (plugins) |
| 5 | **Everything in one place for students** | Capterra "all my study materials in one place" [7]; LSE: complete materials drive good ratings [37] | One app for all roles (brief) | v1 |
| 6 | **Grading power for experts** (weights, categories, calculations, overrides) | G2: better suited to grading [6]; forum power users [12] | Keep weights, categories and overrides; hide formulas behind "Advanced". Do not oversimplify | v1 |
| 7 | **Activity tracking and logs** | UBC: activity tracking helps measure time on task [39] | Keep a "last accessed" view and per-student activity in v1; full logs with partitioning | v1 |
| 8 | **A big, active community** | TrustRadius [8] | Kani needs a public forum and roadmap from launch (inferred) | v1 |
| 9 | **Integrations** (Zoom, BBB, Microsoft 365, Google Drive, Turnitin, H5P) | G2 [6] | Link-based first. LTI excluded in v1 (brief) | later |
| 10 | **Portability through backup and restore** | Inferred from migration fear [9] and the MUA course copy project [4] | Kani should export its own courses too, which builds trust ("no lock-in") | later |

---

## 5. Regional notes (Kurdistan Region and Iraq)

- Connectivity: in a survey of 808 to 1,550 students at Hawler Medical University, Erbil (2020), only 24.4% rated their internet good, 27.7% lacked a device and 43.3% lacked computer skills [35]. **Implication:** keep pages light, make the PWA work on cheap Android phones, cache files offline, use WhatsApp notifications (in brief), and make quiz autosave resilient to dropped connections.
- RTL: Moodle still has open RTL display bugs [41][42]. Kani's RTL-first approach is a real advantage.
- Attendance and exam rules are tightly regulated in Iraqi universities (inferred; not verified from a source here). This supports adding attendance to v1.

---

## 6. Conflicts with the brief (summary)

| Item | Demand evidence | Suggested change |
| --- | --- | --- |
| Attendance | 20,538 sites; number 6 plugin overall [18][19] | Add a basic attendance module to v1 or the pilot phase |
| Course copy / semester rollover | Moodle 4.0 survey's top educator theme [5]; MUA course copy [4] | Add "copy course into new term" to v1 (separate from .mbz import) |
| SIS grade write-back | MUS 24% [9]; LSU Workday problem [13] | Extend SIS sync from read only to final-grade export or write-back |
| Exam integrity basics | MUA exam review project [4]; r/moodle [16] | Add quiz password, IP range and review options to v1; SEB support soon after |
| H5P | Number 1 plugin before core, 24,344 sites [19] | Keep out of v1, but put an H5P player on the roadmap right after v1 |
| Offline/low bandwidth | Erbil study [35]; MUA download all [4] | Add course ZIP download in v1; PWA offline file cache in phase 2 |
| Mobile app | Strong mobile complaints [7][23][32] | No conflict as long as the PWA handles full quizzes on phones. Revisit a native app only if push or offline proves weak |

---

## Sources

1. Moodle Tracker introduction (tracker not fetchable here): https://docs.moodle.org/en/development:Tracker_introduction
2. Moodle Tracker JQL attempted (blocked by proxy, 403): https://tracker.moodle.org/rest/api/2/search and https://moodle.atlassian.net/rest/api/2/search
3. Moodle product vision: https://moodle.org/product-vision
4. Moodle User Association, funded projects: https://moodle.org/mua
5. Moodle HQ, "The Road to Moodle 4.0": https://moodle.com/news/road-to-moodle-4-0-a-journey-with-our-community
6. G2 Moodle reviews: https://www.g2.com/products/Moodle/reviews
7. Capterra Moodle reviews: https://capterra.com/p/80691/Moodle/reviews/
8. TrustRadius Moodle reviews: https://www.trustradius.com/products/moodle/reviews/all
9. Montana University System LMS faculty survey report: https://www.mus.edu/che/arsa/LMS/LMS%20Faculty%20Survey%20-%20Report%20Out.pdf
10. LSU Reveille, faculty Moodle survey: https://lsureveille.com/240738/news/a-future-without-moodle-half-of-lsus-faculty-are-unhappy-with-the-platform-survey-shows
11. moodle.org forum, "Moodle needs to start again": https://moodle.org/mod/forum/discuss.php?d=373759
12. moodle.org forum, "What are the major problems in the gradebook": https://moodle.org/mod/forum/discuss.php?d=242554
13. LSU Faculty Support, Moodle 4.5 known issues: https://facultysupport.lsu.edu/updates/moodle-45-known-issues/
14. City, University of London, concurrent quiz performance guide: https://city-uk-ett.libguides.com/staff/moodle/quiz/performance-concurrent
15. moodle.org forum, "Conducting quiz for 2000 users": https://moodle.org/mod/forum/discuss.php?d=404539
16. r/moodle (via mirror): https://axebps-redlib.hf.space/r/moodle
17. Trustpilot moodle.org: https://www.trustpilot.com/review/moodle.org
18. Attendance plugin stats: https://moodle.org/plugins/mod_attendance/stats?lang=or
19. Top 10 Moodle plugins by active sites (2021): https://mynaparrot.com/blog/191-top-10-moodle-plugins-by-active-sites-installation
20. mod_certificate stats: https://moodle.org/plugins/mod_certificate/stats
21. U Alberta, benefits of a new LMS: https://www.ualberta.ca/en/provost/projects-initiatives/canvas/benefits-of-a-new-lms.html
22. U Alberta, LMS of the Future FAQ: https://ualberta.ca/provost/projects-initiatives/learning-management-system-of-the-future-faq-list.html
23. Cornell Academic LMS Evaluation Report: https://it.cornell.edu/sites/default/files/Academic%20LMS%20Evaluation/Cornell%27s%20Academic%20LMS%20Evaluation%20Report_0.pdf
24. UMass Amherst, Canvas selected: https://www.umass.edu/news/article/canvas-selected-single-learning-management-system-umass-amherst
25. U Alberta, Canvas selected: https://www.ualberta.ca/en/the-quad/2024/02/canvas-selected-as-the-university-of-albertas-next-learning-management-system.html
26. Hilltop Monitor (William Jewell College), "It was time for Moodle to go": https://hilltopmonitor.jewell.edu/?p=18018
27. Elon University, Canvas transition: https://www.elon.edu/u/news/2026/02/12/elon-begins-planning-transition-to-canvas-learning-management-system/
28. University of Montana, Canvas timeline: https://www.umt.edu/canvas/general-communications/01-19-24-post.php
29. MDL-80888 Add AI Subsystem: https://tracker-old.moodle.org/browse/MDL-80888
30. MDL-66567 MUA Proposal: grading workflows: https://tracker-old.moodle.org/browse/MDL-66567
31. moodle.org forum on most-voted tracker issues (MDL-41922): https://moodle.org/mod/forum/discuss.php?d=329903
32. Moodle app, Apple App Store (UK): https://apps.apple.com/gb/app/moodle/id633359593
33. Tresipunt, Moodle 5.3 new features: https://tresipunt.com/en/moodle-5-3-all-the-new-features-in-the-new-lts-version/
34. Derek Chirnside wish list (MoodleDocs): https://docs.moodle.org/en/User:Derek_Chirnside/Wish_List
35. PLOS ONE, e-learning at Hawler Medical University, Erbil: https://journals.plos.org/plosone/article?id=10.1371%2Fjournal.pone.0281117
36. University of Bath, anonymous assignment improvements: https://blogs.bath.ac.uk/clt/2025/10/23/making-assessment-fairer-anonymous-assignment-improvements-in-moodle/
37. LSE Change Makers, student experience of Moodle: https://info.lse.ac.uk/current-students/part-of-lse/assets/documents/Change-makers/research-archive/2019-20/31-Moodle.pdf
38. Tracker issue titles from search results: https://tracker.moodle.org/browse/MDL-25620 and https://tracker.moodle.org/browse/MDL-18770
39. UBC blog, Moodle weaknesses (student reflection, 2018): https://blogs.ubc.ca/collaboration/?p=393
40. MoodleDocs, Gradebook improvements: https://docs.moodle.org/dev/Gradebook_improvements
41. MDL-81544 (RTL hint display): https://tracker-old.moodle.org/browse/MDL-81544
42. MDL-78983 (RTL help icon): https://tracker-old.moodle.org/browse/MDL-78983
43. NC State Canvas transition: https://canvas.ncsu.edu/
44. Edutechnica LMS data updates: https://edutechnica.com/
