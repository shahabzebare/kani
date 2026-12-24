<?php

declare(strict_types=1);

namespace Modules\Assignments\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Assignments\Actions\DeleteLateRules;
use Modules\Assignments\Actions\SaveLateRules;
use Modules\Assignments\Data\LateRulesFormData;
use Modules\Assignments\Enums\LateRulesScope;
use Modules\Assignments\Services\LateRulesPages;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class LateRulesController
{
    public function __construct(
        private CurrentUser $user,
        private LateRulesPages $pages,
    ) {}

    /**
     * The units this person may set rules for.
     */
    public function index(): Response
    {
        $reach = $this->user->reach(Ability::EditCourseSettings);
        abort_if($reach->isNowhere(), 403);

        return Inertia::render('Assignments::LateRulesIndex', ['places' => $this->pages->places($reach)]);
    }

    public function edit(LateRulesScope $scope, int $id): Response
    {
        return Inertia::render('Assignments::LateRules', $this->pages->props($this->pages->open($scope, $id)));
    }

    public function update(LateRulesScope $scope, int $id, LateRulesFormData $form, SaveLateRules $saveLateRules): RedirectResponse
    {
        $saveLateRules->handle($this->pages->open($scope, $id)->place, $form, $this->user->id());

        return $this->done('assignments.late.saved');
    }

    public function destroy(LateRulesScope $scope, int $id, DeleteLateRules $deleteLateRules): RedirectResponse
    {
        $deleteLateRules->handle($this->pages->open($scope, $id)->place);

        return $this->done('assignments.late.deleted');
    }

    private function done(string $text): RedirectResponse
    {
        Inertia::flash('toast', __($text));

        return back();
    }
}
