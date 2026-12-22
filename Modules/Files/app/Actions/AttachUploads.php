<?php

declare(strict_types=1);

namespace Modules\Files\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Files\Models\File;

final readonly class AttachUploads
{
    /**
     * @param  list<string>  $ids
     */
    public function handle(array $ids, string $linkedAs, int $userId): void
    {
        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return;
        }

        $attached = File::query()
            ->whereKey($ids)
            ->uploadsOf($userId)
            ->update(['linked_as' => $linkedAs, 'expires_at' => null]);

        if ($attached !== count($ids)) {
            throw ValidationException::withMessages(['files' => __('files.expired')]);
        }
    }
}
