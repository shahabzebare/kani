<?php

declare(strict_types=1);

namespace Modules\Files\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads and writes a PostgreSQL bytea column as a hexadecimal string.
 *
 * @implements CastsAttributes<string, string>
 */
final readonly class HexBytes implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): string
    {
        // The driver returns a stream after a read, and the model holds our own text after a write.
        return is_resource($value)
            ? bin2hex((string) stream_get_contents($value, offset: 0))
            : mb_substr(is_string($value) ? $value : '', 2);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return '\x'.$value;
    }
}
