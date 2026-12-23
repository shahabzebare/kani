<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Core\Enums\Locale;
use Spatie\LaravelData\Attributes\Validation\AfterOrEqual;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\References\FieldReference;

final class TermFormData extends Data
{
    /**
     * @param  array<string, string|null>  $name  one entry per language
     */
    public function __construct(
        public readonly array $name,
        public readonly string $startsOn,
        public readonly string $endsOn,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        $languages = array_map(fn (Locale $locale): string => $locale->value, Locale::cases());

        return [
            'name' => ['required', 'array:'.implode(',', $languages)],
            'name.*' => ['nullable', 'string', 'max:100'],
            // One name is enough. The other languages fall back to it.
            'name.'.app()->getLocale() => ['required'],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'endsOn' => ['required', 'date_format:Y-m-d', new AfterOrEqual(new FieldReference('startsOn'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function names(): array
    {
        return array_filter($this->name, fn (?string $name): bool => $name !== null && mb_trim($name) !== '');
    }
}
