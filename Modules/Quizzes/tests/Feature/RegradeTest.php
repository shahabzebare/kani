<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Modules\Quizzes\Actions\ApplyRegrade;
use Modules\Quizzes\Actions\CheckRegrade;
use Modules\Quizzes\Actions\GradeAttempt;
use Modules\Quizzes\Actions\RecoverAttempts;
use Modules\Quizzes\Actions\ReleaseMarks;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Events\QuizRegraded;
use Modules\Quizzes\Jobs\RunApplyRegrade;
use Modules\Quizzes\Jobs\RunCheckRegrade;
use Modules\Quizzes\Jobs\RunGradeAttempt;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\MarkChange;
use Modules\Quizzes\Models\MarkCorrection;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;
use Modules\Quizzes\Models\Regrade;
use Modules\Quizzes\Models\RegradeResult;
use Modules\Quizzes\ReadModels\QuizQuestionUses;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\Student;

beforeEach(function (): void {
    Exam::freshRedis();
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    // The key of the first question says 9.81, and 9.8 is worth half. Two marks each, 20 points together.
    $this->question = Exam::question($this->course->id);
    $this->other = Exam::question($this->course->id, QuestionKind::TrueFalse);
    $this->exam = fn (array $form = [], ?array $questions = null): Quiz => Exam::quiz($this->course, $form, $questions ?? [$this->question, $this->other]);
    $this->sit = function (Quiz $quiz, ?string $choice, bool|string $second = true): User {
        $user = Campus::member($this->course, CourseRole::Student);
        Student::begin($this, $user, $quiz)->submit(($choice === null ? [] : [1 => ['choice' => $choice]]) + [2 => is_string($second) ? ['text' => $second] : ['choice' => $second ? 'true' : 'false']]);

        return $user;
    };
    // The right answer is 8.9 after all.
    $this->fix = fn (?Question $question = null, array $fractions = [0, 0, 1]): Question => Exam::question($this->course->id, content: ['choices' => [
        ['id' => 'right000', 'text' => '<p>9.81</p>', 'fraction' => $fractions[0], 'feedback' => '<p>No longer.</p>'],
        ['id' => 'half0000', 'text' => '<p>9.8</p>', 'fraction' => $fractions[1]],
        ['id' => 'wrong000', 'text' => '<p>8.9</p>', 'fraction' => $fractions[2]],
    ]], change: $question ?? $this->question);
    $this->start = fn (Quiz $quiz, array $changes, string $reason = 'The key was wrong.') => $this->actingAs($this->teacher)->from('/back')->post("/quizzes/{$quiz->id}/regrades", [
        'changes' => array_map(fn (int $id, string $correction): array => ['questionId' => $id, 'correction' => $correction], array_keys($changes), $changes),
        'reason' => $reason,
    ]);
    $this->confirm = fn (?int $checks = null) => $this->actingAs($this->teacher)->from('/back')
        ->post('/quiz-regrades/'.Regrade::query()->max('id').'/confirm', ['checks' => $checks ?? Regrade::query()->latest('id')->value('checks')]);
    $this->regrade = function (Quiz $quiz, array $changes): Regrade {
        ($this->start)($quiz, $changes)->assertSessionHasNoErrors();
        ($this->confirm)()->assertSessionHasNoErrors();

        $regrade = Regrade::query()->latest('id')->firstOrFail();
        expect($regrade->status)->toBe(RegradeStatus::Applied);

        return $regrade;
    };
    $this->points = fn (Quiz $quiz, User ...$users): array => array_map(
        fn (User $user): ?string => resolve(ActivityMarks::class)->findMany($quiz->id, [$user->id])[$user->id]->points ?? null, $users);
    $this->question1 = fn () => $this->get("/quizzes/{$this->quiz->id}/regrade")->assertOk()->inertiaProps('questions.0');
});

