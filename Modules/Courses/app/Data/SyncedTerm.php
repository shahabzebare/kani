<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

/**
 * A term as the student system knows it.
 */
final readonly class SyncedTerm
{
    /**
     * @param  array<string, string>  $names  one entry per language it has
     * @param  string  $startsOn  a calendar day, "2026-10-04"
     */
    public function __construct(
        public string $code,
        public array $names,
        public string $startsOn,
        public string $endsOn,
    ) {}
}
