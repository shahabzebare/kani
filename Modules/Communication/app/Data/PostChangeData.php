<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Spatie\LaravelData\Data;

final class PostChangeData extends Data
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        public readonly string $body,
        public readonly array $fileIds = [],
        /** The topic's title, for its first post only. */
        public readonly ?string $title = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:500000'],
            'fileIds' => ['array', 'list', 'max:20'],
            'fileIds.*' => ['uuid'],
        ];
    }
}
