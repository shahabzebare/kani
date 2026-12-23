<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Models\Category;

/**
 * @extends Builder<Category>
 */
final class CategoryQuery extends Builder
{
    public function inBank(int $bankId): self
    {
        return $this->where('question_categories.bank_id', $bankId);
    }

    public function ofCourse(int $courseId): self
    {
        return $this->whereIn('question_categories.bank_id', fn (\Illuminate\Database\Query\Builder $query): \Illuminate\Database\Query\Builder => $query
            ->select('id')->from('question_banks')->where('course_id', $courseId));
    }

    /**
     * Adds questions_count and ready_count, both without retired questions.
     */
    public function withCounts(): self
    {
        return $this
            ->select('question_categories.*')
            ->selectRaw('(SELECT count(*) FROM questions q WHERE q.category_id = question_categories.id AND NOT q.is_hidden) AS questions_count')
            ->selectRaw('(SELECT count(*) FROM questions q WHERE q.category_id = question_categories.id AND NOT q.is_hidden AND q.usable_version_id IS NOT NULL) AS ready_count');
    }
}
