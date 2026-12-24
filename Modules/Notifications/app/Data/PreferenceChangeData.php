<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Modules\Notifications\Enums\Channel;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * One switch on the preferences page. A switch for a whole category names all its types.
 */
final class PreferenceChangeData extends Data
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(
        #[Min(1), Max(100)]
        public readonly array $types,
        public readonly Channel $channel,
        public readonly bool $enabled,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['types.*' => ['string', 'max:100']];
    }
}
