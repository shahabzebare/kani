<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\KeepsOrgUnitsActive;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Services\OrgTree;
use Modules\Users\Services\OrgUnitRules;

/**
 * Archives or restores a unit. An archived unit keeps its people, but nobody new can be put in it.
 */
final readonly class ChangeOrgUnitStatus
{
    /**
     * @param  iterable<KeepsOrgUnitsActive>  $keepers
     */
    public function __construct(
        private OrgUnitRules $rules,
        private OrgTree $tree,
        #[Tag(KeepsOrgUnitsActive::class)] private iterable $keepers,
    ) {}

    public function handle(int $unitId, OrgUnitStatus $status): void
    {
        DB::transaction(function () use ($unitId, $status): void {
            $this->rules->lockTree();

            $unit = OrgUnit::query()->findOrFail($unitId);
            $problem = $status === OrgUnitStatus::Archived ? $this->reasonToKeep($unit) : $this->reasonToStayArchived($unit);

            throw_if($problem !== null, ValidationException::withMessages(['unit' => (string) $problem]));

            $unit->update(['status' => $status]);
            $this->tree->forget();
        });
    }

    private function reasonToKeep(OrgUnit $unit): ?string
    {
        if ($unit->parent_id === null) {
            return __('users.unit_is_university');
        }

        if (OrgUnit::query()->where('parent_id', $unit->id)->where('status', OrgUnitStatus::Active)->exists()) {
            return __('users.unit_has_children');
        }

        foreach ($this->keepers as $keeper) {
            $reason = $keeper->reasonToKeep($unit->id);

            if ($reason !== null) {
                return $reason;
            }
        }

        return null;
    }

    private function reasonToStayArchived(OrgUnit $unit): ?string
    {
        if (OrgUnit::query()->whereKey($unit->parent_id)->where('status', OrgUnitStatus::Archived)->exists()) {
            return __('users.unit_parent_archived');
        }

        return null;
    }
}
