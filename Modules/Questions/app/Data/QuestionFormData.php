<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Illuminate\Validation\Rule;
use Modules\Questions\Enums\VersionStatus;
use Spatie\LaravelData\Data;

/**
 * The question form. What belongs in "content" depends on the type and is checked by its QuestionType.
 */
final class QuestionFormData extends Data
{
    /**
     * @param  array<string, mixed>  $content
     * @param  list<string>  $tags
     */
    public function __construct(
        public readonly int $categoryId,
        public readonly string $text,
        public readonly array $content,
        /** Empty: the first words of the text. */
        public readonly ?string $name = null,
        public readonly ?string $generalFeedback = null,
        public readonly float $defaultMark = 1.0,
        public readonly VersionStatus $status = VersionStatus::Ready,
        public readonly array $tags = [],
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'categoryId' => ['required', 'integer'],
            'text' => ['required', 'string', 'max:65535'],
            'content' => ['required', 'array'],
            'name' => ['nullable', 'string', 'max:255'],
            'generalFeedback' => ['nullable', 'string', 'max:20000'],
            'defaultMark' => ['numeric', 'gt:0', 'max:1000', 'decimal:0,3'],
            'status' => [Rule::in([VersionStatus::Draft->value, VersionStatus::Ready->value])],
            'tags' => ['array', 'list', 'max:10'],
            'tags.*' => ['required', 'string', 'max:50'],
        ];
    }
}
