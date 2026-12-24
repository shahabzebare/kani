<?php

declare(strict_types=1);

namespace Modules\Sis\Contracts;

use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedTerm;
use Modules\Sis\Data\SyncedEnrolment;
use Modules\Sis\Data\SystemAddress;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Data\SyncedUnit;

/**
 * A connector: reads one kind of student system and translates it into Kani's terms.
 *
 * Put it in Connectors/ and tag it with this interface's name in the service provider. It only reads. The sync decides
 * what to do with what it returns. docs/student-system.md says what each value means and how to test a connector.
 *
 * Every list must be complete. When any part of it can't be read, throw StudentSystemFailed: a list that ends too early
 * looks like people who have left. Yield the records of a long list page by page.
 */
interface StudentSystem
{
    /**
     * Stored with the connection, so it never changes.
     */
    public function key(): string;

    /**
     * The product's name, as administrators know it. It is not translated.
     */
    public function name(): string;

    /**
     * @return iterable<SyncedTerm>
     */
    public function terms(SystemAddress $address): iterable;

    /**
     * @return iterable<SyncedUnit>
     */
    public function units(SystemAddress $address): iterable;

    /**
     * Students and staff, with those who are suspended there. People who left may be missing or be Archived.
     *
     * @return iterable<SyncedPerson>
     */
    public function people(SystemAddress $address): iterable;

    /**
     * @return iterable<SyncedCourse>
     */
    public function courses(SystemAddress $address, string $termCode): iterable;

    /**
     * Who studies and teaches in the courses of a term.
     *
     * @return iterable<SyncedEnrolment>
     */
    public function enrolments(SystemAddress $address, string $termCode): iterable;
}
