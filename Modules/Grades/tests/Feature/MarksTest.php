<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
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
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->root = Marks::root($this->course);
    $this->exam = Marks::column($this->root, 'Final exam', 60, ['release_state' => ReleaseState::Hidden]);
    $this->students = [Marks::student($this->course, []), Marks::student($this->course, []), Marks::student($this->course, [])];
    $this->url = "/courses/{$this->course->id}/grades/columns/{$this->exam->id}";
    $this->actingAs($this->teacher);
});

function typed(int $userId, ?string $points, int $version = 0): array
{
    return ['userId' => $userId, 'points' => $points, 'version' => $version];
}

function entry(GradeItem $item, int $userId): ?GradeEntry
{
    return GradeEntry::query()->inColumns([$item->id])->ofStudents([$userId])->first();
}

/**
 * The column of an activity that gave this student 6 of 10.
 */
function activityColumn(Course $course, int $userId, array $mark = []): GradeItem
{
    $activity = ContentItem::factory()->in(Campus::section($course))->createOne(['title' => 'Quiz 1']);
    $item = Marks::column(GradeCategory::query()->root($course->id)->sole(), 'unused', 10, ['content_item_id' => $activity->id, 'name' => null, 'release_state' => ReleaseState::Released]);
    GradeEntry::factory()->createOne(['grade_item_id' => $item->id, 'user_id' => $userId, 'activity_points' => 6, 'activity_status' => 'final', 'activity_released_at' => now(), ...$mark]);

    return $item;
}

it('saves the good marks of a pasted column and explains the others', function (): void {
    [$first, $second, $third] = $this->students;
    $stranger = User::factory()->createOne()->id;

    $response = $this->putJson("{$this->url}/marks", ['marks' => [
        typed($first, '٣٩'), typed($second, '61'), typed($third, 'abc'), typed($stranger, '10'),
    ]])->assertOk();

    expect($response->json('errors'))->toBe([$second => 'The maximum is 60.', $third => 'Type a number, such as 8.5.', $stranger => 'This person is not a student in the course.'])
        ->and($response->json("rows.0.cells.{$this->exam->id}"))->toBe(['points' => '39', 'version' => 1, 'flags' => []])
        // The new total is there at once.
        ->and($response->json('rows.0.official'))->toBe('65')
        ->and(entry($this->exam, $first)?->manual_points)->toBe('39.000')
        ->and(entry($this->exam, $second))->toBeNull();

    $event = GradeEvent::query()->sole();
    expect($event->only(['user_id', 'actor_id', 'actor_role', 'source', 'event_type', 'old_value', 'new_value']))->toBe([
        'user_id' => $first, 'actor_id' => $this->teacher->id, 'actor_role' => 'teacher', 'source' => 'gradebook',
        'event_type' => GradeEventType::MarkSet, 'old_value' => null, 'new_value' => ['points' => '39.000'],
    ]);
    Bus::assertNotDispatched(RecomputeGradebook::class);
});

it('reads the numbers people type here', function (string $typed, ?string $stored): void {
    $response = $this->putJson("{$this->url}/marks", ['marks' => [typed($this->students[0], $typed)]])->assertOk();

    expect(entry($this->exam, $this->students[0])?->manual_points)->toBe($stored)
        ->and($response->json('errors') === [])->toBe($stored !== null);
})->with([
    'Persian digits with an Arabic decimal sign' => ['۱۲٫۵', '12.500'],
    'three decimals' => ['12.125', '12.125'],
    'spaces around it' => [' 7 ', '7.000'],
    'four decimals' => ['1.2345', null],
    'a comma' => ['1,5', null],
    'a negative number' => ['-1', null],
    'an exponent' => ['1e1', null],
]);

it('does not overwrite what another teacher saved in the meantime', function (): void {
    [$student] = $this->students;
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '30')]]);

    $response = $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '20')]]);

    expect($response->json('conflicts'))->toBe([$student])
        ->and($response->json("rows.0.cells.{$this->exam->id}.points"))->toBe('30')
        ->and(entry($this->exam, $student)?->manual_points)->toBe('30.000');

    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '20', 1)]])->assertJsonPath('conflicts', []);
    expect(entry($this->exam, $student)?->only(['manual_points', 'version']))->toBe(['manual_points' => '20.000', 'version' => 2]);
});

it('clears a mark and writes nothing when nothing changed', function (): void {
    [$student] = $this->students;
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '30')]]);
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '30.0', 1)]]);
    expect(GradeEvent::query()->count())->toBe(1);

    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '', 1)]])->assertJsonPath('rows.0.running', null);
    expect(GradeEvent::query()->latest('id')->first()?->only(['event_type', 'old_value', 'new_value']))
        ->toBe(['event_type' => GradeEventType::MarkCleared, 'old_value' => ['points' => '30.000'], 'new_value' => null]);
});

