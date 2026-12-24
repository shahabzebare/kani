<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\Question;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lets staff into a question bank. Assistants and viewers may read it, and only teachers change it.
 */
final readonly class BankVisits
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $access,
    ) {}

    public function read(int $courseId): CourseAccessData
    {
        return $this->open($courseId, Ability::PreviewQuizzes);
    }

    public function change(int $courseId): CourseAccessData
    {
        return $this->open($courseId, Ability::ManageQuestionBank);
    }

    /**
     * @return array{Question, CourseAccessData}
     */
    public function question(int $questionId, Ability $ability): array
    {
        $question = Question::query()->with(['bank', 'latest', 'tags'])->findOrFail($questionId);

        return [$question, $this->open((int) $question->bank->course_id, $ability)];
    }

    /**
     * @return array{ImportBatch, CourseAccessData}
     */
    public function import(int $batchId): array
    {
        $batch = ImportBatch::query()->with('bank')->findOrFail($batchId);

        return [$batch, $this->change((int) $batch->bank->course_id)];
    }

    private function open(int $courseId, Ability $ability): CourseAccessData
    {
        $course = $this->access->course($courseId, $this->user->id()) ?? throw new NotFoundHttpException;
        $course->authorize($ability);

        return $course;
    }
}
