<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\LinkState;
use Modules\Users\Models\ActivationPerson;
use Modules\Users\Services\QueueActivationLinks;

/**
 * Sends the emails of a run that failed or that were lost on the way to a worker. Nobody whose email left gets another.
 */
final readonly class RetryActivationLinks
{
    public function __construct(
        private CurrentUser $me,
        private QueueActivationLinks $queueLinks,
    ) {}

    public function handle(int $runId): void
    {
        $this->me->authorize(Ability::ResetPasswords);

        DB::transaction(function () use ($runId): void {
            ActivationPerson::query()->ofRun($runId)->where('link_state', LinkState::Failed)->update(['link_state' => LinkState::Waiting]);
            $this->queueLinks->handle($runId);
        });
    }
}