it('tells who can see a new mark only once the column is released', function (): void {
    Event::fake([MarksReleased::class]);
    [$first, $second] = $this->students;
    $this->putJson("{$this->url}/marks", ['marks' => [typed($first, '30')]]);
    Event::assertNotDispatched(MarksReleased::class);

    $this->exam->update(['release_state' => ReleaseState::Released]);
    $this->putJson("{$this->url}/marks", ['marks' => [typed($first, '31', 1), typed($second, '40')]]);
    // The first student had a mark already.
    Event::assertDispatchedTimes(MarksReleased::class, 1);
    Event::assertDispatched(MarksReleased::class, fn (MarksReleased $event): bool => $event->userIds === [$second]);
});

it('keeps typed marks out of activities and locked columns', function (): void {
    [$student] = $this->students;
    $quiz = activityColumn($this->course, $student);

    $this->putJson("/courses/{$this->course->id}/grades/columns/{$quiz->id}/marks", ['marks' => [typed($student, '9', 1)]])->assertJsonValidationErrors(['marks' => 'The activity gives these marks']);

    $this->exam->update(['locked_at' => now()]);
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '9')]])->assertJsonValidationErrors(['marks' => 'locked']);
});

it('overrides the mark of an activity with a reason and takes it back', function (): void {
    [$student] = $this->students;
    $quiz = activityColumn($this->course, $student);
    $url = "/courses/{$this->course->id}/grades/columns/{$quiz->id}/students/{$student}";

    $this->putJson($url, ['action' => 'override', 'version' => 1, 'points' => '7'])->assertJsonValidationErrors('reason');
    $this->putJson($url, ['action' => 'override', 'version' => 1, 'points' => '7', 'reason' => 'bad'])->assertJsonValidationErrors('reason');
    $this->putJson($url, ['action' => 'override', 'version' => 1, 'points' => '11', 'reason' => 'Wrong answer key'])->assertJsonValidationErrors(['points' => 'The maximum is 10.']);

    $this->putJson($url, ['action' => 'override', 'version' => 1, 'points' => '7', 'reason' => 'Wrong answer key'])->assertOk()
        ->assertJsonPath("rows.0.cells.{$quiz->id}", ['points' => '7', 'version' => 2, 'flags' => ['override']]);

    // The quiz is graded again. The override stays, and the teacher sees that something changed.
    resolve(ActivityMarks::class)->record((int) $quiz->content_item_id, [new ActivityMarkData($student, '7.5', ActivityMarkStatus::Final, now()->toImmutable())], 'quiz', null);

    $details = $this->getJson($url)->assertOk();
    expect($details->json('cell'))->toBe(['points' => '7', 'version' => 3, 'flags' => ['override', 'activity_changed']])
        ->and($details->json('activityPoints'))->toBe('7.5')
        ->and($details->json('overrideReason'))->toBe('Wrong answer key')
        ->and($details->json('overriddenBy'))->toBeString()
        ->and($details->json('history'))->toHaveCount(2);

    $this->putJson($url, ['action' => 'clear_override', 'version' => 3, 'reason' => 'Graded again'])->assertOk()
        ->assertJsonPath("rows.0.cells.{$quiz->id}.points", '7.5');
    expect(GradeEvent::query()->latest('id')->first()?->only(['event_type', 'reason', 'old_value', 'new_value']))
        ->toBe(['event_type' => GradeEventType::OverrideCleared, 'reason' => 'Graded again', 'old_value' => ['points' => '7.000'], 'new_value' => ['points' => '7.500']]);
});

it('has no override where the teacher gives the mark', function (): void {
    $this->putJson("{$this->url}/students/{$this->students[0]}", ['action' => 'override', 'version' => 0, 'points' => '7', 'reason' => 'Because I can'])
        ->assertJsonValidationErrors(['points' => 'Type the new mark']);
});

it('excludes a mark with a reason and counts it again', function (): void {
    [$student] = $this->students;
    $url = "{$this->url}/students/{$student}";
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '30')]]);

    $this->putJson($url, ['action' => 'exclude', 'version' => 1])->assertJsonValidationErrors('reason');
    $this->putJson($url, ['action' => 'exclude', 'version' => 1, 'reason' => 'Medical report', 'isReasonVisible' => true])->assertOk()
        ->assertJsonPath("rows.0.cells.{$this->exam->id}.flags", ['excluded'])->assertJsonPath('rows.0.running', null);
    $this->getJson($url)->assertJsonPath('excludedReason', 'Medical report')->assertJsonPath('isReasonVisible', true);

    $this->putJson($url, ['action' => 'include', 'version' => 2, 'reason' => 'Report was not valid'])->assertOk()
        ->assertJsonPath("rows.0.cells.{$this->exam->id}.flags", [])->assertJsonPath('rows.0.running', '50');
});

