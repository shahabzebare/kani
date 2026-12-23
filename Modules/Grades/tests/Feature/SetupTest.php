<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\TestResponse;
use Modules\Courses\Actions\DeleteItem;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeEvent;
use Modules\Grades\Models\GradeItem;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Marks;

beforeEach(function (): void {
    Bus::fake([RecomputeGradebook::class]);
    $this->course = Campus::course();
    $this->actingAs(Campus::member($this->course, CourseRole::Teacher))->from('/back');
    $this->root = Marks::root($this->course);
    $this->url = "/courses/{$this->course->id}/grades";
});

/**
 * A complete form for a column made by hand.
 */
function columnForm(GradeCategory $category, array $changes = []): array
{
    return ['categoryId' => $category->id, 'name' => 'Lab', 'maxPoints' => '10', 'passPoints' => null, 'weight' => null, 'code' => null, 'isExtraCredit' => false, 'countsTowardsTotal' => true, ...$changes];
}

function lastEvent(): GradeEvent
{
    return GradeEvent::query()->latest('id')->firstOrFail();
}

it('builds the standard 40/60 gradebook', function (): void {
    $this->put("{$this->url}/categories/{$this->root->id}", ['aggregation' => 'weighted'])->assertRedirect('/back')->assertInertiaFlash('toast', 'Saved.');
    $this->post("{$this->url}/categories", ['name' => 'Coursework', 'aggregation' => 'points', 'weight' => '٤٠'])->assertSessionHasNoErrors();
    $work = GradeCategory::query()->where('parent_id', $this->root->id)->sole();
    $this->post("{$this->url}/columns", columnForm($work, ['name' => 'Quiz 1']))->assertSessionHasNoErrors();
    $this->post("{$this->url}/columns", columnForm($work, ['name' => 'Midterm', 'maxPoints' => '30']))->assertSessionHasNoErrors();
    $this->post("{$this->url}/columns", columnForm($this->root, ['name' => 'Final exam', 'maxPoints' => '60', 'weight' => '60', 'code' => 'FINAL', 'passPoints' => '30']))->assertSessionHasNoErrors();

    $this->get("{$this->url}/setup")->assertInertia(fn ($page) => $page->component('Grades::Setup')
        ->where('canEdit', true)
        ->where('course.id', $this->course->id)
        ->where('letters.0', ['label' => 'Excellent', 'from' => '90', 'isPass' => true])
        ->has('gradebook', fn ($book) => $book->where('maxPoints', '100')->where('passPercent', '50')->where('isUpdating', true)->where('hasFailed', false)->etc())
        ->where('gradebook.parts', fn (Collection $parts): bool => $parts->map(fn (array $part): array => [$part['title'], $part['depth'], $part['share'], $part['weight'], $part['isShown']])->all() === [
            ['Course total', 0, '100', null, true],
            ['Coursework', 1, '40', '40', true],
            ['Quiz 1', 2, '10', null, false],
            ['Midterm', 2, '30', null, false],
            ['Final exam', 1, '60', '60', false],
        ])
        ->where('gradebook.parts.0.category', ['aggregation' => 'weighted', 'dropLowest' => 0, 'dropsLowest' => false, 'sum' => '100'])
        ->where('gradebook.parts.1.category.sum', '40')
        ->where('gradebook.parts.4.item', ['maxPoints' => '60', 'passPoints' => '30', 'code' => 'FINAL', 'isManual' => true, 'isExtraCredit' => false, 'countsTowardsTotal' => true, 'isLocked' => false, 'lockAt' => null]));
    Bus::assertDispatched(RecomputeGradebook::class);
});

it('keeps what a wrong form asks for out of the gradebook', function (array $changes, string $field): void {
    Marks::column($this->root, 'Taken', 10, ['code' => 'TAKEN']);

    $this->post("{$this->url}/columns", columnForm($this->root, $changes))->assertSessionHasErrors($field);
    expect(GradeItem::query()->count())->toBe(1);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no maximum' => [['maxPoints' => ''], 'maxPoints'],
    'a maximum of 0' => [['maxPoints' => '0'], 'maxPoints'],
    'a pass mark above the maximum' => [['passPoints' => '11'], 'passPoints'],
    'a code with a space' => [['code' => 'A B'], 'code'],
    'a code that exists' => [['code' => 'TAKEN'], 'code'],
    'a category of another course' => [['categoryId' => 0], 'categoryId'],
    'a wrong date' => [['lockAt' => 'tomorrow'], 'lockAt'],
]);

