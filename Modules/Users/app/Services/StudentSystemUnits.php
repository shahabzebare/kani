<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Data\SyncResult;
use Modules\Users\Actions\SaveSyncedUnits;
use Modules\Users\Contracts\SyncsOrgUnits;
use Modules\Users\Models\OrgUnit;

final readonly class StudentSystemUnits implements SyncsOrgUnits
{
    public function __construct(private SaveSyncedUnits $saveUnits) {}

    public static function key(string $code): string
    {
        return mb_strtoupper(mb_trim($code));
    }

    public function save(array $units): SyncResult
    {
        return $this->saveUnits->handle($units);
    }

    public function ids(array $codes): array
    {
        $known = [];

        foreach (OrgUnit::query()->whereNotNull('sis_code')->get(['id', 'sis_code']) as $unit) {
            $known[self::key((string) $unit->sis_code)] = $unit->id;
        }

        $ids = [];

        foreach ($codes as $code) {
            if (isset($known[self::key($code)])) {
                $ids[$code] = $known[self::key($code)];
            }
        }

        return $ids;
    }
}
