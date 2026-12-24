<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

final class LateRulesFormData extends Data
{
    /**
     * @param  list<LateStepData>  $steps
     */
    public function __construct(
        public readonly array $steps,
        /** What work loses that is later than every step. */
        public readonly float $finalPercent,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'steps' => ['present', 'array', 'list', 'max:10'],
            'steps.*.upToMinutes' => ['required', 'integer', 'min:1', 'max:525600'],
            'steps.*.percent' => ['required', 'decimal:0,2', 'min:0', 'max:100'],
            'finalPercent' => ['required', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }
}
