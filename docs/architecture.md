# Architecture

Kani is one Laravel application split into modules. Each module owns its tables, its rules and its pages. One installation serves one university from one database.

## Modules

A module may only use modules above it in this table. Each module lists the ones it uses in `module.json` under `dependencies`.

| Module | Owns |
| --- | --- |
| Core | Shared contracts, enums and page plumbing. No tables |
| Users | Accounts, sign-in, organisation units, staff roles, sessions |
| Files | Uploaded files and exports |
| Settings | Site settings |
| Courses | Terms, courses, sections, content items, members, groups, progress |
| Grades | Gradebook, grade history, letter schemes |
| Assignments | Assignments, submissions, grading |
| Questions | Question banks and question versions |
| Quizzes | Quizzes, attempts, answers |
| Notifications | In-app, email, push and WhatsApp delivery |
| Communication | Announcements and discussions |
| Audit | Activity and audit log |
| Sis | Student system sync and CSV import |
| Dashboard | Dashboard and deadlines |
| Reports | Fixed reports |

Core, Users, Files, Courses, Grades, Assignments, Questions, Quizzes, Notifications, Communication, Sis, Dashboard and Reports exist so far. Create the next one with `php artisan module:make Audit`, then `composer dump-autoload`.

## Inside a module

```
Modules/Courses/
  module.json             name, priority, dependencies
  app/
    Contracts/  public    interfaces other modules call
    Data/       public    typed input and output (spatie/laravel-data)
    Enums/      public
    Events/     public    things that happened
    Actions/              one business operation each
    Http/Controllers/     take a Data object, call an Action, return a page or redirect
    Models/               Eloquent models
    Queries/              one query builder per model
    ReadModels/           read-only queries over several modules' tables
    Services/             implementations of contracts and other helpers
    Jobs/  Listeners/  Policies/  Providers/
  database/migrations/  database/factories/
  lang/                   ckb.json, kmr-Arab.json, kmr.json, ar.json, en.json
  resources/js/pages/     Inertia pages, "Courses::Index" is Index.tsx
  routes/web.php          loaded in the "web" middleware group
  tests/Unit/  tests/Feature/
```

## How modules talk to each other

Other modules may use only `Contracts`, `Data`, `Enums` and `Events`. Everything else is private.

**Asking a module below.** Call its contract. `Modules\Users\Contracts\UserDirectory` is the example: it takes a list of ids and returns Data objects, so a page of 50 people costs one query. A contract that takes one id at a time invites one query per row.

**Telling a module above.** Dispatch an event. Quizzes announces that an attempt was graded without knowing who listens. Events carry ids and values, not models.

**Being extended from above.** Define an interface in the lower module and let the others implement it. Core does this with `ProvidesNavigation`, `SharesPageProps` and `KeepsInterfacePreferences`, and Users with `KeepsAccounts` (the account has records, so it can't be deleted) and `KeepsOrgUnitsActive` (the unit is in use, so it can't be archived). A module registers its implementation in its service provider:

```php
$this->app->tag(CourseNavigation::class, ProvidesNavigation::class);
```

**Adding an activity type.** Assignments and quizzes are items on the course page, and Courses doesn't know them. A module adds a type in three steps:

1. A migration adds the row `('assignment', 'Assignments', true)` to `content_types`. The details table uses the content item's id as its own primary key and ends with the item, as `content_pages` shows.
2. The service provider registers the type: `$this->app->tag(AssignmentActivity::class, ActivityType::class)`. `Modules\Courses\Contracts\ActivityType` describes each method.
3. The create action calls `CourseContents::add()` inside its own transaction and stores its row under the id it gets back. The update action calls `CourseContents::update()`.

The type then appears in "Add content", on the course page, in the recycle bin and in "Duplicate". Put `ActivityDetailsData` in the form's Data object for the title, description and visibility, use `ContentFiles` for the teacher's files, and ask `CourseAccess::item()` who may open the item. `Modules/Courses/tests/Feature/ActivityTypeTest.php` is a complete small example.

