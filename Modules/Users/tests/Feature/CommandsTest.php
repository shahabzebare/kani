<?php

declare(strict_types=1);

use Modules\Users\Enums\StaffRole;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Models\UserSession;
use Modules\Users\Queries\AccountTokenQuery;

it('sets up the university and its first site admin once', function (): void {
    $this->artisan('kani:setup', ['--username' => 'Boss'])->assertSuccessful();

    $admin = StaffRoleAssignment::query()->with('user')->sole();

    expect($admin->role)->toBe(StaffRole::SiteAdmin)
        ->and($admin->user->username)->toBe('boss')
        ->and($admin->user->must_change_password)->toBeTrue()
        ->and($admin->user->home_org_unit_id)->toBe(OrgUnit::query()->sole()->id);

    $this->artisan('kani:setup')->assertFailed();
});

it('uses the university that is there', function (): void {
    $university = OrgUnit::factory()->create();

    $this->artisan('kani:setup')->assertSuccessful();

    expect(User::query()->sole()->home_org_unit_id)->toBe($university->id);
});

it('forgets sessions and links that ended', function (): void {
    $user = User::factory()->create();

    foreach ([1 => now(), 2 => now()->subHours(9)] as $number => $activity) {
        UserSession::query()->insert(['id' => '\x'.hash('sha256', (string) $number), 'user_id' => $user->id, 'last_activity_at' => $activity]);
    }

    foreach ([[TokenPurpose::Activation, 1], [TokenPurpose::PasswordReset, 8]] as [$purpose, $days]) {
        AccountToken::query()->create(['user_id' => $user->id, 'purpose' => $purpose, 'token_hash' => AccountTokenQuery::hash((string) $days), 'expires_at' => now()->subDays($days)]);
    }

    $this->artisan('users:prune')->assertSuccessful();
    $this->artisan('schedule:list')->expectsOutputToContain('users:prune');

    expect(UserSession::query()->count())->toBe(1)->and(AccountToken::query()->sole()->purpose)->toBe(TokenPurpose::Activation);
});
