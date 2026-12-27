<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Events\GroupMembersChanged;
use Modules\Courses\Models\CourseGroupMember;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Events\QuizRescheduled;
use Modules\Quizzes\Events\StudentTimesChanged;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\QuizExtension;
use Modules\Quizzes\Services\StudentTimes;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\Student;

beforeEach(function (): void {
    Exam::freshRedis();
    Event::fake([QuizRescheduled::class, StudentTimesChanged::class]);
    $this->freezeSecond();
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    [$this->avin, $this->bawar] = [Campus::member($this->course, CourseRole::Student), Campus::member($this->course, CourseRole::Student)];
    // Open now, 60 minutes, closes in three hours.
    $this->quiz = Exam::quiz($this->course, ['closesAt' => Exam::clock(now()->addHours(3)), 'timeLimit' => 60]);
    $this->path = "/quizzes/{$this->quiz->id}";
    $this->classCloses = $this->quiz->closes_at;
    $this->form = fn (array $change = []): array => ['studentIds' => [$this->avin->id], 'extraMinutes' => 30, 'reason' => 'Reads slowly', ...$change];
    $this->give = fn (array $change = []) => $this->actingAs($this->teacher)->from('/back')->put("{$this->path}/extensions", ($this->form)($change));
    $this->extend = fn (array $who, array $times): QuizExtension => QuizExtension::query()->create([
        'quiz_id' => $this->quiz->id, 'course_id' => $this->course->id, 'reason' => 'Because', ...$who, ...$times,
    ]);
    $this->times = function ($student): array {
        $own = resolve(StudentTimes::class)->of($this->quiz->refresh(), $student->id);

        return [
            $own->opens_at === null ? null : (int) now()->diffInMinutes($own->opens_at),
            $own->closes_at === null ? null : (int) $this->classCloses->diffInMinutes($own->closes_at),
            $own->time_limit_seconds === null ? null : intdiv($own->time_limit_seconds, 60),
        ];
    };
    $this->actingAs($this->teacher)->from('/back');
});

describe('which times count', function (): void {
    it("takes the kindest of the student's groups, one by one", function (): void {
        ($this->extend)(['group_id' => Campus::group($this->course, 'Lab A', $this->avin, $this->bawar)->id], ['opens_at' => now()->subMinutes(30), 'closes_at' => $this->classCloses->addMinutes(10)]);
        ($this->extend)(['group_id' => Campus::group($this->course, 'Lab B', $this->avin)->id], ['opens_at' => now()->subMinutes(20), 'closes_at' => $this->classCloses->addMinutes(20), 'extra_minutes' => 15]);

        expect(($this->times)($this->avin))->toBe([-30, 20, 75])
            ->and(($this->times)($this->bawar))->toBe([-30, 10, 60]);
    });

    it("takes what is the student's own first, and the rest from the group", function (): void {
        ($this->extend)(['group_id' => Campus::group($this->course, 'Lab A', $this->avin)->id], ['closes_at' => $this->classCloses->addMinutes(40), 'extra_minutes' => 60]);
        ($this->extend)(['student_id' => $this->avin->id], ['extra_minutes' => 10]);

        expect(($this->times)($this->avin))->toBe([null, 40, 70])
            ->and(($this->times)($this->bawar))->toBe([null, 0, 60]);
    });

    it('moves the closing time with the minutes, so that they can be used', function (): void {
        ($this->extend)(['student_id' => $this->avin->id], ['extra_minutes' => 25]);
        expect(($this->times)($this->avin))->toBe([null, 25, 85]);

        $this->quiz->update(['time_limit_seconds' => null]);
        expect(($this->times)($this->avin))->toBe([null, 25, null]);
    });
});

