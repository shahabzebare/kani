<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\ContentItem;
use Modules\Grades\Actions\RecomputeCourse;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Enums\RoundingMode;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Models\GradeResult;
use Modules\Grades\Models\LetterScheme;
use Modules\Grades\Services\Gradebooks;
use Tests\Support\Campus;
use Tests\Support\Marks;

/**
 * Coursework 40% with four columns that add up to 40 points, and a final exam of 60 points for 60%.
 *
 * @return array{course: Modules\Courses\Models\Course, root: GradeCategory, work: GradeCategory, columns: list<GradeItem>}
 */
function standardGradebook(): array
{
    $course = Campus::course();
    $root = Marks::root($course, ['aggregation' => Aggregation::Weighted]);
    $work = Marks::category($root, 'Coursework', ['weight' => 40]);

    return ['course' => $course, 'root' => $root, 'work' => $work, 'columns' => [
        Marks::column($work, 'Quiz 1', 10),
        Marks::column($work, 'Quiz 2', 10),
        Marks::column($work, 'Midterm', 15),
        Marks::column($work, 'Report', 5),
        Marks::column($root, 'Final exam', 60, ['weight' => 60]),
    ]];
}

it('calculates the standard 40/60 course', function (array $marks, array $work, array $course, ?string $official, ?string $letter, ?bool $isPass): void {
    ['course' => $model, 'root' => $root, 'work' => $category, 'columns' => $columns] = standardGradebook();
    $student = Marks::student($model, array_map(null, $columns, $marks));

    $coursework = Marks::total($student, $category);
    $total = Marks::total($student, $root);

    expect([$coursework->running_fraction, $coursework->final_fraction])->toBe($work)
        ->and([$total->running_fraction, $total->final_fraction])->toBe($course)
        ->and($total->official_percent)->toBe($official)
        ->and(LetterScheme::query()->sole()->bands->firstWhere('id', $total->letter_band_id)?->code)->toBe($letter)
        ->and($total->is_pass)->toBe($isPass);
})->with([
    'Ahmad' => [[8, 6, 12, 4, 39], ['0.75000000', '0.75000000'], ['0.69000000', '0.69000000'], '69.0000', 'M', true],
    'Sara' => [[9, null, 14, null, null], ['0.92000000', '0.57500000'], ['0.92000000', '0.23000000'], '23.0000', 'F', false],
    'Hana' => [[6, 5, 8, 3, 30.25], ['0.55000000', '0.55000000'], ['0.52250000', '0.52250000'], '52.0000', 'ACC', true],
    'Rawa' => [[5, 5, 7.5, 2.5, 30], ['0.50000000', '0.50000000'], ['0.50000000', '0.50000000'], '50.0000', 'ACC', true],
    'Dilan, rounded up to a pass' => [[5, 5, 7, 2.5, 30], ['0.48750000', '0.48750000'], ['0.49500000', '0.49500000'], '50.0000', 'ACC', true],
    'nothing yet' => [[null, null, null, null, null], [null, '0.00000000'], [null, '0.00000000'], '0.0000', 'F', false],
]);

it('says what every column gave to the course total', function (): void {
    ['course' => $course, 'root' => $root, 'work' => $work, 'columns' => $columns] = standardGradebook();
    $student = Marks::student($course, array_map(null, $columns, [8, 6, 12, 4, 39]));

    expect(Marks::total($student, $work)->breakdown[2])->toEqual(['type' => 'item', 'id' => $columns[2]->id, 'status' => 'used', 'share' => '15.00000', 'points' => '12.00000'])
        ->and(Marks::total($student, $root)->breakdown)->toEqual([
            ['type' => 'category', 'id' => $work->id, 'status' => 'used', 'share' => '40.00000', 'points' => '30.00000'],
            ['type' => 'item', 'id' => $columns[4]->id, 'status' => 'used', 'share' => '60.00000', 'points' => '39.00000'],
        ])
        ->and(Marks::total($student, $root)->counted_items)->toBe(5);
});

