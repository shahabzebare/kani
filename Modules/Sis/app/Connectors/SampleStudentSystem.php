<?php

declare(strict_types=1);

namespace Modules\Sis\Connectors;

use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedTerm;
use Modules\Courses\Enums\CourseRole;
use Modules\Sis\Contracts\StudentSystem;
use Modules\Sis\Data\SyncedEnrolment;
use Modules\Sis\Data\SystemAddress;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Data\SyncedUnit;
use Modules\Users\Enums\OrgUnitType;

/**
 * An invented university, for trying the sync and measuring it without a real student system. It always gives the same
 * answer. KANI_SIS_SAMPLE_STUDENTS turns it on.
 */
final readonly class SampleStudentSystem implements StudentSystem
{
    private const array GIVEN = ['ئاڤین', 'زانا', 'لانا', 'کاروان', 'شیلان', 'دلشاد', 'هانا', 'رێزان', 'ژیان', 'سامان', 'نازدار'];

    private const array FAMILY = ['محەمەد', 'ئەحمەد', 'یوسف', 'حەسەن', 'عەزیز', 'مستەفا', 'جەلال'];

    private const int STUDENTS_PER_COURSE = 40;

    private const int COURSES_PER_STUDENT = 5;

    private const int STUDENTS_PER_TEACHER = 25;

    private const int DEPARTMENTS = 20;

    private const int COLLEGES = 5;

    public function key(): string
    {
        return 'sample';
    }

    public function name(): string
    {
        return 'Sample student system';
    }

    public function terms(SystemAddress $address): iterable
    {
        yield new SyncedTerm('2026-1', ['ar' => 'الفصل الأول 2026-2027', 'en' => 'First term 2026-2027'], '2026-10-04', '2027-01-21');
        yield new SyncedTerm('2026-2', ['ar' => 'الفصل الثاني 2026-2027', 'en' => 'Second term 2026-2027'], '2027-02-07', '2027-06-10');
    }

    public function units(SystemAddress $address): iterable
    {
        for ($college = 1; $college <= self::COLLEGES; $college++) {
            yield new SyncedUnit("C{$college}", OrgUnitType::College, ['ar' => "كلية {$college}", 'en' => "College {$college}"]);
        }

        for ($department = 1; $department <= self::DEPARTMENTS; $department++) {
            $college = $department % self::COLLEGES + 1;

            yield new SyncedUnit("D{$department}", OrgUnitType::Department, ['ar' => "قسم {$department}", 'en' => "Department {$department}"], "C{$college}");
        }
    }

    public function people(SystemAddress $address): iterable
    {
        for ($number = 1; $number <= $this->students(); $number++) {
            yield $this->person("S{$number}", $number, studentNumber: (string) (20260000 + $number));
        }

        for ($number = 1; $number <= $this->teachers(); $number++) {
            yield $this->person("T{$number}", $number, staffNumber: "T-{$number}");
        }
    }

    public function courses(SystemAddress $address, string $termCode): iterable
    {
        for ($number = 1; $number <= $this->courseCount(); $number++) {
            yield new SyncedCourse("{$termCode}-{$number}", $termCode, 'D'.($number % self::DEPARTMENTS + 1), "مادة {$number}", "Course {$number}");
        }
    }

    public function enrolments(SystemAddress $address, string $termCode): iterable
    {
        $courses = $this->courseCount();

        for ($student = 1; $student <= $this->students(); $student++) {
            for ($slot = 0; $slot < min(self::COURSES_PER_STUDENT, $courses); $slot++) {
                $course = ($student + $slot) % $courses + 1;

                yield new SyncedEnrolment("{$termCode}-S{$student}-{$course}", "{$termCode}-{$course}", "S{$student}", CourseRole::Student, 'student');
            }
        }

        for ($course = 1; $course <= $courses; $course++) {
            $teacher = $course % $this->teachers() + 1;

            yield new SyncedEnrolment("{$termCode}-T{$teacher}-{$course}", "{$termCode}-{$course}", "T{$teacher}", CourseRole::Teacher, 'lecturer');
        }
    }

    private function person(string $id, int $number, ?string $studentNumber = null, ?string $staffNumber = null): SyncedPerson
    {
        return new SyncedPerson(
            id: $id,
            givenName: self::GIVEN[$number % count(self::GIVEN)],
            fatherName: self::GIVEN[intdiv($number, count(self::GIVEN)) % count(self::GIVEN)],
            familyName: self::FAMILY[$number % count(self::FAMILY)],
            studentNumber: $studentNumber,
            staffNumber: $staffNumber,
            email: mb_strtolower($id).'@example.edu',
            unitCode: 'D'.($number % self::DEPARTMENTS + 1),
        );
    }

    private function students(): int
    {
        return config()->integer('sis.sample_students');
    }

    private function teachers(): int
    {
        return intdiv($this->students(), self::STUDENTS_PER_TEACHER) + 1;
    }

    private function courseCount(): int
    {
        return intdiv($this->students() * self::COURSES_PER_STUDENT, self::STUDENTS_PER_COURSE) + 1;
    }
}