it('counts an absent student as 0 until the teacher takes that back', function (): void {
    [$student] = $this->students;
    $url = "{$this->url}/students/{$student}";

    $this->putJson($url, ['action' => 'mark_absent', 'version' => 0])->assertOk()
        ->assertJsonPath("rows.0.cells.{$this->exam->id}", ['points' => '0', 'version' => 1, 'flags' => ['absent']])->assertJsonPath('rows.0.running', '0');
    $this->putJson($url, ['action' => 'clear_absent', 'version' => 1])->assertOk()->assertJsonPath('rows.0.running', null);

    // Typing a mark also ends the absence.
    $this->putJson($url, ['action' => 'mark_absent', 'version' => 2]);
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '30', 3)]])->assertJsonPath("rows.0.cells.{$this->exam->id}.flags", []);
    expect(GradeEvent::query()->latest('id')->first()?->old_value)->toBe(['flag' => 'absent']);
});

it('gives the activity its mark back after an absence', function (): void {
    [$student] = $this->students;
    $quiz = activityColumn($this->course, $student);
    $url = "/courses/{$this->course->id}/grades/columns/{$quiz->id}/students/{$student}";

    $this->putJson($url, ['action' => 'mark_absent', 'version' => 1])->assertJsonPath("rows.0.cells.{$quiz->id}.points", '0');
    $this->putJson($url, ['action' => 'clear_absent', 'version' => 2])->assertJsonPath("rows.0.cells.{$quiz->id}.points", '6');
    $this->putJson($url, ['action' => 'override', 'version' => 3, 'points' => '7', 'reason' => 'Wrong answer key']);
    $this->putJson($url, ['action' => 'mark_absent', 'version' => 4])->assertJsonPath("rows.0.cells.{$quiz->id}.flags", ['absent']);
});

it('holds a mark back from one student and shows it later', function (): void {
    Event::fake([MarksReleased::class]);
    $this->exam->update(['release_state' => ReleaseState::Released]);
    [$student] = $this->students;
    $url = "{$this->url}/students/{$student}";

    $this->putJson($url, ['action' => 'withhold', 'version' => 0, 'reason' => 'Under investigation'])->assertOk();
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '30', 1)]])->assertJsonPath("rows.0.cells.{$this->exam->id}.flags", ['withheld']);
    Event::assertNotDispatched(MarksReleased::class);
    $this->getJson($url)->assertJsonPath('withheldReason', 'Under investigation');

    $this->putJson($url, ['action' => 'unwithhold', 'version' => 2])->assertOk();
    Event::assertDispatched(MarksReleased::class, fn (MarksReleased $event): bool => $event->userIds === [$student]);
});

it('saves feedback, also when the column is locked', function (): void {
    [$student] = $this->students;
    $url = "{$this->url}/students/{$student}";
    $this->exam->update(['locked_at' => now()]);

    $this->putJson($url, ['action' => 'feedback', 'version' => 0, 'feedback' => 'Well argued.'])->assertOk()->assertJsonPath("rows.0.cells.{$this->exam->id}.flags", ['feedback']);
    $this->getJson($url)->assertJsonPath('feedback', 'Well argued.');
    $this->putJson($url, ['action' => 'feedback', 'version' => 1, 'feedback' => null])->assertJsonPath("rows.0.cells.{$this->exam->id}.flags", []);
    $this->putJson($url, ['action' => 'mark_absent', 'version' => 2])->assertJsonValidationErrors(['action' => 'locked']);
});

it('refuses a change of a stranger or of an old version', function (): void {
    $this->putJson("{$this->url}/students/".User::factory()->createOne()->id, ['action' => 'mark_absent', 'version' => 0])->assertJsonValidationErrors('action');
    $this->putJson("{$this->url}/students/{$this->students[0]}", ['action' => 'mark_absent', 'version' => 4])->assertJsonValidationErrors(['version' => 'Someone else']);
    $this->getJson("{$this->url}/students/{$this->students[0]}")->assertJsonPath('cell', ['points' => null, 'version' => 0, 'flags' => []]);
});

it('lets only teachers change marks', function (CourseRole $role, int $read, int $write): void {
    [$student] = $this->students;
    $this->actingAs(Campus::member($this->course, $role));

    $this->getJson("{$this->url}/students/{$student}")->assertStatus($read);
    $this->putJson("{$this->url}/marks", ['marks' => [typed($student, '9')]])->assertStatus($write);
    $this->putJson("{$this->url}/students/{$student}", ['action' => 'mark_absent', 'version' => 0])->assertStatus($write);
})->with([[CourseRole::Assistant, 200, 403], [CourseRole::Student, 403, 403]]);

it('refuses marks in an archived course and in a column of another course', function (): void {
    $other = Marks::column(Marks::root(Campus::course()), 'Elsewhere', 10);
    $this->putJson("/courses/{$this->course->id}/grades/columns/{$other->id}/marks", ['marks' => [typed($this->students[0], '9')]])->assertNotFound();

    $this->course->update(['archived_at' => now()]);
    $this->putJson("{$this->url}/marks", ['marks' => [typed($this->students[0], '9')]])->assertForbidden();
});
