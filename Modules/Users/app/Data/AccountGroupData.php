<?php

declare(strict_types=1);

namespace Modules\Users\Data;

final readonly class AccountGroupData
{
    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public string $name,
        public array $userIds,
    ) {}
}
