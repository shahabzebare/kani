<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Models\AssignmentFeedbackFile;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\Course;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Coursework;

beforeEach(function (): void {
    Event::fake([GradesReleased::class]);
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->actingAs($this->teacher)->from('/back');
});

function named(Course $course, string $name): User
{
    $student = Campus::member($course, CourseRole::Student);
    $student->update(['given_name' => $name]);

    return $student;
}

it('shows the work next to everything a grader needs', function (): void {
    [$avin, $bawar, $dilan] = [named($this->course, 'Avin'), named($this->course, 'Bawar'), named($this->course, 'Dilan')];
    $assignment = Coursework::assignment($this->course, ['due_at' => now()->subHours(26), 'late_penalty_enabled' => true]);
    Coursework::lateRules(['course_id' => $this->course->id], [1440 => 5, 2880 => 10], 50);

    foreach ([$avin, $bawar, $dilan] as $student) {
        Coursework::submission($assignment, $student);
    }

    $path = "/assignments/{$assignment->id}/submissions/{$bawar->id}?filter=needs_grading";
    $this->get($path);

    $this->expectsDatabaseQueryCount(19);
    $this->get($path)->assertOk()->assertInertia(fn ($page) => $page
        ->component('Assignments::Grader')
        ->where('student.id', $bawar->id)
        ->where('status', 'needs_grading')
        ->where('submission.lateBySeconds', 26 * 3600)
        ->where('penalty.percent', 10)
        ->where('penalty.points', 2)
        ->where('grade', null)
        ->where('position', 2)
        ->where('total', 3)
        ->where('previousUrl', "/assignments/{$assignment->id}/submissions/{$avin->id}?filter=needs_grading")
        ->where('nextUrl', "/assignments/{$assignment->id}/submissions/{$dilan->id}?filter=needs_grading")
        ->where('queueUrl', "/assignments/{$assignment->id}/submissions?filter=needs_grading")
        ->where('canGrade', true));
});

it('takes the late penalty off, tells the gradebook and opens the next student', function (): void {
    [$avin, $bawar] = [named($this->course, 'Avin'), named($this->course, 'Bawar')];
    $assignment = Coursework::assignment($this->course, ['due_at' => now()->subHours(26), 'late_penalty_enabled' => true]);
    Coursework::lateRules([], [2880 => 5], 50);
    Coursework::submission($assignment, $avin);
    Coursework::submission($assignment, $bawar);
    $path = fn (User $student): string => "/assignments/{$assignment->id}/submissions/{$student->id}?filter=needs_grading";

    $this->put($path($avin), ['version' => 0, 'points' => '١٦٫٥', 'feedback' => '<p>Good</p>', 'next' => true])->assertSessionHasNoErrors()->assertRedirect($path($bawar));
    $this->put($path($bawar), ['version' => 0, 'points' => '0', 'next' => true])->assertRedirect("/assignments/{$assignment->id}/submissions?filter=needs_grading");

    $grade = AssignmentGrade::query()->where('student_id', $avin->id)->sole();
    expect($grade->only('points', 'penalty_percent', 'penalty_points', 'final_points', 'late_by_seconds', 'feedback_html', 'graded_by', 'released_at'))->toBe([
        'points' => 16.5, 'penalty_percent' => 5.0, 'penalty_points' => 1.0, 'final_points' => 15.5, 'late_by_seconds' => 26 * 3600,
        'feedback_html' => '<p>Good</p>', 'graded_by' => $this->teacher->id, 'released_at' => null,
    ])
        ->and(AssignmentGrade::query()->where('student_id', $bawar->id)->sole()->final_points)->toBe(0.0)
        ->and(GradeEntry::query()->where('user_id', $avin->id)->sole()->activity_points)->toBe('15.500');
    Event::assertNotDispatched(GradesReleased::class);
});

it('stays on the student after "Save" and goes to the first of the list for someone outside it', function (): void {
    [$avin, $bawar] = [named($this->course, 'Avin'), named($this->course, 'Bawar')];
    $assignment = Coursework::assignment($this->course);
    Coursework::submission($assignment, $avin);
    $path = "/assignments/{$assignment->id}/submissions/";

    $this->put($path.$bawar->id, ['version' => 0, 'points' => '9'])->assertRedirect($path.$bawar->id);
    $this->put("{$path}{$bawar->id}?filter=needs_grading", ['version' => 1, 'points' => '9', 'next' => true])->assertRedirect("{$path}{$avin->id}?filter=needs_grading");
    $this->get("{$path}{$bawar->id}?filter=needs_grading")->assertInertia(fn ($page) => $page->where('position', null)->where('previousUrl', null)->where('status', 'graded'));
    // Nothing was handed in, so nothing can be late.
    expect(AssignmentSubmission::query()->where('student_id', $bawar->id)->sole()->grade->late_by_seconds)->toBe(0);
});

