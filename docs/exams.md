# Quizzes and exams

How a running quiz keeps its answers, how to set a server up for an exam, and how to test one.

## Where an answer is

1. The page keeps every answer on the student's device (IndexedDB) from the moment it is typed.
2. It sends a save 2 seconds after a choice, 10 seconds after typing, and when the student moves on or hides the page.
3. The server writes the save to the `exam` Redis connection in one step and only then says "Saved".
4. `FlushAnswers` copies changed attempts from Redis to PostgreSQL every 10 seconds.
5. Handing in closes the attempt in Redis, writes everything to PostgreSQL in one transaction, and gives the student a receipt.

Saves are numbered. Each one names the newest save the page knows to be stored. When Redis knows less than that, it has lost something, and the page sends all its answers again. When the same save comes twice, the second one changes nothing.

| What breaks | What happens |
| --- | --- |
| The student's connection | The page goes on, says so, and sends everything when the connection is back |
| The browser or the phone | The student opens the quiz again on any device. Answers that were never sent are only on the first device |
| Redis restarts | Nothing confirmed is lost with `appendfsync always`. Pages that are open repeat what is missing |
| Redis is gone with its disk | Attempts come back from PostgreSQL, at most 10 seconds old. Open pages send the rest |
| A web server or a queue worker | Pages repeat their requests. Another worker goes on |
| PostgreSQL restarts | Saves go on in Redis. Handing in waits and repeats |
| Nobody presses "Hand in" | `SweepDeadlines` ends the attempt within seconds of the deadline |
| An answer comes after the end | It is kept apart, and a teacher decides whether it counts |

The clock is the server's. A student's page shows it, and never decides.

## More time for a student or a group

A teacher can give another opening or closing time, or extra minutes, also while the quiz is running. `RescheduleAttempts` then writes the new deadline of each running attempt to PostgreSQL and, after the commit, to Redis. It touches nothing but the deadline: answers, their order and the page that may save them stay, and the page learns the new time with its next save. `StartAttempt` and the change of an extension wait for each other on the row of the quiz, so nobody starts with the old time. Joining, leaving or deleting a group does the same through the `exam` queue.

- An attempt that is handed in stays handed in. More time doesn't open it again.
- Marks are shown when the quiz closes for the class. With the "exam" setting, right and wrong answers wait until the last extended closing time, for everybody, because somebody could still be answering the same questions.

## Set up a server for exams

- Give the `exam` connection its own Redis: `appendonly yes`, `appendfsync always`, `maxmemory-policy noeviction`. `compose.yaml` does. `everysec` is faster and loses up to two seconds when the power goes, except what open pages send again.
- Run Horizon and `schedule:work`. Without the scheduler, nothing ends an attempt whose student is gone.
- `HORIZON_EXAM_PROCESSES` sets how many workers the `exam` queue may use. The default is 10.
- Signing in costs more than anything else, because password hashing is slow on purpose. Ask students to sign in before the quiz opens. If a whole hall must sign in within a minute, count at most 10 sign-ins per second for each CPU core, and saves that take seconds until the rush is over.
- Requests under `/exam/` use no session. They can go to web servers of their own, so that people who sign in don't slow down people who answer.

## Load test

`tests/Load/exam.sh` starts its own web server, queue workers and Redis, fills a database with a quiz of 20 questions, and lets k6 take it as students do: sign in, open, save, hand in. Some phones die on the way. Then `exam-check.php` compares every answer that a student saw confirmed with PostgreSQL.

```sh
createdb kani_load
STUDENTS=3000 tests/Load/exam.sh                       # a normal exam
STUDENTS=3000 EVERY=5 STORM=10 tests/Load/exam.sh      # four times the saves, all handed in within 10 seconds
FAULT=redis FAULT_AT=30 tests/Load/exam.sh             # kill Redis 30 seconds before the end
```

It empties the database that it uses, so never point it at one you need. The settings are listed at the top of `exam.sh`.

### Results of 23 December 2026

One virtual machine with 4 CPU cores and 15 GB of memory ran everything: k6, the web server, the queue workers, Redis with `appendfsync always`, and PostgreSQL.

