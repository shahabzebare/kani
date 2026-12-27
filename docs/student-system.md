# Student system sync

Kani reads students, staff, units, terms, courses and enrolments from the university's student system. It writes nothing back.

**No connector for a real student system exists yet.** The sync, its rules and its screens are finished and tested against `Tests\Support\FakeStudentSystem`. A connector needs the documentation of the real system, or a sample export.

## Try it

1. Set `KANI_SIS_SAMPLE_STUDENTS=20000` in `.env`. Never do this where real people work: it creates accounts for people who don't exist.
2. Open Administration, Student system, Connection. Choose "Sample student system", any `https://` address and any key.
3. Choose a term and press "Sync now". A queue worker must run: `php artisan horizon`, or `php artisan queue:work long --queue=sis --timeout=3600`.

## Write a connector

Implement `Modules\Sis\Contracts\StudentSystem` in `Modules/Sis/app/Connectors/` and tag it in `SisServiceProvider`. `SampleStudentSystem` is a small example.

- **Return complete lists or fail.** When a page can't be read, throw `StudentSystemFailed` with the reason. A list that ends early looks like people who left.
- **Yield page by page.** Set a timeout on every request and retry a failed page a few times before giving up.
- **Ids never change and are never reused**: `SyncedPerson::$id`, `SyncedEnrolment::$id` and the codes of units, terms and courses. A course code belongs to one course in one term. If the student system uses the same code every year, add the term to it.
- **Null means "not known"** and never erases anything in Kani.
- **A role that Kani doesn't have is null**, with its name in `roleName`. Staff then see it as a problem, and nobody loses access.
- Test the connector with `Http::fake()` and recorded answers without real names. Test at least a refused key, a page that fails halfway and an answer that isn't what you expect.

## What a sync does

It reads everything before it changes anything. An answer that breaks off, or an empty list where there were people, fails the sync and changes nothing. It then saves groups of 500 records, each in one transaction. A record that the database refuses is left out and reported.

| | First time | Later | Never |
|---|---|---|---|
| Units | Created, or recognised by code and type | Names | Moved or archived |
| Terms | Created, or recognised by their dates | Names and dates | Deleted |
| People | Created without a password, or recognised by student or staff number | Names, numbers, unit | Matched by name or email. Email and phone are only filled in when empty |
| Courses | Created hidden, or recognised by code | Unit, term, title | Dates, content, visibility |
| Members | Added | Role, access | Deleted |

Accounts that staff manage by hand, or have taken over, are linked but not changed. A role or a suspension that staff chose in a course stays. Archived courses are left alone.

Somebody who leaves a course is suspended in it. Their work and grades stay, and they get back in when they are listed again. Accounts close when the student system says so. Whether people who are missing from the list lose their account is a setting, off at first.

**Groups are not synced.** Teachers put people into the groups of a course by hand. To fill them from class sections, a connector must say which section each enrolment belongs to, and no real system has shown us how it does that. Once one does, add the section as an optional value to `SyncedEnrolment`, and a column to `course_groups` that says where a group came from, so that a sync never touches a group that a teacher made.

**Removals wait for approval** when they look like a fault: more than 5% or 500 of all accounts or memberships, or more than half of a course with at least ten people. Ten or fewer in total never wait for the first reason. The limits are in `config/sis.php`. Without a decision within 24 hours nobody loses access, and the next sync looks again.

Only one sync runs at a time. The database enforces it.

## Tables

They follow the reference schema, with these differences:

- `sis_connections` has no fixed list of drivers and keeps the terms last seen in `known_terms`. `active_term_codes` is `jsonb`.
- `sis_sync_pending_removals.to_status` says whether an account is suspended or archived.
- `sis_sync_runs` has a unique index that allows one active run, and no status "skipped".
- The change log also covers units and terms, and has an index by run.

The log of single changes is kept for 13 months. When an account's personal data is removed, its values in the log go too.