it('shows the student a grade and feedback only once they are released', function (): void {
    $student = named($this->course, 'Avin');
    $assignment = Coursework::assignment($this->course);
    Coursework::submission($assignment, $student);
    $feedback = Coursework::upload($this->teacher, 'marked.pdf');
    $path = "/assignments/{$assignment->id}/submissions/{$student->id}";
    $this->put($path, ['version' => 0, 'points' => '18', 'feedback' => '<p>Good</p>', 'fileIds' => [$feedback]])->assertSessionHasNoErrors();
    $file = resolve(FileLibrary::class)->findMany([$feedback])[$feedback]->url;
    Storage::fake('local')->put(FileBlob::pathFor(File::query()->sole()->blob->sha256), 'text');

    $grade = fn (): mixed => $this->actingAs($student)->get("/assignments/{$assignment->id}")->inertiaProps('own.grade');
    expect($grade())->toBeNull();
    $this->get($file)->assertNotFound();
    $this->actingAs($this->teacher)->get($file)->assertOk();

    $this->post("/assignments/{$assignment->id}/releases")->assertRedirect('/back');
    Event::assertDispatched(fn (GradesReleased $event): bool => $event->studentIds === [$student->id] && ! $event->isChange);
    expect($grade())->toMatchArray(['finalPoints' => 18, 'feedback' => '<p>Good</p>', 'gradedBy' => $this->teacher->refresh()->given_name.' '.$this->teacher->father_name])
        ->and($grade()['files'][0]['name'])->toBe('marked.pdf');
    $this->get($file)->assertOk();

    // The gradebook can still hold the mark back.
    GradeEntry::query()->update(['is_withheld' => true, 'withheld_reason' => 'Fees']);
    expect($grade())->toBeNull();
    GradeEntry::query()->update(['is_withheld' => false]);

    // Without its link nobody knows whose file it is.
    $link = AssignmentFeedbackFile::query()->sole();
    AssignmentFeedbackFile::query()->delete();
    $this->get($file)->assertNotFound();
    AssignmentFeedbackFile::factory()->createOne(['file_id' => $feedback, 'grade_id' => $link->grade_id]);

    // Taking the file out deletes it.
    $this->actingAs($this->teacher)->put($path, ['version' => 1, 'points' => '19', 'feedback' => ''])->assertSessionHasNoErrors();
    expect(File::query()->count())->toBe(0);
    Event::assertDispatched(fn (GradesReleased $event): bool => $event->isChange);
});

it('releases at once when the assignment says so, and tells nobody when the grader wants that', function (): void {
    $student = named($this->course, 'Avin');
    $assignment = Coursework::assignment($this->course, ['grade_release_mode' => 'immediate']);
    $path = "/assignments/{$assignment->id}/submissions/{$student->id}";

    $this->put($path, ['version' => 0, 'points' => '', 'notify' => false]);
    expect(AssignmentGrade::query()->sole()->released_at)->toBeNull();

    $this->put($path, ['version' => 1, 'points' => '18', 'notify' => false]);
    expect(AssignmentGrade::query()->sole()->released_at)->not->toBeNull();
    Event::assertNotDispatched(GradesReleased::class);
});

it("never overwrites a colleague's grade unseen", function (): void {
    $student = named($this->course, 'Avin');
    $colleague = Campus::member($this->course, CourseRole::Assistant);
    $assignment = Coursework::assignment($this->course);
    $grade = Coursework::grade(Coursework::submission($assignment, $student), 12, ['graded_by' => $colleague->id, 'version' => 3]);
    $path = "/assignments/{$assignment->id}/submissions/{$student->id}";

    $error = $this->put($path, ['version' => 2, 'points' => '15'])->assertSessionHasErrors('version')->getSession()->get('errors')->first('version');
    expect($error)->toContain('12')->toContain($colleague->refresh()->given_name);

    $grade->update(['graded_by' => null, 'points' => null, 'final_points' => null]);
    $this->put($path, ['version' => 2, 'points' => '15'])->assertSessionHasErrors('version');
});

it('refuses points out of range and grades that are final', function (): void {
    $student = named($this->course, 'Avin');
    $assignment = Coursework::assignment($this->course);
    $path = "/assignments/{$assignment->id}/submissions/{$student->id}";

    foreach (['20.5', '-1', 'ten', '1.234'] as $points) {
        $this->put($path, ['version' => 0, 'points' => $points])->assertSessionHasErrors(['points' => __('assignments.points.range', ['max' => '20'])]);
    }

    GradeItem::query()->update(['locked_at' => now()]);
    $this->put($path, ['version' => 0, 'points' => '15'])->assertSessionHasErrors(['points' => __('assignments.points.locked')]);

    $feedbackOnly = Coursework::assignment($this->course, points: null);
    $this->put("/assignments/{$feedbackOnly->id}/submissions/{$student->id}", ['version' => 0, 'points' => '1'])->assertSessionHasErrors(['points' => __('assignments.points.ungraded')]);
    $this->put("/assignments/{$feedbackOnly->id}/submissions/{$student->id}", ['version' => 0, 'feedback' => '<p>Well done</p>'])->assertSessionHasNoErrors();
    $this->get("/assignments/{$feedbackOnly->id}/submissions/{$student->id}")->assertInertia(fn ($page) => $page->where('status', 'graded')->where('grade.points', null));
});

it('lets viewers look and assistants grade, and only for students of the course', function (): void {
    $student = named($this->course, 'Avin');
    $assignment = Coursework::assignment($this->course);
    $path = "/assignments/{$assignment->id}/submissions/";
    $viewer = Campus::member($this->course, CourseRole::Viewer);

    $this->get($path.$this->teacher->id)->assertNotFound();
    $this->put($path.$viewer->id, ['version' => 0, 'points' => '5'])->assertNotFound();
    $this->actingAs($viewer)->get($path.$student->id)->assertInertia(fn ($page) => $page->where('canGrade', false)->where('student.studentNumber', null));
    $this->put($path.$student->id, ['version' => 0, 'points' => '5'])->assertForbidden();
    $this->actingAs(Campus::member($this->course, CourseRole::Assistant))->put($path.$student->id, ['version' => 0, 'points' => '5'])->assertSessionHasNoErrors();
    $this->actingAs($student)->get($path.$student->id)->assertForbidden();
});
