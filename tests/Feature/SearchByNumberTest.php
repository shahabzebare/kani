<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Users\Models\User;
use Modules\Users\Services\BuildSearchText;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Exam;
use Tests\Support\Marks;

it('finds students by number only for those who may see the number', function (): void {
    Exam::freshRedis();
    $course = Campus::course();
    Marks::root($course);
    $student = Campus::member($course, CourseRole::Student);
    $student->fill(['given_name' => 'Avin', 'student_number' => 'N-778']);
    $student->fill(['name_search' => resolve(BuildSearchText::class)->of($student)])->save();
    $assignment = Coursework::assignment($course);
    $quiz = Exam::quiz($course, [], [Exam::question($course->id)]);
    $found = fn (User $as, string $url, string $search): int => $this->actingAs($as)->get($url.http_build_query(['search' => $search]))->assertOk()->inertiaProps('pages.total');
    [$teacher, $viewer] = [Campus::member($course, CourseRole::Teacher), Campus::member($course, CourseRole::Viewer)];

    foreach ([
        "/courses/{$course->id}/grades?",
        "/assignments/{$assignment->id}/submissions?",
        "/assignments/{$assignment->id}/submissions?sort=submitted&",
        "/quizzes/{$quiz->id}/results?",
    ] as $url) {
        expect($found($teacher, $url, 'n-778'))->toBe(1, $url)
            ->and($found($viewer, $url, 'n-778'))->toBe(0, $url)
            ->and($found($viewer, $url, 'avin'))->toBe(1, $url);
    }
});
