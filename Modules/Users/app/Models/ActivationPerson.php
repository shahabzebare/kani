<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Users\Enums\LinkState;
use Modules\Users\Queries\ActivationPersonQuery;

/**
 * One person in a run. They get either a slip, on a sheet, or a link by email.
 *
 * @property-read int $id
 * @property-read int $run_id
 * @property-read int $user_id
 * @property-read int|null $sheet_id
 * @property-read int $position
 * @property-read LinkState|null $link_state
 *
 * @method static ActivationPersonQuery query()
 */
#[UseEloquentBuilder(ActivationPersonQuery::class)]
#[Table(name: 'activation_people')]
#[WithoutTimestamps]
final class ActivationPerson extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['link_state' => LinkState::class];
    }
}
