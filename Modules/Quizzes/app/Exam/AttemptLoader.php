<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\OptionData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\Navigation;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;

/**
 * Brings attempts from PostgreSQL into Redis: when one starts, and when Redis lost it.
 */
final readonly class AttemptLoader
{
    public function __construct(
        private ExamStore $store,
        private QuestionEngine $engine,
    ) {}

    /**
     * What this page needs to save, or null when another page took over or there is no such attempt.
     *
     * PostgreSQL is asked only when Redis doesn't know the page, which happens after Redis lost its last second.
     */
    public function sheet(int $attemptId, string $tokenHash): ?Sheet
    {
        $sheet = $this->store->sheet($attemptId);

        if ($sheet?->tokenHash === $tokenHash) {
            return $sheet;
        }

        $attempt = Attempt::query()->ofSession($attemptId, $tokenHash)->first();

        if ($attempt === null) {
            return null;
        }

        $this->load($attempt, $tokenHash);
        $this->store->open($attemptId, $tokenHash, isNew: false);

        return $this->store->sheet($attemptId);
    }

    /**
     * @param  string  $tokenHash  empty when no page is open
     */
    public function load(Attempt $attempt, string $tokenHash = ''): void
    {
        $rows = AttemptQuestion::query()->ofAttempt($attempt->id)->inOrder();
        $students = $this->engine->forStudents(array_values(array_unique(array_map(fn (AttemptQuestion $row): int => $row->question_version_id, $rows))));
        $questions = [];
        $answers = [];
        $flags = [];

        foreach ($rows as $row) {
            $question = $students[$row->question_version_id];
            $questions[$row->position] = new SheetQuestion(
                position: $row->position,
                page: $row->page,
                versionId: $row->question_version_id,
                kind: $question->kind,
                optionIds: $row->presentation ?? array_map(fn (OptionData $option): string => $option->id, $question->options),
                maxMark: $row->max_mark,
            );

            if ($row->response !== null) {
                $answers[$row->position] = json_encode($row->response, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            }

            if ($row->flagged) {
                $flags[$row->position] = true;
            }
        }

        $quiz = $attempt->quiz;

        $this->store->load(
            $attempt,
            $tokenHash,
            $attempt->state === AttemptState::InProgress,
            $quiz->navigation === Navigation::Sequential,
            $quiz->network_allowance_seconds,
            $questions,
            $quiz->allowed_networks,
            $answers,
            $flags,
        );
    }
}
