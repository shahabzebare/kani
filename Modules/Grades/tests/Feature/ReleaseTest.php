<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Modules\Courses\Actions\DeleteItem;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\ActivityMarkData;
use Modules\Grades\Enums\ActivityMarkStatus;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Events\MarksReleased;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Jobs\RunDueChanges;
use Modules\Grades\Models\GradeEvent;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\OutlineReader;
use Tests\Support\Campus;
use Tests\Support\Marks;

beforeEach(function (): void {
    Bus::fake([RecomputeGradebook::class]);
    Event::fake([MarksReleased::class]);
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->actingAs($this->teacher)->from('/back');
    $this->root = Marks::root($this->course);
    $this->work = Marks::category($this->root, 'Coursework');
    $this->lab = Marks::column($this->work, 'Lab', 10, ['release_state' => ReleaseState::Hidden]);
    $this->midterm = Marks::column($this->work, 'Midterm', 30, ['release_state' => ReleaseState::Hidden]);
    $this->student = Marks::student($this->course, [[$this->lab, 8], [$this->midterm, 20]]);
    $this->url = "/courses/{$this->course->id}/grades";
});

/**
 * @return list<string> the columns that students see, by title, because the outline keeps them in no order
 */
function shownColumns(Course $course): array
{
    $outline = resolve(OutlineReader::class)->read(resolve(Gradebooks::class)->open($course->id));

    return array_values(Arr::sort(array_intersect_key($outline->titles, $outline->shown)));
}

it('releases one column and tells its students', function (): void {
    $this->put("{$this->url}/columns/{$this->lab->id}/release", ['state' => 'released'])->assertInertiaFlash('toast', 'Students can see these grades now.');

    expect(shownColumns($this->course))->toBe(['Lab']);
    Event::assertDispatchedTimes(MarksReleased::class, 1);
    Event::assertDispatched(MarksReleased::class, fn (MarksReleased $event): bool => $event->gradeItemId === $this->lab->id && $event->userIds === [$this->student]);

    // Nothing is new the second time.
    $this->put("{$this->url}/columns/{$this->lab->id}/release", ['state' => 'released']);
    Event::assertDispatchedTimes(MarksReleased::class, 1);
    expect(GradeEvent::query()->count())->toBe(1);
});

it('releases and hides a category with everything in it', function (): void {
    $inner = Marks::category($this->work, 'Quizzes');
    Marks::column($inner, 'Quiz 1', 5, ['release_state' => ReleaseState::Hidden]);

    $this->put("{$this->url}/categories/{$this->work->id}/release", ['state' => 'released']);
    expect(shownColumns($this->course))->toBe(['Lab', 'Midterm', 'Quiz 1']);
    Event::assertDispatchedTimes(MarksReleased::class, 2);

    $this->put("{$this->url}/categories/{$this->work->id}/release", ['state' => 'hidden'])->assertInertiaFlash('toast', 'Hidden from students.');
    expect(shownColumns($this->course))->toBe([])->and($this->lab->refresh()->release_state)->toBe(ReleaseState::Hidden);
});

it('shows only the released column of a hidden category', function (): void {
    // A new activity in a hidden category is released itself, and only the category keeps it out of sight.
    $this->work->update(['release_state' => ReleaseState::Hidden]);
    $this->midterm->update(['release_state' => ReleaseState::Released]);

    $this->put("{$this->url}/columns/{$this->lab->id}/release", ['state' => 'released']);

    expect(shownColumns($this->course))->toBe(['Lab'])
        ->and($this->work->refresh()->release_state)->toBe(ReleaseState::Released)
        ->and($this->midterm->refresh()->release_state)->toBe(ReleaseState::Hidden);
});

it('releases at the planned time', function (): void {
    $this->travelTo('2027-01-15 12:00:00');
    $this->put("{$this->url}/columns/{$this->lab->id}/release", ['state' => 'scheduled'])->assertSessionHasErrors('releaseAt');
    $this->put("{$this->url}/columns/{$this->lab->id}/release", ['state' => 'scheduled', 'releaseAt' => '2027-01-20T09:00'])->assertInertiaFlash('toast', 'Release planned.');
    $this->put("{$this->url}/categories/{$this->work->id}/release", ['state' => 'scheduled', 'releaseAt' => '2027-01-20T09:00']);
    expect($this->lab->refresh()->release_at?->toIso8601ZuluString())->toBe('2027-01-20T06:00:00Z');

    $this->travelTo('2027-01-20 05:59:59');
    dispatch_sync(new RunDueChanges);
    expect(shownColumns($this->course))->toBe([]);

    $this->travelTo('2027-01-20 06:00:00');
    dispatch_sync(new RunDueChanges);
    expect(shownColumns($this->course))->toBe(['Lab', 'Midterm'])
        ->and(GradeEvent::query()->latest('id')->first()?->only(['event_type', 'actor_id', 'actor_role', 'source']))->toBe(['event_type' => GradeEventType::Released, 'actor_id' => null, 'actor_role' => 'system', 'source' => 'schedule']);
    Event::assertDispatchedTimes(MarksReleased::class, 2);
});

