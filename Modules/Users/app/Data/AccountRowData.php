<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\StaffRole;
use Spatie\LaravelData\Data;

/**
 * One line in the list of accounts.
 */
final class AccountRowData extends Data
{
    /**
     * @param  list<StaffRole>  $roles
     */
    public function __construct(
        public readonly string $url,
        public readonly string $name,
        public readonly string $initials,
        public readonly string $username,
        public readonly ?string $number,
        public readonly ?string $email,
        public readonly ?string $unit,
        public readonly array $roles,
        public readonly AccountStatus $status,
        public readonly AccountSource $source,
        public readonly ?string $lastSeenAt,
    ) {}
}
