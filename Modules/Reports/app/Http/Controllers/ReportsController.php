<?php

declare(strict_types=1);

namespace Modules\Reports\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Reports\Services\CourseReports;
use Modules\Reports\Services\UnitReports;

/**
 * Opens the first report that the person may see.
 */
final readonly class ReportsController
{
    public function course(int $course, CourseReports $reports): RedirectResponse
    {
        $links = $reports->links($reports->course($course));
        abort_if($links === [], 403);

        return redirect($links[0]->url);
    }

    public function units(UnitReports $reports): RedirectResponse
    {
        $links = $reports->links();
        abort_if($links === [], 403);

        return redirect($links[0]->url);
    }
}
