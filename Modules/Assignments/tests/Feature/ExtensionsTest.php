<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Modules\Assignments\Enums\ReminderType;
use Modules\Assignments\Events\DeadlineReminderDue;
use Modules\Assignments\Events\DueDateMovedEarlier;
use Modules\Assignments\Events\ExtensionGranted;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Events\WorkSubmitted;
use Modules\Assignments\Jobs\RunRecalculatePenalties;
use Modules\Assignments\Jobs\RunSendDeadlineReminders;
use Modules\Assignments\Models\AssignmentExtension;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Services\StudentDates;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Events\GroupMembersChanged;
use Modules\Courses\Models\CourseGroupMember;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Tests\Support\Campus;
use Tests\Support\Coursework;

beforeEach(function (): void {
    Event::fake([DeadlineReminderDue::class, DueDateMovedEarlier::class, ExtensionGranted::class, GradesReleased::class, WorkSubmitted::class]);
    $this->travelTo('2027-01-10 09:00:00');
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->assistant = Campus::member($this->course, CourseRole::Assistant);
    [$this->avin, $this->bawar, $this->dilan] = [Campus::member($this->course, CourseRole::Student), Campus::member($this->course, CourseRole::Student), Campus::member($this->course, CourseRole::Student)];
    $this->assignment = Coursework::assignment($this->course, ['due_at' => now()->subDay(), 'cutoff_at' => now()->subHour(), 'late_penalty_enabled' => true]);
    $this->path = "/assignments/{$this->assignment->id}";
    // At the university's clock, three hours ahead.
    $this->form = fn (array $change = []): array => ['studentIds' => [$this->avin->id], 'dueAt' => '2027-01-12T12:00', 'reason' => 'Medical report', ...$change];
    $this->dueAt = fn ($student): string => resolve(StudentDates::class)->of($this->assignment->refresh(), $student->id)->due_at->toDateTimeString();
    $this->actingAs($this->teacher)->from('/back');
});

describe('which date counts', function (): void {
    it("is the latest of the student's groups", function (): void {
        Coursework::extension($this->assignment, Campus::group($this->course, 'Lab A', $this->avin, $this->bawar), now()->addDay());
        Coursework::extension($this->assignment, Campus::group($this->course, 'Lab B', $this->avin), now()->addDays(3));

        expect(($this->dueAt)($this->avin))->toBe('2027-01-13 09:00:00')
            ->and(($this->dueAt)($this->bawar))->toBe('2027-01-11 09:00:00')
            ->and(($this->dueAt)($this->dilan))->toBe('2027-01-09 09:00:00');
    });

    it("is the student's own before that of a group, also when it is earlier", function (): void {
        Coursework::extension($this->assignment, Campus::group($this->course, 'Lab A', $this->avin), now()->addDays(3));
        Coursework::extension($this->assignment, $this->avin, now()->addDay());

        expect(($this->dueAt)($this->avin))->toBe('2027-01-11 09:00:00');
    });

    it('is never before that of the class', function (): void {
        Coursework::extension($this->assignment, $this->avin, now()->addDay());
        $this->assignment->update(['due_at' => now()->addDays(5), 'cutoff_at' => null]);

        expect(($this->dueAt)($this->avin))->toBe('2027-01-15 09:00:00');

        $this->assignment->update(['due_at' => null, 'late_penalty_enabled' => false]);
        expect(resolve(StudentDates::class)->of($this->assignment, $this->avin->id)->due_at)->toBeNull();
    });

    it('moves the cut-off only as far as needed', function (): void {
        Coursework::extension($this->assignment, $this->avin, now()->addDay());
        Coursework::extension($this->assignment, $this->bawar, now()->subHours(10));
        $dates = resolve(StudentDates::class)->ofMany($this->assignment, [$this->avin->id, $this->bawar->id]);

        expect($dates[$this->avin->id]->cutoff_at->toDateTimeString())->toBe('2027-01-11 09:00:00')
            ->and($dates[$this->bawar->id]->cutoff_at->toDateTimeString())->toBe('2027-01-10 08:00:00')
            ->and($dates[$this->avin->id]->isDirty())->toBeFalse();
    });
});

