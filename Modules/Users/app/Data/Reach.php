<?php

declare(strict_types=1);

namespace Modules\Users\Data;

/**
 * The part of the university where a person has an ability.
 */
final readonly class Reach
{
    /**
     * @param  list<int>  $orgUnitIds  every unit covered, descendants included. Empty when $everywhere is true.
     */
    public function __construct(
        public bool $everywhere,
        public array $orgUnitIds = [],
    ) {}

    public function isNowhere(): bool
    {
        return ! $this->everywhere && $this->orgUnitIds === [];
    }

    public function includes(?int $orgUnitId): bool
    {
        return $this->everywhere || in_array($orgUnitId, $this->orgUnitIds, true);
    }
}
