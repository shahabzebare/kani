<?php

declare(strict_types=1);

namespace Modules\Sis\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Sis\Data\SystemAddress;
use Modules\Sis\Database\Factories\SisConnectionFactory;
use Modules\Sis\Queries\SisConnectionQuery;

/**
 * The link to the student system. There is at most one.
 *
 * @property-read int $id
 * @property-read string $driver
 * @property-read string $base_url
 * @property-read string $api_key
 * @property-read string $api_key_last4
 * @property-read list<array{code: string, name: array<string, string>, startsOn: string, endsOn: string}> $known_terms
 * @property-read list<string> $active_term_codes
 * @property-read array{updatesTitles?: bool, closesMissing?: bool} $settings
 * @property-read bool $paused
 * @property-read CarbonImmutable|null $last_success_at
 * @property-read int $consecutive_failures
 *
 * @method static SisConnectionQuery query()
 */
#[Hidden(['api_key'])]
#[UseEloquentBuilder(SisConnectionQuery::class)]
#[UseFactory(SisConnectionFactory::class)]
final class SisConnection extends Model
{
    /** @use HasFactory<SisConnectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'known_terms' => 'array',
            'active_term_codes' => 'array',
            'settings' => 'array',
            'last_success_at' => 'immutable_datetime',
        ];
    }

    public function address(): SystemAddress
    {
        return new SystemAddress($this->base_url, $this->api_key);
    }
}
