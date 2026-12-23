<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class PageFormData extends Data
{
    public function __construct(
        public readonly ActivityDetailsData $details,
        public readonly string $body,
        public readonly bool $showLastModified = true,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['body' => ['required', 'string', 'max:500000']];
    }
}
