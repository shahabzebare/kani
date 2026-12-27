<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Modules\Quizzes\Actions\ReleaseMarks;
use Modules\Quizzes\Models\Quiz;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\MoodleFile;
use Tests\Support\Outbox;
use Tests\Support\Student;
use Tests\Support\Sync;

/*
 * All modules together, through the same addresses that the browser uses. The details belong to the modules' own tests.
 */

beforeEach(function (): void {
    Exam::freshRedis();
    $this->course = Campus::course();
    $this->section = Campus::section($this->course);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);

    // The course total as this student sees it.
    $this->ownGrades = fn (): array => $this->actingAs($this->student)->get("/courses/{$this->course->id}/grades")->assertOk()->inertiaProps('report');

    $this->addAssignment = function (): int {
        $this->actingAs($this->teacher)->post("/sections/{$this->section->id}/assignments", [
            'title' => 'ER to tables', 'maxPoints' => 20, 'acceptsText' => true, 'dueAt' => Exam::clock(now()->addDay()),
        ])->assertSessionHasNoErrors();

        return ContentItem::query()->where('type', 'assignment')->sole()->id;
    };

    $this->gradeAssignment = function (int $assignment, string $points): void {
        $this->actingAs($this->teacher)->put("/assignments/{$assignment}/submissions/{$this->student->id}", ['version' => 0, 'points' => $points])->assertSessionHasNoErrors();
        $this->post("/assignments/{$assignment}/releases")->assertSessionHasNoErrors();
    };
});

it('goes from an empty course to a released total', function (): void {
    $assignment = ($this->addAssignment)();
    $this->post("/sections/{$this->section->id}/quizzes", [
        'details' => ['title' => 'Midterm', 'description' => '', 'showDescription' => false, 'isVisible' => true],
        'closesAt' => Exam::clock(now()->addHour()), 'timeLimit' => 30, 'maxPoints' => '30',
    ])->assertSessionHasNoErrors();
    $quiz = Quiz::query()->sole()->id;
    $this->put("/quizzes/{$quiz}/questions", ['version' => 1, 'slots' => [
        ['questionId' => Exam::question($this->course->id, QuestionKind::TrueFalse)->id, 'maxMark' => '5'],
        ['questionId' => Exam::question($this->course->id, QuestionKind::Essay)->id, 'maxMark' => '5'],
    ]])->assertSessionHasNoErrors();

    // The student works.
    $this->actingAs($this->student)->put("/assignments/{$assignment}/submission", ['version' => 0, 'text' => '<p>book, loan</p>', 'submit' => true, 'acceptStatement' => true])->assertSessionHasNoErrors();
    $attempt = Student::begin($this, $this->student, Quiz::query()->sole());
    $attempt->submit([1 => ['choice' => 'true'], 2 => ['text' => 'It speeds up searching.']])->assertOk();

    // The teacher marks, and the student sees only what is released.
    ($this->gradeAssignment)($assignment, '18');
    $this->put("/attempts/{$attempt->attemptId}/questions/2/mark", ['mark' => '3', 'comment' => null, 'revision' => 0])->assertSessionHasNoErrors();
    $this->get("/quizzes/{$quiz}")->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('staff.states', ['graded' => 1]));

    expect(($this->ownGrades)())->running->toBe('90')->counted->toBe(1)->total->toBe(2)->official->toBeNull();

    // The quiz closes, and everything is in: 18 of 20 and 24 of 30.
    $this->travel(61)->minutes();
    resolve(ReleaseMarks::class)->handle();

    expect(($this->ownGrades)())->official->toBe('84')->counted->toBe(2);
    $this->get('/grades')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('courses.0.running', '84'));
});

it('takes the marks of a deleted activity out of the total, and brings them back', function (): void {
    $assignment = ($this->addAssignment)();
    $quiz = Exam::quiz($this->course, ['review' => 'practice'], [Exam::question($this->course->id)]);
    ($this->gradeAssignment)($assignment, '10');
    Student::begin($this, $this->student, $quiz)->submit([1 => ['choice' => 'right000']])->assertOk();
    expect(($this->ownGrades)())->running->toBe('75');

    foreach ([$assignment => '100', $quiz->id => '50'] as $item => $left) {
        $this->actingAs($this->teacher)->delete("/content/{$item}")->assertSessionHasNoErrors();
        expect(($this->ownGrades)()['running'])->toBe($left);
        $this->actingAs($this->teacher)->post("/content/{$item}/restore")->assertSessionHasNoErrors();
        expect(($this->ownGrades)()['running'])->toBe('75');
    }

    // A copy has a column and no marks.
    foreach ([$assignment, $quiz->id] as $item) {
        $this->actingAs($this->teacher)->post("/content/{$item}/duplicate")->assertSessionHasNoErrors();
    }

    expect(($this->ownGrades)())->running->toBe('75')->counted->toBe(2)->total->toBe(4);

    foreach ([$assignment, $quiz->id] as $item) {
        $this->actingAs($this->teacher)->delete("/content/{$item}")->assertSessionHasNoErrors();
        $this->delete("/content/{$item}/forever")->assertSessionHasNoErrors();
    }

    expect(ContentItem::query()->whereKey([$assignment, $quiz->id])->exists())->toBeFalse()
        ->and(($this->ownGrades)())->running->toBeNull()->total->toBe(2);
});

