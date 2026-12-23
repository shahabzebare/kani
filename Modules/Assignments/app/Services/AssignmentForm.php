<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\AssignmentFormData;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Enums\FilePurpose;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Data\FileData;
use Modules\Grades\Contracts\ActivityColumns;

/**
 * What the settings form starts with.
 */
final readonly class AssignmentForm
{
    public function __construct(
        private ActivityColumns $columns,
        private CampusClock $clock,
        private CheckAssignmentForm $check,
        private ContentFiles $contentFiles,
        private FileLibrary $files,
        private LateRules $lateRules,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forNew(CourseAccessData $course, int $sectionId): array
    {
        return [
            'action' => route('assignments.store', $sectionId, false),
            'isNew' => true,
            'values' => new AssignmentFormData(''),
            'files' => [],
            'hasWork' => false,
            'hasGrades' => false,
            'lateRulesUrl' => null,
            ...$this->choices($course),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forExisting(OpenAssignment $open): array
    {
        $assignment = $open->assignment;
        $files = $this->contentFiles->ofItems([$assignment->id], FilePurpose::Attachment)[$assignment->id];
        $column = $this->columns->findMany([$assignment->id])[$assignment->id] ?? null;

        return [
            'action' => route('assignments.update', $assignment->id, false),
            'isNew' => false,
            'values' => new AssignmentFormData(
                title: $open->item->title,
                instructions: $assignment->instructions,
                fileIds: array_map(fn (FileData $file): string => $file->id, $files),
                isVisible: $open->item->isVisible,
                alwaysShowInstructions: $assignment->always_show_instructions,
                opensAt: $this->clock->write($assignment->opens_at),
                dueAt: $this->clock->write($assignment->due_at),
                cutoffAt: $this->clock->write($assignment->cutoff_at),
                acceptsFiles: $assignment->accepts_files,
                acceptsText: $assignment->accepts_text,
                maxFiles: $assignment->max_files,
                maxFileMegabytes: intdiv($assignment->max_file_bytes, 1024 * 1024),
                allowedExtensions: $assignment->allowed_extensions,
                wordLimit: $assignment->word_limit,
                requireSubmit: $assignment->require_submit,
                requireStatement: $assignment->require_statement,
                maxPoints: $column === null ? null : (float) $column->maxPoints,
                passPoints: $column?->passPoints === null ? null : (float) $column->passPoints,
                categoryId: $column?->categoryId,
                gradeReleaseMode: $assignment->grade_release_mode,
                notifyStudents: $assignment->notify_students_default,
                notifyGraders: $assignment->notify_graders,
                latePenalties: $assignment->late_penalty_enabled,
            ),
            'files' => $files,
            'hasWork' => $this->check->hasWork($assignment->id),
            'hasGrades' => $this->check->hasGrades($assignment->id),
            'lateRulesUrl' => route('late-rules.edit', ['assignment', $assignment->id], false),
            ...$this->choices($open->course, $assignment->id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function choices(CourseAccessData $course, ?int $assignmentId = null): array
    {
        $policy = $this->lateRules->nearest($course->orgUnitId, $course->courseId, $assignmentId);

        return [
            'categories' => $this->columns->categories($course->courseId),
            'maxUploadMegabytes' => intdiv($this->files->maxBytes(), 1024 * 1024),
            'timeZone' => config()->string('kani.time_zone'),
            // What would apply when late penalties are switched on.
            'lateRules' => $policy instanceof LatePenaltyPolicy ? $this->lateRules->describe($policy) : null,
        ];
    }
}
