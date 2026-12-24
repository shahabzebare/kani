<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedTerm;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Exceptions\StudentSystemFailed;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncChangeRecord;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Sync;

/**
 * Every table that a sync writes to, apart from its own log.
 *
 * @return array<string, list<object>>
 */
function everything(): array
{
    return array_map(
        fn (string $table): array => array_values(DB::table($table)->orderByRaw('1, 2, 3')->get()->all()),
        ['org_units', 'users', 'academic_terms', 'courses', 'course_sections', 'course_members', 'course_member_sources'],
    );
}

function openProblem(SyncProblemCode $code): SyncProblemRecord
{
    return SyncProblemRecord::query()->where('code', $code)->where('status', ProblemStatus::Open)->sole();
}

beforeEach(function (): void {
    $this->sis = Sync::connect();
});

it('brings units, terms, people, courses and members in', function (): void {
    $run = Sync::run();

    expect($run->status)->toBe(SyncStatus::Succeeded)
        ->and($run->counts)->toEqual([
            'org_unit' => ['created' => 2],
            'term' => ['created' => 1],
            'user' => ['created' => 4],
            'course' => ['created' => 1],
            'membership' => ['created' => 4],
        ])
        ->and($this->sis->calledWith?->apiKey)->toBe('secret-key-1234')
        ->and(User::query()->count())->toBe(4)
        ->and(CourseMember::query()->where('role', CourseRole::Teacher)->count())->toBe(1)
        ->and(SisConnection::query()->sole()->last_success_at)->not->toBeNull()
        ->and(SisConnection::query()->sole()->known_terms)->toEqual([['code' => 'T1', 'name' => ['en' => 'First term'], 'startsOn' => '2026-10-04', 'endsOn' => '2027-01-21']]);
});

it('changes nothing when it runs a second time', function (): void {
    Sync::run();
    $before = everything();
    $this->travel(1)->day();
    $run = Sync::run();

    expect($run->status)->toBe(SyncStatus::Succeeded)
        ->and($run->counts)->toBe([])
        ->and(everything())->toEqual($before)
        ->and(SyncChangeRecord::query()->where('run_id', $run->id)->count())->toBe(0);
});

it('changes nothing when an answer breaks off', function (string $list): void {
    Sync::run();
    $this->sis->addStudents(5, from: 10);
    $this->sis->breaksIn = $list;

    $before = everything();
    $run = Sync::run();

    expect($run->status)->toBe(SyncStatus::Failed)
        ->and($run->error)->toBe(SyncFailure::Unreachable)
        ->and($run->finished_at)->not->toBeNull()
        ->and(everything())->toEqual($before)
        ->and(SisConnection::query()->sole()->consecutive_failures)->toBe(1);

    $this->sis->breaksIn = null;

    expect(Sync::run()->status)->toBe(SyncStatus::Succeeded)
        ->and(SisConnection::query()->sole()->consecutive_failures)->toBe(0);
})->with(['terms', 'units', 'people', 'courses', 'enrolments']);

it('takes an empty list for a fault', function (string $list, SyncFailure $failure): void {
    Sync::run();
    $this->sis->{$list} = [];
    $before = everything();
    $run = Sync::run();

    expect($run->error)->toBe($failure)
        ->and(everything())->toEqual($before);
})->with([
    ['people', SyncFailure::NoPeople],
    ['courses', SyncFailure::NoCourses],
    ['enrolments', SyncFailure::NoMembers],
]);

it('accepts empty lists before there is anything', function (): void {
    [$this->sis->people, $this->sis->courses, $this->sis->enrolments] = [[], [], []];

    expect(Sync::run()->status)->toBe(SyncStatus::Succeeded);
});

it('fails when the connector is not installed any more', function (): void {
    SisConnection::query()->update(['driver' => 'gone']);

    expect(Sync::run()->error)->toBe(SyncFailure::NoConnector);
});

it('reports an unexpected fault and stops cleanly', function (): void {
    Exceptions::fake();
    $this->sis->failure = SyncFailure::BadAnswer;
    $this->sis->terms = [];
    SisConnection::query()->update(['active_term_codes' => '["T1"]', 'api_key' => 'not encrypted']);

    expect(Sync::run()->error)->toBe(SyncFailure::Unexpected);
    Exceptions::assertReportedCount(1);
});

it('says what went wrong in the exception', function (): void {
    expect(new StudentSystemFailed(SyncFailure::KeyRefused)->getMessage())->toContain('key_refused');
});

it('takes access to a course away and gives it back, and keeps the member', function (): void {
    Sync::run();
    $member = CourseMember::query()->where('user_id', User::query()->where('sis_person_id', 'S1')->sole()->id)->sole();
    $this->sis->leave('S1');
    $run = Sync::run();

    expect($run->status)->toBe(SyncStatus::Succeeded)
        ->and($run->counts)->toBe(['membership' => ['suspended' => 1]])
        ->and($member->refresh()->status)->toBe(MemberStatus::Suspended);

    $this->sis->enrol('S1', 'CS101');

    expect(Sync::run()->counts)->toBe(['membership' => ['reactivated' => 1]])
        ->and($member->refresh()->status)->toBe(MemberStatus::Active);
});

