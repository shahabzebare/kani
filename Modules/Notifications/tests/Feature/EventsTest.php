<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Assignments\Enums\ReminderType;
use Modules\Assignments\Events\DeadlineReminderDue;
use Modules\Assignments\Events\DueDateMovedEarlier;
use Modules\Assignments\Events\ExtensionGranted;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Events\WorkReturned;
use Modules\Assignments\Events\WorkSubmitted;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Models\CourseMember;
use Modules\Grades\Events\MarksReleased;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Models\PushSubscription;
use Modules\Quizzes\Events\AttemptSubmitted;
use Modules\Quizzes\Events\QuizRegraded;
use Modules\Quizzes\Events\QuizRescheduled;
use Modules\Quizzes\Events\StudentTimesChanged;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Events\PasswordChanged;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Exam;
use Tests\Support\Outbox;

beforeEach(function (): void {
    $this->outbox = new Outbox;
    $this->outbox->whatsAppWorks()->pushServiceSays(...array_fill(0, 20, 201));
    $this->travelTo('2026-12-24 09:00:00');
    $this->course = Campus::course(['title' => 'Databases']);
    $this->student = $this->outbox->reachable(Campus::member($this->course, CourseRole::Student));
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->assistant = Campus::member($this->course, CourseRole::Assistant);
});

/**
 * @return list<array{string, int}> the type and the person, in the order they were told
 */
function told(): array
{
    return Notification::query()->orderBy('id')->get()->map(fn (Notification $row): array => [$row->type_key, $row->user_id])->all();
}

