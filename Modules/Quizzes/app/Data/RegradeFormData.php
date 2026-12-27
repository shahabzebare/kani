<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Illuminate\Validation\Rule;
use Modules\Quizzes\Enums\Correction;
use Spatie\LaravelData\Data;

final class RegradeFormData extends Data
{
    /**
     * @param  list<RegradeChoiceData>  $changes  only questions that change
     */
    public function __construct(
        public readonly array $changes,
        public readonly string $reason,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'changes' => ['required', 'array', 'list', 'max:500'],
            'changes.*.questionId' => ['required', 'integer', 'distinct'],
            'changes.*.correction' => ['required', Rule::enum(Correction::class)],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['changes.required' => __('quizzes.regrade.choose_one'), 'reason.required' => __('quizzes.regrade.reason_missing')];
    }
}
