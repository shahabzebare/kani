<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Redis;
use Inertia\Testing\AssertableInertia;
use Modules\Core\Enums\Queue;
use Modules\Courses\Enums\CourseRole;
use Modules\Questions\Enums\QuestionKind;
use Modules\Quizzes\Actions\FlushAnswers;
use Modules\Quizzes\Actions\RecoverAttempts;
use Modules\Quizzes\Actions\StartAttempt;
use Modules\Quizzes\Actions\SubmitAttempt;
use Modules\Quizzes\Actions\SweepDeadlines;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\SubmittedBy;
use Modules\Quizzes\Events\AttemptGraded;
use Modules\Quizzes\Events\AttemptSubmitted;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Jobs\RunDeleteOldPreviews;
use Modules\Quizzes\Jobs\RunFlushAnswers;
use Modules\Quizzes\Jobs\RunGradeAttempt;
use Modules\Quizzes\Jobs\RunRecoverAttempts;
use Modules\Quizzes\Jobs\RunReleaseMarks;
use Modules\Quizzes\Jobs\RunSweepDeadlines;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptEvent;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\LateAnswer;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\Student;

beforeEach(function (): void {
    Exam::freshRedis();
    $this->course = Campus::course();
    $this->user = Campus::member($this->course, CourseRole::Student);
    $this->quiz = Exam::quiz($this->course);
    // The questions are in the order of QuestionKind.
    $this->right = [
        1 => ['choice' => 'right000'],
        2 => ['choices' => ['right001', 'right002']],
        3 => ['choice' => 'true'],
        4 => ['text' => 'اربيل'],
        5 => ['text' => '9.8'],
    ];
    $this->stored = fn (int $attemptId): array => AttemptQuestion::query()->ofAttempt($attemptId)->orderBy('position')->get()
        ->mapWithKeys(fn (AttemptQuestion $row): array => [$row->position => $row->response])->filter()->all();
    // What a browser does to Redis time is not in our hands, so tests move the deadline instead.
    $this->deadline = function (int $attemptId, int $secondsAgo): void {
        Attempt::query()->whereKey($attemptId)->update(['deadline_at' => now()->subSeconds($secondsAgo)]);
        resolve(ExamStore::class)->reschedule(Attempt::query()->findOrFail($attemptId), 10, []);
    };
});

it('gives a student their paper without the answers', function (): void {
    $this->actingAs($this->user)->post("/quizzes/{$this->quiz->id}/attempts")->assertRedirect();
    $attempt = Attempt::query()->sole();

    $response = $this->get("/attempts/{$attempt->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Quizzes::Attempt')
        ->where('title', 'Midterm')
        ->has('attempt.questions', 6)
        ->where('attempt.questions.0.maxMark', 2)
        ->where('attempt.deadline', now()->addHour()->getTimestampMs())
        ->where('attempt.answers', []));

    expect($response->getContent())->not->toContain('fraction', 'both laws')
        ->and($attempt->number)->toBe(1)
        ->and(AttemptEvent::query()->orderBy('id')->pluck('kind')->all())->toBe(['started', 'opened']);
});

it('saves answers without asking PostgreSQL', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);

    DB::enableQueryLog();
    $student->save([1 => ['choice' => 'right000'], 4 => ['text' => ' x ']], ['flags' => [2 => true], 'page' => 3])
        ->assertOk()->assertJson(['status' => 'ok', 'refused' => [], 'page' => 3]);
    $saved = $student->base;
    $student->save([], ['page' => 3])->assertJson(['status' => 'ok']);

    expect(DB::getQueryLog())->toBe([])
        ->and($student->open())
        ->page->toBe(3)
        ->flags->toBe([2])
        ->answers->toBe([1 => ['seq' => $saved, 'value' => ['choice' => 'right000']], 4 => ['seq' => $saved, 'value' => ['text' => 'x']]]);
});

