<?php

declare(strict_types=1);

namespace Modules\Sis\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncProblem;
use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Models\SyncProblemRecord;

/**
 * @extends Builder<SyncProblemRecord>
 */
final class SyncProblemQuery extends Builder
{
    /**
     * Writes down what a sync has met. A problem that is known already keeps its row. An ignored one stays ignored
     * until something about it changes.
     *
     * @param  non-empty-list<SyncProblem>  $problems  each code and external id only once
     */
    public function meet(int $runId, SyncEntity $entity, array $problems): void
    {
        $values = [];

        foreach ($problems as $problem) {
            $details = json_encode($problem->details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_FORCE_OBJECT);
            $values[] = $runId;
            $values[] = $runId;
            $values[] = $problem->code->value;
            $values[] = $entity->value;
            $values[] = $problem->externalId;
            $values[] = $problem->subjectId;
            $values[] = $problem->courseId;
            $values[] = $details;
            $values[] = hash('sha256', $details);
        }

        $rows = implode(', ', array_fill(0, count($problems), "(?, ?, ?, ?, ?, ?, ?, ?, decode(?, 'hex'))"));

        DB::statement(<<<SQL
            insert into sis_sync_conflicts as old
                (first_seen_run_id, last_seen_run_id, code, entity, external_id, subject_id, course_id, details, details_hash)
            values {$rows}
            on conflict (code, entity, external_id) where status <> 'resolved' do update set
                last_seen_run_id = excluded.last_seen_run_id,
                last_seen_at = now(),
                occurrences = old.occurrences + 1,
                subject_id = excluded.subject_id,
                course_id = excluded.course_id,
                details = excluded.details,
                details_hash = excluded.details_hash,
                status = case when old.details_hash = excluded.details_hash then old.status else 'open' end
            SQL, $values);
    }

    /**
     * Problems that a finished sync did not meet again are solved.
     */
    public function resolveUnseen(int $runId): void
    {
        $this
            ->where('status', '<>', ProblemStatus::Resolved)
            ->whereRaw('last_seen_run_id is distinct from ?', [$runId])
            ->update(['status' => ProblemStatus::Resolved, 'resolved_at' => now()]);
    }
}
