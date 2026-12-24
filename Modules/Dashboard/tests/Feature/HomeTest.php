<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Agenda;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Talk;

/**
 * @return array<string, mixed>
 */
function home(User $user): array
{
    return json_decode((string) json_encode(test()->actingAs($user)->get('/')->assertOk()->inertiaProps()), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @param  list<array<string, mixed>>  $rows
 * @return array<string, string|null> status by title
 */
function statuses(array $rows): array
{
    return array_column($rows, 'status', 'title');
}

function enrol(Course $course, User $user, CourseRole $role): void
{
    CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $user->id, 'role' => $role]);
}

beforeEach(function (): void {
    $this->travelTo('2026-12-20 09:00:00');
    $this->course = Campus::course(['code' => 'CS 301']);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
});

describe('for a student', function (): void {
    it('puts overdue work first and then what is due next', function (): void {
        Coursework::assignment($this->course, ['due_at' => now()->addDays(3)], item: ['title' => 'Later']);
        Coursework::assignment($this->course, ['due_at' => now()->addDay()], item: ['title' => 'Tomorrow']);
        Coursework::assignment($this->course, ['due_at' => now()->subDay(), 'cutoff_at' => now()->addDays(2)], item: ['title' => 'Late']);
        Agenda::quiz($this->course, ['opens_at' => now()->addDays(2), 'closes_at' => now()->addDays(4)]);

        $props = home($this->student);

        expect(statuses($props['toDo']))->toBe(['Late' => 'overdue', 'Tomorrow' => 'open', 'Midterm' => 'open', 'Later' => 'open'])
            ->and($props['toDo'][0])->toMatchArray(['courseCode' => 'CS 301', 'moment' => 'due', 'lateUntil' => now()->addDays(2)->toIso8601String(), 'submitted' => null, 'students' => null])
            ->and($props['toDo'][2])->toMatchArray(['moment' => 'opens', 'at' => now()->addDays(2)->toIso8601String()])
            ->and($props['courses'][0]['next']['title'])->toBe('Late')
            ->and($props)->toMatchArray(['isStudent' => true, 'isTeacher' => false, 'expected' => [], 'toGrade' => [], 'toGradeCount' => 0, 'attention' => []]);
    });

    it('leaves out what is done, missed, far away or long ago', function (): void {
        $done = Coursework::assignment($this->course, item: ['title' => 'Done']);
        Coursework::submission($done, $this->student, ['status' => 'submitted', 'submitted_at' => now()]);
        Coursework::assignment($this->course, ['due_at' => now()->subDays(2), 'cutoff_at' => now()->subDay()], item: ['title' => 'Missed']);
        Coursework::assignment($this->course, ['due_at' => now()->subDays(15)], item: ['title' => 'Long ago']);
        Coursework::assignment($this->course, ['due_at' => now()->addDays(31)], item: ['title' => 'Far away']);
        Coursework::assignment($this->course, ['due_at' => null], item: ['title' => 'No date']);
        Coursework::assignment($this->course, ['due_at' => now()->subHour(), 'accepts_files' => false], item: ['title' => 'A talk that was']);
        Coursework::assignment($this->course, ['due_at' => now()->addHour(), 'accepts_files' => false], item: ['title' => 'A talk to come']);
        $locked = Coursework::assignment($this->course, item: ['title' => 'Locked']);
        DB::table('assignment_participant_states')->insert(['assignment_id' => $locked->id, 'student_id' => $this->student->id, 'locked_at' => now()]);

        expect(statuses(home($this->student)['toDo']))->toBe(['A talk to come' => 'open']);
    });

    it('knows how far they are with each quiz', function (): void {
        $quiz = fn (string $title, array $dates = []): int => Agenda::quiz($this->course, ['opens_at' => now()->subHour(), 'closes_at' => now()->addHours(3), ...$dates], ['title' => $title]);
        $quiz('Not started');
        Agenda::attempt($quiz('Running'), $this->student, 'in_progress', ['deadline_at' => now()->addMinutes(20)]);
        Agenda::attempt($quiz('Handed in'), $this->student, 'needs_grading');
        Agenda::attempt($quiz('Of somebody else'), Campus::member($this->course, CourseRole::Student), 'graded');
        Agenda::attempt($quiz('Only tried'), $this->student, 'graded', ['is_preview' => true, 'number' => 0]);
        $quiz('Missed', ['closes_at' => now()->subMinute()]);
        $quiz('Always open', ['closes_at' => null]);
        $quiz('No dates', ['opens_at' => null, 'closes_at' => null]);

        $props = home($this->student);

        expect(statuses($props['toDo']))->toEqual(['Running' => 'in_progress', 'Not started' => 'open', 'Of somebody else' => 'open', 'Only tried' => 'open'])
            ->and($props['toDo'][0])->toMatchArray(['title' => 'Running', 'moment' => 'closes', 'at' => now()->addMinutes(20)->toIso8601String()]);
    });

    it('never shows what is hidden or deleted', function (): void {
        $hiddenSection = Campus::section($this->course, ['is_visible' => false]);
        $deletedSection = Campus::section($this->course, ['deleted_at' => now(), 'position' => null]);

        foreach ([['is_visible' => false], ['deleted_at' => now(), 'position' => null], ['section_id' => $hiddenSection->id], ['section_id' => $deletedSection->id]] as $item) {
            Coursework::assignment($this->course, item: ['title' => 'Secret', ...$item]);
            Agenda::quiz($this->course, ['closes_at' => now()->addDay()], ['title' => 'Secret', ...$item]);
        }

        expect(json_encode(home($this->student)))->not->toContain('Secret');
    });

    it('never shows a course they are not in, or not yet or no longer', function (array $course, array $membership): void {
        $other = Campus::course(['title' => 'Secret', ...$course]);
        CourseMember::factory()->createOne(['course_id' => $other->id, 'user_id' => $this->student->id, 'role' => CourseRole::Student, ...$membership]);
        Coursework::assignment($other, item: ['title' => 'Secret']);
        Talk::announcement($this->teacher, $other, ['title' => 'Secret']);
        $stranger = Campus::course(['title' => 'Secret']);
        Coursework::assignment($stranger, item: ['title' => 'Secret']);

        $props = home($this->student);

        expect(json_encode($props))->not->toContain('Secret')->and($props['courseCount'])->toBe(1);
    })->with([
        'hidden course' => [['is_visible' => false], []],
        'archived course' => [fn (): array => ['archived_at' => now()], []],
        'deleted course' => [fn (): array => ['deleted_at' => now()], []],
        'suspended' => [[], ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']],
        'starts tomorrow' => [[], fn (): array => ['starts_at' => now()->addYear()]],
        'ended' => [[], fn (): array => ['ends_at' => now()->subSecond()]],
    ]);

    it('never shows a course of a hidden unit', function (): void {
        $unit = OrgUnit::factory()->under(Campus::university())->createOne(['is_visible' => false]);
        $hidden = Campus::course(['org_unit_id' => $unit->id, 'title' => 'Secret']);
        enrol($hidden, $this->student, CourseRole::Student);
        Coursework::assignment($hidden, item: ['title' => 'Secret']);

        expect(json_encode(home($this->student)))->not->toContain('Secret');
    });

    it('gives no sign of a grade before its release', function (): void {
        // Work on paper that was graded: without a release, everything looks as if nobody had graded it.
        $assignment = Coursework::assignment($this->course, ['due_at' => now()->subDay()], item: ['title' => 'Paper']);
        $before = home($this->student);
        $grade = Coursework::grade(Coursework::submission($assignment, $this->student, ['status' => 'new']), 17.25, ['graded_at' => now()]);

        expect(home($this->student))->toEqual($before)->and(statuses($before['toDo']))->toBe(['Paper' => 'overdue']);

        $grade->update(['released_at' => now()]);
        $after = home($this->student);

        expect($after['toDo'])->toBe([])->and(json_encode($after))->not->toContain('17.25');
    });

    it('shows a change at once, because nothing is kept from the last visit', function (): void {
        $assignment = Coursework::assignment($this->course);
        expect(home($this->student)['toDo'])->toHaveCount(1);

        DB::table('content_items')->where('id', $assignment->id)->update(['is_visible' => false]);
        expect(home($this->student)['toDo'])->toBe([]);
    });

    it('names the term and its week, and lists courses of terms that are over only behind the link', function (string $today, ?int $week): void {
        $this->travelTo("{$today} 09:00:00");
        $term = AcademicTerm::factory()->createOne(['starts_on' => '2026-10-04', 'ends_on' => '2027-01-21']);
        $old = AcademicTerm::factory()->createOne(['name' => ['en' => 'Spring 2026'], 'starts_on' => '2026-02-01', 'ends_on' => '2026-06-20']);
        $this->course->update(['term_id' => $term->id]);
        enrol(Campus::course(['term_id' => $old->id]), $this->student, CourseRole::Student);

        $props = home($this->student);

        expect($props['term'])->toBe(['name' => 'Autumn 2026', 'week' => $week])
            ->and(array_column($props['courses'], 'code'))->toBe(['CS 301'])
            ->and($props['courseCount'])->toBe(2);
    })->with([['2026-10-03', null], ['2026-10-04', 1], ['2026-10-10', 1], ['2026-10-11', 2], ['2027-01-21', 16]]);

    it('puts an urgent announcement on top until it is read', function (): void {
        for ($i = 0; $i < 4; $i++) {
            Talk::announcement($this->teacher, $this->course, ['pinned_until' => now()->addDay(), 'published_at' => now()->subHour()]);
        }

        $urgent = Talk::announcement($this->teacher, $this->course, ['title' => 'Exam moved', 'is_urgent' => true, 'published_at' => now()->subHour()]);
        $props = home($this->student);

        expect($props['announcements'])->toHaveCount(3)->and($props['urgent']['title'])->toBe('Exam moved');

        $this->get("/announcements/{$urgent->id}")->assertOk();
        expect(home($this->student)['urgent'])->toBeNull();
    });
});

describe('for a teacher', function (): void {
    it('lists what waits for a grade, the longest wait first', function (): void {
        $classmate = Campus::member($this->course, CourseRole::Student);
        $gone = Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
        $assignment = Coursework::assignment($this->course);
        $quiz = Agenda::quiz($this->course);
        Coursework::submission($assignment, $this->student, ['status' => 'submitted', 'submitted_at' => now()->subHour()]);
        Coursework::submission($assignment, $gone, ['status' => 'submitted', 'submitted_at' => now()->subDays(9)]);
        // Handed in again after the grade.
        Coursework::grade(Coursework::submission($assignment, $classmate, ['status' => 'submitted', 'submitted_at' => now()->subMinutes(5)]), 5, ['graded_at' => now()->subHours(2)]);
        Agenda::attempt($quiz, $this->student, 'needs_grading', ['submitted_at' => now()->subDays(2)]);
        Agenda::attempt($quiz, $classmate, 'graded');

        // Graded, a draft, or deleted: nothing to do.
        $graded = Coursework::assignment($this->course, item: ['title' => 'Graded']);
        Coursework::grade(Coursework::submission($graded, $this->student, ['status' => 'submitted', 'submitted_at' => now()->subDay()]), 5, ['graded_at' => now()]);
        Coursework::submission($graded, $classmate, ['status' => 'draft']);
        $deleted = Coursework::assignment($this->course, item: ['deleted_at' => now(), 'position' => null]);
        Coursework::submission($deleted, $this->student, ['status' => 'submitted', 'submitted_at' => now()]);

        $props = home($this->teacher);

        expect($props['toGrade'])->toBe([
            ['key' => "quiz-{$quiz}", 'courseCode' => 'CS 301', 'title' => 'Midterm', 'url' => "/quizzes/{$quiz}/grading", 'count' => 1, 'since' => now()->subDays(2)->toIso8601String()],
            ['key' => "assignment-{$assignment->id}", 'courseCode' => 'CS 301', 'title' => 'ER to tables', 'url' => "/assignments/{$assignment->id}/submissions", 'count' => 2, 'since' => now()->subHour()->toIso8601String()],
        ])->and($props)->toMatchArray(['toGradeCount' => 3, 'isStudent' => false, 'isTeacher' => true, 'toDo' => []]);

        foreach ($props['toGrade'] as $row) {
            $this->get($row['url'])->assertOk();
        }
    });

    it('shows what their students have to hand in, and how many did', function (): void {
        Campus::member($this->course, CourseRole::Student);
        Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
        $assignment = Coursework::assignment($this->course, ['due_at' => now()->addDay(), 'cutoff_at' => now()->addDays(2)]);
        Coursework::submission($assignment, $this->student, ['status' => 'submitted', 'submitted_at' => now()]);
        Coursework::assignment($this->course, ['due_at' => now()->addDays(2), 'accepts_files' => false], item: ['title' => 'Talk', 'is_visible' => false]);
        $quiz = Agenda::quiz($this->course, ['closes_at' => now()->addDays(3), 'attempts_allowed' => 2]);
        Agenda::attempt($quiz, $this->student, 'graded');
        Agenda::attempt($quiz, $this->student, 'graded', ['number' => 2]);
        Agenda::attempt($quiz, $this->teacher, 'graded', ['number' => 0, 'is_preview' => true]);
        Coursework::assignment($this->course, ['due_at' => now()->addDays(15)], item: ['title' => 'Far away']);
        Coursework::assignment($this->course, ['due_at' => now()->subDay()], item: ['title' => 'Past']);

        $rows = array_map(fn (array $row): array => [$row['title'], $row['moment'], $row['submitted'], $row['students'], $row['isVisible'], $row['status']], home($this->teacher)['expected']);

        expect($rows)->toBe([
            ['ER to tables', 'due', 1, 2, true, null],
            ['Talk', 'due', null, 2, false, null],
            ['Midterm', 'closes', 1, 2, true, null],
        ]);
    });

    it('shows both sides to someone who teaches one course and studies in another', function (): void {
        $other = Campus::course(['code' => 'EN 1']);
        enrol($other, $this->teacher, CourseRole::Student);
        Coursework::assignment($other, item: ['title' => 'Mine to do']);
        Coursework::assignment($this->course, item: ['title' => 'Theirs to do']);

        $props = home($this->teacher);

        expect(array_column($props['toDo'], 'title'))->toBe(['Mine to do'])
            ->and(array_column($props['expected'], 'title'))->toBe(['Theirs to do'])
            ->and($props)->toMatchArray(['isStudent' => true, 'isTeacher' => true]);
    });

    it('asks nobody to grade who may not', function (): void {
        Coursework::submission(Coursework::assignment($this->course), $this->student, ['status' => 'submitted', 'submitted_at' => now()]);

        $props = home(Campus::member($this->course, CourseRole::Viewer));

        expect($props['toGrade'])->toBe([])->and($props['expected'])->toHaveCount(1);
    });
});

it('sends a person without courses no more than their name', function (): void {
    $props = home(User::factory()->createOne());

    expect($props)->toMatchArray(['courses' => [], 'courseCount' => 0, 'term' => null, 'isStudent' => false, 'isTeacher' => false, 'toDo' => [], 'announcements' => [], 'attention' => []]);
});

it('starts the navigation with home, courses and deadlines', function (): void {
    $this->actingAs($this->student)->get('/')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Dashboard::Home')
        ->where('navigation.primary.0.key', 'home')
        ->where('navigation.primary.1.key', 'courses')
        ->where('navigation.primary.2.key', 'deadlines'));
});

