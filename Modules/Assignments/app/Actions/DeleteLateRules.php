<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Services\LateRulesPlace;

/**
 * Goes back to the rules of the place above.
 */
final readonly class DeleteLateRules
{
    public function __construct(private RecalculateUnder $recalculateUnder) {}

    public function handle(LateRulesPlace $place): void
    {
        DB::transaction(function () use ($place): void {
            LatePenaltyPolicy::query()->where($place->columns())->delete();

            $this->recalculateUnder->handle($place);
        });
    }
}