describe('an assignment', function (): void {
    beforeEach(function (): void {
        $this->work = Coursework::assignment($this->course, ['due_at' => now()->addDays(2)]);
        $this->link = fn (): string => $this->actingAs($this->student)->get(route('notifications.open', Notification::query()->sole()->id))->headers->get('Location');
    });

    it('tells about a grade without ever showing it outside Kani', function (): void {
        DB::table('notification_type_channels')->where('type_key', 'assignment.graded')->update(['state' => 'permitted_on']);
        Coursework::grade(Coursework::submission($this->work, $this->student), 17.25);

        event(new GradesReleased($this->course->id, $this->work->id, [$this->student->id], false));

        expect(told())->toBe([['assignment.graded', $this->student->id]])
            ->and($this->outbox->emails())->toBe(['Graded: ER to tables'])
            ->and($this->outbox->pushes()[0])->toMatchArray(['title' => 'Graded: ER to tables', 'body' => 'Databases. Open it to see your grade and the feedback.'])
            ->and($this->outbox->whatsApps())->toHaveCount(1)
            ->and($this->outbox->whatsApps()[0])->toContain('Graded: ER to tables')->not->toContain('17')
            ->and(($this->link)())->toBe(route('assignments.show', $this->work->id));
    });

    it('tells about a changed grade, and about work that is given back', function (): void {
        event(new GradesReleased($this->course->id, $this->work->id, [$this->student->id], true));
        event(new WorkReturned($this->course->id, $this->work->id, [$this->student->id]));

        expect(told())->toBe([['grades.changed_after_release', $this->student->id], ['assignment.returned', $this->student->id]]);
    });

    it('reminds once for each due date', function (): void {
        $soon = new DeadlineReminderDue($this->course->id, $this->work->id, ReminderType::DueSoon, now()->addDays(2)->toImmutable(), [$this->student->id]);
        event($soon);
        event($soon);
        event(new DeadlineReminderDue($this->course->id, $this->work->id, ReminderType::Overdue, now()->toImmutable(), [$this->student->id]));

        expect(told())->toBe([['assignment.due_soon', $this->student->id], ['assignment.overdue', $this->student->id]])
            ->and($this->outbox->emails()[0])->toBe('Due 26/12/2026 12:00: ER to tables');
    });

    it('does not remind a student who has handed in meanwhile', function (): void {
        Coursework::submission($this->work, $this->student);

        event(new DeadlineReminderDue($this->course->id, $this->work->id, ReminderType::DueSoon, now()->addDays(2)->toImmutable(), [$this->student->id]));

        expect($this->outbox->emails())->toBe([])->and($this->outbox->pushRequests())->toBe([]);
    });

    it('warns by every means when a deadline moves earlier', function (): void {
        event(new DueDateMovedEarlier($this->course->id, $this->work->id, $this->teacher->id, now()->addDay()->toImmutable(), [$this->student->id]));

        expect($this->outbox->emails())->toBe(['Earlier deadline: ER to tables'])
            ->and($this->outbox->whatsApps()[0])->toContain('It is now due 25/12/2026 12:00.');
    });

    it('tells who got more time, and until when', function (): void {
        event(new ExtensionGranted($this->course->id, $this->work->id, $this->teacher->id, now()->addDays(5)->toImmutable(), [$this->student->id]));

        expect(told())->toBe([['assignment.extension_granted', $this->student->id]])
            ->and($this->outbox->emails())->toBe(['More time: ER to tables'])
            ->and($this->outbox->pushes()[0]['body'])->toBe('Databases. It is now due 29/12/2026 12:00 for you.')
            ->and($this->outbox->whatsApps())->toBe([]);
    });

    it('sends a receipt, and tells the teachers when they want to know', function (int $late, bool $notifyGraders, array $graderTypes): void {
        event(new WorkSubmitted($this->course->id, $this->work->id, $this->student->id, 5, now()->toImmutable(), $late, 'AB12CD', $notifyGraders));

        expect(told())->toBe([
            ['assignment.submission_receipt', $this->student->id],
            ...array_map(fn (string $type): array => [$type, $this->teacher->id], $graderTypes),
            ...array_map(fn (string $type): array => [$type, $this->assistant->id], $graderTypes),
        ])->and($this->outbox->emails())->toBe(['Handed in: ER to tables']);
    })->with([
        [0, false, []],
        [0, true, ['assignment.submitted_for_grader']],
        [60, true, ['assignment.late_submitted_for_grader']],
    ]);

    it('says nothing when nobody can see it any more', function (): void {
        DB::table('content_items')->where('id', $this->work->id)->update(['is_visible' => false]);

        event(new WorkReturned($this->course->id, $this->work->id, [$this->student->id]));

        expect(told())->toBe([]);
    });
});

describe('a quiz', function (): void {
    beforeEach(function (): void {
        $this->quiz = Exam::quiz($this->course);
        $this->move = fn (?string $opens, ?string $closes, ?string $opened) => event(new QuizRescheduled(
            $this->course->id,
            $this->quiz->id,
            $this->teacher->id,
            $opens === null ? null : now()->toImmutable()->modify($opens),
            $closes === null ? null : now()->toImmutable()->modify($closes),
            $opened === null ? null : now()->toImmutable()->modify($opened),
        ));
    });

    it('sends a receipt for the answers', function (): void {
        event(new AttemptSubmitted(9, $this->quiz->id, $this->student->id, now()->toImmutable(), 'QZ99'));

        expect(told())->toBe([['quiz.submission_confirmation', $this->student->id]])
            ->and($this->outbox->emails())->toBe(['Handed in: Midterm']);
    });

    it('tells a student that a mark they had seen was corrected, once and without the mark', function (): void {
        event(new QuizRegraded($this->course->id, $this->quiz->id, 3, [$this->student->id]));
        event(new QuizRegraded($this->course->id, $this->quiz->id, 3, [$this->student->id]));

        expect(told())->toBe([['grades.changed_after_release', $this->student->id]])
            ->and($this->outbox->emails())->toBe(['Grade changed: Midterm']);
    });

    it('warns students when it moves and is near', function (): void {
        ($this->move)('+1 day', null, '+2 days');

        expect(told())->toBe([['quiz.time_changed', $this->student->id]])
            ->and($this->outbox->whatsApps()[0])->toContain('Opens: 25/12/2026 12:00. Closes: –.');
    });

    it('also warns when it was near and moves far away, or is always open', function (?string $opens, ?string $opened): void {
        ($this->move)($opens, '+30 days', $opened);

        expect(told())->toHaveCount(1);
    })->with([['+20 days', '+1 day'], [null, null]]);

    it('tells a student their own times, also far ahead, and not those of the class', function (): void {
        $class = [$this->course->id, $this->quiz->id, $this->teacher->id];
        event(new QuizRescheduled(...$class, opensAt: now()->addDay()->toImmutable(), closesAt: null, openedAt: null, extendedUserIds: [$this->student->id]));
        expect(told())->toBe([]);

        event(new StudentTimesChanged(...$class, opensAt: null, closesAt: now()->subDay()->toImmutable(), userIds: [$this->student->id]));
        expect(told())->toBe([]);

        event(new StudentTimesChanged(...$class, opensAt: null, closesAt: now()->addDays(20)->toImmutable(), userIds: [$this->student->id]));
        expect(told())->toBe([['quiz.time_changed', $this->student->id]])
            ->and($this->outbox->whatsApps()[0])->toContain('Closes: 13/01/2027 12:00.');
    });

    it('stays quiet when it is far away or over', function (?string $opens, ?string $closes): void {
        ($this->move)($opens, $closes, $opens);

        expect(told())->toBe([]);
    })->with([['+10 days', '+11 days'], ['-2 days', '-1 day']]);
});

