<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\AnnouncementRead;

/**
 * @extends Builder<AnnouncementRead>
 */
final class AnnouncementReadQuery extends Builder {}
