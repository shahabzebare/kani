<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Enums\LinkState;
use Modules\Users\Models\ActivationPerson;

/**
 * @extends Builder<ActivationPerson>
 */
final class ActivationPersonQuery extends Builder
{
    public function ofRun(int $runId): self
    {
        return $this->where('run_id', $runId);
    }

    /**
     * How many people there are and how many of them have a password now, by run or by sheet.
     *
     * @param  'run_id'|'sheet_id'  $column
     * @param  list<int>  $ids
     * @return array<int, array{people: int, activated: int}>
     */
    public function progress(string $column, array $ids): array
    {
        $rows = $this->toBase()
            ->join('users', 'users.id', '=', 'activation_people.user_id')
            ->whereIntegerInRaw("activation_people.{$column}", $ids)
            ->groupBy("activation_people.{$column}")
            ->selectRaw("activation_people.{$column} as id, count(*) as people, count(users.password) as activated")
            ->get();
        $progress = array_fill_keys($ids, ['people' => 0, 'activated' => 0]);

        foreach ($rows as $row) {
            if (is_int($row->id) && is_int($row->people) && is_int($row->activated)) {
                $progress[$row->id] = ['people' => $row->people, 'activated' => $row->activated];
            }
        }

        return $progress;
    }

    /**
     * @return array<value-of<LinkState>, int>
     */
    public function linkCounts(int $runId): array
    {
        $counts = array_fill_keys(array_column(LinkState::cases(), 'value'), 0);
        $found = $this->ofRun($runId)->toBase()->whereNotNull('link_state')->groupBy('link_state')->selectRaw('link_state, count(*) as people')->pluck('people', 'link_state');

        foreach ($counts as $state => $none) {
            $people = $found->get($state);
            $counts[$state] = is_int($people) ? $people : $none;
        }

        return $counts;
    }

    /**
     * @return list<int>
     */
    public function userIds(): array
    {
        return array_values(array_map(fn (ActivationPerson $person): int => $person->user_id, $this->get(['user_id'])->all()));
    }
}
