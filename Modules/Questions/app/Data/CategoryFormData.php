<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class CategoryFormData extends Data
{
    public function __construct(
        public readonly string $name,
        /** Null puts it at the top. */
        public readonly ?int $parentId = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'parentId' => ['nullable', 'integer']];
    }
}
