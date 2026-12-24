<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\Locale;
use Modules\Core\Enums\SyncAction;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Users\Data\SyncedUnit;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Services\NormaliseText;
use Modules\Users\Services\OrgTree;
use Modules\Users\Services\OrgUnitRules;
use Modules\Users\Services\StudentSystemUnits;

/**
 * Brings the university's structure in line with the student system. See SyncsOrgUnits for what it leaves alone.
 */
final readonly class SaveSyncedUnits
{
    public function __construct(
        private OrgUnitRules $rules,
        private OrgTree $tree,
        private NormaliseText $normalise,
    ) {}

    /**
     * @param  list<SyncedUnit>  $units
     */
    public function handle(array $units): SyncResult
    {
        return DB::transaction(function () use ($units): SyncResult {
            $this->rules->lockTree();

            $changes = [];
            $problems = [];
            $linked = OrgUnit::query()->whereNotNull('sis_code')->get()->keyBy(fn (OrgUnit $unit): string => StudentSystemUnits::key((string) $unit->sis_code))->all();
            $root = OrgUnit::query()->whereNull('parent_id')->first();

            foreach ($this->parentsFirst($units) as $unit) {
                $key = StudentSystemUnits::key($unit->code);
                $parent = $unit->parentCode === null ? $root : $linked[StudentSystemUnits::key($unit->parentCode)] ?? null;
                $names = $this->names($unit);

                if ($names === [] || $key === '') {
                    $problems[] = $this->problem(SyncProblemCode::RecordInvalid, $unit, details: ['field' => 'name']);

                    continue;
                }

                $existing = $linked[$key] ?? $this->unlinked($unit, $root);

                if (! $existing instanceof OrgUnit) {
                    $existing = $this->create($unit, $names, $parent);

                    if ($existing instanceof SyncProblem) {
                        $problems[] = $existing;
                    } else {
                        $linked[$key] = $existing;
                        $changes[] = new SyncChange(SyncAction::Created, $existing->id, $unit->code);
                    }

                    continue;
                }

                $linked[$key] = $existing;
                $change = $this->update($existing, $unit, $names);

                if ($change instanceof SyncChange) {
                    $changes[] = $change;
                }

                if ($existing->type !== OrgUnitType::University && $existing->parent_id !== $parent?->id) {
                    $problems[] = $this->problem(SyncProblemCode::UnitMoved, $unit, $existing->id, ['parent' => $unit->parentCode ?? '']);
                }
            }

            if ($changes !== []) {
                $this->tree->forget();
            }

            return new SyncResult($changes, $problems);
        });
    }

    /**
     * A unit whose parent is not in the list comes last. Then its parent is in Kani already, or it is a problem.
     *
     * @param  list<SyncedUnit>  $units
     * @return list<SyncedUnit>
     */
    private function parentsFirst(array $units): array
    {
        $sorted = [];
        $waiting = $units;

        do {
            $codes = array_flip(array_map(fn (SyncedUnit $unit): string => StudentSystemUnits::key($unit->code), $waiting));
            $isReady = fn (SyncedUnit $unit): bool => $unit->parentCode === null || ! isset($codes[StudentSystemUnits::key($unit->parentCode)]);
            $ready = array_filter($waiting, $isReady);
            $sorted = [...$sorted, ...$ready];
            $waiting = array_filter($waiting, fn (SyncedUnit $unit): bool => ! $isReady($unit));
        } while ($ready !== [] && $waiting !== []);

        return [...$sorted, ...$waiting];
    }

    /**
     * A unit that staff made before the student system was connected, recognised by its code.
     */
    private function unlinked(SyncedUnit $unit, ?OrgUnit $root): ?OrgUnit
    {
        if ($unit->type === OrgUnitType::University) {
            return $root;
        }

        return OrgUnit::query()->where('code', $this->code($unit))->whereNull('sis_code')->where('type', $unit->type)->first();
    }

    /**
     * @param  array<string, string>  $names
     */
    private function create(SyncedUnit $unit, array $names, ?OrgUnit $parent): OrgUnit|SyncProblem
    {
        $code = $this->code($unit);

        if (! $parent instanceof OrgUnit) {
            return $this->problem(SyncProblemCode::UnitUnknown, $unit, details: ['unit' => $unit->parentCode ?? '']);
        }

        if (OrgUnit::query()->where('code', $code)->exists()) {
            return $this->problem(SyncProblemCode::UnitCodeTaken, $unit, details: ['code' => $code]);
        }

        try {
            $this->rules->checkPlace($unit->type, $parent);
        } catch (ValidationException) {
            return $this->problem(SyncProblemCode::UnitMisplaced, $unit, details: ['parent' => $unit->parentCode ?? '', 'type' => $unit->type->value]);
        }

        $id = OrgUnit::query()->nextId();

        return OrgUnit::query()->create([
            'id' => $id,
            'parent_id' => $parent->id,
            'type' => $unit->type,
            'code' => $code,
            'sis_code' => mb_trim($unit->code),
            'name' => $names,
            'path' => "{$parent->path}.{$id}",
        ])->refresh();
    }

    /**
     * Only replaces the languages the student system has. A name that staff added in another language stays.
     *
     * @param  array<string, string>  $names
     */
    private function update(OrgUnit $existing, SyncedUnit $unit, array $names): ?SyncChange
    {
        $before = [];
        $after = [];

        if ($existing->type !== OrgUnitType::University && array_diff_assoc($names, $existing->name) !== []) {
            $before['name'] = $existing->name;
            $after['name'] = [...$existing->name, ...$names];
        }

        $isAdopted = $existing->sis_code === null;

        if ($isAdopted) {
            $before['sis_code'] = null;
            $after['sis_code'] = mb_trim($unit->code);
        }

        if ($after === []) {
            return null;
        }

        $existing->update($after);

        return new SyncChange($isAdopted ? SyncAction::Adopted : SyncAction::Updated, $existing->id, $unit->code, $before, $after);
    }

    /**
     * Kani's own codes allow fewer characters than some student systems do.
     */
    private function code(SyncedUnit $unit): string
    {
        return mb_substr((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', Str::ascii(mb_trim($unit->code))), 0, 30);
    }

    /**
     * @return array<string, string>
     */
    private function names(SyncedUnit $unit): array
    {
        $names = [];

        foreach (Locale::cases() as $locale) {
            $name = mb_substr($this->normalise->clean($unit->names[$locale->value] ?? ''), 0, 150);

            if ($name !== '') {
                $names[$locale->value] = $name;
            }
        }

        return $names;
    }

    /**
     * @param  array<string, string>  $details
     */
    private function problem(SyncProblemCode $code, SyncedUnit $unit, ?int $id = null, array $details = []): SyncProblem
    {
        return new SyncProblem($code, $unit->code, $id, details: [...$details, 'name' => (string) array_first($unit->names)]);
    }
}