it('changes a column and keeps only the differences in the history', function (): void {
    $work = Marks::category($this->root, 'Coursework');
    $lab = Marks::column($this->root, 'Lab', 10);

    $this->put("{$this->url}/columns/{$lab->id}", columnForm($work, ['lockAt' => '2027-02-01T00:00']))->assertSessionHasNoErrors();
    expect(lastEvent()->only(['event_type', 'grade_item_id', 'old_value', 'new_value']))->toBe([
        'event_type' => GradeEventType::ItemChanged, 'grade_item_id' => $lab->id,
        'old_value' => ['lock_at' => null, 'category_id' => $this->root->id],
        'new_value' => ['lock_at' => '2027-01-31T21:00:00.000000Z', 'category_id' => $work->id],
    ]);

    // Someone who works in another language gives the column one new name for everyone.
    $this->withUnencryptedCookie('locale', 'ar');
    app()->setLocale('ar');
    $this->put("{$this->url}/columns/{$lab->id}", columnForm($work, ['name' => 'مختبر']));
    expect($lab->refresh()->name)->toHaveCount(1)->toContain('مختبر');
});

it('writes nothing when a form changes nothing', function (): void {
    $lab = Marks::column($this->root, 'Lab', 10);
    $this->put("{$this->url}/columns/{$lab->id}", columnForm($this->root));

    expect(GradeEvent::query()->count())->toBe(0);
});

it('asks what happens to the marks when the maximum changes', function (): void {
    $lab = Marks::column($this->root, 'Lab', 10);
    $student = Marks::student($this->course, [[$lab, 6]]);
    $points = fn (): ?string => GradeEntry::query()->ofStudents([$student])->sole()->manual_points;
    $save = fn (array $changes): TestResponse => $this->put("{$this->url}/columns/{$lab->id}", columnForm($this->root, $changes));

    $save(['maxPoints' => '20'])->assertSessionHasErrors('maxChange');
    $save(['maxPoints' => '5', 'maxChange' => 'keep'])->assertSessionHasErrors(['maxPoints' => 'Marks above the new maximum: 1. Change them first.']);
    $save(['maxPoints' => '20', 'maxChange' => 'rescale'])->assertSessionHasErrors('reason');

    $save(['maxPoints' => '20', 'maxChange' => 'keep'])->assertSessionHasNoErrors();
    expect($points())->toBe('6.000');

    $save(['maxPoints' => '30', 'maxChange' => 'rescale', 'reason' => 'The lab is out of 30'])->assertSessionHasNoErrors();
    expect($points())->toBe('9.000')
        ->and(GradeEvent::query()->where('event_type', GradeEventType::MaxRescaled)->sole()->only(['user_id', 'old_value', 'new_value', 'reason']))->toBe([
            'user_id' => $student, 'old_value' => ['points' => 6.0, 'max_points' => 20.0], 'new_value' => ['points' => 9.0, 'max_points' => 30], 'reason' => 'The lab is out of 30',
        ]);

    $lab->update(['locked_at' => now()]);
    $save(['maxPoints' => '40', 'maxChange' => 'keep'])->assertSessionHasErrors(['maxPoints' => 'This column is locked.']);
});

it('changes the maximum of an empty column without a question', function (): void {
    $lab = Marks::column($this->root, 'Lab', 10);
    $this->put("{$this->url}/columns/{$lab->id}", columnForm($this->root, ['maxPoints' => '20']))->assertSessionHasNoErrors();

    expect($lab->refresh()->max_points)->toBe('20.000');
});

