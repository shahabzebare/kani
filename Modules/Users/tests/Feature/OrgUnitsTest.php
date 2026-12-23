<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Modules\Users\Contracts\KeepsOrgUnitsActive;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\OrgUnitMoved;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;

beforeEach(function (): void {
    app()->setLocale('en');

    $this->university = OrgUnit::factory()->create(['name' => ['en' => 'University']]);
    $this->science = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['name' => ['en' => 'Science']]);
    $this->arts = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['name' => ['en' => 'Arts']]);
    $this->physics = OrgUnit::factory()->under($this->science)->create(['code' => 'PHY', 'sis_code' => 'S-PHY', 'name' => ['en' => 'Physics']]);
    $this->lab = OrgUnit::factory()->under($this->physics, OrgUnitType::Centre)->create(['name' => ['en' => 'Lab']]);

    $this->actingAs(User::factory()->staff(StaffRole::SiteAdmin)->create(['locale' => 'en']));
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function unitForm(array $changes = []): array
{
    return ['name' => ['en' => 'Chemistry', 'ar' => ' الكيمياء '], 'code' => 'CHEM', 'type' => 'department', 'parentId' => test()->science->id, 'isVisible' => true, ...$changes];
}

it('shows the tree with its people', function (): void {
    User::factory()->count(2)->create(['home_org_unit_id' => $this->physics->id]);

    $this->get('/admin/units')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/Units')
        ->has('units', 5)
        ->where('units.2.label', 'Physics')
        ->where('units.2.people', 2)
        ->where('units.2.sisCode', 'S-PHY')
        ->where('childTypes.college', ['department', 'centre', 'office']));
});

it('adds a unit', function (): void {
    $this->post('/admin/units', unitForm())->assertSessionHasNoErrors()->assertRedirect('/admin/units');

    $unit = OrgUnit::query()->where('code', 'CHEM')->sole();

    expect($unit->path)->toBe("{$this->science->path}.{$unit->id}")->and($unit->name)->toEqual(['ar' => 'الكيمياء', 'en' => 'Chemistry']);
});

it('checks a unit', function (Closure $changes, string $field): void {
    $this->post('/admin/units', unitForm($changes()))->assertSessionHasErrors($field);
})->with([
    [fn (): array => ['name' => ['en' => ' ']], 'name'],
    [fn (): array => ['name' => ['fr' => 'Chimie']], 'name'],
    [fn (): array => ['code' => 'phy'], 'code'],
    [fn (): array => ['code' => 'a b'], 'code'],
    [fn (): array => ['sisCode' => 'S-PHY'], 'sisCode'],
    [fn (): array => ['parentId' => null], 'parentId'],
    [fn (): array => ['parentId' => test()->physics->id], 'parentId'],
    [fn (): array => ['type' => 'university'], 'parentId'],
]);

it('keeps the tree at most six levels deep', function (): void {
    $fifth = OrgUnit::factory()->under($this->lab, OrgUnitType::Office)->create();
    $sixth = OrgUnit::factory()->under($fifth, OrgUnitType::Office)->create();

    $this->post('/admin/units', unitForm(['type' => 'office', 'parentId' => $sixth->id]))
        ->assertSessionHasErrors(['parentId' => 'Units can be at most 6 levels deep.']);
});

it('moves a unit with everything in it, and what people may do there', function (): void {
    Event::fake([OrgUnitMoved::class]);
    $manager = User::factory()->staff(StaffRole::OrgManager, $this->arts)->create();
    $access = resolve(StaffAccess::class);
    expect($access->allows($manager->id, Ability::ViewUsers, $this->lab->id))->toBeFalse();

    $this->put("/admin/units/{$this->physics->id}", unitForm(['code' => 'PHY', 'parentId' => $this->arts->id]))->assertSessionHasNoErrors();

    expect($this->physics->refresh()->path)->toBe("{$this->arts->path}.{$this->physics->id}")
        ->and($this->lab->refresh()->path)->toBe("{$this->physics->path}.{$this->lab->id}")
        ->and(resolve(StaffAccess::class)->allows($manager->id, Ability::ViewUsers, $this->lab->id))->toBeTrue();
    Event::assertDispatched(OrgUnitMoved::class);
});

it('refuses a move that breaks the tree', function (string $unit, Closure $changes, string $field): void {
    $this->put("/admin/units/{$this->{$unit}->id}", unitForm($changes()))->assertSessionHasErrors($field);
})->with([
    'into itself' => ['physics', fn (): array => ['type' => 'office', 'parentId' => test()->lab->id], 'parentId'],
    'under its own child' => ['lab', fn (): array => ['type' => 'centre', 'parentId' => test()->lab->id], 'parentId'],
    'wrong type for the parent' => ['lab', fn (): array => ['type' => 'college', 'parentId' => test()->physics->id], 'parentId'],
]);

it('renames without moving', function (): void {
    $this->put("/admin/units/{$this->physics->id}", unitForm(['code' => 'PHY', 'isVisible' => false]))->assertSessionHasNoErrors();
    expect($this->physics->refresh()->name['en'])->toBe('Chemistry')->and($this->physics->is_visible)->toBeFalse();

    $this->put("/admin/units/{$this->university->id}", unitForm(['code' => 'UNI']))->assertSessionHasNoErrors();
    expect($this->university->refresh()->type)->toBe(OrgUnitType::University)->and($this->university->parent_id)->toBeNull();
});

it('archives an empty unit and restores it', function (): void {
    $this->post("/admin/units/{$this->university->id}/archive")->assertSessionHasErrors(['unit' => "The university itself can't be archived."]);
    $this->post("/admin/units/{$this->physics->id}/archive")->assertSessionHasErrors(['unit' => 'Archive or move the units inside it first.']);

    $this->post("/admin/units/{$this->lab->id}/archive")->assertSessionHasNoErrors();
    $this->post("/admin/units/{$this->physics->id}/archive")->assertSessionHasNoErrors();
    expect($this->physics->refresh()->status)->toBe(OrgUnitStatus::Archived);

    $this->post("/admin/units/{$this->lab->id}/restore")->assertSessionHasErrors(['unit' => 'Restore the unit above it first.']);
    $this->post("/admin/units/{$this->physics->id}/restore")->assertSessionHasNoErrors();
    $this->post("/admin/units/{$this->lab->id}/restore")->assertSessionHasNoErrors();
    expect($this->lab->refresh()->status)->toBe(OrgUnitStatus::Active);
});

it('keeps a unit that another module needs', function (): void {
    $keeper = Mockery::mock(KeepsOrgUnitsActive::class);
    $keeper->shouldReceive('reasonToKeep')->andReturn(null, 'Move its courses first.');
    $this->app->instance('test.keeper', $keeper);
    $this->app->tag('test.keeper', KeepsOrgUnitsActive::class);

    $this->post("/admin/units/{$this->arts->id}/archive")->assertSessionHasNoErrors();
    $this->post("/admin/units/{$this->lab->id}/archive")->assertSessionHasErrors(['unit' => 'Move its courses first.']);
});
