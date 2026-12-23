<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Models\ContentPage;

/**
 * @extends Builder<ContentPage>
 */
final class ContentPageQuery extends Builder {}
