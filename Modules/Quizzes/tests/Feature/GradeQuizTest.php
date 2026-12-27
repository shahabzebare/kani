<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Modules\Quizzes\Actions\GradeAttempt;
use Modules\Quizzes\Actions\RecoverAttempts;
use Modules\Quizzes\Actions\ReleaseMarks;
use Modules\Quizzes\Actions\SendMarks;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\LateAnswer;
use Modules\Quizzes\Models\MarkChange;
use Modules\Quizzes\Models\Quiz;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\Student;

beforeEach(function (): void {
    Exam::freshRedis();
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->user = Campus::member($this->course, CourseRole::Student);
    // One choice and one essay, two marks each, worth 20 points together.
    $this->exam = fn (array $form = []): Quiz => Exam::quiz($this->course, $form, [Exam::question($this->course->id), Exam::question($this->course->id, QuestionKind::Essay)]);
    $this->points = fn (int $quizId): ?string => resolve(ActivityMarks::class)->findMany($quizId, [$this->user->id])[$this->user->id]->points ?? null;
    $this->mark = fn (int $attemptId, int $position, ?string $mark, int $revision = 0, ?string $comment = null) => $this->actingAs($this->teacher)->from('/back')
        ->put("/attempts/{$attemptId}/questions/{$position}/mark", ['mark' => $mark, 'comment' => $comment, 'revision' => $revision]);
});

it('waits for a person when there is an essay', function (): void {
    $quiz = ($this->exam)();
    $student = Student::begin($this, $this->user, $quiz);
    $student->submit([1 => ['choice' => 'right000'], 2 => ['text' => 'Newton said']]);

    $attempt = Attempt::query()->sole();

    expect($attempt)->state->toBe(AttemptState::NeedsGrading)->total_mark->toBeNull()
        ->and(($this->points)($quiz->id))->toBeNull()
        ->and(GradeEntry::query()->sole()->activity_status->value)->toBe('pending');

    ($this->mark)($attempt->id, 2, '2.5')->assertSessionHasErrors(['mark' => __('quizzes.grading.too_high', ['max' => '2'])]);
    ($this->mark)($attempt->id, 2, '1.5', comment: 'Good start')->assertSessionHasNoErrors();
    ($this->mark)($attempt->id, 2, '2')->assertSessionHasErrors(['mark' => __('quizzes.grading.changed')]);

    expect($attempt->refresh())->state->toBe(AttemptState::Graded)->total_mark->toBe(3.5)->is_counted->toBeTrue()
        ->and(($this->points)($quiz->id))->toBe('17.500')
        ->and(MarkChange::query()->sole())->old_mark->toBeNull()->new_mark->toBe(1.5)->actor_id->toBe($this->teacher->id);

    // A mark by hand also replaces an automatic one, and can be taken back.
    ($this->mark)($attempt->id, 1, '0');
    expect(($this->points)($quiz->id))->toBe('7.500');
    ($this->mark)($attempt->id, 1, null, 1);
    ($this->mark)($attempt->id, 2, null, 1);
    expect($attempt->refresh()->state)->toBe(AttemptState::NeedsGrading)
        ->and(MarkChange::query()->latest('id')->firstOrFail()->kind->value)->toBe('override_cleared');
});

it('marks an attempt once', function (): void {
    $student = Student::begin($this, $this->user, Exam::quiz($this->course));
    resolve(GradeAttempt::class)->handle($student->attemptId);
    expect(Attempt::query()->sole()->state)->toBe(AttemptState::InProgress);

    $student->submit([5 => ['text' => '9.8']]);
    resolve(GradeAttempt::class)->handle($student->attemptId);
    expect(Attempt::query()->sole()->total_mark)->toBe(2.0);
});

