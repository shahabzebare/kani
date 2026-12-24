<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * One place in a quiz: a chosen question, or a category to draw one from.
 */
final class SlotFormData extends Data
{
    public function __construct(
        public readonly string $maxMark,
        /** Null for a new one. */
        public readonly ?int $id = null,
        public readonly ?int $questionId = null,
        public readonly ?int $categoryId = null,
        public readonly bool $withSubcategories = false,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['maxMark' => ['required', 'numeric', 'decimal:0,3', 'between:0,1000']];
    }
}
