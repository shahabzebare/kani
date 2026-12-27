<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Modules\Assignments\Models\AssignmentExtension;
use Modules\Assignments\Services\ExtensionChange;

/**
 * Takes an extension back. The class date counts again, or another extension of the student.
 */
final readonly class DeleteExtension
{
    public function __construct(private ExtensionChange $extensions) {}

    public function handle(AssignmentExtension $extension, int $userId): void
    {
        $students = $extension->student_id === null ? [] : [$extension->student_id];

        $this->extensions->make($extension->assignment_id, $students, $extension->group_id, $userId, fn () => $extension->delete());
    }
}
