<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;

final readonly class DeleteTerm
{
    public function handle(AcademicTerm $term): void
    {
        if (Course::query()->where('term_id', $term->id)->exists()) {
            throw ValidationException::withMessages(['term' => __('courses.term_in_use')]);
        }

        $term->delete();
    }
}