describe('before the student starts', function (): void {
    it('lets them start after the class has closed, and shows their own times', function (): void {
        ($this->give)(['extraMinutes' => null, 'closesAt' => Exam::clock($this->classCloses->addHours(5))])->assertRedirect("{$this->path}/extensions")->assertInertiaFlash('toast', 'Extension saved');
        Event::assertDispatched(fn (StudentTimesChanged $event): bool => $event->userIds === [$this->avin->id] && $event->actorId === $this->teacher->id && $event->closesAt?->equalTo($this->classCloses->addHours(5)) === true);
        Event::assertDispatchedTimes(StudentTimesChanged::class, 1);

        $this->travelTo($this->classCloses->addHours(4)->addMinutes(30));
        $this->actingAs($this->bawar)->post("{$this->path}/attempts")->assertSessionHasErrors();
        $this->get($this->path)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('facts.isExtended', false)->where('facts.closesAt', $this->classCloses->toIso8601String()));

        $this->actingAs($this->avin)->get($this->path)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('facts.isExtended', true)->where('facts.closesAt', $this->classCloses->addHours(5)->toIso8601String()));
        $student = Student::begin($this, $this->avin, $this->quiz);
        // Half an hour until their own closing time, not the hour of the time limit.
        expect(Attempt::query()->findOrFail($student->attemptId)->deadline_at->equalTo($this->classCloses->addHours(5)))->toBeTrue();
    });

    it('gives the extra minutes from the first second', function (): void {
        ($this->give)()->assertSessionHasNoErrors();

        expect(Student::begin($this, $this->avin, $this->quiz)->open()['deadline'])->toBe(now()->addMinutes(90)->getTimestampMs())
            ->and(Student::begin($this, $this->bawar, $this->quiz)->open()['deadline'])->toBe(now()->addMinutes(60)->getTimestampMs());
    });

    it('can open earlier or later for them', function (): void {
        $this->quiz->update(['opens_at' => now()->addHour()]);
        ($this->give)(['extraMinutes' => null, 'opensAt' => Exam::clock(now()->subMinute())])->assertSessionHasNoErrors();

        $this->actingAs($this->bawar)->post("{$this->path}/attempts")->assertSessionHasErrors();
        Student::begin($this, $this->avin, $this->quiz);
        expect(Attempt::query()->pluck('user_id')->all())->toBe([$this->avin->id]);
    });

    it('leaves the try of a teacher as it is for the class', function (): void {
        ($this->extend)(['student_id' => $this->teacher->id], ['extra_minutes' => 30]);
        $this->post("{$this->path}/preview")->assertRedirect();

        expect((int) now()->diffInMinutes(Attempt::query()->sole()->deadline_at))->toBe(60);
    });
});

describe('while the student is answering', function (): void {
    it('moves the timer on the server and keeps every answer', function (): void {
        $student = Student::begin($this, $this->avin, $this->quiz);
        $other = Student::begin($this, $this->bawar, $this->quiz);
        $student->save([1 => ['choice' => 'right000']], ['page' => 3])->assertOk();
        [$token, $seq] = [$student->token, $student->seq];

        ($this->give)()->assertSessionHasNoErrors();

        // The page that is open goes on without loading again, and learns the new time with its next save.
        $this->actingAs($this->avin);
        $student->save([3 => ['choice' => 'true']], ['page' => 3])->assertOk()
            ->assertJson(['status' => 'ok', 'refused' => [], 'deadline' => now()->addMinutes(90)->getTimestampMs()]);
        expect([$student->token, $student->seq])->toBe([$token, $seq + 1])
            ->and(array_keys($student->open()['answers']))->toBe([1, 3])
            ->and((int) now()->diffInMinutes(Attempt::query()->findOrFail($student->attemptId)->deadline_at))->toBe(90)
            ->and((int) now()->diffInMinutes(Attempt::query()->findOrFail($other->attemptId)->deadline_at))->toBe(60);
    });

    it('shows the student the new time on the page of the quiz', function (): void {
        $student = Student::begin($this, $this->avin, $this->quiz);
        ($this->give)();

        $this->actingAs($this->avin)->get($this->path)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('facts.timeLimit', 90)
            ->where('attempts.running', $student->attemptId)
            ->where('attempts.rows.0.canReview', false));
    });

    it('takes the time back when the extension is removed', function (): void {
        ($this->give)();
        $student = Student::begin($this, $this->avin, $this->quiz);

        $this->actingAs($this->teacher)->delete("{$this->path}/extensions/".QuizExtension::query()->sole()->id)->assertInertiaFlash('toast', 'Extension removed');

        expect($student->open()['deadline'])->toBe(now()->addMinutes(60)->getTimestampMs())
            ->and(QuizExtension::query()->count())->toBe(0);
    });

    it('reaches a group, and somebody who joins or leaves it', function (): void {
        $group = Campus::group($this->course, 'Lab A', $this->avin);
        $students = [Student::begin($this, $this->avin, $this->quiz), Student::begin($this, $this->bawar, $this->quiz)];
        $minutes = fn (): array => array_map(fn (Student $student): int => (int) now()->diffInMinutes(Attempt::query()->findOrFail($student->attemptId)->deadline_at), $students);

        ($this->give)(['studentIds' => [], 'groupId' => $group->id])->assertSessionHasNoErrors();
        expect($minutes())->toBe([90, 60]);

        Campus::group($this->course, 'Lab B', $this->bawar);
        CourseGroupMember::query()->update(['group_id' => $group->id]);
        event(new GroupMembersChanged($this->course->id, $group->id, [$this->bawar->id]));
        expect($minutes())->toBe([90, 90]);

        $group->delete();
        event(new GroupMembersChanged($this->course->id, $group->id, [$this->avin->id, $this->bawar->id]));
        expect($minutes())->toBe([60, 60])
            ->and($students[0]->open()['deadline'])->toBe(now()->addMinutes(60)->getTimestampMs());
    });

    it('never opens a finished attempt again', function (): void {
        $student = Student::begin($this, $this->avin, $this->quiz);
        $student->submit();

        $deadline = Attempt::query()->sole()->deadline_at;

        ($this->give)()->assertSessionHasNoErrors();

        expect(Attempt::query()->sole())->state->not->toBe(AttemptState::InProgress)->deadline_at->toEqual($deadline);
    });
});

