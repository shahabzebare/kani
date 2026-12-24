<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\ActivationAudience;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * Whose accounts to activate and how. Without a unit or a group it means the whole university.
 */
final class ActivationFormData extends Data
{
    /** How long the codes on paper can work. */
    public const array DAYS = [7, 14, 30];

    public function __construct(
        public readonly ?int $unit = null,
        /** The key of a ProvidesAccountGroups. */
        #[Max(50)]
        public readonly ?string $group = null,
        public readonly ?int $groupId = null,
        public readonly ActivationAudience $audience = ActivationAudience::All,
        /** People with an email address get a link in place of a slip. */
        public readonly bool $sendsLinks = false,
        /** Also people who have a code or link that still works. It stops working when they get the new one. */
        public readonly bool $replacesCodes = false,
        #[In(self::DAYS)]
        public readonly int $days = 14,
    ) {}
}
