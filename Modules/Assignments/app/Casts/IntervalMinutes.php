<?php

declare(strict_types=1);

namespace Modules\Assignments\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads and writes a PostgreSQL interval as a number of minutes.
 *
 * @implements CastsAttributes<int|null, int|null>
 */
final readonly class IntervalMinutes implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if (! is_string($value)) {
            return null;
        }

        preg_match('/(?:(\d+) days?)? ?(?:(\d+):(\d+):\d+)?/', $value, $parts);

        return (int) ($parts[1] ?? 0) * 1440 + (int) ($parts[2] ?? 0) * 60 + (int) ($parts[3] ?? 0);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return is_int($value) ? "{$value} minutes" : null;
    }
}
