<?php

declare(strict_types=1);

namespace Modules\Quizzes\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Modules\Questions\Contracts\UsesQuestions;
use Modules\Questions\Data\QuestionUseData;

/**
 * Which quizzes use a question: because a teacher put it there, or because it was drawn for a student.
 */
final readonly class QuizQuestionUses implements UsesQuestions
{
    public function uses(array $questionIds): array
    {
        if ($questionIds === []) {
            return [];
        }

        $placed = DB::table('quiz_slots')->whereIn('question_id', $questionIds)->select(['question_id', 'quiz_id']);
        $drawn = DB::table('question_versions AS version')
            ->whereIn('version.question_id', $questionIds)
            ->whereNotNull('version.first_used_at')
            ->join('quiz_attempt_questions AS answer', 'answer.question_version_id', '=', 'version.id')
            ->join('quiz_slots AS slot', 'slot.id', '=', 'answer.slot_id')
            ->select(['version.question_id', 'slot.quiz_id']);

        $rows = DB::query()->fromSub($placed->union($drawn), 'used')
            ->join('content_items AS item', 'item.id', '=', 'used.quiz_id')
            ->orderBy('item.title')
            ->get([
                'used.question_id', 'item.id', 'item.title',
                DB::raw('(SELECT count(*) FROM quiz_attempts AS attempt WHERE attempt.quiz_id = item.id AND NOT attempt.is_preview) AS attempts'),
            ]);
        $uses = [];

        /** @var object{question_id: int, id: int, title: string, attempts: int} $row */
        foreach ($rows as $row) {
            $uses[$row->question_id][] = new QuestionUseData($row->title, route('quizzes.show', $row->id, false), $row->attempts);
        }

        return $uses;
    }

    public function drawsFrom(int $categoryId): bool
    {
        return DB::table('quiz_slots')->where('random_category_id', $categoryId)->exists();
    }

    public function shows(array $versionIds, int $userId): bool
    {
        return DB::table('quiz_attempts AS attempt')
            ->join('quiz_attempt_questions AS answer', 'answer.attempt_id', '=', 'attempt.id')
            ->where('attempt.user_id', $userId)
            // An answer can be marked with a newer version than the student had, and then shows its explanation.
            ->leftJoin('quiz_corrections AS correction', fn (JoinClause $join): JoinClause => $join
                ->on('correction.quiz_id', '=', 'attempt.quiz_id')->on('correction.question_version_id', '=', 'answer.question_version_id'))
            ->where(fn (Builder $query): Builder => $query->whereIn('answer.question_version_id', $versionIds)->orWhereIn('correction.graded_version_id', $versionIds))
            ->exists();
    }
}
