<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\QuestionFormData;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\ImportNote;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Services\PrepareVersion;
use Modules\Questions\Services\QuestionFingerprint;

/**
 * Checks a question of a file by the same rules as one that a teacher writes.
 */
final readonly class CheckQuestion
{
    private const int LONGEST_NAME = 255;

    private const int MOST_MISTAKES = 3;

    /** No short answer, number or unit is longer. */
    private const int SHOWN = 255;

    public function __construct(
        private MoodleHtml $html,
        private PrepareVersion $prepareVersion,
        private QuestionFingerprint $fingerprint,
        private RichText $richText,
    ) {}

    /**
     * @return array{source_type: string, type: string|null, name: string, status: ImportItemStatus, payload: array<string, mixed>|null, fingerprint: string|null}
     */
    public function check(SourceQuestion $question, StagedImages $images): array
    {
        $name = SourceName::clean($question->name ?? '');

        if (mb_strlen($name) > self::LONGEST_NAME) {
            $name = Str::limit($name, self::LONGEST_NAME - 1, '…', preserveWords: true);
            $question->notes->add(ImportNote::NameCut);
        }

        $found = [
            'source_type' => mb_substr($question->type, 0, 100),
            'type' => $question->kind?->value,
            'name' => $name === '' ? Str::limit(SourceName::clean(html_entity_decode(strip_tags($question->text->text))), 80, '…') : $name,
            'payload' => null,
            'fingerprint' => null,
        ];

        if (! $question->kind instanceof QuestionKind) {
            return [...$found, 'status' => $question->isBroken ? ImportItemStatus::Error : ImportItemStatus::Unsupported];
        }

        $input = [
            'categoryId' => 0,
            'text' => $this->html->convert($question->text, $images, $question->notes),
            'content' => $this->converted($question->content, $images, $question->notes),
            'name' => $name === '' ? null : $name,
            'generalFeedback' => $question->feedback instanceof SourceText ? $this->html->convert($question->feedback, $images, $question->notes) : null,
            'defaultMark' => $question->mark,
            'status' => $question->isDraft ? VersionStatus::Draft->value : VersionStatus::Ready->value,
            'tags' => $question->tags,
        ];

        try {
            $form = QuestionFormData::validateAndCreate($input);
            ['values' => $values, 'texts' => $texts] = $this->prepareVersion->prepare($question->kind, $form);
        } catch (ValidationException $validationException) {
            $this->explain($validationException, $input, $question->notes);

            return [...$found, 'status' => ImportItemStatus::Error];
        }

        $fileIds = $this->richText->imageIds(implode('', $texts));

        return [
            ...$found,
            'name' => $values['name'],
            'status' => ImportItemStatus::Ok,
            'payload' => [
                ...$values,
                'status' => $form->status->value,
                'files' => $fileIds,
                'tags' => $form->tags,
                'idnumber' => $question->idNumber,
            ],
            'fingerprint' => $this->fingerprint->of($question->kind, $values['text'], $values['content'], $values['default_mark'], $images->hashes($fileIds)),
        ];
    }

    /**
     * The messages of the form stand below its fields. Here there are no fields, so the notes say where the mistake is.
     *
     * @param  array<string, mixed>  $input
     */
    private function explain(ValidationException $problem, array $input, Notes $notes): void
    {
        $failed = $problem->validator->failed();

        // A question type found the mistake and said it in a sentence.
        if ($failed === []) {
            $notes->add(ImportNote::Invalid, ['reason' => $problem->validator->errors()->first()]);
        }

        foreach (array_slice(array_keys($failed), 0, self::MOST_MISTAKES) as $field) {
            $value = Arr::get($input, $field);
            $shown = is_scalar($value) ? Str::limit((string) $value, 80, '…') : '';
            [$list, $number, $part] = [...array_slice(explode('.', $field), 1), '', '', ''];
            $number = (string) ((int) $number + 1);

            match (true) {
                is_string($value) && mb_strlen($value) > self::SHOWN => $notes->add(ImportNote::TooLong),
                $field === 'text' => $notes->add(ImportNote::Invalid, ['reason' => __('questions.text_empty')]),
                $field === 'defaultMark' => $notes->add(ImportNote::MarkValue, ['value' => $shown]),
                $list === 'units' => $notes->add(ImportNote::UnitValue, ['number' => $number, 'value' => $shown]),
                $part !== '' => $notes->add(ImportNote::AnswerValue, ['number' => $number, 'field' => $this->label($part), 'value' => $shown]),
                is_array($value) && $value !== [] => $notes->add(ImportNote::AnswersCount, ['count' => (string) count($value)]),
                default => $notes->add(ImportNote::NoAnswers),
            };
        }
    }

    private function label(string $part): string
    {
        return match ($part) {
            'text' => __('questions.field.answer'),
            'fraction' => __('questions.field.share'),
            'tolerance' => __('questions.field.tolerance'),
            default => __('questions.field.number'),
        };
    }

    /**
     * @param  array<array-key, mixed>  $content
     * @return array<array-key, mixed>
     */
    private function converted(array $content, StagedImages $images, Notes $notes): array
    {
        return array_map(fn (mixed $value): mixed => match (true) {
            is_array($value) => $this->converted($value, $images, $notes),
            $value instanceof SourceText => $this->html->convert($value, $images, $notes),
            default => $value,
        }, $content);
    }
}
