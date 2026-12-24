<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Http\Request;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptEvent;

/**
 * Writes down what happens to attempts.
 */
final readonly class AttemptLog
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  int|null  $actorId  null when the server did it
     */
    public function write(Attempt $attempt, string $kind, ?int $actorId, ?Request $request = null, array $payload = []): void
    {
        AttemptEvent::query()->insert([
            'attempt_id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'user_id' => $attempt->user_id,
            'actor_id' => $actorId,
            'kind' => $kind,
            'ip' => $request?->ip(),
            'user_agent' => $request instanceof Request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            'payload' => json_encode((object) $payload, JSON_THROW_ON_ERROR),
        ]);
    }
}
