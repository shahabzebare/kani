<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseSection;
use Modules\Users\Contracts\KeepsOrgUnitsActive;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;

beforeEach(function (): void {
    $this->withCookie('kani_locale', 'en');
    $this->university = OrgUnit::factory()->createOne();
    $this->science = OrgUnit::factory()->under($this->university)->createOne(['name' => ['en' => 'Science']]);
    $this->arts = OrgUnit::factory()->under($this->university)->createOne();
    $this->registrar = User::factory()->staff(StaffRole::Registrar)->createOne();
    $this->dean = User::factory()->staff(StaffRole::OrgManager, $this->science)->createOne();
    $this->term = AcademicTerm::factory()->createOne();
    $this->settings = [
        'title' => 'Databases', 'altTitle' => null, 'code' => 'CS-301', 'orgUnitId' => $this->science->id, 'termId' => $this->term->id,
        'summary' => null, 'startsOn' => '2026-10-04', 'endsOn' => '2027-01-21', 'isVisible' => true, 'showWeekDates' => true, 'hiddenSections' => 'collapsed',
    ];
    $this->actingAs($this->registrar);
});

it('creates a course with its sections and teachers', function (): void {
    $teacher = User::factory()->createOne();

    $this->get('/courses/create')->assertInertia(fn ($page) => $page->component('Courses::CourseCreate')->has('units', 3)->has('terms', 1));
    $this->post('/courses', ['settings' => $this->settings, 'teacherIds' => [$teacher->id]])->assertSessionHasNoErrors();

    $course = Course::query()->sole();
    expect($course->starts_at->toDateTimeString())->toBe('2026-10-03 21:00:00')
        ->and($course->ends_at?->toDateTimeString())->toBe('2027-01-21 20:59:59')
        ->and(CourseSection::query()->ofCourse($course->id)->count())->toBe(17)
        ->and(CourseMember::query()->sole()->only('user_id', 'role'))->toBe(['user_id' => $teacher->id, 'role' => CourseRole::Teacher]);
});

it('finds teachers for a new course', function (): void {
    $teacher = User::factory()->createOne(['username' => 'zilan']);

    $this->getJson('/courses/teachers?search=zilan')->assertJsonCount(1)->assertJsonPath('0.id', $teacher->id)->assertJsonPath('0.isMember', false);
    $this->actingAs($teacher)->getJson('/courses/teachers?search=zilan')->assertForbidden();
});

it('uses fewer sections without a term, or the number asked for', function (): void {
    $this->post('/courses', ['settings' => [...$this->settings, 'termId' => null, 'endsOn' => null]]);
    $this->post('/courses', ['settings' => [...$this->settings, 'code' => 'CS-302'], 'sectionCount' => 0]);

    expect(CourseSection::query()->count())->toBe(5 + 1);
});

it('says what is wrong with a new course', function (array $change, string $field): void {
    Campus::course(['code' => 'cs-100']);

    $this->post('/courses', ['settings' => [...$this->settings, ...$change]])->assertSessionHasErrors("settings.{$field}");
})->with([
    'no title' => [['title' => ''], 'title'],
    'used code' => [['code' => 'CS-100'], 'code'],
    'ends before it starts' => [['endsOn' => '2026-01-01'], 'endsOn'],
]);

it('lets a dean create courses only in the own unit', function (): void {
    $this->actingAs($this->dean)->post('/courses', ['settings' => [...$this->settings, 'orgUnitId' => $this->arts->id]])->assertForbidden();
    $this->post('/courses', ['settings' => $this->settings])->assertRedirect();
    $this->actingAs(User::factory()->createOne())->get('/courses/create')->assertForbidden();
});

it('changes the settings of a course', function (): void {
    $course = Campus::course(['org_unit_id' => $this->science->id, 'code' => 'CS-301', 'ends_at' => now()->addMonth()]);

    $this->actingAs($this->dean)->get("/courses/{$course->id}/settings")->assertInertia(fn ($page) => $page
        ->component('Courses::CourseSettings')
        ->where('settings.code', 'CS-301')
        ->where('canPlace', true)
        ->where('canArchive', true));

    $this->put("/courses/{$course->id}", [...$this->settings, 'orgUnitId' => $this->arts->id])->assertForbidden();
    $this->put("/courses/{$course->id}", [...$this->settings, 'endsOn' => null])->assertRedirect("/courses/{$course->id}");

    expect($course->refresh()->only('title', 'term_id', 'ends_at'))->toBe(['title' => 'Databases', 'term_id' => $this->term->id, 'ends_at' => null]);
});

it('keeps code, unit and term as they are for a teacher', function (): void {
    $course = Campus::course(['org_unit_id' => $this->science->id, 'code' => 'CS-9']);
    $this->actingAs(Campus::member($course, CourseRole::Teacher));

    $this->get("/courses/{$course->id}/settings")->assertInertia(fn ($page) => $page->where('canPlace', false)->has('units', 1)->where('settings.endsOn', null));
    $this->put("/courses/{$course->id}", $this->settings)->assertRedirect();

    expect($course->refresh()->only('title', 'code', 'term_id'))->toBe(['title' => 'Databases', 'code' => 'CS-9', 'term_id' => null]);
    $this->delete("/courses/{$course->id}")->assertForbidden();
});

