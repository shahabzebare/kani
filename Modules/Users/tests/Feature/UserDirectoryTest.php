<?php

declare(strict_types=1);

use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\User;

it('finds many users with one query', function (): void {
    $azad = User::factory()->create(['username' => 'azad', 'given_name' => 'Azad', 'father_name' => 'Karim', 'student_number' => '21034']);
    $hana = User::factory()->create(['given_name' => 'هەنا', 'father_name' => null, 'status' => AccountStatus::Suspended]);

    $this->expectsDatabaseQueryCount(1);

    $found = resolve(UserDirectory::class)->findMany([$azad->id, $hana->id, 999_999]);

    expect($found)->toHaveCount(2)
        ->and($found[$azad->id]->toArray())->toBe([
            'id' => $azad->id, 'username' => 'azad', 'name' => 'Azad Karim', 'initials' => 'AK', 'studentNumber' => '21034', 'isActive' => true,
        ])
        ->and($found[$hana->id]->name)->toBe('هەنا')
        ->and($found[$hana->id]->isActive)->toBeFalse();
});

it('skips the query when there is nothing to find', function (): void {
    $this->expectsDatabaseQueryCount(0);

    $directory = resolve(UserDirectory::class);

    expect($directory->findMany([]))->toBe([])
        ->and($directory->page([])->total)->toBe(0)
        ->and($directory->search(' '))->toBe([]);
});

it('pages through a group of people in name order', function (): void {
    $ids = array_map(
        fn (string $name): int => User::factory()->create(['given_name' => $name, 'father_name' => 'Ali'])->id,
        ['Zana', 'azad', 'Baran'],
    );
    User::factory()->create(['given_name' => 'Outside', 'father_name' => 'Ali']);

    $this->expectsDatabaseQueryCount(4);

    $first = resolve(UserDirectory::class)->page($ids, perPage: 2);
    $found = resolve(UserDirectory::class)->page($ids, search: 'zan ali');

    expect($first->total)->toBe(3)
        ->and(array_map(fn (UserSummaryData $person): string => $person->name, $first->people))->toBe(['azad Ali', 'Baran Ali'])
        ->and($found->total)->toBe(1);
});

it('searches active accounts by name and number', function (string $text): void {
    $ahmed = User::factory()->create(['username' => 's21034', 'given_name' => 'أحمد', 'given_name_latin' => 'Ahmed', 'student_number' => '21034']);
    User::factory()->create(['given_name' => 'أحمد', 'given_name_latin' => 'Ahmed', 'student_number' => '210345', 'status' => AccountStatus::Suspended]);

    expect(array_column(resolve(UserDirectory::class)->search($text), 'id'))->toBe([$ahmed->id]);
})->with(['احمد', 'ahm', '1034', 's2103']);

it('reads wildcards as plain characters', function (): void {
    User::factory()->create();

    expect(resolve(UserDirectory::class)->search('%'))->toBe([]);
});
