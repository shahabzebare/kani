<?php

declare(strict_types=1);

/*
 * Fills the empty database of exam.sh: a course, students, and a quiz of twenty questions that closes soon.
 *
 * php tests/Load/exam-prepare.php <students> <minutes until the quiz closes>
 *
 * Prints what exam.js needs.
 */
use Illuminate\Contracts\Console\Kernel;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Modules\Users\Models\User;
use Modules\Users\Services\PasswordHasher;
use Tests\Support\Campus;
use Tests\Support\Exam;

require __DIR__.'/../../vendor/autoload.php';
(require __DIR__.'/../../bootstrap/app.php')->make(Kernel::class)->bootstrap();
// Laravel prints exceptions but ends with 0.
set_exception_handler(function (Throwable $exception): never {
    fwrite(STDERR, $exception."\n");
    exit(1);
});

[, $students, $minutes] = array_map(intval(...), $argv);

$course = Campus::course();
$kinds = [
    ...array_fill(0, 9, QuestionKind::SingleChoice),
    ...array_fill(0, 4, QuestionKind::MultiChoice),
    ...array_fill(0, 4, QuestionKind::TrueFalse),
    QuestionKind::Numerical, QuestionKind::ShortAnswer, QuestionKind::Essay,
];
$quiz = Exam::quiz($course, [
    'closesAt' => Exam::clock(now()->addMinutes($minutes)),
    'timeLimit' => null,
    'perPage' => 5,
    'shuffleQuestions' => true,
], array_map(fn (QuestionKind $kind): Question => Exam::question($course->id, $kind), $kinds));

$names = [];
// As expensive to check as a real one.
$password = resolve(PasswordHasher::class)->make('password');

foreach (array_chunk(range(1, $students), 500) as $numbers) {
    $names = [...$names, ...$chunk = array_map(fn (int $number): string => sprintf('load%05d', $number), $numbers)];
    $users = array_map(fn (string $name): array => [
        ...User::factory()->makeOne()->getAttributes(),
        'username' => $name,
        'password' => $password,
        'created_at' => now(),
        'updated_at' => now(),
    ], $chunk);
    User::query()->insert($users);
}

$ids = User::query()->whereIn('username', $names)->pluck('id');

foreach ($ids->chunk(500) as $chunk) {
    CourseMember::query()->insert($chunk->map(fn (int $id): array => [
        ...CourseMember::factory()->makeOne(['course_id' => $course->id, 'user_id' => $id, 'role' => CourseRole::Student])->getAttributes(),
    ])->values()->all());
}

echo json_encode(['quizId' => $quiz->id, 'usernames' => $names], JSON_THROW_ON_ERROR);
