<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Models\User;
use Tests\Support\Agenda;
use Tests\Support\Campus;
use Tests\Support\Coursework;

/**
 * @return array<string, mixed>
 */
function deadlines(User $user, string $query = ''): array
{
    return json_decode((string) json_encode(test()->actingAs($user)->get("/deadlines{$query}")->assertOk()->inertiaProps()), true, flags: JSON_THROW_ON_ERROR);
}

beforeEach(function (): void {
    $this->travelTo('2026-12-20 09:00:00');
    $this->course = Campus::course(['code' => 'CS 301']);
    $this->student = Campus::member($this->course, CourseRole::Student);
});

it('sorts every deadline into its view', function (): void {
    Coursework::assignment($this->course, ['due_at' => now()->subDays(40)], item: ['title' => 'Overdue']);
    Coursework::assignment($this->course, ['due_at' => now()->subDays(40), 'cutoff_at' => now()->subDays(39)], item: ['title' => 'Missed']);
    $done = Coursework::assignment($this->course, ['due_at' => now()->addDays(7)], item: ['title' => 'Done']);
    Coursework::submission($done, $this->student, ['status' => 'submitted', 'submitted_at' => now()]);
    $graded = Coursework::assignment($this->course, ['due_at' => now()->subDays(3), 'accepts_files' => false], item: ['title' => 'Graded']);
    Coursework::grade(Coursework::submission($graded, $this->student, ['status' => 'new']), 5, ['graded_at' => now(), 'released_at' => now()]);
    Agenda::quiz($this->course, ['opens_at' => now()->addDays(8), 'closes_at' => now()->addDays(9)], ['title' => 'In 8 days']);
    Coursework::assignment($this->course, ['due_at' => now()->addDays(31)], item: ['title' => 'In 31 days']);
    Agenda::quiz($this->course, ['opens_at' => now()->subDay(), 'closes_at' => now()->subHour()], ['title' => 'Missed quiz']);

    $titles = fn (string $view): array => array_column(deadlines($this->student, "?view={$view}")['rows'], 'status', 'title');

    expect($titles('overdue'))->toBe(['Overdue' => 'overdue'])
        ->and($titles('week'))->toBe(['Done' => 'submitted'])
        ->and($titles('month'))->toBe(['Done' => 'submitted', 'In 8 days' => 'open'])
        ->and($titles('all'))->toBe(['Overdue' => 'overdue', 'Done' => 'submitted', 'In 8 days' => 'open', 'In 31 days' => 'open'])
        ->and($titles('past'))->toBe(['Missed quiz' => 'missed', 'Graded' => 'graded', 'Missed' => 'missed'])
        ->and(deadlines($this->student))->toMatchArray(['view' => 'all', 'counts' => ['overdue' => 1, 'week' => 1, 'month' => 2], 'pages' => ['page' => 1, 'perPage' => 25, 'total' => 4]]);
});

it('stops asking for overdue work two weeks after its term has ended', function (): void {
    $this->course->update(['term_id' => AcademicTerm::factory()->createOne(['starts_on' => '2026-02-01', 'ends_on' => '2026-12-19'])->id]);
    Coursework::assignment($this->course, ['due_at' => now()->subDays(13)], item: ['title' => 'Recent']);
    Coursework::assignment($this->course, ['due_at' => now()->subDays(15)], item: ['title' => 'Old']);

    expect(array_column(deadlines($this->student, '?view=overdue')['rows'], 'title'))->toBe(['Recent'])
        ->and(array_column(deadlines($this->student, '?view=past')['rows'], 'title'))->toBe(['Old']);
});

it('shows teachers the dates of their courses', function (): void {
    Coursework::assignment($this->course, ['due_at' => now()->addDay()]);
    Agenda::quiz($this->course, ['opens_at' => now()->subDays(3)]);
    $teacher = Campus::member($this->course, CourseRole::Teacher);

    expect(deadlines($teacher)['rows'])->toHaveCount(1)
        ->and(deadlines($teacher, '?view=past')['rows'][0])->toMatchArray(['moment' => 'opens', 'status' => null, 'submitted' => 0, 'students' => 1]);
});

it('shows 25 on a page', function (): void {
    foreach (range(1, 27) as $days) {
        Coursework::assignment($this->course, ['due_at' => now()->addDays($days)], null, ['title' => "Day {$days}"]);
    }

    expect(array_column(deadlines($this->student, '?page=2')['rows'], 'title'))->toBe(['Day 26', 'Day 27'])
        ->and(deadlines($this->student, '?page=9')['rows'])->toBe([]);
});

it('is for people who are signed in, and only for what they may see', function (): void {
    Coursework::assignment($this->course, item: ['is_visible' => false]);
    Coursework::assignment(Campus::course());

    $this->get('/deadlines')->assertRedirect('/login');
    expect(deadlines($this->student)['pages']['total'])->toBe(0)
        ->and(deadlines(User::factory()->createOne())['pages']['total'])->toBe(0);
    $this->get('/deadlines?view=everything')->assertSessionHasErrors('view');
});

it('costs the same few queries however many courses there are', function (): void {
    deadlines($this->student);

    foreach (range(1, 3) as $i) {
        $course = Campus::course();
        CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $this->student->id, 'role' => CourseRole::Student]);
        Coursework::assignment($course);
        Agenda::quiz($course, ['closes_at' => now()->addDay()]);
    }

    $this->expectsDatabaseQueryCount(4);
    $this->get('/deadlines')->assertOk();
});
