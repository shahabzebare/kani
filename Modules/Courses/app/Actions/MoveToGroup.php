<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\CourseGroup;

final readonly class MoveToGroup
{
    public function __construct(
        private AddToGroup $addToGroup,
        private RemoveFromGroup $removeFromGroup,
    ) {}

    public function handle(CourseGroup $from, CourseGroup $to, int $memberId, int $movedBy): void
    {
        DB::transaction(function () use ($from, $to, $memberId, $movedBy): void {
            $this->removeFromGroup->handle($from, $memberId);
            $this->addToGroup->handle($to, [$memberId], $movedBy);
        });
    }
}
