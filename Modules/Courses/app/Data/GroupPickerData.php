<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

/**
 * What GroupSelect from "@/ui" shows above a list of people.
 */
final class GroupPickerData extends Data
{
    /**
     * @param  list<CourseGroupData>  $groups
     */
    public function __construct(
        public readonly array $groups,
        /** Null for everyone, GroupChoice::NO_GROUP for people without a group. */
        public readonly ?int $selected,
        /** Whether the reader may ask for people without a group. */
        public readonly bool $offersNoGroup,
    ) {}
}
