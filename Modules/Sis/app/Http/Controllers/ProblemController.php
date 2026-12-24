<?php

declare(strict_types=1);

namespace Modules\Sis\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Data\PageLinksData;
use Modules\Sis\Actions\IgnoreProblem;
use Modules\Sis\Data\ProblemChangeData;
use Modules\Sis\Data\ProblemFilterData;
use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Sis\Queries\SyncProblemQuery;
use Modules\Sis\Services\PresentProblems;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class ProblemController
{
    private const int PER_PAGE = 50;

    public function __construct(private CurrentUser $me) {}

    public function index(ProblemFilterData $filter, PresentProblems $present): Response
    {
        $this->me->authorize(Ability::ManageSis);

        $listed = SyncProblemRecord::query()->where('status', $filter->ignored ? ProblemStatus::Ignored : ProblemStatus::Open);
        $codes = $listed->clone()->distinct()->orderBy('code')->pluck('code');
        $problems = $listed
            ->when($filter->code instanceof SyncProblemCode, fn (SyncProblemQuery $query): SyncProblemQuery => $query->where('code', $filter->code))
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return Inertia::render('Sis::Problems', [
            'problems' => $present->rows(array_values($problems->items())),
            'pages' => new PageLinksData($problems->currentPage(), self::PER_PAGE, $problems->total()),
            'filter' => ['code' => $filter->code, 'ignored' => $filter->ignored],
            // Only the kinds that there are, so that the list to choose from stays short.
            'codes' => $codes,
            'canConfigure' => $this->me->can(Ability::ConfigureSis),
        ]);
    }

    public function update(int $problem, ProblemChangeData $form, IgnoreProblem $ignore): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSis);
        $ignore->handle($problem, $form->ignored, $this->me->id());

        return back();
    }
}
