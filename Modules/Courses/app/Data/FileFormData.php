<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class FileFormData extends Data
{
    public function __construct(
        public readonly ActivityDetailsData $details,
        /** The file it shows now, or a new upload that replaces it. */
        public readonly string $fileId,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['fileId' => ['required', 'uuid']];
    }
}
