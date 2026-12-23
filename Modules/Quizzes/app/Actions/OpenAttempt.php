<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Data\AttemptPageData;
use Modules\Quizzes\Enums\Navigation;
use Modules\Quizzes\Exam\AttemptLoader;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Exam\Paper;
use Modules\Quizzes\Exam\SheetQuestion;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Services\AttemptLog;
use RuntimeException;

/**
 * Opens a running attempt on a page. From now on only this page can save, and pages on other devices are told.
 */
final readonly class OpenAttempt
{
    public function __construct(
        private AttemptLoader $loader,
        private ExamStore $store,
        private Paper $paper,
        private AttemptLog $log,
    ) {}

    public function handle(Attempt $attempt, Request $request): AttemptPageData
    {
        $token = bin2hex(random_bytes(16));
        $hash = hash('sha256', $token);

        DB::transaction(function () use ($attempt, $hash, $request): void {
            // PostgreSQL first: if Redis then forgets this page, SaveAnswers can still recognise it.
            Attempt::query()->whereKey($attempt->id)->toBase()->update(['session_token_hash' => DB::raw("decode('{$hash}', 'hex')")]);
            $this->log->write($attempt, 'opened', $attempt->user_id, $request);
        });

        $opened = $this->store->open($attempt->id, $hash);

        if ($opened === null) {
            $this->loader->load($attempt, $hash);
            $opened = $this->store->open($attempt->id, $hash) ?? throw new RuntimeException('The exam Redis keeps no keys.');
        }

        $sheet = $this->store->sheet($attempt->id) ?? throw new RuntimeException('The exam Redis keeps no keys.');
        $saved = $this->store->answers($attempt->id);
        $isSequential = $attempt->quiz->navigation === Navigation::Sequential;

        return new AttemptPageData(
            id: $attempt->id,
            token: $token,
            seq: $opened['seq'],
            now: $opened['now'],
            deadline: $attempt->deadline_at === null ? 0 : $attempt->deadline_at->getTimestampMs(),
            allowance: $attempt->quiz->network_allowance_seconds * 1000,
            page: $opened['page'],
            isSequential: $isSequential,
            isPreview: $attempt->is_preview,
            questions: $this->paper->of($sheet, $isSequential ? $opened['page'] : null),
            places: array_values(array_map(fn (SheetQuestion $question): array => ['position' => $question->position, 'page' => $question->page], $sheet->questions)),
            answers: array_map(fn (array $answer): array => ['seq' => $answer['seq'], 'value' => json_decode($answer['json'], true)], $saved['answers']),
            flags: array_keys(array_filter($saved['flags'])),
        );
    }
}
