<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Core\Data\SyncProblem;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedTerm;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Data\SyncedUnit;

/**
 * Everything the student system said in one sync, read completely before the first change.
 */
final readonly class Snapshot
{
    /**
     * @param  array<array-key, SyncedTerm>  $terms  every term it knows, by code
     * @param  list<string>  $termCodes  the active terms that it knows, which are the ones to sync
     * @param  array<array-key, SyncedUnit>  $units  by code
     * @param  array<array-key, SyncedPerson>  $people  by id
     * @param  array<array-key, array<array-key, SyncedCourse>>  $courses  by term code, then by course code
     * @param  array<array-key, array<array-key, list<SyncedEnrolment>>>  $enrolments  by term code, then by course code
     * @param  array<string, list<SyncProblem>>  $problems  what is wrong with the lists themselves, by SyncEntity value
     */
    public function __construct(
        public array $terms,
        public array $termCodes,
        public array $units,
        public array $people,
        public array $courses,
        public array $enrolments,
        public array $problems,
    ) {}
}
