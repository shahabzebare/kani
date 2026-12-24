<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Enums\ImportFailure;
use RuntimeException;

/**
 * Nothing in the file can be trusted, so nothing of it is imported.
 */
final class UnreadableFile extends RuntimeException
{
    public function __construct(
        public readonly ImportFailure $failure,
        public readonly ?string $detail = null,
    ) {
        parent::__construct($failure->value);
    }
}
