<?php

declare(strict_types=1);

use Modules\Core\Contracts\ProvidesSearchResults;
use Modules\Core\Data\SearchGroupData;
use Modules\Core\Data\SearchItemData;
use Modules\Users\Models\User;

function finding(SearchGroupData ...$groups): ProvidesSearchResults
{
    return new readonly class(array_values($groups)) implements ProvidesSearchResults
    {
        /**
         * @param  list<SearchGroupData>  $groups
         */
        public function __construct(private array $groups) {}

        public function find(string $text, int $limit): array
        {
            return $this->groups;
        }
    };
}

function found(string $key, string $label): SearchItemData
{
    return new SearchItemData($key, $label, 'users', "/{$key}");
}

it('joins what the modules find and keeps the first of two equal results', function (): void {
    $many = array_map(fn (int $number): SearchItemData => found("other-{$number}", 'Other'), range(1, 6));
    app()->bind('first', fn (): ProvidesSearchResults => finding(new SearchGroupData('team', 'Team', [found('a', 'First')])));
    app()->bind('second', fn (): ProvidesSearchResults => finding(new SearchGroupData('empty', 'Empty', []), new SearchGroupData('team', 'Again', [found('a', 'Second'), ...$many])));
    app()->tag(['first', 'second'], ProvidesSearchResults::class);

    $groups = $this->actingAs(User::factory()->createOne())->getJson('/search?search=anything')->assertOk()->json();
    $team = collect($groups)->firstWhere('key', 'team');

    expect(array_column($groups, 'key'))->not->toContain('empty')
        ->and($team['label'])->toBe('Team')
        ->and(array_column($team['items'], 'label'))->toBe(['First', 'Other', 'Other', 'Other', 'Other'])
        ->and($team['items'][0])->toBe(['key' => 'a', 'label' => 'First', 'icon' => 'users', 'href' => '/a', 'detail' => null, 'hint' => null]);
});

it('asks nobody before there are two letters', function (string $typed): void {
    app()->bind('any', fn (): ProvidesSearchResults => finding(new SearchGroupData('team', 'Team', [found('a', 'A')])));
    app()->tag(['any'], ProvidesSearchResults::class);

    $this->actingAs(User::factory()->createOne())->getJson('/search?'.http_build_query(['search' => $typed]))->assertExactJson([]);
})->with(['', 'a', ' - ', "\u{200C}\u{0640}a"]);

it('is only for people who are signed in', function (): void {
    $this->getJson('/search?search=anything')->assertUnauthorized();
});

it('stops somebody who asks too often', function (): void {
    $this->actingAs(User::factory()->createOne());

    foreach (range(1, 120) as $ignored) {
        $this->getJson('/search')->assertOk();
    }

    $this->getJson('/search')->assertTooManyRequests();
});
