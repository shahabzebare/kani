<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

/**
 * The fields every item has, as a form sends them. Put it in the Data object of your own form.
 */
final class ActivityDetailsData extends Data
{
    public function __construct(
        public readonly string $title,
        /** Simple HTML. It is cleaned before it is stored. */
        public readonly ?string $description = null,
        /** Whether the description also appears on the course page. */
        public readonly bool $showDescription = false,
        public readonly bool $isVisible = true,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:50000'],
        ];
    }
}
