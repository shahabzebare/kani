<?php

declare(strict_types=1);

namespace Tests\Support;

use Carbon\CarbonInterface;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentExtension;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Models\LatePenaltyStep;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseGroup;
use Modules\Files\Models\File;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Data\ActivityColumnData;
use Modules\Users\Models\User;

/**
 * Assignments and the work in them, for tests.
 */
final class Coursework
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  string|null  $points  null for an assignment with feedback only
     * @param  array<string, mixed>  $item
     */
    public static function assignment(Course $course, array $attributes = [], ?string $points = '20', array $item = []): Assignment
    {
        $content = ContentItem::factory()->in(Campus::section($course))->createOne(['type' => 'assignment', 'title' => 'ER to tables', ...$item]);
        $assignment = Assignment::factory()->createOne(['id' => $content->id, 'course_id' => $course->id, ...$attributes])->refresh();

        if ($points !== null) {
            resolve(ActivityColumns::class)->save($assignment->id, $course->id, new ActivityColumnData($points), null);
        }

        return $assignment;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function submission(Assignment $assignment, User $student, array $attributes = []): AssignmentSubmission
    {
        return AssignmentSubmission::factory()->createOne(['assignment_id' => $assignment->id, 'student_id' => $student->id, ...$attributes])->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function grade(AssignmentSubmission $submission, ?float $points, array $attributes = []): AssignmentGrade
    {
        return AssignmentGrade::factory()->createOne([
            'submission_id' => $submission->id,
            'assignment_id' => $submission->assignment_id,
            'student_id' => $submission->student_id,
            'points' => $points,
            'final_points' => $points,
            ...$attributes,
        ])->refresh();
    }

    /**
     * More time for a student or a group.
     */
    public static function extension(Assignment $assignment, User|CourseGroup $who, CarbonInterface $dueAt): AssignmentExtension
    {
        return AssignmentExtension::query()->create([
            'assignment_id' => $assignment->id,
            'course_id' => $assignment->course_id,
            $who instanceof User ? 'student_id' : 'group_id' => $who->id,
            'due_at' => $dueAt,
            'reason' => 'Medical report',
        ])->refresh();
    }

    /**
     * Late rules such as [1440 => 5], up to a day late loses 5%, and $final for everything later.
     *
     * @param  array<string, int>  $place  such as ['course_id' => 1], empty for the whole university
     * @param  array<int, float|int>  $steps
     */
    public static function lateRules(array $place, array $steps, float $final): LatePenaltyPolicy
    {
        $policy = LatePenaltyPolicy::factory()->createOne($place);
        $position = 0;

        foreach ($steps as $minutes => $percent) {
            LatePenaltyStep::factory()->createOne(['policy_id' => $policy->id, 'position' => ++$position, 'late_up_to' => $minutes, 'penalty_percent' => $percent]);
        }

        LatePenaltyStep::factory()->createOne(['policy_id' => $policy->id, 'penalty_percent' => $final]);

        return $policy;
    }

    /**
     * An open upload of this person.
     */
    public static function upload(User $user, string $name = 'schema.pdf'): string
    {
        return File::factory()->createOne(['uploaded_by' => $user->id, 'name' => $name])->id;
    }
}
