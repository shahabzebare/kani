<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Courses\Contracts\SyncsCourses;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedMember;
use Modules\Courses\Data\SyncedTerm;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;
use Modules\Courses\Models\CourseSection;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;

/**
 * @return list<string>
 */
function did(SyncResult $result): array
{
    return array_map(fn (SyncChange $change): string => $change->action->value, $result->changes);
}

/**
 * @return list<string>
 */
function met(SyncResult $result): array
{
    return array_map(fn (SyncProblem $problem): string => $problem->code->value, $result->problems);
}

beforeEach(function (): void {
    $this->sync = resolve(SyncsCourses::class);
    $this->unit = OrgUnit::factory()->under(Campus::university(), OrgUnitType::College)->createOne(['sis_code' => 'CS']);
    $this->sync->saveTerms([new SyncedTerm('T1', ['en' => 'First term'], '2026-10-04', '2027-01-21')]);
    $this->term = AcademicTerm::query()->sole();
    $this->programming = new SyncedCourse('CS101', 'T1', 'CS', 'Programming', 'البرمجة');
});

it('saves terms once and follows their changes', function (): void {
    $moved = new SyncedTerm('T1', ['ar' => 'الفصل الأول'], '2026-10-04', '2027-02-01');
    $result = $this->sync->saveTerms([$moved]);

    expect(did($result))->toBe(['updated'])
        ->and($result->changes[0]->before)->toEqual(['name' => ['en' => 'First term'], 'ends_on' => '2027-01-21'])
        ->and($this->term->refresh()->name)->toEqual(['en' => 'First term', 'ar' => 'الفصل الأول'])
        ->and($this->sync->saveTerms([$moved]))->toEqual(new SyncResult);
});

it('recognises a term of staff by its dates', function (): void {
    AcademicTerm::query()->update(['sis_code' => null]);

    expect(did($this->sync->saveTerms([new SyncedTerm('X', ['en' => 'First term'], '2026-10-04', '2027-01-21')])))->toBe(['adopted'])
        ->and($this->term->refresh()->sis_code)->toBe('X');
});

it('refuses terms without a name or real dates', function (array $names, string $from, string $to): void {
    expect(met($this->sync->saveTerms([new SyncedTerm('T2', $names, $from, $to)])))->toBe(['record_invalid']);
})->with([
    [[], '2026-10-04', '2027-01-21'],
    [['en' => 'A'], '2026-13-04', '2027-01-21'],
    [['en' => 'A'], '04/10/2026', '2027-01-21'],
    [['en' => 'A'], '2027-10-04', '2027-01-21'],
]);

it('creates a hidden course with its sections, once', function (): void {
    $result = $this->sync->saveCourses([$this->programming], true);
    $course = Course::query()->sole();

    expect(did($result))->toBe(['created'])
        ->and($course->is_visible)->toBeFalse()
        ->and($course->org_unit_id)->toBe($this->unit->id)
        ->and($course->starts_at->setTimezone('Asia/Baghdad')->toDateTimeString())->toBe('2026-10-04 00:00:00')
        ->and(CourseSection::query()->where('course_id', $course->id)->count())->toBe(17)
        ->and($this->sync->saveCourses([$this->programming], true))->toEqual(new SyncResult)
        ->and($this->sync->courseIds('T1'))->toBe(['CS101' => $course->id])
        ->and($this->sync->missingCourses('T1', ['CS101']))->toBe([])
        ->and(met(new SyncResult(problems: $this->sync->missingCourses('T1', []))))->toBe(['course_missing']);
});

it('changes a title only when that is wanted', function (): void {
    $this->sync->saveCourses([$this->programming], true);
    $renamed = new SyncedCourse('CS101', 'T1', 'CS', 'Programming 1');

    expect($this->sync->saveCourses([$renamed], false)->changes)->toBe([])
        ->and($this->sync->saveCourses([$renamed], true)->changes[0]->after)->toBe(['title' => 'Programming 1'])
        ->and(Course::query()->sole()->alt_title)->toBe('البرمجة');
});

it('takes over a course that staff made with the same code', function (): void {
    $course = Campus::course(['code' => 'cs101']);

    expect(did($this->sync->saveCourses([$this->programming], false)))->toBe(['adopted'])
        ->and($course->refresh()->sis_code)->toBe('CS101')
        ->and($course->code)->toBe('cs101')
        ->and($course->term_id)->toBe($this->term->id)
        ->and($course->is_visible)->toBeTrue();
});

