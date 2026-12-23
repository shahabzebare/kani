<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * A mark that a person gives to one answer.
 */
final class MarkFormData extends Data
{
    public function __construct(
        /** Null leaves the automatic mark, or puts an essay back in the queue. */
        public readonly ?string $mark,
        public readonly ?string $comment,
        /** The revision this person was looking at. */
        public readonly int $revision,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'mark' => ['nullable', 'numeric', 'decimal:0,3', 'min:0'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
