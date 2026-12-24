<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\ActivityColumnData;
use Modules\Grades\Data\ActivityMarkData;
use Modules\Grades\Enums\ActivityMarkStatus;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Events\MarksReleased;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeEvent;
use Modules\Grades\Models\GradeItem;
use Tests\Support\Campus;

beforeEach(function (): void {
    Bus::fake([RecomputeGradebook::class]);
    Event::fake([MarksReleased::class]);

    $this->course = Campus::course();
    $this->section = Campus::section($this->course);
    $this->activity = ContentItem::factory()->in($this->section)->createOne()->id;
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->sara = Campus::member($this->course, CourseRole::Student)->id;
    $this->omar = Campus::member($this->course, CourseRole::Student)->id;
    $this->columns = resolve(ActivityColumns::class);
    $this->marks = resolve(ActivityMarks::class);
    $this->save = fn (?ActivityColumnData $column) => $this->columns->save($this->activity, $this->course->id, $column, $this->teacher->id);
    $this->history = fn (): array => GradeEvent::query()->orderBy('id')->get()->map(fn (GradeEvent $event): string => $event->event_type->value)->all();
});

it('gives an activity a column in the top category', function (): void {
    ($this->save)(new ActivityColumnData('20', '10'));

    $column = $this->columns->findMany([$this->activity, 999])[$this->activity];

    expect($column->maxPoints)->toBe('20.000')
        ->and($column->passPoints)->toBe('10.000')
        ->and($column->isLocked)->toBeFalse()
        ->and($column->isShown)->toBeTrue()
        ->and($column->categoryId)->toBe(GradeCategory::query()->root($this->course->id)->sole()->id)
        ->and(($this->history)())->toBe(['item_created'])
        ->and(GradeEvent::query()->sole()->actor_role)->toBe('teacher')
        ->and(Gradebook::query()->sole()->input_version)->toBe(1);
    Bus::assertDispatched(RecomputeGradebook::class);
});

it('writes nothing when a form is saved without a change to the column', function (): void {
    ($this->save)(new ActivityColumnData('20'));
    ($this->save)(new ActivityColumnData('20.0'));

    expect(($this->history)())->toBe(['item_created'])->and(Gradebook::query()->sole()->input_version)->toBe(1);
});

it('offers the categories in order and moves a column between them', function (): void {
    ($this->save)(new ActivityColumnData('20'));
    $root = GradeCategory::query()->sole();
    $final = GradeCategory::factory()->createOne(['course_id' => $this->course->id, 'parent_id' => $root->id, 'name' => ['en' => 'Final'], 'position' => 2]);
    $work = GradeCategory::factory()->createOne(['course_id' => $this->course->id, 'parent_id' => $root->id, 'name' => ['en' => 'Coursework'], 'position' => 1]);
    GradeCategory::factory()->createOne(['course_id' => $this->course->id, 'parent_id' => $work->id, 'name' => ['en' => 'Quizzes']]);

    expect(array_map(fn ($option): array => [$option->name, $option->depth], $this->columns->categories($this->course->id)))
        ->toBe([[__('grades.no_category'), 0], ['Coursework', 1], ['Quizzes', 2], ['Final', 1]]);

    ($this->save)(new ActivityColumnData('20', categoryId: $final->id));
    ($this->save)(new ActivityColumnData('25'));

    expect($this->columns->findMany([$this->activity])[$this->activity]->categoryId)->toBe($final->id);
});

it('refuses a column that makes no sense', function (ActivityColumnData $column, string $field): void {
    expect(fn () => ($this->save)($column))->toThrow(function (ValidationException $exception) use ($field): void {
        expect($exception->errors())->toHaveKey($field);
    });
})->with([
    'zero' => [new ActivityColumnData('0'), 'maxPoints'],
    'too many' => [new ActivityColumnData('1001'), 'maxPoints'],
    'pass mark above the maximum' => [new ActivityColumnData('10', '11'), 'passPoints'],
    'category of nobody' => [new ActivityColumnData('10', categoryId: 999), 'categoryId'],
]);

