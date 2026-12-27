<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Queries\AssignmentSubmissionQuery;
use Modules\Assignments\Services\Gradebook;
use Modules\Assignments\Services\LatePenalties;
use Modules\Assignments\Services\LateRules;
use Modules\Assignments\Services\StudentDates;
use Modules\Assignments\Services\SubmissionWindow;

/**
 * Works out the late penalties of an assignment again, after its due date, its points or its late rules changed, or an
 * extension. The marks teachers gave stay as they are, and a column that is locked in the gradebook is left alone.
 */
final readonly class RecalculatePenalties
{
    private const int CHUNK = 500;

    public function __construct(
        private LateRules $lateRules,
        private LatePenalties $penalties,
        private SubmissionWindow $window,
        private StudentDates $dates,
        private Gradebook $gradebook,
    ) {}

    /**
     * @param  list<int>|null  $studentIds  null for everyone
     */
    public function handle(int $assignmentId, ?array $studentIds = null): void
    {
        $assignment = Assignment::query()->find($assignmentId);

        if (! $assignment instanceof Assignment || $this->gradebook->isLocked($assignmentId)) {
            return;
        }

        $policy = $this->lateRules->of($assignment);
        $maxPoints = $this->gradebook->maxPoints($assignmentId) ?? 0.0;

        AssignmentSubmission::query()->where('assignment_id', $assignmentId)
            ->when($studentIds !== null, fn (AssignmentSubmissionQuery $query) => $query->whereIntegerInRaw('student_id', $studentIds ?? []))
            ->select('id')
            ->chunkById(self::CHUNK, function (Collection $chunk) use ($assignment, $policy, $maxPoints): void {
                DB::transaction(fn () => $this->recalculate($assignment, $chunk->modelKeys(), $policy, $maxPoints));
            });
    }

    /**
     * @param  array<int, mixed>  $submissionIds
     */
    private function recalculate(Assignment $assignment, array $submissionIds, ?LatePenaltyPolicy $policy, float $maxPoints): void
    {
        // Waits for a teacher who is saving a grade now, and then finds that grade too.
        $submissions = AssignmentSubmission::query()->whereKey($submissionIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $grades = AssignmentGrade::query()->whereIn('submission_id', $submissionIds)->whereNotNull('points')->orderBy('id')->lockForUpdate()->get()->all();
        $dates = $this->dates->ofMany($assignment, array_values(array_map(fn (AssignmentGrade $grade): int => $grade->student_id, $grades)));
        $changed = [];

        foreach ($grades as $grade) {
            $submission = $submissions->firstOrFail('id', $grade->submission_id);
            $lateBy = $submission->isSubmitted() ? $this->window->lateBy($dates[$grade->student_id], $submission->submitted_at) : 0;
            $grade->fill($this->penalties->for($lateBy, $maxPoints, $grade->points > 0 ? $policy : null)->on($grade->points));

            if ($grade->isDirty('final_points')) {
                $grade->fill(['version' => $grade->version + 1])->save();
                $changed[] = $grade;
            }
        }

        $this->report($assignment, $changed);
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
