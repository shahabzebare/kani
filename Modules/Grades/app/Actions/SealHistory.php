<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Seals the grade history of every finished day. Each seal includes the one before it, so a line that somebody changes
 * in the database afterwards shows up in VerifyHistory.
 */
final readonly class SealHistory
{
    public function handle(): void
    {
        DB::transaction(function (): void {
            // Two runs at once would seal the same day twice.
            DB::statement("SELECT pg_advisory_xact_lock(hashtext('grade_event_seals'))");
            DB::statement(<<<'SQL'
                DO $$
                DECLARE
                    last_day date := (SELECT max(day) FROM grade_event_seals);
                    last_hash bytea := (SELECT hash FROM grade_event_seals WHERE day = last_day);
                    next_day date := coalesce(last_day + 1, (SELECT (min(occurred_at) AT TIME ZONE 'UTC')::date FROM grade_events));
                    sealed record;
                BEGIN
                    -- An hour later, so that no transaction of that day is still open.
                    WHILE next_day < ((now() - interval '1 hour') AT TIME ZONE 'UTC')::date LOOP
                        SELECT * INTO sealed FROM kani_grade_events_hash(next_day, last_hash);
                        INSERT INTO grade_event_seals (day, event_count, prev_hash, hash) VALUES (next_day, sealed.event_count, last_hash, sealed.hash);
                        last_hash := sealed.hash;
                        next_day := next_day + 1;
                    END LOOP;
                END $$
                SQL);
        });
    }
}
