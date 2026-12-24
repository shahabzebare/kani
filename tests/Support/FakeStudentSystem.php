<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedTerm;
use Modules\Courses\Enums\CourseRole;
use Modules\Sis\Contracts\StudentSystem;
use Modules\Sis\Data\SyncedEnrolment;
use Modules\Sis\Data\SystemAddress;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Exceptions\StudentSystemFailed;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Data\SyncedUnit;
use Modules\Users\Enums\OrgUnitType;

/**
 * A student system whose answers a test can change. It starts with one department, one term, one course, a teacher and
 * three students.
 */
final class FakeStudentSystem implements StudentSystem
{
    /** The list that breaks off after its first record: terms, units, people, courses or enrolments. */
    public ?string $breaksIn = null;

    public SyncFailure $failure = SyncFailure::Unreachable;

    public ?SystemAddress $calledWith = null;

    /** @var list<SyncedTerm> */
    public array $terms;

    /** @var list<SyncedUnit> */
    public array $units;

    /** @var array<string, SyncedPerson> */
    public array $people;

    /** @var array<string, SyncedCourse> */
    public array $courses;

    /** @var array<string, SyncedEnrolment> */
    public array $enrolments = [];

    public function __construct()
    {
        $this->terms = [new SyncedTerm('T1', ['en' => 'First term'], '2026-10-04', '2027-01-21')];
        $this->units = [new SyncedUnit('SCI', OrgUnitType::College, ['en' => 'Science']), new SyncedUnit('CS', OrgUnitType::Department, ['en' => 'Computer science'], 'SCI')];
        $this->people = ['P0' => new SyncedPerson('P0', 'Karwan', 'Ali', staffNumber: 'T-1', unitCode: 'CS')];
        $this->courses = ['CS101' => new SyncedCourse('CS101', 'T1', 'CS', 'Programming')];
        $this->enrol('P0', 'CS101', CourseRole::Teacher);
        $this->addStudents(3);
    }

    /**
     * Adds students S1, S2 and so on to a course.
     */
    public function addStudents(int $count, string $course = 'CS101', int $from = 1): void
    {
        for ($number = $from; $number < $from + $count; $number++) {
            $this->people["S{$number}"] ??= new SyncedPerson("S{$number}", "Student {$number}", 'Ahmed', studentNumber: "2026-{$number}", unitCode: 'CS');
            $this->enrol("S{$number}", $course);
        }
    }

    public function enrol(string $person, string $course, ?CourseRole $role = CourseRole::Student, string $roleName = ''): void
    {
        $this->enrolments["{$person}-{$course}"] = new SyncedEnrolment("{$person}-{$course}", $course, $person, $role, $roleName);
    }

    public function leave(string $person, string $course = 'CS101'): void
    {
        unset($this->enrolments["{$person}-{$course}"]);
    }

    public function key(): string
    {
        return 'fake';
    }

    public function name(): string
    {
        return 'Fake student system';
    }

    public function terms(SystemAddress $address): iterable
    {
        $this->calledWith = $address;

        return $this->answer('terms', $this->terms);
    }

    public function units(SystemAddress $address): iterable
    {
        return $this->answer('units', $this->units);
    }

    public function people(SystemAddress $address): iterable
    {
        return $this->answer('people', $this->people);
    }

    public function courses(SystemAddress $address, string $termCode): iterable
    {
        return $this->answer('courses', array_filter($this->courses, fn (SyncedCourse $course): bool => $course->termCode === $termCode));
    }

    public function enrolments(SystemAddress $address, string $termCode): iterable
    {
        return $this->answer('enrolments', array_filter($this->enrolments, fn (SyncedEnrolment $enrolment): bool => ($this->courses[$enrolment->courseCode] ?? null)?->termCode === $termCode || ! isset($this->courses[$enrolment->courseCode])));
    }

    /**
     * @template TRecord of object
     *
     * @param  array<array-key, TRecord>  $records
     * @return iterable<TRecord>
     */
    private function answer(string $list, array $records): iterable
    {
        foreach ($records as $record) {
            yield $record;
            throw_if($this->breaksIn === $list, StudentSystemFailed::class, $this->failure);
        }
    }
}
