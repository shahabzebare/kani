<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Data\ReceiptData;
use Modules\Quizzes\Data\SaveData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\CloseStatus;
use Modules\Quizzes\Enums\SubmittedBy;
use Modules\Quizzes\Events\AttemptSubmitted;
use Modules\Quizzes\Exam\AnswerChanges;
use Modules\Quizzes\Exam\AnswerWriter;
use Modules\Quizzes\Exam\AttemptLoader;
use Modules\Quizzes\Exam\Closing;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Exam\LateAnswers;
use Modules\Quizzes\Exam\Sheet;
use Modules\Quizzes\Jobs\RunGradeAttempt;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Services\AttemptLog;

/**
 * Hands in an attempt, for the student, the clock or a teacher.
 *
 * Redis first stops the attempt and keeps its answers, then PostgreSQL gets them in one transaction, then Redis lets
 * go. Whatever fails in between, doing it again finishes it, and SweepDeadlines does so within half a minute.
 */
final readonly class SubmitAttempt
{
    public function __construct(
        private AttemptLoader $loader,
        private AnswerChanges $changes,
        private AnswerWriter $writer,
        private LateAnswers $lateAnswers,
        private ExamStore $store,
        private AttemptLog $log,
    ) {}

    /**
     * @param  string|null  $tokenHash  of the student's page; null when the clock or a teacher does it
     * @param  SaveData|null  $last  everything the student's page has
     * @return ReceiptData|null null when another page took over, or when the deadline has moved
     */
    public function handle(int $attemptId, SubmittedBy $by, ?string $tokenHash = null, ?SaveData $last = null, ?int $actorId = null, ?Request $request = null): ?ReceiptData
    {
        $sent = ['changes' => [], 'answers' => []];
        $seq = $last instanceof SaveData ? $last->seq : 0;

        if ($tokenHash !== null) {
            $sheet = $this->loader->sheet($attemptId, $tokenHash);

            if (! $sheet instanceof Sheet) {
                return null;
            }

            $sent = $last instanceof SaveData ? $this->changes->read($sheet, $last) : $sent;
        }

        $closing = $this->close($attemptId, $tokenHash, $by, $seq, $sent['changes']);

        if ($closing === CloseStatus::Early || $closing === CloseStatus::StaleSession) {
            return null;
        }

        if ($closing instanceof Closing) {
            $this->store($closing, $actorId, $request);
        }

        $this->store->finish($attemptId);
        $attempt = Attempt::query()->find($attemptId);

        if ($attempt === null) {
            return null;
        }

        $late = $sent['answers'] === [] || ($closing instanceof Closing && ! $closing->isLate) ? 0 : $this->lateAnswers->keep($attempt, $seq, $sent['answers']);

        return new ReceiptData(
            attemptId: $attempt->id,
            code: (string) $attempt->receipt_code,
            submittedAt: $attempt->submitted_at ?? $attempt->started_at,
            submittedBy: $attempt->submitted_by ?? $by,
            lateAnswers: $late,
        );
    }

    /**
     * @param  list<int|string>  $changes
     */
    private function close(int $attemptId, ?string $tokenHash, SubmittedBy $by, int $seq, array $changes): Closing|CloseStatus
    {
        $closing = $this->store->close($attemptId, $tokenHash, $by, $seq, $changes);

        if ($closing !== CloseStatus::Missing) {
            return $closing;
        }

        // Redis lost it. PostgreSQL has everything up to the last flush.
        $attempt = Attempt::query()->with('quiz')->find($attemptId);

        if ($attempt === null) {
            return $closing;
        }

        $this->loader->load($attempt, $tokenHash ?? '');

        return $this->store->close($attemptId, $tokenHash, $by, $seq, $changes);
    }

    private function store(Closing $closing, ?int $actorId, ?Request $request): void
    {
        DB::transaction(function () use ($closing, $actorId, $request): void {
            $attempt = Attempt::query()->open()->lockForUpdate()->find($closing->rest->attemptId);

            if ($attempt === null) {
                return;
            }

            $submittedAt = CarbonImmutable::createFromTimestampMs($closing->at);
            $receipt = $this->receipt($attempt->id, $submittedAt);

            $this->writer->write([$closing->rest]);
            Attempt::query()->whereKey($attempt->id)->update([
                'state' => AttemptState::Submitted,
                'submitted_at' => $submittedAt,
                'submit_received_at' => CarbonImmutable::createFromTimestampMs($closing->receivedAt),
                'submitted_by' => $closing->by,
                'receipt_code' => $receipt,
                'final_seq' => $closing->rest->seq,
                'current_page' => $closing->rest->page,
            ]);
            $this->log->write($attempt, 'submitted', $actorId, $request, ['by' => $closing->by->value]);

            dispatch(new RunGradeAttempt($attempt->id))->afterCommit();

            if (! $attempt->is_preview) {
                event(new AttemptSubmitted($attempt->id, $attempt->quiz_id, $attempt->user_id, $submittedAt, $receipt));
            }
        });
    }

    /**
     * The four characters at the end let the university check that a receipt is real.
     */
    private function receipt(int $attemptId, CarbonImmutable $submittedAt): string
    {
        $check = hash_hmac('sha256', "{$attemptId}|{$submittedAt->getTimestamp()}", config()->string('app.key'));

        return "Q-{$attemptId}-".mb_strtoupper(mb_substr($check, 0, 4));
    }
}