it('releases one planned column by itself, and at once when the time has passed', function (): void {
    $this->lab->update(['release_state' => ReleaseState::Scheduled, 'release_at' => now()->subMinute()]);
    dispatch_sync(new RunDueChanges);
    expect(shownColumns($this->course))->toBe(['Lab']);

    $this->put("{$this->url}/columns/{$this->midterm->id}/release", ['state' => 'scheduled', 'releaseAt' => '2020-01-01T00:00']);
    expect($this->midterm->refresh()->only(['release_state', 'release_at']))->toBe(['release_state' => ReleaseState::Released, 'release_at' => null]);
});

it('leaves the column of an activity in the recycle bin alone', function (): void {
    $activity = ContentItem::factory()->in(Campus::section($this->course))->createOne();
    $quiz = Marks::column($this->root, 'unused', 10, ['content_item_id' => $activity->id, 'name' => null, 'release_state' => ReleaseState::Scheduled, 'release_at' => now()->subMinute()]);
    resolve(DeleteItem::class)->handle($activity, $this->teacher->id);

    dispatch_sync(new RunDueChanges);
    expect($quiz->refresh()->release_state)->toBe(ReleaseState::Scheduled);
});

it('freezes the marks of a locked column', function (): void {
    $activity = ContentItem::factory()->in(Campus::section($this->course))->createOne();
    $quiz = Marks::column($this->root, 'unused', 10, ['content_item_id' => $activity->id, 'name' => null]);
    $marks = resolve(ActivityMarks::class);
    $marks->record($activity->id, [new ActivityMarkData($this->student, '6', ActivityMarkStatus::Final, now()->toImmutable())], 'quiz', null);

    $url = "{$this->url}/columns/{$quiz->id}/lock";

    $this->put($url, ['isLocked' => true])->assertInertiaFlash('toast', 'Column locked.');
    $marks->record($activity->id, [new ActivityMarkData($this->student, '9', ActivityMarkStatus::Final, now()->toImmutable())], 'quiz', null);
    expect($marks->findMany($activity->id, [$this->student])[$this->student]->points)->toBe('6.000');

    // Locking twice changes nothing.
    $this->put($url, ['isLocked' => true]);
    $this->put($url, ['isLocked' => false])->assertSessionHasErrors('reason');
    $this->put($url, ['isLocked' => false, 'reason' => 'Late medical exam'])->assertInertiaFlash('toast', 'Column unlocked.');
    expect($marks->findMany($activity->id, [$this->student])[$this->student]->points)->toBe('9.000')
        ->and(GradeEvent::query()->whereIn('event_type', [GradeEventType::Locked, GradeEventType::Unlocked])->orderBy('id')->pluck('reason')->all())->toBe([null, 'Late medical exam']);
});

it('locks at the planned time', function (): void {
    $this->lab->update(['lock_at' => now()->subMinute()]);
    $this->midterm->update(['lock_at' => now()->addMinute()]);
    dispatch_sync(new RunDueChanges);

    expect($this->lab->refresh()->only(['lock_at', 'locked_by']))->toBe(['lock_at' => null, 'locked_by' => null])
        ->and($this->lab->locked_at)->not->toBeNull()
        ->and($this->midterm->refresh()->locked_at)->toBeNull();
});

it('lets only teachers release and lock', function (): void {
    $this->actingAs(Campus::member($this->course, CourseRole::Assistant));

    $this->put("{$this->url}/columns/{$this->lab->id}/release", ['state' => 'released'])->assertForbidden();
    $this->put("{$this->url}/categories/{$this->work->id}/release", ['state' => 'released'])->assertForbidden();
    $this->put("{$this->url}/columns/{$this->lab->id}/lock", ['isLocked' => true])->assertForbidden();
});
