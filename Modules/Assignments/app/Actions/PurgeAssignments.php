<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Modules\Assignments\Models\AssignmentFeedbackFile;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\AssignmentSubmissionFile;
use Modules\Files\Contracts\FileLibrary;
use Modules\Grades\Contracts\ActivityColumns;

/**
 * Deletes the work, the grades and the gradebook's column of assignments that are about to be deleted for good.
 */
final readonly class PurgeAssignments
{
    public function __construct(
        private FileLibrary $files,
        private ActivityColumns $columns,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): void
    {
        $submissionIds = AssignmentSubmission::query()->whereIn('assignment_id', $ids)->select('id');
        $gradeIds = AssignmentGrade::query()->whereIn('assignment_id', $ids)->select('id');

        $this->files->delete(AssignmentSubmissionFile::query()->fileIdsOf($submissionIds));
        $this->files->delete(AssignmentFeedbackFile::query()->fileIdsOf($gradeIds));

        AssignmentGrade::query()->whereIn('assignment_id', $ids)->delete();
        AssignmentSubmission::query()->whereIn('assignment_id', $ids)->delete();

        $this->columns->purge($ids);
    }
}
