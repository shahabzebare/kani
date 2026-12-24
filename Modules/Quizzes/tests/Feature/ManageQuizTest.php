<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Version;
use Modules\Quizzes\Actions\DeleteOldPreviews;
use Modules\Quizzes\Events\QuizRescheduled;
use Modules\Quizzes\Exam\AttemptBuilder;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;
use Modules\Quizzes\ReadModels\QuizQuestionUses;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\Student;

beforeEach(function (): void {
    Exam::freshRedis();
    $this->course = Campus::course();
    $this->section = Campus::section($this->course);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->actingAs($this->teacher)->from('/back');
    $this->form = fn (array $change = []): array => [
        'details' => ['title' => 'Midterm', 'description' => '', 'showDescription' => false, 'isVisible' => true],
        'preset' => 'midterm',
        'opensAt' => '2027-01-20T09:00',
        'closesAt' => '2027-01-20T11:00',
        'timeLimit' => 60,
        'attempts' => 1,
        'maxPoints' => '20',
        'passPoints' => '10',
        'password' => ' hall 4 ',
        'networks' => ['10.20.0.0/16', '192.168.1.7', '2001:db8::/32'],
        ...$change,
    ];
});

it('adds a quiz to the course', function (): void {
    $this->get("/sections/{$this->section->id}/add/quiz")->assertRedirect("/sections/{$this->section->id}/quizzes/create");
    $this->get("/sections/{$this->section->id}/quizzes/create")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::QuizForm')->where('quiz', null)->has('gradeCategories', 1));
    $this->post("/sections/{$this->section->id}/quizzes", ($this->form)())->assertSessionHasNoErrors();
    $quiz = Quiz::query()->sole();

    expect($quiz->opens_at?->toIso8601String())->toBe('2027-01-20T06:00:00+00:00')
        ->and($quiz->time_limit_seconds)->toBe(3600)
        ->and($quiz->password)->toBe('hall 4')
        ->and($quiz->allowed_networks)->toBe(['10.20.0.0/16', '192.168.1.7/32', '2001:db8::/32'])
        ->and(resolve(ActivityColumns::class)->findMany([$quiz->id])[$quiz->id]->passPoints)->toBe('10.000');

    $this->get("/courses/{$this->course->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('sections.1.items.0.url', "/quizzes/{$quiz->id}")
        ->where('sections.1.items.0.facts.points', 20));
    $this->get("/quizzes/{$quiz->id}/edit")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('quiz.opensAt', '2027-01-20T09:00')->where('quiz.maxPoints', '20')->where('quiz.passPoints', '10')->where('quiz.timeLimit', 60));
    $this->get("/quizzes/{$quiz->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('staff.problem', __('quizzes.problem.empty'))->where('attempts', null)->where('staff.canEdit', true));
});

it('refuses settings that cannot work', function (array $change, string $field): void {
    $this->post("/sections/{$this->section->id}/quizzes", ($this->form)($change))->assertSessionHasErrors($field);
    expect(Quiz::query()->count())->toBe(0);
})->with([
    [['closesAt' => '2027-01-20T09:00'], 'closesAt'],
    'nobody would ever see a mark' => [['closesAt' => null], 'closesAt'],
    [['timeLimit' => 0], 'timeLimit'],
    [['attempts' => 11], 'attempts'],
    [['maxPoints' => '0'], 'maxPoints'],
    [['passPoints' => '21'], 'passPoints'],
    [['networks' => ['hall 4']], 'networks.0'],
    [['networks' => ['10.0.0.0/40']], 'networks.0'],
    [['networks' => [['x']]], 'networks.0'],
    [['details' => ['title' => '']], 'details.title'],
]);

it('allows a practice quiz without an end', function (): void {
    $this->post("/sections/{$this->section->id}/quizzes", ($this->form)(['closesAt' => null, 'opensAt' => null, 'timeLimit' => null, 'review' => 'practice', 'perPage' => 0, 'password' => ' ']))->assertSessionHasNoErrors();

    expect(Quiz::query()->sole())->closes_at->toBeNull()->password->toBeNull();
});

