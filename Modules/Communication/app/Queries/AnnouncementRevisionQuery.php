<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\AnnouncementRevision;

/**
 * @extends Builder<AnnouncementRevision>
 */
final class AnnouncementRevisionQuery extends Builder {}
