<?php

declare(strict_types=1);

namespace Modules\Files\Services;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Sends a file from the local disk, or sends the browser to a signed address on a remote one.
 */
final readonly class FileResponse
{
    public function __construct(private DescribeFile $describeFile) {}

    public function make(File $file, Request $request): BinaryFileResponse|RedirectResponse
    {
        $disk = Storage::disk($file->blob->disk);
        $path = FileBlob::pathFor($file->blob->sha256);
        $type = $file->blob->mime_type;
        $inline = $this->describeFile->canPreview($type) && ! $request->boolean('download');
        $disposition = $inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT;

        if (! $disk->getAdapter() instanceof LocalFilesystemAdapter) {
            return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(5), [
                'ResponseContentType' => $type,
                'ResponseContentDisposition' => HeaderUtils::makeDisposition($disposition, $file->name, $this->asciiName($file->name)),
            ]));
        }

        $response = new BinaryFileResponse($disk->path($path), headers: [
            'Content-Type' => $type,
            // Asks again on every visit, so that access can end, but sends the bytes only once.
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
            ...($inline ? [] : ['Content-Security-Policy' => 'sandbox']),
        ], public: false);
        $response->setContentDisposition($disposition, $file->name, $this->asciiName($file->name));
        $response->setEtag($file->blob->sha256);
        $response->isNotModified($request);

        return $response;
    }

    /**
     * For browsers that can't read the full name.
     */
    private function asciiName(string $name): string
    {
        return (string) preg_replace('/[^\x20-\x7e]|%/u', '_', $name);
    }
}
