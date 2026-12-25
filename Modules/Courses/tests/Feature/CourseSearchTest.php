<?php

declare(strict_types=1);

use Modules\Courses\Actions\RebuildCourseSearchText;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;

beforeEach(function (): void {
    $this->group = function (User $as, string $typed, string $key): array {
        $groups = $this->actingAs($as)->getJson('/search?'.http_build_query(['search' => $typed]), ['Accept-Language' => 'en'])->assertOk()->json();

        return collect($groups)->firstWhere('key', $key)['items'] ?? [];
    };
});

it('finds exactly the courses that a person may open', function (): void {
    $university = Campus::university();
    $science = OrgUnit::factory()->under($university)->createOne();
    $closed = OrgUnit::factory()->under($university)->createOne(['is_visible' => false]);
    $people = [
        'nobody' => User::factory()->createOne(),
        'admin' => User::factory()->staff(StaffRole::SiteAdmin)->createOne(),
        'dean' => User::factory()->staff(StaffRole::OrgManager, $science)->createOne(),
        'viewer' => User::factory()->staff(StaffRole::OrgViewer, $closed)->createOne(),
    ];

    foreach (CourseRole::cases() as $role) {
        $people[$role->value] = User::factory()->createOne();
    }

    $people['suspended'] = User::factory()->createOne();
    $people['past'] = User::factory()->createOne();
    $courses = [];

    foreach ([$science, $closed, $university] as $unit) {
        foreach ([['is_visible' => true], ['is_visible' => false], ['archived_at' => now()], ['deleted_at' => now()]] as $state) {
            $course = Campus::course(['title' => 'Databases', 'org_unit_id' => $unit->id, ...$state]);
            $courses[] = $course->id;

            foreach (CourseRole::cases() as $role) {
                CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $people[$role->value]->id, 'role' => $role]);
            }

            CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $people['suspended']->id, 'role' => CourseRole::Teacher, 'status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
            CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $people['past']->id, 'role' => CourseRole::Student, 'starts_at' => now()->subYear(), 'ends_at' => now()->subDay()]);
        }
    }

    foreach ($people as $name => $person) {
        $mayOpen = array_values(array_filter($courses, fn (int $id): bool => resolve(CourseAccess::class)->course($id, $person->id) !== null));
        $found = [];

        // A search shows five at most, so ask for each course by its code.
        foreach (Course::query()->findMany($courses) as $course) {
            $found = [...$found, ...array_column(($this->group)($person, "databases {$course->code}", 'courses'), 'href')];
        }

        expect($found)->toEqualCanonicalizing(array_map(fn (int $id): string => "/courses/{$id}", $mayOpen), $name);
    }
});

it('finds a course by code and by both titles in any spelling', function (string $typed): void {
    $term = AcademicTerm::factory()->createOne(['name' => ['en' => 'Autumn 2026']]);
    $course = Campus::course(['code' => 'CS-301', 'title' => 'بنکەی زانیاریێن ڕێکخستی', 'alt_title' => 'Danegeh û Şîrove', 'term_id' => $term->id]);
    $other = Campus::course(['code' => 'MA-101', 'title' => 'Algebra']);
    $student = Campus::member($course, CourseRole::Student);
    CourseMember::factory()->createOne(['course_id' => $other->id, 'user_id' => $student->id, 'role' => CourseRole::Student]);

    expect(($this->group)($student, $typed, 'courses'))->toBe([[
        'key' => "course-{$course->id}", 'label' => $course->title, 'icon' => 'courses', 'href' => "/courses/{$course->id}",
        'detail' => 'Autumn 2026 · '.Campus::university()->name['en'], 'hint' => 'CS-301',
    ]]);
})->with(['cs301', 'CS 301', 'cs-301', '٣٠١', 'ريكخستي', 'زانیاری بنکه', 'sirove']);

it('puts a matching code first and archived courses last', function (): void {
    $teacher = User::factory()->createOne();

    foreach ([['IT-1', 'Web', []], ['XX-1', 'Advanced web', []], ['YY-1', 'Cobweb', []], ['WEB-1', 'Old', ['archived_at' => now()]], ['WEB-2', 'Sites', []]] as [$code, $title, $state]) {
        $course = Campus::course(['code' => $code, 'title' => $title, ...$state]);
        CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $teacher->id, 'role' => CourseRole::Teacher]);
    }

    $found = ($this->group)($teacher, 'web', 'courses');

    expect(array_column($found, 'hint'))->toBe(['WEB-2', 'XX-1', 'IT-1', 'YY-1', 'WEB-1'])
        ->and($found[4]['detail'])->toEndWith('Archived');
});

