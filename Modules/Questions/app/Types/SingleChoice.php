<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Illuminate\Validation\ValidationException;
use Modules\Questions\Data\ChoiceContentData;
use Modules\Questions\Data\ChoiceData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;

final readonly class SingleChoice implements QuestionType
{
    public function __construct(private ChoiceForm $form) {}

    public function kind(): QuestionKind
    {
        return QuestionKind::SingleChoice;
    }

    public function rules(): array
    {
        return $this->form->rules();
    }

    public function content(array $input): array
    {
        $content = ChoiceContentData::from($input);
        $choices = $this->form->clean($content->choices);

        if ($this->right($choices) === []) {
            throw ValidationException::withMessages(['content.choices' => __('questions.needs_right_choice')]);
        }

        return new ChoiceContentData($choices, $content->shuffle)->toArray();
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
        return ['options' => $this->right(ChoiceContentData::from($content)->choices), 'texts' => [], 'graderInfo' => null];
    }

    public function clean(array $optionIds, array $answer): array|false|null
    {
        $choice = $answer['choice'] ?? null;

        if ($choice === null) {
            return null;
        }

        return in_array($choice, $optionIds, true) ? ['choice' => $choice] : false;
    }

    public function mark(array $content, array $answer): MarkedAnswerData
    {
        foreach (ChoiceContentData::from($content)->choices as $choice) {
            if ($choice->id === ($answer['choice'] ?? null)) {
                return MarkedAnswerData::of($choice->fraction, [$choice->feedback]);
            }
        }

        return MarkedAnswerData::notAnswered();
    }

    /**
     * @param  list<ChoiceData>  $choices
     * @return list<string>
     */
    private function right(array $choices): array
    {
        return array_values(array_map(
            fn (ChoiceData $choice): string => $choice->id,
            array_filter($choices, fn (ChoiceData $choice): bool => $choice->fraction > 0.999999),
        ));
    }
}
