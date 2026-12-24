<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\ActivationFormData;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\LinkState;
use Modules\Users\Models\ActivationPerson;
use Modules\Users\Models\ActivationRun;
use Modules\Users\Models\ActivationSheet;
use Modules\Users\Models\User;
use Modules\Users\Services\ActivationTargets;
use Modules\Users\Services\OrgTree;
use Modules\Users\Services\QueueActivationLinks;

/**
 * Sorts everybody who still has no access into sheets of slips to print, and into emails when those are wanted. Slips
 * get their codes when a sheet is printed, so preparing a run changes no account.
 */
final readonly class StartActivation
{
    /** About 60 pages, which a browser and an office printer manage in one go. */
    public const int PEOPLE_PER_SHEET = 500;

    public function __construct(
        private CurrentUser $me,
        private ActivationTargets $targets,
        private OrgTree $tree,
        private QueueActivationLinks $queueLinks,
    ) {}

    /**
     * @return int the id of the run
     */
    public function handle(ActivationFormData $form): int
    {
        $this->me->authorize(Ability::ResetPasswords);
        $target = $this->targets->find($form);

        return DB::transaction(function () use ($form, $target): int {
            $people = $form->replacesCodes ? $target->people : $target->people->withoutUsableActivation();
            $sheets = [];
            $links = [];

            foreach ($people->orderByName()->select(['id', 'email', 'home_org_unit_id'])->get() as $user) {
                if ($form->sendsLinks && $user->email !== null) {
                    $links[] = $user->id;
                } else {
                    // The slips of a course are handed out in one room. Those of a unit go to each department's office.
                    $sheets[$target->groupName === null ? (int) $user->home_org_unit_id : 0][] = $user;
                }
            }

            throw_if($sheets === [] && $links === [], ValidationException::withMessages(['people' => __('users.activation.nobody')]));

            $run = ActivationRun::query()->create([
                'org_unit_id' => $target->unitId,
                'group_name' => $target->groupName,
                'audience' => $form->audience,
                'replaces_codes' => $form->replacesCodes,
                'valid_days' => $form->days,
                'created_by' => $this->me->id(),
            ]);

            $this->saveSheets($run->id, $sheets);
            $this->savePeople($run->id, $links, null);
            $this->queueLinks->handle($run->id);

            return $run->id;
        });
    }

    /**
     * @param  array<int, non-empty-list<User>>  $byUnit  0 for people without a unit
     */
    private function saveSheets(int $runId, array $byUnit): void
    {
        $sheets = [];

        // In the order of the organisation, so that a college's departments follow each other.
        foreach ([...array_keys($this->tree->units()), 0] as $unitId) {
            foreach (array_chunk($byUnit[$unitId] ?? [], self::PEOPLE_PER_SHEET) as $people) {
                $sheets[count($sheets) + 1] = ['unit' => $unitId === 0 ? null : $unitId, 'ids' => array_map(fn (User $user): int => $user->id, $people)];
            }
        }

        ActivationSheet::query()->insert(array_map(
            fn (int $number, array $sheet): array => ['run_id' => $runId, 'number' => $number, 'org_unit_id' => $sheet['unit']],
            array_keys($sheets),
            $sheets,
        ));
        $ids = ActivationSheet::query()->idsOf($runId);

        foreach ($sheets as $number => $sheet) {
            $this->savePeople($runId, $sheet['ids'], $ids[$number]);
        }
    }

    /**
     * @param  list<int>  $userIds
     * @param  int|null  $sheetId  null when they get a link
     */
    private function savePeople(int $runId, array $userIds, ?int $sheetId): void
    {
        foreach (array_chunk($userIds, 1000, preserve_keys: true) as $some) {
            ActivationPerson::query()->insert(array_map(fn (int $position, int $userId): array => [
                'run_id' => $runId,
                'user_id' => $userId,
                'sheet_id' => $sheetId,
                'position' => $position,
                'link_state' => $sheetId === null ? LinkState::Waiting->value : null,
            ], array_keys($some), $some));
        }
    }
}