describe('a course', function (): void {
    it('welcomes new members', function (): void {
        event(new CourseMembersAdded($this->course->id, [$this->student->id], CourseRole::Student));

        expect(told())->toBe([['enrolment.added', $this->student->id]])
            ->and($this->outbox->pushes()[0]['title'])->toBe('New course: Databases');
    });

    it('announces released marks, but leaves assignments to announce their own', function (): void {
        $assignment = Coursework::assignment($this->course);
        $quiz = Exam::quiz($this->course);

        event(new MarksReleased($this->course->id, 1, $assignment->id, [$this->student->id]));
        event(new MarksReleased($this->course->id, 1, 999_999, [$this->student->id]));
        expect(told())->toBe([]);

        event(new MarksReleased($this->course->id, 1, null, [$this->student->id]));
        event(new MarksReleased($this->course->id, 2, $quiz->id, [$this->student->id]));
        expect(told())->toBe([['grades.released', $this->student->id], ['grades.released', $this->student->id]]);
    });

    it('says nothing to somebody who has left', function (): void {
        CourseMember::query()->where('user_id', $this->student->id)->delete();

        event(new CourseMembersAdded($this->course->id, [$this->student->id], CourseRole::Student));

        expect(told())->toBe([]);
    });
});

describe('an account', function (): void {
    it('warns when the password changes, on the phone and in the app', function (): void {
        event(new PasswordChanged($this->student->id, $this->student->id));

        expect(told())->toBe([['account.password_changed', $this->student->id]])
            ->and($this->outbox->pushRequests())->toHaveCount(1)
            // Users sends the email.
            ->and($this->outbox->emails())->toBe([]);
    });

    it('takes everything along when it is anonymised', function (): void {
        event(new PasswordChanged($this->student->id, $this->student->id));
        DB::table('notification_preferences')->insert(['user_id' => $this->student->id, 'type_key' => 'enrolment.added', 'channel' => 'email', 'enabled' => true]);
        DB::table('course_notification_mutes')->insert(['user_id' => $this->student->id, 'course_id' => $this->course->id]);

        event(new AccountAnonymised($this->student->id, $this->teacher->id));

        expect(Notification::query()->count() + PushSubscription::query()->count() + NotificationSettings::query()->count())->toBe(0)
            ->and(DB::table('notification_preferences')->count() + DB::table('course_notification_mutes')->count())->toBe(0);
    });
});
