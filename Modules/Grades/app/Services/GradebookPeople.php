<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\GroupChoice;
use Modules\Grades\Data\GradebookRowData;
use Modules\Grades\Data\PeopleFilterData;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\Ability;

/**
 * One page of the students of a gradebook, in name order.
 */
final readonly class GradebookPeople
{
    public function __construct(
        private Roster $roster,
        private UserDirectory $users,
        private GradebookRows $rows,
    ) {}

    /**
     * @return array{rows: list<GradebookRowData>, total: int}
     */
    public function page(GradebookOutline $outline, CourseAccessData $access, PeopleFilterData $filter, GroupChoice $choice, int $perPage): array
    {
        $isIdentified = $access->can(Ability::ViewMemberIdentity);
        $page = $this->users->page($choice->among($this->roster->activeIds($access->courseId)), $filter->search ?? '', $filter->page, $perPage, namesOnly: ! $isIdentified);

        return ['rows' => $this->rows->of($outline, $page->people, $isIdentified), 'total' => $page->total];
    }

    /**
     * The rows of these students as they are now.
     *
     * @param  list<int>  $userIds
     * @return list<GradebookRowData>
     */
    public function some(GradebookOutline $outline, CourseAccessData $access, array $userIds): array
    {
        return $this->rows->of($outline, array_values($this->users->findMany($userIds)), $access->can(Ability::ViewMemberIdentity));
    }
}
