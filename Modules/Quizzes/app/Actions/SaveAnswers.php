<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Modules\Quizzes\Data\SaveData;
use Modules\Quizzes\Data\SaveReplyData;
use Modules\Quizzes\Enums\SaveStatus;
use Modules\Quizzes\Exam\AnswerChanges;
use Modules\Quizzes\Exam\AttemptLoader;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Exam\Paper;
use Modules\Quizzes\Exam\Sheet;
use Modules\Quizzes\Services\AttemptRules;

/**
 * Saves answers in Redis. A save that goes well asks PostgreSQL nothing.
 *
 * The page proves with its token that it may do this, so a session that ran out never costs an answer.
 */
final readonly class SaveAnswers
{
    public function __construct(
        private AttemptLoader $loader,
        private AnswerChanges $changes,
        private AttemptRules $rules,
        private ExamStore $store,
        private Paper $paper,
    ) {}

    public function handle(int $attemptId, string $tokenHash, ?string $ip, SaveData $data): SaveReplyData
    {
        $sheet = $this->loader->sheet($attemptId, $tokenHash);

        if (! $sheet instanceof Sheet) {
            return new SaveReplyData(SaveStatus::StaleSession);
        }

        if (! $this->rules->isInside($ip, $sheet->networks)) {
            return new SaveReplyData(SaveStatus::WrongNetwork);
        }

        ['changes' => $changes, 'refused' => $refused] = $this->changes->read($sheet, $data);
        $reply = $this->store->save($attemptId, $tokenHash, $data->seq, $data->base, $data->full, $data->page, $changes);

        return new SaveReplyData(
            status: $reply->status,
            seq: $reply->seq,
            now: $reply->now,
            deadline: $reply->deadline,
            page: $reply->page,
            refused: $refused,
            questions: $data->wantsQuestions && $reply->status === SaveStatus::Saved ? $this->paper->of($sheet, $reply->page) : [],
        );
    }
}
