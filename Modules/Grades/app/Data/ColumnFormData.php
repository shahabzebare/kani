<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Enums\MaxChange;
use Modules\Grades\Services\CampusClock;
use Modules\Grades\Services\WesternNumber;
use Spatie\LaravelData\Data;

/**
 * A column of the gradebook. The name, maximum and pass mark of an activity belong to the activity, so they are left
 * out for its column.
 */
final class ColumnFormData extends Data
{
    public function __construct(
        public readonly int $categoryId,
        public readonly ?string $name = null,
        public readonly ?string $maxPoints = null,
        public readonly ?string $passPoints = null,
        public readonly ?string $weight = null,
        /** A short name for spreadsheets, unique in the course. */
        public readonly ?string $code = null,
        public readonly bool $isExtraCredit = false,
        public readonly bool $countsTowardsTotal = true,
        /** Locks the column by itself at this time, on the university's clock. */
        public readonly ?string $lockAt = null,
        /** Asked only when the maximum changes and there are marks. */
        public readonly ?MaxChange $maxChange = null,
        public readonly ?string $reason = null,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return WesternNumber::inFields($properties, ['maxPoints', 'passPoints', 'weight']);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'categoryId' => ['required', 'integer'],
            'name' => ['nullable', 'string', 'max:255'],
            'maxPoints' => ['nullable', 'numeric', 'decimal:0,3', 'gt:0', 'max:1000'],
            'passPoints' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'lte:maxPoints'],
            'weight' => ['nullable', 'numeric', 'decimal:0,4', 'min:0', 'max:1000'],
            'code' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,32}$/'],
            'lockAt' => ['nullable', 'date_format:'.CampusClock::FORMAT],
            'reason' => ['nullable', 'required_if:maxChange,rescale', 'string', 'min:5', 'max:500'],
        ];
    }
}
