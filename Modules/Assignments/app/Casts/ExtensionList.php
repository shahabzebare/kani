<?php

declare(strict_types=1);

namespace Modules\Assignments\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads and writes a PostgreSQL text[] of file extensions. They are letters and digits only, so nothing needs quoting.
 *
 * @implements CastsAttributes<list<string>, list<string>>
 */
final readonly class ExtensionList implements CastsAttributes
{
    /**
     * @return list<string>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        $list = is_string($value) ? mb_trim($value, '{}') : '';

        return $list === '' ? [] : explode(',', $list);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return '{'.implode(',', is_array($value) ? $value : []).'}';
    }
}
