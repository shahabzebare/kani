<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Finds the first day whose grade history is not what it was when it was sealed.
 */
final readonly class VerifyHistory
{
    /**
     * @return string|null the day, such as "2027-01-20", or null when all is well
     */
    public function handle(): ?string
    {
        $broken = DB::selectOne(<<<'SQL'
            SELECT seal.day::text AS day
            FROM (SELECT *, lag(hash) OVER (ORDER BY day) AS before FROM grade_event_seals) seal
            CROSS JOIN LATERAL kani_grade_events_hash(seal.day, seal.prev_hash) AS now_is
            WHERE seal.hash IS DISTINCT FROM now_is.hash OR seal.prev_hash IS DISTINCT FROM seal.before
            ORDER BY seal.day LIMIT 1
            SQL);

        return is_object($broken) && isset($broken->day) && is_string($broken->day) ? $broken->day : null;
    }
}
