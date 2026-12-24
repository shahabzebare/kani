<?php

declare(strict_types=1);

namespace Modules\Communication\Contracts;

use Modules\Communication\Data\AnnouncementData;

/**
 * What was announced to a person, for a dashboard.
 */
interface LatestAnnouncements
{
    /**
     * From all their courses and units and the university, pinned ones first, then the newest. Any number costs the same
     * few queries.
     *
     * @return list<AnnouncementData>
     */
    public function latest(int $userId, int $limit): array;
}
