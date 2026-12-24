<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\ContentLink;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Models\User;
use Tests\Support\Campus;

beforeEach(function (): void {
    $this->course = Campus::course(['title' => 'Databases', 'show_week_dates' => true, 'starts_at' => '2026-10-03 21:00:00+00']);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->week = Campus::section($this->course, ['title' => 'Joins']);
    $this->hiddenWeek = Campus::section($this->course, ['summary' => '<p>Secret</p>', 'is_visible' => false]);
    ContentItem::factory()->in($this->week)->createOne(['title' => 'Notes', 'description' => '<p>Read me</p>', 'show_description' => true]);
    ContentItem::factory()->in($this->week)->createOne(['title' => 'Draft', 'is_visible' => false]);
    ContentItem::factory()->in($this->hiddenWeek)->createOne(['title' => 'Exam']);
});

function titles(mixed $sections): array
{
    return array_map(fn (array $section): array => array_column($section['items'], 'title'), $sections);
}

it('shows a student what is visible', function (): void {
    $response = $this->actingAs($this->student)->get("/courses/{$this->course->id}?mode=edit");

    $response->assertInertia(fn ($page) => $page
        ->component('Courses::Course')
        ->where('course.title', 'Databases')
        ->where('mode', 'view')
        ->where('canEdit', false)
        ->where('startsOn', '2026-10-04')
        ->where('people.teachers', [$this->teacher->given_name.' '.$this->teacher->father_name])
        ->where('people.students', 1)
        ->where('sections.1.items.0.description', '<p>Read me</p>')
        ->where('sections.2.isVisible', false)
        ->where('sections.2.summary', null)
        ->where('types.0.description', ''));

    expect(titles($response->inertiaProps('sections')))->toBe([[], ['Notes'], []])
        // Other modules add their own tabs between these.
        ->and(array_values(array_intersect(array_column($response->inertiaProps('course.tabs'), 'key'), ['course', 'members', 'settings'])))->toBe(['course', 'members']);
});

it('leaves hidden sections out when the teacher chose that', function (): void {
    $this->course->update(['hidden_sections' => 'invisible']);

    expect(titles($this->actingAs($this->student)->get("/courses/{$this->course->id}")->inertiaProps('sections')))->toBe([[], ['Notes']]);
});

it('shows a teacher everything, and the student view on request', function (): void {
    $this->actingAs($this->teacher);
    $edit = $this->get("/courses/{$this->course->id}?mode=edit");
    $student = $this->get("/courses/{$this->course->id}?mode=student");

    expect(titles($edit->inertiaProps('sections')))->toBe([[], ['Notes', 'Draft'], ['Exam']])
        ->and($edit->inertiaProps('mode'))->toBe('edit')
        ->and($edit->inertiaProps('types.0.description'))->not->toBe('')
        // Other modules add their own tabs between these.
        ->and(array_values(array_intersect(array_column($edit->inertiaProps('course.tabs'), 'key'), ['course', 'members', 'settings'])))->toBe(['course', 'members', 'settings'])
        ->and(titles($student->inertiaProps('sections')))->toBe([[], ['Notes'], []]);
});

it('answers from the cache with few queries, however long the course is', function (): void {
    foreach (range(1, 30) as $number) {
        $item = ContentItem::factory()->in($this->week)->createOne(['type' => 'link', 'title' => "Link {$number}"]);
        ContentLink::factory()->createOne(['id' => $item->id, 'url' => 'https://www.example.org/a']);
    }

    $this->actingAs($this->student)->get("/courses/{$this->course->id}")
        ->assertInertia(fn ($page) => $page->where('sections.1.items.30.facts.host', 'example.org'));

    // The course with the membership, the teacher's name, and the announcements at the top.
    $this->expectsDatabaseQueryCount(3);
    $this->get("/courses/{$this->course->id}")->assertOk();
});

it('remembers when a member was here, but does not write on every visit', function (): void {
    $visited = fn (): ?string => CourseMember::query()->where('user_id', $this->student->id)->sole()->last_accessed_at?->toDateTimeString();
    $this->actingAs($this->student);

    $this->get("/courses/{$this->course->id}");
    $first = $visited();
    expect($first)->toBe(now()->toDateTimeString());

    $this->travel(4)->minutes();
    $this->get("/courses/{$this->course->id}");
    expect($visited())->toBe($first);

    $this->travel(2)->minutes();
    $this->get("/courses/{$this->course->id}");
    expect($visited())->toBe(now()->toDateTimeString());
});

it('says nothing about a course to outsiders', function (): void {
    $this->actingAs(User::factory()->createOne())->get("/courses/{$this->course->id}")->assertNotFound();
});

it('lists my courses, the last opened first', function (): void {
    $older = Campus::course(['code' => 'MATH-1', 'title' => 'Algebra']);
    CourseMember::factory()->createOne(['course_id' => $older->id, 'user_id' => $this->student->id, 'last_accessed_at' => now()]);
    $hidden = Campus::course(['is_visible' => false]);
    CourseMember::factory()->createOne(['course_id' => $hidden->id, 'user_id' => $this->student->id]);
    Campus::course();
    $this->actingAs($this->student);

    $this->get('/courses')->assertOk();

    // Count, courses, teachers and their names.

    $this->expectsDatabaseQueryCount(4);
    $this->get('/courses')->assertInertia(fn ($page) => $page
        ->component('Courses::MyCourses')
        ->has('courses', 2)
        ->where('courses.0.code', 'MATH-1')
        ->where('courses.1.role', 'student')
        ->has('courses.1.teachers', 1)
        ->where('pages.total', 2));
});

it('finds one of my courses by code or title', function (): void {
    $this->actingAs($this->student);

    expect($this->get('/courses?search=datab')->inertiaProps('courses'))->toHaveCount(1)
        ->and($this->get('/courses?search=100%25')->inertiaProps('courses'))->toBe([])
        ->and(Course::query()->count())->toBe(1);
});

it('puts courses in the menu', function (): void {
    $this->get('/')->assertInertia(fn ($page) => $page->where('navigation.primary', []));
    $this->actingAs($this->student)->get('/courses')->assertInertia(fn ($page) => $page
        ->where('navigation.primary.0.key', 'courses')
        ->where('navigation.sections', []));
});
