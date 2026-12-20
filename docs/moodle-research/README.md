# Moodle research for Kani

Research on Moodle 5.3.2 (latest stable, Dec 2026) to decide what Kani builds, when, and how its database should differ.

## Answer first

- **Start here:** [kani-mapping.md](kani-mapping.md). It maps every Moodle feature to Kani v1, later or never, and lists where the findings conflict with the brief.
- **Biggest finding:** the brief's v1 is the right shape, but about 10 everyday university needs are missing: course copy between terms, CSV user upload, groups, assignment extensions, a deadlines dashboard, an audit log, quiz regrade/reopen/pre-created attempts, matching questions, grade finalise with SIS write-back, and self-enrolment keys.
- **Database:** Moodle has 501 tables and never creates its 625 declared foreign keys. Most of its problems come from polymorphic links, untyped config, logs that grow forever and grades stored in several places. See [database/00-overview.md](database/00-overview.md).
- **Community:** users want a simpler interface, an understandable gradebook and quizzes that survive a full exam. Kani's v1 already targets all three. See [community-demand.md](community-demand.md).

## Files

| File | What's in it |
| --- | --- |
| [kani-mapping.md](kani-mapping.md) | Summary: v1 / later / never, brief conflicts, suggested brief text |
| [community-demand.md](community-demand.md) | Top 20 requests, top 20 complaints, why universities left Moodle, what to keep |
| [docs-findings.md](docs-findings.md) | Release history 4.0 to 5.3, requirements and scaling, hard concepts explained, paid products, Kurdish/Arabic language packs, import formats, local context |
| **Feature catalogue** | |
| [features/01-users-roles-enrolment.md](features/01-users-roles-enrolment.md) | Accounts, login methods, roles and permissions, enrolment methods, groups, cohorts |
| [features/02-courses-content.md](features/02-courses-content.md) | Categories, courses, sections, content types, completion, access rules, files, editor, filters |
| [features/03-activities.md](features/03-activities.md) | Assignment, forum, workshop, wiki, glossary, database, choice, feedback, lesson, SCORM, LTI, BigBlueButton, H5P |
| [features/04-questions-quiz.md](features/04-questions-quiz.md) | Question bank, versioning, 16 question types, behaviours, quiz settings, access rules, reports |
| [features/05-grades-competencies-badges.md](features/05-grades-competencies-badges.md) | Gradebook, aggregation, rubrics, scales, late penalties, competencies, badges |
| [features/06-communication-events-integrations.md](features/06-communication-events-integrations.md) | Notifications, messaging, calendar, logs, analytics, AI, web services, mobile, payments |
| [features/07-admin-reports-backup-platform.md](features/07-admin-reports-backup-platform.md) | Admin tools, reports, report builder, backup/restore (.mbz), tasks, cache, search, themes, blocks, privacy |
| **Database analysis** | Tables, relationships, Mermaid ER diagrams, design problems, Kani schema |
| [database/00-overview.md](database/00-overview.md) | Cross-cutting problems and the rules for Kani's schema |
| [database/01-users-roles-enrolment.md](database/01-users-roles-enrolment.md) | Context/role/capability model and a simpler Kani model |
| [database/02-courses-content.md](database/02-courses-content.md) | course_modules, section sequence, files table, Kani course > section > item schema |
| [database/03-activities.md](database/03-activities.md) | Per-module tables; Kani assignments and discussions schema |
| [database/04-questions-quiz.md](database/04-questions-quiz.md) | Attempt step explosion; Kani quiz schema for Redis autosave |
| [database/05-grades-competencies-badges.md](database/05-grades-competencies-badges.md) | Grade tables and history; Kani grade schema with audit trail |
| [database/06-communication-events-integrations.md](database/06-communication-events-integrations.md) | Notifications, log store; Kani notifications and partitioned activity log |
| [database/07-admin-reports-backup-platform.md](database/07-admin-reports-backup-platform.md) | Config, tasks, backup, reports; Kani settings, queues, cache |
| **Specs** | |
| [../specs/README.md](../specs/README.md) | 24 spec-driven v1 feature specs built on this research |

## How this was made

- Source: Moodle `v5.3.2` from github.com/moodle/moodle, read but never run. All 85 `install.xml` files were parsed for the table inventory.
- Nine research agents worked in parallel: seven on code areas, one on docs.moodle.org and moodledev.io, one on community demand.
- All 33 Mermaid diagrams were rendered with mermaid-cli to check their syntax.
- Limits: the Moodle Tracker (tracker.moodle.org and moodle.atlassian.net) blocked access from the research environment, so there are no vote rankings from it; community ranking uses surveys, plugin install counts, reviews and forums instead. Claims about Iraqi university practice (40/60 split, naming, attendance rules) are marked as unverified and need confirming with the pilot university.
- The Kani project brief is the source of truth. Where these files disagree with it, the brief wins until it is updated.
