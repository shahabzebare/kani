<?php

declare(strict_types=1);

namespace Modules\Files\Actions;

use Modules\Files\Models\File;

final readonly class DeleteExpiredUploads
{
    public function handle(): void
    {
        File::query()->expired()->delete();
    }
}
