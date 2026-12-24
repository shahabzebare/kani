<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Core\Data\SyncResult;
use Modules\Users\Data\SyncedUnit;

/**
 * How the Sis module writes the university's structure.
 *
 * It creates units and updates their names. It never moves or archives one, because that changes what staff may do:
 * those differences come back as problems.
 */
interface SyncsOrgUnits
{
    /**
     * @param  list<SyncedUnit>  $units  in any order
     */
    public function save(array $units): SyncResult;

    /**
     * Capital letters and spaces around a code make no difference, because people also type these codes by hand.
     *
     * @param  list<string>  $codes  codes of the student system
     * @return array<array-key, int> unit ids, keyed by the code as given. Unknown codes are left out
     */
    public function ids(array $codes): array;
}
