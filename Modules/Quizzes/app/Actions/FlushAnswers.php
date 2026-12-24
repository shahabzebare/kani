<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Exam\AnswerWriter;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Exam\Snapshot;

/**
 * Copies new answers from Redis to PostgreSQL. Redis keeps them marked as new until the transaction has succeeded.
 */
final readonly class FlushAnswers
{
    private const int ATTEMPTS_AT_ONCE = 500;

    public function __construct(
        private ExamStore $store,
        private AnswerWriter $writer,
    ) {}

    /**
     * @return int how many attempts were written
     */
    public function handle(): int
    {
        $written = 0;

        foreach (array_chunk($this->store->dirty(), self::ATTEMPTS_AT_ONCE) as $ids) {
            $all = $this->store->snapshots($ids);
            // Without a number, Redis lost the attempt and there is nothing to copy.
            $snapshots = array_values(array_filter($all, fn (Snapshot $snapshot): bool => $snapshot->seq > 0));
            $open = $this->write($snapshots);
            $written += count($open);

            foreach ($snapshots as $snapshot) {
                // Handed in or deleted: SubmitAttempt has stored the rest.
                if (! isset($open[$snapshot->attemptId])) {
                    $this->store->finish($snapshot->attemptId);
                }
            }

            $this->store->settle(array_values(array_filter($all, fn (Snapshot $snapshot): bool => $snapshot->seq === 0 || ($open[$snapshot->attemptId] ?? false))));
        }

        return $written;
    }

    /**
     * @param  list<Snapshot>  $snapshots
     * @return array<int, bool> for each running attempt whether this was newer than what PostgreSQL had
     */
    private function write(array $snapshots): array
    {
        return DB::transaction(function () use ($snapshots): array {
            $states = array_map(fn (Snapshot $snapshot): array => [
                'id' => $snapshot->attemptId, 'seq' => $snapshot->seq, 'page' => max(1, $snapshot->page), 'saved' => $snapshot->savedAt / 1000,
            ], $snapshots);

            // Locked in one order, so two flushes and a submit can't wait for each other in a circle. A slow flush that
            // comes after a newer one changes nothing.
            $rows = DB::select(<<<'SQL'
                SELECT attempt.id, attempt.flushed_seq <= sent.seq AS is_newer
                FROM quiz_attempts AS attempt
                JOIN jsonb_to_recordset(?::jsonb) AS sent (id bigint, seq bigint) ON sent.id = attempt.id
                WHERE attempt.state = 'in_progress'
                ORDER BY attempt.id
                FOR UPDATE OF attempt
            SQL, [$json = json_encode($states, JSON_THROW_ON_ERROR)]);

            /** @var array<int, bool> $open */
            $open = array_column($rows, 'is_newer', 'id');
            $newer = array_values(array_filter($snapshots, fn (Snapshot $snapshot): bool => $open[$snapshot->attemptId] ?? false));

            $this->writer->write($newer);
            DB::update(<<<'SQL'
                UPDATE quiz_attempts AS attempt
                SET flushed_seq = sent.seq, current_page = sent.page, updated_at = now(),
                    last_saved_at = CASE WHEN sent.saved > 0 THEN to_timestamp(sent.saved) ELSE attempt.last_saved_at END
                FROM jsonb_to_recordset(?::jsonb) AS sent (id bigint, seq bigint, page smallint, saved double precision)
                WHERE attempt.id = sent.id AND attempt.state = 'in_progress' AND attempt.flushed_seq <= sent.seq
            SQL, [$json]);

            return $open;
        });
    }
}
