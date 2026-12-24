<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class LockFormData extends Data
{
    public function __construct(
        public readonly bool $isLocked,
        /** Needed to unlock. */
        public readonly ?string $reason = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['reason' => ['nullable', 'required_if:isLocked,false', 'string', 'min:5', 'max:500']];
    }
}