it('keeps students and assistants out of the editor', function (CourseRole $role, int $status): void {
    $quiz = Exam::quiz($this->course);
    $this->actingAs(Campus::member($this->course, $role));

    foreach (["/quizzes/{$quiz->id}/edit", "/quizzes/{$quiz->id}/questions", "/sections/{$this->section->id}/quizzes/create"] as $address) {
        $this->get($address)->assertStatus(403);
    }

    $this->get("/quizzes/{$quiz->id}/results")->assertStatus($status);
    $this->post("/quizzes/{$quiz->id}/preview")->assertStatus($status === 200 ? 302 : $status);
})->with([[CourseRole::Assistant, 200], [CourseRole::Student, 403]]);

it('answers 404 for another type of item', function (): void {
    $page = ContentItem::factory()->in($this->section)->createOne();

    $this->get("/quizzes/{$page->id}")->assertNotFound();
});

it('arranges the questions', function (): void {
    [$one, $two] = [Exam::question($this->course->id, form: ['name' => 'One']), Exam::question($this->course->id, form: ['name' => 'Two'])];
    $quiz = Exam::quiz($this->course, ['perPage' => 2], [$one]);
    $slot = QuizSlot::query()->sole()->id;
    $category = $one->category_id;

    $this->put("/quizzes/{$quiz->id}/questions", ['version' => $quiz->layout_version, 'slots' => [
        ['questionId' => $two->id, 'maxMark' => '1.5'],
        ['id' => $slot, 'questionId' => $one->id, 'maxMark' => '3'],
        ['categoryId' => $category, 'withSubcategories' => true, 'maxMark' => '1'],
    ]])->assertSessionHasNoErrors()->assertRedirect("/quizzes/{$quiz->id}/questions");

    expect($quiz->refresh()->sum_marks)->toBe(5.5);
    $this->get("/quizzes/{$quiz->id}/questions")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Layout')
        ->where('slots.0.name', 'Two')->where('slots.1.id', $slot)->where('slots.2.kind', null)
        ->where('isLocked', false)->where('version', $quiz->layout_version));

    // Three places and two questions.
    $this->get("/quizzes/{$quiz->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('staff.problem', __('quizzes.problem.too_few', ['number' => '3'])));

    $this->put("/quizzes/{$quiz->id}", ($this->form)(['perPage' => 1, 'shuffleQuestions' => true]))->assertRedirect();
    expect(QuizSlot::query()->orderBy('position')->pluck('page')->all())->toBe([1, 2, 3]);
});

it('refuses questions that are not there', function (Closure $slots): void {
    $quiz = Exam::quiz($this->course);
    $this->put("/quizzes/{$quiz->id}/questions", ['version' => $quiz->layout_version, 'slots' => $slots()])->assertSessionHasErrors();
    expect(QuizSlot::query()->count())->toBe(6);
})->with([
    'of another course' => fn (): array => [['questionId' => Exam::question(Campus::course()->id)->id, 'maxMark' => '1']],
    'category of another course' => fn (): array => [['categoryId' => Exam::question(Campus::course()->id)->category_id, 'maxMark' => '1']],
    'nothing' => fn (): array => [['maxMark' => '1']],
    'twice' => fn (): array => array_fill(0, 2, ['questionId' => Question::query()->firstOrFail()->id, 'maxMark' => '1']),
    'too many marks' => fn (): array => [['questionId' => Question::query()->firstOrFail()->id, 'maxMark' => '1001']],
]);

it('refuses to change questions behind somebody', function (): void {
    $quiz = Exam::quiz($this->course);
    $slots = [['questionId' => Question::query()->firstOrFail()->id, 'maxMark' => '1']];

    $this->put("/quizzes/{$quiz->id}/questions", ['version' => $quiz->layout_version - 1, 'slots' => $slots])->assertSessionHasErrors(['slots' => __('quizzes.layout.changed')]);
    Student::begin($this, $this->student, $quiz);
    $this->actingAs($this->teacher)->put("/quizzes/{$quiz->id}/questions", ['version' => $quiz->layout_version, 'slots' => $slots])->assertSessionHasErrors(['slots' => __('quizzes.layout.locked')]);
});