it('copies answers to PostgreSQL once', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000'], 6 => ['text' => 'One']], ['flags' => [6 => true], 'page' => 6]);

    expect(resolve(FlushAnswers::class)->handle())->toBe(1)
        ->and(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'right000'], 6 => ['text' => 'One']])
        ->and(AttemptQuestion::query()->at($student->attemptId, 6)->sole())->flagged->toBeTrue()->answered->toBeTrue()
        ->and(Attempt::query()->sole())->current_page->toBe(6)->flushed_seq->toBe($student->seq)
        ->and(Attempt::query()->sole()->last_saved_at)->not->toBeNull()
        ->and(resolve(FlushAnswers::class)->handle())->toBe(0);

    $student->save([1 => null], ['flags' => [6 => false]]);
    resolve(FlushAnswers::class)->handle();

    expect(($this->stored)($student->attemptId))->toBe([6 => ['text' => 'One']])
        ->and(AttemptQuestion::query()->at($student->attemptId, 1)->sole()->answered)->toBeFalse()
        ->and(AttemptQuestion::query()->at($student->attemptId, 6)->sole()->flagged)->toBeFalse();
});

it('keeps answers marked as new when PostgreSQL fails', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);

    $store = resolve(ExamStore::class);
    $before = $store->snapshots($store->dirty());
    // An answer arrives while the older one is being written.
    $student->save([1 => ['choice' => 'half0000'], 3 => ['choice' => 'true']]);
    $store->settle($before);

    expect($store->dirty())->toBe([$student->attemptId]);
    resolve(FlushAnswers::class)->handle();
    expect(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'half0000'], 3 => ['choice' => 'true']]);
});

it('ignores an old copy that is written after a newer one', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);
    Attempt::query()->whereKey($student->attemptId)->update(['flushed_seq' => $student->seq + 5]);
    resolve(FlushAnswers::class)->handle();

    expect(($this->stored)($student->attemptId))->toBe([])->and(resolve(ExamStore::class)->dirty())->toBe([$student->attemptId]);
});

it('saves what is right when one answer is not', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);

    $student->save([1 => ['choice' => 'nonsense'], 3 => ['choice' => 'false'], 99 => ['text' => 'x']])
        ->assertJson(['status' => 'ok', 'refused' => [1, 99]]);
    resolve(FlushAnswers::class)->handle();

    expect(($this->stored)($student->attemptId))->toBe([3 => ['choice' => 'false']]);
});

it('asks the page for everything after Redis lost its last second', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);

    resolve(FlushAnswers::class)->handle();
    $student->save([3 => ['choice' => 'true']])->assertJson(['status' => 'ok']);

    Exam::freshRedis();

    // The page's next save finds less than it was promised. Nothing is taken until the page sends all it has.
    $student->save([4 => ['text' => 'Erbil']])->assertOk()->assertJson(['status' => 'resync']);
    $student->save([1 => ['choice' => 'right000'], 3 => ['choice' => 'true'], 4 => ['text' => 'Erbil']], ['full' => true])->assertJson(['status' => 'ok']);
    $student->submit()->assertOk();

    expect(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'right000'], 3 => ['choice' => 'true'], 4 => ['text' => 'Erbil']]);
});

it('still knows the page when Redis went back to an older session', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $old = Redis::connection('exam')->command('hgetall', ["{att:{$student->attemptId}}:meta"]);
    $student->open();
    Redis::connection('exam')->command('hmset', ["{att:{$student->attemptId}}:meta", $old]);

    $student->save([1 => ['choice' => 'right000']])->assertJson(['status' => 'resync']);
    $student->save([1 => ['choice' => 'right000']], ['full' => true])->assertJson(['status' => 'ok']);
});

