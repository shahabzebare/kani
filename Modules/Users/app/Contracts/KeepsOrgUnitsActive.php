<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

/**
 * Lets a module stop an organisation unit from being archived while it still needs it, such as for running courses.
 *
 * Tag the implementation with this interface's name in the module's service provider.
 */
interface KeepsOrgUnitsActive
{
    /**
     * What has to happen first, translated: "Archive or move its 4 active courses first." Null when nothing does.
     */
    public function reasonToKeep(int $orgUnitId): ?string;
}
