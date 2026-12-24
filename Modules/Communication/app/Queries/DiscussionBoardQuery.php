<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\DiscussionBoard;

/**
 * @extends Builder<DiscussionBoard>
 */
final class DiscussionBoardQuery extends Builder {}
