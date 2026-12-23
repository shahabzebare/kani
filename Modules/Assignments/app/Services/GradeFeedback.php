<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

/**
 * What a grader writes and attaches for a student.
 */
final readonly class GradeFeedback
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        public ?string $html,
        public array $fileIds,
    ) {}
}
