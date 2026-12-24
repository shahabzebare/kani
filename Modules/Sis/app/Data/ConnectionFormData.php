<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class ConnectionFormData extends Data
{
    public function __construct(
        public readonly string $driver,
        public readonly string $baseUrl,
        /** Empty keeps the saved key. */
        #[SensitiveParameter]
        #[Max(2000)]
        public readonly ?string $apiKey = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['baseUrl' => ['required', 'string', 'max:500', 'url:https']];
    }
}
