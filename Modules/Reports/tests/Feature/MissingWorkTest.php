<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Models\User;
use Tests\Support\Agenda;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Sheet;

/**
 * @return array<int, array<string, string>> what each listed student misses: the state by title
 */
function missing(string $query = ''): array
{
    $rows = test()->actingAs(test()->teacher)->get(test()->url.$query)->assertOk()->inertiaProps('rows');

    return array_combine(array_column(array_column($rows, 'person'), 'id'), array_map(fn (array $row): array => array_column($row['items'], 'state', 'title'), $rows));
}

beforeEach(function (): void {
    $this->travelTo('2026-12-20 09:00:00');
    $this->course = Campus::course(['code' => 'CS 301', 'title' => 'Databases']);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->avin = Campus::member($this->course, CourseRole::Student);
    $this->url = "/courses/{$this->course->id}/reports/missing";
});

it('counts work as handed in once it is submitted or graded', function (): void {
    $due = ['due_at' => now()->subDay()];
    $submitted = Coursework::assignment($this->course, $due, item: ['title' => 'Submitted']);
    $graded = Coursework::assignment($this->course, $due, item: ['title' => 'Graded']);
    $draft = Coursework::assignment($this->course, $due, item: ['title' => 'Draft']);
    $returned = Coursework::assignment($this->course, $due, item: ['title' => 'Returned']);
    Coursework::assignment($this->course, $due, item: ['title' => 'Nothing']);
    Coursework::submission($submitted, $this->avin);
    Coursework::grade(Coursework::submission($graded, $this->avin, ['status' => SubmissionStatus::Draft, 'submitted_at' => null]), 12);
    Coursework::submission($draft, $this->avin, ['status' => SubmissionStatus::Draft, 'submitted_at' => null]);
    Coursework::submission($returned, $this->avin, ['status' => SubmissionStatus::Reopened]);

    expect(missing())->toEqual([$this->avin->id => ['Draft' => 'draft', 'Returned' => 'returned', 'Nothing' => 'nothing']]);
});

it('counts a quiz once an attempt is finished', function (): void {
    foreach (['Finished' => 'graded', 'Running' => 'in_progress', 'Untouched' => null, 'Tried' => 'preview'] as $title => $state) {
        $quiz = Agenda::quiz($this->course, ['closes_at' => now()->subHour()], ['title' => $title]);

        if ($state !== null) {
            Agenda::attempt($quiz, $this->avin, $state === 'preview' ? 'graded' : $state, $state === 'preview' ? ['is_preview' => true, 'number' => 0] : []);
        }
    }

    expect(missing())->toEqual([$this->avin->id => ['Running' => 'started', 'Untouched' => 'nothing', 'Tried' => 'nothing']]);
});

it('leaves out what students cannot see or need not do', function (): void {
    $past = ['due_at' => now()->subDay()];
    Coursework::assignment($this->course, $past, item: ['title' => 'Hidden', 'is_visible' => false]);
    Coursework::assignment($this->course, $past, item: ['title' => 'Deleted', 'deleted_at' => now(), 'position' => null]);
    Coursework::assignment($this->course, [...$past, 'accepts_files' => false, 'accepts_text' => false], item: ['title' => 'On paper']);
    Coursework::assignment($this->course, ['due_at' => now()->addDay()], item: ['title' => 'Later']);
    Coursework::assignment($this->course, item: ['title' => 'Without a date']);
    $excused = Coursework::assignment($this->course, $past, item: ['title' => 'Excused']);
    $column = DB::table('grade_items')->where('content_item_id', $excused->id)->value('id');
    DB::table('grade_entries')->insert(['grade_item_id' => $column, 'user_id' => $this->avin->id, 'is_excluded' => true, 'excluded_reason' => 'Was ill']);

    expect(missing())->toBe([]);
});

it('lists only active students, those who miss the most first', function (): void {
    $first = Coursework::assignment($this->course, ['due_at' => now()->subDays(2)], item: ['title' => 'First']);
    Coursework::assignment($this->course, ['due_at' => now()->subDay()], item: ['title' => 'Second']);
    Coursework::submission($first, $this->avin);
    $zana = Campus::member($this->course, CourseRole::Student);
    Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
    Campus::member($this->course, CourseRole::Student, ['ends_at' => now()->subYear()]);
    Campus::member($this->course, CourseRole::Student, ['starts_at' => now()->addYear()]);
    Campus::member($this->course, CourseRole::Assistant);

    expect(missing())->toBe([$zana->id => ['First' => 'nothing', 'Second' => 'nothing'], $this->avin->id => ['Second' => 'nothing']]);
});

