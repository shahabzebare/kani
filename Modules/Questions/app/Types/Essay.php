<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\EssayContentData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\AnswerResult;
use Modules\Questions\Enums\QuestionKind;

/**
 * Plain text that a person marks.
 */
final readonly class Essay implements QuestionType
{
    private const int LONGEST = 50_000;

    public function __construct(private RichText $richText) {}

    public function kind(): QuestionKind
    {
        return QuestionKind::Essay;
    }

    public function rules(): array
    {
        return [
            'minWords' => ['nullable', 'integer', 'between:1,10000'],
            'maxWords' => ['nullable', 'integer', 'between:1,10000'],
            'lines' => ['integer', 'between:2,40'],
            'template' => ['nullable', 'string', 'max:5000'],
            'graderInfo' => ['nullable', 'string', 'max:20000'],
        ];
    }

    public function content(array $input): array
    {
        $content = EssayContentData::from($input);

        if ($content->maxWords !== null && $content->minWords > $content->maxWords) {
            throw ValidationException::withMessages(['content.maxWords' => __('questions.word_limits')]);
        }

        return new EssayContentData(
            $content->minWords,
            $content->maxWords,
            $content->lines,
            $content->template,
            $this->richText->clean($content->graderInfo, images: true),
        )->toArray();
    }

    public function texts(array $content): array
    {
        return [EssayContentData::from($content)->graderInfo ?? ''];
    }

    public function forStudents(int $versionId, string $text, array $content): StudentQuestionData
    {
        $content = EssayContentData::from($content);

        return new StudentQuestionData(
            versionId: $versionId,
            kind: $this->kind(),
            text: $text,
            minWords: $content->minWords,
            maxWords: $content->maxWords,
            lines: $content->lines,
            template: $content->template,
        );
    }

    public function answerKey(array $content): array
    {
        return ['options' => [], 'texts' => [], 'graderInfo' => EssayContentData::from($content)->graderInfo];
    }

    public function clean(array $optionIds, array $answer): array|false|null
    {
        $text = $answer['text'] ?? '';

        if (! is_string($text) || mb_strlen($text) > self::LONGEST) {
            return false;
        }

        return mb_trim($text) === '' ? null : ['text' => $text];
    }

    /**
     * Only an untouched starting text is worth nothing without asking a person.
     */
    public function mark(array $content, array $answer): MarkedAnswerData
    {
        $text = is_string($answer['text'] ?? null) ? $answer['text'] : '';

        return mb_trim($text) === mb_trim(EssayContentData::from($content)->template ?? '')
            ? MarkedAnswerData::notAnswered()
            : new MarkedAnswerData(AnswerResult::NeedsGrading, null);
    }
}
