<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Validation\ValidationException;
use Modules\Users\Data\OrgUnitFormData;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Models\OrgUnit;

/**
 * Keeps the tree in shape. Every change of the tree locks the university's row first, so changes take turns.
 */
final readonly class OrgUnitRules
{
    private const int MAX_DEPTH = 6;

    public function __construct(private NormaliseText $normalise) {}

    /**
     * Call it inside a transaction, before reading any other unit.
     */
    public function lockTree(): void
    {
        OrgUnit::query()->whereNull('parent_id')->lockForUpdate()->value('id');
    }

    /**
     * The columns of the form that don't depend on the unit's place in the tree.
     *
     * @return array{name: array<string, string>, code: string, sis_code: string|null, is_visible: bool}
     */
    public function columns(OrgUnitFormData $data, ?int $exceptId = null): array
    {
        $name = array_filter(array_map(fn (?string $text): string => $this->normalise->clean((string) $text), $data->name), fn (string $text): bool => $text !== '');
        $others = OrgUnit::query()->whereKeyNot($exceptId ?? 0);

        throw_if($name === [], ValidationException::withMessages(['name' => __('users.unit_name_needed')]));
        throw_if($others->clone()->where('code', $data->code)->exists(), ValidationException::withMessages(['code' => __('users.unit_code_taken')]));
        throw_if(
            $data->sisCode !== null && $others->clone()->where('sis_code', $data->sisCode)->exists(),
            ValidationException::withMessages(['sisCode' => __('users.unit_code_taken')]),
        );

        return ['name' => $name, 'code' => $data->code, 'sis_code' => $data->sisCode, 'is_visible' => $data->isVisible];
    }

    /**
     * Whether a unit of this type, with this many levels under it, may sit under $parent.
     */
    public function checkPlace(OrgUnitType $type, ?OrgUnit $parent, int $levelsBelow = 0): OrgUnit
    {
        if (! $parent instanceof OrgUnit || $parent->status !== OrgUnitStatus::Active || ! in_array($type, $parent->type->childTypes(), true)) {
            throw ValidationException::withMessages(['parentId' => __('users.unit_wrong_parent')]);
        }

        throw_if(
            $this->depth($parent) + 1 + $levelsBelow > self::MAX_DEPTH,
            ValidationException::withMessages(['parentId' => __('users.unit_too_deep', ['max' => self::MAX_DEPTH])]),
        );

        return $parent;
    }

    /**
     * 1 for the university itself.
     */
    public function depth(OrgUnit $unit): int
    {
        return mb_substr_count($unit->path, '.') + 1;
    }
}
