<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Closure;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Contracts\SyncsCourses;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedTerm;
use Modules\Sis\Data\Snapshot;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Exceptions\StudentSystemFailed;
use Modules\Sis\Models\SisConnection;
use Modules\Users\Contracts\SyncsAccounts;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Data\SyncedUnit;

/**
 * Reads everything a sync needs before it changes anything, so that an answer that breaks off changes nothing.
 */
final readonly class ReadStudentSystem
{
    public function __construct(
        private StudentSystems $systems,
        private SyncsAccounts $accounts,
        private SyncsCourses $courses,
    ) {}

    public function read(SisConnection $connection): Snapshot
    {
        $system = $this->systems->get($connection->driver);
        $address = $connection->address();
        $problems = [];

        [$terms, $problems[SyncEntity::Term->value]] = $this->unique($system->terms($address), fn (SyncedTerm $term): string => $term->code);
        [$units, $problems[SyncEntity::OrgUnit->value]] = $this->unique($system->units($address), fn (SyncedUnit $unit): string => $unit->code);
        [$people, $problems[SyncEntity::User->value]] = $this->unique($system->people($address), fn (SyncedPerson $person): string => $person->id);

        $this->refuseIf($people === [] && $this->accounts->countOpen() > 0, SyncFailure::NoPeople);

        $termCodes = array_values(array_filter($connection->active_term_codes, fn (string $code): bool => isset($terms[$code])));
        $courses = [];
        $enrolments = [];

        foreach (array_diff($connection->active_term_codes, $termCodes) as $code) {
            $problems[SyncEntity::Term->value][] = new SyncProblem(SyncProblemCode::TermMissing, $code, details: ['term' => $code]);
        }

        foreach ($termCodes as $code) {
            [$courses[$code], $twice] = $this->unique($system->courses($address, $code), fn (SyncedCourse $course): string => $course->code);
            $problems[SyncEntity::Course->value] = [...$problems[SyncEntity::Course->value] ?? [], ...$twice];
            $enrolments[$code] = [];

            foreach ($system->enrolments($address, $code) as $enrolment) {
                $enrolments[$code][$enrolment->courseCode][] = $enrolment;
            }

            $this->refuseIf($courses[$code] === [] && $this->courses->courseIds($code) !== [], SyncFailure::NoCourses);
            $this->refuseIf($enrolments[$code] === [] && $this->courses->memberCounts($code) !== [], SyncFailure::NoMembers);
        }

        return new Snapshot($terms, $termCodes, $units, $people, $courses, $enrolments, $problems);
    }

    /**
     * The first record with an id counts. The others are reported.
     *
     * @template TRecord of object
     *
     * @param  iterable<TRecord>  $records
     * @param  Closure(TRecord): string  $id
     * @return array{array<array-key, TRecord>, list<SyncProblem>}
     */
    private function unique(iterable $records, Closure $id): array
    {
        $unique = [];
        $twice = [];

        foreach ($records as $record) {
            $key = $id($record);

            if (isset($unique[$key])) {
                $twice[] = new SyncProblem(SyncProblemCode::RecordTwice, $key);
            } else {
                $unique[$key] = $record;
            }
        }

        return [$unique, $twice];
    }

    /**
     * An empty list where there were people yesterday is a fault, not news.
     */
    private function refuseIf(bool $isSuspicious, SyncFailure $reason): void
    {
        throw_if($isSuspicious, StudentSystemFailed::class, $reason);
    }
}
