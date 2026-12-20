# Moodle to Kani: what goes where

## In short

- The brief's v1 is the right shape: course content, assignments, quizzes, gradebook and notifications are what universities use every day, and what users complain about most.
- But the research flags **about 25 items not in the brief** that universities rely on. Ten of them would likely make the pilot fail. Those are listed first below, with suggested new text for the brief.
- Three v1 lines are **much bigger than they look**: notifications (2 to 3 weeks), "late rules" (due date, cut-off, extensions and penalties), and the quiz engine at 3,000 students (pre-created attempts, regrade, reopen).
- Adding everything would break the 20-week roadmap, so the list is split into "must add", "small, add if cheap" and "keep out".

## 1. Must add to v1 (the pilot likely fails without these)

| # | Item | Why | Evidence |
| --- | --- | --- | --- |
| 1 | **Course copy / import from last term** | Every lecturer rebuilds every course each semester. Without it the "teacher builds a course without help" gate fails in term 2 | Top teacher theme in Moodle's 4.0 survey; [features 02](features/02-courses-content.md), [07](features/07-admin-reports-backup-platform.md), [community](community-demand.md) #7 |
| 2 | **CSV/XLSX upload of users and enrolments** | SIS sync covers only Zakho and Cihan-Duhok; any other university starts from a spreadsheet | [features 01](features/01-users-roles-enrolment.md), [07](features/07-admin-reports-backup-platform.md) |
| 3 | **Groups and group mode** | Large first-year courses with several TAs; "TA sees only their groups" | [features 01](features/01-users-roles-enrolment.md) |
| 4 | **Assignment extensions and per-student overrides** | The most common LMS support request (medical cases, power cuts) | [features 03](features/03-activities.md) |
| 5 | **Quiz: pre-created attempts, reopen attempt, regrade with dry run** | The 3,000-student start spike; power and network cuts; wrong answer keys | [features 04](features/04-questions-quiz.md) |
| 6 | **Matching question type** | Common in regional exams and in every Moodle XML import | [features 04](features/04-questions-quiz.md) |
| 7 | **Student dashboard with deadlines (what's due)** | Students' first question every day; also needs iCal export | [features 06](features/06-communication-events-integrations.md), [07](features/07-admin-reports-backup-platform.md) |
| 8 | **Audit log** for quiz attempts, submissions and grade changes | Exam and grade disputes ("I submitted, it was lost") | [features 07](features/07-admin-reports-backup-platform.md) |
| 9 | **Grade finalise step and SIS write-back** | Registrars need exam-committee approval, resit round and decision marks, then marks in the SIS. Brief says SIS read only | [features 05](features/05-grades-competencies-badges.md), [community](community-demand.md) #13. Confirm with the pilot registrar |
| 10 | **Self-enrolment with key** | The main way lecturers fill courses today where there is no SIS link | [features 01](features/01-users-roles-enrolment.md) |

**Suggested brief update.** In "Version 1 scope", add a line: "Course copy from a previous term; CSV/XLSX upload of users and enrolments; groups; self-enrolment keys; a student dashboard with deadlines and iCal export; an audit log for attempts, submissions and grade changes." Change the assignments line to "Assignments with file and online-text submission, due and cut-off dates, per-student extensions, late penalties and a grading queue." Change the quiz line to add "matching; pre-created attempts; reopen and regrade". Change the roadmap's "SIS sync (read)" to "SIS sync (read; grade write-back in Assessment phase)".

## 2. Small: add if cheap (a few days each)

| Item | Note |
| --- | --- |
| Online text submission with word limit | Rich-text editor already needed |
| Activity completion ticks and progress bar | Dashboard and access rules use it |
| Maths rendering (KaTeX) | Numeric quiz questions and STEM courses |
| Feedback comments and feedback file on assignments | Say it explicitly in the brief |
| "Release grades" switch | Minimal marking workflow |
| Login as / student view | Support and course checking |
| Password reset by WhatsApp or department admin | Students often don't read email (a guess to verify) |
| Quiz password and IP range | Basic exam integrity |
| 5 to 8 fixed reports with Excel export | Deans and quality offices |
| Download all course materials as a ZIP | Only 24.4% of students in an Erbil study had good internet |

## 3. Later (after v1, in rough order)

1. Microsoft / Google login (OAuth 2, OIDC). Flagged as expected, but SIS or local accounts work for a pilot.
2. Rubrics and marking guides. The paid AI essay helper needs them, so do them first after v1.
3. Quiz item statistics and Safe Exam Browser.
4. H5P player. It was Moodle's most-installed plugin before going into core.
5. Group submissions in assignments (plan the schema in v1).
6. Choice (topic or lab group sign-up with limits) and Feedback (course evaluation surveys).
7. Attendance. The plugin runs on 20,538 Moodle sites, but the Ministry's Zanko system already records attendance. Decide with the pilot whether Kani should do it or link to Zanko.
8. PDF annotation in assignments. Much bigger than it looks; preview only in v1.
9. Full .mbz course backup import (structure documented in [features 07](features/07-admin-reports-backup-platform.md)).
10. Badges, competencies, book, subsections, course completion, custom fields, tags, calendar events beyond deadlines, a report builder.

## 4. Never (or not for universities)

Moodle Network (MNet), portfolios, RSS, blogs, payments and enrolment fees, IMS content packages, the database activity, outcomes, the block system (use fixed dashboard widgets), the social and single-activity course formats, Moodle's predictive analytics, the 1,500-setting admin tree.

## 5. Where findings disagree with the brief

| Topic | Brief says | Research says |
| --- | --- | --- |
| SIS | Read only in phase 1 | Grade write-back likely needed for v1 |
| Notifications | One line | 2 to 3 week subsystem. WAHA is an unofficial WhatsApp bridge, so the number can be banned: keep email and push as fallback and rate-limit |
| Database | PostgreSQL or MySQL, open | Recommend PostgreSQL only: the schema designs depend on JSONB, `timestamptz`, `ltree` and partitioning |
| Classic style | "Close to Moodle" | Moodle 5.3 removed its own Classic theme; Kani's Classic should mean the familiar sidebar layout, not a copy of Moodle's theme |
| AI | Separate paid service | Fine. Moodle's AI calls providers directly with no teacher approval, so Kani's design is a real difference. Open question: should the AGPL core ship a provider interface so self-hosters can plug in their own model? |
| Not in v1: H5P | Out | Heavily used; keep out of v1 but make it the first "later" content type |

## 6. Kani's clear advantages (from the research)

- **Kurdish:** on lang.moodle.org for 5.3, Sorani is 37% translated, Kurmanji 1%, and no Badini pack exists. Arabic is 100%.
- **Old installs:** the University of Duhok runs Moodle 3.9.2, long out of support. Upgrading it to current Moodle takes 2 to 3 hops; moving to Kani is a comparable effort.
- **Exams at scale:** Moodle publishes no quiz capacity numbers; the largest real figure found was about 1,200 concurrent users. Kani's 3,000-student target with k6 proof is a selling point.
- **Simplicity:** the top complaints about Moodle are a dated interface, a confusing gradebook and permissions, and weak mobile support.
