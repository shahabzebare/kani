<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Data\ActivityFactsData;
use Modules\Courses\Enums\ActivityGroup;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSection;
use Modules\Quizzes\Models\QuizSlot;

/**
 * Quizzes on the course page.
 */
final readonly class QuizActivity implements ActivityType
{
    public function __construct(
        private ActivityColumns $columns,
        private ExamStore $store,
    ) {}

    public function key(): string
    {
        return 'quiz';
    }

    public function group(): ActivityGroup
    {
        return ActivityGroup::Activity;
    }

    public function icon(): string
    {
        return 'quiz';
    }

    public function label(): string
    {
        return __('quizzes.quiz');
    }

    public function description(): string
    {
        return __('quizzes.about');
    }

    public function facts(array $itemIds): array
    {
        $columns = $this->columns->findMany($itemIds);
        $facts = [];

        foreach (Quiz::query()->whereKey($itemIds)->get(['id', 'opens_at', 'closes_at']) as $quiz) {
            $points = $columns[$quiz->id]->maxPoints ?? null;
            $facts[$quiz->id] = new ActivityFactsData(opensAt: $quiz->opens_at, closesAt: $quiz->closes_at, points: $points === null ? null : (float) $points);
        }

        return $facts;
    }

    public function url(int $itemId): string
    {
        return route('quizzes.show', $itemId, false);
    }

    public function editUrl(int $itemId): string
    {
        return route('quizzes.edit', $itemId, false);
    }

    public function createUrl(int $sectionId): string
    {
        return route('quizzes.create', $sectionId, false);
    }

    /**
     * Copies the questions and settings, and no attempts.
     */
    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void
    {
        $from = Quiz::query()->with(['sections', 'slots'])->findOrFail($fromItemId);
        $copy = $from->replicate(['id', 'type', 'layout_version', 'marks_released_at']);
        // The copy starts fresh, with every question in the total.
        $copy->fill(['id' => $toItemId, 'sum_marks' => $from->slots->sum('max_mark')])->save();

        foreach ($from->sections as $section) {
            $sectionId = QuizSection::query()->create([...$section->replicate()->getAttributes(), 'quiz_id' => $toItemId])->id;
            QuizSlot::query()->insert(array_values($from->slots->where('section_id', $section->id)->map(fn (QuizSlot $slot): array => [
                ...$slot->replicate(['is_counted'])->getAttributes(), 'quiz_id' => $toItemId, 'section_id' => $sectionId,
            ])->all()));
        }

        $this->columns->copy($fromItemId, $toItemId);
    }

    /**
     * Deletes the attempts of all students. What happened to them stays in quiz_attempt_events.
     */
    public function purge(array $itemIds): void
    {
        $attempts = Attempt::query()->whereIn('quiz_id', $itemIds)->ids();

        Attempt::query()->whereKey($attempts)->delete();
        $this->store->forget($attempts);
        $this->columns->purge($itemIds);
    }
}
