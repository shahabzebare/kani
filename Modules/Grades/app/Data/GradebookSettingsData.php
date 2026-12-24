<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Services\WesternNumber;
use Spatie\LaravelData\Data;

final class GradebookSettingsData extends Data
{
    public function __construct(
        /** What the whole course is out of. */
        public readonly string $maxPoints,
        /** Null for a course without a pass mark. */
        public readonly ?string $passPercent,
        /** How many decimals the screens show. The official total has its own rounding. */
        public readonly int $displayDecimals,
        /** Whether extra credit can lift a total above 100%. */
        public readonly bool $allowOverMax,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return WesternNumber::inFields($properties, ['maxPoints', 'passPercent']);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'maxPoints' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:1000'],
            'passPercent' => ['nullable', 'numeric', 'decimal:0,4', 'between:0,100'],
            'displayDecimals' => ['required', 'integer', 'between:0,3'],
        ];
    }
}