it('gives students the questions of a Moodle file, with their pictures', function (): void {
    Storage::fake('local');
    $this->actingAs($this->teacher);
    $picture = '<file name="fall.png" path="/" encoding="base64">'.MoodleFile::PNG.'</file>';
    $batch = MoodleFile::confirm(MoodleFile::import($this->course, MoodleFile::xml(
        MoodleFile::question('truefalse', MoodleFile::answer('true', 100).MoodleFile::answer('false', 0), '<p>Heavy things fall faster. <img src="@@PLUGINFILE@@/fall.png" alt=""></p>', 'Falling', $picture),
        MoodleFile::essay('Not in the quiz'),
    )));
    [$used, $unused] = Question::query()->orderBy('id')->get()->all();
    $quiz = Exam::quiz($this->course, ['review' => 'practice'], [$used]);

    $attempt = Student::begin($this, $this->student, $quiz);
    preg_match('#/files/[0-9a-f-]{36}#', (string) json_encode($attempt->open(), JSON_UNESCAPED_SLASHES), $address);
    $this->get($address[0])->assertOk();
    $this->actingAs(User::factory()->createOne())->get($address[0])->assertNotFound();

    $this->actingAs($this->student);
    $attempt->submit([1 => ['choice' => 'true']])->assertOk();
    expect(($this->ownGrades)()['running'])->toBe('100');

    // Undoing the import leaves what a quiz needs.
    $this->actingAs($this->teacher)->post("/question-imports/{$batch->id}/undo")->assertSessionHasNoErrors();
    expect(Question::query()->pluck('id')->all())->toBe([$used->id])->not->toContain($unused->id);
});

it('gives everyone the course tabs of their role, always in the same order', function (CourseRole $role, array $tabs): void {
    $this->actingAs(Campus::member($this->course, $role))->get("/courses/{$this->course->id}")->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('course.tabs', fn (Collection $found): bool => $found->pluck('key')->all() === $tabs && $found->pluck('order')->duplicates()->isEmpty()));
})->with([
    [CourseRole::Teacher, ['course', 'announcements', 'discussions', 'members', 'grades', 'assignments', 'questions', 'reports', 'settings']],
    [CourseRole::Student, ['course', 'announcements', 'discussions', 'members', 'grades']],
]);

it('keeps the pages of teachers from students and strangers', function (): void {
    $assignment = ($this->addAssignment)();
    $quiz = Exam::quiz($this->course)->id;
    $staffPages = [
        "/assignments/{$assignment}/submissions", "/assignments/{$assignment}/edit", "/courses/{$this->course->id}/assignments",
        "/quizzes/{$quiz}/edit", "/quizzes/{$quiz}/results", "/quizzes/{$quiz}/grading", "/quizzes/{$quiz}/regrade", "/courses/{$this->course->id}/questions",
        "/courses/{$this->course->id}/groups", "/courses/{$this->course->id}/grades/setup", "/courses/{$this->course->id}/grades/history", "/courses/{$this->course->id}/grades/export",
        "/courses/{$this->course->id}/reports", "/courses/{$this->course->id}/reports/missing", "/courses/{$this->course->id}/reports/grades", "/courses/{$this->course->id}/reports/inactive",
    ];

    foreach ($staffPages as $path) {
        $this->actingAs($this->student)->get($path)->assertForbidden();
    }

    foreach (["/courses/{$this->course->id}", "/courses/{$this->course->id}/grades", "/assignments/{$assignment}", "/quizzes/{$quiz}", ...$staffPages] as $path) {
        $this->actingAs(User::factory()->createOne())->get($path)->assertNotFound();
    }
});

