<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Services\WesternNumber;
use Spatie\LaravelData\Data;

/**
 * The weights inside one category.
 */
final class WeightsData extends Data
{
    /**
     * @param  array<string, string>  $weights  keyed by "item12" or "category3"
     */
    public function __construct(public readonly array $weights) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_array($properties['weights'] ?? null)) {
            $properties['weights'] = array_map(fn (mixed $weight): mixed => is_string($weight) ? WesternNumber::western($weight) : $weight, $properties['weights']);
        }

        return $properties;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'weights' => ['required', 'array', 'max:200'],
            'weights.*' => ['required', 'numeric', 'decimal:0,4', 'min:0', 'max:1000'],
        ];
    }
}
