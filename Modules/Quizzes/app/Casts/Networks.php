<?php

declare(strict_types=1);

namespace Modules\Quizzes\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A cidr[] column as a list of networks, such as "10.20.0.0/16".
 *
 * @implements CastsAttributes<list<string>, list<string>>
 */
final readonly class Networks implements CastsAttributes
{
    /**
     * @return list<string>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return is_string($value) ? array_values(array_filter(explode(',', mb_trim($value, '{}')))) : [];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return '{'.implode(',', is_array($value) ? array_filter($value, is_string(...)) : []).'}';
    }
}
