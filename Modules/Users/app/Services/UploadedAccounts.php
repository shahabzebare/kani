<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Actions\SaveUploadedAccounts;
use Modules\Users\Contracts\UploadsAccounts;
use Modules\Users\Data\AccountKeys;
use Modules\Users\Data\AccountPlan;
use Modules\Users\Data\UploadedPerson;

final readonly class UploadedAccounts implements UploadsAccounts
{
    public function __construct(
        private DraftAccounts $drafts,
        private SaveUploadedAccounts $save,
    ) {}

    public function keys(UploadedPerson $person): AccountKeys
    {
        return $this->drafts->keys($person);
    }

    public function check(array $people, int $staffId): array
    {
        return array_map(fn (AccountDraft $draft): AccountPlan => $draft->plan, $this->drafts->of($people, $staffId, locks: false));
    }

    public function save(array $people, array $seen, int $staffId): array
    {
        return $this->save->handle($people, $seen, $staffId);
    }
}
