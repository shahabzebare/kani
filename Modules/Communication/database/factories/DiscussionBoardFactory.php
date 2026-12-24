<?php

declare(strict_types=1);

namespace Modules\Communication\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Communication\Models\DiscussionBoard;

/**
 * A board where everyone may start topics. Talk in Tests\Support also makes its content item.
 *
 * @extends Factory<DiscussionBoard>
 */
final class DiscussionBoardFactory extends Factory
{
    protected $model = DiscussionBoard::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }
}