it('archives, deletes and restores a course', function (): void {
    $course = Campus::course(['org_unit_id' => $this->science->id]);
    $this->actingAs($this->dean);

    $this->put("/courses/{$course->id}/archived", ['archived' => true])->assertRedirect("/courses/{$course->id}");
    expect($course->refresh()->archived_at)->not->toBeNull();
    $this->put("/courses/{$course->id}/archived", ['archived' => false]);
    expect($course->refresh()->archived_at)->toBeNull();

    $this->delete("/courses/{$course->id}")->assertRedirect('/admin/courses');
    $this->get("/courses/{$course->id}")->assertNotFound();
    expect($this->get('/admin/courses?status=deleted')->inertiaProps('courses'))->toHaveCount(1);

    $this->post("/courses/{$course->id}/restore")->assertRedirect("/courses/{$course->id}");
    $this->get("/courses/{$course->id}")->assertOk();
});

it('lists the courses in reach, with filters', function (): void {
    $databases = Campus::course(['org_unit_id' => $this->science->id, 'title' => 'Databases', 'term_id' => $this->term->id]);
    Campus::course(['org_unit_id' => $this->arts->id, 'title' => 'Poetry']);
    Campus::course(['org_unit_id' => $this->science->id, 'title' => 'Old', 'archived_at' => now()]);
    Campus::course(['org_unit_id' => $this->science->id, 'title' => 'Draft', 'is_visible' => false]);
    $list = fn (string $query): array => array_column($this->get("/admin/courses{$query}")->inertiaProps('courses'), 'title');

    expect($list(''))->toBe(['Draft', 'Poetry', 'Databases'])
        ->and($list('?status=archived'))->toBe(['Old'])
        ->and($list('?status=hidden'))->toBe(['Draft'])
        ->and($list("?unit={$this->arts->id}"))->toBe(['Poetry'])
        ->and($list("?term={$this->term->id}"))->toBe(['Databases'])
        ->and($list("?search={$databases->code}"))->toBe(['Databases']);

    $this->actingAs($this->dean);
    expect($list(''))->toBe(['Draft', 'Databases']);
    $this->get('/admin/courses')->assertInertia(fn ($page) => $page
        ->component('Courses::AllCourses')
        ->where('courses.1.term', 'Autumn 2026')
        ->where('courses.1.orgUnit', 'Science')
        ->where('canCreate', true));

    $this->actingAs(User::factory()->createOne())->get('/admin/courses')->assertForbidden();
});

it('lists all courses with few queries', function (): void {
    foreach (range(1, 10) as $_) {
        Campus::member(Campus::course(['org_unit_id' => $this->science->id, 'term_id' => $this->term->id]), CourseRole::Teacher);
    }

    $this->get('/admin/courses')->assertOk();

    // Count, courses, their terms, teachers, names, and the terms to filter by.
    $this->expectsDatabaseQueryCount(6);
    $this->get('/admin/courses')->assertOk();
});

it('manages terms', function (): void {
    $form = ['name' => ['en' => 'Spring 2027', 'ar' => ''], 'startsOn' => '2027-02-07', 'endsOn' => '2027-06-10'];

    $this->post('/admin/terms', $form)->assertSessionHasNoErrors();
    $spring = AcademicTerm::query()->latest('id')->firstOrFail();
    $this->put("/admin/terms/{$spring->id}", [...$form, 'name' => ['en' => 'Spring', 'kmr' => 'Bihar']]);
    Campus::course(['term_id' => $spring->id]);

    $this->get('/admin/terms')->assertInertia(fn ($page) => $page
        ->component('Courses::Terms')
        ->where('terms.0.name', 'Spring')
        ->where('terms.0.names', ['en' => 'Spring', 'kmr' => 'Bihar'])
        ->where('terms.0.courseCount', 1));

    $this->delete("/admin/terms/{$spring->id}")->assertSessionHasErrors('term');
    $this->delete("/admin/terms/{$this->term->id}")->assertRedirect('/admin/terms');
    expect(AcademicTerm::query()->count())->toBe(1);

    $this->post('/admin/terms', [...$form, 'name' => ['ar' => 'x']])->assertSessionHasErrors('name.en');
    $this->actingAs($this->dean)->get('/admin/terms')->assertForbidden();
});

it('shows staff their menu', function (User $user, array $keys): void {
    $items = array_column($this->actingAs($user)->get('/courses')->inertiaProps('navigation.sections.0.items'), 'key');

    // Other modules add to the same menu.
    expect(array_values(array_filter($items, fn (string $key): bool => str_starts_with($key, 'courses.'))))->toBe($keys);
})->with([
    'registrar' => [fn () => $this->registrar, ['courses.all', 'courses.terms']],
    'dean' => [fn () => $this->dean, ['courses.all']],
]);

it('keeps a unit active while it has courses', function (): void {
    $reason = fn (): ?string => array_first(array_filter(array_map(
        fn (KeepsOrgUnitsActive $keeper): ?string => $keeper->reasonToKeep($this->arts->id),
        iterator_to_array(app()->tagged(KeepsOrgUnitsActive::class)),
    )));
    app()->setLocale('en');

    expect($reason())->toBeNull();
    Campus::course(['org_unit_id' => $this->arts->id]);
    expect($reason())->toBe('Archive or move its active course first.');
    Campus::course(['org_unit_id' => $this->arts->id]);
    expect($reason())->toBe('Archive or move its 2 active courses first.');
});