**Giving an activity a mark.** An activity's maximum and pass mark live only in the gradebook. Save them with `Modules\Grades\Contracts\ActivityColumns` in the transaction that saves your form, call its `copy()` and `purge()` from the methods of the same purpose in your `ActivityType`, and send marks with `ActivityMarks`. Both take a whole class at once. Totals are calculated by a queued job a few seconds later. `Modules/Grades/tests/Feature/ActivityContractsTest.php` shows every call.

**Using questions.** `Modules\Questions\Contracts\QuestionBank` finds questions and `QuestionEngine` shows, checks and marks them. Both work with version ids, because a question that a student has met never changes: an edit makes a new version. A module that gives questions to students implements `UsesQuestions`, so that the bank deletes nothing that is still needed.

**Adding a page to every course.** Tag an implementation of `ProvidesCourseTabs`, and give the page the result of `CourseHeader::of()` as its `course`.

**Telling something at the top of a course.** Tag an implementation of `ProvidesCourseNotices`. It is asked on every visit of the course page, so one query at most. Communication shows new and pinned announcements there. For the latest announcements of one person, from all courses, use its `LatestAnnouncements` contract.

**Using the groups of a course.** Teachers put people into groups, such as sections and lab groups. A person can be in several groups or in none, and a group gives nobody rights. Ask `Modules\Courses\Contracts\CourseGroups`:

- `of($courseId)` lists the groups, for a form where a teacher picks one.
- `memberIds($courseId, $groupId)` says who is in a group, and `idsByUser($courseId, $userIds)` which groups each person is in. Each costs one query for a whole class. Combine the ids with your own list of people, because a group also holds suspended members, teachers and assistants.
- `choose($access, $userId, $groupId)` limits a list on a page to one group. Read `?group=` from the address, use `among()` on the ids of your list, and give the page the `picker` for `GroupSelect` from "@/ui". An action on "everyone in the list", such as an export, takes the same group and asks `limitTo()`, which answers 404 when the group is gone.

A table that points to a group stores `group_id` and `course_id` and refers to `course_groups (id, course_id)`, so that it can't name the group of another course. Teachers can delete a group at any time, so decide what your rows do then. Members change every day: look them up when you need them and don't keep a copy. If something must happen at once when a person joins or leaves a group, listen to `GroupMembersChanged`.

**Asking when something is due for a student.** Teachers give a student or a group more time, so the due date of an assignment and the times of a quiz are those of the class and not of everybody. Never compare what a student did with `assignments.due_at` or `quizzes.closes_at` alone. Inside the two modules, `StudentDates` and `StudentTimes` give a copy of the assignment or quiz with the times of one student or of many. A query, such as the grading queue, joins `ExtendedDates` or `ExtendedTimes` from `ReadModels/` and uses their constants for the columns. A query of another module, such as the report on missing work, joins what `Modules\Assignments\Contracts\OwnDueDates` and `Modules\Quizzes\Contracts\OwnClosingTimes` return for its courses. Those two classes are the only place that decides which extension counts:

- For assignments, the student's own extension comes before those of their groups, even when it is shorter. Of several groups, the latest date counts. Nobody has less time than the class, and the cut-off is never before the student's own due date.
- For quizzes, opening, closing and extra minutes are decided one by one in the same order. Of several groups, the kindest value counts. Extra minutes also move the closing time, unless the extension sets one.

**Showing a date to students and teachers.** The home page and the page with all deadlines gather their rows from every module with dates. Tag an implementation of `Modules\Courses\Contracts\ProvidesDeadlines`, and one of `ProvidesWaitingWork` when people grade the work. Each gets all courses at once and may cost one query. A student's status comes only from what they handed in and from released grades, never from a grade that waits for its release. `OwnCourses` gives the courses a person takes part in now.

**Telling the people who run the site something.** Tag an implementation of `Modules\Core\Contracts\ProvidesAttention`. Its notices are on top of the home page. It runs on every visit of everybody, so check the ability before the first query.

