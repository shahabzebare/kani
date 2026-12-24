<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\QuestionFormData;
use Modules\Questions\Enums\QuestionKind;

/**
 * Turns a question form into the columns of a version, with clean texts and checked answers. It writes nothing.
 */
final readonly class PrepareVersion
{
    private const int NAME_LENGTH = 80;

    public function __construct(
        private RichText $richText,
        private ReadContent $readContent,
        private QuestionTypes $types,
        private AnswerText $text,
    ) {}

    /**
     * @return array{values: array{name: string, text: string, general_feedback: string, default_mark: float, content: array<array-key, mixed>, search_text: string}, texts: list<string>} the texts are all HTML of the question, to find its images
     *
     * @throws ValidationException
     */
    public function prepare(QuestionKind $kind, QuestionFormData $form): array
    {
        $content = $this->readContent->read($kind, $form->content);
        $texts = $this->types->of($kind)->texts($content);
        $text = $this->richText->clean($form->text, images: true)
            ?? throw ValidationException::withMessages(['text' => __('questions.text_empty')]);
        $feedback = $this->richText->clean($form->generalFeedback, images: true) ?? '';
        $plain = $this->plain($text);
        $name = $form->name ?? ($plain === '' ? __("question.kind.{$kind->value}") : Str::limit($plain, self::NAME_LENGTH, '…'));

        return [
            'values' => [
                'name' => $name,
                'text' => $text,
                'general_feedback' => $feedback,
                'default_mark' => $form->defaultMark,
                'content' => $content,
                'search_text' => $this->text->forSearch(implode(' ', [$name, $plain, ...array_map($this->plain(...), $texts)])),
            ],
            'texts' => [$text, $feedback, ...$texts],
        ];
    }

    private function plain(string $html): string
    {
        return mb_trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)))));
    }
}
