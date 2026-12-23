<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Quizzes\Models\Quiz;

/**
 * Shows students the marks that waited for their quiz to close.
 */
final readonly class ReleaseMarks
{
    public function __construct(private ActivityMarks $marks) {}

    public function handle(): void
    {
        foreach (Quiz::query()->toRelease()->orderBy('id')->pluck('id') as $id) {
            DB::transaction(function () use ($id): void {
                $quiz = Quiz::query()->toRelease()->lock('for no key update')->find($id);

                if ($quiz instanceof Quiz) {
                    $quiz->update(['marks_released_at' => now()]);
                    $this->marks->release($quiz->id, null, 'quiz', null);
                }
            });
        }
    }
}
