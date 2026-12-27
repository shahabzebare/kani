<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Data\AssignmentFormData;
use Modules\Assignments\Events\DueDateMovedEarlier;
use Modules\Assignments\Jobs\RunRecalculatePenalties;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\ReadModels\UnsubmittedWork;
use Modules\Assignments\Services\CampusClock;
use Modules\Assignments\Services\CheckAssignmentForm;
use Modules\Assignments\Services\Gradebook;
use Modules\Core\Contracts\RichText;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Enums\FilePurpose;

final readonly class SaveAssignment
{
    public function __construct(
        private CheckAssignmentForm $check,
        private CourseContents $contents,
        private ContentFiles $files,
        private RichText $richText,
        private CampusClock $clock,
        private Gradebook $gradebook,
        private UnsubmittedWork $work,
    ) {}

    /**
     * Changes an assignment, or adds a new one to $sectionId.
     *
     * @return int the content item's id
     */
    public function handle(AssignmentFormData $form, int $userId, int $courseId, int $sectionId, ?Assignment $assignment = null): int
    {
        $this->check->check($form, $assignment);

        return DB::transaction(function () use ($form, $userId, $courseId, $sectionId, $assignment): int {
            $details = new ActivityDetailsData($form->title, isVisible: $form->isVisible);
            $id = $assignment->id ?? $this->contents->add($sectionId, 'assignment', $details, $userId);
            $instructions = $this->richText->clean($form->instructions, images: true);

            $this->files->sync($id, FilePurpose::Embedded, $this->richText->imageIds($instructions), $userId);
            $this->files->sync($id, FilePurpose::Attachment, $form->fileIds, $userId);

            $wasDueAt = $assignment?->due_at;
            $recalculates = $assignment instanceof Assignment && $this->changesPenalties($form, $assignment);

            $saved = Assignment::query()->updateOrCreate(['id' => $id], [
                'course_id' => $courseId,
                'instructions' => $instructions,
                'always_show_instructions' => $form->alwaysShowInstructions,
                'opens_at' => $this->clock->read($form->opensAt),
                'due_at' => $this->clock->read($form->dueAt),
                'cutoff_at' => $this->clock->read($form->cutoffAt),
                'accepts_files' => $form->acceptsFiles,
                'accepts_text' => $form->acceptsText,
                'max_files' => $form->maxFiles,
                'max_file_bytes' => $form->maxFileMegabytes * 1024 * 1024,
                'allowed_extensions' => array_values(array_unique($form->allowedExtensions)),
                'word_limit' => $form->acceptsText ? $form->wordLimit : null,
                'require_submit' => $form->requireSubmit,
                'require_statement' => $form->requireStatement,
                'late_penalty_enabled' => $form->latePenalties,
                'notify_graders' => $form->notifyGraders,
                'grade_release_mode' => $form->gradeReleaseMode,
                'notify_students_default' => $form->notifyStudents,
            ]);

            $this->gradebook->saveColumn($id, $courseId, $form->maxPoints, $form->passPoints, $form->categoryId, $userId);

            if ($assignment instanceof Assignment) {
                // Last, because the course page reads the dates and points again.
                $this->contents->update($id, $details);
                $this->announceLessTime($saved, $wasDueAt, $userId);
            }

            if ($recalculates) {
                dispatch(new RunRecalculatePenalties($id))->afterCommit();
            }

            return $id;
        });
    }

    private function announceLessTime(Assignment $assignment, ?CarbonImmutable $wasDueAt, int $userId): void
    {
        $isEarlier = fn (?CarbonImmutable $dueAt): bool => $dueAt?->isFuture() === true && (! $wasDueAt instanceof CarbonImmutable || $dueAt < $wasDueAt);

        if (! $isEarlier($assignment->due_at)) {
            return;
        }

        foreach ($this->work->studentsWithoutWork($assignment) as ['dueAt' => $dueAt, 'studentIds' => $studentIds]) {
            // Who has an extension may still have as much time as before.
            if ($isEarlier($dueAt)) {
                event(new DueDateMovedEarlier($assignment->course_id, $assignment->id, $userId, $dueAt, $studentIds));
            }
        }
    }

    /**
     * New points always count, because a penalty is a part of them. A new due date only does when the teacher says so.
     */
    private function changesPenalties(AssignmentFormData $form, Assignment $assignment): bool
    {
        return $form->recalculate === true
            || ($assignment->late_penalty_enabled && $form->maxPoints !== $this->gradebook->maxPoints($assignment->id));
    }
}