**The home page.** "/" shows `Welcome` to guests and asks `Modules\Core\Contracts\ShowsHome` for everybody else. Dashboard implements it. It keeps nothing in a cache, because everything on it is personal and has to change at once when a teacher hides something. With 10,000 students, 1.5 million submissions and 760,000 attempts in the database, it takes a student 10 queries and about 27 ms of one processor core, 12 of them in PostgreSQL. A teacher with 15 courses waits about 70 ms.

**Reading the marks of a class.** `Modules\Grades\Contracts\ClassMarks` gives the total or one column of every active student, with letters rounded as in the gradebook. It includes marks that aren't released, so ask for `ViewGradebook` first.

**Reports.** Reports records nothing itself and shows nothing that its reader couldn't open elsewhere: `ReportKind::needs()` lists the abilities. Reports over many courses run inside `OneAtATime`: one in the whole installation, on one core of the database, for 15 seconds at most. Others wait 2 seconds and are then asked to come back, so that reports can't slow down an exam. Figures of courses are kept for 5 minutes, lists of people never. With 10,000 students, 600 courses in the term and 1.3 million submissions, the whole university takes 0.7 to 1.6 seconds, a department less than 0.1.

**Telling people something.** Declare the type by tagging an implementation of `ProvidesNotificationTypes`, with the texts `{texts}.name`, `.title` and `.text` in your own language files, then call `Notifier::send()` with a list of user ids of any length. It costs one trip to Redis. Kani chooses the ways, waits for quiet hours, writes in each person's language and never tells a person the same type and key twice. Titles and texts reach lock screens, so never put a mark into `params`. The modules above this one send their own types. What the modules below it announce is in `OwnNotifications` and the listeners of Notifications. Tests of any module use `Tests\Support\Outbox`, which stands in for the mail server, the push services and WAHA. [Notifications](notifications.md) explains the setup and the delivery rules.

**Being found in the search box.** Tag an implementation of `Modules\Core\Contracts\ProvidesSearchResults`. It runs while a person types and may return only what that person can open already, because a title in the list gives away that it exists. Courses finds courses for everybody, and people for teachers and assistants of a shared course. Users finds accounts for staff with `Ability::ViewUsers`. Students find no people. Store what can be searched with `Modules\Core\Contracts\SearchText`, which makes the spellings of Kurdish, Arabic and Latin keyboards equal, in a column with a trigram index. If you change its rules, change `resources/js/lib/search.ts` and `tests/search-text.json` too, and add a migration that runs `RebuildSearchText` and `RebuildCourseSearchText`. With 100,000 accounts, 20,000 courses and 600,000 course places, a search costs a student about 4 ms, a teacher 15 ms and a site admin 10 to 80 ms.

**Activating a group's accounts.** Staff activate many new accounts at once by unit. A module with groups of its own tags an implementation of `Modules\Users\Contracts\ProvidesAccountGroups`, as Courses does for the members of a course. Sis does it for the people of an [uploaded list](user-upload.md). [Activating accounts](activation.md) explains the codes.

**Reading old text files.** `Modules\Core\Contracts\TextEncodings` finds out how a file was saved and turns it into UTF-8. Questions and Sis use it for uploads.

**In the database.** A foreign key may point to a table of a module above in the table. Code never queries or joins another module's tables, with one exception:

**Reading across modules.** Some screens need one query over the tables of several modules, such as a report or a grading queue sorted by student name. Put that query in a class in `ReadModels/`. It may join tables of the modules it depends on through `DB::table()`, it only reads, and it returns Data objects. It has a test that runs it against real rows, so a changed column in the other module fails there. Try a contract first: when each module can answer its own part with one indexed query, as with deadlines, let each implement an interface and merge the results.

## Who may do what

