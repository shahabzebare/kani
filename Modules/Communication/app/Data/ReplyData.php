<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Spatie\LaravelData\Data;

final class ReplyData extends Data
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        public readonly string $body,
        public readonly array $fileIds = [],
        /** The post it answers. Null for the topic itself. */
        public readonly ?int $replyTo = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:500000'],
            'fileIds' => ['array', 'list', 'max:20'],
            'fileIds.*' => ['uuid'],
        ];
    }
}
