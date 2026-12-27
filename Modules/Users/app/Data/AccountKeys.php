<?php

declare(strict_types=1);

namespace Modules\Users\Data;

final readonly class AccountKeys
{
    /**
     * @param  list<string>  $numbers  the numbers and the username. Zeros at the start don't count
     */
    public function __construct(
        public array $numbers,
        public ?string $email,
    ) {}
}
