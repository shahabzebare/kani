<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Core\Data\SyncLoss;
use Modules\Sis\Enums\HoldReason;

/**
 * Decides whether removals look like a normal day or like a broken answer. The limits are in config/sis.php.
 */
final readonly class RemovalGuard
{
    /**
     * @param  list<SyncLoss>  $accountLosses
     * @param  int  $openAccounts  before the sync
     * @param  list<SyncLoss>  $memberLosses
     * @param  array<int, int>  $memberCounts  people per course before the sync
     * @return HoldReason|null null when the removals can go ahead
     */
    public function reasonToHold(array $accountLosses, int $openAccounts, array $memberLosses, array $memberCounts): ?HoldReason
    {
        return match (true) {
            $this->isMany(count($accountLosses), $openAccounts) => HoldReason::ManyAccounts,
            $this->isMany(count($memberLosses), array_sum($memberCounts)) => HoldReason::ManyMembers,
            $this->emptiesCourse($memberLosses, $memberCounts) => HoldReason::CourseEmptied,
            default => null,
        };
    }

    private function isMany(int $removals, int $existing): bool
    {
        return $removals > config()->integer('sis.removals.free')
            && ($removals > config()->integer('sis.removals.count') || $removals * 100 > $existing * config()->integer('sis.removals.percent'));
    }

    /**
     * @param  list<SyncLoss>  $losses
     * @param  array<int, int>  $counts
     */
    private function emptiesCourse(array $losses, array $counts): bool
    {
        $lost = array_count_values(array_filter(array_map(fn (SyncLoss $loss): ?int => $loss->courseId, $losses), is_int(...)));

        return array_any(
            $lost,
            fn (int $people, int $courseId): bool => ($counts[$courseId] ?? 0) >= config()->integer('sis.removals.free') && $people * 2 > $counts[$courseId],
        );
    }
}
