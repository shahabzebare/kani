<?php

declare(strict_types=1);

use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Data\CourseGroupData;
use Modules\Courses\Data\GroupChoice;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Campus;

beforeEach(function (): void {
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    [$this->azad, $this->berivan, $this->cihan] = [
        Campus::member($this->course, CourseRole::Student),
        Campus::member($this->course, CourseRole::Student),
        Campus::member($this->course, CourseRole::Student),
    ];
    $this->lab10 = Campus::group($this->course, 'Lab 10', $this->azad, $this->berivan);
    $this->lab2 = Campus::group($this->course, 'Lab 2', $this->teacher, $this->azad);
    $this->groups = resolve(CourseGroups::class);
    $this->names = fn (array $groups): array => array_map(fn (CourseGroupData $group): string => $group->name, $groups);
    $this->choose = fn (User $reader, ?int $group): GroupChoice => $this->groups->choose(resolve(CourseAccess::class)->course($this->course->id, $reader->id), $reader->id, $group);
});

it('lists the groups of one course, counting as people do', function (): void {
    Campus::group(Campus::course(), 'Elsewhere');

    expect(($this->names)($this->groups->of($this->course->id)))->toBe(['Lab 2', 'Lab 10']);
});

it('says who is in a group and which groups people are in', function (): void {
    expect($this->groups->memberIds($this->course->id, $this->lab10->id))->toBe([$this->azad->id, $this->berivan->id])
        ->and($this->groups->memberIds(Campus::course()->id, $this->lab10->id))->toBe([])
        ->and($this->groups->idsByUser($this->course->id, [$this->azad->id, $this->berivan->id, $this->cihan->id]))->toBe([
            $this->azad->id => [$this->lab10->id, $this->lab2->id],
            $this->berivan->id => [$this->lab10->id],
        ]);
});

it('forgets people who left the course until they come back, and keeps suspended ones', function (): void {
    $member = CourseMember::query()->where('user_id', $this->berivan->id)->sole();

    $member->update(['status' => MemberStatus::Removed]);
    expect($this->groups->memberIds($this->course->id, $this->lab10->id))->toBe([$this->azad->id])
        ->and($this->groups->idsByUser($this->course->id, [$this->berivan->id]))->toBe([]);

    $member->update(['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
    expect($this->groups->memberIds($this->course->id, $this->lab10->id))->toBe([$this->azad->id, $this->berivan->id]);
});

it('offers staff every group, theirs first, and people without one', function (): void {
    Campus::group($this->course, 'A section');
    $everyone = ($this->choose)($this->teacher, null);

    expect(($this->names)($everyone->picker->groups))->toBe(['Lab 2', 'A section', 'Lab 10'])
        ->and($everyone->picker->selected)->toBeNull()
        ->and($everyone->among([5, 3]))->toBe([5, 3]);

    $this->expectsDatabaseQueryCount(6);
    $lab = ($this->choose)($this->teacher, $this->lab10->id);
    $rest = ($this->choose)($this->teacher, GroupChoice::NO_GROUP);

    expect($lab->picker->selected)->toBe($this->lab10->id)
        ->and($lab->among([$this->cihan->id, $this->berivan->id]))->toBe([$this->berivan->id])
        ->and($rest->userIds)->toBe([$this->cihan->id]);
});

it('offers students only the groups they are in', function (): void {
    $choice = ($this->choose)($this->berivan, $this->lab2->id);

    expect(($this->names)($choice->picker->groups))->toBe(['Lab 10'])
        ->and($choice->picker->offersNoGroup)->toBeFalse()
        ->and($choice->picker->selected)->toBeNull()
        ->and($choice->userIds)->toBeNull()
        ->and(($this->choose)($this->berivan, $this->lab10->id)->userIds)->toBe([$this->azad->id, $this->berivan->id])
        ->and(($this->choose)($this->cihan, GroupChoice::NO_GROUP)->picker->groups)->toBe([]);
});

it('gives names, and refuses to act on a group that is gone', function (): void {
    $course = resolve(CourseAccess::class)->course($this->course->id, $this->teacher->id);
    $limitTo = fn (?int $group): ?array => $this->groups->limitTo($course, $this->teacher->id, $group);

    expect($this->groups->names([$this->lab2->id, 999_999]))->toBe([$this->lab2->id => 'Lab 2'])
        ->and($this->groups->names([]))->toBe([])
        ->and($limitTo(null))->toBeNull()
        ->and($limitTo($this->lab10->id))->toBe([$this->azad->id, $this->berivan->id])
        ->and(fn (): ?array => $limitTo(999_999))->toThrow(NotFoundHttpException::class);
});