it('shows who would gain and lose before any mark changes', function (): void {
    $quiz = ($this->exam)();
    $before = [($this->sit)($quiz, 'right000'), ($this->sit)($quiz, 'half0000'), ($this->sit)($quiz, 'wrong000'), ($this->sit)($quiz, null)];
    ($this->fix)();

    ($this->start)($quiz, [$this->question->id => 'version'])->assertRedirect('/quiz-regrades/'.Regrade::query()->sole()->id);

    expect(($this->points)($quiz, ...$before))->toBe(['20.000', '15.000', '7.500', '10.000'])
        ->and(MarkChange::query()->count())->toBe(0)
        ->and(MarkCorrection::query()->count())->toBe(0);

    $regrade = Regrade::query()->sole();
    $this->get("/quiz-regrades/{$regrade->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::RegradePreview')
        ->where('regrade.status', 'ready')->where('regrade.reason', 'The key was wrong.')->where('regrade.checks', 1)
        ->where('regrade.summary.students', 4)->where('regrade.summary.up', 1)->where('regrade.summary.down', 2)->where('regrade.summary.seen', 0)
        ->has('students', 3)
        // The greatest loss comes first.
        ->where('students.0.userId', $before[0]->id)->where('students.0.oldPoints', 20)->where('students.0.newPoints', 10)
        ->where('students.1.newPoints', 10)->where('students.2.oldPoints', 7.5)->where('students.2.newPoints', 20)
        ->where('pages.total', 3));

    ($this->confirm)()->assertRedirect("/quiz-regrades/{$regrade->id}");

    expect(($this->points)($quiz, ...$before))->toBe(['10.000', '10.000', '20.000', '10.000'])
        ->and($regrade->refresh())->status->toBe(RegradeStatus::Applied)->confirmed_by->toBe($this->teacher->id)
        ->and(MarkChange::query()->where('regrade_id', $regrade->id)->orderBy('attempt_id')->get()->map(fn (MarkChange $change): array => [$change->kind->value, $change->old_mark, $change->new_mark, $change->actor_id])->all())
        ->toBe([['regrade', 2.0, 0.0, $this->teacher->id], ['regrade', 1.0, 0.0, $this->teacher->id], ['regrade', -0.5, 2.0, $this->teacher->id]])
        // What the student saw is still what the student saw.
        ->and(AttemptQuestion::query()->where('position', 1)->distinct()->pluck('question_version_id')->all())->toBe([$this->question->usable?->id]);

    $this->get("/quizzes/{$quiz->id}/regrade")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Regrade')->where('open', null)->has('earlier', 1)->where('earlier.0.author', resolve(UserDirectory::class)->findMany([$this->teacher->id])[$this->teacher->id]->name)
        ->where('earlier.0.changes.0.number', 1)->where('questions.0.correction', 'version')->where('questions.0.isOutdated', false));
});

it('lets nobody lose when both answers count', function (): void {
    $quiz = ($this->exam)();
    $students = [($this->sit)($quiz, 'right000'), ($this->sit)($quiz, 'half0000'), ($this->sit)($quiz, 'wrong000')];
    ($this->fix)();
    ($this->regrade)($quiz, [$this->question->id => 'either']);

    expect(($this->points)($quiz, ...$students))->toBe(['20.000', '15.000', '20.000']);
});

it('gives everybody the full mark, also for no answer', function (): void {
    $quiz = ($this->exam)();
    $students = [($this->sit)($quiz, 'wrong000'), ($this->sit)($quiz, null), ($this->sit)($quiz, null, false)];
    ($this->regrade)($quiz, [$this->question->id => 'full_marks']);

    expect(($this->points)($quiz, ...$students))->toBe(['20.000', '20.000', '10.000'])
        // Attempts handed in later get it as well.
        ->and(($this->points)($quiz, ($this->sit)($quiz, null)))->toBe(['20.000']);
});

