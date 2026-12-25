<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Spatie\LaravelData\Data;

final class UploadFormData extends Data
{
    public function __construct(
        /** An upload of this person. */
        public readonly string $fileId,
        /** Where new accounts go when their row names no unit. */
        public readonly ?int $unitId = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['fileId' => ['required', 'uuid'], 'unitId' => ['nullable', 'integer']];
    }
}