it('rounds the official total the way the scheme says', function (RoundingMode $mode, int $places, float $mark, string $official, bool $isPass): void {
    LetterScheme::query()->update(['rounding_mode' => $mode, 'rounding_decimals' => $places]);
    $course = Campus::course();
    $root = Marks::root($course);
    $student = Marks::student($course, [[Marks::column($root, 'Exam', 1000), $mark]]);

    $total = Marks::total($student, $root);
    expect($total->official_percent)->toBe($official)->and($total->is_pass)->toBe($isPass);
})->with([
    'half up' => [RoundingMode::HalfUp, 0, 495, '50.0000', true],
    'half up with decimals' => [RoundingMode::HalfUp, 2, 499.95, '50.0000', true],
    'half even' => [RoundingMode::HalfEven, 0, 485, '48.0000', false],
    'down' => [RoundingMode::Floor, 0, 499.9, '49.0000', false],
    'not at all' => [RoundingMode::None, 0, 499.999, '49.9999', false],
]);

it('is exact where thirds meet a boundary', function (): void {
    $course = Campus::course();
    $root = Marks::root($course, ['aggregation' => Aggregation::Weighted]);
    $thirds = Marks::category($root, 'Thirds', ['weight' => 3]);
    $rest = Marks::column($root, 'Rest', 1, ['weight' => 1]);
    LetterScheme::query()->update(['rounding_mode' => RoundingMode::Floor]);
    // 3 × 2/3 + 0 over 4 is exactly one half.
    $student = Marks::student($course, [[Marks::column($thirds, 'A', 3), 2], [$rest, 0]]);

    expect(Marks::total($student, $root)->official_percent)->toBe('50.0000');
});

it('gives no pass or fail without a pass mark', function (): void {
    $course = Campus::course();
    $root = Marks::root($course);
    Gradebook::query()->update(['pass_percent' => null]);

    expect(Marks::total(Marks::student($course, [[Marks::column($root, 'A', 10), 5]]), $root)->is_pass)->toBeNull();
});

it('leaves an excluded mark out and counts an absence as 0', function (): void {
    $course = Campus::course();
    $root = Marks::root($course, ['aggregation' => Aggregation::Weighted]);
    $first = Marks::column($root, 'Quiz 1', 10, ['weight' => 1]);
    $second = Marks::column($root, 'Quiz 2', 10, ['weight' => 1]);
    $midterm = Marks::column($root, 'Midterm', 20, ['weight' => 2]);
    $marks = [[$first, 8], [$second, ['manual_points' => 1, 'is_excluded' => true, 'excluded_reason' => 'Medical report']], [$midterm, 12]];

    $excused = Marks::total(Marks::student($course, $marks), $root);
    expect($excused->final_fraction)->toBe('0.66666667')->and($excused->breakdown[1]['status'])->toBe('excluded')->and($excused->total_items)->toBe(2);

    $marks[1] = [$second, ['mark_flag' => 'absent']];
    expect(Marks::total(Marks::student($course, $marks), $root)->running_fraction)->toBe('0.50000000');
});

it('drops the lowest marks but never the last one', function (array $marks, string $running, ?int $dropped): void {
    $course = Campus::course();
    $root = Marks::root($course, ['drop_lowest' => 1]);
    $columns = array_map(fn (int $number): GradeItem => Marks::column($root, "Quiz {$number}", 10), range(1, 4));

    $total = Marks::total(Marks::student($course, array_map(null, $columns, $marks)), $root);
    $statuses = array_column($total->breakdown, 'status');

    expect($total->running_fraction)->toBe($running)->and(array_search('dropped', $statuses, true))->toBe($dropped ?? false);
})->with([
    'best three of four' => [[7, 9, 5, 8], '0.80000000', 2],
    'the first of two equals' => [[6, 6, 9, 10], '0.83333333', 0],
    'one mark so far' => [[7, null, null, null], '0.70000000', 1],
]);

