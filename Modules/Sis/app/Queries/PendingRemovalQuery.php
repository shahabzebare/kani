<?php

declare(strict_types=1);

namespace Modules\Sis\Queries;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Data\SyncLoss;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Models\PendingRemoval;

/**
 * @extends Builder<PendingRemoval>
 */
final class PendingRemovalQuery extends Builder
{
    public function ofRun(int $runId): self
    {
        return $this->where('run_id', $runId);
    }

    /**
     * @param  list<SyncLoss>  $losses
     */
    public function hold(int $runId, SyncEntity $entity, array $losses, CarbonInterface $until): void
    {
        foreach (array_chunk($losses, 1000) as $some) {
            $this->insert(array_map(fn (SyncLoss $loss): array => [
                'run_id' => $runId,
                'entity' => $entity->value,
                'course_id' => $loss->courseId,
                'subject_id' => $loss->subjectId,
                'external_id' => $loss->externalId,
                'to_status' => $loss->status,
                'expires_at' => $until,
            ], $some));
        }
    }

    /**
     * @return list<SyncLoss>
     */
    public function losses(int $runId, SyncEntity $entity): array
    {
        return array_values(array_map(
            fn (PendingRemoval $held): SyncLoss => new SyncLoss($held->subject_id, $held->external_id, $held->to_status, $held->course_id),
            $this->ofRun($runId)->where('entity', $entity)->orderBy('id')->get()->all(),
        ));
    }
}
