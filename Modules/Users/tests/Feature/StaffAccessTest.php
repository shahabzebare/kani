<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\RoleStore;

beforeEach(function (): void {
    $this->university = OrgUnit::factory()->create();
    $this->science = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create();
    $this->physics = OrgUnit::factory()->under($this->science)->create();
    $this->law = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create();
    $this->access = resolve(StaffAccess::class);
});

it('gives an organisation role on a unit and everything under it', function (): void {
    $dean = User::factory()->staff(StaffRole::OrgManager, $this->science)->create();

    expect($this->access->allows($dean->id, Ability::CreateCourses, $this->science->id))->toBeTrue()
        ->and($this->access->allows($dean->id, Ability::CreateCourses, $this->physics->id))->toBeTrue()
        ->and($this->access->allows($dean->id, Ability::CreateCourses, $this->law->id))->toBeFalse()
        ->and($this->access->allows($dean->id, Ability::CreateCourses, $this->university->id))->toBeFalse()
        ->and($this->access->allows($dean->id, Ability::CreateCourses))->toBeFalse()
        ->and($this->access->allows($dean->id, Ability::EditCourseContent, $this->physics->id))->toBeFalse()
        ->and($this->access->reach($dean->id, Ability::CreateCourses))->toEqual(new Reach(false, [$this->science->id, $this->physics->id]))
        ->and($this->access->reach($dean->id, Ability::EditCourseContent)->isNowhere())->toBeTrue();
});

it('gives a site role everywhere', function (StaffRole $role, bool $editsContent): void {
    $person = User::factory()->staff($role)->create();

    expect($this->access->allows($person->id, Ability::CreateCourses))->toBeTrue()
        ->and($this->access->allows($person->id, Ability::EditCourseContent, $this->law->id))->toBe($editsContent)
        ->and($this->access->reach($person->id, Ability::ViewCourses))->toEqual(new Reach(everywhere: true))
        ->and($this->access->hasRole($person->id, $role))->toBeTrue()
        ->and($this->access->hasRole($person->id, StaffRole::OrgViewer))->toBeFalse();
})->with([
    [StaffRole::SiteAdmin, true],
    [StaffRole::Registrar, false],
]);

it('lets a viewer look but change nothing', function (): void {
    foreach (Ability::cases() as $ability) {
        if (StaffRole::OrgViewer->allows($ability)) {
            expect($ability->value)->toMatch('/view|export/');
        }
    }
});

it('never lets a staff role take part in a course', function (): void {
    foreach (StaffRole::cases() as $role) {
        expect(array_filter(Ability::cases(), fn (Ability $ability): bool => $ability->isParticipation() && $role->allows($ability)))->toBe([]);
    }
});

it('allows nothing to an account that is not active', function (AccountStatus $status): void {
    $admin = User::factory()->staff(StaffRole::SiteAdmin)->create(['status' => $status]);

    expect($this->access->allows($admin->id, Ability::ViewCourses))->toBeFalse();
})->with([AccountStatus::Pending, AccountStatus::Suspended, AccountStatus::Archived]);

it('answers many questions with two queries, then with none', function (): void {
    $dean = User::factory()->staff(StaffRole::OrgManager, $this->science)->create();

    $this->expectsDatabaseQueryCount(2);

    foreach (range(1, 3) as $request) {
        app()->forgetScopedInstances();
        $access = resolve(StaffAccess::class);

        foreach (Ability::cases() as $ability) {
            $access->allows($dean->id, $ability, $this->physics->id);
        }
    }
});

it('asks nothing about units for a person without a staff role', function (): void {
    $student = User::factory()->create();

    $this->expectsDatabaseQueryCount(1);

    expect($this->access->allows($student->id, Ability::ViewCourses, $this->physics->id))->toBeFalse()
        ->and($this->access->reach($student->id, Ability::ViewCourses)->isNowhere())->toBeTrue();
});

it('sees a changed role at once', function (): void {
    $person = User::factory()->staff(StaffRole::Registrar)->create();
    expect($this->access->allows($person->id, Ability::ViewCourses))->toBeTrue();

    StaffRoleAssignment::query()->heldBy($person->id)->delete();
    resolve(RoleStore::class)->forget($person->id);

    expect($this->access->allows($person->id, Ability::ViewCourses))->toBeFalse();
});

it('speaks for the signed-in person', function (): void {
    $registrar = User::factory()->staff(StaffRole::Registrar)->create();
    $this->actingAs($registrar);
    $current = resolve(CurrentUser::class);

    expect($current->id())->toBe($registrar->id)
        ->and($current->can(Ability::CreateCourses))->toBeTrue()
        ->and($current->reach(Ability::CreateCourses)->includes(null))->toBeTrue();

    $current->authorize(Ability::CreateCourses);
    expect(fn () => $current->authorize(Ability::ManageSettings))->toThrow(AuthorizationException::class);
});

it('knows when nobody is signed in', function (): void {
    expect(fn () => resolve(CurrentUser::class)->id())->toThrow(AuthenticationException::class);
});
