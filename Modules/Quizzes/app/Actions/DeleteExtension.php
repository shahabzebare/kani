<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Modules\Quizzes\Models\QuizExtension;
use Modules\Quizzes\Services\ExtensionChange;

/**
 * Takes an extension back. The times of the class count again, or another extension of the student.
 */
final readonly class DeleteExtension
{
    public function __construct(private ExtensionChange $extensions) {}

    public function handle(QuizExtension $extension, int $userId): void
    {
        $students = $extension->student_id === null ? [] : [$extension->student_id];

        $this->extensions->make($extension->quiz_id, $students, $extension->group_id, $userId, fn () => $extension->delete());
    }
}
