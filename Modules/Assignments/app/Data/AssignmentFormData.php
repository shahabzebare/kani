<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Illuminate\Validation\Rule;
use Modules\Assignments\Enums\GradeReleaseMode;
use Modules\Assignments\Enums\NotifyGraders;
use Modules\Assignments\Services\CampusClock;
use Spatie\LaravelData\Data;

/**
 * The settings form of an assignment. Dates are what the teacher's date fields show, at the university's clock.
 */
final class AssignmentFormData extends Data
{
    /**
     * @param  list<string>  $fileIds
     * @param  list<string>  $allowedExtensions
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $instructions = null,
        /** Files that belong to the instructions. */
        public readonly array $fileIds = [],
        public readonly bool $isVisible = true,
        public readonly bool $alwaysShowInstructions = true,
        public readonly ?string $opensAt = null,
        public readonly ?string $dueAt = null,
        public readonly ?string $cutoffAt = null,
        public readonly bool $acceptsFiles = true,
        public readonly bool $acceptsText = false,
        public readonly int $maxFiles = 3,
        public readonly int $maxFileMegabytes = 20,
        /** Empty for any type. */
        public readonly array $allowedExtensions = [],
        public readonly ?int $wordLimit = null,
        /** Can't change once someone has started. */
        public readonly bool $requireSubmit = true,
        public readonly bool $requireStatement = true,
        /** Null when there is feedback and no grade. */
        public readonly ?float $maxPoints = 100.0,
        public readonly ?float $passPoints = null,
        public readonly ?int $categoryId = null,
        public readonly GradeReleaseMode $gradeReleaseMode = GradeReleaseMode::Manual,
        public readonly bool $notifyStudents = true,
        public readonly NotifyGraders $notifyGraders = NotifyGraders::None,
        public readonly bool $latePenalties = false,
        /** Whether grades given already follow a new due date. Only asked when there are such grades. */
        public readonly ?bool $recalculate = null,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        $moment = ['nullable', 'string', 'date_format:'.CampusClock::FORMAT];

        return [
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:500000'],
            'fileIds' => ['array', 'list', 'max:10'],
            'fileIds.*' => ['uuid'],
            'opensAt' => $moment,
            'dueAt' => $moment,
            'cutoffAt' => $moment,
            'maxFiles' => ['integer', 'min:1', 'max:20'],
            'maxFileMegabytes' => ['integer', 'min:1', 'max:'.intdiv(config()->integer('files.max_bytes'), 1024 * 1024)],
            'allowedExtensions' => ['array', 'list', 'max:30'],
            'allowedExtensions.*' => ['string', 'regex:/^[a-z0-9]{1,10}$/', Rule::notIn(config()->array('files.blocked_extensions'))],
            'wordLimit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'maxPoints' => ['nullable', 'decimal:0,2', 'min:0.01', 'max:1000'],
            'passPoints' => ['nullable', 'decimal:0,2', 'min:0', 'max:1000'],
        ];
    }
}
