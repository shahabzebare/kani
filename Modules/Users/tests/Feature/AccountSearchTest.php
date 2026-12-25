<?php

declare(strict_types=1);

use Modules\Users\Actions\RebuildSearchText;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;

beforeEach(function (): void {
    $university = OrgUnit::factory()->createOne();
    $this->science = OrgUnit::factory()->under($university)->createOne(['name' => ['en' => 'Science']]);
    $this->arts = OrgUnit::factory()->under($university)->createOne();
    app()->setLocale('en');
    $this->people = function (string $typed): array {
        $groups = $this->getJson('/search?'.http_build_query(['search' => $typed]), ['Accept-Language' => 'en'])->assertOk()->json();

        return collect($groups)->firstWhere('key', 'people')['items'] ?? [];
    };
});

it('finds only the accounts that staff may open', function (): void {
    $zana = User::factory()->createOne(['given_name' => 'Zana', 'father_name' => 'Ali', 'student_number' => '21034', 'home_org_unit_id' => $this->science->id]);
    $other = User::factory()->createOne(['given_name' => 'Zana', 'home_org_unit_id' => $this->arts->id]);
    User::factory()->createOne(['given_name' => 'Zana', 'status' => AccountStatus::Archived, 'home_org_unit_id' => $this->science->id]);

    $this->actingAs(User::factory()->staff(StaffRole::OrgViewer, $this->science)->createOne());
    expect(($this->people)('zana'))->toBe([[
        'key' => "person-{$zana->id}", 'label' => 'Zana Ali', 'icon' => 'users', 'href' => "/admin/users/{$zana->id}", 'detail' => 'Science', 'hint' => '21034',
    ]]);

    $this->actingAs(User::factory()->staff(StaffRole::SiteAdmin)->createOne());
    expect(array_column(($this->people)('zana'), 'key'))->toEqualCanonicalizing(["person-{$zana->id}", "person-{$other->id}"]);

    $this->actingAs(User::factory()->createOne(['home_org_unit_id' => $this->science->id]));
    expect(($this->people)('zana'))->toBe([]);
});

it('shows the best matches first', function (): void {
    $names = [['Karim', 'Azad'], ['Azadin', 'Omar'], ['Behzad', 'Mirazad'], ['Azad', 'Karim']];

    foreach ($names as [$given, $father]) {
        User::factory()->createOne(['given_name' => $given, 'father_name' => $father]);
    }

    User::factory()->createOne(['given_name' => 'Aaron', 'father_name' => 'Aso', 'student_number' => '1021']);
    User::factory()->createOne(['given_name' => 'Zara', 'father_name' => 'Aso', 'student_number' => '102']);
    $this->actingAs(User::factory()->staff(StaffRole::Registrar)->createOne());

    expect(array_column(($this->people)('azad'), 'label'))->toBe(['Azad Karim', 'Azadin Omar', 'Karim Azad', 'Behzad Mirazad'])
        ->and(($this->people)('102')[0]['label'])->toBe('Zara Aso');
});

it('writes the search text again when the rules changed', function (): void {
    $user = User::factory()->createOne(['given_name' => 'ڕێبەر', 'name_search' => 'ڕێبەر']);

    resolve(RebuildSearchText::class)->handle();

    expect($user->refresh()->name_search)->toStartWith('ریبهر');
});
