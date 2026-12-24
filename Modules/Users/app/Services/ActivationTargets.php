<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Users\Contracts\ProvidesAccountGroups;
use Modules\Users\Data\AccountGroupData;
use Modules\Users\Data\ActivationFormData;
use Modules\Users\Data\ActivationTargetData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\ActivationAudience;
use Modules\Users\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds the people that an activation is about.
 */
final readonly class ActivationTargets
{
    /**
     * @param  iterable<ProvidesAccountGroups>  $groups
     */
    public function __construct(
        private OrgTree $tree,
        #[Tag(ProvidesAccountGroups::class)] private iterable $groups,
    ) {}

    /**
     * Answers 404 for a unit or a group that doesn't exist.
     */
    public function find(ActivationFormData $form): ActivationTargetData
    {
        $people = User::query()->awaitingActivation();

        match ($form->audience) {
            ActivationAudience::All => null,
            ActivationAudience::Students => $people->whereNotNull('student_number'),
            ActivationAudience::Staff => $people->whereNotNull('staff_number'),
        };

        if ($form->group !== null) {
            $group = $this->group($form->group, (int) $form->groupId);

            return new ActivationTargetData(null, $group->name, $people->whereIntegerInRaw('id', $group->userIds));
        }

        if ($form->unit !== null) {
            throw_unless(isset($this->tree->units()[$form->unit]), NotFoundHttpException::class);
            $people->within(new Reach(false, $this->tree->withDescendants([$form->unit])));
        }

        return new ActivationTargetData($form->unit, null, $people);
    }

    private function group(string $key, int $id): AccountGroupData
    {
        foreach ($this->groups as $provider) {
            if ($provider->key() === $key) {
                return $provider->find($id) ?? throw new NotFoundHttpException;
            }
        }

        throw new NotFoundHttpException;
    }
}
