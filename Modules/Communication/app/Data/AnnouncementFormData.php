<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Modules\Communication\Enums\Audience;
use Modules\Communication\Enums\PublishMode;
use Modules\Communication\Services\CampusClock;
use Spatie\LaravelData\Data;

/**
 * The form of an announcement. Once it is published, only the title, the text, the files and the pin can change.
 */
final class AnnouncementFormData extends Data
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly array $fileIds = [],
        public readonly Audience $audience = Audience::Everyone,
        /** For Audience::Group. */
        public readonly ?int $groupId = null,
        /** Outside courses: the unit it is for. The university itself means everyone. */
        public readonly ?int $orgUnitId = null,
        public readonly bool $isUrgent = false,
        public readonly PublishMode $publish = PublishMode::Now,
        /** At the university's clock, for PublishMode::Later. */
        public readonly ?string $publishAt = null,
        /** The last day it stays at the top. */
        public readonly ?string $pinnedUntil = null,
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
            'groupId' => ['nullable', 'required_if:audience,group', 'integer'],
            'publishAt' => ['nullable', 'required_if:publish,later', 'string', 'date_format:'.CampusClock::MOMENT],
            'pinnedUntil' => ['nullable', 'string', 'date_format:Y-m-d'],
        ];
    }
}
