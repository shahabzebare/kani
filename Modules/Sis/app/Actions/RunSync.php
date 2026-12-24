<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Contracts\SyncsCourses;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedMember;
use Modules\Courses\Data\SyncedTerm;
use Modules\Sis\Data\Snapshot;
use Modules\Sis\Data\SyncedEnrolment;
use Modules\Sis\Enums\HoldReason;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Exceptions\StudentSystemFailed;
use Modules\Sis\Models\PendingRemoval;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Sis\Models\SyncRun;
use Modules\Sis\Services\ReadStudentSystem;
use Modules\Sis\Services\RemovalGuard;
use Modules\Sis\Services\SaveInGroups;
use Modules\Sis\Services\SyncJournal;
use Modules\Users\Contracts\SyncsAccounts;
use Modules\Users\Contracts\SyncsOrgUnits;
use Modules\Users\Data\SyncedPerson;
use Throwable;

/**
 * One complete sync: read everything, save what is new or different, then look at all removals together.
 *
 * Each group of records is saved in its own transaction. A sync that is stopped halfway leaves nothing half done, and
 * the next one carries on from there.
 */
final readonly class RunSync
{
    public function __construct(
        private ReadStudentSystem $reader,
        private SyncsOrgUnits $units,
        private SyncsAccounts $accounts,
        private SyncsCourses $courses,
        private SaveInGroups $groups,
        private RemovalGuard $guard,
        private CarryOutRemovals $carryOut,
        private DropHeldRemovals $dropHeld,
        private FailSync $fail,
    ) {}

    public function handle(int $runId): void
    {
        $isMine = SyncRun::query()->whereKey($runId)->where('status', SyncStatus::Queued)->update(['status' => SyncStatus::Running, 'started_at' => now()]) === 1;

        if (! $isMine) {
            return;
        }

        try {
            $connection = SisConnection::query()->sole();
            $snapshot = $this->reader->read($connection);
            // What an older sync wanted to remove is out of date from here on.
            $this->dropHeld->handle();
            $this->sync($runId, $connection, $snapshot);
        } catch (StudentSystemFailed $failure) {
            $this->fail->handle($runId, $failure->reason);
        } catch (Throwable $exception) {
            report($exception);
            $this->fail->handle($runId, SyncFailure::Unexpected);
        }
    }

    private function sync(int $runId, SisConnection $connection, Snapshot $snapshot): void
    {
        $journal = new SyncJournal($runId);
        $openAccounts = $this->accounts->countOpen();
        $memberCounts = [];

        foreach ($snapshot->termCodes as $termCode) {
            $memberCounts += $this->courses->memberCounts($termCode);
        }

        foreach ($snapshot->problems as $entity => $problems) {
            $journal->record(SyncEntity::from($entity), new SyncResult(problems: $problems));
        }

        // The whole tree at once, because units refer to each other.
        DB::transaction(fn () => $journal->record(SyncEntity::OrgUnit, $this->units->save(array_values($snapshot->units))));
        $this->groups->save($journal, SyncEntity::Term, array_intersect_key($snapshot->terms, array_flip($snapshot->termCodes)), $this->courses->saveTerms(...));
        $this->groups->save($journal, SyncEntity::User, $snapshot->people, $this->accounts->save(...));

        if ($connection->settings['closesMissing'] ?? false) {
            $everyone = array_values(array_map(fn (SyncedPerson $person): string => $person->id, $snapshot->people));
            $journal->record(SyncEntity::User, new SyncResult(losses: $this->accounts->missing($everyone)));
        }

        $userIds = $this->accounts->ids();

        foreach ($snapshot->termCodes as $termCode) {
            $this->syncTerm($journal, $snapshot, $termCode, $userIds, $connection->settings['updatesTitles'] ?? true);
        }

        $reason = $this->guard->reasonToHold($journal->losses(SyncEntity::User), $openAccounts, $journal->losses(SyncEntity::Membership), $memberCounts);

        DB::transaction(fn () => $this->finish($runId, $journal, $reason, $snapshot));
    }

    /**
     * @param  array<array-key, int>  $userIds  by the person's id in the student system
     */
    private function syncTerm(SyncJournal $journal, Snapshot $snapshot, string $termCode, array $userIds, bool $updatesTitles): void
    {
        $courses = $snapshot->courses[$termCode];
        $codes = array_values(array_map(fn (SyncedCourse $course): string => $course->code, $courses));

        $this->groups->save($journal, SyncEntity::Course, $courses, fn (array $some): SyncResult => $this->courses->saveCourses($some, $updatesTitles));
        $journal->record(SyncEntity::Course, new SyncResult(problems: $this->courses->missingCourses($termCode, $codes)));

        $unknownCourses = array_diff_key($snapshot->enrolments[$termCode], $courses);
        $journal->record(SyncEntity::Membership, new SyncResult(problems: [
            ...array_map(fn (int|string $code): SyncProblem => new SyncProblem(SyncProblemCode::CourseUnknown, (string) $code), array_keys($unknownCourses)),
            ...$this->unknownPeople($snapshot, $termCode),
        ]));

        // Only courses in the list. A course that has vanished from it keeps its members and has been reported.
        foreach (array_intersect_key($this->courses->courseIds($termCode), $courses) as $code => $courseId) {
            $members = $this->members($snapshot->enrolments[$termCode][$code] ?? [], $userIds);

            DB::transaction(fn () => $journal->record(SyncEntity::Membership, $this->courses->saveMembers($courseId, $members)));
        }
    }

    /**
     * @return list<SyncProblem>
     */
    private function unknownPeople(Snapshot $snapshot, string $termCode): array
    {
        $problems = [];

        foreach ($snapshot->enrolments[$termCode] as $code => $enrolments) {
            foreach ($enrolments as $enrolment) {
                if (! isset($snapshot->people[$enrolment->personId])) {
                    $problems[] = new SyncProblem(SyncProblemCode::PersonUnknown, $enrolment->personId, details: ['course' => (string) $code]);
                }
            }
        }

        return $problems;
    }

    /**
     * Leaves out people without an account. Each of them has been reported, or has left the university.
     *
     * @param  list<SyncedEnrolment>  $enrolments
     * @param  array<array-key, int>  $userIds
     * @return list<SyncedMember>
     */
    private function members(array $enrolments, array $userIds): array
    {
        $members = [];

        foreach ($enrolments as $enrolment) {
            if (isset($userIds[$enrolment->personId])) {
                $members[] = new SyncedMember($enrolment->id, $userIds[$enrolment->personId], $enrolment->role, $enrolment->roleName);
            }
        }

        return $members;
    }

    private function finish(int $runId, SyncJournal $journal, ?HoldReason $reason, Snapshot $snapshot): void
    {
        $status = $journal->hasFailedRecords() ? SyncStatus::Partial : SyncStatus::Succeeded;

        if ($reason instanceof HoldReason) {
            $status = SyncStatus::HeldForApproval;
            $until = now()->addHours(config()->integer('sis.removals.hours_to_approve'));
            PendingRemoval::query()->hold($runId, SyncEntity::User, $journal->losses(SyncEntity::User), $until);
            PendingRemoval::query()->hold($runId, SyncEntity::Membership, $journal->losses(SyncEntity::Membership), $until);
        } else {
            $this->carryOut->handle($journal, $journal->losses(SyncEntity::User), $journal->losses(SyncEntity::Membership));
        }

        SyncProblemRecord::query()->resolveUnseen($runId);
        SyncRun::query()->whereKey($runId)->update(['status' => $status, 'hold_reason' => $reason, 'counts' => $journal->counts(), 'finished_at' => now()]);
        SisConnection::query()->update([
            'last_success_at' => now(),
            'consecutive_failures' => 0,
            'known_terms' => array_values(array_map(fn (SyncedTerm $term): array => ['code' => $term->code, 'name' => $term->names, 'startsOn' => $term->startsOn, 'endsOn' => $term->endsOn], $snapshot->terms)),
        ]);
    }
}
