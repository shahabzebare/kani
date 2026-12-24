<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;
use Spatie\LaravelData\Data;

/**
 * One choice on the page of the university's rules.
 */
final class RuleChangeData extends Data
{
    public function __construct(
        public readonly string $type,
        public readonly Channel $channel,
        public readonly ChannelRule $rule,
    ) {}
}