it('takes a question out of the total, and back in', function (): void {
    $quiz = ($this->exam)();
    $students = [($this->sit)($quiz, 'right000', false), ($this->sit)($quiz, 'wrong000')];
    ($this->regrade)($quiz, [$this->question->id => 'not_counted']);

    expect(($this->points)($quiz, ...$students))->toBe(['0.000', '20.000'])
        ->and($quiz->refresh()->sum_marks)->toBe(2.0)
        ->and(($this->points)($quiz, ($this->sit)($quiz, 'right000')))->toBe(['20.000']);

    // The last question that counts has to stay.
    $this->quiz = $quiz;
    expect($this->actingAs($this->teacher)->get("/quizzes/{$quiz->id}/regrade")->inertiaProps('questions.1.options'))->not->toContain('not_counted');

    ($this->regrade)($quiz, [$this->question->id => 'original']);
    expect(($this->points)($quiz, ...$students))->toBe(['10.000', '7.500'])->and($quiz->refresh()->sum_marks)->toBe(4.0);
});

it('does not touch attempts in progress, and marks them by the new key later', function (): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    $running = Student::begin($this, Campus::member($this->course, CourseRole::Student), $quiz);
    $running->save([1 => ['choice' => 'wrong000']]);

    $rows = fn (): array => [Attempt::query()->findOrFail($running->attemptId)->only(['state', 'total_mark', 'updated_at', 'flushed_seq']), DB::table('quiz_attempt_questions')->where('attempt_id', $running->attemptId)->orderBy('position')->get()->all()];
    $before = $rows();
    ($this->fix)();
    ($this->regrade)($quiz, [$this->question->id => 'version']);

    expect($rows())->toEqual($before)->and(Regrade::query()->sole()->summary['running'])->toBe(1);
    $running->save([2 => ['choice' => 'true']])->assertJson(['status' => 'ok']);
    $running->submit([1 => ['choice' => 'wrong000'], 2 => ['choice' => 'true']]);

    expect(($this->points)($quiz, $running->user))->toBe(['20.000']);
});

it('keeps marks from a person', function (): void {
    $quiz = ($this->exam)();
    $student = ($this->sit)($quiz, 'right000');
    $attempt = Attempt::query()->sole();
    $this->actingAs($this->teacher)->put("/attempts/{$attempt->id}/questions/1/mark", ['mark' => '1.5', 'revision' => 0])->assertSessionHasNoErrors();
    ($this->fix)();
    ($this->regrade)($quiz, [$this->question->id => 'version']);

    expect(($this->points)($quiz, $student))->toBe(['17.500'])
        ->and(Regrade::query()->sole()->summary)->toMatchArray(['byHand' => 1, 'down' => 0])
        ->and(AttemptQuestion::query()->where('position', 1)->sole())->auto_mark->toBe(0.0)->manual_mark->toBe(1.5)->grading_revision->toBe(2);

    // The page that somebody still has open is out of date.
    $this->from('/back')->put("/attempts/{$attempt->id}/questions/1/mark", ['mark' => null, 'revision' => 1])->assertSessionHasErrors('mark');
    $this->put("/attempts/{$attempt->id}/questions/1/mark", ['mark' => null, 'revision' => 2])->assertSessionHasNoErrors();
    expect(($this->points)($quiz, $student))->toBe(['10.000']);
});

it('keeps overrides in the gradebook, and says so', function (): void {
    $quiz = ($this->exam)();
    $student = ($this->sit)($quiz, 'right000');
    GradeEntry::query()->sole()->update(['override_points' => 19, 'override_reason' => 'Extra work']);
    ($this->fix)();
    ($this->regrade)($quiz, [$this->question->id => 'version']);

    expect(GradeEntry::query()->sole())->override_points->toEqual(19)->activity_points->toEqual(10)
        ->and(($this->points)($quiz, $student))->toBe(['19.000'])
        ->and(RegradeResult::query()->sole()->is_kept)->toBeTrue();
});

