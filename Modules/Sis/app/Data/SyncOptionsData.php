<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Spatie\LaravelData\Data;

final class SyncOptionsData extends Data
{
    /**
     * @param  list<string>  $termCodes  the terms to sync
     */
    public function __construct(
        public readonly array $termCodes,
        /** Whether the student system also changes the title of a course that exists. */
        public readonly bool $updatesTitles,
        /** Whether people who are no longer in the student system lose access to Kani. */
        public readonly bool $closesMissing,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['termCodes' => ['present', 'array', 'max:20'], 'termCodes.*' => ['string', 'max:200']];
    }
}
