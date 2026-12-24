<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\PageLinksData;
use Modules\Dashboard\Data\DeadlineFilterData;
use Modules\Dashboard\Services\DeadlineList;
use Modules\Users\Contracts\CurrentUser;

final readonly class DeadlineController
{
    public function __invoke(DeadlineFilterData $filter, CurrentUser $me, DeadlineList $list): Response
    {
        $found = $list->page($me->id(), $filter->view, $filter->page);

        return Inertia::render('Dashboard::Deadlines', [
            'now' => CarbonImmutable::now()->toIso8601String(),
            'view' => $filter->view,
            'rows' => $found['rows'],
            'counts' => $found['counts'],
            'pages' => new PageLinksData($filter->page, DeadlineList::PER_PAGE, $found['total']),
        ]);
    }
}