it('counts who passes now, and what waits for a person no longer', function (): void {
    $essay = Exam::question($this->course->id, QuestionKind::Essay);
    $quiz = ($this->exam)(questions: [$this->question, $essay]);
    GradeItem::query()->whereNotNull('content_item_id')->sole()->update(['pass_points' => 10]);
    [$waits, $passes, $fails] = [($this->sit)($quiz, 'right000', 'Text'), ($this->sit)($quiz, 'wrong000', 'Text'), ($this->sit)($quiz, 'right000', 'Text')];
    $mark = fn (User $user, string $mark) => $this->actingAs($this->teacher)
        ->put('/attempts/'.Attempt::query()->where('user_id', $user->id)->value('id').'/questions/2/mark', ['mark' => $mark, 'revision' => 0])->assertSessionHasNoErrors();
    $mark($passes, '1');
    $mark($fails, '1');
    ($this->fix)();
    ($this->start)($quiz, [$this->question->id => 'version', $essay->id => 'full_marks'])->assertSessionHasNoErrors();

    expect(Regrade::query()->sole()->summary)->toMatchArray(['students' => 3, 'other' => 1, 'nowPass' => 1, 'nowFail' => 1, 'byHand' => 2]);
    ($this->confirm)();
    expect(($this->points)($quiz, $waits, $passes, $fails))->toBe(['10.000', '15.000', '5.000'])
        ->and(Attempt::query()->where('user_id', $waits->id)->sole()->state)->toBe(AttemptState::Graded);

    // Without the correction, a person has to read it again.
    ($this->regrade)($quiz, [$essay->id => 'original']);
    expect(($this->points)($quiz, $waits))->toBe([null])
        ->and(Attempt::query()->where('user_id', $waits->id)->sole()->state)->toBe(AttemptState::NeedsGrading);
});

it('tells students who have seen their marks, and only those whose mark changed', function (): void {
    Event::fake([QuizRegraded::class]);
    $quiz = ($this->exam)();
    [$changed, , $kept] = [($this->sit)($quiz, 'right000'), ($this->sit)($quiz, null), ($this->sit)($quiz, 'right000')];
    ($this->fix)();
    ($this->regrade)($quiz, [$this->question->id => 'version']);
    Event::assertNotDispatched(QuizRegraded::class);

    $this->travel(4)->hours();
    resolve(ReleaseMarks::class)->handle();
    GradeEntry::query()->where('user_id', $kept->id)->update(['override_points' => 19, 'override_reason' => 'Extra work']);
    ($this->regrade)($quiz, [$this->question->id => 'original']);

    Event::assertDispatched(fn (QuizRegraded $event): bool => $event->studentIds === [$changed->id] && $event->quizId === $quiz->id);
    expect(Regrade::query()->latest('id')->firstOrFail()->summary)->toMatchArray(['seen' => 2, 'seenDown' => 0, 'kept' => 1]);
});

it('counts the best attempt again', function (): void {
    $quiz = ($this->exam)(['attempts' => 2]);
    $user = Campus::member($this->course, CourseRole::Student);

    foreach (['right000', 'wrong000'] as $choice) {
        Student::begin($this, $user, $quiz)->submit([1 => ['choice' => $choice]]);
    }

    expect(Attempt::query()->where('is_counted', true)->value('number'))->toBe(1);
    ($this->fix)();
    ($this->regrade)($quiz, [$this->question->id => 'version']);
    expect(Attempt::query()->where('is_counted', true)->value('number'))->toBe(2)->and(($this->points)($quiz, $user))->toBe(['10.000']);
});

it('changes nothing the second time', function (): void {
    $quiz = ($this->exam)();
    $student = ($this->sit)($quiz, 'right000');
    ($this->fix)();
    $regrade = ($this->regrade)($quiz, [$this->question->id => 'version']);
    $history = GradeEntry::query()->sole()->updated_at;

    ($this->confirm)()->assertSessionHasNoErrors();
    resolve(ApplyRegrade::class)->handle($regrade->id);
    resolve(ApplyRegrade::class)->handle($regrade->id + 1);
    resolve(CheckRegrade::class)->handle($regrade->id);
    $this->delete("/quiz-regrades/{$regrade->id}")->assertRedirect("/quizzes/{$quiz->id}/regrade");

    expect(MarkChange::query()->count())->toBe(1)
        ->and($regrade->refresh()->status)->toBe(RegradeStatus::Applied)
        ->and(GradeEntry::query()->sole()->updated_at)->toEqual($history)
        ->and(($this->points)($quiz, $student))->toBe(['10.000']);
});

