<?php

declare(strict_types=1);

namespace Modules\Communication\ReadModels;

use Illuminate\Database\Query\Builder;
use Modules\Communication\Enums\Audience;

/**
 * The places whose announcements are meant for one person.
 */
final readonly class Readership
{
    /**
     * @param  array<int, string>  $courseCodes  keyed by course id, every running course the person is in
     * @param  list<int>  $studentCourseIds
     * @param  list<int>  $staffCourseIds
     * @param  list<int>  $studentUnitIds  the units of their courses and every unit above those
     * @param  list<int>  $staffUnitIds  the same for courses they teach, and for their staff roles
     */
    public function __construct(
        public array $courseCodes,
        public array $studentCourseIds,
        public array $staffCourseIds,
        public array $studentUnitIds,
        public array $staffUnitIds,
        private bool $isStaff,
        /** Finds the ids of the groups the person is in. */
        public Builder $ownGroups,
    ) {}

    /**
     * @return non-empty-list<Audience>
     */
    public function siteAudiences(): array
    {
        return [
            Audience::Everyone,
            ...($this->studentCourseIds === [] ? [] : [Audience::Students]),
            ...($this->isStaff ? [Audience::Staff] : []),
        ];
    }
}
