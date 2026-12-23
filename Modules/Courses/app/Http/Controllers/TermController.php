<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Actions\DeleteTerm;
use Modules\Courses\Actions\SaveTerm;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Data\TermFormData;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Services\DescribeTerm;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class TermController
{
    public function __construct(private CurrentUser $user) {}

    public function index(DescribeTerm $describeTerm): Response
    {
        $this->user->authorize(Ability::CreateCourses);

        $terms = AcademicTerm::query()->newestFirst()->withCount('courses')->paginate(25);

        return Inertia::render('Courses::Terms', [
            'terms' => array_map($describeTerm->describe(...), array_values($terms->items())),
            'pages' => new PageLinksData($terms->currentPage(), $terms->perPage(), $terms->total()),
        ]);
    }

    public function store(TermFormData $form, SaveTerm $saveTerm): RedirectResponse
    {
        $this->user->authorize(Ability::CreateCourses);
        $saveTerm->handle($form);
        Inertia::flash('toast', __('courses.saved'));

        return to_route('terms.index');
    }

    public function update(int $term, TermFormData $form, SaveTerm $saveTerm): RedirectResponse
    {
        $this->user->authorize(Ability::CreateCourses);
        $saveTerm->handle($form, AcademicTerm::query()->findOrFail($term));
        Inertia::flash('toast', __('courses.saved'));

        return to_route('terms.index');
    }

    public function destroy(int $term, DeleteTerm $deleteTerm): RedirectResponse
    {
        $this->user->authorize(Ability::CreateCourses);
        $deleteTerm->handle(AcademicTerm::query()->findOrFail($term));
        Inertia::flash('toast', __('courses.deleted_plain'));

        return to_route('terms.index');
    }
}
