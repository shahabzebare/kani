<?php

declare(strict_types=1);

use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentFeedbackFile;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Services\AssignmentRecords;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Files\Models\File;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Users\Contracts\KeepsAccounts;
use Tests\Support\Campus;
use Tests\Support\Coursework;

beforeEach(function (): void {
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->actingAs($this->teacher)->from('/back');
});

it('appears on the course page and in "Add content"', function (): void {
    $assignment = Coursework::assignment($this->course);
    $ungraded = Coursework::assignment($this->course, points: null);
    $page = json_encode($this->get("/courses/{$this->course->id}?mode=edit")->assertOk()->inertiaProps(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

    expect($page)->toContain('"/assignments/'.$assignment->id.'"', '"/assignments/'.$ungraded->id.'"', __('assignments.type.about'));
    $this->get("/sections/{$assignment->refresh()->id}/add/assignment");
    $section = ContentItem::query()->findOrFail($assignment->id)->section_id;
    $this->get("/sections/{$section}/add/assignment")->assertRedirect("/sections/{$section}/assignments/create");
});

it('copies the settings, the column and the late rules, never the work', function (): void {
    $assignment = Coursework::assignment($this->course, ['instructions' => '<p>Map it.</p>', 'word_limit' => 300, 'accepts_text' => true]);
    Coursework::lateRules(['assignment_id' => $assignment->id], [60 => 5], 20);
    Coursework::submission($assignment, $this->student);

    $this->post("/content/{$assignment->id}/duplicate")->assertSessionHasNoErrors();

    $copy = Assignment::query()->whereKeyNot($assignment->id)->sole();
    expect($copy->only('instructions', 'word_limit', 'course_id'))->toBe(['instructions' => '<p>Map it.</p>', 'word_limit' => 300, 'course_id' => $this->course->id])
        ->and($copy->due_at->equalTo($assignment->due_at))->toBeTrue()
        ->and(resolve(ActivityColumns::class)->findMany([$copy->id])[$copy->id]->maxPoints)->toBe('20.000')
        ->and(LatePenaltyPolicy::query()->where('assignment_id', $copy->id)->with('steps')->sole()->steps)->toHaveCount(2)
        ->and(AssignmentSubmission::query()->where('assignment_id', $copy->id)->count())->toBe(0);

    $copy->update(['instructions' => null]);
    LatePenaltyPolicy::query()->delete();
    $this->post("/content/{$copy->id}/duplicate")->assertSessionHasNoErrors();
    expect(Assignment::query()->count())->toBe(3)->and(LatePenaltyPolicy::query()->count())->toBe(0);
});

it('deletes work, grades and files with the item', function (): void {
    $assignment = Coursework::assignment($this->course);
    $this->actingAs($this->student)->put("/assignments/{$assignment->id}/submission", ['version' => 0, 'fileIds' => [Coursework::upload($this->student)]]);
    $this->actingAs($this->teacher)->put("/assignments/{$assignment->id}/submissions/{$this->student->id}", ['version' => 0, 'points' => '10', 'fileIds' => [Coursework::upload($this->teacher)]]);
    expect(File::query()->count())->toBe(2)->and(AssignmentFeedbackFile::query()->count())->toBe(1);

    $this->delete("/content/{$assignment->id}")->assertSessionHasNoErrors();
    $this->delete("/content/{$assignment->id}/forever")->assertSessionHasNoErrors();

    expect(Assignment::query()->count())->toBe(0)
        ->and(AssignmentSubmission::query()->count())->toBe(0)
        ->and(AssignmentGrade::query()->count())->toBe(0)
        ->and(File::query()->count())->toBe(0);
});

it('keeps the accounts of people with submissions', function (): void {
    Coursework::submission(Coursework::assignment($this->course), $this->student);

    expect(iterator_to_array(app()->tagged(KeepsAccounts::class)))->toContainEqual(new AssignmentRecords)
        ->and(resolve(AssignmentRecords::class)->hasRecordsOf($this->student->id))->toBeTrue()
        ->and(resolve(AssignmentRecords::class)->hasRecordsOf($this->teacher->id))->toBeFalse();
});
