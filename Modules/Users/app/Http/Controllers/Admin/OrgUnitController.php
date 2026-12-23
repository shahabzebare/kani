<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\ChangeOrgUnitStatus;
use Modules\Users\Actions\CreateOrgUnit;
use Modules\Users\Actions\UpdateOrgUnit;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\OrgUnitFormData;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Modules\Users\Services\LocalisedName;
use Modules\Users\Services\OrgTree;

final readonly class OrgUnitController
{
    public function __construct(private CurrentUser $me) {}

    public function index(OrgTree $tree, LocalisedName $localisedName): Response
    {
        $this->me->authorize(Ability::ManageOrgUnits);

        $people = User::query()->countPerUnit();
        $sisCodes = OrgUnit::query()->whereNotNull('sis_code')->pluck('sis_code', 'id');
        $isVisible = OrgUnit::query()->pluck('is_visible', 'id');

        return Inertia::render('Users::Admin/Units', [
            'units' => array_values(array_map(fn (array $unit): array => [
                'id' => $unit['id'],
                'parentId' => $unit['parent'],
                'depth' => count($unit['path']) - 1,
                'type' => $unit['type'],
                'code' => $unit['code'],
                'sisCode' => $sisCodes[$unit['id']] ?? null,
                'label' => $localisedName->pick($unit['name']),
                'name' => $unit['name'],
                'isVisible' => $isVisible[$unit['id']] ?? true,
                'isActive' => $unit['active'],
                'people' => $people[$unit['id']] ?? 0,
            ], $tree->units())),
            'childTypes' => array_combine(
                array_column(OrgUnitType::cases(), 'value'),
                array_map(fn (OrgUnitType $type): array => $type->childTypes(), OrgUnitType::cases()),
            ),
            'unitsUrl' => route('admin.units.index'),
        ]);
    }

    public function store(OrgUnitFormData $data, CreateOrgUnit $createUnit): RedirectResponse
    {
        $this->me->authorize(Ability::ManageOrgUnits);
        $createUnit->handle($data);

        return $this->done(__('users.unit_created'));
    }

    public function update(int $unit, OrgUnitFormData $data, UpdateOrgUnit $updateUnit): RedirectResponse
    {
        $this->me->authorize(Ability::ManageOrgUnits);
        $updateUnit->handle($unit, $data);

        return $this->done(__('users.saved'));
    }

    public function archive(int $unit, ChangeOrgUnitStatus $changeStatus): RedirectResponse
    {
        $this->me->authorize(Ability::ManageOrgUnits);
        $changeStatus->handle($unit, OrgUnitStatus::Archived);

        return $this->done(__('users.unit_archived'));
    }

    public function restore(int $unit, ChangeOrgUnitStatus $changeStatus): RedirectResponse
    {
        $this->me->authorize(Ability::ManageOrgUnits);
        $changeStatus->handle($unit, OrgUnitStatus::Active);

        return $this->done(__('users.unit_restored'));
    }

    private function done(string $text): RedirectResponse
    {
        Inertia::flash('toast', $text);

        return to_route('admin.units.index');
    }
}