it('leaves nothing behind when it breaks halfway, and finishes the next time', function (): void {
    $quiz = ($this->exam)();
    $student = ($this->sit)($quiz, 'right000');
    ($this->fix)();
    ($this->start)($quiz, [$this->question->id => 'version']);
    Queue::fake();
    ($this->confirm)();
    $regrade = Regrade::query()->sole();
    Queue::assertPushedOn('grades', RunApplyRegrade::class);
    $isBroken = true;
    Regrade::updating(function () use (&$isBroken): void {
        throw_if($isBroken, RuntimeException::class, 'The server lost its power.');
    });

    expect(fn () => resolve(ApplyRegrade::class)->handle($regrade->id))->toThrow(RuntimeException::class)
        ->and(MarkChange::query()->count())->toBe(0)
        ->and(MarkCorrection::query()->count())->toBe(0)
        ->and(($this->points)($quiz, $student))->toBe(['20.000']);

    $isBroken = false;
    // The queue lost it, too.
    $this->travel(3)->minutes();
    resolve(RecoverAttempts::class)->handle();
    Queue::assertPushedTimes(RunApplyRegrade::class, 2);
    Queue::assertNotPushed(RunCheckRegrade::class);
    resolve(ApplyRegrade::class)->handle($regrade->id);
    expect(($this->points)($quiz, $student))->toBe(['10.000'])->and($regrade->refresh()->status)->toBe(RegradeStatus::Applied);
});

it('starts a lost calculation again, and gives up in the end', function (): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    Queue::fake();
    ($this->start)($quiz, [$this->question->id => 'full_marks']);
    $this->travel(3)->minutes();
    resolve(RecoverAttempts::class)->handle();
    Queue::assertPushedTimes(RunCheckRegrade::class, 2);
    ($this->confirm)(0)->assertSessionHasErrors(['regrade' => __('quizzes.regrade.look_again')]);

    $id = Regrade::query()->sole()->id;
    new RunCheckRegrade($id)->failed();
    expect(Regrade::query()->sole()->status)->toBe(RegradeStatus::Failed)
        ->and(new RunApplyRegrade($id)->uniqueId())->toBe((string) $id)->and(new RunCheckRegrade($id)->uniqueId())->toBe((string) $id);

    ($this->start)($quiz, [$this->question->id => 'full_marks']);
    resolve(CheckRegrade::class)->handle($id + 1);
    ($this->confirm)();
    new RunApplyRegrade($id + 1)->failed();
    expect(Regrade::query()->latest('id')->firstOrFail()->status)->toBe(RegradeStatus::Failed)->and(MarkChange::query()->count())->toBe(0);
});

it('asks again when the numbers are out of date', function (Closure $change): void {
    $quiz = ($this->exam)();
    $student = ($this->sit)($quiz, 'right000');
    ($this->fix)();
    ($this->start)($quiz, [$this->question->id => 'version']);
    $change->call($this, $quiz);
    ($this->confirm)()->assertSessionHasNoErrors();

    expect(Regrade::query()->sole())->status->toBe(RegradeStatus::Ready)->was_outdated->toBeTrue()->checks->toBe(2)
        ->and(MarkChange::query()->count())->toBe(0);

    // Somebody who still looks at the first numbers can't confirm the second.
    ($this->confirm)(1)->assertSessionHasErrors(['regrade' => __('quizzes.regrade.look_again')]);
    ($this->confirm)()->assertSessionHasNoErrors();
    expect(Regrade::query()->sole()->status)->toBe(RegradeStatus::Applied)
        ->and(AttemptQuestion::query()->where('position', 1)->sole()->auto_mark)->toBe(0.0);
})->with([
    'an hour' => [function (): void {
        $this->travel(61)->minutes();
    }],
    'other points' => [function (Quiz $quiz): void {
        $this->put("/quizzes/{$quiz->id}", ['details' => ['title' => 'Midterm'], 'closesAt' => Exam::clock(now()->addDay()), 'maxPoints' => '10'])->assertSessionHasNoErrors();
    }],
]);