it('draws questions that a student has not seen first', function (): void {
    $parent = Exam::category($this->course->id, 'Chapter');
    $below = Exam::category($this->course->id, 'Section', $parent);
    $questions = array_map(fn (int $category): Question => Exam::question($this->course->id, form: ['categoryId' => $category]), [$parent, $below, $below]);
    $quiz = Exam::quiz($this->course, ['attempts' => 3, 'shuffleQuestions' => true, 'review' => 'practice', 'perPage' => 0], [$questions[0]]);
    $this->put("/quizzes/{$quiz->id}/questions", ['version' => $quiz->layout_version, 'slots' => [['categoryId' => $parent, 'withSubcategories' => true, 'maxMark' => '1']]])->assertSessionHasNoErrors();

    foreach (range(1, 3) as $ignored) {
        Student::begin($this, $this->student, $quiz)->submit();
    }

    expect(AttemptQuestion::query()->distinct()->count('question_version_id'))->toBe(3)
        ->and(Attempt::query()->orderBy('number')->pluck('number')->all())->toBe([1, 2, 3]);
    $this->post("/quizzes/{$quiz->id}/attempts")->assertSessionHasErrors(['quiz' => __('quizzes.problem.none_left')]);

    // A category without its children has one question.
    QuizSlot::query()->update(['random_include_subcategories' => false]);
    $row = resolve(AttemptBuilder::class)->build(Quiz::query()->with(['sections', 'slots'])->findOrFail($quiz->id), AttemptQuestion::query()->versionIds());
    expect($row[0]['question_version_id'])->toBe($questions[0]->latest_version_id);
});

it('gives every student another order of the same choices', function (): void {
    $choices = array_map(fn (int $number): array => ['id' => "choice0{$number}", 'text' => "<p>{$number}</p>", 'fraction' => $number === 1 ? 1 : 0], range(1, 9));
    $quiz = Exam::quiz($this->course, [], [Exam::question($this->course->id, content: ['shuffle' => true, 'choices' => $choices])]);
    $student = Student::begin($this, $this->student, $quiz);
    $shown = array_column($student->open()['questions'][0]['question']['options'], 'id');

    expect($shown)->toBe(AttemptQuestion::query()->sole()->presentation)->toEqualCanonicalizing(array_column($choices, 'id'));
});

it('starts only when it may', function (array $form, string $problem): void {
    $quiz = Exam::quiz($this->course, $form);
    $this->travelTo(now()->addMinute());

    $this->actingAs($this->student)->post("/quizzes/{$quiz->id}/attempts", ['password' => 'wrong'])
        ->assertSessionHasErrors([$problem === 'password' ? 'password' : 'quiz' => __("quizzes.problem.{$problem}")]);
    expect(Attempt::query()->count())->toBe(0);
})->with([
    [fn (): array => ['opensAt' => Exam::clock(now()->addHour())], 'not_open'],
    [fn (): array => ['closesAt' => Exam::clock(now()->subHour())], 'closed'],
    [fn (): array => ['password' => 'hall 4'], 'password'],
    [fn (): array => ['networks' => ['10.0.0.0/8']], 'network'],
]);

it('starts with the password, and not without a ready question', function (): void {
    $quiz = Exam::quiz($this->course, ['password' => 'hall 4']);
    Student::begin($this, $this->student, $quiz, ' hall 4 ');
    expect(Attempt::query()->count())->toBe(1);

    $draft = Exam::question($this->course->id, form: ['status' => VersionStatus::Draft]);
    $quiz = Exam::quiz($this->course, [], [$draft]);
    $this->post("/quizzes/{$quiz->id}/attempts")->assertSessionHasErrors(['quiz' => __('quizzes.problem.draft', ['number' => '1'])]);
});

