<?php

declare(strict_types=1);

namespace Modules\Sis\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Data\SyncChange;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Models\SyncChangeRecord;

/**
 * @extends Builder<SyncChangeRecord>
 */
final class SyncChangeQuery extends Builder
{
    /**
     * @param  list<SyncChange>  $changes
     */
    public function log(int $runId, SyncEntity $entity, array $changes): void
    {
        $this->insert(array_map(fn (SyncChange $change): array => [
            'run_id' => $runId,
            'entity' => $entity->value,
            'action' => $change->action->value,
            'subject_id' => $change->subjectId,
            'external_id' => $change->externalId,
            'before' => $this->json($change->before),
            'after' => $this->json($change->after),
        ], $changes));
    }

    /**
     * @param  array<string, mixed>|null  $values
     */
    private function json(?array $values): ?string
    {
        return $values === null ? null : json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