it('leaves the name and maximum of an activity to the activity', function (): void {
    $activity = ContentItem::factory()->in(Campus::section($this->course))->createOne(['title' => 'Essay']);
    $essay = Marks::column($this->root, 'unused', 10, ['content_item_id' => $activity->id, 'name' => null]);

    $this->put("{$this->url}/columns/{$essay->id}", columnForm($this->root, ['maxPoints' => '99', 'weight' => '5', 'countsTowardsTotal' => false]))->assertSessionHasNoErrors();
    expect($essay->refresh()->only(['name', 'max_points', 'weight', 'counts_towards_total']))->toBe(['name' => null, 'max_points' => '10.000', 'weight' => '5.0000', 'counts_towards_total' => false]);

    $this->delete("{$this->url}/columns/{$essay->id}")->assertSessionHasErrors('column');
});

it('deletes a column and keeps its marks', function (): void {
    $lab = Marks::column($this->root, 'Lab', 10);
    Marks::student($this->course, [[$lab, 6]]);
    $lab->update(['locked_at' => now()]);
    $this->delete("{$this->url}/columns/{$lab->id}")->assertSessionHasErrors('column');

    $lab->update(['locked_at' => null]);
    $this->delete("{$this->url}/columns/{$lab->id}")->assertInertiaFlash('toast', 'Deleted.');
    expect(GradeEntry::query()->count())->toBe(1)->and(lastEvent()->event_type)->toBe(GradeEventType::ItemRemoved);
    $this->get("{$this->url}/setup")->assertInertia(fn ($page) => $page->has('gradebook.parts', 1));
    $this->delete("{$this->url}/columns/{$lab->id}")->assertNotFound();
});

it('starts a weighted category with weights that change nothing', function (): void {
    $quizzes = Marks::category($this->root, 'Quizzes');
    Marks::column($quizzes, 'Quiz 1', 10);
    Marks::column($quizzes, 'Quiz 2', 30);
    $bonus = Marks::column($quizzes, 'Bonus', 4, ['is_extra_credit' => true]);

    $this->put("{$this->url}/categories/{$quizzes->id}", ['name' => 'Quizzes', 'parentId' => $this->root->id, 'aggregation' => 'weighted'])->assertSessionHasNoErrors();
    expect(GradeItem::query()->orderBy('id')->pluck('weight')->all())->toBe(['25.0000', '75.0000', '10.0000'])
        ->and(lastEvent()->only(['event_type', 'old_value', 'new_value']))->toBe(['event_type' => GradeEventType::CategoryChanged,
            'old_value' => ['aggregation' => 'points', 'category_id' => $quizzes->id], 'new_value' => ['aggregation' => 'weighted', 'category_id' => $quizzes->id]]);

    // Weights that a teacher gave before stay.
    $quizzes->refresh()->update(['aggregation' => Aggregation::Points]);
    $bonus->update(['weight' => 3]);
    $this->put("{$this->url}/categories/{$quizzes->id}", ['name' => 'Quizzes', 'parentId' => $this->root->id, 'aggregation' => 'weighted']);
    expect($bonus->refresh()->weight)->toBe('3.0000');
});

it('saves the weights of a category together', function (): void {
    $work = Marks::category($this->root, 'Coursework', ['weight' => 50]);
    $exam = Marks::column($this->root, 'Final exam', 60, ['weight' => 50]);
    $url = "{$this->url}/categories/{$this->root->id}/weights";

    $this->put($url, ['weights' => ["category{$work->id}" => '40']])->assertSessionHasErrors('weights');

    $this->root->update(['aggregation' => Aggregation::Weighted]);
    $this->put($url, ['weights' => ["category{$work->id}" => '-1']])->assertSessionHasErrors("weights.category{$work->id}");
    $this->put($url, ['weights' => ["category{$work->id}" => '٤٠', "item{$exam->id}" => '60']])->assertSessionHasNoErrors();
    expect([$work->refresh()->weight, $exam->refresh()->weight])->toBe(['40.0000', '60.0000'])->and(GradeEvent::query()->count())->toBe(2);

    // Only what is different is written.
    $this->put($url, ['weights' => ["category{$work->id}" => '40.0', "item{$exam->id}" => '61']]);
    expect(GradeEvent::query()->count())->toBe(3)->and(lastEvent()->new_value)->toBe(['weight' => '61.0000']);
});

