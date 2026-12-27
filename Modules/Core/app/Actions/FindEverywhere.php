<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Container\Attributes\Tag;
use Modules\Core\Contracts\ProvidesSearchResults;
use Modules\Core\Contracts\SearchText;
use Modules\Core\Data\SearchGroupData;

/**
 * Asks every module for what a person typed into the search box.
 */
final readonly class FindEverywhere
{
    private const int PER_GROUP = 5;

    private const int LONGEST = 100;

    private const int SHORTEST = 2;

    /**
     * @param  iterable<ProvidesSearchResults>  $providers
     */
    public function __construct(
        #[Tag(ProvidesSearchResults::class)] private iterable $providers,
        private SearchText $text,
    ) {}

    /**
     * @return list<SearchGroupData>
     */
    public function handle(string $typed): array
    {
        $typed = mb_substr($typed, 0, self::LONGEST);

        if (mb_strlen(implode('', $this->text->words($typed))) < self::SHORTEST) {
            return [];
        }

        $labels = [];
        $items = [];

        foreach ($this->providers as $provider) {
            foreach ($provider->find($typed, self::PER_GROUP) as $group) {
                $labels[$group->key] ??= $group->label;

                foreach ($group->items as $item) {
                    $items[$group->key][$item->key] ??= $item;
                }
            }
        }

        $groups = [];

        foreach ($items as $key => $found) {
            $groups[] = new SearchGroupData($key, $labels[$key], array_slice(array_values($found), 0, self::PER_GROUP));
        }

        return $groups;
    }
}
