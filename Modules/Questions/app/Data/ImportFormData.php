<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class ImportFormData extends Data
{
    public function __construct(
        /** An upload of this person. */
        public readonly string $fileId,
        /** Where the questions go, or the category above those of the file. */
        public readonly int $categoryId,
        public readonly bool $useCategories = true,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['fileId' => ['required', 'uuid'], 'categoryId' => ['required', 'integer'], 'useCategories' => ['boolean']];
    }
}
