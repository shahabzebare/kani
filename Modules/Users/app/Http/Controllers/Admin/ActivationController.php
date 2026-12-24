<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\PrintActivationSheet;
use Modules\Users\Actions\RetryActivationLinks;
use Modules\Users\Actions\StartActivation;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\ActivationFormData;
use Modules\Users\Data\PrintSheetData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Modules\Users\Models\ActivationPerson;
use Modules\Users\Models\ActivationRun;
use Modules\Users\Models\ActivationSheet;
use Modules\Users\Services\ActivationTargets;
use Modules\Users\Services\PresentActivations;

/**
 * Giving many people access at once. Like every reset of a password this is for people with a site-wide role, never for
 * the manager of a unit.
 */
final readonly class ActivationController
{
    private const int PER_PAGE = 20;

    public function __construct(
        private CurrentUser $me,
        private PresentActivations $present,
    ) {}

    public function index(): Response
    {
        $this->me->authorize(Ability::ResetPasswords);

        $runs = ActivationRun::query()->with('creator')->newestFirst()->paginate(self::PER_PAGE);

        return Inertia::render('Users::Admin/Activations', [
            'runs' => $this->present->runs(array_values($runs->items())),
            'total' => $runs->total(),
            'perPage' => self::PER_PAGE,
            'page' => $runs->currentPage(),
            'createUrl' => route('admin.activations.create'),
        ]);
    }

    public function create(ActivationFormData $form, ActivationTargets $targets, OrgUnitDirectory $units): Response
    {
        $this->me->authorize(Ability::ResetPasswords);

        $target = $targets->find($form);
        $included = $form->replacesCodes ? $target->people : $target->people->clone()->withoutUsableActivation();

        return Inertia::render('Users::Admin/ActivationForm', [
            'form' => $form,
            'groupName' => $target->groupName,
            'waiting' => $target->people->count(),
            'included' => $included->count(),
            'withEmail' => $included->clone()->whereNotNull('email')->count(),
            'units' => $units->options(new Reach(everywhere: true)),
            'days' => ActivationFormData::DAYS,
            'formUrl' => route('admin.activations.create'),
            'saveUrl' => route('admin.activations.store'),
            'cancelUrl' => route('admin.activations.index'),
        ]);
    }

    public function store(ActivationFormData $form, StartActivation $start): RedirectResponse
    {
        return to_route('admin.activations.show', $start->handle($form));
    }

    public function show(ActivationRun $activation): Response
    {
        $this->me->authorize(Ability::ResetPasswords);
        $activation->load(['creator', 'sheets']);

        return Inertia::render('Users::Admin/Activation', [
            'run' => $this->present->runs([$activation])[0],
            'sheets' => $this->present->sheets($activation),
            'links' => ActivationPerson::query()->linkCounts($activation->id),
            'retryUrl' => route('admin.activations.links', $activation->id),
            'indexUrl' => route('admin.activations.index'),
            'activateUrl' => route('activate'),
        ]);
    }

    /**
     * Answers the page itself and not with a redirect, so that the codes are never kept in the session, in the browser's
     * history or in a cache.
     */
    public function print(ActivationSheet $sheet, PrintSheetData $seen, PrintActivationSheet $print): JsonResponse
    {
        return response()->json($print->handle($sheet->id, $seen->prints))->header('Cache-Control', 'no-store, private');
    }

    public function sendLinks(ActivationRun $activation, RetryActivationLinks $retry): RedirectResponse
    {
        $retry->handle($activation->id);
        Inertia::flash('toast', __('users.activation.links_queued'));

        return to_route('admin.activations.show', $activation->id);
    }
}