describe('when the teacher changes the quiz', function (): void {
    it('keeps the extra minutes, and tells everyone their own times once', function (): void {
        ($this->extend)(['student_id' => $this->avin->id], ['extra_minutes' => 30]);
        $students = [Student::begin($this, $this->avin, $this->quiz), Student::begin($this, $this->bawar, $this->quiz)];

        $this->actingAs($this->teacher)->put($this->path, ['details' => ['title' => 'Midterm'], 'closesAt' => Exam::clock($this->classCloses->addHour()), 'timeLimit' => 80, 'maxPoints' => '20'])->assertSessionHasNoErrors();

        expect(array_map(fn (Student $student): int => (int) now()->diffInMinutes(Attempt::query()->findOrFail($student->attemptId)->deadline_at), $students))->toBe([110, 80]);
        Event::assertDispatched(fn (QuizRescheduled $event): bool => $event->extendedUserIds === [$this->avin->id]);
        Event::assertDispatched(fn (StudentTimesChanged $event): bool => $event->userIds === [$this->avin->id] && $event->closesAt?->equalTo($this->classCloses->addMinutes(90)) === true);
    });

    it('says nothing to a student whose own times stay', function (): void {
        ($this->extend)(['student_id' => $this->avin->id], ['opens_at' => now()->subDay(), 'closes_at' => $this->classCloses->addDay()]);

        $this->put($this->path, ['details' => ['title' => 'Midterm'], 'closesAt' => Exam::clock($this->classCloses->addHour()), 'timeLimit' => 60, 'maxPoints' => '20'])->assertSessionHasNoErrors();

        Event::assertDispatched(QuizRescheduled::class);
        Event::assertNotDispatched(StudentTimesChanged::class);
    });
});

it('shows marks when the class is done, and answers when the last student is', function (): void {
    $student = Student::begin($this, $this->avin, $this->quiz);
    $student->submit();
    ($this->extend)(['student_id' => $this->bawar->id], ['closes_at' => $last = $this->classCloses->addHours(2)]);
    $address = "/attempts/{$student->attemptId}";

    $this->travelTo($this->classCloses->addMinute());
    $this->actingAs($this->avin)->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Receipt')
        ->where('answersFrom', $last->toJSON())
        ->where('attempt.points', fn (mixed $points): bool => $points !== null)
        ->where('questions', []));

    $this->travelTo($last->addMinute());
    $this->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Quizzes::Receipt')->has('questions', 6));
    $this->get($this->path)->assertOk();
});

