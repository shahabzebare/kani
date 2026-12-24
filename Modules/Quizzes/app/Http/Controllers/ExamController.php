<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Quizzes\Actions\SaveAnswers;
use Modules\Quizzes\Actions\SubmitAttempt;
use Modules\Quizzes\Data\ReceiptData;
use Modules\Quizzes\Data\SaveData;
use Modules\Quizzes\Data\SaveReplyData;
use Modules\Quizzes\Enums\SaveStatus;
use Modules\Quizzes\Enums\SubmittedBy;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * What the attempt page calls during an exam. No session, cookie or sign-in is involved: the page's token is enough.
 */
final readonly class ExamController
{
    public function save(int $attempt, Request $request, SaveData $data, SaveAnswers $saveAnswers): JsonResponse
    {
        $reply = $saveAnswers->handle($attempt, $this->tokenHash($request), $request->ip(), $data);

        return new JsonResponse($reply, match ($reply->status) {
            SaveStatus::Slow => 429,
            SaveStatus::WrongNetwork => 403,
            SaveStatus::StaleSession, SaveStatus::Closed, SaveStatus::Late => 409,
            default => 200,
        });
    }

    public function submit(int $attempt, Request $request, SaveData $data, SubmitAttempt $submitAttempt): JsonResponse
    {
        $by = $data->isTimer ? SubmittedBy::Timer : SubmittedBy::Student;
        $receipt = $submitAttempt->handle($attempt, $by, $this->tokenHash($request), $data, request: $request);

        return $receipt instanceof ReceiptData
            ? new JsonResponse($receipt)
            : new JsonResponse(new SaveReplyData(SaveStatus::StaleSession), 409);
    }

    private function tokenHash(Request $request): string
    {
        $token = $request->header('X-Attempt-Token');

        return is_string($token) && $token !== '' ? hash('sha256', $token) : throw new HttpException(401);
    }
}
