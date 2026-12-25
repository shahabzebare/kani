<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\UploadNote;

final readonly class AccountNote
{
    /**
     * @param  array<string, string>  $params  what the sentence needs
     */
    public function __construct(
        public UploadNote $code,
        public array $params = [],
    ) {}
}
