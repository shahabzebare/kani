<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\OrgUnitFormData;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Events\OrgUnitMoved;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Services\OrgTree;
use Modules\Users\Services\OrgUnitRules;

/**
 * Changes a unit. With another parent, the unit and everything under it moves there, and so does what people may do.
 */
final readonly class UpdateOrgUnit
{
    public function __construct(
        private CurrentUser $me,
        private OrgUnitRules $rules,
        private OrgTree $tree,
    ) {}

    public function handle(int $unitId, OrgUnitFormData $data): void
    {
        DB::transaction(function () use ($unitId, $data): void {
            $this->rules->lockTree();

            $unit = OrgUnit::query()->findOrFail($unitId);
            $columns = $this->rules->columns($data, $unit->id);

            // The university stays the university, whatever the form says.
            if ($unit->type !== OrgUnitType::University) {
                $columns['type'] = $data->type;
                $this->checkChildren($unit, $data->type);
                $this->place($unit, $data);
            }

            $unit->update($columns);
            $this->tree->forget();
        });
    }

    private function place(OrgUnit $unit, OrgUnitFormData $data): void
    {
        $isMove = $data->parentId !== $unit->parent_id;

        if (! $isMove && $data->type === $unit->type) {
            return;
        }

        $subtree = OrgUnit::query()->inSubtreeOf($unit->path)->get(['id', 'path']);

        throw_if($subtree->contains('id', $data->parentId), ValidationException::withMessages(['parentId' => __('users.unit_wrong_parent')]));

        $levels = $subtree->map($this->rules->depth(...))->max() - $this->rules->depth($unit);
        $parent = $this->rules->checkPlace($data->type, OrgUnit::query()->find($data->parentId), $levels);

        if ($isMove) {
            OrgUnit::query()->moveSubtree($unit->path, $parent->path);
            $unit->update(['parent_id' => $parent->id]);

            event(new OrgUnitMoved($unit->id, $this->me->id()));
        }
    }

    private function checkChildren(OrgUnit $unit, OrgUnitType $type): void
    {
        $misfits = OrgUnit::query()->where('parent_id', $unit->id)->whereNotIn('type', $type->childTypes())->exists();

        throw_if($misfits, ValidationException::withMessages(['type' => __('users.unit_wrong_children')]));
    }
}