it('lets a newer regrade replace one that waits, but not one that runs', function (): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    ($this->start)($quiz, [$this->question->id => 'full_marks']);
    ($this->start)($quiz, [$this->other->id => 'full_marks'])->assertSessionHasNoErrors();
    expect(Regrade::query()->orderBy('id')->get()->map(fn (Regrade $regrade): string => $regrade->status->value)->all())->toBe(['cancelled', 'ready']);

    Queue::fake();
    ($this->confirm)();
    ($this->start)($quiz, [$this->question->id => 'full_marks'])->assertSessionHasErrors(['changes' => __('quizzes.regrade.busy')]);
    $this->get("/quizzes/{$quiz->id}/regrade")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('open', Regrade::query()->max('id')));
});

it('drops a regrade that nobody wants', function (): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    ($this->start)($quiz, [$this->question->id => 'full_marks']);
    $id = Regrade::query()->sole()->id;
    $this->delete("/quiz-regrades/{$id}")->assertRedirect("/quizzes/{$quiz->id}/regrade");
    ($this->confirm)()->assertSessionHasErrors('regrade');
    expect(Regrade::query()->sole()->status)->toBe(RegradeStatus::Cancelled)->and(MarkChange::query()->count())->toBe(0);
});

it('refuses what cannot work', function (Closure $changes, string $message, string $reason = 'Unfair'): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    ($this->start)($quiz, $changes->call($this), $reason)->assertSessionHasErrors();
    expect(session('errors')->first())->toBe(__($message, ['name' => '']))->and(Regrade::query()->count())->toBe(0);
})->with([
    'nothing chosen' => [fn (): array => [], 'quizzes.regrade.choose_one'],
    'no reason' => [fn (): array => [$this->question->id => 'full_marks'], 'quizzes.regrade.reason_missing', ' '],
    'a question of another quiz' => [fn (): array => [Exam::question($this->course->id)->id => 'full_marks'], 'quizzes.regrade.not_possible'],
    'nothing left' => [fn (): array => [$this->question->id => 'not_counted', $this->other->id => 'not_counted'], 'quizzes.regrade.nothing_left'],
]);

it('refuses a version that did not change', function (): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    ($this->start)($quiz, [$this->question->id => 'version'])->assertSessionHasErrors('changes');
    expect(Regrade::query()->count())->toBe(0);
});