it('tells a student to wait when the quiz changes all the time', function (): void {
    $quiz = Exam::quiz($this->course);
    // Each time the questions are read, the teacher has just saved again.
    Quiz::retrieved(fn (Quiz $read) => DB::update('UPDATE quizzes SET layout_version = layout_version + 1 WHERE id = ?', [$read->id]));

    $this->actingAs($this->student)->post("/quizzes/{$quiz->id}/attempts")->assertSessionHasErrors(['quiz' => __('quizzes.problem.changing')]);
});

it('freezes a question once a student has it', function (): void {
    $question = Exam::question($this->course->id);
    $quiz = Exam::quiz($this->course, [], [$question]);
    $this->post("/quizzes/{$quiz->id}/preview")->assertRedirect();
    expect(Version::query()->sole()->first_used_at)->toBeNull();

    Student::begin($this, $this->student, $quiz);
    expect(Version::query()->sole()->first_used_at)->not->toBeNull();
});

it('previews a quiz as a student sees it', function (): void {
    $quiz = Exam::quiz($this->course, ['closesAt' => Exam::clock(now()->subHour())]);
    $preview = new Student($this, $this->teacher);

    foreach (range(1, 2) as $ignored) {
        $preview->attemptId = (int) basename((string) $this->post("/quizzes/{$quiz->id}/preview")->assertRedirect()->headers->get('Location'));
    }

    $page = $preview->open();
    expect(Attempt::query()->sole()->is_preview)->toBeTrue()->and($page['isPreview'])->toBeTrue()->and($page['deadline'])->toBe(now()->addHour()->getTimestampMs());
    $preview->submit([1 => ['choice' => 'right000']])->assertOk();
    $preview->submit([1 => ['choice' => 'half0000']])->assertOk()->assertJson(['lateAnswers' => 0]);
    $this->get("/attempts/{$preview->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Receipt')->where('isPreview', true)->where('questions.0.result', 'correct')->where('questions.0.key.correctOptions', ['right000']));

    $this->travel(2)->days();
    resolve(DeleteOldPreviews::class)->handle();
    expect(Attempt::query()->count())->toBe(0);
});

it('gives running students the new times', function (): void {
    $quiz = Exam::quiz($this->course, ['closesAt' => Exam::clock(now()->addMinutes(30)), 'timeLimit' => 60]);
    $student = Student::begin($this, $this->student, $quiz);
    expect($student->save([])->json('deadline'))->toBe(now()->addMinutes(30)->startOfMinute()->getTimestampMs());

    $this->actingAs($this->teacher)->put("/quizzes/{$quiz->id}", ($this->form)(['opensAt' => null, 'password' => null, 'networks' => [], 'closesAt' => Exam::clock(now()->addHours(5)), 'timeLimit' => 90]))->assertSessionHasNoErrors();
    expect($student->save([])->json('deadline'))->toBe(now()->addMinutes(90)->getTimestampMs())
        ->and(Attempt::query()->sole()->deadline_at?->getTimestampMs())->toBe(now()->addMinutes(90)->getTimestampMs());

    $this->put("/quizzes/{$quiz->id}", ($this->form)(['opensAt' => null, 'networks' => [], 'closesAt' => null, 'timeLimit' => null, 'review' => 'practice']))->assertSessionHasNoErrors();
    expect($student->save([])->json('deadline'))->toBe(0);
});

it('copies a quiz without its attempts', function (): void {
    $quiz = Exam::quiz($this->course, ['shuffleQuestions' => true]);
    Student::begin($this, $this->student, $quiz);
    $this->actingAs($this->teacher)->post("/content/{$quiz->id}/duplicate")->assertRedirect();
    $copy = Quiz::query()->with(['sections', 'slots'])->whereKeyNot($quiz->id)->sole();

    expect($copy->slots)->toHaveCount(6)
        ->and($copy->sections->sole()->shuffle_questions)->toBeTrue()
        ->and($copy->sum_marks)->toBe(12.0)
        ->and(Attempt::query()->ofQuiz($copy->id)->count())->toBe(0)
        ->and(resolve(ActivityColumns::class)->findMany([$copy->id]))->toHaveCount(1);
    $this->get("/courses/{$this->course->id}?mode=edit")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('types', fn ($types): bool => collect($types)->contains('label', __('quizzes.quiz'))));
});