it('takes a column out of the gradebook and brings it back with its marks', function (): void {
    ($this->save)(null);
    expect(Gradebook::query()->count())->toBe(0);

    ($this->save)(new ActivityColumnData('20'));
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15')], 'quiz', null);
    ($this->save)(null);

    expect($this->columns->findMany([$this->activity]))->toBe([])
        ->and($this->marks->findMany($this->activity, [$this->sara]))->toBe([]);

    ($this->save)(new ActivityColumnData('20'));

    expect($this->marks->findMany($this->activity, [$this->sara])[$this->sara]->points)->toBe('15.000')
        ->and(($this->history)())->toBe(['item_created', 'mark_set', 'item_removed', 'item_created']);
});

it('protects locked columns and changed marks from a new maximum', function (): void {
    ($this->save)(new ActivityColumnData('20'));
    $item = GradeItem::query()->sole();
    GradeEntry::factory()->createOne(['grade_item_id' => $item->id, 'user_id' => $this->sara, 'override_points' => 18, 'override_reason' => 'Wrong key']);

    expect(fn () => ($this->save)(new ActivityColumnData('10')))->toThrow(ValidationException::class);
    ($this->save)(new ActivityColumnData('18'));

    $item->update(['locked_at' => now()]);

    expect(fn () => ($this->save)(new ActivityColumnData('30')))->toThrow(ValidationException::class)
        ->and(fn () => ($this->save)(null))->toThrow(ValidationException::class);

    // Saving the form of a locked activity is fine while its maximum stays the same.
    ($this->save)(new ActivityColumnData('18', '9'));
    expect($this->columns->findMany([$this->activity])[$this->activity]->isLocked)->toBeTrue();
});

it('copies a column without its marks and purges it for good', function (): void {
    $copy = ContentItem::factory()->in($this->section)->createOne()->id;
    $this->columns->copy($this->activity, $copy);
    expect(GradeItem::query()->count())->toBe(0);

    ($this->save)(new ActivityColumnData('20', '10'));
    GradeItem::query()->update(['locked_at' => now(), 'release_state' => ReleaseState::Hidden, 'code' => 'Q1']);
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15')], 'quiz', null);
    $this->columns->copy($this->activity, $copy);

    $column = $this->columns->findMany([$copy])[$copy];
    expect($column->maxPoints)->toBe('20.000')
        ->and($column->isLocked)->toBeFalse()
        ->and($column->isShown)->toBeTrue()
        ->and($this->marks->findMany($copy, [$this->sara]))->toBe([]);

    $this->columns->purge([$this->activity, $copy]);
    ContentItem::query()->whereKey([$this->activity, $copy])->delete();

    expect(GradeItem::query()->count())->toBe(0)
        ->and(GradeEntry::query()->count())->toBe(0)
        ->and(($this->history)())->toBe(['item_created', 'mark_set', 'item_created']);
});

it('records the marks of a class with the same few queries', function (int $students): void {
    ($this->save)(new ActivityColumnData('20'));
    $marks = array_map(fn (): ActivityMarkData => new ActivityMarkData(Campus::member($this->course, CourseRole::Student)->id, '12.5', releasedAt: now()->toImmutable()), range(1, $students));

    // The column, the marks with their history, the categories and the gradebook's version, and the count below.
    $this->expectsDatabaseQueryCount(5);
    $this->marks->record($this->activity, $marks, 'quiz', null);

    expect(DB::table('grade_events')->where('event_type', 'mark_set')->count())->toBe($students);
    Event::assertDispatched(fn (MarksReleased $event): bool => count($event->userIds) === $students && $event->contentItemId === $this->activity);
})->with([1, 40]);

it('writes only marks that changed', function (): void {
    ($this->save)(new ActivityColumnData('20'));
    $marks = [new ActivityMarkData($this->sara, '15'), new ActivityMarkData($this->omar, null, ActivityMarkStatus::Pending)];
    $this->marks->record($this->activity, $marks, 'quiz', null);
    $version = Gradebook::query()->sole()->input_version;

    $this->marks->record($this->activity, $marks, 'quiz', null);
    $this->marks->record($this->activity, [], 'quiz', null);

    expect(Gradebook::query()->sole()->input_version)->toBe($version);

    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '16'), $marks[1]], 'late_penalty', $this->teacher->id);
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, null, ActivityMarkStatus::Pending)], 'quiz', null);

    $events = GradeEvent::query()->where('user_id', $this->sara)->orderBy('id')->get();
    expect(($this->history)())->toBe(['item_created', 'mark_set', 'mark_set', 'mark_cleared'])
        ->and($events[1]->old_value)->toEqual(['points' => 15])
        ->and($events[1]->new_value)->toEqual(['points' => 16, 'status' => 'final', 'released' => false])
        ->and($events[1]->source)->toBe('late_penalty')
        ->and($events[1]->actor_id)->toBe($this->teacher->id)
        ->and($events[0]->actor_role)->toBe('system')
        ->and($this->marks->findMany($this->activity, [$this->sara])[$this->sara]->points)->toBeNull();
    Event::assertNotDispatched(MarksReleased::class);
});