it('lets one page save at a time', function (): void {
    $phone = Student::begin($this, $this->user, $this->quiz);
    $phone->save([1 => ['choice' => 'right000']]);

    $laptop = Student::begin($this, $this->user, $this->quiz);

    expect($laptop->attemptId)->toBe($phone->attemptId)->and($laptop->seq)->toBeGreaterThan($phone->seq);
    $phone->save([1 => ['choice' => 'half0000']])->assertConflict()->assertJson(['status' => 'stale']);
    $phone->submit()->assertConflict()->assertJson(['status' => 'stale']);
    $laptop->save([3 => ['choice' => 'true']])->assertOk();
    Exam::freshRedis();
    $phone->submit()->assertConflict()->assertJson(['status' => 'stale']);
    $this->withHeader('X-Attempt-Token', '')->postJson("/exam/attempts/{$phone->attemptId}/save", ['seq' => 1])->assertUnauthorized();
});

it('tells the page to send a save again that came too late to count', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);
    $student->seq -= 1;

    $student->save([1 => ['choice' => 'half0000']])->assertOk()->assertJson(['status' => 'duplicate', 'seq' => $student->seq]);
});

it('slows a page down that saves without a pause', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $statuses = array_map(fn (): string => $student->save([3 => ['choice' => 'true']])->json('status'), range(1, 8));

    expect($statuses[0])->toBe('ok')->and($statuses[7])->toBe('slow');
});

it('marks what was handed in', function (): void {
    Event::fake([AttemptSubmitted::class, AttemptGraded::class]);
    $student = Student::begin($this, $this->user, $this->quiz);

    $receipt = $student->submit($this->right, ['page' => 6])->assertOk()->json();
    $attempt = Attempt::query()->sole();

    expect($receipt['code'])->toMatch("/^Q-{$attempt->id}-[0-9A-F]{4}$/")
        ->and($receipt['submittedBy'])->toBe('student')
        ->and($attempt->state)->toBe(AttemptState::Graded)
        ->and($attempt->is_counted)->toBeTrue()
        ->and($attempt->total_mark)->toBe(10.0);
    Event::assertDispatched(fn (AttemptSubmitted $event): bool => $event->receiptCode === $receipt['code'] && $event->userId === $this->user->id);
    Event::assertDispatched(AttemptGraded::class);
});

it('hands in once, however often it is asked', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $first = $student->submit($this->right)->assertOk()->json();
    $second = $student->submit($this->right)->assertOk()->json();
    $student->save([1 => ['choice' => 'half0000']])->assertConflict()->assertJson(['status' => 'closed']);

    expect($second)->toBe($first)
        ->and(AttemptEvent::query()->where('kind', 'submitted')->count())->toBe(1)
        ->and(LateAnswer::query()->count())->toBe(0);

    // A day later Redis has forgotten it too.
    Exam::freshRedis();
    expect($student->submit($this->right)->assertOk()->json())->toBe($first);
});

it('finishes a submit that crashed halfway', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $store = resolve(ExamStore::class);
    $store->save($student->attemptId, hash('sha256', $student->token), $student->seq + 1, $student->base, false, 1, [1, 1, 'a', '{"choice":"right000"}']);
    // The server stops right after Redis closed the attempt.
    $store->close($student->attemptId, hash('sha256', $student->token), SubmittedBy::Student, $student->seq + 2, [3, 3, 'a', '{"choice":"true"}']);

    expect(Attempt::query()->sole()->state)->toBe(AttemptState::InProgress);
    resolve(SubmitAttempt::class)->handle($student->attemptId, SubmittedBy::Deadline);

    expect(Attempt::query()->sole())->state->toBe(AttemptState::Graded)->submitted_by->toBe(SubmittedBy::Student)
        ->and(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'right000'], 3 => ['choice' => 'true']]);
});

