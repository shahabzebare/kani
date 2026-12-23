<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseHeaderData;

/**
 * What every page inside a course shows at the top. Pass the result to the page as "course" and wrap the page in
 * CourseFrame from "@/ui".
 */
interface CourseHeader
{
    public function of(CourseAccessData $course): CourseHeaderData;
}
