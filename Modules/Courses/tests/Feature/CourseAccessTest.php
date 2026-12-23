<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;

it('gives each course role its own abilities', function (CourseRole $role, array $can, array $cannot): void {
    $course = Campus::course();
    $access = resolve(CourseAccess::class)->course($course->id, Campus::member($course, $role)->id);

    foreach ($can as $ability) {
        expect($access?->can($ability))->toBeTrue($ability->name);
    }

    foreach ($cannot as $ability) {
        expect($access?->can($ability))->toBeFalse($ability->name);
    }

    expect($access?->role)->toBe($role);
})->with([
    [CourseRole::Teacher, [Ability::EditCourseContent, Ability::EditGradebook], [Ability::SubmitAssignments, Ability::ArchiveCourses]],
    [CourseRole::Assistant, [Ability::GradeAssignments, Ability::ViewHiddenCourses], [Ability::EditCourseContent, Ability::EditGradebook]],
    [CourseRole::Student, [Ability::SubmitAssignments, Ability::ViewOwnGrades], [Ability::ViewHiddenCourses, Ability::ViewMemberIdentity]],
    [CourseRole::Viewer, [Ability::ViewSubmissions], [Ability::GradeAssignments, Ability::SubmitAssignments]],
]);

it('keeps out everyone who does not belong in the course', function (): void {
    $course = Campus::course();
    $access = resolve(CourseAccess::class);

    expect($access->course($course->id, User::factory()->createOne()->id))->toBeNull()
        ->and($access->course(999, User::factory()->createOne()->id))->toBeNull()
        ->and($access->course($course->id, Campus::member($course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff'])->id))->toBeNull()
        ->and($access->course($course->id, Campus::member($course, CourseRole::Student, ['ends_at' => now()])->id))->toBeNull()
        ->and($access->course($course->id, Campus::member($course, CourseRole::Student, ['starts_at' => now()->addDay()])->id))->toBeNull()
        ->and($access->course($course->id, Campus::member($course, CourseRole::Student, ['starts_at' => now()->subDay(), 'ends_at' => now()->addDay()])->id))->not->toBeNull();
});

it('shows a hidden course only to those who may see it', function (array $attributes): void {
    $course = Campus::course($attributes);
    $access = resolve(CourseAccess::class);

    expect($access->course($course->id, Campus::member($course, CourseRole::Student)->id))->toBeNull()
        ->and($access->course($course->id, Campus::member($course, CourseRole::Teacher)->id)?->isVisible)->toBeFalse();
})->with([
    'hidden course' => [['is_visible' => false]],
    'hidden unit' => fn (): array => ['org_unit_id' => OrgUnit::factory()->createOne(['is_visible' => false])->id],
]);

it('lets staff in where their role reaches', function (): void {
    $university = OrgUnit::factory()->createOne();
    $science = OrgUnit::factory()->under($university)->createOne();
    $arts = OrgUnit::factory()->under($university)->createOne();
    $dean = User::factory()->staff(StaffRole::OrgManager, $science)->createOne();
    $access = resolve(CourseAccess::class);

    $found = $access->course(Campus::course(['org_unit_id' => $science->id])->id, $dean->id);

    expect($found?->role)->toBeNull()
        ->and($found?->can(Ability::EditCourseSettings))->toBeTrue()
        ->and($access->course(Campus::course(['org_unit_id' => $arts->id])->id, $dean->id))->toBeNull();
});

it('lets nobody change an archived course', function (): void {
    $course = Campus::course(['archived_at' => now()]);
    $found = resolve(CourseAccess::class)->course($course->id, Campus::member($course, CourseRole::Teacher)->id);

    expect($found?->isArchived)->toBeTrue()
        ->and($found?->can(Ability::ViewGradebook))->toBeTrue()
        ->and($found?->can(Ability::EditCourseContent))->toBeFalse();

    $found?->authorize(Ability::EditCourseContent);
})->throws(AuthorizationException::class);

it('hides items and hidden sections from students', function (): void {
    $course = Campus::course();
    $hiddenSection = Campus::section($course, ['is_visible' => false]);
    $section = Campus::section($course);
    $student = Campus::member($course, CourseRole::Student)->id;
    $teacher = Campus::member($course, CourseRole::Teacher)->id;
    $access = resolve(CourseAccess::class);

    $shown = ContentItem::factory()->in($section)->createOne();
    $hidden = ContentItem::factory()->in($section)->createOne(['is_visible' => false]);
    $inHidden = ContentItem::factory()->in($hiddenSection)->createOne();

    expect($access->item($shown->id, $student)?->item->title)->toBe($shown->title)
        ->and($access->item($hidden->id, $student))->toBeNull()
        ->and($access->item($inHidden->id, $student))->toBeNull()
        ->and($access->item($inHidden->id, $teacher)?->course->courseId)->toBe($course->id)
        ->and($access->item($shown->id, User::factory()->createOne()->id))->toBeNull()
        ->and($access->item(999, $teacher))->toBeNull()
        ->and($access->section($section->id, $teacher)?->courseId)->toBe($course->id)
        ->and($access->section(999, $teacher))->toBeNull();
});

it('lists the members who take part now', function (): void {
    $course = Campus::course();
    $student = Campus::member($course, CourseRole::Student);
    Campus::member($course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
    Campus::member($course, CourseRole::Teacher);

    expect(resolve(CourseMembers::class)->activeIds($course->id, CourseRole::Student))->toBe([$student->id])
        ->and(CourseSection::query()->ofCourse($course->id)->sole()->isGeneral())->toBeTrue();
});
