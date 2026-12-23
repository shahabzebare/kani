<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Data\OrgUnitFormData;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Services\OrgTree;
use Modules\Users\Services\OrgUnitRules;

final readonly class CreateOrgUnit
{
    public function __construct(
        private OrgUnitRules $rules,
        private OrgTree $tree,
    ) {}

    public function handle(OrgUnitFormData $data): void
    {
        DB::transaction(function () use ($data): void {
            $this->rules->lockTree();

            $parent = $this->rules->checkPlace($data->type, OrgUnit::query()->find($data->parentId));
            $id = OrgUnit::query()->nextId();

            OrgUnit::query()->create([
                ...$this->rules->columns($data),
                'id' => $id,
                'type' => $data->type,
                'parent_id' => $parent->id,
                'path' => "{$parent->path}.{$id}",
            ]);

            $this->tree->forget();
        });
    }
}
