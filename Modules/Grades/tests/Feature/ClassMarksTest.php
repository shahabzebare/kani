<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Contracts\ClassMarks;
use Modules\Grades\Data\StudentMarkData;
use Modules\Grades\Enums\TotalKind;
use Tests\Support\Campus;
use Tests\Support\Marks;

it('gives the marks of a class with the letters of the gradebook', function (): void {
    $course = Campus::course();
    $root = Marks::root($course);
    $exam = Marks::column($root, 'Exam', 40, ['pass_points' => 20]);
    $quiz = Marks::column($root, 'Quiz', 10);
    // 89.5% rounds up to the highest letter.
    $avin = Marks::student($course, [[$exam, 35.8]]);
    $ill = Marks::student($course, [[$exam, ['is_excluded' => true, 'excluded_reason' => 'Was ill']]]);
    Campus::member($course, CourseRole::Teacher);
    Marks::total($avin, $root);
    $marks = resolve(ClassMarks::class);

    $column = $marks->column($course->id, $exam->id);
    expect($column?->students)->toBe(2)
        ->and($column?->marks)->toEqual([new StudentMarkData($avin, 89.5, 0, true)])
        ->and($marks->column($course->id, $quiz->id)?->marks)->toBe([])
        ->and($marks->column($course->id, 999))->toBeNull()
        ->and($marks->total($course->id, TotalKind::SoFar)?->marks)->toEqual([new StudentMarkData($avin, 89.5, 0, true)])
        ->and(array_column($marks->total($course->id, TotalKind::Final)->marks ?? [], 'percent', 'userId'))->toEqual([$avin => 71.6, $ill => 0.0]);
});

it('has nothing for a course without a gradebook', function (): void {
    $marks = resolve(ClassMarks::class);

    expect($marks->total(1, TotalKind::Final))->toBeNull()->and($marks->column(1, 1))->toBeNull();
});