describe('giving more time', function (): void {
    it('lets a student hand in after everyone else', function (): void {
        $work = ['text' => '<p>My diagram</p>', 'version' => 0, 'submit' => true, 'fileIds' => []];
        $this->assignment->update(['accepts_text' => true, 'require_statement' => false]);
        $this->actingAs($this->avin)->put("{$this->path}/submission", $work)->assertSessionHasErrors('submission');

        $this->actingAs($this->teacher)->put("{$this->path}/extensions", ($this->form)())->assertRedirect("{$this->path}/extensions")->assertInertiaFlash('toast', 'Extension saved');

        expect(AssignmentExtension::query()->sole()->only('student_id', 'group_id', 'reason', 'created_by', 'updated_by'))
            ->toBe(['student_id' => $this->avin->id, 'group_id' => null, 'reason' => 'Medical report', 'created_by' => $this->teacher->id, 'updated_by' => $this->teacher->id]);
        Event::assertDispatched(fn (ExtensionGranted $event): bool => $event->studentIds === [$this->avin->id] && $event->dueAt->toDateTimeString() === '2027-01-12 09:00:00' && $event->actorId === $this->teacher->id);

        $this->actingAs($this->avin)->get($this->path)->assertInertia(fn ($page) => $page
            ->where('assignment.isExtended', true)
            ->where('assignment.dueAt', '2027-01-12T09:00:00+00:00')
            ->where('assignment.cutoffAt', '2027-01-12T09:00:00+00:00')
            ->where('own.refusal', null));
        $this->put("{$this->path}/submission", $work)->assertSessionHasNoErrors();
        Event::assertDispatched(fn (WorkSubmitted $event): bool => $event->studentId === $this->avin->id && $event->lateBySeconds === 0);

        // Nobody else has more time.
        $this->actingAs($this->bawar)->get($this->path)->assertInertia(fn ($page) => $page->where('assignment.isExtended', false)->where('assignment.dueAt', '2027-01-09T09:00:00+00:00'));
        $this->put("{$this->path}/submission", $work)->assertSessionHasErrors('submission');
    });

    it('reaches a whole group, and only the students in it', function (): void {
        $group = Campus::group($this->course, 'Lab A', $this->avin, $this->bawar, $this->teacher);
        Coursework::extension($this->assignment, $this->bawar, now()->addDays(9));

        $this->put("{$this->path}/extensions", ($this->form)(['studentIds' => [], 'groupId' => $group->id]))->assertSessionHasNoErrors();

        Event::assertDispatchedTimes(ExtensionGranted::class, 1);
        // Bawar keeps their own date.
        Event::assertDispatched(fn (ExtensionGranted $event): bool => $event->studentIds === [$this->avin->id]);
    });

    it('replaces an extension the student has already', function (): void {
        Coursework::extension($this->assignment, $this->avin, now()->addDays(9));

        $this->put("{$this->path}/extensions", ($this->form)(['studentIds' => [$this->avin->id, $this->bawar->id], 'reason' => 'Shorter after all']))->assertSessionHasNoErrors();

        expect(AssignmentExtension::query()->count())->toBe(2)
            ->and(AssignmentExtension::query()->pluck('reason')->unique()->all())->toBe(['Shorter after all']);
        Event::assertDispatched(fn (ExtensionGranted $event): bool => $event->studentIds === [$this->bawar->id]);
        Event::assertDispatched(fn (DueDateMovedEarlier $event): bool => $event->studentIds === [$this->avin->id] && $event->dueAt->toDateTimeString() === '2027-01-12 09:00:00');
    });

    it('refuses what makes no sense', function (Closure $prepare, array $change, string $field): void {
        $prepare($this);
        $this->put("{$this->path}/extensions", ($this->form)($change))->assertSessionHasErrors($field);

        expect(AssignmentExtension::query()->count())->toBe(0);
    })->with([
        'not later than the class' => [fn (): null => null, ['dueAt' => '2027-01-09T12:00'], 'dueAt'],
        'no due date' => [fn ($test) => $test->assignment->update(['due_at' => null, 'late_penalty_enabled' => false]), [], 'dueAt'],
        'final grades' => [fn ($test) => GradeItem::query()->where('content_item_id', $test->assignment->id)->update(['locked_at' => now()]), [], 'dueAt'],
        'nobody' => [fn (): null => null, ['studentIds' => []], 'studentIds'],
        'a stranger' => [fn (): null => null, ['studentIds' => [999_999]], 'studentIds'],
        'the group of another course' => [fn (): null => null, ['studentIds' => [], 'groupId' => 999_999], 'groupId'],
        'no reason' => [fn (): null => null, ['reason' => '   '], 'reason'],
    ]);

    it('is for people who grade', function (): void {
        $extension = Coursework::extension($this->assignment, $this->avin, now()->addDay());

        foreach ([Campus::member($this->course, CourseRole::Viewer), $this->bawar] as $person) {
            $this->actingAs($person);
            $this->get("{$this->path}/extensions")->assertForbidden();
            $this->get("{$this->path}/extensions/students?search=a")->assertForbidden();
            $this->put("{$this->path}/extensions", ($this->form)())->assertForbidden();
            $this->delete("{$this->path}/extensions/{$extension->id}")->assertForbidden();
        }

        $this->actingAs($this->assistant)->get("{$this->path}/extensions")->assertOk();
        $other = Coursework::assignment($this->course);
        $this->delete("/assignments/{$other->id}/extensions/{$extension->id}")->assertNotFound();
    });
});

