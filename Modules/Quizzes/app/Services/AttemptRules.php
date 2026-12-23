<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * When and from where a quiz can be taken.
 */
final readonly class AttemptRules
{
    /**
     * The earlier of the time limit and the closing time. A teacher's preview ignores the closing time.
     */
    public function deadline(Quiz $quiz, CarbonImmutable $startedAt, bool $isPreview): ?CarbonImmutable
    {
        $limit = $quiz->time_limit_seconds === null ? null : $startedAt->addSeconds($quiz->time_limit_seconds);

        return match (true) {
            $isPreview || $quiz->closes_at === null => $limit,
            $limit === null => $quiz->closes_at,
            default => $limit->min($quiz->closes_at),
        };
    }

    /**
     * Whether even answers that were on their way are too late.
     */
    public function isOver(Attempt $attempt): bool
    {
        return $attempt->deadline_at !== null
            && $attempt->deadline_at->addSeconds($attempt->quiz->network_allowance_seconds)->isPast();
    }

    /**
     * @param  list<string>  $networks
     */
    public function isInside(?string $ip, array $networks): bool
    {
        return $networks === [] || ($ip !== null && IpUtils::checkIp($ip, $networks));
    }
}
