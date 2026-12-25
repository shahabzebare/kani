<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Models\MarkCorrection;
use Modules\Quizzes\Models\QuizSlot;

final readonly class LoadMarkingRules
{
    public function of(int $quizId): MarkingRules
    {
        $rules = [];

        foreach (MarkCorrection::query()->where('quiz_id', $quizId)->get() as $row) {
            $rules[$row->question_version_id] = new MarkingRule($row->correction, $row->graded_version_id);
        }

        return new MarkingRules($rules, QuizSlot::query()->where('quiz_id', $quizId)->where('is_counted', false)->ids());
    }
}
