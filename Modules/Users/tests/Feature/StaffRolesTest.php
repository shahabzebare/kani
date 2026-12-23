<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\StaffRoleAssigned;
use Modules\Users\Events\StaffRoleRemoved;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\StaffRoleRules;

beforeEach(function (): void {
    app()->setLocale('en');

    $this->university = OrgUnit::factory()->create(['name' => ['en' => 'University']]);
    $this->college = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['name' => ['en' => 'Science']]);
    $this->department = OrgUnit::factory()->under($this->college)->create(['name' => ['en' => 'Physics']]);

    $this->admin = User::factory()->staff(StaffRole::SiteAdmin)->create();
    $this->registrar = User::factory()->staff(StaffRole::Registrar)->create();
    $this->manager = User::factory()->staff(StaffRole::OrgManager, $this->college)->create();
    $this->person = User::factory()->create(['home_org_unit_id' => $this->department->id]);
});

it('gives a role that works from the next request on', function (): void {
    Event::fake([StaffRoleAssigned::class]);
    expect(resolve(StaffAccess::class)->allows($this->person->id, Ability::ViewUsers, $this->department->id))->toBeFalse();

    $this->actingAs($this->manager)
        ->post("/admin/users/{$this->person->id}/roles", ['role' => 'org_viewer', 'orgUnitId' => $this->department->id])
        ->assertRedirect("/admin/users/{$this->person->id}");

    expect(resolve(StaffAccess::class)->allows($this->person->id, Ability::ViewUsers, $this->department->id))->toBeTrue()
        ->and($this->person->staffRoles()->sole()->assigned_by)->toBe($this->manager->id);
    Event::assertDispatched(fn (StaffRoleAssigned $event): bool => $event->role === StaffRole::OrgViewer && $event->orgUnitId === $this->department->id);
});

it('lets nobody put somebody beside or above themselves', function (string $actor, StaffRole $role, ?string $unit, bool $isAllowed): void {
    $this->actingAs($this->{$actor});

    expect(resolve(StaffRoleRules::class)->allows($role, $unit === null ? null : $this->{$unit}->id))->toBe($isAllowed);
})->with([
    ['admin', StaffRole::SiteAdmin, null, true],
    ['admin', StaffRole::OrgManager, 'university', true],
    ['admin', StaffRole::OrgManager, null, false],
    ['admin', StaffRole::Registrar, 'college', false],
    ['registrar', StaffRole::Registrar, null, false],
    ['registrar', StaffRole::OrgManager, 'college', true],
    ['manager', StaffRole::OrgViewer, 'department', true],
    ['manager', StaffRole::OrgViewer, 'college', false],
    ['manager', StaffRole::OrgViewer, 'university', false],
    ['person', StaffRole::OrgViewer, 'department', false],
]);

it('refuses a role that is held already, or for a closed account', function (): void {
    $this->actingAs($this->admin);
    $role = ['role' => 'registrar', 'orgUnitId' => null];

    $this->post("/admin/users/{$this->registrar->id}/roles", $role)->assertSessionHasErrors(['role' => 'They already have this role there.']);
    $this->person->update(['status' => AccountStatus::Suspended]);
    $this->post("/admin/users/{$this->person->id}/roles", $role)->assertSessionHasErrors(['role' => 'Restore the account first.']);
    $this->actingAs($this->registrar)->post("/admin/users/{$this->person->id}/roles", $role)->assertForbidden();
});

it('takes a role away', function (): void {
    Event::fake([StaffRoleRemoved::class]);
    $held = $this->manager->staffRoles()->sole();

    $this->actingAs($this->manager)->delete("/admin/roles/{$held->id}")->assertForbidden();
    $this->actingAs($this->registrar)->from('/admin/roles')->delete("/admin/roles/{$held->id}")->assertRedirect('/admin/roles');

    expect(resolve(StaffAccess::class)->allows($this->manager->id, Ability::ViewUsers, $this->college->id))->toBeFalse();
    Event::assertDispatched(fn (StaffRoleRemoved $event): bool => $event->userId === $this->manager->id);
});

it('always leaves a site admin', function (): void {
    $second = User::factory()->staff(StaffRole::SiteAdmin)->create();
    $this->actingAs($this->admin);

    $this->delete("/admin/roles/{$this->admin->staffRoles()->sole()->id}")->assertSessionHasErrors('role');
    $this->delete("/admin/roles/{$second->staffRoles()->sole()->id}")->assertSessionHasNoErrors();

    expect(StaffRoleAssignment::query()->where('role', StaffRole::SiteAdmin)->sole()->user_id)->toBe($this->admin->id);
});

it('leaves roles from the student system alone', function (): void {
    $held = StaffRoleAssignment::factory()->create(['user_id' => $this->person->id, 'source' => 'sis']);

    $this->actingAs($this->admin)->delete("/admin/roles/{$held->id}")->assertSessionHasErrors(['role' => 'The student system gave this role. Change it there.']);
});

it('lists who holds a role in a fixed number of queries', function (): void {
    StaffRoleAssignment::factory()->count(3)->create();

    // The reader's roles, the count, the page, its people and the tree. Two write down the reader's activity.
    $this->expectsDatabaseQueryCount(5 + 2);

    $this->actingAs($this->admin)->get('/admin/roles')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/Roles')
        ->where('total', 6)
        ->where('holders.0.role', 'site_admin')
        ->where('roles', ['site_admin', 'registrar', 'org_manager', 'org_viewer'])
        ->where('abilities.0', ['ability' => 'site.settings.manage', 'roles' => ['site_admin']]));
});

it('shows a unit manager only the roles in their units', function (): void {
    StaffRoleAssignment::factory()->create(['role' => StaffRole::OrgViewer, 'org_unit_id' => $this->department->id]);

    $this->actingAs($this->manager)->get('/admin/roles')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('total', 2)->where('holders.0.removeUrl', null)->whereNot('holders.1.removeUrl', null));
});

it('explains why somebody can do something', function (): void {
    $url = "/admin/users/{$this->manager->id}/access";
    $this->actingAs($this->registrar);

    $this->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/Access')
        ->where('isAllowed', false)
        ->where('reasons', [['role' => 'org_manager', 'unit' => 'Science', 'hasAbility' => true, 'coversUnit' => false]]));

    $this->get($url.'?'.http_build_query(['ability' => 'users.view', 'unit' => $this->department->id]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('isAllowed', true)->where('reasons.0.coversUnit', true));

    $this->get($url.'?'.http_build_query(['ability' => 'quiz.attempt', 'unit' => $this->department->id]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('isAllowed', false)->where('isParticipation', true)->where('reasons.0.hasAbility', false));
});
