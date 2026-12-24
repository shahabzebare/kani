<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Services\WesternNumber;
use Spatie\LaravelData\Data;

final class CategoryFormData extends Data
{
    public function __construct(
        public readonly Aggregation $aggregation,
        /** The two that the top category doesn't have. */
        public readonly ?string $name = null,
        public readonly ?int $parentId = null,
        public readonly ?string $weight = null,
        public readonly int $dropLowest = 0,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return WesternNumber::inFields($properties, ['weight', 'dropLowest']);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'numeric', 'decimal:0,4', 'min:0', 'max:1000'],
            'dropLowest' => ['integer', 'between:0,20'],
        ];
    }
}
