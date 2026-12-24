<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Services\CampusClock;
use Spatie\LaravelData\Data;

final class ReleaseFormData extends Data
{
    public function __construct(
        public readonly ReleaseState $state,
        /** At the university's clock, as a date and time field sends it. */
        public readonly ?string $releaseAt = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['releaseAt' => ['nullable', 'required_if:state,scheduled', 'date_format:'.CampusClock::FORMAT]];
    }
}