it('drops nothing when the columns do not weigh the same', function (Closure $spoil): void {
    $course = Campus::course();
    $root = Marks::root($course, ['drop_lowest' => 1]);
    $first = Marks::column($root, 'Quiz 1', 10);
    $second = Marks::column($root, 'Quiz 2', 10);
    $spoil($root);

    expect(Marks::total(Marks::student($course, [[$first, 5], [$second, 10]]), $root)->running_fraction)->toBe('0.75000000');
})->with([
    'other maximum' => [fn ($root): GradeItem => Marks::column($root, 'Big', 20)],
    'extra credit' => [fn ($root): GradeItem => Marks::column($root, 'Bonus', 10, ['is_extra_credit' => true])],
    'a category' => [fn ($root): GradeCategory => Marks::category($root, 'Inside')],
]);

it('adds extra credit without raising the maximum', function (bool $allowOver, string $fraction): void {
    $course = Campus::course();
    $root = Marks::root($course);
    Gradebook::query()->update(['allow_over_max' => $allowOver]);
    $columns = [Marks::column($root, 'Q1', 10), Marks::column($root, 'Q2', 10), Marks::column($root, 'Bonus', 5, ['is_extra_credit' => true])];

    expect(Marks::total(Marks::student($course, array_map(null, $columns, [8, 9, 4])), $root)->final_fraction)->toBe($fraction);
})->with([[false, '1.00000000'], [true, '1.05000000']]);

it('never lets an uncounted column, an empty category or a missing weight move a total', function (): void {
    $course = Campus::course();
    $root = Marks::root($course, ['aggregation' => Aggregation::Weighted]);
    Marks::category($root, 'Empty', ['weight' => 50]);
    $student = Marks::student($course, [
        [Marks::column($root, 'Counts', 10, ['weight' => 1]), 9],
        [Marks::column($root, 'Practice', 10, ['weight' => 1, 'counts_towards_total' => false]), 1],
        [Marks::column($root, 'No weight', 10), 1],
    ]);

    expect(Marks::total($student, $root)->final_fraction)->toBe('0.90000000');

    $bare = Campus::course();
    $weightless = Marks::root($bare, ['aggregation' => Aggregation::Weighted]);
    $total = Marks::total(Marks::student($bare, [[Marks::column($weightless, 'No weight', 10), 5]]), $weightless);
    expect($total->final_fraction)->toBeNull()->and($total->official_percent)->toBeNull();
});

it('gives students a total of only what they may see', function (): void {
    $course = Campus::course();
    $section = Campus::section($course);
    $root = Marks::root($course);
    $quiz = fn (string $name): GradeItem => Marks::column($root, $name, 10, ['content_item_id' => ContentItem::factory()->in($section)->createOne()->id, 'name' => null]);
    $activity = ['activity_status' => 'final', 'activity_points' => 2];
    $student = Marks::student($course, [
        [Marks::column($root, 'Shown', 10), 9],
        [Marks::column($root, 'Hidden', 10, ['release_state' => ReleaseState::Hidden]), 1],
        [Marks::column($root, 'Withheld', 10), ['manual_points' => 1, 'is_withheld' => true, 'withheld_reason' => 'Under investigation']],
        [$quiz('Released'), [...$activity, 'activity_points' => 7, 'activity_released_at' => now()]],
        [$quiz('Not released'), $activity],
        [$quiz('Absent'), ['mark_flag' => 'absent']],
    ]);

    expect(Marks::total($student, $root)->running_fraction)->toBe('0.33333333');

    $seen = Marks::total($student, $root, Audience::Student);
    expect($seen->running_fraction)->toBe('0.53333333')
        ->and($seen->final_fraction)->toBe('0.40000000')
        ->and($seen->counted_items)->toBe(3)
        ->and($seen->total_items)->toBe(6)
        ->and(array_column($seen->breakdown, 'status'))->toBe(['used', 'unreleased', 'unreleased', 'used', 'empty', 'used']);
});