- Ask `Modules\Users\Contracts\CurrentUser`, or `StaffAccess` for somebody else. Never compare roles. Staff roles and their abilities are in the `StaffRole` and `Ability` enums, not in the database.
- A role on an organisation unit counts for every unit under it. For a list, take the person's `Reach` and filter the query with it, so that no row needs its own check.
- Roles and units are read once per request and cached between requests. The Actions that change them clear the cache, so a change counts from the next page.
- `GuardAccount` checks on every request that the account may still be used. Suspending, archiving or a new password ends the person's sessions at once.
- `php artisan kani:setup` creates the university and the first site admin of a new installation.

## Sessions

The session driver is `revocable`. It keeps the contents in the store that `SESSION_DRIVER` names, Redis by default, and lists each signed-in session in `user_sessions`, so that a person can see and end them. Ended ones are pruned every hour. Read that table through the Users module only.

## Errors and lost connections

`abort(403)` and `abort(404)` show a page inside the app (`ShowErrorPage`). Every other error shows a plain page from `resources/views/errors`, which needs no session or database. Words passed to `abort` are never shown. When an answer to a click fails, the person gets a short message and stays on the page, so nothing they typed is lost.

`public/sw.js` keeps one page on the device: `/offline`, which says that there is no connection. It is the same for everybody and is fetched without cookies. Never let the service worker keep or repeat anything else. Phones and computers are shared, and an old exam page could cost a student their answers. For the same reason `KeepOutOfCaches` sends every page with `no-store`.

## Code rules

The tests in `tests/Architecture` enforce these:

- Every class is final and no class extends another class of the application. Extending a framework class is fine where Laravel requires it. Share code by injecting it.
- An Action is `final readonly` with one public method, `handle`.
- Every model has its own query builder, set with `#[UseEloquentBuilder]`. Reusable conditions go there, not in model scopes.
- No model observers. The Action that changes something also triggers what follows.
- Read models never write.
- No static properties. Octane keeps the application in memory, so a static value would leak into the next person's request. For the same reason, never keep the request or user in a singleton.
- Points in time are stored with a time zone (`timestampsTz`, `timestampTz`).
- Every text exists in all five languages with the same placeholders.

By convention:

- HTML from an editor goes through `Modules\Core\Contracts\RichText` before it is stored, and can then be shown as it is.
- Tests of any module make courses and members with `Tests\Support\Campus`.
- `tests/Feature/CourseWalkTest.php` walks one course through all modules. Extend it when your module touches what others show.
- Input is validated by the Data object the controller receives. There are no form requests.
- Models are unguarded, so never pass raw request input to a model.
- Anything that needs several writes runs in `DB::transaction()`. Jobs are sent only after the commit.

## Performance

- Every list is paginated and every page has a test with `expectsDatabaseQueryCount()`.
- Lazy loading throws an error in tests and development unless Laravel can load the relation for the whole list at once.
- Work that a person doesn't wait for goes to a queue from `Modules\Core\Enums\Queue`. The `exam` queue has its own workers, and [Quizzes and exams](exams.md) explains how answers survive a crash. `sis` has its own too, on the `long` connection, because a [student system sync](student-system.md) runs for minutes.
- Redis has three connections: `default` (sessions, queues, locks), `cache` (may evict) and `exam` (answers, never evicts). Each can move to its own server through the environment.
- Cache arrays and plain values, not objects. The cache refuses to restore objects.
- `tests/Load/baseline.js` measures an empty page at 600 requests per second with k6. Feature load tests go beside it. `tests/Load/exam.sh` lets thousands of students take a quiz while something breaks, and checks that no answer is missing.

## Language and direction

`Modules\Core\Enums\Locale` holds the five languages. A choice saved on the account wins, then the visitor's choice in this browser, then the browser's language, then `APP_LOCALE`. PHP and the browser read the same JSON files: shared texts in `lang/`, module texts in `Modules/{Module}/lang/`, with keys such as `courses.title` and placeholders such as `:name`.

Validation messages for forms are shared texts under `validation.`. Add a text of your own only when the general one doesn't tell the person what to do.

Laravel's `trans_choice()` has no plural rules for the Kurdish language codes, so don't use it for texts in Kurdish.
