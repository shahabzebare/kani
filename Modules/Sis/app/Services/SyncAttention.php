<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Core\Contracts\ProvidesAttention;
use Modules\Core\Data\AttentionData;
use Modules\Core\Enums\AttentionTone;
use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Sis\Models\SyncRun;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * What the student system sync needs from a person.
 */
final readonly class SyncAttention implements ProvidesAttention
{
    public function __construct(private CurrentUser $me) {}

    public function attention(): array
    {
        $connection = $this->me->can(Ability::ManageSis) ? SisConnection::query()->current() : null;

        if (! $connection instanceof SisConnection) {
            return [];
        }

        $held = SyncRun::query()->held()->newestFirst()->first(['id']);
        $problems = SyncProblemRecord::query()->where('status', ProblemStatus::Open)->count();

        return array_values(array_filter([
            $connection->consecutive_failures === 0 || $connection->paused ? null
                : $this->tell('failing', AttentionTone::Danger, route('sis.index', absolute: false)),
            $held instanceof SyncRun ? $this->tell('held', AttentionTone::Warning, route('sis.runs.show', $held->id, false)) : null,
            $problems === 0 ? null : $this->tell('problems', AttentionTone::Info, route('sis.problems.index', absolute: false), ['count' => $problems]),
        ]));
    }

    /**
     * @param  array<string, int>  $params
     */
    private function tell(string $what, AttentionTone $tone, string $url, array $params = []): AttentionData
    {
        return new AttentionData("sis.{$what}", $tone, __("sis.attention.{$what}_title", $params), __("sis.attention.{$what}_text"), $url, __("sis.attention.{$what}_action"));
    }
}
