<?php

declare(strict_types=1);

namespace Modules\Files\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Files\Actions\StoreUpload;
use Modules\Files\Data\UploadData;
use Modules\Files\Models\File;
use Modules\Files\Services\FileAccess;
use Modules\Files\Services\FileResponse;
use Modules\Users\Contracts\CurrentUser;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class FileController
{
    public function __construct(private CurrentUser $user) {}

    public function store(UploadData $upload, StoreUpload $storeUpload): JsonResponse
    {
        return response()->json($storeUpload->handle($upload->file, $this->user->id()), 201);
    }

    public function show(string $file, Request $request, FileAccess $access, FileResponse $response): BinaryFileResponse|RedirectResponse
    {
        $found = File::query()->with('blob')->findOrFail($file);

        // Not 403, which would say that the file exists.
        abort_unless($access->canOpen($found, $this->user->id()), 404);

        return $response->make($found, $request);
    }
}
