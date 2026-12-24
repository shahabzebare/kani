<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * All questions of a quiz in their order. What is missing is removed.
 */
final class LayoutFormData extends Data
{
    /**
     * @param  list<SlotFormData>  $slots
     */
    public function __construct(
        #[DataCollectionOf(SlotFormData::class)]
        public readonly array $slots,
        /** The version the teacher was looking at. */
        public readonly int $version,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'slots' => ['present', 'array', 'list', 'max:500'],
            'slots.*.questionId' => ['nullable', 'integer', 'distinct'],
        ];
    }
}
