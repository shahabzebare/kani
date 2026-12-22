<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

final class Uploads
{
    /**
     * An upload whose type is read from its contents, like a real one. Laravel's fakes guess it from the name.
     */
    public static function make(string $name, string $contents): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, test: true);
    }
}
