<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Models\Course;
use Modules\Courses\Services\CourseCards;
use Modules\Users\Contracts\CurrentUser;

final readonly class MyCoursesController
{
    private const int PER_PAGE = 24;

    public function __invoke(CurrentUser $user, CourseCards $cards): Response
    {
        $search = mb_substr(request()->string('search')->trim()->value(), 0, 100);
        $courses = Course::query()->ofMember($user->id())->matching($search)->with('term')->paginate(self::PER_PAGE);

        return Inertia::render('Courses::MyCourses', [
            'courses' => $cards->of(array_values($courses->items())),
            'pages' => new PageLinksData($courses->currentPage(), self::PER_PAGE, $courses->total()),
            'search' => $search,
        ]);
    }
}
