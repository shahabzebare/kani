<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Facades\Redis;
use Modules\Quizzes\Enums\CloseStatus;
use Modules\Quizzes\Enums\SaveStatus;
use Modules\Quizzes\Enums\SubmittedBy;
use Modules\Quizzes\Models\Attempt;

/**
 * The answers of running attempts, in the "exam" Redis. PostgreSQL follows a few seconds later: see FlushAnswers.
 *
 * Every method is safe to call twice, and from two servers at the same time.
 */
final readonly class ExamStore
{
    private const string DIRTY = 'exam:dirty';

    private const string DEADLINES = 'exam:deadlines';

    /** Pages that are still open can ask for this long how it ended. */
    private const int KEEP_SECONDS = 86400;

    private const int SNAPSHOTS_AT_ONCE = 100;

    public function sheet(int $attemptId): ?Sheet
    {
        [$token, $form, $networks] = $this->fields($this->redis()->command('hmget', [$this->keys($attemptId)[0], ['token', 'form', 'networks']]), ['token', 'form', 'networks']);

        return $form === '' ? null : Sheet::decode($token, $form, $networks);
    }

    /**
     * Brings a running or finished attempt into Redis. Does nothing when it is there.
     *
     * @param  array<int, SheetQuestion>  $questions
     * @param  list<string>  $networks
     * @param  array<int, string>  $answers  JSON keyed by position
     * @param  array<int, bool>  $flags
     */
    public function load(Attempt $attempt, string $tokenHash, bool $isOpen, bool $isSequential, int $allowance, array $questions, array $networks, array $answers, array $flags): void
    {
        $deadline = $attempt->deadline_at === null ? 0 : $attempt->deadline_at->getTimestampMs();
        $meta = $this->flat([
            'token' => $tokenHash,
            'state' => $isOpen ? 'in_progress' : 'submitted',
            'deadline' => $deadline,
            'allowance' => $allowance * 1000,
            'seq' => $attempt->flushed_seq,
            'page' => $attempt->current_page,
            'nav' => $isSequential ? 'sequential' : 'free',
            'form' => Sheet::encode($questions),
            'networks' => implode(',', $networks),
        ]);
        $answers = $this->flat(array_map(fn (string $json): string => "{$attempt->flushed_seq}:{$json}", $answers));
        $flags = $this->flat(array_map(intval(...), $flags));

        $this->run(ExamScripts::LOAD, $this->keys($attempt->id), [
            $attempt->id, $isOpen && $deadline > 0 ? $deadline + $allowance * 1000 : '',
            count($meta), ...$meta, count($answers), ...$answers, count($flags), ...$flags,
        ]);
    }

    /**
     * Makes this the only page that can save.
     *
     * @param  bool  $isNew  false to repair a session that Redis forgot
     * @return array{seq: int, now: int, page: int}|null null when the attempt is not in Redis
     */
    public function open(int $attemptId, string $tokenHash, bool $isNew = true): ?array
    {
        $reply = $this->run(ExamScripts::OPEN, [$this->keys($attemptId)[0]], [$tokenHash, (int) $isNew]);

        return $this->text($reply, 0) === 'missing' ? null : ['seq' => $this->number($reply, 1), 'now' => $this->number($reply, 2), 'page' => $this->number($reply, 3)];
    }

    /**
     * @return array{answers: array<int, array{seq: int, json: string}>, flags: array<int, bool>} keyed by position
     */
    public function answers(int $attemptId): array
    {
        [, $answerKey, $flagKey] = $this->keys($attemptId);
        $answers = [];
        $flags = [];

        foreach ($this->strings($this->redis()->command('hgetall', [$answerKey])) as $position => $value) {
            [$seq, $json] = explode(':', $value, 2);
            $answers[(int) $position] = ['seq' => (int) $seq, 'json' => $json];
        }

        foreach ($this->strings($this->redis()->command('hgetall', [$flagKey])) as $position => $value) {
            $flags[(int) $position] = $value === '1';
        }

        return ['answers' => $answers, 'flags' => $flags];
    }

    /**
     * @param  int  $base  the last save that the page knows to be stored
     * @param  bool  $isFull  the page sent all it has
     * @param  list<int|string>  $changes  see ExamScripts
     */
    public function save(int $attemptId, string $tokenHash, int $seq, int $base, bool $isFull, int $page, array $changes): SaveReply
    {
        $reply = $this->run(ExamScripts::SAVE, $this->keys($attemptId), [$tokenHash, $attemptId, $seq, $base, (int) $isFull, $page, ...$changes]);
        $status = SaveStatus::from($this->text($reply, 0));

        return new SaveReply($status, $this->number($reply, 1), $this->number($reply, 2), $this->number($reply, 3), $this->number($reply, 4));
    }

    /**
     * Ends an attempt. Call finish() once PostgreSQL has it.
     *
     * @param  string|null  $tokenHash  null when the server does it
     * @param  list<int|string>  $changes  the last answers
     */
    public function close(int $attemptId, ?string $tokenHash, SubmittedBy $by, int $seq = 0, array $changes = []): Closing|CloseStatus
    {
        $reply = $this->run(ExamScripts::CLOSE, $this->keys($attemptId), [$tokenHash ?? '', $attemptId, $by->value, $seq, ...$changes]);

        return CloseStatus::tryFrom($this->text($reply, 0)) ?? new Closing(
            at: $this->number($reply, 1),
            by: SubmittedBy::from($this->text($reply, 2)),
            receivedAt: $this->number($reply, 3),
            rest: new Snapshot($attemptId, $this->number($reply, 4), $this->number($reply, 5), $this->number($reply, 3), $this->changes(array_slice($reply, 7))),
            isLate: $this->number($reply, 6) === 1,
        );
    }

    public function finish(int $attemptId): void
    {
        $this->run(ExamScripts::FINISH, $this->keys($attemptId), [$attemptId, self::KEEP_SECONDS]);
    }

    /**
     * Attempts with answers that PostgreSQL doesn't have.
     *
     * @return list<int>
     */
    public function dirty(): array
    {
        return array_map(intval(...), array_values($this->strings($this->redis()->command('smembers', [self::DIRTY]))));
    }

    /**
     * @param  list<int>  $attemptIds
     * @return list<Snapshot>
     */
    public function snapshots(array $attemptIds): array
    {
        $snapshots = [];

        foreach (array_chunk($attemptIds, self::SNAPSHOTS_AT_ONCE) as $ids) {
            $keys = array_merge(...array_map(fn (int $id): array => array_slice($this->keys($id), 0, 4), $ids));

            foreach ($this->run(ExamScripts::SNAPSHOT, $keys, []) as $index => $one) {
                $one = is_array($one) ? array_values($one) : [];
                $snapshots[] = new Snapshot($ids[$index], $this->number($one, 0), $this->number($one, 1), $this->number($one, 2), $this->changes(array_slice($one, 3)));
            }
        }

        return $snapshots;
    }

    /**
     * Forgets that these changes were still to be stored.
     *
     * @param  list<Snapshot>  $snapshots
     */
    public function settle(array $snapshots): void
    {
        foreach ($snapshots as $snapshot) {
            $changes = array_merge(...array_map(fn (Change $change): array => [$change->position, $change->answer, $change->flag], $snapshot->changes));
            $this->run(ExamScripts::SETTLE, array_slice($this->keys($snapshot->attemptId), 0, 5), [$snapshot->attemptId, $snapshot->seq, ...$changes]);
        }
    }

    /**
     * Attempts that have to be ended now. Each is given out again after 30 seconds, unless it is finished by then.
     *
     * @return list<int>
     */
    public function due(int $limit): array
    {
        return array_map(intval(...), array_values($this->strings($this->run(ExamScripts::DUE, [self::DEADLINES], [$limit]))));
    }

    /**
     * Gives a running attempt another deadline, and other places to take it from.
     *
     * @param  list<string>  $networks
     */
    public function reschedule(Attempt $attempt, int $allowance, array $networks): void
    {
        $this->run(ExamScripts::RESCHEDULE, [$this->keys($attempt->id)[0], self::DEADLINES], [
            $attempt->id, $attempt->deadline_at === null ? 0 : $attempt->deadline_at->getTimestampMs(), $allowance * 1000, implode(',', $networks),
        ]);
    }

    /**
     * @param  list<int>  $attemptIds
     */
    public function forget(array $attemptIds): void
    {
        foreach ($attemptIds as $id) {
            $this->finish($id);
            $this->redis()->command('del', array_slice($this->keys($id), 0, 4));
        }
    }

    /**
     * The braces keep the keys of one attempt together, should this ever be a Redis cluster.
     *
     * @return array{string, string, string, string, string, string}
     */
    private function keys(int $attemptId): array
    {
        $name = "{att:{$attemptId}}";

        return ["{$name}:meta", "{$name}:ans", "{$name}:flags", "{$name}:dirty", self::DIRTY, self::DEADLINES];
    }

    /**
     * @param  list<string>  $keys
     * @param  list<int|string>  $arguments
     * @return list<mixed>
     */
    private function run(string $script, array $keys, array $arguments): array
    {
        $reply = $this->redis()->command('eval', [$script, [...$keys, ...$arguments], count($keys)]);

        return is_array($reply) ? array_values($reply) : [];
    }

    private function redis(): Connection
    {
        return Redis::connection('exam');
    }

    /**
     * @param  list<mixed>  $reply
     * @return list<Change>
     */
    private function changes(array $reply): array
    {
        $changes = [];

        foreach (array_chunk($reply, 3) as $one) {
            $changes[] = new Change($this->number($one, 0), $this->text($one, 1), $this->text($one, 2));
        }

        return $changes;
    }

    /**
     * @param  list<mixed>  $reply
     */
    private function text(array $reply, int $index): string
    {
        $value = $reply[$index] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param  list<mixed>  $reply
     */
    private function number(array $reply, int $index): int
    {
        return (int) $this->text($reply, $index);
    }

    /**
     * @return array<array-key, string>
     */
    private function strings(mixed $reply): array
    {
        return is_array($reply) ? array_filter($reply, is_string(...)) : [];
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function fields(mixed $reply, array $names): array
    {
        $found = $this->strings($reply);

        return array_map(fn (string $name): string => $found[$name] ?? '', $names);
    }

    /**
     * @param  array<int|string, int|string>  $map
     * @return list<int|string>
     */
    private function flat(array $map): array
    {
        $flat = [];

        foreach ($map as $key => $value) {
            $flat[] = $key;
            $flat[] = $value;
        }

        return $flat;
    }
}