it('costs the same few queries however much there is', function (CourseRole $role, int $queries): void {
    $user = Campus::member($this->course, $role);

    $fill = function (Course $course): void {
        $assignment = Coursework::assignment($course);
        Coursework::submission($assignment, $this->student, ['status' => 'submitted', 'submitted_at' => now()]);
        Agenda::quiz($course, ['closes_at' => now()->addDay()]);
        Talk::announcement($this->teacher, $course);
    };
    $fill($this->course);
    // Roles, units and the like are kept between requests.
    home($user);

    foreach (range(1, 4) as $i) {
        $course = Campus::course(['term_id' => AcademicTerm::factory()->createOne()->id]);
        enrol($course, $user, $role);
        enrol($course, $this->student, CourseRole::Student);
        enrol($course, $this->teacher, CourseRole::Teacher);
        $fill($course);
    }

    $this->actingAs($user);
    $this->expectsDatabaseQueryCount($queries);
    $this->get('/')->assertOk();
})->with([[CourseRole::Student, 10], [CourseRole::Teacher, 12]]);

it('costs an administrator few queries', function (): void {
    $admin = User::factory()->staff(StaffRole::SiteAdmin)->createOne();
    home($admin);

    $this->expectsDatabaseQueryCount(7);
    $this->get('/')->assertOk();
});