it('hands in when the time is over', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);

    resolve(SweepDeadlines::class)->handle();
    expect(resolve(SubmitAttempt::class)->handle($student->attemptId, SubmittedBy::Deadline))->toBeNull()
        ->and(Attempt::query()->sole()->state)->toBe(AttemptState::InProgress);

    ($this->deadline)($student->attemptId, 11);
    $student->save([3 => ['choice' => 'true']])->assertConflict()->assertJson(['status' => 'late']);
    resolve(SweepDeadlines::class)->handle();
    $attempt = Attempt::query()->sole();

    expect($attempt)->state->toBe(AttemptState::Graded)->submitted_by->toBe(SubmittedBy::Deadline)
        ->and($attempt->submitted_at?->equalTo($attempt->deadline_at))->toBeTrue()
        ->and(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'right000']]);
});

it('takes answers that were on their way at the deadline', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    ($this->deadline)($student->attemptId, 5);

    $student->submit([1 => ['choice' => 'right000']], ['isTimer' => true])->assertOk()->assertJson(['submittedBy' => 'timer', 'lateAnswers' => 0]);
    $attempt = Attempt::query()->sole();

    expect($attempt->submitted_at?->equalTo($attempt->deadline_at))->toBeTrue()->and(($this->stored)($student->attemptId))->toHaveCount(1);
});

it('keeps answers that came after the deadline apart', function (bool $isSwept): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);
    ($this->deadline)($student->attemptId, 60);

    if ($isSwept) {
        resolve(SweepDeadlines::class)->handle();
    }

    $answers = [1 => ['choice' => 'right000'], 3 => ['choice' => 'true'], 4 => null];
    $student->submit($answers)->assertOk()->assertJson(['submittedBy' => 'deadline', 'lateAnswers' => 1]);
    $student->submit([4 => ['text' => 'Erbil']] + $answers)->assertOk();

    expect(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'right000']])
        ->and(LateAnswer::query()->orderBy('position')->get()->map(fn (LateAnswer $late): array => [$late->position, $late->response])->all())
        ->toBe([[3, ['choice' => 'true']], [4, ['text' => 'Erbil']]]);
})->with([true, false]);

it('hands in from PostgreSQL alone when Redis is empty', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']], ['flags' => [1 => true]]);

    resolve(FlushAnswers::class)->handle();
    Exam::freshRedis();
    Attempt::query()->update(['deadline_at' => now()->subMinutes(5)]);

    resolve(RecoverAttempts::class)->handle();

    expect(Attempt::query()->sole())->state->toBe(AttemptState::Graded)->submitted_by->toBe(SubmittedBy::Deadline)
        ->and(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'right000']]);
});

it('does the marking that a lost queue left behind', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    Bus::fake([RunGradeAttempt::class]);
    $student->submit($this->right);
    Attempt::query()->update(['submit_received_at' => now()->subMinutes(5)]);
    expect(Attempt::query()->sole()->state)->toBe(AttemptState::Submitted);

    resolve(RecoverAttempts::class)->handle();
    Bus::assertDispatchedTimes(RunGradeAttempt::class, 2);
});

it('forgets attempts that were deleted', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);
    ($this->deadline)($student->attemptId, 60);
    Attempt::query()->delete();

    resolve(FlushAnswers::class)->handle();
    expect(resolve(SubmitAttempt::class)->handle($student->attemptId, SubmittedBy::Deadline))->toBeNull()
        ->and($student->submit()->assertConflict()->json('status'))->toBe('stale')
        ->and(resolve(SubmitAttempt::class)->handle(999, SubmittedBy::Deadline))->toBeNull()
        ->and(resolve(ExamStore::class)->dirty())->toBe([])
        ->and(resolve(ExamStore::class)->due(10))->toBe([]);
});

it('drops a mark for an attempt that Redis lost', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    Exam::freshRedis();
    Redis::connection('exam')->command('sadd', ['exam:dirty', $student->attemptId]);
    resolve(FlushAnswers::class)->handle();

    expect(resolve(ExamStore::class)->dirty())->toBe([])->and(Attempt::query()->sole()->current_page)->toBe(1);
});

