<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Data\TrueFalseContentData;
use Modules\Questions\Enums\QuestionKind;

/**
 * A single choice between the options "true" and "false". The page names them in the reader's language.
 */
final readonly class TrueFalse implements QuestionType
{
    public function __construct(private RichText $richText) {}

    public function kind(): QuestionKind
    {
        return QuestionKind::TrueFalse;
    }

    public function rules(): array
    {
        return [
            'correct' => ['required', 'boolean'],
            'feedbackTrue' => ['nullable', 'string', 'max:20000'],
            'feedbackFalse' => ['nullable', 'string', 'max:20000'],
        ];
    }

    public function content(array $input): array
    {
        $content = TrueFalseContentData::from($input);

        return new TrueFalseContentData(
            $content->correct,
            $this->richText->clean($content->feedbackTrue, images: true),
            $this->richText->clean($content->feedbackFalse, images: true),
        )->toArray();
    }

    public function texts(array $content): array
    {
        $content = TrueFalseContentData::from($content);

        return [$content->feedbackTrue ?? '', $content->feedbackFalse ?? ''];
    }

    public function forStudents(int $versionId, string $text, array $content): StudentQuestionData
    {
        return new StudentQuestionData($versionId, $this->kind(), $text, [new OptionData('true', ''), new OptionData('false', '')]);
    }

    public function answerKey(array $content): array
    {
        return ['options' => [TrueFalseContentData::from($content)->correct ? 'true' : 'false'], 'texts' => [], 'graderInfo' => null];
    }

    public function clean(array $optionIds, array $answer): array|false|null
    {
        $choice = $answer['choice'] ?? null;

        if ($choice === null) {
            return null;
        }

        return in_array($choice, ['true', 'false'], true) ? ['choice' => $choice] : false;
    }

    public function mark(array $content, array $answer): MarkedAnswerData
    {
        $content = TrueFalseContentData::from($content);
        $saidTrue = ($answer['choice'] ?? null) === 'true';
        $feedback = $saidTrue ? $content->feedbackTrue : $content->feedbackFalse;

        return MarkedAnswerData::of($saidTrue === $content->correct ? 1.0 : 0.0, [$feedback]);
    }
}
