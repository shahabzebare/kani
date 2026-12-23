<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\LinkTarget;
use Spatie\LaravelData\Data;

final class LinkFormData extends Data
{
    public function __construct(
        public readonly ActivityDetailsData $details,
        public readonly string $url,
        public readonly LinkTarget $openIn = LinkTarget::NewTab,
    ) {}

    /**
     * Teachers paste "example.org" as often as the full address.
     *
     * @param  array<array-key, mixed>  $properties
     * @return array<array-key, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $url = $properties['url'] ?? null;

        if (is_string($url) && $url !== '' && preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) !== 1) {
            $properties['url'] = "https://{$url}";
        }

        return $properties;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['url' => ['required', 'string', 'max:2048', 'url:http,https']];
    }
}
