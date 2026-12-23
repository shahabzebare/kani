<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Services\CourseVisits;
use Modules\Courses\Services\RecycleBin;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class RecycleBinController
{
    public function __invoke(int $course, CurrentUser $user, CourseVisits $visits, CourseHeader $header, RecycleBin $bin): Response
    {
        $visit = $visits->openFor(Ability::EditCourseContent, $course, $user->id());

        return Inertia::render('Courses::RecycleBin', [
            'course' => $header->of($visit->access),
            'entries' => $bin->entries($course),
            'days' => config()->integer('courses.bin_days'),
        ]);
    }
}
