<?php

declare(strict_types=1);

use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Models\User;

it('finds many users with one query', function (): void {
    $azad = User::factory()->create(['username' => 'azad', 'given_name' => 'Azad', 'father_name' => 'Karim']);
    $hana = User::factory()->create(['username' => 'hana', 'given_name' => 'هەنا', 'father_name' => null]);

    $this->expectsDatabaseQueryCount(1);

    $found = resolve(UserDirectory::class)->findMany([$azad->id, $hana->id, 999_999]);

    expect($found)->toHaveCount(2)
        ->and($found[$azad->id]->toArray())->toBe(['id' => $azad->id, 'username' => 'azad', 'name' => 'Azad Karim'])
        ->and($found[$hana->id]->name)->toBe('هەنا');
});

it('skips the query when there is nothing to find', function (): void {
    $this->expectsDatabaseQueryCount(0);

    expect(resolve(UserDirectory::class)->findMany([]))->toBe([]);
});