it('keeps the account of a person who only tried a quiz', function (): void {
    $quiz = Exam::quiz($this->course);
    $admin = function (): User {
        $user = User::factory()->createOne();
        StaffRoleAssignment::query()->create(['user_id' => $user->id, 'role' => StaffRole::SiteAdmin]);

        return $user;
    };
    $tried = $admin();

    $this->actingAs($tried)->post("/quizzes/{$quiz->id}/preview")->assertSessionHasNoErrors();
    StaffRoleAssignment::query()->where('user_id', $tried->id)->delete();
    $this->actingAs($admin())->delete("/admin/users/{$tried->id}")->assertSessionHasErrors(['account' => __('users.has_records')]);

    expect(User::query()->whereKey($tried->id)->exists())->toBeTrue();
});

it('keeps the grades of a student who leaves and comes back through the student system', function (): void {
    $sis = Sync::connect();
    Sync::run();
    // The rest of the walk happens in the synced course, with a synced student.
    $this->course = Course::query()->where('sis_code', 'CS101')->sole();
    $this->course->update(['is_visible' => true, 'starts_at' => now()->subDay()]);

    $this->section = CourseSection::query()->where('course_id', $this->course->id)->where('position', 1)->sole();
    $this->teacher = User::query()->where('sis_person_id', 'P0')->sole();
    $this->student = User::query()->where('sis_person_id', 'S1')->sole();
    User::query()->whereKey([$this->teacher->id, $this->student->id])->update(['status' => 'active']);
    $this->student->refresh();
    $this->teacher->refresh();

    $assignment = ($this->addAssignment)();
    $this->actingAs($this->student)->put("/assignments/{$assignment}/submission", ['version' => 0, 'text' => '<p>book, loan</p>', 'submit' => true, 'acceptStatement' => true])->assertSessionHasNoErrors();
    ($this->gradeAssignment)($assignment, '18');
    $grades = DB::table('grade_entries')->where('user_id', $this->student->id)->get();
    expect($grades)->toHaveCount(1);

    $sis->leave('S1');
    Sync::run();
    $this->actingAs($this->student)->get("/courses/{$this->course->id}/grades")->assertNotFound();
    expect(DB::table('grade_entries')->where('user_id', $this->student->id)->get())->toEqual($grades);

    $sis->enrol('S1', 'CS101');
    Sync::run();
    expect(($this->ownGrades)())->running->toBe('90')->counted->toBe(1);
});

it('tells the student that a grade is there, once and without the grade', function (): void {
    // Quiet hours would hold the push back at night.
    $this->travelTo(now('Asia/Baghdad')->addDay()->setTime(12, 0));
    $outbox = new Outbox();
    $outbox->pushServiceSays(201);
    $outbox->reachable($this->student);

    $assignment = ($this->addAssignment)();
    ($this->gradeAssignment)($assignment, '13.25');
    $this->post("/assignments/{$assignment}/releases");

    $rows = (string) json_encode($this->actingAs($this->student)->get('/notifications')->assertOk()->inertiaProps('rows'));
    expect(mb_substr_count($rows, '"category":"grades"'))->toBe(1)
        ->and($rows)->not->toContain('13.25')
        ->and($outbox->pushes())->not->toBeEmpty()
        ->and((string) json_encode([$outbox->pushes(), $outbox->emails()]))->not->toContain('13.25');
});

it('keeps the home pages of the student and the teacher up to date on the way', function (): void {
    $home = fn (User $user): array => json_decode((string) json_encode($this->actingAs($user)->get('/')->assertOk()->inertiaProps()), true);
    $rows = fn (array $rows): array => array_column($rows, 'status', 'title');

    $assignment = ($this->addAssignment)();
    DB::table('assignments')->where('id', $assignment)->update(['due_at' => now()->addDay(), 'cutoff_at' => null]);
    $title = ContentItem::query()->findOrFail($assignment)->title;
    $quiz = Exam::quiz($this->course, [], [Exam::question($this->course->id, QuestionKind::Essay)]);

    expect($rows($home($this->student)['toDo']))->toBe(['Midterm' => 'open', $title => 'open'])
        ->and($home($this->teacher)['toGrade'])->toBe([]);

    $attempt = Student::begin($this, $this->student, $quiz);
    expect($rows($home($this->student)['toDo'])['Midterm'])->toBe('in_progress');

    $attempt->submit([1 => ['text' => 'It speeds up searching.']])->assertOk();
    $this->actingAs($this->student)->put("/assignments/{$assignment}/submission", ['version' => 0, 'text' => '<p>book, loan</p>', 'submit' => true, 'acceptStatement' => true])->assertSessionHasNoErrors();

    $done = $home($this->student);
    expect($done['toDo'])->toBe([])->and($home($this->teacher)['toGradeCount'])->toBe(2);

    // Graded and not released: the teacher is done, and the student sees no difference.
    $this->put("/assignments/{$assignment}/submissions/{$this->student->id}", ['version' => 0, 'points' => '13.25'])->assertSessionHasNoErrors();
    $this->put("/attempts/{$attempt->attemptId}/questions/1/mark", ['mark' => '1.75', 'comment' => null, 'revision' => 0])->assertSessionHasNoErrors();
    expect($home($this->teacher)['toGrade'])->toBe([])->and($home($this->student))->toEqual($done);
});

