<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Illuminate\Container\Attributes\Tag;
use InvalidArgumentException;
use Modules\Courses\Contracts\ActivityType;

/**
 * Every activity type the modules have registered.
 */
final readonly class ActivityTypes
{
    /**
     * @param  iterable<ActivityType>  $types
     */
    public function __construct(#[Tag(ActivityType::class)] private iterable $types) {}

    /**
     * @return array<string, ActivityType> keyed by type
     */
    public function all(): array
    {
        $types = [];

        foreach ($this->types as $type) {
            $types[$type->key()] = $type;
        }

        return $types;
    }

    public function get(string $key): ActivityType
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException("No module has registered the activity type \"{$key}\".");
    }
}
