<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class NewFilesData extends Data
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        public readonly array $fileIds,
        /** Only used for a single file. Several files are named after themselves. */
        public readonly ?ActivityDetailsData $details = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['fileIds' => ['required', 'array', 'min:1', 'max:20'], 'fileIds.*' => ['uuid']];
    }
}