it('releases marks to the students and hides them again', function (): void {
    ($this->save)(new ActivityColumnData('20'));
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15'), new ActivityMarkData($this->omar, null, ActivityMarkStatus::Pending)], 'assignment', $this->teacher->id);

    $this->marks->release($this->activity, [$this->sara], 'assignment', $this->teacher->id);
    $this->marks->release($this->activity, null, 'assignment', $this->teacher->id);
    $this->marks->release($this->activity, null, 'assignment', $this->teacher->id);
    $this->marks->unrelease($this->activity, null, 'assignment', $this->teacher->id);

    expect(($this->history)())->toBe(['item_created', 'mark_set', 'released', 'released', 'hidden', 'hidden'])
        ->and(GradeEntry::query()->whereNotNull('activity_released_at')->count())->toBe(0);
    // Omar has no mark yet, so there is nothing to tell him.
    Event::assertDispatchedTimes(MarksReleased::class, 1);
    Event::assertDispatched(fn (MarksReleased $event): bool => $event->userIds === [$this->sara]);

    $released = now()->toImmutable();
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15', releasedAt: $released)], 'assignment', null);
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15')], 'assignment', null);

    expect(array_slice(($this->history)(), -2))->toBe(['released', 'hidden']);
});

it('tells nobody about marks in a hidden column', function (string $model): void {
    ($this->save)(new ActivityColumnData('20'));
    $model::query()->update(['release_state' => ReleaseState::Hidden]);
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15', releasedAt: now()->toImmutable()), new ActivityMarkData($this->omar, '15')], 'quiz', null);
    $this->marks->release($this->activity, null, 'quiz', null);

    expect($this->columns->findMany([$this->activity])[$this->activity]->isShown)->toBeFalse();
    Event::assertNotDispatched(MarksReleased::class);
})->with([
    'hidden column' => [GradeItem::class],
    'hidden category' => [GradeCategory::class],
]);

it('ignores marks of an activity without a column', function (): void {
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15')], 'assignment', null);
    $this->marks->release($this->activity, null, 'assignment', null);

    expect(GradeEntry::query()->count())->toBe(0);
});

it('keeps an override and a locked mark over what the activity sends', function (): void {
    ($this->save)(new ActivityColumnData('20'));
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '15'), new ActivityMarkData($this->omar, '10')], 'quiz', null);
    GradeEntry::query()->where('user_id', $this->sara)->update(['override_points' => 17, 'override_reason' => 'Wrong key']);
    $this->marks->record($this->activity, [new ActivityMarkData($this->sara, '12')], 'quiz', null);

    $found = $this->marks->findMany($this->activity, [$this->sara, $this->omar]);
    expect($found[$this->sara]->points)->toBe('17.000')
        ->and($found[$this->sara]->overridePoints)->toBe('17.000')
        ->and($found[$this->omar]->points)->toBe('10.000');

    GradeItem::query()->update(['locked_at' => now()]);
    GradeEntry::query()->where('user_id', $this->omar)->update(['locked_points' => 10]);
    $this->marks->record($this->activity, [new ActivityMarkData($this->omar, '3')], 'quiz', null);

    expect($this->marks->findMany($this->activity, [$this->omar])[$this->omar]->points)->toBe('10.000');
});

it('refuses to change or delete the history', function (string $statement): void {
    ($this->save)(new ActivityColumnData('20'));
    DB::statement($statement);
})->with(['update grade_events set reason = null', 'delete from grade_events'])->throws(PDOException::class, 'append-only');

it('demands a reason for changes that people dispute', function (): void {
    GradeEvent::factory()->createOne(['course_id' => 1, 'event_type' => 'override_set']);
})->throws(PDOException::class);
