<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\Ability;
use Spatie\LaravelData\Data;

final class AccessQuestionData extends Data
{
    public function __construct(
        public readonly Ability $ability = Ability::ViewUsers,
        /** Null asks about the whole university. */
        public readonly ?int $unit = null,
    ) {}
}
