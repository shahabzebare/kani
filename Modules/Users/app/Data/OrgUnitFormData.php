<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Core\Enums\Locale;
use Modules\Users\Enums\OrgUnitType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;

final class OrgUnitFormData extends Data
{
    /**
     * @param  array<string, string|null>  $name  one entry per language, at least one of them filled in
     */
    public function __construct(
        public readonly array $name,
        #[Regex('/^[A-Za-z0-9._-]{1,30}$/')]
        public readonly string $code,
        /** The unit's code in the student system. */
        #[Max(100)]
        public readonly ?string $sisCode,
        public readonly OrgUnitType $type,
        /** Null only for the university itself. */
        public readonly ?int $parentId,
        public readonly bool $isVisible = true,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        $languages = array_map(fn (Locale $locale): string => $locale->value, Locale::cases());

        return [
            'name' => ['required', 'array:'.implode(',', $languages)],
            'name.*' => ['nullable', 'string', 'max:150'],
        ];
    }
}
