<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class SectionFormData extends Data
{
    public function __construct(
        /** Without a title the section is called "Week 3" or "Section 3". */
        public readonly ?string $title = null,
        public readonly ?string $summary = null,
        public readonly bool $isVisible = true,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:50000'],
        ];
    }
}