it('deletes a quiz with everything students did', function (): void {
    $quiz = Exam::quiz($this->course);
    $student = Student::begin($this, $this->student, $quiz);
    $student->save([1 => ['choice' => 'right000']]);
    $this->actingAs($this->teacher)->delete("/content/{$quiz->id}");
    $this->delete("/content/{$quiz->id}/forever");

    expect(Quiz::query()->count())->toBe(0)->and(Attempt::query()->count())->toBe(0)->and(resolve(ExamStore::class)->dirty())->toBe([]);
});

it('lets students open the images of their own questions', function (): void {
    $quiz = Exam::quiz($this->course);
    Student::begin($this, $this->student, $quiz);
    $versions = AttemptQuestion::query()->versionIds();

    expect(resolve(QuizQuestionUses::class))
        ->shows($versions, $this->student->id)->toBeTrue()
        ->shows($versions, $this->teacher->id)->toBeFalse();
});

it('says nothing when a quiz is ready', function (): void {
    $quiz = Exam::quiz($this->course);
    $this->get("/quizzes/{$quiz->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('staff.problem', null));
    expect(resolve(QuizQuestionUses::class)->uses([]))->toBe([]);
});

it('tells the question bank what it uses', function (): void {
    $question = Exam::question($this->course->id, form: ['name' => 'Placed']);
    $drawn = Exam::question($this->course->id, form: ['name' => 'Drawn', 'categoryId' => $category = Exam::category($this->course->id, 'Pool')]);
    $quiz = Exam::quiz($this->course, [], [$question]);
    $this->put("/quizzes/{$quiz->id}/questions", ['version' => $quiz->layout_version, 'slots' => [['questionId' => $question->id, 'maxMark' => '1'], ['categoryId' => $category, 'maxMark' => '1']]]);
    Student::begin($this, $this->student, $quiz);
    $this->actingAs($this->teacher);

    foreach ([$question, $drawn] as $used) {
        $this->get("/questions/{$used->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('uses', [['title' => 'Midterm', 'url' => "/quizzes/{$quiz->id}", 'attempts' => 1]]));
    }

    $this->delete("/question-categories/{$category}")->assertSessionHasErrors('category');
    $this->delete("/courses/{$this->course->id}/questions", ['ids' => [$question->id, $drawn->id]]);
    expect(Question::query()->count())->toBe(2)
        ->and(resolve(QuestionBank::class)->currentVersions([$question->id]))->toHaveCount(1);
});

it('announces new times, and nothing else', function (): void {
    $this->post("/sections/{$this->section->id}/quizzes", ($this->form)())->assertSessionHasNoErrors();
    $quiz = Quiz::query()->sole()->id;
    Event::fake([QuizRescheduled::class]);

    $this->put("/quizzes/{$quiz}", ($this->form)(['attempts' => 2]))->assertSessionHasNoErrors();
    Event::assertNotDispatched(QuizRescheduled::class);

    $this->put("/quizzes/{$quiz}", ($this->form)(['opensAt' => '2027-01-20T10:00']))->assertSessionHasNoErrors();
    Event::assertDispatched(fn (QuizRescheduled $event): bool => $event->quizId === $quiz
        && $event->courseId === $this->course->id
        && $event->actorId === $this->teacher->id
        && $event->openedAt?->toIso8601ZuluString() === '2027-01-20T06:00:00Z'
        && $event->opensAt?->toIso8601ZuluString() === '2027-01-20T07:00:00Z');
});
