<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\AcceptedTextData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\ShortAnswerContentData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\TextMatching;
use Modules\Questions\Services\AnswerText;

final readonly class ShortAnswer implements QuestionType
{
    private const int LONGEST = 500;

    public function __construct(
        private AnswerText $text,
        private RichText $richText,
    ) {}

    public function kind(): QuestionKind
    {
        return QuestionKind::ShortAnswer;
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'list', 'max:20'],
            'answers.*.text' => ['required', 'string', 'max:255'],
            'answers.*.fraction' => ['required', 'numeric', 'between:0,1'],
            'answers.*.feedback' => ['nullable', 'string', 'max:20000'],
            'caseSensitive' => ['boolean'],
            'matching' => [Rule::enum(TextMatching::class)],
        ];
    }

    public function content(array $input): array
    {
        $content = ShortAnswerContentData::from($input);

        $answers = array_map(fn (AcceptedTextData $answer): AcceptedTextData => new AcceptedTextData(
            mb_trim($answer->text),
            round($answer->fraction, 7),
            $this->richText->clean($answer->feedback, images: true),
        ), $content->answers);

        if ($this->full($answers) === []) {
            throw ValidationException::withMessages(['content.answers' => __('questions.needs_right_answer')]);
        }

        return new ShortAnswerContentData($answers, $content->caseSensitive, $content->matching)->toArray();
    }

    public function texts(array $content): array
    {
        $texts = [];

        foreach (ShortAnswerContentData::from($content)->answers as $answer) {
            $texts[] = e($answer->text);
            $texts[] = $answer->feedback ?? '';
        }

        return $texts;
    }

    public function forStudents(int $versionId, string $text, array $content): StudentQuestionData
    {
        return new StudentQuestionData($versionId, $this->kind(), $text);
    }

    public function answerKey(array $content): array
    {
        return ['options' => [], 'texts' => $this->full(ShortAnswerContentData::from($content)->answers), 'graderInfo' => null];
    }

    public function clean(array $optionIds, array $answer): array|false|null
    {
        $text = $answer['text'] ?? '';

        if (! is_string($text) || mb_strlen($text) > self::LONGEST) {
            return false;
        }

        return $this->text->normalise($text, TextMatching::Standard) === '' ? null : ['text' => $text];
    }

    public function mark(array $content, array $answer): MarkedAnswerData
    {
        $content = ShortAnswerContentData::from($content);
        $text = is_string($answer['text'] ?? null) ? $answer['text'] : '';

        foreach ($content->answers as $accepted) {
            if ($this->text->matches($accepted->text, $text, $content->matching, $content->caseSensitive)) {
                return MarkedAnswerData::of($accepted->fraction, [$accepted->feedback]);
            }
        }

        return MarkedAnswerData::of(0.0);
    }

    /**
     * @param  list<AcceptedTextData>  $answers
     * @return list<string>
     */
    private function full(array $answers): array
    {
        return array_values(array_map(
            fn (AcceptedTextData $answer): string => str_replace('\*', '*', $answer->text),
            array_filter($answers, fn (AcceptedTextData $answer): bool => $answer->fraction > 0.999999),
        ));
    }
}
