<?php

declare(strict_types=1);

use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Models\OrgUnit;

beforeEach(function (): void {
    $this->university = OrgUnit::factory()->create(['name' => ['en' => 'University', 'ar' => 'الجامعة']]);
    $this->law = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['sort_order' => 2]);
    $this->science = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['sort_order' => 1, 'is_visible' => false]);
    $this->physics = OrgUnit::factory()->under($this->science)->create(['name' => ['ckb' => 'فیزیا', 'en' => 'Physics'], 'code' => 'PHY']);
    $this->directory = resolve(OrgUnitDirectory::class);
});

it("describes units in the reader's language", function (): void {
    $this->expectsDatabaseQueryCount(1);

    $found = $this->directory->findMany([$this->physics->id, $this->university->id, 999_999]);

    expect($found)->toHaveCount(2)
        ->and($found[$this->physics->id]->toArray())->toBe([
            'id' => $this->physics->id, 'parentId' => $this->science->id, 'type' => 'department', 'code' => 'PHY',
            'name' => 'فیزیا', 'depth' => 2, 'isActive' => true, 'isVisible' => false,
        ])
        ->and($found[$this->university->id]->name)->toBe('الجامعة');
});

it('lists units in tree order for a select', function (): void {
    $this->law->update(['status' => OrgUnitStatus::Archived]);

    $ids = fn (Reach $reach): array => array_map(fn (OrgUnitSummaryData $unit): int => $unit->id, $this->directory->options($reach));

    expect($ids(new Reach(everywhere: true)))->toBe([$this->university->id, $this->science->id, $this->physics->id])
        ->and($ids(new Reach(false, [$this->physics->id])))->toBe([$this->physics->id]);
});

it('finds a unit with everything under it', function (): void {
    expect($this->directory->withDescendants($this->science->id))->toBe([$this->science->id, $this->physics->id]);
});
