<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Grades\Actions\RecomputeCourse;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeEntry;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Marks;

beforeEach(function (): void {
    $this->course = Campus::course(['title' => 'Databases']);
    $this->root = Marks::root($this->course);
    $this->quiz = Marks::column($this->root, 'Quiz', 10, ['release_state' => ReleaseState::Released]);
    $this->exam = Marks::column($this->root, 'Secret exam', 60, ['release_state' => ReleaseState::Hidden]);
    $this->student = Marks::student($this->course, [[$this->quiz, ['manual_points' => 9, 'feedback' => 'Well done.']], [$this->exam, 12]]);
    $this->url = "/courses/{$this->course->id}/grades";
    $this->actingAs(User::query()->findOrFail($this->student));
});

function calculate(Course $course): void
{
    resolve(RecomputeCourse::class)->handle($course->id);
}

it('shows students only what is released', function (): void {
    calculate($this->course);
    $this->get($this->url)->assertOk();

    // Course, gradebook, categories, columns, activities, scheme and bands, marks, totals.
    $this->expectsDatabaseQueryCount(9);
    $response = $this->get($this->url)->assertInertia(fn ($page) => $page->component('Grades::MyCourse')
        ->has('course')
        ->where('report.running', '90')->where('report.final', null)->where('report.official', null)->where('report.letter', null)->where('report.isPass', null)
        ->where('report.counted', 1)->where('report.total', 2)
        ->has('report.sections', 1)->has('report.sections.0.items', 1)
        ->where('report.sections.0.items.0.points', '9')->where('report.sections.0.items.0.feedback', 'Well done.')->where('report.sections.0.items.0.isShown', true));

    expect($response->getContent())->not->toContain('Secret exam');
});

it('gives the letter only when every mark is in', function (): void {
    $this->exam->update(['release_state' => ReleaseState::Released]);
    GradeEntry::query()->inColumns([$this->exam->id])->delete();
    calculate($this->course);
    $this->get($this->url)->assertInertia(fn ($page) => $page->where('report.running', '90')->where('report.final', '12.86')->where('report.letter', null));

    GradeEntry::factory()->createOne(['grade_item_id' => $this->exam->id, 'user_id' => $this->student, 'manual_points' => 54]);
    calculate($this->course);
    $this->get($this->url)->assertInertia(fn ($page) => $page->where('report.final', '90')->where('report.official', '90')->where('report.letter', 'Excellent')->where('report.isPass', true)
        ->where('report.sections.0.items.1.contribution', '77.14'));
});

it('explains an excluded mark only when the teacher wants that', function (bool $isVisible, ?string $reason): void {
    GradeEntry::query()->inColumns([$this->quiz->id])->update(['is_excluded' => true, 'excluded_reason' => 'Medical report', 'exclusion_reason_visible' => $isVisible]);
    calculate($this->course);

    $this->get($this->url)->assertInertia(fn ($page) => $page->where('report.sections.0.items.0.flags', ['excluded'])->where('report.sections.0.items.0.reason', $reason)->where('report.running', null));
})->with([[true, 'Medical report'], [false, null]]);

it('leaves a withheld mark out as if it were not released', function (): void {
    GradeEntry::query()->inColumns([$this->quiz->id])->update(['is_withheld' => true, 'withheld_reason' => 'Under investigation']);
    calculate($this->course);

    $response = $this->get($this->url)->assertInertia(fn ($page) => $page->where('report.sections', [])->where('report.running', null));
    expect($response->getContent())->not->toContain('investigation');
});

it('shows a mark that the activity has not released as not graded', function (): void {
    $activity = ContentItem::factory()->in(Campus::section($this->course))->createOne(['title' => 'Essay']);
    $essay = Marks::column($this->root, 'unused', 10, ['content_item_id' => $activity->id, 'name' => null, 'release_state' => ReleaseState::Released]);
    GradeEntry::factory()->createOne(['grade_item_id' => $essay->id, 'user_id' => $this->student, 'activity_points' => 3, 'activity_status' => 'provisional']);
    calculate($this->course);

    $this->get($this->url)->assertInertia(fn ($page) => $page->where('report.sections.0.items.1.title', 'Essay')->where('report.sections.0.items.1.points', null)->where('report.sections.0.items.1.flags', []));
});

it('shows categories inside categories and no empty ones', function (): void {
    $work = Marks::category($this->root, 'Coursework');
    $labs = Marks::category($work, 'Labs');
    Marks::category($this->root, 'Nothing here');
    Marks::column($labs, 'Lab 1', 10, ['release_state' => ReleaseState::Released]);
    calculate($this->course);

    $sections = $this->get($this->url)->inertiaProps('report.sections');
    expect(array_map(fn (array $section): array => [$section['title'], $section['depth'], $section['share'], count($section['items'])], $sections))->toBe([
        [null, 1, null, 1], ['Coursework', 1, '12.5', 0], ['Labs', 2, '12.5', 1],
    ]);
});

it('has nothing to show before the course has a gradebook', function (): void {
    $course = Campus::course();
    $this->actingAs(Campus::member($course, CourseRole::Student))->get("/courses/{$course->id}/grades")->assertInertia(fn ($page) => $page->where('report', null));

    expect(Gradebook::query()->find($course->id))->toBeNull();
});

it('lists the grades of all courses', function (): void {
    calculate($this->course);
    $new = Campus::course(['title' => 'Networks', 'starts_at' => now()->addYear()]);
    $taught = Campus::course(['title' => 'Mathematics', 'archived_at' => now(), 'is_visible' => false]);

    foreach ([[$new, 'student', []], [$taught, 'teacher', []], [Campus::course(['is_visible' => false]), 'student', []], [Campus::course(), 'student', ['ends_at' => now()->subDay()]], [Campus::course(), 'student', ['starts_at' => now()->addDay()]]] as [$course, $role, $membership]) {
        CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $this->student, 'role' => $role, ...$membership]);
    }

    $this->get('/grades')->assertInertia(fn ($page) => $page->component('Grades::MyGrades')
        ->where('pages', ['page' => 1, 'perPage' => 30, 'total' => 3])
        ->where('courses', fn (Collection $courses): bool => $courses->map(fn (array $course): array => [$course['title'], $course['running'], $course['counted'], $course['total'], $course['isStudent'], $course['isArchived']])->all() === [
            ['Networks', null, 0, 0, true, false],
            ['Databases', '90', 1, 2, true, false],
            ['Mathematics', null, 0, 0, false, true],
        ]));

    $this->expectsDatabaseQueryCount(2);
    $this->get('/grades?page=2')->assertInertia(fn ($page) => $page->has('courses', 0));
});

it('is only for people who are signed in', function (): void {
    auth()->logout();
    $this->get('/grades')->assertRedirect('/login');
    $this->get($this->url)->assertRedirect('/login');
});
