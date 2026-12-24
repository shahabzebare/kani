<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Sis\Data\ProblemRowData;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Users\Contracts\UserDirectory;

final readonly class PresentProblems
{
    public function __construct(private UserDirectory $users) {}

    /**
     * @param  list<SyncProblemRecord>  $problems
     * @return list<ProblemRowData>
     */
    public function rows(array $problems): array
    {
        $people = $this->users->findMany(array_values(array_filter(array_map($this->userId(...), $problems), is_int(...))));

        return array_map(fn (SyncProblemRecord $problem): ProblemRowData => new ProblemRowData(
            id: $problem->id,
            code: $problem->code,
            entity: $problem->entity,
            externalId: $problem->external_id,
            details: $problem->details,
            name: $people[$this->userId($problem) ?? 0]->name ?? $problem->details['name'] ?? null,
            url: $this->url($problem),
            firstSeenAt: $problem->first_seen_at->toIso8601String(),
        ), $problems);
    }

    private function userId(SyncProblemRecord $problem): ?int
    {
        return match ($problem->entity) {
            SyncEntity::User => $problem->subject_id,
            SyncEntity::Membership => isset($problem->details['user']) ? (int) $problem->details['user'] : null,
            default => null,
        };
    }

    private function url(SyncProblemRecord $problem): ?string
    {
        return match (true) {
            $problem->entity === SyncEntity::OrgUnit => route('admin.units.index', absolute: false),
            $problem->entity === SyncEntity::User && $problem->subject_id !== null => route('admin.users.show', $problem->subject_id, false),
            $problem->entity === SyncEntity::Membership && $problem->course_id !== null => route('courses.members.index', $problem->course_id, false),
            $problem->course_id !== null => route('courses.show', $problem->course_id, false),
            default => null,
        };
    }
}
