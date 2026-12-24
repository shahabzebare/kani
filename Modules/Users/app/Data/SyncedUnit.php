<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\OrgUnitType;

/**
 * A college, department or other unit as the student system knows it.
 */
final readonly class SyncedUnit
{
    /**
     * @param  array<string, string>  $names  one entry per language it has, such as ['ar' => 'كلية العلوم']
     * @param  string|null  $parentCode  null for a unit directly under the university, and for the university itself
     */
    public function __construct(
        public string $code,
        public OrgUnitType $type,
        public array $names,
        public ?string $parentCode = null,
    ) {}
}
