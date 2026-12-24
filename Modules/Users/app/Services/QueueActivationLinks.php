<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Enums\LinkState;
use Modules\Users\Jobs\RunSendActivationLinks;
use Modules\Users\Models\ActivationPerson;

/**
 * Hands the emails that a run still has to send to the workers, a few people per job. Doing it twice sends nobody two.
 */
final readonly class QueueActivationLinks
{
    /** Few enough that a slow mail server gets them all sent before the job's time is up. */
    private const int PEOPLE_PER_JOB = 20;

    public function handle(int $runId): void
    {
        $waiting = ActivationPerson::query()->ofRun($runId)->where('link_state', LinkState::Waiting)->orderBy('position')->userIds();

        foreach (array_chunk($waiting, self::PEOPLE_PER_JOB) as $userIds) {
            dispatch(new RunSendActivationLinks($runId, $userIds));
        }
    }
}
