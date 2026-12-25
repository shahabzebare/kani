<?php

declare(strict_types=1);

namespace Modules\Sis\Upload;

use Modules\Sis\Enums\UploadFailure;
use RuntimeException;

/**
 * Nothing in the file can be used.
 */
final class UnreadableUpload extends RuntimeException
{
    public function __construct(
        public readonly UploadFailure $failure,
        public readonly ?string $detail = null,
    ) {
        parent::__construct($failure->value);
    }
}
