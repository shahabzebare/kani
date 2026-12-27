<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Tests\Support\Campus;
use Tests\Support\Marks;
use Tests\Support\Sheet;

beforeEach(function (): void {
    $this->travelTo('2026-12-20 09:00:00');
    $this->course = Campus::course(['code' => 'CS 301', 'title' => 'Databases']);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->root = Marks::root($this->course);
    $this->quiz = Marks::column($this->root, 'Quiz', 10, ['pass_points' => 5]);
    $this->exam = Marks::column($this->root, 'Exam', 40);
    $this->students = array_map(fn (array $marks): int => Marks::student($this->course, [[$this->quiz, $marks[0]], [$this->exam, $marks[1]]]), [[9, 36], [4, 16], [8, null], [null, null]]);
    Marks::total($this->students[0], $this->root);
    $this->url = "/courses/{$this->course->id}/reports/grades";
    $this->actingAs($this->teacher);
});

it('counts students by letter and describes the class', function (): void {
    $this->get($this->url)->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Reports::CourseGrades')
        ->where('spread', ['students' => 4, 'marked' => 3, 'average' => 70, 'median' => 80, 'lowest' => 40, 'highest' => 90, 'passed' => 2])
        ->where('bands', [
            ['label' => 'Excellent', 'from' => '90', 'count' => 1], ['label' => 'Very good', 'from' => '80', 'count' => 1], ['label' => 'Good', 'from' => '70', 'count' => 0],
            ['label' => 'Medium', 'from' => '60', 'count' => 0], ['label' => 'Acceptable', 'from' => '50', 'count' => 0], ['label' => 'Fail', 'from' => '0', 'count' => 1],
        ])
        ->where('columns', [['id' => $this->quiz->id, 'title' => 'Quiz'], ['id' => $this->exam->id, 'title' => 'Exam']])
        ->has('rows', 3)
        ->where('rows.0.person.id', $this->students[1])
        ->where('rows.0.letter', 'Fail')
        ->where('rows.0.isPass', false)
        ->where('isUpdating', false));
});

it('counts work without a mark as 0 in the final total', function (): void {
    $this->get("{$this->url}?total=final")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('spread.lowest', 0)
        ->where('spread.passed', 1)
        ->where('filter.total', 'final'));
});

it('describes one column, and lists the students with one letter', function (): void {
    $this->get("{$this->url}?column={$this->quiz->id}&band=5")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('spread', ['students' => 4, 'marked' => 3, 'average' => 70, 'median' => 80, 'lowest' => 40, 'highest' => 90, 'passed' => 2])
        ->has('rows', 1)
        ->where('rows.0.percent', 40)
        ->where('pages.total', 1));
    // A column without a pass mark has no result.
    $this->get("{$this->url}?column={$this->exam->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('spread.passed', null)->where('spread.median', 65)->where('rows.0.isPass', null));
    $this->get("{$this->url}?column=999")->assertNotFound();
});

it('has nothing to describe before there are marks', function (): void {
    $empty = Campus::course();
    Campus::member($empty, CourseRole::Student);
    $teacher = Campus::member($empty, CourseRole::Teacher);

    $this->actingAs($teacher)->get("/courses/{$empty->id}/reports/grades")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('spread.marked', 0)->where('spread.average', null)->where('spread.median', null)->where('spread.highest', null)->where('rows', []));
});

it('asks the same queries for any number of students', function (): void {
    $this->expectsDatabaseQueryCount(14);
    $this->get($this->url)->assertOk();
});

it('exports the marks to those who may export the gradebook', function (): void {
    $sheets = Sheet::read($this->get("{$this->url}/export")->assertOk()->assertDownload('grades-CS-301-2026-12-20.xlsx'));
    expect($sheets['Grade distribution'][0])->toBe(['Student number', 'Student', '%', 'Grade', 'Result'])
        ->and(array_map(fn (array $row): array => array_slice($row, 2), array_slice($sheets['Grade distribution'], 1)))->toBe([[40, 'Fail', 'Not passed'], [80, 'Very good', 'Passed'], [90, 'Excellent', 'Passed']])
        ->and($sheets['About'][1])->toBe(['CS 301 · Databases · Total so far', '']);

    $sheets = Sheet::read($this->get("{$this->url}/export?column={$this->exam->id}&band=0"));
    expect($sheets['Grade distribution'])->toHaveCount(2)->and($sheets['About'][1])->toBe(['CS 301 · Databases · Exam · Excellent', '']);

    $this->actingAs(Campus::member($this->course, CourseRole::Viewer))->get($this->url)->assertOk();
    $this->get("{$this->url}/export")->assertForbidden();
});
