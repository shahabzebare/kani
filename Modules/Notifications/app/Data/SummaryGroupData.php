<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Spatie\LaravelData\Data;

/**
 * What a daily summary says about one course.
 */
final class SummaryGroupData extends Data
{
    /**
     * @param  list<array{title: string, url: string}>  $lines
     */
    public function __construct(
        /** Null for what belongs to no course. */
        public readonly ?string $course,
        public readonly array $lines,
    ) {}
}
