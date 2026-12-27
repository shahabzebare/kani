<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;

/**
 * Gives the running attempts of these students their times again, in every quiz of a course.
 */
final readonly class RescheduleStudents
{
    public function __construct(private RescheduleAttempts $reschedule) {}

    /**
     * @param  list<int>  $userIds
     */
    public function handle(int $courseId, array $userIds): void
    {
        $quizIds = Attempt::query()->open()->whereIntegerInRaw('user_id', $userIds)
            ->whereIn('quiz_id', Quiz::query()->where('course_id', $courseId)->select('id'))
            ->quizIds();

        foreach ($quizIds as $quizId) {
            DB::transaction(fn () => $this->reschedule->handle(Quiz::query()->lockForUpdate()->findOrFail($quizId), $userIds));
        }
    }
}
