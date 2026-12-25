<?php

declare(strict_types=1);

namespace Modules\Reports\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Users\Data\Reach;

/**
 * Which courses a report covers, as a query for the ids that the other read models put into theirs.
 */
final readonly class CourseSets
{
    public function one(int $courseId): Builder
    {
        return DB::table('courses')->where('id', $courseId)->select('id');
    }

    /**
     * @param  int  $termId  0 for courses without a term
     */
    public function ofTerm(Reach $reach, int $termId): Builder
    {
        return $this->inReach($reach)->where('term_id', $termId === 0 ? null : $termId);
    }

    /**
     * Courses that students can open and that aren't over.
     */
    public function running(Reach $reach): Builder
    {
        return $this->inReach($reach)
            ->whereNull('archived_at')
            ->where('is_visible', true)
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $query): Builder => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isOver(int $courseId): bool
    {
        return $this->one($courseId)->where(fn (Builder $query): Builder => $query->whereNotNull('archived_at')->orWhere('ends_at', '<=', now()))->exists();
    }

    private function inReach(Reach $reach): Builder
    {
        return DB::table('courses')
            ->whereNull('deleted_at')
            ->unless($reach->everywhere, fn (Builder $query): Builder => $query->whereIntegerInRaw('org_unit_id', $reach->orgUnitIds))
            ->select('id');
    }
}
