<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\UploadAction;

/**
 * What an uploaded row does to the accounts.
 */
final readonly class AccountPlan
{
    /**
     * @param  int|null  $userId  the account in Kani, when the person who uploads may know it
     * @param  array<string, array{string|null, string}>  $changes  the old and new value of each changed column. A unit is its id
     * @param  list<AccountNote>  $notes
     * @param  string  $fingerprint  the same for as long as the row would do the same
     */
    public function __construct(
        public UploadAction $action,
        public ?int $userId = null,
        public array $changes = [],
        public array $notes = [],
        public string $fingerprint = '',
    ) {}
}
