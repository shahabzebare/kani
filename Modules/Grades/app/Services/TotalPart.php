<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Modules\Grades\Enums\PartStatus;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * One column or category inside the total of its category.
 */
final readonly class TotalPart
{
    public function __construct(
        public GradeCategory|GradeItem $child,
        public PartStatus $status,
        /** From 0 to 1. Null when it doesn't count. */
        public ?Number $value,
        /** How much of the category it decides, from 0 to 1. */
        public ?Number $portion = null,
    ) {}
}
