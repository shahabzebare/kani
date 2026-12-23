<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\AssignmentSubmissionFile;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\ItemAccessData;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Files\Data\FileData;
use Modules\Users\Enums\Ability;

/**
 * The files a student hands in. The student and the people who grade may open them.
 */
final readonly class SubmissionFiles implements GrantsFileAccess
{
    private const string TABLE = 'assignment_submission_files';

    public function __construct(
        private FileLibrary $files,
        private CourseAccess $access,
    ) {}

    /**
     * Makes these the files of a submission, in this order.
     *
     * @param  list<string>  $fileIds
     * @return int how many there are now
     *
     * @throws ValidationException
     */
    public function sync(Assignment $assignment, AssignmentSubmission $submission, array $fileIds, int $studentId): int
    {
        $fileIds = array_values(array_unique($fileIds));

        throw_if(count($fileIds) > $assignment->max_files, ValidationException::withMessages([
            'fileIds' => __('assignments.files.too_many', ['max' => (string) $assignment->max_files]),
        ]));

        $current = AssignmentSubmissionFile::query()->fileIdsOf([$submission->id]);
        $added = $this->files->attach(array_values(array_diff($fileIds, $current)), self::TABLE, $studentId);

        foreach ($added as $file) {
            $this->assertAccepted($assignment, $file);
        }

        $this->files->delete(array_values(array_diff($current, $fileIds)));

        AssignmentSubmissionFile::query()->upsert(
            array_map(fn (string $id, int $position): array => ['file_id' => $id, 'submission_id' => $submission->id, 'position' => $position], $fileIds, array_keys($fileIds)),
            ['file_id'],
            ['position'],
        );

        return count($fileIds);
    }

    /**
     * @return list<FileData>
     */
    public function of(int $submissionId): array
    {
        return array_values($this->files->findMany(AssignmentSubmissionFile::query()->fileIdsOf([$submissionId])));
    }

    public function linkedAs(): string
    {
        return self::TABLE;
    }

    public function canOpen(string $fileId, int $userId): bool
    {
        $link = AssignmentSubmissionFile::query()->find($fileId);
        $submission = $link instanceof AssignmentSubmissionFile ? AssignmentSubmission::query()->find($link->submission_id) : null;

        if (! $submission instanceof AssignmentSubmission) {
            return false;
        }

        $found = $this->access->item($submission->assignment_id, $userId);

        return $found instanceof ItemAccessData && ($submission->student_id === $userId || $found->course->can(Ability::ViewSubmissions));
    }

    private function assertAccepted(Assignment $assignment, FileData $file): void
    {
        $type = mb_strtolower(pathinfo($file->name, PATHINFO_EXTENSION));

        throw_if($file->sizeBytes > $assignment->max_file_bytes, ValidationException::withMessages([
            'fileIds' => __('assignments.files.too_big', ['name' => $file->name, 'max' => (string) Number::fileSize($assignment->max_file_bytes)]),
        ]));
        throw_if($assignment->allowed_extensions !== [] && ! in_array($type, $assignment->allowed_extensions, true), ValidationException::withMessages([
            'fileIds' => __('assignments.files.wrong_type', ['name' => $file->name, 'types' => mb_strtoupper(implode(', ', $assignment->allowed_extensions))]),
        ]));
    }
}
