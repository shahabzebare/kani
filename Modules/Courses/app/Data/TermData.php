<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class TermData extends Data
{
    /**
     * @param  array<string, string>  $names
     */
    public function __construct(
        public readonly int $id,
        /** In the reader's language. */
        public readonly string $name,
        public readonly array $names,
        public readonly string $startsOn,
        public readonly string $endsOn,
        /** A term with courses can't be deleted. */
        public readonly int $courseCount,
    ) {}
}