describe('after work is handed in', function (): void {
    beforeEach(function (): void {
        Coursework::lateRules([], [], 10);
        // A day after the class date.
        $this->submission = Coursework::submission($this->assignment, $this->avin, ['submitted_at' => now(), 'online_text' => 'My diagram']);
        $this->put("{$this->path}/submissions/{$this->avin->id}", ['points' => '16', 'version' => 0, 'feedback' => null, 'fileIds' => [], 'notify' => false, 'next' => false])->assertSessionHasNoErrors();
        AssignmentGrade::query()->update(['released_at' => now()]);
        $this->final = fn (): array => [AssignmentGrade::query()->sole()->final_points, (float) GradeEntry::query()->sole()->activity_points];
    });

    it('takes the late penalty back, and puts it on again', function (): void {
        expect(($this->final)())->toBe([14.0, 14.0]);

        $this->put("{$this->path}/extensions", ($this->form)());
        expect(($this->final)())->toBe([16.0, 16.0])
            ->and(AssignmentGrade::query()->sole()->late_by_seconds)->toBe(0);
        Event::assertDispatched(fn (GradesReleased $event): bool => $event->isChange && $event->studentIds === [$this->avin->id]);

        $this->delete("{$this->path}/extensions/".AssignmentExtension::query()->sole()->id)->assertInertiaFlash('toast', 'Extension removed');
        expect(($this->final)())->toBe([14.0, 14.0])
            // The work itself never changes.
            ->and($this->submission->refresh()->only('status', 'online_text', 'submitted_at', 'version'))->toEqual($this->submission->only('status', 'online_text', 'submitted_at', 'version'));
        Event::assertDispatched(fn (DueDateMovedEarlier $event): bool => $event->studentIds === [$this->avin->id] && $event->dueAt->equalTo($this->assignment->due_at));
    });

    it('changes nothing once the grades are final', function (): void {
        $extension = Coursework::extension($this->assignment, $this->avin, now()->addDay());
        GradeItem::query()->where('content_item_id', $this->assignment->id)->update(['locked_at' => now()]);

        $this->delete("{$this->path}/extensions/{$extension->id}")->assertSessionHasErrors('dueAt');

        expect(AssignmentExtension::query()->count())->toBe(1);
    });

    it('leaves the grades of everyone else alone', function (): void {
        Coursework::submission($this->assignment, $this->bawar, ['submitted_at' => now()]);
        $this->put("{$this->path}/submissions/{$this->bawar->id}", ['points' => '16', 'version' => 0, 'feedback' => null, 'fileIds' => [], 'notify' => false, 'next' => false]);
        // The teacher moved the date and decided that given grades keep their penalty.
        $this->assignment->update(['due_at' => now()->addHour(), 'cutoff_at' => null]);

        $this->put("{$this->path}/extensions", ($this->form)());

        expect(AssignmentGrade::query()->orderBy('id')->pluck('final_points')->all())->toBe([16.0, 14.0]);
    });

    it('counts for a grade that is given later', function (): void {
        $this->assignment->update(['cutoff_at' => null]);
        Coursework::extension($this->assignment, $this->avin, now()->addDay());
        $version = AssignmentGrade::query()->sole()->version;

        $this->get("{$this->path}/submissions/{$this->avin->id}")->assertInertia(fn ($page) => $page->where('submission.lateBySeconds', 0)->where('penalty.points', 0)->where('assignment.isExtended', true));
        $this->put("{$this->path}/submissions/{$this->avin->id}", ['points' => '17', 'version' => $version, 'feedback' => null, 'fileIds' => [], 'notify' => false, 'next' => false]);

        expect(($this->final)())->toBe([17.0, 17.0]);
    });

    it('follows somebody who joins or leaves the group', function (): void {
        $group = Campus::group($this->course, 'Lab A', $this->bawar);
        Coursework::extension($this->assignment, $group, now()->addDay());
        expect(($this->final)())->toBe([14.0, 14.0]);

        Campus::group($this->course, 'Lab B', $this->avin);
        CourseGroupMember::query()->whereNot('group_id', $group->id)->update(['group_id' => $group->id]);
        event(new GroupMembersChanged($this->course->id, $group->id, [$this->avin->id]));
        expect(($this->final)())->toBe([16.0, 16.0]);

        CourseGroupMember::query()->delete();
        event(new GroupMembersChanged($this->course->id, $group->id, [$this->avin->id, $this->bawar->id]));
        expect(($this->final)())->toBe([14.0, 14.0]);
    });

    it('needs no work for grades without late penalties', function (): void {
        Queue::fake();
        $this->assignment->update(['late_penalty_enabled' => false]);
        $this->put("{$this->path}/extensions", ($this->form)());
        Queue::assertNothingPushed();

        $jobs = [new RunRecalculatePenalties(1), new RunRecalculatePenalties(1, [1]), new RunRecalculatePenalties(1, [2])];
        expect(array_unique(array_map(fn (RunRecalculatePenalties $job): string => $job->uniqueId(), $jobs)))->toHaveCount(3);
    });
});

