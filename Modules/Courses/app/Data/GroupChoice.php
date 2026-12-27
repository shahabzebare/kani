<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

/**
 * The group that a reader chose for a list of people. It never leaves the server: give the page the picker.
 */
final readonly class GroupChoice
{
    /** In an address, "?group=0" means people who are in no group. */
    public const int NO_GROUP = 0;

    /**
     * @param  list<int>|null  $userIds  everyone in the chosen group, or null when the list isn't limited to one
     */
    public function __construct(
        public GroupPickerData $picker,
        public ?array $userIds,
    ) {}

    /**
     * These people without those outside the chosen group, in the same order.
     *
     * @param  list<int>  $userIds
     * @return list<int>
     */
    public function among(array $userIds): array
    {
        return $this->userIds === null ? $userIds : array_values(array_intersect($userIds, $this->userIds));
    }
}
