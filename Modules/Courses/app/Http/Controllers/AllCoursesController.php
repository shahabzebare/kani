<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\CourseFilterData;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Models\Course;
use Modules\Courses\Queries\CourseQuery;
use Modules\Courses\Services\CourseCards;
use Modules\Courses\Services\DescribeTerm;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Enums\Ability;

final readonly class AllCoursesController
{
    private const int PER_PAGE = 25;

    public function __construct(
        private CurrentUser $user,
        private OrgUnitDirectory $orgUnits,
        private DescribeTerm $describeTerm,
    ) {}

    public function __invoke(CourseFilterData $filter, CourseCards $cards): Response
    {
        $reach = $this->user->reach(Ability::ViewCourses);

        abort_if($reach->isNowhere(), 403);

        $courses = Course::query()
            ->withMembershipOf($this->user->id())
            ->inReach($reach)
            ->withStatus($filter->status)
            ->matching($filter->search ?? '')
            ->when($filter->unit !== null, fn (CourseQuery $query): CourseQuery => $query->whereIn('org_unit_id', $this->orgUnits->withDescendants((int) $filter->unit)))
            ->when($filter->term !== null, fn (CourseQuery $query): CourseQuery => $query->where('term_id', $filter->term))
            ->with('term')
            ->latest('courses.id')
            ->paginate(self::PER_PAGE);

        return Inertia::render('Courses::AllCourses', [
            'courses' => $cards->of(array_values($courses->items())),
            'pages' => new PageLinksData($courses->currentPage(), self::PER_PAGE, $courses->total()),
            'filter' => $filter,
            'units' => $this->orgUnits->options($reach),
            'terms' => $this->describeTerm->options(),
            'canCreate' => ! $this->user->reach(Ability::CreateCourses)->isNowhere(),
        ]);
    }
}
