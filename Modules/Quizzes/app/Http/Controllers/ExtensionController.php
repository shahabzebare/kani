<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\CourseGroupData;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Enums\CourseRole;
use Modules\Quizzes\Actions\DeleteExtension;
use Modules\Quizzes\Actions\SaveExtension;
use Modules\Quizzes\Data\ExtensionFormData;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizExtension;
use Modules\Quizzes\Services\ExtensionsPage;
use Modules\Quizzes\Services\QuizVisits;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * Another time, or more minutes, for one student, a few or a group. Only for those who set the times of the class.
 */
final readonly class ExtensionController
{
    public function __construct(
        private CurrentUser $user,
        private QuizVisits $visits,
        private CourseMembers $members,
    ) {}

    public function index(int $quiz, Request $request, ExtensionsPage $page, CourseHeader $header): Response
    {
        $access = $this->open($quiz);
        $asked = $request->integer('student');

        return Inertia::render('Quizzes::Extensions', [
            'course' => $header->of($access->course),
            'item' => $access->item,
            ...$page->props(Quiz::query()->findOrFail($quiz), $access->course, max(1, $request->integer('page', 1)), $asked === 0 ? [] : $this->studentsAmong($access, [$asked])),
        ]);
    }

    public function students(int $quiz, Request $request, ExtensionsPage $page): JsonResponse
    {
        return new JsonResponse($page->search($this->open($quiz)->course, $request->string('search')->limit(100, '')->value()));
    }

    /**
     * @throws ValidationException
     */
    public function store(int $quiz, ExtensionFormData $form, SaveExtension $saveExtension, CourseGroups $groups): RedirectResponse
    {
        $access = $this->open($quiz);
        $students = $this->studentsAmong($access, $form->studentIds);
        $isGone = $form->groupId === null
            ? $students === []
            : ! array_any($groups->of($access->course->courseId), fn (CourseGroupData $group): bool => $group->id === $form->groupId);
        throw_if($isGone, ValidationException::withMessages([$form->groupId === null ? 'studentIds' : 'groupId' => __('quizzes.extensions.gone')]));

        $saveExtension->handle($quiz, $students, $form->groupId, $form, $this->user->id());
        Inertia::flash('toast', __('quizzes.extensions.saved'));

        return to_route('quizzes.extensions.index', $quiz);
    }

    public function destroy(int $quiz, int $extension, DeleteExtension $deleteExtension): RedirectResponse
    {
        $this->open($quiz);
        $deleteExtension->handle(QuizExtension::query()->ofQuiz($quiz)->findOrFail($extension), $this->user->id());
        Inertia::flash('toast', __('quizzes.extensions.removed'));

        return back();
    }

    private function open(int $quiz): ItemAccessData
    {
        return $this->visits->open($quiz, Ability::EditCourseContent);
    }

    /**
     * @param  list<int>  $userIds
     * @return list<int>
     */
    private function studentsAmong(ItemAccessData $access, array $userIds): array
    {
        return array_values(array_intersect($userIds, $this->members->activeIds($access->course->courseId, CourseRole::Student)));
    }
}
