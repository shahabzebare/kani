<?php

declare(strict_types=1);

use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Users\Contracts\SyncsOrgUnits;
use Modules\Users\Data\SyncedUnit;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Models\OrgUnit;
use Tests\Support\Campus;

function saveUnits(SyncedUnit ...$units): SyncResult
{
    return resolve(SyncsOrgUnits::class)->save(array_values($units));
}

/**
 * @return list<string>
 */
function unitActions(SyncResult $result): array
{
    return array_map(fn (SyncChange $change): string => "{$change->externalId} {$change->action->value}", $result->changes);
}

/**
 * @return list<string>
 */
function unitProblems(SyncResult $result): array
{
    return array_map(fn (SyncProblem $problem): string => "{$problem->externalId} {$problem->code->value}", $result->problems);
}

beforeEach(function (): void {
    $this->university = Campus::university();
    $this->units = [
        new SyncedUnit('CS/1', OrgUnitType::Department, ['en' => 'Computer science'], 'SCI'),
        new SyncedUnit('SCI', OrgUnitType::College, ['en' => 'Science', 'ar' => 'العلوم'], 'UNI'),
        new SyncedUnit('UNI', OrgUnitType::University, ['en' => 'Another name']),
    ];
});

it('builds the structure whatever order it comes in, and only once', function (): void {
    $name = $this->university->name;
    $result = saveUnits(...$this->units);
    $department = OrgUnit::query()->where('sis_code', 'CS/1')->sole();

    expect(unitActions($result))->toBe(['UNI adopted', 'SCI created', 'CS/1 created'])
        ->and($department->code)->toBe('CS-1')
        ->and($department->parent_id)->toBe(OrgUnit::query()->where('sis_code', 'SCI')->sole()->id)
        ->and($this->university->refresh()->name)->toBe($name)
        ->and(saveUnits(...$this->units))->toEqual(new SyncResult)
        ->and(resolve(SyncsOrgUnits::class)->ids(['sci', 'LAW']))->toBe(['sci' => $department->parent_id]);
});

it('follows new names and keeps those in other languages', function (): void {
    saveUnits(...$this->units);
    $result = saveUnits(new SyncedUnit('SCI', OrgUnitType::College, ['en' => 'Natural science']));

    expect(unitActions($result))->toBe(['SCI updated'])
        ->and(OrgUnit::query()->where('sis_code', 'SCI')->sole()->name)->toEqual(['en' => 'Natural science', 'ar' => 'العلوم']);
});

it('recognises a unit that staff made by its code', function (): void {
    $unit = OrgUnit::factory()->under($this->university, OrgUnitType::College)->createOne(['code' => 'SCI', 'name' => ['en' => 'Science']]);

    expect(unitActions(saveUnits(new SyncedUnit('SCI', OrgUnitType::College, ['en' => 'Science']))))->toBe(['SCI adopted'])
        ->and($unit->refresh()->sis_code)->toBe('SCI');
});

it('reports units it can not place', function (): void {
    OrgUnit::factory()->under($this->university, OrgUnitType::College)->createOne(['code' => 'LAW']);

    $result = saveUnits(
        new SyncedUnit('A', OrgUnitType::Department, ['en' => 'A'], 'NOWHERE'),
        new SyncedUnit('B', OrgUnitType::College, ['en' => ' ']),
        new SyncedUnit('LAW', OrgUnitType::Department, ['en' => 'Law']),
        new SyncedUnit('C', OrgUnitType::Department, ['en' => 'C']),
        new SyncedUnit('D', OrgUnitType::College, ['en' => 'D'], 'C'),
        new SyncedUnit('X', OrgUnitType::College, ['en' => 'X'], 'Y'),
        new SyncedUnit('Y', OrgUnitType::College, ['en' => 'Y'], 'X'),
    );

    expect(unitProblems($result))->toEqualCanonicalizing(['A unit_unknown', 'B record_invalid', 'LAW unit_code_taken', 'D unit_misplaced', 'X unit_unknown', 'Y unit_unknown'])
        ->and(unitActions($result))->toBe(['C created']);
});

it('reports a unit that moved and leaves it where it is', function (): void {
    saveUnits(...$this->units);
    $result = saveUnits(new SyncedUnit('CS/1', OrgUnitType::Department, ['en' => 'Computer science'], 'UNI'));

    expect(unitProblems($result))->toBe(['CS/1 unit_moved'])
        ->and($result->changes)->toBe([]);
});
