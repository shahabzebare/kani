<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Models\ContentLink;

/**
 * @extends Builder<ContentLink>
 */
final class ContentLinkQuery extends Builder {}
