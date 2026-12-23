<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class ChoiceData extends Data
{
    public function __construct(
        /** Stays the same in later versions, so an old answer can still be read. */
        public readonly string $id,
        /** Cleaned HTML. */
        public readonly string $text,
        /** The part of the mark this choice is worth, from -1 to 1. */
        public readonly float $fraction,
        public readonly ?string $feedback = null,
    ) {}

    /**
     * A choice that was just added in the form has no id yet.
     *
     * @param  array<array-key, mixed>  $properties
     * @return array<array-key, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return [...$properties, 'id' => $properties['id'] ?? ''];
    }
}
