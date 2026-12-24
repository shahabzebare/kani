<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Enums\EntryAction;
use Spatie\LaravelData\Data;

final class EntryChangeData extends Data
{
    public function __construct(
        public readonly EntryAction $action,
        /** The version of the mark that the teacher saw, or 0 when there was none. */
        public readonly int $version,
        public readonly ?string $points = null,
        public readonly ?string $reason = null,
        /** For an excluded mark: whether the student reads the reason. */
        public readonly bool $isReasonVisible = false,
        public readonly ?string $feedback = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'points' => ['nullable', 'required_if:action,override', 'string', 'max:20'],
            'reason' => ['nullable', 'required_if:action,override,clear_override,exclude,include,withhold', 'string', 'min:5', 'max:500'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
