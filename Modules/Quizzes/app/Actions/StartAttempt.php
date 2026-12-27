<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Exam\AttemptBuilder;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;
use Modules\Quizzes\Services\AttemptLog;
use Modules\Quizzes\Services\AttemptRules;
use Modules\Quizzes\Services\StudentTimes;

/**
 * Starts an attempt, or returns the one that is running.
 */
final readonly class StartAttempt
{
    /** How often to begin again when a teacher saves the quiz at the same moment. */
    private const int TRIES = 3;

    public function __construct(
        private AttemptBuilder $builder,
        private AttemptRules $rules,
        private StudentTimes $times,
        private QuestionBank $bank,
        private ExamStore $store,
        private AttemptLog $log,
    ) {}

    /**
     * @throws ValidationException when the student can't start now
     */
    public function handle(int $quizId, int $userId, Request $request, bool $isPreview = false, ?string $password = null): int
    {
        for ($try = 1; $try <= self::TRIES; $try++) {
            $quiz = Quiz::query()->with(['sections', 'slots'])->findOrFail($quizId);

            try {
                $id = $isPreview ? $this->preview($quiz, $userId, $request) : $this->start($quiz, $userId, $request, $password);
            } catch (UniqueConstraintViolationException) {
                // Two clicks at once: the other one made the attempt.
                continue;
            }

            if ($id !== null) {
                return $id;
            }
        }

        throw ValidationException::withMessages(['quiz' => __('quizzes.problem.changing')]);
    }

    private function start(Quiz $quiz, int $userId, Request $request, ?string $password): ?int
    {
        $attempts = Attempt::query()->ofQuiz($quiz->id)->where('user_id', $userId)->get(['id', 'state', 'number']);
        $running = $attempts->firstWhere('state', AttemptState::InProgress);
        $own = $this->times->of($quiz, $userId);
        $problem = match (true) {
            ! $this->rules->isInside($request->ip(), $quiz->allowed_networks) => 'network',
            $running !== null => null,
            $own->opens_at?->isFuture() === true => 'not_open',
            $own->isClosed() => 'closed',
            $quiz->attempts_allowed !== null && $attempts->count() >= $quiz->attempts_allowed => 'none_left',
            $quiz->password !== null && ! hash_equals($quiz->password, mb_trim($password ?? '')) => 'password',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages([$problem === 'password' ? 'password' : 'quiz' => __("quizzes.problem.{$problem}")]);
        }

        if ($running !== null) {
            return $running->id;
        }

        $seen = $attempts->isEmpty() || $quiz->slots->doesntContain(fn (QuizSlot $slot): bool => $slot->question_id === null)
            ? []
            : AttemptQuestion::query()->whereIn('attempt_id', $attempts->modelKeys())->versionIds();

        return $this->create($quiz, $userId, $request, 1 + max([0, ...$attempts->map(fn (Attempt $attempt): int => $attempt->number)->all()]), $seen);
    }

    private function preview(Quiz $quiz, int $userId, Request $request): ?int
    {
        $old = Attempt::query()->where(['quiz_id' => $quiz->id, 'user_id' => $userId, 'is_preview' => true])->ids();
        Attempt::query()->whereKey($old)->delete();
        $this->store->forget($old);

        return $this->create($quiz, $userId, $request, 0, []);
    }

    /**
     * @param  list<int>  $seen
     * @return int|null null when the quiz changed in the meantime
     */
    private function create(Quiz $quiz, int $userId, Request $request, int $number, array $seen): ?int
    {
        $rows = $this->builder->build($quiz, $seen);
        $startedAt = CarbonImmutable::now();

        return DB::transaction(function () use ($quiz, $userId, $request, $number, $rows, $startedAt): ?int {
            // A teacher who saves the quiz or an extension waits for this lock, so nothing below can be out of date.
            if (! Quiz::query()->whereKey($quiz->id)->where('layout_version', $quiz->layout_version)->lock('for key share')->exists()) {
                return null;
            }

            $own = $number === 0 ? $quiz : $this->times->of($quiz, $userId);
            $attempt = Attempt::query()->create([
                'quiz_id' => $quiz->id,
                'user_id' => $userId,
                'number' => $number,
                'is_preview' => $number === 0,
                'state' => AttemptState::InProgress,
                'started_at' => $startedAt,
                'deadline_at' => $this->rules->deadline($own, $startedAt, isPreview: $number === 0),
                'layout_version' => $quiz->layout_version,
                'start_ip' => $request->ip(),
            ]);

            AttemptQuestion::query()->insert(array_map(fn (array $row): array => ['attempt_id' => $attempt->id, ...$row], $rows));
            $this->log->write($attempt, 'started', $userId, $request);

            if ($number > 0) {
                $this->bank->markUsed(array_column($rows, 'question_version_id'));
            }

            return $attempt->id;
        });
    }
}