describe('the rest of the assignment', function (): void {
    it('shows who is late by their own date in the grading queue', function (): void {
        Coursework::extension($this->assignment, $this->avin, now()->addDay());
        Coursework::submission($this->assignment, $this->avin, ['submitted_at' => now()]);
        Coursework::submission($this->assignment, $this->bawar, ['submitted_at' => now()]);

        $this->get("{$this->path}/submissions?filter=late")->assertInertia(fn ($page) => $page->has('rows', 1)->where('rows.0.studentId', $this->bawar->id)->where('counts.late', 1));
        $rows = collect($this->get("{$this->path}/submissions")->inertiaProps('rows'))->keyBy('studentId');
        expect($rows[$this->avin->id]['lateBySeconds'])->toBe(0)
            ->and($rows[$this->avin->id]['extendedUntil'])->toBe('2027-01-11T09:00:00+00:00')
            ->and($rows[$this->bawar->id]['lateBySeconds'])->toBe(86_400)
            ->and($rows[$this->bawar->id]['extendedUntil'])->toBeNull();
    });

    it('gives work back only to those who can hand in again', function (): void {
        Coursework::extension($this->assignment, $this->avin, now()->addDay());
        Coursework::submission($this->assignment, $this->avin);
        Coursework::submission($this->assignment, $this->bawar);

        $this->post("{$this->path}/returns", ['studentIds' => [$this->bawar->id]])->assertSessionHasErrors('studentIds');
        $this->post("{$this->path}/returns", ['studentIds' => [$this->avin->id, $this->bawar->id]])->assertSessionHasNoErrors();

        expect(AssignmentSubmission::query()->where('status', 'draft')->pluck('student_id')->all())->toBe([$this->avin->id]);
    });

    it('reminds each student of their own date', function (): void {
        $this->assignment->update(['due_at' => now()->addDay(), 'cutoff_at' => null]);
        Coursework::extension($this->assignment, $this->avin, now()->addDays(4));

        dispatch_sync(new RunSendDeadlineReminders);
        Event::assertDispatchedTimes(DeadlineReminderDue::class, 1);
        Event::assertDispatched(fn (DeadlineReminderDue $event): bool => $event->studentIds === [$this->bawar->id, $this->dilan->id]);

        // For the class it is long over.
        $this->assignment->update(['cutoff_at' => now()->addDays(2)]);
        $this->travel(3)->days();
        dispatch_sync(new RunSendDeadlineReminders);
        dispatch_sync(new RunSendDeadlineReminders);
        Event::assertDispatchedTimes(DeadlineReminderDue::class, 2);
        Event::assertDispatched(fn (DeadlineReminderDue $event): bool => $event->studentIds === [$this->avin->id] && $event->type === ReminderType::DueSoon && $event->dueAt->toDateTimeString() === '2027-01-14 09:00:00');
    });

    it("is on the home page and the deadlines page with the student's own date", function (): void {
        Coursework::extension($this->assignment, Campus::group($this->course, 'Lab A', $this->avin), now()->addDay());

        $row = fn ($student): ?array => collect($this->actingAs($student)->get('/')->inertiaProps('toDo'))->firstWhere('key', "assignment-{$this->assignment->id}");
        expect($row($this->avin))->toMatchArray(['status' => 'open', 'isExtended' => true, 'at' => '2027-01-11T09:00:00+00:00', 'lateUntil' => '2027-01-11T09:00:00+00:00'])
            ->and($row($this->bawar))->toBeNull();
    });
});

