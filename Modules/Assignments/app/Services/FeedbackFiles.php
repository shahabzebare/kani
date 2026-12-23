<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Models\AssignmentFeedbackFile;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\ItemAccessData;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Files\Data\FileData;
use Modules\Users\Enums\Ability;

/**
 * The files a grader gives back. The student may open them once the grade is released.
 */
final readonly class FeedbackFiles implements GrantsFileAccess
{
    private const string TABLE = 'assignment_feedback_files';

    public function __construct(
        private FileLibrary $files,
        private CourseAccess $access,
        private Gradebook $gradebook,
    ) {}

    /**
     * Makes these the files of a grade, in this order.
     *
     * @param  list<string>  $fileIds
     */
    public function sync(AssignmentGrade $grade, array $fileIds, int $graderId): void
    {
        $fileIds = array_values(array_unique($fileIds));
        $current = AssignmentFeedbackFile::query()->fileIdsOf([$grade->id]);

        $this->files->delete(array_values(array_diff($current, $fileIds)));
        $this->files->attach(array_values(array_diff($fileIds, $current)), self::TABLE, $graderId);

        AssignmentFeedbackFile::query()->upsert(
            array_map(fn (string $id, int $position): array => ['file_id' => $id, 'grade_id' => $grade->id, 'position' => $position], $fileIds, array_keys($fileIds)),
            ['file_id'],
            ['position'],
        );
    }

    /**
     * @return list<FileData>
     */
    public function of(int $gradeId): array
    {
        return array_values($this->files->findMany(AssignmentFeedbackFile::query()->fileIdsOf([$gradeId])));
    }

    public function linkedAs(): string
    {
        return self::TABLE;
    }

    public function canOpen(string $fileId, int $userId): bool
    {
        $link = AssignmentFeedbackFile::query()->find($fileId);
        $grade = $link instanceof AssignmentFeedbackFile ? AssignmentGrade::query()->find($link->grade_id) : null;

        if (! $grade instanceof AssignmentGrade) {
            return false;
        }

        $found = $this->access->item($grade->assignment_id, $userId);

        return $found instanceof ItemAccessData && ($found->course->can(Ability::ViewSubmissions)
            || ($grade->student_id === $userId && $grade->released_at !== null && $this->gradebook->shows($grade->assignment_id, $userId)));
    }
}
