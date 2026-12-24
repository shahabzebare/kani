<?php

declare(strict_types=1);

namespace Modules\Dashboard\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Core\Contracts\ProvidesAttention;
use Modules\Core\Data\AttentionData;

/**
 * Gathers what waits for the people who run the site, from every module.
 */
final readonly class Attention
{
    /**
     * @param  iterable<ProvidesAttention>  $providers
     */
    public function __construct(#[Tag(ProvidesAttention::class)] private iterable $providers) {}

    /**
     * @return list<AttentionData>
     */
    public function all(): array
    {
        $attention = [];

        foreach ($this->providers as $provider) {
            $attention = [...$attention, ...$provider->attention()];
        }

        return $attention;
    }
}
