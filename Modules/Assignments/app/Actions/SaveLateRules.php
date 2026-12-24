<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Assignments\Data\LateRulesFormData;
use Modules\Assignments\Data\LateStepData;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Models\LatePenaltyStep;
use Modules\Assignments\Services\LateRulesPlace;

/**
 * Sets the late rules of one place. Grades in running courses that follow these rules are worked out again.
 */
final readonly class SaveLateRules
{
    public function __construct(private RecalculateUnder $recalculateUnder) {}

    /**
     * @throws ValidationException
     */
    public function handle(LateRulesPlace $place, LateRulesFormData $form, int $userId): void
    {
        $this->assertRising($form);

        DB::transaction(function () use ($place, $form, $userId): void {
            // Two people may set the first rules of a place at once.
            DB::select("select pg_advisory_xact_lock(hashtext('late-rules'))");

            $policy = LatePenaltyPolicy::query()->updateOrCreate($place->columns(), ['updated_by' => $userId, 'updated_at' => now()]);
            LatePenaltyStep::query()->where('policy_id', $policy->id)->delete();

            foreach ([...$form->steps, new LateStepData(null, $form->finalPercent)] as $index => $step) {
                LatePenaltyStep::query()->create([
                    'policy_id' => $policy->id,
                    'position' => $index + 1,
                    'late_up_to' => $step->upToMinutes,
                    'penalty_percent' => $step->percent,
                ]);
            }

            $this->recalculateUnder->handle($place);
        });
    }

    /**
     * Later work never loses less than earlier work.
     */
    private function assertRising(LateRulesFormData $form): void
    {
        $minutes = 0;
        $percent = -1.0;

        foreach ($form->steps as $index => $step) {
            throw_if((int) $step->upToMinutes <= $minutes, ValidationException::withMessages(["steps.{$index}.upToMinutes" => __('assignments.late.longer')]));
            throw_if($step->percent <= $percent, ValidationException::withMessages(["steps.{$index}.percent" => __('assignments.late.higher')]));

            $minutes = (int) $step->upToMinutes;
            $percent = $step->percent;
        }

        throw_if($form->finalPercent <= $percent, ValidationException::withMessages(['finalPercent' => __('assignments.late.higher')]));
    }
}
