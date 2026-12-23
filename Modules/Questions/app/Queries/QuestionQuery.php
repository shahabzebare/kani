<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Question;

/**
 * @extends Builder<Question>
 */
final class QuestionQuery extends Builder
{
    public function ofCourse(int $courseId): self
    {
        return $this->whereIn('questions.bank_id', fn (\Illuminate\Database\Query\Builder $query): \Illuminate\Database\Query\Builder => $query
            ->select('id')->from('question_banks')->where('course_id', $courseId));
    }

    /**
     * Ready questions: those with a version that is neither a draft nor retired.
     */
    public function usable(): self
    {
        return $this->where('questions.is_hidden', false)->whereNotNull('questions.usable_version_id');
    }

    /**
     * By the newest version. Without a status, everything but retired questions.
     */
    public function inStatus(?VersionStatus $status): self
    {
        return $this->whereHas('latest', fn (VersionQuery $latest): VersionQuery => $status instanceof VersionStatus
            ? $latest->where('status', $status)
            : $latest->where('status', '<>', VersionStatus::Hidden));
    }

    /**
     * @param  string  $text  from AnswerText::forSearch()
     */
    public function matching(string $text): self
    {
        return $this->whereHas('latest', fn (VersionQuery $latest): VersionQuery => $latest
            ->where('search_text', 'like', '%'.addcslashes($text, '%_\\').'%'));
    }

    /**
     * Points a question at its newest version and at the newest one that students can get.
     *
     * @param  list<int>  $questionIds
     */
    public function refreshVersions(array $questionIds): void
    {
        $this->whereKey($questionIds)->toBase()->update([
            'latest_version_id' => $this->raw('(SELECT v.id FROM question_versions v WHERE v.question_id = questions.id ORDER BY v.version DESC LIMIT 1)'),
            'usable_version_id' => $this->raw("(SELECT v.id FROM question_versions v WHERE v.question_id = questions.id AND v.status <> 'draft' ORDER BY v.version DESC LIMIT 1)"),
            'is_hidden' => $this->raw("coalesce((SELECT v.status = 'hidden' FROM question_versions v WHERE v.question_id = questions.id AND v.status <> 'draft' ORDER BY v.version DESC LIMIT 1), false)"),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map(fn (Question $question): int => $question->id, $this->get(['questions.id'])->all()));
    }
}
