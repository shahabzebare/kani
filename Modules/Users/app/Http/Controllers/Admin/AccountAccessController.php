<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers\Admin;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Data\AccessQuestionData;
use Modules\Users\Data\AccessReasonData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\FormatUserName;
use Modules\Users\Services\OrgTree;
use Modules\Users\Services\OrgUnitNames;

/**
 * Answers "why can this person do that?" and "why can't they?".
 */
final readonly class AccountAccessController
{
    public function __construct(
        private CurrentUser $me,
        private OrgTree $tree,
        private OrgUnitNames $unitNames,
    ) {}

    public function __invoke(User $user, AccessQuestionData $question, StaffAccess $access, OrgUnitDirectory $units, FormatUserName $formatName): Response
    {
        $this->me->authorize(Ability::CheckAccess);

        return Inertia::render('Users::Admin/Access', [
            'name' => $formatName->full($user),
            'status' => $user->status,
            'accountUrl' => route('admin.users.show', $user->id),
            'question' => $question,
            'isAllowed' => $access->allows($user->id, $question->ability, $question->unit),
            'isParticipation' => $question->ability->isParticipation(),
            'reasons' => $user->staffRoles->map(fn (StaffRoleAssignment $held): AccessReasonData => $this->reason($held, $question)),
            'abilities' => Ability::cases(),
            'units' => $units->options(new Reach(everywhere: true)),
        ]);
    }

    private function reason(StaffRoleAssignment $held, AccessQuestionData $question): AccessReasonData
    {
        $covers = $held->org_unit_id === null
            || ($question->unit !== null && $this->tree->isWithin($question->unit, $held->org_unit_id));

        return new AccessReasonData(
            role: $held->role,
            unit: $this->unitNames->of($held->org_unit_id),
            hasAbility: $held->role->allows($question->ability),
            coversUnit: $covers,
        );
    }
}