it('refuses weights that are not a list', function (): void {
    $this->put("{$this->url}/categories/{$this->root->id}/weights", ['weights' => 'all'])->assertSessionHasErrors('weights');
    $this->put("{$this->url}/categories/{$this->root->id}/weights", ['weights' => ['item1' => ['x']]])->assertSessionHasErrors('weights.item1');
});

it('drops the lowest marks only where that is fair', function (): void {
    $quizzes = Marks::category($this->root, 'Quizzes');
    [$first] = [Marks::column($quizzes, 'Quiz 1', 10), Marks::column($quizzes, 'Quiz 2', 10)];
    $save = fn (string $drop): TestResponse => $this->put("{$this->url}/categories/{$quizzes->id}", ['name' => 'Quizzes', 'parentId' => $this->root->id, 'aggregation' => 'points', 'dropLowest' => $drop]);

    $save('2')->assertSessionHasErrors(['dropLowest' => 'At least one mark must stay.']);
    $save('1')->assertSessionHasNoErrors();
    $this->put("{$this->url}/columns/{$first->id}", columnForm($quizzes, ['isExtraCredit' => true]))->assertSessionHasErrors('isExtraCredit');

    // A different maximum turns the rule off, and the page can say so.
    Marks::column($quizzes, 'Quiz 3', 20);
    $save('1')->assertSessionHasErrors('dropLowest');
    $this->get("{$this->url}/setup")->assertInertia(fn ($page) => $page->where('gradebook.parts.1.category.dropLowest', 1)->where('gradebook.parts.1.category.dropsLowest', false));
});

it('nests categories at most two levels', function (): void {
    $one = Marks::category($this->root, 'One');
    $two = Marks::category($one, 'Two');
    $other = Marks::category($this->root, 'Other');
    $form = fn (?int $parentId): array => ['name' => 'Moved', 'parentId' => $parentId, 'aggregation' => 'points'];

    $this->post("{$this->url}/categories", $form($two->id))->assertSessionHasErrors(['parentId' => 'Categories can be nested at most 2 levels.']);
    $this->put("{$this->url}/categories/{$one->id}", $form($other->id))->assertSessionHasErrors('parentId');
    $this->put("{$this->url}/categories/{$one->id}", $form($two->id))->assertSessionHasErrors(['parentId' => "A category can't be inside itself."]);
    $this->post("{$this->url}/categories", $form(0))->assertSessionHasErrors(['parentId' => 'Choose a category of this course.']);
    $this->post("{$this->url}/categories", ['aggregation' => 'points'])->assertSessionHasErrors('name');

    $this->put("{$this->url}/categories/{$two->id}", $form($other->id))->assertSessionHasNoErrors();
    expect($two->refresh()->only(['parent_id', 'name']))->toBe(['parent_id' => $other->id, 'name' => ['en' => 'Moved']]);
});

it('deletes an empty category and keeps activities from the recycle bin', function (): void {
    $work = Marks::category($this->root, 'Coursework');
    $lab = Marks::column($work, 'Lab', 10);
    $activity = ContentItem::factory()->in(Campus::section($this->course))->createOne();
    $essay = Marks::column($work, 'unused', 10, ['content_item_id' => $activity->id, 'name' => null]);
    resolve(DeleteItem::class)->handle($activity, User::factory()->createOne()->id);

    $this->delete("{$this->url}/categories/{$this->root->id}")->assertSessionHasErrors('category');
    $this->delete("{$this->url}/categories/{$work->id}")->assertSessionHasErrors(['category' => 'Move or delete what is in this category first.']);

    $lab->update(['deleted_at' => now()]);
    $this->delete("{$this->url}/categories/{$work->id}")->assertInertiaFlash('toast', 'Deleted.');
    expect($essay->refresh()->category_id)->toBe($this->root->id)->and(lastEvent()->event_type)->toBe(GradeEventType::CategoryRemoved);
    $this->delete("{$this->url}/categories/{$work->id}")->assertNotFound();
});

