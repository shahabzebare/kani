<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\AccountStatus;

/**
 * A student or staff member as the student system knows them. Null means "not known there" and never erases anything
 * in Kani.
 */
final readonly class SyncedPerson
{
    /**
     * @param  string  $id  never changes for a person and is never given to somebody else
     * @param  string|null  $unitCode  the unit's code in the student system
     * @param  AccountStatus  $status  Active, Suspended, or Archived for people who have finished or left
     */
    public function __construct(
        public string $id,
        public string $givenName,
        public ?string $fatherName = null,
        public ?string $grandfatherName = null,
        public ?string $familyName = null,
        public ?string $givenNameLatin = null,
        public ?string $fatherNameLatin = null,
        public ?string $grandfatherNameLatin = null,
        public ?string $familyNameLatin = null,
        public ?string $studentNumber = null,
        public ?string $staffNumber = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $unitCode = null,
        public AccountStatus $status = AccountStatus::Active,
    ) {}
}
