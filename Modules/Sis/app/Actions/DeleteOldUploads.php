<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Sis\Models\Upload;

final readonly class DeleteOldUploads
{
    public function __construct(private DeleteUpload $deleteUpload) {}

    public function handle(): void
    {
        Upload::query()->where('expires_at', '<', now())->eachById(function (Upload $upload): void {
            $this->deleteUpload->handle($upload->id);
        });
    }
}