it("is on the deadlines page with the student's own time", function (): void {
    ($this->extend)(['student_id' => $this->avin->id], ['closes_at' => $this->classCloses->addDay()]);
    $row = fn ($student): ?array => collect($this->actingAs($student)->get('/')->inertiaProps('toDo'))->firstWhere('key', "quiz-{$this->quiz->id}");

    expect($row($this->avin))->toMatchArray(['isExtended' => true, 'at' => $this->classCloses->addDay()->toIso8601String()])
        ->and($row($this->bawar))->toMatchArray(['isExtended' => false, 'at' => $this->classCloses->toIso8601String()]);
});

it('refuses what makes no sense', function (Closure $prepare, array|Closure $change, string $field): void {
    $prepare($this);
    ($this->give)($change instanceof Closure ? $change() : $change)->assertSessionHasErrors($field);

    expect(QuizExtension::query()->count())->toBe(0);
})->with([
    'nothing different' => [fn (): null => null, ['extraMinutes' => null], 'extraMinutes'],
    'minutes without a limit' => [fn ($test) => $test->quiz->update(['time_limit_seconds' => null, 'closes_at' => null]), [], 'extraMinutes'],
    'closes before it opens' => [fn (): null => null, fn (): array => ['opensAt' => Exam::clock(now()->addDays(2)), 'closesAt' => Exam::clock(now()->addDay())], 'closesAt'],
    'already over' => [fn (): null => null, fn (): array => ['closesAt' => Exam::clock(now()->subHour())], 'closesAt'],
    'nobody' => [fn (): null => null, ['studentIds' => []], 'studentIds'],
    'a stranger' => [fn (): null => null, ['studentIds' => [999_999]], 'studentIds'],
    'the group of another course' => [fn (): null => null, ['studentIds' => [], 'groupId' => 999_999], 'groupId'],
    'no reason' => [fn (): null => null, ['reason' => '  '], 'reason'],
]);

it('is only for teachers', function (): void {
    $extension = ($this->extend)(['student_id' => $this->avin->id], ['extra_minutes' => 30]);

    foreach ([Campus::member($this->course, CourseRole::Assistant), $this->bawar] as $person) {
        $this->actingAs($person);
        $this->get("{$this->path}/extensions")->assertForbidden();
        $this->get("{$this->path}/extensions/students?search=a")->assertForbidden();
        $this->put("{$this->path}/extensions", ($this->form)())->assertForbidden();
        $this->delete("{$this->path}/extensions/{$extension->id}")->assertForbidden();
    }

    $other = Exam::quiz($this->course);
    $this->actingAs($this->teacher)->delete("/quizzes/{$other->id}/extensions/{$extension->id}")->assertNotFound();
});

it('lists groups and students, and finds students by name', function (): void {
    $group = Campus::group($this->course, 'Lab A', $this->bawar);
    ($this->extend)(['student_id' => $this->avin->id], ['extra_minutes' => 30]);
    ($this->give)(['studentIds' => [], 'groupId' => $group->id, 'extraMinutes' => null, 'closesAt' => $closes = Exam::clock(now()->addDay())]);
    $this->get("{$this->path}/extensions");

    $this->expectsDatabaseQueryCount(11);
    $this->get("{$this->path}/extensions?student={$this->bawar->id}")->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Extensions')
        ->where('times.timeLimit', 60)
        ->where('holdsAnswers', true)
        ->has('extensions', 2)
        ->where('extensions.0.name', 'Lab A')->where('extensions.0.closesAtLocal', $closes)->where('extensions.0.opensAtLocal', null)
        ->where('extensions.1.studentId', $this->avin->id)->where('extensions.1.extraMinutes', 30)->where('extensions.1.savedBy', null)
        ->where('chosen.0.id', $this->bawar->id));
});

it('finds students of the course by name', function (): void {
    Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff'])->update(['student_number' => '770000001']);
    $this->avin->update(['student_number' => '770000002', 'given_name' => 'Avin', 'name_search' => 'avin 770000002']);

    $found = $this->get("{$this->path}/extensions/students?search=77000000")->json();
    expect($found)->toHaveCount(1)->and($found[0])->toMatchArray(['id' => $this->avin->id, 'detail' => '770000002']);
});
