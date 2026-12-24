<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Assignments\Enums\ReminderType;
use Modules\Assignments\Events\DeadlineReminderDue;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\ReadModels\UnsubmittedWork;

/**
 * Announces deadlines that are near or have just passed to the students who have not handed in their work. A new due
 * date starts new reminders.
 */
final readonly class SendDeadlineReminders
{
    private const int HOURS_BEFORE = 48;

    /** Long enough for a scheduler that was down for a while, short enough to still be news. */
    private const int HOURS_AFTER = 2;

    public function __construct(private UnsubmittedWork $work) {}

    public function handle(): void
    {
        $now = now()->toImmutable();

        $this->send(ReminderType::DueSoon, $this->work->dueBetween($now, $now->addHours(self::HOURS_BEFORE)));
        $this->send(ReminderType::Overdue, $this->work->dueBetween($now->subHours(self::HOURS_AFTER), $now));
    }

    /**
     * @param  list<int>  $assignmentIds
     */
    private function send(ReminderType $type, array $assignmentIds): void
    {
        foreach (Assignment::query()->whereKey($assignmentIds)->lazyById() as $assignment) {
            DB::transaction(fn () => $this->remind($type, $assignment));
        }
    }

    private function remind(ReminderType $type, Assignment $assignment): void
    {
        $students = $this->work->studentsToRemind($assignment, $type);

        if ($students === [] || $assignment->due_at === null) {
            return;
        }

        foreach (array_chunk($students, 1000) as $chunk) {
            DB::table('assignment_reminders_sent')->insertOrIgnore(array_map(fn (int $studentId): array => [
                'assignment_id' => $assignment->id,
                'student_id' => $studentId,
                'type' => $type->value,
                'due_at' => $assignment->due_at,
            ], $chunk));
        }

        event(new DeadlineReminderDue($assignment->course_id, $assignment->id, $type, $assignment->due_at, $students));
    }
}
