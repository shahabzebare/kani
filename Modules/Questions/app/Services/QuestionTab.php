<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseTabData;
use Modules\Users\Enums\Ability;

final readonly class QuestionTab implements ProvidesCourseTabs
{
    public function tabs(CourseAccessData $course): array
    {
        return $course->can(Ability::PreviewQuizzes)
            ? [new CourseTabData('questions', __('questions.title'), route('questions.index', $course->courseId, false), 40)]
            : [];
    }
}
