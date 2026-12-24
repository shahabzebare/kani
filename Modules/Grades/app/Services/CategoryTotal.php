<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;

/**
 * What one category came to for one student.
 */
final readonly class CategoryTotal
{
    /**
     * @param  list<TotalPart>  $parts  behind the final value
     */
    public function __construct(
        public ?Number $running,
        public ?Number $final,
        public int $counted,
        public int $total,
        public array $parts,
    ) {}
}