it('shows one activity also before its date, and the way to its work', function (): void {
    $later = Coursework::assignment($this->course, ['due_at' => now()->addDay()], item: ['title' => 'Later']);
    $quiz = Agenda::quiz($this->course, ['closes_at' => now()->subHour()]);
    Coursework::assignment($this->course, ['opens_at' => now()->addHour(), 'due_at' => now()->addDays(3)], item: ['title' => 'Not open']);

    expect(missing("?item={$later->id}"))->toBe([$this->avin->id => ['Later' => 'nothing']]);
    $this->get("{$this->url}?item={$later->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Reports::CourseMissing')
        ->where('item', $later->id)
        ->where('workUrl', "/assignments/{$later->id}/submissions?filter=not_submitted")
        ->where('activities', [
            ['id' => $quiz, 'type' => 'quiz', 'title' => 'Midterm', 'dueAt' => now()->subHour()->toIso8601String(), 'isDue' => true, 'missing' => 1],
            ['id' => $later->id, 'type' => 'assignment', 'title' => 'Later', 'dueAt' => now()->addDay()->toIso8601String(), 'isDue' => false, 'missing' => 1],
        ]));
    $this->get("{$this->url}?item={$quiz}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('workUrl', "/quizzes/{$quiz}/results"));
    $this->get("{$this->url}?item=999")->assertNotFound();
});

it('pages long lists with the same number of queries', function (): void {
    Coursework::assignment($this->course, ['due_at' => now()->subDay()]);
    CourseMember::factory()->count(55)->create(['user_id' => User::factory(), 'course_id' => $this->course->id, 'role' => CourseRole::Student]);
    $this->actingAs($this->teacher);
    $this->expectsDatabaseQueryCount(9);

    $this->get("{$this->url}?page=2")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->has('rows', 6)
        ->where('students', 56)
        ->where('pages', ['page' => 2, 'perPage' => 50, 'total' => 56]));
});

it('hides student numbers and grade pages from those who may not see them', function (): void {
    Coursework::assignment($this->course, ['due_at' => now()->subDay()]);
    $this->avin->update(['student_number' => '2026-1']);

    $this->actingAs($this->teacher)->get($this->url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('canExport', true)
        ->where('rows.0.person', ['id' => $this->avin->id, 'name' => resolve(UserDirectory::class)->findMany([$this->avin->id])[$this->avin->id]->name, 'studentNumber' => '2026-1', 'url' => "/courses/{$this->course->id}/grades/students/{$this->avin->id}"]));
    $this->actingAs(Campus::member($this->course, CourseRole::Viewer))->get($this->url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('canExport', false)
        ->where('rows.0.person.studentNumber', null));
    $this->get("{$this->url}/export")->assertForbidden();
});

it('exports the list with what it means, and never runs a name as a formula', function (): void {
    $this->avin->update(['student_number' => '0042', 'given_name' => '=1+1']);
    $draft = Coursework::assignment($this->course, ['due_at' => now()->subDays(2)], item: ['title' => 'Draft']);
    $quiz = Agenda::quiz($this->course, ['closes_at' => now()->subHour()]);
    Coursework::submission($draft, $this->avin, ['status' => SubmissionStatus::Draft, 'submitted_at' => null]);

    $response = $this->actingAs($this->teacher)->get("{$this->url}/export")->assertOk()->assertDownload('not-handed-in-CS-301-2026-12-20.xlsx');
    $sheets = Sheet::read($response);
    expect($sheets['Work not handed in'])->toBe([
        ['Student number', 'Student', 'Not handed in', 'Work'],
        ['0042', resolve(UserDirectory::class)->findMany([$this->avin->id])[$this->avin->id]->name, 2, 'Draft (Draft), Midterm'],
    ])->and($sheets['About'][1])->toBe(['CS 301 · Databases', ''])
        ->and($sheets['About'][3][1]->format('Y-m-d H:i'))->toBe('2026-12-20 12:00');

    $one = Sheet::read($this->get("{$this->url}/export?item={$quiz}"));
    expect($one['About'][1])->toBe(['CS 301 · Databases · Midterm', ''])->and($one['About'][2][0])->toStartWith('Students who haven');
});
