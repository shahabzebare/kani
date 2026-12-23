<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\OptionData;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSection;
use Modules\Quizzes\Models\QuizSlot;
use Random\Randomizer;

/**
 * Chooses the questions of one attempt and their order.
 */
final readonly class AttemptBuilder
{
    public function __construct(
        private QuestionBank $bank,
        private QuestionEngine $engine,
    ) {}

    /**
     * @param  list<int>  $seenVersionIds  questions this student had in earlier attempts; others are drawn first
     * @return list<array{slot_id: int, question_version_id: int, position: int, page: int, max_mark: float, presentation: string|null}>
     *
     * @throws ValidationException when the quiz has no questions, or its categories too few
     */
    public function build(Quiz $quiz, array $seenVersionIds = []): array
    {
        $random = new Randomizer;
        $versions = $this->choose($quiz, $seenVersionIds, $random);
        $students = $this->engine->forStudents(array_values(array_unique($versions)));
        $rows = [];
        $page = 0;

        foreach ($quiz->sections as $section) {
            foreach ($this->pages($quiz, $section, $random) as $slots) {
                $page++;

                foreach ($slots as $slot) {
                    $question = $students[$versions[$slot->id]];
                    $options = array_map(fn (OptionData $option): string => $option->id, $question->options);
                    $rows[] = [
                        'slot_id' => $slot->id,
                        'question_version_id' => $question->versionId,
                        'position' => count($rows) + 1,
                        'page' => $page,
                        'max_mark' => $slot->max_mark,
                        'presentation' => $quiz->shuffle_choices && $question->canShuffle
                            ? json_encode($random->shuffleArray($options), JSON_THROW_ON_ERROR)
                            : null,
                    ];
                }
            }
        }

        return $rows;
    }

    /**
     * @return list<list<QuizSlot>>
     */
    private function pages(Quiz $quiz, QuizSection $section, Randomizer $random): array
    {
        $slots = array_values($quiz->slots->where('section_id', $section->id)->all());

        if ($section->shuffle_questions) {
            $slots = $random->shuffleArray($slots);
        }

        return match (true) {
            $slots === [] => [],
            $quiz->questions_per_page === 0 => [$slots],
            default => array_chunk($slots, max(1, $quiz->questions_per_page)),
        };
    }

    /**
     * @param  list<int>  $seenVersionIds
     * @return array<int, int> slot id => version id
     */
    private function choose(Quiz $quiz, array $seenVersionIds, Randomizer $random): array
    {
        /** @var Collection<int, QuizSlot> $drawn */
        [$fixed, $drawn] = $quiz->slots->partition(fn (QuizSlot $slot): bool => $slot->question_id !== null);
        $questionIds = array_values($fixed->map(fn (QuizSlot $slot): int => (int) $slot->question_id)->all());
        $current = $this->bank->currentVersions($questionIds);
        $chosen = [];

        if ($quiz->slots->isEmpty()) {
            throw ValidationException::withMessages(['quiz' => __('quizzes.problem.empty')]);
        }

        foreach ($fixed as $slot) {
            $chosen[$slot->id] = $current[(int) $slot->question_id]
                ?? throw ValidationException::withMessages(['quiz' => __('quizzes.problem.draft', ['number' => (string) $slot->position])]);
        }

        if ($drawn->isEmpty()) {
            return $chosen;
        }

        $ready = $this->bank->ready(array_values(array_unique(array_merge(...array_values($categories = $this->categories($quiz, $drawn))))));
        $used = array_fill_keys($questionIds, true);

        foreach ($drawn as $slot) {
            $candidates = [];

            foreach ($categories[$slot->id] as $categoryId) {
                $candidates += array_diff_key($ready[$categoryId], $used);
            }

            if ($candidates === []) {
                throw ValidationException::withMessages(['quiz' => __('quizzes.problem.too_few', ['number' => (string) $slot->position])]);
            }

            $unseen = array_diff($candidates, $seenVersionIds);
            $questionId = $random->pickArrayKeys($unseen === [] ? $candidates : $unseen, 1)[0];
            $used[$questionId] = true;
            $chosen[$slot->id] = $candidates[$questionId];
        }

        return $chosen;
    }

    /**
     * @param  Collection<int, QuizSlot>  $drawn
     * @return array<int, list<int>> slot id => the categories it draws from
     */
    private function categories(Quiz $quiz, Collection $drawn): array
    {
        $tree = $drawn->contains('random_include_subcategories', true) ? $this->bank->categories($quiz->course_id) : [];
        $found = [];

        foreach ($drawn as $slot) {
            $wanted = [(int) $slot->random_category_id => true];

            if ($slot->random_include_subcategories) {
                // The list has every category above its children.
                foreach ($tree as $category) {
                    if ($category->parentId !== null && isset($wanted[$category->parentId])) {
                        $wanted[$category->id] = true;
                    }
                }
            }

            $found[$slot->id] = array_keys($wanted);
        }

        return $found;
    }
}