it('counts the attempt that the teacher chose', function (string $method, string $points, ?int $counted): void {
    $quiz = Exam::quiz($this->course, ['attempts' => 3, 'gradeMethod' => $method], [Exam::question($this->course->id)]);

    foreach (['half0000', 'right000', 'wrong000'] as $choice) {
        Student::begin($this, $this->user, $quiz)->submit([1 => ['choice' => $choice]]);
    }

    expect(($this->points)($quiz->id))->toBe($points)
        ->and(Attempt::query()->where('is_counted', true)->value('number'))->toBe($counted);
})->with([['highest', '20.000', 2], ['average', '10.000', null], ['first', '10.000', 1], ['last', '0.000', 3]]);

it('says when a better mark may still come', function (): void {
    $quiz = ($this->exam)(['attempts' => 2]);
    Student::begin($this, $this->user, $quiz)->submit([1 => ['choice' => 'right000']]);
    Student::begin($this, $this->user, $quiz)->submit([1 => ['choice' => 'right000'], 2 => ['text' => 'More']]);

    expect(($this->points)($quiz->id))->toBe('10.000')->and(GradeEntry::query()->sole()->activity_status->value)->toBe('provisional');
});

it('releases marks when the quiz has closed', function (): void {
    $quiz = ($this->exam)();
    $student = Student::begin($this, $this->user, $quiz);
    $student->submit([1 => ['choice' => 'right000']]);

    $released = fn (): bool => GradeEntry::query()->sole()->activity_released_at !== null;
    resolve(ReleaseMarks::class)->handle();
    expect($released())->toBeFalse();
    $this->actingAs($this->user)->get("/quizzes/{$quiz->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('attempts.points', null)->where('attempts.rows.0.points', null)->where('attempts.rows.0.canReview', false)->where('staff', null));
    $this->get("/attempts/{$student->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Receipt')->where('questions', [])->where('answered', 1)->where('total', 2)->where('attempt.points', null));

    $this->travel(4)->hours();
    resolve(ReleaseMarks::class)->handle();
    expect($released())->toBeTrue()->and($quiz->refresh()->marks_released_at)->not->toBeNull();
    $this->get("/quizzes/{$quiz->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('attempts.points', 10)->where('attempts.rows.0.points', 10)->where('attempts.rows.0.canReview', true));
    $this->get("/attempts/{$student->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('questions.0.result', 'correct')->where('questions.0.mark', 2)->where('questions.0.key', null)->where('questions.0.feedback', ['<p>Yes.</p>']));

    // More time for the exam hides the marks again.
    $this->actingAs($this->teacher)->put("/quizzes/{$quiz->id}", ['details' => ['title' => 'Midterm'], 'closesAt' => Exam::clock(now()->addDay()), 'maxPoints' => '10'])->assertSessionHasNoErrors();
    expect($released())->toBeFalse()->and(($this->points)($quiz->id))->toBe('5.000');

    $this->put("/quizzes/{$quiz->id}", ['details' => ['title' => 'Midterm'], 'maxPoints' => '10', 'review' => 'practice'])->assertSessionHasNoErrors();
    expect($released())->toBeTrue();
});

it('shows a practice quiz at once, and never what is only for staff', function (): void {
    $quiz = ($this->exam)(['review' => 'practice', 'attempts' => 2]);
    $student = Student::begin($this, $this->user, $quiz);
    $student->submit([1 => ['choice' => 'half0000'], 2 => ['text' => 'Newton']]);

    $page = $this->get("/attempts/{$student->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('questions.0.key.correctOptions', ['right000'])->where('questions.0.result', 'partial')->where('questions.1.result', 'needs_grading'));
    expect($page->getContent())->not->toContain('both laws');

    ($this->mark)($student->attemptId, 2, '1');
    ($this->mark)($student->attemptId, 1, '2');
    $this->actingAs($this->user)->travel(5)->minutes();
    $this->get("/attempts/{$student->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('questions.0.result', 'correct')->where('questions.1.result', 'partial')->where('attempt.points', 15));

    ($this->mark)($student->attemptId, 2, '0', 1);
    // The teacher hides the column in the gradebook.
    GradeItem::query()->where('content_item_id', $quiz->id)->update(['release_state' => 'hidden']);
    $this->actingAs($this->user)->get("/attempts/{$student->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('attempt.points', null)->where('questions.0.mark', null)->where('questions.0.result', null)->where('questions.0.key', null));
});

it('shows nothing when the teacher wants that', function (): void {
    $quiz = ($this->exam)(['review' => 'nothing']);
    $student = Student::begin($this, $this->user, $quiz);
    $student->submit([1 => ['choice' => 'right000']]);
    $this->travel(4)->hours();

    $this->get("/attempts/{$student->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('questions', [])->where('attempt.canReview', false));
});

it('ends an attempt whose time is over when the student comes back', function (): void {
    $quiz = ($this->exam)(['review' => 'marks_after_close']);
    $student = Student::begin($this, $this->user, $quiz);
    Attempt::query()->update(['deadline_at' => now()->subMinute()]);
    resolve(ExamStore::class)->reschedule(Attempt::query()->sole(), 10, []);

    $this->get("/attempts/{$student->attemptId}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Quizzes::Receipt'));
    expect(Attempt::query()->sole()->submitted_by?->value)->toBe('deadline');
    $this->actingAs(Campus::member($this->course, CourseRole::Student))->get("/attempts/{$student->attemptId}")->assertNotFound();
});

it('sends marks that a lost job left behind', function (): void {
    $quiz = ($this->exam)();
    Student::begin($this, $this->user, $quiz)->submit([1 => ['choice' => 'right000']]);
    Attempt::query()->update(['marks_sent' => false, 'total_mark' => 4]);
    resolve(RecoverAttempts::class)->handle();

    expect(($this->points)($quiz->id))->toBe('20.000');
    resolve(SendMarks::class)->handle($quiz->id);
    resolve(SendMarks::class)->handle(999);

    expect(Attempt::query()->toSend()->count())->toBe(0);
});

it('gives nothing for a quiz without marks', function (): void {
    $quiz = ($this->exam)();
    $quiz->update(['sum_marks' => 0]);
    Student::begin($this, $this->user, $quiz)->submit([1 => ['choice' => 'right000']]);

    expect(($this->points)($quiz->id))->toBe('0.000');
});

it('lets a teacher decide about late answers', function (): void {
    $quiz = ($this->exam)();
    $student = Student::begin($this, $this->user, $quiz);
    Attempt::query()->update(['deadline_at' => now()->subMinute()]);
    resolve(ExamStore::class)->reschedule(Attempt::query()->sole(), 10, []);
    $student->submit([1 => ['choice' => 'right000'], 2 => ['text' => 'Newton']])->assertJson(['lateAnswers' => 2]);
    [$first, $second] = LateAnswer::query()->orderBy('position')->pluck('id')->all();

    $this->put("/late-answers/{$first}", ['accept' => true])->assertForbidden();
    $this->actingAs($this->teacher)->get("/attempts/{$student->attemptId}/review")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('late', 2)->where('attempt.points', 0));
    $this->put("/late-answers/{$first}", ['accept' => true])->assertRedirect();
    $this->put("/late-answers/{$second}", ['accept' => false])->assertRedirect();
    $this->put("/late-answers/{$second}", ['accept' => true])->assertNotFound();

    expect(($this->points)($quiz->id))->toBe('10.000')
        ->and(AttemptQuestion::query()->at($student->attemptId, 2)->sole()->response)->toBeNull()
        ->and(MarkChange::query()->sole())->old_mark->toBe(0.0)->new_mark->toBe(2.0);
});

it('lists every student, also those who did not come', function (): void {
    $quiz = ($this->exam)();
    $absent = Campus::member($this->course, CourseRole::Student);
    $student = Student::begin($this, $this->user, $quiz);
    $student->submit([1 => ['choice' => 'right000'], 2 => ['text' => 'Newton']]);
    // An essay that waits is not a zero.
    $this->actingAs($this->teacher)->get("/quizzes/{$quiz->id}/results")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('summary.average', null)->where('summary.toGrade', 1));
    ($this->mark)($student->attemptId, 2, '1');

    $this->get("/quizzes/{$quiz->id}/results")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Results')->has('students', 2)->where('pages.total', 2)
        ->where('summary.finished', 1)->where('summary.average', 15)->where('summary.running', 0)
        ->where('students', fn ($students): bool => collect($students)->firstWhere('userId', $absent->id)['attempts'] === []
            && collect($students)->firstWhere('userId', $this->user->id)['attempts'][0]['points'] === 15));
    $this->get("/quizzes/{$quiz->id}/results?search=nobody-has-this-name")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('students', 0));
    $this->get("/attempts/{$student->attemptId}/review")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Review')->where('canGrade', true)->has('events', 3)->where('questions.1.key.graderInfo', '<p>Look for both laws.</p>')->where('questions.1.isManual', true));
});

it('hands in for a student who left', function (): void {
    $student = Student::begin($this, $this->user, ($this->exam)());
    $student->save([1 => ['choice' => 'right000']]);
    $this->actingAs($this->teacher)->get("/attempts/{$student->attemptId}/review")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('questions', []));
    $this->post("/attempts/{$student->attemptId}/submit")->assertRedirect();

    expect(Attempt::query()->sole())->submitted_by->value->toBe('teacher')->total_mark->toBe(2.0);
});

it('queues essays without names', function (): void {
    $quiz = ($this->exam)();
    $this->put("/quizzes/{$quiz->id}")->assertRedirect();
    $students = [$this->user, Campus::member($this->course, CourseRole::Student)];

    foreach ($students as $user) {
        Student::begin($this, $user, $quiz)->submit([2 => ['text' => 'By '.$user->id]]);
    }

    $address = "/quizzes/{$quiz->id}/grading";
    $this->get($address)->assertForbidden();
    $page = $this->actingAs($this->teacher)->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Grading')->where('slots.0.number', 2)->where('slots.0.waiting', 2)->has('answers', 2)->where('answers.0.name', null))->inertiaProps('answers');
    expect($page[0]['code'])->toMatch('/^[0-9A-F]{4}$/');

    ($this->mark)($page[0]['attemptId'], 2, '1');
    $quiz->update(['anonymous_grading' => false]);
    $this->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('answers', 1)->where('slots.0.waiting', 1)->where('slots.0.total', 2)->whereNot('answers.0.name', null));
    $this->get("{$address}?all=1")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('answers', 2));
});

it('names a drawn essay in the queue', function (): void {
    $essay = Exam::question($this->course->id, QuestionKind::Essay);
    $quiz = ($this->exam)();
    $quiz->slots()->where('position', 2)->update(['question_id' => null, 'random_category_id' => $essay->category_id]);
    $quiz->slots()->where('position', 1)->delete();
    Question::query()->where('type', '<>', 'essay')->update(['is_hidden' => true]);
    Student::begin($this, $this->user, $quiz)->submit([1 => ['text' => 'Text']]);

    $this->actingAs($this->teacher)->get("/quizzes/{$quiz->id}/grading")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('slots.0.name', __('quizzes.random_question')));
});

it('costs the same queries for a class of any size', function (int $size): void {
    $quiz = ($this->exam)(['anonymous' => false]);

    foreach (range(1, $size) as $ignored) {
        Student::begin($this, Campus::member($this->course, CourseRole::Student), $quiz)->submit([2 => ['text' => 'Text']]);
    }

    $this->actingAs($this->teacher)->get("/quizzes/{$quiz->id}/results")->assertOk();
    $this->expectsDatabaseQueryCount(30);
    $this->get("/quizzes/{$quiz->id}/results")->assertOk();
    $this->get("/quizzes/{$quiz->id}/grading")->assertOk();
})->with([1, 6]);