describe('the page', function (): void {
    it('lists groups and students, with who gave the time', function (): void {
        $group = Campus::group($this->course, 'Lab A', $this->bawar);
        Coursework::extension($this->assignment, $this->avin, now()->addDay());
        $this->put("{$this->path}/extensions", ($this->form)(['studentIds' => [], 'groupId' => $group->id]));
        $this->get("{$this->path}/extensions");

        $this->expectsDatabaseQueryCount(13);
        $this->get("{$this->path}/extensions?student={$this->dilan->id}")->assertOk()->assertInertia(fn ($page) => $page
            ->component('Assignments::Extensions')
            ->where('dueAtLocal', '2027-01-09T12:00')
            ->has('extensions', 2)
            ->where('extensions.0.name', 'Lab A')->where('extensions.0.groupId', $group->id)->where('extensions.0.savedBy', fn (string $name): bool => str_contains($name, $this->teacher->given_name))
            ->where('extensions.0.dueAtLocal', '2027-01-12T12:00')
            ->where('extensions.1.studentId', $this->avin->id)->where('extensions.1.savedBy', null)
            ->where('groups.0.name', 'Lab A')
            ->where('chosen.0.id', $this->dilan->id));
    });

    it('finds students of the course by name', function (): void {
        Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff'])->update(['student_number' => '770000001']);
        $this->avin->update(['student_number' => '770000002', 'given_name' => 'Avin', 'name_search' => 'avin 770000002']);

        // By their id, because the other students have random names.
        $avin = collect($this->get("{$this->path}/submissions")->inertiaProps('rows'))->firstWhere('studentId', $this->avin->id);

        $this->get("{$this->path}/extensions/students?search=77000000")->assertExactJson([
            ['id' => $this->avin->id, 'name' => $avin['name'], 'initials' => $avin['initials'], 'detail' => '770000002'],
        ]);
    });
});

it('ends with its group and its assignment', function (): void {
    $group = Campus::group($this->course, 'Lab A', $this->avin);
    Coursework::extension($this->assignment, $group, now()->addDay());
    $group->delete();
    expect(AssignmentExtension::query()->count())->toBe(0);

    Coursework::extension($this->assignment, $this->avin, now()->addDay());
    DB::table('assignments')->where('id', $this->assignment->id)->delete();
    expect(AssignmentExtension::query()->count())->toBe(0);
});
