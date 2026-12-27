<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

/**
 * A student to choose for an extension. PeoplePicker from "@/ui" shows them.
 */
final class ExtensionPersonData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $initials,
        /** The student number, for those who may see it. */
        public readonly string $detail,
    ) {}
}
