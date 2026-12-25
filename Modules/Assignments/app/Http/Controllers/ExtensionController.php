<?php

declare(strict_types=1);

namespace Modules\Assignments\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Assignments\Actions\DeleteExtension;
use Modules\Assignments\Actions\SaveExtension;
use Modules\Assignments\Data\ExtensionFormData;
use Modules\Assignments\Models\AssignmentExtension;
use Modules\Assignments\Services\ExtensionsPage;
use Modules\Assignments\Services\OpenAssignment;
use Modules\Assignments\Services\OpenAssignments;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseGroupData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * More time for one student, a few or a group. For everyone who grades, because students ask them.
 */
final readonly class ExtensionController
{
    public function __construct(
        private CurrentUser $user,
        private OpenAssignments $assignments,
    ) {}

    public function index(int $item, Request $request, ExtensionsPage $page, CourseHeader $header): Response
    {
        $open = $this->open($item);
        $asked = $request->integer('student');

        return Inertia::render('Assignments::Extensions', [
            'course' => $header->of($open->course),
            ...$page->props($open, max(1, $request->integer('page', 1)), $asked === 0 ? [] : $this->assignments->studentsAmong($open, [$asked])),
        ]);
    }

    public function students(int $item, Request $request, ExtensionsPage $page): JsonResponse
    {
        return new JsonResponse($page->search($this->open($item), $request->string('search')->limit(100, '')->value()));
    }

    /**
     * @throws ValidationException
     */
    public function store(int $item, ExtensionFormData $form, SaveExtension $saveExtension, CourseGroups $groups): RedirectResponse
    {
        $open = $this->open($item);
        $students = $this->assignments->studentsAmong($open, $form->studentIds);
        $isGone = $form->groupId === null ? $students === [] : ! array_any($groups->of($open->course->courseId), fn (CourseGroupData $group): bool => $group->id === $form->groupId);
        throw_if($isGone, ValidationException::withMessages([$form->groupId === null ? 'studentIds' : 'groupId' => __('assignments.extensions.gone')]));

        $saveExtension->handle($item, $students, $form->groupId, $form, $this->user->id());
        Inertia::flash('toast', __('assignments.extensions.saved'));

        return to_route('assignments.extensions.index', $item);
    }

    public function destroy(int $item, int $extension, DeleteExtension $deleteExtension): RedirectResponse
    {
        $this->open($item);
        $deleteExtension->handle(AssignmentExtension::query()->ofAssignment($item)->findOrFail($extension), $this->user->id());
        Inertia::flash('toast', __('assignments.extensions.removed'));

        return back();
    }

    private function open(int $item): OpenAssignment
    {
        return $this->assignments->openFor(Ability::GradeAssignments, $item);
    }
}