it('corrects a quiz after the marks are out, from the question to the gradebook', function (): void {
    $quiz = Exam::quiz($this->course, ['review' => 'practice'], [$question = Exam::question($this->course->id)]);
    Student::begin($this, $this->student, $quiz)->submit([1 => ['choice' => 'wrong000']])->assertOk();
    $points = fn (): mixed => $this->actingAs($this->student)->get("/quizzes/{$quiz->id}")->inertiaProps('attempts.points');
    expect($points())->toEqual(0);

    Exam::question($this->course->id, content: ['choices' => [
        ['id' => 'right000', 'text' => '<p>9.81</p>', 'fraction' => 0],
        ['id' => 'half0000', 'text' => '<p>9.8</p>', 'fraction' => 0],
        ['id' => 'wrong000', 'text' => '<p>8.9</p>', 'fraction' => 1],
    ]], change: $question);
    $address = $this->actingAs($this->teacher)->post("/quizzes/{$quiz->id}/regrades", [
        'changes' => [['questionId' => $question->id, 'correction' => 'version']], 'reason' => 'The key was wrong.',
    ])->assertSessionHasNoErrors()->headers->get('Location');
    expect($points())->toEqual(0);

    $this->actingAs($this->teacher)->post("{$address}/confirm", ['checks' => 1])->assertSessionHasNoErrors();
    expect($points())->toEqual(20);

    $rows = (string) json_encode($this->actingAs($this->student)->get('/notifications')->assertOk()->inertiaProps('rows'));
    expect($rows)->toContain('Midterm')->not->toContain('The key was wrong');
});

it('gives a group more time, and every page agrees on it', function (): void {
    $assignment = ($this->addAssignment)();
    DB::table('assignments')->where('id', $assignment)->update(['due_at' => now()->subHour(), 'cutoff_at' => now()->subMinute()]);
    $quiz = Exam::quiz($this->course, ['closesAt' => Exam::clock(now()->addHours(2)), 'timeLimit' => 30], [Exam::question($this->course->id, QuestionKind::Essay)]);
    $group = Campus::group($this->course, 'Lab A', $this->student);
    $attempt = Student::begin($this, $this->student, $quiz);
    $attempt->save([1 => ['text' => 'It speeds up']])->assertOk();
    $before = $attempt->open()['deadline'];

    $due = Exam::clock(now()->addDay());
    $this->actingAs($this->teacher)->put("/assignments/{$assignment}/extensions", ['groupId' => $group->id, 'dueAt' => $due, 'reason' => 'Power cut'])->assertSessionHasNoErrors();
    $this->put("/quizzes/{$quiz->id}/extensions", ['groupId' => $group->id, 'extraMinutes' => 15, 'reason' => 'Power cut'])->assertSessionHasNoErrors();

    $page = $attempt->open();
    expect($page['deadline'])->toBe($before + 15 * 60_000)
        ->and($page['answers'][1]['value'])->toBe(['text' => 'It speeds up']);

    $rows = collect($this->actingAs($this->student)->get('/deadlines')->assertOk()->inertiaProps('rows'));
    expect($rows->pluck('isExtended')->all())->toBe([true, true])
        ->and($rows->firstWhere('key', "assignment-{$assignment}")['status'])->toBe('open');

    $this->put("/assignments/{$assignment}/submission", ['version' => 0, 'text' => '<p>book, loan</p>', 'submit' => true, 'acceptStatement' => true])->assertSessionHasNoErrors();
    $row = $this->actingAs($this->teacher)->get("/assignments/{$assignment}/submissions")->inertiaProps('rows.0');
    expect($row['lateBySeconds'])->toBe(0)->and($row['extendedUntil'])->not->toBeNull();

    // Without the group, the class date counts again, and the work is still there.
    $this->delete("/groups/{$group->id}")->assertSessionHasNoErrors();
    expect($attempt->open()['deadline'])->toBe($before);
    $row = $this->actingAs($this->teacher)->get("/assignments/{$assignment}/submissions")->inertiaProps('rows.0');
    expect($row['lateBySeconds'])->toBeGreaterThan(0)->and($row['status'])->toBe('needs_grading');
});
