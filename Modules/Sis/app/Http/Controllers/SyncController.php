<?php

declare(strict_types=1);

namespace Modules\Sis\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\PageLinksData;
use Modules\Sis\Actions\ApproveHeldRemovals;
use Modules\Sis\Actions\DropHeldRemovals;
use Modules\Sis\Actions\PauseSync;
use Modules\Sis\Actions\StartSync;
use Modules\Sis\Data\ChangeFilterData;
use Modules\Sis\Data\PauseData;
use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Enums\SyncTrigger;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Sis\Models\SyncRun;
use Modules\Sis\ReadModels\SyncChangeLog;
use Modules\Sis\Services\PresentRuns;
use Modules\Sis\Services\StudentSystems;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class SyncController
{
    public function __construct(
        private CurrentUser $me,
        private PresentRuns $present,
    ) {}

    public function index(StudentSystems $systems): Response
    {
        $this->me->authorize(Ability::ManageSis);

        $connection = SisConnection::query()->current();
        $runs = SyncRun::query()->newestFirst()->paginate(20);

        return Inertia::render('Sis::Overview', [
            'connection' => $connection instanceof SisConnection ? [
                'system' => $systems->names()[$connection->driver] ?? $connection->driver,
                'isPaused' => $connection->paused,
                'lastSuccessAt' => $connection->last_success_at?->toIso8601String(),
                'failures' => $connection->consecutive_failures,
                'termCount' => count($connection->active_term_codes),
            ] : null,
            'nightlyAt' => config()->string('sis.nightly_at'),
            'isActive' => SyncRun::query()->active()->exists(),
            'heldRunId' => SyncRun::query()->held()->newestFirst()->value('id'),
            'problemCount' => SyncProblemRecord::query()->where('status', ProblemStatus::Open)->count(),
            'runs' => $this->present->rows(array_values($runs->items())),
            'pages' => new PageLinksData($runs->currentPage(), $runs->perPage(), $runs->total()),
            'canConfigure' => $this->me->can(Ability::ConfigureSis),
        ]);
    }

    public function store(StartSync $start): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSis);
        $start->handle(SyncTrigger::Manual, $this->me->id());
        Inertia::flash('toast', __('sis.started'));

        return to_route('sis.index');
    }

    public function pause(PauseData $form, PauseSync $pause): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSis);
        $pause->handle($form->paused, $this->me->id());
        Inertia::flash('toast', __($form->paused ? 'sis.paused_done' : 'sis.resumed_done'));

        return to_route('sis.index');
    }

    public function show(SyncRun $run, ChangeFilterData $filter, SyncChangeLog $log): Response
    {
        $this->me->authorize(Ability::ManageSis);

        $changes = $log->page($run->id, $filter);

        return Inertia::render('Sis::Run', [
            'run' => $this->present->rows([$run])[0],
            'holdReason' => $run->hold_reason,
            'held' => $log->held($run->id),
            'changes' => $changes['rows'],
            'pages' => $changes['pages'],
            'filter' => ['entity' => $filter->entity],
        ]);
    }

    public function approve(int $run, ApproveHeldRemovals $approve): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSis);
        $approve->handle($run, $this->me->id());
        Inertia::flash('toast', __('sis.removals_started'));

        return to_route('sis.runs.show', $run);
    }

    public function discard(int $run, DropHeldRemovals $drop): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSis);
        $drop->handle($run);
        Inertia::flash('toast', __('sis.removals_dropped'));

        return to_route('sis.runs.show', $run);
    }
}