it('reports courses it can not save', function (): void {
    $other = AcademicTerm::factory()->createOne();
    Campus::course(['code' => 'OLD', 'term_id' => $other->id]);
    $this->sync->saveCourses([$this->programming], true);
    Course::query()->where('code', 'CS101')->update(['deleted_at' => now()]);

    $result = $this->sync->saveCourses([
        $this->programming,
        new SyncedCourse('OLD', 'T1', 'CS', 'Old'),
        new SyncedCourse('A', 'T1', 'CS', ' '),
        new SyncedCourse('B', 'T9', 'CS', 'B'),
        new SyncedCourse('C', 'T1', 'LAW', 'C'),
    ], true);

    expect(met($result))->toBe(['course_deleted', 'course_code_taken', 'record_invalid', 'term_missing', 'unit_unknown'])
        ->and($result->changes)->toBe([]);
});

it('leaves archived courses alone', function (): void {
    $this->sync->saveCourses([$this->programming], true);
    Course::query()->update(['archived_at' => now()]);

    expect($this->sync->saveCourses([new SyncedCourse('CS101', 'T1', 'CS', 'New')], true))->toEqual(new SyncResult);
});

describe('members', function (): void {
    beforeEach(function (): void {
        $this->sync->saveCourses([$this->programming], true);
        $this->course = Course::query()->sole();
        $this->user = User::factory()->createOne();
        $this->student = new SyncedMember('E1', $this->user->id, CourseRole::Student);
    });

    it('adds people once and says so to other modules', function (): void {
        Event::fake([CourseMembersAdded::class]);
        $result = $this->sync->saveMembers($this->course->id, [$this->student]);

        expect(did($result))->toBe(['created'])
            ->and($this->sync->saveMembers($this->course->id, [$this->student]))->toEqual(new SyncResult)
            ->and($this->sync->memberCounts('T1'))->toBe([$this->course->id => 1]);
        Event::assertDispatchedTimes(CourseMembersAdded::class, 1);
    });

    it('takes access away without deleting anything and gives it back', function (): void {
        $this->sync->saveMembers($this->course->id, [$this->student]);
        $member = CourseMember::query()->sole();
        $losses = $this->sync->saveMembers($this->course->id, [])->losses;

        expect($losses)->toEqual([new SyncLoss($member->id, 'E1', 'suspended', $this->course->id)])
            ->and($member->refresh()->status)->toBe(MemberStatus::Active)
            ->and(did($this->sync->removeMembers($losses)))->toBe(['suspended'])
            ->and($member->refresh()->status)->toBe(MemberStatus::Suspended)
            ->and($member->status_reason)->toBe('sis_removed')
            ->and($this->sync->saveMembers($this->course->id, []))->toEqual(new SyncResult)
            ->and(did($this->sync->saveMembers($this->course->id, [new SyncedMember('E2', $this->user->id, CourseRole::Student)])))->toBe(['reactivated'])
            ->and($member->refresh()->status)->toBe(MemberStatus::Active);
    });

    it('keeps people in whom staff have added as well', function (): void {
        CourseMember::factory()->createOne(['course_id' => $this->course->id, 'user_id' => $this->user->id]);

        expect(did($this->sync->saveMembers($this->course->id, [$this->student])))->toBe(['source_added']);
        $losses = $this->sync->saveMembers($this->course->id, [])->losses;
        expect(did($this->sync->removeMembers($losses)))->toBe(['source_removed'])
            ->and(CourseMember::query()->sole()->status)->toBe(MemberStatus::Active);
    });

    it('keeps a suspension and a role that staff have chosen', function (): void {
        $this->sync->saveMembers($this->course->id, [$this->student]);
        CourseMember::query()->update(['status' => MemberStatus::Suspended, 'status_reason' => 'staff', 'role' => CourseRole::Assistant, 'role_managed_by' => 'manual']);
        $result = $this->sync->saveMembers($this->course->id, [$this->student]);

        expect(met($result))->toBe(['suspension_kept'])
            ->and($result->changes)->toBe([])
            ->and(CourseMember::query()->sole()->role)->toBe(CourseRole::Assistant);
    });

    it('gives the strongest of several roles and follows changes', function (): void {
        $this->sync->saveMembers($this->course->id, [$this->student]);
        $both = [$this->student, new SyncedMember('E0', $this->user->id, CourseRole::Teacher)];

        expect($this->sync->saveMembers($this->course->id, $both)->changes[0]->after)->toBe(['enrolment' => 'E0, E1', 'role' => 'teacher'])
            ->and($this->sync->saveMembers($this->course->id, [$this->student])->changes[0]->after)->toBe(['enrolment' => 'E1', 'role' => 'student'])
            ->and(CourseMemberSource::query()->count())->toBe(1);
    });

    it('reports a role it does not know, and neither adds nor removes the person', function (): void {
        $unknown = new SyncedMember('E1', $this->user->id, null, 'auditor');
        $result = $this->sync->saveMembers($this->course->id, [$unknown]);

        expect(met($result))->toBe(['role_unknown'])->and($result->changes)->toBe([]);

        $this->sync->saveMembers($this->course->id, [$this->student]);
        expect($this->sync->saveMembers($this->course->id, [$unknown])->losses)->toBe([]);
    });
});