| 3,000 students | Normal exam | Four times the saves |
| --- | --- | --- |
| Each student saves every | 20 seconds | 5 seconds |
| Saves per second | about 150 | about 600 |
| Everybody hands in within | 60 seconds | 10 seconds |
| Save, median | 4 ms | 5 ms |
| Handing in, slowest 5% | 30 ms | 4.9 seconds |
| Last confirmed answers compared | 17,855 | 41,654 |
| Missing | 0 | 0 |

With 2,000 students, something was killed in the middle of the exam:

| What was killed | Answers compared | Missing |
| --- | --- | --- |
| Redis, 40 seconds before the end | 19,943 | 0 |
| Redis, 6 seconds before the end | 8,387 | 0 |
| The web server | 6,192 | 0 |
| All queue workers | 15,449 | 0 |
| PostgreSQL, 5 seconds before the end | 13,802 | 0 |
| Redis, and the last second of its disk was lost too | 8,631 | 1 |

The one missing answer was on a phone that died in the same second. Any other phone sends such answers again. With `appendfsync always`, a real power cut does not lose that second, unless the disk confirms writes that it did not make.

What this does not show:

- How the network of a university behaves. All requests came from the same machine.
- What one server can do at most. The load generator took part of the same four cores.
- A disk or a whole server that is lost for good. Redis has no replica here, so then at most the last 10 seconds come from the pages that are still open.
- Signing in was the slowest part. When 3,000 students signed in within a minute, the slowest 5% waited 4.5 seconds or more, and saves in that minute were slow too.

## Correct marks after a mistake

A teacher finds out that a key was wrong or a question was unfair. "Correct marks" on the page of the quiz has five answers to that, for each question:

| Correction | Marks |
| --- | --- |
| Newest version | Old answers are marked with the newest version of the question. Marks can go up or down. |
| Old and new answer | An answer counts if either version says so. Nobody loses. |
| Full mark | Everybody gets it, also for an empty answer. |
| Not counted | The question leaves the total, and the others make up all the points. Not for questions drawn at random. |
| Undo | Every answer is marked with the version that its student saw. |

How it works:

- `StartRegrade` and `CheckRegrade` only calculate. The teacher sees whose points would change, then `ConfirmRegrade` starts `ApplyRegrade`. Until then no mark changes.
- `ApplyRegrade` changes everything in **one transaction**: marks, totals, gradebook and history. When it is killed, PostgreSQL takes all of it back, and `RecoverAttempts` starts it again within minutes. Applying it twice changes nothing.
- If the settings of the quiz changed since the calculation, or it is more than an hour old, `ApplyRegrade` calculates again and asks the teacher again.
- A correction is a rule in `quiz_corrections`, not only a one-time change. **Attempts in progress are not touched.** They are marked by the rule once they are handed in. What a student saw stays on the attempt, so the review shows their own version and says that the question was corrected.
- Marks given by hand and overrides in the gradebook stay. The preview counts them.
- Equal answers get equal marks, so PHP marks each different answer once, and one SQL statement writes them all.
- It runs on the `grades` queue, never on `exam`. `MarkingGate` keeps a single attempt from being marked by old rules in the same moment. Marking doesn't wait for the regrade: the job comes back two seconds later.
- Students who could see their old points are told that they changed. The message says no numbers. The reason is for staff only.

`tests/Load/regrade.php` corrects four questions of a large quiz, kills the worker in the middle, checks that nothing is half changed, and adds up every total again:

```sh
DB_DATABASE=kani_load REDIS_PREFIX=kani_load: php tests/Load/regrade.php 3000 12
```

It empties the database `kani_load`. On 25 December 2026, on the machine described above:

| 3,000 attempts, 60,000 answers | |
| --- | --- |
| Preview | 0.8 seconds |
| Change all marks | 1.5 seconds |
| Killed in the middle, 12 times | nothing half changed |
| Wrong totals afterwards | 0 |
| Marking an attempt of another quiz meanwhile, median | 6.1 ms (5.8 ms alone) |