it('moves columns and categories in one order', function (): void {
    $lab = Marks::column($this->root, 'Lab', 10);
    $work = Marks::category($this->root, 'Coursework', ['position' => 1]);
    $exam = Marks::column($this->root, 'Exam', 60);
    $order = fn (): array => array_column(array_slice($this->get("{$this->url}/setup")->inertiaProps('gradebook.parts'), 1), 'title');
    expect($order())->toBe(['Lab', 'Coursework', 'Exam']);

    $this->put("{$this->url}/categories/{$work->id}/position", ['up' => true]);
    expect($order())->toBe(['Coursework', 'Lab', 'Exam']);
    $this->put("{$this->url}/columns/{$lab->id}/position", ['up' => false]);
    expect($order())->toBe(['Coursework', 'Exam', 'Lab']);

    // Already at the end.
    $this->put("{$this->url}/columns/{$lab->id}/position", ['up' => false])->assertRedirect('/back');
    expect($order())->toBe(['Coursework', 'Exam', 'Lab']);
});

it('changes the settings of the gradebook', function (): void {
    $this->put("{$this->url}/settings", ['maxPoints' => '٥٠', 'passPercent' => '', 'displayDecimals' => 1, 'allowOverMax' => true])->assertInertiaFlash('toast', 'Saved.');

    expect(Gradebook::query()->sole()->only(['max_points', 'pass_percent', 'display_decimals', 'allow_over_max']))->toBe(['max_points' => '50.000', 'pass_percent' => null, 'display_decimals' => 1, 'allow_over_max' => true])
        ->and(lastEvent()->old_value)->toBe(['max_points' => '100.000', 'pass_percent' => '50.0000', 'allow_over_max' => false, 'display_decimals' => 2]);

    $this->put("{$this->url}/settings", ['maxPoints' => '50', 'passPercent' => '', 'displayDecimals' => 1, 'allowOverMax' => true]);
    expect(GradeEvent::query()->count())->toBe(1);
    $this->put("{$this->url}/settings", ['maxPoints' => '0', 'passPercent' => '101', 'displayDecimals' => 4, 'allowOverMax' => true])->assertSessionHasErrors(['maxPoints', 'passPercent', 'displayDecimals']);
});

it('calculates again after a failure', function (): void {
    Gradebook::query()->update(['results_error' => 'RuntimeException']);
    $this->get("{$this->url}/setup")->assertInertia(fn ($page) => $page->where('gradebook.hasFailed', true)->where('gradebook.isUpdating', false));

    $this->post("{$this->url}/retry")->assertRedirect('/back');
    $this->get("{$this->url}/setup")->assertInertia(fn ($page) => $page->where('gradebook.hasFailed', false)->where('gradebook.isUpdating', true));
    Bus::assertDispatched(RecomputeGradebook::class);
});

it('shows the setup to assistants and lets only teachers change it', function (): void {
    $lab = Marks::column($this->root, 'Lab', 10);
    $this->actingAs(Campus::member($this->course, CourseRole::Assistant));
    $this->get("{$this->url}/setup")->assertInertia(fn ($page) => $page->where('canEdit', false));

    $this->post("{$this->url}/columns", columnForm($this->root))->assertForbidden();
    $this->put("{$this->url}/columns/{$lab->id}", columnForm($this->root))->assertForbidden();
    $this->post("{$this->url}/categories", ['name' => 'X', 'aggregation' => 'points'])->assertForbidden();
    $this->put("{$this->url}/categories/{$this->root->id}", ['aggregation' => 'points'])->assertForbidden();
    $this->put("{$this->url}/settings", ['maxPoints' => '50', 'passPercent' => '', 'displayDecimals' => 1, 'allowOverMax' => true])->assertForbidden();
    $this->post("{$this->url}/retry")->assertForbidden();

    $this->actingAs(Campus::member($this->course, CourseRole::Student))->get("{$this->url}/setup")->assertForbidden();
    $this->actingAs(User::factory()->createOne())->get("{$this->url}/setup")->assertNotFound();
});
