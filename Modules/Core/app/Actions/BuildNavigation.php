<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Container\Attributes\Tag;
use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavSectionData;

/**
 * Merges the navigation of every module, in module priority order.
 */
final readonly class BuildNavigation
{
    /**
     * @param  iterable<ProvidesNavigation>  $providers
     */
    public function __construct(#[Tag(ProvidesNavigation::class)] private iterable $providers) {}

    public function handle(Request $request): NavigationData
    {
        $primary = [];
        $sections = [];

        foreach ($this->providers as $provider) {
            $navigation = $provider->navigation($request);
            $primary = [...$primary, ...$navigation->primary];

            foreach ($navigation->sections as $section) {
                $sections[$section->key] = new NavSectionData(
                    key: $section->key,
                    label: $section->label,
                    items: [...($sections[$section->key]->items ?? []), ...$section->items],
                );
            }
        }

        return new NavigationData($primary, array_values($sections));
    }
}
