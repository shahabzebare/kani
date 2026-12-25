<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class ClassMarksData extends Data
{
    /**
     * @param  list<StudentMarkData>  $marks  only of students who have one
     * @param  list<ClassBandData>  $bands  the letters of the university, the highest first
     * @param  list<ClassColumnData>  $columns  all columns of the gradebook, in its order
     */
    public function __construct(
        public readonly array $marks,
        public readonly int $students,
        public readonly array $bands,
        public readonly array $columns,
        /** Whether totals are being calculated again at the moment. */
        public readonly bool $isUpdating,
    ) {}
}
