<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncAction;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\RoleStore;
use Modules\Users\Services\SessionRegistry;

/**
 * Closes the accounts of people who left, according to the student system. Their work and grades stay.
 */
final readonly class CloseSyncedAccounts
{
    public function __construct(
        private SessionRegistry $sessions,
        private RoleStore $roles,
    ) {}

    /**
     * @param  list<SyncLoss>  $losses
     */
    public function handle(array $losses): SyncResult
    {
        $losses = array_column($losses, null, 'subjectId');

        return DB::transaction(function () use ($losses): SyncResult {
            $changes = [];
            $accounts = User::query()->openFromStudentSystem()->with('staffRoles')->whereIntegerInRaw('id', array_keys($losses))->orderBy('id')->lockForUpdate()->get();

            foreach ($accounts as $user) {
                if ($user->staffRoles->contains(fn (StaffRoleAssignment $held): bool => $held->role->isSiteWide())) {
                    continue;
                }

                $loss = $losses[$user->id];
                $from = $user->status;

                $user->update([
                    'status' => $loss->status,
                    'status_reason' => User::CLOSED_BY_STUDENT_SYSTEM,
                    'status_changed_at' => now(),
                    'status_changed_by' => null,
                ]);
                $this->sessions->endAll($user->id);
                $this->roles->forget($user->id);

                $changes[] = new SyncChange(SyncAction::Suspended, $user->id, $loss->externalId, ['status' => $from->value], ['status' => $loss->status]);
            }

            return new SyncResult($changes);
        });
    }
}