it('offers what fits the question', function (Closure $prepare, ?string $problem, array $options, bool $isOutdated): void {
    $this->quiz = $prepare->call($this);
    ($this->sit)($this->quiz, 'right000');
    $this->after?->call($this);
    $this->actingAs($this->teacher);

    expect(($this->question1)())->toMatchArray(['problem' => $problem, 'options' => $options, 'isOutdated' => $isOutdated]);
    $this->get("/quizzes/{$this->quiz->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('staff.canRegrade', true)->where('staff.isOutdated', $isOutdated));
})->with([
    'the same version' => [function (): Quiz {
        $this->after = null;

        return ($this->exam)();
    }, 'same', ['full_marks', 'not_counted'], false],
    'a new key' => [function (): Quiz {
        $this->after = fn () => ($this->fix)();

        return ($this->exam)();
    }, null, ['version', 'either', 'full_marks', 'not_counted'], true],
    'other choices' => [function (): Quiz {
        $this->after = fn (): Question => Exam::question($this->course->id, content: ['choices' => [
            ['id' => 'right000', 'text' => '<p>9.81</p>', 'fraction' => 1],
            ['id' => 'other000', 'text' => '<p>8.9</p>', 'fraction' => 0],
        ]], change: $this->question);

        return ($this->exam)();
    }, 'choices', ['full_marks', 'not_counted'], true],
    'an essay' => [function (): Quiz {
        $this->after = null;

        return ($this->exam)(questions: [Exam::question($this->course->id, QuestionKind::Essay), $this->other]);
    }, 'essay', ['full_marks', 'not_counted'], false],
]);

it('corrects a question that was drawn at random', function (): void {
    $this->quiz = Exam::quiz($this->course, [], [$this->other])->refresh();
    $category = Exam::category($this->course->id, 'Drawn');
    $drawn = Exam::question($this->course->id, form: ['categoryId' => $category]);
    $this->actingAs($this->teacher)->put("/quizzes/{$this->quiz->id}/questions", ['version' => $this->quiz->layout_version, 'slots' => [
        ['maxMark' => '2', 'questionId' => $this->other->id], ['maxMark' => '2', 'categoryId' => $category],
    ]])->assertSessionHasNoErrors();
    $user = Campus::member($this->course, CourseRole::Student);
    Student::begin($this, $user, $this->quiz)->submit([1 => ['choice' => 'true'], 2 => ['choice' => 'wrong000']]);
    ($this->fix)($drawn);

    expect($this->actingAs($this->teacher)->get("/quizzes/{$this->quiz->id}/regrade")->inertiaProps('questions.1'))->toMatchArray(['id' => $drawn->id, 'number' => null, 'options' => ['version', 'either', 'full_marks']]);
    ($this->regrade)($this->quiz, [$drawn->id => 'version']);
    expect(($this->points)($this->quiz, $user))->toBe(['20.000']);
});

it('tells a student what was corrected', function (string $correction, array $first): void {
    $quiz = ($this->exam)(['review' => 'practice']);
    $student = ($this->sit)($quiz, 'right000');
    ($this->fix)();
    ($this->regrade)($quiz, [$this->question->id => $correction]);
    $id = Attempt::query()->sole()->id;

    expect($this->actingAs($student)->get("/attempts/{$id}")->inertiaProps('questions.0'))->toMatchArray($first);
    // The teacher still sees the key.
    expect($this->actingAs($this->teacher)->get("/attempts/{$id}/review")->inertiaProps('questions.0.key'))->not->toBeNull();
})->with([
    'the new key' => ['version', ['correction' => 'version', 'result' => 'incorrect', 'mark' => 0, 'feedback' => ['<p>No longer.</p>']]],
    'both' => ['either', ['correction' => 'either', 'result' => 'correct', 'mark' => 2, 'feedback' => ['<p>Yes.</p>']]],
    'full marks' => ['full_marks', ['correction' => 'full_marks', 'result' => null, 'mark' => 2, 'key' => null, 'feedback' => []]],
    'not counted' => ['not_counted', ['correction' => 'not_counted', 'result' => null, 'mark' => null, 'maxMark' => null, 'key' => null]],
]);

it('lets a student open the images of the version that decided', function (): void {
    $quiz = ($this->exam)();
    $student = ($this->sit)($quiz, 'right000');
    $new = ($this->fix)()->latest_version_id;
    $shows = fn (): bool => resolve(QuizQuestionUses::class)->shows([$new], $student->id);
    expect($shows())->toBeFalse();
    ($this->regrade)($quiz, [$this->question->id => 'version']);
    expect($shows())->toBeTrue();
});

it('is only for teachers', function (CourseRole $role): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    ($this->start)($quiz, [$this->question->id => 'full_marks']);
    $id = Regrade::query()->sole()->id;
    $this->actingAs(Campus::member($this->course, $role));

    foreach ([['get', "/quizzes/{$quiz->id}/regrade"], ['get', "/quiz-regrades/{$id}"], ['post', "/quiz-regrades/{$id}/confirm"], ['delete', "/quiz-regrades/{$id}"]] as [$method, $address]) {
        $this->{$method}($address)->assertForbidden();
    }

    $this->post("/quizzes/{$quiz->id}/regrades", ['changes' => [['questionId' => $this->question->id, 'correction' => 'full_marks']], 'reason' => 'Please'])->assertForbidden();
    expect(Regrade::query()->sole()->status)->toBe(RegradeStatus::Ready);
})->with([CourseRole::Assistant, CourseRole::Student]);

it('starts a copy of the quiz fresh', function (): void {
    $quiz = ($this->exam)();
    ($this->sit)($quiz, 'right000');
    ($this->regrade)($quiz, [$this->question->id => 'not_counted']);
    $this->post("/content/{$quiz->id}/duplicate")->assertRedirect();
    $copy = Quiz::query()->whereKeyNot($quiz->id)->first();

    expect($copy?->sum_marks)->toBe(4.0)->and(QuizSlot::query()->where('quiz_id', $copy?->id)->where('is_counted', false)->count())->toBe(0);
});

