<?php

declare(strict_types=1);

namespace Modules\Users\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Locale;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\AccountCreated;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\TemporaryPassword;

/**
 * Makes the two things nobody can make in the browser yet: the university and its first site admin.
 */
#[Signature('kani:setup {--username=admin : The site admin signs in with this} {--given-name=Site} {--father-name=Admin}')]
#[Description('Create the university and the first site admin of a new installation')]
final class SetupCommand extends Command
{
    public function handle(TemporaryPassword $temporary, BuildSearchText $searchText): int
    {
        if (StaffRoleAssignment::query()->where('role', StaffRole::SiteAdmin)->exists()) {
            $this->components->error('There is a site admin already.');

            return self::FAILURE;
        }

        $password = $temporary->generate();
        $names = [
            'username' => mb_strtolower((string) $this->option('username')),
            'given_name' => $this->option('given-name'),
            'father_name' => $this->option('father-name'),
        ];

        DB::transaction(function () use ($temporary, $searchText, $password, $names): void {
            $user = User::query()->create([
                ...$names,
                ...$temporary->columns($password),
                'name_search' => $searchText->from($names),
                'home_org_unit_id' => $this->university(),
            ]);
            StaffRoleAssignment::query()->create(['user_id' => $user->id, 'role' => StaffRole::SiteAdmin]);

            event(new AccountCreated($user->id, null));
        });

        $this->components->info("Sign in as {$names['username']} with the password {$password}");
        $this->components->warn('You choose your own password then. This one works for 7 days.');

        return self::SUCCESS;
    }

    private function university(): int
    {
        $university = OrgUnit::query()->whereNull('parent_id')->first();

        if ($university instanceof OrgUnit) {
            return $university->id;
        }

        $id = OrgUnit::query()->nextId();

        OrgUnit::query()->create([
            'id' => $id,
            'type' => OrgUnitType::University,
            'code' => 'UNI',
            'name' => [Locale::English->value => config()->string('kani.university.name')],
            'path' => (string) $id,
        ]);

        return $id;
    }
}
