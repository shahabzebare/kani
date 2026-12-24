<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Spatie\LaravelData\Data;

/**
 * A new topic with its first post.
 */
final class NewThreadData extends Data
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly array $fileIds = [],
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:500000'],
            'fileIds' => ['array', 'list', 'max:20'],
            'fileIds.*' => ['uuid'],
        ];
    }
}
