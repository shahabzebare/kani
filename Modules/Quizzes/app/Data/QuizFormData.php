<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Closure;
use Illuminate\Validation\Rule;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Quizzes\Enums\GradeMethod;
use Modules\Quizzes\Enums\Navigation;
use Modules\Quizzes\Enums\QuizPreset;
use Modules\Quizzes\Enums\ReviewPreset;
use Spatie\LaravelData\Data;

/**
 * The settings of a quiz as a teacher edits them. Its questions are saved apart: see LayoutFormData.
 */
final class QuizFormData extends Data
{
    /**
     * @param  list<string>  $networks
     */
    public function __construct(
        public readonly ActivityDetailsData $details,
        public readonly QuizPreset $preset = QuizPreset::Custom,
        /** "2027-01-20T09:00" on the university's clock. */
        public readonly ?string $opensAt = null,
        public readonly ?string $closesAt = null,
        public readonly ?int $timeLimit = null,
        /** Null: as many as they like. */
        public readonly ?int $attempts = 1,
        public readonly GradeMethod $gradeMethod = GradeMethod::Highest,
        public readonly string $maxPoints = '100',
        public readonly ?string $passPoints = null,
        public readonly ?int $categoryId = null,
        /** 0: all on one page. */
        public readonly int $perPage = 1,
        public readonly Navigation $navigation = Navigation::Free,
        public readonly bool $shuffleQuestions = false,
        public readonly bool $shuffleChoices = true,
        public readonly ?string $password = null,
        public readonly array $networks = [],
        public readonly ReviewPreset $review = ReviewPreset::Exam,
        public readonly bool $anonymous = true,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'opensAt' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'closesAt' => [
                'nullable', 'date_format:Y-m-d\TH:i', 'after:opensAt',
                Rule::requiredIf(fn (): bool => in_array(request()->input('review', ReviewPreset::Exam->value), [ReviewPreset::Exam->value, ReviewPreset::MarksAfterClose->value], true)),
            ],
            'timeLimit' => ['nullable', 'integer', 'between:1,1440'],
            'attempts' => ['nullable', 'integer', 'between:1,10'],
            'perPage' => ['integer', 'between:0,50'],
            'password' => ['nullable', 'string', 'max:64'],
            'networks' => ['array', 'list', 'max:50'],
            'networks.*' => ['string', fn (string $attribute, mixed $value, Closure $fail): mixed => self::isNetwork($value) ? null : $fail(__('quizzes.network_invalid', ['value' => is_string($value) ? $value : '']))],
        ];
    }

    private static function isNetwork(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        [$address, $bits] = [...explode('/', $value, 2), null];
        $longest = match (true) {
            filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false => 32,
            filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false => 128,
            default => 0,
        };

        return $longest > 0 && ($bits === null || (ctype_digit($bits) && (int) $bits <= $longest));
    }
}
