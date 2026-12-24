<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Services\Gradebook;
use Modules\Assignments\Services\LatePenalties;
use Modules\Assignments\Services\LateRules;
use Modules\Assignments\Services\SubmissionWindow;

/**
 * Works out the late penalties of an assignment again, after its due date, its points or its late rules changed. The
 * marks teachers gave stay as they are, and a column that is locked in the gradebook is left alone.
 */
final readonly class RecalculatePenalties
{
    private const int CHUNK = 500;

    public function __construct(
        private LateRules $lateRules,
        private LatePenalties $penalties,
        private SubmissionWindow $window,
        private Gradebook $gradebook,
    ) {}

    public function handle(int $assignmentId): void
    {
        $assignment = Assignment::query()->find($assignmentId);

        if (! $assignment instanceof Assignment || $this->gradebook->isLocked($assignmentId)) {
            return;
        }

        $policy = $this->lateRules->of($assignment);
        $maxPoints = $this->gradebook->maxPoints($assignmentId) ?? 0.0;

        AssignmentGrade::query()->ofAssignment($assignmentId)->whereNotNull('points')->select('id')->chunkById(self::CHUNK, function (Collection $chunk) use ($assignment, $policy, $maxPoints): void {
            DB::transaction(function () use ($chunk, $assignment, $policy, $maxPoints): void {
                $grades = AssignmentGrade::query()->whereKey($chunk->modelKeys())->with('submission')->orderBy('id')->lockForUpdate()->get()->all();
                $changed = [];

                foreach ($grades as $grade) {
                    $submission = $grade->submission;
                    $lateBy = $submission->isSubmitted() ? $this->window->lateBy($assignment, $submission->submitted_at) : 0;
                    $grade->fill($this->penalties->for($lateBy, $maxPoints, $grade->points > 0 ? $policy : null)->on($grade->points));

                    if ($grade->isDirty('final_points')) {
                        $grade->fill(['version' => $grade->version + 1])->save();
                        $changed[] = $grade;
                    }
                }

                $this->report($assignment, $changed);
            });
        });
    }

    /**
     * @param  list<AssignmentGrade>  $changed
     */
    private function report(Assignment $assignment, array $changed): void
    {
        if ($changed === []) {
            return;
        }

        $this->gradebook->write($assignment, $changed, 'late_penalty', null);

        $seen = array_values(array_filter($changed, fn (AssignmentGrade $grade): bool => $grade->released_at !== null));

        if ($seen !== [] && $assignment->notify_students_default) {
            event(new GradesReleased($assignment->course_id, $assignment->id, array_map(fn (AssignmentGrade $grade): int => $grade->student_id, $seen), true));
        }
    }
}
