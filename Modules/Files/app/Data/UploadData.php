<?php

declare(strict_types=1);

namespace Modules\Files\Data;

use Illuminate\Http\UploadedFile;
use Modules\Files\Rules\SafeUpload;
use Spatie\LaravelData\Data;

final class UploadData extends Data
{
    public function __construct(public readonly UploadedFile $file) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return ['file' => ['bail', 'required', 'file', new SafeUpload]];
    }
}
