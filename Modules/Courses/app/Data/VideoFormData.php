<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Rules\YouTubeVideo;
use Spatie\LaravelData\Data;

final class VideoFormData extends Data
{
    public function __construct(
        public readonly ActivityDetailsData $details,
        public readonly string $url,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return ['url' => ['bail', 'required', 'string', 'max:500', new YouTubeVideo]];
    }
}