it('leaves an activity out while it is in the recycle bin', function (): void {
    $course = Campus::course();
    $root = Marks::root($course);
    $activity = ContentItem::factory()->in(Campus::section($course))->createOne();
    $student = Marks::student($course, [
        [Marks::column($root, 'Exam', 10), 9],
        [Marks::column($root, 'Quiz', 10, ['content_item_id' => $activity->id, 'name' => null]), ['activity_points' => 1, 'activity_status' => 'final']],
    ]);

    expect(Marks::total($student, $root)->running_fraction)->toBe('0.50000000');
    $activity->update(['deleted_at' => now(), 'position' => null]);
    expect(Marks::total($student, $root)->running_fraction)->toBe('0.90000000');
});

it('keeps the totals of a student who left', function (): void {
    $course = Campus::course();
    $root = Marks::root($course);
    $column = Marks::column($root, 'Exam', 10);
    $student = Marks::student($course, [[$column, 9]]);
    DB::table('course_members')->update(['status' => 'removed']);

    expect(Marks::total($student, $root)->running_fraction)->toBe('0.90000000');
});

it('uses the same number of queries for any class', function (int $students): void {
    ['course' => $course, 'columns' => $columns] = standardGradebook();

    foreach (range(1, $students) as $ignored) {
        Marks::student($course, array_map(null, $columns, [8, 6, 12, 4, 39]));
    }

    $this->expectsDatabaseQueryCount(12);
    resolve(RecomputeCourse::class)->handle($course->id);
})->with([1, 20]);

it('never replaces a newer total and says when it is behind', function (): void {
    $course = Campus::course();
    $root = Marks::root($course);
    $student = Marks::student($course, [[Marks::column($root, 'Exam', 10), 9]]);
    Marks::total($student, $root);
    GradeResult::query()->update(['computed_version' => 5, 'running_fraction' => 0.1]);

    expect(Marks::total($student, $root)->running_fraction)->toBe('0.10000000');

    // A change that arrives while the calculation runs.
    DB::listen(fn ($query) => str_contains($query->sql, 'INSERT INTO grade_results') ? DB::table('gradebooks')->where('input_version', 0)->update(['input_version' => 1]) : null);
    expect(resolve(RecomputeCourse::class)->handle($course->id))->toBeFalse()
        ->and(resolve(RecomputeCourse::class)->handle($course->id))->toBeTrue()
        ->and(Gradebook::query()->sole()->results_version)->toBe(1);
});

it('updates one student at once and keeps the rest of the class valid', function (bool $isFresh): void {
    $course = Campus::course();
    $root = Marks::root($course);
    $column = Marks::column($root, 'Exam', 10);
    $student = Marks::student($course, [[$column, 9]]);
    Gradebook::query()->update(['input_version' => 3, 'results_version' => $isFresh ? 3 : 2]);
    GradeEntry::query()->update(['manual_points' => 5]);

    resolve(Gradebooks::class)->marksChanged($course->id, [$student]);

    $gradebook = Gradebook::query()->sole();
    expect(GradeResult::query()->totals($course->id, [$student], Audience::Staff)->sole()->running_fraction)->toBe('0.50000000')
        ->and($gradebook->input_version)->toBe(4)
        ->and($gradebook->results_version)->toBe($isFresh ? 4 : 2);
})->with(['fresh' => [true], 'old' => [false]]);

it('runs again when it fell behind, and reports a failure', function (): void {
    $course = Campus::course();
    Marks::root($course);
    $job = new RecomputeGradebook($course->id);

    DB::listen(fn ($query) => str_starts_with($query->sql, 'update "gradebooks" set "results_version"') ? DB::table('gradebooks')->where('input_version', 0)->update(['input_version' => 1]) : null);
    Bus::fake([RecomputeGradebook::class]);
    $this->app->call($job->handle(...));
    Bus::assertDispatched(fn (RecomputeGradebook $again): bool => $again->uniqueId() === (string) $course->id);

    $job->failed(new RuntimeException('Broken'));
    expect(Gradebook::query()->sole()->results_error)->toBe(RuntimeException::class);

    // A course can be deleted before its turn comes.
    expect(resolve(RecomputeCourse::class)->handle(999))->toBeTrue();
});
