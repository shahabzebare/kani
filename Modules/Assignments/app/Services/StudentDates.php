<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Illuminate\Support\Facades\DB;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\ReadModels\ExtendedDates;

/**
 * Gives an assignment the dates that count for one student, so that nothing after it has to know about extensions.
 */
final readonly class StudentDates
{
    public function __construct(private ExtendedDates $dates) {}

    public function of(Assignment $assignment, int $studentId): Assignment
    {
        return $this->ofMany($assignment, [$studentId])[$studentId];
    }

    /**
     * @param  list<int>  $studentIds
     * @return array<int, Assignment> keyed by student id. The assignment itself for everyone without more time
     */
    public function ofMany(Assignment $assignment, array $studentIds): array
    {
        $found = array_fill_keys($studentIds, $assignment);

        /** @var iterable<object{student_id: int, due_at: string, cutoff_at: string|null}> $rows */
        $rows = DB::table('assignments as a')
            ->joinSub($this->dates->ofAssignment($assignment->id), 'x', 'x.assignment_id', '=', 'a.id')
            ->where('a.id', $assignment->id)
            ->whereIntegerInRaw('x.student_id', $studentIds)
            ->whereRaw('x.due_at > a.due_at')
            ->selectRaw('x.student_id, '.ExtendedDates::DUE_AT.' as due_at, '.ExtendedDates::CUTOFF_AT.' as cutoff_at')
            ->get();

        foreach ($rows as $row) {
            $own = clone $assignment;
            // In sync, so that the dates of one student can never be saved for the class.
            $own->setRawAttributes([...$assignment->getAttributes(), 'due_at' => $row->due_at, 'cutoff_at' => $row->cutoff_at], sync: true);
            $found[$row->student_id] = $own;
        }

        return $found;
    }
}
