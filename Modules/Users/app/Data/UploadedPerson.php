<?php

declare(strict_types=1);

namespace Modules\Users\Data;

/**
 * One row of an uploaded file, as text. Null means that the file doesn't say, and never erases anything in Kani.
 */
final readonly class UploadedPerson
{
    /**
     * @param  string|null  $unit  the code of a unit or its name in any language
     * @param  int|null  $defaultUnitId  where a new account goes when the row names no unit
     */
    public function __construct(
        public ?string $studentNumber = null,
        public ?string $staffNumber = null,
        public ?string $username = null,
        public ?string $givenName = null,
        public ?string $fatherName = null,
        public ?string $grandfatherName = null,
        public ?string $familyName = null,
        public ?string $givenNameLatin = null,
        public ?string $fatherNameLatin = null,
        public ?string $grandfatherNameLatin = null,
        public ?string $familyNameLatin = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $unit = null,
        public ?int $defaultUnitId = null,
    ) {}

    public function withoutEmail(): self
    {
        return new self(
            studentNumber: $this->studentNumber,
            staffNumber: $this->staffNumber,
            username: $this->username,
            givenName: $this->givenName,
            fatherName: $this->fatherName,
            grandfatherName: $this->grandfatherName,
            familyName: $this->familyName,
            givenNameLatin: $this->givenNameLatin,
            fatherNameLatin: $this->fatherNameLatin,
            grandfatherNameLatin: $this->grandfatherNameLatin,
            familyNameLatin: $this->familyNameLatin,
            phone: $this->phone,
            unit: $this->unit,
            defaultUnitId: $this->defaultUnitId,
        );
    }
}
