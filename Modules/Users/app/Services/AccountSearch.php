<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Contracts\ProvidesSearchResults;
use Modules\Core\Data\SearchGroupData;
use Modules\Core\Data\SearchItemData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\AccountFilter;
use Modules\Users\Models\User;

/**
 * Finds accounts for staff who may open them. Nobody else gets a result from here.
 */
final readonly class AccountSearch implements ProvidesSearchResults
{
    public function __construct(
        private CurrentUser $me,
        private FormatUserName $formatName,
        private OrgUnitNames $unitNames,
    ) {}

    public function find(string $text, int $limit): array
    {
        $reach = $this->me->reach(Ability::ViewUsers);

        if ($reach->isNowhere()) {
            return [];
        }

        $people = User::query()
            ->selectSummary()
            ->addSelect(['staff_number', 'home_org_unit_id'])
            ->within($reach)
            ->filtered(AccountFilter::All)
            ->matching($text)
            ->bestFirst($text)
            ->limit($limit)
            ->get();

        return [new SearchGroupData('people', __('ui.search_people'), array_values($people->map(fn (User $user): SearchItemData => new SearchItemData(
            key: "person-{$user->id}",
            label: $this->formatName->full($user),
            icon: 'users',
            href: route('admin.users.show', $user->id, false),
            detail: $this->unitNames->of($user->home_org_unit_id),
            hint: $user->student_number ?? $user->staff_number ?? $user->username,
        ))->all()))];
    }
}