it('lets teachers and assistants find the people in their current courses', function (CourseRole $role): void {
    $course = Campus::course(['title' => 'Databases']);
    $recent = Campus::course(['title' => 'Networks']);
    $old = Campus::course(['archived_at' => now()]);
    $me = Campus::member($course, $role, ['last_accessed_at' => now()->subWeek()]);
    CourseMember::factory()->createOne(['course_id' => $recent->id, 'user_id' => $me->id, 'role' => $role, 'last_accessed_at' => now()]);
    CourseMember::factory()->createOne(['course_id' => $old->id, 'user_id' => $me->id, 'role' => $role]);
    $zana = User::factory()->createOne(['username' => 'zana.ali', 'given_name' => 'Zana', 'father_name' => 'Ali', 'student_number' => '21034']);

    foreach ([$course, $recent] as $shared) {
        CourseMember::factory()->createOne(['course_id' => $shared->id, 'user_id' => $zana->id, 'role' => CourseRole::Student]);
    }

    foreach ([$old, Campus::course()] as $elsewhere) {
        CourseMember::factory()->createOne(['course_id' => $elsewhere->id, 'user_id' => User::factory()->createOne(['given_name' => 'Zana'])->id, 'role' => CourseRole::Student]);
    }

    $found = ($this->group)($me, 'zana', 'people');

    expect($found)->toBe([[
        'key' => "person-{$zana->id}", 'label' => 'Zana Ali', 'icon' => 'users',
        'href' => "/courses/{$recent->id}/members?search=zana.ali", 'detail' => 'Networks', 'hint' => '21034',
    ]]);
    expect($this->get($found[0]['href'])->inertiaProps('members'))->toHaveCount(1);
})->with([CourseRole::Teacher, CourseRole::Assistant]);

it('shows students no people, not even from their own course', function (CourseRole $role): void {
    $course = Campus::course();
    $me = Campus::member($course, $role);
    CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => User::factory()->createOne(['given_name' => 'Zana'])->id, 'role' => CourseRole::Student]);

    expect(($this->group)($me, 'zana', 'people'))->toBe([]);
})->with([CourseRole::Student, CourseRole::Viewer]);

it('leads staff to the account when they also teach the person', function (): void {
    $course = Campus::course();
    $admin = User::factory()->staff(StaffRole::SiteAdmin)->createOne();
    CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $admin->id, 'role' => CourseRole::Teacher]);
    $zana = User::factory()->createOne(['given_name' => 'Zana']);
    CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $zana->id, 'role' => CourseRole::Student]);

    expect(array_column(($this->group)($admin, 'zana', 'people'), 'href'))->toBe(["/admin/users/{$zana->id}"]);
});

it('costs the same few queries whatever it finds', function (): void {
    $course = Campus::course(['title' => 'Databases']);
    $teacher = Campus::member($course, CourseRole::Teacher);

    foreach (range(1, 8) as $ignored) {
        $extra = Campus::course(['title' => 'Databases']);
        CourseMember::factory()->createOne(['course_id' => $extra->id, 'user_id' => $teacher->id, 'role' => CourseRole::Teacher]);
        CourseMember::factory()->createOne(['course_id' => $extra->id, 'user_id' => User::factory()->createOne(['given_name' => 'Data'])->id, 'role' => CourseRole::Student]);
    }

    $this->actingAs($teacher)->getJson('/search?search=data');
    $this->expectsDatabaseQueryCount(4);

    $this->getJson('/search?search=data')->assertJsonCount(5, '0.items')->assertJsonCount(5, '1.items');
});

it('writes the search text again when the rules changed', function (): void {
    $course = Campus::course(['code' => 'CS-7', 'title' => 'ڕێزمان', 'search_text' => '']);

    resolve(RebuildCourseSearchText::class)->handle();

    expect($course->refresh()->search_text)->toBe('cs-7 ریزمان cs7');
});
