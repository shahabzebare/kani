<?php

declare(strict_types=1);

namespace Modules\Sis\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Sis\Models\SisConnection;

/**
 * @extends Factory<SisConnection>
 */
final class SisConnectionFactory extends Factory
{
    protected $model = SisConnection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'driver' => 'fake',
            'base_url' => 'https://students.example.edu',
            'api_key' => 'secret-key-1234',
            'api_key_last4' => '1234',
            'active_term_codes' => ['T1'],
        ];
    }
}
