<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Models\SyncChangeRecord;
use Modules\Sis\Models\SyncProblemRecord;

/**
 * Writes down what one run does while it goes on. Make a new one for each run.
 */
final class SyncJournal
{
    /**
     * @var array{user: list<SyncLoss>, membership: list<SyncLoss>}
     */
    private array $losses = ['user' => [], 'membership' => []];

    private bool $hasFailedRecords = false;

    /**
     * @param  array<string, array<string, int>>  $counts  from an earlier part of the same run
     */
    public function __construct(private readonly int $runId, private array $counts = []) {}

    /**
     * Call it inside the transaction that made the changes, so that no change goes unrecorded.
     */
    public function record(SyncEntity $entity, SyncResult $result): void
    {
        foreach (array_chunk($result->changes, 1000) as $changes) {
            SyncChangeRecord::query()->log($this->runId, $entity, $changes);
        }

        $problems = [];

        foreach ($result->problems as $problem) {
            $problems["{$problem->code->value} {$problem->externalId}"] = $problem;
        }

        foreach (array_chunk(array_values($problems), 1000) as $some) {
            SyncProblemRecord::query()->meet($this->runId, $entity, $some);
        }

        foreach ($result->changes as $change) {
            $this->counts[$entity->value][$change->action->value] = ($this->counts[$entity->value][$change->action->value] ?? 0) + 1;
        }

        if ($entity === SyncEntity::User) {
            $this->losses['user'] = [...$this->losses['user'], ...$result->losses];
        } elseif ($entity === SyncEntity::Membership) {
            $this->losses['membership'] = [...$this->losses['membership'], ...$result->losses];
        }
    }

    public function recordFailure(SyncEntity $entity, string $externalId): void
    {
        $this->hasFailedRecords = true;
        $this->record($entity, new SyncResult(problems: [new SyncProblem(SyncProblemCode::RecordFailed, $externalId)]));
    }

    /**
     * @return array<string, array<string, int>>
     */
    public function counts(): array
    {
        return $this->counts;
    }

    /**
     * @param  SyncEntity::User|SyncEntity::Membership  $entity
     * @return list<SyncLoss>
     */
    public function losses(SyncEntity $entity): array
    {
        return $this->losses[$entity->value];
    }

    public function hasFailedRecords(): bool
    {
        return $this->hasFailedRecords;
    }
}
