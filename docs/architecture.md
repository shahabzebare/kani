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

Only Core and Users exist so far. Create the next one with `php artisan module:make Files`, then `composer dump-autoload`.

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

**In the database.** A foreign key may point to a table of a module above in the table. Code still never queries or joins another module's tables.

## Who may do what

- Ask `Modules\Users\Contracts\CurrentUser`, or `StaffAccess` for somebody else. Never compare roles. Staff roles and their abilities are in the `StaffRole` and `Ability` enums, not in the database.
- A role on an organisation unit counts for every unit under it. For a list, take the person's `Reach` and filter the query with it, so that no row needs its own check.
- Roles and units are read once per request and cached between requests. The Actions that change them clear the cache, so a change counts from the next page.
- `GuardAccount` checks on every request that the account may still be used. Suspending, archiving or a new password ends the person's sessions at once.
- `php artisan kani:setup` creates the university and the first site admin of a new installation.

## Sessions

The session driver is `revocable`. It keeps the contents in the store that `SESSION_DRIVER` names, Redis by default, and lists each signed-in session in `user_sessions`, so that a person can see and end them. Ended ones are pruned every hour. Read that table through the Users module only.

## Code rules

The tests in `tests/Architecture` enforce these:

- Every class is final and no class extends another class of the application. Extending a framework class is fine where Laravel requires it. Share code by injecting it.
- An Action is `final readonly` with one public method, `handle`.
- Every model has its own query builder, set with `#[UseEloquentBuilder]`. Reusable conditions go there, not in model scopes.
- No model observers. The Action that changes something also triggers what follows.
- No static properties. Octane keeps the application in memory, so a static value would leak into the next person's request. For the same reason, never keep the request or user in a singleton.
- Points in time are stored with a time zone (`timestampsTz`, `timestampTz`).
- Every text exists in all five languages with the same placeholders.

By convention:

- Input is validated by the Data object the controller receives. There are no form requests.
- Models are unguarded, so never pass raw request input to a model.
- Anything that needs several writes runs in `DB::transaction()`. Jobs are sent only after the commit.

## Performance

- Every list is paginated and every page has a test with `expectsDatabaseQueryCount()`.
- Lazy loading throws an error in tests and development unless Laravel can load the relation for the whole list at once.
- Work that a person doesn't wait for goes to a queue from `Modules\Core\Enums\Queue`. The `exam` queue has its own workers.
- Redis has three connections: `default` (sessions, queues, locks), `cache` (may evict) and `exam` (answers, never evicts). Each can move to its own server through the environment.
- Cache arrays and plain values, not objects. The cache refuses to restore objects.
- `tests/Load/baseline.js` measures an empty page at 600 requests per second with k6. Feature load tests go beside it.

## Language and direction

`Modules\Core\Enums\Locale` holds the five languages. A choice saved on the account wins, then the visitor's choice in this browser, then the browser's language, then `APP_LOCALE`. PHP and the browser read the same JSON files: shared texts in `lang/`, module texts in `Modules/{Module}/lang/`, with keys such as `courses.title` and placeholders such as `:name`.

Validation messages for forms are shared texts under `validation.`. Add a text of your own only when the general one doesn't tell the person what to do.

Laravel's `trans_choice()` has no plural rules for the Kurdish language codes, so don't use it for texts in Kurdish.
