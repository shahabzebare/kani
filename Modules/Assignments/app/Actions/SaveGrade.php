<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Assignments\Enums\GradeReleaseMode;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Services\FeedbackFiles;
use Modules\Assignments\Services\Gradebook;
use Modules\Assignments\Services\GradeFeedback;
use Modules\Assignments\Services\LatePenalties;
use Modules\Assignments\Services\LateRules;
use Modules\Assignments\Services\StudentDates;
use Modules\Assignments\Services\SubmissionWindow;
use Modules\Core\Contracts\RichText;
use Modules\Users\Contracts\UserDirectory;

/**
 * Saves the grade of one student, takes off the late penalty and tells the gradebook.
 */
final readonly class SaveGrade
{
    public function __construct(
        private LateRules $lateRules,
        private LatePenalties $penalties,
        private SubmissionWindow $window,
        private StudentDates $dates,
        private FeedbackFiles $files,
        private RichText $richText,
        private Gradebook $gradebook,
        private UserDirectory $users,
    ) {}

    /**
     * @param  int  $version  of the grade the grader saw, 0 for none
     * @param  float|null  $points  null for "not graded"
     * @param  GradeFeedback|null  $feedback  null leaves the feedback as it is
     *
     * @throws ValidationException
     */
    public function handle(Assignment $assignment, int $studentId, int $version, ?float $points, ?GradeFeedback $feedback, bool $notify, int $graderId): AssignmentGrade
    {
        return DB::transaction(function () use ($assignment, $studentId, $version, $points, $feedback, $notify, $graderId): AssignmentGrade {
            // Someone who handed in nothing can get a grade too, such as for work on paper.
            $submission = AssignmentSubmission::query()->lockedFor($assignment->id, $studentId);
            $grade = $submission->grade;

            $this->assertCurrent($grade, $version);

            throw_if(
                $this->gradebook->isLocked($assignment->id),
                ValidationException::withMessages(['points' => __('assignments.points.locked')]),
            );

            $grade ??= AssignmentGrade::query()->make([
                'submission_id' => $submission->id,
                'assignment_id' => $assignment->id,
                'student_id' => $studentId,
                'attempt' => $submission->attempt,
                'version' => 0,
            ]);

            $html = $feedback instanceof GradeFeedback ? $this->richText->clean($feedback->html) : $grade->feedback_html;
            $wasReleased = $grade->released_at !== null;
            $isGraded = $wasReleased || $points !== null || $html !== null || ($feedback->fileIds ?? []) !== [];
            $releases = $isGraded && ! $wasReleased && $assignment->grade_release_mode === GradeReleaseMode::Immediate;

            $grade->fill([
                ...$this->marks($assignment, $submission, $points),
                'feedback_html' => $html,
                'graded_by' => $graderId,
                'graded_at' => $isGraded ? now() : null,
                'version' => $grade->version + 1,
                ...($releases ? ['released_at' => now(), 'released_by' => $graderId] : []),
            ])->save();

            if ($feedback instanceof GradeFeedback) {
                $this->files->sync($grade, $feedback->fileIds, $graderId);
            }

            $this->gradebook->write($assignment, [$grade], 'assignment', $graderId);

            if ($notify && $grade->released_at !== null) {
                event(new GradesReleased($assignment->course_id, $assignment->id, [$studentId], $wasReleased));
            }

            return $grade;
        });
    }

    private function assertCurrent(?AssignmentGrade $grade, int $version): void
    {
        if (! $grade instanceof AssignmentGrade || $grade->version === $version) {
            return;
        }

        $grader = $grade->graded_by === null ? null : ($this->users->findMany([$grade->graded_by])[$grade->graded_by] ?? null);

        throw ValidationException::withMessages(['version' => __('assignments.points.changed_elsewhere', [
            'name' => $grader->name ?? '–',
            'points' => $grade->points === null ? '–' : (string) $grade->points,
        ])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function marks(Assignment $assignment, AssignmentSubmission $submission, ?float $points): array
    {
        // Read while the submission is locked. A new extension waits for that lock and then corrects this grade.
        $lateBy = $submission->isSubmitted() ? $this->window->lateBy($this->dates->of($assignment, $submission->student_id), $submission->submitted_at) : 0;

        $penalty = $this->penalties->for(
            $lateBy,
            $this->gradebook->maxPoints($assignment->id) ?? 0.0,
            // Nothing can be taken from no grade or from zero.
            $points > 0 && $lateBy > 0 ? $this->lateRules->of($assignment) : null,
        );

        return $penalty->on($points);
    }
}
