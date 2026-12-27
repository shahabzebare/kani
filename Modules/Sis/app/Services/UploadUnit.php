<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Enums\Ability;

/**
 * The units somebody may put new accounts in.
 */
final readonly class UploadUnit
{
    public function __construct(
        private OrgUnitDirectory $units,
        private StaffAccess $access,
    ) {}

    /**
     * @return list<OrgUnitSummaryData>
     */
    public function options(int $userId): array
    {
        return $this->units->options($this->access->reach($userId, Ability::ManageUsers));
    }

    public function check(?int $unitId, int $userId): void
    {
        if ($unitId !== null && ! array_any($this->options($userId), fn (OrgUnitSummaryData $unit): bool => $unit->id === $unitId)) {
            throw ValidationException::withMessages(['unitId' => __('sis.upload.unit_gone')]);
        }
    }
}
