<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\ItemAccessData;
use Modules\Quizzes\Models\Attempt;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lets people into the pages of quizzes.
 */
final readonly class QuizVisits
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $access,
    ) {}

    public function open(int $itemId, ?Ability $ability = null): ItemAccessData
    {
        $found = $this->access->item($itemId, $this->user->id());

        if ($found?->item->type !== 'quiz') {
            throw new NotFoundHttpException;
        }

        if ($ability instanceof Ability) {
            $found->course->authorize($ability);
        }

        return $found;
    }

    public function addTo(int $sectionId): CourseAccessData
    {
        $course = $this->access->section($sectionId, $this->user->id()) ?? throw new NotFoundHttpException;
        $course->authorize(Ability::EditCourseContent);

        return $course;
    }

    /**
     * An attempt for staff.
     *
     * @return array{Attempt, ItemAccessData}
     */
    public function attempt(int $attemptId, Ability $ability): array
    {
        $attempt = Attempt::query()->with('quiz')->findOrFail($attemptId);

        return [$attempt, $this->open($attempt->quiz_id, $ability)];
    }
}
