<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Core\Enums\SyncProblemCode;
use Modules\Sis\Enums\SyncEntity;
use Spatie\LaravelData\Data;

final class ProblemRowData extends Data
{
    /**
     * @param  array<string, string>  $details
     */
    public function __construct(
        public readonly int $id,
        public readonly SyncProblemCode $code,
        public readonly SyncEntity $entity,
        public readonly string $externalId,
        public readonly array $details,
        /** Who or what it is about, when it is in Kani or the student system named it. */
        public readonly ?string $name,
        /** The page in Kani where staff can look at it. */
        public readonly ?string $url,
        public readonly string $firstSeenAt,
    ) {}
}
