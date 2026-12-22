<?php

declare(strict_types=1);

namespace Modules\Files\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * What may be uploaded. The type is read from the contents, never from what the browser says.
 */
final readonly class SafeUpload implements ValidationRule
{
    /**
     * Types a browser opens inside the page, where a wrong label would be dangerous.
     */
    private const array MIME_TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $extension = mb_strtolower($value->getClientOriginalExtension());
        $size = (int) $value->getSize();
        $max = config()->integer('files.max_bytes');

        if ($size === 0) {
            $fail('files.empty')->translate();
        } elseif ($size > $max) {
            $fail('files.too_big')->translate(['size' => (string) Number::fileSize($size, 1), 'max' => (string) Number::fileSize($max)]);
        } elseif (in_array($extension, config()->array('files.blocked_extensions'), true)) {
            $fail('files.blocked')->translate(['type' => $extension]);
        } elseif (isset(self::MIME_TYPES[$extension]) && self::MIME_TYPES[$extension] !== $value->getMimeType()) {
            $fail('files.damaged')->translate(['type' => mb_strtoupper($extension)]);
        }
    }
}
