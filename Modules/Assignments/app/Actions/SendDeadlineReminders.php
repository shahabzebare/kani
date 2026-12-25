<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Enums\ReminderType;
use Modules\Assignments\Events\DeadlineReminderDue;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\ReadModels\UnsubmittedWork;

/**
 * Announces deadlines that are near or have just passed to the students who have not handed in their work. A new due
 * date, or an extension, starts new reminders.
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

        $this->send(ReminderType::DueSoon, $now, $now->addHours(self::HOURS_BEFORE));
        $this->send(ReminderType::Overdue, $now->subHours(self::HOURS_AFTER), $now);
    }

    private function send(ReminderType $type, CarbonImmutable $from, CarbonImmutable $to): void
    {
        foreach (Assignment::query()->whereKey($this->work->dueBetween($from, $to))->lazyById() as $assignment) {
            DB::transaction(function () use ($type, $assignment, $from, $to): void {
                foreach ($this->work->toRemind($assignment, $type, $from, $to) as ['dueAt' => $dueAt, 'studentIds' => $studentIds]) {
                    $this->remind($type, $assignment, $dueAt, $studentIds);
                }
            });
        }
    }

    /**
     * @param  list<int>  $studentIds
     */
    private function remind(ReminderType $type, Assignment $assignment, CarbonImmutable $dueAt, array $studentIds): void
    {
        foreach (array_chunk($studentIds, 1000) as $chunk) {
            DB::table('assignment_reminders_sent')->insertOrIgnore(array_map(fn (int $studentId): array => [
                'assignment_id' => $assignment->id,
                'student_id' => $studentId,
                'type' => $type->value,
                'due_at' => $dueAt,
            ], $chunk));
        }

        event(new DeadlineReminderDue($assignment->course_id, $assignment->id, $type, $dueAt, $studentIds));
    }
}
