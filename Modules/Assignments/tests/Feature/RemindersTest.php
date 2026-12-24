<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Modules\Assignments\Enums\ReminderType;
use Modules\Assignments\Events\DeadlineReminderDue;
use Modules\Assignments\Jobs\RunSendDeadlineReminders;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\ContentItem;
use Tests\Support\Campus;
use Tests\Support\Coursework;

beforeEach(function (): void {
    Event::fake([DeadlineReminderDue::class]);
    $this->course = Campus::course();
    $this->student = Campus::member($this->course, CourseRole::Student);
});

it('reminds those who have not handed in their work, once for each deadline', function (): void {
    $assignment = Coursework::assignment($this->course, ['due_at' => now()->addHours(47)]);
    [$submitted, $graded, $locked] = [Campus::member($this->course, CourseRole::Student), Campus::member($this->course, CourseRole::Student), Campus::member($this->course, CourseRole::Student)];
    Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
    Campus::member($this->course, CourseRole::Teacher);
    Coursework::submission($assignment, $submitted);
    Coursework::submission($assignment, $this->student, ['status' => 'draft', 'submitted_at' => null]);
    Coursework::grade(Coursework::submission($assignment, $graded, ['status' => 'new', 'submitted_at' => null]), 10);
    AssignmentParticipantState::factory()->createOne(['assignment_id' => $assignment->id, 'student_id' => $locked->id]);

    dispatch_sync(new RunSendDeadlineReminders);
    dispatch_sync(new RunSendDeadlineReminders);

    Event::assertDispatchedTimes(DeadlineReminderDue::class, 1);
    Event::assertDispatched(fn (DeadlineReminderDue $event): bool => $event->studentIds === [$this->student->id]
        && $event->type === ReminderType::DueSoon && $event->dueAt->equalTo($assignment->due_at) && $event->courseId === $this->course->id);

    // A new date starts again, and passing it brings the second kind.
    $assignment->update(['due_at' => now()->addHours(20)]);
    dispatch_sync(new RunSendDeadlineReminders);
    Event::assertDispatchedTimes(DeadlineReminderDue::class, 2);

    $this->travel(21)->hours();
    dispatch_sync(new RunSendDeadlineReminders);
    Event::assertDispatchedTimes(DeadlineReminderDue::class, 3);
    Event::assertDispatched(fn (DeadlineReminderDue $event): bool => $event->type === ReminderType::Overdue);
});

it('stays quiet about work that nobody can hand in', function (Closure $prepare): void {
    $assignment = Coursework::assignment($this->course, ['due_at' => now()->addHours(10)]);
    $prepare($assignment, $this->course);

    dispatch_sync(new RunSendDeadlineReminders);

    Event::assertNotDispatched(DeadlineReminderDue::class);
})->with([
    'far away' => [fn ($assignment) => $assignment->update(['due_at' => now()->addHours(49)])],
    'long past' => [fn ($assignment) => $assignment->update(['due_at' => now()->subHours(3)])],
    'closed' => [fn ($assignment) => $assignment->update(['due_at' => now()->subHour(), 'cutoff_at' => now()->subHour()])],
    'not open' => [fn ($assignment) => $assignment->update(['opens_at' => now()->addHour()])],
    'on paper' => [fn ($assignment) => $assignment->update(['accepts_files' => false])],
    'hidden' => [fn ($assignment) => ContentItem::query()->whereKey($assignment->id)->update(['is_visible' => false])],
    'archived' => [fn ($assignment, $course) => $course->update(['archived_at' => now()])],
]);

it('runs every quarter of an hour', function (): void {
    $jobs = array_filter(resolve(Schedule::class)->events(), fn (Illuminate\Console\Scheduling\Event $event): bool => $event->description === RunSendDeadlineReminders::class);

    expect($jobs)->toHaveCount(1)->and(array_first($jobs)->expression)->toBe('*/15 * * * *');
});
