<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

/**
 * What happened to a batch of typed marks. Each student is in one of these, or in none when nothing changed.
 */
final readonly class MarksSaved
{
    /**
     * @param  list<int>  $saved
     * @param  array<int, string>  $errors  why a mark was refused, keyed by student
     * @param  list<int>  $conflicts  students whose mark someone else changed in the meantime
     */
    public function __construct(
        public array $saved = [],
        public array $errors = [],
        public array $conflicts = [],
    ) {}
}
