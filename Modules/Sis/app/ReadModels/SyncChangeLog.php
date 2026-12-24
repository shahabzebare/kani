<?php

declare(strict_types=1);

namespace Modules\Sis\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\SyncAction;
use Modules\Courses\Data\PageLinksData;
use Modules\Sis\Data\ChangeFilterData;
use Modules\Sis\Data\ChangeRowData;
use Modules\Sis\Data\HeldGroupData;
use Modules\Sis\Enums\SyncEntity;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\OrgUnitSummaryData;

/**
 * What a sync changed and what it wants to remove, with the names of the people and courses.
 */
final readonly class SyncChangeLog
{
    private const int PER_PAGE = 50;

    /** Who manages an account and the ids that link it. The action says that already. */
    private const array TECHNICAL = ['managed_by', 'sis_person_id', 'sis_code'];

    public function __construct(
        private UserDirectory $users,
        private OrgUnitDirectory $units,
    ) {}

    /**
     * @return array{rows: list<ChangeRowData>, pages: PageLinksData}
     */
    public function page(int $runId, ChangeFilterData $filter): array
    {
        $changes = DB::table('sis_sync_changes as change')
            ->where('change.run_id', $runId)
            ->when($filter->entity instanceof SyncEntity, fn (Builder $query): Builder => $query->where('change.entity', $filter->entity?->value));
        $total = $changes->count();

        /** @var list<object{id: int, entity: string, action: string, external_id: string, subject_id: int|null, before: string|null, after: string|null, user_id: int|null, course: string|null, term: string|null}> $lines */
        $lines = $changes
            ->leftJoin('course_members as member', fn (JoinClause $join): JoinClause => $join->on('member.id', '=', 'change.subject_id')->where('change.entity', SyncEntity::Membership->value))
            ->leftJoin('courses as course', 'course.id', '=', DB::raw("coalesce(member.course_id, case when change.entity = 'course' then change.subject_id end)"))
            ->leftJoin('academic_terms as term', fn (JoinClause $join): JoinClause => $join->on('term.id', '=', 'change.subject_id')->where('change.entity', SyncEntity::Term->value))
            ->orderBy('change.id')
            ->forPage($filter->page, self::PER_PAGE)
            ->selectRaw("change.*, case when change.entity = 'user' then change.subject_id else member.user_id end as user_id, course.title as course, term.sis_code as term")
            ->get()
            ->all();

        $people = $this->users->findMany(array_values(array_unique(array_filter(array_column($lines, 'user_id')))));
        $unitNames = $this->units->findMany($this->unitIds($lines));
        $termCodes = $this->termCodes($lines);
        $rows = [];

        foreach ($lines as $line) {
            $entity = SyncEntity::from($line->entity);
            $rows[] = new ChangeRowData(
                id: $line->id,
                entity: $entity,
                action: SyncAction::from($line->action),
                externalId: $line->external_id,
                name: match ($entity) {
                    SyncEntity::User, SyncEntity::Membership => $people[$line->user_id ?? 0]->name ?? null,
                    SyncEntity::Course => $line->course,
                    SyncEntity::Term => $line->term,
                    SyncEntity::OrgUnit => $unitNames[$line->subject_id ?? 0]->name ?? null,
                },
                course: $entity === SyncEntity::Membership ? $line->course : null,
                values: $this->values($line->before, $line->after, $unitNames, $termCodes),
            );
        }

        return ['rows' => $rows, 'pages' => new PageLinksData($filter->page, self::PER_PAGE, $total)];
    }

    /**
     * The largest groups first.
     *
     * @return array{groups: list<HeldGroupData>, total: int}
     */
    public function held(int $runId): array
    {
        /** @var list<object{course_id: int|null, title: string|null, people: int}> $groups */
        $groups = DB::table('sis_sync_pending_removals as held')
            ->leftJoin('courses as course', 'course.id', '=', 'held.course_id')
            ->where('held.run_id', $runId)
            ->groupBy('held.course_id', 'course.title')
            ->orderByDesc('people')
            ->orderBy('held.course_id')
            ->selectRaw('held.course_id, course.title, count(*) as people')
            ->get()
            ->all();

        return [
            'groups' => array_map(fn (object $group): HeldGroupData => new HeldGroupData($group->course_id, $group->title, $group->people), array_slice($groups, 0, self::PER_PAGE)),
            'total' => array_sum(array_column($groups, 'people')),
        ];
    }

    /**
     * @param  list<object{entity: string, subject_id: int|null, before: string|null, after: string|null}>  $lines
     * @return list<int>
     */
    private function unitIds(array $lines): array
    {
        $ids = [];

        foreach ($lines as $line) {
            if ($line->entity === SyncEntity::OrgUnit->value) {
                $ids[] = $line->subject_id;
            }

            foreach ([$line->before, $line->after] as $json) {
                $values = $this->decode($json);
                $ids[] = $values['home_org_unit_id'] ?? null;
                $ids[] = $values['org_unit_id'] ?? null;
            }
        }

        return array_values(array_unique(array_filter($ids, is_int(...))));
    }

    /**
     * @param  list<object{before: string|null, after: string|null}>  $lines
     * @return array<int, string> by id
     */
    private function termCodes(array $lines): array
    {
        $ids = [];

        foreach ($lines as $line) {
            $ids[] = $this->decode($line->before)['term_id'] ?? null;
            $ids[] = $this->decode($line->after)['term_id'] ?? null;
        }

        $codes = [];
        $ids = array_unique(array_filter($ids, is_int(...)));

        // Terms rarely change on a course, so most pages save themselves the query.
        foreach ($ids === [] ? [] : DB::table('academic_terms')->whereIn('id', $ids)->pluck('sis_code', 'id') as $id => $code) {
            if (is_int($id) && is_string($code)) {
                $codes[$id] = $code;
            }
        }

        return $codes;
    }

    /**
     * @param  array<int, OrgUnitSummaryData>  $units
     * @param  array<int, string>  $terms
     * @return list<array{field: string, before: string, after: string}>
     */
    private function values(?string $before, ?string $after, array $units, array $terms): array
    {
        $old = $this->decode($before);
        $values = [];

        foreach (array_diff_key($this->decode($after), array_flip(self::TECHNICAL)) as $field => $value) {
            $values[] = [
                'field' => $field,
                'before' => $this->show($field, $old[$field] ?? null, $units, $terms),
                'after' => $this->show($field, $value, $units, $terms),
            ];
        }

        return $values;
    }

    /**
     * @param  array<int, OrgUnitSummaryData>  $units
     * @param  array<int, string>  $terms
     */
    private function show(string $field, mixed $value, array $units, array $terms): string
    {
        return match (true) {
            is_int($value) && in_array($field, ['home_org_unit_id', 'org_unit_id'], true) => $units[$value]->name ?? (string) $value,
            is_int($value) && $field === 'term_id' => $terms[$value] ?? (string) $value,
            is_array($value) => implode(' · ', array_filter($value, is_string(...))),
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(?string $json): array
    {
        $values = $json === null ? [] : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $decoded = [];

        foreach (is_array($values) ? $values : [] as $field => $value) {
            $decoded[(string) $field] = $value;
        }

        return $decoded;
    }
}