it('shows one page after the other when the order is fixed', function (): void {
    $quiz = Exam::quiz($this->course, ['navigation' => 'sequential', 'perPage' => 2], [
        Exam::question($this->course->id), Exam::question($this->course->id, QuestionKind::TrueFalse), Exam::question($this->course->id, QuestionKind::ShortAnswer),
    ]);
    $student = Student::begin($this, $this->user, $quiz);

    expect($student->open()['questions'])->toHaveCount(2);
    $student->save([1 => ['choice' => 'right000']], ['page' => 3])->assertJson(['page' => 1]);
    $student->save([2 => ['choice' => 'true']], ['page' => 2, 'wantsQuestions' => true])->assertJson(['page' => 2])->assertJsonCount(1, 'questions');
    $student->save([1 => ['choice' => 'half0000'], 3 => ['text' => 'Erbil']], ['page' => 1])->assertJson(['page' => 2]);
    $student->submit([2 => ['choice' => 'false']]);

    expect(($this->stored)($student->attemptId))->toBe([1 => ['choice' => 'right000'], 2 => ['choice' => 'true'], 3 => ['text' => 'Erbil']]);
});

it('works only inside the exam network', function (): void {
    $quiz = Exam::quiz($this->course, ['networks' => ['10.0.0.0/8', '127.0.0.1']]);
    $student = Student::begin($this, $this->user, $quiz);
    $outside = ['REMOTE_ADDR' => '8.8.8.8'];

    $this->withServerVariables($outside);
    $student->save([1 => ['choice' => 'right000']])->assertForbidden()->assertJson(['status' => 'network']);
    $this->get("/attempts/{$student->attemptId}")->assertRedirect("/quizzes/{$quiz->id}");
    $this->post("/quizzes/{$quiz->id}/attempts")->assertSessionHasErrors('quiz');
});

it('runs its jobs on the queues of the exam hall', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    $student->save([1 => ['choice' => 'right000']]);
    ($this->deadline)($student->attemptId, 60);
    Bus::fake([RunGradeAttempt::class]);

    foreach ([RunFlushAnswers::class, RunSweepDeadlines::class, RunRecoverAttempts::class, RunReleaseMarks::class, RunDeleteOldPreviews::class] as $job) {
        dispatch(new $job);
        dispatch(new $job);
    }

    expect(Attempt::query()->sole()->state)->toBe(AttemptState::Submitted)
        ->and((new RunFlushAnswers)->queue)->toBe(Queue::Exam->value)
        ->and((new RunReleaseMarks)->queue)->toBe(Queue::Grades->value);
});

it('leaves an attempt alone that another worker finished first', function (): void {
    $student = Student::begin($this, $this->user, $this->quiz);
    // The clock of Redis was set back, or it lost the end of the attempt.
    Attempt::query()->update(['state' => AttemptState::Graded, 'submitted_at' => now(), 'submitted_by' => SubmittedBy::Student, 'receipt_code' => 'Q-1-ABCD']);

    $student->submit([1 => ['choice' => 'right000']])->assertOk()->assertJson(['code' => 'Q-1-ABCD', 'submittedBy' => 'student']);
    expect(($this->stored)($student->attemptId))->toBe([])->and(AttemptEvent::query()->where('kind', 'submitted')->count())->toBe(0);
});

it('makes one attempt from two clicks', function (): void {
    $clicks = collect();
    // The second click arrives while the first one draws its questions.
    DB::listen(function (QueryExecuted $query) use ($clicks): void {
        if ($clicks->isEmpty() && str_contains($query->sql, 'question_versions')) {
            $clicks->put('second', null);
            $clicks['second'] = resolve(StartAttempt::class)->handle($this->quiz->id, $this->user->id, request());
        }
    });
    $made = resolve(StartAttempt::class)->handle($this->quiz->id, $this->user->id, request());

    expect($made)->toBe($clicks['second'])->and(Attempt::query()->count())->toBe(1);
});
