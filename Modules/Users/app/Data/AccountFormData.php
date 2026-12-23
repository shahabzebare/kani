<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Core\Enums\Locale;
use Spatie\LaravelData\Data;

/**
 * An account as staff fill it in. AccountColumns cleans it and checks it against the other accounts.
 */
final class AccountFormData extends Data
{
    public function __construct(
        public readonly string $givenName,
        public readonly string $fatherName,
        public readonly ?string $grandfatherName,
        public readonly ?string $familyName,
        public readonly ?string $givenNameLatin,
        public readonly ?string $fatherNameLatin,
        public readonly ?string $grandfatherNameLatin,
        public readonly ?string $familyNameLatin,
        /** Taken from the student or staff number when left empty. */
        public readonly ?string $username,
        public readonly ?string $studentNumber,
        public readonly ?string $staffNumber,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly int $homeOrgUnitId,
        public readonly ?Locale $locale,
        /** Only for a new account: email a link instead of making a temporary password. */
        public readonly bool $sendsLink = false,
    ) {}
}
