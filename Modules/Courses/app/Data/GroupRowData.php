<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

/**
 * A group in the list of a course's groups.
 */
final class GroupRowData extends Data
{
    /**
     * @param  list<string>  $staff  names of the teachers and assistants in it
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly int $students,
        public readonly array $staff,
    ) {}
}