it('closes accounts that the student system has closed, and reports missing people only when asked', function (): void {
    Sync::run();
    $this->sis->people['S1'] = new SyncedPerson('S1', 'Student 1', 'Ahmed', studentNumber: '2026-1', status: AccountStatus::Suspended);
    unset($this->sis->people['S2']);
    $this->sis->leave('S2');

    expect(Sync::run()->counts['user'])->toBe(['suspended' => 1]);

    SisConnection::query()->update(['settings' => '{"closesMissing": true}']);

    expect(Sync::run()->counts)->toBe(['user' => ['suspended' => 1]])
        ->and(User::query()->where('sis_person_id', 'S2')->sole()->status)->toBe(AccountStatus::Suspended);
});

it('only syncs the chosen terms', function (): void {
    $this->sis->terms[] = new SyncedTerm('T2', ['en' => 'Second term'], '2027-02-07', '2027-06-10');
    $this->sis->courses['CS102'] = new SyncedCourse('CS102', 'T2', 'CS', 'Programming 2');
    Sync::run();

    expect(Course::query()->count())->toBe(1)
        ->and(AcademicTerm::query()->count())->toBe(1);

    SisConnection::query()->update(['active_term_codes' => '["T1", "T2"]']);

    expect(Sync::run()->counts)->toBe(['term' => ['created' => 1], 'course' => ['created' => 1]]);
});

it('reports what does not fit together and carries on', function (): void {
    Sync::run();
    SisConnection::query()->update(['active_term_codes' => '["T1", "T9"]']);
    $this->sis->units[] = $this->sis->units[1];
    $this->sis->courses['X'] = $this->sis->courses['CS101'];
    $this->sis->enrol('S1', 'NOWHERE');
    $this->sis->enrol('NOBODY', 'CS101');
    $this->sis->enrol('S3', 'CS101', null, 'auditor');

    $run = Sync::run();

    expect($run->status)->toBe(SyncStatus::Succeeded)
        ->and($run->counts)->toBe([])
        ->and(openProblem(SyncProblemCode::TermMissing)->external_id)->toBe('T9')
        ->and(SyncProblemRecord::query()->where('code', SyncProblemCode::RecordTwice)->pluck('entity')->all())->toEqualCanonicalizing([SyncEntity::OrgUnit, SyncEntity::Course])
        ->and(openProblem(SyncProblemCode::CourseUnknown)->external_id)->toBe('NOWHERE')
        ->and(openProblem(SyncProblemCode::PersonUnknown)->details)->toBe(['course' => 'CS101'])
        ->and(openProblem(SyncProblemCode::RoleUnknown)->details['role'])->toBe('auditor');
});

it('keeps the people of a course that vanished from the list', function (): void {
    $this->sis->courses['CS102'] = new SyncedCourse('CS102', 'T1', 'CS', 'Networks');
    $this->sis->enrol('S1', 'CS102');
    Sync::run();
    unset($this->sis->courses['CS102']);
    $this->sis->leave('S1', 'CS102');
    $run = Sync::run();

    expect($run->counts)->toBe([])
        ->and(openProblem(SyncProblemCode::CourseMissing)->details)->toBe(['name' => 'Networks'])
        ->and(CourseMember::query()->where('status', MemberStatus::Active)->count())->toBe(5);
});

it('closes a problem by itself, and keeps an ignored one ignored until it changes', function (): void {
    $this->sis->enrol('NOBODY', 'CS101');
    Sync::run();
    $problem = openProblem(SyncProblemCode::PersonUnknown);
    $problem->update(['status' => ProblemStatus::Ignored]);
    Sync::run();

    expect($problem->refresh()->status)->toBe(ProblemStatus::Ignored);

    $this->sis->leave('NOBODY');
    $this->sis->courses['CS102'] = new SyncedCourse('CS102', 'T1', 'CS', 'Networks');
    $this->sis->enrol('NOBODY', 'CS102');
    Sync::run();

    expect($problem->refresh()->status)->toBe(ProblemStatus::Open)
        ->and($problem->details)->toBe(['course' => 'CS102']);

    $this->sis->leave('NOBODY', 'CS102');
    Sync::run();

    expect($problem->refresh()->status)->toBe(ProblemStatus::Resolved);
});

it('leaves out only the record that the database refuses', function (): void {
    Exceptions::fake();
    $this->sis->addStudents(8);
    DB::unprepared("alter table users add constraint no_five check (student_number <> '2026-5')");
    $run = Sync::run();

    expect($run->status)->toBe(SyncStatus::Partial)
        ->and(User::query()->count())->toBe(8)
        ->and(openProblem(SyncProblemCode::RecordFailed)->external_id)->toBe('S5');
    Exceptions::assertReportedCount(1);
});

it('writes down every change with its old and new value', function (): void {
    Sync::run();
    $this->sis->people['S1'] = new SyncedPerson('S1', 'Lana', 'Ahmed', studentNumber: '2026-1', unitCode: 'SCI');
    $run = Sync::run();
    $change = DB::table('sis_sync_changes')->where('run_id', $run->id)->sole();
    $units = OrgUnit::query()->pluck('id', 'sis_code');

    expect($change->action)->toBe('updated')
        ->and($change->entity)->toBe('user')
        ->and(json_decode($change->before, true))->toEqual(['given_name' => 'Student 1', 'home_org_unit_id' => $units['CS']])
        ->and(json_decode($change->after, true))->toEqual(['given_name' => 'Lana', 'home_org_unit_id' => $units['SCI']]);
});
