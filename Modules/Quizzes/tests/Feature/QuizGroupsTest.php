<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Questions\Enums\QuestionKind;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\Student;

it('limits the results and the marking of a quiz to one group', function (): void {
    Exam::freshRedis();
    $course = Campus::course();
    $teacher = Campus::member($course, CourseRole::Teacher);
    [$avin, $bawar] = [Campus::member($course, CourseRole::Student), Campus::member($course, CourseRole::Student)];
    $lab = Campus::group($course, 'Lab 1', $avin);
    $quiz = Exam::quiz($course, ['anonymous' => false], [Exam::question($course->id, QuestionKind::Essay)]);

    foreach ([$avin, $bawar] as $student) {
        Student::begin($this, $student, $quiz)->submit([1 => ['text' => 'Text']])->assertOk();
    }

    $this->actingAs($teacher);
    $results = fn (string $query) => $this->get("/quizzes/{$quiz->id}/results{$query}")->assertOk();
    $grading = fn (string $query) => $this->get("/quizzes/{$quiz->id}/grading{$query}")->assertOk();

    $results('')->assertInertia(fn ($page) => $page->has('students', 2)->where('summary.toGrade', 2)->where('groups.selected', null));
    $results("?group={$lab->id}")->assertInertia(fn ($page) => $page->has('students', 1)->where('students.0.userId', $avin->id)->where('pages.total', 1)->where('summary.toGrade', 1)->where('groups.selected', $lab->id));
    $results('?group=0')->assertInertia(fn ($page) => $page->has('students', 1)->where('students.0.userId', $bawar->id));

    $grading('')->assertInertia(fn ($page) => $page->has('answers', 2)->where('slots.0.waiting', 2));
    $grading("?group={$lab->id}")->assertInertia(fn ($page) => $page->has('answers', 1)->where('slots.0.waiting', 1)->where('slots.0.total', 1)->where('pages.total', 1)->where('groups.selected', $lab->id));
});
