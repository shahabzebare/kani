<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Data\GroupFormData;
use Modules\Courses\Models\CourseGroup;

final readonly class SaveGroup
{
    /**
     * Makes a new group, or renames $group.
     *
     * @throws ValidationException when the course has a group with this name
     */
    public function handle(int $courseId, GroupFormData $form, int $userId, ?CourseGroup $group = null): CourseGroup
    {
        $group ??= new CourseGroup(['course_id' => $courseId, 'created_by' => $userId]);

        try {
            // In a transaction of its own, so that a refused name doesn't end the one around it.
            DB::transaction(fn (): bool => $group->fill(['name' => $form->name])->save());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => __('courses.groups.name_taken')]);
        }

        return $group;
    }
}
