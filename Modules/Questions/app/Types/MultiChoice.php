<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Data\ChoiceContentData;
use Modules\Questions\Data\ChoiceData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\Scoring;

final readonly class MultiChoice implements QuestionType
{
    public function __construct(private ChoiceForm $form) {}

    public function kind(): QuestionKind
    {
        return QuestionKind::MultiChoice;
    }

    public function rules(): array
    {
        return [...$this->form->rules(), 'scoring' => [Rule::enum(Scoring::class)]];
    }

    public function content(array $input): array
    {
        $content = ChoiceContentData::from($input);
        $choices = $this->form->clean($content->choices);

        if ($content->scoring === Scoring::AllOrNothing) {
            $choices = $this->withEqualShares($choices);
        }

        // Rounded to a whole percent, so that three times 33.33% is enough.
        if (round($this->sumOfRight($choices), 2) !== 1.0) {
            throw ValidationException::withMessages(['content.choices' => __('questions.shares_must_be_full')]);
        }

        return new ChoiceContentData($choices, $content->shuffle, $content->scoring)->toArray();
    }

    public function texts(array $content): array
    {
        return $this->form->texts(ChoiceContentData::from($content)->choices);
    }

    public function forStudents(int $versionId, string $text, array $content): StudentQuestionData
    {
        $content = ChoiceContentData::from($content);

        return new StudentQuestionData(
            versionId: $versionId,
            kind: $this->kind(),
            text: $text,
            options: array_map(fn (ChoiceData $choice): OptionData => new OptionData($choice->id, $choice->text), $content->choices),
            canShuffle: $content->shuffle,
        );
    }

    public function answerKey(array $content): array
    {
        return ['options' => $this->ids($this->right(ChoiceContentData::from($content)->choices)), 'texts' => [], 'graderInfo' => null];
    }

    public function clean(array $optionIds, array $answer): array|false|null
    {
        $chosen = $answer['choices'] ?? [];

        if (! is_array($chosen)) {
            return false;
        }

        // In the order of the question, so that the same answer is always stored the same way.
        $known = array_values(array_filter($optionIds, fn (string $id): bool => in_array($id, $chosen, true)));

        if (count($known) !== count($chosen)) {
            return false;
        }

        return $known === [] ? null : ['choices' => $known];
    }

    public function mark(array $content, array $answer): MarkedAnswerData
    {
        $content = ChoiceContentData::from($content);
        $ids = (array) ($answer['choices'] ?? []);
        $chosen = array_values(array_filter($content->choices, fn (ChoiceData $choice): bool => in_array($choice->id, $ids, true)));

        if ($chosen === []) {
            return MarkedAnswerData::notAnswered();
        }

        $feedback = array_map(fn (ChoiceData $choice): ?string => $choice->feedback, $chosen);

        if ($content->scoring === Scoring::AllOrNothing) {
            return MarkedAnswerData::of($this->ids($chosen) === $this->ids($this->right($content->choices)) ? 1.0 : 0.0, $feedback);
        }

        $sum = array_sum(array_map(fn (ChoiceData $choice): float => $choice->fraction, $chosen));

        return MarkedAnswerData::of(max(0.0, min(1.0, $sum)), $feedback);
    }

    /**
     * @param  list<ChoiceData>  $choices
     * @return list<ChoiceData>
     */
    private function withEqualShares(array $choices): array
    {
        $right = count($this->right($choices));

        return array_map(fn (ChoiceData $choice): ChoiceData => new ChoiceData(
            $choice->id,
            $choice->text,
            $choice->fraction > 0 ? round(1 / $right, 7) : 0.0,
            $choice->feedback,
        ), $choices);
    }

    /**
     * @param  list<ChoiceData>  $choices
     * @return list<ChoiceData>
     */
    private function right(array $choices): array
    {
        return array_values(array_filter($choices, fn (ChoiceData $choice): bool => $choice->fraction > 0));
    }

    /**
     * @param  list<ChoiceData>  $choices
     */
    private function sumOfRight(array $choices): float
    {
        return array_sum(array_map(fn (ChoiceData $choice): float => $choice->fraction, $this->right($choices)));
    }

    /**
     * @param  list<ChoiceData>  $choices
     * @return list<string>
     */
    private function ids(array $choices): array
    {
        return array_map(fn (ChoiceData $choice): string => $choice->id, $choices);
    }
}