it('marks no attempt while the marks change', function (): void {
    $quiz = ($this->exam)();
    $student = Student::begin($this, Campus::member($this->course, CourseRole::Student), $quiz);
    Queue::fake();
    $student->submit([1 => ['choice' => 'right000'], 2 => ['choice' => 'true']]);
    // The lock of ApplyRegrade, held by another connection.
    config(['database.connections.second' => config('database.connections.pgsql')]);
    $other = DB::connection('second');
    $other->beginTransaction();
    $other->select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["quiz-marks:{$quiz->id}"]);

    expect(resolve(GradeAttempt::class)->handle($student->attemptId))->toBeFalse();
    new RunGradeAttempt($student->attemptId)->handle(resolve(GradeAttempt::class));
    Queue::assertPushed(RunGradeAttempt::class, fn (RunGradeAttempt $job): bool => $job->delay !== null);

    $other->rollBack();
    expect(resolve(GradeAttempt::class)->handle($student->attemptId))->toBeTrue()
        ->and(Attempt::query()->sole()->state)->toBe(AttemptState::Graded);
});

it('costs the same queries for a class of any size', function (): void {
    $quiz = ($this->exam)();
    $count = function () use ($quiz): array {
        ($this->fix)();
        DB::enableQueryLog();
        ($this->regrade)($quiz, [$this->question->id => 'full_marks']);
        $apply = count(DB::getQueryLog());
        DB::flushQueryLog();
        $this->get('/quiz-regrades/'.Regrade::query()->max('id'))->assertOk();
        $show = count(DB::getQueryLog());
        DB::disableQueryLog();
        DB::flushQueryLog();
        ($this->regrade)($quiz, [$this->question->id => 'original']);

        return [$apply, $show];
    };
    ($this->sit)($quiz, 'wrong000');
    $count();
    $one = $count();
    ($this->sit)($quiz, 'wrong000');
    ($this->sit)($quiz, 'half0000');
    ($this->sit)($quiz, null);

    [$apply, $show] = $count();
    expect($apply)->toBeLessThanOrEqual($one[0])->and($show)->toBe($one[1]);
});

it('regrades while a student with an extension still answers', function (): void {
    $this->freezeSecond();
    [$ill, $other] = [Campus::member($this->course, CourseRole::Student), Campus::member($this->course, CourseRole::Student)];
    $quiz = Exam::quiz($this->course, ['review' => 'exam', 'closesAt' => Exam::clock(now()->addMinutes(40)), 'timeLimit' => 30], [$this->question]);
    $late = Student::begin($this, $ill, $quiz);
    Student::begin($this, $other, $quiz)->submit([1 => ['choice' => 'wrong000']])->assertOk();
    $late->save([1 => ['choice' => 'wrong000']])->assertOk();
    $this->actingAs($this->teacher)->put("/quizzes/{$quiz->id}/extensions", ['studentIds' => [$ill->id], 'extraMinutes' => 60, 'reason' => 'Was ill'])->assertSessionHasNoErrors();
    $this->travel(45)->minutes();

    $address = $this->actingAs($this->teacher)->post("/quizzes/{$quiz->id}/regrades", ['changes' => [['questionId' => $this->question->id, 'correction' => 'full_marks']], 'reason' => 'Unclear.'])->assertSessionHasNoErrors()->headers->get('Location');
    $this->post("{$address}/confirm", ['checks' => 1])->assertSessionHasNoErrors();

    $points = fn ($student): mixed => $this->actingAs($student)->get("/quizzes/{$quiz->id}")->inertiaProps('attempts.points');
    expect((float) $points($other))->toBe(20.0)->and($points($ill))->toBeNull();

    $late->submit([1 => ['choice' => 'wrong000']])->assertOk();
    expect((float) $points($ill))->toBe(20.0);
});
